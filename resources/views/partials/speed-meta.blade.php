{{-- Optimasi Kecepatan Navigasi & Perpindahan Halaman (< 0.8 Detik) + Dark Mode --}}
<script>
    (function () {
        // Terapkan Dark Mode seketika sebelum render agar tidak berkedip
        const applyDarkClass = (enabled) => {
            document.documentElement.classList.toggle('dark', Boolean(enabled));
        };
        applyDarkClass(localStorage.getItem('bt_dark_mode') === '1');

        window.isDarkModeEnabled = () => localStorage.getItem('bt_dark_mode') === '1';
        window.toggleDarkMode = (force) => {
            const next = typeof force === 'boolean' ? force : !window.isDarkModeEnabled();
            localStorage.setItem('bt_dark_mode', next ? '1' : '0');
            applyDarkClass(next);
            window.dispatchEvent(new CustomEvent('bt-dark-mode-changed', { detail: { dark: next } }));
            return next;
        };

        // 1. Mencegah tampilan halaman ter-cache saat tombol Back browser ditekan setelah logout (bfcache protection)
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        // 2. Animasi bar progres instan di bagian atas saat berpindah halaman (respon visual instan 0ms)
        document.addEventListener('click', function (e) {
            const a = e.target.closest('a');
            if (!a || !a.href || a.target === '_blank' || a.hasAttribute('download')) return;
            try {
                const url = new URL(a.href, window.location.href);
                if (url.origin !== window.location.origin) return;
                if (url.pathname === '/logout' || url.href === window.location.href) return;
                if (url.hash && url.pathname === window.location.pathname) return;

                let bar = document.getElementById('instant-nav-bar');
                if (!bar) {
                    bar = document.createElement('div');
                    bar.id = 'instant-nav-bar';
                    bar.style.cssText = 'position:fixed;top:0;left:0;height:3px;background:linear-gradient(90deg,#4f46e5,#06b6d4);z-index:99999;transition:width 0.2s ease;width:0%;pointer-events:none;box-shadow:0 0 10px rgba(79,70,229,0.7);';
                    document.body.appendChild(bar);
                }
                bar.style.width = '90%';
            } catch (_) {}
        });
    })();
