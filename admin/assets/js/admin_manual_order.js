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

    const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val; };
    ['adminMoPhone', 'adminMoName', 'adminMoAddress', 'adminMoNote', 'adminMoSize', 'adminMoColor', 'adminMoExchangeNote'].forEach(id => setVal(id, ''));
    ['adminMoShipping', 'adminMoDiscount', 'adminMoLandingPage', 'adminMoFbPage'].forEach(id => setVal(id, '0'));
    const exBox = document.getElementById('adminMoIsExchange'); if (exBox) exBox.checked = false;
    document.getElementById('adminMoExchangeBadge')?.classList.add('hidden');
    document.getElementById('adminMoExchangeNoteContainer')?.classList.add('hidden');
    document.getElementById('adminMoTrustBanner')?.classList.add('hidden');
    if (typeof window.clearAdminMoAiBox === 'function') window.clearAdminMoAiBox();
    
    const rows = document.getElementById('adminMoProductRows');
    if (rows) {
        rows.innerHTML = '';
        addAdminMoProductRow();
    }
    if (typeof recalcAdminMoTotal === 'function') recalcAdminMoTotal();
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
}

function closeAdminManualOrderModal() {
    const m = document.getElementById('adminManualOrderModal');
    if (m) { m.classList.add('hidden'); m.style.display = 'none'; }
    document.body.removeAttribute('data-modal-open');
    const bNav = document.getElementById('vipMobileBottomNav') || document.querySelector('nav.fixed.bottom-0');
    if (bNav) bNav.style.removeProperty('display');
}

