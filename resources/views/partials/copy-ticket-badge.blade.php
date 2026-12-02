@props([
    'code',
    'commitRef',
])

<span class="inline-flex items-center gap-1 shrink-0">
    <button
        type="button"
        class="btn-copy-ticket inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-[11px] font-mono font-bold text-slate-700 border border-slate-200 transition cursor-pointer"
        data-copy-text="{{ $code }}"
        title="Salin kode tiket {{ $code }}"
    >
        <svg class="w-3 h-3 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 01-2.25 2.25H6.75A2.25 2.25 0 014.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 011.927-.184"/>
        </svg>
        <span class="copy-label">{{ $code }}</span>
    </button>
    <button
        type="button"
        class="btn-copy-ticket inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-white hover:bg-slate-50 text-[10px] font-semibold text-slate-600 border border-slate-200 transition cursor-pointer"
        data-copy-text="{{ $commitRef }}"
        title="Salin referensi commit: {{ $commitRef }}"
    >
        <span class="copy-label">Copy Commit</span>
    </button>
</span>
