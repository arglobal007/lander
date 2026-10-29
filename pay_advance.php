<?php
declare(strict_types=1);

/**
 * Public High-Risk COD Advance Payment Portal
 * Secure, High-Converting BDT Advance Gateway for Courier Delivery Fees.
 * Multi-Tenant Brand Dynamic & Isolated.
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/services/rto_prevention_service.php';

$pdo = baby_katha_db();
RtoPreventionService::ensureSchema($pdo);

$token = trim((string)($_GET['token'] ?? ''));
$orderNumber = trim((string)($_GET['order'] ?? ''));
$order = null;

if ($token !== '') {
    $stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `rto_advance_token` = ? LIMIT 1");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($orderNumber !== '') {
    $stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `order_number` = ? LIMIT 1");
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Read contact/merchant numbers dynamically for order tenant
$tenantId = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);
$generalSettings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($tenantId) : [];
$siteName = !empty($generalSettings['site_name']) ? (string)$generalSettings['site_name'] : 'খাজুরা বাজার (KhajuraBazar Shop)';
$bkashNumber = (string)(!empty($generalSettings['support_phone']) ? $generalSettings['support_phone'] : '');
$nagadNumber = (string)(!empty($generalSettings['support_phone']) ? $generalSettings['support_phone'] : '');
$supportWa = (string)(!empty($generalSettings['support_whatsapp']) ? $generalSettings['support_whatsapp'] : $bkashNumber);

$submitted = false;
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order) {
    $trxId = strtoupper(trim((string)($_POST['trxid'] ?? '')));
    $method = strtolower(trim((string)($_POST['method'] ?? 'bkash')));
    $amount = (float)($order['rto_advance_required'] > 0 ? $order['rto_advance_required'] : 100.0);
    $senderPhone = trim((string)($_POST['sender_phone'] ?? ''));

    if ($trxId === '' || mb_strlen($trxId) < 6) {
        $errorMsg = 'অনুগ্রহ করে সঠিক ট্রানজেকশন আইডি (TrxID) প্রদান করুন।';
    } else {
        $up = $pdo->prepare("UPDATE `orders` SET 
            `rto_advance_trxid` = :trx,
            `rto_advance_method` = :method,
            `rto_advance_paid` = :amt,
            `rto_hold_status` = 'advance_submitted',
            `rto_hold_reason` = CONCAT(COALESCE(`rto_hold_reason`,''), ' | কাস্টমার TrxID: ', :trx_log, ' সাবমিট করেছে')
            WHERE `id` = :id");
        $up->execute(['trx' => $trxId, 'method' => $method, 'amt' => $amount, 'trx_log' => $trxId, 'id' => (int)$order['id']]);

        $log = $pdo->prepare("INSERT INTO `rto_advance_logs` (`tenant_id`, `order_id`, `phone`, `action`, `amount`, `trxid`, `notes`, `actor`, `created_at`) 
            VALUES (?, ?, ?, 'trxid_submitted', ?, ?, ?, 'Customer', NOW())");
        $log->execute([$tenantId, (int)$order['id'], $order['customer_phone'], $amount, $trxId, "Sender: {$senderPhone} ({$method})"]);

        $submitted = true;
        // Refresh order
        $stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `id` = ? LIMIT 1");
        $stmt->execute([(int)$order['id']]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$advanceAmt = (float)($order['rto_advance_required'] ?? 100.0);
if ($advanceAmt <= 0) $advanceAmt = 100.0;
$totalAmt = (float)($order['total_amount'] ?? 0.0);
$dueAmt = max(0.0, $totalAmt - $advanceAmt);
$isCleared = in_array((string)($order['rto_hold_status'] ?? ''), ['cleared', 'advance_submitted'], true);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ডেলিভারি চার্জ অগ্রিম পেমেন্ট | <?= htmlspecialchars($siteName) ?></title>
    <!-- FAANG-Grade Compiled Static Tailwind CSS -->
    <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= (string)(filemtime(__DIR__ . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Hind Siliguri', sans-serif; } </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-800 antialiased py-6 px-3 sm:px-6">
    <div class="max-w-lg mx-auto">
        <!-- Header Brand -->
        <div class="text-center mb-5">
            <a href="/" class="inline-flex items-center gap-2 text-xl font-black text-orange-600">
                <i class="fa-solid fa-shield-halved text-emerald-500"></i> <?= htmlspecialchars($siteName) ?>
            </a>
            <p class="text-xs text-slate-500 mt-0.5">নিরাপদ ও দ্রুততম হোম ডেলিভারি নিশ্চয়তা</p>
        </div>

        <?php if (!$order): ?>
        <div class="bg-white rounded-3xl p-6 sm:p-8 text-center shadow-sm border border-slate-200">
            <div class="w-16 h-16 bg-rose-50 text-rose-500 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h2 class="text-lg font-bold text-slate-900 mb-1">অর্ডার খুঁজে পাওয়া যায়নি</h2>
            <p class="text-xs text-slate-500 mb-5">দয়া করে সঠিক পেমেন্ট লিংক ব্যবহার করুন অথবা আপনার অর্ডার নম্বর দিয়ে খুঁজুন।</p>
            <form role="search" method="GET" class="flex gap-2">
                <label for="advance_order_search" class="sr-only">অর্ডার নম্বর দিয়ে খুঁজুন</label>
                <input type="text" id="advance_order_search" aria-label="অর্ডার নম্বর (যেমন: #AR-12345)" autocomplete="off" name="order" placeholder="অর্ডার নং (উদা: #AR-12345)" class="flex-1 px-4 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-orange-500 outline-none" required>
                <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold transition">খুঁজুন</button>
            </form>
        </div>
        <?php else: ?>

        <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
            <!-- Order Header Banner -->
            <div class="bg-gradient-to-r from-orange-500 to-amber-500 p-5 text-white">
                <div class="flex justify-between items-center">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider bg-white/20 px-2 py-0.5 rounded">অর্ডার বিবরণ</span>
                        <h1 class="text-lg font-black mt-1">#<?= htmlspecialchars((string)($order['order_number'] ?: $order['id'])) ?></h1>
                    </div>
                    <div class="text-right">
                        <span class="text-xs block text-orange-100">অগ্রিম চার্জ</span>
                        <span class="text-2xl font-black">৳<?= number_format($advanceAmt) ?></span>
                    </div>
                </div>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <!-- Customer info card -->
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80 text-xs space-y-1.5">
                    <div class="flex justify-between text-slate-600">
                        <span>গ্রাহকের নাম:</span>
                        <span class="font-bold text-slate-900"><?= htmlspecialchars((string)$order['customer_name']) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>ফোন নম্বর:</span>
                        <span class="font-bold text-slate-900"><?= htmlspecialchars((string)$order['customer_phone']) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>মোট অর্ডারের মূল্য:</span>
                        <span class="font-bold text-slate-900">৳<?= number_format($totalAmt) ?></span>
                    </div>
                    <div class="flex justify-between text-emerald-700 pt-1 border-t border-slate-200 font-semibold">
                        <span>পণ্য পেয়ে পরিশোধযোগ্য:</span>
                        <span class="font-black text-sm">৳<?= number_format($dueAmt) ?></span>
                    </div>
                </div>

                <!-- Explanation badge -->
                <div class="bg-amber-50 border border-amber-200 p-3.5 rounded-2xl flex gap-3 text-xs text-amber-900">
                    <i class="fa-solid fa-circle-info text-amber-600 text-base shrink-0 mt-0.5"></i>
                    <p class="leading-relaxed">
                        আপনার পার্সেলটি অতি দ্রুত কুরিয়ারে বুকিং ও হোম ডেলিভারি নিশ্চিত করতে শুধুমাত্র কুরিয়ার ফি <strong>৳<?= number_format($advanceAmt) ?> অগ্রিম</strong> গ্রহণ করা হচ্ছে। পণ্য হাতে পাওয়ার পর বাকি <strong>৳<?= number_format($dueAmt) ?></strong> ডেলিভারিম্যানকে দেবেন।
                    </p>
                </div>

                <?php if ($submitted || $isCleared): ?>
                    <?php include __DIR__ . '/includes/components/advance_payment_success.php'; ?>
                <?php else: ?>
                    <?php include __DIR__ . '/includes/components/advance_payment_form.php'; ?>
                <?php endif; ?>

                <div class="text-center pt-2">
                    <p class="text-[11px] text-slate-400">যেকোনো সহায়তায় কল/হোয়াটসঅ্যাপ: <a href="tel:<?= htmlspecialchars($supportWa) ?>" class="text-slate-600 font-bold"><?= htmlspecialchars($supportWa) ?></a></p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
