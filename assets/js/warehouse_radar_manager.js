/**
 * warehouse_radar_manager.js - Reactive Frontend Engine for Multi-Warehouse Stock Radar
 * Manages predictive runway alerts, inter-warehouse transfers, and supplier WhatsApp PO dispatch.
 * 
 * Strict Line Limit: < 200 lines (Global FAANG Rule 3)
 * @version 3.391.0
 */

const WarehouseRadarManager = (function () {
    'use strict';
    let allItems = [], allWarehouses = [], currentTier = 'all', searchQuery = '';
    const $ = id => document.getElementById(id);
    const esc = s => String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));

    async function init() {
        await Promise.all([loadMetrics(), loadWarehouses(), loadRadar()]);
        $('radarSearchInput')?.addEventListener('input', e => { searchQuery = e.target.value.toLowerCase().trim(); renderFiltered(); });
    }

    async function loadMetrics() {
        try {
            const res = await fetch('api_warehouse_radar.php?action=get_metrics');
            const data = await res.json();
            if (!data.success || !data.metrics) return;
            const m = data.metrics;
            $('kpiTotalWarehouses').textContent = (m.total_warehouses || 0) + ' টি হাব';
            $('kpiCriticalSkus').textContent = (m.critical_skus || 0) + ' টি SKU';
            $('kpiInTransitCount').textContent = (m.in_transit_count || 0) + ' টি চালান';
            $('kpiStockValuation').textContent = '৳' + Number(m.stock_valuation || 0).toLocaleString();
        } catch (e) { console.error(e); }
    }

    async function loadWarehouses() {
        try {
            const res = await fetch('api_warehouse_radar.php?action=get_warehouses');
            const data = await res.json();
            if (data.success && Array.isArray(data.warehouses)) {
                allWarehouses = data.warehouses;
                populateWhDropdowns();
            }
        } catch (e) { console.error(e); }
    }

    function populateWhDropdowns() {
        const fromSel = $('transferFromWh'), toSel = $('transferToWh');
        if (!fromSel || !toSel) return;
        const opts = allWarehouses.map(w => `<option value="${w.id}">${esc(w.name)} (${esc(w.code)})</option>`).join('');
        fromSel.innerHTML = opts; toSel.innerHTML = opts;
        if (allWarehouses.length > 1) toSel.selectedIndex = 1;
    }

    async function loadRadar() {
        const tb = $('radarTableBody');
        if (tb) tb.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400 text-xs">স্টক রাডার স্ক্যান হচ্ছে...</td></tr>';
        try {
            const res = await fetch('api_warehouse_radar.php?action=get_radar');
            const data = await res.json();
            if (data.success && Array.isArray(data.items)) { allItems = data.items; renderFiltered(); }
        } catch { if (tb) tb.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-rose-500 text-xs">ডাটা লোড ত্রুটি</td></tr>'; }
    }

    function setTier(tier) {
        currentTier = tier;
        document.querySelectorAll('.filter-tab-btn').forEach(btn => {
            btn.className = (btn.getAttribute('data-tier') === tier)
                ? 'filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-slate-900 text-white transition'
                : 'filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition';
        });
        renderFiltered();
    }

    function renderFiltered() {
        const tb = $('radarTableBody');
        if (!tb) return;
        const list = allItems.filter(p => {
            const matchT = currentTier === 'all' || p.tier === currentTier;
            const matchS = !searchQuery || (p.name && p.name.toLowerCase().includes(searchQuery)) || (p.sku && p.sku.toLowerCase().includes(searchQuery));
            return matchT && matchS;
        });

        if (!list.length) { tb.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400 text-xs">কোনো পণ্য পাওয়া যায়নি।</td></tr>'; return; }

        tb.innerHTML = list.map(p => {
            const waPoUrl = 'https://wa.me/?text=' + encodeURIComponent(p.supplier_pitch);
            const whBadges = (p.wh_allocations || []).map(w => `<span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border text-[10px] font-mono mr-1 mb-1">${esc(w.code)}: <strong>${w.stock_qty || 0}</strong></span>`).join('');
            return `<tr class="hover:bg-slate-50 transition border-b border-slate-100 text-xs">
                <td class="p-3.5"><div class="font-bold text-slate-900 flex items-center gap-1.5"><span>${esc(p.name)}</span></div><div class="text-[11px] text-slate-400 font-mono">SKU: ${esc(p.sku || '—')}</div></td>
                <td class="p-3.5">${whBadges || '<span class="text-slate-400 text-[10px]">অ্যালোকেট করা হয়নি</span>'}</td>
                <td class="p-3.5 text-center font-bold text-slate-800"><span class="text-sm font-black">${p.stock_qty}</span> পিস<span class="text-[10px] text-slate-400 block">${p.daily_velocity} পিস/দিন</span></td>
                <td class="p-3.5 text-center"><span class="px-2.5 py-1 rounded-full text-[11px] border ${p.tier_badge}">${esc(p.tier_text)}</span></td>
                <td class="p-3.5 text-right font-mono text-xs"><div class="font-bold text-slate-800">৳${Number(p.buying_price || 0).toLocaleString()}</div><div class="text-[10px] text-slate-400">বিক্রয়: ৳${Number(p.price || 0).toLocaleString()}</div></td>
                <td class="p-3.5 text-right"><div class="flex items-center justify-end gap-1.5"><a href="${waPoUrl}" target="_blank" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition shadow-xs flex items-center gap-1" title="সাপ্লায়ারকে রিঅর্ডার পাঠান"><i class="fa-brands fa-whatsapp"></i> <span>রিঅর্ডার</span></a><button onclick="WarehouseRadarManager.openTransferModal(${p.id}, '${esc(p.name)}', ${p.stock_qty})" class="p-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 transition" title="স্টক ট্রান্সফার"><i class="fa-solid fa-arrow-right-arrow-left"></i></button></div></td>
            </tr>`;
        }).join('');
    }

    function openWarehouseModal() { $('whForm')?.reset(); $('modalWarehouse')?.classList.remove('hidden'); }

    async function handleSaveWarehouse(e) {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(e.target).entries());
        payload.action = 'save_warehouse';
        try {
            const res = await fetch('api_warehouse_radar.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
            const data = await res.json();
            if (data.success) {
                toast(data.message, 'success');
                $('modalWarehouse')?.classList.add('hidden');
                await Promise.all([loadMetrics(), loadWarehouses(), loadRadar()]);
            } else toast(data.message || 'ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    function openTransferModal(pid, name, maxStock) {
        $('transferProdId').value = pid; $('transferProdName').textContent = name;
        $('transferMaxStock').textContent = maxStock + ' পিস'; $('transferQty').value = Math.min(10, Math.max(1, maxStock));
        $('modalTransfer')?.classList.remove('hidden');
    }

    async function handleTransferSubmit(e) {
        e.preventDefault();
        const payload = Object.fromEntries(new FormData(e.target).entries());
        payload.action = 'create_transfer';
        try {
            const res = await fetch('api_warehouse_radar.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
            const data = await res.json();
            if (data.success) {
                toast(data.message, 'success');
                $('modalTransfer')?.classList.add('hidden');
                await Promise.all([loadMetrics(), loadRadar()]);
            } else toast(data.message || 'ট্রান্সফার ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    async function openTransfersDrawer() {
        const body = $('transfersDrawerBody');
        body.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-slate-400 text-xs">লোড হচ্ছে...</td></tr>';
        $('drawerTransfers')?.classList.remove('hidden');
        try {
            const res = await fetch('api_warehouse_radar.php?action=get_transfers');
            const data = await res.json();
            if (data.success && Array.isArray(data.transfers) && data.transfers.length > 0) {
                body.innerHTML = data.transfers.map(t => `<tr class="hover:bg-slate-50 border-b border-slate-100 text-xs">
                    <td class="p-3 font-mono font-bold text-slate-800">${esc(t.transfer_no)}</td>
                    <td class="p-3"><div class="font-bold text-slate-800">${esc(t.product_name)}</div><div class="text-[10px] text-slate-400 font-mono">${esc(t.from_wh_name)} ➔ ${esc(t.to_wh_name)}</div></td>
                    <td class="p-3 text-center font-bold text-indigo-700">${t.quantity} পিস</td>
                    <td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${t.status === 'completed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200'}">${t.status === 'completed' ? 'সম্পন্ন' : 'ট্রানজিটে'}</span></td>
                    <td class="p-3 text-right">${t.status === 'in_transit' ? `<button onclick="WarehouseRadarManager.completeTransfer(${t.id})" class="px-2 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold shadow-xs">রিসিভ করুন</button>` : `<span class="text-slate-400 text-[10px]">গৃহীত</span>`}</td>
                </tr>`).join('');
            } else body.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-slate-400 text-xs">কোনো ট্রান্সফার পাওয়া যায়নি।</td></tr>';
        } catch { body.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-rose-500 text-xs">লোড ত্রুটি</td></tr>'; }
    }

    async function completeTransfer(id) {
        try {
            const res = await fetch('api_warehouse_radar.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'complete_transfer', transfer_id: id }) });
            const data = await res.json();
            if (data.success) {
                toast(data.message, 'success');
                await Promise.all([loadMetrics(), loadRadar(), openTransfersDrawer()]);
            } else toast(data.message || 'ব্যর্থ হয়েছে।', 'error');
        } catch { toast('সার্ভার যোগাযোগে ত্রুটি।', 'error'); }
    }

    function toast(msg, type = 'info') {
        const d = document.createElement('div'), bg = type === 'success' ? 'bg-emerald-900 border-emerald-500' : (type === 'error' ? 'bg-rose-900 border-rose-500' : 'bg-slate-900 border-slate-700');
        d.className = `fixed bottom-5 right-5 z-50 text-white px-4 py-3 rounded-2xl shadow-2xl border text-xs font-bold transition duration-300 ${bg}`;
        d.textContent = msg; document.body.appendChild(d);
        setTimeout(() => { d.style.opacity = '0'; setTimeout(() => d.remove(), 400); }, 3000);
    }

    document.addEventListener('DOMContentLoaded', init);
    return { init, setTier, openWarehouseModal, handleSaveWarehouse, openTransferModal, handleTransferSubmit, openTransfersDrawer, completeTransfer };
})();
