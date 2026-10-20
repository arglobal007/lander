/**
 * Employee Order Details Client Module
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 200 lines (FAANG Modular Rule 3)
 */

(function () {
    'use strict';

    const cfg = window.ORDER_DETAILS_CONFIG || {
        orderId: 0,
        csrfToken: '',
        updateUrl: 'ajax_update_status.php'
    };

    function showToast(message, type = 'success') {
        let toastContainer = document.getElementById('employeeToastContainer');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'employeeToastContainer';
            toastContainer.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm';
            document.body.appendChild(toastContainer);
        }

        const toast = document.createElement('div');
        const isSuccess = type === 'success';
        toast.className = `flex items-center gap-2.5 px-4 py-3 rounded-xl text-xs font-bold shadow-lg transition-all transform duration-300 translate-y-2 opacity-0 ${
            isSuccess ? 'bg-emerald-800 text-white border border-emerald-700' : 'bg-rose-800 text-white border border-rose-700'
        }`;
        toast.innerHTML = `
            <i class="fa-solid ${isSuccess ? 'fa-circle-check text-emerald-300' : 'fa-circle-exclamation text-rose-300'} text-sm"></i>
            <span>${message}</span>
        `;
        toastContainer.appendChild(toast);

        requestAnimationFrame(() => {
            toast.classList.remove('translate-y-2', 'opacity-0');
        });

        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 300);
        }, 3200);
    }

    function copyToClipboard(text, successMsg = 'ক্লিপবোর্ডে কপি হয়েছে!') {
        if (!text) return;
        window.__kb_last_copy_time = Date.now();
        window.__kb_lock_reload_until = Date.now() + 180000;
        try {
            document.body.setAttribute('data-prevent-auto-reload', 'true');
            setTimeout(() => {
                if (Date.now() >= (window.__kb_lock_reload_until || 0)) {
                    document.body.removeAttribute('data-prevent-auto-reload');
                }
            }, 180000);
        } catch (_) {}

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => {
                showToast(successMsg, 'success');
            }).catch(() => fallbackCopy(text, successMsg));
        } else {
            fallbackCopy(text, successMsg);
        }
    }

    function fallbackCopy(text, successMsg) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.setAttribute('data-prevent-auto-reload', 'true');
        ta.style.position = 'fixed';
        ta.style.top = '-9999px';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        showToast(successMsg, 'success');
    }

    function copyFullOrder() {
        const orderSummary = window.ORDER_DETAILS_CONFIG?.summaryText || '';
        if (orderSummary) {
            copyToClipboard(orderSummary, 'অর্ডারের সম্পূর্ণ বিবরণ কপি হয়েছে!');
        } else {
            // Build dynamically from DOM
            const name = document.querySelector('strong.text-gray-900')?.textContent?.trim() || '';
            const phone = document.querySelector('strong.font-mono')?.textContent?.trim() || '';
            const address = document.querySelector('.bg-gray-50.p-3')?.textContent?.trim() || '';
            const total = document.querySelector('strong.text-orange-600')?.textContent?.trim() || '';

            const cleanName = name.replace(/^(?:নাম|গ্রাহকের নাম|কাস্টমার|Name)\s*[-:：ঃ=]?\s*/i, '');
            const cleanPhone = phone.replace(/^880?/, '0');
            const cleanAddr = address.replace(/^(?:ঠিকানা|এড্রেস|Address)\s*[-:：ঃ=]?\s*/i, '');
            const cleanTotal = total ? `COD: ${total}` : '';
            const summary = [cleanName, cleanPhone, cleanAddr, cleanTotal].filter(Boolean).join('\n');
            copyToClipboard(summary, 'অর্ডারের বিবরণ কপি হয়েছে!');
        }
    }

    async function updateOrderStatus() {
        const select = document.getElementById('orderStatusSelect');
        const noteInput = document.getElementById('statusChangeNote');
        const btn = document.getElementById('btnSaveStatus');

        if (!select || !btn) return;

        const newStatus = select.value;
        const note = noteInput ? noteInput.value.trim() : '';
        const orderId = cfg.orderId;

        if (!orderId || !newStatus) {
            showToast('স্ট্যাটাস নির্বাচন সঠিক নয়।', 'error');
            return;
        }

        btn.disabled = true;
        btn.style.opacity = '0.7';
        const icon = btn.querySelector('i');
        if (icon) icon.className = 'fa-solid fa-spinner fa-spin';

        const formData = new URLSearchParams();
        formData.append('order_id', String(orderId));
        formData.append('status', newStatus);
        formData.append('note', note);
        formData.append('csrf_token', cfg.csrfToken);

        try {
            const response = await fetch(cfg.updateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData.toString()
            });

            const data = await response.json();

            if (data && data.success) {
                showToast(data.message || 'স্ট্যাটাস সফলভাবে আপডেট করা হয়েছে!', 'success');
                btn.disabled = false;
                btn.style.opacity = '1';
                if (icon) icon.className = 'fa-solid fa-check';
                fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.text())
                    .then(html => {
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const curMain = document.querySelector('main');
                        const nextMain = doc.querySelector('main');
                        if (curMain && nextMain) curMain.innerHTML = nextMain.innerHTML;
                    }).catch(() => {});
            } else {
                showToast(data?.message || 'স্ট্যাটাস আপডেট ব্যর্থ হয়েছে।', 'error');
                btn.disabled = false;
                btn.style.opacity = '1';
                if (icon) icon.className = 'fa-solid fa-check';
            }
        } catch (err) {
            console.error('Status update error:', err);
            showToast('সার্ভার ত্রুটি: ' + err.message, 'error');
            btn.disabled = false;
            btn.style.opacity = '1';
            if (icon) icon.className = 'fa-solid fa-check';
        }
    }

    // Attach to window
    window.showToast = showToast;
    window.copyToClipboard = copyToClipboard;
    window.copyFullOrder = copyFullOrder;
    window.updateOrderStatus = updateOrderStatus;
})();
