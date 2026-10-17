/**
 * Admin Orders Hub - Courier Modal Module
 * Handles Steadfast dispatch, Pathao modal & zone selector, and Live Courier Tracking modal.
 * Rule 3 Compliant: Strict 200-300 lines limit (< 250 lines safe buffer)
 * @package Khajurabazar
 * @version 3.347.0
 */

(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};

    let currentTrackingOrderId = null, pathaoCitiesLoaded = false;

    const OrdersCourierModal = {
        init() {
            this.pathaoModal = document.getElementById('pathaoPushModal');
            this.pathaoForm = document.getElementById('pathaoPushForm');
            this.pathaoCitySelect = document.getElementById('pathaoCity');
            this.pathaoZoneSelect = document.getElementById('pathaoZone');

            if (this.pathaoCitySelect) this.pathaoCitySelect.addEventListener('change', () => this.handlePathaoCityChange());
            if (this.pathaoForm) this.pathaoForm.addEventListener('submit', (e) => this.handlePathaoFormSubmit(e));
        },

        async handlePushAction(button) {
            const orderId = button.dataset.orderId || button.closest('tr')?.dataset.orderId;
            if (!orderId || !confirm('Are you sure you want to push this order to Steadfast?')) return;

            window.OrdersHub.setButtonLoading(button, true, 'Pushing...');
            try {
                const data = await window.OrdersHub.fetchJSON({ action: 'push_steadfast', order_id: orderId });
                window.OrdersHub.showToast(data.message, 'success');
                if (window.OrderSyncBus) window.OrderSyncBus.broadcast('courier_pushed', { orderId, provider: 'steadfast' });
                await window.OrdersHub.refreshOrders({ silent: true });
            } catch (error) {
                window.OrdersHub.showToast(error.message, 'error');
            } finally {
                window.OrdersHub.setButtonLoading(button, false);
            }
        },

        async openPathaoModal(button) {
            const orderId = button.dataset.orderId || button.closest('tr')?.dataset.orderId;
            if (!orderId || !this.pathaoModal) return;

            const orderIdInput = document.getElementById('pathaoOrderId');
            if (orderIdInput) orderIdInput.value = orderId;
            this.pathaoModal.classList.remove('hidden');

            if (!pathaoCitiesLoaded) await this.loadPathaoCities();
        },

        async loadPathaoCities() {
            if (!this.pathaoCitySelect) return;
            this.pathaoCitySelect.disabled = true;
            this.pathaoCitySelect.innerHTML = '<option>Loading...</option>';
            try {
                const data = await window.OrdersHub.fetchJSON({ action: 'get_pathao_cities' });
                const opts = (data.data || []).map(c => `<option value="${c.city_id}">${c.city_name}</option>`).join('');
                this.pathaoCitySelect.innerHTML = '<option value="">Select City</option>' + opts;
                pathaoCitiesLoaded = true;
            } catch (e) {
                this.pathaoCitySelect.innerHTML = '<option>Error loading cities</option>';
                window.OrdersHub.showToast('Failed to load Pathao cities', 'error');
            } finally {
                this.pathaoCitySelect.disabled = false;
            }
        },

        async handlePathaoCityChange() {
            const cityId = this.pathaoCitySelect?.value;
            if (!this.pathaoZoneSelect) return;

            this.pathaoZoneSelect.innerHTML = '<option value="">Select Zone</option>';
            this.pathaoZoneSelect.disabled = true;
            if (!cityId) return;

            try {
                this.pathaoZoneSelect.innerHTML = '<option>Loading...</option>';
                const data = await window.OrdersHub.fetchJSON({ action: 'get_pathao_zones', city_id: cityId });
                const opts = (data.data || []).map(z => `<option value="${z.zone_id}">${z.zone_name}</option>`).join('');
                this.pathaoZoneSelect.innerHTML = '<option value="">Select Zone</option>' + opts;
                this.pathaoZoneSelect.disabled = false;
            } catch (e) {
                this.pathaoZoneSelect.innerHTML = '<option>Error loading zones</option>';
            }
        },

        async handlePathaoFormSubmit(e) {
            e.preventDefault();
            const submitBtn = this.pathaoForm?.querySelector('button[type="submit"]');
            const orderId = document.getElementById('pathaoOrderId')?.value;
            const cityId = this.pathaoCitySelect?.value, zoneId = this.pathaoZoneSelect?.value;

            if (!cityId || !zoneId) return window.OrdersHub.showToast('Please select City and Zone', 'error');

            window.OrdersHub.setButtonLoading(submitBtn, true, 'Pushing...');
            try {
                const data = await window.OrdersHub.fetchJSON({ action: 'push_pathao', order_id: orderId, city_id: cityId, zone_id: zoneId });
                window.OrdersHub.showToast(data.message, 'success');
                this.pathaoModal?.classList.add('hidden');
                if (window.OrderSyncBus) window.OrderSyncBus.broadcast('courier_pushed', { orderId, provider: 'pathao' });
                await window.OrdersHub.refreshOrders({ silent: true });
            } catch (error) {
                window.OrdersHub.showToast(error.message, 'error');
            } finally {
                window.OrdersHub.setButtonLoading(submitBtn, false, 'Confirm Push');
            }
        },

        openCourierTrackingModal(orderId) {
            return window.OrdersHub.CourierTrackingModal?.openCourierTrackingModal(orderId);
        },

        closeCourierTrackingModal() {
            return window.OrdersHub.CourierTrackingModal?.closeCourierTrackingModal();
        },

        syncCurrentCourierStatus() {
            return window.OrdersHub.CourierTrackingModal?.syncCurrentCourierStatus();
        },

        renderCtmTimeline(logs, notes, ord) {
            return window.OrdersHub.CourierTrackingModal?.renderCtmTimeline(logs, notes, ord);
        },

        copyCtmText(elementId, btn) {
            return window.OrdersHub.CourierTrackingModal?.copyCtmText(elementId, btn);
        }
    };

    window.OrdersHub.CourierModal = OrdersCourierModal;
    window.openCourierTrackingModal = (orderId) => OrdersCourierModal.openCourierTrackingModal(orderId);
    window.closeCourierTrackingModal = () => OrdersCourierModal.closeCourierTrackingModal();
    window.syncCurrentCourierStatus = () => OrdersCourierModal.syncCurrentCourierStatus();
    window.copyCtmText = (elementId, btn) => OrdersCourierModal.copyCtmText(elementId, btn);
})(window);
