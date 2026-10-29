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
            let n = (statusKey || '').toLowerCase();
            if (n === 'hold') n = 'on_hold';
            if (n === 'confirmed') n = 'processing';
            return statusMap[n] || statusMap['pending'] || { label: n, badge: 'bg-slate-100 text-slate-600 border border-slate-200' };
        },

        getCourierLifecycle(order) {
            return window.OrdersHub.CourierLifecycleHelper?.getLifecycle ? window.OrdersHub.CourierLifecycleHelper.getLifecycle(order) : { label: order?.status || 'Courier', badge: 'bg-sky-100 text-sky-800 border-sky-300', icon: 'fa-truck-fast', is_pickup_pending: false };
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
                if (checkbox) checkbox.setAttribute('aria-label', `অর্ডার #${order.id} নির্বাচন করুন`);

                const fieldMap = [
                    ['order_number', order.order_number || `Order #${order.id}`], ['order_date', order.order_date || '—'],
                    ['customer_name', order.customer_name || 'Unknown'], ['customer_phone', order.customer_phone || '—'],
                    ['product_summary', order.product_summary || 'No items recorded'], ['total_amount', order.total_amount || '৳ 0.00'],
                    ['landing_title', (order.landing_title && order.landing_title !== 'Landing Page') ? order.landing_title : 'Storefront Order']
                ];
                fieldMap.forEach(([k, val]) => { const el = clone.querySelector(`[data-field="${k}"]`); if (el) el.textContent = val; });

                const copyPhoneBtn = clone.querySelector('[data-action="copy_phone"]'), rawPh = String(order.customer_phone || '').replace(/\D+/g, '');
                if (copyPhoneBtn && rawPh) { copyPhoneBtn.classList.remove('hidden'); copyPhoneBtn.onclick = (e) => { e.stopPropagation(); window.copyToClipboard(rawPh, copyPhoneBtn, e); }; }
                const copyProdBtn = clone.querySelector('[data-action="copy_product"]'), pSum = (order.product_summary || '').trim();
                if (copyProdBtn && pSum && pSum !== 'No items recorded') { copyProdBtn.classList.remove('hidden'); copyProdBtn.onclick = (e) => { e.stopPropagation(); window.copyToClipboard(pSum, copyProdBtn, e); }; }

                clone.querySelectorAll('[data-action="copy_order"]').forEach(btn => {
                    btn.onclick = (e) => {
                        e.stopPropagation();
                        window.copyToClipboard(order.copy_text || `${order.customer_name || ''}\n${order.customer_phone || ''}\n${order.clean_address || order.shipping_address || ''}\n${order.product_summary || ''}\nCOD: ${order.total_amount || ''}`, btn, e);
                    };
                });

                const assignBtn = clone.querySelector('.btn-assign-order');
                if (assignBtn) {
                    assignBtn.dataset.orderId = order.id;
                    assignBtn.onclick = (e) => { e.stopPropagation(); window.OrdersHub.AssignmentManager?.openModal(order.id); };
                }
                const empField = clone.querySelector('[data-field="assigned_employees"]');
                if (empField) {
                    const isDirect = !order.assigned_employees || order.assigned_employees.trim() === 'Direct Store';
                    empField.innerHTML = isDirect
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80 hover:bg-indigo-100 transition cursor-pointer" title="ক্লিক করে সরাসরি কর্মী অ্যাসাইন করুন"><i class="fa-solid fa-user-plus text-[10px]"></i> অ্যাসাইন</span>'
                        : `<span class="font-extrabold text-slate-800 hover:text-indigo-600 transition cursor-pointer" title="কর্মী পরিবর্তন করতে ক্লিক করুন">${order.assigned_employees}</span>`;
                    empField.onclick = (e) => { e.stopPropagation(); window.OrdersHub.AssignmentManager?.openModal(order.id); };
                }

                const isCourierLocked = Boolean(order.consignment_id && ['courier', 'shipped', 'assigned_for_delivery', 'delivered', 'returned', 'return_received'].includes((order.status || '').toLowerCase()));
                const statusMeta = this.getStatusMeta(order.status);

                if (isCourierLocked) {
                    const lifecycle = this.getCourierLifecycle(order);
                    statusButton.className = `status-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold shadow-2xs border ${lifecycle.badge} hover:opacity-85 transition cursor-pointer`;
                    statusButton.innerHTML = `<i class="fa-solid fa-lock text-[9px] opacity-60"></i> <i class="fa-solid ${lifecycle.icon} text-[10px]"></i> <span>${lifecycle.label}</span>`;
                    statusButton.title = lifecycle.title || `🔒 কুরিয়ার লকড (${lifecycle.brand} #${order.consignment_id || ''}) - ক্লিক করে লাইভ ট্র্যাকিং ও সিঙ্ক দেখুন`;
                    statusButton.dataset.courierLocked = 'true';
                    statusButton.dataset.isPickupPending = lifecycle.is_pickup_pending ? 'true' : 'false';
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

                const waBadge = clone.querySelector('[data-wa-badge]');
                if (waBadge) {
                    const ws = order.wa_verification_status;
                    if (ws === 'confirmed') {
                        waBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-900 border border-emerald-300 shadow-2xs';
                        waBadge.innerHTML = '<i class="fa-brands fa-whatsapp mr-1 text-emerald-600"></i>WA কনফার্ম্ড';
                        waBadge.title = `গ্রাহক হোয়াটসঅ্যাপে অর্ডারটি কনফার্ম করেছেন (${order.wa_verified_at || ''})`;
                    } else if (ws === 'pending_reply') {
                        waBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-800 border border-amber-200';
                        waBadge.innerHTML = '<i class="fa-brands fa-whatsapp mr-1 text-amber-500"></i>WA পেন্ডিং';
                    } else if (ws === 'cancelled_by_customer') {
                        waBadge.className = 'inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-900 border border-rose-300';
                        waBadge.innerHTML = '<i class="fa-solid fa-xmark mr-1 text-rose-600"></i>WA বাতিল';
                    } else { waBadge.remove(); }
                }

                const waLink = clone.querySelector('[data-wa-link]');
                if (waLink) {
                    const rawPh = String(order.customer_phone || '').trim();
                    const waPhone = window.OrdersHub.formatWaPhone ? window.OrdersHub.formatWaPhone(rawPh) : '';
                    if (waPhone) {
                        const waMsg = window.OrdersHub.buildOrderWaTemplate ? window.OrdersHub.buildOrderWaTemplate(order) : '';
                        waLink.href = `https://wa.me/${waPhone}?text=${encodeURIComponent(waMsg)}`;
                        waLink.classList.remove('hidden');
                    } else {
                        waLink.remove();
                    }
                }

                const returnRiskBadge = clone.querySelector('[data-return-risk-badge]');
                const emergencyWaLink = clone.querySelector('[data-emergency-wa-link]');
                const cStatus = (order.courier_status || '').toLowerCase();
                const attempt = parseInt(order.delivery_attempt, 10) || 0;
                const isRisk = (attempt >= 2 || ['hold', 'failed', 'rescheduled', 'unreachable'].includes(cStatus) || order.status === 'rto_risk') && !['delivered', 'returned', 'return_received', 'cancelled', 'canceled'].includes((order.status || '').toLowerCase());

                if (returnRiskBadge) {
                    if (isRisk) {
                        const isCritical = attempt >= 3 || ['failed', 'cancelled'].includes(cStatus);
                        returnRiskBadge.className = `inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black ${isCritical ? 'bg-rose-100 text-rose-950 border-rose-300 animate-pulse' : 'bg-amber-100 text-amber-950 border-amber-300'} border shadow-2xs`;
                        returnRiskBadge.innerHTML = `<i class="fa-solid fa-triangle-exclamation mr-1 ${isCritical ? 'text-rose-600' : 'text-amber-600'}"></i>${attempt >= 3 ? '৩য়+ অ্যাটেমপ্ট' : (attempt === 2 ? '২য় অ্যাটেমপ্ট' : 'রিটার্ন ঝুঁকি')}`;
                        returnRiskBadge.title = `ডেলিভারি ঝুঁকি: ${cStatus || 'অ্যাটেমপ্ট ফেইল্ড'}। দ্রুত কাস্টমারের সাথে যোগাযোগ করুন।`;
                    } else {
                        returnRiskBadge.remove();
                    }
                }

                if (emergencyWaLink) {
                    if (isRisk) {
                        const cleanPhone = (order.customer_phone || '').replace(/[^\d]/g, '');
                        const targetPhone = cleanPhone.startsWith('01') ? ('88' + cleanPhone) : cleanPhone;
                        emergencyWaLink.href = `https://wa.me/${targetPhone}?text=${encodeURIComponent(`🚨 জরুরি নোটিশ: আপনার অর্ডার #${order.order_number || order.id}\n\nআসসালামু আলাইকুম ${order.customer_name || 'গ্রাহক'}!\nকুরিয়ার রাইডার আপনার পার্সেলটি নিয়ে ডেলিভারির জন্য যোগাযোগ করতে পারছে না বা ডেলিভারি স্থগিত রয়েছে।\n\nআপনি কি আজ পার্সেলটি রিসিভ করতে পারবেন? দয়া করে এখনই জানান, অন্যথায় পার্সেলটি আজই রিটার্ন চলে যাবে!`)}`;
                        emergencyWaLink.classList.remove('hidden');
                    } else { emergencyWaLink.remove(); }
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
                if (trustBadgeEl) {
                    const isVerified = Boolean(order.is_trust_verified || (order.courier_total && parseInt(order.courier_total, 10) > 0) || (order.trust_badge && !['new', 'unknown'].includes(order.trust_badge)));
                    const meta = this.formatTrustBadge(order.trust_badge || 'new', order.courier_rate, order.courier_total, order.courier_delivered, order.courier_cancelled, order.trust_guide);
                    trustBadgeEl.className = `${meta.className} cursor-pointer hover:opacity-80 transition select-none`;
                    trustBadgeEl.innerHTML = meta.html;
                    trustBadgeEl.title = `${meta.title} (ক্লিক করে রি-ভেরিফাই করুন)`;
                    trustBadgeEl.dataset.loaded = isVerified ? 'true' : 'false';
                    trustBadgeEl.onclick = (e) => { e.stopPropagation(); this.recheckSingleTrust(order.id, order.customer_phone, trustBadgeEl); };
                }

                elements.tableBody.appendChild(clone);
            });

            window.OrdersHub.MobileCardRenderer?.renderCards?.();
            const triggerBatch = () => this.fetchTrustScores();
            if ('requestIdleCallback' in window) window.requestIdleCallback(triggerBatch, { timeout: 2000 });
            else setTimeout(triggerBatch, 1000);
        },

        async fetchTrustScores() {
            const { state, elements, apiEndpoint } = window.OrdersHub;
            if (!elements?.tableBody) return;
            const rows = elements.tableBody.querySelectorAll('tr[data-order-id]');
            const pending = [], badgeMap = new Map();
            rows.forEach(r => {
                const oid = r.dataset.orderId, phone = r.querySelector('[data-field="customer_phone"]')?.textContent.trim(), badge = r.querySelector('[data-trust-badge]');
                if (phone && phone !== '—' && badge && badge.dataset.loaded !== 'true') {
                    pending.push({ order_id: parseInt(oid, 10), phone });
                    badgeMap.set(String(oid), badge);
                }
            });
            if (!pending.length) return;
            try {
                const res = await fetch(apiEndpoint, {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'batch_check_fraud', items: pending.slice(0, 30), csrf_token: state.csrf })
                });
                const data = await res.json();
                if (data.success && data.results) {
                    Object.entries(data.results).forEach(([id, item]) => {
                        const b = badgeMap.get(String(id));
                        if (!b || !item.trust) return;
                        const t = item.trust, meta = this.formatTrustBadge(t.badge, t.rate, t.total, t.delivered, t.cancelled, t.guide);
                        b.className = `${meta.className} cursor-pointer hover:opacity-80 transition select-none`;
                        b.innerHTML = meta.html; b.title = `${meta.title} (ক্লিক করে রি-ভেরিফাই করুন)`;
                        b.dataset.loaded = 'true';
                    });
                }
            } catch (e) { console.error('Batch trust error', e); }
        },

        async recheckSingleTrust(orderId, phone, badgeEl) {
            const { state, apiEndpoint } = window.OrdersHub;
            if (!phone || phone === '—' || !badgeEl) return;
            const orig = badgeEl.innerHTML;
            badgeEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Checking...';
            try {
                const res = await fetch(apiEndpoint, {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'check_fraud', phone, order_id: orderId, force_refresh: true, csrf_token: state.csrf })
                });
                const data = await res.json();
                if (data.success && data.trust) {
                    const hTot = data.history ? parseInt(data.history.total || 0, 10) : 0;
                    const hDel = data.history ? parseInt(data.history.success || 0, 10) : 0;
                    const hCan = data.history ? parseInt(data.history.cancelled || 0, 10) : 0;
                    const meta = this.formatTrustBadge(data.trust.badge || data.trust.variant, data.trust.rate, hTot, hDel, hCan, data.trust.guide);
                    badgeEl.className = `${meta.className} cursor-pointer hover:opacity-80 transition select-none`;
                    badgeEl.innerHTML = meta.html; badgeEl.title = `${meta.title} (ক্লিক করে রি-ভেরিফাই করুন)`;
                    badgeEl.dataset.loaded = 'true';
                } else { badgeEl.innerHTML = orig; }
            } catch (e) { badgeEl.innerHTML = orig; }
        },

        updateKpis() {
            const { state, elements } = window.OrdersHub;
            elements?.kpiNodes?.forEach(node => {
                const k = node.dataset.kpi;
                if (k && k in state.kpis) node.textContent = Number(state.kpis[k]).toLocaleString();
            });
        },

        updatePagination() {
            const { state, elements } = window.OrdersHub, p = state.pagination;
            ['from', 'to', 'total', 'page', 'pages'].forEach(k => {
                const el = elements?.paginationBar?.querySelector(`[data-pagination="${k}"]`);
                if (el) el.textContent = Number(p[k] || 0).toLocaleString();
            });
            elements?.paginationButtons?.forEach(b => { b.disabled = b.dataset.pageAction === 'prev' ? p.page <= 1 : p.page >= p.pages; });
            if (elements?.ordersCountLabel) elements.ordersCountLabel.textContent = Number(p.total || 0).toLocaleString();
            if (elements?.ordersRangeLabel) elements.ordersRangeLabel.textContent = `Showing ${Number(p.from || 0).toLocaleString()}–${Number(p.to || 0).toLocaleString()}`;
        }
    };

    window.OrdersHub.TableRenderer = OrdersTableRenderer;
})(window);
