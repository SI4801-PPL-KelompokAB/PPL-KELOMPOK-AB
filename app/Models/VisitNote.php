<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    public function queue()
    {
        return $this->belongsTo(Queue::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }
}