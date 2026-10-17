/**
 * Admin Orders Hub - Actions & Status Manager Module
 * Handles single/bulk status changes, deletions, confirmation modals, and selection states.
 * @package Khajurabazar
 * @version 3.389.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};
    const confirmState = { onConfirm: null };

    const OrdersActionsManager = {
        init() {
            const { elements } = window.OrdersHub;
            elements?.confirmCancel?.addEventListener('click', () => this.closeConfirmModal());
            elements?.confirmModal?.addEventListener('click', (e) => { if (e.target === elements.confirmModal) this.closeConfirmModal(); });
            elements?.confirmAccept?.addEventListener('click', () => {
                const handler = confirmState.onConfirm;
                this.closeConfirmModal();
                if (typeof handler === 'function') handler();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && elements?.confirmModal && !elements.confirmModal.classList.contains('hidden')) {
                    this.closeConfirmModal();
                }
            });
        },

        openConfirmModal({ message, confirmLabel = 'Delete', onConfirm }) {
            const { elements } = window.OrdersHub;
            if (!elements?.confirmModal) { if (typeof onConfirm === 'function') onConfirm(); return; }
            if (elements.confirmMessage) elements.confirmMessage.textContent = message;
            if (elements.confirmAccept) elements.confirmAccept.textContent = confirmLabel;
            elements.confirmModal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            confirmState.onConfirm = typeof onConfirm === 'function' ? onConfirm : null;
            elements.confirmAccept?.focus();
        },

        closeConfirmModal() {
            const { elements } = window.OrdersHub;
            if (!elements?.confirmModal) return;
            elements.confirmModal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            confirmState.onConfirm = null;
        },

        updateBulkButtons() {
            const { state, elements } = window.OrdersHub;
            const hasSelection = state.selected.size > 0;
            elements?.bulkButtons?.forEach((button) => {
                if (button.dataset.bulk === 'export') {
                    button.disabled = false;
                    const icon = '<i class="fa-solid fa-file-export text-slate-500"></i>';
                    button.innerHTML = hasSelection ? `${icon} Export Selected (${state.selected.size})` : `${icon} Export CSV`;
                } else {
                    button.disabled = !hasSelection;
                }
            });
            if (elements?.selectAll) {
                const checkboxes = elements.tableBody?.querySelectorAll('.order-select') || [];
                const selectedOnPage = Array.from(checkboxes).filter((cb) => cb.checked).length;
                elements.selectAll.checked = checkboxes.length > 0 && selectedOnPage === checkboxes.length;
            }
        },

        removeOrdersFromState(orderIds = []) {
            const { state } = window.OrdersHub;
            const normalized = Array.from(new Set(orderIds.map(Number).filter((id) => id > 0)));
            if (!normalized.length) return 0;

            const idSet = new Set(normalized), beforeCount = state.orders.length;
            state.orders.forEach((order) => {
                if (idSet.has(Number(order.id))) {
                    const st = (order.status || '').toLowerCase();
                    if (st in state.kpis && state.kpis[st] > 0) state.kpis[st] = Math.max(0, state.kpis[st] - 1);
                }
            });
            if ('all_orders' in state.kpis) state.kpis.all_orders = Math.max(0, Number(state.kpis.all_orders || 0) - normalized.length);
            window.OrdersHub.TableRenderer.updateKpis();

            state.orders = state.orders.filter((order) => !idSet.has(Number(order.id)));
            normalized.forEach((id) => state.selected.delete(String(id)));
            window.OrdersHub.TableRenderer.renderOrders();
            this.updateBulkButtons();

            const removedCount = beforeCount - state.orders.length;
            if (removedCount > 0) {
                state.pagination.total = Math.max(0, Number(state.pagination.total || 0) - removedCount);
                const perPage = Number(state.filters.per_page || state.options?.per_page?.[0] || 20);
                const pageStart = ((Number(state.pagination.page || 1) - 1) * perPage) + 1;
                state.pagination.from = state.orders.length > 0 ? Math.min(pageStart, state.pagination.total || pageStart) : 0;
                state.pagination.to = state.orders.length > 0 ? state.pagination.from + state.orders.length - 1 : 0;
                window.OrdersHub.TableRenderer.updatePagination();
            }
            return removedCount;
        },

        openStatusMenu(button, isBulk = false) {
            const { state } = window.OrdersHub;
            if (!isBulk && button.dataset.courierLocked === 'true') {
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

            Object.entries(state.statusMap).forEach(([key, meta]) => {
                if (key === 'all' || meta.manual === false) return;
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'flex items-center justify-between w-full px-4 py-2 text-left hover:bg-slate-50 text-xs font-semibold transition cursor-pointer';
                item.innerHTML = `<span>${meta.label || key}</span> <span class="w-2 h-2 rounded-full ${meta.badge?.includes('amber') ? 'bg-amber-500' : (meta.badge?.includes('indigo') ? 'bg-indigo-500' : (meta.badge?.includes('orange') ? 'bg-orange-500' : 'bg-rose-500'))}"></span>`;
                item.addEventListener('click', async () => {
                    cleanup();
                    if (isBulk) await this.performBulkStatus(key, button);
                    else await this.updateSingleStatus(button.dataset.orderId, key, button);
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
            };
            const onClickOutside = e => { if (!menu.contains(e.target)) cleanup(); };
            document.body.appendChild(menu);
            setTimeout(() => document.addEventListener('click', onClickOutside), 0);
        },

        async updateSingleStatus(orderId, status, triggerButton = null) {
            if (!orderId) return;
            window.OrdersHub.setButtonLoading(triggerButton, true, 'Updating...');
            try {
                await window.OrdersHub.fetchJSON({ action: 'status', order_id: Number(orderId), status });
                window.OrdersHub.showToast('Status updated.', 'success');
                window.OrderSyncBus?.broadcast('order_status_changed', { orderId, status, source: 'orders_hub' });
                await window.OrdersHub.refreshOrders();
            } catch (error) {
                window.OrdersHub.showToast(error.message || 'Unable to update status.', 'error');
            } finally {
                window.OrdersHub.setButtonLoading(triggerButton, false);
            }
        },

        async performBulkStatus(status, triggerButton = null) {
            const { state } = window.OrdersHub;
            if (!state.selected.size) return window.OrdersHub.showToast('Select at least one order.', 'error');
            const orderIds = Array.from(state.selected).map(Number);
            window.OrdersHub.setButtonLoading(triggerButton, true, 'Updating...');
            try {
                await window.OrdersHub.fetchJSON({ action: 'bulk_status', order_ids: orderIds, status });
                window.OrdersHub.showToast('Bulk status update complete.', 'success');
                state.selected.clear();
                window.OrderSyncBus?.broadcast('order_status_changed', { orderIds, status, source: 'orders_hub' });
                await window.OrdersHub.refreshOrders();
            } catch (error) {
                window.OrdersHub.showToast(error.message || 'Unable to process bulk action.', 'error');
            } finally {
                window.OrdersHub.setButtonLoading(triggerButton, false);
            }
        },

        async executeDeletion(orderIds, isBulk, triggerButton = null) {
            const { state } = window.OrdersHub;
            const ids = Array.isArray(orderIds) ? orderIds : [orderIds];
            if (!ids.length) return window.OrdersHub.showToast('Select a valid order to delete.', 'error');

            window.OrdersHub.setButtonLoading(triggerButton, true, 'Deleting...');
            let succeeded = false;
            try {
                const payload = isBulk ? { action: 'bulk_delete', order_ids: ids.map(Number) } : { action: 'delete', order_id: Number(ids[0]) };
                await window.OrdersHub.fetchJSON(payload);
                this.removeOrdersFromState(ids);
                if (state.orders.length === 0 && state.pagination.page > 1 && state.pagination.total > 0) {
                    state.filters.page = state.pagination.page - 1;
                    state.pagination.page = state.filters.page;
                }
                window.OrdersHub.showToast(isBulk ? 'Selected orders deleted.' : 'Order deleted.', 'success');
                succeeded = true;
                window.OrderSyncBus?.broadcast('order_deleted', isBulk ? { orderIds: ids, source: 'orders_hub' } : { orderId: ids[0], source: 'orders_hub' });
            } catch (error) {
                window.OrdersHub.showToast(error.message || 'Unable to delete order.', 'error');
            }
            if (succeeded) {
                try { await window.OrdersHub.refreshOrders({ silent: true }); } catch {}
            }
            window.OrdersHub.setButtonLoading(triggerButton, false);
        },

        deleteSingleOrder(orderId, triggerButton = null) { return this.executeDeletion(orderId, false, triggerButton); },
        deleteSelectedOrders(triggerButton = null) {
            const { state } = window.OrdersHub;
            if (!state.selected.size) return window.OrdersHub.showToast('Select at least one order.', 'error');
            return this.executeDeletion(Array.from(state.selected), true, triggerButton);
        }
    };

    window.OrdersHub.ActionsManager = OrdersActionsManager;
})(window);
