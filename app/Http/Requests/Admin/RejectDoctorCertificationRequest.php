<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PBI18 – Validasi penolakan sertifikasi oleh admin.
 */
class RejectDoctorCertificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'catatan_admin' => ['required', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan_admin.required' => 'Alasan penolakan wajib diisi.',
            'catatan_admin.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'catatan_admin' => 'alasan penolakan',
        ];
    }
}
