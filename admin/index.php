<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!function_exists('baby_katha_format_bdt')) {
    function baby_katha_format_bdt(float $amount): string
    {
        return 'Tk ' . number_format($amount, 2);
    }
}

$pdo = baby_katha_db();

$landingDir = realpath(__DIR__ . '/../landing');
$landingPagesCount = 0;
if ($landingDir && is_dir($landingDir)) {
    $landingFiles = glob($landingDir . '/*.php');
    if (is_array($landingFiles)) {
        $landingPagesCount = count($landingFiles);
    }
}

$stats = [
    'revenue' => (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders")->fetchColumn(),
    'orders' => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) = 'pending'")->fetchColumn(),
    'delivered' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) = 'delivered'")->fetchColumn(),
    'canceled' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) IN ('cancelled', 'canceled')")->fetchColumn(),
    'landing_pages' => $landingPagesCount,
];

$yesterdayRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(order_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetchColumn();
$yesterdayOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(order_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetchColumn();
$pendingToday = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) = 'pending' AND DATE(order_date) = CURDATE()")->fetchColumn();
$pendingYesterday = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) = 'pending' AND DATE(order_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetchColumn();
$deliveredToday = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) = 'delivered' AND DATE(order_date) = CURDATE()")->fetchColumn();
$deliveredYesterday = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) = 'delivered' AND DATE(order_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetchColumn();
$canceledToday = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) IN ('cancelled', 'canceled') AND DATE(order_date) = CURDATE()")->fetchColumn();
$canceledYesterday = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(status) IN ('cancelled', 'canceled') AND DATE(order_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetchColumn();

$todayRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE DATE(order_date) = CURDATE()")->fetchColumn();
$todayOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(order_date) = CURDATE()")->fetchColumn();
$weekRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->fetchColumn();
$weekOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->fetchColumn();
$uniqueCustomers = (int)$pdo->query("SELECT COUNT(DISTINCT customer_phone) FROM orders WHERE customer_phone IS NOT NULL AND customer_phone <> ''")->fetchColumn();
$averageOrderValue = $stats['orders'] > 0 ? $stats['revenue'] / $stats['orders'] : 0;

$recentOrdersStmt = $pdo->query("
    SELECT id, order_number, customer_name, order_date, total_amount, status
    FROM orders
    ORDER BY order_date DESC
    LIMIT 8
");
$recentOrders = $recentOrdersStmt ? $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC) : [];

function baby_katha_growth_percent(float $current, float $previous): array
{
    if ($previous <= 0 && $current <= 0) {
        return [0, 'neutral'];
    }
    if ($previous <= 0) {
        return [100, 'positive'];
    }
    $change = (($current - $previous) / $previous) * 100;
    if ($change > 0) {
        return [round($change, 1), 'positive'];
    }
    if ($change < 0) {
        return [round($change, 1), 'negative'];
    }
    return [0, 'neutral'];
}

$cardMetrics = [
    'revenue' => [
        'label' => 'Revenue',
        'total' => baby_katha_format_bdt($stats['revenue']),
        'today' => $todayRevenue,
        'yesterday' => $yesterdayRevenue,
        'icon' => 'fa-sack-dollar',
        'accent' => 'text-emerald-500',
        'chip' => 'bg-emerald-100 text-emerald-600',
        'bar' => 'bg-emerald-200',
    ],
    'orders' => [
        'label' => 'Orders',
        'total' => number_format($stats['orders']),
        'today' => $todayOrders,
        'yesterday' => $yesterdayOrders,
        'icon' => 'fa-cart-shopping',
        'accent' => 'text-indigo-500',
        'chip' => 'bg-indigo-100 text-indigo-600',
        'bar' => 'bg-indigo-200',
    ],
    'pending' => [
        'label' => 'Pending Orders',
        'total' => number_format($stats['pending']),
        'today' => $pendingToday,
        'yesterday' => $pendingYesterday,
        'icon' => 'fa-hourglass-half',
        'accent' => 'text-amber-500',
        'chip' => 'bg-amber-100 text-amber-600',
        'bar' => 'bg-amber-200',
    ],
    'delivered' => [
        'label' => 'Delivered Orders',
        'total' => number_format($stats['delivered']),
        'today' => $deliveredToday,
        'yesterday' => $deliveredYesterday,
        'icon' => 'fa-truck',
        'accent' => 'text-green-500',
        'chip' => 'bg-green-100 text-green-600',
        'bar' => 'bg-green-200',
    ],
    'canceled' => [
        'label' => 'Canceled Orders',
        'total' => number_format($stats['canceled']),
        'today' => $canceledToday,
        'yesterday' => $canceledYesterday,
        'icon' => 'fa-ban',
        'accent' => 'text-red-500',
        'chip' => 'bg-red-100 text-red-600',
        'bar' => 'bg-red-200',
    ],
    'landing_pages' => [
        'label' => 'Landing Pages',
        'total' => number_format($stats['landing_pages']),
        'today' => $stats['landing_pages'],
        'yesterday' => $stats['landing_pages'],
        'icon' => 'fa-file-lines',
        'accent' => 'text-sky-500',
        'chip' => 'bg-sky-100 text-sky-600',
        'bar' => 'bg-sky-200',
    ],
];

foreach ($cardMetrics as $key => &$metric) {
    [$growthPercent, $trend] = baby_katha_growth_percent((float)$metric['today'], (float)$metric['yesterday']);
    $metric['growth_percent'] = $growthPercent;
    $metric['trend'] = $trend;
    $metric['bar_width'] = min(100, max(0, round(abs($growthPercent))));
}
unset($metric);

$overviewMetrics = [
    [
        'label' => "Today's Revenue",
        'value' => baby_katha_format_bdt($todayRevenue),
        'tooltip' => 'Revenue captured today.',
    ],
    [
        'label' => "Today's Orders",
        'value' => number_format($todayOrders),
        'tooltip' => 'Number of orders placed today.',
    ],
    [
        'label' => 'Last 7 Days Revenue',
        'value' => baby_katha_format_bdt($weekRevenue),
        'tooltip' => 'Revenue generated in the last 7 days.',
    ],
    [
        'label' => 'Last 7 Days Orders',
        'value' => number_format($weekOrders),
        'tooltip' => 'Orders placed during the last 7 days.',
    ],
    [
        'label' => 'Average Order Value',
        'value' => baby_katha_format_bdt($averageOrderValue),
        'tooltip' => 'Overall revenue divided by total orders.',
    ],
    [
        'label' => 'Unique Customers',
        'value' => number_format($uniqueCustomers),
        'tooltip' => 'Distinct customers based on phone numbers.',
    ],
];

$statusClasses = [
    'pending' => 'bg-amber-100 text-amber-800',
    'processing' => 'bg-indigo-100 text-indigo-800',
    'shipped' => 'bg-blue-100 text-blue-800',
    'delivered' => 'bg-green-100 text-green-800',
    'cancelled' => 'bg-red-100 text-red-800',
    'canceled' => 'bg-red-100 text-red-800',
    'hold' => 'bg-purple-100 text-purple-800',
];

require_once __DIR__ . '/includes/header.php';
?>

<h1 class="text-2xl font-semibold text-gray-900 hidden md:block">Dashboard Overview</h1>

<?php if ($authMessage): ?>
    <div class="mt-4 rounded-lg bg-green-50 border border-green-200 text-green-700 px-4 py-3 transition-opacity duration-300" role="alert">
        <?php echo htmlspecialchars($authMessage); ?>
    </div>
<?php endif; ?>

<div class="mt-4 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 xl:gap-6">
    <?php foreach ($cardMetrics as $metric): ?>
        <?php
            $trendIcon = $metric['trend'] === 'positive' ? 'fa-arrow-up' : ($metric['trend'] === 'negative' ? 'fa-arrow-down' : 'fa-minus');
            $trendClass = $metric['trend'] === 'positive' ? 'text-emerald-500' : ($metric['trend'] === 'negative' ? 'text-red-500' : 'text-slate-500');
            $trendPrefix = $metric['trend'] === 'negative' ? '' : '+';
            $growthLabel = ($metric['growth_percent'] == 0) ? '0%' : $trendPrefix . $metric['growth_percent'] . '%';
            $trendCaption = $metric['trend'] === 'positive'
                ? 'Up compared to yesterday'
                : ($metric['trend'] === 'negative' ? 'Down compared to yesterday' : 'No change from yesterday');
        ?>
        <div class="bg-white border border-gray-100 p-4 md:p-5 rounded-2xl shadow-sm hover:shadow-md transition flex flex-col gap-3">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-full <?php echo htmlspecialchars($metric['chip']); ?>">
                        <i class="fas <?php echo htmlspecialchars($metric['icon']); ?> <?php echo htmlspecialchars($metric['accent']); ?>"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 whitespace-nowrap"><?php echo htmlspecialchars($metric['label']); ?></p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900 break-words leading-snug"><?php echo htmlspecialchars($metric['total']); ?></p>
                    </div>
                </div>
                <span class="<?php echo htmlspecialchars($trendClass); ?> inline-flex items-center gap-1 text-xs font-semibold">
                    <i class="fas <?php echo htmlspecialchars($trendIcon); ?>"></i>
                    <?php echo htmlspecialchars($growthLabel); ?>
                </span>
            </div>

            <p class="text-[11px] uppercase tracking-wide text-gray-400"><?php echo htmlspecialchars($trendCaption); ?></p>

            <div>
                <div class="flex justify-between text-xs text-gray-500 mb-1">
                    <span>Performance</span>
                    <span><?php echo htmlspecialchars($growthLabel); ?></span>
                </div>
                <div class="h-2 rounded-full bg-gray-100 overflow-hidden">
                    <div class="h-full rounded-full <?php echo htmlspecialchars($metric['bar']); ?>" style="width: <?php echo (int)$metric['bar_width']; ?>%;"></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<section class="mt-6 md:mt-8 bg-white rounded-xl shadow">
    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">Dashboard Overview</h2>
            <p class="text-xs text-gray-500">Key metrics to keep an eye on today and this week.</p>
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 p-5">
        <?php foreach ($overviewMetrics as $metric): ?>
            <div class="rounded-lg border border-gray-100 bg-gray-50 px-4 py-3">
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide"><?php echo htmlspecialchars($metric['label']); ?></p>
                <p class="mt-2 text-xl font-semibold text-gray-900"><?php echo htmlspecialchars($metric['value']); ?></p>
                <p class="mt-1 text-xs text-gray-500"><?php echo htmlspecialchars($metric['tooltip']); ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="mt-6 md:mt-8 bg-white rounded-xl shadow">
    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
        <div>
            <h2 class="text-lg font-semibold text-gray-800">Recent Orders</h2>
            <p class="text-xs text-gray-500">Latest orders placed by your customers.</p>
        </div>
        <a href="orders.php" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">View all</a>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm text-left text-gray-600">
            <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th scope="col" class="px-6 py-3">Order</th>
                    <th scope="col" class="px-6 py-3">Customer</th>
                    <th scope="col" class="px-6 py-3">Placed</th>
                    <th scope="col" class="px-6 py-3">Amount</th>
                    <th scope="col" class="px-6 py-3">Status</th>
                    <th scope="col" class="px-6 py-3 text-right"><span class="sr-only">Action</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-gray-500">No orders found yet. Once customers start ordering, they will appear here.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <?php
                            $statusKey = strtolower((string)($order['status'] ?? ''));
                            $statusClass = $statusClasses[$statusKey] ?? 'bg-gray-100 text-gray-700';
                            $orderCode = $order['order_number'] ?: ('#' . str_pad((string)$order['id'], 5, '0', STR_PAD_LEFT));
                            $orderDate = $order['order_date'] ? date('d M, Y h:i A', strtotime($order['order_date'])) : '—';
                            $amountFormatted = baby_katha_format_bdt((float)$order['total_amount']);
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap"><?php echo htmlspecialchars($orderCode); ?></td>
                            <td class="px-6 py-4"><?php echo htmlspecialchars($order['customer_name'] ?: '—'); ?></td>
                            <td class="px-6 py-4"><?php echo htmlspecialchars($orderDate); ?></td>
                            <td class="px-6 py-4"><?php echo htmlspecialchars($amountFormatted); ?></td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium <?php echo htmlspecialchars($statusClass); ?>">
                                    <?php echo htmlspecialchars(ucwords($statusKey)); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="orders.php" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">Manage</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

