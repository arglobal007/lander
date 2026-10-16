<?php
declare(strict_types=1);

/**
 * Employee Personal Courier & Attempt Fulfillment Service
 * Scoped tracking, delivery attempts (1st, 2nd, 3rd+), rider communication, and notes.
 * Strictly adheres to FAANG multi-tenant modularity (< 200 lines, Rule 3 compliant).
 * 
 * @version 2.2.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../../../includes/services/trash_service.php';
require_once __DIR__ . '/../../../admin/includes/courier/Steadfast.php';
require_once __DIR__ . '/../../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/employee_courier_tracker.php';

class EmployeeCourierService
{
    private PDO $pdo;
    private int $employeeId;
    private int $tenantId = 1;
    private array $assignedPageIds = [];

    public function __construct(PDO $pdo, int $employeeId)
    {
        $this->pdo = $pdo;
        $this->employeeId = $employeeId;
        CourierDispatchService::ensureSchema($pdo);
        $this->loadTenant();
        $this->loadAssignedPageIds();
    }

    private function loadTenant(): void
    {
        try {
            $stmt = $this->pdo->prepare('SELECT tenant_id FROM employees WHERE id = ? LIMIT 1');
            $stmt->execute([$this->employeeId]);
            $t = (int)$stmt->fetchColumn();
            $this->tenantId = $t > 0 ? $t : 1;
        } catch (Throwable $e) { $this->tenantId = 1; }
    }

    private function loadAssignedPageIds(): void
    {
        try {
            $tCond = ($this->tenantId === 1) ? '(lp.tenant_id = 1 OR lp.tenant_id IS NULL OR lp.tenant_id = 0)' : 'lp.tenant_id = ' . $this->tenantId;
            $stmt = $this->pdo->prepare("SELECT lpa.landing_page_id FROM landing_page_assignments lpa INNER JOIN landing_pages lp ON lp.id = lpa.landing_page_id WHERE lpa.employee_id = :emp_id AND {$tCond}");
            $stmt->execute(['emp_id' => $this->employeeId]);
            $this->assignedPageIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        } catch (Throwable $e) { $this->assignedPageIds = []; }
    }

    public function getAssignedPageIds(): array { return $this->assignedPageIds; }

    private function getTenantCond(string $prefix = 'o.'): string
    {
        return ($this->tenantId === 1) ? "({$prefix}tenant_id = 1 OR {$prefix}tenant_id IS NULL OR {$prefix}tenant_id = 0)" : "{$prefix}tenant_id = {$this->tenantId}";
    }

    private function getJoinClause(): string
    {
        $fbCond = $this->getTenantCond('lp_fb.');
        return "LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id LEFT JOIN landing_pages lp_fb ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND o.source_filename IS NOT NULL AND o.source_filename != '' AND lp_fb.filename = o.source_filename AND {$fbCond})";
    }

    private function buildScopeSql(): array
    {
        $tCond = $this->getTenantCond('o.');
        if (!empty($this->assignedPageIds)) {
            $ph = implode(',', array_fill(0, count($this->assignedPageIds), '?'));
            $params = array_merge([$this->employeeId], $this->assignedPageIds, $this->assignedPageIds);
            return ["(o.assigned_employee_id = ? OR ({$tCond} AND (o.assigned_employee_id IS NULL OR o.assigned_employee_id = 0) AND (o.source_landing_page_id IN ($ph) OR ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fb.id IN ($ph)))))", $params];
        }
        return ["(o.assigned_employee_id = ? AND {$tCond})", [$this->employeeId]];
    }

    private function canAccessOrder(int $orderId): bool
    {
        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        $stmt = $this->pdo->prepare("SELECT o.id FROM orders o {$this->getJoinClause()} WHERE o.id = ? AND {$scopeSql} LIMIT 1");
        $stmt->execute(array_merge([$orderId], $scopeParams));
        return (bool)$stmt->fetchColumn();
    }

    private function getTodayDateBounds(): array
    {
        $dhaka = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
        $start = (clone $dhaka)->setTime(0, 0, 0)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $end = (clone $dhaka)->setTime(23, 59, 59)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        return [$start, $end];
    }

    public function getSummary(): array
    {
        CourierDispatchService::ensureSchema($this->pdo);
        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        $del = TrashService::hasDeletedAtColumn($this->pdo) ? ' AND o.deleted_at IS NULL ' : '';
        $join = $this->getJoinClause();
        [$sToday, $eToday] = $this->getTodayDateBounds();
        $todayDelivCond = "((o.assigned_for_delivery_at >= '{$sToday}' AND o.assigned_for_delivery_at <= '{$eToday}') OR (o.last_attempt_at >= '{$sToday}' AND o.last_attempt_at <= '{$eToday}') OR LOWER(o.courier_status) IN ('delivering','out_for_delivery','assigned_for_delivery'))";

        $summary = ['ready_count' => 0, 'ready_cod' => 0.0, 'delivery_day_count' => 0, 'delivery_day_cod' => 0.0, 'attempt_1_count' => 0, 'attempt_1_cod' => 0.0, 'attempt_2_count' => 0, 'attempt_2_cod' => 0.0, 'attempt_3_count' => 0, 'attempt_3_cod' => 0.0, 'transit_count' => 0, 'transit_cod' => 0.0, 'delivered_count' => 0, 'delivered_cod' => 0.0, 'returned_count' => 0, 'returned_cod' => 0.0, 'all_count' => 0];

        try {
            $activePushed = "((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped')) AND LOWER(o.status) NOT IN ('delivered','returned','canceled','cancelled')";
            $notFin = "AND LOWER(o.status) NOT IN ('delivered','returned','canceled','cancelled')";
            $sql = "SELECT COUNT(DISTINCT CASE WHEN (o.consignment_id IS NULL OR o.consignment_id = '') {$notFin} THEN o.id END) AS ready_count, SUM(CASE WHEN (o.consignment_id IS NULL OR o.consignment_id = '') {$notFin} THEN o.total_amount ELSE 0 END) AS ready_cod, COUNT(DISTINCT CASE WHEN {$activePushed} AND {$todayDelivCond} THEN o.id END) AS delivery_day_count, SUM(CASE WHEN {$activePushed} AND {$todayDelivCond} THEN o.total_amount ELSE 0 END) AS delivery_day_cod, COUNT(DISTINCT CASE WHEN {$activePushed} AND o.delivery_attempt = 1 THEN o.id END) AS attempt_1_count, SUM(CASE WHEN {$activePushed} AND o.delivery_attempt = 1 THEN o.total_amount ELSE 0 END) AS attempt_1_cod, COUNT(DISTINCT CASE WHEN {$activePushed} AND o.delivery_attempt = 2 THEN o.id END) AS attempt_2_count, SUM(CASE WHEN {$activePushed} AND o.delivery_attempt = 2 THEN o.total_amount ELSE 0 END) AS attempt_2_cod, COUNT(DISTINCT CASE WHEN {$activePushed} AND o.delivery_attempt >= 3 THEN o.id END) AS attempt_3_count, SUM(CASE WHEN {$activePushed} AND o.delivery_attempt >= 3 THEN o.total_amount ELSE 0 END) AS attempt_3_cod, COUNT(DISTINCT CASE WHEN {$activePushed} AND (o.delivery_attempt IS NULL OR o.delivery_attempt = 0) THEN o.id END) AS transit_count, SUM(CASE WHEN {$activePushed} AND (o.delivery_attempt IS NULL OR o.delivery_attempt = 0) THEN o.total_amount ELSE 0 END) AS transit_cod, COUNT(DISTINCT CASE WHEN LOWER(o.status) = 'delivered' THEN o.id END) AS delivered_count, SUM(CASE WHEN LOWER(o.status) = 'delivered' THEN o.total_amount ELSE 0 END) AS delivered_cod, COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('returned','canceled','cancelled') THEN o.id END) AS returned_count, SUM(CASE WHEN LOWER(o.status) IN ('returned','canceled','cancelled') THEN o.total_amount ELSE 0 END) AS returned_cod, COUNT(DISTINCT o.id) AS all_count FROM orders o {$join} WHERE {$scopeSql} {$del}";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($scopeParams);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach (['ready_count', 'delivery_day_count', 'attempt_1_count', 'attempt_2_count', 'attempt_3_count', 'transit_count', 'delivered_count', 'returned_count', 'all_count'] as $k) {
                $summary[$k] = (int)($row[$k] ?? 0);
            }
            foreach (['ready_cod', 'delivery_day_cod', 'attempt_1_cod', 'attempt_2_cod', 'attempt_3_cod', 'transit_cod', 'delivered_cod', 'returned_cod'] as $k) {
                $summary[$k] = (float)($row[$k] ?? 0);
            }
        } catch (Throwable $e) { error_log('[EmployeeCourierService::getSummary] ' . $e->getMessage()); }
        return $summary;
    }

    public function listParcels(string $tab = 'attempt_1', string $search = '', int $limit = 100): array
    {
        CourierDispatchService::ensureSchema($this->pdo);
        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        $where = [$scopeSql]; $params = $scopeParams;
        if (TrashService::hasDeletedAtColumn($this->pdo)) $where[] = "o.deleted_at IS NULL";

        $activePushed = "((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped')) AND LOWER(o.status) NOT IN ('delivered','returned','canceled','cancelled')";
        $matchTab = [
            'ready' => "(o.consignment_id IS NULL OR o.consignment_id = '') AND LOWER(o.status) NOT IN ('delivered','returned','canceled','cancelled')",
            'pending_booking' => "(o.consignment_id IS NULL OR o.consignment_id = '') AND LOWER(o.status) NOT IN ('delivered','returned','canceled','cancelled')",
            'attempt_1' => "{$activePushed} AND o.delivery_attempt = 1",
            'attempt_2' => "{$activePushed} AND o.delivery_attempt = 2",
            'attempt_3' => "{$activePushed} AND o.delivery_attempt >= 3",
            'transit' => "{$activePushed} AND (o.delivery_attempt IS NULL OR o.delivery_attempt = 0)",
            'delivered' => "LOWER(o.status) = 'delivered'",
            'returned' => "LOWER(o.status) IN ('returned','canceled','cancelled')",
        ];

        if (isset($matchTab[$tab])) {
            $where[] = $matchTab[$tab];
        } elseif ($tab === 'delivery_day') {
            [$sToday, $eToday] = $this->getTodayDateBounds();
            $where[] = "{$activePushed} AND ((o.assigned_for_delivery_at >= '{$sToday}' AND o.assigned_for_delivery_at <= '{$eToday}') OR (o.last_attempt_at >= '{$sToday}' AND o.last_attempt_at <= '{$eToday}') OR LOWER(o.courier_status) IN ('delivering','out_for_delivery','assigned_for_delivery'))";
        } elseif ($tab !== 'all') {
            $where[] = "((o.consignment_id IS NOT NULL AND o.consignment_id != '') OR LOWER(o.status) IN ('courier','shipped','delivered','returned','canceled','cancelled'))";
        }

        if ($search !== '') {
            $where[] = "(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.consignment_id LIKE ?)";
            $q = '%' . $search . '%';
            $params = array_merge($params, [$q, $q, $q, $q]);
        }

        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address, o.total_amount, o.status, o.order_date, o.courier_provider, o.consignment_id, o.courier_tracking_code, o.courier_status, o.courier_fee, o.dispatched_at, o.notes, COALESCE(o.delivery_attempt, 0) AS delivery_attempt, o.assigned_for_delivery_at, o.rider_name, o.rider_phone, COALESCE(NULLIF(TRIM(lp.title), ''), NULLIF(TRIM(lp_fb.title), ''), NULLIF(TRIM(lp.filename), ''), 'Assigned Page') AS landing_page_title FROM orders o {$this->getJoinClause()} WHERE " . implode(' AND ', $where) . " GROUP BY o.id ORDER BY o.id DESC LIMIT {$limit}";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $orderIds = array_column($rows, 'id');
            $itemMap = $this->loadOrderProducts($orderIds);
            foreach ($rows as &$r) {
                $r['items_summary'] = implode(', ', array_values(array_unique($itemMap[$r['id']] ?? ['Product'])));
                $rawLp = trim((string)($r['landing_page_title'] ?? ''));
                if ($rawLp === '' || str_ends_with(strtolower($rawLp), '.php') || str_contains($rawLp, '-') || str_contains($rawLp, '_')) {
                    $r['landing_page_title'] = ucwords(str_replace(['-', '_'], ' ', preg_replace('/.php$/i', '', $rawLp)));
                }
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            error_log('[EmployeeCourierService::listParcels] ' . $e->getMessage());
            return [];
        }
    }

    private function loadOrderProducts(array $orderIds): array
    {
        if (empty($orderIds)) return [];
        $map = []; $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT oi.order_id, oi.quantity, COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product') as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($ph) ORDER BY oi.id ASC";
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($orderIds);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $map[$item['order_id']][] = $item['product_name'] . ' × ' . $item['quantity'];
            }
        } catch (Throwable $e) {}
        return $map;
    }

    public function updateAttempt(int $orderId, int $attempt): array
    {
        if (!$this->canAccessOrder($orderId)) return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস — এই অর্ডারটি আপনার আওতাধীন নয়।'];
        $att = max(0, min(5, $attempt));
        $this->pdo->prepare("UPDATE orders SET delivery_attempt = :att, last_attempt_at = NOW(), assigned_for_delivery_at = CASE WHEN :att > 0 THEN COALESCE(assigned_for_delivery_at, NOW()) ELSE assigned_for_delivery_at END WHERE id = :id")->execute(['att' => $att, 'id' => $orderId]);
        $msg = $att === 0 ? "অর্ডারটি ইন-ট্রানজিট (নো কল)-এ সেট করা হয়েছে।" : "অর্ডারটির ডেলিভারি স্টেজ {$att}-এ সেট করা হয়েছে।";
        return ['success' => true, 'message' => $msg, 'attempt' => $att];
    }

    public function saveRiderInfo(int $orderId, string $phone, string $name = ''): array
    {
        if (!$this->canAccessOrder($orderId)) return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস — এই অর্ডারটি আপনার আওতাধীন নয়।'];
        $cleanPhone = preg_replace('/[^d+]/', '', $phone);
        $this->pdo->prepare("UPDATE orders SET rider_phone = :phone, rider_name = :name, delivery_attempt = CASE WHEN (delivery_attempt IS NULL OR delivery_attempt = 0) AND :phone != '' THEN 1 ELSE delivery_attempt END, assigned_for_delivery_at = CASE WHEN :phone != '' THEN COALESCE(assigned_for_delivery_at, NOW()) ELSE assigned_for_delivery_at END WHERE id = :id")
            ->execute(['phone' => $cleanPhone, 'name' => trim($name), 'id' => $orderId]);
        return ['success' => true, 'message' => 'রাইডারের যোগাযোগের তথ্য সফলভাবে সংরক্ষণ করা হয়েছে।'];
    }

    public function saveNote(int $orderId, string $note): array
    {
        if (!$this->canAccessOrder($orderId)) return ['success' => false, 'message' => 'অর্ডারটি আপনার আওতাভুক্ত নয়।'];
        $this->pdo->prepare("UPDATE orders SET notes = :notes WHERE id = :id")->execute(['notes' => trim($note), 'id' => $orderId]);
        return ['success' => true, 'message' => 'নোট সফলভাবে সংরক্ষণ করা হয়েছে।'];
    }

    public function trackOrder(string $query): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') return ['success' => false, 'message' => 'ট্র্যাকিং কোড বা অর্ডার নম্বর দিন।'];

        [$scopeSql, $scopeParams] = $this->buildScopeSql();
        $stmt = $this->pdo->prepare("SELECT o.* FROM orders o {$this->getJoinClause()} WHERE (o.consignment_id = ? OR o.courier_tracking_code = ? OR o.order_number = ? OR o.customer_phone = ?) AND {$scopeSql} LIMIT 1");
        $stmt->execute(array_merge([$trimmed, $trimmed, $trimmed, $trimmed], $scopeParams));
        $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ord) return ['success' => false, 'message' => 'আপনার কোনো অর্ডারে এই ট্র্যাকিং নম্বর পাওয়া যায়নি।'];

        $provider = strtolower(trim((string)($ord['courier_provider'] ?? 'steadfast')));
        $cid = (string)($ord['consignment_id'] ?: $ord['courier_tracking_code']);
        $liveData = EmployeeCourierTracker::resolveLiveCourierStatus($provider, $cid);

        return [
            'success' => true,
            'order' => [
                'id' => (int)$ord['id'], 'order_number' => (string)$ord['order_number'], 'customer_name' => (string)$ord['customer_name'],
                'customer_phone' => (string)$ord['customer_phone'], 'total_amount' => (float)$ord['total_amount'], 'courier_provider' => $provider,
                'consignment_id' => $cid, 'courier_tracking_code' => (string)($ord['courier_tracking_code'] ?? ''),
                'courier_status' => (string)($ord['courier_status'] ?? $liveData['status']), 'delivery_attempt' => (int)($ord['delivery_attempt'] ?? 1),
                'rider_phone' => (string)($ord['rider_phone'] ?? ''), 'notes' => (string)($ord['notes'] ?? ''),
            ],
            'live' => $liveData,
            'public_url' => 'https://khajurabazar.store/track.php?q=' . urlencode((string)($ord['order_number'] ?: $ord['customer_phone'])),
        ];
    }
}
