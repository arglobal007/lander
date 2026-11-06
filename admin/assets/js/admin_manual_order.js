/**
 * Admin Manual Order Entry Manager
 * FAANG-Grade Modular Engine - Strictly < 180 lines
 */

function openManualOrderModal() {
    const modal = document.getElementById('adminManualOrderModal');
    if (!modal) return;
    if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }
    document.body.setAttribute('data-modal-open', 'true');
    const bNav = document.getElementById('vipMobileBottomNav') || document.querySelector('nav.fixed.bottom-0');
    if (bNav) bNav.style.setProperty('display', 'none', 'important');
    document.getElementById('adminMoPhone').value = '';
    document.getElementById('adminMoName').value = '';
    document.getElementById('adminMoAddress').value = '';
    document.getElementById('adminMoShipping').value = '0';
    document.getElementById('adminMoDiscount').value = '0';
    document.getElementById('adminMoNote').value = '';
    const sEl = document.getElementById('adminMoSize'); if (sEl) sEl.value = '';
    const cEl = document.getElementById('adminMoColor'); if (cEl) cEl.value = '';
    const lpEl = document.getElementById('adminMoLandingPage'); if (lpEl) lpEl.value = '0';
    const fbEl = document.getElementById('adminMoFbPage'); if (fbEl) fbEl.value = '0';
    document.getElementById('adminMoTrustBanner').classList.add('hidden');
    if (typeof window.clearAdminMoAiBox === 'function') window.clearAdminMoAiBox();
    
    const rows = document.getElementById('adminMoProductRows');
    rows.innerHTML = '';
    addAdminMoProductRow();
    recalcAdminMoTotal();
    modal.classList.remove('hidden');
}

function closeAdminManualOrderModal() {
    document.getElementById('adminManualOrderModal')?.classList.add('hidden');
    document.body.removeAttribute('data-modal-open');
    const bNav = document.getElementById('vipMobileBottomNav') || document.querySelector('nav.fixed.bottom-0');
    if (bNav) bNav.style.removeProperty('display');
}

function addAdminMoProductRow() {
    const container = document.getElementById('adminMoProductRows');
    if (!container) return;
    const products = window._adminManualProducts || [];
    const row = document.createElement('div');
    row.className = 'admin-mo-row bg-white p-2 rounded-lg border border-amber-200 flex items-center gap-1.5 min-w-0 overflow-hidden';
    
    let opts = products.map(p => `<option value="${p.id}" data-price="${p.price}" data-name="${p.name}">${p.name} (৳${p.price})</option>`).join('');
    row.innerHTML = `
        <select name="manual_product_id[]" class="admin-mo-sel min-w-0 flex-1 truncate border border-gray-300 rounded-lg p-1 text-xs" aria-label="পণ্য নির্বাচন করুন" onchange="this.parentElement.querySelector('.admin-mo-pr').value = this.options[this.selectedIndex].getAttribute('data-price') || 0; recalcAdminMoTotal();">
            ${opts}
        </select>
        <input type="number" name="manual_product_qty[]" class="admin-mo-qty w-11 shrink-0 border border-gray-300 rounded-lg p-1 text-center font-bold text-xs" min="1" value="1" aria-label="পরিমাণ" oninput="recalcAdminMoTotal()">
        <input type="number" name="manual_product_price[]" class="admin-mo-pr w-16 shrink-0 border border-gray-300 rounded-lg p-1 text-right font-bold text-xs" min="0" value="${products[0]?.price || 0}" aria-label="মূল্য" oninput="recalcAdminMoTotal()">
        <button type="button" onclick="this.closest('.admin-mo-row').remove(); recalcAdminMoTotal();" class="text-rose-500 p-1 shrink-0 cursor-pointer" title="মুছুন"><i class="fa-solid fa-trash text-xs"></i></button>
    `;
    container.appendChild(row);
}

function setAdminMoShipping(fee) {
    const el = document.getElementById('adminMoShipping');
    if (el) el.value = 0;
    recalcAdminMoTotal();
}

function recalcAdminMoTotal() {
    let subtotal = 0;
    document.querySelectorAll('#adminMoProductRows .admin-mo-row').forEach(r => {
        const q = Math.max(1, Number(r.querySelector('.admin-mo-qty')?.value || 1));
        const p = Math.max(0, Number(r.querySelector('.admin-mo-pr')?.value || 0));
        subtotal += (q * p);
    });
    const disc = Math.max(0, Number(document.getElementById('adminMoDiscount')?.value || 0));
    const total = Math.max(0, subtotal - disc);

    const subEl = document.getElementById('adminMoSubtotalDisplay');
    if (subEl) subEl.textContent = '৳' + subtotal.toLocaleString();
    const totEl = document.getElementById('adminMoTotalDisplay');
    if (totEl) totEl.textContent = '৳' + total.toLocaleString();
}

