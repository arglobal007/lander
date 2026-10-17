/**
 * Admin Order Editor & Manual Order Manager
 * FAANG-Grade Modular Engine - Strictly < 225 lines (Rule 3 compliant)
 */

window._currentAdminEditingOrder = null;
const $ = (id) => document.getElementById(id);

function openAdminEditOrderModal(orderId) {
    const modal = $('adminOrderEditModal');
    if (!modal) return;

    $('adminEditOrderId').value = orderId;
    $('adminEditOrderTitle').textContent = `Edit Order #${orderId}`;
    $('adminEditOrderSubtitle').textContent = 'Loading order data...';
    $('adminEditProductRows').innerHTML = '<div class="text-center py-4 text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Loading items...</div>';
    modal.classList.remove('hidden');

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || (window._adminCsrfToken || '');
    fetch('orders_api.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'details', order_id: Number(orderId), csrf_token: csrf })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success && d.order) {
            const o = d.order;
            window._currentAdminEditingOrder = o;
            $('adminEditOrderTitle').textContent = `Edit Order #${o.order_number || o.id}`;
            $('adminEditOrderSubtitle').textContent = `${o.landing_title || 'Storefront'} • ${o.order_date || ''}`;
            $('adminEditCustomerName').value = o.customer_name || '';
            $('adminEditCustomerPhone').value = o.customer_phone || '';
            $('adminEditShippingAddress').value = o.clean_shipping_address || o.shipping_address || '';
            $('adminEditCustomerSize').value = o.customer_size || '';
            $('adminEditCustomerColor').value = '';
            $('adminEditCustomerNote').value = o.customer_note || '';

            let shipFee = 60;
            const dLabel = String(o.delivery_label || '');
            if (dLabel.includes('120') || dLabel.includes('১২০')) shipFee = 120;
            else if (dLabel.includes('130') || dLabel.includes('১৩০')) shipFee = 130;
            else if (dLabel.includes('70') || dLabel.includes('৭০')) shipFee = 70;
            else if (dLabel.includes('60') || dLabel.includes('৬০')) shipFee = 60;
            else if (dLabel.includes('ফ্রি') || dLabel.includes('৳০') || dLabel.includes('৳0') || dLabel === '0' || dLabel === '০') shipFee = 0;
            else if (Number(o.shipping_cost || 0) > 0) shipFee = Number(o.shipping_cost);
            else if (Number(o.raw_total_amount || 0) > 0 && Array.isArray(d.items) && d.items.length > 0) {
                const diff = Number(o.raw_total_amount) - d.items.reduce((s, it) => s + (Number(it.price || 0) * Number(it.quantity || 1)), 0);
                if (diff >= 0) shipFee = diff;
            }

            $('adminEditShippingCharge').value = shipFee;
            $('adminEditDiscountAmount').value = Number(o.discount_amount || 0);

            const statusEl = $('adminEditOrderStatus');
            if (statusEl) {
                const normSt = (o.status || '').toLowerCase();
                statusEl.value = (normSt === 'new' || normSt === 'pending') ? 'pending' : (normSt || 'processing');
            }

            const rowsContainer = $('adminEditProductRows');
            rowsContainer.innerHTML = '';
            if (d.items && d.items.length > 0) d.items.forEach(it => addAdminEditProductRow(it));
            else addAdminEditProductRow(null);
            recalcAdminEditOrderTotal();
        } else {
            alert(d.message || 'Unable to load order details');
            closeAdminEditModal();
        }
    })
    .catch(() => { alert('Network error while loading order'); closeAdminEditModal(); });
}

