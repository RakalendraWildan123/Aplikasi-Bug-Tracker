@props(['prefix' => 'ticket'])

<div id="{{ $prefix }}-comments-section" class="pt-4 border-t border-slate-200">
    <div class="flex items-center justify-between gap-2 mb-3">
        <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
            </svg>
            <span>Diskusi &amp; Komentar</span>
        </h4>
        <span id="{{ $prefix }}-comments-count" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
            0
        </span>
    </div>

    <div id="{{ $prefix }}-comments-list" class="rounded-xl border border-slate-200 bg-slate-50/80 p-3 space-y-3 overflow-y-auto mb-3" style="max-height: 22rem; min-height: 10rem;">
        <p class="text-xs text-slate-400 italic py-2 text-center">Memuat diskusi...</p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 space-y-2">
        <textarea
            id="{{ $prefix }}-comment-input"
            rows="2"
            maxlength="2000"
            placeholder="Tulis pertanyaan, catatan diskusi, atau balasan untuk admin/developer... (Ctrl+Enter untuk kirim)"
            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 resize-y"
        ></textarea>
        <div class="flex items-center justify-between gap-2">
            <p id="{{ $prefix }}-comment-error" class="hidden text-[11px] font-semibold text-rose-600"></p>
            <span class="text-[11px] text-slate-400 ml-auto">Maks. 2000 karakter</span>
            <button
                type="button"
                id="{{ $prefix }}-comment-submit"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition cursor-pointer disabled:opacity-50"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                </svg>
                <span>Kirim Komentar</span>
            </button>
        </div>
    </div>
</div>

