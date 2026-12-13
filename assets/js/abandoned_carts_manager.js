/**
 * abandoned_carts_manager.js - Reactive State & Bulk Task Controller for Admin Cart Recovery Desk
 * Supports date/assignment filters, multi-select (50/100/200/All), employee task dispatch & ghost sync.
 * Strictly < 220 lines (Global FAANG Rule 3).
 */

const AbandonedCartsManager = (function () {
    'use strict';
    let allCarts = [], empStats = [], currentFilter = 'abandoned', dateRange = 'all', assignFilter = 'all', searchQuery = '', limit = 100;
    const selectedIds = new Set();

    async function init(forceLive = false) {
        bindSearchInput();
        const boot = (!forceLive && window.__ABANDONED_BOOT__) ? window.__ABANDONED_BOOT__ : null;
        if (boot) {
            window.__ABANDONED_BOOT__ = null;
            applyMetricsPayload(boot.metrics, boot.employee_stats);
            allCarts = Array.isArray(boot.carts) ? boot.carts : [];
            renderView();
            return;
        }
        await Promise.all([loadMetrics(), loadCarts()]);
    }

    function bindSearchInput() {
        const s = document.getElementById('cartSearchInput');
        if (s && !s.dataset.bound) {
            s.dataset.bound = '1';
            let t = null;
            s.addEventListener('input', e => {
                searchQuery = e.target.value.toLowerCase().trim();
                clearTimeout(t);
                t = setTimeout(loadCarts, 280);
            });
        }
    }

    function applyMetricsPayload(m, stats) {
        if (m) {
            document.getElementById('kpiTotalAbandoned').textContent = (m.total_abandoned || 0) + ' টি';
            document.getElementById('kpiAbandoned24h').textContent = m.abandoned_24h || 0;
            document.getElementById('kpiUnassigned').textContent = m.unassigned_abandoned || 0;
            document.getElementById('kpiAssignedPending').textContent = (m.assigned_pending || 0) + ' টি';
            document.getElementById('kpiRecoverableVal').textContent = '৳' + Number(m.recoverable_value || 0).toLocaleString();
            document.getElementById('kpiTotalRecovered').textContent = (m.team_recovered ?? m.total_recovered ?? 0) + ' টি';
            document.getElementById('kpiAutoResolved').textContent = (m.auto_resolved || 0) + ' টি';
            document.getElementById('kpiRecoveryRate').textContent = (m.recovery_rate || 0) + '%';
        }
        if (Array.isArray(stats)) {
            empStats = stats;
            populateEmployeeDropdowns(empStats);
            AbandonedCartsRenderer.renderEmployeeStats(empStats, assignFilter);
        }
    }

    async function loadMetrics() {
        try {
            const res = await fetch('api_abandoned_carts.php?action=get_metrics', { credentials: 'same-origin' });
            const data = await res.json();
            if (!data.success) {
                if (data.auth_expired) toast(data.message || 'লগইন সেশন শেষ হয়েছে।', 'error');
                return;
            }
            applyMetricsPayload(data.metrics, data.employee_stats);
        } catch (e) { console.error('Metrics error:', e); }
    }

    function populateEmployeeDropdowns(stats) {
        const bulkSel = document.getElementById('bulkTargetEmpSelect');
        if (bulkSel) {
            const prev = bulkSel.value;
            bulkSel.innerHTML = `<option value="">-- কর্মী নির্বাচন করুন --</option>
                <option value="round_robin">⚖️ সক্রিয় সবার মাঝে সমান ভাগ (Auto)</option>
                <option value="unassign">❌ অ্যাসাইনমেন্ট বাতিল করুন</option>` +
                stats.map(e => `<option value="${e.employee_id}">${e.employee_name}${e.branch_label ? ' (' + e.branch_label + ')' : ''}</option>`).join('');
            if (prev) bulkSel.value = prev;
        }
        const filterSel = document.getElementById('cartAssignFilterSelect');
        if (filterSel) {
            const prevF = assignFilter;
            filterSel.innerHTML = `<option value="all">সব অ্যাসাইনমেন্ট</option>
                <option value="unassigned">আন-অ্যাসাইন্ড (টাস্ক বাকি)</option>
                <option value="assigned">অ্যাসাইন্ড করা</option>` +
                stats.map(e => `<option value="emp:${e.employee_id}">👤 ${e.employee_name} (${e.pending_tasks || 0})</option>`).join('');
            filterSel.value = prevF;
        }
    }

    async function loadCarts() {
        const tb = document.getElementById('cartsTableBody');
        try {
            const res = await fetch('api_abandoned_carts.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'get_carts', status: currentFilter, date_range: dateRange, assign_filter: assignFilter, search: searchQuery, limit })
            });
            const data = await res.json();
            if (data.success && Array.isArray(data.carts)) {
                allCarts = data.carts;
                renderView();
            } else {
                const msg = data.message || 'ডাটা লোড ব্যর্থ হয়েছে।';
                if (tb) tb.innerHTML = `<tr><td colspan="8" class="p-8 text-center text-rose-500 text-xs">${msg}</td></tr>`;
                toast(msg, 'error');
            }
        } catch {
            if (tb) tb.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-rose-500 text-xs">সার্ভার যোগাযোগে ত্রুটি।</td></tr>';
        }
    }

    function renderView() {
        const tb = document.getElementById('cartsTableBody');
        const cb = document.getElementById('cartsCardsContainer');
        const cntLbl = document.getElementById('loadedCountLabel');
        if (cntLbl) cntLbl.textContent = `দেখাচ্ছে: ${allCarts.length} টি`;

        if (allCarts.length === 0) {
            const emptyHtml = '<div class="p-8 text-center text-slate-400 text-xs">এই ফিল্টারে কোনো ড্রপ-অফ লিড পাওয়া যায়নি।</div>';
            if (tb) tb.innerHTML = `<tr><td colspan="8">${emptyHtml}</td></tr>`;
            if (cb) cb.innerHTML = `<div class="bg-white rounded-2xl border border-slate-200/90 shadow-2xs">${emptyHtml}</div>`;
            updateBulkBar();
            return;
        }
        if (tb) tb.innerHTML = AbandonedCartsRenderer.renderDesktopRows(allCarts, selectedIds);
        if (cb) cb.innerHTML = AbandonedCartsRenderer.renderMobileCards(allCarts, selectedIds);
        updateBulkBar();
    }

    function toggleSelect(id, checked) {
        if (checked) selectedIds.add(Number(id));
        else selectedIds.delete(Number(id));
        updateBulkBar();
    }

    function toggleSelectAll(checked) {
        allCarts.forEach(c => checked ? selectedIds.add(Number(c.id)) : selectedIds.delete(Number(c.id)));
        renderView();
    }

    function selectFirstN(n) {
        selectedIds.clear();
        const slice = n < 0 ? allCarts : allCarts.slice(0, n);
        slice.forEach(c => selectedIds.add(Number(c.id)));
        renderView();
    }

    function clearSelection() {
        selectedIds.clear();
        const master = document.getElementById('selectAllCartsChk');
        if (master) master.checked = false;
        renderView();
    }

    function updateBulkBar() {
        const bar = document.getElementById('abandonedBulkBar');
        const cnt = document.getElementById('abandonedSelectedCount');
        if (!bar || !cnt) return;
        cnt.textContent = selectedIds.size;
        if (selectedIds.size > 0) {
            bar.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
        } else {
            bar.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');
        }
    }

    async function assignSelectedTasks() {
        if (selectedIds.size === 0) return toast('প্রথমে অন্তত ১টি লিড মার্ক করুন।', 'error');
        const target = document.getElementById('bulkTargetEmpSelect').value;
        if (!target) return toast('কাকে টাস্ক পাঠাবেন তা নির্বাচন করুন।', 'error');
        const note = document.getElementById('bulkTaskNoteInput').value.trim();

        const body = { action: 'assign_tasks', cart_ids: Array.from(selectedIds), task_note: note };
        if (target === 'round_robin') {
            body.mode = 'round_robin';
            body.employee_ids = empStats.map(e => Number(e.employee_id)).filter(id => id > 0);
        } else {
            body.mode = 'single';
            body.employee_id = target === 'unassign' ? 0 : Number(target);
        }

        try {
            const res = await fetch('api_abandoned_carts.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
            const data = await res.json();
            if (data.success) {
                toast(data.message, 'success');
                selectedIds.clear();
                document.getElementById('bulkTaskNoteInput').value = '';
                await Promise.all([loadMetrics(), loadCarts()]);
            } else toast(data.message || 'টাস্ক অ্যাসাইন ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    async function syncGhosts() {
        try {
            const res = await fetch('api_abandoned_carts.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'sync_ghosts' }) });
            const data = await res.json();
            toast(data.message || 'সিঙ্ক সম্পন্ন', data.success ? 'success' : 'error');
            if (data.success) await Promise.all([loadMetrics(), loadCarts()]);
        } catch { toast('সিঙ্ক করতে সমস্যা হয়েছে।', 'error'); }
    }

    function setFilter(status) {
        currentFilter = status;
        document.querySelectorAll('.filter-tab-btn').forEach(btn => {
            btn.className = (btn.getAttribute('data-filter') === status)
                ? 'filter-tab-btn min-h-[38px] whitespace-nowrap shrink-0 px-3 py-1.5 rounded-xl font-bold bg-orange-600 text-white transition cursor-pointer'
                : 'filter-tab-btn min-h-[38px] whitespace-nowrap shrink-0 px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition cursor-pointer';
        });
        loadCarts();
    }

    function setDateRange(r) { dateRange = r; loadCarts(); }
    function setAssignFilter(f) { assignFilter = f; AbandonedCartsRenderer.renderEmployeeStats(empStats, assignFilter); const sel = document.getElementById('cartAssignFilterSelect'); if (sel) sel.value = f; loadCarts(); }
    function setLimit(l) { limit = Number(l) || 100; loadCarts(); }

    async function handleStatusChange(id, newStatus) {
        try {
            const res = await fetch('api_abandoned_carts.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'update_status', id, status: newStatus }) });
            const data = await res.json();
            if (data.success) { toast(data.message, 'success'); await Promise.all([loadMetrics(), loadCarts()]); }
            else toast(data.message || 'আপডেট ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    function onWhatsAppClick(id) {
        setTimeout(async () => {
            const c = allCarts.find(x => Number(x.id) === Number(id));
            if (c && c.recovery_status === 'abandoned') await handleStatusChange(id, 'contacted');
        }, 1200);
    }

    async function convertToOrder(id) {
        const c = allCarts.find(x => Number(x.id) === Number(id));
        if (!confirm(`${c?.customer_name || 'এই লিডটি'}-এর কার্টটি কি সরাসরি নিশ্চিত অর্ডারে রূপান্তর করবেন?`)) return;
        try {
            const res = await fetch('api_abandoned_carts.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'convert_to_order', id }) });
            const data = await res.json();
            if (data.success) { toast(data.message || 'অর্ডারে রূপান্তর সফল!', 'success'); await Promise.all([loadMetrics(), loadCarts()]); }
            else toast(data.message || 'রূপান্তর ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    function showPitchModal(c) {
        document.getElementById('pitchModalCustomer').textContent = `${c.customer_name || 'গ্রাহক'} (${c.customer_phone})`;
        document.getElementById('pitchModalText').value = c.pitch_text || '';
        document.getElementById('pitchModalWaBtn').href = c.wa_url || '#';
        document.getElementById('modalPitch').classList.remove('hidden');
    }

    function copyPitchText() {
        const text = document.getElementById('pitchModalText').value;
        navigator.clipboard.writeText(text).then(() => toast('মেসেজ কপি হয়েছে!', 'success')).catch(() => prompt('কপি করুন:', text));
    }

    function toast(msg, type = 'info') {
        const d = document.createElement('div');
        d.className = `fixed bottom-20 right-5 z-50 text-white px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold ${type === 'success' ? 'bg-emerald-900 border-emerald-500' : (type === 'error' ? 'bg-rose-900 border-rose-500' : 'bg-slate-900 border-slate-700')}`;
        d.textContent = msg;
        document.body.appendChild(d);
        setTimeout(() => { d.style.opacity = '0'; setTimeout(() => d.remove(), 350); }, 3000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => init(false));
    } else {
        init(false);
    }
    return { init: () => init(true), setFilter, setDateRange, setAssignFilter, setLimit, toggleSelect, toggleSelectAll, selectFirstN, clearSelection, assignSelectedTasks, syncGhosts, handleStatusChange, onWhatsAppClick, showPitchModal, copyPitchText, convertToOrder };
})();
