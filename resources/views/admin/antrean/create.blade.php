@extends('layouts.app')

@section('title', 'Input Antrean Walk-in')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="mb-4 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold text-dark mb-1">Input Antrean Walk-in</h4>
                <p class="text-muted small mb-0">Daftarkan pasien yang datang langsung ke jadwal dokter hari ini. Nomor antrean menyambung dengan antrean online (PBI-14)</p>
            </div>
            <a href="{{ route('admin.antrean.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Antrean
            </a>
        </div>

        @error('antrean')
            <div class="alert alert-danger border-0 shadow-sm mb-3" role="alert" dusk="alert-antrean">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}
            </div>
        @enderror

        <div class="card-mockup">
            <div class="card-mockup-header border-bottom pb-3">
                <h5 class="fw-bold text-dark mb-0">Form Antrean Walk-in</h5>
                <small class="text-muted">{{ today()->translatedFormat('l, d F Y') }}</small>
            </div>
            <div class="card-mockup-body">
                @if($jadwals->isEmpty())
                    <div class="text-center text-muted py-4" dusk="jadwal-kosong">
                        <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                        Tidak ada dokter yang praktik hari ini.
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.antrean.store') }}" dusk="form-walk-in">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Poli &amp; Dokter Praktik Hari Ini <span class="text-danger">*</span></label>
                            <select name="doctor_schedule_id" dusk="pilih-jadwal" required class="form-select @error('doctor_schedule_id') is-invalid @enderror">
                                <option value="">-- Pilih jadwal dokter --</option>
                                @foreach($jadwals->groupBy(fn ($j) => $j->poli->nama_poli ?? 'Tanpa Poli') as $namaPoli => $daftar)
                                    <optgroup label="{{ $namaPoli }}">
                                        @foreach($daftar as $jadwal)
                                            @php($sisa = max(0, $jadwal->kuota - $jadwal->terisi))
                                            <option value="{{ $jadwal->id }}" @selected((string) old('doctor_schedule_id') === (string) $jadwal->id)>
                                                {{ $jadwal->doctor->user->name ?? '-' }} · {{ substr($jadwal->jam_mulai, 0, 5) }}-{{ substr($jadwal->jam_selesai, 0, 5) }} · sisa kuota {{ $sisa }}/{{ $jadwal->kuota }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('doctor_schedule_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Nama Pasien <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                                <input type="text" name="nama_pasien" value="{{ old('nama_pasien') }}" dusk="nama-pasien" required maxlength="100" class="form-control @error('nama_pasien') is-invalid @enderror" placeholder="Nama lengkap pasien">
                            </div>
                            @error('nama_pasien')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-secondary">Email Pasien <span class="text-muted fw-normal">(opsional, bila pasien sudah punya akun)</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" value="{{ old('email') }}" dusk="email-pasien" class="form-control @error('email') is-invalid @enderror" placeholder="Contoh: pasien@contoh.com">
                            </div>
                            @error('email')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            <small class="text-muted">Bila diisi, antrean ditautkan ke akun pasien dan dicek agar tidak ada antrean aktif ganda.</small>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('admin.antrean.index') }}" class="btn btn-outline-secondary rounded-3 px-3">Batal</a>
                            <button type="submit" dusk="tombol-simpan-walk-in" class="btn btn-app-primary rounded-3 px-4">
                                <i class="bi bi-ticket-perforated me-1"></i> Daftarkan Antrean
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
