<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chat Tim - {{ config('app.name', 'Aplikasi Bug Tracker') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.speed-meta')
    <style>
        .chat-layout-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1rem;
        }
        @media (min-width: 1024px) {
            .chat-layout-grid {
                grid-template-columns: 280px minmax(0, 1fr);
                gap: 1.25rem;
            }
        }
    </style>
</head>
<body class="min-h-full flex flex-col font-sans antialiased text-slate-800 bg-slate-50">

<div class="min-h-screen flex flex-col lg:flex-row w-full">
    <div id="sidebar-backdrop" class="fixed inset-0 bg-slate-900/50 z-40 hidden lg:hidden transition-opacity"></div>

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
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="{{ route('kanban.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                        <span>Papan Kanban</span>
                    </a>
                    <a href="{{ route('tasks.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 17.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/></svg>
                        <span>Daftar Tugas</span>
                    </a>
                    <a href="{{ route('bugs.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286zm0 13.036h.008v.008H12v-.008z"/></svg>
                        <span>Pelacak Bug</span>
                    </a>
                    <a href="{{ route('releases.index') }}" class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition text-slate-300 hover:bg-slate-800 hover:text-white">
                        <svg class="w-5 h-5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/></svg>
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

                @include('partials.sidebar-master-data')

                @include('partials.sidebar-about-link')
            </nav>

            <div class="p-3.5 border-t border-slate-800 bg-slate-950/40">
                <a href="{{ route('account.edit') }}" class="flex items-center gap-3 px-2 py-1.5 rounded-lg hover:bg-slate-800/60 transition group" title="Buka Akun Saya">
                    @if ($user->foto_profil_url)
                        <img src="{{ $user->foto_profil_url }}" alt="{{ $user->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-700 shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-xs text-white shrink-0 border border-slate-700" style="background-color: {{ $user->avatar_bg ?? '#4F46E5' }}">{{ $user->avatar ?? 'DV' }}</div>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-white truncate group-hover:text-indigo-300 transition">{{ $user->name }}</p>
                        <p class="text-[11px] text-slate-400 truncate">{{ $user->isAdmin() ? 'Admin' : ($user->role_title ?: 'Developer') }}</p>
                    </div>
                </a>
            </div>
        </div>
    </aside>

    {{-- Konten Utama Chat --}}
    <div class="flex-1 flex flex-col min-w-0 w-full">
        <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" id="btn-sidebar-open" class="p-2 -ml-2 rounded-lg text-slate-600 hover:bg-slate-100 lg:hidden cursor-pointer" aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-bold tracking-tight text-slate-900 truncate">Chat Tim (Real-Time)</h1>
                    <p class="text-xs text-slate-500 hidden sm:block">Komunikasi instan antar Admin &amp; Developer via Laravel Reverb</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span id="reverb-status-badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                    <span id="reverb-status-dot" class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span id="reverb-status-text">Menghubungkan...</span>
                </span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 w-full">
            <div class="chat-layout-grid h-[calc(100vh-7.5rem)] min-h-[520px] w-full">
                {{-- Panel Kiri: Saluran Obrolan & Daftar Anggota --}}
                <aside class="w-full max-h-60 lg:max-h-none rounded-2xl border border-slate-200 bg-white shadow-2xs flex flex-col overflow-hidden">
                    <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Ruang Obrolan</h2>
                        <span id="online-count-badge" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">0 Online</span>
                    </div>

                    <div class="flex-1 overflow-y-auto p-2.5 space-y-4">
                        <div>
                            <p class="px-2.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Saluran Umum</p>
                            <a
                                href="{{ route('chat.index') }}"
                                class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ $activeRecipient === null ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-700 hover:bg-slate-100' }}"
                            >
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold shrink-0 {{ $activeRecipient === null ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-700' }}">#</span>
                                    <div class="min-w-0">
                                        <span class="block truncate">Obrolan Tim</span>
                                        <span class="block text-[11px] font-normal {{ $activeRecipient === null ? 'text-indigo-100' : 'text-slate-500' }}">Semua Admin &amp; Dev</span>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <div>
                            <p class="px-2.5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">Pesan Langsung (DM)</p>
                            <div class="space-y-1">
                                @foreach ($members as $member)
                                    @continue ((int) $member->id === (int) $user->id)
                                    @php $isSelectedMember = $activeRecipient && (int) $activeRecipient->id === (int) $member->id; @endphp
                                    <a
                                        href="{{ route('chat.index', ['with' => $member->id]) }}"
                                        class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl text-xs sm:text-sm transition {{ $isSelectedMember ? 'bg-indigo-600 text-white shadow-xs font-semibold' : 'text-slate-700 hover:bg-slate-100' }}"
                                    >
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="relative shrink-0">
                                                @if ($member->foto_profil_url)
                                                    <img src="{{ $member->foto_profil_url }}" alt="{{ $member->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                                                @else
                                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-bold text-white" style="background-color: {{ $member->avatar_bg ?? '#4F46E5' }}">
                                                        {{ $member->avatar ?? 'DV' }}
                                                    </div>
                                                @endif
                                                <span data-online-dot="{{ $member->id }}" class="hidden absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                                            </div>
                                            <div class="min-w-0">
                                                <span class="block truncate font-semibold">{{ $member->name }}</span>
                                                <span class="block text-[11px] truncate {{ $isSelectedMember ? 'text-indigo-100' : 'text-slate-500' }}">
                                                    {{ $member->isAdmin() ? 'Admin' : ($member->role_title ?: 'Developer') }}
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </aside>

                {{-- Panel Kanan: Area Percakapan --}}
                <section class="w-full min-w-0 rounded-2xl border border-slate-200 bg-white shadow-2xs flex flex-col overflow-hidden">
                    {{-- Header Room --}}
                    <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3 bg-slate-50/70">
                        <div class="flex items-center gap-3 min-w-0">
                            @if ($activeRecipient)
                                @if ($activeRecipient->foto_profil_url)
                                    <img src="{{ $activeRecipient->foto_profil_url }}" alt="{{ $activeRecipient->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold text-white shrink-0" style="background-color: {{ $activeRecipient->avatar_bg ?? '#4F46E5' }}">
                                        {{ $activeRecipient->avatar ?? 'DV' }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <h2 class="text-sm font-bold text-slate-900 truncate">{{ $activeRecipient->name }}</h2>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ $activeRecipient->isAdmin() ? 'Atasan / Admin' : ($activeRecipient->role_title ?: 'Developer') }}
                                        &bull; <span id="active-recipient-presence">Offline</span>
                                    </p>
                                </div>
                            @else
                                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shrink-0">#</div>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-bold text-slate-900 truncate">Obrolan Tim (Umum)</h2>
                                    <p class="text-[11px] text-slate-500 truncate">Saluran diskusi cepat untuk seluruh Admin &amp; Developer</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Daftar Pesan --}}
                    <div id="chat-messages-list" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3 bg-slate-50/40">
                        <div id="chat-empty-state" class="{{ count($messages) > 0 ? 'hidden' : '' }} h-full flex flex-col items-center justify-center text-center py-12 text-slate-400">
                            <svg class="w-12 h-12 mb-3 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/>
                            </svg>
                            <p class="text-sm font-semibold text-slate-600">Belum ada pesan di ruang ini</p>
                            <p class="text-xs text-slate-400 mt-1">Mulai percakapan real-time dengan tim Anda sekarang.</p>
                        </div>
                    </div>

                    {{-- Bar Preview Balas / Edit Pesan --}}
                    <div id="chat-composer-context" class="hidden px-4 py-2 border-t border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
                        <div class="min-w-0 border-l-2 border-indigo-600 pl-2.5">
                            <p id="chat-context-title" class="text-[11px] font-bold text-indigo-600 truncate"></p>
                            <p id="chat-context-preview" class="text-xs text-slate-600 truncate"></p>
                        </div>
                        <button type="button" id="chat-context-cancel" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 cursor-pointer shrink-0" title="Batal">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    {{-- Form Kirim Pesan --}}
                    <form id="chat-form" class="p-3.5 sm:p-4 border-t border-slate-200 bg-white flex items-end gap-2.5">
                        <textarea
                            id="chat-input"
                            rows="1"
                            maxlength="2000"
                            placeholder="Tulis pesan..."
                            class="flex-1 resize-none rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 max-h-32"
                            required
                        ></textarea>
                        <button
                            type="submit"
                            id="chat-submit-btn"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold transition shadow-xs cursor-pointer disabled:opacity-50 shrink-0"
                        >
                            <span>Kirim</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                            </svg>
                        </button>
                    </form>
                </section>
            </div>
        </main>
    </div>