function onAdminMoPhoneInput(phone) {
    const raw = phone.replace(/\D+/g, '');
    if (raw.length === 11) {
        const banner = document.getElementById('adminMoTrustBanner');
        banner.classList.remove('hidden');
        banner.innerHTML = '<span class="text-xs text-indigo-600 font-semibold"><i class="fa-solid fa-spinner fa-spin mr-1"></i> Checking Courier Trust...</span>';
        fetch('orders_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'check_fraud', phone: raw })
        }).then(r => r.json()).then(d => {
            if (d.success && d.trust) {
                banner.innerHTML = `<div class="p-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
                    <span><i class="fa-solid fa-shield-halved mr-1"></i> Trust: ${d.trust.rate} (${d.trust.delivered}/${d.trust.total})</span>
                    <span class="text-[10px] uppercase">${d.trust.badge}</span>
                </div>`;
            }
        }).catch(() => {});
    }
}

function applyAdminDiaperPack(pcs, price) {
    const targetRow = document.querySelector('#adminMoProductRows .admin-mo-row');
    if (targetRow) {
        const qtyEl = targetRow.querySelector('.admin-mo-qty');
        const prEl = targetRow.querySelector('.admin-mo-pr');
        if (qtyEl) qtyEl.value = pcs;
        if (prEl) prEl.value = (price / pcs).toFixed(2);
        recalcAdminMoTotal();
    }
}

function submitAdminManualOrder() {
    let phone = document.getElementById('adminMoPhone')?.value?.trim().replace(/\D+/g, '') || '';
    if (phone.length === 13 && phone.startsWith('880')) {
        phone = phone.slice(2);
    }
    const name = document.getElementById('adminMoName')?.value?.trim() || '';
    const address = document.getElementById('adminMoAddress')?.value?.trim() || '';
    if (phone.length < 11 || !name || !address) {
        alert('সঠিক ১১ ডিজিটের মোবাইল নম্বর, গ্রাহকের নাম ও ঠিকানা পূরণ করুন।');
        return;
    }
    const items = [];
    document.querySelectorAll('#adminMoProductRows .admin-mo-row').forEach(r => {
        const sel = r.querySelector('.admin-mo-sel');
        const pid = Number(sel?.value || 0);
        const pName = sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product';
        const qty = Math.max(1, Number(r.querySelector('.admin-mo-qty')?.value || 1));
        const price = Math.max(0, Number(r.querySelector('.admin-mo-pr')?.value || 0));
        if (pid > 0) items.push({ product_id: pid, name: pName, quantity: qty, price: price });
    });
    if (items.length === 0) {
        alert('অন্তত ১টি পণ্য নির্বাচন করুন।');
        return;
    }
    const payload = {
        action: 'create_manual_order',
        csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || (window._adminCsrfToken || ''),
        customer_phone: phone,
        customer_name: name,
        shipping_address: address,
        source_landing_page_id: Number(document.getElementById('adminMoLandingPage')?.value || 0),
        fb_page_id: Number(document.getElementById('adminMoFbPage')?.value || 0),
        assigned_employee_id: Number(document.getElementById('adminMoEmployee')?.value || 0),
        branch_id: Number(document.getElementById('adminMoBranch')?.value || 0),
        push_courier: Boolean(document.getElementById('adminMoPushCourier')?.checked),
        courier_provider: document.getElementById('adminMoCourierProvider')?.value || 'pathao',
        status: document.getElementById('adminMoStatus')?.value || 'processing',
        shipping_charge: Number(document.getElementById('adminMoShipping')?.value || 0),
        discount_amount: Number(document.getElementById('adminMoDiscount')?.value || 0),
        note: document.getElementById('adminMoNote')?.value?.trim() || '',
        size: document.getElementById('adminMoSize')?.value?.trim() || '',
        color: document.getElementById('adminMoColor')?.value?.trim() || '',
        items: items
    };
    const btn = document.getElementById('adminMoSubmitBtn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Saving...'; }
    fetch('orders_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then(r => r.json()).then(d => {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> Save Order'; }
        if (d.success) {
            closeAdminManualOrderModal();
            try {
                if (window.OrderSyncBus) {
                    window.OrderSyncBus.broadcast('order_created', { orderId: d.order_id || d.id, order: d.order || null });
                }
            } catch (e) {}
            if (typeof window.refreshOrders === 'function') {
                window.refreshOrders({ silent: true });
            }
        } else {
            alert(d.message || 'Failed to create order.');
        }
    }).catch(() => {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> Save Order'; }
        alert('Server communication error.');
    });
}

// Auto-open order entry modal if URL query specifies new_order=1 or hash #new-order
document.addEventListener('DOMContentLoaded', function() {
    try {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('new_order') === '1' || window.location.hash === '#new-order') {
            setTimeout(function() {
                if (typeof window.openOrderChoiceModal === 'function') {
                    window.openOrderChoiceModal();
                } else if (typeof openManualOrderModal === 'function') {
                    openManualOrderModal();
                }
            }, 350);
        }
    } catch (e) {
        // silent fail
    }
});
