/**
 * Sector 2: Central Courier & Dispatch Hub Client Engine
 * Zero-Latency Pre-Warmed SSR Hydration + Stale-While-Revalidate In-Memory Cache.
 * Strictly < 300 lines (FAANG Rule 3 Compliant).
 * @version 3.820.0
 */
var CourierHub = (() => {
    let activeTab = 'dispatch_queue', parcels = (Array.isArray(window.__INITIAL_COURIER_DATA__?.parcels) ? window.__INITIAL_COURIER_DATA__.parcels : []), logs = [], selectedIds = new Set(), debounceTimer = null, statusFilter = 'confirmed', dateFilter = '', startDate = '', endDate = '', rtoRiskFilter = false, cohortFilter = 'all', geoZoneFilter = 'all', limitCount = 2000, unprintedOnly = false, currentPage = 1;
    const pageSize = 50;
    const cache = new Map(), fmt = (n) => Number(n || 0).toLocaleString('en-IN'), esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const getCacheKey = (t, st, d, sD, eD, rto, prov, br, q, coh, geo, lim) => `${t}|${st}|${d}|${sD}|${eD}|${rto}|${prov}|${br}|${q}|${coh}|${geo}|${lim}`;

    function applyDataset(pList, lList, sObj) {
        parcels = pList || []; logs = lList || []; selectedIds.clear();
        const selAll = document.getElementById('hub-select-all'); if (selAll) selAll.checked = false;
        renderSummary(sObj || {});
        window.CourierHubQuickFilters?.sync(parcels);
        window.CourierHubBreakdown?.render('hub-breakdown-container', parcels, () => { renderTable(); updateSelectionSummary(); });
        renderTable(); renderLogs(); updateSelectionSummary();
    }

    async function reload(force = false) {
        const provider = document.getElementById('hub-provider-filter')?.value || 'all', branchId = document.getElementById('hub-branch-filter')?.value || '', search = document.getElementById('hub-search-input')?.value || '', tbody = document.getElementById('hub-parcels-tbody');
        const key = getCacheKey(activeTab, statusFilter, dateFilter, startDate, endDate, rtoRiskFilter, provider, branchId, search, cohortFilter, geoZoneFilter, limitCount);
        if (!force && cache.has(key)) { const hit = cache.get(key); return applyDataset(hit.parcels, hit.logs, hit.summary); }
        if (tbody && (!tbody.children.length || tbody.innerHTML.includes('লোড হচ্ছে...'))) {
            tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>ডেটা লোড হচ্ছে...</td></tr>';
        }

        try {
            const res = await fetch('api_courier_hub.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list', tab: activeTab, provider, branch_id: branchId, search, status_filter: statusFilter, date_filter: dateFilter, start_date: startDate, end_date: endDate, rto_risk: rtoRiskFilter, cohort: cohortFilter, geo_zone: geoZoneFilter, limit: limitCount })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load');

            cache.set(key, { parcels: data.parcels || [], logs: data.logs || [], summary: data.summary || {} });
            applyDataset(data.parcels, data.logs, data.summary);
        } catch (err) {
            if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-rose-600 font-bold">${esc(err.message)}</td></tr>`;
        }
    }

    function debouncedReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => reload(true), 280);
    }

    function switchTab(tab, keepOnHold = false) {
        activeTab = tab; currentPage = 1;
        if (!keepOnHold && statusFilter === 'on_hold') { statusFilter = 'confirmed'; const btn = document.getElementById('hub-on-hold-btn'); if (btn) btn.className = 'px-2.5 py-1 rounded-lg text-xs font-black transition bg-amber-50 text-amber-900 hover:bg-amber-100 border border-amber-300 shadow-2xs flex items-center gap-1'; }
        document.querySelectorAll('.hub-tab-btn').forEach((b) => {
            const match = b.getAttribute('data-tab') === tab;
            b.className = match ? 'hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-black transition bg-orange-600 text-white shadow-sm flex items-center gap-1' : 'hub-tab-btn shrink-0 whitespace-nowrap px-2.5 py-1.5 rounded-xl text-[11.5px] font-bold transition bg-slate-100 text-slate-700 hover:bg-slate-200 flex items-center gap-1';
        });
        const panelMap = { manual_entry: 'hub-manual-panel', tracking: 'hub-tracking-panel', api_tester: 'hub-tester-panel', ledger: 'hub-ledger-panel' };
        ['hub-parcels-panel', 'hub-actions-bar', 'hub-manual-panel', 'hub-tracking-panel', 'hub-tester-panel', 'hub-ledger-panel'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
        const isQueue = !panelMap[tab];
        document.getElementById('hub-queue-controls')?.classList.toggle('hidden', !isQueue);
        document.getElementById('hub-filter-toolbar-wrap')?.classList.toggle('hidden', !isQueue);
        document.getElementById('hub-telemetry-bar')?.classList.toggle('hidden', tab !== 'dispatch_queue');
        document.getElementById('hub-status-pills')?.classList.toggle('hidden', tab !== 'dispatch_queue');
        if (!isQueue) { document.getElementById(panelMap[tab])?.classList.remove('hidden'); if (tab === 'ledger' && !logs.length) reload(); }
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

    function getDisplayList() {
        let dl = window.CourierHubQuickFilters ? window.CourierHubQuickFilters.filter(parcels) : (window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels);
        return unprintedOnly ? dl.filter(p => !p.label_printed_at) : dl;
    }

    function renderSummary(s) {
        if (window.CourierHubRenderer) CourierHubRenderer.renderSummary(s);
        const map = { 'ready': s.ready_count, 'fresh': s.fresh_count, 'backlog': s.backlog_count, 'dhaka': s.dhaka_count, 'outside': s.outside_dhaka_count };
        Object.entries(map).forEach(([k, v]) => { const el = document.getElementById(`hub-telemetry-${k}`); if (el && v !== undefined) el.textContent = fmt(v); });
        [['hub-pill-new-count', s.new_count], ['hub-pill-today-count', s.today_count], ['hub-pill-ready-count', s.ready_count]].forEach(([id, val]) => { const el = document.getElementById(id); if (el && val !== undefined) el.textContent = fmt(val); });
    }
    function renderTable() {
        const dl = getDisplayList(), totalPages = Math.max(1, Math.ceil(dl.length / pageSize));
        if (currentPage > totalPages) currentPage = 1;
        const pageSlice = dl.length > pageSize ? dl.slice((currentPage - 1) * pageSize, currentPage * pageSize) : dl;
        if (window.CourierHubRenderer) { CourierHubRenderer.renderTable(pageSlice, selectedIds); CourierHubRenderer.renderPagination?.(dl.length, currentPage, pageSize); }
    }
    function renderLogs() { if (window.CourierHubRenderer) CourierHubRenderer.renderLogs(logs); }

    function toggleRow(id, checked) { checked ? selectedIds.add(Number(id)) : selectedIds.delete(Number(id)); document.querySelectorAll(`#hub-parcels-panel input[type="checkbox"][data-id="${Number(id)}"]`).forEach(cb => { cb.checked = Boolean(checked); }); updateSelectionSummary(); }
    function toggleAll(checked) {
        const dl = getDisplayList(), ids = dl?.length ? dl.map(p => Number(p.id)) : Array.from(document.querySelectorAll('#hub-parcels-tbody input[type="checkbox"][name="hub_orders[]"]')).map(cb => Number(cb.dataset.id || cb.value));
        ids.forEach(id => { if (id) checked ? selectedIds.add(id) : selectedIds.delete(id); });
        document.querySelectorAll('#hub-parcels-panel input[type="checkbox"][data-id]').forEach(cb => { cb.checked = selectedIds.has(Number(cb.dataset.id || cb.value)); });
        const m = document.getElementById('hub-select-all'); if (m) m.checked = Boolean(checked); updateSelectionSummary();
    }
    function clearSelection() { selectedIds.clear(); document.querySelectorAll('#hub-parcels-panel input[type="checkbox"][data-id]').forEach(cb => cb.checked = false); const m = document.getElementById('hub-select-all'); if (m) m.checked = false; updateSelectionSummary(); }
    function selectZoneVisible(zone) {
        getDisplayList().forEach(p => {
            const a = (p.shipping_address || '').toLowerCase(), d = (p.geo_zone === 'dhaka') || a.includes('ঢাকা') || a.includes('dhaka');
            if ((zone === 'dhaka' && d) || (zone === 'outside_dhaka' && !d) || (zone === 'jashore' && (a.includes('যশোর') || a.includes('jashore')))) selectedIds.add(Number(p.id));
        });
        document.querySelectorAll('#hub-parcels-tbody input[type="checkbox"][name="hub_orders[]"]').forEach(cb => { cb.checked = selectedIds.has(Number(cb.dataset.id || cb.value)); });
        updateSelectionSummary();
    }
    function toggleUnprintedFilter(val) { unprintedOnly = Boolean(val); const m = document.getElementById('hub-select-all'); if (m) m.checked = false; renderTable(); updateSelectionSummary(); }
    function updateSelectionSummary() {
        const cntEl = document.getElementById('hub-selected-count'), codEl = document.getElementById('hub-selected-cod'), bkdEl = document.getElementById('hub-selection-breakdown'), clrBtn = document.getElementById('hub-clear-selection-btn');
        if (!parcels.length && window.__INITIAL_COURIER_DATA__?.parcels?.length) parcels = window.__INITIAL_COURIER_DATA__.parcels;
        let totalCod = 0; const empCounts = {}, zoneCounts = { dhaka: 0, outside: 0 };
        parcels.forEach(p => {
            if (selectedIds.has(Number(p.id))) {
                totalCod += Number(p.total_amount || 0); const emp = (p.assigned_employee_name || 'অন্যান্য').trim();
                empCounts[emp] = (empCounts[emp] || 0) + 1;
                const a = (p.shipping_address || '').toLowerCase(); ((p.geo_zone === 'dhaka') || a.includes('ঢাকা') || a.includes('dhaka')) ? zoneCounts.dhaka++ : zoneCounts.outside++;
            }
        });
        if (cntEl) cntEl.textContent = fmt(selectedIds.size);
        if (codEl) codEl.textContent = fmt(totalCod);
        if (clrBtn) clrBtn.classList.toggle('hidden', selectedIds.size === 0);
        if (bkdEl) {
            if (selectedIds.size > 0) {
                bkdEl.classList.remove('hidden');
                const empPart = Object.entries(empCounts).slice(0, 3).map(([e, c]) => `${e}: ${c}`).join(', ');
                bkdEl.textContent = `[ ${empPart} | ঢাকা: ${zoneCounts.dhaka}, বাইরে: ${zoneCounts.outside} ]`;
            } else { bkdEl.classList.add('hidden'); }
        }
        const masterCb = document.getElementById('hub-select-all'), cbs = document.querySelectorAll('#hub-parcels-tbody input[type="checkbox"][name="hub_orders[]"]');
        if (masterCb && cbs.length > 0) masterCb.checked = (selectedIds.size > 0 && Array.from(cbs).every(cb => cb.checked));
    }

    function updateFilterUI() {
        document.querySelectorAll('.hub-status-pill').forEach(b => {
            const isMatch = (!dateFilter && b.getAttribute('data-status') === statusFilter);
            b.className = 'hub-status-pill px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-xl text-xs transition flex items-center gap-1.5 ' + (isMatch ? 'font-black bg-emerald-600 text-white shadow-xs' : 'font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200');
        });
        document.querySelectorAll('.hub-date-pill').forEach(b => {
            const isMatch = (dateFilter === b.getAttribute('data-date'));
            b.className = 'hub-date-pill px-2.5 py-1 rounded-lg text-xs transition flex items-center gap-1 ' + (isMatch ? 'font-black bg-orange-600 text-white shadow-xs' : 'font-bold bg-white text-slate-700 hover:bg-slate-100 border border-slate-200');
        });
    }

    function setStatusFilter(s) { statusFilter = s; dateFilter = ''; startDate = ''; endDate = ''; document.getElementById('hub-custom-date-bar')?.classList.add('hidden'); updateFilterUI(); reload(); }
    function setDateFilter(d) {
        if (d === 'custom') return toggleCustomDate();
        dateFilter = (dateFilter === d ? '' : d);
        if (dateFilter) { statusFilter = 'confirmed'; startDate = ''; endDate = ''; }
        document.getElementById('hub-custom-date-bar')?.classList.add('hidden'); updateFilterUI(); reload();
    }
    function toggleCustomDate() {
        const bar = document.getElementById('hub-custom-date-bar'); if (!bar) return;
        const willShow = bar.classList.contains('hidden'); bar.classList.toggle('hidden', !willShow); bar.classList.toggle('flex', willShow);
        if (willShow) { document.getElementById('hub-start-date')?.focus(); dateFilter = 'custom'; updateFilterUI(); }
    }
    function applyCustomDate() {
        const s = document.getElementById('hub-start-date')?.value?.trim() || '', e = document.getElementById('hub-end-date')?.value?.trim() || '';
        if (!s && !e) return alert('অনুগ্রহ করে তারিখ নির্বাচন করুন');
        startDate = s || e; endDate = e || s; dateFilter = 'custom'; statusFilter = 'confirmed'; updateFilterUI(); reload();
    }
    function toggleRtoRiskFilter() {
        rtoRiskFilter = !rtoRiskFilter;
        const btn = document.getElementById('hub-rto-risk-btn');
        if (btn) btn.className = rtoRiskFilter ? 'px-2.5 py-1 rounded-lg text-xs font-black transition bg-rose-600 text-white shadow-xs flex items-center gap-1 ring-2 ring-rose-400' : 'px-2.5 py-1 rounded-lg text-xs font-black transition bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 shadow-2xs flex items-center gap-1';
        if (rtoRiskFilter && activeTab !== 'in_transit') return switchTab('in_transit');
        reload();
    }

    async function pushSingle(id, prov) { selectedIds.clear(); selectedIds.add(Number(id)); await pushSelected(prov); }
    async function pushSpecificOrders(ids, prov, extra = {}) {
        if (!ids || !ids.length) return alert('বুকিং করার মতো কোনো পার্সেল পাওয়া যায়নি!');
        selectedIds.clear(); ids.forEach(id => selectedIds.add(Number(id))); updateSelectionSummary();
        return await pushSelected(prov, extra);
    }
    async function pushSelected(provider, extra = {}) {
        let ids = Array.from(selectedIds);
        if (!ids.length) return alert('অনুগ্রহ করে অন্তত একটি পার্সেল মার্ক করুন!');
        const unconf = ids.filter(id => { const p = parcels.find(item => Number(item.id) === Number(id)); return p && !['processing', 'confirmed'].includes((p.status || '').toLowerCase()); });
        if (unconf.length > 0) {
            alert(`⚠️ গোডাউন নিরাপত্তা সতর্কতা: সিলেক্ট করা ${unconf.length}টি অর্ডার এখনো কনফার্ম হয়নি।`);
            ids = ids.filter(id => !unconf.includes(id)); if (!ids.length) return;
        }
        try {
            const data = window.CourierBatchDispatcher 
                ? await window.CourierBatchDispatcher.pushInBatches(ids, provider, extra)
                : await (async () => {
                    const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'push_bulk', order_ids: ids, provider, extra }) });
                    return await res.json();
                })();
            alert(data.message || 'বুকিং সম্পন্ন'); cache.clear(); window.OrderSyncBus?.broadcast('courier_pushed', { ids, provider }); await reload(true);
            if (data.success && data.results?.length) window.CourierInstantManifestModal?.show(data.results, provider);
        } catch (e) { alert('ত্রুটি: ' + e.message); }
    }

    async function attachCid(orderId) {
        const cid = (document.getElementById(`cid-mob-in-${orderId}`)?.value || document.getElementById(`cid-in-${orderId}`)?.value || '').trim();
        if (!cid) return alert('Consignment ID লিখুন।');
        const prov = window.COURIER_HUB_PATHAO_ONLY ? 'pathao' : 'steadfast';
        const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'attach_cid', order_id: orderId, consignment_id: cid, provider: prov }) });
        const data = await res.json();
        if (data.success) { cache.clear(); window.OrderSyncBus?.broadcast('courier_pushed', { orderId, cid }); reload(true); } else { alert(data.message || 'ব্যর্থ হয়েছে'); }
    }
    async function syncSelectedStatus() {
        const ids = selectedIds.size ? Array.from(selectedIds) : parcels.map((p) => Number(p.id));
        if (!ids.length) return alert('সিঙ্ক করার জন্য কোনো পার্সেল নেই।');
        const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'sync_bulk', order_ids: ids }) });
        const data = await res.json();
        alert(data.message || 'সিঙ্ক সম্পন্ন'); cache.clear(); window.OrderSyncBus?.broadcast('courier_synced', { ids }); reload(true);
    }
    function confirmPathaoPush() {
        const storeId = Number(document.getElementById('hub-pathao-store')?.value || document.getElementById('hub-global-pathao-store')?.value || 0);
        CourierHubHelpers.closePathaoModal();
        pushSelected('pathao', { store_id: storeId, city_id: Number(document.getElementById('hub-pathao-city')?.value || 1), zone_id: Number(document.getElementById('hub-pathao-zone')?.value || 1) });
    }

    async function pushSmartAutoRoute(customIds = null, groupLabel = '') {
        let list = Array.isArray(customIds) && customIds.length ? parcels.filter(p => new Set(customIds.map(Number)).has(Number(p.id))) : (selectedIds.size > 0 ? parcels.filter(p => selectedIds.has(Number(p.id))) : (window.CourierHubBreakdown ? window.CourierHubBreakdown.filterParcels(parcels) : parcels));
        const unbooked = list.filter(p => !p.consignment_id || String(p.consignment_id).trim() === '');
        if (!unbooked.length) return alert('অটো-রাউটের জন্য বুকিং বাকি কোনো প্রস্তুত পার্সেল নেই!');
        const dhakaIds = [], outsideIds = [];
        unbooked.forEach(p => {
            const id = Number(p.id), addr = (p.shipping_address || '').toLowerCase();
            ((p.geo_zone === 'dhaka') || addr.includes('ঢাকা') || addr.includes('dhaka')) ? dhakaIds.push(id) : outsideIds.push(id);
        });
        const lbl = groupLabel ? `"${groupLabel}"-এর ` : '';
        if (!confirm(`⚡ [স্মার্ট অটো-রাউট বুকিং]\n\n${lbl}মোট ${unbooked.length}টি পার্সেল অটো-স্প্লিট বুকিং হবে:\n• ঢাকা সিটি (${dhakaIds.length}টি) ➔ পাঠাও (Pathao)\n• ঢাকার বাইরে (${outsideIds.length}টি) ➔ স্টিডফাস্ট (Steadfast)\n\nএখনই বুকিং শুরু করতে চান?`)) return;
        let ok = 0, failed = 0;
        const storeId = Number(document.getElementById('hub-global-pathao-store')?.value || document.getElementById('hub-pathao-store')?.value || 0);
        try {
            if (dhakaIds.length) {
                const extra = storeId > 0 ? { store_id: storeId } : {};
                const r = window.CourierBatchDispatcher ? await window.CourierBatchDispatcher.pushInBatches(dhakaIds, 'pathao', extra) : null;
                if (r) { ok += (r.ok || 0); failed += (r.failed || 0); }
            }
            if (outsideIds.length) {
                const r = window.CourierBatchDispatcher ? await window.CourierBatchDispatcher.pushInBatches(outsideIds, 'steadfast', {}) : null;
                if (r) { ok += (r.ok || 0); failed += (r.failed || 0); }
            }
            alert(`🎉 অটো-রাউট সম্পন্ন!\n• সফল: ${ok}টি\n• ব্যর্থ: ${failed}টি`);
            cache.clear(); await reload(true);
        } catch (err) { alert('অটো-রাউটে ত্রুটি: ' + err.message); }
    }

    const getEffectiveList = () => { const dl = getDisplayList(); return selectedIds.size ? dl.filter((p) => selectedIds.has(Number(p.id))) : dl; };

    function init() {
        const qp = new URLSearchParams(window.location.search), qSearch = (qp.get('search') || '').trim(), qTab = (qp.get('tab') || '').trim();
        if (qSearch) { const sEl = document.getElementById('hub-search-input'); if (sEl) sEl.value = qSearch; }
        const initData = window.__INITIAL_COURIER_DATA__;
        if (!qSearch && (!qTab || qTab === 'dispatch_queue') && initData && Array.isArray(initData.parcels) && initData.parcels.length) {
            parcels = initData.parcels;
            const initKey = getCacheKey('dispatch_queue', 'confirmed', '', '', '', false, 'all', '', '', 'all', 'all', 2000);
            cache.set(initKey, { parcels, logs: [], summary: initData.summary || {} });
            renderSummary(initData.summary || {});
            window.CourierHubQuickFilters?.sync(parcels);
            window.CourierHubBreakdown?.render('hub-breakdown-container', parcels, () => { renderTable(); updateSelectionSummary(); });
            renderTable(); renderLogs(); updateSelectionSummary();
        } else if (qTab && qTab !== 'dispatch_queue') { switchTab(qTab); } else { reload(true); }
        if (window.__courierHubPendingTab) { const pt = window.__courierHubPendingTab; window.__courierHubPendingTab = null; switchTab(pt); }
        if (!window.__courierHubGlobalListenersBound) {
            window.__courierHubGlobalListenersBound = true;
            if (window.OrderSyncBus) window.OrderSyncBus.subscribe(() => { cache.clear(); debouncedReload(); });
            window.addEventListener('focus', () => { cache.clear(); reload(true); });
            setInterval(() => { if (selectedIds.size === 0 && !document.querySelector('.hub-booking-action[disabled]')) { cache.clear(); reload(true); } }, 45000);
            document.addEventListener('click', (e) => { if (!e.target.closest('#hub-print-dropdown')) document.getElementById('hub-print-menu')?.classList.add('hidden'); }); }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    return {
        reload: (f) => reload(f), debouncedReload, switchTab, filterByProvider, toggleRow, toggleAll, clearSelection, selectZoneVisible, toggleUnprintedFilter, renderTable, updateSelectionSummary, getDisplayList, getEffectiveList, pushSingle, pushSelected, pushSpecificOrders, pushSmartAutoRoute, attachCid, syncSelectedStatus, setStatusFilter, setDateFilter, toggleCustomDate, applyCustomDate, toggleRtoRiskFilter,
        setLimit: (l) => { limitCount = Number(l) || 2000; reload(true); }, setCohortFilter: (c) => { cohortFilter = c; reload(true); }, setGeoZoneFilter: (g) => { geoZoneFilter = g; reload(true); },
        printLabels: (layout = '15') => {
            const list = getEffectiveList(); if (!list.length) return alert('প্রিন্ট করার জন্য পার্সেল সিলেক্ট করুন!');
            const ids = list.map(p => Number(p.id)); CourierHubHelpers.printLabels(list, layout);
            const idSet = new Set(ids); parcels.forEach(p => { if (idSet.has(Number(p.id))) p.label_printed_at = new Date().toISOString(); });
            fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'mark_printed', order_ids: ids }) }).catch(() => {});
            renderTable(); setTimeout(() => reload(true), 1400);
        },
        exportPackingCsv: () => CourierHubHelpers.exportPackingCsv(getEffectiveList()), exportLedgerCsv: () => CourierHubRenderer.exportLedgerCsv(logs), setPage: (p) => { currentPage = Math.max(1, Number(p) || 1); renderTable(); }, printPackingDocument: () => CourierHubHelpers.openPackingDocument(getEffectiveList()), shareStickerLink: () => CourierHubHelpers.shareStickerLink(getEffectiveList()), copyPackingSheet: () => CourierHubHelpers.copyPackingSheet(getEffectiveList()),
        runApiTest: (p) => CourierHubHelpers.runApiTest(p), trackSingleParcel: (e) => CourierHubHelpers.trackSingleParcel(e), submitManualEntry: (e) => CourierHubHelpers.submitManualEntry(e, () => { switchTab('in_transit'); reload(true); }),
        openPathaoModal: () => CourierHubHelpers.openPathaoModal(selectedIds, esc), closePathaoModal: () => CourierHubHelpers.closePathaoModal(), loadPathaoZones: (c) => CourierHubHelpers.loadPathaoZones(c, esc),
        sendDispatchMsg: (id) => { const p = parcels.find(item => Number(item.id) === Number(id)); if (p) CourierHubHelpers.sendCustomerDispatchWhatsApp(p); },
        healInvariants: async () => { if (!confirm('কুরিয়ার হাব অটো-হিলিং চালাতে চান?')) return; const res = await fetch('api_courier_hub.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'heal_invariants' }) }); const d = await res.json(); alert(d.message || (d.success ? 'হিলিং সম্পন্ন' : 'ব্যর্থ')); cache.clear(); reload(true); },
        toggleOnHoldFilter: () => {
            const next = statusFilter !== 'on_hold'; statusFilter = next ? 'on_hold' : 'confirmed';
            const btn = document.getElementById('hub-on-hold-btn');
            if (btn) btn.className = next ? 'px-2.5 py-1 rounded-lg text-xs font-black transition bg-amber-600 text-white shadow-sm flex items-center gap-1 ring-2 ring-amber-400' : 'px-2.5 py-1 rounded-lg text-xs font-black transition bg-amber-50 text-amber-900 hover:bg-amber-100 border border-amber-300 shadow-2xs flex items-center gap-1';
            if (next && activeTab !== 'in_transit') return switchTab('in_transit', true); reload();
        },
        reconcileCourier: () => CourierHubHelpers.reconcileCourier(() => { cache.clear(); reload(true); }), confirmPathaoPush
    };
})(); window.CourierHub = CourierHub;