</div>

{{-- Menu Klik Kanan ala WhatsApp --}}
<div id="chat-context-menu" class="hidden fixed z-[90] w-44 rounded-xl border border-slate-200 bg-white shadow-xl py-1.5 text-xs font-medium text-slate-700">
    <button type="button" data-action="reply" class="w-full px-3.5 py-2 text-left hover:bg-slate-100 flex items-center gap-2.5 cursor-pointer">
        <span>Balas (Reply)</span>
    </button>
    <button type="button" data-action="copy" class="w-full px-3.5 py-2 text-left hover:bg-slate-100 flex items-center gap-2.5 cursor-pointer">
        <span>Salin (Copy)</span>
    </button>
    <button type="button" data-action="forward" class="w-full px-3.5 py-2 text-left hover:bg-slate-100 flex items-center gap-2.5 cursor-pointer">
        <span>Teruskan (Forward)</span>
    </button>
    <button type="button" data-action="edit" class="w-full px-3.5 py-2 text-left hover:bg-slate-100 flex items-center gap-2.5 cursor-pointer hidden">
        <span>Edit Pesan</span>
    </button>
    <button type="button" data-action="delete" class="w-full px-3.5 py-2 text-left text-rose-600 hover:bg-rose-50 flex items-center gap-2.5 cursor-pointer hidden">
        <span>Hapus Pesan</span>
    </button>
