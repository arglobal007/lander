<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Branch Orders Hub
 * Orders Management, Live Filter & Courier Execution
 * FAANG Modular Architecture - Strictly < 280 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/branch_staff_service.php';
require_once __DIR__ . '/../includes/services/employee_page_assignment_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$pdo = baby_katha_db();

// Handle Status Change Action
$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && partner_verify_csrf()) {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = trim((string)($_POST['new_status'] ?? ''));
    if ($orderId > 0 && in_array($newStatus, ['pending', 'processing', 'shipped', 'delivered', 'returned', 'cancelled'])) {
        $upd = $pdo->prepare("UPDATE orders SET status = :st WHERE id = :id AND (branch_id = :bid OR assigned_employee_id = :pid)");
        $upd->execute(['st' => $newStatus, 'id' => $orderId, 'bid' => $branchId, 'pid' => $partnerId]);
        $flash = 'অর্ডার স্ট্যাটাস সফলভাবে আপডেট হয়েছে!';
    }
}

// Scoped Sub-staff & Allowed Facebook Pages Resolution
$subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
$staffIds = array_column($subStaff, 'id');
$teamInSql = "({$partnerId}" . (!empty($staffIds) ? (',' . implode(',', array_map('intval', $staffIds))) : '') . ")";
$storeId = (int)($partner['pathao_store_id'] ?? 0);

$partnerFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerId, (int)($partner['tenant_id'] ?? 1));
$fbIds = array_column($partnerFbs, 'id');

$scopeParts = ["o.assigned_employee_id IN {$teamInSql}"];
if ($branchId > 0) {
    $scopeParts[] = "(o.branch_id = {$branchId} AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id IN {$teamInSql}))";
}
if ($storeId > 0) {
    $scopeParts[] = "(o.courier_store_id = '{$storeId}' AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id IN {$teamInSql}))";
}
if (!empty($fbIds)) {
    $fbInSql = implode(',', array_map('intval', $fbIds));
    $scopeParts[] = "(o.fb_page_id IN ({$fbInSql}) AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0 OR o.assigned_employee_id IN {$teamInSql}))";
}
$scopeSql = "(" . implode(' OR ', $scopeParts) . ")";

// Filter & Search Params
$statusFilter = trim((string)($_GET['status'] ?? 'all'));
$search = trim((string)($_GET['q'] ?? ''));

$whereClauses = [$scopeSql, "o.deleted_at IS NULL"];
$params = [];

if ($statusFilter !== 'all' && $statusFilter !== '') {
    $whereClauses[] = "LOWER(o.status) = :st";
    $params['st'] = strtolower($statusFilter);
}

if ($search !== '') {
    $whereClauses[] = "(o.order_number LIKE :q OR o.customer_name LIKE :q OR o.customer_phone LIKE :q)";
    $params['q'] = '%' . $search . '%';
}

