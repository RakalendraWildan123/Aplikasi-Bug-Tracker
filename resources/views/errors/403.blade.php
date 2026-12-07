<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden - {{ config('app.name', 'Aplikasi Bug Tracker') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.speed-meta')
</head>
<body class="min-h-full flex items-center justify-center bg-slate-900/75 backdrop-blur-xs p-4 font-sans antialiased">
    <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="forbidden-modal-title"
        class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden"
    >
        <div class="px-6 pt-6 pb-4 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-rose-50 text-rose-600 border border-rose-200">
                <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                </svg>
            </div>

            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200">
                403 Forbidden
            </span>

            <h1 id="forbidden-modal-title" class="mt-3 text-lg font-extrabold text-slate-900">
                Akses Ditolak
            </h1>

            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                {{ (isset($exception) && $exception->getMessage()) ? $exception->getMessage() : 'Anda tidak memiliki izin untuk mengakses halaman ini. Fitur ini hanya tersedia untuk Administrator.' }}
            </p>
        </div>

        <div class="bg-slate-50 border-t border-slate-200 px-6 py-4 flex flex-col sm:flex-row items-center justify-center gap-2.5">
            <button
                type="button"
                onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ route('dashboard') }}'; }"
                class="w-full sm:w-auto px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-xs font-semibold text-slate-700 transition cursor-pointer"
            >
                Kembali
            </button>
            <a
                href="{{ route('dashboard') }}"
                class="w-full sm:w-auto text-center px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-semibold text-white transition shadow-xs"
            >
                Ke Dashboard
            </a>
        </div>
    </div>
</body>
</html>
