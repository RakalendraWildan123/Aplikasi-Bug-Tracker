{{-- KATEGORI: KOMUNIKASI & INFORMASI --}}
<div class="space-y-1 pt-4 border-t border-slate-800/80">
    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        {{ __('Komunikasi & Informasi') }}
    </p>
    @php
        $isChatActive = request()->routeIs('chat.*');
        $isAboutActive = request()->routeIs('about.*');
    @endphp
    <a
        href="{{ route('chat.index') }}"
        @if ($isChatActive) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isChatActive ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isChatActive ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/>
        </svg>
        <span>{{ __('Chat Tim') }}</span>
    </a>
    <a
        href="{{ route('about.index') }}"
        @if ($isAboutActive) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isAboutActive ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isAboutActive ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
        </svg>
        <span>{{ __('Tentang Aplikasi') }}</span>
    </a>
</div>
