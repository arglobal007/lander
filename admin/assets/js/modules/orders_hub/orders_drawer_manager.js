/**
 * Admin Orders Hub - Order Drawer Manager Module
 * Handles the order details slide-over drawer, items breakdown, customer actions, and notes.
 * @package Khajurabazar
 * @version 3.336.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    let drawerOutsideHandler = null;

    const OrdersDrawerManager = {
        init() {
            const { elements } = window.OrdersHub;
            elements?.drawerClose?.addEventListener('click', () => this.toggleDrawer(false));
        },

        attachDrawerOutsideHandler() {
            const { elements } = window.OrdersHub;
            if (drawerOutsideHandler || !elements?.drawerPanel) return;
            drawerOutsideHandler = (event) => {
                if (!elements.drawerPanel.contains(event.target)) this.toggleDrawer(false);
            };
            document.addEventListener('mousedown', drawerOutsideHandler);
        },

        detachDrawerOutsideHandler() {
            if (!drawerOutsideHandler) return;
            document.removeEventListener('mousedown', drawerOutsideHandler);
            drawerOutsideHandler = null;
        },

        toggleDrawer(visible) {
            const { elements } = window.OrdersHub;
            if (!elements?.drawer || !elements?.drawerPanel) return;
            if (visible) {
                elements.drawer.classList.remove('hidden');
                elements.drawer.classList.add('pointer-events-auto');
                requestAnimationFrame(() => elements.drawerPanel.classList.remove('translate-x-full'));
                this.attachDrawerOutsideHandler();
            } else {
                elements.drawerPanel.classList.add('translate-x-full');
                setTimeout(() => {
                    elements.drawer.classList.add('hidden');
                    elements.drawer.classList.remove('pointer-events-auto');
                }, 200);
                this.detachDrawerOutsideHandler();
            }
        },

        setDrawerLoading() {
            const { elements } = window.OrdersHub;
            if (elements?.drawerBody) {
                elements.drawerBody.innerHTML = '<div class="py-10 text-center text-sm text-slate-500"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading details...</div>';
            }
        },

        async openDrawerWithOrder(orderId, triggerButton = null) {
            this.toggleDrawer(true);
            this.setDrawerLoading();
            window.OrdersHub.setButtonLoading(triggerButton, true, 'Loading...');
            try {
                const data = await window.OrdersHub.fetchJSON({ action: 'details', order_id: Number(orderId) });
                this.renderDrawerContent(data);
            } catch (error) {
                const { elements } = window.OrdersHub;
                if (elements?.drawerBody) {
                    elements.drawerBody.innerHTML = `<div class="py-10 text-center text-sm text-rose-600">${error.message || 'Unable to load order details.'}</div>`;
                }
            } finally {
                window.OrdersHub.setButtonLoading(triggerButton, false);
            }
        },

        async refreshDrawerTrust(orderId, phone, btn) {
            if (!phone) return;
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> রি-চেক হচ্ছে...'; }
            try {
                const data = await window.OrdersHub.fetchJSON({ action: 'check_fraud', phone: phone, order_id: Number(orderId), refresh: true });
                if (data.success && data.trust) {
                    window.OrdersHub.showToast('কুরিয়ার ট্রাস্ট ডেটা সফলভাবে আপডেট হয়েছে!', 'success');
                    const orderData = await window.OrdersHub.fetchJSON({ action: 'details', order_id: Number(orderId) });
                    this.renderDrawerContent(orderData);
                    window.OrdersHub.refreshOrders({ silent: true }).catch(() => {});
                } else {
                    window.OrdersHub.showToast(data.message || 'আপডেট করা সম্ভব হয়নি', 'error');
                    if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
                }
            } catch (e) {
                window.OrdersHub.showToast(e.message || 'নেটওয়ার্ক এরর!', 'error');
                if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
            }
        },

        renderDrawerContent(data) {
            window.OrdersHub.DrawerRenderer?.render(data, window.OrdersHub.elements);
        }
    };

    window.OrdersHub.DrawerManager = OrdersDrawerManager;
    window.refreshDrawerTrust = (orderId, phone, btn) => OrdersDrawerManager.refreshDrawerTrust(orderId, phone, btn);
})(window);
