/**
 * Employee Dashboard Interactive Engine - FAANG Grade Client Logic
 * Handles real-time status updates, instant courier trust display, audio chime, and modal.
 * 
 * @version 3.319.0
 * Rule 3 Compliant: Strict 200-300 lines limit (< 265 lines safe buffer)
 */

window.csrfToken = window.csrfToken || document.querySelector('meta[name="csrf-token"]')?.content || '';
window.currentOrder = null;

let _sharedAudioCtx = null;
function getSharedAudioContext() {
    try {
        if (!_sharedAudioCtx) {
            const AudioCtxClass = window.AudioContext || window.webkitAudioContext;
            if (AudioCtxClass) _sharedAudioCtx = new AudioCtxClass();
        }
        if (_sharedAudioCtx && _sharedAudioCtx.state === 'suspended') {
            _sharedAudioCtx.resume().catch(() => {});
        }
    } catch (_) {}
    return _sharedAudioCtx;
}

function showToast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = `fixed bottom-5 right-5 px-4 py-2.5 rounded-xl text-xs font-semibold text-white z-50 shadow-lg flex items-center gap-2 transition-all transform duration-300 pointer-events-none ${type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'}`;
    t.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i> <span>${msg}</span>`;
    document.body.appendChild(t);
    setTimeout(() => {
        t.style.opacity = '0';
        t.style.transform = 'translateY(10px)';
        setTimeout(() => t.remove(), 300);
    }, 3000);
}

function playOrderChime() {
    try {
        const ctx = getSharedAudioContext();
        if (!ctx) return;
        const now = ctx.currentTime;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.setValueAtTime(587.33, now);
        osc.frequency.setValueAtTime(880, now + 0.15);
        gain.gain.setValueAtTime(0.2, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.4);
        osc.start(now);
        osc.stop(now + 0.45);
        osc.onended = () => {
            try { osc.disconnect(); gain.disconnect(); } catch (_) {}
        };
    } catch (e) {}
}

async function postEmployeeFormData(url, data) {
    const fd = new FormData();
    const token = (typeof window.csrfToken !== 'undefined' ? window.csrfToken : '') || document.querySelector('meta[name="csrf-token"]')?.content || '';
    Object.entries({ csrf_token: token, ...data }).forEach(([k, v]) => fd.append(k, String(v)));
    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: fd
        });
        const text = await res.text();
        let json;
        try {
            json = JSON.parse(text);
        } catch (jsonErr) {
            console.error(`[Employee API Error] ${url} invalid JSON:`, text, jsonErr);
            throw new Error(`সার্ভার থেকে সঠিক তথ্য পাওয়া যায়নি (${res.status})`);
        }
        if (!res.ok && !json.message) {
            console.error(`[Employee API Failure] ${url} HTTP ${res.status}:`, json);
        }
        return json;
    } catch (err) {
        console.error(`[Employee API Network Error] ${url}:`, err);
        throw err;
    }
}

async function updateStatus(orderId, newStatus, selectEl = null) {
    if (typeof handleStatusChange === 'function') return handleStatusChange(orderId, newStatus, selectEl);
    try {
        const d = await postEmployeeFormData('ajax_update_status.php', { order_id: orderId, status: newStatus });
        showToast(d.success ? 'অর্ডার স্ট্যাটাস সফলভাবে আপডেট হয়েছে!' : (d.message || 'ব্যর্থ হয়েছে'), d.success ? 'success' : 'error');
    } catch (err) {
        console.error('[updateStatus Error]', err);
        showToast(err.message || 'নেটওয়ার্ক ত্রুটি! অনুগ্রহ করে আবার চেষ্টা করুন।', 'error');
    }
}

async function viewOrder(orderId) {
    const modal = document.getElementById('orderModal'), content = document.getElementById('modalContent');
    const title = document.getElementById('modalOrderNumber'), src = document.getElementById('modalOrderSource');
    if (!modal || !content) return;
    if (modal.parentElement !== document.body) document.body.appendChild(modal);
    document.body.classList.add('overflow-hidden');
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    content.innerHTML = '<div class="text-center py-10"><i class="fas fa-spinner fa-spin text-3xl text-orange-500"></i><p class="text-xs text-gray-400 mt-2 font-medium">অর্ডার ডেটা লোড হচ্ছে...</p></div>';

    try {
        const d = await postEmployeeFormData('ajax_get_order_details.php', { order_id: orderId });
        if (d.success && d.order) {
            window.currentOrder = d.order;
            if (title) title.textContent = `অর্ডার #${d.order.order_number}`;
            if (src) src.textContent = `${d.order.landing_page_title || 'Direct Store'} • ${d.order.order_date}`;
            renderModalBody(d.order, content);
        } else {
            console.error('[viewOrder Response Error]', d);
            content.innerHTML = `<div class="text-center py-8 text-rose-500 font-medium">${d.message || 'লোড করা সম্ভব হয়নি'}</div>`;
        }
    } catch (err) {
        console.error('[viewOrder Network Error]', err);
        content.innerHTML = `<div class="text-center py-8 text-rose-500 font-medium">নেটওয়ার্ক এরর! (${err.message || 'ব্যর্থ'})</div>`;
    }
}

