@props(['prefix' => 'ticket', 'developers' => collect()])

<div id="{{ $prefix }}-team-section" class="mt-4 pt-4 border-t border-slate-200 space-y-3">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Tim Pengerjaan</h4>
            <span id="{{ $prefix }}-team-count" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700">0</span>
        </div>
        <span id="{{ $prefix }}-team-role-hint" class="text-[11px] text-slate-400"></span>
    </div>

    <div id="{{ $prefix }}-team-pending-banner" class="hidden rounded-lg border border-amber-200 bg-amber-50 p-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="text-xs text-amber-900">
            <span class="font-semibold">Undangan Tim:</span>
            <span id="{{ $prefix }}-team-pending-text">Anda diundang untuk bergabung dalam tim tiket ini.</span>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" id="{{ $prefix }}-team-accept-btn"
                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                Terima Undangan
            </button>
            <button type="button" id="{{ $prefix }}-team-decline-btn"
                class="px-3 py-1.5 rounded-lg bg-white hover:bg-rose-50 text-rose-700 border border-rose-200 text-xs font-semibold transition-colors">
                Tolak
            </button>
        </div>
    </div>

    <div id="{{ $prefix }}-team-list" class="space-y-1.5">
        <p class="text-xs text-slate-400 italic">Memuat daftar tim...</p>
    </div>

    <div id="{{ $prefix }}-team-manage-box" class="hidden pt-1">
        <div class="flex flex-col sm:flex-row gap-2">
            <select id="{{ $prefix }}-team-select"
                class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-900/15 focus:border-slate-500">
                <option value="">-- Pilih developer --</option>
                @foreach($developers as $dev)
                    <option value="{{ $dev->id }}">{{ $dev->name }}</option>
                @endforeach
            </select>
            <button type="button" id="{{ $prefix }}-team-add-btn"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition-colors shrink-0">
                <span id="{{ $prefix }}-team-add-btn-label">Undang ke Tim</span>
            </button>
        </div>
    </div>

    <p id="{{ $prefix }}-team-feedback" class="hidden text-xs"></p>
</div>

