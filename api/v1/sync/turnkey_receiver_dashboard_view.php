<?php
declare(strict_types=1);

/**
 * KhajuraBazar / MistyRani Live Sync - Turnkey Dashboard Visual View
 * Displays real-time live polling table for synced orders.
 * Strictly < 100 lines (Rule 3 compliant).
 */

if (isset($_GET['ajax_poll'])) {
    header('Content-Type: application/json; charset=utf-8');
    $rows = $pdo->query("SELECT * FROM synced_orders ORDER BY synced_at DESC LIMIT 50")->fetchAll();
    echo json_encode(['success' => true, 'orders' => $rows]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="bn" class="dark">
<head>
    <meta charset="UTF-8">
    <title>⚡ Live Sync Order Monitor - Target Project</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen p-4 sm:p-8 font-sans antialiased">
    <div class="max-w-6xl mx-auto">
        <header class="flex flex-wrap items-center justify-between pb-6 border-b border-slate-800 gap-4">
            <div>
                <h1 class="text-2xl font-black bg-gradient-to-r from-emerald-400 to-cyan-400 bg-clip-text text-transparent flex items-center gap-2">
                    <span>⚡</span> Live Synced Orders (Target Project)
                </h1>
                <p class="text-xs text-slate-400 mt-1">KhajuraBazar / MistyRani থেকে রিয়েল-টাইম ০-সেকেন্ড ইনস্ট্যান্ট লাইভ ডাটা স্ট্রিম</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-950/80 text-emerald-400 border border-emerald-500/30">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-ping"></span> Live Webhook Listening
                </span>
                <button onclick="loadOrders()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs text-slate-200 border border-slate-700 transition">🔄 Refresh</button>
            </div>
        </header>

        <div class="mt-6 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900/60 shadow-2xl">
            <table class="w-full text-left text-sm whitespace-nowrap">
                <thead class="bg-slate-950/80 text-xs font-bold uppercase tracking-wider text-slate-400 border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3.5">Order</th>
                        <th class="px-4 py-3.5">Store / Page</th>
                        <th class="px-4 py-3.5">Customer</th>
                        <th class="px-4 py-3.5">Phone</th>
                        <th class="px-4 py-3.5">Items</th>
                        <th class="px-4 py-3.5">Total COD</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Courier</th>
                        <th class="px-4 py-3.5">Live Sync Time</th>
                    </tr>
                </thead>
                <tbody id="orders-tbody" class="divide-y divide-slate-800/60 font-mono text-xs">
                    <tr><td colspan="9" class="px-4 py-8 text-center text-slate-500 font-sans">অর্ডারের জন্য অপেক্ষা করছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        async function loadOrders() {
            try {
                const res = await fetch('?view=1&ajax_poll=1');
                const data = await res.json();
                const tbody = document.getElementById('orders-tbody');
                if (!data.orders || data.orders.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="9" class="px-4 py-8 text-center text-slate-500 font-sans">এখনও কোনো অর্ডার আসেনি। KhajuraBazar-এ একটি টেস্ট অর্ডার করুন!</td></tr>';
                    return;
                }
                tbody.innerHTML = data.orders.map(o => {
                    let itemsText = '-';
                    try {
                        const items = JSON.parse(o.items_json || '[]');
                        itemsText = items.map(i => `${i.product_name} (${i.quantity}pc)`).join(', ');
                    } catch(e) {}
                    return `
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-4 py-3 font-bold text-emerald-400">${o.order_number || ('#' + o.order_id)}</td>
                        <td class="px-4 py-3 font-sans text-slate-300">${o.store_name || '-'}</td>
                        <td class="px-4 py-3 font-sans font-medium text-white">${o.customer_name || '-'}</td>
                        <td class="px-4 py-3 text-cyan-300 font-semibold">${o.customer_phone || '-'}</td>
                        <td class="px-4 py-3 font-sans text-slate-300 max-w-xs truncate" title="${itemsText}">${itemsText}</td>
                        <td class="px-4 py-3 font-bold text-amber-300">৳${parseFloat(o.total_amount).toFixed(2)}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded text-[10px] uppercase font-bold bg-indigo-950 text-indigo-300 border border-indigo-500/30">${o.status}</span></td>
                        <td class="px-4 py-3 text-slate-300">${o.consignment_id ? ('<span class="text-emerald-400 font-bold">' + o.courier_provider + '</span>: ' + o.consignment_id) : '<span class="text-slate-500">Unbooked</span>'}</td>
                        <td class="px-4 py-3 text-slate-400 font-sans text-[11px]">${o.synced_at}</td>
                    </tr>`;
                }).join('');
            } catch(e) { console.error('Poll error', e); }
        }
        loadOrders();
        setInterval(loadOrders, 3000);
    </script>
</body>
</html>
