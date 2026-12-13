/**
 * Sector 4: Daily Desk & Staff Payout Client Engine
 * Strictly < 250 lines (FAANG modular rule).
 */
const DailyDesk = (() => {
    let cases = [];
    let activeScope = 'today';
    let debounceTimer = null;

    const root = () => document.getElementById('daily-desk-root');
    const api = () => root()?.getAttribute('data-api') || 'api_daily_desk.php';
    const isAdmin = () => root()?.getAttribute('data-admin') === '1';

    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    async function reload() {
        const kind = document.getElementById('dd-kind-filter')?.value || 'all';
        const status = document.getElementById('dd-status-filter')?.value || 'all';
        const search = document.getElementById('dd-search-input')?.value || '';
        const tbody = document.getElementById('dd-cases-tbody');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="7" class="p-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>কেস লোড হচ্ছে...</td></tr>';
        }

        try {
            const res = await fetch(api(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list', scope: activeScope, kind, status, search })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load');

            cases = data.cases || [];
            renderKpis(data.kpis || {});
            renderTable();
        } catch (err) {
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="7" class="p-6 text-center text-rose-600 font-bold">${esc(err.message)}</td></tr>`;
            }
        }
    }

    function debouncedReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(reload, 280);
    }

    function filterScope(sc) {
        activeScope = sc;
        document.querySelectorAll('.dd-scope-btn').forEach((btn) => {
            const isMatch = btn.getAttribute('data-scope') === sc;
            btn.className = isMatch
                ? 'dd-scope-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition bg-rose-600 text-white shadow-sm'
                : 'dd-scope-btn px-3.5 py-1.5 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200';
        });
        reload();
    }

    function filterStatus(st) {
        const sel = document.getElementById('dd-status-filter');
        if (sel) sel.value = st;
        reload();
    }

    function renderKpis(k) {
        const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
        setTxt('dd-kpi-today-total', fmt(k.today_total));
        setTxt('dd-kpi-today-open', fmt(k.today_open));
        setTxt('dd-kpi-today-resolved', fmt(k.today_resolved));
        setTxt('dd-kpi-backlog', fmt(k.backlog_count));
    }

    function renderTable() {
        const tbody = document.getElementById('dd-cases-tbody');
        if (!tbody) return;
        if (!cases.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="p-8 text-center text-slate-400 font-medium">এই ফিল্টারে কোনো অপারেশনাল কেস পাওয়া যায়নি।</td></tr>';
            return;
        }

        tbody.innerHTML = cases.map((c) => {
            const id = Number(c.id);
            const kind = (c.kind || 'cancel').toLowerCase();
            const kindBadge = kind === 'cancel'
                ? '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">❌ ক্যানসেল</span>'
                : kind === 'return'
                    ? '<span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 font-bold">↩️ রিটার্ন</span>'
                    : '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">⏸️ অন-হোল্ড</span>';

            const status = (c.status || 'open').toLowerCase();
            const statusBadge = status === 'resolved'
                ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">✅ সমাধান সম্পন্ন</span>'
                : '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">⏳ ওপেন</span>';

            const phone = esc(c.customer_phone || '');
            const cleanPhone = phone.replace(/\D/g, '');

            return `<tr class="hover:bg-rose-50/40 transition">
                <td class="px-2 py-2.5">
                    <div class="font-bold text-slate-800">${esc(c.case_date)}</div>
                    <div class="mt-1">${kindBadge}</div>
                </td>
                <td class="px-2 py-2.5 max-w-[150px]">
                    <div class="font-extrabold text-slate-900">#${esc(c.order_number || c.order_id)}</div>
                    <div class="text-[11px] text-slate-500 truncate">${esc(c.items_summary || 'পণ্য')}</div>
                </td>
                <td class="px-2 py-2.5 max-w-[145px]">
                    <div class="font-bold text-slate-800 truncate">${esc(c.customer_name)}</div>
                    <div class="font-mono text-rose-700 font-bold">${phone}</div>
                    <div class="text-[11px] text-slate-400 truncate">${esc(c.shipping_address || '')}</div>
                </td>
                <td class="px-2 py-2.5 font-black text-slate-900">৳${fmt(c.total_amount)}</td>
                <td class="px-2 py-2.5 space-y-1 max-w-[140px]">
                    <div>${statusBadge}</div>
                    ${c.resolution ? `<div class="text-[11px] font-semibold text-emerald-700">${esc(c.resolution)}</div>` : ''}
                    ${c.resolution_note ? `<div class="text-[10px] text-slate-500 italic truncate">${esc(c.resolution_note)}</div>` : ''}
                </td>
                <td class="px-2 py-2.5 text-slate-700 font-semibold">${esc(c.assigned_employee_name || 'Unassigned')}</td>
                <td class="px-2 py-2.5 text-right space-x-1 whitespace-nowrap">
                    <a href="tel:${cleanPhone}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs">
                        <i class="fa-solid fa-phone"></i> কল
                    </a>
                    <button type="button" onclick="DailyDesk.openResolveModal(${id}, '#${esc(c.order_number || c.order_id)} - ${esc(c.customer_name)}')" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs">
                        <i class="fa-solid fa-check"></i> সমাধান করুন
                    </button>
                </td>
            </tr>`;
        }).join('');
    }

    function openResolveModal(caseId, label) {
        document.getElementById('dd-modal-case-id').value = caseId;
        document.getElementById('dd-modal-order-label').textContent = label;
        document.getElementById('dd-modal-note').value = '';
        document.getElementById('dd-resolve-modal')?.classList.remove('hidden');
    }

    function closeResolveModal() {
        document.getElementById('dd-resolve-modal')?.classList.add('hidden');
    }

    async function submitResolve() {
        const caseId = Number(document.getElementById('dd-modal-case-id').value);
        const resolution = document.getElementById('dd-modal-resolution').value;
        const note = document.getElementById('dd-modal-note').value.trim();

        if (!caseId || !resolution) return alert('সঠিক তথ্য দিন।');

        try {
            const res = await fetch(api(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'resolve', case_id: caseId, resolution, note })
            });
            const data = await res.json();
            if (data.success) {
                closeResolveModal();
                reload();
            } else {
                alert(data.message || 'ব্যর্থ হয়েছে');
            }
        } catch (e) {
            alert('Error: ' + e.message);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', reload);
    } else {
        reload();
    }
    return { reload, debouncedReload, filterScope, filterStatus, openResolveModal, closeResolveModal, submitResolve };
})();
