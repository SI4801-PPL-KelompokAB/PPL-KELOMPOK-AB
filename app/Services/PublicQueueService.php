<?php

namespace App\Services;

use App\Models\DoctorSchedule;
use App\Models\KlinikCabang;
use App\Models\Poli;
use App\Models\Queue;
use Carbon\Carbon;

class PublicQueueService
{
    /**
     * Mengambil data lengkap papan antrean publik ruang tunggu untuk hari ini.
     * Tidak menyertakan data identitas sensitif pasien demi privasi ruang tunggu.
     */
    public function getBoardData(?int $cabangId = null, ?int $poliId = null): array
    {
        $now = Carbon::now();
        $today = $now->toDateString();
        $hariIni = QueueService::hariDariTanggal($today);

        $cabangs = KlinikCabang::where('status', true)
            ->orderBy('nama_cabang')
            ->get(['id', 'nama_cabang', 'alamat', 'nomor_telepon']);

        $selectedCabang = $cabangId
            ? $cabangs->firstWhere('id', $cabangId)
            : null;

        $poliOptionsQuery = Poli::withoutGlobalScopes()
            ->where('status', true)
            ->orderBy('nama_poli');

        if ($selectedCabang) {
            $poliOptionsQuery->where('klinik_cabang_id', $selectedCabang->id);
        }

        $poliOptions = $poliOptionsQuery->get(['id', 'klinik_cabang_id', 'kode_poli', 'nama_poli']);

        $selectedPoli = $poliId
            ? $poliOptions->firstWhere('id', $poliId)
            : null;

        $displayedPolis = $selectedPoli
            ? $poliOptions->where('id', $selectedPoli->id)->values()
            : $poliOptions;

        $displayedPoliIds = $displayedPolis->pluck('id')->all();

        $schedulesByPoli = collect();
        $queuesByPoli = collect();

        if (! empty($displayedPoliIds)) {
            $schedulesByPoli = DoctorSchedule::with('doctor.user:id,name')
                ->whereIn('poli_id', $displayedPoliIds)
                ->where('hari', $hariIni)
                ->where('status', true)
                ->orderBy('jam_mulai')
                ->get()
                ->groupBy('poli_id');

            $queuesByPoli = Queue::with(['doctorSchedule.doctor.user:id,name', 'doctorSchedule.poli:id,kode_poli,nama_poli'])
                ->whereDate('tanggal_antrean', $today)
                ->whereHas('doctorSchedule', function ($query) use ($displayedPoliIds) {
                    $query->whereIn('poli_id', $displayedPoliIds);
                })
                ->orderBy('nomor_antrean')
                ->get()
                ->groupBy(fn (Queue $queue) => $queue->doctorSchedule?->poli_id);
        }

        $poliCards = [];
        $spotlightQueues = [];
        $totalCalled = 0;
        $totalServing = 0;
        $totalWaiting = 0;
        $totalCompleted = 0;

        foreach ($displayedPolis as $poli) {
            $poliSchedules = $schedulesByPoli->get($poli->id, collect());
            $poliQueues = $queuesByPoli->get($poli->id, collect());

            $called = $poliQueues
                ->where('status', Queue::STATUS_CALLED)
                ->sortByDesc(fn (Queue $q) => [$q->updated_at?->timestamp ?? 0, $q->nomor_antrean])
                ->values();

            $serving = $poliQueues
                ->where('status', Queue::STATUS_SERVING)
                ->sortByDesc(fn (Queue $q) => [$q->updated_at?->timestamp ?? 0, $q->nomor_antrean])
                ->values();

            $waiting = $poliQueues
                ->where('status', Queue::STATUS_WAITING)
                ->sortBy('nomor_antrean')
                ->values();

            $completedCount = $poliQueues->where('status', Queue::STATUS_COMPLETED)->count();
            $skippedCount = $poliQueues->where('status', Queue::STATUS_SKIPPED)->count();

            $totalCalled += $called->count();
            $totalServing += $serving->count();
            $totalWaiting += $waiting->count();
            $totalCompleted += $completedCount;

            $formatQueueItem = function (Queue $queue) use ($poli): array {
                return [
                    'id' => $queue->id,
                    'nomor_antrean' => $queue->nomor_antrean,
                    'formatted_nomor' => $queue->formatted_nomor,
                    'status' => $queue->status,
                    'status_label' => $queue->status_label,
                    'poli_id' => $poli->id,
                    'kode_poli' => $poli->kode_poli ?: '-',
                    'nama_poli' => $poli->nama_poli,
                    'dokter' => $queue->doctorSchedule?->doctor?->user?->name ?? 'Dokter Jaga',
                    'jam_praktik' => $queue->doctorSchedule
                        ? substr($queue->doctorSchedule->jam_mulai, 0, 5).' - '.substr($queue->doctorSchedule->jam_selesai, 0, 5)
                        : null,
                    'updated_at_ts' => $queue->updated_at?->timestamp ?? 0,
                    'updated_at_time' => $queue->updated_at?->format('H:i') ?? '',
                ];
            };

            $calledItems = $called->map($formatQueueItem)->values()->all();
            $servingItems = $serving->map($formatQueueItem)->values()->all();
            $activeItems = array_merge($calledItems, $servingItems);

            foreach ($activeItems as $activeItem) {
                $spotlightQueues[] = $activeItem;
            }

            $primaryCalled = $calledItems[0] ?? null;
            $primaryServing = $servingItems[0] ?? null;
            $highlight = $primaryCalled ?? $primaryServing;

            $doctorsToday = $poliSchedules->map(function (DoctorSchedule $schedule) {
                return [
                    'name' => $schedule->doctor?->user?->name ?? '-',
                    'jam' => substr($schedule->jam_mulai, 0, 5).' - '.substr($schedule->jam_selesai, 0, 5),
                ];
            })->values()->all();

            $poliCards[] = [
                'id' => $poli->id,
                'kode_poli' => $poli->kode_poli ?: '-',
                'nama_poli' => $poli->nama_poli,
                'highlight' => $highlight,
                'called' => $calledItems,
                'serving' => $servingItems,
                'next_waiting' => $waiting->take(5)->map($formatQueueItem)->values()->all(),
                'waiting_count' => $waiting->count(),
                'completed_count' => $completedCount,
                'skipped_count' => $skippedCount,
                'doctors_today' => $doctorsToday,
            ];
        }

        // Urutkan spotlight: status 'called' diprioritaskan paling atas, lalu paling baru diperbarui
        usort($spotlightQueues, function (array $a, array $b) {
            $priorityA = $a['status'] === Queue::STATUS_CALLED ? 0 : 1;
            $priorityB = $b['status'] === Queue::STATUS_CALLED ? 0 : 1;

            if ($priorityA !== $priorityB) {
                return $priorityA <=> $priorityB;
            }

            if ($a['updated_at_ts'] !== $b['updated_at_ts']) {
                return $b['updated_at_ts'] <=> $a['updated_at_ts'];
            }

            return $b['nomor_antrean'] <=> $a['nomor_antrean'];
        });

        $cabangNama = $selectedCabang?->nama_cabang
            ?? ($cabangs->count() === 1 ? $cabangs->first()->nama_cabang : 'Semua Cabang Klinik Bonamu');

        return [
            'clinic_name' => $cabangNama,
            'tanggal' => $today,
            'tanggal_label' => $now->copy()->locale('id')->translatedFormat('l, d F Y'),
            'hari_ini' => ucfirst($hariIni),
            'server_time' => $now->format('H:i:s'),
            'cabangs' => $cabangs->map(fn (KlinikCabang $c) => [
                'id' => $c->id,
                'nama_cabang' => $c->nama_cabang,
            ])->values()->all(),
            'selected_cabang_id' => $selectedCabang?->id,
            'poli_options' => $poliOptions->map(fn (Poli $p) => [
                'id' => $p->id,
                'kode_poli' => $p->kode_poli ?: '-',
                'nama_poli' => $p->nama_poli,
            ])->values()->all(),
            'selected_poli_id' => $selectedPoli?->id,
            'stats' => [
                'total_poli' => count($poliCards),
                'called' => $totalCalled,
                'serving' => $totalServing,
                'waiting' => $totalWaiting,
                'completed' => $totalCompleted,
            ],
            'spotlight' => $spotlightQueues[0] ?? null,
            'active_calls' => array_slice($spotlightQueues, 0, 6),
            'polis' => $poliCards,
        ];
    }
}
