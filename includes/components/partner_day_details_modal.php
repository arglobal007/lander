<?php
declare(strict_types=1);
/**
 * Shared Modal: Partner Day Drill-Down Details (Staff, Parcels, Dollars & Rate)
 * Pure Crisp White & Orange Theme (High-Contrast Light UI, Rule 3 & 4 Compliant).
 */
$padLeft = (strpos($_SERVER['PHP_SELF'] ?? '', '/employee/') !== false) ? 'lg:pl-68' : '';
?>
<div id="partner-day-modal" class="fixed inset-0 z-[100] hidden bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5 <?= $padLeft ?>">
    <div class="bg-white text-slate-900 rounded-3xl border-2 border-orange-200 shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-orange-100 bg-orange-50/80">
            <div>
                <h3 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                    <span class="w-8 h-8 rounded-xl bg-orange-600 text-white flex items-center justify-center text-sm shadow-xs">
                        <i class="fa-solid fa-magnifying-glass-chart"></i>
                    </span>
                    <span id="pdm-title">দৈনিক বিস্তারিত হিসাব</span>
                </h3>
                <p class="text-xs text-slate-600 font-medium mt-0.5" id="pdm-subtitle">কর্মীভিত্তিক পার্সেল, ডলার ও এক্সচেঞ্জ রেট বিবরণী</p>
            </div>
            <button type="button" onclick="closePartnerDayModal()" class="w-9 h-9 rounded-full bg-white hover:bg-orange-600 text-slate-700 hover:text-white border border-orange-200 flex items-center justify-center text-lg font-black transition cursor-pointer shadow-xs">&times;</button>
        </div>

        <div id="pdm-body" class="p-4 sm:p-5 overflow-y-auto space-y-5 text-xs bg-white text-slate-800">
            <div class="text-center py-10 text-slate-500"><i class="fa-solid fa-spinner fa-spin mr-2 text-orange-600"></i>লোড হচ্ছে...</div>
        </div>
    </div>
</div>

<script>
function closePartnerDayModal() {
    document.getElementById('partner-day-modal')?.classList.add('hidden');
}

