<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\DoctorSchedule;
use App\Models\PatientProfile;
use App\Models\Queue;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QueueService
{
    private const MAP_HARI = [
        1 => 'senin',
        2 => 'selasa',
        3 => 'rabu',
        4 => 'kamis',
        5 => 'jumat',
        6 => 'sabtu',
        7 => 'minggu',
    ];

    /**
     * PBI09: Membuat antrean online baru untuk pasien.
     *
     * @throws AturanBisnisException
     */
    public function buatAntreanOnline(User $user, array $data): Queue
    {
        // 1. Validasi profil lengkap
        $profil = $user->patientProfile;
        if (! $profil || ! $profil->isLengkap()) {
            throw new AturanBisnisException('Profil identitas Anda belum lengkap. Silakan lengkapi tanggal lahir, jenis kelamin, dan alamat terlebih dahulu.');
        }

        // 2. Validasi tanggal tidak boleh lewat
        $tanggal = Carbon::parse($data['tanggal_antrean'])->startOfDay();

        if ($tanggal->lt(today()->startOfDay())) {
            throw new AturanBisnisException('Tanggal antrean tidak boleh tanggal yang sudah lewat.');
        }

        // 3. Validasi dokter punya jadwal aktif pada hari tersebut
        $jadwal = $this->jadwalPraktikAktif($data['doctor_schedule_id'], $tanggal);

        // 4. Validasi tidak punya antrean aktif ganda
        $this->pastikanTidakAdaAntreanAktif(
            $profil,
            fn (Queue $aktif) => "Anda sudah memiliki antrean aktif dengan nomor antrean {$aktif->formatted_nomor}. Selesaikan antrean tersebut terlebih dahulu."
        );

        // 5. Penomoran berurutan & validasi kuota
        return $this->simpanDenganNomorBerikutnya($jadwal, $tanggal, [
            'patient_profile_id' => $profil->id,
            'tipe' => Queue::TIPE_ONLINE,
        ]);
    }

    /**
     * PBI14: Admin loket mendaftarkan pasien walk-in ke jadwal dokter hari ini.
     * Memakai validasi jadwal, antrean aktif, kuota, dan penomoran yang sama dengan antrean online,
     * sehingga nomor walk-in menyambung dengan nomor antrean online.
     *
     * @param  array{doctor_schedule_id:int, nama_pasien:string, email?:string|null}  $data
     *
     * @throws AturanBisnisException
     */
    public function buatAntreanManual(User $admin, array $data): Queue
    {
        $tanggal = today()->startOfDay();

        // 1. Dokter punya jadwal aktif hari ini
        $jadwal = $this->jadwalPraktikAktif($data['doctor_schedule_id'], $tanggal);

        // 2. Bila email diisi, pasien harus terdaftar dan belum punya antrean aktif
        $profil = null;
        $email = trim((string) ($data['email'] ?? ''));

        if ($email !== '') {
            $pasien = User::where('email', $email)->where('role', 'pasien')->first();

            if (! $pasien) {
                throw new AturanBisnisException("Email {$email} tidak terdaftar sebagai akun pasien.");
            }

            $profil = $pasien->patientProfile ?? $pasien->patientProfile()->create([]);

            $this->pastikanTidakAdaAntreanAktif(
                $profil,
                fn (Queue $aktif) => "Pasien {$pasien->name} sudah memiliki antrean aktif dengan nomor antrean {$aktif->formatted_nomor}."
            );
        }

        // 3. Penomoran berurutan & validasi kuota (sama dengan antrean online)
        return $this->simpanDenganNomorBerikutnya($jadwal, $tanggal, [
            'patient_profile_id' => $profil?->id,
            'tipe' => Queue::TIPE_MANUAL,
            'nama_pasien_manual' => $data['nama_pasien'],
            'dibuat_oleh' => $admin->id,
        ]);
    }

    /**
     * Jadwal praktik aktif hari ini beserta jumlah antrean yang sudah terisi, untuk form walk-in.
     */
    public function jadwalPraktikHariIni(): Collection
    {
        $hariIni = today()->toDateString();

        return DoctorSchedule::aktif()
            ->where('hari', self::hariDariTanggal($hariIni))
            ->with(['doctor.user', 'poli'])
            ->withCount(['queues as terisi' => fn ($q) => $q->whereDate('tanggal_antrean', $hariIni)])
            ->orderBy('jam_mulai')
            ->get();
    }

    /**
     * Mendapatkan hari dari tanggal (senin - minggu).
     */
    public static function hariDariTanggal(string $tanggal): string
    {
        $dayOfWeekIso = Carbon::parse($tanggal)->dayOfWeekIso;

        return self::MAP_HARI[$dayOfWeekIso] ?? 'senin';
    }

    /**
     * Jadwal harus ada, aktif, dan hari praktiknya sama dengan hari dari tanggal antrean.
     *
     * @throws AturanBisnisException
     */
    private function jadwalPraktikAktif(int|string $jadwalId, Carbon $tanggal): DoctorSchedule
    {
        $jadwal = DoctorSchedule::with('doctor.user', 'poli')->find($jadwalId);

        if (! $jadwal || ! $jadwal->status) {
            throw new AturanBisnisException('Jadwal praktik dokter tidak ditemukan atau sedang nonaktif.');
        }

        $namaHari = self::MAP_HARI[$tanggal->dayOfWeekIso] ?? '';

        if (strtolower($jadwal->hari) !== $namaHari) {
            $namaDokter = $jadwal->doctor->user->name ?? 'Dokter';
            throw new AturanBisnisException("Dokter {$namaDokter} tidak praktik pada hari ".ucfirst($namaHari).'.');
        }

        return $jadwal;
    }

    /**
     * @param  callable(Queue): string  $pesan
     *
     * @throws AturanBisnisException
     */
    private function pastikanTidakAdaAntreanAktif(PatientProfile $profil, callable $pesan): void
    {
        $antreanAktif = Queue::where('patient_profile_id', $profil->id)
            ->whereIn('status', Queue::ACTIVE_STATUSES)
            ->first();

        if ($antreanAktif) {
            throw new AturanBisnisException($pesan($antreanAktif));
        }
    }

    /**
     * Nomor berurutan per jadwal per tanggal untuk antrean online dan walk-in,
     * dicek kuota dan dibuat di dalam transaksi dengan lockForUpdate.
     *
     * @throws AturanBisnisException
     */
    private function simpanDenganNomorBerikutnya(DoctorSchedule $jadwal, Carbon $tanggal, array $atribut): Queue
    {
        return DB::transaction(function () use ($jadwal, $tanggal, $atribut) {
            $tanggalString = $tanggal->toDateString();

            // Lock baris antrean pada dokter & tanggal tersebut
            $lastNomor = Queue::where('doctor_schedule_id', $jadwal->id)
                ->whereDate('tanggal_antrean', $tanggalString)
                ->lockForUpdate()
                ->max('nomor_antrean') ?? 0;

            $totalTerdaftar = Queue::where('doctor_schedule_id', $jadwal->id)
                ->whereDate('tanggal_antrean', $tanggalString)
                ->count();

            if ($totalTerdaftar >= $jadwal->kuota) {
                throw new AturanBisnisException('Jadwal Penuh. Kuota antrean untuk jadwal tersebut sudah habis.');
            }

            return Queue::create([
                ...$atribut,
                'doctor_schedule_id' => $jadwal->id,
                'tanggal_antrean' => $tanggalString,
                'nomor_antrean' => $lastNomor + 1,
                'status' => Queue::STATUS_WAITING,
            ]);
        });
    }
}
