<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorCertification extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_REJECTED = 'rejected';

    public const JENIS_STR = 'STR';
    public const JENIS_SIP = 'SIP';

    public const DAFTAR_JENIS = [self::JENIS_STR, self::JENIS_SIP];

    protected $fillable = [
        'doctor_id',
        'jenis',
        'nomor',
        'tanggal_berlaku',
        'file_path',
        'status',
        'catatan_admin',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_berlaku' => 'date',
        'verified_at' => 'datetime',
    ];

    // ──────────────────────────────────────────
    // Relasi
    // ──────────────────────────────────────────

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    // ──────────────────────────────────────────
    // Scope
    // ──────────────────────────────────────────

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeTerverifikasi($query)
    {
        return $query->where('status', self::STATUS_VERIFIED);
    }

    public function scopeDitolak($query)
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    /**
     * Sertifikat yang masih berlaku (tanggal berlaku belum lewat).
     */
    public function scopeMasihBerlaku($query)
    {
        return $query->whereDate('tanggal_berlaku', '>=', Carbon::today());
    }

    // ──────────────────────────────────────────
    // Helper
    // ──────────────────────────────────────────

    public function masihBerlaku(): bool
    {
        return $this->tanggal_berlaku->gte(Carbon::today());
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu Verifikasi',
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function kelasBadgeStatus(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
            self::STATUS_VERIFIED => 'bg-success-subtle text-success-emphasis border-success-subtle',
            self::STATUS_REJECTED => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
            default => 'bg-light text-secondary border',
        };
    }
}
