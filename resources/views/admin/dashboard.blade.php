@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('breadcrumb', 'Dashboard Admin')

@section('content')
    {{-- Administrator Panel Welcome Header --}}
    <section aria-labelledby="welcome-heading"
             class="bg-light-surface dark:bg-dark-surface-container-low rounded-md border border-light-outline-variant dark:border-dark-outline-variant p-5 sm:p-6 flex flex-col gap-5">
        <div class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-bonamu bg-primary-soft dark:bg-dark-secondary-container text-on-primary-soft dark:text-dark-on-secondary-container">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                    <span class="font-body text-label-sm uppercase tracking-wider">Administrator Panel</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-bonamu bg-light-surface-container-low dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border border-light-outline-variant dark:border-dark-outline-variant">
                    <span class="font-body text-label-sm">
                        Cabang: {{ auth()->check() && auth()->user()->cabang ? auth()->user()->cabang->nama_cabang : 'Klinik Bonamu Pusat' }}
                    </span>
                </span>
            </div>

            <h1 id="welcome-heading" class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface mt-1">
                Selamat Datang, {{ auth()->user()->name }}
            </h1>
            <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant max-w-prose">
                Kelola data poli, cabang klinik, jadwal dokter, kapasitas kuota antrean, dan akun staf di satu tempat.
            </p>
        </div>

        {{-- Quick Actions Cluster --}}
        <div class="flex flex-wrap items-center gap-2.5 pt-3 border-t border-light-surface-container dark:border-dark-outline-variant">
            <x-admin.button variant="primary" :href="route('admin.antrean.index')">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">confirmation_number</span>
                <span>Kelola Antrean</span>
            </x-admin.button>

            <x-admin.button variant="soft" :href="route('admin.poli.create')">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add_circle</span>
                <span>Tambah Poli</span>
            </x-admin.button>

            <x-admin.button variant="secondary" :href="route('admin.jadwal.create')">
                <span class="material-symbols-outlined text-[18px] text-light-primary dark:text-dark-primary" aria-hidden="true">event_available</span>
                <span>Tambah Jadwal</span>
            </x-admin.button>

            <x-admin.button variant="secondary" :href="route('admin.cabang.index')">
                <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant dark:text-dark-on-surface-variant" aria-hidden="true">apartment</span>
                <span>Data Cabang</span>
            </x-admin.button>

            <x-admin.button variant="secondary" :href="route('admin.akun.index')">
                <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant dark:text-dark-on-surface-variant" aria-hidden="true">group</span>
                <span>Akun Staf</span>
            </x-admin.button>

            <x-admin.button variant="secondary" :href="route('admin.profil.edit')">
                <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant dark:text-dark-on-surface-variant" aria-hidden="true">person</span>
                <span>Profil Admin</span>
            </x-admin.button>
        </div>
    </section>

    {{-- 5 KPI Summary Cards (Data aktual dari AdminDashboardController) --}}
    <section aria-label="Ringkasan Operasional Klinik" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 items-stretch">
        <x-admin.stat-card
            label="Cabang Klinik"
            :value="$totalCabang"
            subtext="Cabang"
            icon="apartment"
            tone="primary"
            :href="route('admin.cabang.index')"
            link-label="Kelola Cabang" />

        <x-admin.stat-card
            label="Poli Aktif"
            :value="$totalPoli"
            subtext="Poli Layanan"
            icon="local_hospital"
            tone="primary"
            :href="route('admin.poli.index')"
            link-label="Kelola Data Poli" />

        <x-admin.stat-card
            label="Dokter Terdaftar"
            :value="$totalDokter"
            subtext="Tenaga Medis"
            icon="stethoscope"
            tone="primary"
            :href="route('admin.jadwal.index')"
            link-label="Lihat Jadwal" />

        <x-admin.stat-card
            label="Jadwal Praktik"
            :value="$totalJadwal"
            subtext="Sesi Mingguan"
            icon="calendar_today"
            tone="warning"
            :href="route('admin.jadwal.create')"
            link-label="Atur Sesi Kuota" />

        <x-admin.stat-card
            label="Antrean Hari Ini"
            :value="$antreanHariIni"
            :subtext="'Pasien Terdaftar (' . $totalPasien . ' Total)'"
            icon="confirmation_number"
            tone="success"
            :href="route('admin.antrean.index')"
            link-label="Kelola Antrean" />
    </section>

    {{-- Main Data Tables Grid --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-stretch">

        {{-- Left Column (8 cols): Jadwal Dokter Hari Ini --}}
        <div class="xl:col-span-8 flex flex-col">
            <x-admin.table-card
                aria-label="Jadwal Dokter Hari Ini"
                title="Jadwal Dokter Hari Ini"
                :subtitle="'Hari ' . ucfirst($hariIni) . ', ' . \Carbon\Carbon::today()->translatedFormat('d F Y')"
                class="h-full">

                <x-slot:toolbar>
                    <x-admin.search-input
                        id="schedule-search"
                        data-search-input=".schedule-row"
                        placeholder="Cari dokter atau poli..."
                        label="Cari jadwal dokter" />
                    <x-admin.button variant="secondary" size="sm" :href="route('admin.jadwal.index')">
                        Semua Jadwal
                    </x-admin.button>
                </x-slot:toolbar>

                <table class="w-full text-left border-collapse min-w-[640px]">
                    <thead>
                        <tr class="border-b border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container">
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider">Dokter</th>
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider">Poli</th>
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider">Jam Kerja</th>
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider">Kuota</th>
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody id="schedule-table-body" class="divide-y divide-light-surface-container dark:divide-dark-outline-variant">
                        @forelse($jadwalHariIni as $j)
                            <tr class="schedule-row hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high transition-colors duration-state-change">
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-primary-soft dark:bg-dark-secondary-container text-on-primary-soft dark:text-dark-on-secondary-container shrink-0">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">person</span>
                                        </span>
                                        <span class="font-body text-label-lg text-light-on-surface dark:text-dark-on-surface">
                                            {{ $j->doctor->user->name ?? 'Dokter #'.$j->doctor_id }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <x-admin.code-badge>{{ $j->poli->kode_poli ?? '-' }}</x-admin.code-badge>
                                        <span class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                            {{ $j->poli->nama_poli ?? '-' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="inline-flex items-center gap-1.5 text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                        <span class="material-symbols-outlined text-[16px] text-light-outline dark:text-dark-outline shrink-0" aria-hidden="true">schedule</span>
                                        <span class="font-body text-body-md tabular-nums">
                                            {{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-bonamu bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant font-body text-label-md text-light-on-surface dark:text-dark-on-surface tabular-nums">
                                        {{ $j->kuota }} Pasien
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    @if($j->status)
                                        <x-admin.status-badge variant="active">Aktif</x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="inactive">Nonaktif</x-admin.status-badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 px-4 text-center">
                                    <div class="flex flex-col items-center gap-2 text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                        <span class="material-symbols-outlined text-[32px] text-light-outline dark:text-dark-outline" aria-hidden="true">event_busy</span>
                                        <p class="font-body text-body-md">
                                            Belum ada jadwal dokter praktik yang terdaftar untuk hari {{ ucfirst($hariIni) }}.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-admin.table-card>
        </div>

        {{-- Right Column (4 cols): Master Data Poli & Akses Cepat Akun Staf --}}
        <div class="xl:col-span-4 flex flex-col gap-6">
            <x-admin.table-card
                aria-label="Master Data Poli"
                title="Master Data Poli"
                :subtitle="$totalPoli . ' Poli Layanan Aktif'"
                class="flex-1">

                <x-slot:toolbar>
                    <x-admin.button variant="secondary" size="sm" :href="route('admin.poli.index')">
                        Kelola
                    </x-admin.button>
                </x-slot:toolbar>

                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container">
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider">Kode</th>
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider">Nama Poli</th>
                            <th scope="col" class="py-3 px-4 font-body text-label-md text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-light-surface-container dark:divide-dark-outline-variant">
                        @forelse($polis as $poli)
                            <tr class="hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high transition-colors duration-state-change">
                                <td class="py-3 px-4">
                                    <x-admin.code-badge>{{ $poli->kode_poli ?? '-' }}</x-admin.code-badge>
                                </td>
                                <td class="py-3 px-4 font-body text-body-md text-light-on-surface dark:text-dark-on-surface">
                                    {{ $poli->nama_poli }}
                                </td>
                                <td class="py-3 px-4 text-right">
                                    @if($poli->status)
                                        <x-admin.status-badge variant="active">Aktif</x-admin.status-badge>
                                    @else
                                        <x-admin.status-badge variant="inactive">Nonaktif</x-admin.status-badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-8 px-4 text-center font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">
                                    Belum ada data poli terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-admin.table-card>

            {{-- Kartu Akses Cepat Manajemen Akun Staf (PBI-03) --}}
            <section class="bg-light-surface dark:bg-dark-surface-container-low rounded-md border border-light-outline-variant dark:border-dark-outline-variant p-5 flex items-center justify-between gap-4">
                <div class="flex flex-col gap-0.5">
                    <h2 class="font-headline text-title-md text-light-on-surface dark:text-dark-on-surface">
                        Manajemen Akun Staf (PBI-03)
                    </h2>
                    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        Tambah &amp; kelola akses dokter dan admin baru.
                    </p>
                </div>
                <x-admin.button variant="primary" size="sm" :href="route('admin.akun.create')" class="shrink-0">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">person_add</span>
                    <span>Buat Akun</span>
                </x-admin.button>
            </section>
        </div>
    </div>
@endsection
