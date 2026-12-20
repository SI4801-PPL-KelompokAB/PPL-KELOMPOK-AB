@extends('layouts.app')

@section('title', 'Sertifikasi Praktik Dokter')

@section('content')
<div class="row g-4">
    {{-- Form pengajuan --}}
    <div class="col-lg-5">
        <div class="card-mockup">
            <div class="card-mockup-header">
                <h5 class="fw-bold mb-0 text-dark">Ajukan Sertifikasi</h5>
                <p class="text-muted mb-0 mt-1" style="font-size: 0.8rem;">
                    Unggah dokumen STR/SIP yang masih berlaku.
                </p>
            </div>
            <div class="card-mockup-body">
                <form method="POST"
                      action="{{ route('dokter.sertifikasi.store') }}"
                      enctype="multipart/form-data"
                      dusk="form-sertifikasi">
                    @csrf

                    {{-- Jenis --}}
                    <div class="mb-3">
                        <label for="jenis" class="form-label fw-semibold text-secondary" style="font-size: 0.875rem;">
                            Jenis Sertifikat <span class="text-danger">*</span>
                        </label>
                        <select id="jenis"
                                name="jenis"
                                class="form-select rounded-3 py-2 @error('jenis') is-invalid @enderror"

                                dusk="input-jenis">
                            <option value="" disabled {{ old('jenis') ? '' : 'selected' }}>Pilih jenis</option>
                            <option value="STR" {{ old('jenis') === 'STR' ? 'selected' : '' }}>STR</option>
                            <option value="SIP" {{ old('jenis') === 'SIP' ? 'selected' : '' }}>SIP</option>
                        </select>
                        @error('jenis')
                            <div class="invalid-feedback" dusk="error-jenis">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Nomor --}}
                    <div class="mb-3">
                        <label for="nomor" class="form-label fw-semibold text-secondary" style="font-size: 0.875rem;">
                            Nomor Sertifikat <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="nomor"
                               name="nomor"
                               class="form-control rounded-3 py-2 @error('nomor') is-invalid @enderror"
                               value="{{ old('nomor') }}"
                               placeholder="STR-123456"
                               maxlength="100"

                               dusk="input-nomor">
                        @error('nomor')
                            <div class="invalid-feedback" dusk="error-nomor">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Tanggal berlaku --}}
                    <div class="mb-3">
                        <label for="tanggal_berlaku" class="form-label fw-semibold text-secondary" style="font-size: 0.875rem;">
                            Berlaku Sampai <span class="text-danger">*</span>
                        </label>
                        <input type="date"
                               id="tanggal_berlaku"
                               name="tanggal_berlaku"
                               class="form-control rounded-3 py-2 @error('tanggal_berlaku') is-invalid @enderror"
                               value="{{ old('tanggal_berlaku') }}"

                               dusk="input-tanggal">
                        @error('tanggal_berlaku')
                            <div class="invalid-feedback" dusk="error-tanggal">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- File --}}
                    <div class="mb-3">
                        <label for="file" class="form-label fw-semibold text-secondary" style="font-size: 0.875rem;">
                            Dokumen (PDF/JPG/PNG, maks. 10 MB) <span class="text-danger">*</span>
                        </label>
                        <input type="file"
                               id="file"
                               name="file"
                               class="form-control rounded-3 py-2 @error('file') is-invalid @enderror"
                               accept=".pdf,.jpg,.jpeg,.png"

                               dusk="input-file">
                        <div class="form-text" style="font-size: 0.75rem;">
                            File video dan format lain selain PDF/JPG/JPEG/PNG tidak diizinkan.
                        </div>
                        @error('file')
                            <div class="invalid-feedback" dusk="error-file">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn-app-primary w-100" dusk="btn-ajukan">
                        <i class="bi bi-upload me-1"></i> Ajukan Verifikasi
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Riwayat pengajuan --}}
    <div class="col-lg-7">
        <div class="card-mockup">
            <div class="card-mockup-header d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark">Riwayat Pengajuan</h5>
                <span class="badge bg-light text-secondary border">{{ $certifications->count() }} data</span>
            </div>
            <div class="card-mockup-body p-0">
                <div class="table-responsive">
                    <table class="table table-mockup align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Jenis / Nomor</th>
                                <th>Berlaku Sampai</th>
                                <th>Status</th>
                                <th>Catatan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($certifications as $certification)
                                <tr dusk="baris-sertifikasi-{{ $certification->id }}">
                                    <td>
                                        <span class="badge-kode">{{ $certification->jenis }}</span>
                                        <div class="mt-1">{{ $certification->nomor }}</div>
                                    </td>
                                    <td>{{ $certification->tanggal_berlaku->format('d-m-Y') }}</td>
                                    <td>
                                        <span class="badge border {{ $certification->kelasBadgeStatus() }}">
                                            {{ $certification->labelStatus() }}
                                        </span>
                                    </td>
                                    <td style="max-width: 220px;">
                                        {{ $certification->catatan_admin ?: '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4" dusk="pesan-kosong">
                                        Belum ada pengajuan sertifikasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
