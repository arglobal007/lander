/**
 * Affiliates Hub - Alpine.js Reactive Desk Controller
 * Sector 8: Influencer, Affiliate & Referral Partner Tracking
 * 
 * @version 1.0.0
 * Line Limit: Strictly 200 - 300 lines (FAANG Rule 3)
 */

function affiliatesHubApp() {
    return {
        activeTab: 'partners',
        loading: false,
        metrics: {
            active_partners: 0,
            total_referred_orders: 0,
            approved_unpaid_amount: 0,
            total_paid_out_amount: 0
        },
        partners: [],
        commissions: [],
        search: '',
        commissionFilterPartner: '',
        commissionFilterStatus: '',
        showPartnerModal: false,
        isEditingPartner: false,
        partnerForm: {
            id: 0, name: '', phone: '', channel_name: '', referral_code: '',
            commission_type: 'flat', commission_rate: 50, payout_channel: 'bkash',
            payout_account: '', status: 'active'
        },
        showPayoutModal: false,
        payoutForm: {
            partner_id: 0, partner_name: '', amount: 0, payout_channel: 'bkash', trx_id: ''
        },

        init() {
            this.refreshAll();
        },

        async api(action, payload = null, query = '') {
            const isPost = payload !== null;
            const url = `api_affiliates.php?action=${action}` + (query ? `&${query}` : '');
            const opts = isPost ? {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action, ...payload })
            } : {};
            const res = await fetch(url, opts);
            return await res.json();
        },

        async refreshAll() {
            this.loading = true;
            try {
                await Promise.all([this.loadMetrics(), this.loadPartners(), this.loadCommissions()]);
            } catch (err) {
                console.error('[AffiliatesHub] Init error:', err);
            } finally {
                this.loading = false;
            }
        },

        async loadMetrics() {
            try {
                const data = await this.api('get_metrics');
                if (data.success) this.metrics = data.metrics;
            } catch (e) {
                console.error('[loadMetrics]', e);
            }
        },

        async loadPartners() {
            try {
                const data = await this.api('get_partners', null, 'search=' + encodeURIComponent(this.search));
                if (data.success) this.partners = data.partners || [];
            } catch (e) {
                console.error('[loadPartners]', e);
            }
        },

        async loadCommissions() {
            try {
                let q = 'limit=100';
                if (this.commissionFilterPartner) q += '&partner_id=' + encodeURIComponent(this.commissionFilterPartner);
                if (this.commissionFilterStatus) q += '&status=' + encodeURIComponent(this.commissionFilterStatus);
                const data = await this.api('get_commissions', null, q);
                if (data.success) this.commissions = data.commissions || [];
            } catch (e) {
                console.error('[loadCommissions]', e);
            }
        },

        openNewPartner() {
            this.isEditingPartner = false;
            this.partnerForm = {
                id: 0, name: '', phone: '', channel_name: '',
                referral_code: 'KB' + Math.floor(1000 + Math.random() * 9000),
                commission_type: 'flat', commission_rate: 50, payout_channel: 'bkash',
                payout_account: '', status: 'active'
            };
            this.showPartnerModal = true;
        },

        editPartner(p) {
            this.isEditingPartner = true;
            this.partnerForm = {
                id: p.id, name: p.name, phone: p.phone,
                channel_name: p.channel_name || '', referral_code: p.referral_code,
                commission_type: p.commission_type, commission_rate: parseFloat(p.commission_rate),
                payout_channel: p.payout_channel || 'bkash', payout_account: p.payout_account || '',
                status: p.status
            };
            this.showPartnerModal = true;
        },

        async savePartner() {
            if (!this.partnerForm.name || !this.partnerForm.phone || !this.partnerForm.referral_code) {
                return alert('দয়া করে নাম, ফোন এবং রেফারেল কোড পূরণ করুন।');
            }
            this.loading = true;
            try {
                const data = await this.api('save_partner', this.partnerForm);
                if (data.success) {
                    this.showPartnerModal = false;
                    await this.refreshAll();
                } else {
                    alert(data.message || 'সংরক্ষণ ব্যর্থ হয়েছে।');
                }
            } catch (e) {
                alert('সার্ভার যোগাযোগে সমস্যা হয়েছে।');
            } finally {
                this.loading = false;
            }
        },

        async toggleStatus(p) {
            if (!confirm(`আপনি কি ${p.name}-এর স্ট্যাটাস পরিবর্তন করতে চান?`)) return;
            try {
                const data = await this.api('toggle_status', { id: p.id });
                if (data.success) {
                    p.status = data.new_status;
                    await this.loadMetrics();
                }
            } catch (e) {
                console.error('[toggleStatus]', e);
            }
        },

        copyLink(p) {
            const url = `https://khajurabazar.store/?ref=${encodeURIComponent(p.referral_code)}`;
            if (navigator.clipboard?.writeText) {
                navigator.clipboard.writeText(url).then(() => alert(`রেফারেল লিংক কপি হয়েছে!\n${url}`));
            } else {
                prompt('রেফারেল লিংক কপি করুন:', url);
            }
        },

        openPayoutModal(p) {
            const unpaid = parseFloat(p.unpaid_approved_commission || 0);
            if (unpaid <= 0) return alert('এই পার্টনারের কোনো অনুমোদিত অব্যাবহৃত কমিশন নেই।');
            this.payoutForm = {
                partner_id: p.id, partner_name: p.name, amount: unpaid,
                payout_channel: p.payout_channel || 'bkash', trx_id: ''
            };
            this.showPayoutModal = true;
        },

        async submitPayout() {
            if (!this.payoutForm.trx_id.trim()) return alert('দয়া করে পেমেন্ট ট্রানজেকশন আইডি (TrxID) লিখুন।');
            if (!confirm(`৳${this.payoutForm.amount} পেআউট নিশ্চিত করতে চান?`)) return;

            this.loading = true;
            try {
                const data = await this.api('record_payout', this.payoutForm);
                if (data.success) {
                    this.showPayoutModal = false;
                    await this.refreshAll();
                    alert('পেআউট সফলভাবে রেকর্ড করা হয়েছে!');
                } else {
                    alert(data.message || 'পেআউট সম্পন্ন করতে সমস্যা হয়েছে।');
                }
            } catch (e) {
                alert('নেটওয়ার্ক এরর!');
            } finally {
                this.loading = false;
            }
        }
    };
}

window.affiliatesHubApp = affiliatesHubApp;
window.affiliatesHub = affiliatesHubApp;

if (window.Alpine) {
    window.Alpine.data('affiliatesHub', affiliatesHubApp);
} else {
    document.addEventListener('alpine:init', () => {
        Alpine.data('affiliatesHub', affiliatesHubApp);
    });
}
