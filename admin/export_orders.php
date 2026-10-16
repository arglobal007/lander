<?php
declare(strict_types=1);

/**
 * Enterprise Streaming CSV Export Engine
 * Strictly Admin-Only (Employees are blocked)
 * Designed for 10,000 to 50,000+ orders with O(1) memory streaming.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';
require_once __DIR__ . '/includes/services/orders/order_export_service.php';

// 1. Strict Security: Admin Only
baby_katha_require_admin();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin() ?? [];
$scope = lander_orders_scope($pdo, $currentAdmin);
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

if (empty($scope['is_admin']) && !empty($scope['restricted'])) {
    http_response_code(403);
    die('Forbidden: Employees cannot export order data.');
}

// 2. Prevent timeouts and memory limits
@ini_set('memory_limit', '512M');
@set_time_limit(0);

// 3. Parse Export Mode and Resolve Clauses via Service
$mode = trim((string)($_GET['mode'] ?? 'filtered')); // 'all', 'filtered', or 'selected'
$selectedIdsRaw = trim((string)($_GET['ids'] ?? ''));

[$whereSql, $params] = OrderExportService::buildExportWhere(
    $pdo,
    $mode,
    $selectedIdsRaw,
    $scope,
    $activeTenantId,
    $_GET ?? []
);


// 4. Send Clean Download Headers
$filename = 'orders_export_' . date('Y-m-d_H-i-s') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// 5. Open Output Stream
$out = fopen('php://output', 'w');

// UTF-8 BOM for Microsoft Excel Bengali Font Compatibility
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

// CSV Header Row
fputcsv($out, [
    'Order ID',
    'Order Number',
    'Date & Time',
    'Customer Name',
    'Phone Number',
    'Full Delivery Address',
    'Product(s) & Quantity',
    'Total Amount (BDT)',
    'Status',
    'Courier Trust Badge',
    'Courier Delivery Rate',
    'Landing Page Source',
    'Customer Email'
]);

// 6. Query and Stream in Batches
$sql = <<<SQL
SELECT
    o.id,
    o.order_number,
    o.order_date,
    o.customer_name,
    o.customer_phone,
    o.customer_email,
    o.shipping_address,
    o.total_amount,
    o.status,
    COALESCE(o.trust_badge, 'new') AS trust_badge,
    COALESCE(o.courier_rate, '0%') AS courier_rate,
    COALESCE(lp.title, lp_fallback.title, o.source_filename, 'Direct Store') AS landing_title,
    GROUP_CONCAT(DISTINCT CONCAT_WS(' × ', COALESCE(NULLIF(p.name, ''), 'Product'), COALESCE(NULLIF(oi.quantity, 0), 1)) ORDER BY p.name SEPARATOR ' • ') AS product_summary
FROM orders AS o
LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
LEFT JOIN order_items AS oi ON oi.order_id = o.id
LEFT JOIN products AS p ON p.id = oi.product_id
{$whereSql}
GROUP BY o.id
ORDER BY o.order_date DESC
SQL;

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue(':' . $k, $v);
}
$stmt->execute();

$rowCount = 0;
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, OrderExportService::formatExportRow($row));


    $rowCount++;
    if ($rowCount % 500 === 0) {
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }
}

fclose($out);
exit;
