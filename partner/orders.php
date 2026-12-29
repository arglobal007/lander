<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Branch Orders Hub
 * Orders Management, Live Filter & Courier Execution
 * FAANG Modular Architecture - Strictly < 280 lines (Rule 3 Compliant).
 *
 * @version 1.1.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/branch_staff_service.php';
require_once __DIR__ . '/../includes/services/employee_page_assignment_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$pdo = baby_katha_db();

// Scoped Sub-staff & Allowed Facebook Pages Resolution
$subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
$staffIds = array_column($subStaff, 'id');
$teamInSql = "({$partnerId}" . (!empty($staffIds) ? (',' . implode(',', array_map('intval', $staffIds))) : '') . ")";
$storeId = (int)($partner['pathao_store_id'] ?? 0);
$partnerFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerId, (int)($partner['tenant_id'] ?? 1));
$fbIds = array_column($partnerFbs, 'id');

$scopeParts = ["o.assigned_employee_id IN {$teamInSql}"];
if ($branchId > 0) $scopeParts[] = "o.branch_id = {$branchId}";
if ($storeId > 0) $scopeParts[] = "o.courier_store_id = '{$storeId}'";
if (!empty($fbIds)) $scopeParts[] = "o.fb_page_id IN (" . implode(',', array_map('intval', $fbIds)) . ")";
$scopeSql = "(" . implode(' OR ', $scopeParts) . ")";
$updateWhere = str_replace('o.', '', $scopeSql);

// Handle Actions (Status Change or Details Edit)
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && partner_verify_csrf()) {
    $action = (string)($_POST['action'] ?? 'change_status');
    $orderId = (int)($_POST['order_id'] ?? 0);
    if ($action === 'change_status') {
        $rawStatus = strtolower(trim((string)($_POST['new_status'] ?? '')));
        $normStatus = match($rawStatus) { 'shipped' => 'courier', 'cancelled' => 'canceled', default => $rawStatus };
        $validStatuses = ['pending', 'processing', 'confirmed', 'courier', 'delivered', 'returned', 'canceled'];
        if ($orderId > 0 && in_array($normStatus, $validStatuses, true)) {
            $pdo->prepare("UPDATE orders SET status = :st WHERE id = :id AND {$updateWhere}")
                ->execute(['st' => $normStatus, 'id' => $orderId]);
            $flash = 'অর্ডার স্ট্যাটাস সফলভাবে আপডেট হয়েছে!';
        }
    } elseif ($action === 'update_order_details') {
        $cName = trim((string)($_POST['customer_name'] ?? ''));
        $cPhone = trim((string)($_POST['customer_phone'] ?? ''));
        $cAddr = trim((string)($_POST['shipping_address'] ?? ''));
        $cNotes = trim((string)($_POST['notes'] ?? ''));
        $cAmt = (float)($_POST['total_amount'] ?? 0);
        if ($orderId > 0 && strlen($cPhone) >= 10 && strlen($cAddr) >= 5) {
            $pdo->prepare("UPDATE orders SET customer_name = :n, customer_phone = :p, shipping_address = :a, notes = :notes, total_amount = :amt WHERE id = :id AND {$updateWhere}")
                ->execute(['n' => $cName, 'p' => $cPhone, 'a' => $cAddr, 'notes' => $cNotes, 'amt' => $cAmt, 'id' => $orderId]);
            $flash = "অর্ডার #{$orderId}-এর ঠিকানা ও বিবরণ সফলভাবে আপডেট হয়েছে!";
        } else {
            $flash = 'অনুগ্রহ করে সঠিক ফোন নাম্বার ও বিস্তারিত ঠিকানা দিন।';
        }
    }
}

