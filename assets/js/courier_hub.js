/**
 * Sector 2: Central Courier & Dispatch Hub Client Engine
 * Pinned Steadfast & Pathao Aladdin Architecture (Ported from Misty Rani Shop)
 * Strictly < 250 lines (FAANG modular rule).
 */
const CourierHub = (() => {
    let activeTab = 'dispatch_queue', parcels = [], logs = [], selectedIds = new Set(), debounceTimer = null;
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    async function reload() {
        const provider = document.getElementById('hub-provider-filter')?.value || 'all';
        const branchId = document.getElementById('hub-branch-filter')?.value || '';
        const search = document.getElementById('hub-search-input')?.value || '';
        const tbody = document.getElementById('hub-parcels-tbody');
        if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>ডেটা লোড হচ্ছে...</td></tr>';

        try {
            const res = await fetch('api_courier_hub.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list', tab: activeTab, provider, branch_id: branchId, search })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load');

            parcels = data.parcels || [];
            logs = data.logs || [];
            selectedIds.clear();
            const selAll = document.getElementById('hub-select-all');
            if (selAll) selAll.checked = false;

            renderSummary(data.summary || {});
            renderTable();
            renderLogs();
            updateSelectionSummary();
        } catch (err) {
            if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-rose-600 font-bold">${esc(err.message)}</td></tr>`;
        }
    }

    function debouncedReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(reload, 280);
    }

    function switchTab(tab) {
        activeTab = tab;
        document.querySelectorAll('.hub-tab-btn').forEach((b) => {
            const match = b.getAttribute('data-tab') === tab;
            b.className = match ? 'hub-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition bg-orange-600 text-white shadow-sm' : 'hub-tab-btn px-3.5 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200';
        });

        const panels = ['hub-parcels-panel', 'hub-actions-bar', 'hub-manual-panel', 'hub-tracking-panel', 'hub-tester-panel', 'hub-ledger-panel'];
        panels.forEach((id) => document.getElementById(id)?.classList.add('hidden'));

        if (tab === 'manual_entry') document.getElementById('hub-manual-panel')?.classList.remove('hidden');
        else if (tab === 'tracking') document.getElementById('hub-tracking-panel')?.classList.remove('hidden');
        else if (tab === 'api_tester') document.getElementById('hub-tester-panel')?.classList.remove('hidden');
        else if (tab === 'ledger') document.getElementById('hub-ledger-panel')?.classList.remove('hidden');
        else {
            document.getElementById('hub-parcels-panel')?.classList.remove('hidden');
            document.getElementById('hub-actions-bar')?.classList.remove('hidden');
            reload();
        }
    }

    function filterByProvider(prov) {
        const sel = document.getElementById('hub-provider-filter');
        if (sel) sel.value = prov;
        switchTab('all_parcels');
    }

    function renderSummary(s) {
        const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
        set('kpi-ready-count', fmt(s.ready_count)); set('kpi-ready-cod', fmt(s.ready_cod));
        set('kpi-transit-count', fmt(s.transit_count)); set('kpi-transit-cod', fmt(s.transit_cod));
        set('kpi-delivered-count', fmt(s.delivered_count)); set('kpi-delivered-cod', fmt(s.delivered_cod));
        set('kpi-returned-count', fmt(s.returned_count)); set('kpi-returned-cod', fmt(s.returned_cod));
        set('kpi-net-receivable', fmt(s.net_receivable)); set('kpi-courier-fees', fmt(s.courier_fees));
        set('kpi-sf-count', fmt(s.steadfast_count)); set('kpi-pt-count', fmt(s.pathao_count));
        set('kpi-printed-count', fmt(s.printed_count)); set('ledger-del-cod', fmt(s.delivered_cod));
        set('ledger-fees', fmt(s.courier_fees)); set('ledger-net', fmt(s.net_receivable));
    }

    function renderTable() {
        const tbody = document.getElementById('hub-parcels-tbody');
        if (!tbody) return;
        if (!parcels.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-slate-400 font-medium">এই ট্যাবে কোনো পার্সেল পাওয়া যায়নি।</td></tr>';
            return;
        }

        tbody.innerHTML = parcels.map((p) => {
            const id = Number(p.id);
            const cid = (p.consignment_id || p.courier_tracking_code || '').trim();
            const prov = (p.courier_provider || '').toLowerCase();
            const provBadge = prov === 'steadfast' ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Steadfast</span>' : prov === 'pathao' ? '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">Pathao</span>' : '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500">Unassigned</span>';
            const cidHtml = cid ? `<div class="mt-1 font-mono font-bold text-indigo-700">CID: ${esc(cid)}</div>` : `<div class="mt-1 flex items-center gap-1"><input type="text" id="cid-in-${id}" placeholder="CID..." class="w-24 px-1.5 py-1 border rounded text-[11px] font-mono"><button type="button" onclick="CourierHub.attachCid(${id})" class="px-2 py-1 rounded bg-slate-800 text-white text-[10px] font-bold">সেভ</button></div>`;
            const branchBadge = p.branch_name ? `<span class="inline-block px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200 ml-1">${esc(p.branch_name)}</span>` : '';
            const printed = p.label_printed_at ? '<span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]"><i class="fa-solid fa-check"></i> প্রিন্টেড</span>' : '<span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold text-[10px]">প্রিন্ট বাকি</span>';

            return `<tr class="hover:bg-orange-50/40 transition">
                <td class="p-3 text-center"><input type="checkbox" value="${id}" data-id="${id}" ${selectedIds.has(id)?'checked':''} onchange="CourierHub.toggleRow(${id}, this.checked)" class="w-4 h-4 rounded text-orange-600"></td>
                <td class="p-3"><div class="font-extrabold text-slate-900 flex items-center flex-wrap">#${esc(p.order_number || p.id)}${branchBadge}</div><div class="text-[11px] text-slate-400">${esc(p.order_date || '')}</div></td>
                <td class="p-3"><div class="font-bold text-slate-800">${esc(p.customer_name)}</div><div class="font-mono text-indigo-700 font-semibold">${esc(p.customer_phone)}</div><div class="text-[11px] text-slate-500 max-w-xs truncate">${esc(p.shipping_address)}</div></td>
                <td class="p-3"><div class="font-semibold text-slate-800 max-w-xs">${esc(p.items_summary || 'পণ্য')}</div><div class="text-[10px] text-slate-500 font-bold mt-0.5">মোট পিস: ${Number(p.total_pieces || 1)}</div></td>
                <td class="p-3 font-black text-slate-900 text-sm">৳${fmt(p.total_amount)}</td>
                <td class="p-3">${provBadge}${cidHtml}</td>
                <td class="p-3 space-y-1"><div class="font-bold uppercase text-[11px] text-slate-700">${esc(p.courier_status || p.status)}</div><div>${printed}</div></td>
                <td class="p-3 text-right space-x-1.5 whitespace-nowrap">
                    ${cid ? `<button type="button" onclick="CourierHub.sendDispatchMsg(${id})" class="px-2 py-1.5 rounded-lg bg-[#25D366] hover:bg-[#20bd5a] text-white font-bold text-xs shadow-sm transition active:scale-95" title="কাস্টমারকে WhatsApp ট্র্যাকিং মেসেজ পাঠান"><i class="fa-brands fa-whatsapp text-sm"></i></button>` : ''}
                    <button type="button" onclick="CourierHub.pushSingle(${id}, 'steadfast')" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-sm transition active:scale-95" title="Steadfast কুরিয়ারে বুকিং দিন">Steadfast</button>
                    <button type="button" onclick="CourierHub.pushSingle(${id}, 'pathao')" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-black text-xs shadow-sm transition active:scale-95" title="Pathao কুরিয়ারে বুকিং দিন">Pathao</button>
                    <a href="invoice.php?id=${id}" target="_blank" class="inline-block px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs" title="ইনভয়েস প্রিন্ট"><i class="fa-solid fa-file-invoice"></i></a>
                </td>
            </tr>`;
        }).join('');
    }

    function renderLogs() {
        const tbody = document.getElementById('hub-logs-tbody');
        if (!tbody) return;
        if (!logs.length) return tbody.innerHTML = '<tr><td colspan="7" class="p-4 text-center text-slate-400">কোনো ডিসপ্যাচ লগ নেই।</td></tr>';
        tbody.innerHTML = logs.map((l) => `
            <tr><td class="p-2.5 text-slate-500">${esc(l.created_at)}</td><td class="p-2.5 font-bold">#${esc(l.order_number || l.order_id)}</td><td class="p-2.5">${esc(l.customer_name || '')} <span class="text-slate-400 font-mono">${esc(l.customer_phone || '')}</span></td><td class="p-2.5 uppercase font-bold text-indigo-700">${esc(l.provider)}</td><td class="p-2.5 font-mono font-bold">${esc(l.consignment_id || '-')}</td><td class="p-2.5"><span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">${esc(l.action_type)}: ${esc(l.status_text || '')}</span></td><td class="p-2.5 text-slate-600 font-medium">${esc(l.actor_name)}</td></tr>
        `).join('');
    }

    function toggleRow(id, checked) { checked ? selectedIds.add(Number(id)) : selectedIds.delete(Number(id)); updateSelectionSummary(); }
    function toggleAll(checked) { selectedIds.clear(); if (checked) parcels.forEach((p) => selectedIds.add(Number(p.id))); renderTable(); updateSelectionSummary(); }
    function updateSelectionSummary() {
        const cntEl = document.getElementById('hub-selected-count'), codEl = document.getElementById('hub-selected-cod');
        let totalCod = 0; parcels.forEach((p) => { if (selectedIds.has(Number(p.id))) totalCod += Number(p.total_amount || 0); });
        if (cntEl) cntEl.textContent = selectedIds.size; if (codEl) codEl.textContent = fmt(totalCod);
    }

    async function pushSingle(id, prov) { selectedIds.clear(); selectedIds.add(Number(id)); await pushSelected(prov); }
    async function pushSelected(provider, extra = {}) {
        const ids = Array.from(selectedIds);
        if (!ids.length) return alert('অনুগ্রহ করে অন্তত একটি পার্সেল মার্ক করুন!');
        const banner = document.getElementById('hub-progress-banner'); banner?.classList.remove('hidden');
        try {
            const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'push_bulk', order_ids: ids, provider, extra }) });
            const data = await res.json();
            alert(data.message || 'বুকিং সম্পন্ন');
            window.OrderSyncBus?.broadcast('courier_pushed', { ids, provider });
            await reload();
        } catch (e) { alert('Error: ' + e.message); } finally { banner?.classList.add('hidden'); }
    }

    async function attachCid(orderId) {
        const inp = document.getElementById(`cid-in-${orderId}`); const cid = inp ? inp.value.trim() : '';
        if (!cid) return alert('Consignment ID লিখুন।');
        const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'attach_cid', order_id: orderId, consignment_id: cid, provider: 'steadfast' }) });
        const data = await res.json();
        if (data.success) {
            window.OrderSyncBus?.broadcast('courier_pushed', { orderId, cid });
            reload();
        } else {
            alert(data.message || 'ব্যর্থ হয়েছে');
        }
    }

    async function syncSelectedStatus() {
        const ids = selectedIds.size ? Array.from(selectedIds) : parcels.map((p) => Number(p.id));
        if (!ids.length) return alert('সিঙ্ক করার জন্য কোনো পার্সেল নেই।');
        const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'sync_bulk', order_ids: ids }) });
        const data = await res.json();
        alert(data.message || 'সিঙ্ক সম্পন্ন');
        window.OrderSyncBus?.broadcast('courier_synced', { ids });
        reload();
    }

    function confirmPathaoPush() {
        const cityId = Number(document.getElementById('hub-pathao-city')?.value || 1);
        const zoneId = Number(document.getElementById('hub-pathao-zone')?.value || 1);
        CourierHubHelpers.closePathaoModal();
        pushSelected('pathao', { city_id: cityId, zone_id: zoneId });
    }

    document.addEventListener('DOMContentLoaded', () => {
        reload();
        if (window.OrderSyncBus) {
            window.OrderSyncBus.subscribe(() => debouncedReload());
        }
    });
    return {
        reload, debouncedReload, switchTab, filterByProvider, toggleRow, toggleAll,
        pushSingle, pushSelected, attachCid, syncSelectedStatus,
        printLabels: () => { const list = selectedIds.size ? parcels.filter((p) => selectedIds.has(Number(p.id))) : parcels; CourierHubHelpers.printLabels(list); setTimeout(reload, 1000); },
        shareStickerLink: () => { const list = selectedIds.size ? parcels.filter((p) => selectedIds.has(Number(p.id))) : parcels; CourierHubHelpers.shareStickerLink(list); },
        copyPackingSheet: () => { const list = selectedIds.size ? parcels.filter((p) => selectedIds.has(Number(p.id))) : parcels; CourierHubHelpers.copyPackingSheet(list); },
        runApiTest: (p) => CourierHubHelpers.runApiTest(p),
        trackSingleParcel: (e) => CourierHubHelpers.trackSingleParcel(e),
        submitManualEntry: (e) => CourierHubHelpers.submitManualEntry(e, () => { switchTab('in_transit'); reload(); }),
        openPathaoModal: () => CourierHubHelpers.openPathaoModal(selectedIds, esc),
        closePathaoModal: () => CourierHubHelpers.closePathaoModal(),
        loadPathaoZones: (c) => CourierHubHelpers.loadPathaoZones(c, esc),
        sendDispatchMsg: (id) => {
            const p = parcels.find((item) => Number(item.id) === Number(id));
            if (p) CourierHubHelpers.sendCustomerDispatchWhatsApp(p);
        },
        confirmPathaoPush
    };
})();
window.CourierHub = CourierHub;
