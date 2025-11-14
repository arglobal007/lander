<?php
declare(strict_types=1);

/**
 * Internal helpers powering the Order Management Hub.
 */

if (!function_exists('lander_orders_status_options')) {
    function lander_orders_status_options(): array
    {
        return [
            'all' => [
                'label' => 'All Statuses',
                'badge' => 'bg-slate-100 text-slate-600 border border-slate-200',
            ],
            'pending' => [
                'label' => 'Pending',
                'badge' => 'bg-amber-100 text-amber-700 border border-amber-200',
            ],
            'processing' => [
                'label' => 'Processing',
                'badge' => 'bg-sky-100 text-sky-700 border border-sky-200',
            ],
            'shipped' => [
                'label' => 'Shipped',
                'badge' => 'bg-blue-100 text-blue-700 border border-blue-200',
            ],
            'delivered' => [
                'label' => 'Delivered',
                'badge' => 'bg-emerald-100 text-emerald-700 border border-emerald-200',
            ],
            'cancelled' => [
                'label' => 'Cancelled',
                'badge' => 'bg-rose-100 text-rose-700 border border-rose-200',
            ],
        ];
    }
}

if (!function_exists('lander_orders_per_page_options')) {
    function lander_orders_per_page_options(): array
    {
        return [20, 40, 80];
    }
}

if (!function_exists('lander_orders_currency_format')) {
    function lander_orders_currency_format(float $amount): string
    {
        $currencyCode = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'BDT';
        $symbol = $currencyCode;
        if ($currencyCode === 'BDT') {
            $symbol = '৳';
        } elseif ($currencyCode === 'USD') {
            $symbol = '$';
        } elseif ($currencyCode === 'EUR') {
            $symbol = '€';
        }

        return sprintf('%s %s', $symbol, number_format($amount, 2, '.', ','));
    }
}

if (!function_exists('lander_orders_csrf_token')) {
    function lander_orders_csrf_token(): string
    {
        if (empty($_SESSION['admin_orders_csrf'])) {
            $_SESSION['admin_orders_csrf'] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['admin_orders_csrf'];
    }
}

if (!function_exists('lander_orders_validate_csrf')) {
    function lander_orders_validate_csrf(string $token): bool
    {
        $sessionToken = $_SESSION['admin_orders_csrf'] ?? '';
        if ($sessionToken === '' || !is_string($sessionToken)) {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }
}

if (!function_exists('lander_orders_scope')) {
    function lander_orders_scope(PDO $pdo, array $adminUser): array
    {
        $role = strtolower((string)($adminUser['role'] ?? ''));
        $limitedRoles = ['order_manager', 'ops_manager', 'ops_agent', 'fulfillment_agent'];
        $restricted = in_array($role, $limitedRoles, true);

        $scope = [
            'restricted' => $restricted,
            'role' => $role,
            'employee_id' => null,
            'landing_page_ids' => [],
            'warning' => null,
            'is_admin' => !$restricted,
        ];

        if (!$restricted) {
            return $scope;
        }

        $email = trim((string)($adminUser['email'] ?? ''));
        if ($email === '') {
            $scope['warning'] = 'Admin profile is missing an email address. Please update your account to unlock order access.';
            return $scope;
        }

        $employeeStmt = $pdo->prepare('SELECT id FROM employees WHERE email = :email LIMIT 1');
        $employeeStmt->execute(['email' => $email]);
        $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$employee) {
            $scope['warning'] = 'No employee profile is linked to this admin account yet.';
            return $scope;
        }

        $scope['employee_id'] = (int)$employee['id'];

        $landingStmt = $pdo->prepare('SELECT landing_page_id FROM landing_page_assignments WHERE employee_id = :employee_id');
        $landingStmt->execute(['employee_id' => $scope['employee_id']]);
        $landingIds = array_map('intval', $landingStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $scope['landing_page_ids'] = $landingIds;

        if (empty($landingIds)) {
            $scope['warning'] = 'No landing pages are assigned to you yet. Request access from an administrator.';
        }

        return $scope;
    }
}

if (!function_exists('lander_orders_collect_employees')) {
    function lander_orders_collect_employees(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT id, name FROM employees WHERE is_active = 1 ORDER BY name ASC');
        return array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'name' => $row['name'] ?? 'Employee',
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }
}

if (!function_exists('lander_orders_collect_landing_pages')) {
    function lander_orders_collect_landing_pages(PDO $pdo): array
    {
        $stmt = $pdo->query(
            "SELECT id, COALESCE(NULLIF(title, ''), filename) AS title
             FROM landing_pages
             ORDER BY title ASC"
        );
        return array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'title' => $row['title'] ?? 'Landing Page',
            ];
        }, $stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    }
}