function closeAdminEditModal() {
    $('adminOrderEditModal')?.classList.add('hidden');
    window._currentAdminEditingOrder = null;
}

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
            <select class="admin-edit-prod-select flex-1 px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white font-medium text-xs focus:ring-2 focus:ring-orange-400">${optionsHtml}</select>
            <button type="button" onclick="this.closest('.admin-edit-item-row').remove(); recalcAdminEditOrderTotal();" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 flex items-center justify-center transition shrink-0 cursor-pointer" title="Remove Item"><i class="fa-solid fa-trash text-xs"></i></button>
        </div>
        <div class="admin-custom-name-wrap ${isCustom ? '' : 'hidden'}">
            <input type="text" class="admin-edit-custom-name w-full px-2.5 py-1 border border-amber-300 rounded-lg bg-amber-50/40 text-xs" placeholder="Custom product name" value="${initialName.replace(/"/g, '&quot;')}">
        </div>
        <div class="grid grid-cols-2 gap-2 pt-0.5">
            <div class="flex items-center gap-1.5"><span class="text-[11px] text-slate-500 font-semibold shrink-0">Qty:</span><input type="number" class="admin-edit-prod-qty w-full px-2 py-1 border border-slate-300 rounded-lg font-bold text-center text-xs" min="1" value="${initialQty}" oninput="recalcAdminEditOrderTotal()"></div>
            <div class="flex items-center gap-1.5"><span class="text-[11px] text-slate-500 font-semibold shrink-0">Price: ৳</span><input type="number" class="admin-edit-prod-price w-full px-2 py-1 border border-slate-300 rounded-lg font-bold text-right text-xs" min="0" value="${initialPrice}" oninput="recalcAdminEditOrderTotal()"></div>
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

    $('adminEditSubtotalDisplay').textContent = '৳' + subtotal.toLocaleString();
    $('adminEditDeliveryDisplay').textContent = shipping <= 0 ? 'Free (৳0)' : '+৳' + shipping.toLocaleString();
    $('adminEditDiscountDisplay').textContent = discount <= 0 ? '-৳0' : '-৳' + discount.toLocaleString();
    $('adminEditTotalDisplay').textContent = '৳' + total.toLocaleString();

    return { subtotal, shipping, discount, total };
}

function saveAdminEditOrder() {
    const orderId = Number($('adminEditOrderId')?.value || 0);
    const name = $('adminEditCustomerName')?.value?.trim() || '';
    const phone = ($('adminEditCustomerPhone')?.value?.trim() || '').replace(/\D+/g, '');
    const address = $('adminEditShippingAddress')?.value?.trim() || '';

    if (!name || phone.length < 11 || !address) return alert('Customer name, 11-digit phone number, and address are required.');

    const items = [];
    document.querySelectorAll('#adminEditProductRows .admin-edit-item-row').forEach(row => {
        const sel = row.querySelector('.admin-edit-prod-select');
        const isCustom = sel?.value === 'custom';
        const qty = Math.max(1, Number(row.querySelector('.admin-edit-prod-qty')?.value || 1));
        const price = Math.max(0, Number(row.querySelector('.admin-edit-prod-price')?.value || 0));
        const pName = isCustom ? (row.querySelector('.admin-edit-custom-name')?.value?.trim() || 'Custom Item') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
        const pid = isCustom ? 0 : Number(sel?.value || 0);
        if (pName) items.push({ product_id: pid, name: pName, quantity: qty, price: price });
    });

    if (items.length === 0) return alert('Please add at least one product.');

    const payload = {
        action: 'edit_order',
        csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || (window._adminCsrfToken || ''),
        order_id: orderId, customer_name: name, customer_phone: phone, shipping_address: address,
        size: $('adminEditCustomerSize')?.value?.trim() || '', color: $('adminEditCustomerColor')?.value?.trim() || '',
        note: $('adminEditCustomerNote')?.value?.trim() || '',
        shipping_charge: Number($('adminEditShippingCharge')?.value || 0),
        discount_amount: Number($('adminEditDiscountAmount')?.value || 0),
        status: $('adminEditOrderStatus')?.value || 'processing', items: items
    };

    const submitBtn = $('adminEditSubmitBtn'), origHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...'; }

    fetch('orders_api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
    .then(r => r.json())
    .then(d => {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origHtml; }
        if (d.success) {
            closeAdminEditModal();
            if (typeof window.refreshOrders === 'function') window.refreshOrders({ silent: true });
        } else { alert(d.message || 'Update failed.'); }
    })
    .catch(() => {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origHtml; }
        alert('Server communication error.');
    });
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
        const pName = isCustom ? (row.querySelector('.admin-edit-custom-name')?.value?.trim() || 'Item') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
        lines.push(`${pName} × ${qty}`);
    });
    lines.push(`COD: ৳${total.toLocaleString()}`);
    if (note) lines.push(`Note: ${note}`);

    navigator.clipboard.writeText(lines.filter(Boolean).join('\n')).then(() => {
        if (btn) {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i> Copied!';
            setTimeout(() => { btn.innerHTML = orig; }, 1500);
        }
    });
}
