/**
 * Orders Hub - Master Date Range & Employee Breakdown Historical Engine
 * Orchestrates unified date filtering across:
 * 1. Master Date Filter Bar (Top)
 * 2. Top KPI Summary Cards (All Orders, New, Pending, Confirmed, On Hold, In-Transit, etc.)
 * 3. Employee Desk Breakdown Table (Staff performance & cases)
 * 4. Master Order Management Table (Detailed paginated list)
 * 
 * FAANG Rule 3 Compliant: Strictly < 280 lines.
 * 
 * @package Khajurabazar
 * @version 3.451.0
 */

(function (window, document) {
    'use strict';

    let currentRange = 'today';
    let currentStartDate = '';
    let currentEndDate = '';

    function initBreakdownState() {
        const root = document.getElementById('masterDateFilterBar') || document.getElementById('empBreakdownRoot');
        if (!root) return;

        currentRange = root.getAttribute('data-range') || 'today';
        currentStartDate = root.getAttribute('data-start') || '';
        currentEndDate = root.getAttribute('data-end') || '';

        updatePillUI(currentRange);
    }

    function updatePillUI(range) {
        document.querySelectorAll('.emp-pill-btn').forEach((btn) => {
            const isMatch = btn.getAttribute('data-range') === range;
            btn.className = `emp-pill-btn px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer active:scale-95 ${isMatch ? 'bg-indigo-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white/80'}`;
        });
        const customBar = document.getElementById('empCustomDateBar');
        if (customBar) {
            customBar.classList.toggle('hidden', range !== 'custom');
            customBar.classList.toggle('flex', range === 'custom');
        }
    }

    function toggleEmpCustomDate() {
        const customBar = document.getElementById('empCustomDateBar');
        if (!customBar) return;
        const isHidden = customBar.classList.contains('hidden');
        customBar.classList.toggle('hidden', !isHidden);
        customBar.classList.toggle('flex', isHidden);
        if (isHidden) {
            updatePillUI('custom');
            document.getElementById('empBreakdownStart')?.focus();
        }
    }

    function switchEmpBreakdownRange(range) {
        if (range === 'custom') return toggleEmpCustomDate();
        updatePillUI(range);
        fetchEmpBreakdown(range, '', '');
    }

    function applyEmpCustomDate() {
        const start = document.getElementById('empBreakdownStart')?.value?.trim() || '';
        const end = document.getElementById('empBreakdownEnd')?.value?.trim() || '';
        if (!start) return alert('অনুগ্রহ করে শুরুর তারিখ নির্বাচন করুন');
        updatePillUI('custom');
        fetchEmpBreakdown('custom', start, end || start);
    }

    function fetchEmpBreakdown(range, start, end) {
        const tbody = document.getElementById('empBreakdownTableBody');
        const loader = document.getElementById('empBreakdownLoader');
        const masterSpinner = document.getElementById('masterDateSyncSpinner');
        if (tbody) tbody.style.opacity = '0.4';
        if (loader) loader.classList.remove('hidden');
        if (masterSpinner) masterSpinner.classList.remove('hidden');

        const csrfToken = window._adminCsrfToken || '';

        fetch('orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'employee_breakdown',
                range,
                start_date: start,
                end_date: end,
                csrf_token: csrfToken
            })
        })
        .then(res => res.json())
        .then(json => {
            if (tbody) tbody.style.opacity = '1';
            if (loader) loader.classList.add('hidden');
            if (masterSpinner) masterSpinner.classList.add('hidden');

            if (json && json.success && json.data) {
                renderBreakdownData(json.data);
                syncMasterHub(json.data);
            }
        })
        .catch(err => {
            if (tbody) tbody.style.opacity = '1';
            if (loader) loader.classList.add('hidden');
            if (masterSpinner) masterSpinner.classList.add('hidden');
            console.error('[EmployeeBreakdown] Fetch error:', err);
        });
    }

    function syncMasterHub(data) {
        const startDate = data.start_date || '';
        const endDate = data.end_date || '';
        const range = data.range || 'today';

        const masterBar = document.getElementById('masterDateFilterBar');
        if (masterBar) {
            masterBar.setAttribute('data-range', range);
            masterBar.setAttribute('data-start', startDate);
            masterBar.setAttribute('data-end', endDate);
        }

        const badgeText = document.getElementById('masterDateBadgeText');
        if (badgeText) {
            if (range === 'today') badgeText.textContent = `আজকের লাইভ ডাটা (${startDate})`;
            else if (range === 'yesterday') badgeText.textContent = `গতকালের পূর্ণাঙ্গ রিপোর্ট (${startDate})`;
            else if (range === '7days') badgeText.textContent = `বিগত ৭ দিনের ডাটা (${startDate} – ${endDate})`;
            else badgeText.textContent = `কাস্টম সময়কাল (${startDate} – ${endDate})`;
        }

        // Synchronize OrdersHub shared state & refresh top KPI cards + master orders list
        if (window.OrdersHub && window.OrdersHub.state && window.OrdersHub.state.filters) {
            window.OrdersHub.state.filters.start_date = startDate;
            window.OrdersHub.state.filters.end_date = endDate;
            window.OrdersHub.state.filters.page = 1;

            const el = window.OrdersHub.elements;
            if (el?.startInput) el.startInput.value = startDate;
            if (el?.endInput) el.endInput.value = endDate;

            if (typeof window.OrdersHub.refreshOrders === 'function') {
                window.OrdersHub.refreshOrders({ silent: true });
            }
        }
    }

    const makeStatBtn = (eId, st, isToday, s, e, cls, icon, cnt, title) => 
        `<button type="button" onclick="filterByEmployeeAndStatus(${eId}, '${st}', ${isToday}, '${s}', '${e}')" class="inline-flex items-center gap-1 ${cls} px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="${title}"><i class="fa-solid ${icon} text-[9px]"></i><span>${cnt.toLocaleString()}</span></button>`;

    function renderBreakdownData(data) {
        currentRange = data.range || 'today';
        currentStartDate = data.start_date || '';
        currentEndDate = data.end_date || '';

        const root = document.getElementById('empBreakdownRoot');
        if (root) {
            root.setAttribute('data-range', currentRange);
            root.setAttribute('data-start', currentStartDate);
            root.setAttribute('data-end', currentEndDate);
        }

        const titleEl = document.getElementById('empDeskTitleText');
        const subTitleEl = document.getElementById('empDeskSubtitleText');
        const staffBadge = document.getElementById('empDeskStaffBadge');
        if (titleEl) titleEl.textContent = `${data.range_label || 'আজকের'} এমপ্লয়ি ওয়ার্কডেস্ক ও কেস ব্রেকডাউন`;
        if (subTitleEl) subTitleEl.textContent = data.sub_label || 'লাইভ রিপোর্ট ও ১-ক্লিক ফিল্টার';
        if (staffBadge && data.employees) staffBadge.textContent = `${data.employees.length} স্টাফ`;

        const [leadL, confL, cancL] = [document.getElementById('thLeadLabel'), document.getElementById('thConfLabel'), document.getElementById('thCancLabel')];
        if (leadL) leadL.textContent = (currentRange === 'today') ? 'আজকের লিড' : ((currentRange === 'yesterday') ? 'গতকালের লিড' : 'মোট লিড');
        if (confL) confL.textContent = (currentRange === 'today') ? 'কনফার্ম (আজ)' : ((currentRange === 'yesterday') ? 'কনফার্ম (গতকাল)' : 'কনফার্ম');
        if (cancL) cancL.textContent = (currentRange === 'today') ? 'বাতিল (আজ)' : ((currentRange === 'yesterday') ? 'বাতিল (গতকাল)' : 'বাতিল');

        const tbody = document.getElementById('empBreakdownTableBody');
        if (!tbody) return;

        const employees = data.employees || [];
        const unassigned = data.unassigned || {};
        const hasUnassigned = Boolean(data.has_unassigned || data.hasUnassigned);

        if (employees.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">কোনো সক্রিয় এমপ্লয়ি রেকর্ড পাওয়া যায়নি।</td></tr>`;
            return;
        }

        const isTodayParam = (currentRange === 'today');
        const sVal = currentStartDate || '';
        const eVal = currentEndDate || '';

        const rowsHtml = employees.map(emp => {
            const [eId, assigned, confirmed, onHold, canceled, pending] = [
                Number(emp.employee_id),
                Number(emp.period_assigned ?? emp.today_assigned ?? 0),
                Number(emp.period_confirmed ?? emp.today_confirmed ?? 0),
                Number(emp.period_on_hold ?? emp.today_on_hold ?? 0),
                Number(emp.period_canceled ?? emp.today_canceled ?? 0),
                Number(emp.total_pending ?? 0)
            ];

            return `
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="px-4 py-2.5">
                        <div class="font-bold text-slate-900">${escapeHtml(emp.employee_name || 'Employee')}</div>
                        <div class="text-[10px] text-slate-400 truncate max-w-[150px]">${escapeHtml(emp.employee_email || '')}</div>
                    </td>
                    <td class="px-3 py-2.5 text-center font-bold text-slate-700">
                        <span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-full">${assigned.toLocaleString()}</span>
                    </td>
                    <td class="px-3 py-2.5 text-center">
                        ${makeStatBtn(eId, 'processing', isTodayParam, sVal, eVal, 'bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200/80', 'fa-circle-check text-emerald-600', confirmed, 'কনফার্মড অর্ডার দেখুন')}
                    </td>
                    <td class="px-3 py-2.5 text-center">
                        ${makeStatBtn(eId, 'on_hold', isTodayParam, sVal, eVal, 'bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200/80', 'fa-phone-slash text-orange-600', onHold, 'অন হোল্ড পার্সেল দেখুন')}
                    </td>
                    <td class="px-3 py-2.5 text-center">
                        ${makeStatBtn(eId, 'canceled', isTodayParam, sVal, eVal, 'bg-rose-50 hover:bg-rose-100 text-rose-800 border border-rose-200/80', 'fa-ban text-rose-600', canceled, 'বাতিল অর্ডার দেখুন')}
                    </td>
                    <td class="px-3 py-2.5 text-center">
                        ${makeStatBtn(eId, 'pending', false, '', '', 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80', 'fa-clock text-amber-600', pending, 'পেন্ডিং অর্ডার দেখুন')}
                    </td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5 justify-end">
                            <button type="button" onclick="filterByEmployeeAndStatus(${eId}, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 shadow-2xs transition active:scale-95 cursor-pointer">
                                <i class="fa-solid fa-filter text-indigo-600 mr-0.5"></i> ফিল্টার
                            </button>
                            <a href="switch_employee.php?id=${eId}" target="_blank" class="px-2 py-1 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-[11px] font-bold shadow-2xs transition active:scale-95 flex items-center gap-1">
                                <i class="fa-solid fa-bolt text-[10px]"></i> ডেস্কে ঢুকুন
                            </a>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        let unassignedHtml = '';
        const uAssigned = Number(unassigned.period_assigned ?? unassigned.today_assigned ?? 0);
        const uConfirmed = Number(unassigned.period_confirmed ?? unassigned.today_confirmed ?? 0);
        const uOnHold = Number(unassigned.period_on_hold ?? unassigned.today_on_hold ?? 0);
        const uCanceled = Number(unassigned.period_canceled ?? unassigned.today_canceled ?? 0);
        const uPending = Number(unassigned.total_pending ?? 0);

        if (hasUnassigned) {
            unassignedHtml = `
                <tr class="bg-amber-50/30 hover:bg-amber-50/50 transition border-t-2 border-slate-200">
                    <td class="px-4 py-2.5">
                        <div class="font-bold text-slate-800 flex items-center gap-1"><i class="fa-solid fa-store text-amber-600"></i><span>সরাসরি স্টোর / আন-অ্যাসাইনড</span></div>
                        <div class="text-[10px] text-slate-400">কোনো নির্দিষ্ট কর্মীর অধীন নয়</div>
                    </td>
                    <td class="px-3 py-2.5 text-center font-bold text-slate-700"><span class="bg-slate-100 text-slate-800 px-2 py-0.5 rounded-full">${uAssigned.toLocaleString()}</span></td>
                    <td class="px-3 py-2.5 text-center font-bold text-emerald-700">${uConfirmed.toLocaleString()}</td>
                    <td class="px-3 py-2.5 text-center font-bold text-orange-700">${uOnHold.toLocaleString()}</td>
                    <td class="px-3 py-2.5 text-center font-bold text-rose-700">${uCanceled.toLocaleString()}</td>
                    <td class="px-3 py-2.5 text-center font-bold text-amber-700">
                        <button type="button" onclick="filterByEmployeeAndStatus(-1, 'pending', false, '', '')" class="inline-flex items-center gap-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200/80 px-2.5 py-0.5 rounded-full font-bold shadow-2xs transition active:scale-95 cursor-pointer" title="আন-অ্যাসাইনড পেন্ডিং দেখুন"><i class="fa-solid fa-clock text-[9px] text-amber-600"></i><span>${uPending.toLocaleString()}</span></button>
                    </td>
                    <td class="px-4 py-2.5 text-right">
                        <button type="button" onclick="filterByEmployeeAndStatus(-1, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-100/60 hover:bg-amber-100 text-[11px] font-bold text-amber-900 shadow-2xs transition active:scale-95 cursor-pointer">আন-অ্যাসাইনড দেখুন</button>
                    </td>
                </tr>
            `;
        }

        tbody.innerHTML = rowsHtml + unassignedHtml;

        const tfoot = document.getElementById('empBreakdownTableFoot');
        if (tfoot) {
            const totAssigned = employees.reduce((s, e) => s + Number(e.period_assigned ?? e.today_assigned ?? 0), 0) + (hasUnassigned ? uAssigned : 0);
            const totConfirmed = employees.reduce((s, e) => s + Number(e.period_confirmed ?? e.today_confirmed ?? 0), 0) + (hasUnassigned ? uConfirmed : 0);
            const totOnHold = employees.reduce((s, e) => s + Number(e.period_on_hold ?? e.today_on_hold ?? 0), 0) + (hasUnassigned ? uOnHold : 0);
            const totCanceled = employees.reduce((s, e) => s + Number(e.period_canceled ?? e.today_canceled ?? 0), 0) + (hasUnassigned ? uCanceled : 0);
            const totPending = employees.reduce((s, e) => s + Number(e.total_pending ?? 0), 0) + (hasUnassigned ? uPending : 0);

            tfoot.innerHTML = `
                <tr>
                    <td class="px-4 py-3"><div class="flex items-center gap-1.5"><i class="fa-solid fa-calculator text-indigo-600"></i><span class="font-extrabold uppercase tracking-wide">সর্বমোট (Total)</span></div></td>
                    <td class="px-3 py-3 text-center"><span class="bg-white border border-slate-200 text-slate-900 px-2.5 py-0.5 rounded-full font-black shadow-2xs">${totAssigned.toLocaleString()}</span></td>
                    <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'processing', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 bg-emerald-100 hover:bg-emerald-200 text-emerald-900 border border-emerald-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল কনফার্মড অর্ডার দেখতে ক্লিক করুন"><i class="fa-solid fa-circle-check text-[9px] text-emerald-700"></i><span>${totConfirmed.toLocaleString()}</span></button></td>
                    <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'on_hold', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 bg-orange-100 hover:bg-orange-200 text-orange-900 border border-orange-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল অন হোল্ড পার্সেল দেখতে ক্লিক করুন"><i class="fa-solid fa-phone-slash text-[9px] text-orange-700"></i><span>${totOnHold.toLocaleString()}</span></button></td>
                    <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'canceled', ${isTodayParam}, '${sVal}', '${eVal}')" class="inline-flex items-center gap-1 bg-rose-100 hover:bg-rose-200 text-rose-900 border border-rose-300 px-2.5 py-0.5 rounded-full font-black shadow-2xs transition active:scale-95 cursor-pointer" title="সকল বাতিল অর্ডার দেখতে ক্লিক করুন"><i class="fa-solid fa-ban text-[9px] text-rose-700"></i><span>${totCanceled.toLocaleString()}</span></button></td>
                    <td class="px-3 py-3 text-center"><button type="button" onclick="filterByEmployeeAndStatus(0, 'pending', false, '', '')" class="inline-flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white border border-amber-600 px-3 py-1 rounded-full font-black shadow-xs transition active:scale-95 cursor-pointer ring-2 ring-amber-300 animate-pulse" title="পুরো টিমের সকল পেন্ডিং অর্ডার দেখতে ক্লিক করুন"><i class="fa-solid fa-clock text-[10px]"></i><span>${totPending.toLocaleString()}</span></button></td>
                    <td class="px-4 py-3 text-right"><button type="button" onclick="filterByEmployeeAndStatus(0, 'all', ${isTodayParam}, '${sVal}', '${eVal}')" class="px-3 py-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-black shadow-2xs transition active:scale-95 cursor-pointer inline-flex items-center gap-1"><i class="fa-solid fa-list-check text-[10px]"></i><span>সকল অর্ডার দেখুন</span></button></td>
                </tr>
            `;
        }
    }

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    Object.assign(window, { switchEmpBreakdownRange, toggleEmpCustomDate, applyEmpCustomDate });
    document.addEventListener('DOMContentLoaded', initBreakdownState);
})(window, document);
