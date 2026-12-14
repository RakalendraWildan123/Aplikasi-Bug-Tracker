{{-- KATEGORI 2: FITUR MASTER DATA --}}
@php
    $isAdminSidebar = $user->isAdmin();
    $isProjectsActive = request()->routeIs('projects.*');
    $isModulesActive = request()->routeIs('modules.*');
    $isAccountsActive = request()->routeIs('admin.accounts.*') || request()->routeIs('accounts.*');
    $accountsRoute = $isAdminSidebar ? route('admin.accounts.index') : route('accounts.index');
@endphp
<div class="space-y-1 pt-4 border-t border-slate-800/80">
    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        {{ $isAdminSidebar ? __('Fitur Master Data') : __('Daftar Data') }}
    </p>

    {{-- Proyek (Admin: Master Proyek | Developer: Daftar Proyek) --}}
    <a
        href="{{ route('projects.index') }}"
        @if ($isProjectsActive) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isProjectsActive ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isProjectsActive ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z"/>
        </svg>
        <span>{{ $isAdminSidebar ? __('Master Proyek') : __('Daftar Proyek') }}</span>
    </a>

    {{-- Modul (Admin: Master Modul | Developer: Daftar Modul) --}}
    <a
        href="{{ route('modules.index') }}"
        @if ($isModulesActive) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isModulesActive ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isModulesActive ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
        </svg>
        <span>{{ $isAdminSidebar ? __('Master Modul') : __('Daftar Modul') }}</span>
    </a>

    {{-- Akun (Admin: Master Akun | Developer: Daftar Akun Read-Only) --}}
    <a
        href="{{ $accountsRoute }}"
        @if ($isAccountsActive) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isAccountsActive ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isAccountsActive ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
        </svg>
        <span>{{ $isAdminSidebar ? __('Master Akun') : __('Daftar Akun') }}</span>
    </a>
</div>