</script>
@auth
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('modal-quick-command')) return;

        const wrapper = document.createElement('div');
        wrapper.id = 'modal-quick-command';
        wrapper.className = 'hidden fixed inset-0 z-[80] bg-slate-950/60 flex items-start justify-center pt-16 sm:pt-24 px-4';
        wrapper.innerHTML = `
            <div class="w-full max-w-xl bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden">
                <div class="flex items-center gap-2.5 px-4 py-3 border-b border-slate-200 bg-slate-50">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                    <input type="text" id="quick-command-input" placeholder="Cari tiket (BUG-045, TASK-012), rilis, atau pindah halaman..." class="w-full bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
                    <kbd class="text-[10px] font-semibold text-slate-500 bg-white border border-slate-200 rounded px-1.5 py-0.5">ESC</kbd>
                </div>
                <div id="quick-command-results" class="max-h-80 overflow-y-auto divide-y divide-slate-100 p-2 text-xs">
                    <div class="px-3 py-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Navigasi Cepat</div>
                    <a href="/dashboard" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-100 text-slate-700 font-medium"><span>Dashboard</span><span class="text-[10px] text-slate-400">/dashboard</span></a>
                    <a href="/kanban" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-100 text-slate-700 font-medium"><span>Papan Kanban</span><span class="text-[10px] text-slate-400">/kanban</span></a>
                    <a href="/tasks" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-100 text-slate-700 font-medium"><span>Daftar Tugas</span><span class="text-[10px] text-slate-400">/tasks</span></a>
                    <a href="/bugs" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-100 text-slate-700 font-medium"><span>Pelacak Bug</span><span class="text-[10px] text-slate-400">/bugs</span></a>
                    <a href="/releases" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-100 text-slate-700 font-medium"><span>Riwayat Rilis</span><span class="text-[10px] text-slate-400">/releases</span></a>
                </div>
            </div>
        `;
        document.body.appendChild(wrapper);

        const input = document.getElementById('quick-command-input');
        const resultsEl = document.getElementById('quick-command-results');
        const defaultHtml = resultsEl.innerHTML;
        let searchTimer = null;

        const openQuick = () => {
            wrapper.classList.remove('hidden');
            input.value = '';
            resultsEl.innerHTML = defaultHtml;
            setTimeout(() => input.focus(), 20);
        };

        const closeQuick = () => {
            wrapper.classList.add('hidden');
        };

        wrapper.addEventListener('click', (e) => {
            if (e.target === wrapper) closeQuick();
        });

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                wrapper.classList.contains('hidden') ? openQuick() : closeQuick();
                return;
            }
            if (e.key === '/' && wrapper.classList.contains('hidden')) {
                const tag = (document.activeElement?.tagName || '').toLowerCase();
                if (!['input', 'textarea', 'select'].includes(tag) && !document.activeElement?.isContentEditable) {
                    e.preventDefault();
                    const pageSearch = Array.from(document.querySelectorAll('input[name="search"], input[type="search"], #filter-search, #search-input'))
                        .find((el) => el.id !== 'quick-command-input' && el.offsetParent !== null);
                    if (pageSearch) {
                        pageSearch.focus();
                        pageSearch.select?.();
                    } else {
                        openQuick();
                    }
                }
                return;
            }
            if (e.key === 'Escape') {
                if (!wrapper.classList.contains('hidden')) {
                    closeQuick();
                    return;
                }
                const openModals = document.querySelectorAll('[id^="modal-"]:not(.hidden), [role="dialog"]:not(.hidden)');
                if (openModals.length > 0) {
                    openModals.forEach((m) => m.classList.add('hidden'));
                }
            }
        });

        input.addEventListener('input', () => {
            const q = input.value.trim();
            clearTimeout(searchTimer);
            if (!q) {
                resultsEl.innerHTML = defaultHtml;
                return;
            }
            searchTimer = setTimeout(() => {
                fetch(`/quick-search?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json' },
                })
                    .then((res) => res.ok ? res.json() : null)
                    .then((json) => {
                        const items = json?.results || [];
                        if (!items.length) {
                            resultsEl.innerHTML = `<div class="px-3 py-6 text-center text-slate-500">Tidak ditemukan hasil untuk "<strong>${q.replace(/</g, '&lt;')}</strong>".</div>`;
                            return;
                        }
                        resultsEl.innerHTML = items.map((item) => {
                            const safeTitle = String(item.title || '').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                            return `<a href="${item.url}" class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-lg hover:bg-slate-100 text-slate-800">
                                <div class="min-w-0">
                                    <span class="inline-block text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 mr-1.5">${item.type}</span>
                                    <span class="font-mono font-bold text-indigo-700 mr-1.5">${item.code}</span>
                                    <span class="font-medium truncate">${safeTitle}</span>
                                </div>
                                <span class="text-[10px] text-slate-400 shrink-0">${item.meta}</span>
                            </a>`;
                        }).join('');
                    })
                    .catch(() => {});
            }, 200);
        });

        // Persistensi Filter Halaman (Proyek, PIC, Status, Severity, Search) saat refresh atau kembali dari halaman lain
        (function () {
            const filterablePaths = ['/kanban', '/tasks', '/bugs', '/releases', '/evaluations', '/projects', '/modules', '/reports'];
            const path = window.location.pathname;
            if (!filterablePaths.includes(path)) return;

            const storageKey = `bt_filter_state:${path}`;
            const params = new URLSearchParams(window.location.search);
            const filterKeys = ['project_id', 'assigned_to', 'status', 'severity', 'task_type', 'tab', 'search', 'branch', 'period', 'preset', 'start_date', 'end_date'];

            const activeParams = new URLSearchParams();
            filterKeys.forEach((k) => {
                const v = params.get(k);
                if (v !== null && v !== '') activeParams.set(k, v);
            });

            if (activeParams.toString() !== '') {
                sessionStorage.setItem(storageKey, activeParams.toString());
            } else if (window.location.search === '') {
                const saved = sessionStorage.getItem(storageKey);
                if (saved) {
                    window.location.replace(`${path}?${saved}`);
                    return;
                }
            }

            // Hapus filter tersimpan saat tombol Reset diklik
            document.addEventListener('click', (e) => {
                const link = e.target.closest('a');
                if (!link || !link.href) return;
                try {
                    const url = new URL(link.href, window.location.origin);
                    if (url.pathname === path && url.search === '' && /reset/i.test(link.textContent || '')) {
                        sessionStorage.removeItem(storageKey);
                    }
                } catch (_) {}
            });
        })();
    });
</script>
@endauth
