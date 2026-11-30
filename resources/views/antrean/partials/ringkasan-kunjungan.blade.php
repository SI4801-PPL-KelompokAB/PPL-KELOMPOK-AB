{{-- PBI19 (SPK-48): Kartu Ringkasan Kunjungan Dokter di detail antrean pasien --}}
@php($catatan = $queue->visitNote)

@if ($catatan || $queue->bisaDicatat())
    <div class="card border-0 shadow-sm rounded-4 mt-4" style="border-left: 4px solid var(--app-primary) !important;" dusk="ringkasan-kunjungan">
        <div class="card-body p-4">
            <h6 class="fw-bold mb-3" style="color: var(--app-primary);">
                <i class="bi bi-clipboard2-pulse me-1"></i> Ringkasan Kunjungan Dokter
            </h6>

            @if ($catatan)
                <div class="mb-3">
                    <div class="text-muted small fw-semibold">Keluhan</div>
                    <div class="text-dark" dusk="keluhan-singkat">{{ $catatan->keluhan_singkat }}</div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small fw-semibold">Anjuran Dokter</div>
                    <div class="text-dark" style="white-space: pre-line;" dusk="catatan-anjuran">{{ $catatan->catatan_anjuran }}</div>
                </div>

                <div class="p-2 px-3 rounded-3 small mb-3" style="background: var(--app-primary-light);" dusk="tanggal-kontrol">
                    <i class="bi bi-calendar-check me-1"></i>
                    @if ($catatan->tanggal_kontrol_ulang)
                        Kontrol ulang: <strong>{{ $catatan->tanggal_kontrol_ulang->locale('id')->translatedFormat('l, j F Y') }}</strong>
                    @else
                        Tidak ada jadwal kontrol ulang
                    @endif
                </div>

                <small class="text-muted" dusk="pencatat">
                    Dicatat oleh {{ $catatan->doctor?->user?->name ?? '-' }} · {{ $catatan->updated_at->format('d/m/Y H:i') }} WIB
                </small>
            @else
                <div class="alert alert-light border mb-0 small" dusk="catatan-kosong">
                    <i class="bi bi-info-circle me-1"></i> Belum ada catatan dari dokter
                </div>
            @endif
        </div>
    </div>
@endif