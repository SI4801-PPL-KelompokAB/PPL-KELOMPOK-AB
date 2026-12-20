@extends('layouts.app')

@section('title', 'Verifikasi Sertifikasi Dokter')

@section('content')
<div class="card-mockup">
    <div class="card-mockup-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="fw-bold mb-0 text-dark">Verifikasi Sertifikasi</h5>
            <p class="text-muted mb-0 mt-1" style="font-size: 0.8rem;">
                Pengajuan berstatus menunggu ditampilkan paling atas.
            </p>
        </div>
        <span class="badge bg-light text-secondary border">{{ $certifications->count() }} pengajuan</span>
    </div>

    <div class="card-mockup-body p-0">
        <div class="table-responsive">
            <table class="table table-mockup align-middle mb-0">
                <thead>
                    <tr>
                        <th>Dokter</th>
                        <th>Jenis / Nomor</th>
                        <th>Berlaku Sampai</th>
                        <th>Dokumen</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($certifications as $certification)
                        <tr dusk="baris-verifikasi-{{ $certification->id }}">
                            <td>
                                <div class="fw-semibold">{{ $certification->doctor?->user?->name ?? '—' }}</div>
                                <small class="text-muted">{{ $certification->doctor?->user?->email }}</small>
                            </td>
                            <td>
                                <span class="badge-kode">{{ $certification->jenis }}</span>
                                <div class="mt-1">{{ $certification->nomor }}</div>
                            </td>
                            <td>{{ $certification->tanggal_berlaku->format('d-m-Y') }}</td>
                            <td>
                                <a href="{{ Storage::disk('public')->url($certification->file_path) }}"
                                   target="_blank"
                                   class="btn-action-outline"
                                   dusk="btn-dokumen-{{ $certification->id }}">
                                    <i class="bi bi-file-earmark-text me-1"></i> Lihat
                                </a>
                            </td>
                            <td>
                                <span class="badge border {{ $certification->kelasBadgeStatus() }}">
                                    {{ $certification->labelStatus() }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($certification->status === \App\Models\DoctorCertification::STATUS_PENDING)
                                    <form method="POST"
                                          action="{{ route('admin.sertifikasi.setujui', $certification) }}"
                                          class="d-inline">
                                        @csrf
                                        <button type="submit"
                                                class="btn-action-activate"
                                                dusk="btn-setujui-{{ $certification->id }}">
                                            <i class="bi bi-check2-circle me-1"></i> Setujui
                                        </button>
                                    </form>

                                    <button type="button"
                                            class="btn-action-delete"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalTolak{{ $certification->id }}"
                                            dusk="btn-tolak-{{ $certification->id }}">
                                        <i class="bi bi-x-circle me-1"></i> Tolak
                                    </button>

                                    {{-- Modal penolakan --}}
                                    <div class="modal fade" id="modalTolak{{ $certification->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form method="POST"
                                                  action="{{ route('admin.sertifikasi.tolak', $certification) }}"
                                                  class="modal-content border-0 rounded-4">
                                                @csrf
                                                <div class="modal-header border-0">
                                                    <h6 class="modal-title fw-bold">Tolak Sertifikasi</h6>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body text-start">
                                                    <p class="text-muted" style="font-size: 0.85rem;">
                                                        Alasan penolakan akan tampil pada riwayat dokter.
                                                    </p>
                                                    <textarea name="catatan_admin"
                                                              class="form-control rounded-3"
                                                              rows="3"
                                                              maxlength="500"
                                                              placeholder="Contoh: Dokumen buram, mohon unggah ulang"
                                                              dusk="input-alasan-{{ $certification->id }}"></textarea>
                                                </div>
                                                <div class="modal-footer border-0">
                                                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">
                                                        Batal
                                                    </button>
                                                    <button type="submit"
                                                            class="btn btn-danger rounded-pill px-3"
                                                            dusk="btn-konfirmasi-tolak-{{ $certification->id }}">
                                                        Tolak Pengajuan
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @else
                                    <small class="text-muted">
                                        {{ $certification->verifikator?->name ? 'oleh '.$certification->verifikator->name : '—' }}
                                    </small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4" dusk="pesan-kosong">
                                Belum ada pengajuan sertifikasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
