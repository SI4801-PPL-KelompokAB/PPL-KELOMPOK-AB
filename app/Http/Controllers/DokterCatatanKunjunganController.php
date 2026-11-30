<?php

namespace App\Http\Controllers;

use App\Http\Requests\Dokter\StoreVisitNoteRequest;
use App\Models\Doctor;
use App\Models\Queue;
use App\Models\VisitNote;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * PBI19 (SPK-48): Pencatatan Ringkasan Kunjungan & Tindak Lanjut Pasien oleh Dokter.
 */
class DokterCatatanKunjunganController extends Controller
{
    private const PESAN_STATUS_DITOLAK = 'Catatan hanya dapat dibuat untuk antrean yang sedang atau telah dilayani';

    /**
     * Halaman "Pasien Hari Ini": daftar antrean pada jadwal praktik dokter yang login.
     */
    public function index(Request $request)
    {
        $doctor = $this->dokterLogin($request);

        try {
            $tanggal = Carbon::parse($request->query('tanggal', today()))->toDateString();
        } catch (\Exception $e) {
            $tanggal = today()->toDateString();
        }

        $antreans = Queue::with(['patientProfile.user', 'doctorSchedule.poli', 'visitNote'])
            ->whereHas('doctorSchedule', fn ($q) => $q->where('doctor_id', $doctor->id))
            ->whereDate('tanggal_antrean', $tanggal)
            ->orderBy('doctor_schedule_id')
            ->orderBy('nomor_antrean')
            ->get();

        $ringkasan = [
            'total' => $antreans->count(),
            'dilayani' => $antreans->filter(fn (Queue $q) => $q->bisaDicatat())->count(),
            'dicatat' => $antreans->filter(fn (Queue $q) => $q->visitNote !== null)->count(),
        ];

        return view('dokter.antrean.index', compact('antreans', 'tanggal', 'ringkasan'));
    }

    /**
     * Form Catatan Kunjungan. Kalau catatan sudah ada, form tampil terisi untuk diubah.
     */
    public function edit(Request $request, Queue $queue)
    {
        $this->pastikanAntreanMilikDokter($request, $queue);

        if (! $queue->bisaDicatat()) {
            return $this->tolakStatus($queue);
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
    public function simpan(StoreVisitNoteRequest $request, Queue $queue)
    {
        $doctor = $this->pastikanAntreanMilikDokter($request, $queue);

        if (! $queue->bisaDicatat()) {
            return $this->tolakStatus($queue);
        }

        VisitNote::updateOrCreate(
            ['queue_id' => $queue->id],
            [
                'doctor_id' => $doctor->id,
                'keluhan_singkat' => $request->validated('keluhan_singkat'),
                'catatan_anjuran' => $request->validated('catatan_anjuran'),
                'tanggal_kontrol_ulang' => $request->validated('tanggal_kontrol_ulang'),
            ]
        );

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

    private function tolakStatus(Queue $queue)
    {
        return redirect()
            ->route('dokter.antrean.index', ['tanggal' => $queue->tanggal_antrean->toDateString()])
            ->withErrors(['catatan' => self::PESAN_STATUS_DITOLAK]);
    }
}