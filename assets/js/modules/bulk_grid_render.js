/**
 * Bulk Grid Render Engine (Excel-Style High-Density Font Frame)
 * Features: Inline Product, District & Thana cascading, Traffic-light QC radar,
 * Product breakdown summary pills, and zero-latency cell inputs.
 * Strictly < 250 lines (FAANG Modular Rule 3).
 * @version 2.0.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define(['./bd_geo_intelligence'], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory(require('./bd_geo_intelligence'));
    } else {
        root.BulkGridRender = factory(root.BDGeoIntelligence);
    }
}(typeof self !== 'undefined' ? self : this, function (Geo) {
    'use strict';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getStatusBadge(r) {
        const globalBadgeRenderer = (typeof window !== 'undefined' && window.BulkGridBadgeRenderer)
            ? window.BulkGridBadgeRenderer
            : null;
        if (globalBadgeRenderer && typeof globalBadgeRenderer.renderStatusBadge === 'function') {
            return globalBadgeRenderer.renderStatusBadge(r);
        }
        return (r.in_batch_dup
            ? '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-300">ব্যাচ ডুপ্লিকেট</span>'
            : '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800">রেডি</span>');
    }

    return {
        escapeHtml: escapeHtml,
        renderStatusBadge: (r) => getStatusBadge(r),
        updateRowStatus: (idx, r) => {
            const globalBadgeRenderer = (typeof window !== 'undefined' && window.BulkGridBadgeRenderer)
                ? window.BulkGridBadgeRenderer
                : null;
            if (globalBadgeRenderer && typeof globalBadgeRenderer.updateRowStatus === 'function') {
                globalBadgeRenderer.updateRowStatus(idx, r);
            }
        },
        render: function (container, rows, filterMode, onUpdate, onRemove, onDistrictChange, onProductChange, activeProdFilter) {
            if (!container) return;

            const geoEngine = Geo || (typeof window !== 'undefined' ? window.BDGeoIntelligence : null);
            const allDistricts = geoEngine && typeof geoEngine.getDistricts === 'function' ? geoEngine.getDistricts() : [];
            const allProducts = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];

            // Compute Product Breakdown Radar Counts
            const prodCounts = {};
            let unassignedProdCount = 0;
            rows.forEach(r => {
                if (r.product_id) {
                    prodCounts[r.product_id] = (prodCounts[r.product_id] || 0) + 1;
                } else {
                    unassignedProdCount++;
                }
            });

            // Filtering
            const filtered = rows.map((r, i) => ({ r, i })).filter(({ r }) => {
                const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
                const isAddrValid = Boolean(r.shipping_address && r.shipping_address.length >= 3);
                const isReady = isPhValid && isAddrValid && Boolean(r.district) && Boolean(r.product_id);

                if (activeProdFilter === 'unassigned' && r.product_id) return false;
                if (activeProdFilter && activeProdFilter !== 'unassigned' && r.product_id != activeProdFilter) return false;

                if (filterMode === 'ready') return isReady && !r.in_batch_dup && !r.existing_dup;
                if (filterMode === 'issues') return !isReady;
                if (filterMode === 'dup') return Boolean(r.in_batch_dup || r.existing_dup);
                return true;
            });

            // 1. Radar Summary Bar
            let summaryHtml = `
            <div class="flex flex-wrap items-center gap-1.5 p-2.5 bg-slate-100/70 rounded-xl border border-slate-200 text-xs mb-3">
                <span class="font-extrabold text-slate-600 mr-1 text-[11px] uppercase flex items-center gap-1">
                    <i class="fa-solid fa-boxes-stacked text-orange-500"></i> প্রোডাক্ট সামারি:
                </span>
                <button type="button" onclick="filterByProduct(0)" class="px-2.5 py-1 rounded-lg font-extrabold text-[11px] transition ${!activeProdFilter ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200'}">
                    সব পণ্য (${rows.length})
                </button>`;

            Object.entries(prodCounts).forEach(([pId, count]) => {
                const prod = allProducts.find(p => p.id == pId);
                const name = prod ? prod.name : ('পণ্য #' + pId);
                const isAct = (activeProdFilter == pId);
                summaryHtml += `
                <button type="button" onclick="filterByProduct(${pId})" class="px-2.5 py-1 rounded-lg font-bold text-[11px] transition ${isAct ? 'bg-orange-600 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-50 border border-slate-200'}">
                    ${escapeHtml(name)} (${count})
                </button>`;
            });

            if (unassignedProdCount > 0) {
                const isAct = (activeProdFilter === 'unassigned');
                summaryHtml += `
                <button type="button" onclick="filterByProduct('unassigned')" class="px-2.5 py-1 rounded-lg font-extrabold text-[11px] transition ${isAct ? 'bg-amber-600 text-white' : 'bg-amber-100 text-amber-900 hover:bg-amber-200 border border-amber-300'} flex items-center gap-1">
                    <i class="fa-solid fa-triangle-exclamation"></i> প্রোডাক্ট বাকি (${unassignedProdCount})
                </button>`;
            }
            summaryHtml += `</div>`;

            if (!filtered.length) {
                container.innerHTML = summaryHtml + '<div class="p-8 text-center text-xs font-semibold text-slate-400 bg-slate-50/50 rounded-2xl"><i class="fa-solid fa-inbox text-2xl mb-2 text-slate-300 block"></i>এই ফিল্টারে কোনো অর্ডার নেই।</div>';
                return;
            }

            // 2. High-Density Table with Mobile Guidance
            let html = summaryHtml + `
            <div class="sm:hidden flex items-center justify-between px-3 py-1.5 text-[11px] text-slate-600 font-bold bg-slate-100/80 rounded-xl mb-2 border border-slate-200">
                <span><i class="fa-solid fa-mobile-screen text-orange-600 mr-1"></i> মোবাইল ভিউ</span>
                <span><i class="fa-solid fa-arrows-left-right text-slate-400 mr-1"></i> ডানে স্ক্রল করে সব কলাম দেখুন ও এডিট করুন</span>
            </div>
            <div class="overflow-x-auto rounded-2xl border border-slate-200 shadow-xs bg-white">
                <table class="w-full text-left border-collapse text-xs min-w-[950px]">
                    <thead class="bg-slate-100/90 text-slate-700 font-black uppercase text-[11px] sticky top-0 z-10 border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-2 text-center w-10">#</th>
                            <th class="py-2.5 px-2 w-24">স্ট্যাটাস</th>
                            <th class="py-2.5 px-2 min-w-[155px]">প্রোডাক্ট *</th>
                            <th class="py-2.5 px-2 min-w-[130px]">গ্রাহকের নাম *</th>
                            <th class="py-2.5 px-2 min-w-[115px]">মোবাইল *</th>
                            <th class="py-2.5 px-2 min-w-[210px]">জেলা ও থানা *</th>
                            <th class="py-2.5 px-2 min-w-[180px]">ঠিকানা *</th>
                            <th class="py-2.5 px-2 w-14 text-center">পরিমাণ</th>
                            <th class="py-2.5 px-2 w-24">বিল (৳) *</th>
                            <th class="py-2.5 px-2 min-w-[110px]">নোট / কালার</th>
                            <th class="py-2.5 px-2 text-center w-10">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">`;

            filtered.forEach(({ r, i }) => {
                const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
                const currentThanas = geoEngine && r.district ? geoEngine.getThanas(r.district) : ['সদর'];
                const rowBg = !r.product_id ? 'bg-amber-50/20' : (!r.district ? 'bg-amber-50/30' : (!isPhValid ? 'bg-rose-50/30' : 'hover:bg-orange-50/20'));

                // Product Options
                let prodOpts = '<option value="0">-- প্রোডাক্ট বাছাই --</option>';
                allProducts.forEach(p => {
                    const sel = (r.product_id == p.id) ? 'selected' : '';
                    prodOpts += `<option value="${p.id}" ${sel}>${escapeHtml(p.name)} (৳${parseFloat(p.price || 0)})</option>`;
                });

                // District Options
                let distOpts = '<option value="">-- জেলা --</option>';
                allDistricts.forEach(d => {
                    distOpts += `<option value="${escapeHtml(d)}" ${r.district === d ? 'selected' : ''}>${escapeHtml(d)}</option>`;
                });

                // Thana Options
                let thanaOpts = '<option value="">-- থানা --</option>';
                let thanaSelected = false;
                currentThanas.forEach(t => {
                    const isSel = (r.thana === t || (r.thana && (t.includes(r.thana) || r.thana.includes(t))));
                    if (isSel) thanaSelected = true;
                    thanaOpts += `<option value="${escapeHtml(t)}" ${isSel ? 'selected' : ''}>${escapeHtml(t)}</option>`;
                });
                if (!thanaSelected && r.district) {
                    thanaOpts = thanaOpts.replace(`value="সদর"`, `value="সদর" selected`);
                    r.thana = 'সদর';
                }

                html += `
                <tr class="transition ${rowBg}" id="row_tr_${i}">
                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500">${i + 1}</td>
                    <td class="py-2 px-2" id="row_status_${i}">${getStatusBadge(r)}</td>
                    <td class="py-2 px-2">
                        <select onchange="onRowProductSelect(${i}, this.value)" id="row_prod_${i}" class="w-full text-xs font-bold px-2 py-1.5 rounded-lg border ${r.product_id ? 'border-slate-300 bg-white text-slate-800' : 'border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300'} focus:border-orange-500 focus:outline-none">
                            ${prodOpts}
                        </select>
                    </td>
                    <td class="py-2 px-2">
                        <input type="text" value="${escapeHtml(r.customer_name)}" oninput="updateRowField(${i}, 'customer_name', this.value)" class="w-full text-xs font-semibold px-2 py-1.5 rounded-lg border border-slate-200 focus:border-orange-500 focus:outline-none bg-white shadow-2xs" placeholder="গ্রাহকের নাম" />
                    </td>
                    <td class="py-2 px-2">
                        <input type="text" id="row_phone_${i}" value="${escapeHtml(r.customer_phone)}" oninput="updateRowField(${i}, 'customer_phone', this.value)" maxlength="14" class="w-full text-xs font-mono font-bold px-2 py-1.5 rounded-lg border ${isPhValid ? 'border-slate-200 text-slate-900' : 'border-rose-400 bg-rose-50 text-rose-900'} focus:border-orange-500 focus:outline-none bg-white shadow-2xs" placeholder="01XXXXXXXXX" />
                    </td>
                    <td class="py-2 px-2">
                        <div class="flex items-center gap-1">
                            <select onchange="onRowDistrictSelect(${i}, this.value)" class="w-1/2 text-[11px] font-bold px-1.5 py-1.5 rounded-lg border ${r.district ? 'border-slate-300 bg-white text-slate-900' : 'border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300'} focus:border-orange-500 focus:outline-none">
                                ${distOpts}
                            </select>
                            <select onchange="updateRowField(${i}, 'thana', this.value)" id="row_thana_${i}" class="w-1/2 text-[11px] font-semibold px-1.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-800 focus:border-orange-500 focus:outline-none">
                                ${thanaOpts}
                            </select>
                        </div>
                    </td>
                    <td class="py-2 px-2">
                        <input type="text" value="${escapeHtml(r.shipping_address)}" oninput="updateRowField(${i}, 'shipping_address', this.value)" class="w-full text-xs px-2 py-1.5 rounded-lg border border-slate-200 focus:border-orange-500 focus:outline-none bg-white shadow-2xs" placeholder="রোড, বাড়ি, এলাকা..." />
                    </td>
                    <td class="py-2 px-2 text-center">
                        <input type="number" min="1" value="${r.quantity || 1}" oninput="updateRowField(${i}, 'quantity', parseInt(this.value, 10) || 1)" class="w-12 text-center text-xs font-bold px-1 py-1.5 rounded-lg border border-slate-200 focus:border-orange-500 focus:outline-none" />
                    </td>
                    <td class="py-2 px-2">
                        <input type="number" min="0" step="1" value="${r.amount || 0}" oninput="updateRowField(${i}, 'amount', parseFloat(this.value) || 0)" class="w-full text-xs font-mono font-black text-rose-600 px-2 py-1.5 rounded-lg border border-slate-200 focus:border-orange-500 focus:outline-none bg-white" placeholder="৳" />
                    </td>
                    <td class="py-2 px-2">
                        <input type="text" value="${escapeHtml(r.note || '')}" oninput="updateRowField(${i}, 'note', this.value)" class="w-full text-[11px] px-2 py-1.5 rounded-lg border border-slate-200 focus:border-orange-500 focus:outline-none bg-white" placeholder="নোট / কালার" />
                    </td>
                    <td class="py-2 px-2 text-center">
                        <button type="button" onclick="removeParsedRow(${i})" class="text-rose-500 hover:text-rose-700 hover:bg-rose-50 p-1.5 rounded-lg transition" title="অর্ডার মুছুন">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </td>
                </tr>`;
            });

            html += '</tbody></table></div>';
            container.innerHTML = html;
        }
    };
}));
