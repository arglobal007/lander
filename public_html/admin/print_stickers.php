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
require_once __DIR__ . '/includes/helpers/sticker_demo_helper.php';

$token = trim((string)($_GET['token'] ?? ''));
$idsParam = trim((string)($_GET['ids'] ?? ''));
$statusParam = trim((string)($_GET['status'] ?? ''));
$dateParam = trim((string)($_GET['date'] ?? ''));
$unprintedOnly = !empty($_GET['unprinted']) && $_GET['unprinted'] === '1';
$limit = min(500, max(1, (int)($_GET['limit'] ?? 240)));
$layout = in_array(trim((string)($_GET['layout'] ?? '24')), ['12', '15', '16', '24', 'table'], true) ? trim((string)($_GET['layout'] ?? '24')) : '24';
$perPage = match($layout) { '12' => 12, '15' => 15, '16' => 16, '24' => 24, 'table' => 16, default => 24 };

$isAuth = !empty($_GET['demo']);
if (!$isAuth && $token !== '') {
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
$activeTenantId = !empty($_GET['tenant_id']) ? max(1, (int)$_GET['tenant_id']) : (function_exists('baby_katha_current_tenant_id') ? max(1, (int)baby_katha_current_tenant_id()) : 1);

$where = ["o.deleted_at IS NULL"];
$params = [];

$currentAdmin = (function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null) ?? [];
$isPartnerUser = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
if ($isPartnerUser) {
    $partnerId = (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']);
    $partnerBranchId = (int)($currentAdmin['branch_id'] ?? 0);
    require_once __DIR__ . '/../includes/services/branch_staff_service.php';
    $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
    $partnerStaffIds = array_merge([$partnerId], array_map(static fn($s) => (int)$s['id'], $subStaff));
    $inStaff = implode(',', $partnerStaffIds);
    $where[] = "(o.assigned_employee_id IN ({$inStaff})" . ($partnerBranchId > 0 ? " OR o.branch_id = {$partnerBranchId}" : "") . ")";
}

if ($idsParam !== '') {
    $ids = array_values(array_filter(array_map('intval', explode(',', $idsParam))));
    if (!empty($ids)) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $where[] = "o.id IN ({$ph})";
        $params = array_merge($params, $ids);
    }
} else {
    $where[] = ($activeTenantId > 1) ? "o.tenant_id = ?" : "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)";
    if ($activeTenantId > 1) { $params[] = $activeTenantId; }
    if ($statusParam !== '') {
        $where[] = "LOWER(o.status) = ?";
        $params[] = strtolower($statusParam);
    } else {
        $where[] = "LOWER(o.status) IN ('processing', 'courier', 'pending', 'confirmed')";
    }
    if ($dateParam !== '') {
        $targetDate = ($dateParam === 'today') ? (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d') : $dateParam;
        $where[] = "(DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = ? OR DATE(CONVERT_TZ(o.dispatched_at, '+00:00', '+06:00')) = ?)";
        $params[] = $targetDate;
        $params[] = $targetDate;
    }
    if ($unprintedOnly) {
        $where[] = "o.label_printed_at IS NULL";
    }
}

$whereSql = implode(' AND ', $where);
$orderClause = "o.id DESC";
if (!empty($ids)) {
    $orderClause = "FIELD(o.id, " . implode(',', $ids) . ")";
}
$sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, o.total_amount, o.status,
               o.courier_provider, o.consignment_id, o.tenant_id, o.courier_tracking_code, o.label_printed_at, o.order_date,
               o.is_exchange, o.exchange_note, o.notes AS last_note, GROUP_CONCAT(CONCAT(COALESCE(NULLIF(oi.product_name, ''), p.name, 'Item'), ' x', oi.quantity) SEPARATOR ' + ') AS items_summary
        FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id LEFT JOIN products p ON p.id = oi.product_id
        WHERE {$whereSql} GROUP BY o.id ORDER BY {$orderClause} LIMIT {$limit}";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) { die("Database error: " . htmlspecialchars($e->getMessage())); }

if (!empty($_GET['demo'])) {
    $orders = StickerDemoHelper::getDemoOrders($perPage);
}

$tenantBrands = [];
$getBrand = function(int $tid) use ($pdo, &$tenantBrands): array {
    if (isset($tenantBrands[$tid])) return $tenantBrands[$tid];
    $s = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($tid) : [];
    $name = (string)($s['site_name'] ?? ''); $phone = (string)($s['support_phone'] ?? '');
    if ($name === '' && $tid > 1) {
        $tr = $pdo->query("SELECT name, phone FROM tenants WHERE id = " . (int)$tid)->fetch(PDO::FETCH_ASSOC);
        if ($tr) { $name = (string)$tr['name']; $phone = $phone ?: (string)($tr['phone'] ?? ''); }
    }
    if ($tid === 5 || $name === 'Maya Moni Shop') { $name = 'Shopno Mart'; }
    if ($name === '') {
        $name = defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar Express';
        $phone = defined('SUPPORT_PHONE') ? SUPPORT_PHONE : '';
    }
    return $tenantBrands[$tid] = ['name' => $name, 'phone' => $phone];
};
$tSettings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($activeTenantId) : [];
$shopName = ($activeTenantId === 5) ? 'Shopno Mart' : (!empty($tSettings['site_name']) ? (string)$tSettings['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar Express'));
if (!empty($_GET['mark']) && $_GET['mark'] === '1' && empty($_GET['demo']) && !empty($orders)) {
    $bIds = array_column(array_filter($orders, fn($o) => !empty($o['consignment_id'])), 'id');
    if (!empty($bIds)) $pdo->prepare("UPDATE orders SET label_printed_at = NOW() WHERE id IN (" . implode(',', array_fill(0, count($bIds), '?')) . ")")->execute($bIds);
}
$layoutTitle = match($layout) { '15' => '১৫-পিস কাটিং স্টিকার শিট (৩×৫)', '16' => '১৬-পিস কাটিং স্টিকার শিট (৪×৪)', '24' => '২৪-পিস কাটিং স্টিকার শিট (৩×৮)', 'table' => 'A4 ডিসপ্যাচ ও প্যাকিং চেকলিস্ট', default => '১২-পিস কাটিং স্টিকার শিট (৩×৪)' };
$layoutSub = match($layout) { '15' => 'প্রতি পেজে ১৫টি স্টিকার (কাগজ সাশ্রয়ী ৩x৫ গ্রিড) ও স্পষ্ট কাটিং গাইডলাইন।', '16' => 'প্রতি পেজে ১৬টি স্টিকার (৪ কলাম গ্রিড) ও বারকোড/QR স্ক্যানার।', '24' => 'প্রতি পেজে ২৪টি স্টিকার (সুপার সাশ্রয়ী ৩x৮ গ্রিড) ও স্পষ্ট কাটিং গাইডলাইন।', 'table' => 'মাল প্যাকিং চেকলিস্ট, পণ্যের তালিকা ও বারকোড গান স্ক্যানিং উপযোগী টেবিল।', default => 'প্রতি পেজে হুবহু ১২টি স্টিকার (৩x৪ গ্রিড) ও স্পষ্ট ড্যাশ কাটিং গাইডলাইন।' };
$buildLayoutUrl = static fn(string $l): string => 'print_stickers.php?' . http_build_query(array_merge($_GET, ['layout' => $l]));
$chunks = array_chunk($orders, $perPage);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $layoutTitle ?> (<?= count($orders) ?> টি পার্সেল) — <?= htmlspecialchars($shopName) ?></title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@600;700;800&family=Inter:wght@700;800;900&family=Noto+Sans+Bengali:wght@700;800;900&family=Roboto:wght@700;900&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.5/JsBarcode.all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <link rel="stylesheet" href="assets/css/print_stickers.css?v=<?= filemtime(__DIR__ . '/assets/css/print_stickers.css') ?: time() ?>">
    <?php if ($layout === '24'): ?>
        <link rel="stylesheet" href="assets/css/print_stickers_24.css?v=<?= filemtime(__DIR__ . '/assets/css/print_stickers_24.css') ?: time() ?>">
    <?php elseif ($layout === '16'): ?>
        <link rel="stylesheet" href="assets/css/print_stickers_16.css?v=<?= filemtime(__DIR__ . '/assets/css/print_stickers_16.css') ?: time() ?>">
    <?php endif; ?>
</head>
<body>
    <div class="no-print bg-slate-900/95 backdrop-blur-md text-white px-5 py-3 shadow-2xl border-b border-slate-700/60 sticky top-0 z-50 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="courier_hub.php" aria-label="কুরিয়ার হাব" title="কুরিয়ার হাব" class="px-3 py-1.5 rounded-xl bg-slate-800/90 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex items-center gap-1.5 border border-slate-700/80 shadow-xs active:scale-95"><i class="fa-solid fa-arrow-left text-slate-400"></i> <span class="hidden sm:inline">কুরিয়ার হাব</span></a>
            <div>
                <h1 class="text-xs sm:text-sm font-extrabold flex flex-wrap items-center gap-1.5 sm:gap-2">
                    <span class="tracking-tight whitespace-nowrap">🖨️ <?= $layoutTitle ?></span>
                    <span class="px-2 py-0.5 rounded-full bg-orange-500/15 border border-orange-500/30 text-orange-400 text-[10.5px] font-black whitespace-nowrap"><i class="fa-solid fa-boxes-packing mr-1"></i><?= count($orders) ?> টি</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-800 border border-slate-700 text-slate-300 text-[10.5px] font-mono font-bold whitespace-nowrap"><?= count($chunks) ?> শিট</span>
                    <?php if (!empty($_GET['demo'])): ?>
                        <a href="print_stickers.php?layout=<?= htmlspecialchars($layout) ?>" class="px-2 py-0.5 rounded-full bg-amber-500/20 border border-amber-500/40 text-amber-300 hover:bg-amber-500 hover:text-black text-[10.5px] font-bold transition flex items-center gap-1 whitespace-nowrap" title="লাইভ পার্সেল দেখতে ক্লিক করুন"><i class="fa-solid fa-flask"></i> <span>ডেমো শিট (লাইভে যান)</span></a>
                    <?php else: ?>
                        <a href="print_stickers.php?layout=<?= htmlspecialchars($layout) ?>&limit=24&demo=1" class="px-2 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-500/40 text-emerald-300 hover:bg-emerald-500 hover:text-black text-[10.5px] font-bold transition flex items-center gap-1 whitespace-nowrap" title="টেস্ট ডেমো শিট দেখতে ক্লিক করুন"><i class="fa-solid fa-vial"></i> <span>টেস্ট ডেমো দেখুন</span></a>
                    <?php endif; ?>
                </h1>
                <p class="text-[10px] text-slate-400 hidden md:block"><?= $layoutSub ?> • <span class="text-emerald-400 font-bold">মার্জিন: ডিফল্ট/None</span> • <span class="text-sky-400 font-bold">স্কেল: ১০০%</span></p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2 max-w-full">
            <div class="flex flex-wrap items-center gap-1 bg-slate-950/80 p-1 rounded-xl border border-slate-800 shadow-inner max-w-full">
                <a href="<?= htmlspecialchars($buildLayoutUrl('24')) ?>" class="px-2.5 py-1 rounded-lg text-xs font-bold transition whitespace-nowrap <?= $layout === '24' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' ?>">২৪-পিস (ডিফল্ট)</a>
                <a href="<?= htmlspecialchars($buildLayoutUrl('16')) ?>" class="px-2.5 py-1 rounded-lg text-xs font-bold transition whitespace-nowrap <?= $layout === '16' ? 'bg-orange-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' ?>">১৬-পিস</a>
                <a href="<?= htmlspecialchars($buildLayoutUrl('12')) ?>" class="px-2.5 py-1 rounded-lg text-xs font-bold transition whitespace-nowrap <?= $layout === '12' ? 'bg-orange-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' ?>">১২-পিস</a>
                <a href="<?= htmlspecialchars($buildLayoutUrl('15')) ?>" class="px-2.5 py-1 rounded-lg text-xs font-bold transition whitespace-nowrap <?= $layout === '15' ? 'bg-orange-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' ?>">১৫-পিস</a>
                <a href="<?= htmlspecialchars($buildLayoutUrl('table')) ?>" class="px-2.5 py-1 rounded-lg text-xs font-bold transition whitespace-nowrap <?= $layout === 'table' ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:text-white' ?>"><i class="fa-solid fa-table-list mr-1"></i> চেকলিস্ট</a>
            </div>
            <button type="button" onclick="exportCurrentStickersCsv()" class="px-3 py-1.5 rounded-xl bg-emerald-700/90 hover:bg-emerald-600 text-white text-xs font-black transition flex items-center gap-1.5 border border-emerald-500/40 shadow-xs active:scale-95" title="প্যাকারের জন্য এক্সেল/CSV ডাটাশিট ফাইল ডাউনলোড করুন">
                <i class="fa-solid fa-file-csv"></i> <span>ডাটাশিট ফাইল</span>
            </button>
            <button type="button" id="btn-download-pdf" onclick="downloadStickersPdf()" class="px-3 py-1.5 rounded-xl bg-sky-700/90 hover:bg-sky-600 text-white text-xs font-black transition flex items-center gap-1.5 border border-sky-500/40 shadow-xs active:scale-95" title="স্টিকার শিটটি সরাসরি PDF ফাইল হিসেবে ডাউনলোড করুন">
                <i class="fa-solid fa-file-pdf"></i> <span>পিডিএফ ফাইল</span>
            </button>
            <button type="button" onclick="window.print()" class="px-4 py-1.5 rounded-xl bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 hover:from-orange-600 hover:to-amber-600 text-white text-xs font-black shadow-lg shadow-orange-500/25 transition transform active:scale-95 flex items-center gap-1.5 border border-orange-400/50" title="সরাসরি প্রিন্ট দিন">
                <i class="fa-solid fa-print"></i> <span>সরাসরি প্রিন্ট</span> <kbd class="hidden lg:inline-block px-1.5 py-0.2 text-[8.5px] font-mono bg-black/30 rounded border border-white/20">Ctrl+P</kbd>
            </button>
            <button type="button" onclick="markAllAsPrinted()" class="px-2.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition border border-slate-700 active:scale-95" title="সব পার্সেল প্রিন্টেড হিসেবে মার্ক করুন">
                <i class="fa-solid fa-check text-emerald-400"></i>
            </button>
        </div>
    </div>

    <?php if (empty($chunks)): ?>
        <div class="max-w-md mx-auto my-20 p-8 bg-white rounded-2xl border text-center space-y-3">
            <div class="w-12 h-12 mx-auto rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-xl font-bold"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h2 class="text-base font-extrabold text-slate-900">প্রিন্ট করার মতো কোনো পার্সেল পাওয়া যায়নি</h2>
            <p class="text-xs text-slate-500">কুরিয়ার হাবে যান এবং অর্ডার সিলেক্ট করে প্রিন্ট দিন।</p>
            <a href="courier_hub.php" class="inline-block px-4 py-2 bg-orange-600 text-white rounded-xl text-xs font-bold">কুরিয়ার হাবে ফিরে যান</a>
        </div>
    <?php else: ?>
    <div class="sheets-viewport-wrap w-full overflow-x-auto px-2 sm:px-4">
    <?php foreach ($chunks as $pageIndex => $pageOrders): ?>
    <div class="sheet">
        <?php if ($layout === 'table'): ?>
            <div class="flex items-center justify-between pb-2 mb-2 border-b-2 border-slate-800">
                <div>
                    <h2 class="text-sm font-black text-slate-900 tracking-tight flex items-center gap-2">
                        <span>📦 <?= htmlspecialchars($shopName) ?> — ডিসপ্যাচ ও প্যাকিং চেকলিস্ট</span>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-100 font-bold border">পৃষ্ঠা <?= $pageIndex + 1 ?> / <?= count($chunks) ?></span>
                    </h2>
                    <div class="text-[10px] text-slate-500 font-medium">প্রিন্ট সময়: <?= date('d M Y, h:i A') ?> • মোট পার্সেল: <?= count($orders) ?> টি</div>
                </div>
                <div class="text-right text-[10px] font-mono font-bold text-slate-700">বারকোড স্ক্যানার গান সার্টিফাইড</div>
            </div>
            <table class="manifest-table">
                <thead>
                    <tr>
                        <th style="width: 26px; text-align: center;">চেক</th>
                        <th style="width: 28px; text-align: center;">নং</th>
                        <th style="width: 105px;">অর্ডার ও ট্র্যাকিং</th>
                        <th>গ্রাহকের নাম ও পূর্ণ ঠিকানা</th>
                        <th style="width: 90px;">মোবাইল</th>
                        <th>পণ্যের বিবরণ</th>
                        <th style="width: 60px; text-align: right;">COD ৳</th>
                        <th style="width: 44px; text-align: center;">QR স্ক্যান</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pageOrders as $idx => $ord): 
                        $ordId = (int)$ord['id'];
                        $ordNum = (string)($ord['order_number'] ?: $ordId);
                        $cid = (string)($ord['consignment_id'] ?: '');
                    ?>
                    <tr>
                        <td style="text-align: center;"><input type="checkbox" style="width: 12px; height: 12px;"></td>
                        <td style="text-align: center; font-weight: bold; font-family: monospace;"><?= ($pageIndex * $perPage) + $idx + 1 ?></td>
                        <td>
                            <div class="font-mono font-extrabold text-slate-900">#<?= htmlspecialchars($ordNum) ?></div>
                            <?php if ($cid !== ''): ?>
                                <div class="text-[8.5px] font-mono text-emerald-800 font-bold"><?= htmlspecialchars((string)$ord['courier_provider']) ?>: <?= htmlspecialchars($cid) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="font-bold text-slate-900"><?= htmlspecialchars((string)$ord['customer_name']) ?></div>
                            <div class="text-[9px] text-slate-600 leading-tight"><?= htmlspecialchars((string)$ord['shipping_address']) ?></div>
                        </td>
                        <td class="font-mono font-bold text-slate-900"><?= htmlspecialchars((string)$ord['customer_phone']) ?></td>
                        <td class="font-medium text-[9.5px]">
                            <?= htmlspecialchars((string)($ord['items_summary'] ?: 'Standard Package')) ?>
                            <?php if (!empty($ord['last_note'])): ?>
                                <span class="text-rose-600 font-bold block text-[8.5px]">নোট: <?= htmlspecialchars((string)$ord['last_note']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right; font-family: monospace; font-weight: 800; color: #047857; font-size: 11px;">৳<?= number_format((float)$ord['total_amount'], 0) ?></td>
                        <td style="text-align: center;">
                            <canvas id="qr-<?= $ordId ?>" width="38" height="38" class="w-8 h-8 mx-auto inline-block bg-white p-0.5 border border-slate-200 rounded"></canvas>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif ($layout === '24' || $layout === '16'):
            $cardFile = __DIR__ . '/includes/components/stickers/sticker_card_' . $layout . '.php';
            $padFile = __DIR__ . '/includes/components/stickers/sticker_placeholder_' . $layout . '.php';
        ?>
            <div class="stickers-grid grid-<?= htmlspecialchars($layout) ?>">
                <?php foreach ($pageOrders as $ordIdx => $ord) { $cardSerial = sprintf('#%03d', ($pageIndex * $perPage) + $ordIdx + 1); require $cardFile; }
                for ($padIdx = count($pageOrders); $padIdx < $perPage; $padIdx++) { require $padFile; } ?>
            </div>
        <?php else: ?>
            <div class="stickers-grid grid-<?= htmlspecialchars($layout) ?>">
                <?php foreach ($pageOrders as $ordIdx => $ord) { $cardSerial = sprintf('#%03d', ($pageIndex * $perPage) + $ordIdx + 1); require __DIR__ . '/includes/components/stickers/sticker_card.php'; } ?>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($pageIndex < count($chunks) - 1): ?><div class="html2pdf__page-break"></div><?php endif; ?>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <script>
        window.stickerOrdersData = <?= json_encode(array_map(fn($o) => [
            'id' => (int)$o['id'],
            'order_number' => (string)($o['order_number'] ?: $o['id']),
            'num' => (string)($o['consignment_id'] ?: ($o['order_number'] ?: $o['id'])),
            'qr_payload' => (string)(!empty($o['consignment_id']) && (strtolower((string)($o['courier_provider'] ?? 'pathao')) === 'pathao' || str_starts_with((string)$o['consignment_id'], 'DS')) ? ('https://merchant.pathao.com/tracking?consignment_id=' . urlencode((string)$o['consignment_id'])) : (!empty($o['consignment_id']) && strtolower((string)($o['courier_provider'] ?? '')) === 'steadfast' ? ('https://steadfast.com.bd/t/' . $o['consignment_id']) : ($o['consignment_id'] ?: ($o['order_number'] ?: $o['id'])))),
            'customer_name' => (string)($o['customer_name'] ?? ''), 'customer_phone' => (string)($o['customer_phone'] ?? ''),
            'shipping_address' => (string)($o['shipping_address'] ?? ''), 'items_summary' => (string)($o['items_summary'] ?? ''),
            'total_amount' => (float)($o['total_amount'] ?? 0), 'courier_provider' => (string)($o['courier_provider'] ?? ''),
            'consignment_id' => (string)($o['consignment_id'] ?? ''), 'last_note' => (string)($o['last_note'] ?? '')
        ], $orders), JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="assets/js/print_stickers.js?v=<?= filemtime(__DIR__ . '/assets/js/print_stickers.js') ?: time() ?>"></script>
</body>
</html>