</div>

{{-- Modal Teruskan Pesan (Forward) --}}
<div id="modal-forward-chat" class="hidden fixed inset-0 z-[95] flex items-center justify-center bg-slate-900/50 p-4">
    <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <h3 class="text-sm font-bold text-slate-900">Teruskan Pesan Ke</h3>
            <button type="button" id="btn-close-forward" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="p-3 max-h-72 overflow-y-auto space-y-1">
            <button type="button" data-forward-recipient="" class="btn-forward-target w-full text-left px-3 py-2.5 rounded-xl hover:bg-slate-100 text-xs sm:text-sm font-semibold text-slate-800 flex items-center gap-2.5 cursor-pointer">
                <span class="w-7 h-7 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-xs shrink-0">#</span>
                <span>Obrolan Tim (Umum)</span>
            </button>
            @foreach ($members as $member)
                @continue ((int) $member->id === (int) $user->id)
                <button type="button" data-forward-recipient="{{ $member->id }}" class="btn-forward-target w-full text-left px-3 py-2 rounded-xl hover:bg-slate-100 text-xs sm:text-sm font-medium text-slate-700 flex items-center gap-2.5 cursor-pointer">
                    <span class="w-7 h-7 rounded-full flex items-center justify-center text-[10px] font-bold text-white shrink-0" style="background-color: {{ $member->avatar_bg ?? '#4F46E5' }}">{{ $member->avatar ?? 'DV' }}</span>
                    <span class="truncate">{{ $member->name }}</span>
                </button>
            @endforeach
        </div>
    </div>
