<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Admin') — Bonamu</title>

    {{-- Prevent dark mode flash before paint --}}
    <script>
        (function () {
            try {
                if (localStorage.getItem('bonamu_admin_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    {{-- Typography & Material Symbols Outlined (Stitch Bonamu Design System) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mulish:wght@600;700&family=Radio+Canada+Big:wght@400;500;600&family=Source+Code+Pro:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    {{-- Isolated Admin Tailwind CSS v4 + JS --}}
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])

    @stack('styles')
</head>

<body class="bg-light-surface-container-low dark:bg-dark-background text-light-on-surface dark:text-dark-on-surface font-body antialiased min-h-screen">

    <div class="min-h-screen flex flex-col lg:flex-row">

        {{-- Mobile Sidebar Backdrop --}}
        <div id="sidebar-backdrop"
             class="fixed inset-0 z-30 bg-light-inverse-surface/40 dark:bg-black/60 hidden lg:hidden"
             aria-hidden="true"></div>

        {{-- Persistent Left Sidebar Navigation --}}
        <aside id="app-sidebar"
               aria-label="Navigasi Utama"
               class="fixed inset-y-0 left-0 z-40 w-64 lg:w-60 min-h-screen bg-light-surface dark:bg-dark-surface-container-low border-r border-light-outline-variant dark:border-dark-outline-variant flex flex-col justify-between transform -translate-x-full lg:translate-x-0 lg:static lg:shrink-0 transition-transform duration-surface-enter ease-surface-enter">

            <div class="flex flex-col gap-6 p-5">
                {{-- Brand Header --}}
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 rounded-bonamu focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary">
                        <span class="inline-flex items-center justify-center w-9 h-9 rounded-md bg-light-primary text-light-on-primary shrink-0">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">local_hospital</span>
                        </span>
                        <div class="flex flex-col">
                            <span class="font-headline text-title-lg text-light-on-surface dark:text-dark-on-surface leading-tight">Bonamu</span>
                            <span class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">Sistem Klinik</span>
                        </div>
                    </a>

                    <button id="close-sidebar-btn"
                            type="button"
                            aria-label="Tutup menu navigasi"
                            class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded-bonamu text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>

                {{-- Primary Admin Navigation --}}
                <nav class="flex flex-col gap-1" aria-label="Menu Admin">
                    <x-admin.sidebar-link
                        :href="route('admin.dashboard')"
                        icon="dashboard"
                        :active="request()->routeIs('admin.dashboard')">
                        Dashboard
                    </x-admin.sidebar-link>

                    <x-admin.sidebar-link
                        :href="route('admin.poli.index')"
                        icon="medical_services"
                        :active="request()->routeIs('admin.poli.*')">
                        Data Poli
                    </x-admin.sidebar-link>

                    <x-admin.sidebar-link
                        :href="route('admin.cabang.index')"
                        icon="apartment"
                        :active="request()->routeIs('admin.cabang.*')">
                        Cabang
                    </x-admin.sidebar-link>

                    <x-admin.sidebar-link
                        :href="route('admin.jadwal.index')"
                        icon="calendar_month"
                        :active="request()->routeIs('admin.jadwal.*')">
                        Jadwal Dokter
                    </x-admin.sidebar-link>

                    <x-admin.sidebar-link
                        :href="route('admin.akun.index')"
                        icon="group"
                        :active="request()->routeIs('admin.akun.*')">
                        Akun Staf
                    </x-admin.sidebar-link>

                    <x-admin.sidebar-link
                        :href="route('admin.antrean.index')"
                        icon="confirmation_number"
                        :active="request()->routeIs('admin.antrean.*')">
                        Antrean
                    </x-admin.sidebar-link>
                </nav>
            </div>

            {{-- Sidebar Footer: Active Branch & Service Info --}}
            <div class="p-5 border-t border-light-surface-container dark:border-dark-outline-variant flex flex-col gap-3">
                <div class="rounded-bonamu bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-3 flex flex-col gap-1">
                    <span class="font-body text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant uppercase tracking-wider">Cabang Aktif</span>
                    <span class="font-body text-label-lg text-light-on-surface dark:text-dark-on-surface">
                        {{ auth()->check() && auth()->user()->cabang ? auth()->user()->cabang->nama_cabang : 'Klinik Bonamu Pusat' }}
                    </span>
                </div>
                <p class="font-body text-body-sm text-light-outline dark:text-dark-outline">
                    Manajemen antrean &amp; informasi layanan
                </p>
            </div>
        </aside>

        {{-- Main Content Shell --}}
        <div class="flex-1 flex flex-col min-w-0">

            {{-- Sticky Top Utility Bar --}}
            <header class="sticky top-0 z-20 bg-light-surface dark:bg-dark-surface-container-low border-b border-light-outline-variant dark:border-dark-outline-variant px-4 sm:px-6 py-3">
                <div class="max-w-[1440px] mx-auto flex flex-wrap items-center justify-between gap-3">

                    {{-- Left: Mobile Menu Toggle + Breadcrumb --}}
                    <div class="flex items-center gap-3">
                        <button id="open-sidebar-btn"
                                type="button"
                                aria-label="Buka menu navigasi"
                                class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-bonamu border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low cursor-pointer">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">menu</span>
                        </button>

                        <nav aria-label="Breadcrumb" class="flex items-center gap-2">
                            <a href="{{ route('admin.dashboard') }}" class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-primary dark:hover:text-dark-primary transition-colors duration-state-change">
                                Sistem Bonamu
                            </a>
                            <span class="text-light-outline dark:text-dark-outline" aria-hidden="true">/</span>
                            <span class="font-body text-label-lg text-light-on-surface dark:text-dark-on-surface">
                                @yield('breadcrumb', trim($__env->yieldContent('title', 'Dashboard Admin')))
                            </span>
                        </nav>
                    </div>

                    {{-- Right: Switch Role, Theme Toggle, Profile, Logout --}}
                    <div class="flex items-center gap-2 sm:gap-3">

                        {{-- Quick Role Switcher (Routes aktual dev.login-as) --}}
                        <div class="relative" data-dropdown>
                            <button id="switch-role-btn"
                                    type="button"
                                    data-dropdown-toggle
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    title="Ganti Role Cepat"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-bonamu border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary transition-colors duration-state-change cursor-pointer">
                                <span class="material-symbols-outlined text-[18px] text-light-primary dark:text-dark-primary" aria-hidden="true">swap_horiz</span>
                                <span class="font-body text-label-md hidden sm:inline">Switch Role</span>
                                <span class="material-symbols-outlined text-[18px] text-light-on-surface-variant dark:text-dark-on-surface-variant" aria-hidden="true">expand_more</span>
                            </button>

                            <div id="switch-role-menu"
                                 data-dropdown-menu
                                 role="menu"
                                 class="hidden absolute right-0 mt-2 w-56 rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface-container p-1.5 z-30 shadow-md">
                                <div class="px-3 py-1.5 font-body text-label-sm uppercase tracking-wider text-light-primary dark:text-dark-primary">
                                    1-Click Test Login
                                </div>
                                <a href="{{ route('dev.login-as', 'admin') }}"
                                   role="menuitem"
                                   class="flex flex-col px-3 py-2 rounded-bonamu transition-colors duration-state-change {{ auth()->check() && auth()->user()->role === 'admin' ? 'bg-primary-soft text-on-primary-soft dark:bg-dark-secondary-container dark:text-dark-on-secondary-container' : 'text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high' }}">
                                    <span class="font-body text-label-md">Admin</span>
                                    <span class="font-body text-body-sm opacity-80">admin@test.com</span>
                                </a>
                                <a href="{{ route('dev.login-as', 'dokter') }}"
                                   role="menuitem"
                                   class="flex flex-col px-3 py-2 rounded-bonamu transition-colors duration-state-change {{ auth()->check() && auth()->user()->role === 'dokter' ? 'bg-primary-soft text-on-primary-soft dark:bg-dark-secondary-container dark:text-dark-on-secondary-container' : 'text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high' }}">
                                    <span class="font-body text-label-md">Dokter (dr. Andi)</span>
                                    <span class="font-body text-body-sm opacity-80">dokter.andi@test.com</span>
                                </a>
                                <a href="{{ route('dev.login-as', 'pasien') }}"
                                   role="menuitem"
                                   class="flex flex-col px-3 py-2 rounded-bonamu transition-colors duration-state-change {{ auth()->check() && auth()->user()->role === 'pasien' ? 'bg-primary-soft text-on-primary-soft dark:bg-dark-secondary-container dark:text-dark-on-secondary-container' : 'text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high' }}">
                                    <span class="font-body text-label-md">Pasien (Budi)</span>
                                    <span class="font-body text-body-sm opacity-80">pasien@test.com</span>
                                </a>
                                <div class="my-1 border-t border-light-surface-container dark:border-dark-outline-variant"></div>
                                <a href="{{ url('/') }}"
                                   role="menuitem"
                                   class="flex items-center gap-2 px-3 py-2 rounded-bonamu text-light-primary dark:text-dark-primary hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high font-body text-label-md">
                                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">grid_view</span>
                                    <span>Kembali ke Portal Testing</span>
                                </a>
                            </div>
                        </div>

                        {{-- Theme Toggle --}}
                        <button id="btnDarkMode"
                                type="button"
                                aria-label="Ubah tema tampilan"
                                title="Mode gelap/terang"
                                class="inline-flex items-center justify-center w-9 h-9 rounded-bonamu bg-light-surface dark:bg-dark-surface-container text-light-on-surface-variant dark:text-dark-on-surface-variant border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high hover:text-light-on-surface dark:hover:text-dark-on-surface focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary transition-colors duration-state-change cursor-pointer">
                            <span class="material-symbols-outlined text-[20px]" data-theme-icon aria-hidden="true">dark_mode</span>
                        </button>

                        {{-- Admin Profile Link Pill --}}
                        @auth
                            <a href="{{ route('admin.profil.edit') }}"
                               title="Buka Profil Admin"
                               class="hidden sm:flex items-center gap-2.5 pl-3 border-l border-light-outline-variant dark:border-dark-outline-variant group">
                                <div class="flex flex-col items-end">
                                    <span class="font-body text-label-md text-light-on-surface dark:text-dark-on-surface group-hover:text-light-primary dark:group-hover:text-dark-primary leading-tight transition-colors duration-state-change">
                                        {{ auth()->user()->name }}
                                    </span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-sm bg-primary-soft dark:bg-dark-secondary-container text-on-primary-soft dark:text-dark-on-secondary-container mt-0.5 font-body text-label-sm uppercase">
                                        {{ strtoupper(auth()->user()->role ?? 'ADMIN') }}
                                    </span>
                                </div>
                            </a>

                            {{-- Logout Form --}}
                            <form method="POST" action="{{ route('logout') }}" class="inline m-0">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-bonamu bg-light-surface dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-error-container hover:text-light-on-error-container hover:border-light-error dark:hover:bg-dark-error-container dark:hover:text-dark-on-error-container transition-colors duration-state-change cursor-pointer">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                                    <span class="font-body text-label-md">Keluar</span>
                                </button>
                            </form>
                        @endauth
                    </div>
                </div>
            </header>

            {{-- Main Workspace --}}
            <main class="flex-1 p-4 sm:p-6">
                <div class="max-w-[1440px] mx-auto flex flex-col gap-6">

                    {{-- Global Flash & Validation Alerts --}}
                    <x-admin.alert />

                    @yield('content')
                </div>
            </main>

            {{-- Clean Operational Footer --}}
            <footer class="border-t border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface-container-low px-4 sm:px-6 py-4">
                <div class="max-w-[1440px] mx-auto flex flex-col sm:flex-row justify-between items-center gap-2 font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    <div>
                        Sistem Manajemen Antrean Bonamu &mdash; pengelolaan antrean &amp; informasi layanan, bukan layanan medis.
                    </div>
                    <div>
                        Papan antrean publik:
                        <a href="{{ route('papan-antrean.index') }}" class="text-light-primary dark:text-dark-primary font-semibold underline hover:text-light-primary-container">
                            lihat papan
                        </a>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
