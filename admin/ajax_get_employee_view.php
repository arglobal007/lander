<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<div class="p-6 text-sm text-red-600">Method not allowed.</div>';
    exit;
}

$employeeIdRaw = $_POST['employee_id'] ?? null;
$employeeId = is_numeric($employeeIdRaw) ? (int)$employeeIdRaw : 0;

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
        'SELECT lp.id, COALESCE(NULLIF(lp.title, \'\'), lp.filename) AS title, lp.filename
         FROM landing_page_assignments AS lpa
         INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
         WHERE lpa.employee_id = :employee_id
         ORDER BY title ASC'
    );
    $landingStmt->execute(['employee_id' => $employeeId]);
    $landingPages = $landingStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $orders = [];
    if ($landingPages !== []) {
        $orderSql = <<<SQL
SELECT
    o.id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.total_amount,
    o.status,
    o.order_date,
    COALESCE(lp_direct.id, lp_fallback.id) AS landing_page_id,
    COALESCE(lp_direct.title, lp_fallback.title, lp_direct.filename, lp_fallback.filename, o.source_filename) AS landing_title
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct
    ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback
    ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa
    ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE lpa.employee_id = :employee_id
ORDER BY o.order_date DESC
LIMIT 250
SQL;
        $orderStmt = $pdo->prepare($orderSql);
        $orderStmt->execute(['employee_id' => $employeeId]);
        $orders = $orderStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    $kpiSql = <<<SQL
SELECT
    SUM(CASE WHEN DATE(o.order_date) = CURRENT_DATE THEN 1 ELSE 0 END) AS new_today,
    SUM(CASE WHEN LOWER(o.status) = 'pending' THEN 1 ELSE 0 END) AS total_pending,
    SUM(
        CASE
            WHEN LOWER(o.status) = 'confirmed' AND DATE(o.order_date) = CURRENT_DATE
            THEN 1 ELSE 0
        END
    ) AS confirmed_today
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct
    ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback
    ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa
    ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE lpa.employee_id = :employee_id
SQL;
    $kpiStmt = $pdo->prepare($kpiSql);
    $kpiStmt->execute(['employee_id' => $employeeId]);
    $kpiRow = $kpiStmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $exception) {
    http_response_code(500);
    if (APP_LOG_DEBUG) {
        error_log('[ajax_get_employee_view] ' . $exception->getMessage());
    }
    echo '<div class="p-6 text-sm text-red-600">Unable to load dashboard data.</div>';
    exit;
}

$currency = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'USD';
$escape = static fn(?string $value): string => htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
$formatCurrency = static function ($amount) use ($currency): string {
    $numeric = is_numeric($amount) ? (float)$amount : 0.0;
    return sprintf('%s %s', $currency, number_format($numeric, 2, '.', ','));
};
$formatDate = static function (?string $value): string {
    if ($value === null || $value === '') {
        return '-';
    }
    $timestamp = strtotime($value);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : $value;
};
$normalizeStatus = static function (?string $status): string {
    $value = strtolower(trim((string)$status));
    return $value !== '' ? $value : 'pending';
};
$statusLabels = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

$kpis = [
    'new_today' => (int)($kpiRow['new_today'] ?? 0),
    'total_pending' => (int)($kpiRow['total_pending'] ?? 0),
    'confirmed_today' => (int)($kpiRow['confirmed_today'] ?? 0),
];

try {
    $dashboardDomId = 'employee-dashboard-' . bin2hex(random_bytes(4));
} catch (Throwable) {
    $dashboardDomId = 'employee-dashboard-' . uniqid('', false);
}

$totalOrders = count($orders);
$totalLandingPages = count($landingPages);

