/**
 * Sector 2: Courier Hub UI Metric, Table & Log Renderer
 * Extracted from assets/js/courier_hub.js (< 75 lines, FAANG modular standard).
 */
const CourierHubRenderer = (() => {
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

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

    function renderTable(parcels, selectedIds) {
        const tbody = document.getElementById('hub-parcels-tbody');
        if (!tbody) return;
        if (!parcels || !parcels.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-slate-400 font-medium">এই ট্যাবে কোনো পার্সেল পাওয়া যায়নি।</td></tr>';
            return;
        }

        tbody.innerHTML = parcels.map((p) => {
            const id = Number(p.id);
            const cid = (p.consignment_id || p.courier_tracking_code || '').trim();
            const prov = (p.courier_provider || '').toLowerCase();
            const provBadge = prov === 'steadfast'
                ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">Steadfast</span>'
                : prov === 'pathao'
                    ? '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">Pathao</span>'
                    : '<span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-bold"><i class="fa-solid fa-box-open mr-1 text-amber-600"></i>আনবুকড</span>';
            const cidHtml = cid ? `<div class="mt-1 font-mono font-bold text-indigo-700">CID: ${esc(cid)}</div>` : `<div class="mt-1 flex items-center gap-1"><label for="cid-in-${id}" class="sr-only">কনসাইনমেন্ট আইডি #${id}</label><input type="text" id="cid-in-${id}" name="consignment_id_${id}" autocomplete="off" aria-label="কনসাইনমেন্ট আইডি #${id}" placeholder="CID..." class="w-24 px-1.5 py-1 border rounded text-[11px] font-mono"><button type="button" onclick="CourierHub.attachCid(${id})" class="px-2 py-1 rounded bg-slate-800 text-white text-[10px] font-bold">সেভ</button></div>`;
            const branchBadge = p.branch_name ? `<span class="inline-block px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200 ml-1" title="ওয়্যারহাউস/স্টোর">${esc(p.branch_name)}</span>` : '';
            const isUnassigned = !p.assigned_employee_name || p.assigned_employee_name === 'আনঅ্যাসাইনড';
            const notifyBtn = !isUnassigned ? `<button type="button" onclick="event.stopPropagation(); (window.OrdersHub || window.CourierHub)?.notifyEmployeeIssue(${JSON.stringify(p).replace(/"/g, '&quot;')})" class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 text-[9.5px] font-black shadow-2xs ml-1 cursor-pointer transition active:scale-95" title="কর্মীকে পার্সেল সমস্যা জানান"><i class="fa-solid fa-triangle-exclamation text-[8.5px] text-rose-600"></i>জানান</button>` : '';
            const empBadge = isUnassigned
                ? `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-bold border border-slate-200 ml-1" title="কর্মী আনঅ্যাসাইনড"><i class="fa-solid fa-user-slash text-[9px] text-slate-400"></i>আনঅ্যাসাইনড</span>`
                : `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-100 text-indigo-900 text-[10.5px] font-black border border-indigo-300 ml-1 shadow-2xs" title="কার অর্ডার: ${esc(p.assigned_employee_name)}"><i class="fa-solid fa-user-tie text-[9px] text-indigo-700"></i>কর্মী: ${esc(p.assigned_employee_name)}</span>${notifyBtn}`;
            const chanBadge = p.channel_title ? `<span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 text-[10px] font-bold border border-emerald-200 ml-1" title="অর্ডার সোর্স"><i class="fa-solid fa-bullhorn text-[9px] mr-0.5 text-emerald-600"></i>${esc(p.channel_title)}</span>` : '';
            const printed = (Boolean(cid) && p.label_printed_at) ? '<span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]"><i class="fa-solid fa-check"></i> প্রিন্টেড</span>' : '<span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold text-[10px]">প্রিন্ট বাকি</span>';
            const isConf = (p.status || '').toLowerCase() === 'processing' || (p.status || '').toLowerCase() === 'confirmed';
            const isToday = String(p.order_date || '').startsWith(new Date().toISOString().slice(0, 10));
            const isExchange = Boolean(Number(p.is_exchange || 0)) || /(?:exchange|এক্সচেঞ্জ)/i.test(p.shipping_address || '') || /(?:exchange|এক্সচেঞ্জ)/i.test(p.notes || '');
            const exBadge = isExchange ? `<span class="inline-block px-1.5 py-0.5 rounded bg-purple-100 text-purple-900 text-[10px] font-black border border-purple-300 ml-1" title="এক্সচেঞ্জ পার্সেল: আগের পণ্য ফেরত নিন"><i class="fa-solid fa-arrows-rotate text-purple-600 mr-0.5"></i>এক্সচেঞ্জ</span>` : '';
            const dayBadge = (p.cohort_tag === 'backlog')
                ? '<span class="inline-block px-1.5 py-0.5 rounded bg-amber-200 text-amber-950 text-[10px] font-black border border-amber-400 ml-1" title="পূর্বের ব্যাকলগ পার্সেল (৭২+ ঘণ্টার)"><i class="fa-solid fa-hourglass-half text-amber-700 mr-0.5"></i>⏳ ব্যাকলগ</span>'
                : (isToday
                    ? '<span class="inline-block px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black border border-emerald-300 ml-1" title="আজকের কনফার্ম অর্ডার"><i class="fa-solid fa-bolt text-emerald-600 mr-0.5"></i>আজকের</span>'
                    : '<span class="inline-block px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200 ml-1" title="পূর্বের কনফার্ম কিন্তু এখনো কুরিয়ারে বুক হয়নি"><i class="fa-solid fa-clock-rotate-left text-amber-600 mr-0.5"></i>আগের বাকি</span>');
            const warningBadge = (p.status === 'courier' && !cid)
                ? '<span class="inline-block px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-black ml-1"><i class="fa-solid fa-triangle-exclamation mr-0.5"></i>ট্র্যাকিং আইডি নেই</span>'
                : ((p.courier_status === 'cancelled' && !cid)
                    ? '<span class="inline-block px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-300 text-[10px] font-black ml-1"><i class="fa-solid fa-ban text-rose-600 mr-0.5"></i>ক্যানসেলড বুকিং</span>'
                    : '');
            const statusBadge = isConf ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-extrabold text-[10px]"><i class="fa-solid fa-circle-check mr-1 text-emerald-600"></i>কনফার্ম (রেডি)</span>' : '<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 font-extrabold text-[10px] border border-rose-200"><i class="fa-solid fa-triangle-exclamation mr-1"></i>কনফার্ম বাকি</span>';

            const sAddr = (p.shipping_address || '').toLowerCase();
            const isDhaka = (p.geo_zone === 'dhaka') || sAddr.includes('ঢাকা') || sAddr.includes('dhaka');
            const isJashore = sAddr.includes('যশোর') || sAddr.includes('jashore') || sAddr.includes('jessore');
            const zoneBadge = isDhaka
                ? '<span class="inline-block px-1.5 py-0.5 rounded bg-cyan-100 text-cyan-900 border border-cyan-300 text-[10px] font-black ml-1" title="ডেলিভারি এলাকা: ঢাকা সিটি"><i class="fa-solid fa-location-dot text-cyan-600 mr-0.5"></i>ঢাকা সিটি</span>'
                : (isJashore
                    ? '<span class="inline-block px-1.5 py-0.5 rounded bg-amber-100 text-amber-950 border border-amber-300 text-[10px] font-black ml-1" title="ডেলিভারি এলাকা: যশোর জেলা"><i class="fa-solid fa-house-chimney text-amber-700 mr-0.5"></i>যশোর</span>'
                    : '<span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 border border-slate-300 text-[10px] font-bold ml-1" title="ডেলিভারি এলাকা: ঢাকার বাইরে"><i class="fa-solid fa-truck text-slate-500 mr-0.5"></i>বাইরে</span>');

            const rawNote = String(p.notes || '').trim();
            const cleanNote = rawNote.replace(/\[(?:Auto-Reconciled|WhatsApp).*?\]/gi, '').trim();
            const isUrgent = /(?:urgent|জরুরি|আর্জেন্ট|আজকেই|তাড়াতাড়ি)/i.test(cleanNote);
            const noteBadge = cleanNote ? `<div class="text-[10px] ${isUrgent ? 'text-rose-900 bg-rose-50 border-rose-300' : 'text-amber-900 bg-amber-50 border-amber-200'} px-2 py-0.5 rounded-md border mt-1 max-w-xs truncate" title="${esc(cleanNote)}">${isUrgent ? '<span class="font-black text-rose-700 mr-1"><i class="fa-solid fa-bell animate-bounce text-[9px]"></i> আর্জেন্ট:</span>' : '<i class="fa-regular fa-note-sticky text-amber-600 mr-1 text-[9px]"></i>'}${esc(cleanNote)}</div>` : '';

            return `<tr class="hover:bg-orange-50/40 transition">
                <td class="p-3 text-center"><label for="hub-order-select-${id}" class="sr-only">অর্ডার #${esc(p.order_number || id)} নির্বাচন</label><input type="checkbox" id="hub-order-select-${id}" name="hub_orders[]" value="${id}" data-id="${id}" aria-label="অর্ডার #${esc(p.order_number || id)} নির্বাচন" ${selectedIds && selectedIds.has(id)?'checked':''} onchange="CourierHub.toggleRow(${id}, this.checked)" class="w-4 h-4 rounded text-orange-600"></td>
                <td class="p-3"><div class="font-extrabold text-slate-900 flex items-center flex-wrap">#${esc(p.order_number || p.id)}${exBadge}${dayBadge}${warningBadge}${branchBadge}${empBadge}${chanBadge}${zoneBadge}</div><div class="text-[11px] text-slate-400">${esc(p.order_date || '')}</div></td>
                <td class="p-3"><div class="font-bold text-slate-800">${esc(p.customer_name)}</div><div class="font-mono text-indigo-700 font-semibold flex items-center gap-1.5"><a href="tel:${esc(p.customer_phone)}" class="hover:underline">${esc(p.customer_phone)}</a><a href="https://wa.me/88${String(p.customer_phone || '').replace(/^0/,'').replace(/[^0-9]/g,'')}" target="_blank" class="text-emerald-600 hover:text-emerald-700 text-xs" title="হোয়াটসঅ্যাপ চ্যাট"><i class="fa-brands fa-whatsapp"></i></a></div><div class="text-[11px] text-slate-500 max-w-xs truncate" title="${esc(p.shipping_address)}">${esc(p.shipping_address)}</div></td>
                <td class="p-3"><div class="font-semibold text-slate-800 max-w-xs">${esc(p.items_summary || 'পণ্য')}</div><div class="text-[10px] text-slate-500 font-bold mt-0.5">মোট পিস: ${Number(p.total_pieces || 1)}</div>${noteBadge}</td>
                <td class="p-3 font-black text-slate-900 text-sm">৳${fmt(p.total_amount)}</td>
                <td class="p-3">${provBadge}${cidHtml}</td>
                <td class="p-3 space-y-1"><div>${statusBadge}</div><div>${printed}</div></td>
                <td class="p-3 text-right space-x-1.5 whitespace-nowrap">
                    ${cid ? `<span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 font-black text-xs" title="CID: ${esc(cid)}"><i class="fa-solid fa-check-double text-emerald-600"></i> বুকড</span><button type="button" onclick="CourierHub.sendDispatchMsg(${id})" class="px-2 py-1.5 rounded-lg bg-[#25D366] hover:bg-[#20bd5a] text-white font-bold text-xs shadow-sm transition active:scale-95" title="কাস্টমারকে WhatsApp ট্র্যাকিং মেসেজ পাঠান"><i class="fa-brands fa-whatsapp text-sm"></i></button>` : `<button type="button" onclick="CourierHub.pushSingle(${id}, 'steadfast')" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-sm transition active:scale-95" title="Steadfast কুরিয়ারে বুকিং দিন">Steadfast</button><button type="button" onclick="CourierHub.pushSingle(${id}, 'pathao')" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-black text-xs shadow-sm transition active:scale-95" title="Pathao কুরিয়ারে বুকিং দিন">Pathao</button>`}
                    <a href="invoice.php?id=${id}" target="_blank" class="inline-block px-2 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs" title="ইনভয়েস প্রিন্ট"><i class="fa-solid fa-file-invoice"></i></a>
                </td>
            </tr>`;
        }).join('');
    }

    function renderLogs(logs) {
        const tbody = document.getElementById('hub-logs-tbody');
        if (!tbody) return;
        if (!logs || !logs.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="p-4 text-center text-slate-400">কোনো ডিসপ্যাচ লগ নেই।</td></tr>';
            return;
        }
        tbody.innerHTML = logs.map((l) => `
            <tr><td class="p-2.5 text-slate-500">${esc(l.created_at)}</td><td class="p-2.5 font-bold">#${esc(l.order_number || l.order_id)}</td><td class="p-2.5">${esc(l.customer_name || '')} <span class="text-slate-400 font-mono">${esc(l.customer_phone || '')}</span></td><td class="p-2.5 uppercase font-bold text-indigo-700">${esc(l.provider)}</td><td class="p-2.5 font-mono font-bold">${esc(l.consignment_id || '-')}</td><td class="p-2.5"><span class="px-2 py-0.5 rounded bg-slate-100 font-semibold">${esc(l.action_type)}: ${esc(l.status_text || '')}</span></td><td class="p-2.5 text-slate-600 font-medium">${esc(l.actor_name)}</td></tr>
        `).join('');
    }

    return { renderSummary, renderTable, renderLogs };
})();
window.CourierHubRenderer = CourierHubRenderer;
