/**
 * Admin Orders Hub - Table Renderer Module
 * Handles order table rendering, trust scores, KPIs, and pagination display.
 * @package Khajurabazar
 * @version 3.389.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    const OrdersTableRenderer = {
        getStatusMeta(statusKey) {
            const statusMap = window.OrdersHub.state?.statusMap || {};
            let normalized = (statusKey || '').toLowerCase();
            if (normalized === 'hold') normalized = 'on_hold';
            if (normalized === 'confirmed') normalized = 'processing';
            return statusMap[normalized] || statusMap['pending'] || { label: normalized, badge: 'bg-slate-100 text-slate-600 border border-slate-200' };
        },

        formatTrustBadge(badge, rate, total, delivered, cancelled, guide) {
            const colors = {
                vip: 'bg-emerald-100 text-emerald-800 border-emerald-300', trusted: 'bg-blue-100 text-blue-800 border-blue-300',
                warning: 'bg-amber-100 text-amber-800 border-amber-300', danger: 'bg-rose-100 text-rose-800 border-rose-300',
                new: 'bg-slate-100 text-slate-800 border-slate-300', success: 'bg-emerald-100 text-emerald-800 border border-emerald-300'
            };
            const icons = { vip: 'fa-crown', trusted: 'fa-shield-halved', warning: 'fa-triangle-exclamation', danger: 'fa-skull-crossbones', new: 'fa-user-plus' };
            const cTot = parseInt(total || 0, 10), cDel = parseInt(delivered || 0, 10);
            const isNew = (badge === 'new' || badge === 'unknown' || !rate || rate === '0%' || rate === 'New') && cTot === 0;
            const label = (isNew && badge !== 'trusted' && badge !== 'vip') 
                ? 'New Customer' 
                : (cTot > 0 ? `${badge.toUpperCase()} • ${rate} (${cDel}/${cTot})` : `${badge.toUpperCase()}${rate && rate !== '0%' && rate !== 'New' ? ` (${rate})` : ''}`);
            const title = (cTot > 0 ? `সারা বাংলাদেশে: মোট ${cTot} টি, সফল ${cDel} টি, ক্যানসেল ${parseInt(cancelled || 0, 10)} টি` : 'কুরিয়ার রেকর্ড ক্লিন (কোনো ব্যাড রেকর্ড নেই)') + (guide ? ' | ' + guide : '');
            return {
                className: `trust-badge inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold border ${colors[badge] || 'bg-slate-100 text-slate-800 border-slate-300'}`,
                html: `<i class="fa-solid ${icons[badge] || 'fa-shield-halved'} mr-1"></i> ${label}`,
                title
            };
        },

        renderOrders() {
            const { state, elements } = window.OrdersHub;
            if (!elements?.tableBody || !elements?.rowTemplate) return;

            elements.tableBody.innerHTML = '';
            if (!state.orders.length) {
                elements.tableBody.innerHTML = '<tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No orders match your filters.</td></tr>';
                window.OrdersHub.MobileCardRenderer?.renderCards?.();
                return;
            }

            state.orders.forEach((order) => {
                const clone = elements.rowTemplate.content.cloneNode(true);
                const row = clone.querySelector('tr'), checkbox = clone.querySelector('.order-select'), statusButton = clone.querySelector('[data-status]');
                row.dataset.orderId = order.id; row.dataset.orderLabel = order.order_number || `Order #${order.id}`;
                checkbox.value = order.id; checkbox.checked = state.selected.has(String(order.id));

                const fieldMap = [
                    ['order_number', order.order_number || `Order #${order.id}`], ['order_date', order.order_date || '—'],
                    ['customer_name', order.customer_name || 'Unknown'], ['customer_phone', order.customer_phone || '—'],
                    ['product_summary', order.product_summary || 'No items recorded'], ['total_amount', order.total_amount || '৳ 0.00'],
                    ['assigned_employees', (order.assigned_employees || '').trim() || 'Direct Store'],
                    ['landing_title', (order.landing_title && order.landing_title !== 'Landing Page') ? order.landing_title : 'Storefront Order']
                ];
                fieldMap.forEach(([k, val]) => { const el = clone.querySelector(`[data-field="${k}"]`); if (el) el.textContent = val; });

                const isCourierLocked = Boolean(order.consignment_id && ['courier', 'shipped', 'assigned_for_delivery', 'delivered', 'returned', 'return_received'].includes((order.status || '').toLowerCase()));
                const statusMeta = this.getStatusMeta(order.status);

                if (isCourierLocked) {
                    const cProv = (order.courier_provider || 'Courier').toLowerCase();
                    const cIcon = cProv === 'pathao' ? 'fa-motorcycle' : 'fa-truck-fast', cBrand = cProv === 'pathao' ? 'Pathao' : (cProv === 'steadfast' ? 'Steadfast' : 'Courier');
                    statusButton.className = `status-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold shadow-2xs border ${statusMeta.badge || 'bg-sky-100 text-sky-800 border-sky-300'} hover:opacity-85 transition cursor-pointer`;
                    statusButton.innerHTML = `<i class="fa-solid fa-lock text-[9px] text-slate-500"></i> <i class="fa-solid ${cIcon} text-[10px]"></i> <span>${statusMeta.label || order.status}</span>`;
                    statusButton.title = `🔒 কুরিয়ার লকড (${cBrand} #${order.consignment_id || ''}) - ক্লিক করে লাইভ ট্র্যাকিং ও সিঙ্ক দেখুন`;
                    statusButton.dataset.courierLocked = 'true';
                } else {
                    statusButton.className = `status-pill inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold shadow-2xs border ${statusMeta.badge || 'bg-amber-100 text-amber-800 border-amber-300'} hover:opacity-85 transition cursor-pointer`;
                    statusButton.innerHTML = `<span>${statusMeta.label || order.status}</span> <i class="fa-solid fa-chevron-down text-[9px] opacity-60"></i>`;
                    statusButton.title = 'ম্যানুয়াল স্ট্যাটাস পরিবর্তন করতে ক্লিক করুন';
                    statusButton.dataset.courierLocked = 'false';
                }
                statusButton.dataset.orderId = order.id;

                ['edit', 'view', 'delete'].forEach(act => { const b = clone.querySelector(`[data-action="${act}"]`); if (b) b.dataset.orderId = order.id; });
                const invoiceBtn = clone.querySelector('[data-action="invoice"]');
                if (invoiceBtn) invoiceBtn.href = `invoice.php?id=${order.id}`;

                const dupeBadge = clone.querySelector('[data-duplicate-badge]');
                if (dupeBadge) {
                    if (order.is_duplicate) {
                        dupeBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 shadow-sm cursor-pointer transition active:scale-95';
                        dupeBadge.innerHTML = `<i class="fa-solid fa-clone mr-1 text-amber-600"></i>ডুপ্লিকেট (${order.duplicate_count})`;
                        dupeBadge.title = `এই নম্বরে মোট ${order.duplicate_count}টি অর্ডার রেকর্ড রয়েছে! ক্লিক করে সকল অর্ডার দেখুন।`;
                        dupeBadge.onclick = (e) => { e.stopPropagation(); window.openDuplicateHistoryModal?.(order.customer_phone, order.id); };
                    } else {
                        dupeBadge.remove();
                    }
                }

                const steadfastBtn = clone.querySelector('[data-action="push_steadfast"]'), pathaoBtn = clone.querySelector('[data-action="push_pathao"]');
                if (order.consignment_id) {
                    steadfastBtn?.remove(); pathaoBtn?.remove();
                    const actionsContainer = clone.querySelector('.flex.justify-end'), trackBtn = document.createElement('button');
                    trackBtn.type = 'button';
                    trackBtn.className = 'inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700 hover:bg-sky-100 transition shadow-2xs';
                    trackBtn.innerHTML = '<i class="fa-solid fa-location-dot mr-1 text-sky-600"></i> Track';
                    trackBtn.title = 'কুরিয়ার লাইভ ট্র্যাকিং ও সিঙ্ক দেখুন';
                    trackBtn.addEventListener('click', () => window.openCourierTrackingModal?.(order.id));
                    actionsContainer?.insertBefore(trackBtn, clone.querySelector('[data-action="delete"]'));
                } else {
                    if (steadfastBtn && !state.enabledCouriers.has('steadfast')) steadfastBtn.remove();
                    if (pathaoBtn && !state.enabledCouriers.has('pathao')) pathaoBtn.remove();
                }

                const trustBadgeEl = clone.querySelector('[data-trust-badge]');
                if (trustBadgeEl && order.trust_badge && order.trust_badge !== 'unknown') {
                    const meta = this.formatTrustBadge(order.trust_badge, order.courier_rate, order.courier_total, order.courier_delivered, order.courier_cancelled, order.trust_guide);
                    trustBadgeEl.className = meta.className; trustBadgeEl.innerHTML = meta.html; trustBadgeEl.title = meta.title; trustBadgeEl.dataset.loaded = 'true';
                }

                elements.tableBody.appendChild(clone);
            });

            window.OrdersHub.MobileCardRenderer?.renderCards?.();
            if ('requestIdleCallback' in window) window.requestIdleCallback(() => this.fetchTrustScores(), { timeout: 3000 });
            else setTimeout(() => this.fetchTrustScores(), 1500);
        },

        async fetchTrustScores() {
            const { state, elements, apiEndpoint } = window.OrdersHub;
            if (!elements?.tableBody) return;

            const rows = elements.tableBody.querySelectorAll('tr[data-order-id]');
            for (const row of rows) {
                const orderId = row.dataset.orderId;
                const phone = row.querySelector('[data-field="customer_phone"]')?.textContent.trim();
                const badge = row.querySelector('[data-trust-badge]');
                if (!phone || phone === '—' || !badge || badge.dataset.loaded === 'true') continue;

                try {
                    const response = await fetch(apiEndpoint, {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'check_fraud', phone, order_id: orderId, csrf_token: state.csrf })
                    });
                    const data = await response.json();
                    if (data.success && data.trust) {
                        const hTot = data.history ? parseInt(data.history.total || 0, 10) : 0;
                        const hDel = data.history ? parseInt(data.history.success || 0, 10) : 0;
                        const hCan = data.history ? parseInt(data.history.cancelled || 0, 10) : 0;
                        const meta = this.formatTrustBadge(data.trust.badge || data.trust.variant, data.trust.rate, hTot, hDel, hCan, data.trust.guide);
                        badge.className = meta.className; badge.innerHTML = meta.html; badge.title = meta.title; badge.dataset.loaded = 'true';
                    }
                } catch (e) {
                    console.error('Failed to fetch trust score', e);
                }
            }
        },

        updateKpis() {
            const { state, elements } = window.OrdersHub;
            elements?.kpiNodes?.forEach(node => {
                const key = node.dataset.kpi;
                if (key && key in state.kpis) node.textContent = Number(state.kpis[key]).toLocaleString();
            });
        },

        updatePagination() {
            const { state, elements } = window.OrdersHub;
            const { pagination } = state;
            ['from', 'to', 'total', 'page', 'pages'].forEach(k => {
                const el = elements?.paginationBar?.querySelector(`[data-pagination="${k}"]`);
                if (el) el.textContent = Number(pagination[k] || 0).toLocaleString();
            });
            elements?.paginationButtons?.forEach(btn => {
                btn.disabled = btn.dataset.pageAction === 'prev' ? pagination.page <= 1 : pagination.page >= pagination.pages;
            });
            if (elements?.ordersCountLabel) elements.ordersCountLabel.textContent = Number(pagination.total || 0).toLocaleString();
            if (elements?.ordersRangeLabel) elements.ordersRangeLabel.textContent = `Showing ${Number(pagination.from || 0).toLocaleString()}–${Number(pagination.to || 0).toLocaleString()}`;
        }
    };

    window.OrdersHub.TableRenderer = OrdersTableRenderer;
})(window);
