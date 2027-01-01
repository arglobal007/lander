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
            if (n === 'pending') n = 'new';
            return statusMap[n] || statusMap['new'] || statusMap['pending'] || { label: n, badge: 'bg-slate-100 text-slate-600 border border-slate-200' };
        },

        getCourierLifecycle(order) { return window.OrdersHub.CourierLifecycleHelper?.getLifecycle ? window.OrdersHub.CourierLifecycleHelper.getLifecycle(order) : { label: order?.status || 'Courier', badge: 'bg-sky-100 text-sky-800 border-sky-300', icon: 'fa-truck-fast', is_pickup_pending: false }; },
        formatTrustBadge(badge, rate, total, delivered, cancelled, guide) {
            return window.OrdersHub.TrustVerifier?.formatTrustBadge ? window.OrdersHub.TrustVerifier.formatTrustBadge(badge, rate, total, delivered, cancelled, guide) : { className: 'trust-badge inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold border bg-slate-100 text-slate-800 border-slate-300', html: badge, title: '' };
        },

        buildOrderRow(order, isNew = false) {
            const { state, elements } = window.OrdersHub;
            const clone = elements.rowTemplate.content.cloneNode(true);
            const row = clone.querySelector('tr'), checkbox = clone.querySelector('.order-select'), statusButton = clone.querySelector('[data-status]');
            row.dataset.orderId = order.id; row.dataset.orderLabel = order.order_number || `Order #${order.id}`;
            checkbox.value = order.id; checkbox.checked = state.selected.has(String(order.id));
            if (checkbox) checkbox.setAttribute('aria-label', `অর্ডার #${order.id} নির্বাচন করুন`);

            if (isNew) {
                row.classList.add('bg-emerald-50/90', 'transition-colors', 'duration-1000');
                setTimeout(() => row.classList.remove('bg-emerald-50/90'), 4000);
            } else if (order._isSessionConfirmed) {
                row.classList.add('bg-emerald-50/80', 'border-l-4', 'border-l-emerald-500');
            }

            const fieldMap = [
                ['order_number', order.order_number || `Order #${order.id}`], ['order_date', order.order_date || '—'],
                ['customer_name', order.customer_name || 'Unknown'], ['customer_phone', order.customer_phone || '—'],
                ['product_summary', order.product_summary || 'No items recorded'], ['total_amount', order.total_amount || '৳ 0.00'],
                ['landing_title', (order.landing_title && order.landing_title !== 'Landing Page') ? order.landing_title : 'Storefront Order']
            ];
            fieldMap.forEach(([k, val]) => { const el = clone.querySelector(`[data-field="${k}"]`); if (el) el.textContent = val; });

            if (order._isSessionConfirmed) {
                const nameNode = clone.querySelector('[data-field="customer_name"]');
                if (nameNode) {
                    const b = document.createElement('span');
                    b.className = 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 ml-1.5 shadow-2xs';
                    b.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i>কনফার্মড <button type="button" onclick="event.stopPropagation(); window.OrdersHub?.dismissRetainedOrder(${order.id})" class="hover:text-emerald-950 ml-0.5" title="লিস্ট থেকে সরান"><i class="fa-solid fa-xmark text-[9px]"></i></button>`;
                    nameNode.parentNode.appendChild(b);
                }
            }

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
                const branchPill = order.branch_label ? `<span class="inline-flex items-center gap-0.5 px-1 py-0.2 rounded bg-slate-100 border border-slate-200 text-slate-700 text-[9px] font-bold mt-0.5 max-w-[88px] truncate"><i class="fa-solid fa-building text-[8px] text-slate-500"></i> ${order.branch_label}</span>` : '';
                empField.innerHTML = (isDirect
                    ? '<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80 hover:bg-indigo-100 transition cursor-pointer" title="ক্লিক করে সরাসরি কর্মী অ্যাসাইন করুন"><i class="fa-solid fa-user-plus text-[9px]"></i> অ্যাসাইন</span>'
                    : `<div class="flex items-center gap-1 flex-wrap"><span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-900 font-bold text-[10px] max-w-[82px] truncate hover:bg-indigo-100 transition cursor-pointer" title="${order.assigned_employees}"><i class="fa-solid fa-user-tie text-[9px] text-indigo-600 shrink-0"></i><span class="truncate">${order.assigned_employees}</span></span></div>`) + (branchPill ? `<div>${branchPill}</div>` : '');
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
                const waMap = {
                    confirmed: { cls: 'bg-emerald-100 text-emerald-900 border-emerald-300', icon: 'fa-brands fa-whatsapp text-emerald-600', txt: 'WA কনফার্ম্ড', tip: `অর্ডার কনফার্ম্ড (${order.wa_verified_at || ''})` },
                    agent_handover: { cls: 'bg-purple-100 text-purple-900 border-purple-300 animate-pulse', icon: 'fa-solid fa-headset text-purple-600', txt: 'এজেন্ট হ্যান্ডওভার', tip: 'গ্রাহক কথা বলতে চেয়েছেন' },
                    address_correction_requested: { cls: 'bg-sky-100 text-sky-900 border-sky-300', icon: 'fa-solid fa-location-dot text-sky-600', txt: 'ঠিকানা সংশোধন', tip: 'ঠিকানা পরিবর্তনের আবেদন' },
                    pending_reply: { cls: 'bg-amber-50 text-amber-800 border-amber-200', icon: 'fa-brands fa-whatsapp text-amber-500', txt: 'WA পেন্ডিং', tip: '' },
                    cancelled_by_customer: { cls: 'bg-rose-100 text-rose-900 border-rose-300', icon: 'fa-solid fa-xmark text-rose-600', txt: 'WA বাতিল', tip: '' }
                };
                if (ws && waMap[ws]) {
                    const m = waMap[ws];
                    waBadge.className = `inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold border shadow-2xs ${m.cls}`;
                    waBadge.innerHTML = `<i class="${m.icon} mr-1"></i>${m.txt}`;
                    if (m.tip) waBadge.title = m.tip;
                } else { waBadge.remove(); }
            }

            const waLink = clone.querySelector('[data-wa-link]');
            const waPhone = window.OrdersHub.formatWaPhone ? window.OrdersHub.formatWaPhone(rawPh) : '';
            if (waLink && waPhone) {
                waLink.href = `https://wa.me/${waPhone}?text=${encodeURIComponent(window.OrdersHub.buildOrderWaTemplate ? window.OrdersHub.buildOrderWaTemplate(order) : '')}`;
                waLink.classList.remove('hidden');
            } else { waLink?.remove(); }

            const returnRiskBadge = clone.querySelector('[data-return-risk-badge]');
            const emergencyWaLink = clone.querySelector('[data-emergency-wa-link]');
            const cStatus = (order.courier_status || '').toLowerCase(), attempt = parseInt(order.delivery_attempt, 10) || 0;
            const isRisk = (attempt >= 2 || ['hold', 'failed', 'rescheduled', 'unreachable'].includes(cStatus) || order.status === 'rto_risk') && !['delivered', 'returned', 'return_received', 'cancelled', 'canceled'].includes((order.status || '').toLowerCase());

            if (returnRiskBadge && isRisk) {
                const isCrit = attempt >= 3 || ['failed', 'cancelled'].includes(cStatus);
                returnRiskBadge.className = `inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-black border shadow-2xs ${isCrit ? 'bg-rose-100 text-rose-950 border-rose-300 animate-pulse' : 'bg-amber-100 text-amber-950 border-amber-300'}`;
                returnRiskBadge.innerHTML = `<i class="fa-solid fa-triangle-exclamation mr-1 ${isCrit ? 'text-rose-600' : 'text-amber-600'}"></i>${attempt >= 3 ? '৩য়+ অ্যাটেমপ্ট' : (attempt === 2 ? '২য় অ্যাটেমপ্ট' : 'রিটার্ন ঝুঁকি')}`;
                returnRiskBadge.title = `ডেলিভারি ঝুঁকি: ${cStatus || 'অ্যাটেমপ্ট ফেইল্ড'}`;
            } else { returnRiskBadge?.remove(); }

            if (emergencyWaLink && isRisk) {
                const cln = rawPh.replace(/[^\d]/g, '');
                emergencyWaLink.href = `https://wa.me/${cln.startsWith('01') ? ('88' + cln) : cln}?text=${encodeURIComponent(`🚨 জরুরি নোটিশ: অর্ডার #${order.order_number || order.id}\nকুরিয়ার রাইডার ডেলিভারির জন্য যোগাযোগ করতে পারছে না। আজ রিসিভ করতে পারবেন? অন্যথায় রিটার্ন চলে যাবে!`)}`;
                emergencyWaLink.classList.remove('hidden');
            } else { emergencyWaLink?.remove(); }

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
            } else if (['cancelled', 'canceled', 'cancel'].includes((order.status || '').toLowerCase())
                || /^\s*TEST(\s*$|\s+ORDER(\s|[-:(]|$)|\s*[-:]\s*CANCEL)/i.test(order.customer_name || '')) {
                // Cancelled/test orders must never show courier booking buttons.
                steadfastBtn?.remove(); pathaoBtn?.remove();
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

            return clone;
        },

        renderOrders() {
            const { state, elements } = window.OrdersHub;

            // 1. Render mobile cards safely and immediately
            try {
                window.OrdersHub.MobileCardRenderer?.renderCards?.();
            } catch (err) {
                console.error('[OrdersHub] Mobile cards render error:', err);
            }

            // 2. Render desktop table safely
            if (!elements?.tableBody || !elements?.rowTemplate) return;

            elements.tableBody.innerHTML = '';
            if (!state.orders.length) {
                if (state.crossTenant) {
                    const ct = state.crossTenant;
                    elements.tableBody.innerHTML = `<tr><td colspan="9" class="px-4 py-8 text-center">
                        <div class="inline-flex flex-col items-center max-w-md mx-auto p-5 rounded-2xl bg-amber-50/90 border border-amber-200/90 shadow-sm text-center">
                            <div class="w-12 h-12 rounded-full bg-amber-100 flex items-center justify-center text-amber-600 text-lg mb-3">
                                <i class="fa-solid fa-store"></i>
                            </div>
                            <h4 class="text-sm font-black text-slate-800 mb-1">বর্তমান স্টোরে অর্ডারটি পাওয়া যায়নি</h4>
                            <p class="text-xs text-slate-600 mb-3">
                                তবে অর্ডার <strong>#${ct.order_number || ''}</strong> আপনার <span class="font-bold text-orange-600">${ct.tenant_name || 'অন্য'}</span> স্টোরে রয়েছে!
                            </p>
                            <a href="/superadmin/switch_tenant.php?tenant_id=${ct.tenant_id}&redirect=admin/orders.php?search=${encodeURIComponent(ct.order_number || '')}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold shadow-xs transition">
                                <span>${ct.tenant_name}-এ স্যুইচ করুন</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    </td></tr>`;
                } else {
                    elements.tableBody.innerHTML = '<tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No orders match your filters.</td></tr>';
                }
                return;
            }

            try {
                state.orders.forEach((order) => {
                    elements.tableBody.appendChild(this.buildOrderRow(order));
                });
            } catch (err) {
                console.error('[OrdersHub] Table row append error:', err);
            }

            const triggerBatch = () => this.fetchTrustScores();
            if ('requestIdleCallback' in window) window.requestIdleCallback(triggerBatch, { timeout: 2000 });
            else setTimeout(triggerBatch, 1000);
        },

        prependOrder(order) {
            const { state, elements } = window.OrdersHub;
            if (!order || !order.id || !elements?.tableBody) return;
            const idStr = String(order.id);
            if (state.orders.some(o => String(o.id) === idStr)) return;

            const emptyRow = elements.tableBody.querySelector('td[colspan="9"]');
            if (emptyRow) elements.tableBody.innerHTML = '';

            state.orders.unshift(order);
            elements.tableBody.prepend(this.buildOrderRow(order, true));

            const st = (order.status || 'new').toLowerCase();
            if (st in state.kpis) state.kpis[st] = (Number(state.kpis[st]) || 0) + 1;
            state.kpis.all = (Number(state.kpis.all) || 0) + 1;
            this.updateKpis();

            state.pagination.total = (Number(state.pagination.total) || 0) + 1;
            state.pagination.to = Math.max(state.pagination.to || 0, state.orders.length);
            this.updatePagination();

            window.OrdersHub.MobileCardRenderer?.renderCards?.();
            try { if (window.playVipChime) window.playVipChime(); } catch (e) {}
        },

        async fetchTrustScores() { return window.OrdersHub.TrustVerifier?.fetchTrustScores?.(); },
        async recheckSingleTrust(orderId, phone, badgeEl) { return window.OrdersHub.TrustVerifier?.recheckSingleTrust?.(orderId, phone, badgeEl); },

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
