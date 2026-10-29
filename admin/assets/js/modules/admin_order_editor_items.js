/**
 * Admin Order Editor - Items & Total Calculation Helper
 * Handles dynamic product rows, custom items, pricing recalculation, and order info clipboard export.
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const $ = (id) => document.getElementById(id);

    function addAdminEditProductRow(item = null) {
        const container = $('adminEditProductRows');
        if (!container) return;

        const products = window._adminManualProducts || [];
        const isCustom = !item || item.product_id === 0 || !products.some(p => p.id === item.product_id);
        const initialPrice = item ? Number(item.price || 0) : (products.length > 0 ? Number(products[0].price || 0) : 0);
        const initialQty = item ? Math.max(1, Number(item.quantity || 1)) : 1;
        const initialName = item ? String(item.name || item.product_name || '') : '';

        const row = document.createElement('div');
        row.className = 'admin-edit-item-row bg-white p-2.5 rounded-xl border border-amber-200/90 shadow-2xs space-y-1.5';

        let optionsHtml = products.map(p => {
            const isSel = (!isCustom && item && item.product_id === p.id);
            return `<option value="${p.id}" data-price="${p.price}" data-name="${(p.name || '').replace(/"/g, '&quot;')}" ${isSel ? 'selected' : ''}>${p.name} (৳${Number(p.price).toLocaleString()})</option>`;
        }).join('');
        optionsHtml += `<option value="custom" ${isCustom ? 'selected' : ''}>➕ Custom / Other Product</option>`;

        row.innerHTML = `
            <div class="flex items-center gap-2">
                <select class="admin-edit-prod-select flex-1 px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white font-medium text-xs focus:ring-2 focus:ring-orange-400" aria-label="পণ্য নির্বাচন করুন">${optionsHtml}</select>
                <button type="button" onclick="this.closest('.admin-edit-item-row').remove(); recalcAdminEditOrderTotal();" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 flex items-center justify-center transition shrink-0 cursor-pointer" title="Remove Item"><i class="fa-solid fa-trash text-xs"></i></button>
            </div>
            <div class="admin-custom-name-wrap ${isCustom ? '' : 'hidden'}">
                <input type="text" class="admin-edit-custom-name w-full px-2.5 py-1 border border-amber-300 rounded-lg bg-amber-50/40 text-xs" aria-label="কাস্টম পণ্যের নাম" placeholder="Custom product name" value="${initialName.replace(/"/g, '&quot;')}">
            </div>
            <div class="grid grid-cols-2 gap-2 pt-0.5">
                <div class="flex items-center gap-1.5"><span class="text-[11px] text-slate-500 font-semibold shrink-0">Qty:</span><input type="number" class="admin-edit-prod-qty w-full px-2 py-1 border border-slate-300 rounded-lg font-bold text-center text-xs" aria-label="পণ্যের পরিমাণ" min="1" value="${initialQty}" oninput="recalcAdminEditOrderTotal()"></div>
                <div class="flex items-center gap-1.5"><span class="text-[11px] text-slate-500 font-semibold shrink-0">Price: ৳</span><input type="number" class="admin-edit-prod-price w-full px-2 py-1 border border-slate-300 rounded-lg font-bold text-right text-xs" aria-label="পণ্যের মূল্য" min="0" value="${initialPrice}" oninput="recalcAdminEditOrderTotal()"></div>
            </div>`;

        const selectEl = row.querySelector('.admin-edit-prod-select'), customWrap = row.querySelector('.admin-custom-name-wrap'), priceEl = row.querySelector('.admin-edit-prod-price');
        selectEl.addEventListener('change', () => {
            if (selectEl.value === 'custom') {
                customWrap.classList.remove('hidden');
            } else {
                customWrap.classList.add('hidden');
                priceEl.value = selectEl.options[selectEl.selectedIndex].getAttribute('data-price') || 0;
            }
            recalcAdminEditOrderTotal();
        });
        container.appendChild(row);
    }

    function setAdminEditDeliveryFee(fee) {
        const input = $('adminEditShippingCharge');
        if (input) { input.value = fee; recalcAdminEditOrderTotal(); }
    }

    function recalcAdminEditOrderTotal() {
        let subtotal = 0;
        document.querySelectorAll('#adminEditProductRows .admin-edit-item-row').forEach(row => {
            const qty = Math.max(1, Number(row.querySelector('.admin-edit-prod-qty')?.value || 1));
            const price = Math.max(0, Number(row.querySelector('.admin-edit-prod-price')?.value || 0));
            subtotal += (qty * price);
        });

        const shipping = Math.max(0, Number($('adminEditShippingCharge')?.value || 0));
        const discount = Math.max(0, Number($('adminEditDiscountAmount')?.value || 0));
        const total = Math.max(0, subtotal + shipping - discount);

        if ($('adminEditSubtotalDisplay')) $('adminEditSubtotalDisplay').textContent = '৳' + subtotal.toLocaleString();
        if ($('adminEditDeliveryDisplay')) $('adminEditDeliveryDisplay').textContent = shipping <= 0 ? 'Free (৳0)' : '+৳' + shipping.toLocaleString();
        if ($('adminEditDiscountDisplay')) $('adminEditDiscountDisplay').textContent = discount <= 0 ? '-৳0' : '-৳' + discount.toLocaleString();
        if ($('adminEditTotalDisplay')) $('adminEditTotalDisplay').textContent = '৳' + total.toLocaleString();

        return { subtotal, shipping, discount, total };
    }

    function copyAdminEditOrderInfo(btn = null) {
        const name = $('adminEditCustomerName')?.value?.trim() || '';
        const phone = ($('adminEditCustomerPhone')?.value?.trim() || '').replace(/\D+/g, '');
        const addr = $('adminEditShippingAddress')?.value?.trim() || '';
        const size = $('adminEditCustomerSize')?.value?.trim() || '';
        const color = $('adminEditCustomerColor')?.value?.trim() || '';
        const note = $('adminEditCustomerNote')?.value?.trim() || '';
        const { total } = recalcAdminEditOrderTotal();

        const lines = [name, phone, addr];
        document.querySelectorAll('#adminEditProductRows .admin-edit-item-row').forEach(row => {
            const sel = row.querySelector('.admin-edit-prod-select'), qty = Number(row.querySelector('.admin-edit-prod-qty')?.value || 1);
            const isCustom = sel?.value === 'custom';
            let pName = isCustom ? (row.querySelector('.admin-edit-custom-name')?.value?.trim() || 'Item') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
            if (size && !pName.includes(size)) pName += ` [সাইজ: ${size}]`;
            if (color && !pName.includes(color)) pName += ` [কালার: ${color}]`;
            lines.push(`${pName} × ${qty}`);
        });
        lines.push(`COD: ৳${total.toLocaleString()}`);
        if (note) lines.push(`নোট: ${note}`);

        const textToCopy = lines.filter(Boolean).join('\n');
        if (typeof window.copyToClipboard === 'function') {
            window.copyToClipboard(textToCopy, btn);
        } else if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(textToCopy).then(() => {
                if (btn) {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i> Copied!';
                    setTimeout(() => { btn.innerHTML = orig; }, 1500);
                }
            });
        }
    }

    window.AdminOrderEditorItems = {
        addAdminEditProductRow,
        setAdminEditDeliveryFee,
        recalcAdminEditOrderTotal,
        copyAdminEditOrderInfo
    };

    window.addAdminEditProductRow = addAdminEditProductRow;
    window.setAdminEditDeliveryFee = setAdminEditDeliveryFee;
    window.recalcAdminEditOrderTotal = recalcAdminEditOrderTotal;
    window.copyAdminEditOrderInfo = copyAdminEditOrderInfo;
})(window);
