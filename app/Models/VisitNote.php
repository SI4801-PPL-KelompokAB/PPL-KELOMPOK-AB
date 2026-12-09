<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PBI19 (SPK-48): Catatan ringkasan kunjungan dari dokter untuk satu tiket antrean.
 */
class VisitNote extends Model
{
    protected $fillable = [
        'queue_id',
        'doctor_id',
        'keluhan_singkat',
        'catatan_anjuran',
        'tanggal_kontrol_ulang',
    ];

    protected $casts = [
        'tanggal_kontrol_ulang' => 'date',
    ];

    public function queue(): BelongsTo
    {
        return $this->belongsTo(Queue::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
