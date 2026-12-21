@extends('layouts.app')

@section('title', 'Rekapitulasi & Laporan Kunjungan')

@section('content')
<div class="py-2">
    {{-- Header Halaman --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-bar-chart-line me-2" style="color: #005954;"></i>Rekapitulasi &amp; Laporan Kunjungan
            </h4>
            <p class="text-muted small mb-0">
                Pantau statistik kunjungan antrean harian maupun bulanan per poli dan dokter.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background-color: #d1f4ed; color: #005954; font-size: 0.8rem;">
                <i class="bi bi-calendar3 me-1"></i> Periode: {{ $periode['label_periode'] }}
            </span>
            <a id="btn-export-csv"
               href="{{ route('admin.laporan.export', request()->query()) }}"
               class="btn btn-sm fw-semibold text-white rounded-pill px-3 py-2"
               style="background-color: #005954;">
                <i class="bi bi-download me-1"></i> Export CSV
            </a>
        </div>
    </div>

    {{-- Alert Error Validasi --}}
    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-5 mt-1"></i>
                <div>
                    <div class="fw-bold mb-1">Filter periode tidak valid</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- 4 Kartu Statistik Ringkasan --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card-mockup h-100 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Total Kunjungan</span>
                    <div class="rounded-3 p-2" style="background-color: #d1f4ed; color: #005954;">
                        <i class="bi bi-clipboard2-data fs-5"></i>
                    </div>
                </div>
                <h2 id="stat-total" class="fw-bold text-dark mb-0">{{ $summary['total'] }}</h2>
                <small class="text-muted">Selesai, Dilewati &amp; Dibatalkan</small>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card-mockup h-100 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Selesai</span>
                    <div class="rounded-3 p-2 bg-success-subtle text-success">
                        <i class="bi bi-check-circle fs-5"></i>
                    </div>
                </div>
                <h2 id="stat-selesai" class="fw-bold text-success mb-0">{{ $summary['selesai'] }}</h2>
                <small class="text-muted">Status completed</small>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card-mockup h-100 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Dilewati</span>
                    <div class="rounded-3 p-2 bg-warning-subtle text-warning">
                        <i class="bi bi-skip-forward-circle fs-5"></i>
                    </div>
                </div>
                <h2 id="stat-dilewati" class="fw-bold text-warning mb-0">{{ $summary['dilewati'] }}</h2>
                <small class="text-muted">Status skipped</small>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="card-mockup h-100 p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold text-uppercase">Dibatalkan</span>
                    <div class="rounded-3 p-2 bg-danger-subtle text-danger">
                        <i class="bi bi-x-circle fs-5"></i>
                    </div>
                </div>
                <h2 id="stat-dibatalkan" class="fw-bold text-danger mb-0">{{ $summary['dibatalkan'] }}</h2>
                <small class="text-muted">Status cancelled</small>
            </div>
        </div>
    </div>

    {{-- Panel Filter Laporan --}}
    <div class="card-mockup p-4 mb-4">
        <form id="filter-laporan-form" method="GET" action="{{ route('admin.laporan.index') }}">
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="poli_id" class="form-label small fw-semibold text-muted mb-1">Poli</label>
                    <select name="poli_id" id="poli_id" class="form-select form-select-sm">
                        <option value="">Semua Poli</option>
                        @foreach ($polis as $poli)
                            <option value="{{ $poli->id }}" {{ (string) ($filters['poli_id'] ?? '') === (string) $poli->id ? 'selected' : '' }}>
                                {{ $poli->nama_poli }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <label for="bulan" class="form-label small fw-semibold text-muted mb-1">Bulan</label>
                    <select name="bulan" id="bulan" class="form-select form-select-sm">
                        @php
                            $namaBulan = [
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                            ];
                            $selectedBulan = (int) ($filters['bulan'] ?? $periode['bulan']);
                        @endphp
                        @foreach ($namaBulan as $num => $label)
                            <option value="{{ $num }}" {{ $selectedBulan === $num ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-1">
                    <label for="tahun" class="form-label small fw-semibold text-muted mb-1">Tahun</label>
                    <input type="number" name="tahun" id="tahun" min="2000" max="2100"
                           value="{{ $filters['tahun'] ?? $periode['tahun'] }}"
                           class="form-control form-control-sm">
                </div>

                <div class="col-6 col-md-2">
                    <label for="tanggal_awal" class="form-label small fw-semibold text-muted mb-1">Tanggal Awal</label>
                    <input type="date" name="tanggal_awal" id="tanggal_awal"
                           value="{{ $filters['tanggal_awal'] ?? '' }}"
                           class="form-control form-control-sm">
                </div>

                <div class="col-6 col-md-2">
                    <label for="tanggal_akhir" class="form-label small fw-semibold text-muted mb-1">Tanggal Akhir</label>
                    <input type="date" name="tanggal_akhir" id="tanggal_akhir"
                           value="{{ $filters['tanggal_akhir'] ?? '' }}"
                           class="form-control form-control-sm">
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm text-white fw-semibold flex-grow-1" style="background-color: #005954;">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('admin.laporan.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                        Reset
                    </a>
                </div>
            </div>
            <div class="form-text small text-muted mt-2">
                <i class="bi bi-info-circle me-1"></i> Isi <strong>Tanggal Awal &amp; Tanggal Akhir</strong> untuk memfilter rentang harian; kosongkan keduanya untuk menggunakan filter <strong>Bulan &amp; Tahun</strong>.
            </div>
        </form>
    </div>

    {{-- Tabel Rekapitulasi Per Poli & Dokter --}}
    <div class="card-mockup overflow-hidden">
        <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold text-dark mb-0">Rekapitulasi Kunjungan per Poli &amp; Dokter</h6>
            <span class="text-muted small">{{ $rows->count() }} baris data</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-mockup align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width: 50px;">No</th>
                        <th>Poli</th>
                        <th>Dokter</th>
                        <th class="text-center">Selesai</th>
                        <th class="text-center">Dilewati</th>
                        <th class="text-center">Dibatalkan</th>
                        <th class="text-center pe-4">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $idx => $row)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $idx + 1 }}</td>
                            <td class="fw-semibold text-dark">{{ $row->poli_nama }}</td>
                            <td>{{ $row->dokter_nama }}</td>
                            <td class="text-center">
                                <span class="badge bg-success-subtle text-success rounded-pill px-2">{{ $row->selesai }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning-subtle text-warning rounded-pill px-2">{{ $row->dilewati }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2">{{ $row->dibatalkan }}</span>
                            </td>
                            <td class="text-center pe-4 fw-bold text-dark">{{ $row->total }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                Belum ada data kunjungan pada periode yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rows->isNotEmpty())
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="3" class="ps-4 text-end">Total Keseluruhan</td>
                            <td class="text-center text-success">{{ $summary['selesai'] }}</td>
                            <td class="text-center text-warning">{{ $summary['dilewati'] }}</td>
                            <td class="text-center text-danger">{{ $summary['dibatalkan'] }}</td>
                            <td class="text-center pe-4 text-dark">{{ $summary['total'] }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
