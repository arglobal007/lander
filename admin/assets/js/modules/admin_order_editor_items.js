/**
 * Admin Order Editor - Items & Total Calculation Helper
 * Handles dynamic product rows, custom manual items, sizes, pricing recalculation, and order info clipboard export.
 * Strictly < 200 lines (FAANG Modular Rule 3 Compliant).
 * @package Khajurabazar
 * @version 3.863.0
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
        const initialSize = item ? String(item.size || '') : '';

        const row = document.createElement('div');
        row.className = 'admin-edit-item-row bg-white p-2.5 rounded-xl border border-amber-200/90 shadow-2xs space-y-1.5';

        const pantProds = [], btnProds = [], padProds = [], otherProds = [];
        products.forEach(p => {
            const n = (p.name || '').toLowerCase();
            if (n.includes('প্যান্ট') || n.includes('pant')) pantProds.push(p);
            else if (n.includes('বাটন') || n.includes('button') || n.includes('ডিএলজি') || n.includes('dlg')) btnProds.push(p);
            else if (n.includes('প্যাড') || n.includes('pad')) padProds.push(p);
            else otherProds.push(p);
        });

        const renderGrp = (label, prods) => {
            if (!prods.length) return '';
            return `<optgroup label="${label}">${prods.map(p => {
                const isSel = (!isCustom && item && item.product_id === p.id);
                return `<option value="${p.id}" data-price="${p.price}" data-name="${(p.name || '').replace(/"/g, '&quot;')}" ${isSel ? 'selected' : ''}>${p.name} (৳${Number(p.price).toLocaleString()})</option>`;
            }).join('')}</optgroup>`;
        };

        let optionsHtml = '';
        optionsHtml += renderGrp('🩲 প্যান্ট ডায়াপার প্যাকেজ (Pant Diapers)', pantProds);
        optionsHtml += renderGrp('🔘 ডিএলজি বাটন ডায়াপার (DGL Button Diapers)', btnProds);
        optionsHtml += renderGrp('🧻 ডায়াপার প্যাড (Diaper Pads)', padProds);
        optionsHtml += renderGrp('📦 অন্যান্য রেডি পণ্য (Other Products)', otherProds);
        optionsHtml += `<option value="custom" ${isCustom ? 'selected' : ''}>✏️ কাস্টম / ম্যানুয়াল আইটেম (Custom Item)</option>`;

        row.innerHTML = `
            <div class="flex items-center gap-2">
                <select class="admin-edit-prod-select flex-1 px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white font-medium text-xs focus:ring-2 focus:ring-orange-400" aria-label="পণ্য নির্বাচন করুন">${optionsHtml}</select>
                <button type="button" onclick="this.closest('.admin-edit-item-row').remove(); recalcAdminEditOrderTotal();" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 flex items-center justify-center transition shrink-0 cursor-pointer" title="Remove Item"><i class="fa-solid fa-trash text-xs"></i></button>
            </div>
            <div class="admin-custom-name-wrap ${isCustom ? '' : 'hidden'} space-y-1">
                <div class="flex items-center gap-1 flex-wrap text-[10px]">
                    <span class="text-slate-400 font-bold uppercase">কুইক চিপস:</span>
                    <button type="button" onclick="this.closest('.admin-edit-item-row').querySelector('.admin-edit-custom-name').value='প্যান্ট ডায়াপার'; recalcAdminEditOrderTotal();" class="px-2 py-0.5 rounded-full bg-orange-100 hover:bg-orange-200 text-orange-800 font-semibold cursor-pointer">🩲 প্যান্ট ডায়াপার</button>
                    <button type="button" onclick="this.closest('.admin-edit-item-row').querySelector('.admin-edit-custom-name').value='ডিএলজি বাটন ডায়াপার'; recalcAdminEditOrderTotal();" class="px-2 py-0.5 rounded-full bg-teal-100 hover:bg-teal-200 text-teal-800 font-semibold cursor-pointer">🔘 বাটন ডায়াপার</button>
                    <button type="button" onclick="this.closest('.admin-edit-item-row').querySelector('.admin-edit-custom-name').value='২ পিস ডায়াপার প্যাড'; this.closest('.admin-edit-item-row').querySelector('.admin-edit-prod-price').value='100'; this.closest('.admin-edit-item-row').querySelector('.admin-edit-prod-size').value=''; recalcAdminEditOrderTotal();" class="px-2 py-0.5 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-800 font-semibold cursor-pointer">🧻 ২ পিস প্যাড (৳১০০)</button>
                    <button type="button" onclick="this.closest('.admin-edit-item-row').querySelector('.admin-edit-custom-name').value='৩ পিস ডায়াপার প্যাড'; this.closest('.admin-edit-item-row').querySelector('.admin-edit-prod-price').value='150'; this.closest('.admin-edit-item-row').querySelector('.admin-edit-prod-size').value=''; recalcAdminEditOrderTotal();" class="px-2 py-0.5 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-800 font-semibold cursor-pointer">🧻 ৩ পিস প্যাড (৳১৫০)</button>
                </div>
                <input type="text" class="admin-edit-custom-name w-full px-2.5 py-1 border border-amber-300 rounded-lg bg-amber-50/40 text-xs font-semibold" aria-label="কাস্টম পণ্যের নাম" placeholder="পণ্যের নাম টাইপ করুন (যেমন: ২ পিস প্যান্ট ডায়াপার / এক্সট্রা প্যাড)" value="${initialName.replace(/"/g, '&quot;')}">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-0.5 items-center">
                <div class="flex items-center gap-1 min-w-0">
                    <span class="text-[10px] text-slate-500 font-semibold shrink-0">সাইজ:</span>
                    <select class="admin-edit-prod-size w-full min-w-0 px-1.5 py-1 border border-slate-300 rounded-lg text-xs font-bold bg-white text-slate-800" onchange="recalcAdminEditOrderTotal()">
                        <option value="" ${initialSize === '' ? 'selected' : ''}>None / প্যাড</option>
                        <option value="S" ${initialSize === 'S' ? 'selected' : ''}>S (০-৪ কেজি)</option>
                        <option value="M" ${initialSize === 'M' ? 'selected' : ''}>M (৪-৮ কেজি)</option>
                        <option value="L" ${initialSize === 'L' ? 'selected' : ''}>L (৮-১২ কেজি)</option>
                        <option value="XL" ${initialSize === 'XL' ? 'selected' : ''}>XL (১২-১৬ কেজি)</option>
                        <option value="XXL" ${initialSize === 'XXL' ? 'selected' : ''}>XXL (১৬+ কেজি)</option>
                        <option value="Free" ${initialSize === 'Free' ? 'selected' : ''}>Free</option>
                    </select>
                </div>
                <div class="flex items-center gap-1 min-w-0">
                    <span class="text-[10px] text-slate-500 font-semibold shrink-0">পিস:</span>
                    <input type="number" class="admin-edit-prod-qty w-full min-w-0 px-1.5 py-1 border border-slate-300 rounded-lg font-bold text-center text-xs" aria-label="পণ্যের পরিমাণ" min="1" value="${initialQty}" oninput="recalcAdminEditOrderTotal()">
                </div>
                <div class="flex items-center gap-1 min-w-0">
                    <span class="text-[10px] text-slate-500 font-semibold shrink-0">রেট: ৳</span>
                    <input type="number" style="min-width: 76px;" class="admin-edit-prod-price w-full min-w-0 px-2 py-1 border border-slate-300 rounded-lg font-bold text-right text-xs" aria-label="পণ্যের মূল্য" min="0" value="${initialPrice}" oninput="recalcAdminEditOrderTotal()">
                </div>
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
        recalcAdminEditOrderTotal();
    }

    function addAdminEditManualItemRow(name = '', size = '', qty = 1, price = 0) {
        addAdminEditProductRow({
            product_id: 0,
            name: name,
            size: size,
            quantity: qty,
            price: price
        });
        const container = $('adminEditProductRows');
        if (container) {
            const lastRow = container.lastElementChild;
            if (lastRow) {
                const nameInput = lastRow.querySelector('.admin-edit-custom-name');
                if (nameInput) {
                    nameInput.value = name;
                    nameInput.focus();
                }
                const sizeSelect = lastRow.querySelector('.admin-edit-prod-size');
                if (sizeSelect && size) sizeSelect.value = size;
            }
        }
        recalcAdminEditOrderTotal();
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
        const note = $('adminEditCustomerNote')?.value?.trim() || '';
        const { total } = recalcAdminEditOrderTotal();

        const lines = [name, phone, addr];
        document.querySelectorAll('#adminEditProductRows .admin-edit-item-row').forEach(row => {
            const sel = row.querySelector('.admin-edit-prod-select'), qty = Number(row.querySelector('.admin-edit-prod-qty')?.value || 1);
            const isCustom = sel?.value === 'custom';
            let pName = isCustom ? (row.querySelector('.admin-edit-custom-name')?.value?.trim() || 'Item') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
            const itemSize = row.querySelector('.admin-edit-prod-size')?.value?.trim() || '';
            if (itemSize && !pName.includes(itemSize)) pName += ` [সাইজ: ${itemSize}]`;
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
        addAdminEditManualItemRow,
        setAdminEditDeliveryFee,
        recalcAdminEditOrderTotal,
        copyAdminEditOrderInfo
    };

    window.addAdminEditProductRow = addAdminEditProductRow;
    window.addAdminEditManualItemRow = addAdminEditManualItemRow;
    window.setAdminEditDeliveryFee = setAdminEditDeliveryFee;
    window.recalcAdminEditOrderTotal = recalcAdminEditOrderTotal;
    window.copyAdminEditOrderInfo = copyAdminEditOrderInfo;
})(window);
