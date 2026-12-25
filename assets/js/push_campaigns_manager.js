/**
 * push_campaigns_manager.js - Front-controller for Push Campaigns & Spin-Wheel Leads
 * Strict Line Limit: strictly < 220 lines (FAANG Modular Rule 3)
 * @version 1.4.0 (SemVer 2.0.0)
 */

var PushCampaignsManager = {
    leads: [],
    searchTimer: null,

    init() {
        this.fetchMetrics();
        this.fetchLeads();
    },

    async fetchMetrics() {
        try {
            const res = await fetch('api_push_campaigns.php?action=get_metrics');
            const data = await res.json();
            if (!data.success) return;
            const m = data.metrics || {};
            document.getElementById('kpiSpinLeads').textContent = (m.total_spin_leads || 0) + ' জন';
            document.getElementById('kpiActiveSubs').textContent = (m.active_subscribers || 0) + ' জন';
            document.getElementById('kpiTotalBroadcasts').textContent = (m.total_broadcasts_sent || 0) + ' টি';
            document.getElementById('kpiRedemptionRate').textContent = (m.redemption_rate || 0) + '%';
        } catch (err) {
            console.error('[PushCampaignsManager] fetchMetrics failed:', err);
        }
    },

    async fetchLeads(search = '') {
        try {
            const res = await fetch('api_push_campaigns.php?action=get_leads&search=' + encodeURIComponent(search));
            const data = await res.json();
            if (!data.success) return;
            this.leads = data.leads || [];
            document.getElementById('leadsBadgeCount').textContent = this.leads.length + ' লিড';
            this.renderLeads(this.leads);
        } catch (err) {
            console.error('[PushCampaignsManager] fetchLeads failed:', err);
        }
    },

    renderLeads(list) {
        const tbody = document.getElementById('leadsTableBody');
        const mob = document.getElementById('leadsMobileCards');
        if (!tbody && !mob) return;
        if (!list || list.length === 0) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400">কোনো স্পিন-হুইল লিড পাওয়া যায়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-6 text-center text-slate-400 text-xs">কোনো স্পিন-হুইল লিড পাওয়া যায়নি।</div>';
            return;
        }
        if (mob) {
            mob.innerHTML = list.map(item => {
                const isRedeemed = parseInt(item.is_redeemed, 10) === 1;
                const badge = isRedeemed
                    ? '<span class="px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 text-[10px]">রিডিম সম্পন্ন</span>'
                    : '<span class="px-2 py-0.5 rounded-full font-bold bg-amber-100 text-amber-800 text-[10px]">অব্যবহৃত</span>';
                const redeemBtn = !isRedeemed ? `<button onclick="PushCampaignsManager.markRedeemed(${item.id})" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg text-[11px] cursor-pointer"><i class="fa-solid fa-check"></i> রিডিম</button>` : '';
                return `<div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><strong class="text-slate-900 block truncate">${this.escape(item.customer_name || 'গ্রাহক')}</strong><span class="text-slate-500 font-mono text-[11px]">${this.escape(item.customer_phone)}</span></div>
                        ${badge}
                    </div>
                    <div class="flex items-center justify-between bg-slate-50 p-2 rounded-lg border border-slate-100">
                        <span class="font-bold text-teal-800 truncate">${this.escape(item.prize_label)}</span>
                        <span class="px-2 py-0.5 rounded bg-teal-50 border border-teal-200 text-teal-700 font-mono font-bold text-[11px] shrink-0">${this.escape(item.prize_code)} (৳${parseFloat(item.discount_amount || 0).toFixed(0)})</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <span class="text-[10px] text-slate-400">${this.escape(item.created_at)}</span>
                        <div class="flex items-center gap-1.5"><a href="${item.wa_url}" target="_blank" class="px-2.5 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-lg text-[11px] flex items-center gap-1"><i class="fa-brands fa-whatsapp"></i> কুপন পাঠান</a>${redeemBtn}</div>
                    </div>
                </div>`;
            }).join('');
        }
        if (!tbody) return;

        tbody.innerHTML = list.map(item => {
            const isRedeemed = parseInt(item.is_redeemed, 10) === 1;
            const statusBadge = isRedeemed
                ? '<span class="px-2.5 py-1 rounded-full font-bold bg-emerald-100 text-emerald-800 text-[10px]"><i class="fa-solid fa-check-circle mr-1"></i>রিডিম সম্পন্ন</span>'
                : '<span class="px-2.5 py-1 rounded-full font-bold bg-amber-100 text-amber-800 text-[10px]"><i class="fa-solid fa-hourglass-half mr-1"></i>অব্যবহৃত</span>';

            const redeemBtn = !isRedeemed
                ? `<button onclick="PushCampaignsManager.markRedeemed(${item.id})" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-lg text-[10px] transition" title="রিডিম সম্পন্ন মার্ক করুন"><i class="fa-solid fa-check"></i> রিডিম</button>`
                : '';

            return `
                <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                    <td class="p-4">
                        <strong class="text-slate-900 block font-bold">${this.escape(item.customer_name || 'গ্রাহক')}</strong>
                        <span class="text-slate-500 font-mono text-[11px]">${this.escape(item.customer_phone)}</span>
                    </td>
                    <td class="p-4">
                        <span class="font-bold text-teal-800 block">${this.escape(item.prize_label)}</span>
                    </td>
                    <td class="p-4 text-center">
                        <span class="px-2 py-0.5 rounded-lg bg-teal-50 border border-teal-200 text-teal-700 font-mono font-bold text-[11px] block mb-0.5">${this.escape(item.prize_code)}</span>
                        <span class="text-[10px] text-slate-500">৳${parseFloat(item.discount_amount || 0).toFixed(0)} ছাড়</span>
                    </td>
                    <td class="p-4 text-center">${statusBadge}</td>
                    <td class="p-4 text-slate-500 text-[11px] whitespace-nowrap">${this.escape(item.created_at)}</td>
                    <td class="p-4 text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            <a href="${item.wa_url}" target="_blank" class="px-2.5 py-1 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-lg text-[10px] flex items-center gap-1 shadow-xs transition">
                                <i class="fa-brands fa-whatsapp"></i> কুপন পাঠান
                            </a>
                            ${redeemBtn}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    },

    async markRedeemed(leadId) {
        if (!confirm('আপনি কি এই কুপনটি রিডিম সম্পন্ন মার্ক করতে চান?')) return;
        try {
            const res = await fetch('api_push_campaigns.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_lead_redeemed', lead_id: leadId })
            });
            const data = await res.json();
            if (data.success) {
                this.fetchMetrics();
                this.fetchLeads(document.getElementById('searchLeadsInput')?.value || '');
            } else {
                alert(data.message || 'ত্রুটি ঘটেছে');
            }
        } catch (err) {
            alert('সার্ভার যোগাযোগে ব্যর্থতা');
        }
    },

    openBroadcastModal() {
        if (window.PushBroadcastHelper) PushBroadcastHelper.openBroadcastModal();
    },

    closeBroadcastModal() {
        if (window.PushBroadcastHelper) PushBroadcastHelper.closeBroadcastModal();
    },

    submitBroadcast(e) {
        if (window.PushBroadcastHelper) {
            PushBroadcastHelper.submitBroadcast(e, () => {
                this.fetchMetrics();
            });
        }
    },

    openHistoryDrawer() {
        if (window.PushBroadcastHelper) PushBroadcastHelper.openHistoryDrawer(this.escape.bind(this));
    },

    closeHistoryDrawer() {
        if (window.PushBroadcastHelper) PushBroadcastHelper.closeHistoryDrawer();
    },

    onSearch(val) {
        clearTimeout(this.searchTimer);
        this.searchTimer = setTimeout(() => this.fetchLeads(val.trim()), 300);
    },

    refreshAll() {
        this.fetchMetrics();
        this.fetchLeads(document.getElementById('searchLeadsInput')?.value || '');
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => PushCampaignsManager.init());
} else {
    PushCampaignsManager.init();
}
