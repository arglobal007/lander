<?php
declare(strict_types=1);

/**
 * Enterprise Digital Invoice & Packing Memo Generator
 * Matches Misty Rani Shop standard (A4 & POS Thermal Slip view).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin() ?? [];
$scope = lander_orders_scope($pdo, $currentAdmin);

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    die('Invalid order reference.');
}

try {
    $detail = lander_orders_fetch_detail($pdo, $scope, $orderId);
    $order = $detail['order'];
    $items = $detail['items'];
} catch (Throwable $e) {
    die('Error fetching invoice: ' . htmlspecialchars($e->getMessage()));
}

$orderTenant = null;
$targetTenantId = !empty($order['tenant_id']) && (int)$order['tenant_id'] > 1 
    ? (int)$order['tenant_id'] 
    : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);

if ($targetTenantId > 1) {
    try {
        $tStmt = $pdo->prepare('SELECT id, name, company_name, phone FROM tenants WHERE id = ? LIMIT 1');
        $tStmt->execute([$targetTenantId]);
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
$siteAddress = 'Dhaka, Bangladesh';

$subtotal = 0.0;
foreach ($items as $it) {
    $unit = (float)preg_replace('/[^\d.]/', '', (string)($it['unit_price'] ?? '0'));
    $qty = (int)($it['quantity'] ?? 1);
    $subtotal += ($unit * $qty);
}
$rawTotal = (float)preg_replace('/[^\d.]/', '', (string)($order['total_amount'] ?? '0'));
$deliveryFee = max(0.0, $rawTotal - $subtotal);

$cleanPhone = preg_replace('/\D+/', '', (string)$order['customer_phone']);
if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) {
    $cleanPhone = substr($cleanPhone, 2);
}
$whatsappText = urlencode("আসসালামু আলাইকুম {$order['customer_name']}, {$siteName} থেকে আপনার অর্ডারটি সফলভাবে গৃহিত হয়েছে। অর্ডার নং: #{$order['order_number']}, মোট প্রদেয়: {$order['total_amount']}। পণ্য হাতে পেয়ে চেক করে টাকা পরিশোধ করবেন। ধন্যবাদ!");
$whatsappUrl = "https://api.whatsapp.com/send?phone=880{$cleanPhone}&text={$whatsappText}";
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Invoice #<?= htmlspecialchars($order['order_number']) ?> — <?= htmlspecialchars($siteName) ?></title>
  <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= time() ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff !important; padding: 0 !important; }
      .invoice-container { box-shadow: none !important; border: none !important; width: 100% !important; max-width: 100% !important; }
    }
    .thermal-mode { max-width: 80mm !important; font-size: 12px; }
  </style>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 flex flex-col items-center">

  <!-- Top Action Bar (Screen Only) -->
  <div class="no-print w-full max-w-3xl mb-6 flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
    <div class="flex items-center gap-2">
      <a href="orders.php" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
        <i class="fa-solid fa-arrow-left mr-1.5"></i> ব্যাক টু অর্ডারস
      </a>
      <span class="text-sm font-bold text-slate-800">অর্ডার #<?= htmlspecialchars($order['order_number']) ?></span>
    </div>
    <div class="flex items-center gap-2">
      <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 shadow-sm transition flex items-center gap-1.5">
        <i class="fa-solid fa-print"></i> প্রিন্ট ইনভয়েস
      </button>
      <a href="<?= $whatsappUrl ?>" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shadow-sm transition flex items-center gap-1.5">
        <i class="fa-brands fa-whatsapp"></i> WhatsApp মেসেজ
      </a>
      <button onclick="document.getElementById('invoiceBox').classList.toggle('thermal-mode')" class="px-3.5 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
        <i class="fa-solid fa-receipt"></i> POS মোড
      </button>
    </div>
  </div>

  <!-- Printable Invoice Box Component -->
  <?php require __DIR__ . '/includes/components/invoice/invoice_box.php'; ?>


</body>
</html>
