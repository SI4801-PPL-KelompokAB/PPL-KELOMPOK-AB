@extends('layouts.app')

@section('title', 'Pasien Hari Ini')

@section('content')
<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div>
        <h2 class="h4 mb-1 text-dark fw-bold">Pasien Hari Ini</h2>
        <p class="text-muted small mb-0">
            Antrean pada jadwal praktik Anda ·
            <span dusk="tanggal-antrean">{{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j F Y') }}</span>
        </p>
    </div>

    {{-- Filter tanggal --}}
    <form method="GET" action="{{ route('dokter.antrean.index') }}" class="d-flex gap-2 m-0">
        <input type="date" name="tanggal" value="{{ $tanggal }}" class="form-control form-control-sm" dusk="filter-tanggal">
        <button type="submit" class="btn btn-app-primary btn-sm px-3" dusk="tombol-filter">Tampilkan</button>
    </form>
</div>

{{-- Ringkasan --}}
<div class="row g-3 mb-4">
    @foreach (['total' => 'Total Pasien', 'dilayani' => 'Dilayani / Selesai', 'dicatat' => 'Sudah Dicatat'] as $key => $nama)
        <div class="col-4">
            <div class="card-mockup p-3 text-center h-100">
                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem;">{{ $nama }}</small>
                <div class="fs-3 fw-bold" style="color: var(--app-primary);" dusk="jumlah-{{ $key }}">{{ $ringkasan[$key] }}</div>
            </div>
        </div>
    @endforeach
</div>

{{-- Daftar antrean --}}
<div class="card-mockup">
    <div class="card-mockup-header">
        <h6 class="fw-bold text-dark mb-0">Daftar antrean pasien</h6>
    </div>
    <div class="card-mockup-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0" dusk="tabel-pasien-hari-ini">
                <thead class="table-light small text-muted">
                    <tr>
                        <th class="ps-3">No. Antrean</th>
                        <th>Nama Pasien</th>
                        <th class="d-none d-md-table-cell">Poli · Jam</th>
                        <th>Status</th>
                        <th>Catatan</th>
                        <th class="text-end pe-3">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($antreans as $antrean)
                        <tr dusk="antrean-{{ $antrean->id }}">
                            <td class="ps-3"><span class="badge-kode">{{ $antrean->formatted_nomor }}</span></td>
                            <td class="fw-semibold text-dark text-nowrap">{{ $antrean->patientProfile?->user?->name ?? '-' }}</td>
                            <td class="small text-muted text-nowrap d-none d-md-table-cell">
                                {{ $antrean->doctorSchedule?->poli?->nama_poli ?? '-' }} ·
                                {{ \Carbon\Carbon::parse($antrean->doctorSchedule?->jam_mulai)->format('H:i') }}–{{ \Carbon\Carbon::parse($antrean->doctorSchedule?->jam_selesai)->format('H:i') }}
                            </td>
                            <td><x-badge-antrean :status="$antrean->status" /></td>
                            <td dusk="status-catatan-{{ $antrean->id }}">
                                @if ($antrean->visitNote)
                                    <span class="text-success fw-semibold small"><i class="bi bi-check-circle-fill me-1"></i>Ada</span>
                                @else
                                    <span class="text-muted">–</span>
                                @endif
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                @if ($antrean->bisaDicatat())
                                    @if ($antrean->visitNote)
                                        <a href="{{ route('dokter.antrean.catatan', $antrean) }}" class="btn-action-outline" dusk="tombol-catatan-{{ $antrean->id }}">
                                            <i class="bi bi-pencil-square me-1"></i> Ubah Catatan
                                        </a>
                                    @else
                                        <a href="{{ route('dokter.antrean.catatan', $antrean) }}" class="btn btn-app-primary btn-sm" dusk="tombol-catatan-{{ $antrean->id }}">
                                            <i class="bi bi-journal-plus me-1"></i> Isi Catatan
                                        </a>
                                    @endif
                                @else
                                    <button type="button" class="btn btn-secondary btn-sm" disabled
                                            title="Catatan hanya untuk antrean yang sedang atau telah dilayani"
                                            dusk="tombol-catatan-{{ $antrean->id }}">
                                        Isi Catatan
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4" dusk="antrean-kosong">
                                Belum ada antrean pasien pada tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection