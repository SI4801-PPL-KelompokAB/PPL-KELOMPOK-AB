<?php

namespace App\Http\Requests\Dokter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PBI18 – Validasi pengajuan sertifikasi oleh dokter.
 */
class StoreDoctorCertificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'dokter';
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['STR', 'SIP'])],
            'nomor' => [
                'required',
                'string',
                'max:100',
                // Nomor unik, kecuali pengajuan yang sudah ditolak (boleh ajukan ulang).
                Rule::unique('doctor_certifications', 'nomor')
                    ->where(fn ($query) => $query->where('status', '!=', 'rejected')),
            ],
            'tanggal_berlaku' => ['required', 'date', 'after_or_equal:today'],
            // Hanya dokumen/gambar yang diizinkan: PDF, JPG, JPEG, PNG.
            // Maksimal 10 MB; file video (mp4, mov, avi, mkv, dll.) ditolak.
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis sertifikat wajib dipilih.',
            'jenis.in' => 'Jenis sertifikat harus STR atau SIP.',
            'nomor.required' => 'Nomor sertifikat wajib diisi.',
            'nomor.max' => 'Nomor sertifikat maksimal 100 karakter.',
            'nomor.unique' => 'Nomor sertifikat sudah terdaftar.',
            'tanggal_berlaku.required' => 'Tanggal masa berlaku wajib diisi.',
            'tanggal_berlaku.date' => 'Format tanggal masa berlaku tidak valid.',
            'tanggal_berlaku.after_or_equal' => 'Masa berlaku sertifikat sudah habis.',
            'file.required' => 'Dokumen sertifikat wajib diunggah.',
            'file.file' => 'Dokumen sertifikat tidak valid.',
            'file.mimes' => 'File harus berformat PDF, JPG, JPEG, atau PNG. Video dan format lain tidak diizinkan.',
            'file.extensions' => 'File harus berformat PDF, JPG, JPEG, atau PNG. Video dan format lain tidak diizinkan.',
            'file.uploaded' => 'File gagal diunggah. Pastikan ukuran file maksimal 10 MB.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_berlaku' => 'tanggal masa berlaku',
        ];
    }
}
