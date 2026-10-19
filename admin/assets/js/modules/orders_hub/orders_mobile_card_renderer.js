/**
 * Admin Orders Hub - Mobile Card Renderer Module
 * FAANG-Grade Native Card UI for Smartphone Viewports (< md).
 * Strictly < 200 lines (Rule 3 compliant).
 *
 * @package Khajurabazar
 * @version 1.0.0
 */

(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};

    const OrdersMobileCardRenderer = {
        renderCards() {
            const container = document.getElementById('ordersCardsContainer');
            if (!container) return;

            const { state, TableRenderer, ModalManager, ActionsManager } = window.OrdersHub;
            const orders = state?.orders || [];

            container.innerHTML = '';
            if (!orders.length) {
                container.innerHTML = '<div class="p-8 text-center text-xs font-semibold text-slate-400 bg-slate-50/50 rounded-2xl border border-dashed border-slate-200">কোনো অর্ডার পাওয়া যায়নি।</div>';
                return;
            }

            orders.forEach((order) => {
                const card = document.createElement('div');
                card.className = 'bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-3 transition-all hover:shadow-xs';
                card.dataset.orderId = order.id;

                const isCourierLocked = Boolean(order.consignment_id && ['courier', 'shipped', 'assigned_for_delivery', 'delivered', 'returned', 'return_received'].includes((order.status || '').toLowerCase()));
                const statusMeta = TableRenderer?.getStatusMeta ? TableRenderer.getStatusMeta(order.status) : { label: order.status, badge: 'bg-amber-100 text-amber-800 border-amber-300' };

                // Status Badge Markup
                let statusHtml = '';
                if (isCourierLocked) {
                    const cProv = (order.courier_provider || 'Courier').toLowerCase();
                    const cIcon = cProv === 'pathao' ? 'fa-motorcycle' : 'fa-truck-fast';
                    statusHtml = `<button type="button" data-status data-order-id="${order.id}" data-courier-locked="true" class="status-pill inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold shadow-2xs border ${statusMeta.badge} hover:opacity-85 transition cursor-pointer" title="কুরিয়ার ট্র্যাকিং দেখুন">
                        <i class="fa-solid fa-lock text-[9px] text-slate-500"></i> <i class="fa-solid ${cIcon} text-[10px]"></i> <span>${statusMeta.label || order.status}</span>
                    </button>`;
                } else {
                    statusHtml = `<button type="button" data-status data-order-id="${order.id}" data-courier-locked="false" class="status-pill inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold shadow-2xs border ${statusMeta.badge} hover:opacity-85 transition cursor-pointer" title="স্ট্যাটাস পরিবর্তন করুন">
                        <span>${statusMeta.label || order.status}</span> <i class="fa-solid fa-chevron-down text-[8px] opacity-60"></i>
                    </button>`;
                }

                // Duplicate Badge Markup
                const dupeHtml = order.is_duplicate 
                    ? `<button type="button" onclick="if(typeof openDuplicateHistoryModal==='function') openDuplicateHistoryModal('${order.customer_phone}', ${order.id})" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs cursor-pointer active:scale-95 transition">
                        <i class="fa-solid fa-clone mr-1 text-amber-600"></i>ডুপ্লিকেট (${order.duplicate_count})
                    </button>` 
                    : '';

                // Clean phone
                const rawPhone = String(order.customer_phone || '').trim();
                const cleanPhone = rawPhone.replace(/\D/g, '');

                card.innerHTML = `
                    <!-- 1. Header: Selection, Order ID, Date & Status -->
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                        <div class="flex items-center gap-2 min-w-0">
                            <input type="checkbox" value="${order.id}" class="order-select rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 shrink-0" ${state.selected?.has(String(order.id)) ? 'checked' : ''}>
                            <span class="font-extrabold text-xs text-slate-900 font-mono tracking-tight bg-slate-100 px-2 py-1 rounded-lg border border-slate-200 whitespace-nowrap">
                                ${order.order_number || '#' + order.id}
                            </span>
                            <button type="button" data-action="copy_order" class="h-6 px-1.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-100 flex items-center justify-center gap-1 transition active:scale-95 cursor-pointer" title="১-ক্লিক সম্পূর্ণ অর্ডার কপি">
                                <i class="fa-solid fa-copy text-[10px]"></i>
                                <span class="text-[10px] font-bold">কপি</span>
                            </button>
                            <span class="text-[11px] text-slate-400 font-medium whitespace-nowrap">
                                <i class="fa-regular fa-clock text-[10px] mr-0.5"></i>${order.order_date || '—'}
                            </span>
                        </div>
                        <div class="shrink-0">${statusHtml}</div>
                    </div>

                    <!-- 2. Customer Info: Bold Name, Monospace Phone & Direct Touch Buttons -->
                    <div class="bg-slate-50/90 rounded-xl p-3 border border-slate-100/90 flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <i class="fa-solid fa-user text-slate-400 text-xs"></i>
                                <span class="font-bold text-slate-900 text-sm truncate">${order.customer_name || 'নাম নেই'}</span>
                                ${dupeHtml}
                            </div>
                            <div class="flex items-center gap-2 mt-1.5">
                                <span class="text-sm font-mono font-black text-slate-950 tracking-wide select-all">${order.customer_phone || '—'}</span>
                                ${cleanPhone ? `
                                <button type="button" onclick="window.copyToClipboard('${cleanPhone}', this, event);" class="text-slate-400 hover:text-orange-600 transition cursor-pointer" title="ফোন নং কপি করুন">
                                    <i class="fa-regular fa-copy text-xs"></i>
                                </button>` : ''}
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1 truncate">
                                <i class="fa-solid fa-location-dot text-rose-500 text-[10px] mr-1"></i>${order.clean_address || order.address || 'ঠিকানা দেওয়া হয়নি'}
                            </p>
                        </div>
                        ${cleanPhone ? `
                        <div class="flex flex-col gap-1.5 shrink-0 justify-center">
                            <a href="tel:${cleanPhone}" class="h-8 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-extrabold text-xs flex items-center justify-center gap-1 shadow-2xs transition" title="সরাসরি কল">
                                <i class="fa-solid fa-phone text-[10px]"></i> কল
                            </a>
                            <a href="https://wa.me/88${cleanPhone.replace(/^0/, '')}" target="_blank" class="h-8 px-3 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] active:scale-95 text-white font-extrabold text-xs flex items-center justify-center gap-1 shadow-2xs transition" title="হোয়াটসঅ্যাপে চ্যাট">
                                <i class="fa-brands fa-whatsapp text-xs"></i> চ্যাট
                            </a>
                        </div>` : ''}
                    </div>

                    <!-- 3. Items & Bill Summary -->
                    <div class="p-2.5 rounded-xl bg-amber-50/40 border border-amber-200/50 flex items-start justify-between gap-2">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-bold text-slate-800 leading-snug flex items-start gap-1">
                                <i class="fa-solid fa-box-open text-orange-500 text-[11px] mt-0.5 shrink-0"></i>
                                <span class="break-words">${order.product_summary || 'পণ্য পাওয়া যায়নি'}</span>
                            </p>
                            <div class="flex items-center gap-2 text-[10px] text-slate-500 mt-1 flex-wrap">
                                <button type="button" onclick="window.OrdersHub.AssignmentManager?.openModal(${order.id})" class="inline-flex items-center gap-1 font-bold ${order.assigned_employees && order.assigned_employees !== 'Direct Store' ? 'text-indigo-600' : 'text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded'} hover:underline cursor-pointer" title="কর্মী অ্যাসাইন করতে ট্যাপ করুন">
                                    <i class="fa-solid fa-user-tag text-slate-400"></i> ${order.assigned_employees || 'Direct Store (অ্যাসাইন)'}
                                </button>
                                <span>•</span>
                                <span class="truncate">${order.landing_title || 'Storefront'}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-[10px] text-slate-400 block">মোট বিল</span>
                            <span class="font-black text-sm sm:text-base text-slate-900">${order.total_amount || '৳ 0'}</span>
                        </div>
                    </div>

                    <!-- 4. Tactile Action Toolbar (FAANG 2-Tier Mobile Grid) -->
                    <div class="space-y-2 pt-2 border-t border-slate-100">
                        <!-- Tier 1: Primary High-Priority Actions (3-Column Equal Grid) -->
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" data-action="copy_order" class="h-9 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-2xs transition cursor-pointer" title="১-ক্লিক সম্পূর্ণ অর্ডার কপি">
                                <i class="fa-solid fa-copy text-xs"></i> <span>কপি</span>
                            </button>
                            <button type="button" data-action="edit" data-order-id="${order.id}" class="h-9 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 active:scale-95 text-amber-900 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                                <i class="fa-solid fa-pen-to-square text-amber-600 text-xs"></i> <span>এডিট</span>
                            </button>
                            <button type="button" data-action="view" data-order-id="${order.id}" class="h-9 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 active:scale-95 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
                                <i class="fa-solid fa-eye text-xs text-slate-500"></i> <span>ভিউ</span>
                            </button>
                        </div>

                        <!-- Tier 2: Courier & Utility Row -->
                        <div class="flex items-center justify-between gap-1.5 pt-0.5">
                            <div class="flex items-center gap-1.5 flex-1 min-w-0">
                                ${order.consignment_id ? `
                                <button type="button" data-action="track" data-order-id="${order.id}" class="flex-1 h-8 px-2 rounded-lg border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-700 text-xs font-bold flex items-center justify-center gap-1 active:scale-95 transition cursor-pointer" title="কুরিয়ার ট্র্যাকিং">
                                    <i class="fa-solid fa-location-dot text-sky-600 text-[11px]"></i> Track
                                </button>` : `
                                ${state.enabledCouriers?.has('steadfast') ? `
                                <button type="button" data-action="push_steadfast" data-order-id="${order.id}" class="flex-1 h-8 px-2 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center gap-1 active:scale-95 transition cursor-pointer" title="Push to Steadfast">
                                    <i class="fa-solid fa-truck-fast text-[11px]"></i> SF
                                </button>` : ''}
                                ${state.enabledCouriers?.has('pathao') ? `
                                <button type="button" data-action="push_pathao" data-order-id="${order.id}" class="flex-1 h-8 px-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold flex items-center justify-center gap-1 active:scale-95 transition cursor-pointer" title="Push to Pathao">
                                    <i class="fa-solid fa-motorcycle text-[11px]"></i> Pathao
                                </button>` : ''}
                                `}
                                <a href="invoice.php?id=${order.id}" target="_blank" class="h-8 px-2.5 rounded-lg border border-indigo-200 bg-indigo-50/60 hover:bg-indigo-100 text-indigo-700 text-xs font-bold flex items-center justify-center gap-1 active:scale-95 transition cursor-pointer shrink-0" title="ইনভয়েস">
                                    <i class="fa-solid fa-receipt text-[11px]"></i> <span class="text-[11px]">ইনভয়েস</span>
                                </a>
                            </div>
                            <button type="button" data-action="delete" data-order-id="${order.id}" class="h-8 w-8 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 flex items-center justify-center transition active:scale-95 cursor-pointer shrink-0" title="ডিলিট">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </button>
                        </div>
                    </div>
                `;

                // Wire up all card inner buttons to exact OrdersHub handlers
                if (window.OrdersHub.MobileCardEvents) {
                    window.OrdersHub.MobileCardEvents.bind(card, order, state, ActionsManager);
                }

                container.appendChild(card);
            });
        }
    };

    window.OrdersHub.MobileCardRenderer = OrdersMobileCardRenderer;
})(window);
