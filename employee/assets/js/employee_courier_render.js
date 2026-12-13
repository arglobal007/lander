/**
 * Employee Courier DOM Rendering Engine
 * Renders desktop table rows & ultra-responsive mobile parcel cards.
 * Strictly < 200 lines (FAANG Modular Rule).
 */

function formatCourierAddress(raw) {
    if (!raw) return '';
    let s = String(raw).replace(/(?:^|[\s,;.(])(?:ফ্রি\s*ডেলিভারি|ঢাকার\s*মধ্যে(?:\s*ডেলিভারি)?|ঢাকার\s*বাইরে(?:\s*ডেলিভারি)?|ডেলিভারি\s*চার্জ|ডেলিভারি\s*অপশন|কুরিয়ার\s*চার্জ|সারা\s*বাংলাদেশ|ক্যাশ\s*অন\s*ডেলিভারি|ফ্রি\s*শিপিং)[^\r\n,;]*/gi, '');
    s = s.replace(/(?:^|[\s,;.(])(?:ডেলিভারি\s*চার্জ|চার্জ|ফি)\s*[:：ঃ=-]?\s*৳?\s*[০-৯0-9]+/gi, '');
    s = s.replace(/\(.*?(?:ফ্রি|ডেলিভারি|বাংলাদেশ|চার্জ).*?\)/gi, '');
    s = s.replace(/([a-zA-Z\u0980-\u09FF0-9])\.+([a-zA-Z\u0980-\u09FF0-9])/g, '$1, $2');
    s = s.replace(/\s*,\s*,+/g, ', ').replace(/\s+/g, ' ').trim().replace(/^[,;.\s]+|[,;.\s]+$/g, '');
    return s || raw;
}

function buildCourierIssueDataAttr(p) {
    const obj = {
        order_id: Number(p.id || 0),
        order_number: String(p.order_number || ''),
        employee_id: Number(p.assigned_employee_id || 0),
        employee_name: String(p.assigned_employee_name || 'আনঅ্যাসাইন্ড কর্মী'),
        employee_phone: String(p.assigned_employee_phone || ''),
        branch_label: String(p.branch_label || p.branch_name || 'মেইন ব্রাঞ্চ'),
        customer_name: String(p.customer_name || ''),
        customer_phone: String(p.customer_phone || ''),
        address: String(p.clean_address || formatCourierAddress(p.shipping_address) || ''),
        product_summary: String(p.items_summary || ''),
        consignment_id: String(p.consignment_id || p.courier_tracking_code || ''),
        courier_provider: String(p.courier_provider || ''),
        total_amount: Number(p.total_amount || 0)
    };
    return escapeHtml(JSON.stringify(obj));
}

function renderCourierAttrBadgeHtml(p, compact = false) {
    const empName = (p.assigned_employee_name || '').trim() || 'আনঅ্যাসাইন্ড';
    const branch = (p.branch_label || p.branch_name || 'মেইন ব্রাঞ্চ').trim();
    const dAttr = buildCourierIssueDataAttr(p);
    return `<div class="flex items-center gap-1 flex-wrap mt-1">
        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"><i class="fas fa-user-check mr-0.5 text-[9px]"></i>${escapeHtml(empName)}</span>
        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800"><i class="fas fa-building mr-0.5 text-[8px]"></i>${escapeHtml(branch)}</span>
        <button type="button" data-issue="${dAttr}" onclick="event.stopPropagation(); window.openParcelIssueModal && window.openParcelIssueModal(JSON.parse(this.dataset.issue))" class="px-1.5 py-0.2 rounded bg-rose-50 dark:bg-rose-900/40 hover:bg-rose-100 dark:hover:bg-rose-950/50 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 text-[9.5px] font-black cursor-pointer">${compact ? 'টাস্ক' : 'টাস্ক/WA'}</button>
    </div>`;
}

function getAttemptPillHtml(att) {
    if (att <= 0) return `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-cyan-100 dark:bg-cyan-950/60 text-cyan-800 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800" data-i18n="in_transit">🚚 ইন-ট্রানজিট</span>`;
    if (att === 1) return `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800" data-i18n="attempt_1">🎯 ১ম ডেলিভারি চেষ্টা</span>`;
    const urgent = `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-red-600 text-white animate-pulse shadow-xs ml-1" title="রিটার্ন ঝুঁকি এড়াতে দ্রুত ফলোআপ দিন"><i class="fas fa-phone-volume text-[9px]"></i> Urgent</span>`;
    if (att === 2) return `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 dark:bg-amber-950/60 text-amber-900 dark:text-amber-300 border border-amber-300 dark:border-amber-800" data-i18n="attempt_2">২য় ডেলিভারি চেষ্টা</span>${urgent}`;
    return `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 dark:bg-rose-900/40 text-rose-900 dark:text-rose-400 border border-rose-400 dark:border-rose-800 animate-pulse" data-i18n="attempt_3">৩য়+ ডেলিভারি চেষ্টা</span>${urgent}`;
}

function renderCourierTable(parcels) {
    const tbody = document.getElementById('courierTableBody');
    if (!tbody) return;
    if (!parcels || parcels.length === 0) {
        tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-inbox text-3xl mb-2 block opacity-40"></i><span data-i18n="no_parcels_found">এই ক্যাটাগরিতে কোনো পার্সেল পাওয়া যায়নি</span></td></tr>`;
        if (window.kbI18n) window.kbI18n.apply();
        return;
    }

    tbody.innerHTML = parcels.map(p => {
        const oid = Number(p.id);
        const cid = (p.consignment_id || p.courier_tracking_code || '').trim();
        const phone = String(p.customer_phone || '');
        const cleanPhone = phone.replace(/\D+/g, '');
        const waPhone = cleanPhone.startsWith('88') ? cleanPhone : ('88' + cleanPhone);
        const trackUrl = window.location.origin + '/track.php?q=' + encodeURIComponent(p.order_number || phone);
        const provider = (p.courier_provider || 'Steadfast');
        const attempt = Math.max(0, Number(p.delivery_attempt ?? 0));
        const riderPhone = String(p.rider_phone || '').trim();
        const cleanRiderPhone = riderPhone.replace(/\D+/g, '');
        const waRider = cleanRiderPhone.startsWith('88') ? cleanRiderPhone : ('88' + cleanRiderPhone);

        return `
        <tr class="hover:bg-orange-50/20 dark:hover:bg-slate-800/40 transition-colors" data-order-id="${oid}">
            <td class="px-4 py-3 align-top font-medium">
                <span class="font-bold text-gray-900 dark:text-slate-100 block font-mono text-xs">#${escapeHtml(p.order_number)}</span>
                <span class="text-[10px] text-gray-400 dark:text-slate-400 block mt-0.5">${escapeHtml((p.order_date || '').slice(0, 16))}</span>
                <span class="inline-block mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 border border-orange-200/60 dark:border-orange-800 max-w-[130px] truncate">${escapeHtml(p.landing_page_title || 'Assigned Page')}</span>
                ${renderCourierAttrBadgeHtml(p, true)}
            </td>
            <td class="px-4 py-3 align-top">
                <p class="font-bold text-gray-900 dark:text-slate-100">${escapeHtml(p.customer_name)}</p>
                <div class="flex items-center gap-1.5 mt-0.5">
                    <span class="font-mono text-xs text-gray-600 dark:text-slate-300 select-all">${escapeHtml(phone)}</span>
                    <a href="tel:${escapeHtml(phone)}" class="text-emerald-600 hover:text-emerald-700"><i class="fas fa-phone-alt text-[10px]"></i></a>
                    <button type="button" onclick="sendTrackingWhatsApp('${escapeJs(waPhone)}', '${escapeJs(p.customer_name)}', '${escapeJs(p.order_number)}', '${escapeJs(cid)}', '${escapeJs(trackUrl)}')" class="text-[#25D366] hover:opacity-80"><i class="fab fa-whatsapp text-xs"></i></button>
                </div>
                ${p.district ? `<div class="mt-0.5"><span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200"><i class="fas fa-location-dot text-[8px] text-rose-500"></i>${escapeHtml(p.district)}${p.thana && p.thana !== 'সদর' ? ' › ' + escapeHtml(p.thana) : ''}</span></div>` : ''}
                <p class="text-[11px] text-gray-600 mt-0.5 max-w-[135px] truncate" title="${escapeHtml(p.clean_address || formatCourierAddress(p.shipping_address))}">${escapeHtml(p.clean_address || formatCourierAddress(p.shipping_address))}</p>
            </td>
            <td class="px-2.5 py-3 align-top">
                <p class="font-medium text-gray-800 line-clamp-2 max-w-[125px]">${escapeHtml(p.items_summary || 'Product')}</p>
                <p class="font-bold text-orange-600 font-mono mt-1 text-xs">৳${Number(p.total_amount).toLocaleString()} COD</p>
                ${cid ? `<div class="flex items-center gap-1 mt-1 font-mono text-[10px] text-gray-500"><span>CID:</span> <span class="font-bold text-gray-800">${escapeHtml(cid)}</span><button type="button" onclick="copyToClipboard('${escapeJs(cid)}', this)" class="text-gray-400 hover:text-orange-600"><i class="far fa-copy text-[9px]"></i></button></div>` : '<div class="mt-1 text-[10px] text-amber-600 font-bold"><i class="fas fa-clock mr-1"></i>কুরিয়ার বুকিং বাকি</div>'}
            </td>
            <td class="px-4 py-3 align-top whitespace-nowrap">
                <div class="space-y-1.5">
                    <div>${getAttemptPillHtml(attempt)}</div>
                    <label for="parcel_attempt_${oid}" class="sr-only">ডেলিভারি অ্যাটেমপ্ট #${oid}</label>
                    <select id="parcel_attempt_${oid}" name="parcel_attempt_${oid}" aria-label="ডেলিভারি অ্যাটেমপ্ট" onchange="updateParcelAttempt(${oid}, this.value, this)" class="px-2 py-1 text-[11px] font-bold rounded-lg border border-gray-200 bg-white cursor-pointer">
                        <option value="0" ${attempt === 0 ? 'selected' : ''}>🚚 ইন-ট্রানজিট</option>
                        <option value="1" ${attempt === 1 ? 'selected' : ''}>🎯 ১ম অ্যাটেমপ্ট</option>
                        <option value="2" ${attempt === 2 ? 'selected' : ''}>⚠️ ২য় অ্যাটেমপ্ট</option>
                        <option value="3" ${attempt >= 3 ? 'selected' : ''}>🚨 ৩য়+ অ্যাটেমপ্ট</option>
                    </select>
                </div>
            </td>
            <td class="px-2 py-3 align-top">
                <div class="space-y-1">
                    <label for="rider_phone_${oid}" class="sr-only">রাইডারের ফোন #${oid}</label>
                    <input type="tel" id="rider_phone_${oid}" name="rider_phone_${oid}" autocomplete="tel" aria-label="Rider phone" value="${escapeHtml(riderPhone)}" onchange="saveRiderPhone(${oid}, this.value)" placeholder="রাইডারের ফোন..." data-i18n-placeholder="rider_phone_ph" class="w-20 px-1.5 py-1 bg-gray-50 border border-gray-200 rounded-lg text-xs font-mono">
                    ${riderPhone ? `<div class="flex items-center gap-1"><a href="tel:${escapeHtml(riderPhone)}" class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"><i class="fas fa-phone-alt mr-0.5"></i><span data-i18n="call">কল</span></a><button type="button" onclick="window.open('https://wa.me/${escapeHtml(waRider)}?text=${encodeURIComponent('আসসালামু আলাইকুম রাইডার ভাই, পার্সেল #' + p.order_number + ' নিয়ে কথা ছিল।')}', '_blank')" class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold"><i class="fab fa-whatsapp mr-0.5"></i><span data-i18n="chat">চ্যাট</span></button></div>` : ''}
                </div>
            </td>
            <td class="px-2 py-3 align-top">
                <label for="parcel_note_${oid}" class="sr-only">অভ্যন্তরীণ নোট #${oid}</label>
                <input type="text" id="parcel_note_${oid}" name="parcel_note_${oid}" autocomplete="off" aria-label="Parcel note" value="${escapeHtml(p.notes || '')}" onchange="saveParcelNote(${oid}, this.value)" placeholder="নোট লিখুন..." data-i18n-placeholder="note_ph" class="w-20 px-1.5 py-1 bg-gray-50 hover:bg-white focus:bg-white border border-gray-200 rounded-lg text-xs">
            </td>
            <td class="px-2 py-3 align-top text-right whitespace-nowrap">
                <div class="flex items-center justify-end gap-1">
                    ${cid ? `
                        <button type="button" onclick="openDeliveryMsgModalByOrder(${oid})" class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold shadow-2xs transition flex items-center gap-1"><i class="fas fa-paper-plane text-[10px]"></i> <span data-i18n="msg_hub">মেসেজ</span></button>
                        <button type="button" onclick="openLiveTrackingModal('${escapeJs(cid)}', '${escapeJs(provider)}')" class="px-2 py-1 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-[11px] font-bold shadow-2xs transition"><i class="fas fa-location-dot text-[10px]"></i> <span data-i18n="track">ট্র্যাক</span></button>
                        <button type="button" onclick="copyToClipboard('${escapeJs(trackUrl)}', this)" class="w-7 h-7 bg-white hover:bg-orange-50 border border-gray-200 rounded-lg text-gray-600 hover:text-orange-600 flex items-center justify-center transition shadow-2xs"><i class="fas fa-link text-[10px]"></i></button>
                    ` : `
                        <button type="button" onclick="quickDispatchSingle(${oid}, '${escapeJs(p.order_number)}', '${escapeJs(p.customer_name)}')" class="px-2.5 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-xs font-bold shadow-2xs transition flex items-center gap-1 cursor-pointer"><i class="fas fa-paper-plane text-[10px]"></i> বুকিং দিন</button>
                    `}
                </div>
            </td>
        </tr>`;
    }).join('');

    if (window.kbI18n) window.kbI18n.apply();
}

function renderCourierCrossTenantBanner(ct) {
    let el = document.getElementById('courierCrossTenantBanner');
    if (!ct) {
        if (el) el.remove();
        return;
    }
    const cont = document.getElementById('courierMobileCardContainer')?.parentElement;
    if (!cont) return;

    if (!el) {
        el = document.createElement('div');
        el.id = 'courierCrossTenantBanner';
        cont.prepend(el);
    }
    el.innerHTML = `
    <div class="mb-4 bg-gradient-to-r from-amber-500 via-orange-600 to-amber-600 text-white rounded-2xl p-4 sm:p-5 shadow-lg border border-amber-300">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-store text-amber-100"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-white text-orange-700 shadow-2xs">অন্য স্টোরে পাওয়া গেছে</span>
                        <h2 class="text-sm sm:text-base font-extrabold">অর্ডার #${escapeHtml(ct.order_number)} টি <u>${escapeHtml(ct.tenant_name)}</u> স্টোরে রয়েছে</h2>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-amber-50">
                        <span><i class="fas fa-user text-[11px] opacity-80"></i> ${escapeHtml(ct.customer_name)}</span>
                        <span>•</span>
                        <span class="font-mono font-bold bg-black/20 px-1.5 py-0.5 rounded select-all">${escapeHtml(ct.customer_phone)}</span>
                        <span>•</span>
                        <span class="font-bold bg-black/20 px-2 py-0.5 rounded">৳${Number(ct.total_amount).toLocaleString()}</span>
                        <span>•</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-400 text-emerald-950">${escapeHtml(ct.status)}</span>
                        <span>•</span>
                        <span>👤 স্টাফ: <b>${escapeHtml(ct.assigned_employee_name || 'টিম')}</b></span>
                    </div>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="${escapeHtml(ct.track_url)}" target="_blank" class="h-9 px-3.5 rounded-xl bg-white text-orange-700 hover:bg-orange-50 font-black text-xs flex items-center gap-1.5 shadow-md transition">
                    <i class="fas fa-location-dot text-rose-600"></i><span>ট্র্যাক</span>
                </a>
                <a href="${escapeHtml(ct.wa_url)}" target="_blank" class="h-9 px-3.5 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] text-white font-black text-xs flex items-center gap-1.5 shadow-md transition">
                    <i class="fab fa-whatsapp"></i><span>চ্যাট</span>
                </a>
            </div>
        </div>
    </div>`;
}

function renderCourierMobileCards(parcels) {
    const cont = document.getElementById('courierMobileCardContainer');
    if (!cont) return;
    if (!parcels || parcels.length === 0) {
        cont.innerHTML = `<div class="bg-white dark:bg-slate-900 rounded-2xl border-2 border-gray-200 dark:border-slate-800 p-8 text-center text-gray-400 dark:text-slate-400 shadow-2xs"><i class="fas fa-inbox text-4xl mb-2 block opacity-40"></i><p class="font-bold text-gray-600 dark:text-slate-300 text-sm" data-i18n="no_parcels_found">এই ক্যাটাগরিতে কোনো পার্সেল নেই</p></div>`;
        if (window.kbI18n) window.kbI18n.apply();
        return;
    }

    cont.innerHTML = parcels.map(p => {
        const oid = Number(p.id);
        const cid = (p.consignment_id || p.courier_tracking_code || '').trim();
        const phone = String(p.customer_phone || '');
        const cleanPhone = phone.replace(/\D+/g, '');
        const waPhone = cleanPhone.startsWith('88') ? cleanPhone : ('88' + cleanPhone);
        const trackUrl = window.location.origin + '/track.php?q=' + encodeURIComponent(p.order_number || phone);
        const attempt = Math.max(0, Number(p.delivery_attempt ?? 0));
        const riderPhone = String(p.rider_phone || '').trim();
        const cleanRiderPhone = riderPhone.replace(/\D+/g, '');
        const waRider = cleanRiderPhone.startsWith('88') ? cleanRiderPhone : ('88' + cleanRiderPhone);
        let borderClass = 'border-l-cyan-500';
        if (attempt === 1) borderClass = 'border-l-blue-500';
        if (attempt === 2) borderClass = 'border-l-amber-500';
        if (attempt >= 3) borderClass = 'border-l-rose-600';

        return `
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/90 dark:border-slate-800 ${borderClass} border-l-[6px] shadow-sm p-3.5 space-y-3" data-order-id="${oid}">
            <div class="flex flex-wrap items-center justify-between gap-1.5 border-b border-gray-100 dark:border-slate-800 pb-2.5">
                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                    <span class="font-extrabold text-xs font-mono text-gray-900 dark:text-slate-100 bg-gray-100 dark:bg-slate-800 px-2 py-0.5 rounded-lg border border-gray-200 dark:border-slate-700 shrink-0">#${escapeHtml(p.order_number)}</span>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 border border-orange-200/60 dark:border-orange-800 truncate max-w-[120px]">${escapeHtml(p.landing_page_title || '')}</span>
                </div>
                <div class="shrink-0">${getAttemptPillHtml(attempt)}</div>
            </div>
            ${renderCourierAttrBadgeHtml(p, false)}
            <div class="bg-slate-50/80 dark:bg-slate-800/80 rounded-xl p-2.5 border border-slate-100 dark:border-slate-800 flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-gray-900 dark:text-slate-100 text-xs truncate">${escapeHtml(p.customer_name)}</p>
                    <p class="text-xs font-mono font-semibold text-slate-700 dark:text-slate-300 mt-0.5 select-all">${escapeHtml(phone)}</p>
                    ${p.district ? `
                    <div class="mt-1 flex items-center gap-1">
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-black bg-rose-50 dark:bg-rose-900/40 text-rose-700 dark:text-rose-400 border border-rose-200 dark:border-rose-800 shadow-2xs">
                            <i class="fas fa-location-dot text-[9px] text-rose-500"></i>
                            ${escapeHtml(p.district)}${p.thana && p.thana !== 'সদর' ? ' › ' + escapeHtml(p.thana) : ''}
                        </span>
                    </div>` : ''}
                    <p class="text-xs text-slate-800 dark:text-slate-200 font-medium mt-1 leading-snug break-words">
                        <i class="fas fa-map-marker-alt text-rose-500 text-[10px] mr-0.5"></i>${escapeHtml(p.clean_address || formatCourierAddress(p.shipping_address))}
                    </p>
                </div>
                <div class="flex flex-col gap-1.5 shrink-0">
                    <a href="tel:${escapeHtml(phone)}" class="h-8 px-2.5 rounded-lg bg-emerald-600 text-white font-bold text-[11px] flex items-center justify-center gap-1 shadow-2xs"><i class="fas fa-phone-alt text-[10px]"></i> <span data-i18n="call">কল</span></a>
                    <button type="button" onclick="sendTrackingWhatsApp('${escapeJs(waPhone)}', '${escapeJs(p.customer_name)}', '${escapeJs(p.order_number)}', '${escapeJs(cid)}', '${escapeJs(trackUrl)}')" class="h-8 px-2.5 rounded-lg bg-[#25D366] text-white font-bold text-[11px] flex items-center justify-center gap-1 shadow-2xs"><i class="fab fa-whatsapp text-xs"></i> <span data-i18n="chat">চ্যাট</span></button>
                </div>
            </div>
            <div class="p-2.5 rounded-xl border border-gray-100 dark:border-slate-800 bg-gray-50/60 dark:bg-slate-800/60 flex items-center justify-between text-xs gap-2">
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] text-gray-600 dark:text-slate-300 truncate">${escapeHtml(p.items_summary || 'Product')}</p>
                    ${cid ? `<div class="flex items-center gap-1.5 mt-1 font-mono text-[11px]"><span class="px-1.5 py-0.2 rounded text-[10px] font-black uppercase ${String(p.courier_provider||'').toLowerCase()==='pathao'?'bg-red-100 text-red-800 dark:bg-rose-900/40 dark:text-rose-400':'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'}">${escapeHtml(p.courier_provider||'Steadfast')}</span><span class="text-gray-500 dark:text-slate-400">CID:</span> <span class="font-bold text-gray-800 dark:text-slate-200 select-all">${escapeHtml(cid)}</span></div>` : '<div class="mt-1 text-[10px] text-amber-600 font-bold"><i class="fas fa-clock mr-1"></i>কুরিয়ার বুকিং বাকি</div>'}
                </div>
                <div class="text-right shrink-0">
                    <span class="text-[10px] text-gray-400 dark:text-slate-500 block" data-i18n="courier_cod">কুরিয়ার COD</span>
                    <span class="font-extrabold text-sm text-orange-600 dark:text-orange-400 font-mono">৳${Number(p.total_amount).toLocaleString()}</span>
                </div>
            </div>
            <div class="bg-orange-50/60 dark:bg-slate-800/80 p-2 rounded-xl border border-orange-200/60 dark:border-slate-700">
                <div class="grid grid-cols-4 gap-1">
                    <button type="button" onclick="quickSetAttempt(${oid}, 0, this)" class="h-8 rounded-lg text-[10px] font-bold border transition ${attempt === 0 ? 'bg-cyan-600 text-white border-cyan-600 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'}"><span>🚚 ট্রানজিট</span></button>
                    <button type="button" onclick="quickSetAttempt(${oid}, 1, this)" class="h-8 rounded-lg text-[10px] font-bold border transition ${attempt === 1 ? 'bg-blue-600 text-white border-blue-600 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'}"><span>🎯 ১ম</span></button>
                    <button type="button" onclick="quickSetAttempt(${oid}, 2, this)" class="h-8 rounded-lg text-[10px] font-bold border transition ${attempt === 2 ? 'bg-amber-500 text-white border-amber-500 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'}"><span>⚠️ ২য়</span></button>
                    <button type="button" onclick="quickSetAttempt(${oid}, 3, this)" class="h-8 rounded-lg text-[10px] font-bold border transition ${attempt >= 3 ? 'bg-rose-600 text-white border-rose-600 shadow-2xs' : 'bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 border-gray-200 dark:border-slate-700'}"><span>🚨 ৩য়+</span></button>
                </div>
            </div>
            <div class="p-2 rounded-xl border border-indigo-100 dark:border-slate-800 bg-indigo-50/30 dark:bg-slate-800/40 flex items-center gap-1.5">
                <div class="relative flex-1">
                    <label for="mob_rider_phone_${oid}" class="sr-only">রাইডারের মোবাইল নং #${oid}</label>
                    <i class="fas fa-motorcycle absolute left-2.5 top-2.5 text-indigo-500 text-[10px]"></i>
                    <input type="tel" id="mob_rider_phone_${oid}" name="mob_rider_phone_${oid}" autocomplete="tel" aria-label="Rider phone" value="${escapeHtml(riderPhone)}" onchange="saveRiderPhone(${oid}, this.value)" placeholder="রাইডারের মোবাইল নং..." data-i18n-placeholder="rider_phone_ph" class="w-full pl-7 pr-2 py-1.5 bg-white dark:bg-slate-800 border border-indigo-200 dark:border-slate-700 dark:text-slate-200 rounded-lg text-xs font-mono">
                </div>
                ${cleanRiderPhone ? `
                <a href="tel:${escapeHtml(cleanRiderPhone)}" class="h-8 w-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs shadow-2xs" title="রাইডারকে কল দিন"><i class="fas fa-phone-alt text-[10px]"></i></a>
                <button type="button" onclick="const u='https://api.whatsapp.com/send?phone=${escapeHtml(waRider)}&text=${encodeURIComponent('আসসালামু আলাইকুম রাইডার ভাই, পার্সেল #' + p.order_number + ' নিয়ে জরুরি কথা ছিল।')}'; if (/Android|iPhone|Mobile/i.test(navigator.userAgent)) { window.location.href = u; } else { window.open(u, '_blank'); }" class="h-8 w-8 rounded-lg bg-[#25D366] text-white flex items-center justify-center text-xs shadow-2xs cursor-pointer" title="রাইডারকে WhatsApp বার্তা দিন"><i class="fab fa-whatsapp text-sm"></i></button>
                ` : ''}
            </div>
            <label for="mob_parcel_note_${oid}" class="sr-only">অভ্যন্তরীণ নোট #${oid}</label>
            <input type="text" id="mob_parcel_note_${oid}" name="mob_parcel_note_${oid}" autocomplete="off" aria-label="Parcel note" value="${escapeHtml(p.notes || '')}" onchange="saveParcelNote(${oid}, this.value)" placeholder="নোট লিখুন..." data-i18n-placeholder="note_mobile_ph" class="w-full px-2.5 py-1.5 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 dark:text-slate-200 rounded-lg text-xs">
            ${cid ? `
            <div class="grid grid-cols-3 gap-1.5 pt-1 border-t border-gray-100 dark:border-slate-800">
                <button type="button" onclick="openDeliveryMsgModalByOrder(${oid})" class="h-9 rounded-xl bg-emerald-600 text-white font-bold text-xs flex items-center justify-center gap-1 shadow-2xs"><i class="fas fa-paper-plane text-[10px]"></i> <span data-i18n="msg_hub">মেসেজ</span></button>
                <button type="button" onclick="openLiveTrackingModal('${escapeJs(cid)}', '${escapeJs(p.courier_provider||'steadfast')}')" class="h-9 rounded-xl bg-blue-600 text-white font-bold text-xs flex items-center justify-center gap-1 shadow-2xs"><i class="fas fa-location-dot text-[11px]"></i> <span data-i18n="live_track">ট্র্যাক</span></button>
                <button type="button" onclick="copyToClipboard('${escapeJs(trackUrl)}', this)" class="h-9 rounded-xl bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-slate-300 border border-gray-200 dark:border-slate-700 font-bold text-xs flex items-center justify-center gap-1 shadow-2xs"><i class="fas fa-link text-[11px]"></i> <span data-i18n="copy_link">লিংক</span></button>
            </div>
            ` : `
            <div class="pt-1 border-t border-gray-100 dark:border-slate-800">
                <button type="button" onclick="quickDispatchSingle(${oid}, '${escapeJs(p.order_number)}', '${escapeJs(p.customer_name)}')" class="w-full h-9 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer"><i class="fas fa-paper-plane text-xs"></i> কুরিয়ার বুকিং দিন</button>
            </div>
            `}
        </div>`;
    }).join('');

    if (window.kbI18n) window.kbI18n.apply();
}
