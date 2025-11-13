<?php
declare(strict_types=1);

/**
 * Modern employee dashboard focused on quick order triage.
 * Provides:
 *  - Session & CSRF protection bootstrap.
 *  - KPI metrics scoped to the logged-in employee.
 *  - Order list with landing-page / status / search filters.
 *  - Tailwind UI with client-side filtering & a placeholder modal.
 */

require_once __DIR__ . '/../system/bootstrap.php';

$employeeData = $_SESSION['employee_data'] ?? null;
if (!is_array($employeeData) || empty($employeeData['id'])) {
    header('Location: login.php');
    exit;
}

$employeeId = (int) $employeeData['id'];
$employeeName = (string) ($employeeData['name'] ?? 'Team Member');

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];

$pdo = baby_katha_db();

/**
 * Helper: safely escape any string output.
 */
function employee_escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Helper: format money with a consistent currency code.
 */
function format_currency($amount, string $currencyCode = 'USD'): string
{
    if ($amount === null || $amount === '') {
        return sprintf('%s %s', $currencyCode, number_format(0, 2));
    }

    $numeric = is_numeric($amount) ? (float) $amount : 0.0;
    return sprintf('%s %s', $currencyCode, number_format($numeric, 2, '.', ','));
}

/**
 * Helper: format timestamps for display.
 */
function format_order_date(?string $dateValue): string
{
    if ($dateValue === null || trim($dateValue) === '') {
        return '-';
    }

    $timestamp = strtotime($dateValue);
    return $timestamp ? date('M j, Y g:i A', $timestamp) : $dateValue;
}

/**
 * Helper: normalize status keys so CSS + filters stay predictable.
 */
function normalize_status(?string $status): string
{
    $value = strtolower(trim((string) $status));
    return $value !== '' ? $value : 'pending';
}

$currencyCode = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'USD';

// Pull every order tied to landing pages assigned to the employee.
$ordersSql = <<<SQL
SELECT
    o.id AS order_id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.total_amount,
    o.status,
    o.order_date,
    COALESCE(lp_direct.id, lp_fallback.id) AS landing_page_id,
    COALESCE(lp_direct.title, lp_fallback.title) AS landing_page_title,
    COALESCE(lp_direct.filename, lp_fallback.filename, o.source_filename) AS landing_page_filename
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct
    ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback
    ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa
    ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE lpa.employee_id = :employee_id
ORDER BY o.order_date DESC
SQL;

$ordersStmt = $pdo->prepare($ordersSql);
$ordersStmt->execute(['employee_id' => $employeeId]);
$orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// KPI snapshot (today's new orders, total pending, confirmed today).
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

$kpis = [
    'new_today' => (int) ($kpiRow['new_today'] ?? 0),
    'total_pending' => (int) ($kpiRow['total_pending'] ?? 0),
    'confirmed_today' => (int) ($kpiRow['confirmed_today'] ?? 0),
];

// Landing pages feed the dropdown filter.
$landingSql = <<<SQL
SELECT lp.id, lp.title, lp.filename
FROM landing_pages AS lp
INNER JOIN landing_page_assignments AS lpa
    ON lpa.landing_page_id = lp.id
WHERE lpa.employee_id = :employee_id
ORDER BY lp.title ASC
SQL;

$landingStmt = $pdo->prepare($landingSql);
$landingStmt->execute(['employee_id' => $employeeId]);
$landingPages = $landingStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Status metadata drives filters + badges.
$statusLabels = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
    'returned' => 'Returned',
];

$statusBadgeClasses = [
    'pending' => 'bg-amber-100 text-amber-800 ring-1 ring-amber-200',
    'confirmed' => 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-200',
    'shipped' => 'bg-sky-100 text-sky-800 ring-1 ring-sky-200',
    'delivered' => 'bg-indigo-100 text-indigo-800 ring-1 ring-indigo-200',
    'cancelled' => 'bg-rose-100 text-rose-800 ring-1 ring-rose-200',
    'returned' => 'bg-slate-200 text-slate-700 ring-1 ring-slate-300',
];

// Pre-calc status counts so filter buttons show live indicators.
$statusCounts = array_fill_keys(array_keys($statusLabels), 0);
foreach ($orders as $order) {
    $statusKey = normalize_status($order['status'] ?? 'pending');
    if (!array_key_exists($statusKey, $statusCounts)) {
        $statusCounts[$statusKey] = 0;
    }
    $statusCounts[$statusKey] += 1;
}
$statusCounts['all'] = count($orders);

