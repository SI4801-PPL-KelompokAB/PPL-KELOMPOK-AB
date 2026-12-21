<?php

namespace App\Services;

use App\Models\Queue;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LaporanKunjunganService
{
    /**
     * Tentukan rentang tanggal periode laporan (mode harian atau bulanan).
     *
     * @return array{
     *     mode: string,
     *     tanggal_awal: Carbon,
     *     tanggal_akhir: Carbon,
     *     bulan: int,
     *     tahun: int,
     *     label_periode: string
     * }
     */
    public function resolvePeriode(array $filters): array
    {
        $tanggalAwal = $filters['tanggal_awal'] ?? null;
        $tanggalAkhir = $filters['tanggal_akhir'] ?? null;

        if (! empty($tanggalAwal) || ! empty($tanggalAkhir)) {
            $start = ! empty($tanggalAwal)
                ? Carbon::parse($tanggalAwal)->startOfDay()
                : Carbon::parse($tanggalAkhir)->startOfDay();
            $end = ! empty($tanggalAkhir)
                ? Carbon::parse($tanggalAkhir)->startOfDay()
                : $start->copy();

            return [
                'mode' => 'harian',
                'tanggal_awal' => $start,
                'tanggal_akhir' => $end,
                'bulan' => (int) $start->month,
                'tahun' => (int) $start->year,
                'label_periode' => $start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y'),
            ];
        }

        $now = Carbon::now();
        $bulan = isset($filters['bulan']) && $filters['bulan'] !== '' ? (int) $filters['bulan'] : (int) $now->month;
        $tahun = isset($filters['tahun']) && $filters['tahun'] !== '' ? (int) $filters['tahun'] : (int) $now->year;

        $start = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        return [
            'mode' => 'bulanan',
            'tanggal_awal' => $start,
            'tanggal_akhir' => $end,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'label_periode' => $start->translatedFormat('F Y'),
        ];
    }

    /**
     * Ambil data rekapitulasi kunjungan per poli dan dokter beserta ringkasan total.
     *
     * @return array{
     *     rows: Collection,
     *     summary: array{total: int, selesai: int, dilewati: int, dibatalkan: int},
     *     periode: array
     * }
     */
    public function getRekap(array $filters, ?int $cabangId = null): array
    {
        $periode = $this->resolvePeriode($filters);
        $poliId = ! empty($filters['poli_id']) ? (int) $filters['poli_id'] : null;

        $rows = DB::table('queues')
            ->join('doctor_schedules', 'queues.doctor_schedule_id', '=', 'doctor_schedules.id')
            ->join('polis', 'doctor_schedules.poli_id', '=', 'polis.id')
            ->join('doctors', 'doctor_schedules.doctor_id', '=', 'doctors.id')
            ->join('users', 'doctors.user_id', '=', 'users.id')
            ->whereBetween('queues.tanggal_antrean', [
                $periode['tanggal_awal']->toDateString(),
                $periode['tanggal_akhir']->toDateString(),
            ])
            ->whereIn('queues.status', Queue::REKAP_STATUSES)
            ->when($cabangId !== null, fn ($q) => $q->where('polis.klinik_cabang_id', $cabangId))
            ->when($poliId !== null, fn ($q) => $q->where('polis.id', $poliId))
            ->groupBy('polis.id', 'polis.nama_poli', 'doctors.id', 'users.name')
            ->orderBy('polis.nama_poli')
            ->orderBy('users.name')
            ->select([
                'polis.id as poli_id',
                'polis.nama_poli as poli_nama',
                'doctors.id as doctor_id',
                'users.name as dokter_nama',
                DB::raw("SUM(CASE WHEN queues.status = 'completed' THEN 1 ELSE 0 END) as selesai"),
                DB::raw("SUM(CASE WHEN queues.status = 'skipped' THEN 1 ELSE 0 END) as dilewati"),
                DB::raw("SUM(CASE WHEN queues.status = 'cancelled' THEN 1 ELSE 0 END) as dibatalkan"),
                DB::raw('COUNT(queues.id) as total'),
            ])
            ->get()
            ->map(function ($row) {
                $row->selesai = (int) $row->selesai;
                $row->dilewati = (int) $row->dilewati;
                $row->dibatalkan = (int) $row->dibatalkan;
                $row->total = (int) $row->total;

                return $row;
            });

        $summary = [
            'selesai' => $rows->sum('selesai'),
            'dilewati' => $rows->sum('dilewati'),
            'dibatalkan' => $rows->sum('dibatalkan'),
            'total' => $rows->sum('total'),
        ];

        return [
            'rows' => $rows,
            'summary' => $summary,
            'periode' => $periode,
        ];
    }
}
