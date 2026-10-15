/**
 * Employee Dashboard Interactive Engine - FAANG Grade Client Logic
 * Handles real-time status updates, instant courier trust display, audio chime, and modal.
 */
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
window.currentOrder = null;

function showToast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = `fixed bottom-5 right-5 px-4 py-2.5 rounded-xl text-xs font-semibold text-white z-50 shadow-lg flex items-center gap-2 transition-all transform duration-300 ${type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'}`;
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
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.setValueAtTime(587.33, ctx.currentTime);
        osc.frequency.setValueAtTime(880, ctx.currentTime + 0.15);
        gain.gain.setValueAtTime(0.2, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.45);
    } catch (e) {}
}

/**
 * Robust Dual-Method Clipboard Engine (Works on all mobile and desktop browsers)
 */
function copyToClipboard(text, triggerBtn) {
    if (!text) return;

    // Lock lifecycle updater to prevent any unprompted page reload on copy / app-switch
    window.__kb_last_copy_time = Date.now();
    try {
        document.body.setAttribute('data-prevent-auto-reload', 'true');
        setTimeout(() => document.body.removeAttribute('data-prevent-auto-reload'), 45000);
    } catch (_) {}

    const markSuccess = () => {
        showToast('ক্লিপবোর্ডে কপি হয়েছে!', 'success');
        playOrderChime();
        try {
            if (navigator.vibrate) navigator.vibrate(35);
        } catch (e) {}

        if (triggerBtn) {
            const oldHtml = triggerBtn.innerHTML;
            const oldClass = triggerBtn.className;
            const isSmall = triggerBtn.classList.contains('w-7') || triggerBtn.classList.contains('w-6') || triggerBtn.classList.contains('w-8') || (triggerBtn.tagName === 'BUTTON' && triggerBtn.children.length === 1 && triggerBtn.children[0].tagName === 'I');
            const isPrimary = triggerBtn.classList.contains('copy-btn-primary');
            
            if (isSmall) {
                triggerBtn.classList.add('bg-emerald-50', 'border-emerald-500', 'text-emerald-700');
                triggerBtn.innerHTML = '<i class="fas fa-check text-emerald-600 text-xs"></i>';
            } else if (isPrimary) {
                triggerBtn.className = oldClass.replace(/\b(from-orange-500|to-amber-500|bg-orange-500|hover:bg-orange-600)\b/g, '') + ' bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm';
                triggerBtn.innerHTML = '<i class="fas fa-check text-white text-xs sm:text-sm"></i> <span>কপি সম্পন্ন!</span>';
            } else {
                triggerBtn.classList.add('bg-emerald-50', 'border-emerald-500', 'text-emerald-700');
                triggerBtn.innerHTML = '<i class="fas fa-check text-emerald-600"></i> <span>কপি হয়েছে!</span>';
            }

            setTimeout(() => {
                triggerBtn.className = oldClass;
                triggerBtn.innerHTML = oldHtml;
            }, 1600);
        }
    };

    const fallbackCopy = () => {
        const prevActive = document.activeElement;
        try {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.top = '-9999px';
            ta.style.left = '-9999px';
            ta.style.opacity = '0';
            ta.style.fontSize = '16px'; // Prevent viewport zoom on iOS
            document.body.appendChild(ta);
            if (ta.focus) {
                ta.focus({ preventScroll: true });
            } else {
                ta.focus();
            }
            ta.select();
            ta.setSelectionRange(0, 99999);
            const successful = document.execCommand('copy');
            document.body.removeChild(ta);
            if (prevActive && prevActive.focus) {
                try { prevActive.focus({ preventScroll: true }); } catch (_) {}
            }
            if (successful) {
                markSuccess();
            } else {
                showToast('ক্লিপবোর্ডে কপি করা যায়নি, ম্যানুয়ালি কপি করুন', 'error');
            }
        } catch (err) {
            showToast('ক্লিপবোর্ড এক্সেস পাওয়া যায়নি', 'error');
        }
    };

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text)
            .then(markSuccess)
            .catch(() => fallbackCopy());
    } else {
        fallbackCopy();
    }
}

function copyRowOrder(btn, evt) {
    if (evt) {
        evt.preventDefault?.();
        evt.stopPropagation?.();
    } else if (window.event) {
        window.event.preventDefault?.();
        window.event.stopPropagation?.();
    }
    const button = btn?.closest ? (btn.closest('button') || btn) : btn;
    const text = button?.dataset?.copy || btn?.dataset?.copy || '';
    if (text) {
        copyToClipboard(text, button || btn);
    }
}

function updateStatus(orderId, newStatus, selectEl = null) {
    if (typeof handleStatusChange === 'function') {
        handleStatusChange(orderId, newStatus, selectEl);
        return;
    }
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('status', newStatus);
    formData.append('csrf_token', csrfToken);

    fetch('ajax_update_status.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(d => {
            showToast(d.success ? 'অর্ডার স্ট্যাটাস সফলভাবে আপডেট হয়েছে!' : (d.message || 'ব্যর্থ হয়েছে'), d.success ? 'success' : 'error');
        })
        .catch(() => showToast('নেটওয়ার্ক ত্রুটি! অনুগ্রহ করে আবার চেষ্টা করুন।', 'error'));
}

