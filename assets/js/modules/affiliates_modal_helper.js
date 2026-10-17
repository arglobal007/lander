/**
 * Affiliates Hub Modal & Form Operations Helper Module
 * FAANG Modular Architecture - Safe Buffer 60-90 Lines
 */
const AffiliatesModalHelper = {
    getNewPartnerState() {
        return {
            id: 0, name: '', phone: '', channel_name: '',
            referral_code: 'KB' + Math.floor(1000 + Math.random() * 9000),
            commission_type: 'flat', commission_rate: 50, payout_channel: 'bkash',
            payout_account: '', status: 'active'
        };
    },

    getEditPartnerState(p) {
        if (!p) return this.getNewPartnerState();
        return {
            id: p.id, name: p.name, phone: p.phone,
            channel_name: p.channel_name || '', referral_code: p.referral_code,
            commission_type: p.commission_type, commission_rate: parseFloat(p.commission_rate),
            payout_channel: p.payout_channel || 'bkash', payout_account: p.payout_account || '',
            status: p.status
        };
    },

    getPayoutState(p) {
        const unpaid = parseFloat(p?.unpaid_approved_commission || 0);
        return {
            partner_id: p?.id || 0,
            partner_name: p?.name || '',
            amount: unpaid,
            payout_channel: p?.payout_channel || 'bkash',
            trx_id: ''
        };
    },

    copyLink(code) {
        const url = `https://khajurabazar.store/?ref=${encodeURIComponent(code || '')}`;
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(url).then(() => alert(`রেফারেল লিংক কপি হয়েছে!\n${url}`));
        } else {
            prompt('রেফারেল লিংক কপি করুন:', url);
        }
    }
};

window.AffiliatesModalHelper = AffiliatesModalHelper;
