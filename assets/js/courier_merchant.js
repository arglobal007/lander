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

    function openImportModal() { document.getElementById('modalImportPathao')?.classList.remove('hidden'); }
    function closeImportModal() { document.getElementById('modalImportPathao')?.classList.add('hidden'); }

    async function submitImport() {
        const input = document.getElementById('importCidInput');
        const cid = (input?.value || '').trim();
        if (!cid) return alert('অনুগ্রহ করে কনসাইনমেন্ট আইডি লিখুন');

        const btn = document.getElementById('btnSubmitImport');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সিঙ্ক হচ্ছে...';
        try {
            const d = await api('import_consignment', { consignment_id: cid });
            if (!d.success) throw new Error(d.message || 'সিঙ্ক ব্যর্থ');
            alert('🎉 ' + d.message);
            closeImportModal();
            if (input) input.value = '';
            await loadDashboards();
        } catch (e) {
            alert('❌ ত্রুটি: ' + e.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-down mr-1"></i> সিঙ্ক ও যোগ করুন';
        }
    }

    async function openTrackModal(cid) {
        const modal = document.getElementById('modalTrackPathao');
        const content = document.getElementById('trackModalContent');
        if (!modal || !content) return;
        modal.classList.remove('hidden');
        content.innerHTML = '<div class="p-6 text-center text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i> লাইভ ট্র্যাকিং লোড হচ্ছে...</div>';
        try {
            const d = await api('track_consignment', { consignment_id: cid });
            const stagesHtml = (d.timeline || []).map(st => `<div class="relative flex items-start gap-3"><span class="absolute -left-6 top-1 w-5 h-5 rounded-full flex items-center justify-center text-[10px] ${st.status === 'completed' ? 'bg-[#EA0029] text-white' : 'bg-gray-200 text-gray-500'}"><i class="fa-solid ${st.status === 'completed' ? 'fa-check' : 'fa-circle'}"></i></span><div><div class="text-xs font-bold text-gray-900">${esc(st.title)}</div><div class="text-[10px] text-gray-400">${esc(st.time)}</div></div></div>`).join('');
            content.innerHTML = `<div class="space-y-4"><div class="p-3 bg-red-50 rounded-xl border border-red-100 flex items-center justify-between text-xs"><div><span class="text-gray-500">কনসাইনমেন্ট ID:</span> <b class="font-mono text-gray-900">${esc(cid)}</b></div><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EA0029] text-white">পাঠাও লাইভ</span></div><div class="relative pl-6 space-y-4 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-gray-200">${stagesHtml}</div></div>`;
        } catch (e) {
            content.innerHTML = '<div class="p-4 text-center text-rose-500 text-xs">ট্র্যাকিং লোড ব্যর্থ: ' + esc(e.message) + '</div>';
        }
    }

    function closeTrackModal() { document.getElementById('modalTrackPathao')?.classList.add('hidden'); }

    async function syncAll() {
        const btn = document.getElementById('btnSyncAll');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সিঙ্ক হচ্ছে...';
        try {
            const d = await api('sync_all_active');
            alert(d.success ? '🎉 ' + d.message : '❌ ' + (d.message || 'সিঙ্ক ব্যর্থ'));
            await loadDashboards();
        } catch (e) {
            alert('❌ সার্ভার ত্রুটি: ' + e.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    }

    async function testApiConnection() {
        const btn = document.getElementById('btnTestApi'), alertBox = document.getElementById('courierHandshakeAlert');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> টেস্ট হচ্ছে...'; }
        if (alertBox) {
            alertBox.className = 'p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-xs flex items-center gap-2';
            alertBox.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> লাইভ কুরিয়ার এপিআই হ্যান্ডশেক যাচাই হচ্ছে...';
            alertBox.classList.remove('hidden');
        }

        try {
            const d = await api('test_connection');
            if (!d.success) throw new Error(d.message || 'টেস্ট ব্যর্থ');
            const testsHtml = Object.entries(d.tests || {}).map(([k, v]) => `<span class="px-2.5 py-1 rounded-lg border text-[11px] font-bold ${v.success ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-rose-100 text-rose-800 border-rose-300'}"><b>${esc(v.provider)}:</b> ${esc(v.message)} (${esc(v.latency || '0ms')})</span>`).join('');
            if (alertBox) {
                alertBox.className = 'p-3.5 bg-white border-2 border-emerald-300 text-gray-800 rounded-2xl text-xs shadow-xs';
                alertBox.innerHTML = `<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 w-full"><div class="flex items-center gap-2 font-bold"><i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i> কুরিয়ার হ্যান্ডশেক ফলাফল:</div><div class="flex flex-wrap items-center gap-2">${testsHtml}</div></div>`;
            }
            await loadDashboards();
        } catch (e) {
            if (alertBox) {
                alertBox.className = 'p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs flex items-center gap-2';
                alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation text-rose-600"></i> এপিআই টেস্ট ত্রুটি: ' + esc(e.message);
            }
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        }
    }

    return {
        init: loadDashboards, filterPathaoTable, setStatusFilter,
        openImportModal, closeImportModal, submitImport,
        openTrackModal, closeTrackModal, syncAll, testApiConnection
    };
})();

document.addEventListener('DOMContentLoaded', () => MerchantPanel.init());
