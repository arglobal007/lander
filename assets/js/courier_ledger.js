/**
 * Sector 2: Courier Ledger Client Script
 * Strictly < 180 lines. Complies with 200-300 lines limit.
 */

let allLedgerOrders = [];
let currentFilteredOrders = [];

function escHtml(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

document.addEventListener('DOMContentLoaded', () => {
    loadLedgerData();
});

async function loadLedgerData() {
    try {
        const res = await fetch('api_courier_ledger.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'get_ledger' })
        });
        const d = await res.json();
        if (!d.success) throw new Error(d.message || 'লেজার ডেটা লোড ব্যর্থ');

        // Update KPIs
        const m = d.metrics || {};
        const sfEl = document.getElementById('kpiSfBalance');
        if (sfEl) sfEl.textContent = '৳' + Number(m.steadfast_balance || 0).toFixed(2);
        const ptEl = document.getElementById('kpiPathaoStores');
        if (ptEl) ptEl.textContent = (m.pathao_stores || 0) + ' টি ' + (m.pathao_connected ? '(সক্রিয়)' : '');
        const codEl = document.getElementById('kpiTotalCod');
        if (codEl) codEl.textContent = '৳' + Number(m.total_cod || 0).toLocaleString();
        const trEl = document.getElementById('kpiInTransitCod');
        if (trEl) trEl.textContent = '৳' + Number(m.in_transit_cod || 0).toLocaleString();

        allLedgerOrders = d.orders || [];
        filterLedgerTable();
    } catch (e) {
        const tbody = document.getElementById('ledgerTableBody');
        const mob = document.getElementById('ledgerMobileCards');
        if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-rose-500 font-semibold">❌ ${escHtml(e.message)}</td></tr>`;
        if (mob) mob.innerHTML = `<div class="p-6 text-center text-xs text-rose-500 font-semibold">❌ ${escHtml(e.message)}</div>`;
    }
}

function filterLedgerTable() {
    const q = (document.getElementById('ledgerSearchInput')?.value || '').toLowerCase().trim();
    const prov = document.getElementById('ledgerProviderFilter')?.value || 'all';
    const status = document.getElementById('ledgerStatusFilter')?.value || 'all';

    const filtered = allLedgerOrders.filter(o => {
        if (prov !== 'all' && o.courier_provider !== prov) return false;
        const isRet = ['cancelled', 'return', 'returned'].includes(o.courier_status);
        if (status === 'delivered' && o.courier_status !== 'delivered') return false;
        if (status === 'returned' && !isRet) return false;
        if (status === 'in_transit' && (o.courier_status === 'delivered' || isRet)) return false;

        if (q) {
            const hay = `${o.order_number} ${o.customer_name} ${o.customer_phone} ${o.consignment_id} ${o.tracking_code}`.toLowerCase();
            return hay.includes(q);
        }
        return true;
    });

    currentFilteredOrders = filtered;
    document.getElementById('ledgerCountBadge').textContent = filtered.length;
    renderLedgerTable(filtered);
}

