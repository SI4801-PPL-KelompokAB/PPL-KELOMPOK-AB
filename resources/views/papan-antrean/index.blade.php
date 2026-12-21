<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Papan Antrean Publik — {{ $board['clinic_name'] }} | Bonamu</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --app-primary: #005954;
            --app-primary-dark: #003d39;
            --app-primary-light: #d1f4ed;
            --board-bg: #f1f5f9;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --spotlight-bg: linear-gradient(135deg, #005954 0%, #063d3a 100%);
        }

        body.tv-dark {
            --board-bg: #0b1120;
            --card-bg: #111c33;
            --card-border: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --spotlight-bg: linear-gradient(135deg, #064e3b 0%, #022c22 100%);
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--board-bg);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        .board-header {
            background-color: var(--card-bg);
            border-bottom: 1px solid var(--card-border);
            padding: 0.9rem 0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }

        .brand-logo-icon {
            width: 44px;
            height: 44px;
            background-color: var(--app-primary);
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.35rem;
            flex-shrink: 0;
        }

        .live-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
            border-radius: 50rem;
            padding: 0.3rem 0.8rem;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .live-pill.offline {
            background-color: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }

        .live-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background-color: #16a34a;
            animation: livePulse 1.6s infinite;
        }

        .live-pill.offline .live-dot {
            background-color: #dc2626;
            animation: none;
        }

        @keyframes livePulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.65); }
            70% { transform: scale(1.1); box-shadow: 0 0 0 8px rgba(22, 163, 74, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
        }

        .clock-box {
            background-color: var(--board-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 0.4rem 0.9rem;
            text-align: right;
        }

        .clock-time {
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
        }

        .spotlight-card {
            background: var(--spotlight-bg);
            color: #ffffff;
            border-radius: 20px;
            box-shadow: 0 12px 32px rgba(0, 89, 84, 0.22);
            overflow: hidden;
        }

        .spotlight-number {
            font-size: clamp(3.5rem, 7vw, 5.5rem);
            font-weight: 800;
            line-height: 1;
            letter-spacing: 0.04em;
            font-variant-numeric: tabular-nums;
        }

        .spotlight-side-panel {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 16px;
            backdrop-filter: blur(6px);
        }

        .active-call-row {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 0.65rem 0.9rem;
            transition: transform 0.2s ease;
        }

        .board-card {
            background-color: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 18px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
            transition: transform 0.2s ease, border-color 0.25s ease, box-shadow 0.25s ease;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .board-card.is-called {
            border: 2px solid #f59e0b;
            box-shadow: 0 10px 28px rgba(245, 158, 11, 0.16);
        }

        .board-card.is-serving {
            border: 2px solid #10b981;
            box-shadow: 0 10px 28px rgba(16, 185, 129, 0.14);
        }

        .poli-code-badge {
            background-color: var(--app-primary-light);
            color: var(--app-primary);
            font-family: monospace;
            font-weight: 800;
            font-size: 0.85rem;
            padding: 0.25rem 0.6rem;
            border-radius: 8px;
        }

        .poli-queue-number {
            font-size: clamp(2.75rem, 4.5vw, 3.85rem);
            font-weight: 800;
            line-height: 1.05;
            letter-spacing: 0.05em;
            font-variant-numeric: tabular-nums;
        }

        .waiting-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 52px;
            padding: 0.3rem 0.65rem;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.92rem;
            background-color: var(--board-bg);
            border: 1px solid var(--card-border);
            color: var(--text-main);
            font-variant-numeric: tabular-nums;
        }

        .stat-mini-card {
            background-color: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 14px;
            padding: 0.85rem 1rem;
        }

        .flash-highlight {
            animation: cardFlash 1.4s ease-in-out 2;
        }

        @keyframes cardFlash {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.015); box-shadow: 0 0 0 6px rgba(245, 158, 11, 0.32); }
        }

        .text-board-muted {
            color: var(--text-muted) !important;
        }

        body.tv-dark .form-select,
        body.tv-dark .btn-outline-secondary {
            background-color: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }
    </style>
</head>

