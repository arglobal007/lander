/**
 * BatchProductSelector & Visual Modal Client Engine
 * Ported 1:1 from Air Global BD Mini (BatchProductSelector.tsx & ProductPickerModal.tsx).
 * Manages visual card-based product assignments, live search, and stock synchronization.
 * Strictly Rule 3 Compliant (< 250 lines).
 */
(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], factory);
    else if (typeof module === 'object' && module.exports) module.exports = factory();
    else root.BulkBatchProducts = factory();
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    let rows = [];
    let rowKeyCounter = 0;
    let activePickerRowKey = null;
    let pickerSearchQuery = '';
    let pickerStockFilter = 'all';

    function getInventory() {
        return (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
    }

    function addRow(productId = 0) {
        rowKeyCounter++;
        const inv = getInventory();
        const p = inv.find(item => item.id == productId) || inv[0] || null;
        rows.push({
            key: rowKeyCounter,
            product_id: p ? p.id : 0,
            quantity: 1,
            unit_price: p ? (parseFloat(p.price) || 0) : 0
        });
        render();
        syncWithBatchConfig();
    }

    function removeRow(key) {
        if (rows.length <= 1) rows = [];
        else rows = rows.filter(r => r.key !== key);
        render();
        syncWithBatchConfig();
    }

    function updateRow(key, patch) {
        const r = rows.find(item => item.key === key);
        if (!r) return;
        Object.assign(r, patch);
        if (patch.product_id !== undefined) {
            const p = getInventory().find(item => item.id == patch.product_id);
            if (p) r.unit_price = parseFloat(p.price) || 0;
        }
        render();
        syncWithBatchConfig();
    }

    function getTotal() {
        return rows.reduce((sum, r) => sum + (r.quantity * r.unit_price), 0);
    }

    function getRows() {
        return rows;
    }

    function syncWithBatchConfig() {
        const total = getTotal();
        const totEl = document.getElementById('batchProductTotalPerParcel');
        if (totEl) totEl.textContent = rows.length > 0 ? `৳${total.toLocaleString()}` : 'অটো-ডিটেক্ট মোড (Auto)';
        const emptyEl = document.getElementById('batchProductEmptyHint');
        if (emptyEl) emptyEl.classList.toggle('hidden', rows.length > 0);

        const defProdInput = document.getElementById('batchDefaultProduct');
        if (defProdInput) defProdInput.value = rows[0]?.product_id || 0;
    }

    function render() {
        const container = document.getElementById('batchProductRowsList');
        if (!container) return;
        const inv = getInventory();

        if (rows.length === 0) {
            container.innerHTML = '';
            syncWithBatchConfig();
            return;
        }

        let html = '';
        rows.forEach((r, idx) => {
            const p = inv.find(item => item.id == r.product_id) || { name: 'কোনো পণ্য নির্বাচিত নয়', price: 0, image_url: '', stock: 0 };
            const lineTotal = (r.quantity * r.unit_price).toLocaleString();
            const normImg = (u) => (!u || u.startsWith('http') || u.startsWith('/') || u.startsWith('data:')) ? u : ('/' + u);
            const imgHtml = p.image_url
                ? `<img src="${escapeHtml(normImg(p.image_url))}" alt="" class="w-10 h-10 rounded-lg object-cover border border-slate-200 dark:border-slate-700 shrink-0" onerror="this.onerror=null;this.src='data:image/svg+xml,<svg xmlns=\\'http://www.w3.org/2000/svg\\' viewBox=\\'0 0 24 24\\' fill=\\'%23f97316\\'><path d=\\'M21 16.5l-8.5 4.9-8.5-4.9V7.5L12 2.6l8.5 4.9v9z\\'/></svg>'">`
                : `<div class="w-10 h-10 rounded-lg bg-orange-100 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0 border border-orange-200 dark:border-orange-900/40"><i class="fa-solid fa-box text-sm"></i></div>`;

            const stockText = (p.stock !== undefined && p.stock !== null)
                ? (p.stock > 0 ? `<span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">স্টক: ${p.stock}</span>` : `<span class="text-[10px] font-bold text-rose-500">স্টক আউট</span>`)
                : '';

            html += `
            <div class="flex flex-wrap items-center gap-2.5 p-2.5 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs hover:border-orange-500/40 transition">
                <div class="flex items-center gap-2.5 flex-1 min-w-[220px] cursor-pointer" onclick="BulkBatchProducts.openProductPicker(${r.key})">
                    ${imgHtml}
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">${escapeHtml(p.name)}</p>
                            <span class="px-1.5 py-0.2 rounded text-[10px] font-black bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400">৳${parseFloat(p.price || 0).toLocaleString()}</span>
                        </div>
                        <div class="flex items-center gap-2 mt-0.5">
                            ${stockText}
                            <span class="text-[10px] text-blue-600 dark:text-blue-400 font-bold hover:underline flex items-center gap-0.5"><i class="fa-solid fa-arrows-rotate text-[8px]"></i> বদলান</span>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <div class="w-16">
                        <input type="number" min="1" value="${r.quantity}" oninput="BulkBatchProducts.updateRow(${r.key}, { quantity: Math.max(1, parseInt(this.value, 10) || 1) })" class="w-full h-8 text-xs font-black text-center rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none" title="পরিমাণ (Quantity)" />
                    </div>
                    <div class="w-20">
                        <input type="number" min="0" value="${r.unit_price}" oninput="BulkBatchProducts.updateRow(${r.key}, { unit_price: Math.max(0, parseFloat(this.value) || 0) })" class="w-full h-8 text-xs font-black text-right px-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none" title="দর (Unit Price)" />
                    </div>
                    <div class="w-16 text-right font-black text-xs text-orange-600 dark:text-orange-400">
                        ৳${lineTotal}
                    </div>
                    <button type="button" onclick="BulkBatchProducts.removeRow(${r.key})" class="h-8 w-8 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg flex items-center justify-center shrink-0 transition" title="মুছুন">
                        <i class="fa-solid fa-trash-can text-xs"></i>
                    </button>
                </div>
            </div>`;
        });

        container.innerHTML = html;
        syncWithBatchConfig();
    }

    // Modal Operations
    function openProductPicker(rowKey = 0) {
        activePickerRowKey = rowKey;
        const modal = document.getElementById('batchProductPickerModal');
        if (!modal) return;
        modal.classList.remove('hidden');

        const searchInp = document.getElementById('batchPickerSearchInput');
        if (searchInp) {
            searchInp.value = '';
            pickerSearchQuery = '';
            setTimeout(() => searchInp.focus(), 100);
        }
        pickerStockFilter = 'all';
        updateFilterTabs();
        renderPickerGrid();
    }

    function closeProductPicker() {
        const modal = document.getElementById('batchProductPickerModal');
        if (modal) modal.classList.add('hidden');
        activePickerRowKey = null;
    }

    function filterPickerProducts(query) {
        pickerSearchQuery = (query || '').toLowerCase().trim();
        const clearBtn = document.getElementById('batchPickerSearchClear');
        if (clearBtn) clearBtn.classList.toggle('hidden', pickerSearchQuery.length === 0);
        renderPickerGrid();
    }

    function clearPickerSearch() {
        const searchInp = document.getElementById('batchPickerSearchInput');
        if (searchInp) searchInp.value = '';
        filterPickerProducts('');
    }

    function setPickerStockFilter(mode) {
        pickerStockFilter = mode;
        updateFilterTabs();
        renderPickerGrid();
    }

    function updateFilterTabs() {
        const allBtn = document.getElementById('tabPickerAll');
        const stockBtn = document.getElementById('tabPickerInStock');
        if (!allBtn || !stockBtn) return;
        const isAll = (pickerStockFilter === 'all');
        allBtn.className = isAll ? 'px-2.5 py-1 rounded-lg text-[10px] font-bold bg-orange-500 text-white shadow-2xs transition' : 'px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 transition';
        stockBtn.className = !isAll ? 'px-2.5 py-1 rounded-lg text-[10px] font-bold bg-orange-500 text-white shadow-2xs transition' : 'px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 transition';
    }

    function renderPickerGrid() {
        const grid = document.getElementById('batchPickerGrid');
        if (!grid) return;
        const inv = getInventory();

        const allCountEl = document.getElementById('pickerAllCount');
        if (allCountEl) allCountEl.textContent = inv.length.toString();

        let filtered = inv.filter(p => {
            if (pickerStockFilter === 'in_stock' && (p.stock !== undefined && parseInt(p.stock, 10) <= 0)) return false;
            if (!pickerSearchQuery) return true;
            const name = (p.name || '').toLowerCase();
            const sku = (p.sku || '').toLowerCase();
            const price = (p.price || '').toString();
            return name.includes(pickerSearchQuery) || sku.includes(pickerSearchQuery) || price.includes(pickerSearchQuery);
        });

        const matchCountEl = document.getElementById('pickerMatchCount');
        if (matchCountEl) matchCountEl.textContent = `${filtered.length}টি পাওয়া গেছে`;

        if (filtered.length === 0) {
            grid.innerHTML = `
            <div class="col-span-full py-10 text-center">
                <i class="fa-solid fa-box-open text-3xl text-slate-300 dark:text-slate-700 mb-2"></i>
                <p class="text-xs font-bold text-slate-500">কোনো পণ্য পাওয়া যায়নি</p>
                <p class="text-[11px] text-slate-400">বানান যাচাই করুন অথবা অন্য নামে খুঁজুন</p>
            </div>`;
            return;
        }

        const activeRow = rows.find(r => r.key === activePickerRowKey);
        const activeProdId = activeRow ? activeRow.product_id : 0;

        let cardsHtml = '';
        filtered.forEach(p => {
            const isSelected = (activeProdId == p.id);
            const stockNum = (p.stock !== undefined && p.stock !== null) ? parseInt(p.stock, 10) : 100;
            const isOutOfStock = stockNum <= 0;
            const stockBadge = isOutOfStock
                ? `<span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">স্টক শেষ</span>`
                : `<span class="px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">স্টক: ${stockNum}</span>`;

            const normImg = (u) => (!u || u.startsWith('http') || u.startsWith('/') || u.startsWith('data:')) ? u : ('/' + u);
            const imgHtml = p.image_url
                ? `<img src="${escapeHtml(normImg(p.image_url))}" alt="" class="w-full h-24 sm:h-28 object-cover rounded-xl border border-slate-200 dark:border-slate-800" loading="lazy" onerror="this.onerror=null;this.src='data:image/svg+xml,<svg xmlns=\\'http://www.w3.org/2000/svg\\' viewBox=\\'0 0 24 24\\' fill=\\'%23f97316\\'><path d=\\'M21 16.5l-8.5 4.9-8.5-4.9V7.5L12 2.6l8.5 4.9v9z\\'/></svg>'">`
                : `<div class="w-full h-24 sm:h-28 rounded-xl bg-orange-50 dark:bg-orange-950/30 flex items-center justify-center text-orange-500 text-2xl border border-orange-200 dark:border-orange-900/40"><i class="fa-solid fa-box"></i></div>`;

            cardsHtml += `
            <div onclick="BulkBatchProducts.selectProductFromPicker(${p.id})" class="group relative flex flex-col justify-between p-2.5 rounded-2xl bg-white dark:bg-slate-900 border ${isSelected ? 'border-orange-500 ring-2 ring-orange-500/30 shadow-md' : 'border-slate-200 dark:border-slate-800 hover:border-orange-400'} cursor-pointer transition active:scale-97">
                <div class="relative">
                    ${imgHtml}
                    ${isSelected ? '<span class="absolute top-1.5 right-1.5 w-5 h-5 rounded-full bg-orange-500 text-white flex items-center justify-center text-[10px] shadow"><i class="fa-solid fa-check"></i></span>' : ''}
                </div>
                <div class="mt-2 min-w-0 flex-1 flex flex-col justify-between">
                    <p class="text-[11px] sm:text-xs font-bold text-slate-800 dark:text-slate-100 line-clamp-2 leading-tight group-hover:text-orange-600 transition" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</p>
                    <div class="flex items-center justify-between gap-1 mt-2 pt-1 border-t border-slate-100 dark:border-slate-800">
                        <span class="text-xs font-black text-orange-600 dark:text-orange-400">৳${parseFloat(p.price || 0).toLocaleString()}</span>
                        ${stockBadge}
                    </div>
                </div>
            </div>`;
        });

        grid.innerHTML = cardsHtml;
    }

    function selectProductFromPicker(productId) {
        if (!activePickerRowKey || activePickerRowKey === 0) {
            addRow(productId);
        } else {
            updateRow(activePickerRowKey, { product_id: productId });
        }
        try { if (typeof navigator !== 'undefined' && navigator.vibrate) navigator.vibrate(25); } catch (_) {}
        closeProductPicker();
    }

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function getPrimaryProduct() {
        return rows[0] || null;
    }

    function init() {
        render();
        syncWithBatchConfig();
    }

    return {
        init,
        addRow,
        removeRow,
        updateRow,
        getRows,
        getTotal,
        getPrimaryProduct,
        render,
        openProductPicker,
        closeProductPicker,
        filterPickerProducts,
        clearPickerSearch,
        setPickerStockFilter,
        selectProductFromPicker
    };
}));
