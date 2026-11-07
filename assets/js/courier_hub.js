/**
 * Sector 2: Central Courier & Dispatch Hub Client Engine
 * Zero-Latency Pre-Warmed SSR Hydration + Stale-While-Revalidate In-Memory Cache.
 * Strictly < 250 lines (FAANG modular rule).
 * 
 * @version 3.816.0
 */
const CourierHub = (() => {
    let activeTab = 'dispatch_queue', parcels = [], logs = [], selectedIds = new Set(), debounceTimer = null, statusFilter = 'confirmed', dateFilter = '';
    const cache = new Map();
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function getCacheKey(tab, status, date, prov, branch, search) {
        return `${tab}|${status}|${date}|${prov}|${branch}|${search}`;
    }

    async function reload(force = false) {
        const provider = document.getElementById('hub-provider-filter')?.value || 'all';
        const branchId = document.getElementById('hub-branch-filter')?.value || '';
        const search = document.getElementById('hub-search-input')?.value || '';
        const tbody = document.getElementById('hub-parcels-tbody');
        const key = getCacheKey(activeTab, statusFilter, dateFilter, provider, branchId, search);

        // 1. Instant Cache Hit (0ms zero-wait hydration)
        if (!force && cache.has(key)) {
            const hit = cache.get(key);
            parcels = hit.parcels || [];
            logs = hit.logs || [];
            selectedIds.clear();
            const selAll = document.getElementById('hub-select-all');
            if (selAll) selAll.checked = false;
            renderSummary(hit.summary || {});
            window.CourierHubBreakdown?.render('hub-breakdown-container', parcels, () => {
                renderTable();
                updateSelectionSummary();
            });
            renderTable();
            renderLogs();
            updateSelectionSummary();
            return;
        }

        // 2. Non-destructive loading state: keep current rows visible if available
        if (tbody && (!tbody.children.length || tbody.innerHTML.includes('লোড হচ্ছে...'))) {
            tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>ডেটা লোড হচ্ছে...</td></tr>';
        }

        try {
            const res = await fetch('api_courier_hub.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list', tab: activeTab, provider, branch_id: branchId, search, status_filter: statusFilter, date_filter: dateFilter })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load');

            parcels = data.parcels || [];
            logs = data.logs || [];
            selectedIds.clear();
            const selAll = document.getElementById('hub-select-all');
            if (selAll) selAll.checked = false;

            cache.set(key, { parcels, logs, summary: data.summary || {} });
            renderSummary(data.summary || {});
            window.CourierHubBreakdown?.render('hub-breakdown-container', parcels, () => {
                renderTable();
                updateSelectionSummary();
            });
            renderTable();
            renderLogs();
            updateSelectionSummary();
        } catch (err) {
            if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-rose-600 font-bold">${esc(err.message)}</td></tr>`;
        }
    }

    function debouncedReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => reload(true), 280);
    }

    function switchTab(tab) {
        activeTab = tab;
        document.querySelectorAll('.hub-tab-btn').forEach((b) => {
            const match = b.getAttribute('data-tab') === tab;
            b.className = match ? 'hub-tab-btn px-4 py-2 rounded-xl text-xs font-black transition bg-orange-600 text-white shadow-sm flex items-center gap-1.5' : 'hub-tab-btn px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1.5';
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
        switchTab('dispatch_queue');
    }

    function renderSummary(s) {
        if (window.CourierHubRenderer) CourierHubRenderer.renderSummary(s);
    }

    function renderTable() {
        const displayList = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
        if (window.CourierHubRenderer) CourierHubRenderer.renderTable(displayList, selectedIds);
    }

    function renderLogs() {
        if (window.CourierHubRenderer) CourierHubRenderer.renderLogs(logs);
    }

    function toggleRow(id, checked) { checked ? selectedIds.add(Number(id)) : selectedIds.delete(Number(id)); updateSelectionSummary(); }
    function toggleAll(checked) {
        selectedIds.clear();
        const displayList = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
        if (checked) displayList.forEach((p) => selectedIds.add(Number(p.id)));
        renderTable();
        updateSelectionSummary();
    }
    function updateSelectionSummary() {
        const cntEl = document.getElementById('hub-selected-count'), codEl = document.getElementById('hub-selected-cod');
        let totalCod = 0; parcels.forEach((p) => { if (selectedIds.has(Number(p.id))) totalCod += Number(p.total_amount || 0); });
        if (cntEl) cntEl.textContent = selectedIds.size; if (codEl) codEl.textContent = fmt(totalCod);
    }

    function setStatusFilter(s) {
        statusFilter = s;
        document.querySelectorAll('.hub-status-pill').forEach(b => {
            const match = b.getAttribute('data-status') === s;
            b.className = match
                ? 'hub-status-pill px-3 py-1.5 rounded-xl text-xs font-black transition bg-emerald-600 text-white shadow-xs flex items-center gap-1.5'
                : 'hub-status-pill px-3 py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5';
        });
        reload();
    }

    function setDateFilter(d) {
        dateFilter = (dateFilter === d ? '' : d);
        document.querySelectorAll('.hub-date-pill').forEach(b => {
            const match = (dateFilter === b.getAttribute('data-date'));
            b.className = match
                ? 'hub-date-pill px-3 py-1.5 rounded-xl text-xs font-black transition bg-orange-600 text-white shadow-xs flex items-center gap-1.5'
                : 'hub-date-pill px-3 py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5';
        });
        reload();
    }

    async function pushSingle(id, prov) { selectedIds.clear(); selectedIds.add(Number(id)); await pushSelected(prov); }
    async function pushSpecificOrders(ids, prov, extra = {}) {
        if (!ids || !ids.length) return alert('বুকিং করার মতো কোনো পার্সেল পাওয়া যায়নি!');
        selectedIds.clear();
        ids.forEach(id => selectedIds.add(Number(id)));
        updateSelectionSummary();
        return await pushSelected(prov, extra);
    }
    async function pushSelected(provider, extra = {}) {
        const ids = Array.from(selectedIds);
        if (!ids.length) return alert('অনুগ্রহ করে অন্তত একটি পার্সেল মার্ক করুন!');
        const banner = document.getElementById('hub-progress-banner'); banner?.classList.remove('hidden');
        try {
            const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'push_bulk', order_ids: ids, provider, extra }) });
            const data = await res.json();
            alert(data.message || 'বুকিং সম্পন্ন');
            cache.clear();
            window.OrderSyncBus?.broadcast('courier_pushed', { ids, provider });
            await reload(true);
        } catch (e) { alert('Error: ' + e.message); } finally { banner?.classList.add('hidden'); }
    }

    async function attachCid(orderId) {
        const inp = document.getElementById(`cid-in-${orderId}`); const cid = inp ? inp.value.trim() : '';
        if (!cid) return alert('Consignment ID লিখুন।');
        const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'attach_cid', order_id: orderId, consignment_id: cid, provider: 'steadfast' }) });
        const data = await res.json();
        if (data.success) {
            cache.clear();
            window.OrderSyncBus?.broadcast('courier_pushed', { orderId, cid });
            reload(true);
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
        cache.clear();
        window.OrderSyncBus?.broadcast('courier_synced', { ids });
        reload(true);
    }

    function confirmPathaoPush() {
        const cityId = Number(document.getElementById('hub-pathao-city')?.value || 1);
        const zoneId = Number(document.getElementById('hub-pathao-zone')?.value || 1);
        CourierHubHelpers.closePathaoModal();
        pushSelected('pathao', { city_id: cityId, zone_id: zoneId });
    }

    document.addEventListener('DOMContentLoaded', () => {
        // 0ms Instant SSR Hydration: read initial data if injected by server
        const initData = window.__INITIAL_COURIER_DATA__;
        if (initData && Array.isArray(initData.parcels)) {
            parcels = initData.parcels;
            const initKey = getCacheKey('dispatch_queue', 'confirmed', '', 'all', '', '');
            cache.set(initKey, { parcels, logs: [], summary: initData.summary || {} });
            renderSummary(initData.summary || {});
            window.CourierHubBreakdown?.render('hub-breakdown-container', parcels, () => {
                renderTable();
                updateSelectionSummary();
            });
            updateSelectionSummary();
        } else {
            reload();
        }

        if (window.OrderSyncBus) {
            window.OrderSyncBus.subscribe(() => { cache.clear(); debouncedReload(); });
        }
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#hub-print-dropdown')) {
                document.getElementById('hub-print-menu')?.classList.add('hidden');
            }
        });
    });

    return {
        reload: (f) => reload(f), debouncedReload, switchTab, filterByProvider, toggleRow, toggleAll,
        pushSingle, pushSelected, pushSpecificOrders, attachCid, syncSelectedStatus, setStatusFilter, setDateFilter,
        printLabels: (layout = '15') => {
            const displayList = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
            const list = selectedIds.size ? displayList.filter((p) => selectedIds.has(Number(p.id))) : displayList;
            CourierHubHelpers.printLabels(list, layout);
            setTimeout(() => reload(true), 1000);
        },
        exportPackingCsv: () => {
            const displayList = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
            const list = selectedIds.size ? displayList.filter((p) => selectedIds.has(Number(p.id))) : displayList;
            CourierHubHelpers.exportPackingCsv(list);
        },
        printPackingDocument: () => {
            const displayList = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
            const list = selectedIds.size ? displayList.filter((p) => selectedIds.has(Number(p.id))) : displayList;
            CourierHubHelpers.openPackingDocument(list);
        },
        shareStickerLink: () => {
            const displayList = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
            const list = selectedIds.size ? displayList.filter((p) => selectedIds.has(Number(p.id))) : displayList;
            CourierHubHelpers.shareStickerLink(list);
        },
        copyPackingSheet: () => {
            const displayList = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
            const list = selectedIds.size ? displayList.filter((p) => selectedIds.has(Number(p.id))) : displayList;
            CourierHubHelpers.copyPackingSheet(list);
        },
        runApiTest: (p) => CourierHubHelpers.runApiTest(p),
        trackSingleParcel: (e) => CourierHubHelpers.trackSingleParcel(e),
        submitManualEntry: (e) => CourierHubHelpers.submitManualEntry(e, () => { switchTab('in_transit'); reload(true); }),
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
