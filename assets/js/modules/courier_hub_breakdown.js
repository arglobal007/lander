/**
 * Courier Hub Multi-Dimension Breakdown & Segment Radar
 * Provides live instant filtering by Employee, Source/Channel, Product, and Branch/Store.
 * Strictly Rule 3 Compliant (< 250 lines).
 * 
 * @package Khajurabazar
 * @version 1.0.0
 */

const CourierHubBreakdown = (() => {
    'use strict';

    let activeFilter = { type: null, value: null };
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');

    function computeMetrics(parcels) {
        const empMap = {}, chanMap = {}, prodMap = {}, branchMap = {};

        parcels.forEach((p) => {
            // 1. Employee
            const emp = (p.assigned_employee_name || 'আনঅ্যাসাইনড').trim();
            if (!empMap[emp]) empMap[emp] = { name: emp, count: 0, cod: 0 };
            empMap[emp].count++;
            empMap[emp].cod += Number(p.total_amount || 0);

            // 2. Channel
            const chan = (p.channel_title || 'ডাইরেক্ট স্টোর').trim();
            if (!chanMap[chan]) chanMap[chan] = { name: chan, count: 0, cod: 0 };
            chanMap[chan].count++;
            chanMap[chan].cod += Number(p.total_amount || 0);

            // 3. Products
            const summary = p.items_summary || '';
            const items = summary.split(',').map(s => s.trim()).filter(Boolean);
            if (items.length) {
                items.forEach((it) => {
                    const cleanProd = it.replace(/\s*x\d+$/i, '').trim();
                    if (!prodMap[cleanProd]) prodMap[cleanProd] = { name: cleanProd, count: 0 };
                    prodMap[cleanProd].count++;
                });
            } else {
                if (!prodMap['অন্যান্য পণ্য']) prodMap['অন্যান্য পণ্য'] = { name: 'অন্যান্য পণ্য', count: 0 };
                prodMap['অন্যান্য পণ্য'].count++;
            }

            // 4. Branch / Store
            const br = (p.branch_name || 'পাই স্টোর').trim();
            if (!branchMap[br]) branchMap[br] = { name: br, count: 0, cod: 0 };
            branchMap[br].count++;
            branchMap[br].cod += Number(p.total_amount || 0);
        });

        return {
            employees: Object.values(empMap).sort((a, b) => b.count - a.count),
            channels: Object.values(chanMap).sort((a, b) => b.count - a.count),
            products: Object.values(prodMap).sort((a, b) => b.count - a.count),
            branches: Object.values(branchMap).sort((a, b) => b.count - a.count)
        };
    }

    function render(containerId, parcels, onFilterChange) {
        const container = document.getElementById(containerId);
        if (!container) return;

        if (!parcels || !parcels.length) {
            container.innerHTML = '';
            return;
        }

        const m = computeMetrics(parcels);
        const isFiltered = Boolean(activeFilter.type && activeFilter.value);

        let html = `
        <div class="bg-slate-50/90 border border-slate-200 rounded-xl p-3.5 space-y-2.5 text-xs">
            <div class="flex items-center justify-between pb-1.5 border-b border-slate-200/60">
                <div class="flex items-center gap-2">
                    <span class="font-black text-slate-800 uppercase tracking-tight flex items-center gap-1.5">
                        <i class="fa-solid fa-chart-pie text-orange-600"></i> মাল্টি-ডাইমেনশন অর্ডার ব্রেকডাউন ও ফিল্টার
                    </span>
                    <span class="text-[11px] font-bold text-slate-500">(ক্লিক করলেই মুহূর্তেই ফিল্টার হবে)</span>
                </div>
                ${isFiltered ? `
                <button type="button" onclick="CourierHubBreakdown.clearFilter()" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 font-extrabold text-[11px] border border-rose-200 transition flex items-center gap-1">
                    <i class="fa-solid fa-xmark"></i> ফিল্টার মুছুন (সব দেখুন)
                </button>` : ''}
            </div>

            <!-- Row 1: Employees -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-extrabold text-indigo-900 text-[11px] min-w-[95px] flex items-center gap-1">
                    <i class="fa-solid fa-user-tie text-indigo-600"></i> এমপ্লয়ি হিসাব:
                </span>
                <button type="button" onclick="CourierHubBreakdown.clearFilter()" class="px-2 py-0.5 rounded-lg text-[11px] font-bold transition ${!activeFilter.type ? 'bg-indigo-700 text-white shadow-2xs' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100'}">
                    সকল (${parcels.length})
                </button>
                ${m.employees.map(e => {
                    const isAct = (activeFilter.type === 'employee' && activeFilter.value === e.name);
                    return `
                    <button type="button" onclick="CourierHubBreakdown.applyFilter('employee', '${esc(e.name)}')" class="px-2 py-0.5 rounded-lg text-[11px] font-bold transition ${isAct ? 'bg-indigo-600 text-white shadow-2xs ring-2 ring-indigo-400' : 'bg-white text-slate-700 border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50'}">
                        ${esc(e.name)}: <span class="font-extrabold ${isAct ? 'text-white' : 'text-indigo-700'}">${e.count}</span>
                    </button>`;
                }).join('')}
            </div>

            <!-- Row 2: Channels / Sources -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-extrabold text-emerald-900 text-[11px] min-w-[95px] flex items-center gap-1">
                    <i class="fa-solid fa-bullhorn text-emerald-600"></i> সোর্স / চ্যানেল:
                </span>
                ${m.channels.map(c => {
                    const isAct = (activeFilter.type === 'channel' && activeFilter.value === c.name);
                    return `
                    <button type="button" onclick="CourierHubBreakdown.applyFilter('channel', '${esc(c.name)}')" class="px-2 py-0.5 rounded-lg text-[11px] font-bold transition ${isAct ? 'bg-emerald-600 text-white shadow-2xs ring-2 ring-emerald-400' : 'bg-white text-slate-700 border border-slate-200 hover:border-emerald-300 hover:bg-emerald-50/50'}">
                        ${esc(c.name)}: <span class="font-extrabold ${isAct ? 'text-white' : 'text-emerald-700'}">${c.count}</span>
                    </button>`;
                }).join('')}
            </div>

            <!-- Row 3: Branches / Stores -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-extrabold text-amber-900 text-[11px] min-w-[95px] flex items-center gap-1">
                    <i class="fa-solid fa-warehouse text-amber-600"></i> ওয়্যারহাউস/স্টোর:
                </span>
                ${m.branches.map(b => {
                    const isAct = (activeFilter.type === 'branch' && activeFilter.value === b.name);
                    return `
                    <button type="button" onclick="CourierHubBreakdown.applyFilter('branch', '${esc(b.name)}')" class="px-2 py-0.5 rounded-lg text-[11px] font-bold transition ${isAct ? 'bg-amber-600 text-white shadow-2xs ring-2 ring-amber-400' : 'bg-white text-slate-700 border border-slate-200 hover:border-amber-300 hover:bg-amber-50/50'}">
                        ${esc(b.name)}: <span class="font-extrabold ${isAct ? 'text-white' : 'text-amber-700'}">${b.count}</span>
                    </button>`;
                }).join('')}
            </div>

            <!-- Row 4: Products Top Radar -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-extrabold text-orange-900 text-[11px] min-w-[95px] flex items-center gap-1">
                    <i class="fa-solid fa-boxes-stacked text-orange-600"></i> প্রোডাক্ট প্রকার:
                </span>
                ${m.products.slice(0, 7).map(pr => {
                    const isAct = (activeFilter.type === 'product' && activeFilter.value === pr.name);
                    return `
                    <button type="button" onclick="CourierHubBreakdown.applyFilter('product', '${esc(pr.name)}')" class="px-2 py-0.5 rounded-lg text-[11px] font-bold transition ${isAct ? 'bg-orange-600 text-white shadow-2xs ring-2 ring-orange-400' : 'bg-white text-slate-700 border border-slate-200 hover:border-orange-300 hover:bg-orange-50/50'}">
                        ${esc(pr.name)}: <span class="font-extrabold ${isAct ? 'text-white' : 'text-orange-700'}">${pr.count}</span>
                    </button>`;
                }).join('')}
            </div>
        </div>`;

        container.innerHTML = html;
        window._onHubBreakdownFilter = onFilterChange;
    }

    function applyFilter(type, value) {
        if (activeFilter.type === type && activeFilter.value === value) {
            clearFilter();
            return;
        }
        activeFilter = { type, value };
        if (typeof window._onHubBreakdownFilter === 'function') {
            window._onHubBreakdownFilter(activeFilter);
        }
    }

    function clearFilter() {
        activeFilter = { type: null, value: null };
        if (typeof window._onHubBreakdownFilter === 'function') {
            window._onHubBreakdownFilter(activeFilter);
        }
    }

    function filterParcels(parcels) {
        if (!activeFilter.type || !activeFilter.value) return parcels;

        return parcels.filter((p) => {
            if (activeFilter.type === 'employee') {
                return (p.assigned_employee_name || 'আনঅ্যাসাইনড').trim() === activeFilter.value;
            }
            if (activeFilter.type === 'channel') {
                return (p.channel_title || 'ডাইরেক্ট স্টোর').trim() === activeFilter.value;
            }
            if (activeFilter.type === 'branch') {
                return (p.branch_name || 'পাই স্টোর').trim() === activeFilter.value;
            }
            if (activeFilter.type === 'product') {
                return (p.items_summary || '').toLowerCase().includes(activeFilter.value.toLowerCase());
            }
            return true;
        });
    }

    return {
        render,
        applyFilter,
        clearFilter,
        filterParcels,
        getActiveFilter: () => activeFilter
    };
})();

if (typeof window !== 'undefined') {
    window.CourierHubBreakdown = CourierHubBreakdown;
}
