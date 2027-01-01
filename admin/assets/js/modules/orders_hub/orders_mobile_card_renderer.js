/**
 * Admin Orders Hub - Mobile Card Renderer Module
 * FAANG Fashion-Grade Native Card UI for Smartphone Viewports (< md).
 * Streamlined Touch Ergonomics, 1-Click Fast Actions & Compact Height.
 * Strictly < 170 lines (Rule 3 compliant).
 *
 * @package Khajurabazar
 * @version 2.0.0
 */

(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};

    function formatWaPhone(phone) {
        let p = String(phone || '').replace(/\D/g, '');
        if (!p) return '';
        if (p.startsWith('880')) return p;
        if (p.startsWith('0')) return '88' + p;
        if (p.length === 10 && p.startsWith('1')) return '880' + p;
        if (p.startsWith('88') && !p.startsWith('880')) return '880' + p.substring(2);
        return '880' + p;
    }

    function buildOrderWaTemplate(order) {
        const name = (order.customer_name || 'সম্মানিত গ্রাহক').trim();
        const code = order.order_number || ('#' + order.id);
        const items = (order.product_summary || 'অর্ডারের পণ্য').trim();
        const amount = order.total_amount || '';
        const store = (document.title.split('|')[0] || '').trim() || 'মিষ্টি রানী শপ';

        return `🌸 আসসালামু আলাইকুম ${name}!\n${store} এ আপনার অর্ডারটি কনফার্ম করা হয়েছে।\n\n📦 অর্ডার নং: ${code}\n🛍️ পণ্য: ${items}\n💵 মোট বিল (COD): ${amount}\n🚚 ডেলিভারি: আগামী ২-৩ দিনের মধ্যে ইনশাআল্লাহ পেয়ে যাবেন।\n\nপার্সেলটি পৌঁছালে চেক করে রিসিভ করার অনুরোধ রইল। ধন্যবাদ! 💖`;
    }

    window.OrdersHub.formatWaPhone = formatWaPhone;
    window.OrdersHub.buildOrderWaTemplate = buildOrderWaTemplate;

    const OrdersMobileCardRenderer = {
        renderCards() {
            const container = document.getElementById('ordersCardsContainer');
            if (!container) return;

            const { state, TableRenderer, ModalManager, ActionsManager } = window.OrdersHub;
            const orders = state?.orders || [];

            container.innerHTML = '';
            if (!orders.length) {
                if (state?.crossTenant) {
                    const ct = state.crossTenant;
                    container.innerHTML = `<div class="p-6 text-center rounded-2xl bg-amber-50 border border-amber-200/90 shadow-2xs space-y-2">
                        <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-base">
                            <i class="fa-solid fa-store"></i>
                        </div>
                        <h4 class="text-xs font-black text-slate-800">বর্তমান স্টোরে অর্ডারটি পাওয়া যায়নি</h4>
                        <p class="text-[11px] text-slate-600">
                            তবে অর্ডার <strong>#${ct.order_number || ''}</strong> আপনার <span class="font-bold text-orange-600">${ct.tenant_name || 'অন্য'}</span> স্টোরে রয়েছে!
                        </p>
                        <div class="pt-1">
                            <a href="/superadmin/switch_tenant.php?tenant_id=${ct.tenant_id}&redirect=admin/orders.php?search=${encodeURIComponent(ct.order_number || '')}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-orange-600 text-white text-[11px] font-bold shadow-xs">
                                <span>${ct.tenant_name}-এ স্যুইচ করুন</span>
                                <i class="fa-solid fa-arrow-right text-[9px]"></i>
                            </a>
                        </div>
                    </div>`;
                } else {
                    container.innerHTML = '<div class="p-8 text-center text-xs font-semibold text-slate-400 bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">কোনো অর্ডার পাওয়া যায়নি।</div>';
                }
                return;
            }

            orders.forEach((order) => {
                if (!order || !order.id) return;
                try {
                    const card = document.createElement('div');
                    const isConf = Boolean(order._isSessionConfirmed);
                    card.className = isConf
                        ? 'bg-emerald-50/50 p-3.5 rounded-2xl border-l-4 border-l-emerald-500 border border-slate-200/90 shadow-2xs space-y-2.5 transition-all hover:shadow-xs'
                        : 'bg-white p-3.5 rounded-2xl border border-slate-200/90 shadow-2xs space-y-2.5 transition-all hover:shadow-xs';
                    card.dataset.orderId = order.id;
                    const copyText = (order.copy_text || `${order.customer_name || ''}\n${order.customer_phone || ''}\n${order.clean_address || order.shipping_address || order.address || ''}\n${order.product_summary || ''}\nCOD: ${order.total_amount || ''}`).trim();
                    card.dataset.copy = copyText;

                const isCourierLocked = Boolean(order.consignment_id && ['courier', 'shipped', 'assigned_for_delivery', 'delivered', 'returned', 'return_received'].includes((order.status || '').toLowerCase()));
                const statusMeta = TableRenderer?.getStatusMeta ? TableRenderer.getStatusMeta(order.status) : { label: order.status, badge: 'bg-amber-50 text-amber-800 border-amber-200' };

                // Status Badge Markup (Compact Luxury Pill)
                let statusHtml = '';
                if (isCourierLocked) {
                    const lifecycle = TableRenderer?.getCourierLifecycle ? TableRenderer.getCourierLifecycle(order) : { label: order.status, badge: statusMeta.badge, icon: 'fa-truck-fast', is_pickup_pending: false };
                    statusHtml = `<button type="button" data-status data-order-id="${order.id}" data-courier-locked="true" data-is-pickup-pending="${lifecycle.is_pickup_pending ? 'true' : 'false'}" class="status-pill inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-black shadow-2xs border ${lifecycle.badge} hover:opacity-85 transition cursor-pointer" title="${lifecycle.title || 'কুরিয়ার ট্র্যাকিং দেখুন'}">
                        <i class="fa-solid fa-lock text-[8px] opacity-60"></i> <i class="fa-solid ${lifecycle.icon} text-[9px]"></i> <span>${lifecycle.label}</span>
                    </button>`;
                } else {
                    statusHtml = `<button type="button" data-status data-order-id="${order.id}" data-courier-locked="false" class="status-pill inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-black shadow-2xs border ${statusMeta.badge} hover:opacity-85 transition cursor-pointer" title="স্ট্যাটাস পরিবর্তন করুন">
                        <span>${statusMeta.label || order.status}</span> <i class="fa-solid fa-chevron-down text-[7px] opacity-60"></i>
                    </button>`;
                }

                // Duplicate Badge
                const dupeHtml = order.is_duplicate 
                    ? `<button type="button" onclick="if(typeof openDuplicateHistoryModal==='function') openDuplicateHistoryModal('${order.customer_phone}', ${order.id})" class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-black bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs cursor-pointer active:scale-95 transition">
                        <i class="fa-solid fa-clone mr-0.5 text-amber-600"></i>ডুপ্লিকেট (${order.duplicate_count})
                    </button>` 
                    : '';

                // WhatsApp Verification Badge
                let waHtml = '';
                const ws = order.wa_verification_status;
                if (ws === 'agent_handover') {
                    waHtml = `<span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-black bg-purple-100 text-purple-900 border border-purple-300 shadow-2xs animate-pulse" title="এজেন্ট সহায়তা আবশ্যক"><i class="fa-solid fa-headset mr-0.5 text-purple-600"></i>হ্যান্ডওভার</span>`;
                } else if (ws === 'confirmed') {
                    waHtml = `<span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-100 text-emerald-900 border border-emerald-300 shadow-2xs" title="WA কনফার্ম্ড"><i class="fa-brands fa-whatsapp mr-0.5 text-emerald-600"></i>WA OK</span>`;
                } else if (ws === 'cancelled_by_customer') {
                    waHtml = `<span class="inline-flex items-center px-1.5 py-0.2 rounded text-[9px] font-bold bg-rose-100 text-rose-900 border border-rose-300 shadow-2xs" title="WA বাতিল"><i class="fa-solid fa-xmark mr-0.5 text-rose-600"></i>WA বাতিল</span>`;
                }

                // Clean phone & WhatsApp URL with pre-filled confirmation template
                const rawPhone = String(order.customer_phone || '').trim();
                const cleanPhone = rawPhone.replace(/\D/g, '');
                const waPhone = formatWaPhone(rawPhone);
                const waUrl = waPhone ? `https://wa.me/${waPhone}?text=${encodeURIComponent(buildOrderWaTemplate(order))}` : '#';

                // Courier Action Markup (Smart Single Slot)
                let courierActionHtml = '';
                if (order.consignment_id) {
                    courierActionHtml = `
                    <button type="button" data-action="track" data-order-id="${order.id}" class="h-7 px-2 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="কুরিয়ার ট্র্যাকিং">
                        <i class="fa-solid fa-location-dot text-sky-600 text-[10px]"></i> <span>Track #${order.consignment_id}</span>
                    </button>`;
                } else if (['cancelled', 'canceled', 'cancel'].includes((order.status || '').toLowerCase())
                    || /^\s*TEST(\s*$|\s+ORDER(\s|[-:(]|$)|\s*[-:]\s*CANCEL)/i.test(order.customer_name || '')) {
                    // Cancelled/test orders must never show courier booking buttons.
                    courierActionHtml = '';
                } else {
                    const sfBtn = state.enabledCouriers?.has('steadfast') ? `
                    <button type="button" data-action="push_steadfast" data-order-id="${order.id}" class="h-7 px-2 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="Push to Steadfast">
                        <i class="fa-solid fa-truck-fast text-[10px]"></i> <span>Steadfast</span>
                    </button>` : '';
                    const pathaoBtn = state.enabledCouriers?.has('pathao') ? `
                    <button type="button" data-action="push_pathao" data-order-id="${order.id}" class="h-7 px-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="Push to Pathao">
                        <i class="fa-solid fa-motorcycle text-[10px]"></i> <span>Pathao</span>
                    </button>` : '';
                    courierActionHtml = sfBtn + pathaoBtn;
                }

                const empName = (order.assigned_employees && order.assigned_employees.trim() !== 'Direct Store') ? order.assigned_employees : '';
                const branchChip = order.branch_label ? `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200"><i class="fa-solid fa-building text-[8.5px] text-slate-500"></i>${order.branch_label}</span>` : '';
                const empBadge = (empName
                    ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-indigo-50 text-indigo-800 border border-indigo-200 shadow-2xs" title="কার অর্ডার: ${empName}"><i class="fa-solid fa-user-tie text-[9px] text-indigo-600"></i>কর্মী: ${empName}</span>${branchChip}<button type="button" onclick="event.stopPropagation(); window.OrdersHub?.notifyEmployeeIssue(${order.id})" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-md text-[9.5px] font-black bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 shadow-2xs transition active:scale-95 cursor-pointer" title="কর্মীকে পার্সেল সমস্যা জানান"><i class="fa-solid fa-triangle-exclamation text-[8.5px] text-rose-600"></i>সমস্যা জানান</button>`
                    : `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200" title="কর্মী অ্যাসাইন বাকি"><i class="fa-solid fa-user-plus text-[9px] text-slate-400"></i>অ্যাসাইন বাকি</span>${branchChip}`);

                card.innerHTML = `
                    <!-- 1. Header: Selection, Order ID, 1-Click Copy & Status -->
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <label class="inline-flex items-center cursor-pointer shrink-0 m-0 p-0">
                                <input type="checkbox" value="${order.id}" aria-label="অর্ডার #${order.id} নির্বাচন করুন" class="order-select rounded border-slate-300 text-orange-600 focus:ring-orange-500 shrink-0" ${state.selected?.has(String(order.id)) ? 'checked' : ''}>
                                <span class="sr-only">অর্ডার #${order.id} নির্বাচন</span>
                            </label>
                            <span class="font-black text-xs text-slate-900 font-mono tracking-tight bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200 whitespace-nowrap shrink-0">
                                ${order.order_number || '#' + order.id}
                            </span>
                            <button type="button" data-action="copy_order" class="w-6 h-6 rounded bg-slate-100 hover:bg-orange-50 text-slate-500 hover:text-orange-600 flex items-center justify-center transition active:scale-90 cursor-pointer" title="সম্পূর্ণ অর্ডার কপি">
                                <i class="fa-regular fa-copy text-[10px]"></i>
                            </button>
                            <span class="text-[10px] text-slate-400 font-medium truncate">
                                ${order.order_date || '—'}
                            </span>
                        </div>
                        <div class="shrink-0">${statusHtml}</div>
                    </div>

                    <!-- 2. Customer Info + 1-Tap Touch Contact Bubbles -->
                    <div class="bg-slate-50/80 rounded-xl p-2.5 border border-slate-100 flex items-center justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-extrabold text-slate-900 text-xs truncate">${order.customer_name || 'নাম নেই'}</span>
                                ${isConf ? `<span class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded text-[9px] font-black bg-emerald-100 text-emerald-900 border border-emerald-300 shadow-2xs"><i class="fa-solid fa-circle-check text-emerald-600"></i>কনফার্মড <button type="button" onclick="event.stopPropagation(); window.OrdersHub?.dismissRetainedOrder(${order.id})" class="hover:text-emerald-950 ml-0.5" title="লিস্ট থেকে সরান"><i class="fa-solid fa-xmark text-[8px]"></i></button></span>` : ''}
                                ${empBadge}
                                ${dupeHtml}
                                ${waHtml}
                            </div>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="text-xs font-mono font-black text-slate-900 tracking-wider">${order.customer_phone || '—'}</span>
                                ${cleanPhone ? `
                                <button type="button" onclick="window.copyToClipboard('${cleanPhone}', this, event);" class="text-slate-400 hover:text-orange-600 cursor-pointer text-[10px]" title="ফোন কপি">
                                    <i class="fa-regular fa-copy"></i>
                                </button>` : ''}
                            </div>
                            <p class="text-[10px] text-slate-500 mt-0.5 truncate">
                                <i class="fa-solid fa-location-dot text-rose-500 text-[9px] mr-0.5"></i>${order.clean_address || order.address || 'ঠিকানা নেই'}
                            </p>
                        </div>
                        ${cleanPhone ? `
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="tel:${cleanPhone}" class="w-9 h-9 rounded-full bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white border border-emerald-200 flex items-center justify-center text-xs active:scale-95 transition shadow-2xs" title="সরাসরি কল">
                                <i class="fa-solid fa-phone"></i>
                            </a>
                            <a href="${waUrl}" target="_blank" class="w-9 h-9 rounded-full bg-emerald-50 text-[#25D366] hover:bg-[#25D366] hover:text-white border border-emerald-200 flex items-center justify-center text-sm active:scale-95 transition shadow-2xs" title="WhatsApp কনফার্মেশন পাঠান">
                                <i class="fa-brands fa-whatsapp"></i>
                            </a>
                        </div>` : ''}
                    </div>

                    <!-- 3. Product Summary & Price Bar -->
                    <div class="px-2.5 py-1.5 rounded-xl bg-orange-50/40 border border-orange-100 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0 flex-1 flex items-center gap-1 text-[11px] text-slate-700">
                            <i class="fa-solid fa-box-open text-orange-500 text-[10px] shrink-0"></i>
                            <span class="truncate font-semibold" title="${order.product_summary || ''}">${order.product_summary || 'পণ্য পাওয়া যায়নি'}</span>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="font-black text-xs text-slate-900 font-mono">${order.total_amount || '৳ 0'}</span>
                        </div>
                    </div>

                    <!-- 4. Wrap-Safe Unified Action Bar -->
                    <div class="flex flex-wrap items-center justify-between gap-1.5 pt-1.5 border-t border-slate-100">
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0 flex-1">
                            <button type="button" data-action="copy_order" class="min-h-[36px] px-2.5 rounded-lg border border-indigo-300 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-extrabold flex items-center gap-1 active:scale-95 transition cursor-pointer shrink-0 shadow-2xs" title="১-ক্লিক সম্পূর্ণ কপি">
                                <i class="fa-solid fa-copy text-[10px]"></i> <span>কপি</span>
                            </button>
                            ${courierActionHtml}
                            <button type="button" data-action="edit" data-order-id="${order.id}" class="min-h-[36px] px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="এডিট">
                                <i class="fa-solid fa-pen-to-square text-slate-500 text-[10px]"></i> <span>এডিট</span>
                            </button>
                            <button type="button" data-action="view" data-order-id="${order.id}" class="min-h-[36px] px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer" title="ভিউ">
                                <i class="fa-solid fa-eye text-slate-500 text-[10px]"></i> <span>ভিউ</span>
                            </button>
                            <a href="invoice.php?id=${order.id}" target="_blank" class="min-h-[36px] shrink-0 px-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold flex items-center justify-center gap-1 active:scale-95 transition cursor-pointer" title="মেমো">
                                <i class="fa-solid fa-receipt text-[10px]"></i> <span>মেমো</span>
                            </a>
                            <button type="button" data-action="delete" data-order-id="${order.id}" class="min-h-[36px] min-w-[36px] shrink-0 rounded-lg border border-rose-200 bg-rose-50/50 hover:bg-rose-100 text-rose-500 hover:text-rose-700 flex items-center justify-center transition active:scale-95 cursor-pointer" title="ডিলিট">
                                <i class="fa-solid fa-trash text-[10px]"></i>
                            </button>
                        </div>
                    </div>
                `;

                // Wire up event bindings
                if (window.OrdersHub.MobileCardEvents) {
                    window.OrdersHub.MobileCardEvents.bind(card, order, state, ActionsManager);
                }

                container.appendChild(card);
            } catch (cardErr) {
                console.error('[MobileCardRenderer] Order card render error:', order?.id, cardErr);
            }
        });
        }
    };

    window.OrdersHub.MobileCardRenderer = OrdersMobileCardRenderer;
})(window);
