/**
 * abandoned_carts_manager.js - Reactive Frontend Engine for Cart Recovery Desk
 * Real-time filter, 1-click WhatsApp messaging, pitch preview, and conversion tracking.
 * 
 * Strict Line Limit: < 240 lines (Global FAANG Rule 3)
 * @version 1.2.0 (SemVer 2.0.0)
 */

const AbandonedCartsManager = (function () {
    'use strict';
    let allCarts = [], currentFilter = 'all', searchQuery = '';

    async function init() {
        await Promise.all([loadMetrics(), loadCarts()]);
        const s = document.getElementById('cartSearchInput');
        if (s) s.addEventListener('input', e => { searchQuery = e.target.value.toLowerCase().trim(); renderFiltered(); });
    }

    async function loadMetrics() {
        try {
            const res = await fetch('api_abandoned_carts.php?action=get_metrics');
            const data = await res.json();
            if (!data.success || !data.metrics) return;
            const m = data.metrics;
            document.getElementById('kpiTotalAbandoned').textContent = (m.total_abandoned || 0) + ' টি';
            document.getElementById('kpiRecoverableVal').textContent = '৳' + Number(m.recoverable_value || 0).toLocaleString();
            document.getElementById('kpiTotalRecovered').textContent = (m.total_recovered || 0) + ' টি';
            document.getElementById('kpiRecoveryRate').textContent = (m.recovery_rate || 0) + '%';
        } catch (e) { console.error('Metrics loading error:', e); }
    }

    async function loadCarts() {
        const tb = document.getElementById('cartsTableBody');
        if (tb) tb.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400 text-xs">কার্ট তালিকা লোড হচ্ছে...</td></tr>';
        try {
            const res = await fetch('api_abandoned_carts.php?action=get_carts');
            const data = await res.json();
            if (data.success && Array.isArray(data.carts)) { allCarts = data.carts; renderFiltered(); }
        } catch { if (tb) tb.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-rose-500 text-xs">ডাটা লোড ব্যর্থ হয়েছে।</td></tr>'; }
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
        const tb = document.getElementById('cartsTableBody');
        if (!tb) return;
        const list = allCarts.filter(c => {
            const matchF = currentFilter === 'all' || c.recovery_status === currentFilter;
            const matchS = !searchQuery || (c.customer_name && c.customer_name.toLowerCase().includes(searchQuery)) ||
                (c.customer_phone && c.customer_phone.includes(searchQuery)) ||
                (c.product_name && c.product_name.toLowerCase().includes(searchQuery));
            return matchF && matchS;
        });

        if (list.length === 0) {
            tb.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400 text-xs">কোনো ড্রপ-অফ কার্ট পাওয়া যায়নি।</td></tr>';
            return;
        }

        tb.innerHTML = list.map(c => {
            const clean = String(c.customer_phone || '').replace(/\D/g, '');
            const rawPhone = clean.startsWith('88') ? clean.slice(2) : clean;
            return `<tr class="hover:bg-slate-50 transition border-b border-slate-100 text-xs">
                <td class="p-3.5">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-700 font-black flex items-center justify-center text-xs">
                            ${(c.customer_name || 'G').charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <div class="font-bold text-slate-900">${esc(c.customer_name || 'গ্রাহক')}</div>
                            <div class="text-[11px] text-slate-500 font-mono">${esc(c.customer_phone)}</div>
                        </div>
                    </div>
                </td>
                <td class="p-3.5">
                    <div class="font-bold text-slate-800 line-clamp-1">${esc(c.product_name || 'পণ্য')}</div>
                    <div class="text-[10px] text-slate-400">${esc(c.customer_address || 'ঠিকানা দেওয়া হয়নি')}</div>
                </td>
                <td class="p-3.5 text-right font-mono font-black text-amber-600 text-sm">৳${Number(c.cart_total || 0).toLocaleString()}</td>
                <td class="p-3.5 text-slate-500 font-mono text-[11px]">${esc(c.time_ago || 'এইমাত্র')}</td>
                <td class="p-3.5 text-center">
                    <select onchange="AbandonedCartsManager.handleStatusChange(${c.id}, this.value)" 
                            class="px-2 py-1 rounded-xl text-[10px] font-bold border focus:outline-none ${statusSelectClass(c.recovery_status)}">
                        <option value="abandoned" ${c.recovery_status === 'abandoned' ? 'selected' : ''}>⏳ ড্রপ-অফ (Abandoned)</option>
                        <option value="contacted" ${c.recovery_status === 'contacted' ? 'selected' : ''}>💬 যোগাযোগকৃত (Contacted)</option>
                        <option value="recovered" ${c.recovery_status === 'recovered' ? 'selected' : ''}>✓ রিকভার্ড (Recovered)</option>
                        <option value="dismissed" ${c.recovery_status === 'dismissed' ? 'selected' : ''}>✕ বাতিল (Dismissed)</option>
                    </select>
                </td>
                <td class="p-3.5 text-right">
                    <div class="flex items-center justify-end gap-1.5">
                        <a href="${c.wa_url}" target="_blank" onclick="AbandonedCartsManager.onWhatsAppClick(${c.id})" 
                           class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1" title="WhatsApp বার্তা পাঠান">
                            <i class="fa-brands fa-whatsapp"></i> <span>রিকভার</span>
                        </a>
                        <button onclick="AbandonedCartsManager.showPitchModal(${JSON.stringify(c).replace(/"/g, '&quot;')})" 
                                class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="মেসেজ প্রিভিউ">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                        <a href="tel:${rawPhone}" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-blue-600 transition" title="কল করুন">
                            <i class="fa-solid fa-phone"></i>
                        </a>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }

    function statusSelectClass(s) {
        return ({
            abandoned: 'bg-amber-50 text-amber-800 border-amber-200',
            contacted: 'bg-blue-50 text-blue-800 border-blue-200',
            recovered: 'bg-emerald-50 text-emerald-800 border-emerald-200',
            dismissed: 'bg-slate-100 text-slate-600 border-slate-200'
        })[s] || 'bg-slate-50 text-slate-700 border-slate-200';
    }

    async function handleStatusChange(id, newStatus) {
        try {
            const res = await fetch('api_abandoned_carts.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_status', id, status: newStatus })
            });
            const data = await res.json();
            if (data.success) {
                toast(data.message, 'success');
                await Promise.all([loadMetrics(), loadCarts()]);
            } else toast(data.message || 'আপডেট ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    function onWhatsAppClick(id) {
        setTimeout(async () => {
            const cart = allCarts.find(c => c.id === id || c.id === String(id));
            if (cart && cart.recovery_status === 'abandoned') {
                await handleStatusChange(id, 'contacted');
            }
        }, 1200);
    }

    function showPitchModal(c) {
        document.getElementById('pitchModalCustomer').textContent = `${c.customer_name || 'গ্রাহক'} (${c.customer_phone})`;
        document.getElementById('pitchModalText').value = c.pitch_text || '';
        document.getElementById('pitchModalWaBtn').href = c.wa_url || '#';
        document.getElementById('modalPitch').classList.remove('hidden');
    }

    function copyPitchText() {
        const text = document.getElementById('pitchModalText').value;
        navigator.clipboard.writeText(text).then(() => toast('মেসেজ কপি হয়েছে!', 'success')).catch(() => prompt('কপি করুন:', text));
    }

    function toast(msg, type = 'info') {
        const d = document.createElement('div');
        const bg = type === 'success' ? 'bg-emerald-900 border-emerald-500' : (type === 'error' ? 'bg-rose-900 border-rose-500' : 'bg-slate-900 border-slate-700');
        d.className = `fixed bottom-5 right-5 z-50 text-white px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold transition duration-300 ${bg}`;
        d.textContent = msg;
        document.body.appendChild(d);
        setTimeout(() => { d.style.opacity = '0'; setTimeout(() => d.remove(), 400); }, 3000);
    }

    function esc(s) { return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m])); }

    document.addEventListener('DOMContentLoaded', init);
    return { init, setFilter, handleStatusChange, onWhatsAppClick, showPitchModal, copyPitchText };
})();
