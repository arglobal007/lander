/**
 * Universal Zero-Fail Clipboard Engine
 * Robust synchronous DOM execution with modern navigator.clipboard fallback,
 * audio chime, haptics, tactile button animations, and reload protection.
 * Supported across Admin, Superadmin, Employee and Public panels.
 * 
 * @package Khajurabazar
 * @version 3.470.0
 */

(function (window) {
    'use strict';

    function executeSyncCopy(text) {
        if (!text) return false;
        const prevActive = document.activeElement;
        let success = false;
        try {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.setAttribute('readonly', '');
            ta.setAttribute('data-prevent-auto-reload', 'true');
            ta.style.position = 'fixed';
            ta.style.top = '0';
            ta.style.left = '0';
            ta.style.width = '2em';
            ta.style.height = '2em';
            ta.style.padding = '0';
            ta.style.border = 'none';
            ta.style.outline = 'none';
            ta.style.boxShadow = 'none';
            ta.style.background = 'transparent';
            ta.style.fontSize = '16px'; // Prevent auto-zoom on iOS Safari/Chrome
            document.body.appendChild(ta);

            ta.focus({ preventScroll: true });
            ta.select();
            ta.setSelectionRange(0, 99999);

            success = document.execCommand('copy');
            document.body.removeChild(ta);
            if (prevActive && prevActive.focus) {
                try { prevActive.focus({ preventScroll: true }); } catch (_) {}
            }
        } catch (_) {
            success = false;
        }
        return Boolean(success);
    }

    function copyToClipboard(text, triggerBtn, evt) {
        if (evt) {
            evt.preventDefault?.();
            evt.stopPropagation?.();
        }
        if (!text) return;

        let successToastMsg = 'ক্লিপবোর্ডে কপি হয়েছে!';
        let btnElement = null;

        if (typeof triggerBtn === 'string' && triggerBtn.trim() !== '') {
            successToastMsg = triggerBtn.trim();
        } else if (triggerBtn && typeof triggerBtn === 'object' && triggerBtn.nodeType) {
            btnElement = triggerBtn;
        }

        // Lock auto-reload to protect user while pasting to courier/messaging apps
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

        const markSuccess = () => {
            if (typeof window.showToast === 'function') {
                window.showToast(successToastMsg, 'success');
            } else if (window.OrdersHub?.showToast) {
                window.OrdersHub.showToast(successToastMsg, 'success');
            } else if (window.Swal) {
                Swal.fire({ toast: true, position: 'top', icon: 'success', title: successToastMsg, timer: 1500, showConfirmButton: false });
            }
            try { window.playOrderChime?.(); } catch (_) {}
            try { if (navigator.vibrate) navigator.vibrate(35); } catch (_) {}

            if (btnElement) {
                const oldHtml = btnElement.innerHTML;
                const oldClass = btnElement.className;
                const isSmall = btnElement.classList.contains('w-7') || btnElement.classList.contains('w-6') || btnElement.classList.contains('w-8') || (btnElement.tagName === 'BUTTON' && btnElement.children.length === 1 && btnElement.children[0].tagName === 'I');
                const isPrimary = btnElement.classList.contains('copy-btn-primary');

                if (isSmall) {
                    btnElement.classList.add('bg-emerald-50', 'border-emerald-500', 'text-emerald-700');
                    btnElement.innerHTML = '<i class="fa-solid fa-check text-emerald-600 text-xs"></i>';
                } else if (isPrimary) {
                    btnElement.className = oldClass.replace(/\b(from-orange-500|to-amber-500|bg-orange-500|hover:bg-orange-600)\b/g, '') + ' bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm';
                    btnElement.innerHTML = '<i class="fa-solid fa-check text-white text-xs sm:text-sm"></i> <span>কপি সম্পন্ন!</span>';
                } else {
                    btnElement.classList.add('bg-emerald-50', 'border-emerald-500', 'text-emerald-700');
                    btnElement.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> <span>কপি হয়েছে!</span>';
                }
                setTimeout(() => {
                    btnElement.className = oldClass;
                    btnElement.innerHTML = oldHtml;
                }, 1600);
            }
        };

        // 1. Synchronous attempt (100% reliable inside user gesture loop)
        const syncSuccess = executeSyncCopy(text);
        if (syncSuccess) {
            markSuccess();
            return;
        }

        // 2. Modern navigator.clipboard fallback
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(text)
                .then(markSuccess)
                .catch(() => {
                    if (typeof window.showToast === 'function') {
                        window.showToast('ক্লিপবোর্ডে কপি করা যায়নি, ম্যানুয়ালি কপি করুন', 'error');
                    }
                });
        } else {
            if (typeof window.showToast === 'function') {
                window.showToast('ক্লিপবোর্ডে কপি করা যায়নি, ম্যানুয়ালি কপি করুন', 'error');
            }
        }
    }

    function copyRowOrder(btn, evt) {
        const e = evt || window.event;
        if (e) {
            e.preventDefault?.();
            e.stopPropagation?.();
        }
        const button = btn?.closest ? (btn.closest('button') || btn.closest('[data-copy]') || btn) : btn;
        const text = button?.dataset?.copy || button?.getAttribute?.('data-copy') || btn?.dataset?.copy || '';
        if (text) {
            copyToClipboard(text, button || btn, e);
        }
    }

    window.copyToClipboard = copyToClipboard;
    window.copyRowOrder = copyRowOrder;
    window.executeSyncCopy = executeSyncCopy;
    window.UniversalClipboard = { copyToClipboard, copyRowOrder, executeSyncCopy };
})(window);
