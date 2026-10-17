/**
 * Employee Delivery Day & Logistics Messaging Engine (Client Module)
 * Handles 1-tap template generation, WhatsApp direct trigger, and clipboard copy.
 * Strictly adheres to FAANG Modularity (< 200 lines).
 */

let currentDelivParcel = null;
let currentDelivTpl = 'ofd';

function openDeliveryMsgModalByData(p) {
    if (!p) return;
    currentDelivParcel = p;
    
    const modal = document.getElementById('deliveryMsgModal');
    const card = document.getElementById('deliveryMsgModalCard');
    if (!modal || !card) return;

    // Hydrate Header & Snapshot
    const orderBadge = document.getElementById('delivMsgOrderBadge');
    if (orderBadge) orderBadge.innerText = '#' + (p.order_number || '');

    const custName = document.getElementById('delivMsgCustomerName');
    if (custName) custName.innerText = p.customer_name || 'গ্রাহক';

    const custPhone = document.getElementById('delivMsgCustomerPhone');
    if (custPhone) custPhone.innerText = p.customer_phone || '';

    const codAmount = document.getElementById('delivMsgCodAmount');
    if (codAmount) codAmount.innerText = '৳' + Number(p.total_amount || 0).toLocaleString();

    const attBadge = document.getElementById('delivMsgAttemptBadge');
    if (attBadge) {
        const att = Number(p.delivery_attempt || 1);
        attBadge.innerText = att <= 1 ? '১ম অ্যাটেমপ্ট' : (att === 2 ? '২য় অ্যাটেমপ্ট' : '৩য়+ অ্যাটেমপ্ট');
        attBadge.className = att <= 1 ? 'inline-block px-1.5 py-0.2 rounded text-[10px] font-bold bg-blue-100 text-blue-800'
            : (att === 2 ? 'inline-block px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-100 text-amber-900'
            : 'inline-block px-1.5 py-0.2 rounded text-[10px] font-bold bg-rose-100 text-rose-900 animate-pulse');
    }

    const rInput = document.getElementById('delivMsgRiderPhoneInput');
    if (rInput) rInput.value = p.rider_phone || '';

    // Default template selection based on attempt
    const defaultTpl = Number(p.delivery_attempt || 1) >= 2 ? 'failed' : 'ofd';
    selectDeliveryMsgTpl(defaultTpl);

    modal.classList.remove('hidden');
    requestAnimationFrame(() => {
        card.classList.remove('scale-95', 'opacity-0');
        card.classList.add('scale-100', 'opacity-100');
    });
}

function openDeliveryMsgModalByOrder(orderId) {
    const p = window.parcelsCacheMap ? window.parcelsCacheMap[orderId] : null;
    if (p) {
        openDeliveryMsgModalByData(p);
    } else {
        fetch('api/courier_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ csrf_token: getCsrfToken(), action: 'track', query: String(orderId) })
        })
        .then(r => r.json())
        .then(d => {
            if (d.success && d.order) {
                openDeliveryMsgModalByData(d.order);
            }
        });
    }
}

function closeDeliveryMsgModal() {
    const modal = document.getElementById('deliveryMsgModal');
    const card = document.getElementById('deliveryMsgModalCard');
    if (!modal || !card) return;

    card.classList.remove('scale-100', 'opacity-100');
    card.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
        currentDelivParcel = null;
    }, 200);
}

function selectDeliveryMsgTpl(tplKey) {
    currentDelivTpl = tplKey;
    document.querySelectorAll('.deliv-tpl-chip').forEach(b => {
        b.className = 'deliv-tpl-chip p-2 rounded-xl border text-left font-semibold transition flex items-center gap-1.5 border-gray-200 bg-white text-gray-700 hover:bg-gray-50';
    });

    const activeBtn = document.getElementById(`delivTplBtn_${tplKey}`);
    if (activeBtn) {
        activeBtn.className = 'deliv-tpl-chip p-2 rounded-xl border text-left font-semibold transition flex items-center gap-1.5 border-blue-500 bg-blue-50 text-blue-800 shadow-2xs';
    }

    const riderBox = document.getElementById('delivMsgRiderBox');
    if (riderBox) {
        if (tplKey === 'rider') {
            riderBox.classList.remove('hidden');
            const rInput = document.getElementById('delivMsgRiderPhoneInput');
            if (rInput && !rInput.value.trim()) rInput.focus();
        } else {
            riderBox.classList.add('hidden');
        }
    }

    const textarea = document.getElementById('delivMsgTextarea');
    if (textarea && currentDelivParcel) {
        textarea.value = buildDelivMessageText(tplKey, currentDelivParcel);
        updateDelivCharCount();
    }
}

let riderSaveTimeout = null;
function syncModalRiderPhone(phone) {
    if (!currentDelivParcel) return;
    const clean = String(phone).trim();
    currentDelivParcel.rider_phone = clean;

    const textarea = document.getElementById('delivMsgTextarea');
    if (textarea && currentDelivTpl === 'rider') {
        textarea.value = buildDelivMessageText('rider', currentDelivParcel);
        updateDelivCharCount();
    }

    clearTimeout(riderSaveTimeout);
    riderSaveTimeout = setTimeout(() => {
        if (currentDelivParcel && currentDelivParcel.id) {
            saveRiderPhone(currentDelivParcel.id, clean);
        }
    }, 400);
}

// buildDelivMessageText is modularized in modules/delivery_message_templates.js

function updateDelivCharCount() {
    const textarea = document.getElementById('delivMsgTextarea');
    const counter = document.getElementById('delivMsgCharCount');
    if (textarea && counter) {
        counter.innerText = textarea.value.length + ' বর্ণ';
    }
}

function copyDelivMessage() {
    const textarea = document.getElementById('delivMsgTextarea');
    if (!textarea || !textarea.value) return;
    navigator.clipboard.writeText(textarea.value).then(() => {
        const textSpan = document.getElementById('delivCopyBtnText');
        if (textSpan) {
            const old = textSpan.innerText;
            textSpan.innerText = 'কপি হয়েছে!';
            setTimeout(() => { textSpan.innerText = old; }, 2000);
        }
        showToast('মেসেজ ক্লিপবোর্ডে কপি হয়েছে!', 'success');
    });
}

function dispatchDelivWhatsApp() {
    const textarea = document.getElementById('delivMsgTextarea');
    if (!textarea || !textarea.value || !currentDelivParcel) return;

    let targetPhone = currentDelivTpl === 'rider' ? (currentDelivParcel.rider_phone || '') : (currentDelivParcel.customer_phone || '');
    targetPhone = String(targetPhone).replace(/\D+/g, '');
    if (!targetPhone) {
        if (currentDelivTpl === 'rider') {
            document.getElementById('delivMsgRiderPhoneInput')?.focus();
            showToast('অনুগ্রহ করে রাইডারের মোবাইল নম্বরটি লিখুন!', 'error');
        } else {
            showToast('গ্রাহকের ফোন নম্বর নেই!', 'error');
        }
        return;
    }

    const waPhone = targetPhone.startsWith('88') ? targetPhone : ('88' + targetPhone);
    const url = `https://wa.me/${waPhone}?text=${encodeURIComponent(textarea.value)}`;
    window.open(url, '_blank');
}
