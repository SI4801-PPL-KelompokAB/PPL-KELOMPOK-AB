<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Queue extends Model
{
    public const STATUS_WAITING = 'waiting';

    public const STATUS_CALLED = 'called';

    public const STATUS_SERVING = 'serving';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_SKIPPED = 'skipped';

    public const ACTIVE_STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_CALLED,
        self::STATUS_SERVING,
    ];

    // Tipe antrean: online (PBI09) dan walk-in yang diinput admin (PBI14)
    public const TIPE_ONLINE = 'ONLINE';

    public const TIPE_MANUAL = 'MANUAL';

    protected $fillable = [
        'patient_profile_id',
        'doctor_schedule_id',
        'tipe',
        'nama_pasien_manual',
        'dibuat_oleh',
        'tanggal_antrean',
        'nomor_antrean',
        'status',
    ];

    protected $attributes = [
        'tipe' => self::TIPE_ONLINE,
    ];

    protected $casts = [
        'tanggal_antrean' => 'date',
        'nomor_antrean' => 'integer',
    ];

    public function patientProfile()
    {
        return $this->belongsTo(PatientProfile::class);
    }

    public function doctorSchedule()
    {
        return $this->belongsTo(DoctorSchedule::class);
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isManual(): bool
    {
        return $this->tipe === self::TIPE_MANUAL;
    }

    /**
     * Nama pasien untuk ditampilkan: dari akun bila ada, atau nama walk-in yang diinput admin.
     */
    public function getNamaPasienAttribute(): string
    {
        return $this->patientProfile?->user?->name ?? $this->nama_pasien_manual ?? '-';
    }

    public function getFormattedNomorAttribute(): string
    {
        return str_pad($this->nomor_antrean, 3, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'Menunggu',
            self::STATUS_CALLED => 'Dipanggil',
            self::STATUS_SERVING => 'Sedang Dilayani',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_SKIPPED => 'Dilewati',
            default => ucfirst($this->status),
        };
    }
}
