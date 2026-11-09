/**
 * Admin Orders Hub - Event Dispatcher & Interaction Module
 * Handles table body clicks, bulk action triggers, and filter form bindings.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    const EventsManager = {
        init(refreshOrders) {
            const { state, elements } = window.OrdersHub;
            if (!elements) return;

            // Pagination Buttons
            elements.paginationButtons?.forEach((btn) => btn.addEventListener('click', (e) => {
                e.preventDefault();
                const act = e.currentTarget.dataset.pageAction;
                if (act === 'prev' && state.pagination.page > 1) state.filters.page = state.pagination.page - 1;
                else if (act === 'next' && state.pagination.page < state.pagination.pages) state.filters.page = state.pagination.page + 1;
                else return;
                refreshOrders({ trigger: e.currentTarget });
            }));

            // Table Body Checkbox Change
            elements.tableBody?.addEventListener('change', (e) => {
                if (!e.target?.classList.contains('order-select')) return;
                e.target.checked ? state.selected.add(e.target.value) : state.selected.delete(e.target.value);
                window.OrdersHub.ActionsManager.updateBulkButtons();
            });

            // Select All Checkbox Change
            elements.selectAll?.addEventListener('change', () => {
                const chk = Boolean(elements.selectAll.checked);
                (elements.tableBody?.querySelectorAll('.order-select') || []).forEach(cb => {
                    cb.checked = chk; chk ? state.selected.add(cb.value) : state.selected.delete(cb.value);
                });
                window.OrdersHub.ActionsManager.updateBulkButtons();
            });

            // Table Body Click Actions
            elements.tableBody?.addEventListener('click', (event) => {
                const copyBtn = event.target.closest('[data-action="copy_order"]');
                if (copyBtn) {
                    const row = copyBtn.closest('tr');
                    const copyText = copyBtn.dataset.copy || row?.dataset.copy;
                    if (copyText) return window.copyToClipboard(copyText, copyBtn, event);
                    const orderId = copyBtn.dataset.orderId || row?.dataset.orderId;
                    const order = state.orders?.find(o => String(o.id) === String(orderId));
                    if (order) {
                        const txt = order.copy_text || `${order.customer_name || ''}\n${order.customer_phone || ''}\n${order.clean_address || order.shipping_address || ''}\n${order.product_summary || ''}\nCOD: ${order.total_amount || ''}`;
                        return window.copyToClipboard(txt, copyBtn, event);
                    }
                }
                const statusBtn = event.target.closest('[data-status]');
                if (statusBtn) return window.OrdersHub.ActionsManager.openStatusMenu(statusBtn, false);
                const sfBtn = event.target.closest('[data-action="push_steadfast"]');
                if (sfBtn) return window.OrdersHub.CourierModal.handlePushAction(sfBtn);
                const ptBtn = event.target.closest('[data-action="push_pathao"]');
                if (ptBtn) return window.OrdersHub.CourierModal.openPathaoModal(ptBtn);
                const delBtn = event.target.closest('[data-action="delete"]');
                if (delBtn) {
                    const row = delBtn.closest('tr');
                    return window.OrdersHub.ActionsManager.openConfirmModal({
                        message: `Delete ${row?.dataset.orderLabel || 'this order'}? This action cannot be undone.`,
                        confirmLabel: 'Delete Order',
                        onConfirm: () => window.OrdersHub.ActionsManager.deleteSingleOrder(row?.dataset.orderId, delBtn),
                    });
                }
                const editBtn = event.target.closest('[data-action="edit"]');
                if (editBtn && typeof window.openAdminEditOrderModal === 'function') return window.openAdminEditOrderModal(editBtn.dataset.orderId);
                const viewBtn = event.target.closest('[data-action="view"]');
                if (viewBtn) window.OrdersHub.DrawerManager.openDrawerWithOrder(viewBtn.dataset.orderId, viewBtn);
            });

            // Mobile Cards Container Click & Change Actions
            const cardsContainer = document.getElementById('ordersCardsContainer');
            cardsContainer?.addEventListener('click', (event) => {
                const copyBtn = event.target.closest('[data-action="copy_order"]');
                if (copyBtn) {
                    const card = copyBtn.closest('[data-order-id]');
                    const copyText = copyBtn.dataset.copy || card?.dataset.copy;
                    if (copyText) return window.copyToClipboard(copyText, copyBtn, event);
                    const orderId = card?.dataset.orderId;
                    const order = state.orders?.find(o => String(o.id) === String(orderId));
                    if (order) {
                        const txt = order.copy_text || `${order.customer_name || ''}\n${order.customer_phone || ''}\n${order.clean_address || order.shipping_address || ''}\n${order.product_summary || ''}\nCOD: ${order.total_amount || ''}`;
                        return window.copyToClipboard(txt, copyBtn, event);
                    }
                }
                const statusBtn = event.target.closest('[data-status]');
                if (statusBtn) return window.OrdersHub.ActionsManager.openStatusMenu(statusBtn, false);
                const sfBtn = event.target.closest('[data-action="push_steadfast"]');
                if (sfBtn) return window.OrdersHub.CourierModal.handlePushAction(sfBtn);
                const ptBtn = event.target.closest('[data-action="push_pathao"]');
                if (ptBtn) return window.OrdersHub.CourierModal.openPathaoModal(ptBtn);
                const trackBtn = event.target.closest('[data-action="track"]');
                if (trackBtn && typeof window.openCourierTrackingModal === 'function') return window.openCourierTrackingModal(trackBtn.dataset.orderId);
                const delBtn = event.target.closest('[data-action="delete"]');
                if (delBtn) {
                    const card = delBtn.closest('[data-order-id]');
                    const oId = card?.dataset.orderId;
                    const oNum = card?.querySelector('.font-mono')?.textContent?.trim() || ('Order #' + oId);
                    return window.OrdersHub.ActionsManager.openConfirmModal({
                        message: `Delete ${oNum}? This action cannot be undone.`,
                        confirmLabel: 'Delete Order',
                        onConfirm: () => window.OrdersHub.ActionsManager.deleteSingleOrder(oId, delBtn),
                    });
                }
                const editBtn = event.target.closest('[data-action="edit"]');
                if (editBtn && typeof window.openAdminEditOrderModal === 'function') return window.openAdminEditOrderModal(editBtn.dataset.orderId);
                const viewBtn = event.target.closest('[data-action="view"]');
                if (viewBtn) window.OrdersHub.DrawerManager.openDrawerWithOrder(viewBtn.dataset.orderId, viewBtn);
            });

            cardsContainer?.addEventListener('change', (e) => {
                if (!e.target?.classList.contains('order-select')) return;
                e.target.checked ? state.selected.add(e.target.value) : state.selected.delete(e.target.value);
                window.OrdersHub.ActionsManager.updateBulkButtons();
            });

            // Bulk Action Buttons
            elements.bulkButtons?.forEach((btn) => {
                const b = btn.dataset.bulk;
                if (b === 'status') btn.addEventListener('click', () => window.OrdersHub.ActionsManager.openStatusMenu(btn, true));
                else if (b === 'delete') {
                    btn.addEventListener('click', () => {
                        if (!state.selected.size) return window.OrdersHub.showToast('Select at least one order.', 'error');
                        window.OrdersHub.ActionsManager.openConfirmModal({
                            message: `Delete ${state.selected.size} selected order(s)? This action cannot be undone.`,
                            confirmLabel: 'Delete Selected',
                            onConfirm: () => window.OrdersHub.ActionsManager.deleteSelectedOrders(btn),
                        });
                    });
                } else if (b === 'export') {
                    btn.addEventListener('click', () => {
                        if (state.selected.size > 0) window.location.href = `export_orders.php?mode=selected&ids=${encodeURIComponent(Array.from(state.selected).join(','))}`;
                        else { window.OrdersHub.ModalManager.syncExportModalFromFilters(); document.getElementById('exportOrdersModal')?.classList.remove('hidden'); }
                    });
                }
            });
        }
    };

    window.OrdersHub.EventsManager = EventsManager;
})(window);