@once
<script>
window.CommentsManager = (function () {
    const state = {};
    const authUserId = {{ auth()->check() ? (int) auth()->id() : 'null' }};
    const authIsAdmin = {{ auth()->user()?->isAdmin() ? 'true' : 'false' }};

    function parseCommentTarget(url) {
        const match = String(url || '').match(/\/(tasks|bugs)\/(\d+)\/comments/i);
        if (!match) return null;
        return {
            type: match[1].toLowerCase() === 'tasks' ? 'Task' : 'Bug',
            id: Number(match[2]),
        };
    }

    function leaveRealtime(prefix) {
        const st = state[prefix];
        if (st?.channelName && window.Echo) {
            try {
                window.Echo.leave(st.channelName);
            } catch (_) {}
            st.channelName = null;
        }
    }

    async function subscribeRealtime(prefix, url) {
        const st = state[prefix];
        if (!st) return;

        const target = parseCommentTarget(url);
        const nextChannel = target ? `ticket-comments.${target.type}.${target.id}` : null;
        if (st.channelName === nextChannel) return;

        leaveRealtime(prefix);
        if (!nextChannel) return;

        const echo = window.loadChatEcho ? await window.loadChatEcho() : window.Echo;
        if (!echo || st.postUrl !== url) return;

        st.channelName = nextChannel;
        echo.private(nextChannel)
            .listen('.comment.sent', (payload) => {
                if (!payload || !payload.id || st.postUrl !== url) return;
                if ((st.comments || []).some((c) => Number(c.id) === Number(payload.id))) return;

                const isMine = authUserId !== null && Number(payload.user_id) === authUserId;
                const normalized = {
                    ...payload,
                    is_mine: isMine,
                    can_delete: isMine || authIsAdmin,
                };
                st.comments = [...(st.comments || []), normalized];
                render(prefix);
                if (typeof st.onCountChange === 'function') {
                    st.onCountChange(st.comments.length);
                }
            })
            .listen('.comment.deleted', (payload) => {
                if (!payload || !payload.id || st.postUrl !== url) return;
                const nextList = (st.comments || []).filter((c) => Number(c.id) !== Number(payload.id));
                if (nextList.length === (st.comments || []).length) return;
                st.comments = nextList;
                render(prefix);
                if (typeof st.onCountChange === 'function') {
                    st.onCountChange(st.comments.length);
                }
            });
    }

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.content) return meta.content;
        const input = document.querySelector('input[name="_token"]');
        return input ? input.value : '';
    }

    function createCommentElement(prefix, comment) {
        const isMine = Boolean(comment.is_mine);
        const isDark = document.documentElement.classList.contains('dark');

        const row = document.createElement('div');
        row.className = `flex items-end gap-2 ${isMine ? 'justify-end' : 'justify-start'}`;
        row.dataset.commentId = String(comment.id);

        const buildAvatar = () => {
            if (comment.user_foto_profil) {
                const img = document.createElement('img');
                img.src = comment.user_foto_profil;
                img.alt = comment.user_name || 'User';
                img.className = 'w-7 h-7 rounded-full object-cover border border-slate-200 shrink-0';
                return img;
            }
            const avatar = document.createElement('span');
            avatar.className = 'w-7 h-7 rounded-full text-white text-[10px] font-bold flex items-center justify-center shrink-0 shadow-2xs';
            avatar.style.backgroundColor = comment.user_avatar_bg || '#475569';
            avatar.textContent = comment.user_avatar || 'U';
            return avatar;
        };

        if (!isMine) {
            row.appendChild(buildAvatar());
        }

        const bubble = document.createElement('div');
        bubble.className = `rounded-2xl border px-3.5 py-2.5 shadow-2xs space-y-1 ${isMine ? 'rounded-br-sm' : 'rounded-bl-sm'}`;
        bubble.style.maxWidth = '82%';
        if (isMine) {
            bubble.style.backgroundColor = isDark ? '#312e81' : '#eef2ff';
            bubble.style.borderColor = isDark ? '#4338ca' : '#c7d2fe';
            bubble.style.color = isDark ? '#e0e7ff' : '#0f172a';
        } else {
            bubble.style.backgroundColor = isDark ? '#1e293b' : '#ffffff';
            bubble.style.borderColor = isDark ? '#334155' : '#e2e8f0';
            bubble.style.color = isDark ? '#f1f5f9' : '#0f172a';
        }

        const header = document.createElement('div');
        header.className = 'flex items-center gap-2 flex-wrap';

        const nameEl = document.createElement('span');
        nameEl.className = 'text-xs font-bold truncate';
        nameEl.textContent = isMine ? `${comment.user_name || 'Anda'} (Anda)` : (comment.user_name || 'Pengguna');
        header.appendChild(nameEl);

        const roleBadge = document.createElement('span');
        const isAdmin = comment.user_role === 'admin';
        roleBadge.className = isAdmin
            ? 'px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 shrink-0'
            : 'px-1.5 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 shrink-0';
        roleBadge.textContent = comment.user_role_label || (isAdmin ? 'Admin' : 'Developer');
        header.appendChild(roleBadge);

        const bodyEl = document.createElement('p');
        bodyEl.className = 'text-xs sm:text-sm whitespace-pre-line break-words leading-relaxed';
        bodyEl.textContent = comment.body || '';

        const footer = document.createElement('div');
        footer.className = 'flex items-center justify-end gap-2 pt-0.5';

        const timeEl = document.createElement('span');
        timeEl.className = 'text-[10px] opacity-70';
        timeEl.textContent = comment.created_at_human || '';
        footer.appendChild(timeEl);

        if (comment.can_delete) {
            const delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'text-[11px] font-semibold text-rose-500 hover:text-rose-700 cursor-pointer';
            delBtn.title = 'Hapus komentar';
            delBtn.textContent = 'Hapus';
            delBtn.addEventListener('click', () => deleteComment(prefix, comment.id));
            footer.appendChild(delBtn);
        }

        bubble.appendChild(header);
        bubble.appendChild(bodyEl);
        bubble.appendChild(footer);
        row.appendChild(bubble);

        if (isMine) {
            row.appendChild(buildAvatar());
        }

        return row;
    }

    function render(prefix) {
        const listEl = document.getElementById(`${prefix}-comments-list`);
        const countEl = document.getElementById(`${prefix}-comments-count`);
        const st = state[prefix];
        if (!listEl || !st) return;

        const comments = st.comments || [];
        if (countEl) countEl.textContent = String(comments.length);

        listEl.innerHTML = '';
        if (comments.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'text-xs text-slate-400 italic py-2 text-center';
            empty.textContent = 'Belum ada diskusi pada tiket ini. Mulai percakapan di bawah.';
            listEl.appendChild(empty);
            return;
        }

        comments.forEach((c) => {
            listEl.appendChild(createCommentElement(prefix, c));
        });
        listEl.scrollTop = listEl.scrollHeight;
    }

    function showError(prefix, msg) {
        const errEl = document.getElementById(`${prefix}-comment-error`);
        if (!errEl) return;
        if (!msg) {
            errEl.textContent = '';
            errEl.classList.add('hidden');
            return;
        }
        errEl.textContent = msg;
        errEl.classList.remove('hidden');
    }

    async function deleteComment(prefix, commentId) {
        const st = state[prefix];
        if (!st) return;

        try {
            const res = await fetch(`/comments/${commentId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                showError(prefix, data.message || 'Gagal menghapus komentar.');
                return;
            }
            st.comments = (st.comments || []).filter((c) => c.id !== commentId);
            render(prefix);
            if (typeof st.onCountChange === 'function') {
                st.onCountChange(st.comments.length);
            }
        } catch (e) {
            showError(prefix, 'Terjadi kesalahan jaringan saat menghapus komentar.');
        }
    }

    async function submitComment(prefix) {
        const st = state[prefix];
        const input = document.getElementById(`${prefix}-comment-input`);
        const btn = document.getElementById(`${prefix}-comment-submit`);
        if (!st || !st.postUrl || !input) return;

        const body = input.value.trim();
        if (!body) {
            showError(prefix, 'Komentar tidak boleh kosong.');
            input.focus();
            return;
        }

        showError(prefix, '');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch(st.postUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ body }),
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const firstErr = data?.errors?.body?.[0] || data?.message || 'Gagal mengirim komentar.';
                showError(prefix, firstErr);
                return;
            }

            input.value = '';
            if (!(st.comments || []).some((c) => Number(c.id) === Number(data.comment.id))) {
                st.comments = [...(st.comments || []), data.comment];
                render(prefix);
                if (typeof st.onCountChange === 'function') {
                    st.onCountChange(st.comments.length);
                }
            }
        } catch (e) {
            showError(prefix, 'Terjadi kesalahan jaringan saat mengirim komentar.');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function ensureBound(prefix) {
        if (state[prefix]?.bound) return;
        state[prefix] = state[prefix] || { comments: [], postUrl: null, onCountChange: null, bound: false };

        const btn = document.getElementById(`${prefix}-comment-submit`);
        const input = document.getElementById(`${prefix}-comment-input`);

        btn?.addEventListener('click', () => submitComment(prefix));
        input?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                submitComment(prefix);
            }
        });

        state[prefix].bound = true;
    }

    return {
        async load(prefix, url, onCountChange = null) {
            ensureBound(prefix);
            const section = document.getElementById(`${prefix}-comments-section`);
            const listEl = document.getElementById(`${prefix}-comments-list`);
            const countEl = document.getElementById(`${prefix}-comments-count`);
            const input = document.getElementById(`${prefix}-comment-input`);

            if (section) section.classList.remove('hidden');
            if (input) input.value = '';
            showError(prefix, '');
            state[prefix].postUrl = url;
            state[prefix].onCountChange = onCountChange;

            if (listEl) {
                listEl.innerHTML = '<p class="text-xs text-slate-400 italic py-2 text-center">Memuat diskusi...</p>';
            }
            if (countEl) countEl.textContent = '...';

            try {
                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                state[prefix].comments = Array.isArray(data.comments) ? data.comments : [];
                render(prefix);
                subscribeRealtime(prefix, url);
            } catch (e) {
                if (listEl) {
                    listEl.innerHTML = '<p class="text-xs text-rose-500 italic py-2 text-center">Gagal memuat diskusi.</p>';
                }
            }
        },
        hide(prefix) {
            leaveRealtime(prefix);
            const section = document.getElementById(`${prefix}-comments-section`);
            if (section) section.classList.add('hidden');
            if (state[prefix]) {
                state[prefix].postUrl = null;
                state[prefix].comments = [];
            }
        },
    };
})();
</script>
@endonce
