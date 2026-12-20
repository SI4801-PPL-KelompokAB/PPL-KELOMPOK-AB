<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    protected $fillable = [
        'user_id',
        'nomor_sip',
        'deskripsi'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedules()
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    /**
     * PBI18 – Sertifikasi praktik (STR/SIP).
     */
    public function certifications()
    {
        return $this->hasMany(DoctorCertification::class);
    }

    /**
     * Dokter yang punya minimal satu sertifikat terverifikasi dan masih berlaku.
     */
    public function scopeTerverifikasi($query)
    {
        return $query->whereHas('certifications', function ($q) {
            $q->where('status', DoctorCertification::STATUS_VERIFIED)
                ->whereDate('tanggal_berlaku', '>=', now()->toDateString());
        });
    }

    public function punyaSertifikasiTerverifikasi(): bool
    {
        return $this->certifications()
            ->where('status', DoctorCertification::STATUS_VERIFIED)
            ->whereDate('tanggal_berlaku', '>=', now()->toDateString())
            ->exists();
    }
}
