/**
 * KhajuraBazar CRM Lead 360° Drawer - Rendering Helper
 * Handles stage badges, lifetime order history, staff select, and activity timeline.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const CrmDrawerRenderer = {
        render(data, escapeFn) {
            const lead = data.lead;
            const history = data.order_history;
            const activities = data.activities;
            const employees = data.employees;
            const escape = escapeFn || (s => String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m])));

            document.getElementById('dLeadName').textContent = lead.customer_name || 'নাম নেই';
            document.getElementById('dLeadPhone').textContent = lead.customer_phone || 'নম্বর নেই';
            document.getElementById('dLeadChannel').textContent = lead.channel || 'social';
            document.getElementById('dLeadProduct').textContent = lead.interested_product || 'অনির্দিষ্ট পণ্য';
            document.getElementById('dLeadValue').textContent = '৳' + Number(lead.deal_value || 0).toLocaleString();

            // Stage Badge
            const stageColors = {
                new: 'bg-sky-500 text-white',
                contacted: 'bg-indigo-600 text-white',
                hot_followup: 'bg-amber-500 text-white',
                won: 'bg-emerald-600 text-white',
                lost: 'bg-slate-500 text-white'
            };
            const badge = document.getElementById('dLeadStageBadge');
            if (badge) {
                badge.className = `px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase shrink-0 ${stageColors[lead.stage] || 'bg-slate-400 text-white'}`;
                badge.textContent = lead.stage;
            }

            // Call Button
            const cleanPhone = String(lead.customer_phone || '').replace(/\D+/g, '');
            const callBtn = document.getElementById('dLeadCallBtn');
            if (callBtn) {
                if (cleanPhone) {
                    callBtn.href = `tel:${cleanPhone}`;
                    callBtn.classList.remove('hidden');
                } else {
                    callBtn.classList.add('hidden');
                }
            }

            // Lifetime Purchase History
            document.getElementById('dHistCount').textContent = history.count;
            document.getElementById('dHistSpent').textContent = '৳' + Number(history.total_spent).toLocaleString();
            const vipBadge = document.getElementById('dVipBadge');
            if (vipBadge) {
                if (history.count >= 3) {
                    vipBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300';
                    vipBadge.textContent = '🌟 VIP কাস্টমার';
                } else if (history.count >= 1) {
                    vipBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800';
                    vipBadge.textContent = '🔄 রিপিট বায়ার';
                } else {
                    vipBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-700';
                    vipBadge.textContent = 'নতুন গ্রাহক';
                }
            }

            const ordersList = document.getElementById('dPastOrdersList');
            if (ordersList) {
                if (history.orders.length > 0) {
                    ordersList.innerHTML = history.orders.map(o => `
                        <div class="flex items-center justify-between p-1.5 bg-white/80 rounded-lg border border-slate-100">
                            <span class="font-bold font-mono text-purple-700">#${o.order_number}</span>
                            <span class="text-[10px] text-slate-500">${o.status}</span>
                            <strong class="font-mono text-slate-800">৳${Number(o.total_amount).toLocaleString()}</strong>
                        </div>
                    `).join('');
                } else {
                    ordersList.innerHTML = `<div class="text-[10px] text-slate-400 text-center py-1">পূর্বে কোনো অর্ডার নেই</div>`;
                }
            }

            // Staff Selection
            const staffSelect = document.getElementById('dStaffSelect');
            if (staffSelect) {
                staffSelect.innerHTML = `<option value="0">কারো কাছে অ্যাসাইন করা নেই</option>` +
                    employees.map(e => `<option value="${e.id}" ${Number(lead.assigned_employee_id) === Number(e.id) ? 'selected' : ''}>${e.name}</option>`).join('');
            }

            // Timeline Feed
            const actCount = document.getElementById('dActCount');
            if (actCount) actCount.textContent = `${activities.length} এন্ট্রি`;
            const feed = document.getElementById('dTimelineFeed');
            if (feed) {
                if (activities.length === 0) {
                    feed.innerHTML = `<div class="text-slate-400 italic text-[11px]">এখনো কোনো অ্যাক্টিভিটি নেই</div>`;
                } else {
                    feed.innerHTML = activities.map(a => {
                        const dt = new Date(a.created_at).toLocaleString('bn-BD', { dateStyle: 'short', timeStyle: 'short' });
                        return `
                            <div class="relative group">
                                <span class="absolute -left-[21px] top-1 w-2.5 h-2.5 rounded-full bg-purple-500 ring-4 ring-white"></span>
                                <div class="bg-slate-50 p-2 rounded-xl border border-slate-200/60 space-y-0.5">
                                    <div class="flex items-center justify-between text-[10px]">
                                        <strong class="text-purple-900">${a.actor_name} (${a.actor_type})</strong>
                                        <span class="text-slate-400 font-mono text-[9px]">${dt}</span>
                                    </div>
                                    <p class="text-slate-700 text-[11px] leading-snug">${escape(a.details || a.activity_type)}</p>
                                </div>
                            </div>
                        `;
                    }).join('');
                }
            }
        }
    };

    window.CrmDrawerRenderer = CrmDrawerRenderer;
})(window);
