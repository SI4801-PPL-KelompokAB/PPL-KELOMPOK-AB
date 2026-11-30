<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterLaporanRequest extends FormRequest
{
    /**
     * Redirect kembali ke halaman laporan utama bila parameter filter/periode di URL tidak valid.
     */
    protected $redirectRoute = 'admin.laporan.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'poli_id' => ['nullable', 'integer', 'exists:polis,id'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'tanggal_awal' => ['nullable', 'date'],
            'tanggal_akhir' => [
                'nullable',
                'date',
                Rule::when($this->filled('tanggal_awal'), ['after_or_equal:tanggal_awal']),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'poli_id.integer' => 'Pilihan poli tidak valid.',
            'poli_id.exists' => 'Poli yang dipilih tidak ditemukan.',
            'bulan.integer' => 'Format periode bulan tidak valid.',
            'bulan.between' => 'Format periode bulan tidak valid (harus antara 1 sampai 12).',
            'tahun.integer' => 'Format periode tahun tidak valid.',
            'tahun.between' => 'Format periode tahun tidak valid.',
            'tanggal_awal.date' => 'Format periode tanggal awal tidak valid.',
            'tanggal_akhir.date' => 'Format periode tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus setelah tanggal awal.',
        ];
    }
}
