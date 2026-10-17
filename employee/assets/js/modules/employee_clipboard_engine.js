/**
 * Employee Dashboard - Dual-Method Clipboard Engine
 * Robust clipboard copying with audio chime, haptics, and DOM fallback.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    function copyToClipboard(text, triggerBtn, evt) {
        if (evt) {
            evt.preventDefault?.();
            evt.stopPropagation?.();
        }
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

        const markSuccess = () => {
            window.showToast?.('ক্লিপবোর্ডে কপি হয়েছে!', 'success');
            window.playOrderChime?.();
            try { if (navigator.vibrate) navigator.vibrate(35); } catch (e) {}

            if (triggerBtn) {
                const oldHtml = triggerBtn.innerHTML, oldClass = triggerBtn.className;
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
                setTimeout(() => { triggerBtn.className = oldClass; triggerBtn.innerHTML = oldHtml; }, 1600);
            }
        };

        const fallbackCopy = () => {
            const prevActive = document.activeElement;
            try {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.setAttribute('data-prevent-auto-reload', 'true');
                ta.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;font-size:16px;';
                document.body.appendChild(ta);
                if (ta.focus) ta.focus({ preventScroll: true }); else ta.focus();
                ta.select();
                ta.setSelectionRange(0, 99999);
                const successful = document.execCommand('copy');
                document.body.removeChild(ta);
                if (prevActive && prevActive.focus) try { prevActive.focus({ preventScroll: true }); } catch (_) {}
                if (successful) markSuccess(); else window.showToast?.('ক্লিপবোর্ডে কপি করা যায়নি, ম্যানুয়ালি কপি করুন', 'error');
            } catch (err) {
                window.showToast?.('ক্লিপবোর্ড এক্সেস পাওয়া যায়নি', 'error');
            }
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(markSuccess).catch(() => fallbackCopy());
        } else {
            fallbackCopy();
        }
    }

    function copyRowOrder(btn, evt) {
        const e = evt || window.event;
        if (e) { e.preventDefault?.(); e.stopPropagation?.(); }
        const button = btn?.closest ? (btn.closest('button') || btn) : btn;
        const text = button?.dataset?.copy || btn?.dataset?.copy || '';
        if (text) copyToClipboard(text, button || btn, e);
    }

    window.copyToClipboard = copyToClipboard;
    window.copyRowOrder = copyRowOrder;
})(window);
