<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Queue extends Model
{
    // daftar konstanta status antrean di database
    public const STATUS_WAITING = 'waiting';

    public const STATUS_CALLED = 'called';

    public const STATUS_SERVING = 'serving';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_SKIPPED = 'skipped';

    public const STATUS_CANCELLED = 'cancelled';

    public const ACTIVE_STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_CALLED,
        self::STATUS_SERVING,
    ];

    public const REKAP_STATUSES = [
        self::STATUS_COMPLETED,
        self::STATUS_SKIPPED,
        self::STATUS_CANCELLED,
    ];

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

    // konversi tipe data otomatis
    protected $casts = [
        'tanggal_antrean' => 'date',
        'nomor_antrean' => 'integer',
    ];

    // relasi antrean ke profil pasien
    public function patientProfile()
    {
        return $this->belongsTo(PatientProfile::class);
    }

    // relasi antrean ke jadwal praktik dokter
    public function doctorSchedule()
    {
        return $this->belongsTo(DoctorSchedule::class);
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    // PBI19 (SPK-48): satu antrean punya satu catatan kunjungan dari dokter
    public function visitNote(): HasOne
    {
        return $this->hasOne(VisitNote::class);
    }

    // PBI19: catatan hanya boleh dibuat untuk antrean yang sedang/telah dilayani
    public function bisaDicatat(): bool
    {
        return in_array($this->status, [self::STATUS_SERVING, self::STATUS_COMPLETED], true);
    }

    // cek apakah antrean ini masih berstatus aktif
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

    // ubah angka nomor antrean (misal 1) jadi format 3 digit (001) untuk tiket
    public function getFormattedNomorAttribute(): string
    {
        return str_pad($this->nomor_antrean, 3, '0', STR_PAD_LEFT);
    }

    // terjemahkan status bahasa inggris di database jadi label bahasa indonesia di layar
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_WAITING => 'Menunggu',
            self::STATUS_CALLED => 'Dipanggil',
            self::STATUS_SERVING => 'Sedang Dilayani',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_SKIPPED => 'Dilewati',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    /**
     * Filter antrean dalam rentang tanggal kunjungan tertentu.
     */
    public function scopeDalamPeriode($query, string $tanggalAwal, string $tanggalAkhir)
    {
        return $query->whereBetween('tanggal_antrean', [$tanggalAwal, $tanggalAkhir]);
    }

    /**
     * Hanya status kunjungan yang dihitung dalam rekapitulasi laporan.
     */
    public function scopeStatusRekap($query)
    {
        return $query->whereIn('status', self::REKAP_STATUSES);
    }
}
