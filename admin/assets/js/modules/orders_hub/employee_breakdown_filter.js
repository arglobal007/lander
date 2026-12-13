/**
 * Orders Hub - Master Date Range & Employee Breakdown Historical Engine
 * Synchronized date filtering across KPIs, Desk Breakdown, and Orders Table.
 * Real-time Sorting by Courier Push, Confirmed, Leads, etc.
 * FAANG Rule 3 Compliant (Strictly < 300 lines).
 * @package Khajurabazar | @version 3.820.0
 */

(function (window, document) {
    'use strict';

    let currentRange = 'today', currentStartDate = '', currentEndDate = '';
    let currentSortKey = 'courier', currentSortDir = 'desc';

    function initBreakdownState() {
        const root = document.getElementById('masterDateFilterBar') || document.getElementById('empBreakdownRoot');
        if (!root) return;
        currentRange = root.getAttribute('data-range') || 'today';
        currentStartDate = root.getAttribute('data-start') || '';
        currentEndDate = root.getAttribute('data-end') || '';
        updatePillUI(currentRange);
        const tb = document.getElementById('empBreakdownTableBody');
        if (tb && (!tb.children.length || tb.textContent.includes('কোনো সক্রিয় এমপ্লয়ি'))) {
            const { start, end } = resolveRangeDates(currentRange, currentStartDate, currentEndDate);
            fetchEmpBreakdown(currentRange, start, end);
        }
    }

    function updatePillUI(range) {
        document.querySelectorAll('.emp-pill-btn').forEach((btn) => {
            const isMatch = btn.getAttribute('data-range') === range;
            btn.className = `emp-pill-btn px-2.5 py-1 sm:px-3 sm:py-1 rounded-lg text-xs font-bold transition cursor-pointer active:scale-95 ${isMatch ? 'bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80'}`;
        });
        const bars = [document.getElementById('empCustomDateBar'), document.getElementById('deskCustomDateBar')].filter(Boolean);
        bars.forEach(b => { b.classList.toggle('hidden', range !== 'custom'); b.classList.toggle('flex', range === 'custom'); });
    }

    function toggleEmpCustomDate() {
        const bars = [document.getElementById('empCustomDateBar'), document.getElementById('deskCustomDateBar')].filter(Boolean);
        if (!bars.length) return;
        const willShow = bars.some(b => b.classList.contains('hidden'));
        bars.forEach(b => { b.classList.toggle('hidden', !willShow); b.classList.toggle('flex', willShow); });
        if (willShow) {
            updatePillUI('custom');
            document.getElementById('deskBreakdownStart')?.focus() || document.getElementById('empBreakdownStart')?.focus();
        }
    }
    const toggleDeskCustomDate = toggleEmpCustomDate;

    function resolveRangeDates(range, start = '', end = '') {
        const getDhakaDate = (offsetDays = 0) => {
            const d = new Date(Date.now() + (offsetDays * 86400000));
            try { return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka' }).format(d); }
            catch { const pad = (n) => String(n).padStart(2, '0'); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; }
        };
        if (range === 'yesterday') { const y = getDhakaDate(-1); return { start: y, end: y }; }
        if (range === '7days') return { start: getDhakaDate(-6), end: getDhakaDate(0) };
        if (range === 'custom') { const s = start || getDhakaDate(0); return { start: s, end: end || s }; }
        const today = getDhakaDate(0);
        return { start: today, end: today };
    }

    function switchEmpBreakdownRange(range) {
        if (range === 'custom') return toggleEmpCustomDate();
        updatePillUI(range);
        const { start, end } = resolveRangeDates(range);
        syncMasterHub({ range, start_date: start, end_date: end });
        fetchEmpBreakdown(range, start, end);
    }

    function applyEmpCustomDate() {
        const start = document.getElementById('deskBreakdownStart')?.value?.trim() || document.getElementById('empBreakdownStart')?.value?.trim() || '';
        const end = document.getElementById('deskBreakdownEnd')?.value?.trim() || document.getElementById('empBreakdownEnd')?.value?.trim() || '';
        if (!start && !end) return alert('অনুগ্রহ করে তারিখ নির্বাচন করুন');
        const s = start || end, e = end || start;
        ['deskBreakdownStart', 'empBreakdownStart'].forEach(id => { const el = document.getElementById(id); if (el) el.value = s; });
        ['deskBreakdownEnd', 'empBreakdownEnd'].forEach(id => { const el = document.getElementById(id); if (el) el.value = e; });
        updatePillUI('custom');
        syncMasterHub({ range: 'custom', start_date: s, end_date: e });
        fetchEmpBreakdown('custom', s, e);
    }
    const applyDeskCustomDate = applyEmpCustomDate;

    function fetchEmpBreakdown(range, start, end) {
        const tbody = document.getElementById('empBreakdownTableBody'), loader = document.getElementById('empBreakdownLoader'), masterSpinner = document.getElementById('masterDateSyncSpinner');
        if (tbody) tbody.style.opacity = '0.5';
        if (loader) { loader.classList.remove('hidden'); loader.classList.add('flex'); }
        if (masterSpinner) masterSpinner.classList.remove('hidden');

        const csrfToken = window._adminCsrfToken || '', ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timer = ctrl ? setTimeout(() => ctrl.abort(), 12000) : null;

        fetch('orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            signal: ctrl ? ctrl.signal : undefined,
            body: JSON.stringify({ action: 'employee_breakdown', range, start_date: start, end_date: end, csrf_token: csrfToken })
        })
        .then(res => res.json())
        .then(json => { if (timer) clearTimeout(timer); if (json?.success && json.data) renderBreakdownData(json.data); })
        .catch(err => { if (timer) clearTimeout(timer); console.error('[EmployeeBreakdown] Fetch error:', err); })
        .finally(() => {
            if (tbody) tbody.style.opacity = '1';
            if (loader) { loader.classList.add('hidden'); loader.classList.remove('flex'); }
            if (masterSpinner) masterSpinner.classList.add('hidden');
        });
    }

    function syncMasterHub(data) {
        const startDate = data.start_date || '', endDate = data.end_date || '', range = data.range || 'today';
        const masterBar = document.getElementById('masterDateFilterBar');
        if (masterBar) { masterBar.dataset.range = range; masterBar.dataset.start = startDate; masterBar.dataset.end = endDate; }

        const badge = document.getElementById('masterDateBadge'), badgeText = document.getElementById('masterDateBadgeText');
        if (badgeText) {
            const labels = { today: `আজকের লাইভ ডাটা (${startDate})`, yesterday: `গতকালের পূর্ণাঙ্গ রিপোর্ট (${startDate})`, '7days': `বিগত ৭ দিনের ডাটা (${startDate} – ${endDate})` };
            badgeText.textContent = labels[range] || `কাস্টম সময়কাল (${startDate} – ${endDate})`;
        }
        if (badge) {
            const colors = { today: 'bg-emerald-50 text-emerald-700 border-emerald-200', yesterday: 'bg-amber-50 text-amber-700 border-amber-200', '7days': 'bg-indigo-50 text-indigo-700 border-indigo-200' };
            badge.className = `inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${colors[range] || 'bg-purple-50 text-purple-700 border-purple-200'}`;
        }

        if (window.OrdersHub && window.OrdersHub.state && window.OrdersHub.state.filters) {
            Object.assign(window.OrdersHub.state.filters, { start_date: startDate, end_date: endDate, page: 1 });
            const el = window.OrdersHub.elements;
            if (el?.startInput) el.startInput.value = startDate;
            if (el?.endInput) el.endInput.value = endDate;
            try {
                const u = new URL(window.location.href);
                u.searchParams.set('range', range);
                startDate ? u.searchParams.set('start_date', startDate) : u.searchParams.delete('start_date');
                endDate ? u.searchParams.set('end_date', endDate) : u.searchParams.delete('end_date');
                u.searchParams.delete('page');
                window.history.replaceState({ filters: window.OrdersHub.state.filters }, '', u.toString());
            } catch (_) {}
            if (typeof window.OrdersHub.refreshOrders === 'function') window.OrdersHub.refreshOrders({ silent: false });
        }
    }

    const makeStatBtn = (eId, st, isToday, s, e, cls, icon, cnt, title) => 
        `<button type="button" onclick="filterByEmployeeAndStatus(${eId}, '${st}', ${isToday}, '${s}', '${e}')" class="inline-flex items-center gap-1 ${cls} px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="${title}"><i class="fa-solid ${icon} text-[9px]"></i><span>${cnt.toLocaleString()}</span></button>`;

    function sortEmpDeskTable(criterion, btnEl = null, toggleDir = true) {
        if (toggleDir) {
            if (currentSortKey === criterion) currentSortDir = (currentSortDir === 'desc') ? 'asc' : 'desc';
            else { currentSortKey = criterion; currentSortDir = (criterion === 'name') ? 'asc' : 'desc'; }
        }

        document.querySelectorAll('.emp-sort-btn').forEach(btn => {
            const isMatch = btn.getAttribute('data-sort') === currentSortKey;
            btn.className = `emp-sort-btn ${isMatch ? 'active-sort bg-sky-600 text-white border-sky-600 shadow-2xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'} px-2.5 py-0.5 rounded-lg border text-[11px] font-bold transition active:scale-95 cursor-pointer`;
        });

        ['name', 'assigned', 'confirmed', 'courier', 'hold', 'canceled', 'pending'].forEach(k => {
            const icon = document.getElementById(`sortIcon_${k}`);
            if (icon) icon.className = (k === currentSortKey) ? `fa-solid ${currentSortDir === 'asc' ? 'fa-sort-up' : 'fa-sort-down'} text-[11px] text-sky-600 ml-0.5` : 'fa-solid fa-sort text-[9px] text-slate-300 ml-0.5';
        });

        const tbody = document.getElementById('empBreakdownTableBody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr.emp-row:not(.unassigned-row)'));
        const unassignedRow = tbody.querySelector('tr.unassigned-row');
        if (!rows.length) return;

        rows.sort((a, b) => {
            if (currentSortKey === 'name') {
                const va = a.dataset.name || '', vb = b.dataset.name || '';
                return currentSortDir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
            }
            const va = Number(a.dataset[currentSortKey] || 0), vb = Number(b.dataset[currentSortKey] || 0);
            if (va === vb) {
                const cA = Number(a.dataset.courier || 0), cB = Number(b.dataset.courier || 0);
                if (cA !== cB) return cB - cA;
                return (a.dataset.name || '').localeCompare(b.dataset.name || '');
            }
            return currentSortDir === 'asc' ? va - vb : vb - va;
        });

        rows.forEach(r => tbody.appendChild(r));
        if (unassignedRow) tbody.appendChild(unassignedRow);
    }

    function renderBreakdownData(data) {
        currentRange = data.range || 'today';
        currentStartDate = data.start_date || '';
        currentEndDate = data.end_date || '';

        const root = document.getElementById('empBreakdownRoot');
        if (root) { root.dataset.range = currentRange; root.dataset.start = currentStartDate; root.dataset.end = currentEndDate; }

        const titleEl = document.getElementById('empDeskTitleText'), subTitleEl = document.getElementById('empDeskSubtitleText'), staffBadge = document.getElementById('empDeskStaffBadge');
        if (titleEl) titleEl.textContent = `${data.range_label || 'আজকের'} এমপ্লয়ি ওয়ার্কডেস্ক ও কেস ব্রেকডাউন`;
        if (subTitleEl) subTitleEl.textContent = data.sub_label || 'লাইভ রিপোর্ট ও ১-ক্লিক ফিল্টার';
        if (staffBadge && data.employees) staffBadge.textContent = `${data.employees.length} স্টাফ`;

        const isSingleDay = (currentRange === 'today' || currentRange === 'yesterday' || (currentRange === 'custom' && currentStartDate === currentEndDate));
        const suffix = (currentRange === 'today') ? ' (আজ)' : ((currentRange === 'yesterday') ? ' (গতকাল)' : '');
        const leadL = document.getElementById('thLeadLabel'), confL = document.getElementById('thConfLabel'), cancL = document.getElementById('thCancLabel'), courL = document.getElementById('thCourierLabel');
        if (leadL) leadL.textContent = (currentRange === 'today') ? 'আজকের লিড' : ((currentRange === 'yesterday') ? 'গতকালের লিড' : (isSingleDay ? 'ঐ দিনের লিড' : 'মোট লিড'));
        if (confL) confL.textContent = (currentRange === 'today') ? 'কনফার্ম (আজ / মোট)' : `কনফার্ম${suffix}`;
        if (cancL) cancL.textContent = `বাতিল${suffix}`;
        if (courL) courL.textContent = `কুরিয়ার পুশ${suffix}`;

        const tbody = document.getElementById('empBreakdownTableBody');
        if (!tbody) return;

        const employees = data.employees || [], unassigned = data.unassigned || {};
        const hasUnassigned = Boolean(data.has_unassigned || data.hasUnassigned);

        if (employees.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" class="px-4 py-6 text-center text-slate-400">কোনো সক্রিয় এমপ্লয়ি রেকর্ড পাওয়া যায়নি।</td></tr>`;
            return;
        }

        const isTodayParam = (currentRange === 'today'), sVal = currentStartDate || '', eVal = currentEndDate || '';
        const periodPrefix = (currentRange === 'today') ? 'আজ:' : ((currentRange === 'yesterday') ? 'গতকাল:' : 'সময়:');

        const rowsHtml = employees.map(emp => {
            const eId = Number(emp.employee_id), assigned = Number(emp.period_assigned ?? emp.today_assigned ?? 0), confirmed = Number(emp.period_confirmed ?? emp.today_confirmed ?? 0), courier = Number(emp.period_courier ?? emp.today_courier ?? 0), onHold = Number(emp.period_on_hold ?? emp.today_on_hold ?? 0), canceled = Number(emp.period_canceled ?? emp.today_canceled ?? 0), periodPending = Number(emp.period_pending ?? emp.total_pending ?? 0), totalPending = Number(emp.total_pending ?? 0), activeConfirmed = Number(emp.active_confirmed ?? emp.total_confirmed ?? confirmed);
            const name = escapeHtml(emp.employee_name || 'Employee'), email = escapeHtml(emp.employee_email || '');
            const confBtn = `<div class="inline-flex items-center rounded-full border border-emerald-300 bg-emerald-50/80 p-0.5 shadow-2xs"><button type="button" onclick="filterByEmployeeAndStatus(${eId}, 'processing', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-emerald-800 hover:bg-emerald-100 font-bold transition active:scale-95 cursor-pointer" title="${periodPrefix} ${confirmed}টি কনফার্ম"><i class="fa-solid fa-circle-check text-[9px] text-emerald-600"></i><span>${periodPrefix} ${confirmed.toLocaleString()}</span></button><button type="button" onclick="filterByEmployeeAndStatus(${eId}, 'processing', false, '', '')" class="text-[10px] font-black bg-emerald-600 hover:bg-emerald-700 text-white px-1.5 py-0.5 rounded-full transition active:scale-95 cursor-pointer shadow-2xs" title="আগের ব্যাকলগসহ কুরিয়ারে যাওয়ার অপেক্ষায় মোট ${activeConfirmed}টি পার্সেল">মোট: ${activeConfirmed.toLocaleString()}</button></div>`;
            const pendingBadge = (totalPending > periodPending) ? ` <span class="text-[10px] font-black bg-amber-200 text-amber-950 px-1 rounded-sm" title="আগের ব্যাকলগসহ মোট ${totalPending}টি">(মোট ${totalPending})</span>` : '';
            const pendingBtn = `<button type="button" onclick="filterByEmployeeAndStatus(${eId}, 'new', false, '', '')" class="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="আজকের ${periodPending}টি, আগের ব্যাকলগসহ মোট ${totalPending}টি নিউ অর্ডার বাকি"><i class="fa-solid fa-clock text-[9px] text-amber-600"></i><span>${periodPending.toLocaleString()}</span>${pendingBadge}</button>`;

            return `<tr class="emp-row hover:bg-slate-50/80 transition" data-id="${eId}" data-name="${name.toLowerCase()}" data-assigned="${assigned}" data-confirmed="${confirmed}" data-courier="${courier}" data-hold="${onHold}" data-canceled="${canceled}" data-pending="${totalPending}" data-period-pending="${periodPending}">
                <td class="px-4 py-2.5"><div class="font-bold text-slate-900">${name}</div><div class="text-[10px] text-slate-400 truncate max-w-[150px]">${email}</div></td>
                <td class="px-3 py-2.5 text-center font-bold text-slate-700"><span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-full">${assigned.toLocaleString()}</span></td>
                <td class="px-3 py-2.5 text-center">${confBtn}</td>
                <td class="px-3 py-2.5 text-center">${makeStatBtn(eId, 'courier', isTodayParam, sVal, eVal, 'bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-300', 'fa-truck-fast text-sky-600', courier, 'কুরিয়ার পুশ পার্সেল')}</td>
                <td class="px-3 py-2.5 text-center">${makeStatBtn(eId, 'on_hold', isTodayParam, sVal, eVal, 'bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200/80', 'fa-phone-slash text-orange-600', onHold, 'অন হোল্ড পার্সেল')}</td>
                <td class="px-3 py-2.5 text-center">${makeStatBtn(eId, 'canceled', isTodayParam, sVal, eVal, 'bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200/80', 'fa-ban text-rose-600', canceled, 'বাতিল অর্ডার')}</td>
                <td class="px-3 py-2.5 text-center">${pendingBtn}</td>
                <td class="px-4 py-2.5 text-right whitespace-nowrap"><div class="inline-flex items-center gap-1.5 justify-end">
                    <button type="button" onclick="filterByEmployeeAndStatus(${eId}, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 shadow-2xs transition active:scale-95 cursor-pointer"><i class="fa-solid fa-filter text-indigo-600 mr-0.5"></i> ফিল্টার</button>
                    <a href="switch_employee.php?id=${eId}" target="_blank" class="px-2 py-1 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-bold shadow-2xs transition active:scale-95 flex items-center gap-1"><i class="fa-solid fa-bolt text-[10px]"></i> ডেস্কে ঢুকুন</a>
                </div></td>
            </tr>`;
        }).join('');

        let unassignedHtml = '';
        const uAssigned = Number(unassigned.period_assigned ?? unassigned.today_assigned ?? 0), uConfirmed = Number(unassigned.period_confirmed ?? unassigned.today_confirmed ?? 0), uActiveConfirmed = Number(unassigned.active_confirmed ?? unassigned.total_confirmed ?? uConfirmed), uCourier = Number(unassigned.period_courier ?? unassigned.today_courier ?? 0), uOnHold = Number(unassigned.period_on_hold ?? unassigned.today_on_hold ?? 0), uCanceled = Number(unassigned.period_canceled ?? unassigned.today_canceled ?? 0);
        const uPeriodPending = Number(unassigned.period_pending ?? unassigned.total_pending ?? 0), uTotalPending = Number(unassigned.total_pending ?? uPeriodPending);
        const uConfBadge = (uActiveConfirmed > 0) ? ` <span class="text-[10px] font-black bg-emerald-200 text-emerald-950 px-1 rounded-sm ml-0.5">(মোট ${uActiveConfirmed})</span>` : '';
        const uPendingBadge = (uTotalPending > uPeriodPending) ? ` <span class="text-[10px] font-black bg-amber-200 text-amber-950 px-1 rounded-sm">(মোট ${uTotalPending})</span>` : '';

        if (hasUnassigned) {
            unassignedHtml = `<tr class="emp-row unassigned-row bg-amber-50/30 hover:bg-amber-50/50 transition border-t-2 border-slate-200" data-id="-1" data-name="unassigned" data-assigned="${uAssigned}" data-confirmed="${uConfirmed}" data-courier="${uCourier}" data-hold="${uOnHold}" data-canceled="${uCanceled}" data-pending="${uTotalPending}" data-period-pending="${uPeriodPending}">
                <td class="px-4 py-2.5"><div class="font-bold text-slate-800 flex items-center gap-1"><i class="fa-solid fa-store text-amber-600"></i><span>${escapeHtml(unassigned.employee_name || 'সরাসরি স্টোর / আন-অ্যাসাইনড')}</span></div><div class="text-[10px] text-slate-400">${escapeHtml(unassigned.employee_email || 'কোনো নির্দিষ্ট কর্মীর অধীন নয়')}</div></td>
                <td class="px-3 py-2.5 text-center font-bold text-slate-700"><span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-full">${uAssigned.toLocaleString()}</span></td>
                <td class="px-3 py-2.5 text-center font-bold text-emerald-700"><span>${uConfirmed.toLocaleString()}</span>${uConfBadge}</td>
                <td class="px-3 py-2.5 text-center">${makeStatBtn(-1, 'courier', isTodayParam, sVal, eVal, 'bg-sky-50 hover:bg-sky-100 text-sky-800 border border-sky-300', 'fa-truck-fast text-sky-600', uCourier, 'আন-অ্যাসাইনড কুরিয়ার পার্সেল')}</td>
                <td class="px-3 py-2.5 text-center font-bold text-orange-700">${uOnHold.toLocaleString()}</td>
                <td class="px-3 py-2.5 text-center font-bold text-rose-700">${uCanceled.toLocaleString()}</td>
                <td class="px-3 py-2.5 text-center font-bold text-amber-700"><button type="button" onclick="filterByEmployeeAndStatus(-1, 'new', false, '', '')" class="inline-flex items-center gap-1.5 bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="আন-অ্যাসাইনড নিউ অর্ডার দেখুন"><i class="fa-solid fa-clock text-[9px] text-amber-600"></i><span>${uPeriodPending.toLocaleString()}</span>${uPendingBadge}</button></td>
                <td class="px-4 py-2.5 text-right"><button type="button" onclick="filterByEmployeeAndStatus(-1, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-100/60 hover:bg-amber-100 text-[11px] font-bold text-amber-900 shadow-2xs transition active:scale-95 cursor-pointer">আন-অ্যাসাইনড দেখুন</button></td>
            </tr>`;
        }

        tbody.innerHTML = rowsHtml + unassignedHtml;

        const sum = (k) => employees.reduce((s, e) => s + Number(e[k] ?? 0), 0);
        const tfoot = document.getElementById('empBreakdownTableFoot');
        const tTotals = data.totals || {};
        if (tfoot) {
            const totAssigned = Number(tTotals.period_assigned ?? (sum('period_assigned') + (hasUnassigned ? uAssigned : 0))), totConfirmed = Number(tTotals.period_confirmed ?? (sum('period_confirmed') + (hasUnassigned ? uConfirmed : 0))), totCourier = Number(tTotals.period_courier ?? (sum('period_courier') + (hasUnassigned ? uCourier : 0))), totOnHold = Number(tTotals.period_on_hold ?? (sum('period_on_hold') + (hasUnassigned ? uOnHold : 0))), totCanceled = Number(tTotals.period_canceled ?? (sum('period_canceled') + (hasUnassigned ? uCanceled : 0))), totActiveConfirmed = Number(tTotals.active_confirmed ?? (sum('active_confirmed') + (hasUnassigned ? uActiveConfirmed : 0))), totPeriodPending = Number(tTotals.period_pending ?? (sum('period_pending') + (hasUnassigned ? uPeriodPending : 0))), totTotalPending = Number(tTotals.total_pending ?? (sum('total_pending') + (hasUnassigned ? uTotalPending : 0)));
            const totConfBadge = (totActiveConfirmed > 0) ? ` <span class="text-[10px] font-black bg-emerald-200 text-emerald-950 px-1.5 py-0.2 rounded-md ml-0.5" title="পুরো টিমের কুরিয়ারে যাওয়ার অপেক্ষায় মোট ${totActiveConfirmed}টি পার্সেল">(মোট ${totActiveConfirmed})</span>` : '', totBadge = (totTotalPending > totPeriodPending) ? ` <span class="text-[10px] font-black bg-amber-200 text-amber-950 px-1 rounded-sm">(মোট ${totTotalPending})</span>` : '';

            tfoot.innerHTML = `<tr>
                <td class="px-4 py-3"><div class="flex items-center gap-1.5"><i class="fa-solid fa-calculator text-indigo-600"></i><span class="font-extrabold uppercase tracking-wide">সর্বমোট (Total)</span></div></td>
                <td class="px-3 py-3 text-center"><span class="bg-white border border-slate-200 text-slate-900 px-2.5 py-0.5 rounded-full font-black shadow-2xs">${totAssigned.toLocaleString()}</span></td>
                <td class="px-3 py-3 text-center"><div class="inline-flex items-center rounded-full border border-emerald-400 bg-emerald-100/90 p-0.5 shadow-2xs"><button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-emerald-900 hover:bg-emerald-200 font-black transition active:scale-95 cursor-pointer" title="${periodPrefix} সর্বমোট ${totConfirmed}টি কনফার্ম পার্সেল"><i class="fa-solid fa-circle-check text-[9px] text-emerald-700"></i><span>${periodPrefix} ${totConfirmed.toLocaleString()}</span></button><button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', false, '', '')" class="text-[10px] font-black bg-emerald-600 hover:bg-emerald-700 text-white px-2 py-0.5 rounded-full transition active:scale-95 cursor-pointer shadow-2xs" title="পুরো টিমের কুরিয়ারে যাওয়ার অপেক্ষায় মোট ${totActiveConfirmed}টি কনফার্ম পার্সেল">মোট: ${totActiveConfirmed.toLocaleString()}</button></div></td>
                <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'courier', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 bg-sky-100 hover:bg-sky-200 text-sky-900 border border-sky-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল কুরিয়ার পুশ পার্সেল দেখতে ক্লিক করুন"><i class="fa-solid fa-truck-fast text-[9px] text-sky-700"></i><span>${totCourier.toLocaleString()}</span></button></td>
                <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'on_hold', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 bg-orange-100 hover:bg-orange-200 text-orange-900 border border-orange-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল অন হোল্ড পার্সেল দেখতে ক্লিক করুন"><i class="fa-solid fa-phone-slash text-[9px] text-orange-700"></i><span>${totOnHold.toLocaleString()}</span></button></td>
                <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'canceled', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল বাতিল অর্ডার দেখতে ক্লিক করুন"><i class="fa-solid fa-ban text-[9px] text-rose-700"></i><span>${totCanceled.toLocaleString()}</span></button></td>
                <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'new', false, '', '')" class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white border border-amber-600 px-3 py-1 rounded-full font-black shadow-xs transition active:scale-95 cursor-pointer ring-2 ring-amber-300" title="পুরো টিমের সকল নিউ অর্ডার দেখতে ক্লিক করুন"><i class="fa-solid fa-clock text-[10px]"></i><span>${totPeriodPending.toLocaleString()}</span>${totBadge}</button></td>
                <td class="px-4 py-3 text-right"><button type="button" onclick="filterByEmployeeAndStatus(0, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="px-3 py-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-black shadow-2xs transition active:scale-95 cursor-pointer inline-flex items-center gap-1"><i class="fa-solid fa-list-check text-[10px]"></i><span>সকল অর্ডার দেখুন</span></button></td>
            </tr>`;
        }

        const mobWrap = document.getElementById('empDeskMobileCards');
        if (mobWrap) {
            const totActiveConf = Number(tTotals.active_confirmed ?? (sum('active_confirmed') + (hasUnassigned ? uActiveConfirmed : 0)));
            mobWrap.innerHTML = employees.map(e => {
                const id = Number(e.employee_id), nm = escapeHtml(e.employee_name || 'Employee'), a = Number(e.period_assigned ?? e.today_assigned ?? 0), ac = Number(e.active_confirmed ?? e.total_confirmed ?? 0), c = Number(e.period_courier ?? e.today_courier ?? 0), tp = Number(e.total_pending ?? e.period_pending ?? 0);
                return `<div class="p-3 space-y-2"><div class="flex items-center justify-between gap-2"><span class="font-extrabold text-xs text-slate-900 truncate">${nm}</span><button type="button" onclick="filterByEmployeeAndStatus(${id}, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-bold shrink-0 cursor-pointer">ডেস্কে ঢুকুন &rarr;</button></div><div class="grid grid-cols-4 gap-1.5 text-center text-[10px]"><button type="button" onclick="filterByEmployeeAndStatus(${id}, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="min-h-[38px] p-1.5 rounded-lg bg-slate-50 border border-slate-200 flex flex-col items-center justify-center cursor-pointer"><span class="text-slate-500 font-semibold">লিড</span><strong class="text-slate-900 font-black text-xs">${a.toLocaleString()}</strong></button><button type="button" onclick="filterByEmployeeAndStatus(${id}, 'processing', false, '', '')" class="min-h-[38px] p-1.5 rounded-lg bg-emerald-50 border border-emerald-200 flex flex-col items-center justify-center cursor-pointer"><span class="text-emerald-700 font-semibold">কনফার্ম</span><strong class="text-emerald-800 font-black text-xs">${ac.toLocaleString()}</strong></button><button type="button" onclick="filterByEmployeeAndStatus(${id}, 'courier', ${isTodayParam}, '${sVal}', '${eVal}')" class="min-h-[38px] p-1.5 rounded-lg bg-sky-50 border border-sky-200 flex flex-col items-center justify-center cursor-pointer"><span class="text-sky-700 font-semibold">কুরিয়ার</span><strong class="text-sky-800 font-black text-xs">${c.toLocaleString()}</strong></button><button type="button" onclick="filterByEmployeeAndStatus(${id}, 'new', false, '', '')" class="min-h-[38px] p-1.5 rounded-lg bg-amber-50 border border-amber-200 flex flex-col items-center justify-center cursor-pointer"><span class="text-amber-700 font-semibold">নিউ বাকি</span><strong class="text-amber-900 font-black text-xs">${tp.toLocaleString()}</strong></button></div></div>`;
            }).join('') + `<div class="p-3 bg-slate-100/90 flex items-center justify-between gap-2"><div class="text-xs font-black text-slate-800">সর্বমোট (Total)</div><div class="flex items-center gap-1.5"><button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', false, '', '')" class="min-h-[34px] px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[11px] font-black cursor-pointer">মোট: ${totActiveConf.toLocaleString()}</button><button type="button" onclick="filterByEmployeeAndStatus(0, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="min-h-[34px] px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-black cursor-pointer">সব অর্ডার</button></div></div>`;
        }
        sortEmpDeskTable(currentSortKey, null, false);
    }

    const escapeHtml = (str) => String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    Object.assign(window, { switchEmpBreakdownRange, toggleEmpCustomDate, toggleDeskCustomDate, applyEmpCustomDate, applyDeskCustomDate, fetchEmpBreakdown, sortEmpDeskTable });
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', initBreakdownState) : initBreakdownState();
    document.addEventListener('turbo:load', initBreakdownState);
})(window, document);
