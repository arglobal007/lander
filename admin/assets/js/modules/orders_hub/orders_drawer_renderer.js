/**
 * Admin Orders Hub - Order Drawer Renderer Module
 * Renders drawer content, items breakdown, courier trust radar, and notes submission.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    const OrdersDrawerRenderer = {
        render(data, elements) {
            if (!elements?.drawerBody || !elements?.drawerTitle) return;
            const { order, items, notes } = data, tr = data.trust || order.trust || null;
            const alertEsc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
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
            
            const notesHtml = (notes || []).map((note) => {
                const role = String(note.actor_role || 'Admin');
                const roleCls = role.toLowerCase().includes('emp') ? 'bg-indigo-100 text-indigo-800' : (role.toLowerCase().includes('sys') ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800');
                const bodyTxt = note.message || note.note || '';
                return `<article class="rounded-2xl border border-slate-200 bg-slate-50 px-3 py-2.5 space-y-1">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-800"><span class="px-1.5 py-0.5 rounded text-[10px] font-black ${roleCls}">${alertEsc(role)}</span>${alertEsc(note.author || 'Admin')}</span>
                        <span class="text-[11px] text-slate-400">${alertEsc(note.created_at || '')}</span>
                    </div>
                    <p class="text-xs text-slate-700 whitespace-pre-line leading-relaxed">${alertEsc(bodyTxt) || '<span class="italic text-slate-400">বিবরণ নেই</span>'}</p>
                </article>`;
            }).join('') || '<p class="text-sm text-slate-500">No notes yet.</p>';

            const lifecycle = (order.consignment_id && window.OrdersHub.TableRenderer?.getCourierLifecycle) ? window.OrdersHub.TableRenderer.getCourierLifecycle(order) : null;
            const statusMeta = lifecycle || window.OrdersHub.TableRenderer?.getStatusMeta?.(order.status) || { label: order.status, badge: 'border-slate-200 bg-slate-50 text-slate-700' };

            const orderSummaryText = [
                order.customer_name || '',
                rawPhone || '',
                order.shipping_address || '',
                (items || []).map(i => `${i.product_name || 'Item'} × ${i.quantity || 1}`).join('\n'),
                `COD: ${order.total_amount || '৳ 0'}`,
                order.customer_note ? `Note: ${order.customer_note}` : ''
            ].filter(Boolean).join('\n');

            const alertCtx = window.OrdersHub._notifAlert && Number(window.OrdersHub._notifAlert.order_id) === Number(order.id) ? window.OrdersHub._notifAlert : null;
            const isOtp = alertCtx?.type === 'otp_action';
            const isRisk = alertCtx?.type === 'return_risk' || isOtp;
            const isNewOrd = alertCtx?.type === 'new_order';
            const alertReason = alertCtx?.reason || (isOtp ? 'Pathao-তে OTP দিয়ে কনফার্ম প্রয়োজন' : (isRisk ? (order.courier_status || 'Hold / Risk') : 'কল ও কনফার্ম বাকি'));
            const alertBannerHtml = alertCtx ? `
                <div id="drawerNotifAlertBox" class="rounded-2xl border-2 p-3.5 shadow-sm space-y-2.5 ${isOtp ? 'border-amber-500 bg-amber-50 text-amber-950' : (isRisk ? 'border-rose-500 bg-rose-50 text-rose-950' : 'border-amber-500 bg-amber-50 text-amber-950')}">
                    <div class="flex items-start gap-2.5">
                        <span class="text-lg leading-none">${isOtp ? '🔐' : (isRisk ? '⚠️' : '🛍️')}</span>
                        <div class="flex-1 min-w-0">
                            <div class="text-xs font-black uppercase tracking-wide ${isOtp ? 'text-amber-800' : (isRisk ? 'text-rose-700' : 'text-amber-700')}">চিহ্নিত সমস্যা (${isOtp ? 'OTP / কুরিয়ার অ্যাকশন' : (isRisk ? 'রিটার্ন ঝুঁকি' : 'নতুন অর্ডার')})</div>
                            <div class="text-sm font-bold mt-0.5">${alertEsc(alertReason)}</div>
                            <div class="text-[11px] opacity-85 mt-0.5">নিচে হাইলাইট করা স্ট্যাটাস ও কুরিয়ার অংশ দেখে দ্রুত সমাধান করুন।</div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        ${isRisk ? `<button type="button" id="drawerQuickSyncBtn" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer"><i class="fa-solid fa-arrows-rotate mr-1"></i>স্ট্যাটাস সিঙ্ক</button>` : `<button type="button" id="drawerQuickConfirmBtn" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer"><i class="fa-solid fa-check mr-1"></i>কনফার্ম (Processing)</button>`}
                        ${isOtp ? `<a href="https://merchant.pathao.com/courier/news" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">🔑 Pathao OTP দেখুন</a>` : ''}
                        <a href="https://wa.me/${waPhone}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-800 text-xs font-bold">💬 WhatsApp</a>
                    </div>
                </div>` : '';
            const statusBoxClass = isRisk ? 'border-2 border-rose-400 bg-rose-50/70 ring-2 ring-rose-300' : (isNewOrd ? 'border-2 border-amber-400 bg-amber-50/70 ring-2 ring-amber-300' : 'border-slate-100 bg-slate-50');
            const statusMarkTag = alertCtx ? `<span class="whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-black ${isRisk ? 'bg-rose-600 text-white' : 'bg-amber-600 text-white'}">👈 এখানে সমস্যা</span>` : '';

            elements.drawerBody.innerHTML = `
                ${alertBannerHtml}
                <div class="space-y-2">
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Customer</p>
                    <h3 class="text-2xl font-semibold text-slate-900">${order.customer_name || ''}</h3>
                    <p class="text-sm text-slate-500">${order.customer_phone || ''}</p>
                    ${order.customer_email ? `<p class="text-sm text-slate-500">${order.customer_email}</p>` : ''}
                    <div class="flex items-center gap-2 pt-1 flex-wrap">
                        <button type="button" onclick="openAdminEditOrderModal(${order.id})" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-bold shadow-xs transition cursor-pointer">
                            <i class="fa-solid fa-pen-to-square text-xs"></i> <span>Edit Order</span>
                        </button>
                        <button type="button" onclick="window.copyToClipboard(decodeURIComponent('${encodeURIComponent(orderSummaryText)}'), this, event)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-200 transition cursor-pointer" title="সম্পূর্ণ অর্ডার তথ্য কপি করুন">
                            <i class="fa-regular fa-copy text-xs"></i> <span>কপি ইনফো</span>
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
                <section class="rounded-2xl border p-4 space-y-2 ${statusBoxClass}">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-slate-400">কার অর্ডার (অ্যাসাইনড কর্মী)</p>
                        <div class="flex items-center justify-between gap-2 mt-0.5 flex-wrap">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <p class="text-sm font-black text-indigo-700 flex items-center gap-1.5"><i class="fa-solid fa-user-tie text-indigo-600"></i>${order.assigned_employees || 'অ্যাসাইন বাকি'}</p>
                                ${order.branch_label ? `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white text-slate-700 border border-slate-200"><i class="fa-solid fa-building mr-1 text-slate-500"></i>${order.branch_label}</span>` : ''}
                            </div>
                            ${order.assigned_employees && order.assigned_employees !== 'Direct Store' ? `<button type="button" onclick="window.OrdersHub?.notifyEmployeeIssue(${order.id})" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 text-xs font-black shadow-2xs transition active:scale-95 cursor-pointer" title="কর্মীকে পার্সেল সমস্যা জানান"><i class="fa-solid fa-triangle-exclamation text-rose-600"></i>সমস্যা জানান</button>` : ''}
                        </div>
                    </div>
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Order Date</p><p class="text-sm font-semibold text-slate-800 flex items-center gap-1.5"><i class="fa-regular fa-calendar-days text-indigo-500"></i>${order.order_date || '—'}</p></div>
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Shipping Address</p><p class="text-sm text-slate-700 whitespace-pre-line">${order.shipping_address || '—'}</p></div>
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Total Amount</p><p class="text-lg font-semibold text-slate-900">${order.total_amount || ''}</p></div>
                    <div><p class="text-xs uppercase tracking-wide text-slate-400">Status</p><div class="flex items-center gap-2 flex-wrap mt-0.5"><span class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-semibold ${statusMeta.badge || ''}">${lifecycle ? `<i class="fa-solid ${lifecycle.icon} text-[10px]"></i> ` : ''}${statusMeta.label}</span>${statusMarkTag}</div></div>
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

            document.getElementById('drawerQuickSyncBtn')?.addEventListener('click', async (e) => {
                const btn = e.currentTarget; btn.disabled = true;
                try { const r = await window.OrdersHub.fetchJSON({ action: 'sync_courier_status', order_id: Number(order.id) }); window.OrdersHub.showToast(r.message || 'সিঙ্ক হয়েছে', 'success'); window.OrdersHub.DrawerManager.openDrawerWithOrder(order.id); window.OrdersHub.refreshOrders({ silent: true }); }
                catch (err) { window.OrdersHub.showToast(err.message || 'সিঙ্ক ব্যর্থ', 'error'); btn.disabled = false; }
            });
            document.getElementById('drawerQuickConfirmBtn')?.addEventListener('click', async (e) => {
                const btn = e.currentTarget; btn.disabled = true;
                try { const r = await window.OrdersHub.fetchJSON({ action: 'status', order_id: Number(order.id), status: 'processing' }); window.OrdersHub.showToast(r.message || 'কনফার্ম হয়েছে', 'success'); window.OrdersHub.DrawerManager.openDrawerWithOrder(order.id); window.OrdersHub.refreshOrders({ silent: true }); }
                catch (err) { window.OrdersHub.showToast(err.message || 'ব্যর্থ', 'error'); btn.disabled = false; }
            });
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

    window.OrdersHub.DrawerRenderer = OrdersDrawerRenderer;
})(window);
