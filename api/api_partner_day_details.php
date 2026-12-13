<?php
declare(strict_types=1);

/**
 * API: Partner Daily Drill-Down Details (Parcels, Staff Breakdown, Ad Spend & Exchange Rate)
 * Dual-Guard Authenticated: Supports Admin & Partner/Employee Sessions.
 * Strictly < 120 lines (Rule 3 Compliant).
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/partner_profit_service.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$adminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
$empUser   = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;
$isAdmin   = !empty($adminUser) || !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['superadmin_logged_in']);
$empSessionId = (int)($empUser['id'] ?? ($_SESSION['employee_id'] ?? 0));

if (!$isAdmin && $empSessionId <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'অনুমোদনহীন অ্যাক্সেস।']);
    exit;
}

$date = trim((string)($_GET['date'] ?? ''));
$partnerId = (int)($_GET['employee_id'] ?? $empSessionId);
if (!$isAdmin && $empSessionId > 0) {
    $partnerId = $empSessionId;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $partnerId <= 0) {
    echo json_encode(['success' => false, 'message' => 'সঠিক তারিখ বা পার্টনার আইডি দিন।']);
    exit;
}

$pdo = baby_katha_db();
$partner = PartnerProfitService::getPartner($pdo, $partnerId);
if (!$partner) {
    echo json_encode(['success' => false, 'message' => 'পার্টনার পাওয়া যায়নি।']);
    exit;
}

$isPartnerFlag = !empty($partner['is_partner']);
$branchId = (int)($partner['branch_id'] ?? 0);
$branchClause = ($isPartnerFlag && $branchId > 0) ? " OR o.branch_id = {$branchId}" : "";
$ordScope = "(o.assigned_employee_id = ? OR o.assigned_employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = ?){$branchClause})";
$startDt = $date . ' 00:00:00';
$endDt   = $date . ' 23:59:59';

// 1. Staff summary for that day
$staffSql = "SELECT COALESCE(o.assigned_employee_id, 0) AS emp_id,
    COALESCE(e.name, 'Unassigned') AS emp_name,
    COUNT(*) AS total_orders,
    SUM(CASE WHEN o.dispatched_at IS NOT NULL THEN 1 ELSE 0 END) AS dispatched,
    SUM(CASE WHEN LOWER(o.status) IN ('delivered','complete','completed') THEN 1 ELSE 0 END) AS delivered,
    SUM(CASE WHEN LOWER(o.status) = 'returned' THEN 1 ELSE 0 END) AS returned,
    SUM(CASE WHEN LOWER(o.status) IN ('canceled','cancelled') THEN 1 ELSE 0 END) AS canceled,
    SUM(o.total_amount) AS total_cod
    FROM orders o
    LEFT JOIN employees e ON e.id = o.assigned_employee_id
    WHERE {$ordScope} AND CONVERT_TZ(o.order_date, '+00:00', '+06:00') BETWEEN ? AND ? AND o.deleted_at IS NULL
    GROUP BY o.assigned_employee_id, e.name
    ORDER BY total_orders DESC";
$stStaff = $pdo->prepare($staffSql);
$stStaff->execute([$partnerId, $partnerId, $startDt, $endDt]);
$staffSummary = $stStaff->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 2. Orders list for that day
$ordSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone,
    COALESCE(e.name, 'Unassigned') AS emp_name, o.status, o.total_amount,
    COALESCE(o.courier_fee, 0) AS courier_fee, o.fb_page_name,
    CONVERT_TZ(o.order_date, '+00:00', '+06:00') AS order_time_bd,
    (SELECT GROUP_CONCAT(CONCAT(oi.product_name, ' x', oi.quantity) SEPARATOR ', ') FROM order_items oi WHERE oi.order_id = o.id) AS items_summary
    FROM orders o
    LEFT JOIN employees e ON e.id = o.assigned_employee_id
    WHERE {$ordScope} AND CONVERT_TZ(o.order_date, '+00:00', '+06:00') BETWEEN ? AND ? AND o.deleted_at IS NULL
    ORDER BY o.id DESC LIMIT 300";
$stOrd = $pdo->prepare($ordSql);
$stOrd->execute([$partnerId, $partnerId, $startDt, $endDt]);
$orders = $stOrd->fetchAll(PDO::FETCH_ASSOC) ?: [];

// 3. Ad spends & exchange rates for that day
$branchAdSql = ($isPartnerFlag && $branchId > 0) ? " OR a.branch_id = {$branchId}" : "";
$adSql = "SELECT a.id, a.campaign_name, a.channel_name, COALESCE(e.name, 'Branch') AS emp_name,
    a.amount_usd, a.exchange_rate, a.amount AS amount_bdt, a.notes
    FROM ad_spend_entries a
    LEFT JOIN employees e ON e.id = a.employee_id
    WHERE (a.employee_id = ? OR a.employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = ?){$branchAdSql})
      AND a.spend_date = ?
    ORDER BY a.amount_usd DESC, a.id DESC";
$stAd = $pdo->prepare($adSql);
$stAd->execute([$partnerId, $partnerId, $date]);
$spends = $stAd->fetchAll(PDO::FETCH_ASSOC) ?: [];

echo json_encode([
    'success' => true,
    'date' => $date,
    'partner_name' => $partner['name'] ?? '',
    'staff_summary' => $staffSummary,
    'orders' => $orders,
    'spends' => $spends
], JSON_UNESCAPED_UNICODE);
