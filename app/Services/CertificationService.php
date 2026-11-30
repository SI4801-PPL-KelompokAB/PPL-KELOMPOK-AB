<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\Doctor;
use App\Models\DoctorCertification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * PBI18 – Logika bisnis pengajuan dan verifikasi sertifikasi praktik dokter.
 * Sesuai AGENTS.md butir 7: aturan bisnis ditaruh di Service, bukan controller.
 */
class CertificationService
{
    public const DISK = 'public';
    public const FOLDER = 'sertifikasi-dokter';

    /**
     * Dokter mengajukan sertifikasi baru (status pending).
     */
    public function ajukan(Doctor $doctor, array $data, UploadedFile $file): DoctorCertification
    {
        $this->pastikanNomorBelumDipakai($data['nomor']);

        $path = $file->store(self::FOLDER, self::DISK);

        return $doctor->certifications()->create([
            'jenis' => strtoupper($data['jenis']),
            'nomor' => $data['nomor'],
            'tanggal_berlaku' => $data['tanggal_berlaku'],
            'file_path' => $path,
            'status' => DoctorCertification::STATUS_PENDING,
        ]);
    }

    /**
     * Admin menyetujui pengajuan.
     */
    public function setujui(DoctorCertification $certification, User $admin): DoctorCertification
    {
        $this->pastikanMasihPending($certification);

        $certification->update([
            'status' => DoctorCertification::STATUS_VERIFIED,
            'catatan_admin' => null,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        return $certification;
    }

    /**
     * Admin menolak pengajuan dengan alasan wajib.
     */
    public function tolak(DoctorCertification $certification, User $admin, string $alasan): DoctorCertification
    {
        $this->pastikanMasihPending($certification);

        if (trim($alasan) === '') {
            throw new AturanBisnisException('Alasan penolakan wajib diisi.');
        }

        $certification->update([
            'status' => DoctorCertification::STATUS_REJECTED,
            'catatan_admin' => $alasan,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        return $certification;
    }

    /**
     * Nomor sertifikat unik, kecuali milik pengajuan yang sudah ditolak
     * (dokter boleh mengajukan ulang dengan nomor yang sama).
     */
    public function pastikanNomorBelumDipakai(string $nomor, ?int $abaikanId = null): void
    {
        $query = DoctorCertification::where('nomor', $nomor)
            ->where('status', '!=', DoctorCertification::STATUS_REJECTED);

        if ($abaikanId) {
            $query->where('id', '!=', $abaikanId);
        }

        if ($query->exists()) {
            throw new AturanBisnisException('Nomor sertifikat sudah terdaftar.');
        }
    }

    /**
     * Hapus berkas fisik (dipakai saat pengajuan gagal disimpan).
     */
    public function hapusBerkas(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    protected function pastikanMasihPending(DoctorCertification $certification): void
    {
        if ($certification->status !== DoctorCertification::STATUS_PENDING) {
            throw new AturanBisnisException('Pengajuan ini sudah diproses sebelumnya.');
        }
    }
}