@once
<script>
window.TicketTeamManager = window.TicketTeamManager || (() => {
    const instances = {};

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const statusBadge = (status) => {
        if (status === 'accepted') {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Anggota Tim</span>';
        }
        if (status === 'pending') {
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">Menunggu Persetujuan</span>';
        }
        return '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">Menolak</span>';
    };

    const showFeedback = (prefix, message, isError = false) => {
        const el = document.getElementById(`${prefix}-team-feedback`);
        if (!el) return;
        if (!message) {
            el.classList.add('hidden');
            el.textContent = '';
            return;
        }
        el.textContent = message;
        el.className = `text-xs ${isError ? 'text-rose-600 font-medium' : 'text-emerald-700 font-medium'}`;
        el.classList.remove('hidden');
    };

    const render = (prefix, data) => {
        const state = instances[prefix];
        if (!state) return;

        const members = Array.isArray(data.members) ? data.members : [];
        const canManage = Boolean(data.can_manage);
        const isAdmin = Boolean(data.is_admin);
        const currentUserId = Number(state.currentUserId || 0);

        const acceptedCount = members.filter(m => m.status === 'accepted').length;
        const countEl = document.getElementById(`${prefix}-team-count`);
        if (countEl) countEl.textContent = String(acceptedCount);

        const hintEl = document.getElementById(`${prefix}-team-role-hint`);
        if (hintEl) {
            hintEl.textContent = '';
        }

        const addLabelEl = document.getElementById(`${prefix}-team-add-btn-label`);
        if (addLabelEl) {
            addLabelEl.textContent = isAdmin ? 'Tambah ke Tim' : 'Undang ke Tim';
        }

        const manageBox = document.getElementById(`${prefix}-team-manage-box`);
        const selectEl = document.getElementById(`${prefix}-team-select`);
        if (selectEl) {
            const excludedIds = new Set(
                members
                    .filter(m => m.status === 'accepted' || m.status === 'pending')
                    .map(m => Number(m.user_id))
            );
            if (data.assigned_to) {
                excludedIds.add(Number(data.assigned_to));
            }
            let availableCount = 0;
            Array.from(selectEl.options).forEach((opt) => {
                if (!opt.value) return;
                const isExcluded = excludedIds.has(Number(opt.value));
                opt.hidden = isExcluded;
                opt.disabled = isExcluded;
                if (!isExcluded) availableCount++;
            });
            if (selectEl.value && excludedIds.has(Number(selectEl.value))) {
                selectEl.value = '';
            }
            if (manageBox) {
                manageBox.classList.toggle('hidden', !canManage || availableCount === 0);
            }
        } else if (manageBox) {
            manageBox.classList.toggle('hidden', !canManage);
        }

        const pendingForMe = members.find(m => Number(m.user_id) === currentUserId && m.status === 'pending');
        const banner = document.getElementById(`${prefix}-team-pending-banner`);
        if (banner) {
            if (pendingForMe) {
                state.pendingMemberId = pendingForMe.id;
                const inviter = pendingForMe.inviter_name ? ` oleh ${pendingForMe.inviter_name}` : '';
                const textEl = document.getElementById(`${prefix}-team-pending-text`);
                if (textEl) {
                    textEl.textContent = `Anda diundang bergabung ke tim tiket ini${inviter}.`;
                }
                banner.classList.remove('hidden');
            } else {
                state.pendingMemberId = null;
                banner.classList.add('hidden');
            }
        }

        const listEl = document.getElementById(`${prefix}-team-list`);
        if (!listEl) return;

        if (members.length === 0) {
            listEl.innerHTML = '<p class="text-xs text-slate-400 italic">Belum ada anggota tim tambahan pada tiket ini.</p>';
            return;
        }

        listEl.innerHTML = members.map((m) => {
            const canRemove = isAdmin || canManage || Number(m.user_id) === currentUserId;
            const inviterInfo = m.inviter_name ? `<span class="text-[11px] text-slate-400">• oleh ${escapeHtml(m.inviter_name)}</span>` : '';
            const removeBtn = canRemove
                ? `<button type="button" data-team-remove="${m.id}" title="Hapus dari tim" class="text-slate-400 hover:text-rose-600 p-1 rounded transition-colors">&times;</button>`
                : '';
            return `
                <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-6 h-6 rounded-full bg-slate-200 text-slate-700 text-[11px] font-bold inline-flex items-center justify-center shrink-0">
                            ${escapeHtml((m.user_name || '?').slice(0, 1).toUpperCase())}
                        </span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-xs font-semibold text-slate-800 truncate">${escapeHtml(m.user_name)}</span>
                                ${statusBadge(m.status)}
                                ${inviterInfo}
                            </div>
                        </div>
                    </div>
                    ${removeBtn}
                </div>
            `;
        }).join('');

        listEl.querySelectorAll('[data-team-remove]').forEach((btn) => {
            btn.addEventListener('click', () => remove(prefix, btn.getAttribute('data-team-remove')));
        });
    };

    const load = async (prefix) => {
        const state = instances[prefix];
        if (!state || !state.ticketId) return;

        const endpoint = state.ticketType === 'bug'
            ? `/bugs/${state.ticketId}/team`
            : `/tasks/${state.ticketId}/team`;

        try {
            const res = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            if (res.ok) {
                render(prefix, data);
            }
        } catch (err) {
            console.error(err);
        }
    };

    const invite = async (prefix) => {
        const state = instances[prefix];
        if (!state || !state.ticketId) return;

        const select = document.getElementById(`${prefix}-team-select`);
        const userId = select?.value;
        if (!userId) {
            showFeedback(prefix, 'Pilih developer terlebih dahulu.', true);
            return;
        }

        const endpoint = state.ticketType === 'bug'
            ? `/bugs/${state.ticketId}/team`
            : `/tasks/${state.ticketId}/team`;

        showFeedback(prefix, '');

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                },
                body: JSON.stringify({ user_id: Number(userId) }),
            });
            const data = await res.json();
            if (!res.ok) {
                showFeedback(prefix, data.message || 'Gagal menambahkan anggota tim.', true);
                return;
            }
            if (select) select.value = '';
            showFeedback(prefix, data.message || 'Berhasil.', false);
            await load(prefix);
        } catch (err) {
            showFeedback(prefix, 'Terjadi kesalahan jaringan.', true);
        }
    };

    const respond = async (prefix, decision) => {
        const state = instances[prefix];
        if (!state || !state.pendingMemberId) return;

        showFeedback(prefix, '');
        try {
            const res = await fetch(`/team-members/${state.pendingMemberId}/respond`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                },
                body: JSON.stringify({ decision }),
            });
            const data = await res.json();
            if (!res.ok) {
                showFeedback(prefix, data.message || 'Gagal merespons undangan.', true);
                return;
            }
            showFeedback(prefix, data.message || 'Status undangan diperbarui.', false);
            await load(prefix);
        } catch (err) {
            showFeedback(prefix, 'Terjadi kesalahan jaringan.', true);
        }
    };

    const remove = async (prefix, memberId) => {
        if (!memberId) return;
        showFeedback(prefix, '');
        try {
            const res = await fetch(`/team-members/${memberId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrf(),
                },
            });
            const data = await res.json();
            if (!res.ok) {
                showFeedback(prefix, data.message || 'Gagal menghapus anggota tim.', true);
                return;
            }
            showFeedback(prefix, data.message || 'Anggota tim dihapus.', false);
            await load(prefix);
        } catch (err) {
            showFeedback(prefix, 'Terjadi kesalahan jaringan.', true);
        }
    };

    const bindOnce = (prefix) => {
        if (instances[prefix]?.bound) return;

        document.getElementById(`${prefix}-team-add-btn`)?.addEventListener('click', () => invite(prefix));
        document.getElementById(`${prefix}-team-accept-btn`)?.addEventListener('click', () => respond(prefix, 'accept'));
        document.getElementById(`${prefix}-team-decline-btn`)?.addEventListener('click', () => respond(prefix, 'decline'));

        instances[prefix].bound = true;
    };

    return {
        init(prefix, ticketType, ticketId, currentUserId) {
            document.getElementById(`${prefix}-team-section`)?.classList.remove('hidden');
            instances[prefix] = {
                ...(instances[prefix] || {}),
                ticketType,
                ticketId,
                currentUserId,
                pendingMemberId: null,
            };
            bindOnce(prefix);
            showFeedback(prefix, '');
            load(prefix);
        },
        hide(prefix) {
            document.getElementById(`${prefix}-team-section`)?.classList.add('hidden');
        },
    };
})();
</script>
@endonce
