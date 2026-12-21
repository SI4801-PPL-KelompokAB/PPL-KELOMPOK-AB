<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAntreanManualRequest;
use App\Services\QueueService;

/**
 * PBI14 Input Antrean Manual (pasien walk-in) - SPK-42.
 */
class AntreanManualController extends Controller
{
    public function create(QueueService $service)
    {
        $jadwals = $service->jadwalPraktikHariIni();

        return view('admin.antrean.create', compact('jadwals'));
    }

    public function store(StoreAntreanManualRequest $request, QueueService $service)
    {
        try {
            $antrean = $service->buatAntreanManual($request->user(), $request->validated());
        } catch (AturanBisnisException $e) {
            return back()->withInput()->withErrors(['antrean' => $e->getMessage()]);
        }

        $antrean->load('doctorSchedule.doctor.user', 'doctorSchedule.poli');
        $dokter = $antrean->doctorSchedule->doctor->user->name ?? 'dokter';

        return redirect()->route('admin.antrean.index')
            ->with('sukses', "Antrean walk-in berhasil dibuat. Nomor antrean {$antrean->formatted_nomor} untuk {$antrean->nama_pasien} ({$dokter}).");
    }
}
