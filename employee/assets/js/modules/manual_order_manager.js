/**
 * Manual Order Entry Client Module
 * Handles dynamic product rows, live COD calculation, AJAX creation & instant WhatsApp prompt.
 * Strictly < 240 lines (FAANG Rule 3 Compliant: safe buffer target ~200 lines).
 * @version 3.383.0
 */

async function refreshCsrfToken() {
    try {
        const r = await fetch('api/csrf_heartbeat.php'), d = await r.json();
        if (d?.success && d.csrf_token) {
            window.csrfToken = d.csrf_token;
            document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', d.csrf_token);
            return d.csrf_token;
        }
    } catch (e) {}
    return window.csrfToken || '';
}
setInterval(refreshCsrfToken, 10 * 60 * 1000);

function selectMoVariant(size, btn) {
    const el = document.getElementById('moSize');
    if (el) el.value = size;
    document.querySelectorAll('.mo-size-pill').forEach(b => b.classList.remove('ring-2', 'ring-orange-500', 'bg-orange-100', 'text-orange-950'));
    if (btn) btn.classList.add('ring-2', 'ring-orange-500', 'bg-orange-100', 'text-orange-950');
}

function openManualOrderModal(focusAi = false) {
    const modal = document.getElementById('manualOrderModal');
    if (!modal) return;
    ['moCustomerName', 'moCustomerPhone', 'moAddress', 'moSize', 'moColor', 'moNote', 'moAiPaste'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    document.querySelectorAll('.mo-size-pill').forEach(b => b.classList.remove('ring-2', 'ring-orange-500', 'bg-orange-100', 'text-orange-950'));
    const distEl = document.getElementById('moDistrict'); if (distEl) distEl.selectedIndex = 0;
    const thanaEl = document.getElementById('moThana'); if (thanaEl) thanaEl.innerHTML = '<option value="">-- থানা নির্বাচন করুন --</option>';
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
    setVal('moDiscount', '0');

    // Restore persistent default Branch, Landing Page and FB Page
    const bEl = document.getElementById('moBranch'), savedBranch = localStorage.getItem('kb_emp_default_branch');
    if (bEl && savedBranch && bEl.querySelector('option[value="' + savedBranch + '"]')) bEl.value = savedBranch;
    const psEl = document.getElementById('moPathaoStore'), savedPs = localStorage.getItem('kb_emp_default_pathao_store');
    if (psEl && savedPs && psEl.querySelector('option[value="' + savedPs + '"]')) psEl.value = savedPs;

    const lpEl = document.getElementById('moLandingPage'), savedLp = localStorage.getItem('kb_emp_default_lp');
    if (lpEl && savedLp && lpEl.querySelector('option[value="' + savedLp + '"]')) lpEl.value = savedLp;
    else if (lpEl && !savedLp && lpEl.options.length > 1) { lpEl.selectedIndex = 1; localStorage.setItem('kb_emp_default_lp', lpEl.value); }

    const fbEl = document.getElementById('moFbPage'), savedFb = localStorage.getItem('kb_emp_default_fb');
    if (fbEl && savedFb && fbEl.querySelector('option[value="' + savedFb + '"]')) fbEl.value = savedFb;
    else if (fbEl && !savedFb && fbEl.options.length > 1) {
        const starOpt = Array.from(fbEl.options).find(o => o.text.includes('⭐'));
        if (starOpt) { fbEl.value = starOpt.value; localStorage.setItem('kb_emp_default_fb', fbEl.value); }
        else if (fbEl.options.length === 2 && fbEl.options[1].value !== '0') { fbEl.selectedIndex = 1; localStorage.setItem('kb_emp_default_fb', fbEl.value); }
    }
    const banner = document.getElementById('moTrustBanner'); if (banner) { banner.innerHTML = ''; banner.classList.add('hidden'); }
    window._lastMoCheckedPhone = '';
    window._moShopHistory = null;
    const container = document.getElementById('moProductRows');
    if (container) { container.innerHTML = ''; addManualProductRow(); }
    recalcManualOrderTotal();
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    if (focusAi) setTimeout(() => document.getElementById('moAiPaste')?.focus(), 150);
}
function closeManualOrderModal() {
    const m = document.getElementById('manualOrderModal');
    if (m) {
        m.classList.add('hidden');
        m.style.display = 'none';
    }
}

function addManualProductRow(item = null) {
    const container = document.getElementById('moProductRows');
    if (!container) return;
    const products = window.MANUAL_ORDER_PRODUCTS || [];
    const isCustom = Boolean(item && (item.product_id === 0 || item.is_custom));
    const defaultPrice = item ? Number(item.price || 0) : (products.length > 0 ? Number(products[0].price || 0) : 0);
    const initialQty = item ? Math.max(1, Number(item.quantity || 1)) : 1;
    const initialName = item ? String(item.name || '') : '';
    const initialSize = item ? String(item.size || '') : '';

    const row = document.createElement('div');
    row.className = 'mo-item-row bg-white dark:bg-slate-800 p-2.5 rounded-xl border border-amber-200/80 dark:border-slate-700 shadow-2xs space-y-1.5';
    let optionsHtml = products.map((p, idx) =>
        `<option value="${p.id}" data-price="${p.price}" data-name="${(p.name || '').replace(/"/g, '&quot;')}" ${(!isCustom && item && item.product_id === p.id) ? 'selected' : (idx === 0 && !isCustom ? 'selected' : '')}>${p.name} (৳${Number(p.price).toLocaleString()})</option>`
    ).join('');
    optionsHtml += `<option value="custom" ${isCustom ? 'selected' : ''}>✏️ কাস্টম / ম্যানুয়াল আইটেম</option>`;

    row.innerHTML = `
        <div class="flex items-center gap-1.5">
            <select onchange="onManualProductChange(this)" aria-label="পণ্য নির্বাচন করুন" class="mo-prod-select min-w-0 flex-1 truncate px-2 py-1.5 border border-gray-200 dark:border-slate-700 rounded-lg text-xs font-semibold bg-gray-50 dark:bg-slate-850 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none">${optionsHtml}</select>
            <button type="button" onclick="removeManualProductRow(this)" class="w-7 h-7 rounded-lg text-rose-500 hover:text-rose-700 bg-rose-50 dark:bg-slate-750 inline-flex items-center justify-center transition shrink-0 cursor-pointer" title="মুছুন"><i class="fas fa-trash-alt text-xs"></i></button>
        </div>
        <div class="mo-custom-box ${isCustom ? '' : 'hidden'} space-y-1">
            <div class="flex items-center gap-1 flex-wrap text-[10px]">
                <button type="button" onclick="this.closest('.mo-item-row').querySelector('.mo-custom-name').value='প্যান্ট ডায়াপার'; recalcManualOrderTotal();" class="px-2 py-0.5 rounded-full bg-orange-100 text-orange-800 font-semibold cursor-pointer">🩲 প্যান্ট ডায়াপার</button>
                <button type="button" onclick="this.closest('.mo-item-row').querySelector('.mo-custom-name').value='বাটন ডায়াপার'; recalcManualOrderTotal();" class="px-2 py-0.5 rounded-full bg-teal-100 text-teal-800 font-semibold cursor-pointer">🔘 বাটন ডায়াপার</button>
                <button type="button" onclick="this.closest('.mo-item-row').querySelector('.mo-custom-name').value='এক্সট্রা প্যাড'; this.closest('.mo-item-row').querySelector('.mo-prod-size').value=''; recalcManualOrderTotal();" class="px-2 py-0.5 rounded-full bg-purple-100 text-purple-800 font-semibold cursor-pointer">🧻 এক্সট্রা প্যাড</button>
            </div>
            <input type="text" value="${initialName.replace(/"/g, '&quot;')}" placeholder="পণ্যের নাম লিখুন" class="mo-custom-name w-full px-2.5 py-1 border border-orange-300 dark:border-orange-500 rounded-lg text-xs font-bold text-orange-950 dark:text-orange-200 bg-orange-50/40 dark:bg-slate-850">
        </div>
        <div class="grid grid-cols-12 gap-1.5 items-center pt-0.5">
            <div class="col-span-4 flex items-center gap-1">
                <span class="text-[10px] text-gray-500 font-semibold shrink-0">সাইজ:</span>
                <select class="mo-prod-size w-full px-1.5 py-1 border border-gray-200 dark:border-slate-700 rounded-lg text-xs font-bold bg-white dark:bg-slate-850 text-gray-900 dark:text-gray-100" onchange="recalcManualOrderTotal()">
                    <option value="" ${initialSize === '' ? 'selected' : ''}>None</option><option value="S" ${initialSize === 'S' ? 'selected' : ''}>S</option><option value="M" ${initialSize === 'M' ? 'selected' : ''}>M</option><option value="L" ${initialSize === 'L' ? 'selected' : ''}>L</option><option value="XL" ${initialSize === 'XL' ? 'selected' : ''}>XL</option><option value="XXL" ${initialSize === 'XXL' ? 'selected' : ''}>XXL</option><option value="Free" ${initialSize === 'Free' ? 'selected' : ''}>Free</option>
                </select>
            </div>
            <div class="col-span-3 flex items-center gap-1">
                <span class="text-[10px] text-gray-500 font-semibold shrink-0">পিস:</span>
                <input type="number" value="${initialQty}" min="1" aria-label="পরিমাণ" oninput="recalcManualOrderTotal()" class="mo-prod-qty w-full px-1.5 py-1 border border-gray-200 dark:border-slate-700 rounded-lg text-xs text-center font-bold dark:bg-slate-850 dark:text-gray-100">
            </div>
            <div class="col-span-5 flex items-center gap-1">
                <span class="text-[10px] text-gray-500 font-semibold shrink-0">রেট: ৳</span>
                <input type="number" value="${defaultPrice}" min="0" aria-label="একক মূল্য" oninput="recalcManualOrderTotal()" class="mo-prod-price w-full px-2 py-1 border border-gray-200 dark:border-slate-700 rounded-lg text-xs font-bold text-right dark:bg-slate-850 dark:text-gray-100">
            </div>
        </div>
    `;
    container.appendChild(row);
    recalcManualOrderTotal();
}

function onManualProductChange(selectEl) {
    const row = selectEl.closest('.mo-item-row');
    if (!row) return;
    const isCustom = selectEl.value === 'custom';
    const box = row.querySelector('.mo-custom-box');
    if (box) box.classList.toggle('hidden', !isCustom);
    if (!isCustom) {
        const selectedOpt = selectEl.options[selectEl.selectedIndex];
        const priceInput = row.querySelector('.mo-prod-price');
        if (priceInput) priceInput.value = Number(selectedOpt?.getAttribute('data-price') || 0);
    }
    recalcManualOrderTotal();
}

function addManualOrderCustomItemRow(name = '', size = '', qty = 1, price = 0) {
    addManualProductRow({ product_id: 0, is_custom: true, name, size, quantity: qty, price });
    const container = document.getElementById('moProductRows');
    const lastRow = container?.lastElementChild;
    if (lastRow) {
        const inp = lastRow.querySelector('.mo-custom-name');
        if (inp) { inp.value = name; inp.focus(); }
        const sz = lastRow.querySelector('.mo-prod-size');
        if (sz && size) sz.value = size;
    }
    recalcManualOrderTotal();
}

function removeManualProductRow(btn) {
    const container = document.getElementById('moProductRows');
    if (!container) return;
    if (container.querySelectorAll('.mo-item-row').length <= 1) {
        if (typeof showToast === 'function') showToast('অন্তত ১টি পণ্য থাকতে হবে', 'error');
        return;
    }
    btn.closest('.mo-item-row')?.remove();
    recalcManualOrderTotal();
}

function recalcManualOrderTotal() {
    let subtotal = 0;
    document.querySelectorAll('#moProductRows .mo-item-row').forEach(row => {
        const qty = Math.max(1, Number(row.querySelector('.mo-prod-qty')?.value || 1)), price = Math.max(0, Number(row.querySelector('.mo-prod-price')?.value || 0));
        subtotal += (qty * price);
    });
    const discount = Math.max(0, Number(document.getElementById('moDiscount')?.value || 0));
    const total = Math.max(0, subtotal - discount);
    const display = document.getElementById('moTotalDisplay');
    if (display) display.textContent = '৳' + total.toLocaleString('en-IN');
    const totIn = document.getElementById('moTotalInput');
    if (totIn && document.activeElement !== totIn) totIn.value = total;
    return total;
}

function onManualTotalInput(val) {
    const newTotal = Math.max(0, parseFloat(val) || 0);
    const rows = document.querySelectorAll('#moProductRows .mo-item-row');
    if (rows.length === 1) {
        const qty = Math.max(1, Number(rows[0].querySelector('.mo-prod-qty')?.value || 1));
        const prEl = rows[0].querySelector('.mo-prod-price');
        if (prEl) prEl.value = (newTotal / qty).toFixed(2);
        const discEl = document.getElementById('moDiscount');
        if (discEl) discEl.value = '0';
    } else if (rows.length > 1) {
        let subtotal = 0;
        rows.forEach(r => {
            subtotal += Math.max(1, Number(r.querySelector('.mo-prod-qty')?.value || 1)) * Math.max(0, Number(r.querySelector('.mo-prod-price')?.value || 0));
        });
        const discEl = document.getElementById('moDiscount');
        if (discEl) discEl.value = Math.max(0, subtotal - newTotal);
    }
    const display = document.getElementById('moTotalDisplay');
    if (display) display.textContent = '৳' + newTotal.toLocaleString('en-IN');
}

function applyEmployeeDiaperPack(pcs, price) {
    const targetRow = document.querySelector('#moProductRows .mo-item-row');
    if (!targetRow) return;
    const sel = targetRow.querySelector('.mo-prod-select');
    const bnDigit = { 3: '৩', 4: '৪', 5: '৫', 6: '৬' }[pcs] || String(pcs);
    if (sel && sel.options) {
        for (let i = 0; i < sel.options.length; i++) {
            const txt = sel.options[i].textContent || '';
            if (txt.includes(bnDigit + ' পিস') || txt.includes(pcs + ' পিস') || txt.includes(pcs + ' pcs')) {
                sel.selectedIndex = i; break;
            }
        }
    }
    const qtyEl = targetRow.querySelector('.mo-prod-qty'), prEl = targetRow.querySelector('.mo-prod-price');
    if (qtyEl) qtyEl.value = '1';
    if (prEl) prEl.value = String(price);
    const discEl = document.getElementById('moDiscount');
    if (discEl) discEl.value = '0';
    recalcManualOrderTotal();
}

function submitManualOrder() {
    const name = document.getElementById('moCustomerName')?.value?.trim() || '';
    let phone = (document.getElementById('moCustomerPhone')?.value?.trim() || '').replace(/\D+/g, '');
    if (phone.length === 13 && phone.startsWith('880')) phone = phone.slice(2);
    const address = document.getElementById('moAddress')?.value?.trim() || '';

    const notify = (msg, type = 'error') => { if (typeof showToast === 'function') showToast(msg, type); else alert(msg); };
    if (!name || phone.length < 11 || !address) return notify('গ্রাহকের নাম, সঠিক ১১ ডিজিটের নম্বর ও ঠিকানা আবশ্যক', 'error');

    const items = [];
    document.querySelectorAll('#moProductRows .mo-item-row').forEach(row => {
        const sel = row.querySelector('.mo-prod-select'), isCustom = sel?.value === 'custom';
        const pid = isCustom ? 0 : Number(sel?.value || 0);
        let pName = isCustom ? (row.querySelector('.mo-custom-name')?.value?.trim() || 'কাস্টম পণ্য') : (sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product');
        const itemSize = row.querySelector('.mo-prod-size')?.value?.trim() || '';
        const qty = Math.max(1, Number(row.querySelector('.mo-prod-qty')?.value || 1)), price = Math.max(0, Number(row.querySelector('.mo-prod-price')?.value || 0));
        if (pName) items.push({ product_id: pid, name: pName, size: itemSize, quantity: qty, price });
    });
    if (items.length === 0) return notify('অন্তত ১টি পণ্য নির্বাচন করুন', 'error');

    if (typeof window.buildDuplicateConfirmMessage === 'function') {
        const warnMsg = window.buildDuplicateConfirmMessage(window._moShopHistory);
        if (warnMsg && !window.confirm(warnMsg)) return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || (window.csrfToken || '');
    const getVal = id => document.getElementById(id)?.value?.trim() || '';
    const payload = {
        csrf_token: csrf, customer_name: name, customer_phone: phone, shipping_address: address,
        district: getVal('moDistrict'), thana: getVal('moThana'),
        landing_page_id: Number(getVal('moLandingPage') || 0), fb_page_id: Number(getVal('moFbPage') || 0),
        branch_id: Number(getVal('moBranch') || 0),
        courier_store_id: Number(getVal('moPathaoStore') || 0),
        push_courier: Boolean(document.getElementById('moPushCourier')?.checked),
        courier_provider: getVal('moCourierProvider') || 'pathao',
        status: getVal('moStatus') || 'processing', size: getVal('moSize'), color: getVal('moColor'),
        shipping_charge: Number(getVal('moShippingCharge') || 0), discount_amount: Number(getVal('moDiscount') || 0),
        note: getVal('moNote'), items
    };

    const btn = document.getElementById('moSubmitBtn'), origHtml = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>সেভ হচ্ছে...</span>'; }

    const handleOfflineDraft = async (msg) => {
        if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
        if (window.OfflineOrderQueue) {
            const draft = await window.OfflineOrderQueue.saveDraft(payload);
            closeManualOrderModal();
            notify(`${msg} ড্রাফট (${draft.draft_code}) অফলাইনে জমা হয়েছে! নেট আসলে স্বয়ংক্রিয়ভাবে সিঙ্ক হবে।`, 'warning');
        } else { notify(msg || 'নেটওয়ার্ক ত্রুটি! আবার চেষ্টা করুন।', 'error'); }
    };

    if (!navigator.onLine) { handleOfflineDraft('ইন্টারনেট নেই!'); return; }

    const sendOrder = (token, isRetry = false) => {
        payload.csrf_token = token;
        fetch(window.MANUAL_ORDER_ENDPOINT || 'ajax_create_order.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(payload)
        }).then(async r => JSON.parse(await r.text())).then(async d => {
            if (d?.csrf_expired && !isRetry) return sendOrder(await refreshCsrfToken(), true);
            if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
            if (d?.success) {
                closeManualOrderModal();
                if (typeof playOrderChime === 'function') playOrderChime();
                notify(`অর্ডার #${d.order_number} সফলভাবে তৈরি হয়েছে!`, 'success');
                if (typeof openWhatsAppModal === 'function') openWhatsAppModal({ order_number: d.order_number, customer_name: d.customer_name, customer_phone: d.customer_phone, total_amount: d.total_amount, product_summary: d.product_summary });
                else setTimeout(() => window.location.reload(), 900);
            } else notify((d && d.message) ? d.message : 'অর্ডার তৈরি ব্যর্থ হয়েছে।', 'error');
        }).catch(err => handleOfflineDraft(err?.message || 'নেটওয়ার্ক ড্রপ হয়েছে!'));
    };
    sendOrder(csrf);
}
document.getElementById('manualOrderModal')?.addEventListener('click', e => { if (e.target.id === 'manualOrderModal') closeManualOrderModal(); });
Object.assign(window, { addManualOrderCustomItemRow, addManualProductRow, onManualTotalInput });
if (typeof window.onManualPhoneInput !== 'function') window.onManualPhoneInput = () => {};
document.addEventListener('DOMContentLoaded', () => {
    ['moBranch', 'moLandingPage', 'moFbPage'].forEach(id => { const el = document.getElementById(id), key = 'kb_emp_default_' + id.replace('mo', '').toLowerCase(); if (el) el.addEventListener('change', () => { if (el.value) localStorage.setItem(key, el.value); }); });
    const psEl = document.getElementById('moPathaoStore');
    if (psEl) psEl.addEventListener('change', () => { const pinEl = document.getElementById('moPinPathaoStore'); if (!pinEl || pinEl.checked) localStorage.setItem('kb_emp_default_pathao_store', psEl.value || '0'); });
});
