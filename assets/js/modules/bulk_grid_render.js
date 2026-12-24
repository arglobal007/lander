/**
 * Bulk Grid Render Engine (Excel-Style High-Density Font Frame)
 * Ported 1:1 from Air Global BD Mini (SmartPasteTable.tsx).
 * Features: Inline Product, District & Thana cascading, Traffic-light QC radar,
 * Product breakdown summary pills, Row checkboxes, and zero-latency cell inputs.
 * Strictly < 285 lines (FAANG Modular Rule 3).
 * @version 3.840.0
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
        if (r.force_allowed) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center justify-center gap-1 shadow-2xs"><i class="fa-solid fa-check-double text-emerald-600"></i> অনুমোদিত</span>';
        }
        if (r.in_batch_dup || r.existing_dup) {
            const rowIdx = (r.id ? r.id - 1 : 0);
            return `<div class="flex flex-col items-center gap-1"><span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300">ডুপ্লিকেট</span><button type="button" onclick="allowDuplicateRow(${rowIdx})" class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition active:scale-95"><i class="fa-solid fa-check"></i> অনুমোদন দিন</button></div>`;
        }
        if (!r.district) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300">জেলা বাকি</span>';
        }
        if (!r.product_id) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300">প্রোডাক্ট বাকি</span>';
        }
        return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800">রেডি</span>';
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
        render: function (container, rows, filterMode, onUpdate, onRemove, onDistrictChange, onProductChange, activeProdFilter, searchQuery) {
            if (!container) return;

            const geoEngine = Geo || (typeof window !== 'undefined' ? window.BDGeoIntelligence : null);
            const allDistricts = geoEngine && typeof geoEngine.getDistricts === 'function' ? geoEngine.getDistricts() : [];
            const allProducts = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
            const bActions = (typeof window !== 'undefined' && window.BulkBatchActions) ? window.BulkBatchActions : null;
            const variantCounts = bActions?.getVariantBreakdown ? bActions.getVariantBreakdown(rows) : {};
            const vKeys = Object.keys(variantCounts);

            // Compute Product Breakdown Radar Counts
            const prodCounts = {};
            let unassignedProdCount = 0;
            rows.forEach(r => {
                if (r.product_id) prodCounts[r.product_id] = (prodCounts[r.product_id] || 0) + 1;
                else unassignedProdCount++;
            });

            // Filtering
            const q = (searchQuery || '').toLowerCase().trim();
            const filtered = rows.map((r, i) => ({ r, i })).filter(({ r }) => {
                if (q) {
                    const match = (r.customer_name && r.customer_name.toLowerCase().includes(q)) ||
                                  (r.customer_phone && r.customer_phone.includes(q)) ||
                                  (r.secondary_phone && r.secondary_phone.includes(q)) ||
                                  (r.shipping_address && r.shipping_address.toLowerCase().includes(q)) ||
                                  (r.district && r.district.toLowerCase().includes(q)) ||
                                  (r.thana && r.thana.toLowerCase().includes(q)) ||
                                  (r.variant && r.variant.toLowerCase().includes(q)) ||
                                  (r.raw_text && r.raw_text.toLowerCase().includes(q)) ||
                                  (r.note && r.note.toLowerCase().includes(q));
                    if (!match) return false;
                }
                const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
                const isAddrValid = Boolean(r.shipping_address && r.shipping_address.length >= 3);
                const isReady = isPhValid && isAddrValid && Boolean(r.district) && Boolean(r.product_id);

                if (activeProdFilter === 'unassigned' && r.product_id) return false;
                if (activeProdFilter && activeProdFilter !== 'unassigned' && r.product_id != activeProdFilter) return false;

                if (filterMode === 'ready') return isReady && (!r.in_batch_dup && !r.existing_dup || r.force_allowed);
                if (filterMode === 'issues') return !isReady;
                if (filterMode === 'dup') return Boolean(r.in_batch_dup || r.existing_dup || r.force_allowed);
                return true;
            });

            // 1. Radar Summary Bar & Actions
            let summaryHtml = `
            <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 bg-slate-100/70 dark:bg-slate-800/60 rounded-xl border border-slate-200 dark:border-slate-700 text-xs mb-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-extrabold text-slate-600 dark:text-slate-300 mr-1 text-[11px] uppercase flex items-center gap-1">
                        <i class="fa-solid fa-boxes-stacked text-orange-500"></i> প্রোডাক্ট:
                    </span>
                    <button type="button" onclick="filterByProduct(0)" class="px-2.5 py-1 rounded-lg font-extrabold text-[11px] transition ${!activeProdFilter ? 'bg-slate-900 text-white shadow-2xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 border border-slate-200 dark:border-slate-700'}">
                        সব পণ্য (${rows.length})
                    </button>`;

            Object.entries(prodCounts).forEach(([pId, count]) => {
                const prod = allProducts.find(p => p.id == pId);
                const name = prod ? prod.name : ('পণ্য #' + pId);
                const isAct = (activeProdFilter == pId);
                summaryHtml += `
                <button type="button" onclick="filterByProduct(${pId})" class="px-2.5 py-1 rounded-lg font-bold text-[11px] transition ${isAct ? 'bg-orange-600 text-white shadow-2xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 border border-slate-200 dark:border-slate-700'}">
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
            summaryHtml += `</div>
                <div class="flex flex-wrap items-center gap-1.5">
                    ${unassignedProdCount > 0 ? `<button type="button" onclick="bulkAssignDefaultProduct()" class="px-2.5 py-1 rounded-lg font-bold text-[11px] bg-amber-600 hover:bg-amber-700 text-white flex items-center gap-1 shadow-2xs transition"><i class="fa-solid fa-wand-magic-sparkles"></i> বাকি পণ্যে ডিফল্ট সেট (${unassignedProdCount})</button>` : ''}
                    <button type="button" onclick="exportBatchToCSV()" class="px-2.5 py-1 rounded-lg font-bold text-[11px] bg-slate-800 hover:bg-slate-900 text-white flex items-center gap-1 shadow-2xs transition"><i class="fa-solid fa-file-excel text-emerald-400"></i> এক্সেলে ডাউনলোড</button>
                </div>
            </div>`;

            if (vKeys.length > 0) {
                summaryHtml += `
                <div class="flex flex-wrap items-center gap-1.5 p-2 bg-amber-50/70 dark:bg-amber-950/30 rounded-xl border border-amber-200 dark:border-amber-800/50 text-xs mb-3">
                    <span class="font-extrabold text-amber-900 dark:text-amber-200 mr-1 text-[11px] uppercase flex items-center gap-1">
                        <i class="fa-solid fa-tags text-orange-500"></i> ওয়্যারহাউজ প্যাকিং স্টক সামারি:
                    </span>`;
                vKeys.forEach(v => {
                    summaryHtml += `<span class="px-2 py-0.5 rounded-lg font-bold text-[11px] bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 border border-amber-200 dark:border-amber-800 shadow-2xs">${escapeHtml(v)}: <strong class="text-orange-600 font-black">${variantCounts[v]}টি</strong></span>`;
                });
                summaryHtml += `</div>`;
            }

            // 2. Search Toolbar (Always visible so users can clear search)
            const searchBarHtml = `
            <div class="flex flex-wrap items-center justify-between gap-2 px-1 mb-2">
                <div class="relative flex-1 min-w-[200px] max-w-sm flex items-center gap-1.5">
                    <input type="text" id="megaTableLiveSearch" value="${escapeHtml(searchQuery || '')}" oninput="onMegaLiveSearch(this.value)" placeholder="🔍 নাম, ফোন, জেলা, সাইজ বা নোট খুঁজুন..." class="w-full text-xs font-semibold px-3 py-1.5 rounded-xl border border-slate-300 dark:border-slate-700 focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-900 shadow-2xs" />
                    ${searchQuery ? `<button type="button" onclick="onMegaLiveSearch('')" class="px-2 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 text-xs font-black transition" title="সার্চ মুছুন"><i class="fa-solid fa-xmark"></i></button>` : ''}
                </div>
                <div class="sm:hidden text-[11px] text-slate-500 font-bold">
                    <i class="fa-solid fa-arrows-left-right text-slate-400 mr-1"></i> ডানে স্ক্রল করে সব কলাম দেখুন
                </div>
            </div>`;

            if (!filtered.length) {
                container.innerHTML = summaryHtml + searchBarHtml + `<div class="p-8 text-center text-xs font-semibold text-slate-400 bg-slate-50/50 dark:bg-slate-900/50 rounded-2xl border border-dashed border-slate-200 dark:border-slate-800"><i class="fa-solid fa-inbox text-2xl mb-2 text-slate-300 block"></i>${searchQuery ? `🔍 "<strong>${escapeHtml(searchQuery)}</strong>" দিয়ে কোনো অর্ডার পাওয়া যায়নি। <button type="button" onclick="onMegaLiveSearch('')" class="text-orange-600 font-bold underline ml-1 cursor-pointer">সার্চ রিসেট করুন</button>` : 'এই ফিল্টারে কোনো অর্ডার নেই। <button type="button" onclick="filterParsedRows(\'all\'); filterByProduct(0);" class="text-orange-600 font-bold underline ml-1 cursor-pointer">সব অর্ডার দেখুন</button>'}</div>`;
                return;
            }

            let mobileCardsHtml = `<div class="lg:hidden space-y-3">`;
            let tableHtml = `
            <div class="hidden lg:block overflow-x-auto rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xs bg-white dark:bg-slate-900">
                <table class="w-full text-left border-collapse text-xs" style="min-width: 1650px;">
                    <thead class="bg-slate-100/90 dark:bg-slate-800/90 text-slate-700 dark:text-slate-200 font-black uppercase text-[11px] sticky top-0 z-10 border-b border-slate-200 dark:border-slate-700">
                        <tr>
                            <th class="py-2.5 px-2 text-center w-8 min-w-[36px]">
                                <input type="checkbox" onchange="toggleSelectAllParsedRows(this.checked)" checked class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 h-3.5 w-3.5" />
                            </th>
                            <th class="py-2.5 px-2 text-center w-8 min-w-[36px]">#</th>
                            <th class="py-2.5 px-2 min-w-[85px] text-center">স্ট্যাটাস</th>
                            <th class="py-2.5 px-2 min-w-[185px]">প্রোডাক্ট *</th>
                            <th class="py-2.5 px-2 min-w-[135px]">গ্রাহকের নাম *</th>
                            <th class="py-2.5 px-2 min-w-[120px]">মোবাইল *</th>
                            <th class="py-2.5 px-2 min-w-[215px]">জেলা ও থানা *</th>
                            <th class="py-2.5 px-2 min-w-[220px]">ঠিকানা *</th>
                            <th class="py-2.5 px-2 text-center" style="min-width: 65px; width: 65px;">পরিমাণ</th>
                            <th class="py-2.5 px-2 text-center bg-rose-50/50 dark:bg-rose-950/20 text-rose-700 dark:text-rose-300 font-extrabold" style="min-width: 130px; width: 130px;">বিল (৳) *</th>
                            <th class="py-2.5 px-2 min-w-[115px]">কালার / সাইজ</th>
                            <th class="py-2.5 px-2 min-w-[140px]">স্পেশাল নোট</th>
                            <th class="py-2.5 px-2 text-center w-10 min-w-[44px]">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800 bg-white dark:bg-slate-900">`;

            filtered.forEach(({ r, i }) => {
                const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
                const currentThanas = geoEngine && r.district ? geoEngine.getThanas(r.district) : ['সদর'];
                const rowBg = !r.product_id ? 'bg-amber-50/20' : (!r.district ? 'bg-amber-50/30' : (!isPhValid ? 'bg-rose-50/30' : 'hover:bg-orange-50/20 dark:hover:bg-slate-800/40'));

                let prodOpts = '<option value="0">-- প্রোডাক্ট বাছাই --</option>';
                allProducts.forEach(p => {
                    const sel = (r.product_id == p.id) ? 'selected' : '';
                    prodOpts += `<option value="${p.id}" ${sel}>${escapeHtml(p.name)} (৳${parseFloat(p.price || 0)})</option>`;
                });

                let distOpts = '<option value="">-- জেলা --</option>';
                const normDist = (r.district || '').normalize('NFC').trim();
                allDistricts.forEach(d => {
                    const normD = (d || '').normalize('NFC').trim();
                    const isSel = (normDist === normD || (normDist && (normD.includes(normDist) || normDist.includes(normD))));
                    distOpts += `<option value="${escapeHtml(d)}" ${isSel ? 'selected' : ''}>${escapeHtml(d)}</option>`;
                });

                let thanaOpts = '<option value="">-- থানা --</option>';
                let thanaSelected = false;
                const normThana = (r.thana || '').normalize('NFC').trim();
                const rawThanaLow = (r.thana || '').toLowerCase().replace(/[^a-z0-9\u0980-\u09FF]/g, '');
                currentThanas.forEach(t => {
                    const normT = (t || '').normalize('NFC').trim();
                    const lowT = (t || '').toLowerCase().replace(/[^a-z0-9\u0980-\u09FF]/g, '');
                    const isSel = (normThana === normT || (normThana && (normT.includes(normThana) || normThana.includes(normT))) || (rawThanaLow && (lowT.includes(rawThanaLow) || rawThanaLow.includes(lowT))));
                    if (isSel) { thanaSelected = true; r.thana = t; }
                    thanaOpts += `<option value="${escapeHtml(t)}" ${isSel ? 'selected' : ''}>${escapeHtml(t)}</option>`;
                });
                if (!thanaSelected && r.district) {
                    thanaOpts = thanaOpts.replace(`value="সদর"`, `value="সদর" selected`);
                    r.thana = 'সদর';
                }

                tableHtml += `
                <tr class="transition ${rowBg}" id="row_tr_${i}">
                    <td class="py-2 px-2 text-center w-8 min-w-[36px]">
                        <input type="checkbox" ${r.selected !== false ? 'checked' : ''} onchange="toggleRowSelect(${i}, this.checked)" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 h-3.5 w-3.5" />
                    </td>
                    <td class="py-2 px-2 text-center font-mono font-bold text-slate-500 w-8 min-w-[36px]">${i + 1}</td>
                    <td class="py-2 px-2 min-w-[85px] text-center" id="row_status_${i}">${getStatusBadge(r)}</td>
                    <td class="py-2 px-2 min-w-[185px]">
                        <select onchange="onRowProductSelect(${i}, this.value)" id="row_prod_${i}" class="w-full text-xs font-bold px-2 py-1.5 rounded-lg border ${r.product_id ? 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100' : 'border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300'} focus:border-orange-500 focus:outline-none">
                            ${prodOpts}
                        </select>
                    </td>
                    <td class="py-2 px-2 min-w-[135px]">
                        <input type="text" value="${escapeHtml(r.customer_name)}" oninput="updateRowField(${i}, 'customer_name', this.value)" class="w-full text-xs font-semibold px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-900 shadow-2xs" placeholder="গ্রাহকের নাম" />
                    </td>
                    <td class="py-2 px-2 min-w-[120px]">
                        <input type="text" id="row_phone_${i}" value="${escapeHtml(r.customer_phone)}" oninput="updateRowField(${i}, 'customer_phone', this.value)" maxlength="14" class="w-full text-xs font-mono font-bold px-2 py-1.5 rounded-lg border ${isPhValid ? 'border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100' : 'border-rose-400 bg-rose-50 text-rose-900'} focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-900 shadow-2xs" placeholder="01XXXXXXXXX" />
                    </td>
                    <td class="py-2 px-2 min-w-[215px]">
                        <div class="flex items-center gap-1">
                            <select onchange="onRowDistrictSelect(${i}, this.value)" id="row_dist_${i}" class="w-1/2 text-[11px] font-bold px-1.5 py-1.5 rounded-lg border ${r.district ? 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100' : 'border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300'} focus:border-orange-500 focus:outline-none">
                                ${distOpts}
                            </select>
                            <select onchange="updateRowField(${i}, 'thana', this.value)" id="row_thana_${i}" class="w-1/2 text-[11px] font-semibold px-1.5 py-1.5 rounded-lg border ${(!r.thana_unresolved || r.thana_manually_selected) ? 'border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100' : 'border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300'} focus:border-orange-500 focus:outline-none">
                                ${thanaOpts}
                            </select>
                        </div>
                    </td>
                    <td class="py-2 px-2 min-w-[220px]">
                        <input type="text" value="${escapeHtml(r.shipping_address)}" oninput="updateRowField(${i}, 'shipping_address', this.value)" class="w-full text-xs px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-900 shadow-2xs" placeholder="রোড, বাড়ি, এলাকা..." />
                    </td>
                    <td class="py-2 px-2 text-center" style="min-width: 65px; width: 65px;">
                        <input type="number" min="1" value="${r.quantity || 1}" oninput="updateRowField(${i}, 'quantity', parseInt(this.value, 10) || 1)" class="w-full text-center text-xs font-bold px-1 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 focus:border-orange-500 focus:outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
                    </td>
                    <td class="py-2 px-2" style="min-width: 130px; width: 130px;">
                        <div class="relative flex items-center w-full">
                            <span class="absolute left-2 text-xs font-black text-rose-500 pointer-events-none select-none">৳</span>
                            <input type="number" min="0" step="1" value="${r.amount || 0}" oninput="updateRowField(${i}, 'amount', parseFloat(this.value) || 0)" style="width: 100%; padding-left: 20px; padding-right: 6px; text-align: center; font-size: 13px; font-weight: 800; font-family: monospace;" class="text-rose-600 py-1.5 rounded-lg border border-rose-300 dark:border-rose-900/60 focus:border-rose-500 focus:ring-1 focus:ring-rose-500 focus:outline-none bg-rose-50/40 dark:bg-slate-900 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none shadow-2xs" placeholder="0" />
                        </div>
                    </td>
                    <td class="py-2 px-2 min-w-[115px]">
                        <input type="text" value="${escapeHtml(r.variant || '')}" oninput="updateRowField(${i}, 'variant', this.value)" class="w-full text-[11px] font-semibold text-slate-800 dark:text-slate-200 px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-900 shadow-2xs" placeholder="কালার / সাইজ" />
                    </td>
                    <td class="py-2 px-2 min-w-[140px]">
                        <input type="text" value="${escapeHtml(r.note || '')}" oninput="updateRowField(${i}, 'note', this.value)" class="w-full text-[11px] text-slate-700 dark:text-slate-300 px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-900 shadow-2xs" placeholder="স্পেশাল নোট" />
                    </td>
                    <td class="py-2 px-2 text-center w-10 min-w-[44px]">
                        <button type="button" onclick="removeParsedRow(${i})" class="text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/40 p-1.5 rounded-lg transition" title="অর্ডার মুছুন">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </td>
                </tr>`;
                mobileCardsHtml += `
                <div class="rounded-2xl border border-slate-200 bg-white p-3 space-y-2.5 shadow-2xs ${rowBg}">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div class="flex items-center gap-2">
                            <input type="checkbox" ${r.selected !== false ? 'checked' : ''} onchange="toggleRowSelect(${i}, this.checked)" class="rounded border-slate-300 text-orange-600 h-4 w-4" />
                            <span class="font-mono font-black text-xs text-slate-700">#${i + 1}</span>
                            ${getStatusBadge(r)}
                        </div>
                        <button type="button" onclick="removeParsedRow(${i})" class="text-rose-500 hover:bg-rose-50 p-1.5 rounded-lg text-xs" title="অর্ডার মুছুন"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                    <select onchange="onRowProductSelect(${i}, this.value)" class="w-full text-xs font-bold px-2.5 py-2 rounded-xl border ${r.product_id ? 'border-slate-300 bg-white' : 'border-amber-400 bg-amber-50'}">${prodOpts}</select>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" value="${escapeHtml(r.customer_name)}" oninput="updateRowField(${i}, 'customer_name', this.value)" class="w-full text-xs font-semibold px-2.5 py-1.5 rounded-xl border border-slate-200" placeholder="গ্রাহকের নাম" />
                        <input type="text" value="${escapeHtml(r.customer_phone)}" oninput="updateRowField(${i}, 'customer_phone', this.value)" maxlength="14" class="w-full text-xs font-mono font-bold px-2.5 py-1.5 rounded-xl border ${isPhValid ? 'border-slate-200' : 'border-rose-400 bg-rose-50'}" placeholder="01XXXXXXXXX" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <select onchange="onRowDistrictSelect(${i}, this.value)" class="w-full text-xs font-bold px-2 py-1.5 rounded-xl border ${r.district ? 'border-slate-300 bg-white' : 'border-amber-400 bg-amber-50'}">${distOpts}</select>
                        <select onchange="updateRowField(${i}, 'thana', this.value)" class="w-full text-xs font-semibold px-2 py-1.5 rounded-xl border border-slate-300 bg-white">${thanaOpts}</select>
                    </div>
                    <input type="text" value="${escapeHtml(r.shipping_address)}" oninput="updateRowField(${i}, 'shipping_address', this.value)" class="w-full text-xs px-2.5 py-1.5 rounded-xl border border-slate-200" placeholder="ডেলিভারি ঠিকানা..." />
                    <div class="grid grid-cols-3 gap-2 items-center">
                        <input type="number" min="1" value="${r.quantity || 1}" oninput="updateRowField(${i}, 'quantity', parseInt(this.value, 10) || 1)" class="w-full text-center text-xs font-bold px-2 py-1.5 rounded-xl border border-slate-200" placeholder="Qty" />
                        <input type="number" min="0" step="1" value="${r.amount || 0}" oninput="updateRowField(${i}, 'amount', parseFloat(this.value) || 0)" class="w-full text-center text-xs font-mono font-black text-rose-600 px-2 py-1.5 rounded-xl border border-rose-300 bg-rose-50/40" placeholder="৳0" />
                        <input type="text" value="${escapeHtml(r.variant || '')}" oninput="updateRowField(${i}, 'variant', this.value)" class="w-full text-xs px-2 py-1.5 rounded-xl border border-slate-200" placeholder="সাইজ" />
                    </div>
                </div>`;
            });

            mobileCardsHtml += '</div>';
            tableHtml += '</tbody></table></div>';
            container.innerHTML = summaryHtml + searchBarHtml + mobileCardsHtml + tableHtml;
        }
    };
}));
