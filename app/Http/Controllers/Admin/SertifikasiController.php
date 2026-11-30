<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectDoctorCertificationRequest;
use App\Models\DoctorCertification;
use App\Services\CertificationService;

/**
 * PBI18 – Admin memverifikasi pengajuan sertifikasi dokter (STR/SIP).
 */
class SertifikasiController extends Controller
{
    public function __construct(private CertificationService $certificationService)
    {
    }

    public function index()
    {
        $certifications = DoctorCertification::with(['doctor.user', 'verifikator'])
            // Pending selalu di urutan atas.
            ->orderByRaw("FIELD(status, 'pending', 'verified', 'rejected')")
            ->latest()
            ->get();

        return view('admin.sertifikasi.index', compact('certifications'));
    }

    public function setujui(DoctorCertification $certification)
    {
        try {
            $this->certificationService->setujui($certification, auth()->user());
        } catch (AturanBisnisException $e) {
            return back()->withErrors(['sertifikasi' => $e->getMessage()]);
        }

        return back()->with('success', 'Sertifikasi dokter berhasil diverifikasi.');
    }

    public function tolak(RejectDoctorCertificationRequest $request, DoctorCertification $certification)
    {
        try {
            $this->certificationService->tolak(
                $certification,
                auth()->user(),
                $request->validated('catatan_admin')
            );
        } catch (AturanBisnisException $e) {
            return back()->withErrors(['sertifikasi' => $e->getMessage()]);
        }

        return back()->with('success', 'Sertifikasi dokter ditolak.');
    }
}
