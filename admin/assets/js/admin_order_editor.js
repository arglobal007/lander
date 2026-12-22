/**
 * Admin Order Editor & Manual Order Manager
 * FAANG-Grade Modular Engine - Strictly < 225 lines (Rule 3 compliant)
 */

window._currentAdminEditingOrder = null;
const _el = (id) => document.getElementById(id);

function openAdminEditOrderModal(orderId) {
    const modal = _el('adminOrderEditModal');
    if (!modal) return;

    _el('adminEditOrderId').value = orderId;
    _el('adminEditOrderTitle').textContent = `Edit Order #${orderId}`;
    _el('adminEditOrderSubtitle').textContent = 'Loading order data...';
    _el('adminEditProductRows').innerHTML = '<div class="text-center py-4 text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Loading items...</div>';
    modal.classList.remove('hidden');
    modal.classList.add('flex');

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
            _el('adminEditOrderTitle').textContent = `Edit Order #${o.order_number || o.id}`;
            _el('adminEditOrderSubtitle').textContent = `${o.landing_title || 'Storefront'} • ${o.order_date || ''}`;
            _el('adminEditCustomerName').value = o.customer_name || '';
            _el('adminEditCustomerPhone').value = o.customer_phone || '';
            _el('adminEditShippingAddress').value = o.clean_shipping_address || o.shipping_address || '';
            _el('adminEditCustomerSize').value = o.customer_size || '';
            _el('adminEditCustomerColor').value = o.customer_color || '';
            _el('adminEditCustomerNote').value = o.customer_note || '';

            const isEx = Boolean(Number(o.is_exchange || 0));
            if (_el('adminEditIsExchange')) _el('adminEditIsExchange').checked = isEx;
            if (_el('adminEditExchangeNote')) _el('adminEditExchangeNote').value = o.exchange_note || '';
            toggleAdminEditExchangeBox(isEx);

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

            _el('adminEditShippingCharge').value = shipFee;
            _el('adminEditDiscountAmount').value = Number(o.discount_amount || 0);

            const statusEl = _el('adminEditOrderStatus');
            if (statusEl) {
                const normSt = (o.status || '').toLowerCase();
                const stMap = { pending: 'new', new: 'new', confirmed: 'processing', processing: 'processing', hold: 'on_hold', on_hold: 'on_hold', cancelled: 'canceled', canceled: 'canceled' };
                statusEl.value = stMap[normSt] || 'processing';
            }

            const rowsContainer = _el('adminEditProductRows');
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

function toggleAdminEditExchangeBox(checked) {
    const isChk = (typeof checked === 'boolean') ? checked : Boolean(_el('adminEditIsExchange')?.checked);
    const box = _el('adminEditExchangeNoteBox');
    const badge = _el('adminEditExchangeBadge');
    if (box) box.classList.toggle('hidden', !isChk);
    if (badge) badge.classList.toggle('hidden', !isChk);
}

function closeAdminEditModal() {
    const modal = _el('adminOrderEditModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    window._currentAdminEditingOrder = null;
}

function addAdminEditProductRow(item = null) {
    return window.AdminOrderEditorItems?.addAdminEditProductRow(item);
}

function setAdminEditDeliveryFee(fee) {
    return window.AdminOrderEditorItems?.setAdminEditDeliveryFee(fee);
}

function recalcAdminEditOrderTotal() {
    return window.AdminOrderEditorItems?.recalcAdminEditOrderTotal() || { subtotal: 0, shipping: 0, discount: 0, total: 0 };
}

function saveAdminEditOrder() {
    const orderId = Number(_el('adminEditOrderId')?.value || 0);
    const name = _el('adminEditCustomerName')?.value?.trim() || '';
    const phone = (_el('adminEditCustomerPhone')?.value?.trim() || '').replace(/\D+/g, '');
    const address = _el('adminEditShippingAddress')?.value?.trim() || '';

    if (!name || phone.length < 11 || !address) return alert('Customer name, 11-digit phone number, and address are required.');

    const items = [];
    document.querySelectorAll('#adminEditProductRows .admin-edit-item-row').forEach(row => {
        const sel = row.querySelector('.admin-edit-prod-select');
        const isCustom = sel?.value === 'custom';
        const qty = Math.max(1, Number(row.querySelector('.admin-edit-prod-qty')?.value || 1));
        const price = Math.max(0, Number(row.querySelector('.admin-edit-prod-price')?.value || 0));
        const pName = isCustom ? (row.querySelector('.admin-edit-custom-name')?.value?.trim() || 'Custom Item') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
        const pid = isCustom ? 0 : Number(sel?.value || 0);
        const itemSize = row.querySelector('.admin-edit-prod-size')?.value?.trim() || '';
        if (pName) items.push({ product_id: pid, name: pName, size: itemSize, quantity: qty, price: price });
    });

    if (items.length === 0) return alert('Please add at least one product.');

    const payload = {
        action: 'edit_order',
        csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || (window._adminCsrfToken || ''),
        order_id: orderId, customer_name: name, customer_phone: phone, shipping_address: address,
        size: _el('adminEditCustomerSize')?.value?.trim() || '', color: _el('adminEditCustomerColor')?.value?.trim() || '',
        note: _el('adminEditCustomerNote')?.value?.trim() || '',
        is_exchange: _el('adminEditIsExchange')?.checked ? 1 : 0,
        exchange_note: _el('adminEditExchangeNote')?.value?.trim() || '',
        shipping_charge: Number(_el('adminEditShippingCharge')?.value || 0),
        discount_amount: Number(_el('adminEditDiscountAmount')?.value || 0),
        status: _el('adminEditOrderStatus')?.value || 'processing', items: items
    };

    const submitBtn = _el('adminEditSubmitBtn'), origHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...'; }

    fetch('orders_api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })
    .then(r => r.json())
    .then(d => {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origHtml; }
        if (d.success) {
            closeAdminEditModal();
            const normSt = String(payload.status || '').toLowerCase();
            if (normSt === 'processing' || normSt === 'confirmed') {
                const state = window.OrdersHub?.state;
                const existing = state?.orders?.find(o => Number(o.id) === Number(orderId)) || window._currentAdminEditingOrder || {};
                window.OrdersHub?.SharedState?.retainOrder?.(orderId, {
                    ...existing,
                    customer_name: name,
                    customer_phone: phone,
                    shipping_address: address,
                    status: 'processing',
                    total_amount: _el('adminEditTotalDisplay')?.textContent || existing.total_amount || '৳ 0.00'
                });
            }
            if (window.OrdersHub?.showToast) window.OrdersHub.showToast('Order saved successfully.', 'success');
            if (typeof window.OrdersHub?.refreshOrders === 'function') {
                window.OrdersHub.refreshOrders({ silent: true, force: true });
            } else if (typeof window.refreshOrders === 'function') {
                window.refreshOrders({ silent: true, force: true });
            }
        } else { alert(d.message || 'Update failed.'); }
    })
    .catch(() => {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = origHtml; }
        alert('Server communication error.');
    });
}

function copyAdminEditOrderInfo(btn = null) {
    return window.AdminOrderEditorItems?.copyAdminEditOrderInfo(btn);
}
