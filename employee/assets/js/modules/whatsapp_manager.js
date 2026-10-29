/**
 * WhatsApp Mastermind Manager Module
 * Handles dynamic customer template generation, 1-tap WhatsApp redirect & clipboard copy.
 */

window.currentWaOrder = null;
window.currentWaTemplate = 'confirm';

const WA_TEMPLATES = window.WA_TEMPLATES || {};

function openWhatsAppModal(orderData) {
    if (!orderData) return;
    window.currentWaOrder = orderData;
    const isPushed = (orderData.consignment_id && String(orderData.consignment_id).trim() !== '') || 
                     ['courier', 'shipped', 'assigned_for_delivery'].includes(String(orderData.status || '').toLowerCase());
    const initialTpl = isPushed ? 'dispatch' : 'confirm';
    window.currentWaTemplate = initialTpl;

    // Populate header info
    const nameEl = document.getElementById('waCustomerName');
    const phoneEl = document.getElementById('waCustomerPhone');
    const numEl = document.getElementById('waOrderNumber');
    const amtEl = document.getElementById('waOrderAmount');

    if (nameEl) nameEl.textContent = orderData.customer_name || 'কাস্টমার';
    if (phoneEl) phoneEl.textContent = orderData.customer_phone || '';
    if (numEl) numEl.textContent = '#' + (orderData.order_number || '');
    if (amtEl) amtEl.textContent = '৳' + Number(orderData.total_amount || 0).toLocaleString();

    selectWaTemplate(initialTpl);

    const modal = document.getElementById('whatsappModal');
    const card = document.getElementById('whatsappModalCard');
    if (modal && card) {
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
        setTimeout(() => {
            card.classList.remove('scale-95', 'opacity-0');
            card.classList.add('scale-100', 'opacity-100');
        }, 10);
    }
}

function selectWaTemplate(type) {
    window.currentWaTemplate = type;
    const o = window.currentWaOrder || {};
    const textGen = WA_TEMPLATES[type] || WA_TEMPLATES.confirm;
    const msg = textGen(o);

    const txtArea = document.getElementById('waMessageText');
    if (txtArea) {
        txtArea.value = msg;
        updateWaCharCount();
    }

    // Update active chip styles
    document.querySelectorAll('.wa-tpl-chip').forEach(btn => {
        btn.classList.remove('border-emerald-500', 'bg-emerald-50', 'text-emerald-800', 'shadow-2xs');
        btn.classList.add('border-gray-200', 'bg-white', 'text-gray-700');
    });

    const activeBtn = document.getElementById('waTplBtn_' + type);
    if (activeBtn) {
        activeBtn.classList.remove('border-gray-200', 'bg-white', 'text-gray-700');
        activeBtn.classList.add('border-emerald-500', 'bg-emerald-50', 'text-emerald-800', 'shadow-2xs');
    }
}

function updateWaCharCount() {
    const txtArea = document.getElementById('waMessageText');
    const countEl = document.getElementById('waCharCount');
    if (txtArea && countEl) {
        countEl.textContent = `${txtArea.value.length} অক্ষর`;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const txtArea = document.getElementById('waMessageText');
    if (txtArea) {
        txtArea.addEventListener('input', updateWaCharCount);
    }

    // Close on backdrop click
    const modal = document.getElementById('whatsappModal');
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeWhatsAppModal();
        });
    }

    // Close on ESC
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeWhatsAppModal();
        }
    });
});

function sendWaMessageDirect() {
    if (!window.currentWaOrder) return;
    const rawPhone = String(window.currentWaOrder.customer_phone || '').replace(/\D+/g, '');
    let cleanDigits = rawPhone;
    if (cleanDigits.startsWith('880')) {
        cleanDigits = cleanDigits.slice(2);
    } else if (cleanDigits.startsWith('88') && cleanDigits.length > 11) {
        cleanDigits = cleanDigits.slice(2);
    }
    if (!cleanDigits.startsWith('0') && cleanDigits.length === 10) {
        cleanDigits = '0' + cleanDigits;
    }
    const waPhone = cleanDigits.startsWith('88') ? cleanDigits : ('88' + cleanDigits);
    const txtArea = document.getElementById('waMessageText');
    const msg = txtArea ? txtArea.value.trim() : '';

    if (!cleanDigits) {
        if (typeof showToast === 'function') showToast('ফোন নাম্বার পাওয়া যায়নি', 'error');
        return;
    }

    const url = `https://api.whatsapp.com/send?phone=${waPhone}&text=${encodeURIComponent(msg)}`;
    const isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);
    if (isMobile) {
        window.location.href = url;
    } else {
        const win = window.open(url, '_blank');
        if (!win || win.closed || typeof win.closed === 'undefined') {
            window.location.href = url;
        }
    }
    closeWhatsAppModal();
}

function copyWaMessageText() {
    const txtArea = document.getElementById('waMessageText');
    const msg = txtArea ? txtArea.value.trim() : '';
    if (!msg) return;

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(msg).then(() => onWaCopied()).catch(() => fallbackCopy(msg));
    } else {
        fallbackCopy(msg);
    }
}

function onWaCopied() {
    const btn = document.getElementById('waCopyMsgBtn');
    if (btn) {
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-emerald-600"></i><span class="text-emerald-700">কপি হয়েছে!</span>';
        setTimeout(() => { btn.innerHTML = orig; }, 1800);
    }
    if (typeof showToast === 'function') showToast('মেসেজ টেক্সট কপি হয়েছে!', 'success');
}

function fallbackCopy(text) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    try {
        document.execCommand('copy');
        onWaCopied();
    } catch (e) {}
    document.body.removeChild(ta);
}

function closeWhatsAppModal() {
    const modal = document.getElementById('whatsappModal');
    const card = document.getElementById('whatsappModalCard');
    if (card) {
        card.classList.remove('scale-100', 'opacity-100');
        card.classList.add('scale-95', 'opacity-0');
    }
    setTimeout(() => {
        if (modal) {
            modal.classList.add('hidden');
            modal.style.display = 'none';
        }
    }, 150);
}
