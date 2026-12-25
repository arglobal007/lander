/**
 * affiliates_manager.js - Reactive Frontend Engine for Influencer & Affiliate Command Center
 * Handles partner management, referral link generation, payout processing & commission audits.
 * Strict Line Limit: < 170 lines (Global FAANG Rule 3).
 * @version 3.397.0
 */

var AffiliatesManager = (function () {
    'use strict';
    let allPartners = [], currentFilter = 'all', searchQuery = '';

    async function init() {
        currentFilter = 'all';
        searchQuery = '';
        await Promise.all([loadMetrics(), loadPartners()]);
        const s = document.getElementById('affiliateSearchInput');
        if (s) s.addEventListener('input', e => { searchQuery = e.target.value.toLowerCase().trim(); renderFiltered(); });
    }

    async function loadMetrics() {
        try {
            const res = await fetch('api_affiliates.php?action=get_metrics');
            const data = await res.json();
            if (!data.success || !data.metrics) return;
            const m = data.metrics;
            document.getElementById('kpiActivePartners').textContent = (m.active_partners || 0) + ' জন';
            document.getElementById('kpiReferredOrders').textContent = (m.total_referred_orders || 0) + ' টি';
            document.getElementById('kpiUnpaidCommission').textContent = '৳' + Number(m.approved_unpaid_amount || 0).toLocaleString();
            document.getElementById('kpiTotalPaidOut').textContent = '৳' + Number(m.total_paid_out_amount || 0).toLocaleString();
        } catch (e) { console.error(e); }
    }

    async function loadPartners() {
        const tb = document.getElementById('partnersTableBody');
        if (tb) tb.innerHTML = '<tr><td colspan="7" class="p-8 text-center text-slate-400 text-xs">লোড হচ্ছে...</td></tr>';
        try {
            const res = await fetch('api_affiliates.php?action=get_partners');
            const data = await res.json();
            if (data.success && Array.isArray(data.partners)) { allPartners = data.partners; renderFiltered(); }
        } catch (e) { if (tb) tb.innerHTML = '<tr><td colspan="7" class="p-8 text-center text-rose-500 text-xs">ডাটা লোড ত্রুটি</td></tr>'; }
    }

    function setFilter(status) {
        currentFilter = status;
        document.querySelectorAll('.filter-tab-btn').forEach(btn => {
            btn.className = (btn.getAttribute('data-filter') === status)
                ? 'filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-slate-900 text-white transition'
                : 'filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition';
        });
        renderFiltered();
    }

    function renderFiltered() {
        const tb = document.getElementById('partnersTableBody');
        const mob = document.getElementById('partnersMobileCards');
        if (!tb && !mob) return;
        const list = allPartners.filter(p => {
            const matchF = currentFilter === 'all' || p.status === currentFilter;
            const matchS = !searchQuery || (p.name && p.name.toLowerCase().includes(searchQuery)) ||
                (p.phone && p.phone.includes(searchQuery)) || (p.referral_code && p.referral_code.toLowerCase().includes(searchQuery));
            return matchF && matchS;
        });

        if (list.length === 0) {
            if (tb) tb.innerHTML = '<tr><td colspan="7" class="p-8 text-center text-slate-400 text-xs">কোনো পার্টনার পাওয়া যায়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-6 text-center text-slate-400 text-xs">কোনো পার্টনার পাওয়া যায়নি।</div>';
            return;
        }

        if (mob) {
            mob.innerHTML = list.map(p => {
                const clean = String(p.phone || '').replace(/\D/g, ''), wa = clean.startsWith('88') ? clean : (clean.startsWith('0') ? '88' + clean : '880' + clean);
                const shopName = p.store_name || 'আমাদের শপ', waMsg = encodeURIComponent(`প্রিয় ${p.name}, ${shopName} থেকে আপনার রেফারেল কোড ${p.referral_code} এর কমিশন আপডেট!`);
                const paused = p.status === 'paused', rateStr = p.commission_type === 'percentage' ? `${p.commission_rate}%` : `৳${p.commission_rate}`;
                const pJson = JSON.stringify(p).replace(/"/g, '&quot;');
                return `<div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><div class="font-bold text-slate-900 truncate">${esc(p.name)}</div><div class="text-[11px] text-slate-500 font-mono">${esc(p.phone)} • ${esc(p.referral_code)}</div></div>
                        <button onclick="AffiliatesManager.toggleStatus(${p.id})" class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 ${paused ? 'bg-slate-100 text-slate-600 border' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">${paused ? 'পজড' : 'সক্রিয়'}</button>
                    </div>
                    <div class="grid grid-cols-3 gap-2 py-2 px-2.5 bg-slate-50 rounded-lg border border-slate-100 text-center">
                        <div><span class="text-[10px] text-slate-400 block">রেট</span><strong class="text-slate-800">${rateStr}</strong></div>
                        <div><span class="text-[10px] text-slate-400 block">সেলস</span><strong class="text-slate-800">${p.total_orders || 0} টি</strong></div>
                        <div><span class="text-[10px] text-amber-600 block">বাকি</span><strong class="text-amber-700 font-mono">৳${Number(p.unpaid_approved_commission || 0).toLocaleString()}</strong></div>
                    </div>
                    <div class="flex items-center justify-between gap-1.5 pt-1">
                        <button onclick="AffiliatesManager.openPayoutModal(${pJson})" class="flex-1 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">পে</button>
                        <button onclick="AffiliatesManager.viewCommissions(${p.id}, '${esc(p.name)}')" class="flex-1 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold text-[11px]">হিস্ট্রি</button>
                        <a href="https://wa.me/${wa}?text=${waMsg}" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-[11px]"><i class="fa-brands fa-whatsapp"></i></a>
                        <button onclick="AffiliatesManager.openEditModal(${pJson})" class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-600 font-bold text-[11px]"><i class="fa-solid fa-pen-to-square"></i></button>
                    </div>
                </div>`;
            }).join('');
        }
        if (!tb) return;

        tb.innerHTML = list.map(p => {
            const clean = String(p.phone || '').replace(/\D/g, ''), wa = clean.startsWith('88') ? clean : (clean.startsWith('0') ? '88' + clean : '880' + clean);
            const shopName = p.store_name || 'আমাদের শপ', waMsg = encodeURIComponent(`প্রিয় ${p.name}, ${shopName} থেকে আপনার রেফারেল কোড ${p.referral_code} এর কমিশন আপডেট!`);
            const paused = p.status === 'paused', rateStr = p.commission_type === 'percentage' ? `${p.commission_rate}%` : `৳${p.commission_rate}`;

            return `<tr class="hover:bg-slate-50 transition border-b border-slate-100 text-xs">
                <td class="p-3.5"><div class="flex items-center gap-2"><div class="w-8 h-8 rounded-full bg-purple-100 text-purple-700 font-black flex items-center justify-center text-xs">${(p.name || 'P').charAt(0).toUpperCase()}</div><div><div class="font-bold text-slate-900">${esc(p.name)} ${p.channel_name ? `<span class="text-[10px] text-slate-400 font-normal">(${esc(p.channel_name)})</span>` : ''}</div><div class="text-[11px] text-slate-500 font-mono">${esc(p.phone)}</div></div></div></td>
                <td class="p-3.5"><div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-purple-50 text-purple-800 border border-purple-200 font-mono font-black"><span>${esc(p.referral_code)}</span><button onclick="AffiliatesManager.copyLink('${esc(p.referral_code)}', '${esc(p.referral_url || '')}')" class="hover:text-purple-950 ml-1" title="কপি"><i class="fa-solid fa-copy"></i></button></div></td>
                <td class="p-3.5 font-bold text-slate-700">${rateStr} <span class="text-[10px] text-slate-400 block font-normal">${p.commission_type === 'percentage' ? 'পারসেন্টেজ' : 'প্রতি অর্ডার'}</span></td>
                <td class="p-3.5 text-center font-bold text-slate-900">${p.total_orders || 0} টি <span class="text-[10px] text-emerald-600 block">${p.total_delivered_orders || 0} ডেলিভার্ড</span></td>
                <td class="p-3.5 text-right font-mono"><div class="font-bold text-emerald-600">৳${Number(p.total_commission_earned || 0).toLocaleString()}</div><div class="text-[10px] text-amber-600 font-bold">বাকি: ৳${Number(p.unpaid_approved_commission || 0).toLocaleString()}</div></td>
                <td class="p-3.5 text-center"><button onclick="AffiliatesManager.toggleStatus(${p.id})" class="px-2 py-0.5 rounded-full text-[10px] font-bold ${paused ? 'bg-slate-100 text-slate-600 border' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">${paused ? 'পজড' : 'সক্রিয়'}</button></td>
                <td class="p-3.5 text-right"><div class="flex items-center justify-end gap-1.5"><button onclick="AffiliatesManager.openPayoutModal(${JSON.stringify(p).replace(/"/g, '&quot;')})" class="px-2.5 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-xs" title="পেআউট"><i class="fa-solid fa-money-bill-transfer"></i> পে</button><button onclick="AffiliatesManager.viewCommissions(${p.id}, '${esc(p.name)}')" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700" title="হিস্ট্রি"><i class="fa-solid fa-receipt"></i></button><a href="https://wa.me/${wa}?text=${waMsg}" target="_blank" class="p-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-600" title="WhatsApp"><i class="fa-brands fa-whatsapp text-sm"></i></a><button onclick="AffiliatesManager.openEditModal(${JSON.stringify(p).replace(/"/g, '&quot;')})" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500" title="এডিট"><i class="fa-solid fa-pen-to-square"></i></button></div></td>
            </tr>`;
        }).join('');
    }

    function openAddModal() {
        document.getElementById('partnerModalTitle').textContent = 'নতুন পার্টনার যুক্ত করুন';
        document.getElementById('partnerId').value = '';
        document.getElementById('partnerForm').reset();
        document.getElementById('modalPartner').classList.remove('hidden');
    }

    function openEditModal(p) {
        document.getElementById('partnerModalTitle').textContent = 'পার্টনার তথ্য আপডেট';
        document.getElementById('partnerId').value = p.id;
        document.getElementById('partnerName').value = p.name || '';
        document.getElementById('partnerPhone').value = p.phone || '';
        document.getElementById('partnerChannel').value = p.channel_name || '';
        document.getElementById('partnerRefCode').value = p.referral_code || '';
        document.getElementById('partnerCommType').value = p.commission_type || 'flat';
        document.getElementById('partnerCommRate').value = p.commission_rate || 50;
        document.getElementById('partnerPayChannel').value = p.payout_channel || 'bkash';
        document.getElementById('partnerPayAccount').value = p.payout_account || '';
        document.getElementById('modalPartner').classList.remove('hidden');
    }

    async function handleSavePartner(e) {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(e.target).entries());
        payload.action = 'save_partner';
        try {
            const res = await fetch('api_affiliates.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
            const data = await res.json();
            if (data.success) {
                toast('পার্টনার তথ্য সংরক্ষিত!', 'success');
                document.getElementById('modalPartner').classList.add('hidden');
                await Promise.all([loadMetrics(), loadPartners()]);
            } else toast(data.message || 'ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার ত্রুটি।', 'error'); }
    }

    async function toggleStatus(id) {
        try {
            const res = await fetch('api_affiliates.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'toggle_status', id }) });
            const data = await res.json();
            if (data.success) { toast(data.message, 'success'); await Promise.all([loadMetrics(), loadPartners()]); }
        } catch { toast('স্ট্যাটাস পরিবর্তন ব্যর্থ।', 'error'); }
    }

    function openPayoutModal(p) {
        document.getElementById('payoutPartnerId').value = p.id;
        document.getElementById('payoutPartnerName').textContent = p.name;
        document.getElementById('payoutUnpaidDisplay').textContent = '৳' + Number(p.unpaid_approved_commission || 0).toLocaleString();
        document.getElementById('payoutAmount').value = p.unpaid_approved_commission || 0;
        document.getElementById('payoutChannel').value = p.payout_channel || 'bkash';
        document.getElementById('payoutAccount').textContent = p.payout_account ? `(${p.payout_account})` : '';
        document.getElementById('payoutTrxId').value = '';
        document.getElementById('modalPayout').classList.remove('hidden');
    }

    async function handlePayoutSubmit(e) {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(e.target).entries());
        payload.action = 'record_payout';
        try {
            const res = await fetch('api_affiliates.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
            const data = await res.json();
            if (data.success) {
                toast(data.message, 'success');
                document.getElementById('modalPayout').classList.add('hidden');
                await Promise.all([loadMetrics(), loadPartners()]);
            } else toast(data.message || 'ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    async function viewCommissions(partnerId, name) {
        document.getElementById('ledgerDrawerTitle').textContent = `${name} - অর্ডার লেজার`;
        const body = document.getElementById('ledgerDrawerBody');
        body.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-slate-400 text-xs">লোড হচ্ছে...</td></tr>';
        document.getElementById('drawerLedger').classList.remove('hidden');
        try {
            const res = await fetch(`api_affiliates.php?action=get_commissions&partner_id=${partnerId}`);
            const data = await res.json();
            if (data.success && Array.isArray(data.commissions) && data.commissions.length > 0) {
                body.innerHTML = data.commissions.map(c => `
                    <tr class="hover:bg-slate-50 border-b border-slate-100 text-xs">
                        <td class="p-3 font-mono font-bold text-slate-800">#${esc(c.order_number)}</td>
                        <td class="p-3"><div class="font-bold text-slate-800">${esc(c.customer_name || 'গ্রাহক')}</div><div class="text-[10px] text-slate-400">${esc(c.customer_phone || '')}</div></td>
                        <td class="p-3 text-right font-mono">৳${Number(c.order_total).toLocaleString()}</td>
                        <td class="p-3 text-right font-mono font-bold text-emerald-600">৳${Number(c.commission_amount).toLocaleString()}</td>
                        <td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge(c.status)}">${esc(c.status)}</span></td>
                    </tr>`).join('');
            } else body.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-slate-400 text-xs">কোনো অর্ডার নেই।</td></tr>';
        } catch { body.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-rose-500 text-xs">লোড ত্রুটি।</td></tr>'; }
    }

    function badge(s) {
        return ({ approved: 'bg-emerald-50 text-emerald-700 border border-emerald-200', paid: 'bg-purple-50 text-purple-700 border border-purple-200', pending: 'bg-amber-50 text-amber-700 border border-amber-200', void: 'bg-rose-50 text-rose-700 border border-rose-200' })[s] || 'bg-slate-100 text-slate-600';
    }

    function copyLink(code, customUrl = '') {
        const url = customUrl || `${window.location.origin}/?ref=${encodeURIComponent(code)}`;
        navigator.clipboard.writeText(url).then(() => toast(`কপি হয়েছে: ${url}`, 'success')).catch(() => prompt('কপি করুন:', url));
    }

    function toast(msg, type = 'info') {
        const d = document.createElement('div'), bg = type === 'success' ? 'bg-emerald-900 border-emerald-500' : (type === 'error' ? 'bg-rose-900 border-rose-500' : 'bg-slate-900 border-slate-700');
        d.className = `fixed bottom-5 right-5 z-50 text-white px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold transition duration-300 ${bg}`;
        d.textContent = msg; document.body.appendChild(d);
        setTimeout(() => { d.style.opacity = '0'; setTimeout(() => d.remove(), 400); }, 3000);
    }

    function esc(s) { return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m])); }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    return { init, setFilter, openAddModal, openEditModal, handleSavePartner, toggleStatus, openPayoutModal, handlePayoutSubmit, viewCommissions, copyLink };
})();
