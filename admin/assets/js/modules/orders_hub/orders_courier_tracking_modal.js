/**
 * Admin Orders Hub - Live Courier Tracking Modal Module
 * Handles live timeline display, consignment tracking sync, and clipboard copying.
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};

    let currentTrackingOrderId = null;

    const OrdersCourierTrackingModal = {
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

                    const statusMeta = window.OrdersHub.TableRenderer?.getStatusMeta ? window.OrdersHub.TableRenderer.getStatusMeta(ord.status) : {};
                    const lifecycle = window.OrdersHub.TableRenderer?.getCourierLifecycle ? window.OrdersHub.TableRenderer.getCourierLifecycle(ord) : null;
                    const badgeEl = document.getElementById('ctmStatusBadge');
                    if (badgeEl) {
                        if (lifecycle) {
                            badgeEl.className = `inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border ${lifecycle.badge}`;
                            badgeEl.innerHTML = `<i class="fa-solid ${lifecycle.icon} text-[10px]"></i> <span>${lifecycle.label}</span>`;
                        } else {
                            badgeEl.className = `inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold ${statusMeta.badge || 'bg-sky-100 text-sky-800'}`;
                            badgeEl.textContent = statusMeta.label || ord.courier_status || ord.status;
                        }
                    }

                    const cancelBox = document.getElementById('ctmCancelPickupContainer');
                    if (cancelBox) {
                        if (lifecycle && lifecycle.is_pickup_pending) {
                            cancelBox.classList.remove('hidden');
                        } else {
                            cancelBox.classList.add('hidden');
                        }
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
                if (typeof window.copyToClipboard === 'function') {
                    window.copyToClipboard(text, btn);
                } else if (navigator.clipboard?.writeText) {
                    navigator.clipboard.writeText(text);
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-500"></i>';
                    setTimeout(() => { btn.innerHTML = orig; }, 1500);
                    window.OrdersHub.showToast('কপি করা হয়েছে!', 'success');
                }
            }
        },

        async cancelCurrentCourierPickup() {
            if (!currentTrackingOrderId) return;
            const confirmed = window.confirm('আপনি কি নিশ্চিত যে এই অর্ডারের কুরিয়ার পিকআপ রিকোয়েস্ট বাতিল করতে চান?\n\nএটি পাঠাও/কুরিয়ার থেকে রিকোয়েস্ট প্রত্যাহার করবে এবং অর্ডারটি আবার প্রসেসিং অবস্থায় ফেরত নিয়ে আসবে।');
            if (!confirmed) return;

            const btn = document.getElementById('ctmCancelPickupBtn');
            const orig = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin mr-1"></i> পিকআপ বাতিল হচ্ছে...';
            }

            try {
                const res = await window.OrdersHub.fetchJSON({
                    action: 'cancel_courier_pickup',
                    order_id: Number(currentTrackingOrderId),
                    csrf_token: window.OrdersHub.state?.csrf
                });
                if (res.success) {
                    window.OrdersHub.showToast(res.message || 'পিকআপ রিকোয়েস্ট সফলভাবে বাতিল করা হয়েছে!', 'success');
                    this.closeCourierTrackingModal();
                    await window.OrdersHub.refreshOrders();
                } else {
                    window.OrdersHub.showToast(res.message || 'পিকআপ বাতিল ব্যর্থ হয়েছে', 'error');
                }
            } catch (err) {
                window.OrdersHub.showToast(err.message || 'কুরিয়ার এপিআই এর সাথে সংযোগ ব্যর্থ', 'error');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = orig;
                }
            }
        }
    };

    window.OrdersHub.CourierTrackingModal = OrdersCourierTrackingModal;
    window.openCourierTrackingModal = (orderId) => OrdersCourierTrackingModal.openCourierTrackingModal(orderId);
    window.closeCourierTrackingModal = () => OrdersCourierTrackingModal.closeCourierTrackingModal();
    window.syncCurrentCourierStatus = () => OrdersCourierTrackingModal.syncCurrentCourierStatus();
    window.cancelCurrentCourierPickup = () => OrdersCourierTrackingModal.cancelCurrentCourierPickup();
    window.copyCtmText = (elementId, btn) => OrdersCourierTrackingModal.copyCtmText(elementId, btn);
})(window);
