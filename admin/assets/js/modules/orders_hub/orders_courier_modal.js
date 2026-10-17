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

        async openCourierTrackingModal(orderId) {
            currentTrackingOrderId = orderId;
            const modal = document.getElementById('courierTrackingModal');
            if (!modal) return;

            modal.classList.remove('hidden');
            const setText = (id, txt) => { const el = document.getElementById(id); if (el) el.textContent = txt; };
            setText('ctmOrderNumber', 'Loading...'); setText('ctmConsignmentId', '—'); setText('ctmTrackingCode', '—');
            setText('ctmCourierName', 'Courier'); setText('ctmDispatchedAt', 'Dispatched: —'); setText('ctmStatusBadge', 'Loading...');
            document.getElementById('ctmTimelineList').innerHTML = '<div class="py-6 text-center text-xs text-slate-400"><i class="fa-solid fa-circle-notch fa-spin mr-1"></i> তথ্য লোড হচ্ছে...</div>';

            try {
                const data = await window.OrdersHub.fetchJSON({ action: 'get_courier_tracking', order_id: Number(orderId) });
                if (data.success && data.order) {
                    const ord = data.order, cProv = (ord.courier_provider || 'courier').toLowerCase();
                    const cName = cProv === 'pathao' ? 'Pathao Courier' : (cProv === 'steadfast' ? 'Steadfast Courier' : 'Courier');
                    const cIcon = cProv === 'pathao' ? '<i class="fa-solid fa-motorcycle text-rose-500"></i>' : '<i class="fa-solid fa-truck-fast text-emerald-600"></i>';

                    setText('ctmOrderNumber', ord.order_number || `#AR-${ord.id}`);
                    setText('ctmConsignmentId', ord.consignment_id || '—');
                    setText('ctmTrackingCode', ord.courier_tracking_code || ord.consignment_id || '—');
                    setText('ctmCourierName', cName);
                    const iconEl = document.getElementById('ctmCourierIcon');
                    if (iconEl) iconEl.innerHTML = cIcon;
                    setText('ctmDispatchedAt', ord.dispatched_at ? `Dispatched: ${ord.dispatched_at}` : 'Dispatched: Yes');

                    const statusMeta = window.OrdersHub.TableRenderer.getStatusMeta(ord.status);
                    const badgeEl = document.getElementById('ctmStatusBadge');
                    if (badgeEl) {
                        badgeEl.className = `inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold ${statusMeta.badge || 'bg-sky-100 text-sky-800'}`;
                        badgeEl.textContent = statusMeta.label || ord.courier_status || ord.status;
                    }
                    this.renderCtmTimeline(data.logs || [], data.notes || [], ord);
                } else {
                    window.OrdersHub.showToast(data.message || 'কুরিয়ার তথ্য লোড করা যায়নি', 'error');
                }
            } catch (err) {
                window.OrdersHub.showToast(err.message || 'ট্র্যাকিং লোড করতে ব্যর্থ', 'error');
            }
        },

        closeCourierTrackingModal() {
            document.getElementById('courierTrackingModal')?.classList.add('hidden');
            currentTrackingOrderId = null;
        },

        async syncCurrentCourierStatus() {
            if (!currentTrackingOrderId) return;
            const syncBtn = document.getElementById('ctmSyncBtn');
            if (!syncBtn) return;
            const originalContent = syncBtn.innerHTML;
            syncBtn.disabled = true;
            syncBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>কুরিয়ার সার্ভারের সাথে যোগাযোগ হচ্ছে...</span>';

            try {
                const res = await window.OrdersHub.fetchJSON({ action: 'sync_courier_status', order_id: Number(currentTrackingOrderId) });
                if (res.success) {
                    window.OrdersHub.showToast(res.message || 'স্ট্যাটাস সফলভাবে আপডেট হয়েছে!', 'success');
                    await this.openCourierTrackingModal(currentTrackingOrderId);
                    await window.OrdersHub.refreshOrders();
                } else {
                    window.OrdersHub.showToast(res.message || 'সিঙ্ক ব্যর্থ হয়েছে', 'error');
                }
            } catch (err) {
                window.OrdersHub.showToast(err.message || 'কুরিয়ার এপিআই এর সাথে সংযোগ ব্যর্থ', 'error');
            } finally {
                syncBtn.disabled = false;
                syncBtn.innerHTML = originalContent;
            }
        },

        renderCtmTimeline(logs, notes, ord) {
            const container = document.getElementById('ctmTimelineList');
            if (!container) return;

            let items = logs.map(l => ({
                time: l.created_at, title: `${(l.provider || 'Courier').toUpperCase()} (${l.action_type || 'dispatch'})`,
                desc: `Status: ${l.status_text || 'Updated'} | By: ${l.actor_name || 'System'}`,
                icon: 'fa-truck-fast', color: 'text-indigo-600 bg-indigo-50 border-indigo-200'
            })).concat(notes.map(n => ({
                time: n.created_at, title: 'Order Note / Courier Sync',
                desc: n.note, icon: 'fa-note-sticky', color: 'text-slate-600 bg-slate-50 border-slate-200'
            })));

            if (items.length === 0) {
                items.push({
                    time: ord.dispatched_at || 'Recently', title: 'Order Dispatched to Courier',
                    desc: `Consignment ID: ${ord.consignment_id || 'Assigned'}`, icon: 'fa-paper-plane', color: 'text-emerald-600 bg-emerald-50 border-emerald-200'
                });
            }

            items.sort((a, b) => new Date(b.time) - new Date(a.time));

            container.innerHTML = items.map(item => `
                <div class="flex items-start gap-3 text-xs bg-slate-50/70 p-2.5 rounded-xl border border-slate-100">
                    <span class="w-6 h-6 rounded-lg ${item.color} flex items-center justify-center shrink-0 text-[10px] border shadow-2xs"><i class="fa-solid ${item.icon}"></i></span>
                    <div class="flex-1 min-w-0"><div class="flex items-center justify-between gap-1"><p class="font-bold text-slate-800 truncate">${item.title}</p><span class="text-[10px] text-slate-400 font-mono">${item.time || ''}</span></div><p class="text-slate-600 text-[11px] mt-0.5 break-words">${item.desc}</p></div>
                </div>`).join('');
        },

        copyCtmText(elementId, btn) {
            const text = document.getElementById(elementId)?.textContent?.trim();
            if (text && text !== '—') {
                navigator.clipboard.writeText(text);
                const orig = btn.innerHTML;
                btn.innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i>';
                setTimeout(() => { btn.innerHTML = orig; }, 1500);
                window.OrdersHub.showToast('কপি করা হয়েছে!', 'success');
            }
        }
    };

    window.OrdersHub.CourierModal = OrdersCourierModal;
    window.openCourierTrackingModal = (orderId) => OrdersCourierModal.openCourierTrackingModal(orderId);
    window.closeCourierTrackingModal = () => OrdersCourierModal.closeCourierTrackingModal();
    window.syncCurrentCourierStatus = () => OrdersCourierModal.syncCurrentCourierStatus();
    window.copyCtmText = (elementId, btn) => OrdersCourierModal.copyCtmText(elementId, btn);
})(window);
