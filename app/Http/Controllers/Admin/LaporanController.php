<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterLaporanRequest;
use App\Models\Poli;
use App\Services\LaporanKunjunganService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanKunjunganService $laporanService
    ) {}

    /**
     * Tampilkan halaman rekapitulasi & laporan kunjungan antrean harian/bulanan.
     */
    public function index(FilterLaporanRequest $request): View
    {
        $filters = $request->validated();
        $cabangId = $this->resolveCabangId($request);
        $rekap = $this->laporanService->getRekap($filters, $cabangId);
        $polis = Poli::orderBy('nama_poli')->get();

        return view('admin.laporan.index', [
            'rows' => $rekap['rows'],
            'summary' => $rekap['summary'],
            'periode' => $rekap['periode'],
            'polis' => $polis,
            'filters' => $filters,
        ]);
    }

    /**
     * Ekspor data rekapitulasi kunjungan ke file CSV menggunakan streamDownload bawaan Laravel.
     */
    public function export(FilterLaporanRequest $request): StreamedResponse
    {
        $filters = $request->validated();
        $cabangId = $this->resolveCabangId($request);
        $rekap = $this->laporanService->getRekap($filters, $cabangId);
        $periode = $rekap['periode'];

        $suffix = $periode['mode'] === 'harian'
            ? $periode['tanggal_awal']->format('Y-m-d').'-sd-'.$periode['tanggal_akhir']->format('Y-m-d')
            : $periode['tanggal_awal']->format('Y-m');

        $filename = "laporan-kunjungan-{$suffix}.csv";

        return response()->streamDownload(function () use ($rekap) {
            $handle = fopen('php://output', 'w');

            // Tambahkan UTF-8 BOM agar Excel membaca karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Poli', 'Dokter', 'Selesai', 'Dilewati', 'Dibatalkan', 'Total']);

            foreach ($rekap['rows'] as $row) {
                fputcsv($handle, [
                    $row->poli_nama,
                    $row->dokter_nama,
                    $row->selesai,
                    $row->dilewati,
                    $row->dibatalkan,
                    $row->total,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ambil ID cabang admin yang login bila terikat pada satu cabang.
     */
    private function resolveCabangId(FilterLaporanRequest $request): ?int
    {
        $user = $request->user();

        if ($user && $user->isAdmin() && $user->klinik_cabang_id) {
            return (int) $user->klinik_cabang_id;
        }

        return null;
    }
}