function addAdminMoProductRow(item = null) {
    const container = document.getElementById('adminMoProductRows');
    if (!container) return;
    const products = window._adminManualProducts || [];
    const isCustom = Boolean(item && (item.product_id === 0 || item.is_custom));
    const initialPrice = item ? Number(item.price || 0) : (products[0]?.price || 0);
    const initialQty = item ? Math.max(1, Number(item.quantity || 1)) : 1;
    const initialName = item ? String(item.name || '') : '';
    const initialSize = item ? String(item.size || '') : '';

    const row = document.createElement('div');
    row.className = 'admin-mo-row bg-white p-2.5 rounded-xl border border-amber-200/90 shadow-2xs space-y-1.5';
    
    let opts = products.map(p => `<option value="${p.id}" data-price="${p.price}" data-name="${p.name}" ${(!isCustom && item && item.product_id === p.id) ? 'selected' : ''}>${p.name} (৳${p.price})</option>`).join('');
    opts += `<option value="custom" ${isCustom ? 'selected' : ''}>✏️ কাস্টম / ম্যানুয়াল আইটেম</option>`;

    row.innerHTML = `
        <div class="flex items-center gap-1.5">
            <select name="manual_product_id[]" class="admin-mo-sel min-w-0 flex-1 truncate border border-gray-300 rounded-lg p-1.5 text-xs font-semibold" aria-label="পণ্য নির্বাচন করুন" onchange="onAdminMoProductChange(this)">
                ${opts}
            </select>
            <button type="button" onclick="this.closest('.admin-mo-row').remove(); recalcAdminMoTotal();" class="text-rose-500 hover:text-rose-700 p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 shrink-0 cursor-pointer" title="মুছুন"><i class="fa-solid fa-trash text-xs"></i></button>
        </div>
        <div class="admin-mo-custom-wrap ${isCustom ? '' : 'hidden'} space-y-1">
            <div class="flex items-center gap-1 flex-wrap text-[10px]">
                <button type="button" onclick="this.closest('.admin-mo-row').querySelector('.admin-mo-custom-name').value='প্যান্ট ডায়াপার'; recalcAdminMoTotal();" class="px-2 py-0.5 rounded-full bg-orange-100 hover:bg-orange-200 text-orange-800 font-semibold cursor-pointer">🩲 প্যান্ট ডায়াপার</button>
                <button type="button" onclick="this.closest('.admin-mo-row').querySelector('.admin-mo-custom-name').value='বাটন ডায়াপার'; recalcAdminMoTotal();" class="px-2 py-0.5 rounded-full bg-teal-100 hover:bg-teal-200 text-teal-800 font-semibold cursor-pointer">🔘 বাটন ডায়াপার</button>
                <button type="button" onclick="this.closest('.admin-mo-row').querySelector('.admin-mo-custom-name').value='এক্সট্রা প্যাড'; this.closest('.admin-mo-row').querySelector('.admin-mo-size').value=''; recalcAdminMoTotal();" class="px-2 py-0.5 rounded-full bg-purple-100 hover:bg-purple-200 text-purple-800 font-semibold cursor-pointer">🧻 এক্সট্রা প্যাড</button>
            </div>
            <input type="text" class="admin-mo-custom-name w-full px-2 py-1 border border-amber-300 rounded-lg bg-amber-50/40 text-xs font-semibold" placeholder="পণ্যের নাম লিখুন (যেমন: ২ পিস প্যান্ট ডায়াপার / এক্সট্রা প্যাড)" value="${initialName.replace(/"/g, '&quot;')}">
        </div>
        <div class="grid grid-cols-12 gap-1.5 items-center pt-0.5">
            <div class="col-span-4 flex items-center gap-1">
                <span class="text-[10px] text-slate-500 font-semibold shrink-0">সাইজ:</span>
                <select class="admin-mo-size w-full px-1.5 py-1 border border-gray-300 rounded-lg text-xs font-bold bg-white text-slate-800" onchange="recalcAdminMoTotal()">
                    ${['','S','M','L','XL','XXL','Free'].map(s => `<option value="${s}" ${initialSize === s ? 'selected' : ''}>${s || 'None'}</option>`).join('')}
                </select>
            </div>
            <div class="col-span-3 flex items-center gap-1">
                <span class="text-[10px] text-slate-500 font-semibold shrink-0">পিস:</span>
                <input type="number" name="manual_product_qty[]" class="admin-mo-qty w-full px-1.5 py-1 border border-gray-300 rounded-lg font-bold text-center text-xs" min="1" value="${initialQty}" oninput="recalcAdminMoTotal()">
            </div>
            <div class="col-span-5 flex items-center gap-1">
                <span class="text-[10px] text-slate-500 font-semibold shrink-0">রেট: ৳</span>
                <input type="number" name="manual_product_price[]" class="admin-mo-pr w-full px-2 py-1 border border-gray-300 rounded-lg font-bold text-right text-xs" min="0" value="${initialPrice}" oninput="recalcAdminMoTotal()">
            </div>
        </div>
    `;
    container.appendChild(row);
    recalcAdminMoTotal();
}

function onAdminMoProductChange(sel) {
    const row = sel.closest('.admin-mo-row');
    if (!row) return;
    const isCustom = sel.value === 'custom';
    const wrap = row.querySelector('.admin-mo-custom-wrap');
    if (wrap) wrap.classList.toggle('hidden', !isCustom);
    if (!isCustom) {
        row.querySelector('.admin-mo-pr').value = sel.options[sel.selectedIndex]?.getAttribute('data-price') || 0;
    }
    recalcAdminMoTotal();
}