$whereSql = implode(' AND ', $whereClauses);
$stmt = $pdo->prepare("SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, 
                              o.total_amount, o.status, o.courier_provider, o.courier_tracking_code, o.order_date,
                              e.name AS staff_name
                       FROM orders o
                       LEFT JOIN employees e ON e.id = o.assigned_employee_id
                       WHERE {$whereSql}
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
            <h1 class="text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-emerald-400"></i>
                ব্রাঞ্চ অর্ডার হাব
            </h1>
            <p class="text-xs text-slate-400 mt-1">
                <?= htmlspecialchars($partner['branch_name']) ?> ব্রাঞ্চ ও আপনার সাব-টিমের সক্রিয় অর্ডারসমূহ (মোট: <?= count($orders) ?> টি)
            </p>
        </div>

        <form method="GET" class="flex items-center gap-2">
            <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-slate-500 text-xs"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="অর্ডার #, ফোন বা নাম..." 
                       class="pl-9 pr-4 py-2 text-xs rounded-xl bg-slate-900 border border-slate-700 text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 w-64">
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700">খুঁজুন</button>
        </form>
    </div>

    <?php if ($flash): ?>
    <div class="p-3.5 rounded-xl text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
        <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <!-- Status Filter Pills -->
    <div class="flex flex-wrap items-center gap-2 pb-2">
        <?php 
        $tabs = [
            'all' => 'সব অর্ডার',
            'processing' => 'প্রসেসিং',
            'shipped' => 'ডিসপ্যাচড',
            'delivered' => 'ডেলিভার্ড',
            'returned' => 'রিটার্নড',
            'cancelled' => 'বাতিল',
        ];
        foreach ($tabs as $key => $lbl):
            $isActive = ($statusFilter === $key);
        ?>
        <a href="?status=<?= $key ?>&q=<?= urlencode($search) ?>" 
           class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all <?= $isActive ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30' : 'bg-slate-800/80 text-slate-300 hover:bg-slate-700 border border-slate-700/60' ?>">
            <?= $lbl ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Orders Table -->
    <div class="executive-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="text-[11px] text-slate-400 uppercase bg-slate-800/60 border-b border-slate-700/60">
                    <tr>
                        <th class="py-3 px-4">অর্ডার #</th>
                        <th class="py-3 px-4">গ্রাহক বিবরণ</th>
                        <th class="py-3 px-4">ঠিকানা</th>
                        <th class="py-3 px-4">মূল্য</th>
                        <th class="py-3 px-4">কর্মী</th>
                        <th class="py-3 px-4">কুরিয়ার / ট্র্যাকিং</th>
                        <th class="py-3 px-4">স্ট্যাটাস</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50">
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-500 text-sm">
                            <i class="fa-solid fa-box-open text-3xl mb-2 text-slate-600 block"></i>
                            কোনো অর্ডার পাওয়া যায়নি।
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders as $o): 
                        $st = strtolower((string)$o['status']);
                        $badgeClass = 'bg-slate-700 text-slate-300';
                        if (in_array($st, ['delivered', 'completed'])) $badgeClass = 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30';
                        elseif (in_array($st, ['returned'])) $badgeClass = 'bg-rose-500/20 text-rose-400 border border-rose-500/30';
                        elseif (in_array($st, ['processing', 'pending'])) $badgeClass = 'bg-amber-500/20 text-amber-300 border border-amber-500/30';
                        elseif (in_array($st, ['shipped'])) $badgeClass = 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/30';
                    ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="py-3.5 px-4 font-mono font-bold text-white">
                            <?= htmlspecialchars($o['order_number'] ?? ('#' . $o['id'])) ?>
                            <span class="block text-[10px] text-slate-500 font-normal"><?= date('d M, h:i A', strtotime((string)$o['order_date'])) ?></span>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="block font-semibold text-slate-200"><?= htmlspecialchars($o['customer_name'] ?? 'N/A') ?></span>
                            <span class="font-mono text-slate-400"><?= htmlspecialchars($o['customer_phone'] ?? 'N/A') ?></span>
                        </td>
                        <td class="py-3.5 px-4 max-w-xs truncate text-slate-300 text-[11px]" title="<?= htmlspecialchars($o['shipping_address'] ?? '') ?>">
                            <?= htmlspecialchars($o['shipping_address'] ?? 'N/A') ?>
                        </td>
                        <td class="py-3.5 px-4 font-bold text-emerald-400">
                            ৳<?= number_format((float)($o['total_amount'] ?? 0), 0) ?>
                        </td>
                        <td class="py-3.5 px-4 text-slate-400">
                            <?= htmlspecialchars($o['staff_name'] ?? 'Self') ?>
                        </td>
                        <td class="py-3.5 px-4">
                            <?php if (!empty($o['courier_tracking_code'])): ?>
                            <span class="font-mono text-[11px] text-cyan-400"><?= htmlspecialchars($o['courier_tracking_code']) ?></span>
                            <?php else: ?>
                            <span class="text-slate-500 text-[11px]">নট সেন্ট</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $badgeClass ?>">
                                <?= htmlspecialchars(ucfirst($o['status'] ?? 'Pending')) ?>
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-right">
                            <form method="POST" class="inline-flex items-center gap-1">
                                <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">
                                <select name="new_status" onchange="this.form.submit()" 
                                        class="px-2 py-1 text-[11px] rounded bg-slate-900 border border-slate-700 text-slate-300 focus:outline-none">
                                    <option value="" disabled selected>স্ট্যাটাস</option>
                                    <option value="processing">প্রসেসিং</option>
                                    <option value="shipped">ডিসপ্যাচড</option>
                                    <option value="delivered">ডেলিভার্ড</option>
                                    <option value="cancelled">বাতিল</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
