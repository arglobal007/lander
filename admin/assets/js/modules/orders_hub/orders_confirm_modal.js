/**
 * Admin Orders Hub - Confirm Modal & Status Menu Helper
 * Handles deletion confirmation modals, ESC listeners, and dynamic status picker menu.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};
    const confirmState = { onConfirm: null };

    const OrdersConfirmModal = {
        init(elements) {
            elements?.confirmCancel?.addEventListener('click', () => this.closeConfirmModal(elements));
            elements?.confirmModal?.addEventListener('click', (e) => { if (e.target === elements.confirmModal) this.closeConfirmModal(elements); });
            elements?.confirmAccept?.addEventListener('click', () => {
                const handler = confirmState.onConfirm;
                this.closeConfirmModal(elements);
                if (typeof handler === 'function') handler();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && elements?.confirmModal && !elements.confirmModal.classList.contains('hidden')) {
                    this.closeConfirmModal(elements);
                }
            });
        },

        openConfirmModal({ message, confirmLabel = 'Delete', onConfirm }, elements) {
            if (!elements?.confirmModal) { if (typeof onConfirm === 'function') onConfirm(); return; }
            if (elements.confirmMessage) elements.confirmMessage.textContent = message;
            if (elements.confirmAccept) elements.confirmAccept.textContent = confirmLabel;
            elements.confirmModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            confirmState.onConfirm = typeof onConfirm === 'function' ? onConfirm : null;
            elements.confirmAccept?.focus();
        },

        closeConfirmModal(elements) {
            if (!elements?.confirmModal) return;
            elements.confirmModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            confirmState.onConfirm = null;
        },

        openStatusMenu(button, isBulk, state, onStatusSelect) {
            if (!isBulk && button?.dataset?.courierLocked === 'true') {
                window.openCourierTrackingModal?.(button.dataset.orderId);
                return;
            }

            const menu = document.createElement('div'), rect = button.getBoundingClientRect();
            menu.className = 'fixed z-50 w-52 rounded-2xl border border-slate-200 bg-white py-2 shadow-xl text-sm text-slate-700 divide-y divide-slate-100';

            const header = document.createElement('div');
            header.className = 'px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50';
            header.textContent = 'ম্যানুয়াল স্ট্যাটাস পরিবর্তন';
            menu.appendChild(header);

            const listDiv = document.createElement('div');
            listDiv.className = 'py-1';

            Object.entries(state?.statusMap || {}).forEach(([key, meta]) => {
                if (key === 'all' || meta.manual === false) return;
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'flex items-center justify-between w-full px-4 py-2 text-left hover:bg-slate-50 text-xs font-semibold transition cursor-pointer';
                item.innerHTML = `<span>${meta.label || key}</span> <span class="w-2 h-2 rounded-full ${meta.badge?.includes('amber') ? 'bg-amber-500' : (meta.badge?.includes('indigo') ? 'bg-indigo-500' : (meta.badge?.includes('orange') ? 'bg-orange-500' : 'bg-rose-500'))}"></span>`;
                item.addEventListener('click', async () => {
                    cleanup();
                    onStatusSelect?.(key);
                });
                listDiv.appendChild(item);
            });
            menu.appendChild(listDiv);

            const menuWidth = 208;
            menu.style.top = `${(rect.bottom + 240 > window.innerHeight) ? Math.max(12, rect.top - 210) : (rect.bottom + 6)}px`;
            menu.style.left = `${Math.max(12, Math.min(rect.left, window.innerWidth - menuWidth - 12))}px`;

            const cleanup = () => {
                if (document.body.contains(menu)) document.body.removeChild(menu);
                document.removeEventListener('click', onClickOutside);
                document.removeEventListener('pointerdown', onClickOutside);
            };
            const onClickOutside = e => { if (!menu.contains(e.target)) cleanup(); };
            document.body.appendChild(menu);
            setTimeout(() => {
                document.addEventListener('click', onClickOutside);
                document.addEventListener('pointerdown', onClickOutside);
            }, 0);
        }
    };

    window.OrdersHub.ConfirmModal = OrdersConfirmModal;
})(window);
