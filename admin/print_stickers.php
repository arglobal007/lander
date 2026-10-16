<?php
declare(strict_types=1);

/**
 * Enterprise A4 12-Up Cutting-Friendly Sticker Sheet (Print & PDF)
 * Formatted for standard A4 paper: exactly 12 stickers (3 columns × 4 rows) per sheet.
 * Features: Dashed cutting border guides, bold COD, item notes & scannable QR codes.
 * Strictly < 240 lines (Global Rule 3 compliant).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';

$token = trim((string)($_GET['token'] ?? ''));
$idsParam = trim((string)($_GET['ids'] ?? ''));
$statusParam = trim((string)($_GET['status'] ?? ''));
$limit = min(500, max(1, (int)($_GET['limit'] ?? 240)));

$isAuth = false;
if ($token !== '') {
    $cleanTokenPayload = $idsParam !== '' ? $idsParam : 'status_' . ($statusParam ?: 'processing');
    $isAuth = hash_equals(hash_hmac('sha256', $cleanTokenPayload, 'khajura_sticker_safe_key_2026'), $token);
}
if (!$isAuth) {
    if ((function_exists('baby_katha_current_admin') && baby_katha_current_admin()) || !empty($_SESSION['employee_id']) || !empty($_SESSION['employee_data'])) {
        $isAuth = true;
    } else {
        baby_katha_require_admin();
    }
}

$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);
$where = ["o.deleted_at IS NULL"];
$params = [];

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
if ($activeTenantId > 1) { $where[] = "o.tenant_id = ?"; $params[] = $activeTenantId; }

if ($idsParam !== '') {
    $ids = array_values(array_filter(array_map('intval', explode(',', $idsParam))));
    if (!empty($ids)) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $where[] = "o.id IN ({$ph})";
        $params = array_merge($params, $ids);
    }
} elseif ($statusParam !== '') {
    $where[] = "LOWER(o.status) = ?";
    $params[] = strtolower($statusParam);
} else {
    $where[] = "LOWER(o.status) IN ('processing', 'courier', 'pending', 'confirmed')";
}

$whereSql = implode(' AND ', $where);
$sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, o.total_amount, o.status,
               o.courier_provider, o.consignment_id, o.tenant_id, o.courier_tracking_code, o.label_printed_at, o.order_date,
               o.notes AS last_note, GROUP_CONCAT(CONCAT(COALESCE(p.name, 'Item'), ' x', oi.quantity) SEPARATOR ' + ') AS items_summary
        FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id LEFT JOIN products p ON p.id = oi.product_id
        WHERE {$whereSql} GROUP BY o.id ORDER BY o.id DESC LIMIT {$limit}";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) { die("Database error: " . htmlspecialchars($e->getMessage())); }

$tenantBrands = [];
$getBrand = function(int $tid) use ($pdo, &$tenantBrands): array {
    if (isset($tenantBrands[$tid])) return $tenantBrands[$tid];
    $s = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($tid) : [];
    $name = (string)($s['site_name'] ?? ''); $phone = (string)($s['support_phone'] ?? '');
    if ($name === '' && $tid > 1) {
        $tr = $pdo->query("SELECT name, phone FROM tenants WHERE id = " . (int)$tid)->fetch(PDO::FETCH_ASSOC);
        if ($tr) { $name = (string)$tr['name']; $phone = $phone ?: (string)($tr['phone'] ?? ''); }
    }
    if ($name === '') {
        $name = defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar Express';
        $phone = defined('SUPPORT_PHONE') ? SUPPORT_PHONE : '';
    }
    return $tenantBrands[$tid] = ['name' => $name, 'phone' => $phone];
};
$tSettings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($activeTenantId) : [];
$shopName = !empty($tSettings['site_name']) ? (string)$tSettings['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar Express');

if (!empty($orders) && isset($_GET['mark']) && $_GET['mark'] === '1') {
    $allIds = array_column($orders, 'id');
    $pdo->prepare("UPDATE orders SET label_printed_at = NOW() WHERE id IN (" . implode(',', array_fill(0, count($allIds), '?')) . ")")->execute($allIds);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>A4 ১২-পিস পার্সেল স্টিকার শিট (<?= count($orders) ?> টি পার্সেল) — <?= htmlspecialchars($shopName) ?></title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=JetBrains+Mono:wght@600;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
    <link rel="stylesheet" href="assets/css/print_stickers.css?v=<?= filemtime(__DIR__ . '/assets/css/print_stickers.css') ?: time() ?>">
</head>
<body>
    <div class="no-print bg-slate-900 text-white px-6 py-4 shadow-xl sticky top-0 z-50 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="courier_hub.php" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-bold transition flex items-center gap-1.5"><i class="fa-solid fa-arrow-left"></i> কুরিয়ার হাব</a>
            <div>
                <h1 class="text-sm font-extrabold flex items-center gap-2">
                    <span>🖨️ A4 ১২-পিস কাটিং স্টিকার শিট</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-400 text-[11px] font-bold">মোট: <?= count($orders) ?> টি পার্সেল (<?= ceil(count($orders) / 12) ?> পেজ)</span>
                </h1>
                <p class="text-[11px] text-slate-400">প্রতি পেজে হুবহু ১২টি স্টিকার (৩x৪ গ্রিড) ও স্পষ্ট ড্যাশ কাটিং গাইডলাইন।</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-black shadow-lg transition flex items-center gap-2">
                <i class="fa-solid fa-print text-sm"></i> প্রিন্ট দিন (Print / Save as PDF)
            </button>
            <button type="button" onclick="markAllAsPrinted()" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-check-double text-emerald-400"></i> প্রিন্টেড মার্ক করুন
            </button>
        </div>
    </div>

    <?php $chunks = array_chunk($orders, 12); if (empty($chunks)): ?>
        <div class="max-w-md mx-auto my-20 p-8 bg-white rounded-2xl border text-center space-y-3">
            <div class="w-12 h-12 mx-auto rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-xl font-bold"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h2 class="text-base font-extrabold text-slate-900">প্রিন্ট করার মতো কোনো পার্সেল পাওয়া যায়নি</h2>
            <p class="text-xs text-slate-500">কুরিয়ার হাবে যান এবং অর্ডার সিলেক্ট করে প্রিন্ট দিন।</p>
            <a href="courier_hub.php" class="inline-block px-4 py-2 bg-orange-600 text-white rounded-xl text-xs font-bold">কুরিয়ার হাবে ফিরে যান</a>
        </div>
    <?php else: foreach ($chunks as $pageOrders): ?>
    <div class="sheet">
        <div class="stickers-grid">
            <?php foreach ($pageOrders as $ord): 
                require __DIR__ . '/includes/components/stickers/sticker_card.php';
            endforeach; ?>
        </div>
    </div>
    <?php endforeach; endif; ?>

    <script>
        window.stickerOrdersData = <?= json_encode(array_map(fn($o) => ['id' => (int)$o['id'], 'num' => (string)($o['consignment_id'] ?: ($o['order_number'] ?: $o['id']))], $orders)) ?>;
    </script>
    <script src="assets/js/print_stickers.js?v=<?= filemtime(__DIR__ . '/assets/js/print_stickers.js') ?: time() ?>"></script>
</body>
</html>
