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
            const { elements } = window.OrdersHub;
            if (!elements?.drawerBody || !elements?.drawerTitle) return;
            const { order, items, notes } = data, tr = data.trust || order.trust || null;
            elements.drawerTitle.textContent = order.order_number || `Order #${order.id}`;

            let trustHtml = '';
            if (tr) {
                const tot = parseInt(tr.total || 0, 10), del = parseInt(tr.delivered || 0, 10), can = parseInt(tr.cancelled || 0, 10);
                const badge = (tr.badge || 'new').toLowerCase(), rate = tr.rate || 'New', guide = tr.guide || '';
                const styles = { vip: 'bg-emerald-50 border-emerald-300 text-emerald-900', trusted: 'bg-blue-50 border-blue-300 text-blue-900', warning: 'bg-amber-50 border-amber-300 text-amber-900', danger: 'bg-rose-50 border-rose-300 text-rose-900', new: 'bg-slate-50 border-slate-300 text-slate-800' };
                const bStyle = styles[badge] || styles.new;
                const badgeText = tot > 0 ? `${badge.toUpperCase()} • ${rate} (${del}/${tot})` : (badge === 'new' ? 'NEW CUSTOMER' : `${badge.toUpperCase()} (${rate})`);
                
                trustHtml = `
                    <div class="rounded-2xl border p-3.5 ${bStyle} space-y-2 shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-xs flex items-center gap-1.5"><i class="fa-solid fa-shield-halved"></i> কুরিয়ার ট্রাস্ট রাডার: ${badgeText}</span>
                            <button type="button" onclick="refreshDrawerTrust(${order.id}, '${order.customer_phone || ''}', this)" class="text-[11px] font-bold bg-white/90 hover:bg-white px-2 py-0.5 rounded-lg border shadow-2xs transition flex items-center gap-1 cursor-pointer">
                                <i class="fa-solid fa-arrows-rotate"></i> রি-চেক
                            </button>
                        </div>
                        ${tot > 0 ? `
                            <div class="grid grid-cols-3 gap-1.5 text-center text-xs">
                                <div class="bg-white/80 rounded-lg p-1.5 border border-black/5"><span class="block text-[10px] text-slate-500">মোট পার্সেল</span><span class="font-bold text-slate-800">${tot} টি</span></div>
                                <div class="bg-white/80 rounded-lg p-1.5 border border-black/5"><span class="block text-[10px] text-emerald-600 font-medium">সফল ডেলিভারি</span><span class="font-bold text-emerald-700">${del} টি</span></div>
                                <div class="bg-white/80 rounded-lg p-1.5 border border-black/5"><span class="block text-[10px] text-rose-600 font-medium">বাতিল/ফেরত</span><span class="font-bold text-rose-700">${can} টি</span></div>
                            </div>
                        ` : `<div class="bg-white/80 rounded-lg p-2 text-center text-xs font-semibold text-slate-700 border border-black/5">কুরিয়ার রেকর্ড ক্লিন • কোনো ব্যাড রেকর্ড নেই</div>`}
                        ${guide ? `<p class="text-xs leading-relaxed opacity-95 bg-white/60 p-2 rounded-lg border border-black/5"><i class="fa-solid fa-circle-info text-[10px] mr-1"></i>${guide}</p>` : ''}
                    </div>`;
            }

            const rawPhone = String(order.customer_phone || '').replace(/\D+/g, '');
            const waPhone = rawPhone.startsWith('880') ? rawPhone : ('88' + rawPhone);

            const itemsHtml = (items || []).map((item) => `
                <div class="flex items-center justify-between rounded-xl border border-slate-100 px-3 py-2">
                    <div><p class="text-sm font-medium text-slate-900">${item.product_name || 'Product'}</p><p class="text-xs text-slate-500">Qty: ${item.quantity || 1}</p></div>
                    <p class="text-sm font-semibold text-slate-900">${item.line_total || '৳ 0.00'}</p>
                </div>`).join('') || '<p class="text-sm text-slate-500">No items recorded.</p>';
            
            const notesHtml = (notes || []).map((note) => `
                <article class="rounded-2xl border border-slate-100 bg-slate-50 px-3 py-2">
                    <p class="text-xs text-slate-500 mb-1">${note.author || 'Admin'} • ${note.created_at || ''}</p>
                    <p class="text-sm text-slate-700">${note.message || ''}</p>
                </article>`).join('') || '<p class="text-sm text-slate-500">No notes yet.</p>';

            const statusMeta = window.OrdersHub.TableRenderer.getStatusMeta(order.status);

            elements.drawerBody.innerHTML = `
                <div class="space-y-2">
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Customer</p>
                    <h3 class="text-2xl font-semibold text-slate-900">${order.customer_name || ''}</h3>
                    <p class="text-sm text-slate-500">${order.customer_phone || ''}</p>
                    ${order.customer_email ? `<p class="text-sm text-slate-500">${order.customer_email}</p>` : ''}
                    <div class="flex items-center gap-2 pt-1 flex-wrap">
                        <button type="button" onclick="openAdminEditOrderModal(${order.id})" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                            <i class="fa-solid fa-pen-to-square text-xs"></i> <span>Edit Order</span>
                        </button>
                        <a href="tel:${order.customer_phone || ''}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-bold border border-blue-200 transition">
                            <i class="fa-solid fa-phone text-[11px]"></i> Call
                        </a>
                        <a href="https://wa.me/${waPhone}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-bold border border-emerald-200 transition">
                            <i class="fa-brands fa-whatsapp text-sm"></i> WhatsApp
                        </a>
                    </div>
                </div>
                ${trustHtml}
                <section class="rounded-2xl border border-slate-100 bg-slate-50 p-4 space-y-2">
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Order Date</p><p class="text-sm font-semibold text-slate-800 flex items-center gap-1.5"><i class="fa-regular fa-calendar-days text-indigo-500"></i>${order.order_date || '—'}</p></div>
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Shipping Address</p><p class="text-sm text-slate-700 whitespace-pre-line">${order.shipping_address || '—'}</p></div>
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Total Amount</p><p class="text-lg font-semibold text-slate-900">${order.total_amount || ''}</p></div>
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Status</p><span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold">${statusMeta.label}</span></div>
                </section>
                <section>
                    <div class="flex items-center justify-between mb-3"><h4 class="text-sm font-semibold text-slate-900">Products</h4><span class="text-sm font-semibold text-slate-900">${order.total_amount || ''}</span></div>
                    <div class="space-y-2">${itemsHtml}</div>
                </section>
                <section class="space-y-3">
                    <h4 class="text-sm font-semibold text-slate-900">Notes</h4>
                    <div id="drawerNotes">${notesHtml}</div>
                    <form id="drawerNoteForm" class="space-y-2">
                        <input type="hidden" name="order_id" value="${order.id}">
                        <textarea name="message" rows="3" class="w-full rounded-2xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="Add a quick note"></textarea>
                        <button type="submit" class="inline-flex items-center rounded-full bg-indigo-600 px-4 py-2 text-xs font-semibold text-white cursor-pointer"><i class="fa-solid fa-plus mr-1.5"></i> Save Note</button>
                    </form>
                </section>`;

            document.getElementById('drawerNoteForm')?.addEventListener('submit', async (event) => {
                event.preventDefault();
                const form = event.currentTarget, message = form.message.value.trim();
                if (!message) return window.OrdersHub.showToast('Note cannot be empty.', 'error');
                const submitButton = form.querySelector('button[type="submit"]');
                window.OrdersHub.setButtonLoading(submitButton, true, 'Saving...');
                try {
                    const res = await window.OrdersHub.fetchJSON({ action: 'add_note', order_id: Number(order.id), message });
                    const notesContainer = document.getElementById('drawerNotes');
                    if (notesContainer && elements.noteTemplate) {
                        const clone = elements.noteTemplate.content.cloneNode(true);
                        clone.querySelector('[data-note-meta]').textContent = `${res.note?.author || 'You'} • ${res.note?.created_at || ''}`;
                        clone.querySelector('[data-note-body]').textContent = res.note?.message || '';
                        notesContainer.prepend(clone);
                    }
                    form.reset();
                    window.OrdersHub.showToast('Note added.', 'success');
                } catch (error) {
                    window.OrdersHub.showToast(error.message || 'Unable to add note.', 'error');
                } finally {
                    window.OrdersHub.setButtonLoading(submitButton, false);
                }
            });
        }
    };

    window.OrdersHub.DrawerManager = OrdersDrawerManager;
    window.refreshDrawerTrust = (orderId, phone, btn) => OrdersDrawerManager.refreshDrawerTrust(orderId, phone, btn);
})(window);
