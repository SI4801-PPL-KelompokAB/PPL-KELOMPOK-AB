<?php

namespace App\Services;

use App\Exceptions\AturanBisnisException;
use App\Models\Doctor;
use App\Models\Queue;
use App\Models\VisitNote;

/**
 * PBI19 (SPK-48): Aturan bisnis catatan ringkasan kunjungan.
 */
class CatatanKunjunganService
{
    public const PESAN_STATUS_DITOLAK = 'Catatan hanya dapat dibuat untuk antrean yang sedang atau telah dilayani';

    /**
     * Pastikan antrean boleh diberi catatan (status serving atau completed).
     *
     * @throws AturanBisnisException
     */
    public function pastikanBisaDicatat(Queue $queue): void
    {
        if (! $queue->bisaDicatat()) {
            throw new AturanBisnisException(self::PESAN_STATUS_DITOLAK);
        }
    }

    /**
     * Simpan catatan baru atau perbarui catatan lama (satu antrean = satu catatan).
     * doctor_id dan queue_id selalu diambil dari server, bukan dari input form.
     *
     * @param  array{keluhan_singkat: string, catatan_anjuran: string, tanggal_kontrol_ulang?: string|null}  $data
     *
     * @throws AturanBisnisException
     */
    public function simpan(Doctor $doctor, Queue $queue, array $data): VisitNote
    {
        $this->pastikanBisaDicatat($queue);

        return VisitNote::updateOrCreate(
            ['queue_id' => $queue->id],
            [
                'doctor_id' => $doctor->id,
                'keluhan_singkat' => $data['keluhan_singkat'],
                'catatan_anjuran' => $data['catatan_anjuran'],
                'tanggal_kontrol_ulang' => $data['tanggal_kontrol_ulang'] ?? null,
            ]
        );
    }
}
