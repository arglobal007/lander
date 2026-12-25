/**
 * Sector 2: Adaptive Courier Merchant Dashboard Client Engine
 * 100% Authentic Live Parity for Official Pathao Aladdin & Steadfast Portals.
 * Strictly < 275 lines (FAANG Modular Architecture Rule 3 Compliant).
 * @version 4.3.0
 */

var MerchantPanel = (() => {
    const fmt = (n) => Number(n || 0).toLocaleString('en-BD'), esc = (s) => String(s || '').replace(/&#039;|&apos;/g, "'").replace(/&quot;/g, '"').replace(/&amp;/g, '&').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])), setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    let rawPathaoList = [], rawSteadfastList = [], activeFilter = 'all', currentStoreId = null, cachedStores = [], currentPage = 1, totalPages = 1, totalRecords = 0, currentDateRange = 'all', primaryStoreName = 'Misty Rani Shop(Jashore)';
    let searchDebounceTimer = null, syncTimerSeconds = 15, isSyncing = false;

    async function api(action, payload = {}) {
        const res = await fetch('api_courier_merchant.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action, tenant_id: window.COURIER_CONFIG?.tenantId, store_id: currentStoreId, ...payload }) });
        return await res.json();
    }

    async function loadDashboards(customStoreId = null, page = null, isBackground = false) {
        if (customStoreId) currentStoreId = customStoreId;
        if (page !== null) currentPage = page;
        try {
            let from_date = null, to_date = null;
            const now = new Date(), pad = (n) => String(n).padStart(2, '0'), fmtD = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            if (currentDateRange === 'today') from_date = to_date = fmtD(now);
            else if (currentDateRange === 'yesterday') { const y = new Date(); y.setDate(y.getDate() - 1); from_date = to_date = fmtD(y); }
            else if (currentDateRange === 'last7') { const d7 = new Date(); d7.setDate(d7.getDate() - 7); from_date = fmtD(d7); to_date = fmtD(now); }
            else if (currentDateRange === 'this_month') { from_date = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-01`; to_date = fmtD(now); }

            const d = await api('get_dashboards', { page: currentPage, from_date, to_date, is_background: isBackground });
            if (!d.success) throw new Error(d.message || 'ড্যাশবোর্ড ডাটা লোড ব্যর্থ');
            if (d.steadfast && document.getElementById('sfConsignmentsBody')) renderSteadfast(d.steadfast);
            if (d.pathao && document.getElementById('ptConsignmentsBody')) {
                renderPathao(d.pathao);
                if (d.pathao.total_pages) totalPages = Number(d.pathao.total_pages);
                const rec = Number(d.pathao.total_records || 0);
                totalRecords = rec > 0 ? rec : rawPathaoList.length;
                setTxt('ptCurrentPageDisplay', String(currentPage));
                setTxt('ptTotalPagesDisplay', String(totalPages));
                setTxt('ptTotalRecordsDisplay', fmt(totalRecords));
                const bP = document.getElementById('ptBtnPrevPage'), bN = document.getElementById('ptBtnNextPage');
                if (bP) bP.disabled = (currentPage <= 1);
                if (bN) bN.disabled = (currentPage >= totalPages);
            }
            const nowStr = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
            setTxt('lastSyncTimeDisplay', nowStr); setTxt('ptLastUpdateDisplay', nowStr);
        } catch (e) { if (!isBackground) console.error('Merchant load failed', e); }
    }

    function renderSteadfast(sf) {
        const s = sf.stats || {}, pList = sf.payments || [], lifetime = (Number(s.delivered_cod || 0) > 0) ? Number(s.delivered_cod) : Number(sf.total_paid_out || 0), successRate = (s.total_orders > 0) ? (s.success_rate || 0) : (pList.length ? '100' : '0');
        rawSteadfastList = s.consignments || [];
        [['sfLiveBalanceDisplay', '৳' + Number(sf.live_balance || 0).toFixed(2)], ['sfTotalPaidOutDisplay', '৳' + fmt(sf.total_paid_out || 0)], ['sfLifetimeIncome', '৳' + fmt(lifetime)], ['sfHoldingCod', '৳' + fmt(s.holding_cod || 0)], ['sfHoldingPercent', (s.holding_percent || 0) + '%'], ['sfSuccessRate', successRate + '%'], ['sfTotalRows', s.total_orders || 0], ['sfPaymentRows', pList.length]].forEach(([id, val]) => setTxt(id, val));
        renderSimpleTable('sfConsignmentsBody', rawSteadfastList); renderSfPayments(pList);
        if ((!s.total_orders || s.total_orders === 0) && pList.length > 0) switchSfSubTab('payments');
    }

    function renderPathao(pt) {
        const s = pt.stats || {}, sid = pt.primary_store_id || '258728', num = (k, alt=0) => Number(s[k] ?? alt);
        if (!currentStoreId && sid) currentStoreId = String(sid);
        primaryStoreName = pt.primary_store || 'Misty Rani Shop(Jashore)';
        const tot = num('total_orders'), del = num('delivered_count'), delPct = num('delivered_pct', (tot > 0 ? ((del/tot)*100).toFixed(2) : 0)), delCod = num('delivered_cod');
        const act = num('active_deliveries_count', num('in_transit_count')), actPct = num('active_deliveries_pct', (tot > 0 ? ((act/tot)*100).toFixed(2) : 0)), actCod = num('active_deliveries_cod', num('holding_cod'));
        const hld = num('on_hold_count', num('pending_count')), hldPct = num('on_hold_pct', (tot > 0 ? ((hld/tot)*100).toFixed(2) : 0)), hldCod = num('on_hold_cod', 0);
        const regRet = num('regular_return_count', num('return_count')), regRetPct = num('regular_return_pct', (tot > 0 ? ((regRet/tot)*100).toFixed(2) : 0)), regRetCod = num('regular_return_cod', 0);
        const paidRet = num('paid_return_count'), paidRetPct = num('paid_return_pct'), paidRetCod = num('paid_return_cod'), partRet = num('partial_return_count'), partRetPct = num('partial_return_pct'), partRetCod = num('partial_return_cod');
        const exch = num('exchange_count'), exchPct = num('exchange_pct'), exchCod = num('exchange_cod'), oth = num('others_count'), othPct = num('others_pct'), othCod = num('others_cod');
        const sumCod = delCod + actCod + hldCod + regRetCod + paidRetCod + partRetCod + exchCod + othCod;
        const totCod = Math.max(num('total_cod'), sumCod);
        const totRet = regRet + paidRet + partRet, totRetPct = num('return_rate', (tot > 0 ? ((totRet/tot)*100).toFixed(2) : 0)), pAct = s.pending_actions || {}, inv = s.invoice_summary || {};

        [['ptPendingReturnCount', fmt(pAct.return_requested || 0)], ['ptPendingScheduleCount', fmt(pAct.schedule_delivery || 0)], ['ptPendingNoEntryCount', fmt(pAct.no_entry || 0)],
         ['ptStoreIdDisplay', '#' + sid], ['ptStoreAddressDisplay', pt.store_address ? `${pt.store_address} (Hub #${pt.hub_id || 67})` : 'Jashore Hub #67'],
         ['ptDonutTotalCount', fmt(tot)], ['ptDonutTotalCod', '৳' + fmt(totCod)], ['ptDelCount', fmt(del)], ['ptDelPct', delPct + '%'], ['ptDelCod', '৳' + fmt(delCod)],
         ['ptActiveCount', fmt(act)], ['ptActivePct', actPct + '%'], ['ptActiveCod', '৳' + fmt(actCod)], ['ptHoldCount', fmt(hld)], ['ptHoldPct', hldPct + '%'], ['ptHoldCod', '৳' + fmt(hldCod)],
         ['ptReturnCount', fmt(regRet)], ['ptReturnPct', regRetPct + '%'], ['ptReturnCod', '৳' + fmt(regRetCod)], ['ptPaidReturnCount', fmt(paidRet)], ['ptPaidReturnPct', paidRetPct + '%'], ['ptPaidReturnCod', '৳' + fmt(paidRetCod)],
         ['ptPartialReturnCount', fmt(partRet)], ['ptPartialReturnPct', partRetPct + '%'], ['ptPartialReturnCod', '৳' + fmt(partRetCod)], ['ptExchangeCount', fmt(exch)], ['ptExchangePct', exchPct + '%'], ['ptExchangeCod', '৳' + fmt(exchCod)],
         ['ptOthersCount', fmt(oth)], ['ptOthersPct', othPct + '%'], ['ptOthersCod', '৳' + fmt(othCod)], ['ptUpcomingPayment', '৳' + fmt(inv.payment_preparing_for_invoice || actCod)], ['ptInReviewPayment', '৳' + fmt(inv.payment_in_review || 0)], ['ptLastInvoice', '৳' + fmt(inv.payment_sent || delCod)]
        ].forEach(([id, val]) => setTxt(id, val));

        const c = 408.4, dL = ((delPct / 100) * c).toFixed(1), aL = ((actPct / 100) * c).toFixed(1), hL = ((hldPct / 100) * c).toFixed(1), rL = ((regRetPct / 100) * c).toFixed(1), prL = ((paidRetPct / 100) * c).toFixed(1);
        const setDash = (id, len, off) => { const el = document.getElementById(id); if (el) { el.setAttribute('stroke-dasharray', `${len} ${c}`); el.setAttribute('stroke-dashoffset', off); } };
        setDash('ptCircleDel', dL, 0); setDash('ptCircleAct', aL, -dL); setDash('ptCircleHold', hL, -(Number(dL) + Number(aL))); setDash('ptCircleRet', rL, -(Number(dL) + Number(aL) + Number(hL))); setDash('ptCirclePaidRet', prL, -(Number(dL) + Number(aL) + Number(hL) + Number(rL)));
        if (Array.isArray(pt.stores)) { cachedStores = pt.stores; const sEl = document.getElementById('ptStoreSelect'); if (sEl && pt.stores.length) sEl.innerHTML = pt.stores.map(st => `<option value="${esc(st.store_id)}" ${String(st.store_id) === String(sid) ? 'selected' : ''} class="text-gray-900">${esc(st.store_name)} (#${esc(st.store_id)})</option>`).join(''); }
        rawPathaoList = s.consignments || []; filterPathaoTable();
    }

    function filterPathaoTable(presetSearch = null) {
        const searchInput = document.getElementById('ptSearchInput');
        if (presetSearch && searchInput) searchInput.value = presetSearch;
        const search = (searchInput?.value || '').toLowerCase().trim(), clearBtn = document.getElementById('ptSearchClearBtn');
        if (clearBtn) clearBtn.classList.toggle('hidden', !search);
        const digits = search.replace(/\D/g, ''), todayStr = new Date().toISOString().slice(0, 10), yDate = new Date();
        yDate.setDate(yDate.getDate() - 1);
        const yStr = `${yDate.getFullYear()}-${String(yDate.getMonth() + 1).padStart(2, '0')}-${String(yDate.getDate()).padStart(2, '0')}`;

        const filtered = rawPathaoList.filter(r => {
            if (search) {
                const phone = (r.customer_phone || '').replace(/\D/g, '');
                const mP = digits.length >= 3 && (phone.endsWith(digits) || (digits.length >= 4 && phone.includes(digits)));
                const mO = (r.customer_name || '').toLowerCase().includes(search) || (r.consignment_id || r.id || '').toLowerCase().includes(search) || (r.order_number || '').toLowerCase().includes(search) || (r.shipping_address || '').toLowerCase().includes(search);
                if (!mP && !mO) return false;
            }
            if (activeFilter === 'all') return true;
            const st = (r.courier_status || r.status || '').toLowerCase(), d = (r.dispatched_at || r.order_date || '').slice(0, 10);
            const isCnl = st.includes('cancel');
            if (activeFilter === 'today') return !isCnl && (d === todayStr || ['pickup_requested', 'pickup on hold', 'in_transit'].includes(st));
            if (activeFilter === 'yesterday') return !isCnl && d === yStr;
            if (activeFilter === 'pending' || activeFilter === 'on_hold') return !isCnl && (st.includes('hold') || st.includes('pending') || (st.includes('pickup') && !st.includes('delivered')));
            if (activeFilter === 'in_transit') return !isCnl && ((st.includes('transit') || st.includes('reattempt') || st.includes('shipped') || st.includes('delivery') || st === 'courier') && !st.includes('delivered'));
            if (activeFilter === 'delivered') return !isCnl && st.includes('deliver') && !st.includes('out_for_delivery') && !st.includes('assigned');
            if (activeFilter === 'return' || activeFilter === 'returned') return st.includes('return') || isCnl;
            return true;
        });

        renderPathaoTableRows(filtered);
        setTxt('ptResultCountBadge', `${filtered.length} টি`);
        clearTimeout(searchDebounceTimer);
        if (activeFilter === 'yesterday') searchDebounceTimer = setTimeout(() => searchServerParcels('yesterday'), 50);
        else if (filtered.length === 0 && (digits.length >= 3 || search.length >= 3)) searchDebounceTimer = setTimeout(() => searchServerParcels(search), 400);
    }

    async function searchServerParcels(query) {
        const ind = document.getElementById('ptDeepSearchIndicator');
        if (ind) ind.classList.remove('hidden');
        try {
            const d = await api('search_parcels', { query, provider: 'all' });
            if (d.success && Array.isArray(d.parcels) && d.parcels.length > 0) {
                renderPathaoTableRows(d.parcels);
                setTxt('ptResultCountBadge', `${d.parcels.length} টি (ডাটাবেজ থেকে)`);
            }
        } catch (e) { console.error('Deep search failed', e); }
        finally { if (ind) ind.classList.add('hidden'); }
    }

    function selectSlideFilter(filterKey) {
        const normKey = (filterKey === 'on_hold') ? 'pending' : ((filterKey === 'returned') ? 'return' : filterKey);
        activeFilter = normKey;
        const tabMap = { all: 'ptFilterAll', today: 'ptFilterToday', yesterday: 'ptFilterYesterday', in_transit: 'ptFilterTransit', pending: 'ptFilterHold', delivered: 'ptFilterDelivered', return: 'ptFilterReturned' };
        Object.entries(tabMap).forEach(([k, id]) => { const btn = document.getElementById(id); if (btn) btn.className = (k === normKey) ? 'px-3 py-1.5 rounded-xl font-bold bg-[#EA0029] text-white shadow-xs transition cursor-pointer shrink-0' : 'px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer shrink-0'; });
        const labels = { all: 'সকল পার্সেল তালিকা', today: '⚡ আজকের শর্টিং ও নতুন অর্ডার', yesterday: '📅 গতকালকের এন্ট্রি ও অর্ডার', pending: '⏳ পিকআপ বাকি / অন হোল্ড পার্সেল', in_transit: '🚚 কুরিয়ারে চলমান পার্সেল', delivered: '✅ সফল ডেলিভারি পার্সেল', return: '↩️ রিটার্ন পার্সেল' };
        setTxt('ptTableFilterLabel', labels[normKey] || 'পার্সেল তালিকা');
        filterPathaoTable();
    }

    function renderPathaoTableRows(list) {
        const tbody = document.getElementById('ptConsignmentsBody'), mob = document.getElementById('ptConsignmentsMobile');
        if (!tbody) return;
        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="p-8 text-center text-gray-400 font-bold">কোনো পার্সেল পাওয়া যায়নি</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-6 text-center text-gray-400 font-bold bg-gray-50 rounded-xl">কোনো পার্সেল পাওয়া যায়নি</div>';
            return;
        }
        const mobCards = [];
        tbody.innerHTML = list.map(r => {
            const st = (r.courier_status || r.status || 'in_transit').toLowerCase();
            let bColor = 'bg-blue-50 text-blue-700 border-blue-200', label = 'ইন-ট্রানজিট';
            if (st.includes('cancel')) { bColor = 'bg-red-50 text-red-700 border-red-200'; label = 'পিকআপ বাতিল'; }
            else if (st === 'delivered') { bColor = 'bg-emerald-50 text-emerald-700 border-emerald-200'; label = 'ডেলিভার্ড'; }
            else if (st.includes('return')) { bColor = 'bg-rose-50 text-rose-700 border-rose-200'; label = 'রিটার্ন'; }
            else if (st.includes('hold') || st.includes('pending')) { bColor = 'bg-amber-50 text-amber-700 border-amber-200'; label = 'পিকআপ অন হোল্ড'; }
            else if (['assigned_for_delivery', 'out_for_delivery'].includes(st)) { bColor = 'bg-orange-50 text-orange-700 border-orange-200'; label = 'ডেলিভারির পথে'; }

            const cid = esc(r.consignment_id || r.id || ''), phone = esc(r.customer_phone || ''), cod = Number(r.total_amount || 0), fee = Number(r.delivery_fee || 90);
            const copyBtn = cid ? `<button type="button" onclick="MerchantPanel.copyCid('${cid}', this)" class="text-gray-300 hover:text-gray-600 cursor-pointer"><i class="fa-regular fa-copy text-[11px]"></i></button>` : '';
            const phoneLinks = phone ? `<a href="tel:${phone}" class="text-gray-400 hover:text-emerald-600"><i class="fa-solid fa-phone text-[10px]"></i></a> <a href="https://wa.me/88${phone}" target="_blank" rel="noopener" class="text-emerald-500"><i class="fa-brands fa-whatsapp text-[11px]"></i></a> <span class="text-[11px] font-mono text-gray-500">${phone}</span>` : '';
            const canCancel = !st.includes('cancel') && !st.includes('deliver') && ['on_hold', 'pending', 'pickup_pending', 'order_created', 'pickup_requested'].some(k => st.includes(k));
            const cancelBtn = canCancel ? `<button type="button" onclick="MerchantPanel.cancelConsignment('${cid}','${esc(r.order_number||'')}')" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold transition flex items-center gap-1 cursor-pointer" title="পিকআপ বাতিল"><i class="fa-solid fa-ban text-[10px]"></i> বাতিল</button>` : '';
            const btns = `<button type="button" onclick="MerchantParity.openOrderDetail('${cid}')" class="px-1.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[10.5px] font-bold transition cursor-pointer">ডিটেইল</button><button type="button" onclick="MerchantPanel.openTrackModal('${cid}')" class="px-1.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-[10.5px] font-bold transition flex items-center gap-1 cursor-pointer"><i class="fa-solid fa-location-crosshairs text-[10px]"></i> ট্র্যাক</button><button type="button" onclick="MerchantPanel.openPrintModal('${cid}')" class="px-1.5 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-[#EA0029] text-[10.5px] font-bold transition flex items-center gap-1 cursor-pointer"><i class="fa-solid fa-print text-[10px]"></i> স্টিকার</button>${cancelBtn}`;
            mobCards.push(`<div class="bg-white border border-gray-200 rounded-xl p-3 space-y-2 text-xs shadow-2xs"><div class="flex items-start justify-between gap-2"><div class="min-w-0"><div class="font-black text-gray-900 truncate">${esc(r.order_number || '')} • ${esc(r.customer_name || '')}</div><div class="font-mono text-[11px] text-indigo-700 font-bold flex items-center gap-1">${cid} ${copyBtn}</div></div><div class="text-right shrink-0"><div class="font-black text-gray-900">৳${fmt(cod)}</div><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${bColor}">${label}</span></div></div><div class="text-[11px] text-gray-500 flex items-center gap-2">${phoneLinks}</div><div class="text-[11px] text-gray-400 truncate">${esc(r.shipping_address || '')}</div><div class="flex items-center justify-end gap-1.5 pt-1.5 border-t border-gray-100">${btns}</div></div>`);

            return `<tr class="hover:bg-gray-50/80 transition group text-xs">
                <td class="p-2 font-medium max-w-[190px]"><div class="font-black text-gray-900 whitespace-nowrap">${esc(r.order_number || '')}</div><div class="text-xs font-bold text-gray-800 flex items-center flex-wrap gap-1 mt-0.5"><span>${esc(r.customer_name || '')}</span>${phoneLinks}</div><div class="text-[11px] text-gray-400 truncate max-w-[180px] mt-0.5" title="${esc(r.shipping_address || '')}"><i class="fa-solid fa-location-dot text-[10px] text-gray-300 mr-1"></i>${esc(r.shipping_address || '')}</div></td>
                <td class="p-2 font-mono whitespace-nowrap"><div class="font-black text-gray-900 flex items-center gap-1"><span>${cid}</span>${copyBtn}</div><div class="text-[10px] text-gray-400 mt-0.5">${esc((r.dispatched_at || r.order_date || '').slice(0, 16))}</div></td>
                <td class="p-2 text-right font-mono whitespace-nowrap"><div class="font-black text-gray-900 text-xs">৳${fmt(cod)}</div><div class="text-[10px] text-gray-400">ফি: ৳${fmt(fee)} • নেট: ৳${fmt(Math.max(0, cod - fee))}</div></td>
                <td class="p-2 text-center whitespace-nowrap"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold border ${bColor} inline-flex items-center gap-1 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-current"></span> ${label}</span></td>
                <td class="p-2 text-center whitespace-nowrap"><div class="inline-flex items-center justify-center gap-1">${btns}</div></td>
            </tr>`;
        }).join('');
        if (mob) mob.innerHTML = mobCards.join('');
    }

    async function triggerInstantSync() {
        if (isSyncing) return;
        isSyncing = true;
        const icon = document.getElementById('syncSpinIcon'), btn = document.getElementById('btnInstantSync');
        if (icon) icon.classList.add('fa-spin');
        if (btn) btn.disabled = true;
        try {
            await loadDashboards(currentStoreId, currentPage, false);
            syncTimerSeconds = 15;
            const badge = document.getElementById('liveSyncStatusBadge');
            if (badge) {
                badge.textContent = 'সদ্য সিঙ্কড!';
                badge.className = 'text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-emerald-500 text-white animate-bounce';
                setTimeout(() => { badge.textContent = 'অটো-সিঙ্ক সক্রিয়'; badge.className = 'text-[10px] font-mono font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800'; }, 3000);
            }
        } finally {
            if (icon) icon.classList.remove('fa-spin');
            if (btn) btn.disabled = false;
            isSyncing = false;
        }
    }

    function initAutoSyncTicker() {
        if (window.__merchantSyncTickerId) clearInterval(window.__merchantSyncTickerId);
        window.__merchantSyncTickerId = setInterval(() => { syncTimerSeconds--; if (syncTimerSeconds <= 0) { syncTimerSeconds = 15; loadDashboards(currentStoreId, currentPage, true); } setTxt('syncCountdown', `${syncTimerSeconds}s`); }, 1000);
    }

    function copyCid(cid, el) {
        if (!cid) return;
        navigator.clipboard.writeText(cid).then(() => {
            if (el) { el.innerHTML = '<i class="fa-solid fa-check text-emerald-600 text-[11px]"></i>'; setTimeout(() => el.innerHTML = '<i class="fa-regular fa-copy text-[11px]"></i>', 1500); }
        });
    }

    function filterSteadfastTable() {
        const q = (document.getElementById('sfSearchInput')?.value || '').toLowerCase().trim(), digits = q.replace(/\D/g, '');
        const filtered = rawSteadfastList.filter(r => {
            if (!q) return true;
            const phone = (r.customer_phone || '').replace(/\D/g, ''), mP = digits.length >= 3 && (phone.endsWith(digits) || phone.includes(digits));
            return mP || (r.order_number || '').toLowerCase().includes(q) || (r.consignment_id || '').toLowerCase().includes(q) || (r.customer_name || '').toLowerCase().includes(q) || (r.status || '').toLowerCase().includes(q);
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
            const r = d.data || {}, tot = Number(r.total || 0), succ = Number(r.success || 0), cnl = Number(r.cancel || 0);
            if (tot === 0) { resDiv.innerHTML = '<span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-bold">নতুন ক্রেতা</span>'; return; }
            const rate = Math.round((succ / tot) * 100), bCls = rate >= 80 ? 'bg-emerald-100 text-emerald-800' : (rate >= 50 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800');
            resDiv.innerHTML = `<span class="px-2 py-0.5 rounded ${bCls} font-bold font-mono">সাকসেস: ${rate}% (${succ}/${tot}, বাতিল: ${cnl})</span>`;
        } catch (e) { resDiv.innerHTML = `<span class="text-rose-600 font-bold">${esc(e.message)}</span>`; }
    }

    function renderSfPayments(list) {
        const tbody = document.getElementById('sfPaymentsBody');
        if (!tbody) return;
        tbody.innerHTML = !list.length ? '<tr><td colspan="4" class="p-4 text-center text-gray-400">কোনো ব্যাংক পেআউট রেকর্ড নেই</td></tr>' : list.map(p => `<tr class="text-xs hover:bg-gray-50"><td class="p-2.5 font-bold font-mono text-emerald-800">${esc(p.payment_id || '')}</td><td class="p-2.5 text-right font-mono font-bold text-gray-900">৳${fmt(p.total || p.amount || 0)}</td><td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold">${esc(p.status_label || 'paid')} (${esc(p.method || 'Bank')})</span></td><td class="p-2.5 text-right text-gray-500 font-mono text-[11px]">${esc((p.paid_at || p.created_at || '').slice(0, 10))}</td></tr>`).join('');
    }
    function switchSfSubTab(tab) {
        const pCon = document.getElementById('sfPanelConsignments'), pPmt = document.getElementById('sfPanelPayments'), bCon = document.getElementById('sfSubTabBtnParcels'), bPmt = document.getElementById('sfSubTabBtnPayments');
        if (!pCon || !pPmt || !bCon || !bPmt) return;
        const isPmt = (tab === 'payments'), actCls = 'px-3 py-1 rounded-lg text-xs font-bold bg-white text-emerald-800 shadow-xs border border-emerald-200', inactCls = 'px-3 py-1 rounded-lg text-xs font-bold text-gray-600 hover:text-gray-900';
        pCon.classList.toggle('hidden', isPmt); pPmt.classList.toggle('hidden', !isPmt);
        bPmt.className = isPmt ? actCls : inactCls; bCon.className = isPmt ? inactCls : actCls;
    }
    function switchInsightView(view) {
        const dI = document.getElementById('ptInsightDeck'), dS = document.getElementById('ptSummaryDeck'), bI = document.getElementById('ptBtnInsightView'), bS = document.getElementById('ptBtnSummaryView');
        if (!dI || !dS) return;
        const isSum = (view === 'summary');
        dI.classList.toggle('hidden', isSum); dS.classList.toggle('hidden', !isSum);
        if (bS) bS.className = isSum ? 'px-3 py-1 rounded-md bg-white text-gray-900 shadow-2xs flex items-center gap-1.5 cursor-pointer font-bold' : 'px-3 py-1 rounded-md text-gray-500 hover:text-gray-900 cursor-pointer font-bold';
        if (bI) bI.className = isSum ? 'px-3 py-1 rounded-md text-gray-500 hover:text-gray-900 cursor-pointer font-bold' : 'px-3 py-1 rounded-md bg-white text-gray-900 shadow-2xs flex items-center gap-1.5 cursor-pointer font-bold';
    }
    function renderSimpleTable(tbodyId, list) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        tbody.innerHTML = !list.length ? '<tr><td colspan="5" class="p-6 text-center text-gray-400 font-bold">কোনো পার্সেল নেই</td></tr>' : list.slice(0, 50).map(r => {
            const cid = esc(r.consignment_id || ''), ph = esc(r.customer_phone || ''), copy = cid ? `<button type="button" onclick="MerchantPanel.copyCid('${cid}', this)" class="text-gray-300 hover:text-gray-600"><i class="fa-regular fa-copy text-[11px]"></i></button>` : '';
            const links = ph ? `<a href="tel:${ph}" class="text-gray-400 hover:text-emerald-600"><i class="fa-solid fa-phone text-[10px]"></i></a> <a href="https://wa.me/88${ph}" target="_blank" rel="noopener" class="text-emerald-500"><i class="fa-brands fa-whatsapp text-[11px]"></i></a>` : '';
            return `<tr class="text-xs hover:bg-gray-50"><td class="p-2.5 font-bold">${esc(r.order_number || '')}<div class="text-[10px] text-gray-500 flex items-center gap-1">${esc(r.customer_name || '')} ${links}</div></td><td class="p-2.5 font-mono"><div class="flex items-center gap-1"><span>${cid}</span>${copy}</div></td><td class="p-2.5 text-right font-mono font-bold">৳${fmt(r.total_amount || 0)}</td><td class="p-2.5 text-center"><span class="px-2 py-0.5 rounded text-[10px] bg-emerald-100 text-emerald-800 font-bold">${esc(r.status || 'Delivered')}</span></td><td class="p-2.5 text-center"><button type="button" onclick="MerchantPanel.openTrackModal('${cid}', 'steadfast')" class="px-2 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-[10px] font-bold cursor-pointer"><i class="fa-solid fa-location-crosshairs text-[9px]"></i> ট্র্যাক</button></td></tr>`;
        }).join('');
    }
    function init() {
        initAutoSyncTicker();
        if (window.INITIAL_MERCHANT_DATA?.pathao?.stats?.consignments) rawPathaoList = window.INITIAL_MERCHANT_DATA.pathao.stats.consignments;
        if (window.INITIAL_MERCHANT_DATA?.steadfast?.stats?.consignments) rawSteadfastList = window.INITIAL_MERCHANT_DATA.steadfast.stats.consignments;
        loadDashboards(null, null, true);
    }
    return {
        init, filterPathaoTable, filterSteadfastTable, checkSteadfastFraud, switchSfSubTab, switchInsightView, copyCid, selectSlideFilter, triggerInstantSync, searchServerParcels, setStatusFilter: (f) => selectSlideFilter(f),
        clearPathaoSearch: () => { const inp = document.getElementById('ptSearchInput'); if (inp) inp.value = ''; filterPathaoTable(); },
        onStoreChange: (sid) => { currentStoreId = sid; loadDashboards(sid, 1); },
        onDateFilterChange: (rng) => { currentDateRange = rng; loadDashboards(currentStoreId, 1); },
        prevPage: () => currentPage > 1 && loadDashboards(currentStoreId, currentPage - 1),
        nextPage: () => currentPage < totalPages && loadDashboards(currentStoreId, currentPage + 1),
        openImportModal: () => MerchantModals.openImportModal(), closeImportModal: () => MerchantModals.closeImportModal(), submitImport: () => MerchantModals.submitImport(api, loadDashboards),
        openCreateParcelModal: () => MerchantModals.openCreateParcelModal(cachedStores, currentStoreId), closeCreateParcelModal: () => MerchantModals.closeCreateParcelModal(), submitCreateParcel: () => MerchantModals.submitCreateParcel(api, loadDashboards),
        openTrackModal: (cid, prov = 'pathao') => MerchantModals.openTrackModal(cid, api, prov), closeTrackModal: () => MerchantModals.closeTrackModal(),
        openPrintModal: (cid) => { const p = rawPathaoList.find(x => (x.consignment_id === cid || x.id === cid)); if (p) MerchantModals.openPrintModal(p, primaryStoreName); }, closePrintModal: () => MerchantModals.closePrintModal(), triggerPrint: () => MerchantModals.triggerPrint(),
        openSettingsModal: () => MerchantModals.openSettingsModal(), closeSettingsModal: () => MerchantModals.closeSettingsModal(), switchSettingsTab: (t) => MerchantModals.switchSettingsTab(t), submitCourierSettings: () => MerchantModals.submitCourierSettings(api, loadDashboards),
        syncAll: () => MerchantModals.syncAll(api, loadDashboards), testApiConnection: () => MerchantModals.testApiConnection(api, loadDashboards),
        cancelConsignment: async (cid, orderNum) => {
            if (!cid || !confirm(`পাঠাও কনসাইনমেন্ট #${cid} (${orderNum || 'পার্সেল'}) পিকআপ বাতিল করবেন?`)) return;
            try { const d = await api('cancel_consignment', { provider: 'pathao', consignment_id: cid }); alert(d.success ? '✅ ' + (d.message || 'বাতিল সফল!') : '❌ ' + (d.message || 'বাতিল করা যায়নি')); if (d.success) triggerInstantSync(); } catch (e) { alert('ত্রুটি: ' + e.message); }
        }
    };
})();
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => MerchantPanel.init()); else MerchantPanel.init();