$statusFilterOrder = ['all', 'pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];

$todayLabel = date('l, F j');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', '-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'sans-serif'],
                    }
                }
            }
        };
    </script>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900">
    <header class="bg-slate-900 text-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-4 px-6 py-8 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-slate-300"><?= employee_escape($todayLabel); ?></p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">Welcome, <?= employee_escape($employeeName); ?>!</h1>
                <p class="text-sm text-slate-300">Clean, focused, and ready for action.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="checkout.php" class="hidden rounded-full border border-white/30 px-4 py-2 text-sm font-medium text-white transition hover:border-white/60 hover:bg-white/10 sm:inline-flex">
                    Go to Checkout
                </a>
                <a href="logout.php" class="inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:bg-slate-100">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l3 3m0 0l-3 3m3-3H3" />
                    </svg>
                    Logout
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-6 py-10 space-y-10">
        <?php
        $kpiCards = [
            [
                'label' => "Today's New Orders",
                'value' => $kpis['new_today'],
                'detail' => 'Orders created since midnight',
                'colors' => 'from-sky-500 via-sky-600 to-sky-700',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 13.5l6.75 6.75L21 4.5" />',
            ],
            [
                'label' => 'Total Pending',
                'value' => $kpis['total_pending'],
                'detail' => 'Awaiting a status update',
                'colors' => 'from-amber-500 via-amber-600 to-amber-700',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6l3 3" />',
            ],
            [
                'label' => 'Confirmed Today',
                'value' => $kpis['confirmed_today'],
                'detail' => 'Moved to confirmed in the last 24h',
                'colors' => 'from-emerald-500 via-emerald-600 to-emerald-700',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.5 12.75l6 6 9-13.5" />',
            ],
        ];
        ?>

        <section class="grid gap-6 md:grid-cols-3">
            <?php foreach ($kpiCards as $card): ?>
                <article class="rounded-3xl bg-gradient-to-r <?= employee_escape($card['colors']); ?> p-1 shadow-lg shadow-black/10">
                    <div class="flex h-full flex-col justify-between rounded-[calc(1.5rem-4px)] bg-white/10 p-5 text-white backdrop-blur">
                        <div class="flex items-center justify-between">
                            <div class="rounded-2xl bg-white/20 p-3">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <?= $card['icon']; ?>
                                </svg>
                            </div>
                            <span class="text-xs uppercase tracking-wide text-white/80">Live</span>
                        </div>
                        <div class="mt-8">
                            <p class="text-sm uppercase tracking-wide text-white/80"><?= employee_escape($card['detail']); ?></p>
                            <p class="mt-2 text-3xl font-semibold"><?= number_format((int) $card['value']); ?></p>
                            <p class="text-base font-medium"><?= employee_escape($card['label']); ?></p>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="space-y-6 rounded-3xl bg-white p-6 shadow-xl shadow-slate-200">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label for="landing-filter" class="text-sm font-medium text-slate-500">Landing Page</label>
                    <div class="relative">
                        <select id="landing-filter" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-200">
                            <option value="all">All Landing Pages</option>
                            <?php foreach ($landingPages as $landing): ?>
                                <option value="<?= (int) $landing['id']; ?>">
                                    <?= employee_escape($landing['title'] ?? $landing['filename'] ?? 'Landing Page'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-slate-400">&#9662;</span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <?php foreach ($statusFilterOrder as $statusKey):
                        $isAll = $statusKey === 'all';
                        $buttonLabel = $isAll ? 'All' : ($statusLabels[$statusKey] ?? ucfirst($statusKey));
                        $count = $statusCounts[$statusKey] ?? 0;
                    ?>
                        <button
                            type="button"
                            data-status-filter="<?= employee_escape($statusKey); ?>"
                            class="status-filter-btn inline-flex items-center gap-2 rounded-2xl border border-slate-200 px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-500 transition hover:border-slate-400 hover:text-slate-700"
                        >
                            <span><?= employee_escape($buttonLabel); ?></span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600"><?= number_format($count); ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="relative w-full sm:max-w-xs">
                    <label for="order-search" class="sr-only">Search orders</label>
                    <input
                        type="search"
                        id="order-search"
                        placeholder="Search by phone or order #"
                        class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2 pl-10 text-sm text-slate-700 shadow-sm focus:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-200"
                    >
                    <svg xmlns="http://www.w3.org/2000/svg" class="absolute left-3 top-2.5 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.75 10.5a7.5 7.5 0 0012.9 6.15z" />
                    </svg>
                </div>
            </div>

            <div class="-mx-4 overflow-hidden rounded-3xl border border-slate-100 shadow-inner shadow-slate-100/70">
                <div class="overflow-x-auto p-4">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-sm text-slate-600">
                        <thead class="text-xs font-semibold uppercase text-slate-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Order #</th>
                                <th scope="col" class="px-4 py-3">Customer</th>
                                <th scope="col" class="px-4 py-3">Landing Page</th>
                                <th scope="col" class="px-4 py-3">Phone</th>
                                <th scope="col" class="px-4 py-3">Amount</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Created</th>
                                <th scope="col" class="px-4 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                        <?php if (!empty($orders)): ?>
                            <?php foreach ($orders as $order):
                                $statusKey = normalize_status($order['status'] ?? 'pending');
                                $badgeClass = $statusBadgeClasses[$statusKey] ?? 'bg-slate-200 text-slate-700 ring-1 ring-slate-300';
                                $landingTitle = $order['landing_page_title'] ?? $order['landing_page_filename'] ?? 'Landing Page';
                                $searchTokens = strtolower(
                                    trim(
                                        implode(' ', [
                                            (string) ($order['order_number'] ?? ''),
                                            (string) ($order['customer_name'] ?? ''),
                                            (string) ($order['customer_phone'] ?? ''),
                                        ])
                                    )
                                );
                            ?>
                                <tr
                                    data-order-row
                                    data-status="<?= employee_escape($statusKey); ?>"
                                    data-landing="<?= (int) ($order['landing_page_id'] ?? 0); ?>"
                                    data-search="<?= employee_escape($searchTokens); ?>"
                                    class="transition hover:bg-slate-50"
                                >
                                    <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-900">
                                        <?= employee_escape($order['order_number'] ?? '#'); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <div class="flex flex-col">
                                            <span class="font-medium text-slate-900"><?= employee_escape($order['customer_name'] ?? 'N/A'); ?></span>
                                            <span class="text-xs text-slate-500"><?= employee_escape($order['customer_phone'] ?? ''); ?></span>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <?= employee_escape($landingTitle); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-slate-500">
                                        <?= employee_escape($order['customer_phone'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 font-semibold text-slate-900">
                                        <?= employee_escape(format_currency($order['total_amount'] ?? null, $currencyCode)); ?>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold <?= employee_escape($badgeClass); ?>">
                                            <?= employee_escape($statusLabels[$statusKey] ?? ucfirst($statusKey)); ?>
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-4 text-slate-500">
                                        <?= employee_escape(format_order_date($order['order_date'] ?? null)); ?>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <button
                                            type="button"
                                            class="view-order-btn inline-flex items-center justify-center rounded-full border border-slate-200 bg-white p-2 text-slate-500 transition hover:border-slate-300 hover:text-slate-900"
                                            title="View details"
                                            data-order-id="<?= (int) ($order['order_id'] ?? 0); ?>"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15.75a3.75 3.75 0 100-7.5 3.75 3.75 0 000 7.5z" />
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div
                id="orders-empty-state"
                class="<?= !empty($orders) ? 'hidden' : ''; ?> rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-6 py-10 text-center"
            >
                <p class="text-lg font-semibold text-slate-700" data-empty-title><?= !empty($orders) ? 'No orders match your filters.' : 'No orders assigned yet.'; ?></p>
                <p class="mt-2 text-sm text-slate-500" data-empty-message>
                    <?= !empty($orders)
                        ? 'Try adjusting the filters or search query.'
                        : 'Once orders are assigned to your landing pages they will appear here instantly.'; ?>
                </p>
            </div>
        </section>
    </main>

    <!-- Lightweight modal scaffold for the future AJAX-powered detail view -->
    <div
        id="order-details-modal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/70 px-4"
        aria-hidden="true"
    >
        <div
            class="w-full max-w-2xl rounded-3xl bg-white p-6 shadow-2xl shadow-slate-900/50"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">Order spotlight</p>
                    <h2 id="order-modal-title" class="text-2xl font-semibold text-slate-900">Order details</h2>
                </div>
                <button
                    type="button"
                    class="rounded-full border border-slate-200 p-2 text-slate-500 transition hover:border-slate-300 hover:text-slate-900"
                    data-modal-close
                    aria-label="Close order details"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 011.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <div id="order-modal-body" class="mt-6 space-y-4 text-sm text-slate-600">
                <p class="text-slate-500">Select any order to preview its details without leaving the dashboard. This modal is wired up and ready for AJAX content.</p>
            </div>
            <div class="mt-6 flex justify-end">
                <button
                    type="button"
                    class="rounded-2xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 hover:bg-slate-800"
                    data-modal-close
                >
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const landingFilter = document.getElementById('landing-filter');
            const statusButtons = document.querySelectorAll('[data-status-filter]');
            const searchInput = document.getElementById('order-search');
            const rows = document.querySelectorAll('[data-order-row]');
            const emptyState = document.getElementById('orders-empty-state');
            let activeStatus = 'all';

            const setButtonStyles = () => {
                statusButtons.forEach((btn) => {
                    if (btn.dataset.statusFilter === activeStatus) {
                        btn.classList.add('bg-slate-900', 'text-white', 'border-slate-900');
                        btn.classList.remove('text-slate-500', 'border-slate-200');
                    } else {
                        btn.classList.remove('bg-slate-900', 'text-white', 'border-slate-900');
                        btn.classList.add('text-slate-500', 'border-slate-200');
                    }
                });
            };

            const applyFilters = () => {
                const landingValue = landingFilter ? landingFilter.value : 'all';
                const term = searchInput ? searchInput.value.trim().toLowerCase() : '';
                let visible = 0;

                rows.forEach((row) => {
                    const matchesLanding = landingValue === 'all' || row.dataset.landing === landingValue;
                    const matchesStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
                    const matchesTerm = term === '' || (row.dataset.search || '').includes(term);
                    const show = matchesLanding && matchesStatus && matchesTerm;

                    row.classList.toggle('hidden', !show);
                    if (show) {
                        visible += 1;
                    }
                });

                if (emptyState) {
                    const title = emptyState.querySelector('[data-empty-title]');
                    const message = emptyState.querySelector('[data-empty-message]');
                    if (visible === 0) {
                        emptyState.classList.remove('hidden');
                        if (rows.length === 0) {
                            title.textContent = 'No orders assigned yet.';
                            message.textContent = 'Orders assigned to your landing pages will appear here automatically.';
                        } else {
                            title.textContent = 'No orders match your filters.';
                            message.textContent = 'Try changing the status, landing page, or search query.';
                        }
                    } else {
                        emptyState.classList.add('hidden');
                    }
                }
            };

            statusButtons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    activeStatus = btn.dataset.statusFilter || 'all';
                    setButtonStyles();
                    applyFilters();
                });
            });

            if (landingFilter) {
                landingFilter.addEventListener('change', applyFilters);
            }
            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    // Lightweight debouncing to avoid excessive DOM churn.
                    clearTimeout(searchInput._debounceTimer);
                    searchInput._debounceTimer = setTimeout(applyFilters, 120);
                });
            }

            // Kick things off with default state.
            setButtonStyles();
            applyFilters();
        })();

        (function () {
            const modal = document.getElementById('order-details-modal');
            const modalBody = document.getElementById('order-modal-body');
            const modalTitle = document.getElementById('order-modal-title');
            const closeButtons = document.querySelectorAll('[data-modal-close]');
            const viewButtons = document.querySelectorAll('.view-order-btn');

            if (!modal || !modalBody || !modalTitle) {
                return;
            }

            const openModal = (orderId) => {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');

                modalTitle.textContent = `Order #${orderId}`;
                modalBody.innerHTML = `
                    <div class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        Loading order details for <strong>#${orderId}</strong>...
                    </div>
                    <p class="text-xs text-slate-400">
                        TODO: Fetch full details via AJAX (POST to <code>ajax_get_employee_dashboard.php</code> or a new endpoint)
                        and inject the response into this modal.
                    </p>
                `;
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
            };

            viewButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    const orderId = button.dataset.orderId || '';
                    if (orderId) {
                        openModal(orderId);
                    }
                });
            });

            closeButtons.forEach((button) => button.addEventListener('click', closeModal));
            modal.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>
</body>
</html>