if (!function_exists('lander_orders_parse_filters')) {
    function lander_orders_parse_filters(array $input, array $scope): array
    {
        $statuses = lander_orders_status_options();
        $perPageOptions = lander_orders_per_page_options();

        $search = trim((string)($input['search'] ?? ''));
        $status = strtolower(trim((string)($input['status'] ?? 'all')));
        if (!array_key_exists($status, $statuses)) {
            $status = 'all';
        }

        $startRaw = trim((string)($input['start_date'] ?? ''));
        $endRaw = trim((string)($input['end_date'] ?? ''));
        $startDate = null;
        $endDate = null;

        if ($startRaw !== '') {
            $startCandidate = DateTime::createFromFormat('Y-m-d', $startRaw);
            if ($startCandidate instanceof DateTime) {
                $startDate = $startCandidate->format('Y-m-d');
            }
        }

        if ($endRaw !== '') {
            $endCandidate = DateTime::createFromFormat('Y-m-d', $endRaw);
            if ($endCandidate instanceof DateTime) {
                $endDate = $endCandidate->format('Y-m-d');
            }
        }

        $landingPage = (int)($input['landing_page'] ?? 0);
        $employee = (int)($input['employee'] ?? 0);
        if (!empty($scope['restricted'])) {
            $employee = $scope['employee_id'] ?? 0;
        }

        $perPage = (int)($input['per_page'] ?? $perPageOptions[0]);
        if (!in_array($perPage, $perPageOptions, true)) {
            $perPage = $perPageOptions[0];
        }

        $page = max(1, (int)($input['page'] ?? 1));

        return [
            'search' => $search,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'landing_page' => $landingPage,
            'employee' => $employee,
            'per_page' => $perPage,
            'page' => $page,
        ];
    }
}

if (!function_exists('lander_orders_build_where_clause')) {
    function lander_orders_build_where_clause(array $filters, array $scope, array &$params): string
    {
        $clauses = [];

        if ($filters['search'] !== '') {
            $clauses[] = '(o.order_number LIKE :search OR o.customer_name LIKE :search OR o.customer_phone LIKE :search)';
            $params['search'] = '%' . $filters['search'] . '%';
        }

        if ($filters['status'] !== 'all') {
            $clauses[] = 'LOWER(o.status) = :status';
            $params['status'] = $filters['status'];
        }

        if ($filters['start_date'] !== null) {
            $clauses[] = 'o.order_date >= :start_date';
            $params['start_date'] = $filters['start_date'] . ' 00:00:00';
        }

        if ($filters['end_date'] !== null) {
            $clauses[] = 'o.order_date <= :end_date';
            $params['end_date'] = $filters['end_date'] . ' 23:59:59';
        }

        if ($filters['landing_page'] > 0) {
            $clauses[] = 'COALESCE(lp.id, lp_fallback.id) = :landing_page';
            $params['landing_page'] = $filters['landing_page'];
        }

        if (!empty($scope['is_admin']) && $filters['employee'] > 0) {
            $clauses[] = 'EXISTS (
                SELECT 1
                FROM landing_page_assignments AS lpa_filter
                WHERE lpa_filter.landing_page_id = COALESCE(lp.id, lp_fallback.id)
                  AND lpa_filter.employee_id = :filter_employee_id
            )';
            $params['filter_employee_id'] = $filters['employee'];
        }

        if (!empty($scope['restricted'])) {
            $assignedLandingPages = $scope['landing_page_ids'] ?? [];
            if (empty($assignedLandingPages)) {
                $clauses[] = '0 = 1';
            } else {
                $placeholders = [];
                foreach ($assignedLandingPages as $index => $landingId) {
                    $key = 'scope_landing_' . $index;
                    $placeholders[] = ':' . $key;
                    $params[$key] = (int)$landingId;
                }
                $clauses[] = 'COALESCE(lp.id, lp_fallback.id) IN (' . implode(',', $placeholders) . ')';
            }
        }

        return $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);
    }
}

