<?php
declare(strict_types=1);

/**
 * Unified Multi-Panel Notification Center Service
 * Aggregates actionable alerts (new orders, courier return risks, abandoned carts, low stock)
 * with role-aware deep-links so clicking any item opens the exact resolution screen.
 * Strictly <= 160 lines (FAANG Rule 3 Compliant).
 *
 * @version 1.0.0
 */
final class NotificationCenterService
{
    public static function getFeed(PDO $pdo, int $tenantId, string $role, ?int $employeeId = null): array
    {
        $items = [];
        $portal = match ($role) {
            'admin'      => '/admin',
            'partner'    => '/partner',
            'superadmin' => '/superadmin',
            default      => '/employee',
        };
        $ordersBase = ($role === 'superadmin') ? '/superadmin/index.php' : "{$portal}/orders.php";

        // 1. Untouched / New Orders (Actionable Call Queue)
        try {
            $where = ['tenant_id = :tid', 'deleted_at IS NULL', "status IN ('new', 'pending')", 'order_date >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)'];
            $params = ['tid' => $tenantId];
            if ($employeeId !== null && in_array($role, ['employee', 'partner'], true)) {
                $where[] = '(assigned_employee_id = :eid OR assigned_employee_id IS NULL OR assigned_employee_id = 0)';
                $params['eid'] = $employeeId;
            }
            $sql = "SELECT id, order_number, customer_name, total_amount, DATE_FORMAT(CONVERT_TZ(order_date, '+00:00', '+06:00'), '%Y-%m-%d %H:%i:%s') AS order_date_dhaka FROM orders WHERE "
                 . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 6';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $ordNo = (string)($row['order_number'] ?: $row['id']);
                $items[] = [
                    'id'       => 'new_ord_' . (int)$row['id'],
                    'category' => 'new_order',
                    'severity' => 'amber',
                    'icon'     => '🛍️',
                    'title'    => "নতুন অর্ডার #{$ordNo} — ৳" . number_format((float)$row['total_amount']),
                    'subtitle' => trim((string)$row['customer_name']) . ' • কল ও কনফার্ম বাকি',
                    'time'     => (string)($row['order_date_dhaka'] ?? $row['order_date'] ?? ''),
                    'url'      => $ordersBase . '?search=' . rawurlencode($ordNo) . '&open_order=' . (int)$row['id'] . '&alert_type=new_order&alert_reason=' . rawurlencode('নতুন অর্ডার — কল ও কনফার্ম বাকি'),
                ];
            }
        } catch (Throwable) {}

        // 2. Courier OTP / Return Risk / Hold / Attempt Alerts (Strictly scoped to assigned employee or all for admin)
        try {
            $rtoWhere = [
                'tenant_id = :tid',
                'deleted_at IS NULL',
                "status IN ('courier', 'assigned_for_delivery', 'shipped', 'in_transit', 'on_hold')",
                "(LOWER(COALESCE(courier_status,'')) REGEXP 'hold|return|attempt|fail|cancel|partial|exchange')",
            ];
            $rtoParams = ['tid' => $tenantId];
            if ($employeeId !== null && in_array($role, ['employee', 'partner'], true)) {
                $rtoWhere[] = 'assigned_employee_id = :eid';
                $rtoParams['eid'] = $employeeId;
            }
            $rtoLimit = ($role === 'admin') ? 8 : 10;
            $rtoSql = 'SELECT id, order_number, customer_name, courier_status, courier_provider FROM orders WHERE '
                    . implode(' AND ', $rtoWhere) . " ORDER BY id DESC LIMIT {$rtoLimit}";
            $stmt = $pdo->prepare($rtoSql);
            $stmt->execute($rtoParams);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $ordNo = (string)($row['order_number'] ?: $row['id']);
                $cStat = trim((string)($row['courier_status'] ?: 'Hold / Risk'));
                $isOtpEvent = (bool)preg_match('/partial|exchange|paid_return/i', $cStat);
                $alertType = $isOtpEvent ? 'otp_action' : 'return_risk';
                $reason = $isOtpEvent
                    ? "{$cStat} — Pathao-তে OTP দিয়ে ডেলিভারি/রিটার্ন কনফার্ম করতে হতে পারে"
                    : "{$cStat} — কাস্টমার বা রাইডারকে কল করে ফলোআপ করুন";
                $items[] = [
                    'id'       => 'rto_' . (int)$row['id'],
                    'category' => $alertType,
                    'severity' => $isOtpEvent ? 'amber' : 'rose',
                    'icon'     => $isOtpEvent ? '🔐' : '⚠️',
                    'title'    => ($isOtpEvent ? "OTP / অ্যাকশন #{$ordNo} ({$cStat})" : "রিটার্ন ঝুঁকি #{$ordNo} ({$cStat})"),
                    'subtitle' => trim((string)$row['customer_name']) . ($isOtpEvent ? ' • OTP চেক প্রয়োজন' : ' • দ্রুত ফলোআপ প্রয়োজন'),
                    'time'     => '',
                    'url'      => "{$ordersBase}?search=" . rawurlencode($ordNo) . '&open_order=' . (int)$row['id'] . "&alert_type={$alertType}&alert_reason=" . rawurlencode($reason),
                ];
            }
        } catch (Throwable) {}

        // 3. Abandoned Carts (Admin)
        if ($role === 'admin') {
            try {
                $cnt = (int)$pdo->query("SELECT COUNT(*) FROM abandoned_carts WHERE tenant_id = {$tenantId} AND status = 'abandoned'")->fetchColumn();
                if ($cnt > 0) {
                    $items[] = [
                        'id'       => 'abandoned_summary',
                        'category' => 'abandoned_cart',
                        'severity' => 'sky',
                        'icon'     => '🛒',
                        'title'    => "{$cnt}টি অসম্পূর্ণ কার্ট ড্রপ-অফ",
                        'subtitle' => '১-ক্লিকে WhatsApp রিকভারি মেসেজ পাঠান',
                        'time'     => 'লাইভ',
                        'url'      => '/admin/abandoned_carts.php',
                    ];
                }
            } catch (Throwable) {}

            // 4. Critical Low Stock (Admin)
            try {
                $lowCnt = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE tenant_id = {$tenantId} AND deleted_at IS NULL AND status IN ('Active', 'Published') AND stock_quantity <= 5")->fetchColumn();
                if ($lowCnt > 0) {
                    $items[] = [
                        'id'       => 'low_stock_summary',
                        'category' => 'low_stock',
                        'severity' => 'rose',
                        'icon'     => '📦',
                        'title'    => "{$lowCnt}টি পণ্যের স্টক ক্রিটিক্যাল (≤৫)",
                        'subtitle' => 'স্টক শেষ হওয়ার আগে রি-স্টক চেক করুন',
                        'time'     => 'সতর্কতা',
                        'url'      => '/admin/warehouse_radar.php?tier=critical',
                    ];
                }
            } catch (Throwable) {}
        }

        return [
            'ok'          => true,
            'role'        => $role,
            'total_count' => count($items),
            'items'       => $items,
        ];
    }
}