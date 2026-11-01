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

    // Restore persistent default Landing Page and FB Page
    const lpEl = document.getElementById('moLandingPage');
    const savedLp = localStorage.getItem('kb_emp_default_lp');
    if (lpEl && savedLp && lpEl.querySelector('option[value="' + savedLp + '"]')) {
        lpEl.value = savedLp;
    } else if (lpEl && !savedLp && lpEl.options.length > 1) {
        lpEl.selectedIndex = 1;
        localStorage.setItem('kb_emp_default_lp', lpEl.value);
    }

    const fbEl = document.getElementById('moFbPage');
    const savedFb = localStorage.getItem('kb_emp_default_fb');
    if (fbEl && savedFb && fbEl.querySelector('option[value="' + savedFb + '"]')) {
        fbEl.value = savedFb;
    } else if (fbEl && !savedFb && fbEl.options.length > 1) {
        fbEl.selectedIndex = 1;
        localStorage.setItem('kb_emp_default_fb', fbEl.value);
    }
    const banner = document.getElementById('moTrustBanner'); if (banner) { banner.innerHTML = ''; banner.classList.add('hidden'); }
    window._lastMoCheckedPhone = '';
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

function addManualProductRow() {
    const container = document.getElementById('moProductRows');
    if (!container) return;
    const products = window.MANUAL_ORDER_PRODUCTS || [];
    const defaultPrice = products.length > 0 ? Number(products[0].price || 0) : 0;
    const row = document.createElement('div');
    row.className = 'mo-item-row grid grid-cols-12 gap-1.5 items-center bg-white dark:bg-slate-800 p-2 rounded-xl border border-amber-200/80 dark:border-slate-700 shadow-2xs';
    const optionsHtml = products.map((p, idx) =>
        `<option value="${p.id}" data-price="${p.price}" data-name="${(p.name || '').replace(/"/g, '&quot;')}" ${idx === 0 ? 'selected' : ''}>${p.name} (৳${Number(p.price).toLocaleString()})</option>`
    ).join('');

    row.innerHTML = `
        <div class="col-span-6"><select onchange="onManualProductChange(this)" aria-label="পণ্য নির্বাচন করুন" class="mo-prod-select w-full px-2 py-1.5 border border-gray-200 dark:border-slate-700 rounded-lg text-xs font-medium bg-gray-50 dark:bg-slate-850 dark:text-gray-100 focus:bg-white dark:focus:bg-slate-800 focus:outline-none">${optionsHtml || '<option value="0">কোনো পণ্য নেই</option>'}</select></div>
        <div class="col-span-2"><input type="number" value="1" min="1" aria-label="পরিমাণ" oninput="recalcManualOrderTotal()" title="পরিমাণ" class="mo-prod-qty w-full px-2 py-1.5 border border-gray-200 dark:border-slate-700 rounded-lg text-xs text-center font-bold dark:bg-slate-850 dark:text-gray-100"></div>
        <div class="col-span-3"><input type="number" value="${defaultPrice}" min="0" aria-label="একক মূল্য" oninput="recalcManualOrderTotal()" title="একক মূল্য (৳)" class="mo-prod-price w-full px-2 py-1.5 border border-gray-200 dark:border-slate-700 rounded-lg text-xs font-semibold text-right dark:bg-slate-850 dark:text-gray-100"></div>
        <div class="col-span-1 text-right"><button type="button" onclick="removeManualProductRow(this)" class="w-6 h-6 rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-slate-700 inline-flex items-center justify-center transition" title="মুছুন"><i class="fas fa-trash-alt text-[10px]"></i></button></div>`;
    container.appendChild(row);
    recalcManualOrderTotal();
}

function onManualProductChange(selectEl) {
    const row = selectEl.closest('.mo-item-row');
    if (!row) return;
    const selectedOpt = selectEl.options[selectEl.selectedIndex];
    const priceInput = row.querySelector('.mo-prod-price');
    if (priceInput) priceInput.value = Number(selectedOpt?.getAttribute('data-price') || 0);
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
    return total;
}

function applyEmployeeDiaperPack(pcs, price) {
    const targetRow = document.querySelector('#moProductRows .mo-item-row');
    if (targetRow) {
        const qtyEl = targetRow.querySelector('.mo-prod-qty');
        const prEl = targetRow.querySelector('.mo-prod-price');
        if (qtyEl) qtyEl.value = pcs;
        if (prEl) prEl.value = (price / pcs).toFixed(2);
        recalcManualOrderTotal();
    }
}

