<?php

namespace App\Rules;

use App\Models\Doctor;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * PBI18 – Jadwal praktik hanya boleh dibuat untuk dokter yang sudah
 * memiliki sertifikasi terverifikasi dan masih berlaku.
 */
class DokterTerverifikasi implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $dokter = Doctor::find($value);

        if (! $dokter || ! $dokter->punyaSertifikasiTerverifikasi()) {
            $fail('Dokter belum memiliki sertifikasi terverifikasi dan masih berlaku.');
        }
    }
}
