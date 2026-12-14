{{-- Metrik Performa Teknis: MTTR, Re-open/Regression Rate, dan Bug Density per Modul --}}
<div class="mb-2 flex flex-wrap items-center justify-between gap-2">
    <div class="flex items-center gap-2">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ __('Metrik Performa Teknis') }}</h3>
        @if (auth()->user()?->isAdmin())
            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                {{ __('Pemantauan Kinerja Tim (Admin)') }}
            </span>
        @else
            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                Read-Only &bull; {{ __('Transparansi Kualitas Kode') }}
            </span>
        @endif
    </div>
</div>
<div class="mb-6 grid grid-cols-1 lg:grid-cols-12 gap-4">
    {{-- 1. MTTR (Mean Time to Resolution) --}}
    <div class="lg:col-span-3 bg-white border border-slate-200 rounded-xl p-4 sm:p-5 flex flex-col justify-between">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('MTTR (Rata-rata Penyelesaian)') }}</span>
            <p class="mt-2 text-xl sm:text-2xl font-extrabold text-slate-900 tabular-nums">
                {{ $technicalMetrics['mttr_label'] ?? __('Belum ada data') }}
            </p>
        </div>
        <p class="mt-3 pt-2.5 border-t border-slate-100 text-xs text-slate-500">
            {{ __('Dari :count bug berstatus Resolved', ['count' => $technicalMetrics['resolved_bugs_count'] ?? 0]) }}
        </p>
    </div>

    {{-- 2. Re-open Rate / Regression --}}
    <div class="lg:col-span-3 bg-white border border-slate-200 rounded-xl p-4 sm:p-5 flex flex-col justify-between">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Re-open / Regression Rate</span>
            <div class="mt-2 flex items-baseline gap-2">
                <p class="text-xl sm:text-2xl font-extrabold {{ ($technicalMetrics['reopen_rate_percent'] ?? 0) > 20 ? 'text-rose-600' : 'text-slate-900' }} tabular-nums">
                    {{ $technicalMetrics['reopen_rate_percent'] ?? 0 }}%
                </p>
                <span class="text-xs font-semibold text-slate-500">({{ $technicalMetrics['regression_count'] ?? 0 }} {{ __('tiket') }})</span>
            </div>
        </div>
        <p class="mt-3 pt-2.5 border-t border-slate-100 text-xs text-slate-500">
            {{ $technicalMetrics['reopened_count'] ?? 0 }} {{ __('dibuka ulang') }} &bull; {{ $technicalMetrics['post_release_regression_count'] ?? 0 }} {{ __('pasca rilis/done') }}
        </p>
    </div>

    {{-- 3. Bug Density per Modul --}}
    <div class="lg:col-span-6 bg-white border border-slate-200 rounded-xl p-4 sm:p-5">
        <div class="flex items-center justify-between gap-2 mb-3">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Bug Density per Modul') }}</span>
            <span class="text-[11px] text-slate-500 font-medium">{{ __('Total :count bug bermodul', ['count' => $technicalMetrics['total_module_bugs'] ?? 0]) }}</span>
        </div>

        @if (!empty($technicalMetrics['bug_density']))
            <div class="space-y-2.5">
                @foreach ($technicalMetrics['bug_density'] as $row)
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-semibold text-slate-800 truncate">
                                {{ $row['module_name'] }}
                                <span class="text-[10px] font-mono text-slate-400 ml-1">[{{ $row['project_code'] }}]</span>
                            </span>
                            <span class="font-bold text-slate-700 tabular-nums shrink-0 ml-2">
                                {{ $row['percentage'] }}% ({{ $row['bug_count'] }})
                            </span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, max(2, $row['percentage'])) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-400 italic py-4 text-center">{{ __('Belum ada bug yang terhubung ke Master Modul.') }}</p>
        @endif
    </div>
</div>
