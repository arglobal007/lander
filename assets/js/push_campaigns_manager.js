/**
 * push_campaigns_manager.js - Front-controller for Push Campaigns & Spin-Wheel Leads
 * Strict Line Limit: strictly < 220 lines (FAANG Modular Rule 3)
 * @version 1.4.0 (SemVer 2.0.0)
 */

const PushCampaignsManager = {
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
        if (!tbody) return;
        if (!list || list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400">কোনো স্পিন-হুইল লিড পাওয়া যায়নি।</td></tr>';
            return;
        }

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
        document.getElementById('modalBroadcast')?.classList.remove('hidden');
    },

    closeBroadcastModal() {
        document.getElementById('modalBroadcast')?.classList.add('hidden');
    },

    async submitBroadcast(e) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitBroadcast');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> পাঠানো হচ্ছে...';

        const form = e.target;
        const payload = {
            action: 'create_campaign',
            title: form.title.value.trim(),
            body: form.body.value.trim(),
            target_url: form.target_url.value.trim(),
            icon_url: form.icon_url.value.trim()
        };

        try {
            const res = await fetch('api_push_campaigns.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'পুশ নোটিফিকেশন ব্রডকাস্ট সম্পন্ন!');
                this.closeBroadcastModal();
                form.reset();
                this.fetchMetrics();
            } else {
                alert(data.message || 'ব্রডকাস্ট ব্যর্থ');
            }
        } catch (err) {
            alert('সার্ভার যোগাযোগে ব্যর্থতা');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> অবিলম্বে ব্রডকাস্ট করুন';
        }
    },

    async openHistoryDrawer() {
        document.getElementById('drawerCampaigns')?.classList.remove('hidden');
        const tbody = document.getElementById('campaignsDrawerBody');
        tbody.innerHTML = '<tr><td colspan="4" class="p-6 text-center text-slate-400">লোড হচ্ছে...</td></tr>';

        try {
            const res = await fetch('api_push_campaigns.php?action=get_campaigns');
            const data = await res.json();
            const list = data.campaigns || [];
            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="p-6 text-center text-slate-400">কোনো পূর্ববর্তী ব্রডকাস্ট নেই।</td></tr>';
                return;
            }

            tbody.innerHTML = list.map(c => `
                <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                    <td class="p-2.5">
                        <strong class="text-slate-900 block font-bold text-xs">${this.escape(c.title)}</strong>
                        <p class="text-slate-500 text-[11px] truncate max-w-xs">${this.escape(c.body)}</p>
                    </td>
                    <td class="p-2.5 text-center font-bold text-teal-700">${c.sent_count || 0}</td>
                    <td class="p-2.5 text-center font-bold text-slate-700">${c.click_count || 0}</td>
                    <td class="p-2.5 text-right text-slate-400 text-[10px] whitespace-nowrap">${this.escape(c.created_at)}</td>
                </tr>
            `).join('');
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="4" class="p-6 text-center text-rose-500">লোড ব্যর্থ।</td></tr>';
        }
    },

    closeHistoryDrawer() {
        document.getElementById('drawerCampaigns')?.classList.add('hidden');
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

document.addEventListener('DOMContentLoaded', () => PushCampaignsManager.init());