function viewOrder(orderId) {
    const modal = document.getElementById('orderModal');
    const content = document.getElementById('modalContent');
    const title = document.getElementById('modalOrderNumber');
    const src = document.getElementById('modalOrderSource');
    
    modal.classList.remove('hidden');
    content.innerHTML = '<div class="text-center py-10"><i class="fas fa-spinner fa-spin text-3xl text-orange-500"></i><p class="text-xs text-gray-400 mt-2 font-medium">অর্ডার ডেটা লোড হচ্ছে...</p></div>';

    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('csrf_token', csrfToken);

    fetch('ajax_get_order_details.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(d => {
            if (d.success && d.order) {
                const o = d.order;
                window.currentOrder = o;
                title.textContent = `অর্ডার #${o.order_number}`;
                src.textContent = `${o.landing_page_title || 'Direct Store'} • ${o.order_date}`;
                renderModalBody(o, content);
            } else {
                content.innerHTML = `<div class="text-center py-8 text-rose-500 font-medium">${d.message || 'লোড করা সম্ভব হয়নি'}</div>`;
            }
        })
        .catch(() => { content.innerHTML = '<div class="text-center py-8 text-rose-500 font-medium">নেটওয়ার্ক এরর!</div>'; });
}

function renderTrustBadgeHtml(tr) {
    const tot = parseInt(tr.total || 0, 10);
    const del = parseInt(tr.delivered || 0, 10);
    const can = parseInt(tr.cancelled || 0, 10);
    const badge = (tr.badge || 'new').toLowerCase();
    const rate = tr.rate || 'New';
    const guide = tr.guide || '';

    const styles = {
        vip: { bg: 'bg-emerald-50 text-emerald-800 border-emerald-300', icon: 'fa-crown', lbl: 'VIP' },
        trusted: { bg: 'bg-blue-50 text-blue-800 border-blue-300', icon: 'fa-shield-halved', lbl: 'Trusted' },
        warning: { bg: 'bg-amber-50 text-amber-800 border-amber-300', icon: 'fa-triangle-exclamation', lbl: 'Warning' },
        danger: { bg: 'bg-rose-50 text-rose-800 border-rose-300', icon: 'fa-skull-crossbones', lbl: 'Risk' },
        new: { bg: 'bg-slate-100 text-slate-700 border-slate-300', icon: 'fa-user-plus', lbl: 'New Customer' }
    };

    const isNew = (badge === 'new' || badge === 'unknown' || badge === '' || rate === '0%' || rate === 'New' || (tot === 0 && del === 0 && can === 0));
    let cfg = styles[badge] || styles.trusted;
    let title = '';
    let text = '';

    if (isNew && badge !== 'trusted' && badge !== 'vip') {
        cfg = styles.new;
        title = 'নতুন গ্রাহক (প্রথম অর্ডার) | কল দিয়ে অর্ডার কনফার্ম করুন';
        text = 'New Customer';
    } else {
        title = tot > 0 
            ? `সারা বাংলাদেশে মোট পার্সেল: ${tot} টি (সফল: ${del}, ক্যানসেল: ${can})` 
            : `কুরিয়ার রেকর্ড ক্লিন (কোনো ব্যাড রেকর্ড নেই)`;
        if (guide) title += ` | ${guide}`;
        text = tot > 0 ? `${cfg.lbl} • ${rate} (${del}/${tot})` : `${cfg.lbl} (${rate})`;
    }

    return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold border cursor-help shadow-sm ${cfg.bg}" title="${title}" data-trust-badge><i class="fa-solid ${cfg.icon} text-[10px]"></i> ${text}</span>`;
}

function refreshTrust(orderId, phone) {
    showToast('সারা বাংলাদেশের কুরিয়ার ডেটা চেক হচ্ছে...', 'success');
    const fd = new FormData();
    fd.append('order_id', orderId);
    fd.append('phone', phone);
    fd.append('refresh', '1');
    fd.append('csrf_token', csrfToken);

    fetch('ajax_check_trust.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success && d.trust) {
                showToast('কুরিয়ার ট্রাস্ট ডেটা সফলভাবে আপডেট হয়েছে!', 'success');
                if (window.currentOrder && window.currentOrder.id === orderId) {
                    window.currentOrder.trust = d.trust;
                    if (typeof renderModalBody === 'function') {
                        renderModalBody(window.currentOrder, document.getElementById('modalContent'));
                    }
                }
                const badgeHtml = renderTrustBadgeHtml(d.trust);
                document.querySelectorAll(`[data-order-id="${orderId}"] [data-trust-badge]`).forEach(el => {
                    el.outerHTML = badgeHtml;
                });
            } else {
                showToast(d.message || 'আপডেট করা সম্ভব হয়নি', 'error');
            }
        });
}

function closeModal() {
    document.getElementById('orderModal')?.classList.add('hidden');
}

function copyOrderInfo(btn) {
    if (!window.currentOrder) return;
    const o = window.currentOrder;
    const phone = (o.customer_phone || '').replace(/^880?/, '0');
    const addr = o.clean_shipping_address || o.shipping_address || '';
    const text = o.copy_text || `${o.customer_name}\n${phone}\n${addr}\nCOD: ৳${o.total_amount}`;
    copyToClipboard(text, btn || document.getElementById('modalCopyBtn'));
}

document.getElementById('orderModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

// Listen for realtime new order pulse to refresh dashboard counts smoothly
window.addEventListener('kb:new_order', function() {
    if (typeof showToast === 'function') {
        showToast('🔔 নতুন অর্ডার সিস্টেমে যুক্ত হয়েছে!', 'success');
    }
});

// Global Window Exports for Inline HTML Event Handlers
Object.assign(window, {
    showToast, playOrderChime, copyToClipboard, copyRowOrder,
    updateStatus, viewOrder, refreshTrust, closeModal, copyOrderInfo
});
