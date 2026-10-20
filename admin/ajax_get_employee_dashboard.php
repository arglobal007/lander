<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';


baby_katha_require_admin();
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

header('Content-Type: text/html; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<div class="p-6 text-sm text-red-600">Method not allowed.</div>';
    exit;
}

$employeeIdRaw = $_POST['employee_id'] ?? null;
$employeeId = is_numeric($employeeIdRaw) ? (int)$employeeIdRaw : 0;

if ($employeeId <= 0) {
    http_response_code(400);
    echo '<div class="p-6 text-sm text-red-600">Unable to determine which employee to load.</div>';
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
        "SELECT lp.id,
                COALESCE(NULLIF(lp.title, ''), lp.filename) AS title,
                lp.filename
         FROM landing_page_assignments AS lpa
         INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
         WHERE lpa.employee_id = :employee_id
         ORDER BY title ASC"
    );
    $landingStmt->execute(['employee_id' => $employeeId]);
    $landingPages = array_map(
        static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'title' => (string)$row['title'],
                'filename' => (string)$row['filename'],
            ];
        },
        $landingStmt->fetchAll(PDO::FETCH_ASSOC) ?: []
    );

    $orderStmt = $pdo->prepare(
        "SELECT
            o.id,
            o.order_number,
            o.customer_name,
            o.customer_phone,
            o.total_amount,
            o.status,
            o.order_date,
            o.source_filename,
            COALESCE(lp_direct.id, lp_fallback.id) AS landing_page_id,
            COALESCE(lp_direct.title, lp_fallback.title, lp_direct.filename, lp_fallback.filename, 'Direct Order') AS landing_title
         FROM orders AS o
         LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
         LEFT JOIN landing_pages AS lp_fallback ON ((o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0) AND lp_fallback.filename = o.source_filename)
         LEFT JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
         WHERE (o.assigned_employee_id = :employee_id1 OR lpa.employee_id = :employee_id2)
         GROUP BY o.id
         ORDER BY o.order_date DESC
         LIMIT 250"
    );
    $orderStmt->execute(['employee_id1' => $employeeId, 'employee_id2' => $employeeId]);
    $orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    http_response_code(500);
    echo '<div class="p-6 text-sm text-red-600">Unable to load dashboard data: ' .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') .
        '</div>';
    exit;
}

$currencyCode = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'USD';

$escape = static function (?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
};

$formatCurrency = static function ($amount) use ($currencyCode): string {
    if ($amount === null || $amount === '') {
        return sprintf('%s %s', $currencyCode, number_format(0, 2, '.', ','));
    }

    $numeric = is_numeric($amount) ? (float)$amount : 0.0;
    return sprintf('%s %s', $currencyCode, number_format($numeric, 2, '.', ','));
};

$formatDate = static function (?string $value): string {
    if ($value === null || $value === '') {
        return '-';
    }

    $timestamp = strtotime($value);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : $value;
};

$statusClass = static function (?string $status): string {
    $base = 'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold';
    $normalized = strtolower((string)$status);
    if ($normalized === 'confirmed' || $normalized === 'completed' || $normalized === 'paid') {
        return $base . ' bg-green-50 text-green-700';
    }
    if ($normalized === 'cancelled' || $normalized === 'failed') {
        return $base . ' bg-red-50 text-red-700';
    }
    return $base . ' bg-amber-50 text-amber-700';
};

$ordersCount = count($orders);
$landingPageCount = count($landingPages);

ob_start();
?>
<?php require __DIR__ . '/includes/components/employee/employee_dashboard_view.php'; ?>

<?php
echo ob_get_clean();



