<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PBI14 Input Antrean Manual (pasien walk-in).
 */
class StoreAntreanManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'doctor_schedule_id' => ['required', 'integer', 'exists:doctor_schedules,id'],
            'nama_pasien' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'doctor_schedule_id.required' => 'Jadwal dokter wajib dipilih.',
            'doctor_schedule_id.exists' => 'Jadwal dokter tidak ditemukan.',
            'nama_pasien.required' => 'Nama pasien wajib diisi.',
            'nama_pasien.max' => 'Nama pasien maksimal 100 karakter.',
            'email.email' => 'Format email tidak valid.',
        ];
    }
}