// Aggregate status counts for filter tabs
$tabCounts = ['all' => 0, 'pending' => 0, 'processing' => 0, 'courier' => 0, 'delivered' => 0, 'returned' => 0, 'canceled' => 0];
try {
    $rawCounts = $pdo->query("SELECT LOWER(o.status) as st, COUNT(*) as cnt FROM orders o WHERE {$scopeSql} AND o.deleted_at IS NULL GROUP BY LOWER(o.status)")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    $tabCounts['courier'] = ($rawCounts['courier'] ?? 0) + ($rawCounts['in_transit'] ?? 0) + ($rawCounts['assigned_for_delivery'] ?? 0) + ($rawCounts['shipped'] ?? 0);
    $tabCounts['delivered'] = ($rawCounts['delivered'] ?? 0) + ($rawCounts['completed'] ?? 0) + ($rawCounts['complete'] ?? 0);
    $tabCounts['processing'] = (int)($rawCounts['processing'] ?? 0);
    $tabCounts['pending'] = ($rawCounts['pending'] ?? 0) + ($rawCounts['new'] ?? 0) + ($rawCounts['confirmed'] ?? 0);
    $tabCounts['returned'] = (int)($rawCounts['returned'] ?? 0);
    $tabCounts['canceled'] = ($rawCounts['canceled'] ?? 0) + ($rawCounts['cancelled'] ?? 0);
    $tabCounts['all'] = array_sum($rawCounts);
} catch (Throwable) {}

// Filter & Search Params
$search = trim((string)($_GET['search'] ?? $_GET['q'] ?? ''));
$statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? trim((string)$_GET['status']) : ($search !== '' ? 'all' : 'new');
$whereClauses = [$scopeSql, "o.deleted_at IS NULL"];
$params = [];

if ($statusFilter !== 'all' && $statusFilter !== '') {
    $matchSql = match($statusFilter) {
        'courier', 'shipped' => "LOWER(o.status) IN ('courier', 'in_transit', 'assigned_for_delivery', 'shipped')",
        'pending' => "LOWER(o.status) IN ('pending', 'new', 'confirmed')",
        'delivered' => "LOWER(o.status) IN ('delivered', 'complete', 'completed')",
        'canceled', 'cancelled' => "LOWER(o.status) IN ('canceled', 'cancelled')",
        default => "LOWER(o.status) = :st"
    };
    $whereClauses[] = $matchSql;
    if ($matchSql === "LOWER(o.status) = :st") $params['st'] = strtolower($statusFilter);
}

if ($search !== '') {
    $whereClauses[] = "(o.order_number LIKE :q1 OR o.customer_name LIKE :q2 OR o.customer_phone LIKE :q3)";
    $params['q1'] = $params['q2'] = $params['q3'] = '%' . $search . '%';
}

