/**
 * Courier Hub Multi-Dimension Breakdown & Segment Radar v2.2
 * Provides live instant filtering & 1-click group dispatch (Push, Print & Risk Task Alerts)
 * by Employee (with 1st, 2nd, 3rd+ attempt breakdown), Channel, and Branch.
 * Strictly Rule 3 Compliant (< 300 lines).
 * 
 * @package Khajurabazar
 * @version 2.2.0
 */

const CourierHubBreakdown = (() => {
    'use strict';

    let activeFilter = { type: null, value: null };
    let activeView = 'employee';
    let parcelsCache = [];

    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');

    function matchGroup(p, type, name) {
        if (!name) return true;
        if (type === 'employee') return (p.assigned_employee_name || 'আনঅ্যাসাইনড').trim() === name;
        if (type === 'channel') return (p.channel_title || 'ডাইরেক্ট স্টোর').trim() === name;
        if (type === 'branch') return (p.branch_name || 'পাই স্টোর').trim() === name;
        if (type === 'product') return (p.items_summary || '').toLowerCase().includes(name.toLowerCase());
        return false;
    }

    function computeMetrics(parcels) {
        const empMap = {}, chanMap = {}, prodMap = {}, branchMap = {};

        parcels.forEach((p) => {
            const isBooked = Boolean(p.consignment_id && String(p.consignment_id).trim() !== '');
            const isPrinted = Boolean(p.label_printed_at);
            const amt = Number(p.total_amount || 0);
            const id = Number(p.id);
            const st = String(p.courier_status || p.status || '').toLowerCase();
            const isTransit = (st.includes('transit') || st.includes('sorting') || st.includes('last_mile') || st.includes('pickup'));
            const effAtt = p.effective_attempt !== undefined ? Number(p.effective_attempt) : ((isTransit || (!st.includes('deliver') && !st.includes('assign') && !p.rider_phone)) ? 0 : Math.max(1, Number(p.delivery_attempt || 1)));

            const record = (map, key, defaultName) => {
                const k = (key || defaultName).trim();
                if (!map[k]) map[k] = { name: k, count: 0, cod: 0, unbooked: 0, unprinted: 0, att1: 0, att2: 0, att3: 0, risky: [], ids: [], unbookedIds: [] };
                map[k].count++;
                map[k].cod += amt;
                map[k].ids.push(id);
                if (!isBooked) { map[k].unbooked++; map[k].unbookedIds.push(id); }
                if (!isPrinted || !isBooked) { map[k].unprinted++; }
                if (effAtt === 1) map[k].att1++;
                else if (effAtt === 2) { map[k].att2++; map[k].risky.push(p); }
                else if (effAtt >= 3) { map[k].att3++; map[k].risky.push(p); }
            };

            record(empMap, p.assigned_employee_name, 'আনঅ্যাসাইনড');
            record(chanMap, p.channel_title, 'ডাইরেক্ট স্টোর');
            record(branchMap, p.branch_name, 'পাই স্টোর');

            const items = (p.items_summary || '').split(/,(?![^(]*\))/).map(s => s.trim()).filter(Boolean);
            (items.length ? items : ['অন্যান্য পণ্য']).forEach(it => {
                const clean = it.replace(/\s*x\d+$/i, '').trim();
                if (!prodMap[clean]) prodMap[clean] = { name: clean, count: 0 };
                prodMap[clean].count++;
            });
        });

        const sortDesc = (map) => Object.values(map).sort((a, b) => b.count - a.count);
        return {
            employees: sortDesc(empMap),
            channels: sortDesc(chanMap),
            branches: sortDesc(branchMap),
            products: sortDesc(prodMap)
        };
    }

    function renderCard(item, type) {
        const isAct = (activeFilter.type === type && activeFilter.value === item.name);
        const icon = type === 'employee' ? 'fa-user-tie text-indigo-600' : (type === 'channel' ? 'fa-bullhorn text-emerald-600' : 'fa-warehouse text-amber-600');
        const iconBg = type === 'employee' ? 'bg-indigo-50 border-indigo-200' : (type === 'channel' ? 'bg-emerald-50 border-emerald-200' : 'bg-amber-50 border-amber-200');

        return `
        <div class="rounded-2xl border ${isAct ? 'border-orange-500 bg-orange-50/40 shadow-md ring-2 ring-orange-400' : 'border-slate-200 bg-white hover:border-slate-300 hover:shadow-xs'} p-3.5 transition flex flex-col justify-between space-y-2">
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-2 cursor-pointer min-w-0" onclick="CourierHubBreakdown.applyFilter('${type}', '${esc(item.name)}')">
                    <div class="w-8 h-8 rounded-xl ${iconBg} border flex items-center justify-center font-bold text-xs shrink-0">
                        <i class="fa-solid ${icon}"></i>
                    </div>
                    <div class="min-w-0">
                        <h4 class="font-black text-slate-800 text-xs truncate hover:text-orange-600 transition" title="${esc(item.name)}">${esc(item.name)}</h4>
                        <span class="text-[9.5px] font-bold text-slate-500">COD: ৳${fmt(item.cod)}</span>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded-xl text-[10px] font-black ${isAct ? 'bg-orange-600 text-white shadow-xs' : 'bg-indigo-600 text-white shadow-2xs'} shrink-0">
                    ${item.count}টি
                </span>
            </div>

            ${type === 'employee' && (item.att1 > 0 || item.att2 > 0 || item.att3 > 0) ? `
            <div class="grid grid-cols-3 gap-1 text-[9px] font-bold text-center">
                <div class="px-1 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200" title="১ম ডেলিভারি চেষ্টা">১ম: ${item.att1}</div>
                <div class="px-1 py-0.5 rounded ${item.att2 > 0 ? 'bg-amber-100 text-amber-900 font-black border border-amber-300' : 'bg-slate-50 text-slate-400'}" title="২য় চেষ্টা (জরুরি)">২য়: ${item.att2}</div>
                <div class="px-1 py-0.5 rounded ${item.att3 > 0 ? 'bg-rose-500 text-white font-black animate-pulse' : 'bg-slate-50 text-slate-400'}" title="৩য়+ চেষ্টা (ঝুঁকি)">৩য়+: ${item.att3}</div>
            </div>` : ''}

            <div class="grid grid-cols-2 gap-1 text-[9.5px] font-bold">
                <div class="px-1.5 py-0.5 rounded ${item.unbooked > 0 ? 'bg-amber-50 text-amber-900 border border-amber-200' : 'bg-slate-50 text-slate-400'} flex items-center justify-between">
                    <span>🚚 আনবুকড:</span>
                    <span class="font-black ${item.unbooked > 0 ? 'text-amber-700 font-extrabold' : ''}">${item.unbooked}</span>
                </div>
                <div class="px-1.5 py-0.5 rounded ${item.unprinted > 0 ? 'bg-blue-50 text-blue-900 border border-blue-200' : 'bg-slate-50 text-slate-400'} flex items-center justify-between">
                    <span>🖨️ প্রিন্ট বাকি:</span>
                    <span class="font-black ${item.unprinted > 0 ? 'text-blue-700 font-extrabold' : ''}">${item.unprinted}</span>
                </div>
            </div>

            <div class="flex items-center gap-1 pt-1.5 border-t border-slate-100 flex-nowrap">
                <button type="button" onclick="CourierHubBreakdown.applyFilter('${type}', '${esc(item.name)}')" class="flex-1 min-w-0 py-1 px-1 rounded-lg text-[9.5px] font-black whitespace-nowrap transition flex items-center justify-center gap-1 ${isAct ? 'bg-orange-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}">
                    <i class="fa-solid ${isAct ? 'fa-check' : 'fa-filter'}"></i> ${isAct ? 'ফিল্টারড' : 'দেখুন'}
                </button>
                ${item.risky && item.risky.length > 0 ? `
                <button type="button" onclick="CourierHubBreakdown.notifyRiskyGroup('${esc(item.name)}')" class="py-1 px-1.5 rounded-lg text-[9.5px] font-black whitespace-nowrap bg-rose-600 hover:bg-rose-700 text-white transition flex items-center gap-0.5 shadow-2xs active:scale-95 animate-pulse shrink-0" title="${esc(item.name)}-কে ${item.risky.length}টি ঝুঁকিপূর্ণ পার্সেল টাস্ক পাঠান">
                    <i class="fa-solid fa-bell"></i> টাস্ক (${item.risky.length})
                </button>` : ''}
                ${item.unbooked > 0 ? `
                <button type="button" onclick="CourierHubBreakdown.pushAutoRouteGroup('${type}', '${esc(item.name)}')" class="py-1 px-1.5 rounded-lg text-[9.5px] font-black whitespace-nowrap bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center gap-0.5 shadow-2xs active:scale-95 shrink-0">
                    <i class="fa-solid fa-bolt-lightning text-amber-300"></i> বুক (${item.unbooked})
                </button>` : ''}
                <button type="button" onclick="CourierHubBreakdown.printGroup('${type}', '${esc(item.name)}')" class="py-1 px-1.5 rounded-lg text-[9.5px] font-black bg-indigo-600 hover:bg-indigo-700 text-white transition shrink-0" title="স্টিকার"><i class="fa-solid fa-print"></i></button>
            </div>
        </div>`;
    }

    function renderCompact(m, total) {
        return `
        <div class="space-y-2 pt-1">
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-extrabold text-indigo-900 text-[11px] min-w-[90px]"><i class="fa-solid fa-user-tie text-indigo-600"></i> এমপ্লয়ি:</span>
                <button type="button" onclick="CourierHubBreakdown.clearFilter()" class="px-2 py-0.5 rounded-lg text-[11px] font-bold ${!activeFilter.type ? 'bg-indigo-700 text-white' : 'bg-white text-slate-700 border border-slate-200'}">সকল (${total})</button>
                ${m.employees.map(e => `<button type="button" onclick="CourierHubBreakdown.applyFilter('employee', '${esc(e.name)}')" class="px-2 py-0.5 rounded-lg text-[11px] font-bold ${activeFilter.type === 'employee' && activeFilter.value === e.name ? 'bg-indigo-600 text-white' : 'bg-white text-slate-700 border border-slate-200'}">${esc(e.name)}: <span class="font-extrabold">${e.count}</span></button>`).join('')}
            </div>
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-extrabold text-emerald-900 text-[11px] min-w-[90px]"><i class="fa-solid fa-bullhorn text-emerald-600"></i> চ্যানেল:</span>
                ${m.channels.map(c => `<button type="button" onclick="CourierHubBreakdown.applyFilter('channel', '${esc(c.name)}')" class="px-2 py-0.5 rounded-lg text-[11px] font-bold ${activeFilter.type === 'channel' && activeFilter.value === c.name ? 'bg-emerald-600 text-white' : 'bg-white text-slate-700 border border-slate-200'}">${esc(c.name)}: <span class="font-extrabold">${c.count}</span></button>`).join('')}
            </div>
        </div>`;
    }

    function render(containerId, parcels, onFilterChange) {
        parcelsCache = parcels || [];
        const container = document.getElementById(containerId);
        if (!container) return;
        if (!parcelsCache.length) { container.innerHTML = ''; return; }

        const m = computeMetrics(parcelsCache);
        const isFiltered = Boolean(activeFilter.type && activeFilter.value);
        window._onHubBreakdownFilter = onFilterChange;

        let activeItems = [];
        let activeType = activeView;
        if (activeView === 'employee') activeItems = m.employees;
        else if (activeView === 'channel') activeItems = m.channels;
        else if (activeView === 'branch') activeItems = m.branches;

        let html = `
        <div class="bg-gradient-to-b from-slate-50 to-orange-50/20 border border-slate-200 rounded-2xl p-4 space-y-3 text-xs shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 pb-2.5 border-b border-slate-200/80">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-xl bg-orange-600 text-white flex items-center justify-center font-bold text-xs shadow-xs shrink-0"><i class="fa-solid fa-layer-group"></i></div>
                    <div>
                        <h3 class="font-black text-slate-800 uppercase tracking-tight text-xs flex items-center gap-1.5">ডিসপ্যাচ ওরিজিন ও পার্সেল কন্ট্রোল ড্যাশবোর্ড</h3>
                        <p class="text-[10px] font-bold text-slate-500">কার কয়টা পার্সেল, ডেলিভারি চেষ্টা ম্যাট্রিক্স এবং ১-ক্লিক টাস্ক নোটিফিকেশন</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" onclick="CourierHubBreakdown.switchView('employee')" class="px-2.5 py-1 rounded-xl text-[11px] font-black transition flex items-center gap-1 ${activeView === 'employee' ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'}">
                        <i class="fa-solid fa-user-tie"></i> এমপ্লয়ি (${m.employees.length})
                    </button>
                    <button type="button" onclick="CourierHubBreakdown.switchView('channel')" class="px-2.5 py-1 rounded-xl text-[11px] font-black transition flex items-center gap-1 ${activeView === 'channel' ? 'bg-emerald-600 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'}">
                        <i class="fa-solid fa-bullhorn"></i> ল্যান্ডিং পেজ (${m.channels.length})
                    </button>
                    <button type="button" onclick="CourierHubBreakdown.switchView('branch')" class="px-2.5 py-1 rounded-xl text-[11px] font-black transition flex items-center gap-1 ${activeView === 'branch' ? 'bg-amber-600 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'}">
                        <i class="fa-solid fa-warehouse"></i> ওয়্যারহাউজ (${m.branches.length})
                    </button>
                    <button type="button" onclick="CourierHubBreakdown.switchView('compact')" class="px-2.5 py-1 rounded-xl text-[11px] font-black transition flex items-center gap-1 ${activeView === 'compact' ? 'bg-slate-800 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'}">
                        <i class="fa-solid fa-tags"></i> কমপ্যাক্ট
                    </button>
                </div>
            </div>`;

        if (isFiltered) {
            html += `
            <div class="flex items-center justify-between p-2.5 rounded-xl bg-orange-100/70 border border-orange-300 text-xs font-bold text-orange-950">
                <span class="flex items-center gap-1.5"><i class="fa-solid fa-filter text-orange-600"></i> ফিল্টারড: <strong>${esc(activeFilter.value)}</strong>-এর অর্ডার প্রদর্শিত হচ্ছে</span>
                <button type="button" onclick="CourierHubBreakdown.clearFilter()" class="px-2.5 py-1 rounded-lg bg-white text-rose-700 hover:bg-rose-50 font-black text-[11px] border border-rose-200 shadow-2xs transition"><i class="fa-solid fa-xmark"></i> ফিল্টার মুছুন</button>
            </div>`;
        }

        if (activeView === 'compact') {
            html += renderCompact(m, parcelsCache.length);
        } else {
            html += `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">${activeItems.map(it => renderCard(it, activeType)).join('')}</div>`;
        }

        html += `
        <div class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-slate-200/70">
            <span class="font-extrabold text-orange-900 text-[11px] flex items-center gap-1 mr-1"><i class="fa-solid fa-boxes-stacked text-orange-600"></i> প্রোডাক্ট প্রকার:</span>
            ${m.products.slice(0, 6).map(pr => {
                const isAct = (activeFilter.type === 'product' && activeFilter.value === pr.name);
                return `<button type="button" onclick="CourierHubBreakdown.applyFilter('product', '${esc(pr.name)}')" class="px-2 py-0.5 rounded-lg text-[11px] font-bold transition ${isAct ? 'bg-orange-600 text-white shadow-2xs' : 'bg-white text-slate-700 border border-slate-200'}">${esc(pr.name)}: <span class="font-extrabold ${isAct ? 'text-white' : 'text-orange-700'}">${pr.count}</span></button>`;
            }).join('')}
        </div>
        </div>`;

        container.innerHTML = html;
    }

    function switchView(view) { activeView = view; render('hub-breakdown-container', parcelsCache, window._onHubBreakdownFilter); }
    function setDirectFilter(type, value) { activeFilter = { type, value }; render('hub-breakdown-container', parcelsCache, window._onHubBreakdownFilter); }
    function applyFilter(type, value) {
        if (activeFilter.type === type && activeFilter.value === value) return clearFilter();
        activeFilter = { type, value };
        window.CourierHubQuickFilters?.syncFromBreakdown(type, value);
        window._onHubBreakdownFilter?.(activeFilter);
    }
    function clearFilter() {
        activeFilter = { type: null, value: null };
        window.CourierHubQuickFilters?.resetDropdowns();
        window._onHubBreakdownFilter?.(activeFilter);
    }
    function filterParcels(parcels) {
        if (window.CourierHubQuickFilters) return window.CourierHubQuickFilters.filter(parcels);
        return (!activeFilter.type || !activeFilter.value) ? parcels : parcels.filter((p) => matchGroup(p, activeFilter.type, activeFilter.value));
    }
    function notifyRiskyGroup(name) {
        const groupParcels = parcelsCache.filter(p => matchGroup(p, 'employee', name));
        const risky = groupParcels.filter(p => {
            const st = String(p.courier_status || p.status || '').toLowerCase();
            const att = Number(p.effective_attempt || p.delivery_attempt || 0);
            return att >= 2 || (st.includes('fail') && att >= 1);
        });
        if (!risky.length) return alert(`${name}-এর কোনো ২য় বা ৩য় ডেলিভারি চেষ্টার ঝুঁকিপূর্ণ পার্সেল নেই!`);
        const p0 = risky[0];
        const lines = risky.map((p, i) => `${i+1}. অর্ডার ${p.order_number}: ${p.customer_name} (${p.customer_phone}) - চেষ্টা #${p.effective_attempt || p.delivery_attempt || 2} - ৳${fmt(p.total_amount)}`).join('\n');
        const alertNote = `[🚨 ${risky.length}টি ঝুঁকিপূর্ণ পার্সেল টাস্ক]\n` + lines;
        const targetNotifier = (window.OrdersHub && window.OrdersHub.notifyEmployeeIssue) ? window.OrdersHub.notifyEmployeeIssue : (window.CourierHub && window.CourierHub.notifyEmployeeIssue ? window.CourierHub.notifyEmployeeIssue : null);
        if (targetNotifier) {
            targetNotifier({ ...p0, assigned_employees: name, assigned_employee_name: name, notes: alertNote });
        } else {
            navigator.clipboard?.writeText(alertNote);
            alert(`ঝুঁকিপূর্ণ পার্সেল তালিকা কপি হয়েছে:\n\n${alertNote}`);
        }
    }

    function pushGroup(type, name, provider = 'steadfast') {
        const groupParcels = parcelsCache.filter(p => matchGroup(p, type, name));
        const unbookedIds = groupParcels.filter(p => !p.consignment_id || String(p.consignment_id).trim() === '').map(p => Number(p.id));
        if (!unbookedIds.length) return alert(`${name}-এর বুকিং বাকি কোনো পার্সেল নেই!`);
        if (confirm(`আপনি কি "${name}"-এর ${unbookedIds.length}টি প্রস্তুত পার্সেল ${provider === 'pathao' ? 'Pathao' : 'Steadfast'} কুরিয়ারে বুকিং দিতে চান?`)) {
            window.CourierHub?.pushSpecificOrders(unbookedIds, provider);
        }
    }

    function pushAutoRouteGroup(type, name) {
        const groupParcels = parcelsCache.filter(p => matchGroup(p, type, name));
        const unbookedIds = groupParcels.filter(p => !p.consignment_id || String(p.consignment_id).trim() === '').map(p => Number(p.id));
        if (!unbookedIds.length) return alert(`${name}-এর বুকিং বাকি কোনো পার্সেল নেই!`);
        window.CourierHub?.pushSmartAutoRoute(unbookedIds, name);
    }

    function printGroup(type, name, layout = '12') {
        const groupParcels = parcelsCache.filter(p => matchGroup(p, type, name));
        if (!groupParcels.length) return alert(`${name}-এর কোনো পার্সেল পাওয়া যায়নি!`);
        window.CourierHubHelpers?.printLabels(groupParcels, layout);
        setTimeout(() => window.CourierHub?.reload(true), 1500);
    }

    function manifestGroup(type, name) {
        const groupParcels = parcelsCache.filter(p => matchGroup(p, type, name));
        if (!groupParcels.length) return alert(`${name}-এর কোনো পার্সেল পাওয়া যায়নি!`);
        const ids = groupParcels.map(p => Number(p.id)).filter(Boolean).join(',');
        window.open(`print_manifest.php?ids=${ids}`, '_blank');
    }

    return {
        render, switchView, applyFilter, clearFilter, setDirectFilter,
        filterParcels, notifyRiskyGroup, pushGroup, pushAutoRouteGroup, printGroup, manifestGroup,
        getActiveFilter: () => activeFilter, getActiveView: () => activeView
    };
})();

if (typeof window !== 'undefined') {
    window.CourierHubBreakdown = CourierHubBreakdown;
}