async function openPartnerDayDetails(dateStr, partnerId) {
    const modal = document.getElementById('partner-day-modal');
    const body = document.getElementById('pdm-body');
    const title = document.getElementById('pdm-title');
    if (!modal || !body) return;

    title.textContent = `${dateStr} — দৈনিক বিস্তারিত হিসাব`;
    body.innerHTML = '<div class="text-center py-10 text-slate-500 font-bold"><i class="fa-solid fa-spinner fa-spin mr-2 text-orange-600"></i>তথ্য লোড হচ্ছে...</div>';
    modal.classList.remove('hidden');

    try {
        const res = await fetch(`../api/api_partner_day_details.php?date=${encodeURIComponent(dateStr)}&employee_id=${encodeURIComponent(partnerId)}`);
        const data = await res.json();
        if (!data.success) throw new Error(data.message || 'লোড করতে ব্যর্থ হয়েছে');

        const esc = (s) => String(s || '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const fmt = (n) => Number(n || 0).toLocaleString('en-IN');
        const fmtDec = (n) => Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        // 1. Staff summary cards (White & Orange)
        let html = '<div><h4 class="font-black text-slate-900 mb-2.5 flex items-center gap-1.5"><i class="fa-solid fa-users text-orange-600"></i> কর্মীভিত্তিক অর্ডার ও ডিসপ্যাচ সারসংক্ষেপ</h4>';
        if (!data.staff_summary.length) {
            html += '<p class="text-slate-500">কোনো অর্ডার নেই।</p>';
        } else {
            html += '<div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">' + data.staff_summary.map(s => `
                <div class="p-3.5 rounded-2xl bg-orange-50/60 border border-orange-200">
                    <div class="font-black text-sm text-slate-900">${esc(s.emp_name)}</div>
                    <div class="text-[11px] text-slate-700 mt-1">
                        মোট: <b class="text-slate-900">${s.total_orders}</b> | ডিসপ্যাচ: <b class="text-orange-700">${s.dispatched}</b> | ডেলি: <b class="text-emerald-700">${s.delivered}</b> | রিটার্ন: <b class="text-rose-600">${s.returned}</b>
                    </div>
                    <div class="text-[11px] font-mono font-bold text-slate-700 mt-1">মোট COD: ৳${fmt(s.total_cod)}</div>
                </div>`).join('') + '</div>';
        }
        html += '</div>';

        // 2. Spends & Exchange Rate table (Crisp White + Orange Header)
        html += '<div><h4 class="font-black text-slate-900 mb-2.5 flex items-center gap-1.5"><i class="fa-solid fa-dollar-sign text-orange-600"></i> অ্যাড স্পেন্ড, ডলার ও ডলার রেট</h4>';
        if (!data.spends.length) {
            html += '<p class="text-slate-500">এই তারিখে কোনো অ্যাড স্পেন্ড এন্ট্রি নেই।</p>';
        } else {
            html += `<div class="overflow-x-auto rounded-2xl border border-orange-200 bg-white"><table class="w-full text-left text-xs text-slate-800">
                <thead class="bg-orange-50 text-[11px] uppercase text-orange-900 border-b border-orange-200"><tr>
                    <th class="p-2.5 font-black">কর্মী</th><th class="p-2.5 font-black">চ্যানেল / ক্যাম্পেইন</th><th class="p-2.5 font-black">USD ($)</th><th class="p-2.5 font-black">ডলার রেট</th><th class="p-2.5 font-black text-right">মোট টাকা (৳)</th>
                </tr></thead><tbody class="divide-y divide-orange-100 bg-white">` +
                data.spends.map(sp => `<tr class="hover:bg-orange-50/40">
                    <td class="p-2.5 font-bold text-slate-900 whitespace-nowrap">${esc(sp.emp_name)}</td>
                    <td class="p-2.5"><div class="font-bold text-slate-900">${esc(sp.channel_name || sp.campaign_name)}</div><div class="text-[11px] text-slate-600 mt-0.5">${esc(sp.notes)}</div></td>
                    <td class="p-2.5 font-mono font-black text-orange-700 whitespace-nowrap">$${Number(sp.amount_usd).toFixed(2)}</td>
                    <td class="p-2.5 font-mono font-bold text-slate-700 whitespace-nowrap">৳${Number(sp.exchange_rate || 135).toFixed(2)}</td>
                    <td class="p-2.5 font-mono font-black text-slate-900 text-right whitespace-nowrap">৳${fmtDec(sp.amount_bdt)}</td>
                </tr>`).join('') + '</tbody></table></div>';
        }
        html += '</div>';

        // 3. Orders list (Crisp White + Orange Header + Semantic Status Pills)
        const statusCls = (st) => {
            const s = String(st || '').toLowerCase();
            if (s === 'delivered' || s === 'complete' || s === 'completed') return 'bg-emerald-100 text-emerald-800';
            if (s === 'returned') return 'bg-rose-100 text-rose-800';
            if (s === 'canceled' || s === 'cancelled') return 'bg-slate-200 text-slate-700';
            return 'bg-orange-100 text-orange-800';
        };
        html += `<div><h4 class="font-black text-slate-900 mb-2.5 flex items-center gap-1.5"><i class="fa-solid fa-box text-orange-600"></i> পার্সেলের তালিকা (${data.orders.length}টি)</h4>`;
        if (!data.orders.length) {
            html += '<p class="text-slate-500">কোনো অর্ডার পাওয়া যায়নি।</p>';
        } else {
            html += `<div class="overflow-x-auto max-h-72 rounded-2xl border border-orange-200 bg-white"><table class="w-full text-left text-xs text-slate-800">
                <thead class="bg-orange-50 text-[11px] uppercase text-orange-900 sticky top-0 border-b border-orange-200"><tr>
                    <th class="p-2.5 font-black">অর্ডার #</th><th class="p-2.5 font-black">কাস্টমার ও ফোন</th><th class="p-2.5 font-black">কর্মী</th><th class="p-2.5 font-black">পণ্য</th><th class="p-2.5 font-black">স্ট্যাটাস</th><th class="p-2.5 font-black text-right">COD / ফি</th>
                </tr></thead><tbody class="divide-y divide-slate-100 bg-white">` +
                data.orders.map(o => `<tr class="hover:bg-orange-50/40">
                    <td class="p-2.5 font-mono font-bold text-slate-900 whitespace-nowrap">${esc(o.order_number)}</td>
                    <td class="p-2.5"><div class="font-bold text-slate-900">${esc(o.customer_name)}</div><div class="text-[11px] text-slate-600 font-mono">${esc(o.customer_phone)}</div></td>
                    <td class="p-2.5 font-bold text-slate-800 whitespace-nowrap">${esc(o.emp_name)}</td>
                    <td class="p-2.5 text-[11px] text-slate-700 max-w-[200px] truncate" title="${esc(o.items_summary)}">${esc(o.items_summary || '-')}</td>
                    <td class="p-2.5"><span class="px-2 py-0.5 rounded-lg ${statusCls(o.status)} font-bold text-[10px] uppercase">${esc(o.status)}</span></td>
                    <td class="p-2.5 text-right font-mono font-bold text-slate-900 whitespace-nowrap">৳${fmt(o.total_amount)} <span class="text-[10px] text-slate-500 block font-normal">ফি: ৳${fmt(o.courier_fee)}</span></td>
                </tr>`).join('') + '</tbody></table></div>';
        }
        html += '</div>';

        body.innerHTML = html;
    } catch (err) {
        body.innerHTML = `<div class="p-6 text-center text-rose-600 font-bold">${err.message}</div>`;
    }
}
</script>