function submitManualOrder() {
    const name = document.getElementById('moCustomerName')?.value?.trim() || '';
    let phone = (document.getElementById('moCustomerPhone')?.value?.trim() || '').replace(/\D+/g, '');
    if (phone.length === 13 && phone.startsWith('880')) phone = phone.slice(2);
    const address = document.getElementById('moAddress')?.value?.trim() || '';

    const notify = (msg, type = 'error') => { if (typeof showToast === 'function') showToast(msg, type); else alert(msg); };
    if (!name) return notify('গ্রাহকের নাম লিখুন', 'error');
    if (phone.length < 11) return notify('সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন', 'error');
    if (!address) return notify('ডেলিভারি ঠিকানা লিখুন', 'error');

    const items = [];
    document.querySelectorAll('#moProductRows .mo-item-row').forEach(row => {
        const sel = row.querySelector('.mo-prod-select'), pid = Number(sel?.value || 0);
        const pName = sel?.options[sel.selectedIndex]?.getAttribute('data-name') || 'Product';
        const qty = Math.max(1, Number(row.querySelector('.mo-prod-qty')?.value || 1)), price = Math.max(0, Number(row.querySelector('.mo-prod-price')?.value || 0));
        if (pid > 0) items.push({ product_id: pid, name: pName, quantity: qty, price });
    });
    if (items.length === 0) return notify('অন্তত ১টি পণ্য নির্বাচন করুন', 'error');

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || (window.csrfToken || '');
    const getVal = id => document.getElementById(id)?.value?.trim() || '';
    const payload = {
        csrf_token: csrf, customer_name: name, customer_phone: phone, shipping_address: address,
        district: getVal('moDistrict'), thana: getVal('moThana'),
        landing_page_id: Number(getVal('moLandingPage') || 0), fb_page_id: Number(getVal('moFbPage') || 0),
        branch_id: Number(getVal('moBranch') || 0),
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
        const endpoint = window.MANUAL_ORDER_ENDPOINT || 'ajax_create_order.php';
        fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload)
        }).then(async r => {
            const text = await r.text();
            try {
                return JSON.parse(text);
            } catch (jsonErr) {
                console.error('[manual_order_manager] ajax_create_order.php invalid JSON:', text, jsonErr);
                throw new Error('সার্ভার থেকে সঠিক তথ্য পাওয়া যায়নি (' + r.status + ')');
            }
        }).then(async d => {
            if (d?.csrf_expired && !isRetry) {
                console.warn('[manual_order_manager] CSRF expired, refreshing token...');
                const freshToken = await refreshCsrfToken();
                return sendOrder(freshToken, true);
            }
            if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
            if (d?.success) {
                closeManualOrderModal();
                if (typeof playOrderChime === 'function') playOrderChime();
                notify(`অর্ডার #${d.order_number} সফলভাবে তৈরি হয়েছে!`, 'success');
                if (typeof openWhatsAppModal === 'function') {
                    openWhatsAppModal({ order_number: d.order_number, customer_name: d.customer_name, customer_phone: d.customer_phone, total_amount: d.total_amount, product_summary: d.product_summary });
                } else { setTimeout(() => window.location.reload(), 900); }
            } else {
                console.error('[manual_order_manager] Order creation failed:', d);
                notify((d && d.message) ? d.message : 'অর্ডার তৈরি ব্যর্থ হয়েছে।', 'error');
            }
        }).catch((err) => {
            console.error('[manual_order_manager Network Error]', err);
            handleOfflineDraft(err.message || 'নেটওয়ার্ক ড্রপ হয়েছে!');
        });
    };
    sendOrder(csrf);
}

document.getElementById('manualOrderModal')?.addEventListener('click', (e) => {
    if (e.target.id === 'manualOrderModal') closeManualOrderModal();
});

// Phone Trust Radar decoupled into manual_order_phone_radar.js
if (typeof window.onManualPhoneInput !== 'function') {
    window.onManualPhoneInput = function(rawVal) {};
}

// Persistent Landing Page & FB Page listener
document.addEventListener('DOMContentLoaded', () => {
    const lpEl = document.getElementById('moLandingPage');
    if (lpEl) {
        lpEl.addEventListener('change', () => {
            if (lpEl.value) localStorage.setItem('kb_emp_default_lp', lpEl.value);
        });
    }
    const fbEl = document.getElementById('moFbPage');
    if (fbEl) {
        fbEl.addEventListener('change', () => {
            if (fbEl.value) localStorage.setItem('kb_emp_default_fb', fbEl.value);
        });
    }
});
