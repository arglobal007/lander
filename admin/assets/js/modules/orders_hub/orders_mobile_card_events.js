/**
 * Admin Orders Hub - Mobile Card Events Module
 * FAANG Modular Architecture - Safe Buffer 40-70 Lines
 */
(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};

    const OrdersMobileCardEvents = {
        bind(card, order, state, ActionsManager) {
            const statusBtn = card.querySelector('[data-status]');
            if (statusBtn) statusBtn.onclick = () => ActionsManager?.openStatusMenu && ActionsManager.openStatusMenu(statusBtn, false);

            card.querySelectorAll('[data-action="copy_order"]').forEach(btn => {
                const text = card.dataset.copy || order.copy_text || `${order.customer_name || ''}\n${order.customer_phone || ''}\n${order.clean_address || order.shipping_address || ''}\n${order.product_summary || ''}\nCOD: ${order.total_amount || ''}`;
                btn.setAttribute('data-copy', text);
                btn.onclick = (e) => {
                    e.stopPropagation();
                    window.copyToClipboard(text, btn, e);
                };
            });

            const editBtn = card.querySelector('[data-action="edit"]');
            if (editBtn) editBtn.onclick = () => typeof window.openAdminEditOrderModal === 'function' && window.openAdminEditOrderModal(order.id);

            const viewBtn = card.querySelector('[data-action="view"]');
            if (viewBtn) viewBtn.onclick = () => window.OrdersHub.DrawerManager?.openDrawerWithOrder && window.OrdersHub.DrawerManager.openDrawerWithOrder(order.id, viewBtn);

            const trackBtn = card.querySelector('[data-action="track"]');
            if (trackBtn) trackBtn.onclick = () => typeof window.openCourierTrackingModal === 'function' && window.openCourierTrackingModal(order.id);

            const sfBtn = card.querySelector('[data-action="push_steadfast"]');
            if (sfBtn) sfBtn.onclick = () => window.OrdersHub.CourierModal?.handlePushAction && window.OrdersHub.CourierModal.handlePushAction(sfBtn);

            const pathaoBtn = card.querySelector('[data-action="push_pathao"]');
            if (pathaoBtn) pathaoBtn.onclick = () => window.OrdersHub.CourierModal?.openPathaoModal && window.OrdersHub.CourierModal.openPathaoModal(pathaoBtn);

            const delBtn = card.querySelector('[data-action="delete"]');
            if (delBtn) {
                delBtn.onclick = () => ActionsManager?.openConfirmModal && ActionsManager.openConfirmModal({
                    message: `Delete ${order.order_number || 'Order #' + order.id}? This action cannot be undone.`,
                    confirmLabel: 'Delete Order',
                    onConfirm: () => ActionsManager.deleteSingleOrder(order.id, delBtn)
                });
            }

            const checkbox = card.querySelector('.order-select');
            if (checkbox) {
                checkbox.onchange = (e) => {
                    const idStr = String(order.id);
                    if (e.target.checked) state.selected?.add(idStr);
                    else state.selected?.delete(idStr);
                    ActionsManager?.updateBulkButtons && ActionsManager.updateBulkButtons();
                };
            }
        }
    };

    window.OrdersHub.MobileCardEvents = OrdersMobileCardEvents;
})(window);