if (!function_exists('lander_orders_fetch_orders')) {
    function lander_orders_fetch_orders(PDO $pdo, array $filters, array $scope): array
    {
        $params = [];
        $where = lander_orders_build_where_clause($filters, $scope, $params);

        $fromSql = <<<SQL
FROM orders AS o
LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
LEFT JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp.id, lp_fallback.id)
LEFT JOIN employees AS e ON e.id = lpa.employee_id
LEFT JOIN order_items AS oi ON oi.order_id = o.id
LEFT JOIN products AS p ON p.id = oi.product_id
SQL;

        $countSql = "SELECT COUNT(DISTINCT o.id) AS total {$fromSql} {$where}";
        $countStmt = $pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue(':' . $key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $perPage = $filters['per_page'];
        $page = max(1, min($filters['page'], (int)max(1, ceil($total / $perPage))));
        $offset = ($page - 1) * $perPage;

        $orderSql = <<<SQL
SELECT
    o.id,
    o.order_number,
    o.order_date,
    o.customer_name,
    o.customer_phone,
    o.customer_email,
    o.total_amount,
    o.status,
    o.shipping_address,
    o.source_filename,
    COALESCE(lp.title, lp_fallback.title, o.source_filename, 'Landing Page') AS landing_title,
    COALESCE(lp.id, lp_fallback.id) AS landing_page_id,
    GROUP_CONCAT(DISTINCT CONCAT_WS(' × ', COALESCE(NULLIF(p.name, ''), 'Product'), COALESCE(NULLIF(oi.quantity, 0), 1)) ORDER BY p.name SEPARATOR ' • ') AS product_summary,
    GROUP_CONCAT(DISTINCT e.name ORDER BY e.name SEPARATOR ', ') AS assigned_employees
{$fromSql}
{$where}
GROUP BY o.id
ORDER BY o.order_date DESC
LIMIT :limit OFFSET :offset
SQL;

        $orderStmt = $pdo->prepare($orderSql);
        foreach ($params as $key => $value) {
            $orderStmt->bindValue(':' . $key, $value);
        }
        $orderStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $orderStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $orderStmt->execute();

        $orders = array_map(static function (array $row): array {
            $statusKey = strtolower((string)$row['status']);
            return [
                'id' => (int)$row['id'],
                'order_number' => $row['order_number'] ?? '',
                'order_date' => $row['order_date'] ?? '',
                'customer_name' => $row['customer_name'] ?? '',
                'customer_phone' => $row['customer_phone'] ?? '',
                'customer_email' => $row['customer_email'] ?? '',
                'total_amount' => lander_orders_currency_format((float)($row['total_amount'] ?? 0)),
                'status' => $statusKey !== '' ? $statusKey : 'pending',
                'shipping_address' => $row['shipping_address'] ?? '',
                'product_summary' => $row['product_summary'] ?? 'No items recorded',
                'assigned_employees' => $row['assigned_employees'] ?? '',
                'landing_title' => $row['landing_title'] ?? 'Landing Page',
                'landing_page_id' => $row['landing_page_id'] !== null ? (int)$row['landing_page_id'] : null,
            ];
        }, $orderStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);

        $from = $total === 0 ? 0 : $offset + 1;
        $to = $total === 0 ? 0 : min($offset + $perPage, $total);

        return [
            'orders' => $orders,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => (int)max(1, ceil($total / $perPage)),
            'from' => $from,
            'to' => $to,
        ];
    }
}