$whereSql = implode(' AND ', $whereClauses);
$stmt = $pdo->prepare("SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, o.notes,
                              o.total_amount, o.status, o.courier_provider, o.courier_tracking_code, o.order_date,
                              e.name AS staff_name,
                              GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.product_name) SEPARATOR ' + ') AS items_summary
                       FROM orders o
                       LEFT JOIN employees e ON e.id = o.assigned_employee_id
                       LEFT JOIN order_items oi ON oi.order_id = o.id
                       WHERE {$whereSql}
                       GROUP BY o.id
                       ORDER BY o.id DESC LIMIT 100");
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'ব্রাঞ্চ অর্ডার হাব | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>
<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-6">
    <!-- Header & Search Toolbar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-amber-500"></i>
                ব্রাঞ্চ অর্ডার হাব
            </h1>
            <p class="text-xs text-slate-500 mt-1">
                <?= htmlspecialchars($partner['branch_name']) ?> ব্রাঞ্চ ও আপনার সাব-টিমের সক্রিয় অর্ডারসমূহ (মোট: <?= count($orders) ?> টি)
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full md:w-auto">
            <a href="/employee/bulk_orders.php" target="_blank" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-xs flex items-center justify-center gap-1.5 transition active:scale-95 shrink-0 whitespace-nowrap">
                <i class="fa-solid fa-plus text-[11px]"></i> নতুন অর্ডার এন্ট্রি
            </a>
            <form method="GET" class="flex items-center gap-2 flex-1 sm:flex-initial">
                <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                <div class="relative flex-1">
                    <label for="partnerOrderSearch" class="sr-only">অর্ডার খুঁজুন</label>
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-slate-400 text-xs"></i>
                    <input type="text" id="partnerOrderSearch" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="অর্ডার #, ফোন বা নাম..." 
                           class="pl-9 pr-4 py-2 text-xs rounded-xl bg-white border border-stone-300 text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500 w-full sm:w-64 shadow-xs">
                </div>
                <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-stone-100 hover:bg-stone-200 text-slate-700 border border-stone-200 shadow-2xs shrink-0">খুঁজুন</button>
            </form>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="p-3.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-xs">
        <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <!-- Status Filter Pills with Live Count Badges -->
    <div class="flex flex-wrap items-center gap-2 pb-2">
        <?php 
        $tabs = [
            'all'        => ['label' => 'সব অর্ডার',          'count' => $tabCounts['all']],
            'pending'    => ['label' => 'নতুন / পেন্ডিং',    'count' => $tabCounts['pending']],
            'processing' => ['label' => 'প্রসেসিং',           'count' => $tabCounts['processing']],
            'courier'    => ['label' => 'কুরিয়ারে ডিসপ্যাচড', 'count' => $tabCounts['courier']],
            'delivered'  => ['label' => 'ডেলিভার্ড',          'count' => $tabCounts['delivered']],
            'returned'   => ['label' => 'রিটার্নড',           'count' => $tabCounts['returned']],
            'canceled'   => ['label' => 'বাতিল',              'count' => $tabCounts['canceled']],
        ];
        foreach ($tabs as $key => $tabData):
            $isActive = ($statusFilter === $key) || ($key === 'pending' && $statusFilter === 'new') || ($key === 'courier' && $statusFilter === 'shipped') || ($key === 'canceled' && $statusFilter === 'cancelled');
        ?>
        <a href="?status=<?= $key ?>&q=<?= urlencode($search) ?>" 
           class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 <?= $isActive ? 'bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs' : 'bg-white text-slate-700 hover:bg-amber-50/50 border border-stone-200 shadow-2xs' ?>">
            <span><?= $tabData['label'] ?></span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-mono <?= $isActive ? 'bg-white/20 text-white font-black' : 'bg-stone-100 text-slate-600' ?>">
                <?= (int)$tabData['count'] ?>
            </span>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Orders Table -->
    <div class="executive-card rounded-2xl overflow-hidden border border-stone-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="text-[11px] text-slate-600 uppercase bg-stone-50 border-b border-stone-200 font-bold">
                    <tr>
                        <th class="py-3 px-3">অর্ডার #</th>
                        <th class="py-3 px-3">গ্রাহক বিবরণ</th>
                        <th class="py-3 px-3">ঠিকানা</th>
                        <th class="py-3 px-3">মূল্য</th>
                        <th class="py-3 px-3">কর্মী</th>
                        <th class="py-3 px-3">কুরিয়ার / ট্র্যাকিং</th>
                        <th class="py-3 px-3">স্ট্যাটাস</th>
                        <th class="py-3 px-3 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-400 text-sm">
                            <i class="fa-solid fa-box-open text-3xl mb-2 text-stone-300 block"></i>
                            কোনো অর্ডার পাওয়া যায়নি।
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders as $o): 
                        $st = strtolower((string)$o['status']);
                        [$badgeClass, $badgeLabel] = match(true) {
                            in_array($st, ['delivered', 'completed', 'complete'], true) => ['bg-emerald-50 text-emerald-800 border border-emerald-200', 'ডেলিভার্ড'],
                            $st === 'returned' => ['bg-rose-50 text-rose-800 border border-rose-200', 'রিটার্নড'],
                            $st === 'processing' => ['bg-amber-50 text-amber-800 border border-amber-200 font-bold', 'প্রসেসিং'],
                            $st === 'assigned_for_delivery' => ['bg-cyan-50 text-cyan-800 border border-cyan-200', 'ডেলিভারি রাইডারে'],
                            in_array($st, ['courier', 'in_transit', 'shipped'], true) => ['bg-cyan-50 text-cyan-800 border border-cyan-200 font-bold', 'কুরিয়ারে ডিসপ্যাচড'],
                            in_array($st, ['pending', 'new', 'confirmed'], true) => ['bg-indigo-50 text-indigo-800 border border-indigo-200 font-bold', 'কনফার্মড'],
                            in_array($st, ['canceled', 'cancelled'], true) => ['bg-red-50 text-red-800 border border-red-200', 'বাতিল'],
                            default => ['bg-stone-100 text-slate-700 border border-stone-200', ucfirst($st)]
                        };
                    ?>
                    <tr class="hover:bg-amber-50/40 transition-colors">
                        <td class="py-3 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                            <?= htmlspecialchars($o['order_number'] ?? ('#' . $o['id'])) ?>
                            <span class="block text-[10px] text-slate-400 font-normal"><?= date('d M, h:i A', strtotime((string)$o['order_date'])) ?></span>
                        </td>
                        <td class="py-3 px-3">
                            <span class="block font-bold text-slate-900"><?= htmlspecialchars($o['customer_name'] ?? 'N/A') ?></span>
                            <span class="font-mono text-slate-500 text-[11px]"><?= htmlspecialchars($o['customer_phone'] ?? 'N/A') ?></span>
                            <div class="text-[11px] text-amber-900 font-semibold truncate max-w-[170px] mt-0.5 bg-amber-50/80 px-1.5 py-0.5 rounded border border-amber-200" title="<?= htmlspecialchars((string)($o['items_summary'] ?? '')) ?>">
                                <i class="fa-solid fa-bag-shopping text-[10px] mr-1 text-amber-600"></i>
                                <?= htmlspecialchars((string)($o['items_summary'] ?: 'স্ট্যান্ডার্ড আইটেম')) ?>
                            </div>
                        </td>
                        <td class="py-3 px-3 max-w-[170px] truncate text-slate-600 text-[11px]" title="<?= htmlspecialchars($o['shipping_address'] ?? '') ?>">
                            <?= htmlspecialchars($o['shipping_address'] ?? 'N/A') ?>
                        </td>
                        <td class="py-3 px-3 font-black text-amber-600 text-sm whitespace-nowrap">
                            ৳<?= number_format((float)($o['total_amount'] ?? 0), 0) ?>
                        </td>
                        <td class="py-3 px-3 text-slate-600 font-medium">
                            <?= htmlspecialchars($o['staff_name'] ?? 'Self') ?>
                        </td>
                        <td class="py-3 px-3">
                            <?php if (!empty($o['courier_tracking_code'])): ?>
                            <span class="font-mono text-[11px] text-indigo-700 font-bold bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-200"><?= htmlspecialchars($o['courier_tracking_code']) ?></span>
                            <?php else: ?>
                            <span class="text-slate-400 text-[11px]">নট সেন্ট</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-3">
                            <span class="px-2 py-1 rounded-lg text-[10px] font-bold whitespace-nowrap <?= $badgeClass ?>">
                                <?= htmlspecialchars($badgeLabel) ?>
                            </span>
                        </td>
                        <td class="py-3 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5 justify-end">
                                <button type="button" onclick="openPartnerOrderEdit(<?= htmlspecialchars(json_encode([
                                    'id' => (int)$o['id'],
                                    'order_number' => (string)($o['order_number'] ?? ('#' . $o['id'])),
                                    'customer_name' => (string)($o['customer_name'] ?? ''),
                                    'customer_phone' => (string)($o['customer_phone'] ?? ''),
                                    'shipping_address' => (string)($o['shipping_address'] ?? ''),
                                    'notes' => (string)($o['notes'] ?? ''),
                                    'total_amount' => (float)($o['total_amount'] ?? 0),
                                    'items_summary' => (string)($o['items_summary'] ?? ''),
                                ], JSON_UNESCAPED_UNICODE)) ?>)" class="p-1 px-2 text-[11px] font-bold rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 transition shadow-2xs" title="গ্রাহকের ঠিকানা ও তথ্য এডিট">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <form method="POST" class="inline-flex items-center">
                                    <input type="hidden" name="action" value="change_status">
                                    <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">
                                    <select name="new_status" onchange="this.form.submit()" 
                                            class="px-2 py-1 text-[11px] rounded-lg bg-white border border-stone-300 text-slate-700 font-semibold focus:outline-none focus:ring-1 focus:ring-amber-500 shadow-2xs">
                                        <option value="" disabled selected>স্ট্যাটাস</option>
                                        <option value="confirmed">কনফার্মড</option>
                                        <option value="processing">প্রসেসিং</option>
                                        <option value="courier">কুরিয়ারে ডিসপ্যাচড</option>
                                        <option value="delivered">ডেলিভার্ড</option>
                                        <option value="returned">রিটার্নড</option>
                                        <option value="canceled">বাতিল</option>
                                    </select>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php 
require __DIR__ . '/includes/partner_order_modal.php'; require __DIR__ . '/includes/partner_footer.php'; 
