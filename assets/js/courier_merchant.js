/**
 * Sector 2: Adaptive Courier Merchant Dashboard Client Engine
 * Live Parity for Pathao Aladdin & Steadfast Official Portals.
 * Strictly < 210 lines (FAANG modular architecture safe buffer).
 */

const MerchantPanel = (() => {
    const fmt = (n) => Number(n || 0).toLocaleString('en-BD');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

    let rawPathaoList = [], activeFilter = 'all';

    async function api(action, payload = {}) {
        const tenantId = window.COURIER_CONFIG?.tenantId || undefined;
        const res = await fetch('api_courier_merchant.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action, tenant_id: tenantId, ...payload })
        });
        return await res.json();
    }

    async function loadDashboards() {
        try {
            const d = await api('get_dashboards');
            if (!d.success) throw new Error(d.message || 'ড্যাশবোর্ড ডেটা লোড ব্যর্থ');
            if (d.steadfast && document.getElementById('sfConsignmentsBody')) renderSteadfast(d.steadfast);
            if (d.pathao && document.getElementById('ptConsignmentsBody')) renderPathao(d.pathao);
        } catch (e) {
            console.error('Merchant load failed', e);
        }
    }

    function renderSteadfast(sf) {
        const s = sf.stats || {};
        [['sfLiveBalanceDisplay', '৳' + Number(sf.live_balance || 0).toFixed(2)], ['sfTotalPaidOutDisplay', '৳' + fmt(sf.total_paid_out || 0)], ['sfLifetimeIncome', '৳' + fmt(s.delivered_cod)], ['sfHoldingCod', '৳' + fmt(s.holding_cod)], ['sfHoldingPercent', (s.holding_percent || 0) + '%'], ['sfSuccessRate', (s.success_rate || 0) + '%'], ['sfTotalRows', s.total_orders || 0]].forEach(([id, val]) => setTxt(id, val));
        renderSimpleTable('sfConsignmentsBody', s.consignments || []);
    }

    function renderPathao(pt) {
        const s = pt.stats || {};
        [['ptStoreNameDisplay', pt.primary_store || 'Shopno Mart'], ['ptStoreIdDisplay', '#' + (pt.primary_store_id || '207457')], ['ptStoreAddressDisplay', pt.store_address ? `${pt.store_address} (Hub #${pt.hub_id || 2})` : 'Dhaka, Uttarkhan'], ['ptLifetimeIncome', '৳' + fmt(s.delivered_cod)], ['ptHoldingCod', '৳' + fmt(s.holding_cod)], ['ptHoldingPercent', (s.holding_percent || 0) + '%'], ['ptSuccessRate', (s.success_rate || 0) + '%'], ['ptDelCount', s.delivered_count || 0], ['ptTransitCount', s.in_transit_count || 0], ['ptPendingCount', s.pending_count || 0], ['ptReturnCount', s.return_count || 0], ['ptTotalRows', (s.total_orders || 0) + ' টি পার্সেল']].forEach(([id, val]) => setTxt(id, val));
        rawPathaoList = s.consignments || [];
        filterPathaoTable();
    }

    function filterPathaoTable() {
        const search = (document.getElementById('ptSearchInput')?.value || '').toLowerCase().trim();
        const filtered = rawPathaoList.filter(r => {
            const matchesSearch = !search ||
                (r.order_number || '').toLowerCase().includes(search) ||
                (r.consignment_id || '').toLowerCase().includes(search) ||
                (r.customer_name || '').toLowerCase().includes(search) ||
                (r.customer_phone || '').includes(search);
            if (!matchesSearch) return false;
            if (activeFilter === 'all') return true;

            const st = (r.courier_status || r.status || '').toLowerCase();
            if (activeFilter === 'delivered') return st === 'delivered';
            if (activeFilter === 'in_transit') return ['courier', 'in_transit', 'shipped'].includes(st);
            if (activeFilter === 'returned') return ['returned', 'return', 'cancelled'].includes(st);
            return true;
        });
        renderPathaoTableRows(filtered);
    }

    function renderPathaoTableRows(list) {
        const tbody = document.getElementById('ptConsignmentsBody');
        if (!tbody) return;
        if (!list.length) { tbody.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-gray-400">কোনো পার্সেল পাওয়া যায়নি।</td></tr>'; return; }

        tbody.innerHTML = list.map(r => {
            const st = (r.courier_status || r.status || 'in_transit').toLowerCase();
            let bColor = 'bg-blue-50 text-blue-700 border-blue-200', label = 'ইন-ট্রানজিট';
            if (st === 'delivered') { bColor = 'bg-emerald-50 text-emerald-700 border-emerald-200'; label = 'ডেলিভার্ড'; }
            else if (['return', 'returned', 'cancelled'].includes(st)) { bColor = 'bg-rose-50 text-rose-700 border-rose-200'; label = 'রিটার্ন'; }
            else if (['pending', 'in_review', 'booked', 'processing'].includes(st)) { bColor = 'bg-amber-50 text-amber-700 border-amber-200'; label = 'বুকড / অপেক্ষমাণ'; }

            const cid = esc(r.consignment_id || '');
            return `<tr class="hover:bg-red-50/20 transition text-xs">
                    <td class="p-2.5"><div class="font-bold text-gray-900">${esc(r.order_number)}</div><div class="text-[11px] text-gray-600 font-medium">${esc(r.customer_name)} <span class="font-mono text-gray-400">(${esc(r.customer_phone)})</span></div><div class="text-[10px] text-gray-400 truncate max-w-xs">${esc(r.shipping_address || '')}</div></td>
                    <td class="p-2.5 font-mono"><div class="font-bold text-gray-900 flex items-center gap-1"><i class="fa-solid fa-barcode text-gray-400"></i> ${cid}</div><div class="text-[10px] text-gray-400">${esc(r.courier_tracking_code || '')}</div></td>
                    <td class="p-2.5 text-right font-mono font-black text-gray-900">৳${fmt(r.total_amount)}</td>
                    <td class="p-2.5 text-center"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold border ${bColor} inline-block">${label}</span></td>
                    <td class="p-2.5 text-center"><button type="button" onclick="MerchantPanel.openTrackModal('${cid}')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 hover:bg-[#EA0029] hover:text-white transition text-gray-700 shadow-2xs"><i class="fa-solid fa-location-dot"></i> ট্র্যাক</button></td>
                </tr>`;
        }).join('');
    }

    function renderSimpleTable(tbodyId, list) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        if (!list.length) { tbody.innerHTML = '<tr><td colspan="4" class="p-4 text-center text-gray-400">কোনো পার্সেল নেই।</td></tr>'; return; }
        tbody.innerHTML = list.map(r => `<tr class="text-xs hover:bg-gray-50"><td class="p-2.5 font-bold">${esc(r.order_number)}<div class="text-[10px] text-gray-500">${esc(r.customer_name)}</div></td><td class="p-2.5 font-mono">${esc(r.consignment_id)}</td><td class="p-2.5 text-right font-mono">৳${fmt(r.total_amount)}</td><td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800">${esc(r.status || 'Delivered')}</span></td></tr>`).join('');
    }

    function setStatusFilter(st) {
        activeFilter = st;
        const btns = { all: document.getElementById('ptFilterAll'), delivered: document.getElementById('ptFilterDelivered'), in_transit: document.getElementById('ptFilterTransit'), returned: document.getElementById('ptFilterReturned') };
        Object.entries(btns).forEach(([k, b]) => {
            if (!b) return;
            b.className = (k === st) ? 'px-2.5 py-1 rounded-lg font-bold bg-[#EA0029] text-white' : 'px-2.5 py-1 rounded-lg font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50';
        });
        filterPathaoTable();
    }

    function setViewMode(mode) {
        const sfCol = document.getElementById('sfPortalColumn');
        const ptCol = document.getElementById('ptPortalColumn');
        if (!sfCol || !ptCol) return;
        if (mode === 'sf') { sfCol.classList.remove('hidden'); ptCol.classList.add('hidden'); }
        else if (mode === 'pt') { ptCol.classList.remove('hidden'); sfCol.classList.add('hidden'); }
        else { sfCol.classList.remove('hidden'); ptCol.classList.remove('hidden'); }
    }

    return {
        init: loadDashboards, filterPathaoTable, setStatusFilter, setViewMode,
        openImportModal: () => MerchantModals.openImportModal(),
        closeImportModal: () => MerchantModals.closeImportModal(),
        submitImport: () => MerchantModals.submitImport(api, loadDashboards),
        openTrackModal: (cid) => MerchantModals.openTrackModal(cid, api),
        closeTrackModal: () => MerchantModals.closeTrackModal(),
        syncAll: () => MerchantModals.syncAll(api, loadDashboards),
        testApiConnection: () => MerchantModals.testApiConnection(api, loadDashboards)
    };
})();

document.addEventListener('DOMContentLoaded', () => MerchantPanel.init());