function addAdminMoManualItemRow(name = '', size = '', qty = 1, price = 0) {
    addAdminMoProductRow({ product_id: 0, is_custom: true, name, size, quantity: qty, price });
    const container = document.getElementById('adminMoProductRows');
    const lastRow = container?.lastElementChild;
    if (lastRow) {
        const inp = lastRow.querySelector('.admin-mo-custom-name');
        if (inp) { inp.value = name; inp.focus(); }
        const sz = lastRow.querySelector('.admin-mo-size');
        if (sz && size) sz.value = size;
    }
    recalcAdminMoTotal();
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
    const row = document.querySelector('#adminMoProductRows .admin-mo-row');
    if (!row) return;
    const sel = row.querySelector('.admin-mo-sel');
    const bn = { 3: '৩', 4: '৪', 5: '৫', 6: '৬' }[pcs] || String(pcs);
    if (sel?.options) {
        for (let i = 0; i < sel.options.length; i++) {
            const t = sel.options[i].textContent || '';
            if (t.includes(bn + ' পিস') || t.includes(pcs + ' পিস') || t.includes(pcs + ' pcs')) { sel.selectedIndex = i; break; }
        }
    }
    const q = row.querySelector('.admin-mo-qty'), p = row.querySelector('.admin-mo-pr'), d = document.getElementById('adminMoDiscount');
    if (q) q.value = '1'; if (p) p.value = String(price); if (d) d.value = '0';
    recalcAdminMoTotal();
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
        const isCustom = sel?.value === 'custom';
        const pid = isCustom ? 0 : Number(sel?.value || 0);
        let pName = isCustom ? (r.querySelector('.admin-mo-custom-name')?.value?.trim() || 'Custom Item') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
        const itemSize = r.querySelector('.admin-mo-size')?.value?.trim() || '';
        const qty = Math.max(1, Number(r.querySelector('.admin-mo-qty')?.value || 1));
        const price = Math.max(0, Number(r.querySelector('.admin-mo-pr')?.value || 0));
        if (pName) items.push({ product_id: pid, name: pName, size: itemSize, quantity: qty, price: price });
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
        is_exchange: document.getElementById('adminMoIsExchange')?.checked ? 1 : 0,
        exchange_note: document.getElementById('adminMoExchangeNote')?.value?.trim() || '',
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
                if (window.OrderSyncBus) window.OrderSyncBus.broadcast('order_created', { orderId: d.order_id || d.id, order: d.order || null });
            } catch (e) {}
            if (typeof window.refreshOrders === 'function') window.refreshOrders({ silent: true });
        } else {
            alert(d.message || 'Failed to create order.');
        }
    }).catch(() => {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-circle-check"></i> Save Order'; }
        alert('Server communication error.');
    });
}

function detectAdminMoExchange(text) {
    const note = text !== undefined ? String(text) : (document.getElementById('adminMoNote')?.value || '');
    const isEx = /(?:exchange|এক্সচেঞ্জ|এক্সেঞ্জ|রিপ্লেস|replace|সাইজ\s*চেঞ্জ|বদল|আগের\s*পার্সেল|ফেরত)/i.test(note);
    const chk = document.getElementById('adminMoIsExchange');
    const badge = document.getElementById('adminMoExchangeBadge');
    const cont = document.getElementById('adminMoExchangeNoteContainer');
    const noteInp = document.getElementById('adminMoExchangeNote');
    if (isEx) {
        if (chk) chk.checked = true;
        if (badge) badge.classList.remove('hidden');
        if (cont) cont.classList.remove('hidden');
        if (noteInp && !noteInp.value) noteInp.value = note;
    }
}

function toggleAdminMoExchangeManual(checked) {
    const cont = document.getElementById('adminMoExchangeNoteContainer');
    if (cont) cont.classList.toggle('hidden', !checked);
    const badge = document.getElementById('adminMoExchangeBadge');
    if (badge && !checked) badge.classList.add('hidden');
}

window.addAdminMoProductRow = addAdminMoProductRow;
window.addAdminMoManualItemRow = addAdminMoManualItemRow;
window.applyAdminDiaperPack = applyAdminDiaperPack;
window.submitAdminManualOrder = submitAdminManualOrder;
window.detectAdminMoExchange = detectAdminMoExchange;
window.toggleAdminMoExchangeManual = toggleAdminMoExchangeManual;

// Auto-open order entry modal if URL query specifies new_order=1 or hash #new-order
document.addEventListener('DOMContentLoaded', function() {
    try {
        const nEl = document.getElementById('adminMoNote');
        if (nEl) nEl.addEventListener('input', () => detectAdminMoExchange(nEl.value));
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('new_order') === '1' || window.location.hash === '#new-order') {
            setTimeout(function() {
                if (typeof window.openOrderChoiceModal === 'function') window.openOrderChoiceModal();
                else if (typeof openManualOrderModal === 'function') openManualOrderModal();
            }, 350);
        }
    } catch (e) {}
});
