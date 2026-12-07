<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Tugas &mdash; {{ config('app.name', 'Aplikasi Bug Tracker') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.speed-meta')
    <style>
        /* Tampilan Responsif Daftar Tugas: Kartu (Setengah Layar & Mobile < 1024px) vs Tabel (Fullscreen Desktop >= 1024px) */
        @media (max-width: 1023px) {
            .task-card-view-mobile {
                display: block !important;
            }
            .task-table-view-desktop {
                display: none !important;
            }
        }
        @media (min-width: 1024px) {
            .task-card-view-mobile {
                display: none !important;
            }
            .task-table-view-desktop {
                display: block !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased font-sans flex flex-col lg:flex-row">

    {{-- Backdrop Sidebar (Tablet Portrait & Mobile) --}}
    <div
        id="sidebar-backdrop"
        class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs hidden lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Navigasi Sidebar di Sebelah Kiri --}}
    <aside
        id="app-sidebar"
        class="fixed inset-y-0 left-0 z-50 flex w-64 sm:w-68 -translate-x-full flex-col justify-between border-r border-slate-800 bg-slate-900 text-slate-100 transition-transform duration-200 ease-in-out lg:sticky lg:inset-auto lg:top-0 lg:h-screen lg:translate-x-0 shrink-0 shadow-lg lg:shadow-none"
    >
        <div class="flex flex-col flex-1 min-h-0">
            {{-- Brand Header Sidebar --}}
            <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                <div class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-sm shrink-0">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.516 0c.85.493 1.508 1.333 1.508 2.316V18" />
                        </svg>
                    </div>
                    <div class="leading-tight min-w-0">
                        <span class="block text-sm font-bold tracking-tight text-white truncate">{{ config('app.name', 'Aplikasi Bug Tracker') }}</span>
                        <span class="block text-[11px] font-medium text-slate-400">IT Dev Workspace</span>
                    </div>
                </div>

                {{-- Tombol Tutup Sidebar untuk Layar Tablet/Mobile --}}
                <button
                    type="button"
                    id="btn-sidebar-close"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 lg:hidden cursor-pointer"
                    aria-label="Tutup menu navigasi"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Menu Navigasi Sidebar (Dipisahkan Berdasarkan Kategori Fitur) --}}
            <nav class="flex-1 px-3 py-5 space-y-5 overflow-y-auto" aria-label="Navigasi Sidebar">
                {{-- KATEGORI 1: FITUR OPERASIONAL --}}
                <div class="space-y-1">
                    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        <span>Fitur Operasional</span>
                        <span class="sr-only">Menu Utama</span>
                    </p>

                    {{-- Fitur Dashboard --}}
                    <a
                        href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>

                    {{-- Fitur Papan Kanban --}}
                    <a
                        href="{{ route('kanban.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125z"/>
                        </svg>
                        <span>Papan Kanban</span>
                    </a>

                    {{-- Fitur Daftar Tugas (Active State) --}}
                    <a
                        href="{{ route('tasks.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-semibold transition bg-slate-800 text-white border border-slate-700/70 shadow-xs"
                    >
                        <svg class="w-5 h-5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 17.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                        </svg>
                        <span>Daftar Tugas</span>
                    </a>

                    {{-- Fitur Pelacak Bug --}}
                    <a
                        href="{{ route('bugs.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.002A11.959 11.959 0 0112 2.714zm0 13.036a.75.75 0 100-1.5.75.75 0 000 1.5z" />
                        </svg>
                        <span>Pelacak Bug</span>
                    </a>

                    {{-- Fitur Riwayat Rilis & Repo Modul --}}
                    <a
                        href="{{ route('releases.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.386a10.96 10.96 0 003.882-3.882c.486-.827.313-1.908-.386-2.607L9.762 3.659A2.25 2.25 0 009.568 3z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
                        </svg>
                        <span>Riwayat Rilis</span>
                    </a>

                    {{-- Fitur Evaluasi Aplikasi --}}
                    <a
                        href="{{ route('evaluations.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Evaluasi Aplikasi</span>
                    </a>

                    {{-- Fitur Laporan Periodik --}}
                    <a
                        href="{{ route('reports.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                        <span>Laporan Periodik</span>
                    </a>
                </div>

                {{-- KATEGORI 2: FITUR MASTER DATA --}}
                <div class="space-y-1 pt-4 border-t border-slate-800/80">
                    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">Fitur Master Data</p>

                    {{-- Fitur Master Proyek --}}
                    <a
                        href="{{ route('projects.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/>
                        </svg>
                        <span>Master Proyek</span>
                    </a>

                    {{-- Fitur Master Modul --}}
                    <a
                        href="{{ route('modules.index') }}"
                        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                        </svg>
                        <span>Master Modul</span>
                    </a>

                    @if ($user->isAdmin())
                        {{-- Fitur Master Akun --}}
                        <a
                            href="{{ route('admin.accounts.index') }}"
                            class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white"
                        >
                            <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                            </svg>
                            <span>Master Akun</span>
                        </a>
                    @endif
                </div>

            </nav>

            {{-- Profil Pengguna di Bawah Sidebar (Klik untuk Masuk ke Akun Saya) --}}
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
                    <span class="sr-only">Pengaturan Akun Saya</span>
                </a>
            </div>
        </div>
    </aside>

    {{-- Area Konten Utama (Kanan) --}}
    <div class="main-content-wrapper flex-1 min-w-0 flex flex-col min-h-screen">

        {{-- Topbar Khusus Layar Tablet & Mobile --}}
        <header class="lg:hidden w-full bg-white border-b border-slate-200 h-16 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-30 shadow-xs">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    id="btn-sidebar-open"
                    class="p-2 rounded-lg text-slate-700 hover:bg-slate-100 cursor-pointer"
                    aria-label="Buka menu navigasi sidebar"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>
                <span class="text-base font-bold text-slate-900 tracking-tight">{{ config('app.name', 'Aplikasi Bug Tracker') }}</span>
            </div>

            <div class="flex items-center gap-2">
                @if ($user->foto_profil_url)
                    <img src="{{ $user->foto_profil_url }}" alt="{{ $user->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                @else
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white shadow-xs" style="background-color: {{ $user->avatar_bg ?? '#1E293B' }}">
                        {{ $user->avatar ?? 'AK' }}
                    </div>
                @endif
            </div>
        </header>

        {{-- Konten Halaman Daftar Tugas --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto flex flex-col">

            {{-- Header Halaman & Tombol Aksi Tambah --}}
            <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">Daftar Tugas</h1>
                    <p class="mt-1 text-sm text-slate-600">Kelola, pantau, dan atur penugasan tugas tim pengembang secara terstruktur.</p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    {{-- Profil Pengguna Aktif (Desktop Header) --}}
                    <a href="{{ route('account.edit') }}" class="hidden sm:inline-flex items-center gap-2.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 transition shadow-2xs group" title="Pengaturan Akun Saya">
                        @if ($user->foto_profil_url)
                            <img src="{{ $user->foto_profil_url }}" alt="{{ $user->name }}" class="w-7 h-7 rounded-full object-cover border border-slate-200 shrink-0 shadow-2xs">
                        @else
                            <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold text-white shrink-0 shadow-2xs" style="background-color: {{ $user->avatar_bg ?? '#1E293B' }}">
                                {{ $user->avatar ?? 'AK' }}
                            </div>
                        @endif
                        <div class="text-left">
                            <span class="block text-xs font-bold text-slate-800 group-hover:text-indigo-600 transition truncate max-w-[130px]">{{ $user->name }}</span>
                            <span class="block text-[10px] text-slate-400 capitalize">{{ $user->role }}</span>
                        </div>
                    </a>

                    {{-- Tombol Buka Pop-up Tambah Tugas --}}
                    <button
                        type="button"
                        id="btn-open-create-task"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus:ring-2 focus:ring-slate-900 focus:ring-offset-2 shrink-0 cursor-pointer shadow-sm"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        <span>Tambah Tugas</span>
                    </button>
                </div>
            </div>

            {{-- Ringkasan Metrik Cepat (Bersih & Tegas, Ramah Desktop & Tablet) --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 mb-6">
                {{-- Total Tugas --}}
                <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
                    <span class="block text-xs font-bold text-slate-400 uppercase tracking-wider">Total Tugas</span>
                    <span class="mt-1 block text-2xl font-extrabold text-slate-900">{{ $metrics['total'] }}</span>
                </div>

                {{-- To Do --}}
                <div class="bg-white border border-slate-200 rounded-xl p-3.5 shadow-2xs">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">To Do</span>
                    </div>
                    <span class="mt-1 block text-2xl font-extrabold text-slate-700">{{ $metrics['todo'] }}</span>
                </div>

                {{-- In Progress --}}
                <div class="bg-white border border-sky-200/80 rounded-xl p-3.5 shadow-2xs bg-sky-50/20">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                        <span class="text-xs font-bold text-sky-700 uppercase tracking-wider">In Progress</span>
                    </div>
                    <span class="mt-1 block text-2xl font-extrabold text-sky-800">{{ $metrics['in_progress'] }}</span>
                </div>

                {{-- Review --}}
                <div class="bg-white border border-amber-200/80 rounded-xl p-3.5 shadow-2xs bg-amber-50/20">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Review</span>
                    </div>
                    <span class="mt-1 block text-2xl font-extrabold text-amber-800">{{ $metrics['review'] }}</span>
                </div>

                {{-- Done --}}
                <div class="bg-white border border-emerald-200/80 rounded-xl p-3.5 shadow-2xs bg-emerald-50/20 col-span-2 sm:col-span-1">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Done</span>
                    </div>
                    <span class="mt-1 block text-2xl font-extrabold text-emerald-800">{{ $metrics['done'] }}</span>
                </div>
            </div>

            {{-- Pesan Sukses / Notifikasi Flash --}}
            @if (session('success_message'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center justify-between">
                    <span>{{ session('success_message') }}</span>
                </div>
            @endif

            {{-- Notifikasi Peringatan Password Default --}}
            @include('partials.default-password-alert')

            {{-- Notifikasi Permintaan Persetujuan Serah Terima Tugas --}}
            <div class="mb-4">
                @include('partials.pending-handovers', ['routePrefix' => 'tasks'])
            </div>

            <div id="toast-message" class="hidden mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs sm:text-sm font-medium text-emerald-800 items-center justify-between transition-all">
                <span id="toast-text">Tugas berhasil diperbarui.</span>
            </div>

            {{-- Navigasi Tab Segmented: Semua Task vs Task Saya (Bersih, Tegas, Tanpa Tab Bersarang) --}}
            <div class="mb-4 flex items-center gap-2 border-b border-slate-200 pb-3" data-testid="task-tabs-nav" aria-label="Kategori Tampilan Tugas">
                <a
                    href="{{ route('tasks.index', array_merge(request()->query(), ['tab' => 'all'])) }}"
                    id="tab-all-tasks"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition cursor-pointer {{ ($activeTab ?? 'all') !== 'my_tasks' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 17.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                    </svg>
                    <span>Semua Task</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($activeTab ?? 'all') !== 'my_tasks' ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                        {{ $allTasksCount ?? $metrics['total'] }}
                    </span>
                </a>

                <a
                    href="{{ route('tasks.index', array_merge(request()->query(), ['tab' => 'my_tasks'])) }}"
                    id="tab-my-tasks"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition cursor-pointer {{ ($activeTab ?? 'all') === 'my_tasks' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50' }}"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                    </svg>
                    <span>Task Saya</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ ($activeTab ?? 'all') === 'my_tasks' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                        {{ $myTasksCount ?? 0 }}
                    </span>
                </a>
            </div>

            {{-- Filter & Pencarian Sederhana (Tanpa Tab Bersarang) --}}
            <div class="bg-white border border-slate-200 rounded-xl p-4 mb-6 shadow-2xs">
                <form method="GET" action="{{ route('tasks.index') }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3 flex-wrap">
                    @if (($activeTab ?? 'all') === 'my_tasks')
                        <input type="hidden" name="tab" value="my_tasks">
                    @endif
                    {{-- Pencarian Kata Kunci --}}
                    <div class="flex-1 min-w-[220px]">
                        <label for="search-task" class="sr-only">Cari Tugas</label>
                        <div class="relative">
                            <input
                                type="text"
                                id="search-task"
                                name="search"
                                value="{{ $selectedSearch }}"
                                placeholder="Cari judul, deskripsi, atau kendala..."
                                class="w-full rounded-lg border border-slate-300 py-2 pl-9 pr-3.5 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                            >
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                            </svg>
                        </div>
                    </div>

                    {{-- Dropdown Filter Proyek --}}
                    <div>
                        <label for="filter-task-project" class="sr-only">Filter Proyek</label>
                        <select
                            id="filter-task-project"
                            name="project_id"
                            class="w-full md:w-auto rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-xs sm:text-sm font-medium text-slate-700 shadow-2xs focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="">Semua Proyek</option>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}" {{ (string)$selectedProject === (string)$proj->id ? 'selected' : '' }}>
                                    [{{ $proj->code }}] {{ $proj->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Dropdown Filter Status --}}
                    <div>
                        <label for="filter-task-status" class="sr-only">Filter Status</label>
                        <select
                            id="filter-task-status"
                            name="status"
                            class="w-full md:w-auto rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-xs sm:text-sm font-medium text-slate-700 shadow-2xs focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="">Semua Status</option>
                            <option value="todo" {{ $selectedStatus === 'todo' ? 'selected' : '' }}>To Do</option>
                            <option value="in_progress" {{ $selectedStatus === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="review" {{ $selectedStatus === 'review' ? 'selected' : '' }}>Review</option>
                            <option value="done" {{ $selectedStatus === 'done' ? 'selected' : '' }}>Done</option>
                        </select>
                    </div>

                    {{-- Dropdown Filter Tipe --}}
                    <div>
                        <label for="filter-task-type" class="sr-only">Filter Tipe Tugas</label>
                        <select
                            id="filter-task-type"
                            name="task_type"
                            class="w-full md:w-auto rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-xs sm:text-sm font-medium text-slate-700 shadow-2xs focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="">Semua Tipe</option>
                            <option value="feature" {{ $selectedType === 'feature' ? 'selected' : '' }}>Fitur (Feature)</option>
                            <option value="enhancement" {{ $selectedType === 'enhancement' ? 'selected' : '' }}>Peningkatan</option>
                            <option value="refactor" {{ $selectedType === 'refactor' ? 'selected' : '' }}>Refaktor</option>
                            <option value="maintenance" {{ $selectedType === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                            <option value="bug" {{ $selectedType === 'bug' ? 'selected' : '' }}>Bug / Masalah</option>
                        </select>
                    </div>

                    {{-- Dropdown Filter Pengembang --}}
                    <div>
                        <label for="filter-task-dev" class="sr-only">Filter Pengembang</label>
                        <select
                            id="filter-task-dev"
                            name="assigned_to"
                            class="w-full md:w-auto rounded-lg border border-slate-300 bg-white py-2 pl-3 pr-8 text-xs sm:text-sm font-medium text-slate-700 shadow-2xs focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="">Semua Pengembang</option>
                            @foreach ($developers as $dev)
                                <option value="{{ $dev->id }}" {{ (string)$selectedDeveloper === (string)$dev->id ? 'selected' : '' }}>
                                    {{ $dev->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Tombol Terapkan & Reset --}}
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="px-3.5 py-2 rounded-lg bg-slate-900 text-white text-xs sm:text-sm font-semibold hover:bg-slate-800 transition cursor-pointer shadow-xs"
                        >
                            Filter
                        </button>
                        @if ($selectedSearch || $selectedProject || $selectedStatus || $selectedType || $selectedDeveloper)
                            <a
                                href="{{ route('tasks.index', (($activeTab ?? 'all') === 'my_tasks' ? ['tab' => 'my_tasks'] : [])) }}"
                                class="px-3 py-2 rounded-lg border border-slate-200 bg-white text-slate-600 text-xs sm:text-sm font-semibold hover:bg-slate-100 hover:text-slate-900 transition"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            {{-- Tabel & Kartu Daftar Tugas (Ramah Desktop, Tablet, & Mode Setengah Layar / Mobile) --}}
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-2xs">
                @php
                    $typeBadges = [
                        'feature' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'enhancement' => 'bg-violet-50 text-violet-700 border-violet-200',
                        'refactor' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'maintenance' => 'bg-slate-100 text-slate-700 border-slate-200',
                        'bug' => 'bg-rose-50 text-rose-700 border-rose-200',
                    ];
                    $typeLabels = [
                        'feature' => 'Fitur',
                        'enhancement' => 'Peningkatan',
                        'refactor' => 'Refaktor',
                        'maintenance' => 'Maintenance',
                        'bug' => 'Bug',
                    ];
                    $statusBadges = [
                        'todo' => 'bg-slate-100 text-slate-700 border-slate-200 dot-slate-500',
                        'in_progress' => 'bg-sky-50 text-sky-700 border-sky-200 dot-sky-500',
                        'review' => 'bg-amber-50 text-amber-700 border-amber-200 dot-amber-500',
                        'done' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dot-emerald-500',
                    ];
                    $statusDots = [
                        'todo' => 'bg-slate-400',
                        'in_progress' => 'bg-sky-500',
                        'review' => 'bg-amber-500',
                        'done' => 'bg-emerald-500',
                    ];
                    $statusLabels = [
                        'todo' => 'To Do',
                        'in_progress' => 'In Progress',
                        'review' => 'Review',
                        'done' => 'Done',
                    ];
                @endphp

                {{-- TAMPILAN 1: MODE MOBILE & SETENGAH LAYAR (KARTU RESPONSIF, AMBIL ALIH LANGSUNG TERLIHAT TANPA SCROLL) --}}
                <div class="task-card-view-mobile lg:hidden divide-y divide-slate-100 bg-white">
                    @forelse ($tasks as $task)
                        @php
                            $todayWib = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
                            $targetDay = $task->target_date ? \Carbon\Carbon::parse($task->target_date)->startOfDay() : null;
                            $isActiveDeadline = $targetDay && $task->status !== 'done';
                            $isTaskOverdue = $isActiveDeadline && $targetDay->lt($todayWib);
                            $isTaskDueToday = $isActiveDeadline && $targetDay->equalTo($todayWib);
                        @endphp
                        <div class="p-4 hover:bg-slate-50/60 transition-colors" id="card-task-list-{{ $task->id }}">
                            {{-- Baris 1: Judul Tugas & Badge Tipe/Status --}}
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <div class="font-bold text-sm text-slate-900 leading-snug break-words">
                                        {{ $task->title }}
                                    </div>
                                    @php
                                        $taskCode = 'TASK-' . str_pad((string) $task->id, 3, '0', STR_PAD_LEFT);
                                        $taskCommitPrefix = match($task->task_type) { 'feature' => 'FEAT', 'enhancement' => 'IMPR', 'refactor' => 'REFACTOR', default => 'CHORE' };
                                        $taskCommitRef = "[{$taskCommitPrefix}] #{$taskCode}: {$task->title}";
                                    @endphp
                                    <div class="mt-1">
                                        @include('partials.copy-ticket-badge', ['code' => $taskCode, 'commitRef' => $taskCommitRef])
                                    </div>
                                    {{-- Proyek & Modul --}}
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        @if ($task->project)
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-800 border border-slate-200">
                                                <span class="w-1.5 h-1.5 rounded-full shrink-0" style="background-color: {{ $task->project->color ?? '#4F46E5' }}"></span>
                                                <span>{{ $task->project->code }}</span>
                                            </span>
                                        @endif
                                        @if ($task->module)
                                            <span class="text-xs text-slate-600 font-medium">
                                                {{ $task->module->name }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Tipe & Status --}}
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border {{ $typeBadges[$task->task_type] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                        {{ $typeLabels[$task->task_type] ?? $task->task_type }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $statusBadges[$task->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $statusDots[$task->status] ?? 'bg-slate-400' }}"></span>
                                        <span>{{ $statusLabels[$task->status] ?? $task->status }}</span>
                                    </span>
                                </div>
                            </div>

                            {{-- Deskripsi (Jika ada) --}}
                            @if ($task->description)
                                <p class="text-xs text-slate-500 mt-2 line-clamp-2 leading-relaxed" title="{{ $task->description }}">
                                    {{ \Illuminate\Support\Str::limit($task->description, 130) }}
                                </p>
                            @endif

                            {{-- Kendala (Jika ada) --}}
                            @if ($task->blocker_notes)
                                <div class="mt-2 inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    <span>Kendala:</span>
                                    <span class="truncate max-w-[240px]">{{ $task->blocker_notes }}</span>
                                </div>
                            @endif

                            {{-- Info Target Selesai & Ditugaskan --}}
                            <div class="mt-3 pt-2.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="cell-assignee flex items-center flex-wrap text-slate-600" style="column-gap: 1rem; row-gap: 0.5rem;">
                                    <span class="text-[11px] text-slate-400">Ditugaskan:</span>
                                    @php
                                        $allCardAssignees = collect();
                                        if ($task->assignee) {
                                            $allCardAssignees->push($task->assignee);
                                        }
                                        foreach ($task->teamMembers->where('status', 'accepted') as $tm) {
                                            if ($tm->user && (int) $tm->user_id !== (int) $task->assigned_to) {
                                                $allCardAssignees->push($tm->user);
                                            }
                                        }
                                    @endphp
                                    @forelse ($allCardAssignees as $member)
                                        <div class="flex items-center font-semibold text-slate-800" style="gap: 0.4rem;">
                                            @if ($member->foto_profil_url)
                                                <img src="{{ $member->foto_profil_url }}" alt="{{ $member->name }}" class="w-5 h-5 rounded-full object-cover border border-slate-200 shrink-0">
                                            @else
                                                <div class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-bold text-white shadow-2xs shrink-0" style="background-color: {{ $member->avatar_bg ?? '#1E293B' }}">
                                                    {{ $member->avatar ?? 'DV' }}
                                                </div>
                                            @endif
                                            <span>{{ $member->name }}</span>
                                            @if ((int)$member->id === (int)$user->id)
                                                <span class="text-[10px] font-semibold text-slate-500">(Anda)</span>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-xs text-slate-400 italic">Belum ditugaskan</span>
                                    @endforelse
                                </div>
                                <div class="text-[11px] {{ $isTaskOverdue ? 'text-rose-600 font-bold' : ($isTaskDueToday ? 'text-amber-700 font-semibold' : 'text-slate-500') }} flex items-center gap-1.5 flex-wrap">
                                    <svg class="w-3.5 h-3.5 {{ $isTaskOverdue ? 'text-rose-500' : ($isTaskDueToday ? 'text-amber-500' : 'text-slate-400') }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5"/>
                                    </svg>
                                    <span>{{ $task->target_date ? \Carbon\Carbon::parse($task->target_date)->translatedFormat('d M Y') : 'Tanpa batas' }}</span>
                                    @if ($isTaskOverdue)
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            Terlambat
                                        </span>
                                    @elseif ($isTaskDueToday)
                                        <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            Deadline Hari Ini
                                        </span>
                                    @endif
                                    @if ($task->attachment_url)
                                        <a href="{{ $task->attachment_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-600 hover:underline">
                                            <span>📎 {{ \Illuminate\Support\Str::limit($task->attachment_name ?: 'Lampiran', 20) }}</span>
                                        </a>
                                    @endif
                                </div>
                            </div>

                            {{-- Tombol Aksi di Kartu: Ambil Alih Langsung Terlihat Tanpa Scroll ke Kanan --}}
                            <div class="mt-3 pt-2 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100">
                                {{-- Fitur Ambil Alih / Persetujuan Tugas --}}
                                <div class="table-takeover-action inline-flex items-center">
                                    @if (! empty($task->pending_handover))
                                        @php $pending = $task->pending_handover; @endphp
                                        @if ((int)($pending['approver_id'] ?? 0) === (int)$user->id)
                                            <div class="inline-flex items-center gap-1.5 flex-wrap">
                                                <form method="POST" action="{{ route('tasks.handover.approve', $task->id) }}">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition cursor-pointer">✓ Setujui</button>
                                                </form>
                                                <form method="POST" action="{{ route('tasks.handover.reject', $task->id) }}">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition cursor-pointer">✕ Tolak</button>
                                                </form>
                                            </div>
                                        @elseif ((int)($pending['requested_by_id'] ?? 0) === (int)$user->id)
                                            <div class="inline-flex items-center gap-1.5 flex-wrap">
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1">
                                                    Menunggu {{ $pending['approver_name'] ?? 'Persetujuan' }}
                                                </span>
                                                <form method="POST" action="{{ route('tasks.handover.cancel', $task->id) }}">
                                                    @csrf
                                                    <button type="submit" class="px-2 py-1 text-[11px] font-semibold text-slate-600 hover:text-rose-700 bg-slate-100 hover:bg-rose-50 border border-slate-200 rounded-lg transition cursor-pointer">Batal</button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="inline-flex items-center text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1">
                                                Menunggu Persetujuan
                                            </span>
                                        @endif
                                    @elseif ($task->status !== 'done' && $task->assigned_to && ! $task->isTeamCollaborator($user))
                                        <button
                                            type="button"
                                            class="btn-takeover-task px-3 py-1.5 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200/80 rounded-lg transition flex items-center gap-1.5 cursor-pointer shadow-2xs"
                                            title="Ambil Alih Tugas dari {{ $task->assignee?->name ?? 'Developer lain' }}"
                                            aria-label="Ambil Alih Tugas {{ $task->title }}"
                                            data-task-id="{{ $task->id }}"
                                            data-task-title="{{ $task->title }}"
                                            data-project-name="{{ $task->project?->name }}"
                                            data-project-code="{{ $task->project?->code }}"
                                            data-developer-id="{{ $task->assigned_to }}"
                                            data-developer-name="{{ $task->assignee?->name ?? 'Belum Ditugaskan' }}"
                                            data-developer-role="{{ $task->assignee?->role ?? 'Developer' }}"
                                            data-developer-avatar="{{ $task->assignee?->avatar ?? 'DV' }}"
                                            data-developer-avatar-bg="{{ $task->assignee?->avatar_bg ?? '#1E293B' }}"
                                            data-developer-photo="{{ $task->assignee?->foto_profil_url ?? '' }}"
                                        >
                                            <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                                            </svg>
                                            <span>Ambil Alih</span>
                                        </button>
                                    @elseif ($task->assigned_to && ((int)$task->assigned_to === (int)$user->id || $user->isAdmin()))
                                        <div class="inline-flex items-center gap-1.5 flex-wrap">
                                            @if ((int)$task->assigned_to === (int)$user->id)
                                                <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-1">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                    <span>Tugas Anda</span>
                                                </span>
                                            @endif
                                            <button
                                                type="button"
                                                class="btn-transfer-task px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 rounded-lg transition flex items-center gap-1.5 cursor-pointer shadow-2xs"
                                                title="Alihkan Tugas ke Rekan Tim"
                                                aria-label="Alihkan Tugas {{ $task->title }}"
                                                data-task-id="{{ $task->id }}"
                                                data-task-title="{{ $task->title }}"
                                                data-project-name="{{ $task->project?->name }}"
                                                data-project-code="{{ $task->project?->code }}"
                                                data-current-assignee-id="{{ $task->assigned_to }}"
                                                data-current-assignee-name="{{ $task->assignee?->name ?? 'Anda' }}"
                                            >
                                                <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                                                </svg>
                                                <span>Alihkan ke Rekan</span>
                                            </button>
                                        </div>
                                    @elseif ($task->assigned_to && $task->isTeamCollaborator($user))
                                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-1">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Tim Anda</span>
                                        </span>
                                    @elseif ($task->status !== 'done' && ! $task->assigned_to)
                                        <button
                                            type="button"
                                            class="btn-takeover-task px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-lg transition flex items-center gap-1.5 cursor-pointer shadow-2xs"
                                            title="Ambil Tugas Ini"
                                            aria-label="Ambil Tugas Ini"
                                            data-task-id="{{ $task->id }}"
                                            data-task-title="{{ $task->title }}"
                                            data-project-name="{{ $task->project?->name }}"
                                            data-project-code="{{ $task->project?->code }}"
                                            data-developer-id=""
                                            data-developer-name="Belum Ditugaskan"
                                            data-developer-role="Tugas Terbuka"
                                            data-developer-avatar="--"
                                        >
                                            <svg class="w-3.5 h-3.5 text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                            </svg>
                                            <span>Ambil Tugas</span>
                                        </button>
                                    @endif
                                </div>

                                {{-- Tombol Buat Rilis (Hanya muncul jika Task sudah berstatus Done / Selesai) --}}
                                @if ($task->status === 'done')
                                    @if ($task->repoHistories->isNotEmpty())
                                        <a
                                            href="{{ route('releases.index', ['search' => $task->title]) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition"
                                            title="Lihat riwayat rilis tugas ini"
                                        >
                                            <span>✓ Dirilis</span>
                                        </a>
                                    @elseif ($user->isAdmin())
                                        <a
                                            href="{{ route('releases.index', ['create' => 1, 'project_id' => $task->project_id, 'task_id' => $task->id]) }}"
                                            class="btn-create-release-from-task inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition shadow-2xs"
                                            title="Catat rilis untuk tugas yang sudah selesai ini"
                                        >
                                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.386a10.96 10.96 0 003.882-3.882c.486-.827.313-1.908-.386-2.607L9.762 3.659A2.25 2.25 0 009.568 3z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
                                            </svg>
                                            <span>Buat Rilis</span>
                                        </a>
                                    @endif
                                @endif

                                {{-- Tombol Edit (Untuk Admin, PIC, atau anggota tim yang bergabung) --}}
                                @if ($user->isAdmin() || $task->isTeamCollaborator($user))
                                    <button
                                        type="button"
                                        class="btn-edit-task inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition cursor-pointer shadow-2xs"
                                        title="Edit Tugas: {{ $task->title }}"
                                        aria-label="Edit Tugas {{ $task->title }}"
                                        data-task-id="{{ $task->id }}"
                                        data-project-id="{{ $task->project_id }}"
                                        data-module-id="{{ $task->module_id }}"
                                        data-title="{{ $task->title }}"
                                        data-description="{{ $task->description }}"
                                        data-task-type="{{ $task->task_type }}"
                                        data-status="{{ $task->status }}"
                                        data-start-date="{{ $task->start_date ? \Carbon\Carbon::parse($task->start_date)->format('Y-m-d') : '' }}"
                                        data-target-date="{{ $task->target_date ? \Carbon\Carbon::parse($task->target_date)->format('Y-m-d') : '' }}"
                                        data-blocker-notes="{{ $task->blocker_notes }}"
                                        data-assigned-to="{{ $task->assigned_to }}"
                                        data-assignee-name="{{ $task->assignee?->name ?? 'Belum Ditugaskan' }}"
                                        data-attachment-url="{{ $task->attachment_url ?? '' }}"
                                        data-attachment-name="{{ $task->attachment_name ?? '' }}"
                                        data-team-count="{{ $task->teamMembers->where('status', 'accepted')->count() }}"
                                        data-team-member-ids="{{ $task->teamMembers->where('status', 'accepted')->pluck('user_id')->implode(',') }}"
                                    >
                                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                                        </svg>
                                        <span>Edit</span>
                                    </button>
                                @endif

                                {{-- Tombol Hapus (Untuk pemilik tugas atau Admin) --}}
                                @if ($user->isAdmin() || (int) $task->assigned_to === (int) $user->id)
                                    <button
                                        type="button"
                                        class="btn-delete-task p-1.5 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer"
                                        title="Hapus Tugas: {{ $task->title }}"
                                        aria-label="Hapus Tugas {{ $task->title }}"
                                        data-task-id="{{ $task->id }}"
                                        data-title="{{ $task->title }}"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-12 px-4 text-center">
                            <div class="flex flex-col items-center justify-center text-slate-400">
                                <svg class="w-10 h-10 mb-2.5 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2.25 2.25 0 01-2.25-2.25V5.25A2.25 2.25 0 017 3h10a2.25 2.25 0 012.25 2.25v13.5A2.25 2.25 0 0119 21z"/>
                                </svg>
                                <p class="text-sm font-semibold text-slate-600">Belum ada tugas ditemukan</p>
                                <p class="text-xs text-slate-400 mt-0.5">Coba sesuaikan filter atau tambahkan tugas baru melalui tombol di atas.</p>
                            </div>
                        </div>
                    @endforelse
                </div>

                {{-- TAMPILAN 2: MODE DESKTOP LENGKAP (TABEL DENGAN FORMAT LEBAR) --}}
                <div class="task-table-view-desktop hidden lg:block overflow-x-auto min-w-full">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200 select-none">
                            <tr>
                                <th scope="col" class="py-3.5 pl-5 pr-3">Tugas</th>
                                <th scope="col" class="py-3.5 px-3">Proyek &amp; Modul</th>
                                <th scope="col" class="py-3.5 px-3">Tipe</th>
                                <th scope="col" class="py-3.5 px-3">Status</th>
                                <th scope="col" class="py-3.5 px-3">Target Selesai</th>
                                <th scope="col" class="py-3.5 px-3">Ditugaskan</th>
                                <th scope="col" class="py-3.5 pl-3 pr-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($tasks as $task)
                                <tr class="hover:bg-slate-50/70 transition-colors" id="row-task-{{ $task->id }}">
                                    {{-- 1. Judul & Deskripsi Tugas (Satu atau Dua Kalimat Inti) --}}
                                    <td class="py-4 pl-5 pr-3 max-w-xs sm:max-w-sm">
                                        @php
                                            $taskCode = 'TASK-' . str_pad((string) $task->id, 3, '0', STR_PAD_LEFT);
                                            $taskCommitPrefix = match($task->task_type) { 'feature' => 'FEAT', 'enhancement' => 'IMPR', 'refactor' => 'REFACTOR', default => 'CHORE' };
                                            $taskCommitRef = "[{$taskCommitPrefix}] #{$taskCode}: {$task->title}";
                                        @endphp
                                        <div class="mb-1">
                                            @include('partials.copy-ticket-badge', ['code' => $taskCode, 'commitRef' => $taskCommitRef])
                                        </div>
                                        <div class="font-bold text-slate-900 leading-snug">{{ $task->title }}</div>
                                        @if ($task->description)
                                            <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed" title="{{ $task->description }}">
                                                {{ \Illuminate\Support\Str::limit($task->description, 130) }}
                                            </p>
                                        @else
                                            <p class="text-xs text-slate-400 italic mt-0.5">Tanpa deskripsi</p>
                                        @endif
                                        @if ($task->blocker_notes)
                                            <div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                <span>Kendala:</span>
                                                <span class="truncate max-w-[200px]">{{ $task->blocker_notes }}</span>
                                            </div>
                                        @endif
                                        @if ($task->attachment_url)
                                            <div class="mt-1.5">
                                                <a href="{{ $task->attachment_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition" title="{{ $task->attachment_name }}">
                                                    <span>📎 {{ \Illuminate\Support\Str::limit($task->attachment_name ?: 'Lampiran', 28) }}</span>
                                                </a>
                                            </div>
                                        @endif
                                    </td>

                                    {{-- 2. Proyek & Modul (Disatukan) --}}
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        <div class="flex flex-col items-start gap-1">
                                            @if ($task->project)
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-800 border border-slate-200">
                                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $task->project->color ?? '#4F46E5' }}"></span>
                                                    <span>{{ $task->project->code }}</span>
                                                </span>
                                            @endif
                                            @if ($task->module)
                                                <span class="text-xs text-slate-600 font-medium truncate max-w-[150px]" title="{{ $task->module->name }}">
                                                    {{ $task->module->name }}
                                                </span>
                                            @elseif (!$task->project)
                                                <span class="text-xs text-slate-400 italic">-</span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- 3. Tipe Tugas --}}
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded text-[11px] font-bold uppercase tracking-wider border {{ $typeBadges[$task->task_type] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                            {{ $typeLabels[$task->task_type] ?? $task->task_type }}
                                        </span>
                                    </td>

                                    {{-- 4. Status Tugas --}}
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold border {{ $statusBadges[$task->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusDots[$task->status] ?? 'bg-slate-400' }}"></span>
                                            <span>{{ $statusLabels[$task->status] ?? $task->status }}</span>
                                        </span>
                                    </td>

                                    {{-- 5. Target Selesai (Deadline) --}}
                                    <td class="py-4 px-3 whitespace-nowrap text-xs font-medium">
                                        @if ($task->target_date)
                                            @php
                                                $todayWibRow = \Carbon\Carbon::now('Asia/Jakarta')->startOfDay();
                                                $targetDayRow = \Carbon\Carbon::parse($task->target_date)->startOfDay();
                                                $isActiveRow = $task->status !== 'done';
                                                $isRowOverdue = $isActiveRow && $targetDayRow->lt($todayWibRow);
                                                $isRowDueToday = $isActiveRow && $targetDayRow->equalTo($todayWibRow);
                                            @endphp
                                            <div class="flex items-center gap-1.5 flex-wrap {{ $isRowOverdue ? 'text-rose-600 font-bold' : ($isRowDueToday ? 'text-amber-700 font-semibold' : 'text-slate-600') }}">
                                                <svg class="w-3.5 h-3.5 {{ $isRowOverdue ? 'text-rose-500' : ($isRowDueToday ? 'text-amber-500' : 'text-slate-400') }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 9v7.5"/>
                                                </svg>
                                                <span>{{ \Carbon\Carbon::parse($task->target_date)->translatedFormat('d M Y') }}</span>
                                                @if ($isRowOverdue)
                                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                        Terlambat
                                                    </span>
                                                @elseif ($isRowDueToday)
                                                    <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                        Deadline Hari Ini
                                                    </span>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-slate-400 italic">Tanpa batas</span>
                                        @endif
                                    </td>

                                    {{-- 6. Ditugaskan Kepada --}}
                                    <td class="cell-assignee py-4 px-3 whitespace-nowrap">
                                        @php
                                            $allRowAssignees = collect();
                                            if ($task->assignee) {
                                                $allRowAssignees->push($task->assignee);
                                            }
                                            foreach ($task->teamMembers->where('status', 'accepted') as $tm) {
                                                if ($tm->user && (int) $tm->user_id !== (int) $task->assigned_to) {
                                                    $allRowAssignees->push($tm->user);
                                                }
                                            }
                                        @endphp
                                        @if ($allRowAssignees->isNotEmpty())
                                            <div class="flex flex-col gap-1.5">
                                                @foreach ($allRowAssignees as $member)
                                                    <div class="flex items-center gap-2">
                                                        @if ($member->foto_profil_url)
                                                            <img src="{{ $member->foto_profil_url }}" alt="{{ $member->name }}" class="w-6 h-6 rounded-full object-cover border border-slate-200">
                                                        @else
                                                            <div class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold text-white shadow-2xs" style="background-color: {{ $member->avatar_bg ?? '#1E293B' }}">
                                                                {{ $member->avatar ?? 'DV' }}
                                                            </div>
                                                        @endif
                                                        <span class="text-xs font-semibold text-slate-800">{{ $member->name }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400 italic">Belum ditugaskan</span>
                                        @endif
                                    </td>

                                    {{-- 7. Tombol Aksi --}}
                                    <td class="py-4 pl-3 pr-5 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1.5 justify-end">
                                            {{-- Fitur Ambil Alih / Persetujuan Tugas --}}
                                            <div class="table-takeover-action inline-flex items-center">
                                                @if (! empty($task->pending_handover))
                                                    @php $pending = $task->pending_handover; @endphp
                                                    @if ((int)($pending['approver_id'] ?? 0) === (int)$user->id)
                                                        <div class="inline-flex items-center gap-1">
                                                            <form method="POST" action="{{ route('tasks.handover.approve', $task->id) }}">
                                                                @csrf
                                                                <button type="submit" class="px-2 py-1 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded transition cursor-pointer">✓ Setujui</button>
                                                            </form>
                                                            <form method="POST" action="{{ route('tasks.handover.reject', $task->id) }}">
                                                                @csrf
                                                                <button type="submit" class="px-2 py-1 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded transition cursor-pointer">✕ Tolak</button>
                                                            </form>
                                                        </div>
                                                    @elseif ((int)($pending['requested_by_id'] ?? 0) === (int)$user->id)
                                                        <div class="inline-flex items-center gap-1">
                                                            <span class="inline-flex items-center text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded px-2 py-0.5">
                                                                Menunggu {{ $pending['approver_name'] ?? 'Persetujuan' }}
                                                            </span>
                                                            <form method="POST" action="{{ route('tasks.handover.cancel', $task->id) }}">
                                                                @csrf
                                                                <button type="submit" class="px-2 py-0.5 text-[11px] font-semibold text-slate-600 hover:text-rose-700 bg-slate-100 hover:bg-rose-50 border border-slate-200 rounded transition cursor-pointer">Batal</button>
                                                            </form>
                                                        </div>
                                                    @else
                                                        <span class="inline-flex items-center text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 rounded px-2 py-0.5">
                                                            Menunggu Persetujuan
                                                        </span>
                                                    @endif
                                                @elseif ($task->status !== 'done' && $task->assigned_to && ! $task->isTeamCollaborator($user))
                                                    <button
                                                        type="button"
                                                        class="btn-takeover-task px-2.5 py-1 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200/80 rounded-md transition flex items-center gap-1 cursor-pointer"
                                                        title="Ambil Alih Tugas dari {{ $task->assignee?->name ?? 'Developer lain' }}"
                                                        aria-label="Ambil Alih Tugas {{ $task->title }}"
                                                        data-task-id="{{ $task->id }}"
                                                        data-task-title="{{ $task->title }}"
                                                        data-project-name="{{ $task->project?->name }}"
                                                        data-project-code="{{ $task->project?->code }}"
                                                        data-developer-id="{{ $task->assigned_to }}"
                                                        data-developer-name="{{ $task->assignee?->name ?? 'Belum Ditugaskan' }}"
                                                        data-developer-role="{{ $task->assignee?->role ?? 'Developer' }}"
                                                        data-developer-avatar="{{ $task->assignee?->avatar ?? 'DV' }}"
                                                        data-developer-avatar-bg="{{ $task->assignee?->avatar_bg ?? '#1E293B' }}"
                                                        data-developer-photo="{{ $task->assignee?->foto_profil_url ?? '' }}"
                                                    >
                                                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                                                        </svg>
                                                        <span>Ambil Alih</span>
                                                    </button>
                                                @elseif ($task->assigned_to && ((int)$task->assigned_to === (int)$user->id || $user->isAdmin()))
                                                    <div class="inline-flex items-center gap-1.5 justify-end">
                                                        @if ((int)$task->assigned_to === (int)$user->id)
                                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2 py-0.5">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                                <span>Tugas Anda</span>
                                                            </span>
                                                        @endif
                                                        <button
                                                            type="button"
                                                            class="btn-transfer-task px-2.5 py-1 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 rounded transition flex items-center gap-1 cursor-pointer"
                                                            title="Alihkan Tugas ke Rekan Tim"
                                                            aria-label="Alihkan Tugas {{ $task->title }}"
                                                            data-task-id="{{ $task->id }}"
                                                            data-task-title="{{ $task->title }}"
                                                            data-project-name="{{ $task->project?->name }}"
                                                            data-project-code="{{ $task->project?->code }}"
                                                            data-current-assignee-id="{{ $task->assigned_to }}"
                                                            data-current-assignee-name="{{ $task->assignee?->name ?? 'Anda' }}"
                                                        >
                                                            <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                                                            </svg>
                                                            <span>Alihkan</span>
                                                        </button>
                                                    </div>
                                                @elseif ($task->assigned_to && $task->isTeamCollaborator($user))
                                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2 py-0.5">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                        <span>Tim Anda</span>
                                                    </span>
                                                @elseif ($task->status !== 'done' && ! $task->assigned_to)
                                                    <button
                                                        type="button"
                                                        class="btn-takeover-task px-2.5 py-1 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-200 rounded-md transition flex items-center gap-1 cursor-pointer"
                                                        title="Ambil Tugas Ini"
                                                        aria-label="Ambil Tugas Ini"
                                                        data-task-id="{{ $task->id }}"
                                                        data-task-title="{{ $task->title }}"
                                                        data-project-name="{{ $task->project?->name }}"
                                                        data-project-code="{{ $task->project?->code }}"
                                                        data-developer-id=""
                                                        data-developer-name="Belum Ditugaskan"
                                                        data-developer-role="Tugas Terbuka"
                                                        data-developer-avatar="--"
                                                    >
                                                        <svg class="w-3.5 h-3.5 text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                                        </svg>
                                                        <span>Ambil Tugas</span>
                                                    </button>
                                                @endif
                                            </div>

                                            {{-- Tombol Buat Rilis (Hanya muncul jika Task sudah berstatus Done / Selesai) --}}
                                @if ($task->status === 'done')
                                    @if ($task->repoHistories->isNotEmpty())
                                        <a
                                            href="{{ route('releases.index', ['search' => $task->title]) }}"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition"
                                            title="Lihat riwayat rilis tugas ini"
                                        >
                                            <span>✓ Dirilis</span>
                                        </a>
                                    @elseif ($user->isAdmin())
                                        <a
                                            href="{{ route('releases.index', ['create' => 1, 'project_id' => $task->project_id, 'task_id' => $task->id]) }}"
                                            class="btn-create-release-from-task inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition shadow-2xs"
                                            title="Catat rilis untuk tugas yang sudah selesai ini"
                                        >
                                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.386a10.96 10.96 0 003.882-3.882c.486-.827.313-1.908-.386-2.607L9.762 3.659A2.25 2.25 0 009.568 3z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
                                            </svg>
                                            <span>Buat Rilis</span>
                                        </a>
                                    @endif
                                @endif

                                            {{-- Tombol Edit (Untuk Admin, PIC, atau anggota tim yang bergabung) --}}
                                            @if ($user->isAdmin() || $task->isTeamCollaborator($user))
                                                <button
                                                    type="button"
                                                    class="btn-edit-task p-1.5 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer"
                                                    title="Edit Tugas: {{ $task->title }}"
                                                    aria-label="Edit Tugas {{ $task->title }}"
                                                    data-task-id="{{ $task->id }}"
                                                    data-project-id="{{ $task->project_id }}"
                                                    data-module-id="{{ $task->module_id }}"
                                                    data-title="{{ $task->title }}"
                                                    data-description="{{ $task->description }}"
                                                    data-task-type="{{ $task->task_type }}"
                                                    data-status="{{ $task->status }}"
                                                    data-start-date="{{ $task->start_date ? \Carbon\Carbon::parse($task->start_date)->format('Y-m-d') : '' }}"
                                                    data-target-date="{{ $task->target_date ? \Carbon\Carbon::parse($task->target_date)->format('Y-m-d') : '' }}"
                                                    data-blocker-notes="{{ $task->blocker_notes }}"
                                                    data-assigned-to="{{ $task->assigned_to }}"
                                                    data-assignee-name="{{ $task->assignee?->name ?? 'Belum Ditugaskan' }}"
                                                    data-attachment-url="{{ $task->attachment_url ?? '' }}"
                                                    data-attachment-name="{{ $task->attachment_name ?? '' }}"
                                                    data-team-count="{{ $task->teamMembers->where('status', 'accepted')->count() }}"
                                                    data-team-member-ids="{{ $task->teamMembers->where('status', 'accepted')->pluck('user_id')->implode(',') }}"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                                                    </svg>
                                                </button>
                                            @endif

                                            {{-- Tombol Hapus (Untuk pemilik tugas atau Admin) --}}
                                            @if ($user->isAdmin() || (int) $task->assigned_to === (int) $user->id)
                                                <button
                                                    type="button"
                                                    class="btn-delete-task p-1.5 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer"
                                                    title="Hapus Tugas: {{ $task->title }}"
                                                    aria-label="Hapus Tugas {{ $task->title }}"
                                                    data-task-id="{{ $task->id }}"
                                                    data-title="{{ $task->title }}"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                                    </svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-12 px-4 text-center">
                                        <div class="flex flex-col items-center justify-center text-slate-400">
                                            <svg class="w-10 h-10 mb-2.5 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2.25 2.25 0 01-2.25-2.25V5.25A2.25 2.25 0 017 3h10a2.25 2.25 0 012.25 2.25v13.5A2.25 2.25 0 0119 21z"/>
                                            </svg>
                                            <p class="text-sm font-semibold text-slate-600">Belum ada tugas ditemukan</p>
                                            <p class="text-xs text-slate-400 mt-0.5">Coba sesuaikan filter atau tambahkan tugas baru melalui tombol di atas.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paginasi Bersih --}}
                @if ($tasks->hasPages())
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200">
                        {{ $tasks->links() }}
                    </div>
                @endif
            </div>

        </main>
    </div>

    {{-- MODAL POP-UP TAMBAH / EDIT TUGAS (Tanpa Pindah Halaman) --}}
    <div
        id="modal-task-form"
        class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden"
        aria-labelledby="modal-task-form-title"
        role="dialog"
        aria-modal="true"
    >
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-xl w-full overflow-hidden transition-all transform duration-200">
            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-slate-50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10"/>
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-task-form-title" class="text-base font-bold text-slate-900 leading-tight">Tambah Tugas Baru</h3>
                        <p class="text-xs text-slate-500 font-medium">Lengkapi rincian tugas untuk pengembang.</p>
                    </div>
                </div>
                <button
                    type="button"
                    id="btn-close-task-modal"
                    class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200/60 transition cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Form Tambah/Edit Tugas --}}
            <form id="form-task-action" method="POST" action="{{ route('tasks.store') }}" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                @csrf
                <input type="hidden" id="task-id" name="task_id" value="">

                {{-- Alert Error Validasi --}}
                <div id="task-form-error" class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                    <span id="task-form-error-text">Terjadi kesalahan validasi.</span>
                </div>

                {{-- Banner Mode Baca & Diskusi untuk Developer Non-PIC --}}
                <div id="task-form-readonly-notice" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800">
                    Mode Baca &amp; Diskusi: Anda dapat melihat detail tugas ini dan berdiskusi di kolom komentar di bawah.
                </div>

                {{-- 0. Pilih dari Laporan Bug (Opsional, khusus saat Tambah Tugas) --}}
                <div id="source-bug-container" class="rounded-lg border border-indigo-200/80 bg-indigo-50/40 p-3">
                    <label for="input-source-bug" class="block text-xs font-semibold text-indigo-950 mb-1">
                        Ambil dari Laporan Bug (Opsional)
                    </label>
                    <select
                        id="input-source-bug"
                        name="source_bug_id"
                        class="block w-full rounded-lg border border-indigo-200 bg-white py-2 pl-3 pr-8 text-xs sm:text-sm text-slate-900 transition focus:border-indigo-600 focus:outline-none focus:ring-1 focus:ring-indigo-600 cursor-pointer"
                    >
                        <option value="">-- Buat Tugas Manual (Tidak dari Bug) --</option>
                        @foreach (($availableBugs ?? collect()) as $availBug)
                            @php
                                $bugDesc = "Tindak lanjut perbaikan bug (#{$availBug->id} - Keparahan: " . strtoupper($availBug->severity) . ").\n\nDeskripsi Bug: " . ($availBug->description ?: '-');
                                if (! empty($availBug->root_cause)) {
                                    $bugDesc .= "\n\nRoot Cause: " . $availBug->root_cause;
                                }
                            @endphp
                            <option
                                value="{{ $availBug->id }}"
                                data-project-id="{{ $availBug->project_id }}"
                                data-module-id="{{ $availBug->module_id ?? '' }}"
                                data-title="[Bug Fix] {{ $availBug->title }}"
                                data-description="{{ $bugDesc }}"
                            >
                                [{{ $availBug->project?->code ?? 'BUG' }}] {{ $availBug->title }} ({{ strtoupper($availBug->severity) }})
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-indigo-700">Memilih bug akan mengisi otomatis Judul, Proyek, Modul, Tipe (Maintenance), dan Deskripsi.</p>
                </div>

                {{-- 1. Judul Tugas --}}
                <div>
                    <label for="input-task-title" class="block text-xs font-semibold text-slate-800 mb-1">
                        Judul Tugas <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="input-task-title"
                        name="title"
                        type="text"
                        required
                        class="block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                        placeholder="Contoh: Implementasi integrasi payment gateway"
                    >
                </div>

                {{-- 2. Proyek & Modul --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="input-task-project" class="block text-xs font-semibold text-slate-800 mb-1">
                            Proyek <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="input-task-project"
                            name="project_id"
                            required
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-3 pr-8 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="">Pilih Proyek</option>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}">[{{ $proj->code }}] {{ $proj->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="input-task-module" class="block text-xs font-semibold text-slate-800 mb-1">
                            Modul (Opsional)
                        </label>
                        <select
                            id="input-task-module"
                            name="module_id"
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-3 pr-8 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="">Tanpa Modul Khusus</option>
                            @foreach ($modules as $mod)
                                <option value="{{ $mod->id }}" data-project-id="{{ $mod->project_id }}">
                                    {{ $mod->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- 3. Tipe Tugas & Status --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="input-task-type" class="block text-xs font-semibold text-slate-800 mb-1">
                            Tipe Tugas <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="input-task-type"
                            name="task_type"
                            required
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-3 pr-8 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="feature">Fitur (Feature)</option>
                            <option value="enhancement">Peningkatan (Enhancement)</option>
                            <option value="refactor">Refaktor (Refactor)</option>
                            <option value="maintenance">Pemeliharaan (Maintenance)</option>
                        </select>
                    </div>

                    <div>
                        <label for="input-task-status" class="block text-xs font-semibold text-slate-800 mb-1">
                            Status <span class="text-rose-500">*</span>
                        </label>
                        <select
                            id="input-task-status"
                            name="status"
                            required
                            class="block w-full rounded-lg border border-slate-300 py-2 pl-3 pr-8 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                            <option value="todo">To Do</option>
                            <option value="in_progress">In Progress</option>
                            <option value="review">Review</option>
                            <option value="done">Done</option>
                        </select>
                    </div>
                </div>

                {{-- 4. Target Deadline & Ditugaskan Kepada --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                    <div>
                        <label for="input-task-target-date" class="flex items-center text-xs font-semibold text-slate-800 mb-1" style="min-height: 28px;">
                            Target Selesai (Deadline)
                        </label>
                        <input
                            id="input-task-target-date"
                            name="target_date"
                            type="date"
                            style="height: 40px;"
                            class="block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                        >
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1" style="min-height: 28px;">
                            <label for="{{ $user->isAdmin() ? 'input-task-assigned-to' : '' }}" class="block text-xs font-semibold text-slate-800">
                                Penanggung Jawab
                            </label>
                            <div id="task-create-mode-toggle" class="inline-flex rounded-lg border border-slate-300 bg-slate-200 p-0.5 text-[11px] font-semibold">
                                <button type="button" data-task-mode="mandiri"
                                    onclick="window.setTaskWorkMode('mandiri')"
                                    class="px-2.5 py-0.5 rounded-md transition cursor-pointer"
                                    style="background-color: #4f46e5; color: #ffffff;">Mandiri</button>
                                <button type="button" data-task-mode="tim"
                                    onclick="window.setTaskWorkMode('tim')"
                                    class="px-2.5 py-0.5 rounded-md text-slate-600 transition cursor-pointer"
                                    style="background-color: transparent;">Tim</button>
                            </div>
                            <script>
                                window.setTaskWorkMode = window.setTaskWorkMode || ((mode, keepSinglePic = false) => {
                                    const btnM = document.querySelector('[data-task-mode="mandiri"]');
                                    const btnT = document.querySelector('[data-task-mode="tim"]');
                                    const singlePic = document.getElementById('input-task-assigned-to');
                                    const wrap = document.getElementById('task-create-team-wrapper');
                                    const panel = document.getElementById('task-create-team-panel');
                                    const defaultLbl = @json($user->isAdmin() ? '-- Pilih Anggota Tim --' : '-- Undang Rekan Tim --');
                                    const isTeam = mode === 'tim';
                                    if (btnM) {
                                        btnM.style.backgroundColor = isTeam ? 'transparent' : '#4f46e5';
                                        btnM.style.color = isTeam ? '' : '#ffffff';
                                        btnM.classList.toggle('text-slate-600', isTeam);
                                    }
                                    if (btnT) {
                                        btnT.style.backgroundColor = isTeam ? '#4f46e5' : 'transparent';
                                        btnT.style.color = isTeam ? '#ffffff' : '';
                                        btnT.classList.toggle('text-slate-600', !isTeam);
                                    }
                                    if (singlePic) singlePic.classList.toggle('hidden', isTeam && !keepSinglePic);
                                    if (wrap) wrap.classList.toggle('hidden', !isTeam || keepSinglePic);
                                    if (!isTeam) {
                                        if (panel) panel.classList.add('hidden');
                                        document.querySelectorAll('input[name="task_create_team_ids[]"]').forEach(c => { c.checked = false; });
                                        const lbl = document.getElementById('task-create-team-label');
                                        if (lbl) lbl.textContent = defaultLbl;
                                    }
                                });
                            </script>
                        </div>
                        @if ($user->isAdmin())
                            <select
                                id="input-task-assigned-to"
                                name="assigned_to"
                                style="height: 40px;"
                                class="block w-full rounded-lg border border-slate-300 py-2 pl-3 pr-8 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                            >
                                <option value="">-- Belum Ditugaskan (Open) --</option>
                                @foreach ($developers as $dev)
                                    <option value="{{ $dev->id }}">{{ $dev->name }} ({{ (int) ($dev->active_tasks_count ?? 0) }} tugas aktif)</option>
                                @endforeach
                            </select>
                        @else
                            <div id="task-self-pic-box" class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-700 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                    </svg>
                                    <span id="display-task-assigned-name" class="font-semibold text-slate-900">{{ $user->name }}</span>
                                </div>
                                <span id="display-task-assigned-badge" class="hidden"></span>
                            </div>
                        @endif

                        {{-- Dropdown Checklist Anggota Tim / Undangan Tim --}}
                        <div id="task-create-team-wrapper" class="hidden relative {{ $user->isAdmin() ? '' : 'mt-2' }}">
                            <button
                                type="button"
                                id="task-create-team-btn"
                                onclick="document.getElementById('task-create-team-panel')?.classList.toggle('hidden')"
                                style="height: 40px;"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800 flex items-center justify-between gap-2 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 cursor-pointer"
                            >
                                <span id="task-create-team-label" class="truncate">{{ $user->isAdmin() ? '-- Pilih Anggota Tim --' : '-- Undang Rekan Tim --' }}</span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5"/>
                                </svg>
                            </button>
                            <div id="task-create-team-panel" class="hidden absolute left-0 right-0 top-full mt-1.5 z-40 rounded-lg border border-slate-200 bg-white shadow-xl p-2 max-h-44 overflow-y-auto space-y-1">
                                @foreach ($developers as $dev)
                                    @if ($user->isAdmin() || (int) $dev->id !== (int) $user->id)
                                        <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer hover:bg-slate-50 rounded px-2 py-1.5 transition-colors">
                                            <input type="checkbox" name="task_create_team_ids[]" value="{{ $dev->id }}" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                onchange="const n = document.querySelectorAll('input[name=\'task_create_team_ids[]\']:checked').length; const lbl = document.getElementById('task-create-team-label'); if (lbl) lbl.textContent = n > 0 ? ('{{ $user->isAdmin() ? 'Anggota Tim' : 'Undang Rekan' }} (' + n + ' dipilih)') : '{{ $user->isAdmin() ? '-- Pilih Anggota Tim --' : '-- Undang Rekan Tim --' }}';">
                                            <span class="truncate">{{ $dev->name }}</span>
                                        </label>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 5. Catatan Kendala / Blocker --}}
                <div>
                    <label for="input-task-blocker" class="block text-xs font-semibold text-slate-800 mb-1">
                        Catatan Kendala (Blocker Notes)
                    </label>
                    <input
                        id="input-task-blocker"
                        name="blocker_notes"
                        type="text"
                        placeholder="Contoh: Menunggu review spesifikasi teknis dari klien"
                        class="block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"
                    >
                </div>

                {{-- 6. Deskripsi Tugas --}}
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label for="input-task-description" class="block text-xs font-semibold text-slate-800">
                            Deskripsi Lengkap
                        </label>
                        <button type="button" onclick="window.insertBugReportTemplate('input-task-description')" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                            Isi Template Laporan Bug
                        </button>
                    </div>
                    <textarea
                        id="input-task-description"
                        name="description"
                        rows="3"
                        placeholder="Uraikan instruksi atau kriteria tugas secara ringkas..."
                        class="block w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 resize-none"
                    ></textarea>
                </div>

                {{-- 7. Lampiran File (Opsional) --}}
                <div>
                    <label for="input-task-attachment" class="block text-xs font-semibold text-slate-800 mb-1">
                        Lampiran File (Opsional)
                    </label>
                    <div id="task-attachment-current" class="hidden mb-2 rounded-lg border border-indigo-200 bg-indigo-50/60 px-3 py-2 space-y-2">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <a id="task-attachment-link" href="#" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-indigo-700 hover:underline truncate">
                                📎 <span id="task-attachment-name"></span>
                            </a>
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-medium text-rose-600 cursor-pointer">
                                <input type="checkbox" id="input-task-hapus-attachment" name="hapus_attachment" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                                <span>Hapus lampiran</span>
                            </label>
                        </div>
                        <div class="flex items-end gap-3 flex-wrap">
                            <img id="task-attachment-preview" src="" alt="Preview lampiran" class="hidden max-h-36 rounded-lg border border-slate-200 bg-white object-contain">
                            <button type="button" id="btn-annotate-task" class="hidden px-2.5 py-1.5 rounded-lg border border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-semibold cursor-pointer">
                                ✏️ Anotasi Gambar
                            </button>
                        </div>
                    </div>
                    <input
                        id="input-task-attachment"
                        name="attachment"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx,.xls,.xlsx,.txt,.zip"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200 cursor-pointer"
                    >
                    <p class="text-[11px] text-slate-500 mt-1">Format: JPG, PNG, PDF, DOC/X, XLS/X, TXT, ZIP (Maks. 5 MB).</p>
                </div>

                {{-- Tim Pengerjaan Tugas --}}
                @include('partials.ticket-team', ['prefix' => 'task-form', 'developers' => $developers])

                {{-- Diskusi & Komentar Tugas --}}
                @include('partials.comments', ['prefix' => 'task-form'])

                {{-- Tombol Aksi Modal Form --}}
                <div class="flex items-center justify-end gap-2.5 pt-4 border-t border-slate-200">
                    <button
                        type="button"
                        id="btn-cancel-task-form"
                        class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="btn-submit-task-form"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer shadow-sm"
                    >
                        <span id="submit-task-text">Simpan Tugas</span>
                        <svg id="submit-task-spinner" class="hidden w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS TUGAS --}}
    <div
        id="modal-delete-task"
        class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden"
        aria-labelledby="modal-delete-title"
        role="dialog"
        aria-modal="true"
    >
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-md w-full overflow-hidden transition-all transform duration-200 p-6 text-center">
            <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                </svg>
            </div>
            <h3 id="modal-delete-title" class="text-lg font-bold text-slate-900">Hapus Tugas Ini?</h3>
            <p class="text-sm text-slate-600 mt-1.5">Tugas <strong id="delete-task-title" class="text-slate-900"></strong> akan dihapus permanen dari sistem.</p>

            <div class="flex items-center justify-center gap-3 mt-6">
                <button
                    type="button"
                    id="btn-cancel-delete"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="btn-confirm-delete"
                    class="px-4 py-2.5 rounded-lg bg-rose-600 text-sm font-semibold text-white hover:bg-rose-700 transition cursor-pointer shadow-xs"
                >
                    Hapus Tugas
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL POP-UP KONFIRMASI AMBIL ALIH TUGAS --}}
    <div
        id="modal-takeover-task"
        class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden"
        aria-labelledby="modal-takeover-title"
        role="dialog"
        aria-modal="true"
    >
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden transition-all transform duration-200">
            {{-- Header Modal --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-amber-50/60">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 border border-amber-200/80 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-takeover-title" class="text-base font-bold text-slate-900 leading-tight">Konfirmasi Ambil Alih Tugas</h3>
                        <p class="text-xs text-amber-800 font-medium">Informasi tugas dan pengembang yang sedang bertugas</p>
                    </div>
                </div>
                <button
                    type="button"
                    id="btn-close-takeover-modal"
                    class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200/60 transition cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Isi Notifikasi Rincian Tugas, Developer & Proyek --}}
            <div class="p-6 space-y-4">
                <p class="text-sm text-slate-700 leading-relaxed">
                    Anda akan mengambil alih tanggung jawab pengerjaan tugas ini dari developer yang sedang bertugas:
                </p>

                {{-- Kartu Info Notifikasi (Developer Lain & Proyek yang Sedang Dikerjakan) --}}
                <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-4 space-y-3">
                    {{-- Nama Developer Lain --}}
                    <div class="flex items-start gap-3">
                        <div class="relative shrink-0 mt-0.5">
                            <img id="takeover-dev-photo" src="" alt="Foto Developer" class="w-10 h-10 rounded-full object-cover border border-slate-200 shadow-xs hidden">
                            <div
                                id="takeover-dev-avatar"
                                class="w-10 h-10 rounded-full bg-slate-900 text-white flex items-center justify-center text-xs font-bold shrink-0 shadow-xs"
                            >
                                DV
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-amber-900">Developer Saat Ini</span>
                            <div id="takeover-dev-name" class="text-base font-bold text-slate-900 leading-snug">
                                Nama Developer
                            </div>
                            <div id="takeover-dev-role" class="text-xs text-slate-600 mt-0.5">
                                Peran / Spesialisasi
                            </div>
                        </div>
                    </div>

                    {{-- Proyek yang Sedang Dikerjakan --}}
                    <div class="pt-3 border-t border-amber-200/70 flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-md bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.625-4.5H12V3.75A2.25 2.25 0 009.75 1.5h-4.5A2.25 2.25 0 003 3.75v1.5h-.75A2.25 2.25 0 000 7.5v9A2.25 2.25 0 002.25 18.75h19.5A2.25 2.25 0 0024 16.5v-9a2.25 2.25 0 00-2.25-2.25H21"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-amber-900">Project yang Sedang Dikerjakan</span>
                            <div id="takeover-project-name" class="text-sm font-semibold text-slate-900 mt-0.5">
                                [PRJ-01] Nama Proyek
                            </div>
                        </div>
                    </div>

                    {{-- Judul Tugas --}}
                    <div class="pt-3 border-t border-amber-200/70 flex items-start gap-2.5">
                        <div class="w-5 h-5 rounded-md bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-amber-900">Judul Tugas</span>
                            <div id="takeover-task-title" class="text-sm font-semibold text-slate-900 mt-0.5">
                                Judul Tugas
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Catatan Alih Tugas (Opsional) --}}
                <div>
                    <label for="takeover-note" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Catatan Pengalihan Tugas (Opsional):
                    </label>
                    <textarea
                        id="takeover-note"
                        rows="2"
                        class="w-full text-xs rounded-lg border border-slate-300 px-3 py-2 text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500 placeholder:text-slate-400"
                        placeholder="Contoh: Diambil alih untuk percepatan release sprint..."
                    ></textarea>
                </div>
            </div>

            {{-- Footer Modal --}}
            <div class="flex items-center justify-end gap-3 px-6 py-4 bg-slate-50 border-t border-slate-200">
                <button
                    type="button"
                    id="btn-cancel-takeover"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="btn-confirm-takeover"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-xs sm:text-sm font-bold text-white transition cursor-pointer shadow-xs"
                >
                    <svg id="confirm-takeover-spinner" class="animate-spin -ml-1 mr-1 h-4 w-4 text-white hidden" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span id="confirm-takeover-text">Ya, Ambil Alih Tugas</span>
                </button>
            </div>
        </div>
    </div>

    {{-- MODAL POP-UP ALIKAN TUGAS KE REKAN TIM --}}
    <div
        id="modal-transfer-task"
        class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden"
        aria-labelledby="modal-transfer-title"
        role="dialog"
        aria-modal="true"
    >
        <div class="bg-white border border-slate-200 rounded-2xl shadow-2xl max-w-lg w-full overflow-hidden transition-all transform duration-200">
            {{-- Header Modal --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 bg-indigo-50/70">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-indigo-100 text-indigo-700 border border-indigo-200/80 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/>
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-transfer-title" class="text-base font-bold text-slate-900 leading-tight">Alihkan Tugas ke Rekan Tim</h3>
                        <p class="text-xs text-indigo-800 font-medium">Serahkan pengerjaan tugas kepada rekan setim</p>
                    </div>
                </div>
                <button
                    type="button"
                    id="btn-close-transfer-modal"
                    class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-200/60 transition cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Form Isi --}}
            <div class="p-6 space-y-4">
                {{-- Info Tugas --}}
                <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-4 space-y-2">
                    <div>
                        <span class="block text-[11px] font-bold uppercase tracking-wider text-indigo-900">Judul Tugas</span>
                        <div id="transfer-task-title" class="text-sm font-semibold text-slate-900 mt-0.5">
                            Judul Tugas
                        </div>
                    </div>
                    <div class="pt-2 border-t border-indigo-100/80 flex items-center justify-between text-xs text-slate-600">
                        <span id="transfer-project-name" class="font-medium text-slate-700">[PRJ] Proyek</span>
                        <span>PIC Saat Ini: <b id="transfer-current-assignee" class="text-slate-900 font-semibold">Anda</b></span>
                    </div>
                </div>

                {{-- Pilih Rekan Tim Penerima --}}
                <div>
                    <label for="transfer-target-developer" class="block text-xs font-semibold text-slate-800 mb-1.5">
                        Pilih Rekan Tim Penerima Tugas <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="transfer-target-developer"
                        class="w-full text-sm rounded-lg border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 cursor-pointer"
                    >
                        <option value="">-- Pilih Rekan Tim --</option>
                        @foreach ($developers as $dev)
                            <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->role_title ?? $dev->role ?? 'Developer' }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Catatan Pengalihan --}}
                <div>
                    <label for="transfer-note" class="block text-xs font-semibold text-slate-800 mb-1.5">
                        Catatan Serah Terima / Alasan Pengalihan (Opsional)
                    </label>
                    <textarea
                        id="transfer-note"
                        rows="2"
                        class="w-full text-xs rounded-lg border border-slate-300 px-3 py-2 text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-600 placeholder:text-slate-400"
                        placeholder="Contoh: Mengalihkan tugas modul ini kepada rekan karena fokus pada task prioritas..."
                    ></textarea>
                </div>
            </div>

            {{-- Footer Modal --}}
            <div class="flex items-center justify-end gap-3 px-6 py-4 bg-slate-50 border-t border-slate-200">
                <button
                    type="button"
                    id="btn-cancel-transfer"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="btn-confirm-transfer"
                    class="px-4 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold transition flex items-center gap-2 cursor-pointer shadow-xs"
                >
                    <svg id="confirm-transfer-spinner" class="animate-spin -ml-1 mr-1 h-4 w-4 text-white hidden" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span id="confirm-transfer-text">Konfirmasi Alihkan Tugas</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Script Interaktivitas UI Task --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Kontrol Sidebar Responsif
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const btnSidebarOpen = document.getElementById('btn-sidebar-open');
            const btnSidebarClose = document.getElementById('btn-sidebar-close');

            const openSidebar = () => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            };

            const closeSidebar = () => {
                if (!sidebar || !backdrop) return;
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            };

            btnSidebarOpen?.addEventListener('click', openSidebar);
            btnSidebarClose?.addEventListener('click', closeSidebar);
            backdrop?.addEventListener('click', closeSidebar);

            // Toast Feedback
            const toast = document.getElementById('toast-message');
            const toastText = document.getElementById('toast-text');
            let toastTimer;

            const showToast = (message, isError = false) => {
                if (!toast) return;
                clearTimeout(toastTimer);
                toastText.textContent = message;
                toast.className = isError
                    ? 'mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs sm:text-sm font-medium text-rose-800 flex items-center justify-between transition-all'
                    : 'mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-xs sm:text-sm font-medium text-emerald-800 flex items-center justify-between transition-all';
                toast.classList.remove('hidden');
                toastTimer = setTimeout(() => {
                    toast.classList.add('hidden');
                }, 3500);
            };

            // Modal Tambah / Edit Tugas
            const modalForm = document.getElementById('modal-task-form');
            const modalTitle = document.getElementById('modal-task-form-title');
            const btnOpenCreate = document.getElementById('btn-open-create-task');
            const btnCloseModal = document.getElementById('btn-close-task-modal');
            const btnCancelModal = document.getElementById('btn-cancel-task-form');
            const formAction = document.getElementById('form-task-action');

            const taskIdInput = document.getElementById('task-id');
            const sourceBugContainer = document.getElementById('source-bug-container');
            const sourceBugInput = document.getElementById('input-source-bug');
            const titleInput = document.getElementById('input-task-title');
            const projectInput = document.getElementById('input-task-project');
            const moduleInput = document.getElementById('input-task-module');
            const typeInput = document.getElementById('input-task-type');
            const statusInput = document.getElementById('input-task-status');
            const targetDateInput = document.getElementById('input-task-target-date');
            const assignedToInput = document.getElementById('input-task-assigned-to');
            const displayAssignedName = document.getElementById('display-task-assigned-name');
            const displayAssignedBadge = document.getElementById('display-task-assigned-badge');
            const blockerInput = document.getElementById('input-task-blocker');
            const descriptionInput = document.getElementById('input-task-description');
            const attachmentInput = document.getElementById('input-task-attachment');
            const attachmentCurrent = document.getElementById('task-attachment-current');
            const attachmentLink = document.getElementById('task-attachment-link');
            const attachmentNameEl = document.getElementById('task-attachment-name');
            const hapusAttachmentCheckbox = document.getElementById('input-task-hapus-attachment');

            const formError = document.getElementById('task-form-error');
            const formErrorText = document.getElementById('task-form-error-text');
            const taskReadonlyNotice = document.getElementById('task-form-readonly-notice');
            const btnSubmit = document.getElementById('btn-submit-task-form');
            const submitText = document.getElementById('submit-task-text');
            const submitSpinner = document.getElementById('submit-task-spinner');

            const closeModalForm = () => {
                modalForm?.classList.add('hidden');
                formError?.classList.add('hidden');
                formAction?.reset();
                taskIdInput.value = '';
            };

            const isUserAdmin = {{ $user->isAdmin() ? 'true' : 'false' }};
            btnOpenCreate?.addEventListener('click', () => {
                modalTitle.textContent = 'Tambah Tugas Baru';
                submitText.textContent = 'Tambah Tugas';
                formAction.reset();
                taskIdInput.value = '';
                if (sourceBugContainer) sourceBugContainer.classList.remove('hidden');
                if (sourceBugInput) sourceBugInput.value = '';
                if (assignedToInput) assignedToInput.value = '';
                if (attachmentInput) attachmentInput.value = '';
                if (hapusAttachmentCheckbox) hapusAttachmentCheckbox.checked = false;
                if (attachmentCurrent) attachmentCurrent.classList.add('hidden');
                filterTaskModules();
                if (displayAssignedName) {
                    displayAssignedName.textContent = isUserAdmin ? 'Belum Ditugaskan' : '{{ $user->name }} (Anda)';
                }
                if (displayAssignedBadge) {
                    if (isUserAdmin) {
                        displayAssignedBadge.textContent = 'Open';
                        displayAssignedBadge.className = 'text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full';
                    } else {
                        displayAssignedBadge.textContent = '';
                        displayAssignedBadge.className = 'hidden';
                    }
                }
                formError.classList.add('hidden');
                [titleInput, projectInput, moduleInput, typeInput, statusInput, targetDateInput, blockerInput, descriptionInput, attachmentInput].forEach((el) => {
                    if (el) el.disabled = false;
                });
                if (btnSubmit) btnSubmit.classList.remove('hidden');
                if (taskReadonlyNotice) taskReadonlyNotice.classList.add('hidden');
                if (window.setTaskWorkMode) window.setTaskWorkMode('mandiri');
                setTimeout(() => {
                    const descEl = document.getElementById('input-task-description');
                    if (descEl) {
                        descEl.style.overflowY = 'hidden';
                        descEl.style.resize = 'none';
                        descEl.style.height = 'auto';
                    }
                }, 20);
                if (window.TicketTeamManager) {
                    window.TicketTeamManager.hide('task-form');
                }
                if (window.CommentsManager) {
                    window.CommentsManager.hide('task-form');
                }
                modalForm.classList.remove('hidden');
                setTimeout(() => titleInput.focus(), 100);
            });

            btnCloseModal?.addEventListener('click', closeModalForm);
            btnCancelModal?.addEventListener('click', closeModalForm);

            // Buka Modal Edit via Tombol Edit di Tabel
            document.addEventListener('click', (e) => {
                const btnEdit = e.target.closest('.btn-edit-task');
                if (!btnEdit) return;

                const taskId = btnEdit.getAttribute('data-task-id');
                const projId = btnEdit.getAttribute('data-project-id') || '';
                const modId = btnEdit.getAttribute('data-module-id') || '';
                const title = btnEdit.getAttribute('data-title') || '';
                const desc = btnEdit.getAttribute('data-description') || '';
                const type = btnEdit.getAttribute('data-task-type') || 'feature';
                const status = btnEdit.getAttribute('data-status') || 'todo';
                const targetDate = btnEdit.getAttribute('data-target-date') || '';
                const blocker = btnEdit.getAttribute('data-blocker-notes') || '';
                const assigneeName = btnEdit.getAttribute('data-assignee-name') || 'Belum Ditugaskan';
                const assignedTo = btnEdit.getAttribute('data-assigned-to') || '';
                const hasAssignee = Boolean(assignedTo);

                taskIdInput.value = taskId;
                if (sourceBugContainer) sourceBugContainer.classList.add('hidden');
                if (sourceBugInput) sourceBugInput.value = '';
                titleInput.value = title;
                projectInput.value = projId;
                filterTaskModules(modId);
                typeInput.value = type;
                statusInput.value = status;
                targetDateInput.value = targetDate;
                if (assignedToInput) assignedToInput.value = assignedTo;
                if (displayAssignedName) displayAssignedName.textContent = assigneeName;
                if (displayAssignedBadge) {
                    if (!hasAssignee) {
                        displayAssignedBadge.textContent = 'Open';
                        displayAssignedBadge.className = 'text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full';
                    } else {
                        displayAssignedBadge.textContent = '';
                        displayAssignedBadge.className = 'hidden';
                    }
                }
                blockerInput.value = blocker;
                descriptionInput.value = desc;

                const attachUrl = btnEdit.getAttribute('data-attachment-url') || '';
                const attachName = btnEdit.getAttribute('data-attachment-name') || '';
                const attachmentPreview = document.getElementById('task-attachment-preview');
                if (attachmentInput) attachmentInput.value = '';
                if (hapusAttachmentCheckbox) hapusAttachmentCheckbox.checked = false;
                if (attachmentCurrent && attachmentLink && attachmentNameEl) {
                    if (attachUrl) {
                        attachmentLink.href = attachUrl;
                        attachmentNameEl.textContent = attachName || 'Lihat Lampiran';
                        if (attachmentPreview) {
                            const btnAnnotateTask = document.getElementById('btn-annotate-task');
                            if (/\.(jpe?g|png|webp|gif)(\?.*)?$/i.test(attachUrl)) {
                                attachmentPreview.src = attachUrl;
                                attachmentPreview.classList.remove('hidden');
                                if (btnAnnotateTask) {
                                    btnAnnotateTask.classList.remove('hidden');
                                    btnAnnotateTask.onclick = () => window.openImageAnnotator(attachmentPreview.src, 'input-task-attachment', 'task-attachment-preview', attachName || 'task-screenshot.png');
                                }
                            } else {
                                attachmentPreview.src = '';
                                attachmentPreview.classList.add('hidden');
                                btnAnnotateTask?.classList.add('hidden');
                            }
                        }
                        attachmentCurrent.classList.remove('hidden');
                    } else {
                        if (attachmentPreview) {
                            attachmentPreview.src = '';
                            attachmentPreview.classList.add('hidden');
                        }
                        document.getElementById('btn-annotate-task')?.classList.add('hidden');
                        attachmentCurrent.classList.add('hidden');
                    }
                }

                modalTitle.textContent = 'Edit Data Tugas';
                submitText.textContent = 'Simpan Perubahan';
                formError.classList.add('hidden');
                const canEditThisTask = isUserAdmin || (assignedTo !== '' && String(assignedTo) === '{{ $user->id }}');
                [titleInput, projectInput, moduleInput, typeInput, statusInput, targetDateInput, blockerInput, descriptionInput, attachmentInput].forEach((el) => {
                    if (el) el.disabled = !canEditThisTask;
                });
                if (btnSubmit) btnSubmit.classList.toggle('hidden', !canEditThisTask);
                if (taskReadonlyNotice) taskReadonlyNotice.classList.toggle('hidden', canEditThisTask);
                const teamIds = (btnEdit.dataset.teamMemberIds || '')
                    .split(',')
                    .map((s) => s.trim())
                    .filter(Boolean);
                const hasTeam = teamIds.length > 0;

                if (window.setTaskWorkMode) {
                    window.setTaskWorkMode(hasTeam ? 'tim' : 'mandiri');
                }
                if (hasTeam) {
                    const prechecked = new Set(teamIds);
                    if (assignedTo) prechecked.add(String(assignedTo));
                    document.querySelectorAll('input[name="task_create_team_ids[]"]').forEach((cb) => {
                        cb.checked = prechecked.has(String(cb.value));
                    });
                    const checkedCount = document.querySelectorAll('input[name="task_create_team_ids[]"]:checked').length;
                    const teamLbl = document.getElementById('task-create-team-label');
                    if (teamLbl) {
                        teamLbl.textContent = checkedCount > 0
                            ? ('{{ $user->isAdmin() ? 'Anggota Tim' : 'Undang Rekan' }} (' + checkedCount + ' dipilih)')
                            : '{{ $user->isAdmin() ? '-- Pilih Anggota Tim --' : '-- Undang Rekan Tim --' }}';
                    }
                }
                if (window.TicketTeamManager && taskId) {
                    window.TicketTeamManager.init('task-form', 'task', taskId, {{ (int) $user->id }});
                }
                if (window.CommentsManager && taskId) {
                    window.CommentsManager.load('task-form', `/tasks/${taskId}/comments`);
                }
                modalForm.classList.remove('hidden');
                setTimeout(() => {
                    if (descriptionInput) {
                        descriptionInput.style.overflowY = 'hidden';
                        descriptionInput.style.resize = 'none';
                        descriptionInput.style.height = 'auto';
                        if (descriptionInput.scrollHeight > 0) {
                            descriptionInput.style.height = `${descriptionInput.scrollHeight}px`;
                        }
                    }
                    titleInput.focus();
                }, 50);
            });

            descriptionInput?.addEventListener('input', () => {
                descriptionInput.style.overflowY = 'hidden';
                descriptionInput.style.resize = 'none';
                descriptionInput.style.height = 'auto';
                if (descriptionInput.scrollHeight > 0) {
                    descriptionInput.style.height = `${descriptionInput.scrollHeight}px`;
                }
            });

            // Filter modul berdasarkan proyek yang dipilih
            const filterTaskModules = (targetModuleId = null) => {
                const selectedProjId = projectInput?.value ? String(projectInput.value) : '';
                const currentModVal = targetModuleId !== null ? String(targetModuleId) : (moduleInput?.value || '');
                let hasCurrentSelected = false;

                Array.from(moduleInput.options).forEach((opt, idx) => {
                    if (idx === 0) {
                        opt.hidden = false;
                        opt.disabled = false;
                        opt.style.display = '';
                        return;
                    }
                    const modProjId = opt.getAttribute('data-project-id');
                    if (selectedProjId && String(modProjId) === selectedProjId) {
                        opt.hidden = false;
                        opt.disabled = false;
                        opt.style.display = '';
                        if (String(opt.value) === currentModVal) hasCurrentSelected = true;
                    } else {
                        opt.hidden = true;
                        opt.disabled = true;
                        opt.style.display = 'none';
                    }
                });

                if (hasCurrentSelected && currentModVal) {
                    moduleInput.value = currentModVal;
                } else {
                    moduleInput.value = '';
                }
            };

            projectInput?.addEventListener('change', () => filterTaskModules());

            // Auto-fill form tugas ketika memilih Bug dari dropdown
            sourceBugInput?.addEventListener('change', () => {
                const selectedOpt = sourceBugInput.options[sourceBugInput.selectedIndex];
                if (!selectedOpt || !sourceBugInput.value) {
                    return;
                }
                const bugTitle = selectedOpt.getAttribute('data-title') || '';
                const bugProjId = selectedOpt.getAttribute('data-project-id') || '';
                const bugModId = selectedOpt.getAttribute('data-module-id') || '';
                const bugDesc = selectedOpt.getAttribute('data-description') || '';

                if (bugTitle) titleInput.value = bugTitle;
                if (bugProjId) {
                    projectInput.value = bugProjId;
                    filterTaskModules(bugModId);
                }
                if (typeInput) typeInput.value = 'maintenance';
                if (descriptionInput) descriptionInput.value = bugDesc;
            });

            // Submit Form Tambah / Edit Tugas
            formAction?.addEventListener('submit', async (e) => {
                e.preventDefault();

                const taskId = taskIdInput.value;
                const isEditing = Boolean(taskId);
                const url = isEditing ? `/tasks/${taskId}` : '{{ route("tasks.store") }}';

                const formData = new FormData();
                if (isEditing) {
                    formData.append('_method', 'PUT');
                }
                formData.append('title', titleInput.value.trim());
                formData.append('project_id', projectInput.value);
                if (moduleInput.value) formData.append('module_id', moduleInput.value);
                formData.append('task_type', typeInput.value);
                formData.append('status', statusInput.value);
                if (targetDateInput.value) formData.append('target_date', targetDateInput.value);
                if (blockerInput.value.trim()) formData.append('blocker_notes', blockerInput.value.trim());
                if (!isEditing && sourceBugInput?.value) formData.append('source_bug_id', sourceBugInput.value);
                if (assignedToInput) formData.append('assigned_to', assignedToInput.value || '');
                const checkedTeam = Array.from(document.querySelectorAll('input[name="task_create_team_ids[]"]:checked')).map((cb) => cb.value);
                const isTeamPickerActive = assignedToInput && assignedToInput.classList.contains('hidden');
                if (isTeamPickerActive) {
                    formData.set('assigned_to', checkedTeam[0] || '');
                }
                if (!isEditing || isUserAdmin) {
                    if (isEditing && isUserAdmin) {
                        formData.append('sync_team', '1');
                    }
                    checkedTeam.forEach((val) => {
                        formData.append('team_member_ids[]', val);
                    });
                }
                if (descriptionInput.value.trim()) formData.append('description', descriptionInput.value.trim());
                if (attachmentInput?.files?.length) {
                    formData.append('attachment', attachmentInput.files[0]);
                }
                if (isEditing && hapusAttachmentCheckbox?.checked) {
                    formData.append('hapus_attachment', '1');
                }

                btnSubmit.disabled = true;
                submitText.textContent = isEditing ? 'Menyimpan...' : 'Menambahkan...';
                submitSpinner.classList.remove('hidden');
                formError.classList.add('hidden');

                try {
                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                        || document.querySelector('input[name="_token"]')?.value
                        || "{{ csrf_token() }}";

                    const response = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        closeModalForm();
                        showToast(data.message);
                        setTimeout(() => window.location.reload(), 400);
                    } else if (response.status === 419) {
                        formError.classList.remove('hidden');
                        formErrorText.textContent = 'Sesi Anda telah kedaluwarsa. Memuat ulang halaman...';
                        setTimeout(() => window.location.reload(), 1000);
                    } else if (data.errors) {
                        formError.classList.remove('hidden');
                        const errorList = Object.values(data.errors).flat();
                        formErrorText.innerHTML = errorList.join('<br>');
                    } else {
                        formError.classList.remove('hidden');
                        formErrorText.textContent = data.message || 'Gagal menyimpan tugas.';
                    }
                } catch (err) {
                    formError.classList.remove('hidden');
                    formErrorText.textContent = 'Terjadi kendala sistem: ' + (err.message || 'Silakan coba lagi.');
                } finally {
                    btnSubmit.disabled = false;
                    submitText.textContent = isEditing ? 'Simpan Perubahan' : 'Tambah Tugas';
                    submitSpinner.classList.add('hidden');
                }
            });

            // Modal Konfirmasi Hapus Tugas
            const modalDelete = document.getElementById('modal-delete-task');
            const deleteTitle = document.getElementById('delete-task-title');
            const btnCancelDelete = document.getElementById('btn-cancel-delete');
            const btnConfirmDelete = document.getElementById('btn-confirm-delete');
            let taskToDeleteId = null;

            const closeDeleteModal = () => {
                modalDelete?.classList.add('hidden');
                taskToDeleteId = null;
            };

            btnCancelDelete?.addEventListener('click', closeDeleteModal);

            document.addEventListener('click', (e) => {
                const btnDelete = e.target.closest('.btn-delete-task');
                if (!btnDelete) return;

                taskToDeleteId = btnDelete.getAttribute('data-task-id');
                const title = btnDelete.getAttribute('data-title');
                deleteTitle.textContent = `"${title}"`;
                modalDelete.classList.remove('hidden');
            });

            btnConfirmDelete?.addEventListener('click', async () => {
                if (!taskToDeleteId) return;

                btnConfirmDelete.disabled = true;
                btnConfirmDelete.textContent = 'Menghapus...';

                try {
                    const response = await fetch(`/tasks/${taskToDeleteId}`, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': "{{ csrf_token() }}",
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        closeDeleteModal();
                        showToast(data.message);
                        const row = document.getElementById(`row-task-${taskToDeleteId}`);
                        if (row) row.remove();
                        const card = document.getElementById(`card-task-list-${taskToDeleteId}`);
                        if (card) card.remove();
                        setTimeout(() => window.location.reload(), 400);
                    } else {
                        showToast(data.message || 'Gagal menghapus tugas.', true);
                    }
                } catch (err) {
                    showToast('Terjadi kesalahan koneksi saat menghapus.', true);
                } finally {
                    btnConfirmDelete.disabled = false;
                    btnConfirmDelete.textContent = 'Hapus Tugas';
                }
            });

            // Modal Konfirmasi Ambil Alih Tugas
            const modalTakeover = document.getElementById('modal-takeover-task');
            const btnCloseTakeover = document.getElementById('btn-close-takeover-modal');
            const btnCancelTakeover = document.getElementById('btn-cancel-takeover');
            const btnConfirmTakeover = document.getElementById('btn-confirm-takeover');
            const takeoverText = document.getElementById('confirm-takeover-text');
            const takeoverSpinner = document.getElementById('confirm-takeover-spinner');

            const takeoverDevName = document.getElementById('takeover-dev-name');
            const takeoverDevRole = document.getElementById('takeover-dev-role');
            const takeoverDevAvatar = document.getElementById('takeover-dev-avatar');
            const takeoverProjectName = document.getElementById('takeover-project-name');
            const takeoverTaskTitle = document.getElementById('takeover-task-title');
            const takeoverNote = document.getElementById('takeover-note');

            let activeTakeoverTaskId = null;

            const closeTakeoverModal = () => {
                modalTakeover?.classList.add('hidden');
                activeTakeoverTaskId = null;
                if (takeoverNote) takeoverNote.value = '';
            };

            btnCloseTakeover?.addEventListener('click', closeTakeoverModal);
            btnCancelTakeover?.addEventListener('click', closeTakeoverModal);

            modalTakeover?.addEventListener('click', (e) => {
                if (e.target === modalTakeover) closeTakeoverModal();
            });

            // Klik tombol Ambil Alih Tugas pada tabel
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-takeover-task');
                if (!btn) return;

                activeTakeoverTaskId = btn.getAttribute('data-task-id');
                const title = btn.getAttribute('data-task-title') || '';
                const projName = btn.getAttribute('data-project-name') || '';
                const projCode = btn.getAttribute('data-project-code') || '';
                const devName = btn.getAttribute('data-developer-name') || 'Belum ditugaskan';
                const devRole = btn.getAttribute('data-developer-role') || 'Pengembang';
                const devAvatar = btn.getAttribute('data-developer-avatar') || 'DV';
                const devPhoto = btn.getAttribute('data-developer-photo') || '';
                const devAvatarBg = btn.getAttribute('data-developer-avatar-bg') || '#1E293B';
                const takeoverDevPhoto = document.getElementById('takeover-dev-photo');

                if (takeoverTaskTitle) takeoverTaskTitle.textContent = title;
                if (takeoverProjectName) takeoverProjectName.textContent = projCode ? `[${projCode}] ${projName}` : projName;
                if (takeoverDevName) takeoverDevName.textContent = devName;
                if (takeoverDevRole) takeoverDevRole.textContent = devRole;

                if (devPhoto && takeoverDevPhoto) {
                    takeoverDevPhoto.src = devPhoto;
                    takeoverDevPhoto.classList.remove('hidden');
                    takeoverDevAvatar?.classList.add('hidden');
                } else {
                    if (takeoverDevPhoto) {
                        takeoverDevPhoto.src = '';
                        takeoverDevPhoto.classList.add('hidden');
                    }
                    if (takeoverDevAvatar) {
                        takeoverDevAvatar.classList.remove('hidden');
                        takeoverDevAvatar.textContent = devAvatar;
                        takeoverDevAvatar.style.backgroundColor = devAvatarBg;
                    }
                }

                modalTakeover?.classList.remove('hidden');
            });

            // Konfirmasi Ambil Alih Tugas via AJAX
            btnConfirmTakeover?.addEventListener('click', async () => {
                if (!activeTakeoverTaskId) return;

                btnConfirmTakeover.disabled = true;
                takeoverText.textContent = 'Memproses...';
                takeoverSpinner?.classList.remove('hidden');

                try {
                    const response = await fetch(`/tasks/${activeTakeoverTaskId}/takeover`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': "{{ csrf_token() }}",
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            note: takeoverNote ? takeoverNote.value.trim() : null
                        })
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        const targetTaskId = activeTakeoverTaskId;
                        closeTakeoverModal();
                        showToast(data.message || 'Permintaan ambil alih tugas berhasil dikirim.');

                        if (data.pending) {
                            setTimeout(() => window.location.reload(), 600);
                            return;
                        }

                        // Update tampilan baris tabel secara instan (jika tugas terbuka langsung diambil)
                        const row = document.getElementById(`row-task-${targetTaskId}`);
                        if (row) {
                            const assigneeCell = row.querySelector('.cell-assignee');
                            if (assigneeCell) {
                                assigneeCell.innerHTML = `
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-bold text-white shadow-2xs" style="background-color: ${data.user.avatar_bg || '#1E293B'}">
                                            ${data.user.avatar || 'AK'}
                                        </div>
                                        <span class="text-xs font-semibold text-slate-800">${data.user.name}</span>
                                    </div>
                                `;
                            }

                            const takeoverAction = row.querySelector('.table-takeover-action');
                            if (takeoverAction) {
                                takeoverAction.innerHTML = `
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2 py-0.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Tugas Anda</span>
                                    </span>
                                `;
                            }

                            const btnEdit = row.querySelector('.btn-edit-task');
                            if (btnEdit) btnEdit.setAttribute('data-assigned-to', data.user.id);

                            row.classList.add('bg-emerald-50/80');
                            setTimeout(() => row.classList.remove('bg-emerald-50/80'), 1200);
                        }

                        // Update tampilan kartu mobile secara instan (Mobile / Setengah Layar)
                        const card = document.getElementById(`card-task-list-${targetTaskId}`);
                        if (card) {
                            const assigneeCell = card.querySelector('.cell-assignee');
                            if (assigneeCell) {
                                assigneeCell.innerHTML = `
                                    <span class="text-[11px] text-slate-400">Ditugaskan:</span>
                                    <div class="flex items-center gap-1.5 font-semibold text-slate-800">
                                        <div class="w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-bold text-white shadow-2xs" style="background-color: ${data.user.avatar_bg || '#1E293B'}">
                                            ${data.user.avatar || 'AK'}
                                        </div>
                                        <span>${data.user.name}</span>
                                        <span class="text-[10px] font-bold text-indigo-600">(Anda)</span>
                                    </div>
                                `;
                            }

                            const takeoverAction = card.querySelector('.table-takeover-action');
                            if (takeoverAction) {
                                takeoverAction.innerHTML = `
                                    <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Tugas Anda</span>
                                    </span>
                                `;
                            }

                            const btnEdit = card.querySelector('.btn-edit-task');
                            if (btnEdit) btnEdit.setAttribute('data-assigned-to', data.user.id);

                            card.classList.add('bg-emerald-50/80');
                            setTimeout(() => card.classList.remove('bg-emerald-50/80'), 1200);
                        }

                        // Otomatis refresh halaman agar seluruh data langsung berubah tanpa refresh manual
                        setTimeout(() => window.location.reload(), 500);
                    } else {
                        showToast(data.message || 'Gagal mengambil alih tugas.', true);
                    }
                } catch (err) {
                    showToast('Terjadi kesalahan koneksi saat mengambil alih tugas.', true);
                } finally {
                    btnConfirmTakeover.disabled = false;
                    takeoverText.textContent = 'Ya, Ambil Alih Tugas';
                    takeoverSpinner?.classList.add('hidden');
                }
            });

            // Modal Alihkan Tugas ke Rekan Tim
            const modalTransfer = document.getElementById('modal-transfer-task');
            const btnCloseTransfer = document.getElementById('btn-close-transfer-modal');
            const btnCancelTransfer = document.getElementById('btn-cancel-transfer');
            const btnConfirmTransfer = document.getElementById('btn-confirm-transfer');
            const transferText = document.getElementById('confirm-transfer-text');
            const transferSpinner = document.getElementById('confirm-transfer-spinner');

            const transferTaskTitle = document.getElementById('transfer-task-title');
            const transferProjectName = document.getElementById('transfer-project-name');
            const transferCurrentAssignee = document.getElementById('transfer-current-assignee');
            const transferTargetDev = document.getElementById('transfer-target-developer');
            const transferNote = document.getElementById('transfer-note');

            let activeTransferTaskId = null;

            const closeTransferModal = () => {
                modalTransfer?.classList.add('hidden');
                activeTransferTaskId = null;
                if (transferTargetDev) transferTargetDev.value = '';
                if (transferNote) transferNote.value = '';
            };

            btnCloseTransfer?.addEventListener('click', closeTransferModal);
            btnCancelTransfer?.addEventListener('click', closeTransferModal);
            modalTransfer?.addEventListener('click', (e) => {
                if (e.target === modalTransfer) closeTransferModal();
            });

            // Klik Tombol Alihkan Tugas (Event Delegation)
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('.btn-transfer-task');
                if (!btn) return;

                activeTransferTaskId = btn.getAttribute('data-task-id');
                const title = btn.getAttribute('data-task-title') || '';
                const projName = btn.getAttribute('data-project-name') || '';
                const projCode = btn.getAttribute('data-project-code') || '';
                const assigneeName = btn.getAttribute('data-current-assignee-name') || 'Anda';
                const assigneeId = btn.getAttribute('data-current-assignee-id');

                if (transferTaskTitle) transferTaskTitle.textContent = title;
                if (transferProjectName) transferProjectName.textContent = projCode ? `[${projCode}] ${projName}` : projName;
                if (transferCurrentAssignee) transferCurrentAssignee.textContent = assigneeName;

                // Disable opsi developer yang sama dengan assignee saat ini
                if (transferTargetDev) {
                    Array.from(transferTargetDev.options).forEach(opt => {
                        if (opt.value && opt.value === String(assigneeId)) {
                            opt.disabled = true;
                            opt.textContent = opt.textContent.replace(' (PIC Saat Ini)', '') + ' (PIC Saat Ini)';
                        } else {
                            opt.disabled = false;
                            opt.textContent = opt.textContent.replace(' (PIC Saat Ini)', '');
                        }
                    });
                    transferTargetDev.value = '';
                }

                modalTransfer?.classList.remove('hidden');
            });

            // Konfirmasi Alihkan Tugas via AJAX
            btnConfirmTransfer?.addEventListener('click', async () => {
                if (!activeTransferTaskId) return;

                const targetDevId = transferTargetDev ? transferTargetDev.value : null;
                if (!targetDevId) {
                    alert('Silakan pilih rekan tim penerima tugas terlebih dahulu.');
                    transferTargetDev?.focus();
                    return;
                }

                btnConfirmTransfer.disabled = true;
                if (transferText) transferText.textContent = 'Memproses...';
                transferSpinner?.classList.remove('hidden');

                try {
                    const response = await fetch(`/tasks/${activeTransferTaskId}/transfer`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': "{{ csrf_token() }}",
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            target_developer_id: targetDevId,
                            note: transferNote ? transferNote.value.trim() : null
                        })
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        closeTransferModal();
                        showToast(data.message || 'Tugas berhasil dialihkan.');
                        setTimeout(() => window.location.reload(), 500);
                    } else {
                        showToast(data.message || 'Gagal mengalihkan tugas.', true);
                    }
                } catch (err) {
                    showToast('Terjadi kesalahan koneksi saat mengalihkan tugas.', true);
                } finally {
                    btnConfirmTransfer.disabled = false;
                    if (transferText) transferText.textContent = 'Konfirmasi Alihkan Tugas';
                    transferSpinner?.classList.add('hidden');
                }
            });

            // Escape Key handler
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    if (modalForm && !modalForm.classList.contains('hidden')) {
                        closeModalForm();
                    } else if (modalDelete && !modalDelete.classList.contains('hidden')) {
                        closeDeleteModal();
                    } else if (modalTakeover && !modalTakeover.classList.contains('hidden')) {
                        closeTakeoverModal();
                    } else if (modalTransfer && !modalTransfer.classList.contains('hidden')) {
                        closeTransferModal();
                    } else if (sidebar && !sidebar.classList.contains('-translate-x-full')) {
                        closeSidebar();
                    }
                }
            });
        });
    </script>

    @include('partials.image-annotator')
    <script>
        document.getElementById('input-task-attachment')?.addEventListener('change', function () {
            const file = this.files?.[0];
            const currentBox = document.getElementById('task-attachment-current');
            const preview = document.getElementById('task-attachment-preview');
            const btnAnnotate = document.getElementById('btn-annotate-task');
            const nameEl = document.getElementById('task-attachment-name');
            if (file && /^image\//i.test(file.type)) {
                const url = URL.createObjectURL(file);
                if (nameEl) nameEl.textContent = file.name;
                if (preview) {
                    preview.src = url;
                    preview.classList.remove('hidden');
                }
                if (btnAnnotate) {
                    btnAnnotate.classList.remove('hidden');
                    btnAnnotate.onclick = () => window.openImageAnnotator(preview.src, 'input-task-attachment', 'task-attachment-preview', file.name);
                }
                currentBox?.classList.remove('hidden');
            }
        });
    </script>
</body>
</html>
