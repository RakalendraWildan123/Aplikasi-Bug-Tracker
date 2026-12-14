{{-- Optimasi Kecepatan Navigasi & Perpindahan Halaman (< 0.8 Detik) + Dark Mode --}}
<link rel="icon" type="image/png" href="{{ asset('images/app-icon.png') }}">
<link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
<script>
    (function () {
        // Terapkan Dark Mode per akun pengguna seketika sebelum render agar tidak berkedip
        const currentDarkUserId = {{ auth()->check() ? (int) auth()->id() : 'null' }};
        const darkStorageKey = currentDarkUserId ? `bt_dark_mode:${currentDarkUserId}` : null;
        if (localStorage.getItem('bt_dark_mode') !== null) {
            localStorage.removeItem('bt_dark_mode');
        }
        const applyDarkClass = (enabled) => {
            document.documentElement.classList.toggle('dark', Boolean(enabled));
        };
        applyDarkClass(darkStorageKey ? localStorage.getItem(darkStorageKey) === '1' : false);

        window.isDarkModeEnabled = () => (darkStorageKey ? localStorage.getItem(darkStorageKey) === '1' : false);
        window.toggleDarkMode = (force) => {
            const next = typeof force === 'boolean' ? force : !window.isDarkModeEnabled();
            if (darkStorageKey) {
                localStorage.setItem(darkStorageKey, next ? '1' : '0');
            }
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
                    @if (auth()->user()?->isAdmin())
                    <a href="/admin/accounts" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-slate-100 text-slate-700 font-medium"><span>Master Akun</span><span class="text-[10px] text-slate-400">/admin/accounts</span></a>
                    @endif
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
            const filterKeys = ['project_id', 'assigned_to', 'developer_id', 'status', 'severity', 'task_type', 'tab', 'search', 'branch', 'period', 'preset', 'start_date', 'end_date'];

            const activeParams = new URLSearchParams();
            filterKeys.forEach((k) => {
                const v = params.get(k);
                if (v !== null && v !== '') activeParams.set(k, v);
            });

            if (activeParams.toString() !== '') {
                sessionStorage.setItem(storageKey, activeParams.toString());
            } else if (window.location.search !== '') {
                sessionStorage.removeItem(storageKey);
            } else {
                const saved = sessionStorage.getItem(storageKey);
                if (saved) {
                    const restored = new URLSearchParams(saved);
                    restored.delete('trashed');
                    const cleanSaved = restored.toString();
                    if (cleanSaved) {
                        sessionStorage.setItem(storageKey, cleanSaved);
                        window.location.replace(`${path}?${cleanSaved}`);
                        return;
                    }
                    sessionStorage.removeItem(storageKey);
                }
            }

            // Hapus filter tersimpan saat tombol Reset atau tab root halaman (mis. Proyek Aktif / Semua Task) diklik
            document.addEventListener('click', (e) => {
                const link = e.target.closest('a');
                if (!link || !link.href) return;
                try {
                    const url = new URL(link.href, window.location.origin);
                    if (url.pathname === path && url.search === '') {
                        sessionStorage.removeItem(storageKey);
                    }
                } catch (_) {}
            });
        })();

        // 5. Lonceng Notifikasi Dalam Aplikasi
        function initAppNotifications() {
            if (!document.body || document.getElementById('app-notification-root')) return;

            const root = document.createElement('div');
            root.id = 'app-notification-root';
            root.className = 'no-print fixed bottom-4 right-4 sm:bottom-5 sm:right-5 flex flex-col items-end';
            root.style.position = 'fixed';
            root.style.bottom = '1rem';
            root.style.right = '1rem';
            root.style.zIndex = '9999';

            const panel = document.createElement('div');
            panel.id = 'app-notification-panel';
            panel.className = 'hidden mb-3 w-80 sm:w-96 rounded-2xl border border-slate-200 bg-white shadow-2xl overflow-hidden flex flex-col';
            panel.style.maxWidth = 'calc(100vw - 2rem)';
            panel.style.maxHeight = 'calc(100vh - 5.5rem)';
            panel.innerHTML = `
                <div class="flex items-center justify-between px-4 py-3 border-b border-slate-200 bg-slate-50">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-slate-900">Notifikasi</span>
                        <span id="app-notification-panel-count" class="hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">0 baru</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button type="button" id="app-notification-read-all" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800 cursor-pointer">
                            Tandai dibaca
                        </button>
                        <button type="button" id="app-notification-clear-all" class="text-[11px] font-semibold text-rose-600 hover:text-rose-800 cursor-pointer">
                            Hapus semua
                        </button>
                    </div>
                </div>
                <div id="app-notification-list" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                    <p class="text-xs text-slate-400 italic text-center py-6">Memuat notifikasi...</p>
                </div>
            `;

            const bellBtn = document.createElement('button');
            bellBtn.type = 'button';
            bellBtn.id = 'app-notification-bell-btn';
            bellBtn.title = 'Notifikasi Aplikasi';
            bellBtn.setAttribute('aria-label', 'Notifikasi Aplikasi');
            bellBtn.className = 'relative w-12 h-12 rounded-full bg-slate-900 text-white shadow-lg hover:bg-slate-800 transition flex items-center justify-center cursor-pointer border border-slate-700';
            bellBtn.innerHTML = `
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                </svg>
                <span id="app-notification-badge" class="hidden absolute -top-1 -right-1 min-w-[20px] h-5 px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white">0</span>
            `;

            root.appendChild(panel);
            root.appendChild(bellBtn);
            document.body.appendChild(root);

            const badgeEl = document.getElementById('app-notification-badge');
            const panelCountEl = document.getElementById('app-notification-panel-count');
            const listEl = document.getElementById('app-notification-list');
            const readAllBtn = document.getElementById('app-notification-read-all');
            const clearAllBtn = document.getElementById('app-notification-clear-all');

            function getCsrfToken() {
                return document.querySelector('meta[name="csrf-token"]')?.content
                    || document.querySelector('input[name="_token"]')?.value
                    || '';
            }

            function updateBadge(unreadCount) {
                const count = Number(unreadCount || 0);
                if (count > 0) {
                    badgeEl.textContent = count > 99 ? '99+' : String(count);
                    badgeEl.classList.remove('hidden');
                    panelCountEl.textContent = `${count} baru`;
                    panelCountEl.classList.remove('hidden');
                } else {
                    badgeEl.classList.add('hidden');
                    panelCountEl.classList.add('hidden');
                }
            }

            function renderList(notifications) {
                listEl.innerHTML = '';
                if (!Array.isArray(notifications) || notifications.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'text-xs text-slate-400 italic text-center py-6';
                    empty.textContent = 'Belum ada notifikasi.';
                    listEl.appendChild(empty);
                    return;
                }

                notifications.forEach((n) => {
                    const item = document.createElement('div');
                    item.setAttribute('role', 'button');
                    item.tabIndex = 0;
                    item.className = `w-full text-left px-4 py-3 hover:bg-slate-50 transition flex items-start gap-2.5 cursor-pointer ${n.is_read ? 'opacity-70' : 'bg-indigo-50/40'}`;

                    const dot = document.createElement('span');
                    dot.className = `mt-1.5 w-2 h-2 rounded-full shrink-0 ${n.is_read ? 'bg-slate-300' : 'bg-indigo-600'}`;

                    const content = document.createElement('div');
                    content.className = 'min-w-0 flex-1 space-y-0.5';

                    const top = document.createElement('div');
                    top.className = 'flex items-center justify-between gap-2';

                    const title = document.createElement('span');
                    title.className = 'text-xs font-bold text-slate-900 truncate';
                    title.textContent = n.title || 'Notifikasi';

                    const time = document.createElement('span');
                    time.className = 'text-[10px] text-slate-400 shrink-0';
                    time.textContent = n.created_at_human || '';

                    top.appendChild(title);
                    top.appendChild(time);

                    const msg = document.createElement('p');
                    msg.className = 'text-xs text-slate-600 leading-snug';
                    msg.textContent = n.message || '';

                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.title = 'Hapus notifikasi';
                    delBtn.setAttribute('aria-label', 'Hapus notifikasi');
                    delBtn.className = 'p-1 rounded text-slate-400 hover:text-rose-600 transition shrink-0 cursor-pointer';
                    delBtn.innerHTML = '&times;';
                    delBtn.addEventListener('click', async (e) => {
                        e.stopPropagation();
                        try {
                            const res = await fetch(`/notifications/${n.id}`, {
                                method: 'DELETE',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': getCsrfToken(),
                                },
                            });
                            const data = await res.json();
                            if (data.success) {
                                updateBadge(data.unread_count);
                                fetchNotifications();
                            }
                        } catch (_) {}
                    });

                    content.appendChild(top);
                    content.appendChild(msg);
                    item.appendChild(dot);
                    item.appendChild(content);
                    item.appendChild(delBtn);

                    item.addEventListener('click', async () => {
                        if (!n.is_read) {
                            try {
                                const res = await fetch(`/notifications/${n.id}/read`, {
                                    method: 'POST',
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': getCsrfToken(),
                                    },
                                });
                                const data = await res.json();
                                if (data.success) updateBadge(data.unread_count);
                            } catch (_) {}
                        }
                        if (n.url) {
                            window.location.href = n.url;
                        } else {
                            fetchNotifications();
                        }
                    });

                    listEl.appendChild(item);
                });
            }

            async function fetchNotifications() {
                try {
                    const res = await fetch('/notifications', {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    updateBadge(data.unread_count);
                    renderList(data.notifications);
                } catch (_) {}
            }

            bellBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                const willOpen = panel.classList.contains('hidden');
                panel.classList.toggle('hidden');
                if (willOpen) {
                    fetchNotifications();
                }
            });

            readAllBtn.addEventListener('click', async () => {
                try {
                    const res = await fetch('/notifications/read-all', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                    });
                    const data = await res.json();
                    if (data.success) {
                        updateBadge(0);
                        fetchNotifications();
                    }
                } catch (_) {}
            });

            clearAllBtn?.addEventListener('click', async () => {
                try {
                    const res = await fetch('/notifications', {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                    });
                    const data = await res.json();
                    if (data.success) {
                        updateBadge(0);
                        fetchNotifications();
                    }
                } catch (_) {}
            });

            document.addEventListener('click', (e) => {
                if (!root.contains(e.target)) {
                    panel.classList.add('hidden');
                }
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    panel.classList.add('hidden');
                }
            });

            setTimeout(fetchNotifications, 350);
            setTimeout(async () => {
                if (!currentDarkUserId || !window.loadChatEcho) return;
                try {
                    const echo = await window.loadChatEcho();
                    echo?.private(`App.Models.User.${currentDarkUserId}`)
                        .listen('.notification.created', (payload) => {
                            if (typeof payload?.unread_count === 'number') {
                                updateBadge(payload.unread_count);
                            }
                            if (!panel.classList.contains('hidden')) {
                                fetchNotifications();
                            } else if (payload?.notification) {
                                fetchNotifications();
                            }
                        });
                } catch (_) {}
            }, 900);

            setInterval(() => {
                const reverbConnected = window.Echo?.connector?.pusher?.connection?.state === 'connected';
                if (!reverbConnected && document.visibilityState === 'visible') {
                    fetchNotifications();
                }
            }, 15000);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAppNotifications);
        } else {
            initAppNotifications();
        }

        // 6. 1-Klik Copy Kode Tiket & Referensi Commit
        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.btn-copy-ticket');
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();

            const text = btn.getAttribute('data-copy-text') || '';
            if (!text) return;

            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    throw new Error('Clipboard API unavailable');
                }
            } catch (_) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }

            const label = btn.querySelector('.copy-label');
            const orig = label ? label.textContent : '';
            if (label) label.textContent = 'Tersalin!';
            btn.classList.add('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
            setTimeout(() => {
                if (label) label.textContent = orig;
                btn.classList.remove('border-emerald-300', 'bg-emerald-50', 'text-emerald-700');
            }, 1500);
        });

        // 7. Peringatan Unsaved Changes (beforeunload) untuk form input/edit data
        (function initUnsavedChangesGuard() {
            let isDirty = false;
            let isSubmitting = false;

            const isTrackedField = (el) => {
                if (!el || !el.matches('input, textarea, select')) return false;
                if (el.id === 'quick-command-input') return false;
                const form = el.closest('form');
                if (!form) return false;
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                return method !== 'GET';
            };

            document.addEventListener('input', (e) => {
                if (isTrackedField(e.target)) {
                    isDirty = true;
                }
            });

            document.addEventListener('change', (e) => {
                if (isTrackedField(e.target)) {
                    isDirty = true;
                }
            });

            document.addEventListener('submit', (e) => {
                const form = e.target.closest('form');
                if (form && (form.getAttribute('method') || 'GET').toUpperCase() !== 'GET') {
                    isDirty = false;
                    isSubmitting = true;
                    setTimeout(() => {
                        isSubmitting = false;
                    }, 3000);
                }
            });

            document.addEventListener('reset', (e) => {
                const form = e.target.closest('form');
                if (form && (form.getAttribute('method') || 'GET').toUpperCase() !== 'GET') {
                    isDirty = false;
                }
            });

            window.addEventListener('beforeunload', (e) => {
                if (!isDirty || isSubmitting) return;
                e.preventDefault();
                e.returnValue = '';
            });

            window.clearUnsavedChanges = () => {
                isDirty = false;
            };
        })();

        @if (auth()->user()?->usesDefaultPassword() && session('force_password_reminder'))
        // 8. Pop-up Notifikasi Segera Ubah Password Saat Login Pertama Kali
        (function initDefaultPasswordLoginModal() {
            if (document.getElementById('modal-first-login-password-reminder')) return;

            const modal = document.createElement('div');
            modal.id = 'modal-first-login-password-reminder';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.className = 'fixed inset-0 z-[90] bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4';
            modal.innerHTML = `
                <div class="w-full max-w-md rounded-2xl border border-rose-200 bg-white p-6 shadow-2xl space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700 border border-rose-200">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Segera Ubah Password Default Anda</h3>
                            <p class="mt-1 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                Anda baru saja masuk menggunakan kata sandi bawaan (<code class="px-1 py-0.5 rounded bg-rose-50 text-rose-700 font-semibold">password</code>). Demi keamanan akun, segera ubah kata sandi Anda sekarang.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" id="btn-dismiss-first-login-pw" class="px-4 py-2 rounded-lg border border-slate-300 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Nanti Saja
                        </button>
                        <button type="button" id="btn-go-change-first-login-pw" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-semibold shadow-xs cursor-pointer">
                            Ubah Password Sekarang
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);

            document.getElementById('btn-dismiss-first-login-pw')?.addEventListener('click', () => {
                modal.remove();
            });

            document.getElementById('btn-go-change-first-login-pw')?.addEventListener('click', () => {
                modal.remove();
                const openChangePwBtn = document.getElementById('btn-open-modal');
                if (openChangePwBtn) {
                    openChangePwBtn.click();
                } else {
                    window.location.href = '{{ route('account.edit') }}';
                }
            });
        })();
        @endif
    });
</script>
@endauth
