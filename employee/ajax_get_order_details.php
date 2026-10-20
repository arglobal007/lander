<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/../system/bootstrap.php';

header('Content-Type: application/json');

baby_katha_require_employee();

$employee = baby_katha_current_employee();
$employeeId = (int)($employee['id'] ?? 0);

if ($employeeId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Validate CSRF
$csrfToken = (string)($_POST['csrf_token'] ?? '');
$validTokens = array_filter([
    $_SESSION['employee_csrf_token'] ?? '',
    $_SESSION['admin_csrf_token'] ?? '',
    $_SESSION['admin_orders_csrf'] ?? '',
    $_SESSION['lander_orders_csrf'] ?? ''
]);
$csrfOk = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['admin_logged_in']);
if (!$csrfOk && $csrfToken !== '') {
    foreach ($validTokens as $vt) {
        if (hash_equals((string)$vt, $csrfToken)) { $csrfOk = true; break; }
    }
}
if (!$csrfOk) {
    echo json_encode(['success' => false, 'message' => 'নিরাপত্তা টোকেন মেয়াদোত্তীর্ণ। পেজ রিফ্রেশ করুন।']);
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

try {
    $pdo = baby_katha_db();
    
    $isAdmin = !empty($_SESSION['admin_logged_in']) 
        || !empty($_SESSION['admin_user']) 
        || !empty($_SESSION['is_admin']) 
        || (($employee['role'] ?? '') === 'admin');

    // Release session write-lock early to keep UI fully responsive during order hydration
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    require_once __DIR__ . '/includes/services/employee_order_service.php';
    $orderService = new EmployeeOrderService($pdo, $employeeId);
    $order = $orderService->getAccessibleOrder($orderId, $isAdmin);

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'অর্ডার পাওয়া যায়নি অথবা আপনার অ্যাক্সেসের অন্তর্ভুক্ত নয়']);
        exit;
    }
    
    require_once __DIR__ . '/../includes/services/order_modification_service.php';
    $hasProdNameCol = baby_katha_table_has_column($pdo, 'order_items', 'product_name');
    $prodNameExpr = $hasProdNameCol ? "COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product')" : "COALESCE(p.name, 'Product')";

    // ★ Fetch order items with product names
    $itemsSql = "
        SELECT oi.*, {$prodNameExpr} as product_name, COALESCE(NULLIF(oi.price_per_unit, 0), p.price, 0) as effective_price
        FROM order_items oi
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE oi.order_id = ?
        ORDER BY oi.id ASC
    ";
    $itemsStmt = $pdo->prepare($itemsSql);
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    require_once __DIR__ . '/includes/helpers/order_format_helper.php';
    $meta = employee_parse_order_meta((string)($order['shipping_address'] ?? ''), (string)($order['notes'] ?? ''));

    // Format items with variant and color detection
    $formattedItems = [];
    $itemSummaryLines = [];
    foreach ($items as $item) {
        $rawName = (string)($item['product_name'] ?: 'Product');
        $vInfo = employee_detect_variant($rawName, $meta['size']);
        $qty = (int)$item['quantity'];
        $itemPrice = (float)($item['effective_price'] ?? $item['price_per_unit'] ?? $item['unit_price'] ?? $item['price'] ?? 0);
        $formattedItems[] = [
            'id' => $item['id'],
            'product_id' => (int)($item['product_id'] ?? 0),
            'name' => $vInfo['display_name'],
            'color' => $vInfo['color'],
            'size' => $vInfo['size'],
            'raw_name' => $rawName,
            'quantity' => $qty,
            'price' => $itemPrice,
            'total' => (float)($item['total'] ?? ($qty * $itemPrice))
        ];

        $summary = $vInfo['display_name'];
        if (!empty($vInfo['color'])) {
            $summary .= " [কালার: {$vInfo['color']}]";
        }
        if (!empty($vInfo['size'])) {
            $summary .= " [সাইজ: {$vInfo['size']}]";
        }
        $summary .= " × {$qty}";
        $itemSummaryLines[] = $summary;
    }
    
    // Status labels
    $statusLabels = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'courier' => 'Courier',
        'delivered' => 'Delivered',
        'canceled' => 'Canceled',
        'returned' => 'Returned'
    ];
    
    // Format date
    $orderDate = '-';
    if (!empty($order['order_date'])) {
        try {
            $dt = new DateTime($order['order_date'], new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Dhaka'));
            $orderDate = $dt->format('d M Y, h:i A');
        } catch (Exception $e) {
            $orderDate = $order['order_date'];
        }
    }

    $copyText = employee_build_copy_text($order, $itemSummaryLines, $meta);
    
    // Resolve Trust Score: Fast local order row / cache lookup (0ms cURL latency)
    require_once __DIR__ . '/includes/services/employee_trust_score_resolver.php';
    $trData = EmployeeTrustScoreResolver::resolve($pdo, $order);


    // Prepare response
    $response = [
        'success' => true,
        'order' => [
            'id' => $order['id'],
            'order_number' => $order['order_number'],
            'customer_name' => $order['customer_name'],
            'customer_phone' => $order['customer_phone'],
            'customer_email' => $order['customer_email'] ?? '',
            'shipping_address' => $order['shipping_address'] ?? '',
            'clean_shipping_address' => $meta['clean_address'],
            'customer_size' => $meta['size'],
            'customer_note' => $meta['note'],
            'delivery_label' => $meta['delivery_label'],
            'copy_text' => $copyText,
            'city' => $order['city'] ?? '',
            'zone' => $order['zone'] ?? '',
            'status' => strtolower($order['status']),
            'status_label' => $statusLabels[strtolower($order['status'])] ?? $order['status'],
            'landing_page_title' => $order['landing_page_title'] ?? '',
            'subtotal' => (float)($order['subtotal'] ?? 0),
            'shipping_cost' => (float)($order['shipping_cost'] ?? 0),
            'discount' => (float)($order['discount'] ?? 0),
            'total_amount' => (float)$order['total_amount'],
            'payment_method' => $order['payment_method'] ?? 'COD',
            'notes' => $meta['note'] ?: ($order['notes'] ?? ''),
            'order_date' => $orderDate,
            'trust' => [
                'total'     => (int)($trData['total'] ?? $order['courier_total'] ?? 0),
                'delivered' => (int)($trData['delivered'] ?? $order['courier_delivered'] ?? 0),
                'cancelled' => (int)($trData['cancelled'] ?? $order['courier_cancelled'] ?? 0),
                'rate'      => (string)($trData['rate'] ?? $order['courier_rate'] ?: 'New'),
                'badge'     => (string)($trData['badge'] ?? $order['trust_badge'] ?: 'new'),
                'guide'     => (string)($trData['guide'] ?? $order['trust_guide'] ?: ''),
                'store'     => $trData['store'] ?? ($trData['breakdown']['store'] ?? null),
                'courier'   => $trData['courier'] ?? ($trData['breakdown']['courier'] ?? null),
                'breakdown' => $trData['breakdown'] ?? []
            ],
            'items' => $formattedItems
        ]
    ];
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error loading order']);
}
