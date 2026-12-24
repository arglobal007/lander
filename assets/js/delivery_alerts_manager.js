/**
 * delivery_alerts_manager.js - Front-controller for Delivery-Day Smart Alert Desk
 * Dual-View: Reactive Desktop Table & Tactile Mobile Card Renderer.
 * Strictly < 210 lines (FAANG Modular Rule 3).
 * @version 3.531.0
 */

const DeliveryAlertsManager = {
    alerts: [],
    activeStatus: 'all',
    searchTimer: null,

    init() {
        this.fetchMetrics();
        this.fetchAlerts();
    },

    async fetchMetrics() {
        try {
            const res = await fetch('api_delivery_alerts.php?action=get_metrics');
            const data = await res.json();
            if (!data.success) return;
            const m = data.metrics || {};
            document.getElementById('kpiPendingAlerts').textContent = (m.pending_alerts || 0) + ' টি';
            document.getElementById('kpiAlertsSent').textContent = (m.alerts_sent || 0) + ' টি';
            document.getElementById('kpiConfirmedDeliveries').textContent = (m.confirmed_count || 0) + ' টি';
            document.getElementById('kpiRtoRiskAlerts').textContent = (m.rto_risk_count || 0) + ' টি';
        } catch (err) {
            console.error('[DeliveryAlertsManager] fetchMetrics failed:', err);
        }
    },

    async fetchAlerts() {
        const search = document.getElementById('searchAlertsInput')?.value.trim() || '';
        try {
            const res = await fetch(`api_delivery_alerts.php?action=get_alerts&status=${encodeURIComponent(this.activeStatus)}&search=${encodeURIComponent(search)}`);
            const data = await res.json();
            if (!data.success) return;
            this.alerts = data.alerts || [];
            document.getElementById('alertsCountBadge').textContent = this.alerts.length + ' টি চালান';
            this.renderAlerts(this.alerts);
        } catch (err) {
            console.error('[DeliveryAlertsManager] fetchAlerts failed:', err);
        }
    },

    renderAlerts(list) {
        const statusConfig = {
            pending: { label: '⏳ অপেক্ষমান', bg: 'bg-amber-100 text-amber-800' },
            sent: { label: '📨 প্রেরিত', bg: 'bg-sky-100 text-sky-800' },
            confirmed: { label: '✅ নিশ্চিতকৃত', bg: 'bg-emerald-100 text-emerald-800' },
            rescheduled: { label: '📅 রিসিডিউল', bg: 'bg-indigo-100 text-indigo-800' },
            rto_risk: { label: '🚨 উচ্চ ঝুঁকি', bg: 'bg-rose-100 text-rose-800' }
        };

        const tbody = document.getElementById('alertsTableBody');
        if (tbody) {
            if (!list || list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400">কোনো ডেলিভারি অ্যালার্ট চালান পাওয়া যায়নি।</td></tr>';
            } else {
                tbody.innerHTML = list.map(item => {
                    const cfg = statusConfig[item.alert_status] || statusConfig.pending;
                    const courierLabel = String(item.courier_name || '').replace(/^\w/, c => c.toUpperCase());
                    return `
                        <tr class="hover:bg-amber-50/30 transition border-b border-stone-100">
                            <td class="p-3.5 font-mono font-bold text-slate-900 whitespace-nowrap">
                                <span class="block">${this.escape(item.order_number || ('#ORD-' + item.order_id))}</span>
                                <span class="text-[10px] text-slate-400 font-normal">ID: #${item.order_id}</span>
                            </td>
                            <td class="p-3.5">
                                <strong class="text-slate-900 block font-bold">${this.escape(item.customer_name)}</strong>
                                <a href="tel:${this.escape(item.customer_phone)}" class="text-blue-600 font-mono text-[11px] font-semibold hover:underline inline-flex items-center gap-1"><i class="fa-solid fa-phone text-[9px]"></i>${this.escape(item.customer_phone)}</a>
                            </td>
                            <td class="p-3.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-lg bg-stone-100 text-slate-700 font-bold text-[10px] inline-block mb-1 border border-stone-200">${this.escape(courierLabel)}</span>
                                <div class="text-[11px] text-slate-500 font-mono">${this.escape(item.consignment_id || 'ট্র্যাকিং নেই')}</div>
                            </td>
                            <td class="p-3.5 text-center whitespace-nowrap">
                                <strong class="text-slate-900 font-black text-sm">৳${parseFloat(item.cod_amount || 0).toFixed(2)}</strong>
                            </td>
                            <td class="p-3.5 text-center whitespace-nowrap">
                                <span class="inline-block px-2.5 py-1 rounded-full font-bold text-[10px] whitespace-nowrap ${cfg.bg}">${cfg.label}</span>
                            </td>
                            <td class="p-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button onclick="DeliveryAlertsManager.sendWhatsAppAlert(${item.id}, '${this.escape(item.wa_url)}')" class="px-2.5 py-1 bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold rounded-lg text-[10px] inline-flex items-center gap-1 shadow-xs transition cursor-pointer whitespace-nowrap">
                                        <i class="fa-brands fa-whatsapp text-xs"></i> অ্যালার্ট পাঠান
                                    </button>
                                    <select id="alert-status-${item.id}" name="alert_status_${item.id}" aria-label="অ্যালার্ট স্ট্যাটাস পরিবর্তন" onchange="DeliveryAlertsManager.updateAlertStatus(${item.id}, this.value)" class="p-1 min-w-[88px] rounded-lg border border-stone-300 text-[10px] font-bold bg-white text-slate-700 focus:outline-none">
                                        <option value="" disabled selected>আপডেট</option>
                                        <option value="confirmed">✅ কনফার্ম</option>
                                        <option value="rescheduled">📅 রিসিডিউল</option>
                                        <option value="rto_risk">🚨 RTO ঝুঁকি</option>
                                    </select>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        }

        const mob = document.getElementById('alertsMobileCards');
        if (mob) {
            if (!list || list.length === 0) {
                mob.innerHTML = '<div class="col-span-full py-12 text-center text-slate-400 bg-stone-50 rounded-xl border border-dashed border-stone-200 text-xs font-bold">কোনো ডেলিভারি অ্যালার্ট চালান পাওয়া যায়নি।</div>';
            } else {
                mob.innerHTML = list.map(item => {
                    const cfg = statusConfig[item.alert_status] || statusConfig.pending;
                    const courierLabel = String(item.courier_name || '').replace(/^\w/, c => c.toUpperCase());
                    return `
                        <div class="p-3.5 rounded-xl border border-stone-200 bg-white shadow-2xs space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <span class="font-mono font-bold text-slate-900 text-xs block">${this.escape(item.order_number || ('#ORD-' + item.order_id))}</span>
                                    <span class="text-[10px] text-slate-400">ID: #${item.order_id}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] ${cfg.bg}">${cfg.label}</span>
                            </div>
                            <div class="text-xs space-y-1">
                                <div class="flex items-center justify-between">
                                    <strong class="text-slate-800">${this.escape(item.customer_name)}</strong>
                                    <a href="tel:${this.escape(item.customer_phone)}" class="text-blue-600 font-mono text-[11px] font-bold hover:underline flex items-center gap-1">
                                        <i class="fa-solid fa-phone text-[10px]"></i> ${this.escape(item.customer_phone)}
                                    </a>
                                </div>
                                <div class="flex items-center justify-between text-[11px] text-slate-500">
                                    <span class="px-1.5 py-0.5 rounded bg-stone-100 text-slate-700 font-bold text-[10px] border border-stone-200">${this.escape(courierLabel)}</span>
                                    <span class="font-mono">${this.escape(item.consignment_id || 'ট্র্যাকিং নেই')}</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between py-1.5 px-2.5 bg-stone-50 rounded-lg border border-stone-100 text-xs">
                                <span class="text-slate-500 font-medium">প্রদেয় COD বিল:</span>
                                <span class="font-mono font-black text-slate-900 text-sm">৳${parseFloat(item.cod_amount || 0).toFixed(2)}</span>
                            </div>
                            <div class="flex items-center gap-2 pt-1 border-t border-stone-100">
                                <button onclick="DeliveryAlertsManager.sendWhatsAppAlert(${item.id}, '${this.escape(item.wa_url)}')" class="flex-1 py-1.5 bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 text-white font-bold rounded-lg text-xs flex items-center justify-center gap-1.5 shadow-xs transition active:scale-95 cursor-pointer">
                                    <i class="fa-brands fa-whatsapp text-sm"></i> অ্যালার্ট পাঠান
                                </button>
                                <select id="alert-status-mob-${item.id}" name="alert_status_mob_${item.id}" aria-label="অ্যালার্ট স্ট্যাটাস পরিবর্তন" onchange="DeliveryAlertsManager.updateAlertStatus(${item.id}, this.value)" class="p-1.5 min-w-[88px] rounded-lg border border-stone-300 text-xs font-bold bg-white text-slate-700 focus:outline-none">
                                    <option value="" disabled selected>আপডেট</option>
                                    <option value="confirmed">✅ কনফার্ম</option>
                                    <option value="rescheduled">📅 রিসিডিউল</option>
                                    <option value="rto_risk">🚨 RTO ঝুঁকি</option>
                                </select>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }
    },

    async sendWhatsAppAlert(alertId, waUrl) {
        window.open(waUrl, '_blank');
        try {
            await fetch('api_delivery_alerts.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_sent', alert_id: alertId })
            });
            this.fetchMetrics();
            this.fetchAlerts();
        } catch (err) {
            console.error('[DeliveryAlertsManager] sendWhatsAppAlert err:', err);
        }
    },

    async updateAlertStatus(alertId, newStatus) {
        if (!newStatus) return;
        try {
            const res = await fetch('api_delivery_alerts.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_status', alert_id: alertId, new_status: newStatus })
            });
            const data = await res.json();
            if (data.success) {
                this.fetchMetrics();
                this.fetchAlerts();
            } else {
                alert(data.message || 'আপডেট ব্যর্থ');
            }
        } catch (err) {
            alert('সার্ভার যোগাযোগে ব্যর্থতা');
        }
    },

    setStatus(status) {
        this.activeStatus = status;
        document.querySelectorAll('.alert-tab-btn').forEach(btn => {
            const isActive = btn.dataset.status === status;
            btn.className = `alert-tab-btn px-3 py-1.5 rounded-lg font-bold transition ${
                isActive ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-stone-100 text-slate-700 hover:bg-stone-200'
            }`;
        });
        this.fetchAlerts();
    },

    onSearch(val) {
        clearTimeout(this.searchTimer);
        this.searchTimer = setTimeout(() => this.fetchAlerts(), 300);
    },

    async syncOrders() {
        try {
            const res = await fetch('api_delivery_alerts.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'sync_orders' })
            });
            const data = await res.json();
            alert(data.message || 'সিঙ্ক সম্পন্ন হয়েছে!');
            this.fetchMetrics();
            this.fetchAlerts();
        } catch (err) {
            alert('সিঙ্ক ব্যর্থ');
        }
    },

    refreshAll() {
        this.fetchMetrics();
        this.fetchAlerts();
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    }
};

document.addEventListener('DOMContentLoaded', () => DeliveryAlertsManager.init());