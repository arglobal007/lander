<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

header('Content-Type: application/json');

$employeeData = $_SESSION['employee_data'] ?? null;
if (!is_array($employeeData) || empty($employeeData['id'])) {
    echo json_encode(['success' => false, 'message' => 'অনুগ্রহ করে আবার লগইন করুন।'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!function_exists('ajax_employee_format_date')) {
    function ajax_employee_format_date(?string $value): string
    {
        if (!$value) {
            return '-';
        }
        $timestamp = strtotime($value);
        return $timestamp ? date('j M, Y g:i A', $timestamp) : $value;
    }
}

$sessionToken = $_SESSION['employee_csrf_token'] ?? '';
$requestToken = (string)($_POST['csrf_token'] ?? '');
if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$orderIdRaw = $_POST['order_id'] ?? 0;
$orderId = is_numeric($orderIdRaw) ? (int)$orderIdRaw : 0;
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order reference.']);
    exit;
}

$pdo = baby_katha_db();
$employeeId = (int)$employeeData['id'];

try {
    $orderSql = <<<SQL
SELECT
    o.id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.shipping_address,
    o.total_amount,
    o.status,
    o.order_date,
    COALESCE(lp.title, fallback.title, o.source_filename) AS landing_page_title
FROM orders AS o
LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
LEFT JOIN landing_pages AS fallback ON fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp.id, fallback.id)
WHERE o.id = :order_id AND lpa.employee_id = :employee_id
LIMIT 1
SQL;

    $orderStmt = $pdo->prepare($orderSql);
    $orderStmt->execute([
        'order_id' => $orderId,
        'employee_id' => $employeeId,
    ]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }

    $itemsStmt = $pdo->prepare(
        'SELECT oi.quantity, oi.price_per_unit, COALESCE(p.name, CONCAT("পণ্য #", oi.product_id)) AS name
         FROM order_items AS oi
         LEFT JOIN products AS p ON p.id = oi.product_id
         WHERE oi.order_id = :order_id'
    );
    $itemsStmt->execute(['order_id' => $orderId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $statusLabels = [
        'pending' => 'পেন্ডিং',
        'confirmed' => 'কনফার্মড',
        'shipped' => 'পাঠানো হয়েছে',
        'delivered' => 'ডেলিভারড',
        'cancelled' => 'বাতিল',
    ];

    $payload = [
        'order_number' => $order['order_number'],
        'customer_name' => $order['customer_name'],
        'customer_phone' => $order['customer_phone'],
        'shipping_address' => $order['shipping_address'],
        'total_amount' => (float)$order['total_amount'],
        'status' => strtolower((string)$order['status']),
        'status_label' => $statusLabels[strtolower((string)$order['status'])] ?? ($order['status'] ?? ''),
        'order_date' => ajax_employee_format_date($order['order_date'] ?? ''),
        'landing_page_title' => $order['landing_page_title'],
        'items' => array_map(static function (array $item): array {
            return [
                'name' => $item['name'],
                'quantity' => (int)$item['quantity'],
                'price' => (float)$item['price_per_unit'],
            ];
        }, $items),
    ];

    echo json_encode(['success' => true, 'order' => $payload], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    if (APP_LOG_DEBUG) {
        error_log('[ajax_get_order_details] ' . $exception->getMessage());
    }
    echo json_encode(['success' => false, 'message' => 'Unable to fetch order details.']);
}