</div>

{{-- Toast Notifikasi Ringan --}}
<div id="chat-toast" class="hidden fixed bottom-5 right-5 z-[100] px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-lg"></div>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    // Sidebar mobile toggle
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

    const currentUserId = {{ (int) $user->id }};
    const isAdmin = {{ $user->isAdmin() ? 'true' : 'false' }};
    const activeRecipientId = {{ $activeRecipient ? (int) $activeRecipient->id : 'null' }};
    const initialMessages = @json($messages);

    const listEl = document.getElementById('chat-messages-list');
    const emptyEl = document.getElementById('chat-empty-state');
    const formEl = document.getElementById('chat-form');
    const inputEl = document.getElementById('chat-input');
    const submitBtn = document.getElementById('chat-submit-btn');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const renderedIds = new Set();
    const messageStore = new Map();
    let lastMessageId = 0;
    let replyToMessage = null;
    let editingMessage = null;
    let contextTargetMsg = null;
    let forwardingMsg = null;

    const contextMenuEl = document.getElementById('chat-context-menu');
    const composerContextEl = document.getElementById('chat-composer-context');
    const contextTitleEl = document.getElementById('chat-context-title');
    const contextPreviewEl = document.getElementById('chat-context-preview');
    const forwardModalEl = document.getElementById('modal-forward-chat');
    const toastEl = document.getElementById('chat-toast');

    function showToast(text) {
        if (!toastEl) return;
        toastEl.textContent = text;
        toastEl.classList.remove('hidden');
        clearTimeout(toastEl._timer);
        toastEl._timer = setTimeout(() => toastEl.classList.add('hidden'), 1800);
    }

    function clearComposerContext() {
        replyToMessage = null;
        editingMessage = null;
        composerContextEl?.classList.add('hidden');
    }

    document.getElementById('chat-context-cancel')?.addEventListener('click', () => {
        if (editingMessage) {
            inputEl.value = '';
        }
        clearComposerContext();
    });

    function setConnectionStatus(state) {
        const badge = document.getElementById('reverb-status-badge');
        const dot = document.getElementById('reverb-status-dot');
        const text = document.getElementById('reverb-status-text');
        if (!badge || !dot || !text) return;

        if (state === 'connected') {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
            dot.className = 'w-2 h-2 rounded-full bg-emerald-500';
            text.textContent = 'Terhubung (Reverb)';
        } else if (state === 'unavailable' || state === 'failed' || state === 'disconnected') {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200';
            dot.className = 'w-2 h-2 rounded-full bg-rose-500';
            text.textContent = 'Mode Fallback HTTP';
        } else {
            badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200';
            dot.className = 'w-2 h-2 rounded-full bg-amber-500 animate-pulse';
            text.textContent = 'Menghubungkan...';
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function belongsToActiveConversation(msg) {
        if (activeRecipientId === null) {
            return msg.recipient_id === null || msg.recipient_id === undefined;
        }
        return (
            (Number(msg.user_id) === currentUserId && Number(msg.recipient_id) === activeRecipientId) ||
            (Number(msg.user_id) === activeRecipientId && Number(msg.recipient_id) === currentUserId)
        );
    }

    function buildMessageInnerHtml(msg) {
        const isMine = Number(msg.user_id) === currentUserId;
        const sender = msg.sender || { name: 'Pengguna', avatar: 'U', avatar_bg: '#4F46E5', role: 'developer' };

        const avatarHtml = !isMine
            ? (sender.foto_profil_url
                ? `<img src="${escapeHtml(sender.foto_profil_url)}" alt="${escapeHtml(sender.name)}" class="w-8 h-8 rounded-full object-cover border border-slate-200 shrink-0">`
                : `<div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-bold text-white shrink-0" style="background-color: ${escapeHtml(sender.avatar_bg || '#4F46E5')}">${escapeHtml(sender.avatar || 'DV')}</div>`)
            : '';

        const roleLabel = sender.role === 'admin' ? 'Admin' : (sender.role_title || 'Developer');
        const bubbleClass = isMine
            ? 'bg-indigo-600 text-white rounded-2xl rounded-br-sm'
            : 'bg-white border border-slate-200 text-slate-800 rounded-2xl rounded-bl-sm shadow-2xs';

        const forwardedHtml = msg.is_forwarded
            ? `<div class="mb-1 text-[10px] italic opacity-80">Diteruskan</div>`
            : '';

        const replyHtml = msg.reply_to
            ? `<div class="mb-1.5 rounded-lg px-2.5 py-1.5 text-xs border-l-2 ${isMine ? 'bg-white/15 border-white/70 text-indigo-50' : 'bg-slate-100 border-indigo-500 text-slate-600'}">
                    <div class="font-bold text-[10px] truncate">${escapeHtml(msg.reply_to.sender_name || 'Pengguna')}</div>
                    <div class="truncate opacity-90">${escapeHtml(msg.reply_to.message || '')}</div>
               </div>`
            : '';

        const editedLabel = msg.is_edited ? '<span class="mr-1.5 italic opacity-80">Diedit</span>' : '';

        return `
            ${avatarHtml}
            <div class="max-w-[78%] sm:max-w-[70%]">
                ${!isMine ? `<div class="flex items-center gap-1.5 mb-1 px-1"><span class="text-[11px] font-bold text-slate-700">${escapeHtml(sender.name)}</span><span class="text-[10px] text-slate-400">${escapeHtml(roleLabel)}</span></div>` : ''}
                <div data-msg-id="${msg.id}" class="chat-bubble px-3.5 py-2.5 cursor-context-menu ${bubbleClass}">
                    ${forwardedHtml}
                    ${replyHtml}
                    <p class="text-sm whitespace-pre-wrap break-words leading-relaxed">${escapeHtml(msg.message)}</p>
                    <div class="mt-1 flex items-center justify-end text-[10px] ${isMine ? 'text-indigo-100' : 'text-slate-400'}">
                        ${editedLabel}<span>${escapeHtml(msg.created_at_human || '')}</span>
                    </div>
                </div>
            </div>
        `;
    }

    function appendMessage(msg) {
        if (!msg || !msg.id || renderedIds.has(msg.id) || !belongsToActiveConversation(msg)) {
            return;
        }
        renderedIds.add(msg.id);
        messageStore.set(Number(msg.id), msg);
        if (msg.id > lastMessageId) {
            lastMessageId = msg.id;
        }
        emptyEl?.classList.add('hidden');

        const isMine = Number(msg.user_id) === currentUserId;
        const wrapper = document.createElement('div');
        wrapper.id = `chat-msg-${msg.id}`;
        wrapper.className = `flex items-end gap-2.5 ${isMine ? 'justify-end' : 'justify-start'}`;
        wrapper.innerHTML = buildMessageInnerHtml(msg);

        listEl.appendChild(wrapper);
        listEl.scrollTop = listEl.scrollHeight;
    }

    function updateMessageInDom(msg) {
        if (!msg || !msg.id) return;
        messageStore.set(Number(msg.id), msg);
        const wrapper = document.getElementById(`chat-msg-${msg.id}`);
        if (wrapper) {
            wrapper.innerHTML = buildMessageInnerHtml(msg);
        }
    }

    function removeMessageFromDom(id) {
        renderedIds.delete(Number(id));
        messageStore.delete(Number(id));
        document.getElementById(`chat-msg-${id}`)?.remove();
        if (renderedIds.size === 0) {
            emptyEl?.classList.remove('hidden');
        }
    }

    initialMessages.forEach(appendMessage);

    function hideContextMenu() {
        contextMenuEl?.classList.add('hidden');
    }

    listEl?.addEventListener('contextmenu', (e) => {
        const bubble = e.target.closest('.chat-bubble');
        if (!bubble) return;
        e.preventDefault();

        const msgId = Number(bubble.getAttribute('data-msg-id'));
        const msg = messageStore.get(msgId);
        if (!msg) return;

        contextTargetMsg = msg;
        const isMine = Number(msg.user_id) === currentUserId;
        const canDelete = isMine || isAdmin;

        contextMenuEl.querySelector('[data-action="edit"]')?.classList.toggle('hidden', !isMine);
        contextMenuEl.querySelector('[data-action="delete"]')?.classList.toggle('hidden', !canDelete);

        contextMenuEl.classList.remove('hidden');
        const menuW = contextMenuEl.offsetWidth || 176;
        const menuH = contextMenuEl.offsetHeight || 190;
        const left = Math.min(e.clientX, window.innerWidth - menuW - 12);
        const top = Math.min(e.clientY, window.innerHeight - menuH - 12);
        contextMenuEl.style.left = `${Math.max(8, left)}px`;
        contextMenuEl.style.top = `${Math.max(8, top)}px`;
    });

    document.addEventListener('click', (e) => {
        if (contextMenuEl && !contextMenuEl.contains(e.target)) {
            hideContextMenu();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            hideContextMenu();
            forwardModalEl?.classList.add('hidden');
        }
    });

    contextMenuEl?.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn || !contextTargetMsg) return;
        const action = btn.getAttribute('data-action');
        const msg = contextTargetMsg;
        hideContextMenu();

        if (action === 'copy') {
            try {
                await navigator.clipboard.writeText(msg.message || '');
                showToast('Pesan disalin');
            } catch (_) {}
            return;
        }

        if (action === 'reply') {
            editingMessage = null;
            replyToMessage = msg;
            contextTitleEl.textContent = `Membalas ${msg.sender?.name || 'Pengguna'}`;
            contextPreviewEl.textContent = msg.message || '';
            composerContextEl?.classList.remove('hidden');
            inputEl.focus();
            return;
        }

        if (action === 'edit') {
            replyToMessage = null;
            editingMessage = msg;
            contextTitleEl.textContent = 'Mengedit pesan';
            contextPreviewEl.textContent = msg.message || '';
            composerContextEl?.classList.remove('hidden');
            inputEl.value = msg.message || '';
            inputEl.focus();
            return;
        }

        if (action === 'forward') {
            forwardingMsg = msg;
            forwardModalEl?.classList.remove('hidden');
            return;
        }

        if (action === 'delete') {
            try {
                const res = await fetch(`/chat/messages/${msg.id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });
                if (res.ok) {
                    removeMessageFromDom(msg.id);
                    showToast('Pesan dihapus');
                }
            } catch (_) {}
        }
    });

    document.getElementById('btn-close-forward')?.addEventListener('click', () => {
        forwardModalEl?.classList.add('hidden');
        forwardingMsg = null;
    });

    forwardModalEl?.addEventListener('click', async (e) => {
        if (e.target === forwardModalEl) {
            forwardModalEl.classList.add('hidden');
            forwardingMsg = null;
            return;
        }
        const targetBtn = e.target.closest('.btn-forward-target');
        if (!targetBtn || !forwardingMsg) return;

        const targetVal = targetBtn.getAttribute('data-forward-recipient');
        const targetRecipientId = targetVal ? Number(targetVal) : null;

        try {
            const res = await fetch(`/chat/messages/${forwardingMsg.id}/forward`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ recipient_id: targetRecipientId }),
            });
            if (res.ok) {
                const data = await res.json();
                if (data.message && belongsToActiveConversation(data.message)) {
                    appendMessage(data.message);
                }
                showToast('Pesan diteruskan');
            }
        } finally {
            forwardModalEl.classList.add('hidden');
            forwardingMsg = null;
        }
    });

    // Kirim / Edit pesan
    async function sendMessage() {
        const text = inputEl.value.trim();
        if (!text) return;

        submitBtn.disabled = true;
        try {
            if (editingMessage) {
                const res = await fetch(`/chat/messages/${editingMessage.id}`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ message: text }),
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.message) {
                        updateMessageInDom(data.message);
                    }
                    inputEl.value = '';
                    clearComposerContext();
                }
                return;
            }

            const res = await fetch('/chat/messages', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    message: text,
                    recipient_id: activeRecipientId,
                    reply_to_id: replyToMessage ? replyToMessage.id : null,
                }),
            });
            if (res.ok) {
                const data = await res.json();
                if (data.message) {
                    appendMessage(data.message);
                }
                inputEl.value = '';
                inputEl.style.height = 'auto';
                clearComposerContext();
            }
        } finally {
            submitBtn.disabled = false;
            inputEl.focus();
        }
    }

    formEl?.addEventListener('submit', (e) => {
        e.preventDefault();
        sendMessage();
    });

    inputEl?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    // Update indikator online anggota
    const onlineIds = new Set();
    function refreshOnlineIndicators() {
        const countBadge = document.getElementById('online-count-badge');
        if (countBadge) {
            countBadge.textContent = `${onlineIds.size} Online`;
        }
        document.querySelectorAll('[data-online-dot]').forEach((dot) => {
            const uid = Number(dot.getAttribute('data-online-dot'));
            dot.classList.toggle('hidden', !onlineIds.has(uid));
        });
        const recipientPresence = document.getElementById('active-recipient-presence');
        if (recipientPresence && activeRecipientId !== null) {
            recipientPresence.textContent = onlineIds.has(activeRecipientId) ? 'Online' : 'Offline';
        }
    }

    // Integrasi Laravel Echo + Reverb (hanya dimuat di halaman Chat)
    const echo = window.loadChatEcho ? await window.loadChatEcho() : window.Echo;
    if (echo) {
        const conn = echo.connector?.pusher?.connection;
        if (conn) {
            setConnectionStatus(conn.state);
            conn.bind('state_change', (states) => setConnectionStatus(states.current));
        }

        echo.join('team-chat')
            .here((users) => {
                onlineIds.clear();
                users.forEach((u) => onlineIds.add(Number(u.id)));
                refreshOnlineIndicators();
            })
            .joining((u) => {
                onlineIds.add(Number(u.id));
                refreshOnlineIndicators();
            })
            .leaving((u) => {
                onlineIds.delete(Number(u.id));
                refreshOnlineIndicators();
            })
            .listen('.chat.message.sent', (payload) => {
                appendMessage(payload);
            })
            .listen('.chat.message.updated', (payload) => {
                updateMessageInDom(payload);
            })
            .listen('.chat.message.deleted', (payload) => {
                if (payload?.id) removeMessageFromDom(payload.id);
            });

        echo.private(`App.Models.User.${currentUserId}`)
            .listen('.chat.message.sent', (payload) => {
                appendMessage(payload);
            })
            .listen('.chat.message.updated', (payload) => {
                updateMessageInDom(payload);
            })
            .listen('.chat.message.deleted', (payload) => {
                if (payload?.id) removeMessageFromDom(payload.id);
            });
    } else {
        setConnectionStatus('unavailable');
    }

    // Fallback sinkronisasi ringan hanya jika Reverb sedang tidak terhubung
    setInterval(async () => {
        if (document.visibilityState !== 'visible') return;
        const connState = window.Echo?.connector?.pusher?.connection?.state;
        if (connState === 'connected') return;

        try {
            const params = new URLSearchParams();
            if (activeRecipientId !== null) params.set('with', String(activeRecipientId));
            if (lastMessageId > 0) params.set('after_id', String(lastMessageId));

            const res = await fetch(`/chat/messages?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            (data.messages || []).forEach(appendMessage);
        } catch (_) {}
    }, 4000);
});
</script>

</body>
</html>
