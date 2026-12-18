<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<div class="p-6 text-sm text-red-600">Method not allowed.</div>';
    exit;
}

$employeeId = is_numeric($_POST['employee_id'] ?? null) ? (int)$_POST['employee_id'] : 0;
if ($employeeId <= 0) {
    http_response_code(422);
    echo '<div class="p-6 text-sm text-red-600">A valid employee ID is required.</div>';
    exit;
}

$pdo = baby_katha_db();

try {
    $employeeStmt = $pdo->prepare('SELECT id, name, email FROM employees WHERE id = :id LIMIT 1');
    $employeeStmt->execute(['id' => $employeeId]);
    $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        http_response_code(404);
        echo '<div class="p-6 text-sm text-red-600">Employee not found.</div>';
        exit;
    }

    $landingStmt = $pdo->prepare(
        "SELECT lp.id, COALESCE(NULLIF(lp.title, ''), lp.filename) AS title, lp.filename
         FROM landing_page_assignments AS lpa INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
         WHERE lpa.employee_id = :employee_id ORDER BY title ASC"
    );
    $landingStmt->execute(['employee_id' => $employeeId]);
    $landingPages = $landingStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $orderSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount, o.status, o.order_date,
            o.fb_page_id, o.fb_page_name,
            COALESCE(lp_direct.id, lp_fallback.id) AS landing_page_id,
            COALESCE(lp_direct.title, lp_fallback.title, lp_direct.filename, lp_fallback.filename, o.source_filename, 'Direct Order') AS landing_title
        FROM orders AS o
        LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
        LEFT JOIN landing_pages AS lp_fallback ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fallback.filename = o.source_filename)
        LEFT JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
        WHERE (o.assigned_employee_id = :employee_id1 OR lpa.employee_id = :employee_id2)
        GROUP BY o.id ORDER BY o.order_date DESC LIMIT 250";
    $orderStmt = $pdo->prepare($orderSql);
    $orderStmt->execute(['employee_id1' => $employeeId, 'employee_id2' => $employeeId]);
    $orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    require_once __DIR__ . '/includes/services/employee_channel_analytics_helper.php';
    $channelAnalytics = EmployeeChannelAnalyticsHelper::computeChannelBreakdown($orders);

    $dhakaToday = "DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))";
    $kpiSql = "SELECT
            COUNT(DISTINCT CASE WHEN DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = {$dhakaToday} THEN o.id END) AS new_today,
            COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN o.id END) AS total_pending,
            COUNT(DISTINCT CASE WHEN LOWER(o.status) IN ('confirmed', 'processing', 'courier', 'shipped', 'delivered') AND DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = {$dhakaToday} THEN o.id END) AS confirmed_today
        FROM orders AS o
        LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
        LEFT JOIN landing_pages AS lp_fallback ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fallback.filename = o.source_filename)
        LEFT JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
        WHERE (o.assigned_employee_id = :kpi_emp_id1 OR lpa.employee_id = :kpi_emp_id2)";
    $kpiStmt = $pdo->prepare($kpiSql);
    $kpiStmt->execute(['kpi_emp_id1' => $employeeId, 'kpi_emp_id2' => $employeeId]);
    $kpiRow = $kpiStmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $exception) {
    http_response_code(500);
    if (APP_LOG_DEBUG) error_log('[ajax_get_employee_view] ' . $exception->getMessage());
    echo '<div class="p-6 text-sm text-red-600">Unable to load dashboard data.</div>';
    exit;
}

$currency = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'USD';
$escape = static fn(?string $v): string => htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
$formatCurrency = static fn($a): string => sprintf('%s %s', $currency, number_format(is_numeric($a) ? (float)$a : 0.0, 2, '.', ','));
$formatDate = static fn(?string $v): string => ($v === null || $v === '') ? '-' : (($ts = strtotime($v . ' UTC')) ? date('M j, Y g:i A', $ts) : $v);
$normalizeStatus = static function(?string $s): string {
    $v = strtolower(trim((string)$s));
    if ($v === 'new') return 'pending';
    if ($v === 'processing') return 'confirmed';
    if ($v === 'courier' || $v === 'in_transit') return 'shipped';
    if ($v === 'hold') return 'on_hold';
    if ($v === 'canceled') return 'cancelled';
    return $v !== '' ? $v : 'pending';
};
$statusLabels = [
    'pending' => 'New / Pending (নতুন অর্ডার)',
    'confirmed' => 'Confirmed (কনফার্মড)',
    'on_hold' => 'On Hold (কল হোল্ড)',
    'shipped' => 'Shipped / Courier (কুরিয়ার)',
    'delivered' => 'Delivered (ডেলিভার্ড)',
    'cancelled' => 'Cancelled (বাতিল)'
];
$kpis = ['new_today' => (int)($kpiRow['new_today'] ?? 0), 'total_pending' => (int)($kpiRow['total_pending'] ?? 0), 'confirmed_today' => (int)($kpiRow['confirmed_today'] ?? 0)];
$dashboardDomId = 'employee-dashboard-' . bin2hex(random_bytes(4));
$totalOrders = count($orders);
$totalLandingPages = count($landingPages);
require __DIR__ . '/includes/components/employee/employee_view_modal.php';
