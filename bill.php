<?php
declare(strict_types=1);

/**
 * Public Customer Digital Bill / Receipt Viewer
 * Secure token-based access without requiring admin login.
 */

require_once __DIR__ . '/system/bootstrap.php';

$pdo = baby_katha_db();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$token = isset($_GET['token']) ? trim((string)$_GET['token']) : '';

$order = null;
if ($orderId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($token !== '') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE access_token = :token LIMIT 1');
    $stmt->execute(['token' => $token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($order) {
        $orderId = (int)$order['id'];
    }
}

if (!$order) {
    die('অর্ডারটি ডাটাবেজে পাওয়া যায়নি বা ভুল লিংক ব্যবহার করা হয়েছে।');
}

// Generate/Verify Token
$salt = defined('APP_KEY') ? APP_KEY : 'KintecaySecret2026';
$expectedToken = md5($order['id'] . $order['customer_phone'] . $salt);

// Also allow if admin is currently logged in
$isAdmin = false;
if (session_status() === PHP_SESSION_ACTIVE || session_status() === PHP_SESSION_NONE) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $isAdmin = !empty($_SESSION['baby_katha_admin_id']) || !empty($_SESSION['active_tenant_id']);
}

$isTokenValid = hash_equals($expectedToken, $token) 
    || (!empty($order['access_token']) && hash_equals((string)$order['access_token'], $token));

if (!$isAdmin && !$isTokenValid) {
    die('অ্যাক্সেস অনুমোদিত নয়। সঠিক লিংক ব্যবহার করুন।');
}

// Fetch Items with Product Title in a single JOIN query (Zero N+1)
$itemsStmt = $pdo->prepare('SELECT oi.*, p.name AS product_title 
                            FROM order_items oi 
                            LEFT JOIN products p ON oi.product_id = p.id 
                            WHERE oi.order_id = :order_id');
$itemsStmt->execute(['order_id' => $orderId]);
$itemsRaw = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$items = [];
foreach ($itemsRaw as $r) {
    $pName = !empty($r['product_title']) ? (string)$r['product_title'] : 'পণ্য';
    $items[] = [
        'name' => $pName,
        'quantity' => (int)$r['quantity'],
        'unit_price' => (float)$r['price_per_unit'],
        'total' => (float)$r['price_per_unit'] * (int)$r['quantity'],
    ];
}

$orderTenant = null;
if (!empty($order['tenant_id']) && (int)$order['tenant_id'] > 1) {
    try {
        $tStmt = $pdo->prepare('SELECT name, phone, brand_color FROM tenants WHERE id = ? LIMIT 1');
        $tStmt->execute([(int)$order['tenant_id']]);
        $orderTenant = $tStmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}
}

if ($orderTenant && !empty($orderTenant['name'])) {
    $tId = (int)$orderTenant['id'];
    $tSettings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($tId) : [];
    $siteName = !empty($tSettings['site_name']) ? (string)$tSettings['site_name'] : (string)$orderTenant['name'];
    $sitePhone = !empty($tSettings['support_phone']) ? (string)$tSettings['support_phone'] : (!empty($orderTenant['phone']) ? (string)$orderTenant['phone'] : '');
} else {
    $tSettings1 = function_exists('baby_katha_general_settings') ? baby_katha_general_settings(1) : [];
    $siteName = !empty($tSettings1['site_name']) ? (string)$tSettings1['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'KhajuraBazar');
    $sitePhone = !empty($tSettings1['support_phone']) ? (string)$tSettings1['support_phone'] : (defined('SUPPORT_PHONE') ? SUPPORT_PHONE : '');
}

$rawSiteDigits = preg_replace('/\D+/', '', $sitePhone ?: '01836291136');
if (str_starts_with($rawSiteDigits, '0')) {
    $waPhone = '88' . $rawSiteDigits;
} elseif (!str_starts_with($rawSiteDigits, '88')) {
    $waPhone = '880' . $rawSiteDigits;
} else {
    $waPhone = $rawSiteDigits;
}
$waBillText = rawurlencode('আসসালামু আলাইকুম, ডিজিটাল রসিদ #' . $order['order_number'] . ' সম্পর্কিত তথ্যের জন্য যোগাযোগ করছি।');
$waBillUrl = 'https://wa.me/' . $waPhone . '?text=' . $waBillText;
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ডিজিটাল রসিদ #<?= htmlspecialchars($order['order_number']) ?> — <?= htmlspecialchars($siteName) ?></title>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; }
    @media print { .no-print { display: none !important; } body { background: #fff !important; } }
  </style>
</head>
<body class="bg-slate-50 min-h-screen py-6 px-4 flex flex-col items-center">

  <div class="w-full max-w-xl bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200">
    <div class="flex justify-between items-start border-b border-slate-100 pb-5 mb-5">
      <div>
        <h1 class="text-xl font-bold text-rose-600"><?= htmlspecialchars($siteName) ?></h1>
        <p class="text-xs text-slate-500 mt-0.5">অর্ডার রসিদ / ক্যাশ অন ডেলিভারি</p>
      </div>
      <div class="text-right">
        <span class="inline-block px-2.5 py-0.5 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-full border border-emerald-100">
          <?= htmlspecialchars($order['status'] ?? 'Pending') ?>
        </span>
        <p class="text-xs text-slate-400 font-mono mt-1">#<?= htmlspecialchars($order['order_number']) ?></p>
      </div>
    </div>

    <!-- Customer -->
    <div class="bg-rose-50/50 rounded-2xl p-4 mb-5 border border-rose-100/60">
      <p class="text-xs font-bold text-rose-800 uppercase tracking-wider mb-1">গ্রাহক বিবরণ</p>
      <p class="text-sm font-bold text-slate-900"><?= htmlspecialchars($order['customer_name']) ?></p>
      <p class="text-xs text-slate-600 mt-0.5 font-mono"><?= htmlspecialchars($order['customer_phone']) ?></p>
      <p class="text-xs text-slate-600 mt-1 leading-relaxed"><?= htmlspecialchars($order['shipping_address']) ?></p>
    </div>

    <!-- Items -->
    <div class="mb-5">
      <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">অর্ডারের আইটেম</h3>
      <div class="divide-y divide-slate-100 text-xs">
        <?php if (!empty($items)): ?>
          <?php foreach ($items as $it): ?>
            <div class="py-2.5 flex justify-between items-center">
              <div>
                <p class="font-semibold text-slate-800"><?= htmlspecialchars($it['name']) ?></p>
                <p class="text-slate-400 text-[11px]">পরিমাণ: <?= $it['quantity'] ?> × ৳<?= number_format($it['unit_price'], 2) ?></p>
              </div>
              <p class="font-bold text-slate-900">৳<?= number_format($it['total'], 2) ?></p>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="py-2.5 flex justify-between items-center">
            <p class="font-semibold text-slate-800">অর্ডার প্যাকেজ</p>
            <p class="font-bold text-slate-900">৳<?= number_format((float)$order['total_amount'], 2) ?></p>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Total -->
    <div class="border-t border-slate-200 pt-3 flex justify-between items-center mb-6">
      <span class="text-sm font-bold text-slate-700">সর্বমোট প্রদেয় (COD):</span>
      <span class="text-lg font-black text-rose-600">৳ <?= number_format((float)$order['total_amount'], 2) ?></span>
    </div>

    <!-- Actions -->
    <div class="no-print space-y-2">
      <button onclick="window.print()" class="w-full py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition flex items-center justify-center gap-2">
        <i class="fa-solid fa-print"></i> রসিদ প্রিন্ট / সেভ করুন
      </button>
      <a href="<?= htmlspecialchars($waBillUrl) ?>" target="_blank" rel="noopener noreferrer" class="w-full py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition flex items-center justify-center gap-2">
        <i class="fa-brands fa-whatsapp"></i> সহায়তার জন্য হোয়াটসঅ্যাপে যোগাযোগ
      </a>
      <a href="index.php" class="w-full py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50 transition flex items-center justify-center gap-2">
        <i class="fa-solid fa-store"></i> কেনাকাটা চালিয়ে যান
      </a>
    </div>
  </div>

</body>
</html>
