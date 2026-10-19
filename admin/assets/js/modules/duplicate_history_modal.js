/**
 * Duplicate & Lifetime Orders Comparison Modal Engine
 * FAANG-grade client module with Logistics Audit & Smart Decision Advisor.
 * Strictly 200-300 lines (Rule 3).
 * 
 * @version 3.454.0
 */

function openDuplicateHistoryModal(phone, currentOrderId = 0) {
    const modal = document.getElementById('duplicateHistoryModal');
    if (!modal) return;

    const container = document.getElementById('dupeHistoryCardsContainer');
    const subTitle = document.getElementById('dupeModalCustomerSub');
    const countBadge = document.getElementById('dupeModalCountBadge');
    const notice = document.getElementById('dupeModalSummaryNotice');
    const decisionBanner = document.getElementById('dupeSmartDecisionBanner');

    if (subTitle) subTitle.textContent = `গ্রাহক মোবাইল: ${phone}`;
    if (countBadge) countBadge.textContent = '...';
    if (notice) notice.textContent = 'ডাটাবেজ থেকে অর্ডার হিস্ট্রি খোঁজা হচ্ছে...';
    if (decisionBanner) { decisionBanner.className = 'hidden'; decisionBanner.innerHTML = ''; }

    if (container) {
        container.innerHTML = `
            <div class="py-12 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 text-amber-500"></i>
                <p class="font-bold">ডাটাবেজ থেকে সকল অর্ডার ও কুরিয়ার হিস্ট্রি অডিট করা হচ্ছে...</p>
            </div>
        `;
    }

    modal.classList.remove('hidden');

    fetch('orders_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'duplicate_history', phone: phone, order_id: Number(currentOrderId) })
    })
    .then(r => r.json())
    .then(d => {
        if (!d.success) {
            if (container) container.innerHTML = `<div class="p-6 text-center text-rose-600 bg-rose-50 rounded-xl font-bold">${d.message || 'অর্ডার হিস্ট্রি লোড করা যায়নি।'}</div>`;
            return;
        }

        const orders = d.orders || [];
        const summary = d.summary || {};

        if (countBadge) countBadge.textContent = `${orders.length}টি অর্ডার`;
        if (notice) notice.textContent = `এই নম্বরে মোট ${orders.length}টি অর্ডার রেকর্ড পাওয়া গেছে (${summary.active_orders || 0}টি সক্রিয়/চলমান)।`;

        if (d.decision_guide) renderDupeDecisionBanner(d.decision_guide);

        if (!orders.length) {
            if (container) container.innerHTML = `<div class="p-6 text-center text-slate-500 bg-white rounded-xl">কোনো অর্ডার রেকর্ড পাওয়া যায়নি।</div>`;
            return;
        }

        renderDuplicateHistoryCards(orders, container);
    })
    .catch(() => {
        if (container) container.innerHTML = `<div class="p-6 text-center text-rose-600 bg-rose-50 rounded-xl font-bold">সার্ভার যোগাযোগে সমস্যা হয়েছে। আবার চেষ্টা করুন।</div>`;
    });
}

function closeDuplicateHistoryModal() {
    const modal = document.getElementById('duplicateHistoryModal');
    if (modal) modal.classList.add('hidden');
}

function renderDupeDecisionBanner(guide) {
    const banner = document.getElementById('dupeSmartDecisionBanner');
    if (!banner || !guide) return;

    const themeMap = {
        rose: { box: 'bg-rose-50 border-rose-200 text-rose-950', badge: 'bg-rose-600 text-white', icon: 'fa-triangle-exclamation text-rose-600 bg-rose-100' },
        emerald: { box: 'bg-emerald-50 border-emerald-200 text-emerald-950', badge: 'bg-emerald-600 text-white', icon: 'fa-circle-check text-emerald-600 bg-emerald-100' },
        blue: { box: 'bg-blue-50 border-blue-200 text-blue-950', badge: 'bg-blue-600 text-white', icon: 'fa-box-open text-blue-600 bg-blue-100' },
        amber: { box: 'bg-amber-50 border-amber-200 text-amber-950', badge: 'bg-amber-600 text-white', icon: 'fa-clipboard-question text-amber-600 bg-amber-100' }
    };
    const t = themeMap[guide.theme] || themeMap.amber;

    banner.className = `px-4 py-3 border-b flex items-start gap-3 transition-all duration-200 shrink-0 ${t.box}`;
    banner.innerHTML = `
        <div class="w-8 h-8 rounded-xl ${t.icon} flex items-center justify-center shrink-0 mt-0.5 shadow-2xs">
            <i class="fa-solid ${guide.icon || 'fa-bell'} text-sm"></i>
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black ${t.badge} shadow-2xs">${guide.badge || 'পরামর্শ'}</span>
                <h4 class="font-extrabold text-xs text-slate-900 leading-snug">${guide.title}</h4>
            </div>
            <p class="mt-1 text-[11px] leading-relaxed font-medium text-slate-700">${guide.message}</p>
        </div>
    `;
}

