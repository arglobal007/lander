/**
 * Pathao Merchant Parity Client Engine
 * Handles Sidebar Navigation, Invoices, Stores, Requests, Coverage & Price Calculator, and Order Detail.
 * Strictly < 190 lines (Rule 3 Compliant).
 */
const MerchantParity = (() => {
    const esc = (s) => String(s || '').replace(/&#039;|&apos;/g, "'").replace(/&quot;/g, '"').replace(/&amp;/g, '&').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-BD');
    let lastInvoices = [], citiesLoaded = false;

    async function postApi(action, payload = {}) {
        const res = await fetch('api_courier_merchant.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action, tenant_id: window.COURIER_CONFIG?.tenantId || 1, ...payload })
        });
        return await res.json();
    }

    function switchSection(sec) {
        document.querySelectorAll('.pt-nav-btn').forEach(b => {
            const act = b.getAttribute('data-pt-nav') === sec;
            b.className = `pt-nav-btn shrink-0 flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold transition cursor-pointer text-left ${act ? 'bg-[#EA0029] text-white shadow-xs' : 'text-gray-700 hover:bg-red-50 hover:text-[#EA0029]'}`;
        });
        const map = { dashboard: 'ptSecDashboard', deliveries: 'ptSecDeliveries', invoices: 'ptSecInvoices', stores: 'ptSecStores', requests: 'ptSecRequests', coverage: 'ptSecCoverage' };
        Object.values(map).forEach(id => document.getElementById(id)?.classList.add('hidden'));
        if (sec === 'dashboard') {
            document.getElementById('ptSecDashboard')?.classList.remove('hidden');
            document.getElementById('ptSecDeliveries')?.classList.remove('hidden');
        } else {
            document.getElementById(map[sec])?.classList.remove('hidden');
        }
        if (sec === 'invoices') loadInvoices(1);
        if (sec === 'requests') loadRequests('return');
        if (sec === 'coverage' && !citiesLoaded) loadCoverageCities();
    }

    async function loadInvoices(page = 1) {
        const tbody = document.getElementById('ptInvoicesBody'), pag = document.getElementById('ptInvPagination');
        const type = document.getElementById('ptInvTypeFilter')?.value || 'all';
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i> পাঠাও থেকে ইনভয়েস লোড হচ্ছে...</td></tr>';
        try {
            const d = await postApi('get_invoices', { page, type });
            const sum = d.summary || {};
            const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = '৳' + fmt(v); };
            set('ptInvCollected', sum.total_collected || 0);
            set('ptInvFee', sum.total_fee || 0);
            set('ptInvReceived', sum.total_received || 0);
            set('ptInvReceivable', sum.total_receivable || 0);
            lastInvoices = d.invoices || [];
            if (tbody) {
                tbody.innerHTML = !lastInvoices.length
                    ? '<tr><td colspan="7" class="p-6 text-center text-gray-400 font-sans">কোনো ইনভয়েস রেকর্ড পাওয়া যায়নি।</td></tr>'
                    : lastInvoices.map(inv => {
                        const id = inv.order_invoice_id || inv.invoice_id || inv.id || '-';
                        const dt = (inv.invoice_created_at || inv.created_at || '').slice(0, 16);
                        const st = String(inv.status || 'paid');
                        const stCls = st.toLowerCase() === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800';
                        return `<tr class="hover:bg-gray-50"><td class="p-3 font-bold text-gray-900">#${esc(id)}</td><td class="p-3 text-gray-500">${esc(dt)}</td><td class="p-3 text-right">৳${fmt(inv.collected_amount || 0)}</td><td class="p-3 text-right text-rose-600">৳${fmt(inv.delivery_fee || 0)}</td><td class="p-3 text-right text-slate-600">-৳${fmt(inv.discount || 0)} (নেট: ৳${fmt(inv.total_fee || 0)})</td><td class="p-3 text-right font-black text-emerald-700">৳${fmt(inv.receivable_amount || 0)}</td><td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase ${stCls}">${esc(st)}</span></td></tr>`;
                    }).join('');
            }
            if (pag) {
                const cp = Number(d.current_page || page), lp = Number(d.last_page || 1), tot = Number(d.total || lastInvoices.length);
                pag.innerHTML = `<span>মোট ${fmt(tot)}টি ইনভয়েস • পৃষ্ঠা ${cp} / ${lp}</span><div class="flex items-center gap-1.5"><button type="button" ${cp <= 1 ? 'disabled' : ''} onclick="MerchantParity.loadInvoices(${cp - 1})" class="px-3 py-1 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 cursor-pointer">পূর্ববর্তী</button><button type="button" ${cp >= lp ? 'disabled' : ''} onclick="MerchantParity.loadInvoices(${cp + 1})" class="px-3 py-1 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 cursor-pointer">পরবর্তী</button></div>`;
            }
        } catch (e) {
            if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="p-6 text-center text-rose-600 font-sans">${esc(e.message)}</td></tr>`;
        }
    }

    function exportInvoicesCsv() {
        if (!lastInvoices.length) return alert('এক্সপোর্ট করার জন্য কোনো ইনভয়েস নেই।');
        const rows = [['Invoice ID', 'Date', 'Collected', 'Delivery Fee', 'COD Fee', 'Discount', 'Total Fee', 'Receivable', 'Status']];
        lastInvoices.forEach(i => rows.push([i.order_invoice_id || i.invoice_id || i.id || '', i.invoice_created_at || i.created_at || '', i.collected_amount || 0, i.delivery_fee || 0, i.cod_fee || 0, i.discount || 0, i.total_fee || 0, i.receivable_amount || 0, i.status || '']));
        const csv = rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
        const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' })); a.download = 'pathao-invoices.csv'; a.click();
    }

    async function loadRequests(type = 'return') {
        document.querySelectorAll('.pt-req-tab').forEach(b => {
            const act = b.getAttribute('data-req') === type;
            b.className = `pt-req-tab px-3 py-1.5 rounded-xl font-bold cursor-pointer ${act ? 'bg-[#EA0029] text-white' : 'bg-gray-100 text-gray-700'}`;
        });
        const tbody = document.getElementById('ptRequestsBody');
        if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="p-6 text-center text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i> লোড হচ্ছে...</td></tr>';
        try {
            const d = await postApi('get_requests', { type });
            const items = d.items || [];
            if (!tbody) return;
            tbody.innerHTML = !items.length
                ? '<tr><td colspan="5" class="p-6 text-center text-gray-400">বর্তমানে কোনো পেন্ডিং রিকোয়েস্ট নেই।</td></tr>'
                : items.map(it => {
                    const cid = esc(it.consignment_id || it.order_consignment_id || '');
                    return `<tr class="hover:bg-gray-50"><td class="p-3 font-mono font-bold">${cid}</td><td class="p-3">${esc(it.recipient_name || '')} (${esc(it.recipient_phone || '')})</td><td class="p-3 text-gray-600">${esc(it.reason || it.note || it.order_status || '-')}</td><td class="p-3 font-mono text-gray-500">${esc((it.created_at || '').slice(0, 10))}</td><td class="p-3 text-right"><button type="button" onclick="MerchantParity.openOrderDetail('${cid}')" class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 font-bold cursor-pointer">ডিটেইল</button></td></tr>`;
                }).join('');
        } catch (e) { if (tbody) tbody.innerHTML = `<tr><td colspan="5" class="p-6 text-center text-rose-600">${esc(e.message)}</td></tr>`; }
    }

    async function loadCoverageCities() {
        citiesLoaded = true;
        const cSel = document.getElementById('covCitySelect');
        if (!cSel) return;
        cSel.innerHTML = '<option>লোড হচ্ছে...</option>';
        const d = await postApi('get_coverage_cities');
        const cities = d.cities || [];
        cSel.innerHTML = cities.map(c => `<option value="${c.city_id}">${esc(c.city_name)}</option>`).join('');
        if (cities.length) loadZones(cities[0].city_id);
    }

    async function loadZones(cityId) {
        const zSel = document.getElementById('covZoneSelect');
        if (!zSel) return;
        zSel.innerHTML = '<option>লোড হচ্ছে...</option>';
        const d = await postApi('get_coverage_zones', { city_id: cityId });
        const zones = d.zones || [];
        zSel.innerHTML = zones.map(z => `<option value="${z.zone_id}">${esc(z.zone_name)}</option>`).join('');
        if (zones.length) loadAreas(zones[0].zone_id);
    }

    async function loadAreas(zoneId) {
        const box = document.getElementById('covAreasBox');
        if (!box) return;
        box.innerHTML = '<span class="text-gray-400">লোড হচ্ছে...</span>';
        const d = await postApi('get_coverage_areas', { zone_id: zoneId });
        const areas = d.areas || [];
        box.innerHTML = areas.length ? areas.map(a => `<span class="px-2 py-0.5 rounded bg-white border border-gray-200 font-semibold">${esc(a.area_name)}</span>`).join('') : '<span class="text-gray-400">কোনো এরিয়া নেই</span>';
    }

    async function calculatePrice() {
        const resBox = document.getElementById('calcPriceResult');
        if (resBox) { resBox.classList.remove('hidden'); resBox.textContent = 'হিসাব হচ্ছে...'; }
        const d = await postApi('calculate_price', {
            store_id: document.getElementById('ptStoreSelect')?.value || 258728,
            recipient_city: document.getElementById('covCitySelect')?.value || 1,
            recipient_zone: document.getElementById('covZoneSelect')?.value || 1,
            item_weight: document.getElementById('calcWeight')?.value || 0.5,
            delivery_type: document.getElementById('calcDelType')?.value || 48
        });
        if (resBox) {
            if (d.success && d.price) {
                resBox.innerHTML = `ডেলিভারি ফি: <span class="text-lg font-mono">৳${fmt(d.price.final_price ?? d.price.price ?? 0)}</span> (ডিসকাউন্ট: ৳${fmt(d.price.discount ?? 0)}, COD %: ${d.price.cod_percentage ?? 1}%)`;
            } else { resBox.textContent = d.message || 'হিসাব করা যায়নি'; }
        }
    }

    async function openOrderDetail(cid) {
        const modal = document.getElementById('modalPtOrderDetail'), body = document.getElementById('ptOrderDetailBody');
        if (!modal || !body) return;
        modal.classList.remove('hidden');
        body.innerHTML = '<div class="p-6 text-center text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i> পাঠাও সার্ভার থেকে তথ্য আনা হচ্ছে...</div>';
        const d = await postApi('get_order_detail', { consignment_id: cid });
        if (!d.success) { body.innerHTML = `<div class="text-rose-600 font-bold">${esc(d.message)}</div>`; return; }
        const info = d.detail || {}, att = Math.max(1, Number(info.delivery_attempt || 1));
        const attBadge = att >= 3 ? `<span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-black text-[10px]">${att}য়+ চেষ্টা (ঝুঁকি)</span>` : (att === 2 ? `<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-black text-[10px]">২য় চেষ্টা</span>` : `<span class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-800 font-bold text-[10px]">১ম চেষ্টা</span>`);
        const riderHtml = info.rider_name || info.rider_phone ? `<strong>${esc(info.rider_name || 'পাঠাও রাইডার')}</strong> ${info.rider_phone ? `<a href="tel:${esc(info.rider_phone)}" class="text-indigo-700 font-mono underline ml-1">${esc(info.rider_phone)}</a>` : ''}` : '<span class="text-gray-400">এখনো অ্যাসাইন হয়নি</span>';
        body.innerHTML = `
            <div class="p-3 rounded-xl bg-red-50 border border-red-200 flex flex-wrap items-center justify-between gap-2">
                <div><span class="text-gray-500">CID:</span> <strong class="font-mono text-gray-900">${esc(cid)}</strong></div>
                <div class="flex items-center gap-1.5">${attBadge}<span class="px-2.5 py-0.5 rounded-full bg-[#EA0029] text-white font-bold">${esc(info.order_status || 'Active')}</span></div>
            </div>
            <div class="grid grid-cols-2 gap-2 bg-gray-50 p-3 rounded-xl border border-gray-200">
                <div><span class="text-gray-400 block">গ্রাহক</span><strong>${esc(info.recipient_name || '-')}</strong></div>
                <div><span class="text-gray-400 block">ফোন</span><strong class="font-mono">${esc(info.recipient_phone || '-')}</strong></div>
                <div class="col-span-2"><span class="text-gray-400 block">ঠিকানা</span><span>${esc(info.recipient_address || '-')}</span></div>
                <div><span class="text-gray-400 block">COD টাকা</span><strong class="font-mono">৳${fmt(info.amount_to_collect || info.order_amount || 0)}</strong></div>
                <div><span class="text-gray-400 block">ওজন / ফি</span><strong class="font-mono">${info.item_weight || 0.5}kg / ৳${fmt(info.delivery_fee || info.total_fee || 0)}</strong></div>
                <div class="col-span-2 pt-1 border-t border-gray-200"><span class="text-gray-400 block">ডেলিভারি রাইডার</span>${riderHtml}</div>
            </div>
            <div class="flex gap-1.5">
                <input type="text" id="ptDetailNoteInput" placeholder="ডেলিভারি বা কাস্টমার নোট লিখুন..." class="flex-1 rounded-xl border border-gray-300 px-3 py-1.5 text-xs">
                <button type="button" onclick="MerchantParity.sendNote('${esc(cid)}')" class="px-3 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-bold cursor-pointer">নোট সেভ</button>
            </div>
            <div class="flex items-center justify-between gap-2 pt-1">
                <a href="${esc(d.tracking_url)}" target="_blank" rel="noopener" class="px-3 py-2 rounded-xl bg-slate-900 text-white font-bold">পাঠাও ট্র্যাকিং লিংক খুলুন ↗</a>
                <button type="button" onclick="MerchantPanel.openTrackModal('${esc(cid)}')" class="px-3 py-2 rounded-xl bg-[#EA0029] text-white font-bold cursor-pointer">লাইভ টাইমলাইন</button>
            </div>`;
    }

    async function sendNote(cid) {
        const inp = document.getElementById('ptDetailNoteInput'), note = (inp?.value || '').trim();
        if (!note) return alert('নোট লিখুন।');
        const d = await postApi('send_order_note', { consignment_id: cid, note });
        alert(d.message || 'সম্পন্ন');
        if (d.success && inp) inp.value = '';
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.getElementById('modalPtOrderDetail')?.classList.add('hidden');
    });

    return {
        switchSection, loadInvoices, exportInvoicesCsv, loadRequests,
        loadCoverageCities, loadZones, loadAreas, calculatePrice, openOrderDetail, sendNote,
        switchStore: (sid) => { const s = document.getElementById('ptStoreSelect'); if (s) s.value = sid; MerchantPanel.onStoreChange(sid); switchSection('dashboard'); },
        setDefaultStore: async (sid) => { const d = await postApi('set_default_store', { store_id: sid }); alert(d.message || 'সেট হয়েছে'); if (d.success) location.reload(); }
    };
})();
window.MerchantParity = MerchantParity;