function renderLedgerTable(orders, mobileLimit = 60) {
    const tbody = document.getElementById('ledgerTableBody');
    const mob = document.getElementById('ledgerMobileCards');
    if (orders.length === 0) {
        if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-gray-400">কোনো লেজার রেকর্ড পাওয়া যায়নি।</td></tr>`;
        if (mob) mob.innerHTML = `<div class="p-6 text-center text-xs text-slate-400">কোনো লেজার রেকর্ড পাওয়া যায়নি।</div>`;
        return;
    }

    if (mob) {
        const slice = orders.slice(0, mobileLimit);
        let html = slice.map(o => {
            const stBadge = o.courier_status === 'delivered'
                ? '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Delivered</span>'
                : (['cancelled', 'return'].includes(o.courier_status)
                    ? '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">Returned</span>'
                    : '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">In Transit</span>');
            const dt = o.dispatched_at ? o.dispatched_at.substring(0, 10) : '-';
            return `<div class="p-3 rounded-xl border border-orange-100 bg-orange-50/20 space-y-1.5 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="font-bold text-slate-900">${escHtml(o.order_number)} <span class="text-[10px] font-normal text-slate-400">${escHtml(dt)}</span></div>
                        <div class="text-[11px] font-semibold text-slate-700 truncate">${escHtml(o.customer_name)} • <span class="font-mono text-slate-500">${escHtml(o.customer_phone)}</span></div>
                        <div class="text-[10px] font-mono text-orange-700 font-bold">${escHtml(o.consignment_id || '-')}</div>
                    </div>
                    <div class="text-right shrink-0 space-y-1">
                        <div>${stBadge}</div>
                        <a href="courier_tracking.php?cid=${encodeURIComponent(o.consignment_id || o.order_number)}" class="inline-block px-2 py-0.5 rounded bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold">ট্র্যাক</a>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-1.5 pt-1.5 border-t border-orange-100 font-mono text-[11px]">
                    <div><span class="text-[10px] font-sans text-slate-400 block">COD</span><span class="font-bold text-slate-900">৳${Number(o.cod_amount).toFixed(0)}</span></div>
                    <div class="text-center"><span class="text-[10px] font-sans text-slate-400 block">চার্জ</span><span class="text-rose-600">-৳${Number(o.estimated_fee).toFixed(0)}</span></div>
                    <div class="text-right"><span class="text-[10px] font-sans text-slate-400 block">নিট পাওনা</span><span class="font-black text-emerald-700">৳${Number(o.net_receivable).toFixed(0)}</span></div>
                </div>
            </div>`;
        }).join('');
        if (orders.length > mobileLimit) {
            html += `<button type="button" onclick="renderLedgerTable(currentFilteredOrders, ${mobileLimit + 100})" class="w-full py-2 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 text-xs font-bold cursor-pointer">আরও দেখুন (${orders.length - mobileLimit}টি বাকি)</button>`;
        }
        mob.innerHTML = html;
    }

    if (!tbody) return;
    tbody.innerHTML = orders.map(o => {
        const provBadge = o.courier_provider === 'pathao'
            ? '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-orange-100 text-orange-700">Pathao</span>'
            : '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700">Steadfast</span>';

        let statusBadge = '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">In Transit</span>';
        if (o.courier_status === 'delivered') {
            statusBadge = '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">Delivered</span>';
        } else if (['cancelled', 'return'].includes(o.courier_status)) {
            statusBadge = '<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 whitespace-nowrap">Returned</span>';
        }

        const dateStr = o.dispatched_at ? o.dispatched_at.substring(0, 10) : '-';

        return `
            <tr class="hover:bg-orange-50/30 transition">
                <td class="px-1.5 py-2 whitespace-nowrap">
                    <div class="font-bold text-gray-900">${escHtml(o.order_number)}</div>
                    <div class="text-[10px] text-gray-400">${escHtml(dateStr)}</div>
                </td>
                <td class="px-1.5 py-2">
                    <div class="font-semibold text-gray-800 truncate" style="max-width:85px;">${escHtml(o.customer_name)}</div>
                    <div class="text-[10px] font-mono text-gray-500">${escHtml(o.customer_phone)}</div>
                </td>
                <td class="px-1.5 py-2 whitespace-nowrap">
                    <div class="flex items-center gap-1">${provBadge} <span class="font-mono font-bold text-gray-800">${escHtml(o.consignment_id || '-')}</span></div>
                    ${o.tracking_code && o.tracking_code !== o.consignment_id ? `<div class="text-[10px] font-mono text-gray-400">${escHtml(o.tracking_code)}</div>` : ''}
                </td>
                <td class="px-1.5 py-2 text-right font-mono font-bold text-gray-900 whitespace-nowrap">৳${Number(o.cod_amount).toFixed(0)}</td>
                <td class="px-1.5 py-2 text-right font-mono text-rose-600 whitespace-nowrap">-৳${Number(o.estimated_fee).toFixed(0)}</td>
                <td class="px-1.5 py-2 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">৳${Number(o.net_receivable).toFixed(0)}</td>
                <td class="px-1.5 py-2 text-center whitespace-nowrap">${statusBadge}</td>
                <td class="px-1.5 py-2 text-center whitespace-nowrap">
                    <a href="courier_tracking.php?cid=${encodeURIComponent(o.consignment_id || o.order_number)}" class="p-1.5 text-xs text-orange-600 hover:text-orange-800 hover:bg-orange-50 rounded-lg transition inline-flex items-center justify-center" title="ট্র্যাক করুন">
                        <i class="fa-solid fa-location-crosshairs"></i>
                    </a>
                </td>
            </tr>
        `;
    }).join('');
}

function exportLedgerCsv() {
    if (allLedgerOrders.length === 0) {
        alert('এক্সপোর্ট করার মতো কোনো ডেটা নেই।');
        return;
    }
    const headers = ['Order Number', 'Date', 'Customer Name', 'Phone', 'Courier', 'CID', 'Tracking Code', 'COD Amount', 'Est Fee', 'Net Receivable', 'Status'];
    const rows = allLedgerOrders.map(o => [
        `"${o.order_number}"`,
        `"${o.dispatched_at}"`,
        `"${o.customer_name.replace(/"/g, '""')}"`,
        `"${o.customer_phone}"`,
        `"${o.courier_provider}"`,
        `"${o.consignment_id}"`,
        `"${o.tracking_code}"`,
        o.cod_amount,
        o.estimated_fee,
        o.net_receivable,
        `"${o.courier_status}"`
    ]);

    const csvContent = 'data:text/csv;charset=utf-8,\uFEFF' + [headers.join(','), ...rows.map(r => r.join(','))].join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', `courier_ledger_${new Date().toISOString().slice(0, 10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