function renderDuplicateHistoryCards(orders, container) {
    if (!container) return;

    const statusBadges = {
        processing: 'bg-blue-100 text-blue-800 border-blue-200',
        pending: 'bg-amber-100 text-amber-800 border-amber-200',
        on_hold: 'bg-orange-100 text-orange-800 border-orange-200',
        courier: 'bg-indigo-100 text-indigo-800 border-indigo-200',
        shipped: 'bg-indigo-100 text-indigo-800 border-indigo-200',
        delivered: 'bg-emerald-100 text-emerald-800 border-emerald-200',
        cancelled: 'bg-rose-100 text-rose-800 border-rose-200',
        returned: 'bg-rose-100 text-rose-800 border-rose-200'
    };

    const courierBadges = {
        delivered: 'bg-emerald-100 text-emerald-800 border-emerald-300',
        delivery_complete: 'bg-emerald-100 text-emerald-800 border-emerald-300',
        in_transit: 'bg-indigo-100 text-indigo-800 border-indigo-300',
        picked: 'bg-sky-100 text-sky-800 border-sky-300',
        delivering: 'bg-purple-100 text-purple-800 border-purple-300',
        in_review: 'bg-amber-100 text-amber-800 border-amber-300',
        cancelled: 'bg-rose-100 text-rose-800 border-rose-300',
        returned: 'bg-rose-100 text-rose-800 border-rose-300'
    };

    const esc = (txt) => {
        const d = document.createElement('div');
        d.textContent = txt || '';
        return d.innerHTML;
    };

    const html = orders.map((ord, idx) => {
        const isCurrent = Boolean(ord.is_current);
        const cardBorder = isCurrent ? 'border-2 border-emerald-500 bg-emerald-50/20 shadow-sm' : 'border border-slate-200 bg-white shadow-2xs';
        const orderTypeBadge = isCurrent
            ? `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white flex items-center gap-1 shadow-xs"><i class="fa-solid fa-circle-check"></i> চলতি অর্ডার (Current)</span>`
            : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 flex items-center gap-1"><i class="fa-solid fa-clock-rotate-left"></i> পূর্ববর্তী অর্ডার (Previous #${idx})</span>`;

        const stCls = statusBadges[ord.status] || 'bg-slate-100 text-slate-800 border-slate-200';
        const formattedAmount = '৳' + Number(ord.total_amount || 0).toLocaleString();

        let logisticsHtml = '';
        if (ord.is_courier_booked) {
            const cNorm = (ord.courier_status || '').toLowerCase().replace(/[\s-]+/g, '_');
            const cStCls = courierBadges[cNorm] || 'bg-slate-100 text-slate-800 border-slate-200';
            const cProv = (ord.courier_provider || 'courier').toUpperCase();
            logisticsHtml = `
                <div class="p-2.5 rounded-xl bg-indigo-50/50 border border-indigo-100 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-indigo-600 text-white flex items-center gap-1">
                            <i class="fa-solid fa-paper-plane text-[9px]"></i> ${cProv}
                        </span>
                        <span class="font-mono text-[11px] font-bold text-slate-800">CID: #${esc(ord.consignment_id)}</span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold border ${cStCls}">${esc(ord.courier_status || 'বুকিং হয়েছে')}</span>
                    </div>
                    <button type="button" onclick="closeDuplicateHistoryModal(); if(window.OrdersHub?.openCourierTrackingModal) window.OrdersHub.openCourierTrackingModal(${ord.id});" class="px-2 py-0.5 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-extrabold shadow-2xs transition flex items-center gap-1 cursor-pointer">
                        <i class="fa-solid fa-truck-fast text-[9px]"></i> লাইভ ট্র্যাক
                    </button>
                </div>`;
        } else {
            logisticsHtml = `
                <div class="p-2 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-[11px]">
                    <div class="flex items-center gap-1.5 text-slate-600 font-medium">
                        <i class="fa-solid fa-box text-slate-400"></i>
                        <span>কুরিয়ার স্ট্যাটাস:</span>
                        <span class="font-bold text-slate-800">কুরিয়ারে বুকিং দেওয়া হয়নি (Unbooked)</span>
                    </div>
                    <span class="text-[10px] text-amber-700 bg-amber-50 px-2 py-0.5 rounded font-bold border border-amber-200/80">পার্সেল গোডাউনে আছে</span>
                </div>`;
        }

        let notesHtml = '';
        if (ord.latest_note && ord.latest_note.note) {
            notesHtml = `
                <div class="mt-2.5 p-2.5 rounded-xl bg-amber-50/70 border border-amber-200/80 text-[11px]">
                    <div class="flex items-center justify-between gap-1 text-[10px] pb-1 border-b border-amber-200/60 font-bold">
                        <span class="text-amber-900 flex items-center gap-1"><i class="fa-regular fa-clipboard text-amber-600"></i> কর্মী নোট ও কারণ</span>
                        <span class="text-slate-500 font-mono font-medium">${esc(ord.latest_note.created_at || '')}</span>
                    </div>
                    <p class="mt-1 font-semibold text-slate-800 leading-snug">${esc(ord.latest_note.note)}</p>
                </div>`;
        } else if (ord.status === 'on_hold') {
            notesHtml = `
                <div class="mt-2.5 p-2 rounded-xl bg-orange-50 border border-orange-200 text-[11px] flex items-center gap-2 text-orange-900 font-medium">
                    <i class="fa-solid fa-pause-circle text-orange-600"></i>
                    <span>অর্ডারটি অন-হোল্ডে রাখা আছে (নির্দিষ্ট কোনো নোট দেওয়া হয়নি)।</span>
                </div>`;
        }

        return `
            <div class="rounded-xl p-3.5 sm:p-4 transition duration-150 ${cardBorder}">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-100">
                    <div class="flex items-center gap-2 flex-wrap">
                        ${orderTypeBadge}
                        <span class="font-mono font-extrabold text-slate-900 text-xs">#${esc(ord.order_number)}</span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold border ${stCls} capitalize">${esc(ord.status)}</span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            <i class="fa-solid fa-store mr-1"></i>${esc(ord.store_name)}
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-500 flex items-center gap-1 font-medium">
                        <i class="fa-regular fa-calendar-days text-slate-400"></i> ${esc(ord.order_date || 'তারিখ অপ্রাপ্য')}
                    </div>
                </div>

                <div class="mb-2.5">${logisticsHtml}</div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs mb-2.5">
                    <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase">গ্রাহকের নাম ও ফোন</p>
                        <p class="font-extrabold text-slate-900 text-xs mt-0.5">${esc(ord.customer_name || 'নাম নেই')}</p>
                        <p class="font-mono text-slate-600 text-[11px] font-bold mt-0.5">${esc(ord.customer_phone)}</p>
                    </div>
                    <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase">অর্ডারকৃত পণ্য</p>
                        <p class="font-bold text-slate-800 text-xs mt-0.5 leading-snug">${esc(ord.product_summary)}</p>
                        <p class="text-[10px] text-slate-500 mt-1">ল্যান্ডিং: ${esc(ord.landing_title)}</p>
                    </div>
                    <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-100 flex flex-col justify-between">
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase">মোট বিল (Amount)</p>
                            <p class="font-black text-rose-600 text-sm mt-0.5">${formattedAmount}</p>
                        </div>
                        <p class="text-[10px] text-slate-500 font-medium">এমপ্লয়ী: ${esc(ord.assigned_employee_name)}</p>
                    </div>
                </div>

                ${notesHtml}

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2.5 mt-2.5 border-t border-slate-100 text-[11px]">
                    <div class="flex items-start gap-1.5 text-slate-700 max-w-md">
                        <i class="fa-solid fa-location-dot text-rose-500 mt-0.5 shrink-0"></i>
                        <span class="leading-relaxed font-medium">${esc(ord.shipping_address || 'ঠিকানা দেওয়া হয়নি')}</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0 mt-1 sm:mt-0">
                        <a href="invoice.php?id=${ord.id}" target="_blank" class="px-2.5 py-1 bg-white hover:bg-slate-50 text-indigo-700 font-bold rounded-lg border border-indigo-200 shadow-2xs transition flex items-center gap-1">
                            <i class="fa-solid fa-receipt text-[10px]"></i> ইনভয়েস
                        </a>
                        <button type="button" onclick="closeDuplicateHistoryModal(); if (typeof window.openOrderEditModal === 'function') { window.openOrderEditModal(${ord.id}); }" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-lg transition shadow-2xs flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-pen-to-square text-[10px]"></i> বিস্তারিত
                        </button>
                    </div>
                </div>
            </div>`;
    }).join('');

    container.innerHTML = html;
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeDuplicateHistoryModal();
});