function renderTrustBadgeHtml(tr) {
    const tot = parseInt(tr.total || 0, 10), del = parseInt(tr.delivered || 0, 10), can = parseInt(tr.cancelled || 0, 10);
    const badge = (tr.badge || 'new').toLowerCase(), rate = tr.rate || 'New', guide = tr.guide || '';
    const styles = {
        vip: { bg: 'bg-emerald-50 text-emerald-800 border-emerald-300', icon: 'fa-crown', lbl: 'VIP' },
        trusted: { bg: 'bg-blue-50 text-blue-800 border-blue-300', icon: 'fa-shield-halved', lbl: 'Trusted' },
        warning: { bg: 'bg-amber-50 text-amber-800 border-amber-300', icon: 'fa-triangle-exclamation', lbl: 'Warning' },
        danger: { bg: 'bg-rose-50 text-rose-800 border-rose-300', icon: 'fa-skull-crossbones', lbl: 'Risk' },
        new: { bg: 'bg-slate-100 text-slate-700 border-slate-300', icon: 'fa-user-plus', lbl: 'New Customer' }
    };
    const isNew = (badge === 'new' || badge === 'unknown' || badge === '' || rate === '0%' || rate === 'New' || (tot === 0 && del === 0 && can === 0));
    let cfg = (isNew && badge !== 'trusted' && badge !== 'vip') ? styles.new : (styles[badge] || styles.trusted);
    let title = (isNew && badge !== 'trusted' && badge !== 'vip') ? 'নতুন গ্রাহক (প্রথম অর্ডার) | কল দিয়ে অর্ডার কনফার্ম করুন' : (tot > 0 ? `সারা বাংলাদেশে মোট পার্সেল: ${tot} টি (সফল: ${del}, ক্যানসেল: ${can})` : 'কুরিয়ার রেকর্ড ক্লিন (কোনো ব্যাড রেকর্ড নেই)');
    if (guide && (!isNew || badge === 'trusted' || badge === 'vip')) title += ` | ${guide}`;
    let text = (isNew && badge !== 'trusted' && badge !== 'vip') ? 'New Customer' : (tot > 0 ? `${cfg.lbl} • ${rate} (${del}/${tot})` : `${cfg.lbl} (${rate})`);
    return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border cursor-help shadow-sm ${cfg.bg}" title="${title}" data-trust-badge><i class="fa-solid ${cfg.icon} text-[10px]"></i> ${text}</span>`;
}

async function refreshTrust(orderId, phone) {
    showToast('সারা বাংলাদেশের কুরিয়ার ডেটা চেক হচ্ছে...', 'success');
    try {
        const d = await postEmployeeFormData('ajax_check_trust.php', { order_id: orderId, phone, refresh: '1' });
        if (d.success && d.trust) {
            showToast('কুরিয়ার ট্রাস্ট ডেটা সফলভাবে আপডেট হয়েছে!', 'success');
            if (window.currentOrder && window.currentOrder.id === orderId) {
                window.currentOrder.trust = d.trust;
                if (typeof renderModalBody === 'function') renderModalBody(window.currentOrder, document.getElementById('modalContent'));
            }
            const badgeHtml = renderTrustBadgeHtml(d.trust);
            document.querySelectorAll(`[data-order-id="${orderId}"] [data-trust-badge]`).forEach(el => { el.outerHTML = badgeHtml; });
        } else {
            console.error('[refreshTrust Response Error]', d);
            showToast(d.message || 'আপডেট করা সম্ভব হয়নি', 'error');
        }
    } catch (err) {
        console.error('[refreshTrust Error]', err);
        showToast(err.message || 'নেটওয়ার্ক এরর!', 'error');
    }
}

function closeModal() {
    const m = document.getElementById('orderModal');
    if (m) {
        m.classList.add('hidden');
        m.style.display = 'none';
    }
    document.body.classList.remove('overflow-hidden');
}

function copyOrderInfo(btn, evt) {
    const e = evt || window.event;
    if (e) { e.preventDefault?.(); e.stopPropagation?.(); }
    if (!window.currentOrder) return;
    const o = window.currentOrder;
    const phone = (o.customer_phone || '').replace(/^880?/, '0');
    const addr = o.clean_shipping_address || o.shipping_address || '';
    const text = o.copy_text || `${o.customer_name}\n${phone}\n${addr}\nCOD: ৳${o.total_amount}`;
    if (typeof window.copyToClipboard === 'function') {
        window.copyToClipboard(text, btn || document.getElementById('modalCopyBtn'), e);
    }
}

document.getElementById('orderModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

window.addEventListener('kb:new_order', function() {
    if (typeof showToast === 'function') {
        showToast('🔔 নতুন অর্ডার সিস্টেমে যুক্ত হয়েছে!', 'success');
    }
});

Object.assign(window, {
    showToast, playOrderChime,
    updateStatus, viewOrder, refreshTrust, closeModal, copyOrderInfo
});