ob_start();
?>
<div id="<?php echo $dashboardDomId; ?>" class="space-y-6" data-dashboard-root>
    <div class="flex flex-col gap-1 border-b border-gray-100 pb-4">
        <h3 class="text-lg font-semibold text-gray-900">
            <?php echo $escape($employee['name']); ?>
        </h3>
        <p class="text-sm text-gray-500">
            <?php echo $escape($employee['email']); ?>
            <span class="mx-1 text-gray-400">•</span>
            <?php echo $totalLandingPages > 0
                ? number_format($totalLandingPages) . ' landing pages assigned'
                : 'No landing pages assigned yet'; ?>
        </p>
    </div>

    <?php if ($totalLandingPages === 0): ?>
        <div class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center text-sm text-gray-500">
            Assign landing pages to this employee to begin tracking their performance.
        </div>
    <?php else: ?>
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-gray-400">New Today</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900" data-dashboard-count-new><?php echo number_format($kpis['new_today']); ?></p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-gray-400">Pending Orders</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900"><?php echo number_format($kpis['total_pending']); ?></p>
            </div>
            <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-gray-400">Confirmed Today</p>
                <p class="mt-2 text-2xl font-semibold text-slate-900"><?php echo number_format($kpis['confirmed_today']); ?></p>
            </div>
        </div>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
            <label class="flex-1 text-sm text-gray-600">
                <span class="mb-1 block font-medium text-gray-700">Search</span>
                <input type="search"
                       placeholder="Search by order #, customer, or phone"
                       class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                       data-dashboard-search>
            </label>
            <label class="text-sm text-gray-600">
                <span class="mb-1 block font-medium text-gray-700">Status</span>
                <select class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        data-dashboard-status>
                    <option value="all">All statuses</option>
                    <?php foreach ($statusLabels as $value => $label): ?>
                        <option value="<?php echo $escape($value); ?>"><?php echo $escape($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm text-gray-600">
                <span class="mb-1 block font-medium text-gray-700">Landing Page</span>
                <select class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        data-dashboard-landing>
                    <option value="all">All landing pages</option>
                    <?php foreach ($landingPages as $page): ?>
                        <option value="<?php echo (int)$page['id']; ?>">
                            <?php echo $escape($page['title']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <?php if ($totalOrders === 0): ?>
            <div class="rounded-2xl border border-dashed border-gray-200 px-6 py-10 text-center text-sm text-gray-500">
                No orders have been captured for the assigned landing pages yet.
            </div>
        <?php else: ?>
            <div class="flex items-center justify-between text-xs text-gray-500">
                <span data-dashboard-count-label>
                    Showing <?php echo number_format($totalOrders); ?> orders across <?php echo number_format($totalLandingPages); ?> landing pages
                </span>
            </div>
            <div data-dashboard-table class="overflow-x-auto rounded-2xl border border-gray-100 bg-white">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Order #</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Landing Page</th>
                        <th class="px-4 py-3">Created</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100" data-dashboard-body>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $landingTitle = $order['landing_title'] ?? 'Landing Page';
                        $normalizedStatus = $normalizeStatus($order['status'] ?? '');
                        $searchBlob = strtolower(
                            trim(
                                ($order['order_number'] ?? '') . ' ' .
                                ($order['customer_name'] ?? '') . ' ' .
                                ($order['customer_phone'] ?? '')
                            )
                        );
                        ?>
                        <tr data-dashboard-row
                            data-landing="<?php echo (int)($order['landing_page_id'] ?? 0); ?>"
                            data-status="<?php echo $escape($normalizedStatus); ?>"
                            data-search="<?php echo $escape($searchBlob); ?>"
                            class="text-sm text-gray-700 hover:bg-gray-50">
                            <td class="px-4 py-3 font-semibold text-gray-900">
                                <?php echo $escape($order['order_number'] ?? ('#' . (int)$order['id'])); ?>
                            </td>
                            <td class="px-4 py-3"><?php echo $escape($order['customer_name'] ?? ''); ?></td>
                            <td class="px-4 py-3 text-gray-500"><?php echo $escape($order['customer_phone'] ?? ''); ?></td>
                            <td class="px-4 py-3"><?php echo $escape($formatCurrency($order['total_amount'] ?? null)); ?></td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold capitalize text-gray-700">
                                    <?php echo $escape($statusLabels[$normalizedStatus] ?? ucfirst($normalizedStatus)); ?>
                                </span>
                            </td>
                            <td class="px-4 py-3"><?php echo $escape($landingTitle); ?></td>
                            <td class="px-4 py-3 text-gray-500"><?php echo $escape($formatDate($order['order_date'] ?? null)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div data-dashboard-empty class="hidden rounded-2xl border border-dashed border-gray-200 px-6 py-6 text-center text-sm text-gray-500">
                No orders match the filters above.
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php if ($totalOrders > 0): ?>
    <script>
        (() => {
            const root = document.getElementById('<?php echo $dashboardDomId; ?>');
            if (!root) {
                return;
            }
            const searchInput = root.querySelector('[data-dashboard-search]');
            const statusSelect = root.querySelector('[data-dashboard-status]');
            const landingSelect = root.querySelector('[data-dashboard-landing]');
            const rows = Array.from(root.querySelectorAll('[data-dashboard-row]'));
            const emptyState = root.querySelector('[data-dashboard-empty]');
            const countLabel = root.querySelector('[data-dashboard-count-label]');
            const totalRows = rows.length;

            const applyFilters = () => {
                const searchTerm = (searchInput?.value ?? '').trim().toLowerCase();
                const statusValue = statusSelect?.value ?? 'all';
                const landingValue = landingSelect?.value ?? 'all';
                let visible = 0;

                rows.forEach((row) => {
                    const matchesSearch = searchTerm === '' || (row.dataset.search || '').includes(searchTerm);
                    const matchesStatus = statusValue === 'all' || (row.dataset.status === statusValue);
                    const matchesLanding = landingValue === 'all' || (row.dataset.landing === landingValue);
                    const shouldShow = matchesSearch && matchesStatus && matchesLanding;
                    row.classList.toggle('hidden', !shouldShow);
                    if (shouldShow) {
                        visible += 1;
                    }
                });

                if (emptyState) {
                    emptyState.classList.toggle('hidden', visible !== 0);
                }
                if (countLabel) {
                    countLabel.textContent = `Showing ${visible} of ${totalRows} orders`;
                }
            };

            searchInput?.addEventListener('input', () => applyFilters());
            statusSelect?.addEventListener('change', () => applyFilters());
            landingSelect?.addEventListener('change', () => applyFilters());
            applyFilters();
        })();
    </script>
<?php endif; ?>
<?php
echo ob_get_clean();
