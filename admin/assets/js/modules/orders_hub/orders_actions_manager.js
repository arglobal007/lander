/**
 * Admin Orders Hub - Actions & Status Manager Module
 * Handles single/bulk status changes, deletions, confirmation modals, and selection states.
 * @package Khajurabazar
 * @version 3.389.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};
    const OrdersActionsManager = {
        init() {
            window.OrdersHub.ConfirmModal?.init(window.OrdersHub.elements);
        },

        openConfirmModal(opts) {
            window.OrdersHub.ConfirmModal?.openConfirmModal(opts, window.OrdersHub.elements);
        },

        closeConfirmModal() {
            window.OrdersHub.ConfirmModal?.closeConfirmModal(window.OrdersHub.elements);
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
            const deletedOrders = state.orders.filter((order) => idSet.has(Number(order.id)));
            const deletedPhones = new Set();
            deletedOrders.forEach((o) => {
                const digits = String(o.customer_phone || '').replace(/\D+/g, '');
                if (digits.length >= 10) deletedPhones.add(digits.slice(-10));
            });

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

            // Zero-latency update: clear duplicate badge on remaining order if companion orders were deleted
            if (deletedPhones.size > 0) {
                const remainingCounts = {};
                state.orders.forEach((o) => {
                    const d = String(o.customer_phone || '').replace(/\D+/g, '');
                    const p10 = d.length >= 10 ? d.slice(-10) : d;
                    if (deletedPhones.has(p10)) remainingCounts[p10] = (remainingCounts[p10] || 0) + 1;
                });
                state.orders.forEach((o) => {
                    const d = String(o.customer_phone || '').replace(/\D+/g, '');
                    const p10 = d.length >= 10 ? d.slice(-10) : d;
                    if (deletedPhones.has(p10)) {
                        const rem = remainingCounts[p10] || 0;
                        if (rem <= 1) {
                            o.is_duplicate = false;
                            o.duplicate_count = rem;
                        } else {
                            o.duplicate_count = rem;
                        }
                    }
                });
            }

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
            window.OrdersHub.ConfirmModal?.openStatusMenu(button, isBulk, state, (key) => {
                if (isBulk) this.performBulkStatus(key, button);
                else this.updateSingleStatus(button.dataset.orderId, key, button);
            });
        },

        async updateSingleStatus(orderId, status, triggerButton = null) {
            if (!orderId) return;
            window.OrdersHub.setButtonLoading(triggerButton, true, 'Updating...');
            try {
                const state = window.OrdersHub.state;
                const targetOrder = state?.orders?.find(o => String(o.id) === String(orderId));
                if (targetOrder) {
                    targetOrder.status = status;
                    const curFilter = (state?.filters?.status || '').toLowerCase();
                    if (curFilter === 'new' || curFilter === 'pending') {
                        state.retainedOrders = state.retainedOrders || new Map();
                        state.retainedOrders.set(Number(orderId), {
                            ...targetOrder,
                            status: status,
                            _isSessionConfirmed: true,
                            _confirmedAt: Date.now()
                        });
                    }
                }
                await window.OrdersHub.fetchJSON({ action: 'status', order_id: Number(orderId), status });
                window.OrdersHub.showToast('Status updated.', 'success');
                window.OrderSyncBus?.broadcast('order_status_changed', { orderId, status, source: 'orders_hub' });
                await window.OrdersHub.refreshOrders({ silent: true, force: true });
            } catch (error) {
                console.error('[OrdersHub updateSingleStatus Error]', error);
                window.OrdersHub.showToast(error.message || 'Unable to update status.', 'error');
                await window.OrdersHub.refreshOrders({ silent: true, force: true }).catch(() => {});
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
                const curFilter = (state?.filters?.status || '').toLowerCase();
                if (curFilter === 'new' || curFilter === 'pending') {
                    state.retainedOrders = state.retainedOrders || new Map();
                    orderIds.forEach(id => {
                        const o = state.orders.find(ord => Number(ord.id) === Number(id));
                        if (o) state.retainedOrders.set(Number(id), { ...o, status, _isSessionConfirmed: true, _confirmedAt: Date.now() });
                    });
                }
                await window.OrdersHub.fetchJSON({ action: 'bulk_status', order_ids: orderIds, status });
                window.OrdersHub.showToast('Bulk status update complete.', 'success');
                state.selected.clear();
                window.OrderSyncBus?.broadcast('order_status_changed', { orderIds, status, source: 'orders_hub' });
                await window.OrdersHub.refreshOrders({ silent: true, force: true });
            } catch (error) {
                console.error('[OrdersHub performBulkStatus Error]', error);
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
