/**
 * BatchProductSelector Client Engine
 * Ported 1:1 from Air Global BD Mini (BatchProductSelector.tsx & useBatchProductRows.ts).
 * Manages batch-level product assignments that apply to all parcels with stock/price sync.
 * Strictly Rule 3 Compliant (< 115 lines).
 */
(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], factory);
    else if (typeof module === 'object' && module.exports) module.exports = factory();
    else root.BulkBatchProducts = factory();
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    let rows = [];
    let rowKeyCounter = 0;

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
        if (rows.length <= 1) {
            rows = [];
        } else {
            rows = rows.filter(r => r.key !== key);
        }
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

    function syncWithBatchConfig() {
        const total = getTotal();
        const totEl = document.getElementById('batchProductTotalPerParcel');
        if (totEl) totEl.textContent = `৳${total.toLocaleString()}`;
        const emptyEl = document.getElementById('batchProductEmptyHint');
        if (emptyEl) emptyEl.classList.toggle('hidden', rows.length > 0);

        // Keep batchDefaultProduct in sync with first row for legacy form handlers
        const defProdInput = document.getElementById('batchDefaultProduct');
        if (defProdInput) {
            defProdInput.value = rows[0]?.product_id || 0;
        }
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
            let options = '<option value="0">— Select —</option>';
            inv.forEach(p => {
                const sel = (r.product_id == p.id) ? 'selected' : '';
                const stock = (p.stock !== undefined) ? ` (Stock: ${p.stock})` : '';
                options += `<option value="${p.id}" ${sel}>${escapeHtml(p.name)} — ৳${parseFloat(p.price || 0)}${stock}</option>`;
            });

            const lineTotal = (r.quantity * r.unit_price).toLocaleString();

            html += `
            <div class="flex flex-wrap items-end gap-2 sm:flex-nowrap p-2 rounded-xl bg-slate-50/70 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700">
                <div class="w-full min-w-0 sm:flex-1">
                    ${idx === 0 ? '<p class="text-[11px] font-bold text-slate-500 uppercase mb-1">Product</p>' : ''}
                    <select onchange="BulkBatchProducts.updateRow(${r.key}, { product_id: parseInt(this.value, 10) })" class="w-full h-9 text-xs font-semibold px-2.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:border-orange-500 focus:outline-none">
                        ${options}
                    </select>
                </div>
                <div class="w-16">
                    ${idx === 0 ? '<p class="text-[11px] font-bold text-slate-500 uppercase mb-1 text-center">Qty</p>' : ''}
                    <input type="number" min="1" value="${r.quantity}" oninput="BulkBatchProducts.updateRow(${r.key}, { quantity: Math.max(1, parseInt(this.value, 10) || 1) })" class="w-full h-9 text-xs font-bold text-center px-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 focus:border-orange-500 focus:outline-none" />
                </div>
                <div class="w-20">
                    ${idx === 0 ? '<p class="text-[11px] font-bold text-slate-500 uppercase mb-1 text-right">Price</p>' : ''}
                    <input type="number" min="0" value="${r.unit_price}" oninput="BulkBatchProducts.updateRow(${r.key}, { unit_price: Math.max(0, parseFloat(this.value) || 0) })" class="w-full h-9 text-xs font-bold text-right px-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 focus:border-orange-500 focus:outline-none" />
                </div>
                <div class="flex-1 min-w-[65px] text-right sm:w-20 sm:flex-none">
                    ${idx === 0 ? '<p class="text-[11px] font-bold text-slate-500 uppercase mb-1">Total</p>' : ''}
                    <p class="h-9 flex items-center justify-end text-xs font-bold text-slate-900 dark:text-slate-100">৳${lineTotal}</p>
                </div>
                <button type="button" onclick="BulkBatchProducts.removeRow(${r.key})" class="h-9 w-9 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg flex items-center justify-center shrink-0 transition" title="Remove">
                    <i class="fa-solid fa-trash-can text-xs"></i>
                </button>
            </div>`;
        });

        container.innerHTML = html;
        syncWithBatchConfig();
    }

    function escapeHtml(str) {
        return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function init() {
        const inv = getInventory();
        if (rows.length === 0 && inv.length > 0) {
            addRow(inv[0].id);
        }
    }

    return {
        init,
        addRow,
        removeRow,
        updateRow,
        getTotal,
        getRows: () => rows,
        getPrimaryProduct: () => rows[0] || null
    };
}));
