/**
 * Duplicate & Lifetime Orders Comparison Modal Engine
 * FAANG-grade client module. Strictly < 200 lines.
 */

function openDuplicateHistoryModal(phone, currentOrderId = 0) {
    const modal = document.getElementById('duplicateHistoryModal');
    if (!modal) return;

    const container = document.getElementById('dupeHistoryCardsContainer');
    const subTitle = document.getElementById('dupeModalCustomerSub');
    const countBadge = document.getElementById('dupeModalCountBadge');
    const notice = document.getElementById('dupeModalSummaryNotice');

    if (subTitle) subTitle.textContent = `গ্রাহক মোবাইল: ${phone}`;
    if (countBadge) countBadge.textContent = '...';
    if (notice) notice.textContent = 'ডাটাবেজ থেকে অর্ডার হিস্ট্রি খোঁজা হচ্ছে...';

    if (container) {
        container.innerHTML = `
            <div class="py-12 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 text-amber-500"></i>
                <p class="font-bold">ডাটাবেজ থেকে সকল অর্ডার অডিট করা হচ্ছে...</p>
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
            if (container) {
                container.innerHTML = `<div class="p-6 text-center text-rose-600 bg-rose-50 rounded-xl font-bold">${d.message || 'অর্ডার হিস্ট্রি লোড করা যায়নি।'}</div>`;
            }
            return;
        }

        const orders = d.orders || [];
        const summary = d.summary || {};

        if (countBadge) countBadge.textContent = `${orders.length}টি অর্ডার`;
        if (notice) {
            notice.textContent = `এই নম্বরে মোট ${orders.length}টি অর্ডার রেকর্ড পাওয়া গেছে (${summary.active_orders || 0}টি সক্রিয়/চলমান)।`;
        }

        if (!orders.length) {
            if (container) {
                container.innerHTML = `<div class="p-6 text-center text-slate-500 bg-white rounded-xl">কোনো অর্ডার রেকর্ড পাওয়া যায়নি।</div>`;
            }
            return;
        }

        renderDuplicateHistoryCards(orders, container);
    })
    .catch(err => {
        if (container) {
            container.innerHTML = `<div class="p-6 text-center text-rose-600 bg-rose-50 rounded-xl font-bold">সার্ভার যোগাযোগে সমস্যা হয়েছে। আবার চেষ্টা করুন।</div>`;
        }
    });
}

function closeDuplicateHistoryModal() {
    const modal = document.getElementById('duplicateHistoryModal');
    if (modal) modal.classList.add('hidden');
}

function renderDuplicateHistoryCards(orders, container) {
    if (!container) return;

    const statusBadges = {
        'processing': 'bg-blue-100 text-blue-800 border-blue-200',
        'pending': 'bg-amber-100 text-amber-800 border-amber-200',
        'on_hold': 'bg-orange-100 text-orange-800 border-orange-200',
        'courier': 'bg-indigo-100 text-indigo-800 border-indigo-200',
        'shipped': 'bg-indigo-100 text-indigo-800 border-indigo-200',
        'delivered': 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'cancelled': 'bg-rose-100 text-rose-800 border-rose-200',
        'returned': 'bg-rose-100 text-rose-800 border-rose-200',
    };

    const html = orders.map((ord, idx) => {
        const isCurrent = Boolean(ord.is_current);
        const cardBorder = isCurrent 
            ? 'border-2 border-emerald-500 bg-emerald-50/20 shadow-sm' 
            : 'border border-slate-200 bg-white shadow-2xs';

        const orderTypeBadge = isCurrent
            ? `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white flex items-center gap-1 shadow-xs"><i class="fa-solid fa-circle-check"></i> চলতি অর্ডার (Current)</span>`
            : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200 flex items-center gap-1"><i class="fa-solid fa-clock-rotate-left"></i> পূর্ববর্তী অর্ডার (Previous #${idx})</span>`;

        const stCls = statusBadges[ord.status] || 'bg-slate-100 text-slate-800 border-slate-200';
        const formattedAmount = '৳' + Number(ord.total_amount || 0).toLocaleString();

        return `
            <div class="rounded-xl p-3.5 sm:p-4 transition duration-150 ${cardBorder}">
                <!-- Top Row: Badges, Order Number, Date -->
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 mb-2.5 border-b border-slate-100">
                    <div class="flex items-center gap-2 flex-wrap">
                        ${orderTypeBadge}
                        <span class="font-mono font-extrabold text-slate-900 text-xs">#${ord.order_number}</span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold border ${stCls} capitalize">${ord.status}</span>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            <i class="fa-solid fa-store mr-1"></i>${ord.store_name}
                        </span>
                    </div>
                    <div class="text-[11px] text-slate-500 flex items-center gap-1 font-medium">
                        <i class="fa-regular fa-calendar-days text-slate-400"></i> ${ord.order_date || 'তারিখ অপ্রাপ্য'}
                    </div>
                </div>

                <!-- Middle Grid: Customer, Product, Amount -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs mb-3">
                    <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase">গ্রাহকের নাম ও ফোন</p>
                        <p class="font-extrabold text-slate-900 text-xs mt-0.5">${ord.customer_name || 'নাম নেই'}</p>
                        <p class="font-mono text-slate-600 text-[11px] font-bold mt-0.5">${ord.customer_phone}</p>
                    </div>

                    <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-100">
                        <p class="text-[10px] font-bold text-slate-400 uppercase">অর্ডারকৃত পণ্য</p>
                        <p class="font-bold text-slate-800 text-xs mt-0.5 leading-snug">${ord.product_summary}</p>
                        <p class="text-[10px] text-slate-500 mt-1">ল্যান্ডিং: ${ord.landing_title}</p>
                    </div>

                    <div class="bg-slate-50/80 p-2.5 rounded-lg border border-slate-100 flex flex-col justify-between">
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase">মোট বিল (Amount)</p>
                            <p class="font-black text-rose-600 text-sm mt-0.5">${formattedAmount}</p>
                        </div>
                        <p class="text-[10px] text-slate-500 font-medium">এমপ্লয়ী: ${ord.assigned_employee_name}</p>
                    </div>
                </div>

                <!-- Address & Actions Bar -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px]">
                    <div class="flex items-start gap-1.5 text-slate-700 max-w-md">
                        <i class="fa-solid fa-location-dot text-rose-500 mt-0.5 shrink-0"></i>
                        <span class="leading-relaxed font-medium">${ord.shipping_address || 'ঠিকানা দেওয়া হয়নি'}</span>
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
            </div>
        `;
    }).join('');

    container.innerHTML = html;
}

// Global modal dismiss on ESC key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeDuplicateHistoryModal();
});
