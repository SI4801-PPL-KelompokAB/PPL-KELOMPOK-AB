<?php

namespace App\Http\Controllers;

use App\Exceptions\AturanBisnisException;
use App\Http\Requests\Dokter\StoreVisitNoteRequest;
use App\Models\Doctor;
use App\Models\Queue;
use App\Services\CatatanKunjunganService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI19 (SPK-48): Pencatatan Ringkasan Kunjungan & Tindak Lanjut Pasien oleh Dokter.
 */
class DokterCatatanKunjunganController extends Controller
{
    public function __construct(private CatatanKunjunganService $catatanService) {}

    /**
     * Halaman "Pasien Hari Ini": daftar antrean pada jadwal praktik dokter yang login.
     */
    public function index(Request $request): View
    {
        $doctor = $this->dokterLogin($request);

        $filter = $request->validate(
            ['tanggal' => ['nullable', 'date']],
            ['tanggal.date' => 'Format tanggal tidak valid']
        );
        $tanggal = Carbon::parse($filter['tanggal'] ?? today())->toDateString();

        $antreans = Queue::with(['patientProfile.user', 'doctorSchedule.poli', 'visitNote'])
            ->whereHas('doctorSchedule', fn ($query) => $query->where('doctor_id', $doctor->id))
            ->whereDate('tanggal_antrean', $tanggal)
            ->orderBy('doctor_schedule_id')
            ->orderBy('nomor_antrean')
            ->get();

        $ringkasan = [
            'total' => $antreans->count(),
            'dilayani' => $antreans->filter(fn (Queue $antrean) => $antrean->bisaDicatat())->count(),
            'dicatat' => $antreans->filter(fn (Queue $antrean) => $antrean->visitNote !== null)->count(),
        ];

        return view('dokter.antrean.index', compact('antreans', 'tanggal', 'ringkasan'));
    }

    /**
     * Form Catatan Kunjungan. Kalau catatan sudah ada, form tampil terisi untuk diubah.
     */
    public function edit(Request $request, Queue $queue): View|RedirectResponse
    {
        $this->pastikanAntreanMilikDokter($request, $queue);

        try {
            $this->catatanService->pastikanBisaDicatat($queue);
        } catch (AturanBisnisException $exception) {
            return $this->kembaliKeDaftar($queue, $exception->getMessage());
        }

        $queue->load(['patientProfile.user', 'doctorSchedule.poli', 'visitNote']);

        return view('dokter.antrean.catatan', [
            'queue' => $queue,
            'catatan' => $queue->visitNote,
        ]);
    }

    /**
     * Simpan catatan baru atau perbarui catatan lama (satu antrean = satu catatan).
     */
    public function simpan(StoreVisitNoteRequest $request, Queue $queue): RedirectResponse
    {
        $doctor = $this->pastikanAntreanMilikDokter($request, $queue);

        try {
            $this->catatanService->simpan($doctor, $queue, $request->validated());
        } catch (AturanBisnisException $exception) {
            return $this->kembaliKeDaftar($queue, $exception->getMessage());
        }

        return redirect()
            ->route('dokter.antrean.index', ['tanggal' => $queue->tanggal_antrean->toDateString()])
            ->with('sukses', 'Catatan kunjungan berhasil disimpan.');
    }

    /**
     * Profil dokter milik user yang login. Akun dokter tanpa profil dokter ditolak.
     */
    private function dokterLogin(Request $request): Doctor
    {
        $doctor = $request->user()->doctor;

        abort_if(! $doctor, 403, 'Profil dokter tidak ditemukan.');

        return $doctor;
    }

    /**
     * Antrean harus berasal dari jadwal praktik dokter yang login.
     */
    private function pastikanAntreanMilikDokter(Request $request, Queue $queue): Doctor
    {
        $doctor = $this->dokterLogin($request);

        abort_if(
            (int) $queue->doctorSchedule?->doctor_id !== $doctor->id,
            403,
            'Antrean ini bukan dari jadwal praktik Anda.'
        );

        return $doctor;
    }

    private function kembaliKeDaftar(Queue $queue, string $pesan): RedirectResponse
    {
        return redirect()
            ->route('dokter.antrean.index', ['tanggal' => $queue->tanggal_antrean->toDateString()])
            ->withErrors(['catatan' => $pesan]);
    }
}
