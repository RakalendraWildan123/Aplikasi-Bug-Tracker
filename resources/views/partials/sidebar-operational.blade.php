{{-- KATEGORI 1: FITUR OPERASIONAL --}}
<div class="space-y-1">
    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        {{ __('Fitur Operasional') }}
    </p>
    @php
        $isDash = request()->routeIs('dashboard') || request()->routeIs('home');
        $isKanban = request()->routeIs('kanban.*');
        $isTasks = request()->routeIs('tasks.*');
        $isBugs = request()->routeIs('bugs.*');
        $isReleases = request()->routeIs('releases.*');
        $isEvals = request()->routeIs('evaluations.*');
        $isReports = request()->routeIs('reports.*');
    @endphp

    <a
        href="{{ route('dashboard') }}"
        @if ($isDash) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isDash ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isDash ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        <span>{{ __('Dashboard') }}</span>
    </a>

    <a
        href="{{ route('kanban.index') }}"
        @if ($isKanban) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isKanban ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isKanban ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/>
        </svg>
        <span>{{ __('Papan Kanban') }}</span>
    </a>

    <a
        href="{{ route('tasks.index') }}"
        @if ($isTasks) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isTasks ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isTasks ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
        </svg>
        <span>{{ __('Daftar Tugas') }}</span>
    </a>

    <a
        href="{{ route('bugs.index') }}"
        @if ($isBugs) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isBugs ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isBugs ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0-10.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.75c0 5.592 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.57-.598-3.75h-.152c-3.196 0-6.1-1.25-8.25-3.286zm0 13.036h.008v.008H12v-.008z"/>
        </svg>
        <span>{{ __('Pelacak Bug') }}</span>
    </a>

    <a
        href="{{ route('releases.index') }}"
        @if ($isReleases) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isReleases ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isReleases ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 005.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 009.568 3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6z"/>
        </svg>
        <span>{{ __('Riwayat Rilis') }}</span>
    </a>

    <a
        href="{{ route('evaluations.index') }}"
        @if ($isEvals) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isEvals ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isEvals ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/>
        </svg>
        <span>{{ __('Evaluasi Aplikasi') }}</span>
    </a>

    <a
        href="{{ route('reports.index') }}"
        @if ($isReports) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isReports ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isReports ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
        </svg>
        <span>{{ __('Laporan Periodik') }}</span>
    </a>
</div>