<body>
    {{-- Header Papan Antrean Publik --}}
    <header class="board-header">
        <div class="container-fluid px-3 px-lg-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-logo-icon">
                        <i class="bi bi-hospital"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h1 class="h5 fw-bold mb-0">Papan Antrean Publik Ruang Tunggu</h1>
                            <span id="liveBadge" class="live-pill" dusk="live-indicator">
                                <span class="live-dot"></span>
                                <span id="liveStatusText">LIVE</span>
                            </span>
                        </div>
                        <div class="text-board-muted small">
                            <span id="clinicNameText" class="fw-semibold">{{ $board['clinic_name'] }}</span>
                            &bull;
                            <span>Diperbarui: <strong id="lastUpdatedTime">{{ $board['server_time'] }}</strong> WIB</span>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    {{-- Filter Cabang & Poli --}}
                    <form method="GET" action="{{ route('papan-antrean.index') }}" id="filterForm" class="d-flex flex-wrap align-items-center gap-2">
                        @if(count($board['cabangs']) > 1)
                            <select name="cabang" id="filterCabang" class="form-select form-select-sm rounded-pill px-3" style="width: auto;" aria-label="Pilih Cabang">
                                <option value="">Semua Cabang</option>
                                @foreach($board['cabangs'] as $cabang)
                                    <option value="{{ $cabang['id'] }}" @selected($board['selected_cabang_id'] === $cabang['id'])>
                                        {{ $cabang['nama_cabang'] }}
                                    </option>
                                @endforeach
                            </select>
                        @endif

                        <select name="poli" id="filterPoli" class="form-select form-select-sm rounded-pill px-3" style="width: auto;" aria-label="Pilih Poli">
                            <option value="">Semua Poli</option>
                            @foreach($board['poli_options'] as $poliOpt)
                                <option value="{{ $poliOpt['id'] }}" @selected($board['selected_poli_id'] === $poliOpt['id'])>
                                    {{ $poliOpt['nama_poli'] }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    {{-- Kontrol Tampilan Ruang Tunggu --}}
                    <button type="button" id="btnSoundToggle" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="Aktifkan/Matikan Suara Panggilan">
                        <i class="bi bi-volume-mute me-1" id="soundIcon"></i>
                        <span id="soundLabel" class="d-none d-md-inline">Suara: Mati</span>
                    </button>

                    <button type="button" id="btnTvTheme" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="Ubah Mode Layar TV">
                        <i class="bi bi-moon-stars me-1" id="themeIcon"></i>
                        <span class="d-none d-lg-inline">Mode TV</span>
                    </button>

                    <button type="button" id="btnFullscreen" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="Layar Penuh">
                        <i class="bi bi-arrows-fullscreen me-1"></i>
                        <span class="d-none d-lg-inline">Layar Penuh</span>
                    </button>

                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-sm btn-success rounded-pill px-3">
                            <i class="bi bi-grid-fill me-1"></i> Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-success rounded-pill px-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </a>
                    @endauth

                    <div class="clock-box d-none d-sm-block">
                        <div class="clock-time" id="digitalClock">{{ $board['server_time'] }}</div>
                        <div class="text-board-muted" style="font-size: 0.72rem;" id="tanggalLabel">{{ $board['tanggal_label'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Konten Utama Papan Antrean --}}
    <main class="container-fluid px-3 px-lg-4 py-4 flex-grow-1">
        {{-- Spotlight Panggilan Aktif --}}
        <section class="spotlight-card p-3 p-md-4 mb-4" id="spotlightSection" dusk="spotlight-antrean">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <div id="spotlightMain">
                        @if($board['spotlight'])
                            @php $spot = $board['spotlight']; @endphp
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <span class="badge {{ $spot['status'] === 'called' ? 'bg-warning text-dark' : 'bg-light text-success' }} rounded-pill px-3 py-2 fw-bold text-uppercase">
                                    <i class="bi {{ $spot['status'] === 'called' ? 'bi-megaphone-fill' : 'bi-person-check-fill' }} me-1"></i>
                                    {{ $spot['status'] === 'called' ? 'Sedang Dipanggil' : 'Sedang Dilayani' }}
                                </span>
                                <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2">
                                    {{ $spot['kode_poli'] }} &bull; {{ $spot['nama_poli'] }}
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-baseline gap-4 my-2">
                                <div class="spotlight-number">{{ $spot['formatted_nomor'] }}</div>
                                <div>
                                    <div class="fs-4 fw-bold">{{ $spot['nama_poli'] }}</div>
                                    <div class="text-white text-opacity-75">
                                        <i class="bi bi-person-badge me-1"></i> {{ $spot['dokter'] }}
                                        @if($spot['jam_praktik'])
                                            &bull; {{ $spot['jam_praktik'] }} WIB
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2 fw-semibold text-uppercase">
                                    <i class="bi bi-broadcast me-1"></i> Informasi Antrean Ruang Tunggu
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-4 my-2">
                                <div class="spotlight-number">---</div>
                                <div>
                                    <div class="fs-4 fw-bold">Belum Ada Panggilan Saat Ini</div>
                                    <div class="text-white text-opacity-75">
                                        Silakan perhatikan layar ini. Nomor antrean Anda akan tampil otomatis saat dipanggil petugas.
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="spotlight-side-panel p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-bold text-uppercase text-white text-opacity-75">
                                <i class="bi bi-list-stars me-1"></i> Antrean Aktif Per Poli
                            </span>
                            <span class="badge bg-white bg-opacity-25 rounded-pill" id="activeCallsCount">
                                {{ count($board['active_calls']) }} Aktif
                            </span>
                        </div>
                        <div id="activeCallsList" class="d-flex flex-column gap-2">
                            @forelse($board['active_calls'] as $call)
                                <div class="active-call-row d-flex justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-bold">{{ $call['nama_poli'] }}</div>
                                        <small class="text-white text-opacity-75">{{ $call['dokter'] }}</small>
                                    </div>
                                    <div class="text-end">
                                        <span class="fs-4 fw-bold d-block lh-1">{{ $call['formatted_nomor'] }}</span>
                                        <small class="badge {{ $call['status'] === 'called' ? 'bg-warning text-dark' : 'bg-success text-white' }} mt-1">
                                            {{ $call['status_label'] }}
                                        </small>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-white text-opacity-75 small py-3">
                                    Belum ada nomor antrean yang sedang dipanggil atau dilayani hari ini.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Ringkasan Statistik Hari Ini --}}
        <section class="row g-3 mb-4" id="summaryStats">
            <div class="col-6 col-md-3">
                <div class="stat-mini-card">
                    <div class="text-board-muted small fw-semibold text-uppercase">Sedang Dipanggil</div>
                    <div class="fs-3 fw-bold text-warning" id="statCalled">{{ $board['stats']['called'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini-card">
                    <div class="text-board-muted small fw-semibold text-uppercase">Sedang Dilayani</div>
                    <div class="fs-3 fw-bold text-success" id="statServing">{{ $board['stats']['serving'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini-card">
                    <div class="text-board-muted small fw-semibold text-uppercase">Masih Menunggu</div>
                    <div class="fs-3 fw-bold text-primary" id="statWaiting">{{ $board['stats']['waiting'] }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini-card">
                    <div class="text-board-muted small fw-semibold text-uppercase">Selesai Hari Ini</div>
                    <div class="fs-3 fw-bold text-secondary" id="statCompleted">{{ $board['stats']['completed'] }}</div>
                </div>
            </div>
        </section>

        {{-- Grid Kartu Antrean Per Poli --}}
        <section>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">
                    <i class="bi bi-hospital me-2 text-success"></i>Status Antrean Per Poli
                </h2>
                <small class="text-board-muted">Pembaruan otomatis setiap 4 detik tanpa muat ulang halaman</small>
            </div>

            <div class="row g-4" id="poliGrid" dusk="poli-grid">
                @forelse($board['polis'] as $poli)
                    @php
                        $highlight = $poli['highlight'];
                        $cardStateClass = $highlight
                            ? ($highlight['status'] === 'called' ? 'is-called' : 'is-serving')
                            : '';
                    @endphp
                    <div class="col-md-6 col-xl-4">
                        <div class="board-card {{ $cardStateClass }}" data-poli-id="{{ $poli['id'] }}" dusk="poli-card-{{ $poli['id'] }}">
                            <div class="p-3 border-bottom d-flex justify-content-between align-items-start gap-2" style="border-color: var(--card-border) !important;">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="poli-code-badge">{{ $poli['kode_poli'] }}</span>
                                        <h3 class="h5 fw-bold mb-0">{{ $poli['nama_poli'] }}</h3>
                                    </div>
                                    <div class="text-board-muted small">
                                        @if(count($poli['doctors_today']) > 0)
                                            @foreach($poli['doctors_today'] as $idx => $doc)
                                                @if($idx > 0) &bull; @endif
                                                <span><i class="bi bi-person-badge me-1"></i>{{ $doc['name'] }} ({{ $doc['jam'] }})</span>
                                            @endforeach
                                        @else
                                            <span><i class="bi bi-calendar-x me-1"></i>Tidak ada jadwal praktik hari ini</span>
                                        @endif
                                    </div>
                                </div>
                                <span class="badge bg-light text-dark border rounded-pill">
                                    {{ $poli['waiting_count'] }} Menunggu
                                </span>
                            </div>

                            <div class="p-4 text-center flex-grow-1 d-flex flex-column justify-content-center">
                                @if($highlight)
                                    <div class="mb-2">
                                        <span class="badge {{ $highlight['status'] === 'called' ? 'bg-warning text-dark' : 'bg-success text-white' }} rounded-pill px-3 py-2 text-uppercase fw-bold">
                                            <i class="bi {{ $highlight['status'] === 'called' ? 'bi-megaphone-fill' : 'bi-heart-pulse-fill' }} me-1"></i>
                                            {{ $highlight['status_label'] }}
                                        </span>
                                    </div>
                                    <div class="poli-queue-number {{ $highlight['status'] === 'called' ? 'text-warning' : 'text-success' }}">
                                        {{ $highlight['formatted_nomor'] }}
                                    </div>
                                    <div class="text-board-muted small mt-1">
                                        <i class="bi bi-person-check me-1"></i> {{ $highlight['dokter'] }}
                                    </div>

                                    @php
                                        $otherActive = collect(array_merge($poli['called'], $poli['serving']))
                                            ->reject(fn ($item) => $item['id'] === $highlight['id'])
                                            ->values();
                                    @endphp
                                    @if($otherActive->isNotEmpty())
                                        <div class="mt-3 pt-2 border-top d-flex flex-wrap justify-content-center gap-2" style="border-color: var(--card-border) !important;">
                                            @foreach($otherActive as $other)
                                                <span class="badge {{ $other['status'] === 'called' ? 'bg-warning-subtle text-warning-emphasis border border-warning' : 'bg-success-subtle text-success-emphasis border border-success' }} rounded-pill px-3 py-1">
                                                    {{ $other['formatted_nomor'] }} &bull; {{ $other['status_label'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <div class="mb-2">
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-3 py-2 text-uppercase">
                                            Belum Ada Panggilan
                                        </span>
                                    </div>
                                    <div class="poli-queue-number text-board-muted opacity-50">---</div>
                                    <div class="text-board-muted small mt-1">
                                        {{ $poli['waiting_count'] > 0 ? 'Antrean sedang bersiap dipanggil' : 'Belum ada pasien dalam antrean aktif' }}
                                    </div>
                                @endif
                            </div>

                            <div class="px-3 py-3 border-top" style="border-color: var(--card-border) !important;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-board-muted small fw-semibold">Antrean Berikutnya</span>
                                    <span class="text-board-muted small">Selesai: {{ $poli['completed_count'] }}</span>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    @forelse($poli['next_waiting'] as $next)
                                        <span class="waiting-chip">{{ $next['formatted_nomor'] }}</span>
                                    @empty
                                        <span class="text-board-muted small fst-italic">Tidak ada antrean menunggu</span>
                                    @endforelse
                                    @if($poli['waiting_count'] > count($poli['next_waiting']))
                                        <span class="waiting-chip text-board-muted">+{{ $poli['waiting_count'] - count($poli['next_waiting']) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="board-card p-5 text-center">
                            <i class="bi bi-hospital fs-1 text-board-muted mb-2"></i>
                            <h3 class="h5 fw-bold">Belum Ada Poli Aktif</h3>
                            <p class="text-board-muted mb-0">Data poli layanan belum tersedia atau sedang tidak aktif.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>
    </main>

    <footer class="py-3 px-3 px-lg-4 border-top text-center text-board-muted small" style="border-color: var(--card-border) !important;">
        Sistem Antrean Publik Ruang Tunggu &bull; Klinik Bonamu &bull; Harap menunggu panggilan nomor antrean Anda dengan tertib.
    </footer>

    <script>
        (function () {
            const dataEndpoint = @json(route('papan-antrean.data'));
            let soundEnabled = false;
            let previousCalledIds = new Set(@json(collect($board['active_calls'])->where('status', 'called')->pluck('id')->values()));

            const filterForm = document.getElementById('filterForm');
            const filterCabang = document.getElementById('filterCabang');
            const filterPoli = document.getElementById('filterPoli');

            if (filterCabang) {
                filterCabang.addEventListener('change', () => {
                    if (filterPoli) filterPoli.value = '';
                    filterForm.submit();
                });
            }
            if (filterPoli) {
                filterPoli.addEventListener('change', () => filterForm.submit());
            }

            // Jam digital real-time di client
            const clockEl = document.getElementById('digitalClock');
            setInterval(() => {
                if (!clockEl) return;
                const now = new Date();
                clockEl.textContent = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                }).replace(/\./g, ':');
            }, 1000);

            // Toggle Mode TV (Dark High-Contrast)
            const btnTvTheme = document.getElementById('btnTvTheme');
            const themeIcon = document.getElementById('themeIcon');
            if (localStorage.getItem('bonamu_tv_dark') === '1') {
                document.body.classList.add('tv-dark');
                if (themeIcon) {
                    themeIcon.classList.replace('bi-moon-stars', 'bi-sun');
                }
            }
            if (btnTvTheme) {
                btnTvTheme.addEventListener('click', () => {
                    const isDark = document.body.classList.toggle('tv-dark');
                    localStorage.setItem('bonamu_tv_dark', isDark ? '1' : '0');
                    if (themeIcon) {
                        themeIcon.classList.toggle('bi-moon-stars', !isDark);
                        themeIcon.classList.toggle('bi-sun', isDark);
                    }
                });
            }

            // Toggle Layar Penuh (Fullscreen)
            const btnFullscreen = document.getElementById('btnFullscreen');
            if (btnFullscreen) {
                btnFullscreen.addEventListener('click', () => {
                    if (!document.fullscreenElement) {
                        document.documentElement.requestFullscreen?.().catch(() => {});
                    } else {
                        document.exitFullscreen?.().catch(() => {});
                    }
                });
            }

            // Toggle Suara Panggilan (Chime + Web Speech API)
            const btnSoundToggle = document.getElementById('btnSoundToggle');
            const soundIcon = document.getElementById('soundIcon');
            const soundLabel = document.getElementById('soundLabel');
            if (btnSoundToggle) {
                btnSoundToggle.addEventListener('click', () => {
                    soundEnabled = !soundEnabled;
                    btnSoundToggle.classList.toggle('btn-warning', soundEnabled);
                    btnSoundToggle.classList.toggle('btn-outline-secondary', !soundEnabled);
                    if (soundIcon) {
                        soundIcon.classList.toggle('bi-volume-up-fill', soundEnabled);
                        soundIcon.classList.toggle('bi-volume-mute', !soundEnabled);
                    }
                    if (soundLabel) {
                        soundLabel.textContent = soundEnabled ? 'Suara: Aktif' : 'Suara: Mati';
                    }
                    if (soundEnabled) {
                        playChime();
                    }
                });
            }

            function playChime() {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    [523.25, 659.25].forEach((freq, idx) => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.value = freq;
                        gain.gain.setValueAtTime(0.12, ctx.currentTime + idx * 0.16);
                        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + idx * 0.16 + 0.35);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(ctx.currentTime + idx * 0.16);
                        osc.stop(ctx.currentTime + idx * 0.16 + 0.36);
                    });
                } catch (_) {}
            }

            function announceCall(item) {
                if (!soundEnabled) return;
                playChime();
                if ('speechSynthesis' in window) {
                    try {
                        const utterance = new SpeechSynthesisUtterance(
                            `Nomor antrean ${item.formatted_nomor}, silakan menuju ke ${item.nama_poli}`
                        );
                        utterance.lang = 'id-ID';
                        utterance.rate = 0.95;
                        window.speechSynthesis.speak(utterance);
                    } catch (_) {}
                }
            }

            function esc(val) {
                const div = document.createElement('div');
                div.textContent = val ?? '';
                return div.innerHTML;
            }

            function renderSpotlight(board, newlyCalledIds) {
                const spotlightMain = document.getElementById('spotlightMain');
                const spotlightSection = document.getElementById('spotlightSection');
                const activeCallsList = document.getElementById('activeCallsList');
                const activeCallsCount = document.getElementById('activeCallsCount');

                if (spotlightMain) {
                    if (board.spotlight) {
                        const s = board.spotlight;
                        const isCalled = s.status === 'called';
                        const badgeClass = isCalled ? 'bg-warning text-dark' : 'bg-light text-success';
                        const badgeIcon = isCalled ? 'bi-megaphone-fill' : 'bi-person-check-fill';
                        const badgeText = isCalled ? 'Sedang Dipanggil' : 'Sedang Dilayani';
                        const jamHtml = s.jam_praktik ? ` &bull; ${esc(s.jam_praktik)} WIB` : '';

                        spotlightMain.innerHTML = `
                            <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                                <span class="badge ${badgeClass} rounded-pill px-3 py-2 fw-bold text-uppercase">
                                    <i class="bi ${badgeIcon} me-1"></i> ${badgeText}
                                </span>
                                <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2">
                                    ${esc(s.kode_poli)} &bull; ${esc(s.nama_poli)}
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-baseline gap-4 my-2">
                                <div class="spotlight-number">${esc(s.formatted_nomor)}</div>
                                <div>
                                    <div class="fs-4 fw-bold">${esc(s.nama_poli)}</div>
                                    <div class="text-white text-opacity-75">
                                        <i class="bi bi-person-badge me-1"></i> ${esc(s.dokter)}${jamHtml}
                                    </div>
                                </div>
                            </div>
                        `;
                    } else {
                        spotlightMain.innerHTML = `
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-white bg-opacity-25 text-white rounded-pill px-3 py-2 fw-semibold text-uppercase">
                                    <i class="bi bi-broadcast me-1"></i> Informasi Antrean Ruang Tunggu
                                </span>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-4 my-2">
                                <div class="spotlight-number">---</div>
                                <div>
                                    <div class="fs-4 fw-bold">Belum Ada Panggilan Saat Ini</div>
                                    <div class="text-white text-opacity-75">
                                        Silakan perhatikan layar ini. Nomor antrean Anda akan tampil otomatis saat dipanggil petugas.
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                }

                if (spotlightSection && newlyCalledIds.length > 0) {
                    spotlightSection.classList.remove('flash-highlight');
                    void spotlightSection.offsetWidth;
                    spotlightSection.classList.add('flash-highlight');
                }

                if (activeCallsCount) {
                    activeCallsCount.textContent = `${board.active_calls.length} Aktif`;
                }

                if (activeCallsList) {
                    if (board.active_calls.length === 0) {
                        activeCallsList.innerHTML = `
                            <div class="text-center text-white text-opacity-75 small py-3">
                                Belum ada nomor antrean yang sedang dipanggil atau dilayani hari ini.
                            </div>
                        `;
                    } else {
                        activeCallsList.innerHTML = board.active_calls.map(call => `
                            <div class="active-call-row d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <div class="fw-bold">${esc(call.nama_poli)}</div>
                                    <small class="text-white text-opacity-75">${esc(call.dokter)}</small>
                                </div>
                                <div class="text-end">
                                    <span class="fs-4 fw-bold d-block lh-1">${esc(call.formatted_nomor)}</span>
                                    <small class="badge ${call.status === 'called' ? 'bg-warning text-dark' : 'bg-success text-white'} mt-1">
                                        ${esc(call.status_label)}
                                    </small>
                                </div>
                            </div>
                        `).join('');
                    }
                }
            }

            function renderPolis(board, newlyCalledPoliIds) {
                const poliGrid = document.getElementById('poliGrid');
                if (!poliGrid) return;

                if (!board.polis || board.polis.length === 0) {
                    poliGrid.innerHTML = `
                        <div class="col-12">
                            <div class="board-card p-5 text-center">
                                <i class="bi bi-hospital fs-1 text-board-muted mb-2"></i>
                                <h3 class="h5 fw-bold">Belum Ada Poli Aktif</h3>
                                <p class="text-board-muted mb-0">Data poli layanan belum tersedia atau sedang tidak aktif.</p>
                            </div>
                        </div>
                    `;
                    return;
                }

                poliGrid.innerHTML = board.polis.map(poli => {
                    const h = poli.highlight;
                    const cardStateClass = h ? (h.status === 'called' ? 'is-called' : 'is-serving') : '';
                    const flashClass = newlyCalledPoliIds.has(poli.id) ? 'flash-highlight' : '';

                    const doctorsHtml = poli.doctors_today.length > 0
                        ? poli.doctors_today.map(doc => `<span><i class="bi bi-person-badge me-1"></i>${esc(doc.name)} (${esc(doc.jam)})</span>`).join(' &bull; ')
                        : '<span><i class="bi bi-calendar-x me-1"></i>Tidak ada jadwal praktik hari ini</span>';

                    let centerHtml = '';
                    if (h) {
                        const isCalled = h.status === 'called';
                        const badgeClass = isCalled ? 'bg-warning text-dark' : 'bg-success text-white';
                        const iconClass = isCalled ? 'bi-megaphone-fill' : 'bi-heart-pulse-fill';
                        const numClass = isCalled ? 'text-warning' : 'text-success';

                        const otherActive = [...poli.called, ...poli.serving].filter(item => item.id !== h.id);
                        const otherHtml = otherActive.length > 0
                            ? `<div class="mt-3 pt-2 border-top d-flex flex-wrap justify-content-center gap-2" style="border-color: var(--card-border) !important;">
                                ${otherActive.map(other => `
                                    <span class="badge ${other.status === 'called' ? 'bg-warning-subtle text-warning-emphasis border border-warning' : 'bg-success-subtle text-success-emphasis border border-success'} rounded-pill px-3 py-1">
                                        ${esc(other.formatted_nomor)} &bull; ${esc(other.status_label)}
                                    </span>
                                `).join('')}
                               </div>`
                            : '';

                        centerHtml = `
                            <div class="mb-2">
                                <span class="badge ${badgeClass} rounded-pill px-3 py-2 text-uppercase fw-bold">
                                    <i class="bi ${iconClass} me-1"></i> ${esc(h.status_label)}
                                </span>
                            </div>
                            <div class="poli-queue-number ${numClass}">${esc(h.formatted_nomor)}</div>
                            <div class="text-board-muted small mt-1">
                                <i class="bi bi-person-check me-1"></i> ${esc(h.dokter)}
                            </div>
                            ${otherHtml}
                        `;
                    } else {
                        centerHtml = `
                            <div class="mb-2">
                                <span class="badge bg-secondary-subtle text-secondary-emphasis rounded-pill px-3 py-2 text-uppercase">
                                    Belum Ada Panggilan
                                </span>
                            </div>
                            <div class="poli-queue-number text-board-muted opacity-50">---</div>
                            <div class="text-board-muted small mt-1">
                                ${poli.waiting_count > 0 ? 'Antrean sedang bersiap dipanggil' : 'Belum ada pasien dalam antrean aktif'}
                            </div>
                        `;
                    }

                    let waitingHtml = '';
                    if (poli.next_waiting.length > 0) {
                        waitingHtml = poli.next_waiting.map(n => `<span class="waiting-chip">${esc(n.formatted_nomor)}</span>`).join('');
                        if (poli.waiting_count > poli.next_waiting.length) {
                            waitingHtml += `<span class="waiting-chip text-board-muted">+${poli.waiting_count - poli.next_waiting.length}</span>`;
                        }
                    } else {
                        waitingHtml = '<span class="text-board-muted small fst-italic">Tidak ada antrean menunggu</span>';
                    }

                    return `
                        <div class="col-md-6 col-xl-4">
                            <div class="board-card ${cardStateClass} ${flashClass}" data-poli-id="${poli.id}" dusk="poli-card-${poli.id}">
                                <div class="p-3 border-bottom d-flex justify-content-between align-items-start gap-2" style="border-color: var(--card-border) !important;">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="poli-code-badge">${esc(poli.kode_poli)}</span>
                                            <h3 class="h5 fw-bold mb-0">${esc(poli.nama_poli)}</h3>
                                        </div>
                                        <div class="text-board-muted small">${doctorsHtml}</div>
                                    </div>
                                    <span class="badge bg-light text-dark border rounded-pill">${poli.waiting_count} Menunggu</span>
                                </div>
                                <div class="p-4 text-center flex-grow-1 d-flex flex-column justify-content-center">
                                    ${centerHtml}
                                </div>
                                <div class="px-3 py-3 border-top" style="border-color: var(--card-border) !important;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="text-board-muted small fw-semibold">Antrean Berikutnya</span>
                                        <span class="text-board-muted small">Selesai: ${poli.completed_count}</span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">${waitingHtml}</div>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            async function pollBoard() {
                const params = new URLSearchParams();
                if (filterCabang && filterCabang.value) params.set('cabang', filterCabang.value);
                if (filterPoli && filterPoli.value) params.set('poli', filterPoli.value);

                const url = params.toString() ? `${dataEndpoint}?${params.toString()}` : dataEndpoint;
                const liveBadge = document.getElementById('liveBadge');
                const liveStatusText = document.getElementById('liveStatusText');

                try {
                    const response = await fetch(url, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store'
                    });

                    if (!response.ok) throw new Error('HTTP ' + response.status);

                    const board = await response.json();

                    if (liveBadge) liveBadge.classList.remove('offline');
                    if (liveStatusText) liveStatusText.textContent = 'LIVE';

                    const lastUpdated = document.getElementById('lastUpdatedTime');
                    if (lastUpdated) lastUpdated.textContent = board.server_time;

                    const clinicName = document.getElementById('clinicNameText');
                    if (clinicName) clinicName.textContent = board.clinic_name;

                    const tanggalLabel = document.getElementById('tanggalLabel');
                    if (tanggalLabel) tanggalLabel.textContent = board.tanggal_label;

                    document.getElementById('statCalled').textContent = board.stats.called;
                    document.getElementById('statServing').textContent = board.stats.serving;
                    document.getElementById('statWaiting').textContent = board.stats.waiting;
                    document.getElementById('statCompleted').textContent = board.stats.completed;

                    const currentCalledItems = [];
                    const currentCalledIds = new Set();
                    const newlyCalledIds = [];
                    const newlyCalledPoliIds = new Set();

                    (board.polis || []).forEach(poli => {
                        (poli.called || []).forEach(item => {
                            currentCalledIds.add(item.id);
                            currentCalledItems.push(item);
                            if (!previousCalledIds.has(item.id)) {
                                newlyCalledIds.push(item);
                                newlyCalledPoliIds.add(poli.id);
                            }
                        });
                    });

                    renderSpotlight(board, newlyCalledIds);
                    renderPolis(board, newlyCalledPoliIds);

                    if (newlyCalledIds.length > 0) {
                        announceCall(newlyCalledIds[0]);
                    }

                    previousCalledIds = currentCalledIds;
                } catch (_) {
                    if (liveBadge) liveBadge.classList.add('offline');
                    if (liveStatusText) liveStatusText.textContent = 'RECONNECTING';
                }
            }

            setInterval(pollBoard, 4000);
        })();
    </script>
</body>

</html>
