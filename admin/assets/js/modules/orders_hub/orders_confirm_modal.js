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

            // Clean up any preexisting status menus
            document.querySelectorAll('.status-picker-menu, .status-picker-backdrop').forEach(el => el.remove());

            const backdrop = document.createElement('div');
            backdrop.className = 'status-picker-backdrop fixed inset-0 z-40 bg-black/20 backdrop-blur-[0.5px] transition-opacity';

            const menu = document.createElement('div'), rect = button.getBoundingClientRect();
            menu.className = 'status-picker-menu fixed z-50 w-56 rounded-2xl border border-slate-200 bg-white py-2 shadow-2xl text-sm text-slate-700 divide-y divide-slate-100';

            const cleanup = () => {
                backdrop.remove();
                menu.remove();
            };
            backdrop.onclick = (e) => { e.stopPropagation(); cleanup(); };

            const header = document.createElement('div');
            header.className = 'px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50 flex items-center justify-between';
            header.innerHTML = '<span>ম্যানুয়াল স্ট্যাটাস পরিবর্তন</span><i class="fa-solid fa-xmark text-slate-400 hover:text-slate-600 text-xs cursor-pointer"></i>';
            header.querySelector('i')?.addEventListener('click', () => cleanup());
            menu.appendChild(header);

            const listDiv = document.createElement('div');
            listDiv.className = 'py-1 max-h-72 overflow-y-auto';

            Object.entries(state?.statusMap || {}).forEach(([key, meta]) => {
                if (key === 'all' || meta.manual === false) return;
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'flex items-center justify-between w-full px-4 py-2 text-left hover:bg-slate-50 active:bg-orange-50 text-xs font-semibold transition cursor-pointer';
                item.innerHTML = `<span>${meta.label || key}</span> <span class="w-2.5 h-2.5 rounded-full ${meta.badge?.includes('amber') ? 'bg-amber-500' : (meta.badge?.includes('indigo') ? 'bg-indigo-500' : (meta.badge?.includes('orange') ? 'bg-orange-500' : (meta.badge?.includes('emerald') ? 'bg-emerald-500' : 'bg-rose-500')))}"></span>`;
                item.onclick = (e) => {
                    e.stopPropagation();
                    cleanup();
                    onStatusSelect?.(key);
                };
                listDiv.appendChild(item);
            });
            menu.appendChild(listDiv);

            const menuWidth = 224;
            const topPos = (rect.bottom + 260 > window.innerHeight) ? Math.max(12, rect.top - 250) : (rect.bottom + 6);
            const leftPos = Math.max(12, Math.min(rect.left, window.innerWidth - menuWidth - 12));
            menu.style.top = `${topPos}px`;
            menu.style.left = `${leftPos}px`;

            document.body.appendChild(backdrop);
            document.body.appendChild(menu);
            const onEsc = (ev) => {
                if (ev.key === 'Escape') {
                    backdrop.remove(); menu.remove();
                    document.removeEventListener('keydown', onEsc);
                }
            };
            document.addEventListener('keydown', onEsc);
        }
    };

    window.OrdersHub.ConfirmModal = OrdersConfirmModal;
})(window);