if (!function_exists('lander_orders_fetch_metrics')) {
    function lander_orders_fetch_metrics(PDO $pdo, array $filters, array $scope): array
    {
        $params = [];
        $where = lander_orders_build_where_clause($filters, $scope, $params);

        $sql = <<<SQL
SELECT
    SUM(CASE WHEN DATE(o.order_date) = CURRENT_DATE THEN 1 ELSE 0 END) AS todays_new,
    SUM(CASE WHEN LOWER(o.status) = 'pending' THEN 1 ELSE 0 END) AS total_pending,
    SUM(CASE WHEN LOWER(o.status) = 'processing' THEN 1 ELSE 0 END) AS processing_now,
    SUM(CASE WHEN LOWER(o.status) = 'shipped' AND DATE(o.order_date) = CURRENT_DATE THEN 1 ELSE 0 END) AS shipped_today
FROM orders AS o
LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
{$where}
SQL;

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'todays_new' => (int)($row['todays_new'] ?? 0),
            'total_pending' => (int)($row['total_pending'] ?? 0),
            'processing_now' => (int)($row['processing_now'] ?? 0),
            'shipped_today' => (int)($row['shipped_today'] ?? 0),
        ];
    }
}

if (!function_exists('lander_orders_fetch_single')) {
    function lander_orders_fetch_single(PDO $pdo, int $orderId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT
                o.id,
                o.order_number,
                o.order_date,
                o.customer_name,
                o.customer_phone,
                o.customer_email,
                o.shipping_address,
                o.total_amount,
                o.status,
                o.source_filename,
                COALESCE(lp.id, lp_fallback.id) AS landing_page_id,
                COALESCE(lp.title, lp_fallback.title, o.source_filename, \'Landing Page\') AS landing_title
             FROM orders AS o
             LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
             LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
             WHERE o.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($row === null) {
            return null;
        }

        $row['landing_page_id'] = $row['landing_page_id'] !== null ? (int)$row['landing_page_id'] : null;
        return $row;
    }
}

if (!function_exists('lander_orders_order_is_accessible')) {
    function lander_orders_order_is_accessible(array $scope, ?int $landingPageId): bool
    {
        if (empty($scope['restricted'])) {
            return true;
        }

        if ($landingPageId === null) {
            return false;
        }

        $assignedLandingPages = $scope['landing_page_ids'] ?? [];
        return in_array((int)$landingPageId, $assignedLandingPages, true);
    }
}

if (!function_exists('lander_orders_fetch_detail')) {
    function lander_orders_fetch_detail(PDO $pdo, array $scope, int $orderId): array
    {
        $order = lander_orders_fetch_single($pdo, $orderId);
        if ($order === null) {
            throw new RuntimeException('Order not found.');
        }

        if (!lander_orders_order_is_accessible($scope, $order['landing_page_id'] ?? null)) {
            throw new RuntimeException('You do not have permission to view this order.');
        }

        $itemsStmt = $pdo->prepare(
            'SELECT
                COALESCE(NULLIF(p.name, \'\'), \'Product\') AS product_name,
                oi.quantity,
                oi.price_per_unit
             FROM order_items AS oi
             LEFT JOIN products AS p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $itemsStmt->execute(['order_id' => $orderId]);
        $items = array_map(static function (array $row): array {
            $quantity = (int)($row['quantity'] ?? 1);
            $unitPrice = (float)($row['price_per_unit'] ?? 0);
            return [
                'product_name' => $row['product_name'] ?? 'Product',
                'quantity' => $quantity,
                'unit_price' => lander_orders_currency_format($unitPrice),
                'line_total' => lander_orders_currency_format($quantity * $unitPrice),
            ];
        }, $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);

        try {
            $notesStmt = $pdo->prepare(
                'SELECT n.id, n.note, n.created_at, COALESCE(au.name, \'Admin\') AS author
                 FROM order_notes AS n
                 LEFT JOIN admin_users AS au ON au.id = n.admin_id
                 WHERE n.order_id = :order_id
                 ORDER BY n.created_at DESC'
            );
            $notesStmt->execute(['order_id' => $orderId]);
            $notes = array_map(static function (array $row): array {
                return [
                    'id' => (int)$row['id'],
                    'message' => $row['note'] ?? '',
                    'author' => $row['author'] ?? 'Admin',
                    'created_at' => date('d M Y, h:i A', strtotime((string)$row['created_at'])),
                ];
            }, $notesStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (Throwable $exception) {
            $notes = [];
        }

        return [
            'order' => [
                'id' => (int)$order['id'],
                'order_number' => $order['order_number'] ?? ('Order #' . $order['id']),
                'customer_name' => $order['customer_name'] ?? '',
                'customer_phone' => $order['customer_phone'] ?? '',
                'customer_email' => $order['customer_email'] ?? '',
                'shipping_address' => $order['shipping_address'] ?? '',
                'total_amount' => lander_orders_currency_format((float)($order['total_amount'] ?? 0)),
                'status' => strtolower((string)$order['status']) ?: 'pending',
                'order_date' => $order['order_date'] ? date('d M Y, h:i A', strtotime((string)$order['order_date'])) : '',
                'landing_title' => $order['landing_title'] ?? 'Landing Page',
            ],
            'items' => $items,
            'notes' => $notes,
        ];
    }
}

if (!function_exists('lander_orders_ensure_notes_table')) {
    function lander_orders_ensure_notes_table(PDO $pdo): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS order_notes (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id INT UNSIGNED NOT NULL,
                admin_id INT UNSIGNED NULL,
                note TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_order_notes_order (order_id),
                CONSTRAINT fk_order_notes_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $ensured = true;
    }
}

if (!function_exists('lander_orders_add_note')) {
    function lander_orders_add_note(PDO $pdo, array $scope, array $adminUser, int $orderId, string $message): array
    {
        $order = lander_orders_fetch_single($pdo, $orderId);
        if ($order === null) {
            throw new RuntimeException('Order not found.');
        }

        if (!lander_orders_order_is_accessible($scope, $order['landing_page_id'] ?? null)) {
            throw new RuntimeException('You do not have permission to update this order.');
        }

        lander_orders_ensure_notes_table($pdo);

        $insert = $pdo->prepare(
            'INSERT INTO order_notes (order_id, admin_id, note) VALUES (:order_id, :admin_id, :note)'
        );
        $insert->execute([
            'order_id' => $orderId,
            'admin_id' => $adminUser['id'] ?? null,
            'note' => $message,
        ]);

        return [
            'id' => (int)$pdo->lastInsertId(),
            'message' => $message,
            'author' => $adminUser['name'] ?? 'You',
            'created_at' => date('d M Y, h:i A'),
        ];
    }
}

if (!function_exists('lander_orders_filter_accessible_ids')) {
    function lander_orders_filter_accessible_ids(PDO $pdo, array $scope, array $orderIds): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT o.id, COALESCE(lp.id, lp_fallback.id) AS landing_page_id
             FROM orders AS o
             LEFT JOIN landing_pages AS lp ON lp.id = o.source_landing_page_id
             LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
             WHERE o.id IN ($placeholders)"
        );
        $stmt->execute($orderIds);

        $accessible = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $landingPageId = $row['landing_page_id'] !== null ? (int)$row['landing_page_id'] : null;
            if (lander_orders_order_is_accessible($scope, $landingPageId)) {
                $accessible[] = (int)$row['id'];
            }
        }

        return $accessible;
    }
}

if (!function_exists('lander_orders_update_status')) {
    function lander_orders_update_status(PDO $pdo, array $scope, array $orderIds, string $status): int
    {
        $status = strtolower($status);
        $allowed = lander_orders_status_options();
        if (!array_key_exists($status, $allowed) || $status === 'all') {
            throw new RuntimeException('Unsupported order status.');
        }

        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static function ($value) {
            return $value > 0;
        })));

        if (empty($orderIds)) {
            return 0;
        }

        $accessible = lander_orders_filter_accessible_ids($pdo, $scope, $orderIds);
        if (empty($accessible)) {
            throw new RuntimeException('You do not have permission to update the selected orders.');
        }

        $placeholders = implode(',', array_fill(0, count($accessible), '?'));
        $params = array_merge([ucfirst($status)], $accessible);
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id IN ($placeholders)");
        $stmt->execute($params);

        return $stmt->rowCount();
    }
}
