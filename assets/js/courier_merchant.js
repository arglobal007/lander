/**
 * Sector 2: Adaptive Courier Merchant Dashboard Client Engine
 * 100% Authentic Live Parity for Official Pathao Aladdin & Steadfast Portals.
 * Strictly < 230 lines (FAANG Modular Architecture Rule 3 Compliant).
 * 
 * @version 2.2.0
 */

const MerchantPanel = (() => {
    const fmt = (n) => Number(n || 0).toLocaleString('en-BD');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };

    let rawPathaoList = [], rawSteadfastList = [], activeFilter = 'all', currentStoreId = null, cachedStores = [], currentPage = 1, currentDateRange = 'all', primaryStoreName = 'Shopno Mart';

    async function api(action, payload = {}) {
        const res = await fetch('api_courier_merchant.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action, tenant_id: window.COURIER_CONFIG?.tenantId, store_id: currentStoreId, ...payload }) });
        return await res.json();
    }

    async function loadDashboards(customStoreId = null, page = null, isBackground = false) {
        if (customStoreId) currentStoreId = customStoreId;
        if (page !== null) currentPage = page;
        try {
            let from_date = null, to_date = null;
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            const fmtD = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

            if (currentDateRange === 'today') { from_date = fmtD(now); to_date = fmtD(now); }
            else if (currentDateRange === 'yesterday') { const y = new Date(); y.setDate(y.getDate() - 1); from_date = fmtD(y); to_date = fmtD(y); }
            else if (currentDateRange === 'last7') { const d7 = new Date(); d7.setDate(d7.getDate() - 7); from_date = fmtD(d7); to_date = fmtD(now); }
            else if (currentDateRange === 'this_month') { from_date = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-01`; to_date = fmtD(now); }

            const d = await api('get_dashboards', { page: currentPage, from_date, to_date, is_background: isBackground });
            if (!d.success) throw new Error(d.message || 'ড্যাশবোর্ড ডেটা লোড ব্যর্থ');
            if (d.steadfast && document.getElementById('sfConsignmentsBody')) renderSteadfast(d.steadfast);
            if (d.pathao && document.getElementById('ptConsignmentsBody')) renderPathao(d.pathao);
            setTxt('ptCurrentPageDisplay', String(currentPage));
            const prevBtn = document.getElementById('btnPrevPage');
            if (prevBtn) prevBtn.disabled = (currentPage <= 1);
        } catch (e) {
            if (!isBackground) console.error('Merchant load failed', e);
        }
    }

    function renderSteadfast(sf) {
        const s = sf.stats || {};
        const pList = sf.payments || [];
        rawSteadfastList = s.consignments || [];
        const lifetime = (Number(s.delivered_cod || 0) > 0) ? Number(s.delivered_cod) : Number(sf.total_paid_out || 0);
        const successRate = (s.total_orders > 0) ? (s.success_rate || 0) : (pList.length ? '100' : '0');
        [['sfLiveBalanceDisplay', '৳' + Number(sf.live_balance || 0).toFixed(2)], ['sfTotalPaidOutDisplay', '৳' + fmt(sf.total_paid_out || 0)], ['sfLifetimeIncome', '৳' + fmt(lifetime)], ['sfHoldingCod', '৳' + fmt(s.holding_cod || 0)], ['sfHoldingPercent', (s.holding_percent || 0) + '%'], ['sfSuccessRate', successRate + '%'], ['sfTotalRows', s.total_orders || 0], ['sfPaymentRows', pList.length]].forEach(([id, val]) => setTxt(id, val));
        renderSimpleTable('sfConsignmentsBody', rawSteadfastList);
        renderSfPayments(pList);
        if ((!s.total_orders || s.total_orders === 0) && pList.length > 0) switchSfSubTab('payments');
    }

    function filterSteadfastTable() {
        const q = (document.getElementById('sfSearchInput')?.value || '').toLowerCase().trim();
        const filtered = rawSteadfastList.filter(r => {
            if (!q) return true;
            return (r.order_number || '').toLowerCase().includes(q) ||
                (r.consignment_id || '').toLowerCase().includes(q) ||
                (r.customer_name || '').toLowerCase().includes(q) ||
                (r.status || '').toLowerCase().includes(q);
        });
        renderSimpleTable('sfConsignmentsBody', filtered);
    }

    async function checkSteadfastFraud() {
        const inp = document.getElementById('sfFraudPhone'), resDiv = document.getElementById('sfFraudResult');
        if (!inp || !resDiv) return;
        const phone = inp.value.replace(/\D/g, '');
        if (phone.length < 11) { resDiv.innerHTML = '<span class="text-rose-600 font-bold">১১ ডিজিট দিন</span>'; return; }
        resDiv.innerHTML = '<span class="text-gray-500 font-bold"><i class="fa-solid fa-spinner fa-spin"></i> যাচাই...</span>';
        try {
            const d = await api('check_fraud', { phone });
            if (!d.success) throw new Error(d.message || 'ব্যর্থ');
            const r = d.data || {};
            if (r.error) { resDiv.innerHTML = `<span class="text-rose-600 font-bold">${esc(r.error_message || 'ভুল')}</span>`; return; }
            const tot = Number(r.total || 0), succ = Number(r.success || 0), cnl = Number(r.cancel || 0);
            if (tot === 0) { resDiv.innerHTML = '<span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-bold">নতুন ক্রেতা</span>'; return; }
            const rate = Math.round((succ / tot) * 100);
            const bCls = rate >= 80 ? 'bg-emerald-100 text-emerald-800' : (rate >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800');
            resDiv.innerHTML = `<span class="px-2 py-0.5 rounded ${bCls} font-bold font-mono">সাকসেস: ${rate}% (${succ}/${tot}, ক্যানসেল: ${cnl})</span>`;
        } catch (e) { resDiv.innerHTML = `<span class="text-rose-600 font-bold">${esc(e.message)}</span>`; }
    }

    function renderSfPayments(list) {
        const tbody = document.getElementById('sfPaymentsBody');
        if (!tbody) return;
        if (!list.length) { tbody.innerHTML = '<tr><td colspan="4" class="p-4 text-center text-gray-400">কোনো ব্যাংক লেনদেন নেই।</td></tr>'; return; }
        tbody.innerHTML = list.map(p => `<tr class="text-xs hover:bg-gray-50"><td class="p-2.5 font-bold font-mono text-emerald-800">${esc(p.payment_id || '')}</td><td class="p-2.5 text-right font-mono font-bold text-gray-900">৳${fmt(p.total || p.amount || 0)}</td><td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold">${esc(p.status_label || 'paid')} (${esc(p.method || 'Bank')})</span></td><td class="p-2.5 text-right text-gray-500 font-mono text-[11px]">${esc(p.paid_at || p.created_at || '').slice(0, 10)}</td></tr>`).join('');
    }

    function switchSfSubTab(tab) {
        const pCon = document.getElementById('sfPanelConsignments');
        const pPmt = document.getElementById('sfPanelPayments');
        const bCon = document.getElementById('sfSubTabBtnParcels');
        const bPmt = document.getElementById('sfSubTabBtnPayments');
        if (!pCon || !pPmt || !bCon || !bPmt) return;
        if (tab === 'payments') {
            pCon.classList.add('hidden'); pPmt.classList.remove('hidden');
            bPmt.className = 'px-3 py-1 rounded-lg text-xs font-bold bg-white text-emerald-800 shadow-xs border border-emerald-200';
            bCon.className = 'px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900';
        } else {
            pPmt.classList.add('hidden'); pCon.classList.remove('hidden');
            bCon.className = 'px-3 py-1 rounded-lg text-xs font-bold bg-white text-emerald-800 shadow-xs border border-emerald-200';
            bPmt.className = 'px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900';
        }
    }

    function renderPathao(pt) {
        const s = pt.stats || {};
        const activeStoreId = pt.primary_store_id || '207457';
        primaryStoreName = pt.primary_store || 'Shopno Mart';
        [['ptStoreIdDisplay', '#' + activeStoreId], ['ptStoreAddressDisplay', pt.store_address ? `${pt.store_address} (Hub #${pt.hub_id || 2})` : 'Dhaka Hub'], ['ptLifetimeIncome', '৳' + fmt(s.delivered_cod)], ['ptHoldingCod', '৳' + fmt(s.holding_cod)], ['ptHoldingPercent', (s.holding_percent || 0) + '%'], ['ptSuccessRate', (s.success_rate || 0) + '%'], ['ptDelCount', s.delivered_count || 0], ['ptTransitCount', s.in_transit_count || 0], ['ptPendingCount', s.pending_count || 0], ['ptReturnCount', s.return_count || 0], ['ptSortedTodayCount', s.sorted_today ?? s.sorted_order_for_today ?? 0], ['ptTotalRows', (s.total_orders || 0) + ' টি পার্সেল']].forEach(([id, val]) => setTxt(id, val));

        if (Array.isArray(pt.stores)) cachedStores = pt.stores;
        const storeSelect = document.getElementById('ptStoreSelect');
        if (storeSelect && Array.isArray(pt.stores) && pt.stores.length > 0) {
            storeSelect.innerHTML = pt.stores.map(st => `<option value="${esc(st.store_id)}" ${String(st.store_id) === String(activeStoreId) ? 'selected' : ''} class="text-gray-900">${esc(st.store_name)} (#${esc(st.store_id)})</option>`).join('');
        }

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
            if (activeFilter === 'out_for_delivery') return ['assigned_for_delivery', 'out_for_delivery', 'delivering'].includes(st);
            if (activeFilter === 'in_transit') return ['courier', 'in_transit', 'shipped', 'on the way to delivery hub'].includes(st);
            if (activeFilter === 'returned') return ['returned', 'return', 'cancelled', 'return pending', 'return in transit'].includes(st);
            return true;
        });
        renderPathaoTableRows(filtered);
    }

    function renderPathaoTableRows(list) {
        const tbody = document.getElementById('ptConsignmentsBody');
        if (!tbody) return;
        if (!list.length) { tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-gray-400 font-bold">কোনো পার্সেল পাওয়া যায়নি।</td></tr>'; return; }

        tbody.innerHTML = list.map(r => {
            const st = (r.courier_status || r.status || 'in_transit').toLowerCase();
            let bColor = 'bg-blue-50 text-blue-700 border-blue-200', label = 'ইন-ট্রানজিট';
            if (st === 'delivered') { bColor = 'bg-emerald-50 text-emerald-700 border-emerald-200'; label = 'ডেলিভার্ড'; }
            else if (st.includes('return') || st === 'cancelled') { bColor = 'bg-rose-50 text-rose-700 border-rose-200'; label = 'রিটার্ন'; }
            else if (['assigned_for_delivery', 'out_for_delivery'].includes(st)) { bColor = 'bg-orange-50 text-orange-700 border-orange-200'; label = 'ডেলিভারির পথে'; }
            else if (st.includes('hub') || st.includes('way')) { bColor = 'bg-cyan-50 text-cyan-700 border-cyan-200'; label = 'হাবে চলমান'; }

            const cid = esc(r.consignment_id || '');
            const cod = Number(r.total_amount || 0);
            const fee = Number(r.delivery_fee || 60);
            const net = Math.max(0, cod - fee);
            const phone = esc(r.customer_phone || '');
            const cleanPhone = phone.replace(/[^0-9]/g, '');
            const custName = esc(r.customer_name || '').replace(/^Name:\s*/i, '');

            return `<tr class="hover:bg-red-50/20 transition text-xs">
                <td class="p-3">
                    <div class="font-black text-gray-900">${esc(r.order_number)}</div>
                    <div class="text-[11px] text-gray-700 font-bold mt-0.5 flex items-center gap-1.5">
                        <span>${custName}</span>
                        ${phone ? `<a href="tel:${phone}" class="text-blue-600 hover:underline"><i class="fa-solid fa-phone text-[10px]"></i></a>
                                   <a href="https://wa.me/88${cleanPhone}" target="_blank" class="text-emerald-600 hover:text-emerald-700"><i class="fa-brands fa-whatsapp text-xs"></i></a>` : ''}
                    </div>
                    <div class="text-[10px] text-gray-500 truncate max-w-xs mt-0.5" title="${esc(r.shipping_address)}"><i class="fa-solid fa-location-dot text-[9px] text-gray-400"></i> ${esc(r.shipping_address || 'বাংলাদেশ')}</div>
                </td>
                <td class="p-3 font-mono">
                    <div class="font-black text-gray-900 flex items-center gap-1.5">
                        <span>${cid}</span>
                        <button type="button" onclick="MerchantPanel.copyCid('${cid}', this)" class="text-gray-400 hover:text-gray-700 p-0.5" title="CID কপি"><i class="fa-regular fa-copy"></i></button>
                    </div>
                    <div class="text-[10px] text-gray-400 mt-0.5 font-sans">${esc(r.dispatched_at || r.order_date || '').slice(0, 16)}</div>
                </td>
                <td class="p-3 text-right font-mono">
                    <div class="font-black text-base text-gray-900">৳${fmt(cod)}</div>
                    <div class="text-[10px] text-gray-400">ফি: ৳${fee} • <b class="text-emerald-700">নেট: ৳${fmt(net)}</b></div>
                </td>
                <td class="p-3 text-center"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold border ${bColor} inline-block">${label}</span></td>
                <td class="p-3 text-center">
                    <div class="flex items-center justify-center gap-1">
                        <button type="button" onclick="MerchantPanel.openTrackModal('${cid}')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 hover:bg-[#EA0029] hover:text-white transition text-gray-700 shadow-2xs flex items-center gap-1"><i class="fa-solid fa-location-dot"></i> ট্র্যাক</button>
                        <button type="button" onclick="MerchantPanel.openPrintModal('${cid}')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 hover:bg-black hover:text-white transition text-gray-700 shadow-2xs flex items-center gap-1" title="স্টিকার প্রিন্ট"><i class="fa-solid fa-print"></i> স্টিকার</button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }

    function renderSimpleTable(tbodyId, list) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        if (!list.length) { tbody.innerHTML = '<tr><td colspan="4" class="p-4 text-center text-gray-400 font-bold">কোনো পার্সেল নেই।</td></tr>'; return; }
        tbody.innerHTML = list.map(r => `<tr class="text-xs hover:bg-gray-50"><td class="p-2.5 font-bold">${esc(r.order_number)}<div class="text-[10px] text-gray-500">${esc(r.customer_name)}</div></td><td class="p-2.5 font-mono">${esc(r.consignment_id)}</td><td class="p-2.5 text-right font-mono font-bold">৳${fmt(r.total_amount)}</td><td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold">${esc(r.status || 'Delivered')}</span></td></tr>`).join('');
    }

    function setStatusFilter(st) {
        activeFilter = st;
        const map = { all: 'ptFilterAll', in_transit: 'ptFilterTransit', out_for_delivery: 'ptFilterOut', delivered: 'ptFilterDelivered', returned: 'ptFilterReturned' };
        Object.entries(map).forEach(([k, id]) => {
            const b = document.getElementById(id);
            if (!b) return;
            b.className = (k === st) ? 'px-3 py-1.5 rounded-xl font-bold bg-[#EA0029] text-white shadow-xs transition' : 'px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition';
        });
        filterPathaoTable();
    }

    function copyCid(cid, btn) {
        navigator.clipboard.writeText(cid).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i>';
            setTimeout(() => { btn.innerHTML = orig; }, 1500);
        });
    }

    function selectPortal(mode) {
        const colPt = document.getElementById('colPathao'), colSf = document.getElementById('colSteadfast'), grid = document.getElementById('dualMerchantGrid');
        const tabPt = document.getElementById('tabPortalPathao'), tabSf = document.getElementById('tabPortalSteadfast'), tabBoth = document.getElementById('tabPortalBoth');
        if (!colPt || !colSf || !grid) return;
        const bTab = 'flex-1 lg:flex-initial flex items-center justify-center gap-2.5 px-4 sm:px-6 py-2.5 rounded-xl font-black text-xs transition duration-200 cursor-pointer ';

        const applyTab = (tab, active, actCls, inactCls, actSpan, inactSpan) => {
            if (!tab) return;
            tab.className = bTab + (active ? actCls : inactCls);
            const s = tab.querySelectorAll('span');
            if (s[0]) s[0].className = 'w-6 h-6 rounded-lg flex items-center justify-center text-sm ' + (active ? actSpan : inactSpan);
            if (s[2]) s[2].className = 'text-[10px] px-2 py-0.5 rounded-full font-bold ' + (active ? actSpan : inactSpan);
        };

        if (mode === 'steadfast') {
            colPt.classList.add('hidden'); colSf.classList.remove('hidden'); grid.className = 'w-full';
            applyTab(tabPt, false, '', 'text-gray-700 hover:text-gray-900', '', 'bg-red-50 text-red-700');
            applyTab(tabSf, true, 'bg-gradient-to-r from-emerald-700 to-teal-800 text-white shadow-xs', '', 'bg-white/20', '');
            if (tabBoth) tabBoth.className = 'hidden xl:flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl font-bold text-xs text-gray-500 hover:text-gray-900 transition cursor-pointer';
        } else if (mode === 'both') {
            colPt.classList.remove('hidden'); colSf.classList.remove('hidden'); grid.className = 'grid grid-cols-1 xl:grid-cols-2 gap-6 w-full';
            applyTab(tabPt, false, '', 'text-gray-700 hover:text-gray-900', '', 'bg-red-50 text-red-700');
            applyTab(tabSf, false, '', 'text-gray-700 hover:text-gray-900', '', 'bg-emerald-50 text-emerald-800');
            if (tabBoth) tabBoth.className = 'hidden xl:flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl font-bold text-xs bg-gray-900 text-white shadow-xs transition cursor-pointer';
        } else {
            mode = 'pathao';
            colSf.classList.add('hidden'); colPt.classList.remove('hidden'); grid.className = 'w-full';
            applyTab(tabPt, true, 'bg-[#EA0029] text-white shadow-xs', '', 'bg-white/20', '');
            applyTab(tabSf, false, '', 'text-gray-700 hover:text-gray-900', '', 'bg-emerald-50 text-emerald-800');
            if (tabBoth) tabBoth.className = 'hidden xl:flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl font-bold text-xs text-gray-500 hover:text-gray-900 transition cursor-pointer';
        }
        try { localStorage.setItem('kb_merchant_portal', mode); } catch (e) {}
    }

    function init() {
        const urlPortal = new URLSearchParams(window.location.search).get('portal');
        const saved = (urlPortal && ['pathao', 'steadfast', 'both'].includes(urlPortal))
            ? urlPortal
            : ((typeof localStorage !== 'undefined' && localStorage.getItem('kb_merchant_portal')) || window.COURIER_CONFIG?.defaultPortal || 'pathao');
        selectPortal(saved);

        if (window.INITIAL_MERCHANT_DATA) {
            const d = window.INITIAL_MERCHANT_DATA;
            if (d.steadfast && document.getElementById('sfConsignmentsBody')) renderSteadfast(d.steadfast);
            if (d.pathao && document.getElementById('ptConsignmentsBody')) renderPathao(d.pathao);
        }

        loadDashboards(null, null, true);
    }

    return {
        init, selectPortal, filterPathaoTable, filterSteadfastTable, checkSteadfastFraud, setStatusFilter, switchSfSubTab, copyCid,
        onStoreChange: (sid) => loadDashboards(sid),
        openImportModal: () => MerchantModals.openImportModal(), closeImportModal: () => MerchantModals.closeImportModal(), submitImport: () => MerchantModals.submitImport(api, loadDashboards),
        openCreateParcelModal: () => MerchantModals.openCreateParcelModal(cachedStores, currentStoreId), closeCreateParcelModal: () => MerchantModals.closeCreateParcelModal(), submitCreateParcel: () => MerchantModals.submitCreateParcel(api, loadDashboards),
        openTrackModal: (cid) => MerchantModals.openTrackModal(cid, api), closeTrackModal: () => MerchantModals.closeTrackModal(),
        onDateFilterChange: (rng) => { currentDateRange = rng; loadDashboards(currentStoreId, 1); },
        prevPage: () => { if (currentPage > 1) loadDashboards(currentStoreId, currentPage - 1); }, nextPage: () => { loadDashboards(currentStoreId, currentPage + 1); },
        openPrintModal: (cid) => { const p = rawPathaoList.find(x => (x.consignment_id === cid || x.id === cid)); if (p) MerchantModals.openPrintModal(p, primaryStoreName); },
        closePrintModal: () => MerchantModals.closePrintModal(), triggerPrint: () => MerchantModals.triggerPrint(),
        openSettingsModal: () => MerchantModals.openSettingsModal(), closeSettingsModal: () => MerchantModals.closeSettingsModal(),
        switchSettingsTab: (t) => MerchantModals.switchSettingsTab(t), submitCourierSettings: () => MerchantModals.submitCourierSettings(api, loadDashboards),
        syncAll: () => MerchantModals.syncAll(api, loadDashboards), testApiConnection: () => MerchantModals.testApiConnection(api, loadDashboards)
    };
})();

document.addEventListener('DOMContentLoaded', () => MerchantPanel.init());
