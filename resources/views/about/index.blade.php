<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tentang Aplikasi - {{ config('app.name', 'Aplikasi Bug Tracker') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.speed-meta')
    <style>
        .about-layout-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.5rem;
        }
        .about-internal-sidebar {
            position: static;
        }
        @media (min-width: 1024px) {
            .about-layout-grid {
                grid-template-columns: 260px minmax(0, 1fr);
                align-items: start;
            }
            .about-internal-sidebar {
                position: sticky;
                top: 5.5rem;
            }
        }
    </style>
</head>
<body class="min-h-full flex flex-col font-sans antialiased text-slate-800 bg-slate-50">

<div class="min-h-screen flex flex-col lg:flex-row w-full">

    <div
        id="sidebar-backdrop"
        class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs transition-opacity duration-200 hidden lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Sidebar Navigasi Utama --}}
    <aside
        id="app-sidebar"
        class="fixed inset-y-0 left-0 z-50 flex w-64 sm:w-68 -translate-x-full flex-col justify-between border-r border-slate-800 bg-slate-900 text-slate-100 transition-transform duration-200 ease-in-out lg:sticky lg:inset-auto lg:top-0 lg:h-screen lg:translate-x-0 shrink-0 shadow-lg lg:shadow-none"
    >
        <div class="flex flex-col flex-1 min-h-0">
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/app-icon.png') }}" alt="Logo Bug Tracker" class="h-9 w-9 rounded-full object-contain bg-white p-0.5 shadow-sm shrink-0">
                    <div>
                        <span class="block text-sm font-bold tracking-tight text-white">Bug Tracker</span>
                        <span class="block text-[11px] font-medium text-slate-400">IT Dev Monitor</span>
                    </div>
                </div>
                <button type="button" id="btn-sidebar-close" class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 lg:hidden cursor-pointer" aria-label="Tutup menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="flex-1 px-3 py-5 space-y-5 overflow-y-auto" aria-label="Navigasi Sidebar">
                <div class="space-y-1">
                    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Fitur Operasional</p>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('kanban.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125z"/></svg>
                        <span>Papan Kanban</span>
                    </a>
                    <a href="{{ route('tasks.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 17.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                        <span>Daftar Tugas</span>
                    </a>
                    <a href="{{ route('bugs.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.002A11.959 11.959 0 0112 2.714zm0 13.036a.75.75 0 100-1.5.75.75 0 000 1.5z"/></svg>
                        <span>Pelacak Bug</span>
                    </a>
                    <a href="{{ route('releases.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/></svg>
                        <span>Riwayat Rilis</span>
                    </a>
                    <a href="{{ route('evaluations.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg>
                        <span>Evaluasi Aplikasi</span>
                    </a>
                    <a href="{{ route('reports.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                        <span>Laporan Periodik</span>
                    </a>
                </div>

                <div class="space-y-1">
                    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Fitur Master Data</p>
                    <a href="{{ route('projects.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/></svg>
                        <span>Master Proyek</span>
                    </a>
                    <a href="{{ route('modules.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                        <span>Master Modul</span>
                    </a>
                    @if ($user->isAdmin())
                        <a href="{{ route('admin.accounts.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                            <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/></svg>
                            <span>Master Akun</span>
                        </a>
                    @endif
                </div>

                @include('partials.sidebar-about-link')
            </nav>

            <div class="p-3.5 border-t border-slate-800 bg-slate-950/40">
                <a href="{{ route('account.edit') }}" class="flex items-center gap-3 px-2 py-1.5 rounded-lg hover:bg-slate-800/60 transition group" title="Buka Akun Saya">
                    @if ($user->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $user->name }}" class="h-8 w-8 rounded-full object-cover border border-slate-700 shrink-0 shadow-xs">
                    @else
                        <div class="h-8 w-8 rounded-full flex items-center justify-center font-bold text-xs text-white shrink-0 shadow-xs" style="background-color: {{ $user->avatar_bg ?? '#4F46E5' }};">
                            {{ $user->avatar ?? strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-white truncate group-hover:text-indigo-300 transition">{{ $user->name }}</span>
                        <span class="block text-[11px] text-slate-400 capitalize truncate">{{ $user->role }}</span>
                    </div>
                </a>
            </div>
        </div>
    </aside>

    {{-- Area Konten Utama --}}
    <div class="flex-1 min-w-0 flex flex-col min-h-screen">
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" id="btn-sidebar-open" class="p-2 -ml-2 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 lg:hidden cursor-pointer" aria-label="Buka menu navigasi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 tracking-tight truncate">Tentang Aplikasi</h1>
                        <p class="text-[11px] sm:text-xs text-slate-500 truncate">Informasi versi, panduan cara kerja setiap fitur, dan pelaporan komplain masalah aplikasi</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0">
                    {{ $appInfo['version'] }}
                </span>
            </div>
        </header>

        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
            @if (session('status'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-medium text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-medium text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Layout Sidebar Internal Fitur Tentang Aplikasi + Konten Kanan --}}
            <div class="about-layout-grid">
                {{-- Kolom Kiri: Menu Tentang Aplikasi + Daftar Fitur di Bawahnya --}}
                <aside class="about-internal-sidebar w-full space-y-4" aria-label="Menu Tentang Aplikasi">
                    <div class="rounded-2xl border border-slate-200 bg-white p-3 shadow-2xs space-y-1">
                        <p class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Menu Tentang Aplikasi
                        </p>
                        <button type="button" data-about-tab="info" class="about-tab-btn w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer bg-slate-900 text-white text-left">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/></svg>
                                <span class="truncate">Informasi &amp; Versi</span>
                            </span>
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-white/15 shrink-0">{{ $appInfo['version'] }}</span>
                        </button>
                        <button type="button" data-about-tab="guides" class="about-tab-btn w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-slate-700 hover:bg-slate-100 text-left">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/></svg>
                                <span class="truncate">Cara Kerja Setiap Fitur</span>
                            </span>
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 shrink-0">{{ count($featureGuides) }}</span>
                        </button>
                        <button type="button" data-about-tab="complaints" class="about-tab-btn w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-slate-700 hover:bg-slate-100 text-left">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                                <span class="truncate">Komplain Aplikasi</span>
                            </span>
                            @if ($user->isAdmin() && $metrics)
                                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 shrink-0">{{ $metrics['open'] + $metrics['in_review'] }}</span>
                            @endif
                        </button>
                    </div>

                    {{-- Sub-Menu Daftar Fitur (Tampil di Bawah Navigasi saat Tab Cara Kerja Fitur Aktif) --}}
                    <div id="about-guides-sidebar-list" class="hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-2xs space-y-1" role="tablist" aria-label="Daftar Fitur">
                        <p class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            Pilih Fitur
                        </p>
                        @foreach ($featureGuides as $gIdx => $guide)
                            <button
                                type="button"
                                data-guide-slug="{{ $guide['slug'] }}"
                                class="guide-select-btn w-full text-left px-3 py-2 rounded-lg text-xs font-semibold transition cursor-pointer {{ $gIdx === 0 ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-700 hover:bg-slate-100' }}"
                            >
                                {{ $guide['name'] }}
                            </button>
                        @endforeach
                    </div>
                </aside>

                {{-- Konten Utama Sub-Fitur Tentang Aplikasi --}}
                <div class="flex-1 min-w-0 w-full space-y-6">

            {{-- TAB 1: INFORMASI & VERSI APLIKASI --}}
            <section id="tab-about-info" class="about-tab-panel space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-200">
                        <div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 mb-2">
                                Versi Saat Ini: {{ $appInfo['version'] }}
                            </span>
                            <h2 class="text-xl font-extrabold text-slate-900">{{ $appInfo['name'] }}</h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                                Sistem terpusat untuk monitoring progres developer, pelacakan bug, kolaborasi tim, riwayat rilis, evaluasi, dan laporan periodik.
                            </p>
                        </div>
                        <div class="text-left sm:text-right shrink-0">
                            <p class="text-[11px] uppercase tracking-wider font-bold text-slate-400">Tanggal Rilis Versi</p>
                            <p class="text-sm font-bold text-slate-800">{{ $appInfo['release_date'] }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Versi Aplikasi</p>
                            <p class="text-base font-extrabold text-indigo-600 mt-1">{{ $appInfo['version'] }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Framework &amp; PHP</p>
                            <p class="text-sm font-bold text-slate-800 mt-1">Laravel {{ $appInfo['laravel_version'] }} • PHP {{ $appInfo['php_version'] }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Database</p>
                            <p class="text-sm font-bold text-slate-800 mt-1 uppercase">{{ $appInfo['database_driver'] }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Media Storage</p>
                            <p class="text-xs font-bold text-slate-800 mt-1">{{ $appInfo['storage_mode'] }}</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Catatan Pembaruan (Changelog)</h3>
                    <div class="space-y-4">
                        @foreach ($changelog as $release)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold bg-indigo-600 text-white">{{ $release['version'] }}</span>
                                    <span class="text-xs text-slate-500 font-medium">{{ $release['date'] }}</span>
                                </div>
                                <ul class="list-disc list-inside space-y-1 text-xs sm:text-sm text-slate-700">
                                    @foreach ($release['highlights'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- TAB 2: CARA KERJA SETIAP FITUR (DETAIL PANEL DI KANAN, DAFTAR FITUR DI BAWAH NAVIGASI KIRI) --}}
            <section id="tab-about-guides" class="about-tab-panel hidden space-y-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs">
                    @foreach ($featureGuides as $gIdx => $guide)
                        <div id="guide-detail-{{ $guide['slug'] }}" class="guide-detail-panel space-y-5 {{ $gIdx === 0 ? '' : 'hidden' }}">
                            <div class="flex flex-wrap items-start justify-between gap-2 pb-3 border-b border-slate-200">
                                <div>
                                    <h3 class="text-lg font-extrabold text-slate-900">{{ $guide['name'] }}</h3>
                                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">{{ $guide['summary'] }}</p>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0">
                                    {{ $guide['role'] }}
                                </span>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Cara Kerja Fitur</h4>
                                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">{{ $guide['how_it_works'] }}</p>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Langkah-Langkah Penggunaan</h4>
                                <ol class="list-decimal list-inside space-y-2 text-xs sm:text-sm text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-4">
                                    @foreach ($guide['steps'] as $step)
                                        <li class="leading-relaxed">{{ $step }}</li>
                                    @endforeach
                                </ol>
                            </div>

                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Hak Akses &amp; Perizinan</h4>
                                <div class="overflow-hidden rounded-xl border border-slate-200">
                                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                                        <tbody class="divide-y divide-slate-200">
                                            @foreach ($guide['permissions'] as $roleName => $permDesc)
                                                <tr>
                                                    <th class="w-32 px-4 py-3 font-bold text-slate-800 bg-slate-50 align-top">{{ $roleName }}</th>
                                                    <td class="px-4 py-3 text-slate-700 leading-relaxed">{{ $permDesc }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- TAB 3: KOMPLAIN MASALAH APLIKASI --}}
            <section id="tab-about-complaints" class="about-tab-panel hidden space-y-6">
                @if ($user->isAdmin() && $metrics)
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Komplain</p>
                            <p class="text-2xl font-black text-slate-900 mt-1">{{ $metrics['total'] }}</p>
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-4 shadow-2xs">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-rose-700">Open (Baru)</p>
                            <p class="text-2xl font-black text-rose-700 mt-1">{{ $metrics['open'] }}</p>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4 shadow-2xs">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Sedang Ditinjau</p>
                            <p class="text-2xl font-black text-amber-700 mt-1">{{ $metrics['in_review'] }}</p>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-2xs">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Selesai</p>
                            <p class="text-2xl font-black text-emerald-700 mt-1">{{ $metrics['resolved'] }}</p>
                        </div>
                    </div>
                @endif

                {{-- Form Kirim Komplain --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs">
                    <h2 class="text-base font-bold text-slate-900 mb-1">Kirim Komplain / Laporan Masalah Aplikasi Bug Tracker</h2>
                    <p class="text-xs text-slate-500 mb-4">Laporkan kendala, error tampilan, atau kekurangan fitur pada aplikasi Bug Tracker agar segera ditindaklanjuti.</p>

                    <form method="POST" action="{{ route('about.complaints.store') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="complaint-category" class="block text-xs font-bold text-slate-700 mb-1">Kategori Masalah</label>
                                <select id="complaint-category" name="category" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800">
                                    <option value="bug_aplikasi">Bug / Error Aplikasi</option>
                                    <option value="tampilan_ui">Masalah Tampilan / UI</option>
                                    <option value="performa">Performa Lambat</option>
                                    <option value="fitur_kurang">Saran / Kekurangan Fitur</option>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label for="complaint-feature" class="block text-xs font-bold text-slate-700 mb-1">Bagian Fitur</label>
                                <select id="complaint-feature" name="feature_area" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800">
                                    <option value="Dashboard">Dashboard</option>
                                    <option value="Papan Kanban">Papan Kanban</option>
                                    <option value="Daftar Tugas">Daftar Tugas</option>
                                    <option value="Pelacak Bug">Pelacak Bug</option>
                                    <option value="Master Proyek & Modul">Master Proyek &amp; Modul</option>
                                    <option value="Riwayat Rilis">Riwayat Rilis</option>
                                    <option value="Evaluasi Aplikasi">Evaluasi Aplikasi</option>
                                    <option value="Laporan Periodik">Laporan Periodik</option>
                                    <option value="Akun & Keamanan">Akun &amp; Keamanan</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label for="complaint-priority" class="block text-xs font-bold text-slate-700 mb-1">Prioritas</label>
                                <select id="complaint-priority" name="priority" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800">
                                    <option value="low">Low (Ringan)</option>
                                    <option value="medium" selected>Medium (Sedang)</option>
                                    <option value="high">High (Tinggi)</option>
                                    <option value="critical">Critical (Mendesak)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="complaint-title" class="block text-xs font-bold text-slate-700 mb-1">Judul Komplain <span class="text-rose-500">*</span></label>
                            <input type="text" id="complaint-title" name="title" required maxlength="150" placeholder="Contoh: Tombol ekspor PDF terpotong saat layar kecil" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800">
                        </div>

                        <div>
                            <label for="complaint-description" class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Masalah <span class="text-rose-500">*</span></label>
                            <textarea id="complaint-description" name="description" rows="3" required maxlength="3000" placeholder="Jelaskan kronologi masalah, halaman yang dibuka, dan kondisi yang diharapkan..." class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800"></textarea>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-semibold transition cursor-pointer">
                                Kirim Komplain
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Daftar Komplain (Khusus Admin) --}}
                @if ($user->isAdmin())
                <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <h3 class="text-base font-bold text-slate-900">Daftar Komplain Masalah Aplikasi</h3>
                        <form method="GET" action="{{ route('about.index') }}#complaints" class="flex items-center gap-2">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari komplain..." class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800">
                            <select name="status" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                <option value="">Semua Status</option>
                                <option value="open" @selected($statusFilter === 'open')>Open</option>
                                <option value="in_review" @selected($statusFilter === 'in_review')>Ditinjau</option>
                                <option value="resolved" @selected($statusFilter === 'resolved')>Selesai</option>
                                <option value="closed" @selected($statusFilter === 'closed')>Ditutup</option>
                            </select>
                        </form>
                    </div>

                    <div class="space-y-3">
                        @forelse ($complaints as $c)
                            @php
                                $statusBadge = match($c->status) {
                                    'resolved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'in_review' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'closed' => 'bg-slate-100 text-slate-600 border-slate-200',
                                    default => 'bg-rose-50 text-rose-700 border-rose-200',
                                };
                                $prioBadge = match($c->priority) {
                                    'critical' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    'high' => 'bg-orange-50 text-orange-700 border-orange-200',
                                    'medium' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    default => 'bg-slate-100 text-slate-600 border-slate-200',
                                };
                            @endphp
                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-2.5">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $statusBadge }} uppercase">{{ str_replace('_', ' ', $c->status) }}</span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $prioBadge }} uppercase">{{ $c->priority }}</span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $c->feature_area }}</span>
                                        </div>
                                        <h4 class="text-sm font-bold text-slate-900">{{ $c->title }}</h4>
                                        <p class="text-[11px] text-slate-500">Dilaporkan oleh <strong>{{ $c->reporter?->name ?? 'Pengguna' }}</strong> • {{ $c->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                                    </div>
                                    @if ($user->isAdmin() || (int) $c->user_id === (int) $user->id)
                                        <form method="POST" action="{{ route('about.complaints.destroy', $c->id) }}" onsubmit="return confirm('Hapus komplain ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">Hapus</button>
                                        </form>
                                    @endif
                                </div>

                                <p class="text-xs sm:text-sm text-slate-700 whitespace-pre-line">{{ $c->description }}</p>

                                @if ($c->admin_response)
                                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-xs text-emerald-900">
                                        <p class="font-bold mb-0.5">Tanggapan Admin ({{ $c->responder?->name ?? 'Admin' }}):</p>
                                        <p class="whitespace-pre-line">{{ $c->admin_response }}</p>
                                    </div>
                                @endif

                                @if ($user->isAdmin())
                                    <form method="POST" action="{{ route('about.complaints.update', $c->id) }}" class="pt-2 border-t border-slate-200 flex flex-col sm:flex-row gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800">
                                            <option value="open" @selected($c->status === 'open')>Open</option>
                                            <option value="in_review" @selected($c->status === 'in_review')>Ditinjau</option>
                                            <option value="resolved" @selected($c->status === 'resolved')>Selesai</option>
                                            <option value="closed" @selected($c->status === 'closed')>Ditutup</option>
                                        </select>
                                        <input type="text" name="admin_response" value="{{ $c->admin_response }}" placeholder="Tulis tanggapan / tindak lanjut Admin..." class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold cursor-pointer shrink-0">Simpan Tanggapan</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic text-center py-6">Belum ada komplain masalah aplikasi yang tercatat.</p>
                        @endforelse
                    </div>
                </div>
                @endif
            </section>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    document.getElementById('btn-sidebar-open')?.addEventListener('click', () => {
        sidebar?.classList.remove('-translate-x-full');
        backdrop?.classList.remove('hidden');
    });
    const closeSidebar = () => {
        sidebar?.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
    };
    document.getElementById('btn-sidebar-close')?.addEventListener('click', closeSidebar);
    backdrop?.addEventListener('click', closeSidebar);

    const tabBtns = document.querySelectorAll('.about-tab-btn');
    const panels = {
        info: document.getElementById('tab-about-info'),
        guides: document.getElementById('tab-about-guides'),
        complaints: document.getElementById('tab-about-complaints'),
    };

    const guidesSidebarList = document.getElementById('about-guides-sidebar-list');

    const activateTab = (tabName) => {
        const key = panels[tabName] ? tabName : 'info';
        Object.entries(panels).forEach(([k, el]) => {
            if (el) el.classList.toggle('hidden', k !== key);
        });
        if (guidesSidebarList) {
            guidesSidebarList.classList.toggle('hidden', key !== 'guides');
        }
        tabBtns.forEach((btn) => {
            const active = btn.dataset.aboutTab === key;
            btn.className = active
                ? 'about-tab-btn w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer bg-slate-900 text-white text-left'
                : 'about-tab-btn w-full flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer text-slate-700 hover:bg-slate-100 text-left';
        });
    };

    tabBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.aboutTab;
            history.replaceState(null, '', `#${tab}`);
            activateTab(tab);
        });
    });

    const initialHash = (window.location.hash || '#info').replace('#', '');
    activateTab(initialHash);

    window.addEventListener('hashchange', () => {
        const nextHash = (window.location.hash || '#info').replace('#', '');
        activateTab(nextHash);
    });

    const guideBtns = document.querySelectorAll('.guide-select-btn');
    const guidePanels = document.querySelectorAll('.guide-detail-panel');
    guideBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            const slug = btn.dataset.guideSlug;
            guidePanels.forEach((p) => p.classList.toggle('hidden', p.id !== `guide-detail-${slug}`));
            guideBtns.forEach((b) => {
                const active = b.dataset.guideSlug === slug;
                b.className = active
                    ? 'guide-select-btn w-full text-left px-3 py-2 rounded-lg text-xs font-semibold transition cursor-pointer bg-indigo-600 text-white shadow-2xs'
                    : 'guide-select-btn w-full text-left px-3 py-2 rounded-lg text-xs font-semibold transition cursor-pointer text-slate-700 hover:bg-slate-200/70';
            });
        });
    });
});
</script>
</body>
</html>
