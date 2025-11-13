<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';


baby_katha_require_admin();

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

    $orders = [];
    if (!empty($landingPages)) {
        $orderStmt = $pdo->prepare(
            "SELECT
                o.id,
                o.order_number,
                o.customer_name,
                o.customer_phone,
                o.total_amount,
                o.status,
                o.created_at,
                o.order_date,
                o.source_filename,
                COALESCE(lp_direct.id, lp_fallback.id) AS landing_page_id,
                COALESCE(lp_direct.title, lp_fallback.title, lp_direct.filename, lp_fallback.filename) AS landing_title
             FROM orders AS o
             LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
             LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
             INNER JOIN landing_page_assignments AS lpa
                ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
             WHERE lpa.employee_id = :employee_id
             ORDER BY COALESCE(o.created_at, o.order_date) DESC
             LIMIT 250"
        );
        $orderStmt->execute(['employee_id' => $employeeId]);
        $orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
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
<div class="space-y-6">
    <div class="flex flex-col gap-1 border-b border-gray-100 pb-4">
        <h3 class="text-lg font-semibold text-gray-900">
            <?php echo $escape($employee['name']); ?>
        </h3>
        <p class="text-sm text-gray-500">
            <?php echo $escape($employee['email']); ?> •
            <?php echo $landingPageCount > 0
                ? number_format($landingPageCount) . ' landing pages assigned'
                : 'No landing pages assigned yet'; ?>
        </p>
    </div>

    <?php if (empty($landingPages)): ?>
        <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center text-sm text-gray-500">
            Assign landing pages to this employee to start tracking their performance.
        </div>
    <?php else: ?>
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">Snapshot</p>
                <p class="text-base text-gray-900">
                    <?php echo number_format($ordersCount); ?> orders across
                    <?php echo number_format($landingPageCount); ?> landing pages (latest 250 shown)
                </p>
            </div>
            <label class="flex flex-col text-sm text-gray-600 md:w-72">
                <span class="mb-1 font-medium text-gray-700">Landing Page Filter</span>
                <select id="employeeDashboardFilter"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">All landing pages</option>
                    <?php foreach ($landingPages as $page): ?>
                        <option value="<?php echo (int)$page['id']; ?>" data-filename="<?php echo $escape($page['filename']); ?>">
                            <?php echo $escape($page['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <span class="mt-1 text-xs text-gray-400">Filtering is client-side; select a page to highlight related orders.</span>
            </label>
        </div>

        <?php if (empty($orders)): ?>
            <div class="rounded-xl border border-dashed border-gray-200 px-6 py-10 text-center text-sm text-gray-500">
                No orders have been captured for the assigned landing pages yet.
            </div>
        <?php else: ?>
            <div class="overflow-x-auto rounded-2xl border border-gray-100">
                <table class="min-w-full divide-y divide-gray-200" aria-label="Orders assigned to employee">
                    <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Order #</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Customer</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Phone</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Landing Page</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Created</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 bg-white" id="employeeDashboardOrdersBody">
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $orderNumber = $order['order_number'] ?? '';
                        $orderLabel = $orderNumber !== '' ? $orderNumber : ('Order #' . (int)$order['id']);
                        $landingTitle = $order['landing_title'] ?? $order['source_filename'] ?? 'Landing Page';
                        $dateValue = $order['created_at'] ?? $order['order_date'] ?? null;
                        ?>
                        <tr data-landing-page-id="<?php echo (int)$order['landing_page_id']; ?>" class="hover:bg-gray-50 transition">
                            <td class="px-6 py-4 text-sm font-semibold text-gray-900"><?php echo $escape($orderLabel); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-700"><?php echo $escape($order['customer_name'] ?? ''); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-500"><?php echo $escape($order['customer_phone'] ?? ''); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-700"><?php echo $escape($formatCurrency($order['total_amount'] ?? null)); ?></td>
                            <td class="px-6 py-4 text-sm">
                                <span class="<?php echo $statusClass($order['status'] ?? ''); ?>">
                                    <?php echo $escape($order['status'] ?? 'Pending'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-700"><?php echo $escape($landingTitle); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-500"><?php echo $escape($formatDate($dateValue)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php
echo ob_get_clean();



