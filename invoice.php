<?php
declare(strict_types=1);

/**
 * Enterprise Digital Cash Memo & Packing Slip Generator
 * FAANG-Grade Anti-IDOR Token Authorization Guard & Thermal Slip / A4 Print Support.
 *
 * Line Limit: Strictly < 210 lines (FAANG Modular Rule 3 Safe Buffer).
 * @version 3.287.0
 */

require_once __DIR__ . '/system/bootstrap.php';

$pdo = baby_katha_db();
$token = trim((string)($_GET['token'] ?? ''));
$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isAdmin = (!empty($_SESSION['superadmin_logged_in']) || (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null));

$order = null;
if ($token !== '' && preg_match('/^[a-f0-9]{64}$/i', $token)) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE access_token = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->execute([$token]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($orderId > 0 && $isAdmin) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$order) {
    require_once __DIR__ . '/includes/views/invoice_unauthorized_view.php';
}

$actualOrderId = (int)$order['id'];
$itemStmt = $pdo->prepare("SELECT oi.quantity, oi.price_per_unit, COALESCE(NULLIF(oi.product_name, ''), NULLIF(p.name, ''), 'পণ্য') as name FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
$itemStmt->execute([$actualOrderId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

$subtotal = 0.0;
foreach ($items as $it) { $subtotal += ((float)$it['price_per_unit'] * (int)$it['quantity']); }
$totalAmount = (float)$order['total_amount'];
$deliveryFee = max(0.0, $totalAmount - $subtotal);
$orderNumber = htmlspecialchars((string)($order['order_number'] ?: ('#ORD-' . $actualOrderId)));
$customerName = htmlspecialchars((string)($order['customer_name'] ?? 'সম্মানিত গ্রাহক'));
$customerPhone = htmlspecialchars((string)($order['customer_phone'] ?? ''));
$shippingAddress = nl2br(htmlspecialchars((string)($order['shipping_address'] ?? '')));
$orderDate = !empty($order['order_date']) ? date('d M Y, h:i A', strtotime((string)$order['order_date'])) : date('d M Y');
$status = ucfirst(htmlspecialchars((string)($order['status'] ?? 'Pending')));
$orderTenantId = (int)($order['tenant_id'] ?? 1);
$assignedEmployeeId = !empty($order['assigned_employee_id']) ? (int)$order['assigned_employee_id'] : null;

// 1. Resolve Assigned Employee Phone (First Priority)
$employeePhone = null;
if ($assignedEmployeeId > 0) {
    try {
        $eStmt = $pdo->prepare("SELECT phone FROM employees WHERE id = ? AND is_active = 1 LIMIT 1");
        $eStmt->execute([$assignedEmployeeId]);
        $empPhone = trim((string)($eStmt->fetchColumn() ?: ''));
        if ($empPhone !== '') {
            $employeePhone = $empPhone;
        }
    } catch (Throwable $e) {}
}

// 2. Resolve Tenant Identity & Contacts
$siteName = 'KhajuraBazar.store';
$supportPhone = '01836291136';
$supportEmail = 'support@khajurabazar.store';
$logoLetter = 'K';

if ($orderTenantId === 5) {
    $siteName = 'mayamonibd.com';
    $supportPhone = $employeePhone ?: '01777-239330';
    $supportEmail = 'support@mayamonibd.com';
    $logoLetter = 'M';
} elseif ($orderTenantId > 1) {
    try {
        $tStmt = $pdo->prepare("SELECT name, company_name, custom_domain, phone FROM tenants WHERE id = ? LIMIT 1");
        $tStmt->execute([$orderTenantId]);
        if ($tRow = $tStmt->fetch(PDO::FETCH_ASSOC)) {
            $siteName = !empty($tRow['custom_domain']) ? $tRow['custom_domain'] : (!empty($tRow['name']) ? $tRow['name'] : 'Online Store');
            $supportPhone = $employeePhone ?: (!empty($tRow['phone']) ? $tRow['phone'] : '01777239330');
            $supportEmail = 'support@' . (!empty($tRow['custom_domain']) ? $tRow['custom_domain'] : 'khajurabazar.store');
            $logoLetter = strtoupper(substr($siteName, 0, 1)) ?: 'T';
        }
    } catch (Throwable $e) {}
} else {
    if ($employeePhone) {
        $supportPhone = $employeePhone;
    }
}

$rawSupportDigits = preg_replace('/\D+/', '', $supportPhone);
$waPhone = str_starts_with($rawSupportDigits, '0') ? ('88' . $rawSupportDigits) : (!str_starts_with($rawSupportDigits, '88') ? ('880' . $rawSupportDigits) : $rawSupportDigits);
$waInvoiceUrl = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode('আসসালামু আলাইকুম, ক্যাশ মেমো ' . $orderNumber . ' সম্পর্কিত তথ্যের জন্য যোগাযোগ করছি।');
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash Memo <?= $orderNumber ?> | <?= $siteName ?></title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg" />
    <link rel="stylesheet" href="assets/css/tailwind.prod.css?v=<?= time() ?>" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; color: #000 !important; }
            .memo-container { box-shadow: none !important; border: 1px solid #cbd5e1 !important; width: 100% !important; max-width: 100% !important; margin: 0 !important; border-radius: 0 !important; }
        }
        .thermal-active { max-width: 80mm !important; font-size: 11px !important; margin: 0 auto !important; padding: 12px !important; }
        .thermal-active .header-flex { flex-direction: column !important; align-items: flex-start !important; gap: 8px !important; }
        .thermal-active .header-badge { text-align: left !important; }
        .thermal-active th, .thermal-active td { padding-left: 6px !important; padding-right: 6px !important; }
        .thermal-active .hide-thermal { display: none !important; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-6 px-3 sm:px-6 flex flex-col items-center">
    <!-- Action Bar (Screen Only) -->
    <div class="no-print w-full max-w-2xl mb-4 flex flex-wrap items-center justify-between gap-3 bg-white p-3.5 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex items-center gap-2">
            <a href="thank_you.php?token=<?= urlencode((string)($order['access_token'] ?? $token)) ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> অর্ডার পেজ
            </a>
            <span class="text-xs sm:text-sm font-bold text-slate-800">ক্যাশ মেমো #<?= $orderNumber ?></span>
        </div>
        <div class="flex items-center gap-2">
            <a href="track.php?order=<?= urlencode((string)$orderNumber) ?>" class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5"><i class="fa-solid fa-truck-fast"></i> লাইভ ট্র্যাক</a>
            <a href="<?= htmlspecialchars($waInvoiceUrl) ?>" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
            <button onclick="toggleThermal()" id="thermalBtn" type="button" aria-label="Toggle POS 80mm Thermal Receipt View" class="px-3 py-1.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition"><i class="fa-solid fa-receipt mr-1"></i> POS 80mm</button>
            <button onclick="window.print()" type="button" aria-label="Print Invoice or Save PDF" class="px-4 py-1.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer"><i class="fa-solid fa-print"></i> প্রিন্ট</button>
        </div>
    </div>

    <!-- Main Memo Container -->
    <div id="memoCard" class="memo-container w-full max-w-2xl bg-white rounded-2xl shadow-lg border border-slate-200 p-6 sm:p-8 relative overflow-hidden transition-all duration-200">
        <div class="flex items-start justify-between border-b border-slate-200 pb-5 mb-5 header-flex">
            <div>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-rose-600 flex items-center justify-center text-white font-extrabold text-lg"><?= $logoLetter ?></div>
                    <span class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight"><?= $siteName ?></span>
                </div>
                <p class="text-xs text-slate-500 mt-1">কাস্টমার কেয়ার: <?= $supportPhone ?> | <?= $supportEmail ?></p>
                <p class="text-xs text-slate-500">Dhaka, Bangladesh</p>
            </div>
            <div class="text-right header-badge">
                <span class="inline-block px-3 py-1 text-xs font-extrabold uppercase tracking-wider bg-rose-50 text-rose-700 border border-rose-200 rounded-lg">CUSTOMER CASH MEMO</span>
                <p class="text-xs text-slate-500 mt-1.5">অর্ডার নং: <strong class="text-slate-800 font-mono"><?= $orderNumber ?></strong></p>
                <p class="text-xs text-slate-400">তারিখ: <?= $orderDate ?></p>
            </div>
        </div>

        <!-- Customer & Order Meta -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50/80 p-4 rounded-xl border border-slate-200/60 mb-5 text-xs sm:text-sm">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">গ্রাহকের বিবরণ</span>
                <p class="font-bold text-slate-800 text-sm sm:text-base"><?= $customerName ?></p>
                <p class="font-mono text-slate-600 font-medium"><?= $customerPhone ?></p>
                <div class="text-slate-600 mt-1 leading-snug"><?= $shippingAddress ?></div>
            </div>
            <div class="sm:text-right">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block mb-1">পেমেন্ট ও ডেলিভারি বিবরণ</span>
                <p class="text-slate-700 font-medium">পেমেন্ট মেথড: <strong class="text-slate-900">ক্যাশ অন ডেলিভারি (COD)</strong></p>
                <p class="text-slate-700 font-medium">ডেলিভারি স্ট্যাটাস: <span class="inline-block px-2 py-0.5 rounded text-xs font-bold bg-amber-100 text-amber-800"><?= $status ?></span></p>
                <p class="text-slate-500 text-xs mt-1">পার্সেল হাতে পেয়ে মূল্য পরিশোধ করুন</p>
            </div>
        </div>

        <!-- Items Table -->
        <div class="border border-slate-200 rounded-xl overflow-hidden mb-5">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200">
                        <th class="py-2.5 px-3">বিবরণ</th>
                        <th class="py-2.5 px-3 text-center">পরিমাণ</th>
                        <th class="py-2.5 px-3 text-right">একক মূল্য</th>
                        <th class="py-2.5 px-3 text-right">মোট (৳)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!empty($items)): foreach ($items as $item): $qty = (int)$item['quantity']; $uP = (float)$item['price_per_unit']; ?>
                    <tr class="hover:bg-slate-50/50">
                        <td class="py-2.5 px-3 font-semibold text-slate-800"><?= htmlspecialchars((string)$item['name']) ?></td>
                        <td class="py-2.5 px-3 text-center font-mono font-medium"><?= $qty ?></td>
                        <td class="py-2.5 px-3 text-right font-mono">৳<?= number_format($uP, 0) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800">৳<?= number_format($qty * $uP, 0) ?></td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="4" class="py-4 text-center text-slate-500">পণ্যের তথ্য উপলব্ধ নেই।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Summary & Totals -->
        <div class="flex justify-end mb-6">
            <div class="w-full sm:w-64 space-y-1.5 text-xs sm:text-sm">
                <div class="flex justify-between text-slate-600"><span>সাবটোটাল:</span><span class="font-mono font-semibold">৳<?= number_format($subtotal, 0) ?></span></div>
                <div class="flex justify-between text-slate-600"><span>ডেলিভারি চার্জ:</span><span class="font-mono font-semibold">৳<?= number_format($deliveryFee, 0) ?></span></div>
                <div class="border-t border-slate-300 pt-2 flex justify-between font-extrabold text-slate-900 text-sm sm:text-base">
                    <span>সর্বমোট প্রদেয়:</span><span class="font-mono text-rose-600">৳<?= number_format($totalAmount, 0) ?></span>
                </div>
            </div>
        </div>

        <!-- Footer / Instructions & Verification -->
        <div class="border-t border-slate-200 pt-4 text-center sm:text-left flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                <p class="font-semibold text-slate-700">⚠️ গ্রাহক নির্দেশিকা:</p>
                <p>ডেলিভারিম্যানের উপস্থিতিতে পার্সেল চেক করে গ্রহণ করুন। প্রয়োজনে: <a href="tel:<?= preg_replace('/\D+/', '', $supportPhone) ?>" class="text-rose-600 font-bold"><?= $supportPhone ?></a> অথবা <a href="<?= htmlspecialchars($waInvoiceUrl) ?>" target="_blank" rel="noopener noreferrer" class="text-emerald-600 font-bold hover:underline"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a></p>
            </div>
            <div class="text-right">
                <span class="inline-block px-2.5 py-1 bg-emerald-50 text-emerald-700 font-bold border border-emerald-200 rounded text-[11px]">
                    <i class="fa-solid fa-circle-check text-emerald-500 mr-1"></i> VERIFIED MEMO
                </span>
            </div>
        </div>
    </div>

    <script>
        function toggleThermal() {
            const card = document.getElementById('memoCard');
            const btn = document.getElementById('thermalBtn');
            card.classList.toggle('thermal-active');
            if (card.classList.contains('thermal-active')) {
                btn.innerHTML = '<i class="fa-solid fa-file-invoice mr-1"></i> A4 View';
                btn.classList.add('bg-slate-200');
            } else {
                btn.innerHTML = '<i class="fa-solid fa-receipt mr-1"></i> POS 80mm';
                btn.classList.remove('bg-slate-200');
            }
        }
    </script>
</body>
</html>
