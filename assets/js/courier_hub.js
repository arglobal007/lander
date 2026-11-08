/**
 * Sector 2: Central Courier & Dispatch Hub Client Engine
 * Zero-Latency Pre-Warmed SSR Hydration + Stale-While-Revalidate In-Memory Cache.
 * Strictly < 250 lines (FAANG modular rule).
 * 
 * @version 3.816.0
 */
const CourierHub = (() => {
    let activeTab = 'dispatch_queue', parcels = [], logs = [], selectedIds = new Set(), debounceTimer = null, statusFilter = 'confirmed', dateFilter = '', cohortFilter = 'fresh_48h', geoZoneFilter = 'all', limitCount = 150;
    const cache = new Map();
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function getCacheKey(tab, status, date, prov, branch, search, cohort, geo, limit) {
        return `${tab}|${status}|${date}|${prov}|${branch}|${search}|${cohort}|${geo}|${limit}`;
    }

    async function reload(force = false) {
        const provider = document.getElementById('hub-provider-filter')?.value || 'all';
        const branchId = document.getElementById('hub-branch-filter')?.value || '';
        const search = document.getElementById('hub-search-input')?.value || '';
        const tbody = document.getElementById('hub-parcels-tbody');
        const key = getCacheKey(activeTab, statusFilter, dateFilter, provider, branchId, search, cohortFilter, geoZoneFilter, limitCount);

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
                body: JSON.stringify({ action: 'list', tab: activeTab, provider, branch_id: branchId, search, status_filter: statusFilter, date_filter: dateFilter, cohort: cohortFilter, geo_zone: geoZoneFilter, limit: limitCount })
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

        const panelMap = { manual_entry: 'hub-manual-panel', tracking: 'hub-tracking-panel', api_tester: 'hub-tester-panel', ledger: 'hub-ledger-panel' };
        ['hub-parcels-panel', 'hub-actions-bar', 'hub-manual-panel', 'hub-tracking-panel', 'hub-tester-panel', 'hub-ledger-panel'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
        if (panelMap[tab]) { document.getElementById(panelMap[tab])?.classList.remove('hidden'); }
        else {
            document.getElementById('hub-parcels-panel')?.classList.remove('hidden');
            document.getElementById('hub-actions-bar')?.classList.remove('hidden');
            document.querySelectorAll('.hub-booking-action').forEach(el => el.classList.toggle('hidden', tab !== 'dispatch_queue'));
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
        const map = { 'ready': s.ready_count, 'fresh': s.fresh_count, 'backlog': s.backlog_count, 'dhaka': s.dhaka_count, 'outside': s.outside_dhaka_count };
        Object.entries(map).forEach(([k, v]) => { const el = document.getElementById(`hub-telemetry-${k}`); if (el && v !== undefined) el.textContent = fmt(v); });
        const elNew = document.getElementById('hub-pill-new-count'); if (elNew && s.new_count !== undefined) elNew.textContent = fmt(s.new_count); const elToday = document.getElementById('hub-pill-today-count'); if (elToday && s.today_count !== undefined) elToday.textContent = fmt(s.today_count);
    }

    function renderTable() {
        const dl = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
        if (window.CourierHubRenderer) CourierHubRenderer.renderTable(dl, selectedIds);
    }
    function renderLogs() { if (window.CourierHubRenderer) CourierHubRenderer.renderLogs(logs); }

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
        statusFilter = s; dateFilter = '';
        document.querySelectorAll('.hub-date-pill').forEach(b => { b.className = 'hub-date-pill px-3 py-1.5 rounded-xl text-xs font-bold transition bg-white text-slate-700 hover:bg-slate-100 border border-slate-200 flex items-center gap-1.5'; });
        document.querySelectorAll('.hub-status-pill').forEach(b => {
            b.className = 'hub-status-pill px-3 py-1.5 rounded-xl text-xs transition flex items-center gap-1.5 ' + ((b.getAttribute('data-status') === s) ? 'font-black bg-emerald-600 text-white shadow-xs' : 'font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200');
        });
        reload();
    }

    function setDateFilter(d) {
        dateFilter = (dateFilter === d ? '' : d);
        if (dateFilter) statusFilter = 'confirmed';
        document.querySelectorAll('.hub-status-pill').forEach(b => {
            b.className = 'hub-status-pill px-3 py-1.5 rounded-xl text-xs transition flex items-center gap-1.5 ' + ((!dateFilter && b.getAttribute('data-status') === statusFilter) ? 'font-black bg-emerald-600 text-white shadow-xs' : 'font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200');
        });
        document.querySelectorAll('.hub-date-pill').forEach(b => {
            b.className = 'hub-date-pill px-3 py-1.5 rounded-xl text-xs transition flex items-center gap-1.5 ' + ((dateFilter === b.getAttribute('data-date')) ? 'font-black bg-orange-600 text-white shadow-xs' : 'font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200');
        });
        reload();
    }

    async function pushSingle(id, prov) { selectedIds.clear(); selectedIds.add(Number(id)); await pushSelected(prov); }
    async function pushSpecificOrders(ids, prov, extra = {}) {
        if (!ids || !ids.length) return alert('বুকিং করার মতো কোনো পার্সেল পাওয়া যায়নি!');
        selectedIds.clear(); ids.forEach(id => selectedIds.add(Number(id))); updateSelectionSummary();
        return await pushSelected(prov, extra);
    }
    async function pushSelected(provider, extra = {}) {
        const ids = Array.from(selectedIds);
        if (!ids.length) return alert('অনুগ্রহ করে অন্তত একটি পার্সেল মার্ক করুন!');
        const banner = document.getElementById('hub-progress-banner'); banner?.classList.remove('hidden');
        try {
            const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'push_bulk', order_ids: ids, provider, extra }) });
            const data = await res.json();
            alert(data.message || 'বুকিং সম্পন্ন'); cache.clear();
            window.OrderSyncBus?.broadcast('courier_pushed', { ids, provider }); await reload(true);
        } catch (e) { alert('Error: ' + e.message); } finally { banner?.classList.add('hidden'); }
    }

    async function attachCid(orderId) {
        const inp = document.getElementById(`cid-in-${orderId}`); const cid = inp ? inp.value.trim() : '';
        if (!cid) return alert('Consignment ID লিখুন।');
        const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'attach_cid', order_id: orderId, consignment_id: cid, provider: 'steadfast' }) });
        const data = await res.json();
        if (data.success) { cache.clear(); window.OrderSyncBus?.broadcast('courier_pushed', { orderId, cid }); reload(true); } else { alert(data.message || 'ব্যর্থ হয়েছে'); }
    }

    async function syncSelectedStatus() {
        const ids = selectedIds.size ? Array.from(selectedIds) : parcels.map((p) => Number(p.id));
        if (!ids.length) return alert('সিঙ্ক করার জন্য কোনো পার্সেল নেই।');
        const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'sync_bulk', order_ids: ids }) });
        const data = await res.json();
        alert(data.message || 'সিঙ্ক সম্পন্ন'); cache.clear();
        window.OrderSyncBus?.broadcast('courier_synced', { ids }); reload(true);
    }

    function confirmPathaoPush() {
        const cityId = Number(document.getElementById('hub-pathao-city')?.value || 1);
        const zoneId = Number(document.getElementById('hub-pathao-zone')?.value || 1);
        CourierHubHelpers.closePathaoModal();
        pushSelected('pathao', { city_id: cityId, zone_id: zoneId });
    }

    async function pushSmartAutoRoute(customIds = null, groupLabel = '') {
        let list = [];
        if (Array.isArray(customIds) && customIds.length > 0) {
            const idSet = new Set(customIds.map(Number));
            list = parcels.filter(p => idSet.has(Number(p.id)));
        } else if (selectedIds.size > 0) {
            list = parcels.filter(p => selectedIds.has(Number(p.id)));
        } else {
            const dl = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
            list = dl.filter(p => !p.consignment_id && (!p.courier_provider || p.courier_provider === ''));
        }

        const unbooked = list.filter(p => !p.consignment_id && (!p.courier_provider || p.courier_provider === ''));
        if (!unbooked.length) return alert('অটো-রাউটের জন্য বুকিং বাকি কোনো প্রস্তুত পার্সেল নেই!');

        const dhakaIds = [], outsideIds = [];
        unbooked.forEach(p => {
            const id = Number(p.id), addr = (p.shipping_address || '').toLowerCase();
            const isDhaka = (p.geo_zone === 'dhaka') || addr.includes('ঢাকা') || addr.includes('dhaka');
            isDhaka ? dhakaIds.push(id) : outsideIds.push(id);
        });

        const lbl = groupLabel ? `"${groupLabel}"-এর ` : '';
        if (!confirm(`⚡ [স্মার্ট অটো-রাউট বুকিং]\n\n${lbl}মোট ${unbooked.length}টি পার্সেল অটো-স্প্লিট বুকিং হবে:\n• ঢাকা সিটি (${dhakaIds.length}টি) ➔ পাঠাও (Pathao)\n• ঢাকার বাইরে (${outsideIds.length}টি) ➔ স্টিডফাস্ট (Steadfast)\n\nএখনই বুকিং শুরু করতে চান?`)) return;

        const banner = document.getElementById('hub-progress-banner'), progressText = document.getElementById('hub-progress-text');
        banner?.classList.remove('hidden');
        let ok = 0, failed = 0;

        const postPush = async (ids, prov, msg) => {
            if (!ids.length) return;
            if (progressText) progressText.innerHTML = msg;
            const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'push_bulk', order_ids: ids, provider: prov }) });
            const d = await res.json();
            ok += (d.ok || 0); failed += (d.failed || 0);
        };

        try {
            await postPush(dhakaIds, 'pathao', `<i class="fa-solid fa-motorcycle mr-1.5"></i> ঢাকা (${dhakaIds.length}টি) Pathao-তে বুকিং হচ্ছে...`);
            await postPush(outsideIds, 'steadfast', `<i class="fa-solid fa-truck-fast mr-1.5"></i> ঢাকার বাইরে (${outsideIds.length}টি) Steadfast-এ বুকিং হচ্ছে...`);
            alert(`🎉 অটো-রাউট সম্পন্ন!\n• সফল: ${ok}টি\n• ব্যর্থ: ${failed}টি`);
            cache.clear(); await reload(true);
        } catch (err) { alert('অটো-রাউটে ত্রুটি: ' + err.message); } finally { banner?.classList.add('hidden'); }
    }

    const getEffectiveList = () => {
        const dl = window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels;
        return selectedIds.size ? dl.filter((p) => selectedIds.has(Number(p.id))) : dl;
    };

    document.addEventListener('DOMContentLoaded', () => {
        const initData = window.__INITIAL_COURIER_DATA__;
        if (initData && Array.isArray(initData.parcels)) {
            parcels = initData.parcels;
            const initKey = getCacheKey('dispatch_queue', 'confirmed', '', 'all', '', '', 'fresh_48h', 'all', 150);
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

        if (window.OrderSyncBus) window.OrderSyncBus.subscribe(() => { cache.clear(); debouncedReload(); });
        window.addEventListener('focus', () => { cache.clear(); reload(true); });
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#hub-print-dropdown')) document.getElementById('hub-print-menu')?.classList.add('hidden');
        });
    });

    return {
        reload: (f) => reload(f), debouncedReload, switchTab, filterByProvider, toggleRow, toggleAll,
        pushSingle, pushSelected, pushSpecificOrders, pushSmartAutoRoute, attachCid, syncSelectedStatus,
        setStatusFilter, setDateFilter, setLimit: (l) => { limitCount = Number(l) || 150; reload(true); },
        setCohortFilter: (c) => { cohortFilter = c; reload(true); },
        setGeoZoneFilter: (g) => { geoZoneFilter = g; reload(true); },
        printLabels: (layout = '15') => {
            CourierHubHelpers.printLabels(getEffectiveList(), layout);
            setTimeout(() => reload(true), 1000);
        },
        exportPackingCsv: () => CourierHubHelpers.exportPackingCsv(getEffectiveList()),
        printPackingDocument: () => CourierHubHelpers.openPackingDocument(getEffectiveList()),
        shareStickerLink: () => CourierHubHelpers.shareStickerLink(getEffectiveList()),
        copyPackingSheet: () => CourierHubHelpers.copyPackingSheet(getEffectiveList()),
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
