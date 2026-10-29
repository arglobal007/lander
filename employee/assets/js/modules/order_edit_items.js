/**
 * Employee Order Edit - Product Items & Live Recalculation Engine
 * Handles dynamic product rows, custom items, touch stepper quantities, and shipping fee calculation.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const OrderEditItems = {
        stepEditQty(btn, delta) {
            const input = btn.closest('.edit-item-row')?.querySelector('.edit-prod-qty');
            if (input) {
                input.value = Math.max(1, (parseInt(input.value, 10) || 1) + delta);
                this.recalcEditOrderTotal();
            }
        },

        addEditProductRow(item = null) {
            const container = document.getElementById('editProductRows');
            if (!container) return;
            const products = window.MANUAL_ORDER_PRODUCTS || [];
            const isCustom = !item || item.product_id === 0 || !products.some(p => p.id === item.product_id);
            const initialPrice = item ? Number(item.price || 0) : (products.length > 0 ? Number(products[0].price || 0) : 0);
            const initialQty = item ? Math.max(1, Number(item.quantity || 1)) : 1, initialName = item ? String(item.name || '') : '';

            const row = document.createElement('div');
            row.className = 'edit-item-row bg-white dark:bg-slate-900 p-2 sm:p-2.5 rounded-xl border border-amber-200/90 dark:border-slate-700 shadow-2xs space-y-1 sm:space-y-1.5';
            const optionsHtml = products.map(p => `<option value="${p.id}" data-price="${p.price}" data-name="${(p.name || '').replace(/"/g, '&quot;')}" ${(!isCustom && item && item.product_id === p.id) ? 'selected' : ''}>${p.name} (৳${Number(p.price).toLocaleString()})</option>`).join('') + `<option value="custom" ${isCustom ? 'selected' : ''}>➕ কাস্টম / ডেমো পণ্য (Custom Item)</option>`;

            row.innerHTML = `<div class="grid grid-cols-12 gap-1.5 sm:gap-2 items-center">
                <div class="col-span-12 sm:col-span-6"><select onchange="onEditProductSelectChange(this)" aria-label="পণ্য নির্বাচন করুন" class="edit-prod-select w-full px-2 sm:px-2.5 py-1.5 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-semibold bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 focus:outline-none">${optionsHtml}</select><div class="edit-custom-box mt-1.5 ${isCustom ? '' : 'hidden'}"><input type="text" value="${initialName.replace(/"/g, '&quot;')}" aria-label="কাস্টম পণ্যের নাম" placeholder="কাস্টম পণ্যের নাম লিখুন" class="edit-custom-name w-full px-2.5 py-1 border border-orange-300 dark:border-orange-500 rounded-lg text-xs font-bold text-orange-950 dark:text-orange-200 bg-orange-50/40 dark:bg-slate-800 focus:bg-white dark:focus:bg-slate-900 focus:outline-none"></div></div>
                <div class="col-span-6 sm:col-span-3 flex items-center border border-slate-300 dark:border-slate-700 rounded-lg bg-slate-50 dark:bg-slate-800 p-0.5"><button type="button" onclick="stepEditQty(this, -1)" class="w-6 h-6 sm:w-7 sm:h-7 bg-white dark:bg-slate-700 hover:bg-rose-50 dark:hover:bg-rose-950/60 text-slate-700 dark:text-slate-200 hover:text-rose-600 rounded flex items-center justify-center font-bold text-sm shadow-2xs active:scale-95 transition" title="১টি কমান">−</button><input type="number" value="${initialQty}" min="1" aria-label="পরিমাণ" oninput="recalcEditOrderTotal()" title="পরিমাণ" class="edit-prod-qty w-10 flex-1 px-1 py-1 text-center font-black text-xs bg-transparent text-slate-900 dark:text-white focus:outline-none"><button type="button" onclick="stepEditQty(this, 1)" class="w-6 h-6 sm:w-7 sm:h-7 bg-white dark:bg-slate-700 hover:bg-emerald-50 dark:hover:bg-emerald-950/60 text-slate-700 dark:text-slate-200 hover:text-emerald-600 rounded flex items-center justify-center font-bold text-sm shadow-2xs active:scale-95 transition" title="১টি বাড়ান">+</button></div>
                <div class="col-span-4 sm:col-span-2"><input type="number" value="${initialPrice}" min="0" aria-label="একক মূল্য" oninput="recalcEditOrderTotal()" title="একক মূল্য" class="edit-prod-price w-full px-2 py-1.5 border border-slate-300 dark:border-slate-700 rounded-lg text-xs font-bold text-right text-slate-900 dark:text-white bg-white dark:bg-slate-800"></div>
                <div class="col-span-2 sm:col-span-1 text-right flex items-center justify-end"><button type="button" onclick="removeEditProductRow(this)" class="w-7 h-7 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/60 inline-flex items-center justify-center transition" title="মুছুন"><i class="fas fa-trash-alt text-xs"></i></button></div>
            </div><div class="flex justify-between items-center text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400 border-t border-slate-100 dark:border-slate-800 pt-1"><span>সাবটোটাল:</span><strong class="edit-line-total font-mono font-bold text-slate-800 dark:text-slate-200">৳0</strong></div>`;
            container.appendChild(row);
            this.recalcEditOrderTotal();
        },

        onEditProductSelectChange(selectEl) {
            const row = selectEl.closest('.edit-item-row');
            if (!row) return;
            const isCustom = (selectEl.value === 'custom'), customBox = row.querySelector('.edit-custom-box');
            if (customBox) {
                customBox.classList.toggle('hidden', !isCustom);
                if (isCustom) customBox.querySelector('.edit-custom-name')?.focus();
            }
            if (!isCustom) {
                const priceInput = row.querySelector('.edit-prod-price');
                if (priceInput) priceInput.value = Number(selectEl.options[selectEl.selectedIndex]?.getAttribute('data-price') || 0);
            }
            this.recalcEditOrderTotal();
        },

        removeEditProductRow(btn) {
            const container = document.getElementById('editProductRows');
            if (!container || container.querySelectorAll('.edit-item-row').length <= 1) {
                if (typeof window.showToast === 'function') window.showToast('অন্তত একটি পণ্য থাকতে হবে', 'error');
                return;
            }
            btn.closest('.edit-item-row')?.remove();
            this.recalcEditOrderTotal();
        },

        setEditDeliveryFee(amount) {
            const el = document.getElementById('editShippingCharge');
            if (el) el.value = amount;
            this.recalcEditOrderTotal();
        },

        recalcEditOrderTotal() {
            let subtotal = 0;
            document.querySelectorAll('#editProductRows .edit-item-row').forEach(row => {
                const qty = Math.max(1, Number(row.querySelector('.edit-prod-qty')?.value || 1)), price = Math.max(0, Number(row.querySelector('.edit-prod-price')?.value || 0));
                const lineTotal = qty * price;
                subtotal += lineTotal;
                const lineEl = row.querySelector('.edit-line-total');
                if (lineEl) lineEl.textContent = '৳' + lineTotal.toLocaleString('en-IN');
            });

            const shipping = Math.max(0, Number(document.getElementById('editShippingCharge')?.value || 0)), discount = Math.max(0, Number(document.getElementById('editDiscountAmount')?.value || 0));
            const total = Math.max(0, subtotal + shipping - discount), fmt = n => '৳' + n.toLocaleString('en-IN');
            const subDisplay = document.getElementById('editSubtotalDisplay');
            const delDisplay = document.getElementById('editDeliveryDisplay');
            const disDisplay = document.getElementById('editDiscountDisplay');
            const totDisplay = document.getElementById('editTotalDisplay');

            if (subDisplay) subDisplay.textContent = fmt(subtotal);
            if (delDisplay) delDisplay.textContent = shipping <= 0 ? 'ফ্রি (৳০)' : '+' + fmt(shipping);
            if (disDisplay) disDisplay.textContent = discount <= 0 ? '-৳০' : '-' + fmt(discount);
            if (totDisplay) totDisplay.textContent = fmt(total);
            return { subtotal, shipping, discount, total };
        }
    };

    window.OrderEditItems = OrderEditItems;
})(window);
