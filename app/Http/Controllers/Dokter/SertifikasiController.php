<?php

namespace App\Http\Controllers\Dokter;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dokter\StoreDoctorCertificationRequest;
use App\Services\CertificationService;

/**
 * PBI18 – Dokter mengunggah dan memantau status sertifikasi (STR/SIP).
 */
class SertifikasiController extends Controller
{
    public function __construct(private CertificationService $certificationService)
    {
    }

    public function index()
    {
        $doctor = auth()->user()->doctor;
        abort_unless($doctor, 403, 'Profil dokter tidak ditemukan.');

        $certifications = $doctor->certifications()
            ->latest()
            ->get();

        return view('dokter.sertifikasi.index', compact('doctor', 'certifications'));
    }

    public function store(StoreDoctorCertificationRequest $request)
    {
        $doctor = auth()->user()->doctor;
        abort_unless($doctor, 403, 'Profil dokter tidak ditemukan.');

        try {
            $this->certificationService->ajukan(
                $doctor,
                $request->validated(),
                $request->file('file')
            );
        } catch (AturanBisnisException $e) {
            return back()
                ->withInput()
                ->withErrors(['nomor' => $e->getMessage()]);
        }

        return redirect()
            ->route('dokter.sertifikasi.index')
            ->with('success', 'Sertifikat berhasil diajukan');
    }
}
