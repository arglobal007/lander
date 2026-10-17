/**
 * Sector 2: Courier Ledger Client Script
 * Strictly < 180 lines. Complies with 200-300 lines limit.
 */

let allLedgerOrders = [];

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
        document.getElementById('kpiSfBalance').textContent = '৳' + Number(m.steadfast_balance || 0).toFixed(2);
        document.getElementById('kpiPathaoStores').textContent = (m.pathao_stores || 0) + ' টি ' + (m.pathao_connected ? '(সক্রিয়)' : '');
        document.getElementById('kpiTotalCod').textContent = '৳' + Number(m.total_cod || 0).toLocaleString();
        document.getElementById('kpiInTransitCod').textContent = '৳' + Number(m.in_transit_cod || 0).toLocaleString();

        allLedgerOrders = d.orders || [];
        filterLedgerTable();
    } catch (e) {
        document.getElementById('ledgerTableBody').innerHTML = `
            <tr><td colspan="8" class="p-6 text-center text-rose-500 font-semibold">❌ ${e.message}</td></tr>
        `;
    }
}

function filterLedgerTable() {
    const q = (document.getElementById('ledgerSearchInput')?.value || '').toLowerCase().trim();
    const prov = document.getElementById('ledgerProviderFilter')?.value || 'all';
    const status = document.getElementById('ledgerStatusFilter')?.value || 'all';

    const filtered = allLedgerOrders.filter(o => {
        if (prov !== 'all' && o.courier_provider !== prov) return false;
        if (status === 'delivered' && o.courier_status !== 'delivered') return false;
        if (status === 'in_transit' && o.courier_status === 'delivered') return false;

        if (q) {
            const hay = `${o.order_number} ${o.customer_name} ${o.customer_phone} ${o.consignment_id} ${o.tracking_code}`.toLowerCase();
            return hay.includes(q);
        }
        return true;
    });

    document.getElementById('ledgerCountBadge').textContent = filtered.length;
    renderLedgerTable(filtered);
}

function renderLedgerTable(orders) {
    const tbody = document.getElementById('ledgerTableBody');
    if (orders.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-gray-400">কোনো লেজার রেকর্ড পাওয়া যায়নি।</td></tr>`;
        return;
    }

    tbody.innerHTML = orders.map(o => {
        const provBadge = o.courier_provider === 'pathao'
            ? '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">Pathao</span>'
            : '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-orange-100 text-orange-700">Steadfast</span>';

        let statusBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-700">In Transit</span>';
        if (o.courier_status === 'delivered') {
            statusBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">Delivered</span>';
        } else if (['cancelled', 'return'].includes(o.courier_status)) {
            statusBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800">Returned</span>';
        }

        const dateStr = o.dispatched_at ? o.dispatched_at.substring(0, 16) : '-';

        return `
            <tr class="hover:bg-gray-50/80 transition">
                <td class="p-3">
                    <div class="font-bold text-gray-900">${o.order_number}</div>
                    <div class="text-[10px] text-gray-400">${dateStr}</div>
                </td>
                <td class="p-3">
                    <div class="font-semibold text-gray-800">${o.customer_name}</div>
                    <div class="text-[11px] font-mono text-gray-500">${o.customer_phone}</div>
                </td>
                <td class="p-3">
                    <div class="flex items-center gap-1.5">${provBadge} <span class="font-mono font-bold text-gray-800">${o.consignment_id || '-'}</span></div>
                    <div class="text-[10px] font-mono text-gray-400">${o.tracking_code || ''}</div>
                </td>
                <td class="p-3 text-right font-mono font-bold text-gray-900">৳${Number(o.cod_amount).toFixed(2)}</td>
                <td class="p-3 text-right font-mono text-rose-600">-৳${Number(o.estimated_fee).toFixed(2)}</td>
                <td class="p-3 text-right font-mono font-bold text-emerald-700">৳${Number(o.net_receivable).toFixed(2)}</td>
                <td class="p-3 text-center">${statusBadge}</td>
                <td class="p-3 text-center">
                    <a href="courier_tracking.php?cid=${encodeURIComponent(o.consignment_id || o.order_number)}" class="p-1.5 text-xs text-orange-600 hover:text-orange-800 hover:bg-orange-50 rounded-lg transition" title="ট্র্যাক করুন">
                        <i class="fa-solid fa-radar"></i>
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
