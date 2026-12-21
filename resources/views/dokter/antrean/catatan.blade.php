@extends('layouts.app')

@section('title', 'Catatan Kunjungan')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <a href="{{ route('dokter.antrean.index', ['tanggal' => $queue->tanggal_antrean->toDateString()]) }}" class="btn btn-outline-secondary btn-sm mb-3">
            <i class="bi bi-arrow-left me-1"></i> Pasien Hari Ini
        </a>

        <div class="card-mockup">
            <div class="card-mockup-header">
                <h5 class="fw-bold text-dark mb-2">{{ $catatan ? 'Ubah Catatan Kunjungan' : 'Catatan Kunjungan' }}</h5>
                <div class="d-flex align-items-center gap-2 flex-wrap small" dusk="info-antrean">
                    <span class="badge-kode">{{ $queue->formatted_nomor }}</span>
                    <span class="fw-semibold text-dark">{{ $queue->patientProfile?->user?->name ?? '-' }}</span>
                    <span class="text-muted">· {{ $queue->doctorSchedule?->poli?->nama_poli ?? '-' }}</span>
                    <span class="text-muted">· {{ $queue->tanggal_antrean->locale('id')->translatedFormat('j F Y') }}</span>
                    <x-badge-antrean :status="$queue->status" />
                </div>
            </div>

            <div class="card-mockup-body">
                <form method="POST" action="{{ route('dokter.antrean.catatan.simpan', $queue) }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="keluhan_singkat" class="form-label fw-semibold">Keluhan Singkat <span class="text-danger">*</span></label>
                        <input type="text" id="keluhan_singkat" name="keluhan_singkat" maxlength="255"
                               value="{{ old('keluhan_singkat', $catatan?->keluhan_singkat) }}"
                               class="form-control @error('keluhan_singkat') is-invalid @enderror"
                               placeholder="Contoh: Demam 3 hari, pusing" dusk="input-keluhan-singkat">
                        @error('keluhan_singkat')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="catatan_anjuran" class="form-label fw-semibold">Catatan Anjuran <span class="text-danger">*</span></label>
                        <textarea id="catatan_anjuran" name="catatan_anjuran" rows="5" maxlength="1000"
                                  class="form-control @error('catatan_anjuran') is-invalid @enderror"
                                  placeholder="Contoh: Minum obat teratur, istirahat cukup, perbanyak minum air putih."
                                  dusk="input-catatan-anjuran">{{ old('catatan_anjuran', $catatan?->catatan_anjuran) }}</textarea>
                        <div class="d-flex justify-content-between">
                            @error('catatan_anjuran')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @else
                                <span></span>
                            @enderror
                            <small class="text-muted"><span id="hitung-anjuran">0</span>/1000</small>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="tanggal_kontrol_ulang" class="form-label fw-semibold">Tanggal Kontrol Ulang <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="date" id="tanggal_kontrol_ulang" name="tanggal_kontrol_ulang"
                               min="{{ today()->toDateString() }}"
                               value="{{ old('tanggal_kontrol_ulang', $catatan?->tanggal_kontrol_ulang?->toDateString()) }}"
                               class="form-control @error('tanggal_kontrol_ulang') is-invalid @enderror"
                               style="max-width: 240px;" dusk="input-tanggal-kontrol">
                        @error('tanggal_kontrol_ulang')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('dokter.antrean.index', ['tanggal' => $queue->tanggal_antrean->toDateString()]) }}" class="btn btn-outline-secondary" dusk="tombol-batal">Batal</a>
                        <button type="submit" class="btn btn-app-primary px-4" dusk="tombol-simpan-catatan">
                            <i class="bi bi-save me-1"></i> Simpan Catatan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Penghitung karakter catatan anjuran
    (function () {
        const input = document.getElementById('catatan_anjuran');
        const hitung = document.getElementById('hitung-anjuran');
        const perbarui = () => { hitung.textContent = input.value.length; };
        input.addEventListener('input', perbarui);
        perbarui();
    })();
</script>
@endpush