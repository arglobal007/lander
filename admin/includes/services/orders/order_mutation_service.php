<?php
declare(strict_types=1);

/**
 * Order Mutation Service
 * Handles single order inspection, detail hydration, notes, status changes, and full updates.
 * Strictly Rule 3 Compliant (< 210 lines safe buffer)
 *
 * @package Khajurabazar
 * @version 3.363.0
 */

require_once __DIR__ . '/order_status_mutation_service.php';

if (!function_exists('lander_orders_fetch_single')) {
    function lander_orders_fetch_single(PDO $pdo, int $orderId, ?int $tenantId = null): ?array
    {
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }
        $sql = 'SELECT * FROM orders WHERE id = :id';
        $params = ['id' => $orderId];
        if ($tenantId !== null && $tenantId > 0) {
            $sql .= ($tenantId === 1) ? ' AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : ' AND tenant_id = :tenant_id';
            if ($tenantId > 1) $params['tenant_id'] = $tenantId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

if (!function_exists('lander_orders_order_is_accessible')) {
    function lander_orders_order_is_accessible(array $scope, ?int $landingPageId, ?array $order = null): bool
    {
        if (!empty($scope['is_partner'])) {
            if ($order === null) return true;
            $teamIds = $scope['team_ids'] ?? [];
            $branchId = (int)($scope['branch_id'] ?? 0);
            $storeId = (int)($scope['store_id'] ?? 0);
            $ordEmp = (int)($order['assigned_employee_id'] ?? 0);
            $ordBranch = (int)($order['branch_id'] ?? 0);
            $ordStore = (int)($order['courier_store_id'] ?? 0);
            return in_array($ordEmp, $teamIds, true) 
                || ($branchId > 0 && $ordBranch === $branchId)
                || ($storeId > 0 && $ordStore === $storeId);
        }
        if (empty($scope['restricted'])) return true;
        return $landingPageId !== null && in_array((int)$landingPageId, $scope['landing_page_ids'] ?? [], true);
    }
}

if (!function_exists('lander_orders_fetch_detail')) {
    function lander_orders_fetch_detail(PDO $pdo, array $scope, int $orderId): array
    {
        $order = lander_orders_fetch_single($pdo, $orderId);
        if ($order === null) throw new RuntimeException('Order not found.');
        if (!lander_orders_order_is_accessible($scope, (int)($order['source_landing_page_id'] ?? ($order['landing_page_id'] ?? 0)), $order)) throw new RuntimeException('Access denied.');

        $itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :order_id');
        $itemsStmt->execute(['order_id' => $orderId]);
        $items = [];
        foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $pName = !empty($r['product_name']) ? (string)$r['product_name'] : 'Product';
            if (!empty($r['product_id']) && $pName === 'Product') {
                $pStmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
                $pStmt->execute([$r['product_id']]);
                $pName = $pStmt->fetchColumn() ?: 'Product';
            }
            $price = (float)$r['price_per_unit'];
            $items[] = [
                'product_name' => $pName, 'name' => $pName, 'quantity' => (int)$r['quantity'],
                'price' => $price, 'unit_price' => lander_orders_currency_format($price),
                'line_total' => lander_orders_currency_format($price * (int)$r['quantity']),
                'product_id' => (int)$r['product_id']
            ];
        }

        try {
            try {
                $notesStmt = $pdo->prepare("SELECT n.*, a.username AS admin_username FROM order_notes n LEFT JOIN admins a ON a.id = n.admin_id WHERE n.order_id = :order_id ORDER BY n.id DESC");
                $notesStmt->execute(['order_id' => $orderId]);
                $rawNotes = $notesStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e2) {
                $notesStmt = $pdo->prepare("SELECT n.* FROM order_notes n WHERE n.order_id = :order_id ORDER BY n.id DESC");
                $notesStmt->execute(['order_id' => $orderId]);
                $rawNotes = $notesStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            $utcTz = new DateTimeZone('UTC');
            $dhakaTz = new DateTimeZone('Asia/Dhaka');
            $notes = array_map(static function (array $n) use ($utcTz, $dhakaTz): array {
                $msg = trim((string)($n['note'] ?? $n['message'] ?? ''));
                $admName = trim((string)($n['admin_username'] ?? ''));
                if ($admName !== '') {
                    $author = $admName;
                    $role = 'Admin';
                } elseif (preg_match('/\(কর্মী:\s*([^)]+)\)/u', $msg, $m)) {
                    $author = trim($m[1]);
                    $role = 'Employee';
                } elseif (stripos($msg, 'Courier Sync') !== false || stripos($msg, 'Pathao') !== false || stripos($msg, 'Steadfast') !== false || str_contains($msg, 'বাল্ক')) {
                    $author = 'System / Courier';
                    $role = 'System';
                } elseif (!empty($n['admin_id'])) {
                    $author = 'Admin #' . (int)$n['admin_id'];
                    $role = 'Admin';
                } else {
                    $author = 'System';
                    $role = 'System';
                }
                $createdRaw = trim((string)($n['created_at'] ?? ''));
                $createdFmt = $createdRaw;
                if ($createdRaw !== '') {
                    try {
                        $createdFmt = (new DateTimeImmutable($createdRaw, $utcTz))->setTimezone($dhakaTz)->format('d M Y, h:i A');
                    } catch (Throwable $dtErr) {}
                }
                return array_merge($n, [
                    'author'     => $author,
                    'actor_role' => $role,
                    'message'    => $msg,
                    'created_at' => $createdFmt,
                ]);
            }, $rawNotes);
        } catch (Exception $e) { $notes = []; }

        try {
            $normPhone = preg_replace('/\D+/', '', (string)($order['customer_phone'] ?? ''));
            if (strlen($normPhone) === 13 && str_starts_with($normPhone, '880')) {
                $normPhone = substr($normPhone, 2);
            }
            $tcStmt = $pdo->prepare("SELECT phone, trust_badge, success_rate, courier_total, courier_delivered, courier_cancelled, trust_guide FROM customer_trust_cache WHERE phone = ? LIMIT 1");
            $tcStmt->execute([$normPhone]);
            $tc = $tcStmt->fetch(PDO::FETCH_ASSOC);
            $rawRate = trim((string)($tc['success_rate'] ?? ''));
            $fmtRate = $rawRate !== '' ? (is_numeric($rawRate) ? ($rawRate . '%') : $rawRate) : 'New';
            $trust = $tc ? [
                'total' => (int)($tc['courier_total'] ?? 0),
                'delivered' => (int)($tc['courier_delivered'] ?? 0),
                'cancelled' => (int)($tc['courier_cancelled'] ?? 0),
                'rate' => $fmtRate,
                'badge' => $tc['trust_badge'] ?? 'new',
                'guide' => $tc['trust_guide'] ?? ''
            ] : null;
        } catch (Throwable $e) { $trust = null; }

        $assignedEmployees = 'Direct Store';
        try {
            $aeStmt = $pdo->prepare("
                SELECT COALESCE(
                    NULLIF(e_direct.name, ''),
                    NULLIF(GROUP_CONCAT(DISTINCT e_oa.name ORDER BY e_oa.name SEPARATOR ', '), ''),
                    NULLIF(e_conf.name, ''),
                    ''
                ) AS assigned_employees
                FROM orders o
                LEFT JOIN employees e_direct ON e_direct.id = o.assigned_employee_id
                LEFT JOIN order_assignments oa ON oa.order_id = o.id
                LEFT JOIN employees e_oa ON e_oa.id = oa.employee_id
                LEFT JOIN employees e_conf ON e_conf.id = o.confirmed_by_employee_id
                WHERE o.id = ?
                GROUP BY o.id
                LIMIT 1
            ");
            $aeStmt->execute([$orderId]);
            $aeName = trim((string)$aeStmt->fetchColumn());
            if ($aeName !== '') $assignedEmployees = $aeName;
        } catch (Throwable $e) {}

        $fmtPath = dirname(__DIR__, 4) . '/employee/includes/helpers/order_format_helper.php';
        if (file_exists($fmtPath)) require_once $fmtPath;
        $meta = function_exists('employee_parse_order_meta')
            ? employee_parse_order_meta((string)($order['shipping_address'] ?? ''), (string)($order['notes'] ?? ''))
            : ['clean_address' => $order['shipping_address'] ?? '', 'size' => '', 'color' => '', 'note' => '', 'delivery_label' => ''];

        return [
            'order' => [
                'id' => (int)$order['id'],
                'tenant_id' => !empty($order['tenant_id']) ? (int)$order['tenant_id'] : 1,
                'order_number' => $order['order_number'] ?? '',
                'customer_name' => $order['customer_name'] ?? '',
                'customer_phone' => $order['customer_phone'] ?? '',
                'customer_email' => $order['customer_email'] ?? '',
                'shipping_address' => $order['shipping_address'] ?? '',
                'clean_shipping_address' => $meta['clean_address'] ?? ($order['shipping_address'] ?? ''),
                'customer_size' => $meta['size'] ?? '',
                'customer_color' => $meta['color'] ?? '',
                'customer_note' => $meta['note'] ?? '',
                'delivery_label' => $meta['delivery_label'] ?? '',
                'total_amount' => lander_orders_currency_format((float)($order['total_amount'] ?? 0)),
                'raw_total_amount' => (float)($order['total_amount'] ?? 0),
                'discount_amount' => (float)($order['discount_amount'] ?? 0),
                'consignment_id' => $order['consignment_id'] ?? '',
                'status' => strtolower((string)$order['status']) ?: 'new',
                'order_date' => lander_orders_format_date($order['order_date']),
                'landing_title' => $order['source_filename'] ?? 'Landing Page',
                'assigned_employees' => $assignedEmployees,
                'trust' => $trust,
            ],
            'items' => $items, 'notes' => $notes, 'trust' => $trust,
        ];
    }
}

if (!function_exists('lander_orders_ensure_notes_table')) {
    function lander_orders_ensure_notes_table(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS order_notes (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT, admin_id INT, note TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    }
}

if (!function_exists('lander_orders_add_note')) {
    function lander_orders_add_note(PDO $pdo, array $scope, array $adminUser, int $orderId, string $message): array
    {
        lander_orders_ensure_notes_table($pdo);
        $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note) VALUES (?, ?, ?)")->execute([$orderId, $adminUser['id'] ?? null, $message]);
        $author = trim((string)($adminUser['name'] ?? $adminUser['username'] ?? 'Admin')) ?: 'Admin';
        $role = ucfirst(trim((string)($adminUser['role'] ?? 'Admin')) ?: 'Admin');
        $dt = new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
        return [
            'id'         => (int)$pdo->lastInsertId(),
            'author'     => $author,
            'actor_role' => $role,
            'message'    => $message,
            'created_at' => $dt->format('d M Y, h:i A'),
        ];
    }
}

if (!function_exists('lander_orders_filter_accessible_ids')) {
    function lander_orders_filter_accessible_ids(PDO $pdo, array $scope, array $orderIds): array
    {
        if (empty($orderIds)) return [];
        $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $pdo->prepare("SELECT o.id, COALESCE(lp.id, lp_fallback.id) AS lid FROM orders o LEFT JOIN landing_pages lp ON lp.id=o.source_landing_page_id LEFT JOIN landing_pages lp_fallback ON lp_fallback.filename=o.source_filename WHERE o.id IN ($ph)");
        $stmt->execute($orderIds);
        $accessible = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (lander_orders_order_is_accessible($scope, (int)$row['lid'])) $accessible[] = (int)$row['id'];
        }
        return $accessible;
    }
}
