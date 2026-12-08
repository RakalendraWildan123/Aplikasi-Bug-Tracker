{{-- KATEGORI: INFORMASI & BANTUAN --}}
<div class="space-y-1">
    <p class="px-3 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400">
        Informasi
    </p>
    @php $isAboutActive = request()->routeIs('about.*'); @endphp
    <a
        href="{{ route('about.index') }}"
        @if ($isAboutActive) aria-current="page" @endif
        class="flex items-center gap-3 rounded-lg px-3.5 py-2.5 text-sm font-medium transition {{ $isAboutActive ? 'bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 font-semibold' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
    >
        <svg class="w-5 h-5 {{ $isAboutActive ? 'text-indigo-400' : 'text-slate-400' }} shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z"/>
        </svg>
        <span>Tentang Aplikasi</span>
    </a>
</div>
