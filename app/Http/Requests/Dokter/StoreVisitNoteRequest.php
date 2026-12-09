<?php

namespace App\Http\Requests\Dokter;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PBI19 (SPK-48): Validasi form Catatan Kunjungan.
 */
class StoreVisitNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keluhan_singkat' => ['required', 'string', 'max:255'],
            'catatan_anjuran' => ['required', 'string', 'max:1000'],
            'tanggal_kontrol_ulang' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'keluhan_singkat.required' => 'Keluhan singkat wajib diisi',
            'keluhan_singkat.max' => 'Keluhan singkat maksimal 255 karakter',
            'catatan_anjuran.required' => 'Catatan anjuran wajib diisi',
            'catatan_anjuran.max' => 'Catatan anjuran maksimal 1000 karakter',
            'tanggal_kontrol_ulang.date' => 'Tanggal kontrol ulang tidak valid',
            'tanggal_kontrol_ulang.after_or_equal' => 'Tanggal kontrol ulang tidak valid',
        ];
    }
}
