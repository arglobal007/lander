<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_employee();

$employee = baby_katha_current_employee();
$employeeId = (int)($employee['id'] ?? 0);
$employeeName = (string)($employee['name'] ?? 'টিম সদস্য');

if ($employeeId <= 0) {
    lander_redirect('employee/login.php');
}

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['employee_csrf_token'];

$dashboardData = lander_employee_fetch_dashboard_data($employeeId);
$landingPages = $dashboardData['landing_pages'] ?? [];
$orders = $dashboardData['orders'] ?? [];
$kpis = $dashboardData['kpis'] ?? [
    'my_pending_orders' => 0,
    'processed_today' => 0,
    'shipped_today' => 0,
];

// Helper functions (unchanged)
function employee_escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function employee_format_currency($amount): string
{
    $numeric = is_numeric($amount) ? (float)$amount : 0.0;
    return '৳' . number_format($numeric, 2, '.', ',');
}

function employee_format_date(?string $value): string
{
    if (!$value) {
        return '-';
    }
    try {
        $dt = new DateTime($value, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone('Asia/Dhaka'));
        return $dt->format('j M, Y g:i A');
    } catch (Exception $e) {
        return $value;
    }
}


function employee_status_badge_classes(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [
        'pending' => 'bg-amber-100 text-amber-800 border-amber-300',
        'processing' => 'bg-sky-100 text-sky-800 border-sky-300',
        'processed' => 'bg-sky-100 text-sky-800 border-sky-300',
        'confirmed' => 'bg-brand-light text-brand-dark border-brand/30',
        'shipped' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
        'delivered' => 'bg-accent-green/20 text-accent-green border-accent-green/30',
        'cancelled' => 'bg-red-100 text-red-800 border-red-300',
    ];
    return $map;
}

function employee_get_status_badge_class(string $status): string
{
    $map = employee_status_badge_classes();
    $key = strtolower(trim($status));
    return $map[$key] ?? 'bg-slate-100 text-slate-700 border-slate-200';
}

$statusLabels = [
    'all' => 'সব অর্ডার',
    'pending' => 'পেন্ডিং',
    'processing' => 'প্রসেসিং',
    'processed' => 'প্রসেসড',
    'confirmed' => 'কনফার্মড',
    'shipped' => 'পাঠানো হয়েছে',
    'delivered' => 'ডেলিভার্ড',
    'cancelled' => 'বাতিল',
];

$statusBadgeClasses = employee_status_badge_classes();

$pageTitle = 'Employee Dashboard';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo employee_escape($pageTitle); ?> | Lander</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { DEFAULT: '#FF6FA5', light: '#FFC8DD', dark: '#E2568D' },
                        accent: { green: '#35B36B', orange: '#F97316' },
                        base: { bg: '#FFF8FB', text: '#2B2B2B' }
                    },
                    boxShadow: {
                        soft: '0 25px 70px rgba(255, 111, 165, 0.25)'
                    }
                }
            }
        };
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Hind Siliguri', system-ui, sans-serif;
            background-color: #FFF8FB;
            color: #2B2B2B;
        }
        .status-btn-active {
            background-color: #E2568D !important; /* brand-dark */
            color: white !important;
            border-color: transparent !important;
            box-shadow: 0 4px 14px rgba(226, 86, 141, 0.3);
        }
        .view-toggle-btn-active {
            background-color: #FF6FA5 !important; /* brand */
            color: white !important;
        }
        .modal-enter { opacity: 0; transform: scale(0.95); }
        .modal-enter-active { opacity: 1; transform: scale(1); }
        .modal-leave-active { opacity: 0; transform: scale(0.95); }
    </style>
</head>
<body class="bg-base-bg">

<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- ========= Header ========= -->
    <header class="flex flex-col gap-4 rounded-3xl bg-white/80 p-6 shadow-soft sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-brand-dark">স্বাগতম, <?php echo employee_escape($employeeName); ?>!</h1>
            <p class="mt-1 text-base-text/70">আপনার প্রতিটি কাজই আমানত। সততা ও নিষ্ঠার সাথে আপনার কাজ শুরু করুন।</p>
        </div>
        <a href="<?php echo employee_escape(rtrim(BASE_URL, '/') . '/employee/logout.php'); ?>" class="flex-shrink-0 rounded-2xl bg-brand px-5 py-3 text-base font-semibold text-white shadow-soft transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand/40 focus:ring-offset-2 focus:ring-offset-white">
            <i class="fa-solid fa-right-from-bracket mr-2"></i>লগআউট
        </a>
    </header>

    <!-- ========= KPIs Section ========= -->
    <section class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand to-brand-dark p-6 text-white shadow-soft">
            <i class="fa-solid fa-inbox absolute -right-4 -top-4 text-8xl text-white/10"></i>
            <div class="relative z-10">
                <p class="text-sm font-medium uppercase tracking-wider text-white/80">আমার পেন্ডিং অর্ডার</p>
                <div class="mt-2 text-5xl font-bold"><?php echo number_format((float)$kpis['my_pending_orders']); ?></div>
                <p class="mt-2 text-sm opacity-80">ফলো-আপের অপেক্ষায় থাকা মোট অর্ডার।</p>
            </div>
        </div>
        <div class="relative overflow-hidden rounded-3xl border border-accent-orange/10 bg-white p-6 shadow-soft">
            <i class="fa-solid fa-box-archive absolute -right-4 -top-4 text-8xl text-accent-orange/10"></i>
            <div class="relative z-10">
                <p class="text-sm font-medium uppercase tracking-wider text-accent-orange">আজ প্রসেসড</p>
                <div class="mt-2 text-5xl font-bold text-base-text"><?php echo number_format((float)$kpis['processed_today']); ?></div>
                <p class="mt-2 text-sm text-base-text/70">আজ কনফার্ম করা মোট অর্ডারের সংখ্যা।</p>
            </div>
        </div>
        <div class="relative overflow-hidden rounded-3xl border border-accent-green/10 bg-white p-6 shadow-soft">
            <i class="fa-solid fa-truck-fast absolute -right-4 -top-4 text-8xl text-accent-green/10"></i>
            <div class="relative z-10">
                <p class="text-sm font-medium uppercase tracking-wider text-accent-green">আজ শিপড</p>
                <div class="mt-2 text-5xl font-bold text-accent-green"><?php echo number_format((float)$kpis['shipped_today']); ?></div>
                <p class="mt-2 text-sm text-base-text/70">আজ পাঠানো মোট অর্ডারের সংখ্যা।</p>
            </div>
        </div>
    </section>

    <!-- ========= Orders Section ========= -->
    <section class="mt-10">
        <!-- Controls & Filters -->
        <div class="rounded-3xl bg-white p-4 shadow-soft sm:p-6">
            <div class="flex flex-col gap-y-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex-1">
                    <div id="statusButtons" class="flex flex-wrap items-center gap-2">
                         <?php foreach ($statusLabels as $statusKey => $label): ?>
                            <button type="button" class="status-filter rounded-full border border-brand-light bg-white px-4 py-2 text-sm font-semibold text-brand-dark transition-all duration-200 hover:border-brand" data-status="<?php echo employee_escape($statusKey); ?>">
                                <?php echo employee_escape($label); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative w-full sm:w-56">
                        <select id="landingFilter" class="w-full appearance-none rounded-2xl border border-brand-light/60 bg-base-bg/60 px-4 py-3 text-sm text-base-text placeholder:text-base-text/50 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30">
                            <option value="all">সব ল্যান্ডিং পেজ</option>
                            <?php foreach ($landingPages as $page): ?>
                                <option value="<?php echo (int)$page['id']; ?>"><?php echo employee_escape($page['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <i class="fa-solid fa-chevron-down pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-brand-dark/40"></i>
                    </div>
                    <div class="relative w-full sm:w-64">
                        <i class="fa-solid fa-search pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-brand-dark/40"></i>
                        <input id="searchInput" type="text" placeholder="ফোন বা অর্ডার #" class="w-full rounded-2xl border border-brand-light/60 bg-base-bg/60 py-3 pl-10 pr-4 text-sm text-base-text placeholder:text-base-text/50 focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" />
                    </div>
                    <div id="viewToggleGroup" class="inline-flex self-start rounded-full bg-brand-light/40 p-1">
                        <button type="button" class="view-toggle-btn rounded-full px-4 py-1.5 text-sm font-semibold text-brand-dark transition-colors" data-view="card" title="Card View"><i class="fa-solid fa-grip"></i></button>
                        <button type="button" class="view-toggle-btn rounded-full px-4 py-1.5 text-sm font-semibold text-brand-dark transition-colors" data-view="list" title="List View"><i class="fa-solid fa-list"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders List / Cards Wrapper -->
        <div class="mt-6">
            <!-- Card View -->
            <div id="ordersCardWrapper">
                <div id="ordersCardBody" class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($orders as $order): ?>
                         <?php
                            $statusKey = $order['status_key'] ?? 'pending';
                            $badgeClass = employee_get_status_badge_class($statusKey);
                            $statusLabel = $statusLabels[$statusKey] ?? ucfirst($statusKey);
                            $searchIndex = strtolower(($order['order_number'] ?? '') . ' ' . ($order['customer_phone'] ?? '') . ' ' . ($order['customer_name'] ?? ''));
                        ?>
                        <div class="order-card flex flex-col rounded-3xl border border-brand-light/40 bg-white p-5 shadow-soft transition-all duration-300 hover:border-brand/50 hover:shadow-lg" data-order-entry="card" data-order-id="<?php echo (int)$order['order_id']; ?>" data-landing="<?php echo $order['landing_page_id'] ?? 'unassigned'; ?>" data-status="<?php echo employee_escape($statusKey); ?>" data-search="<?php echo employee_escape($searchIndex); ?>">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-lg font-bold text-brand-dark"><?php echo employee_escape($order['order_number']); ?></p>
                                    <p class="text-xs text-base-text/60"><?php echo employee_escape($order['landing_page_title']); ?></p>
                                </div>
                                <span data-status-label-id="<?php echo (int)$order['order_id']; ?>" class="flex-shrink-0 rounded-full border px-3 py-1 text-xs font-semibold <?php echo $badgeClass; ?>"><?php echo employee_escape($statusLabel); ?></span>
                            </div>
                            
                            <div class="my-4 flex-grow space-y-3 border-y border-dashed border-brand-light/50 py-4">
                                <div>
                                    <p class="text-xs font-semibold uppercase text-base-text/60">কাস্টমার</p>
                                    <p class="font-semibold text-base-text"><?php echo employee_escape($order['customer_name']); ?></p>
                                    <p class="text-sm text-base-text/70"><?php echo employee_escape($order['customer_phone']); ?></p>
                                </div>
                                <div>
                                    <p class="text-xs font-semibold uppercase text-base-text/60">স্ট্যাটাস পরিবর্তন</p>
                                    <div class="relative mt-1">
                                        <select class="order-status-select w-full appearance-none rounded-xl border border-brand-light/60 bg-base-bg/60 px-4 py-2.5 text-sm text-base-text focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" data-order-id="<?php echo (int)$order['order_id']; ?>" data-original-value="<?php echo employee_escape($statusKey); ?>">
                                            <?php foreach ($statusLabels as $value => $label): if ($value === 'all') continue; ?>
                                                <option value="<?php echo employee_escape($value); ?>" <?php echo $value === $statusKey ? 'selected' : ''; ?>>
                                                    <?php echo employee_escape($label); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fa-solid fa-chevron-down pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-brand-dark/40"></i>
                                    </div>
                                </div>
                            </div>
                           
                            <div class="flex items-end justify-between">
                                <div>
                                    <p class="text-xs text-base-text/60">সর্বমোট</p>
                                    <p class="text-xl font-bold text-brand-dark"><?php echo employee_format_currency($order['total_amount']); ?></p>
                                </div>
                                <button type="button" class="order-spotlight rounded-xl bg-brand px-4 py-2 text-sm font-semibold text-white shadow-md shadow-brand/30 transition-all hover:bg-brand-dark hover:shadow-lg" data-order-id="<?php echo (int)$order['order_id']; ?>">
                                    বিবরণ
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="ordersCardEmptyState" data-empty-state="card" class="<?php echo empty($orders) ? '' : 'hidden'; ?> rounded-3xl border-2 border-dashed border-brand-light/80 bg-white/70 px-6 py-20 text-center">
                     <i class="fa-solid fa-folder-open text-5xl text-brand-light"></i>
                     <p class="mt-4 text-base-text/60">আপনার ফিল্টারের সাথে মিলে এমন কোনো অর্ডার পাওয়া যায়নি।</p>
                </div>
            </div>

            <!-- List View -->
            <div id="ordersTableWrapper" class="hidden">
                <div class="overflow-x-auto rounded-3xl bg-white shadow-soft">
                    <table class="min-w-full">
                        <thead class="bg-brand-light/20">
                            <tr class="text-left text-xs font-semibold uppercase tracking-wider text-base-text/60">
                                <th class="px-6 py-4">অর্ডার #</th>
                                <th class="px-6 py-4">কাস্টমার</th>
                                <th class="px-6 py-4">ল্যান্ডিং পেজ</th>
                                <th class="px-6 py-4">সর্বমোট</th>
                                <th class="px-6 py-4">স্ট্যাটাস</th>
                                <th class="px-6 py-4">তারিখ</th>
                                <th class="px-6 py-4 text-right">অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody" class="divide-y divide-brand-light/40 text-sm">
                            <?php foreach ($orders as $order): ?>
                                <?php
                                    $statusKey = $order['status_key'] ?? 'pending';
                                    $searchIndex = strtolower(($order['order_number'] ?? '') . ' ' . ($order['customer_phone'] ?? '') . ' ' . ($order['customer_name'] ?? ''));
                                ?>
                                <tr class="transition-colors duration-200 hover:bg-brand-light/20" data-order-entry="table" data-order-id="<?php echo (int)$order['order_id']; ?>" data-landing="<?php echo $order['landing_page_id'] ?? 'unassigned'; ?>" data-status="<?php echo employee_escape($statusKey); ?>" data-search="<?php echo employee_escape($searchIndex); ?>">
                                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-brand-dark"><?php echo employee_escape($order['order_number']); ?></td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-base-text"><?php echo employee_escape($order['customer_name']); ?></div>
                                        <div class="text-xs text-base-text/70"><?php echo employee_escape($order['customer_phone']); ?></div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-base-text/80"><?php echo employee_escape($order['landing_page_title']); ?></td>
                                    <td class="whitespace-nowrap px-6 py-4 font-semibold text-base-text"><?php echo employee_format_currency($order['total_amount']); ?></td>
                                    <td class="whitespace-nowrap px-6 py-4">
                                        <div class="relative">
                                            <select class="order-status-select w-40 appearance-none rounded-xl border border-brand-light/60 bg-base-bg/60 px-3 py-2 text-xs font-semibold text-base-text focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/30" data-order-id="<?php echo (int)$order['order_id']; ?>" data-original-value="<?php echo employee_escape($statusKey); ?>">
                                                <?php foreach ($statusLabels as $value => $label): if ($value === 'all') continue; ?>
                                                    <option value="<?php echo employee_escape($value); ?>" <?php echo $value === $statusKey ? 'selected' : ''; ?>>
                                                        <?php echo employee_escape($label); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-brand-dark/40"></i>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-4 text-base-text/70"><?php echo employee_format_date($order['order_date']); ?></td>
                                    <td class="whitespace-nowrap px-6 py-4 text-right">
                                        <button type="button" class="order-spotlight rounded-xl bg-brand-light px-4 py-2 text-xs font-semibold text-brand-dark transition hover:bg-brand hover:text-white" data-order-id="<?php echo (int)$order['order_id']; ?>">
                                            বিবরণ
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="ordersTableEmptyState" data-empty-state="table" class="<?php echo empty($orders) ? '' : 'hidden'; ?>">
                                <td colspan="7" class="px-6 py-20 text-center">
                                    <i class="fa-solid fa-folder-open text-5xl text-brand-light"></i>
                                    <p class="mt-4 text-base-text/60">আপনার ফিল্টারের সাথে মিলে এমন কোনো অর্ডার পাওয়া যায়নি।</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- ========= Modal ========= -->
<div id="orderModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 px-4 transition-opacity duration-300">
    <div id="modalDialog" class="max-h-[90vh] w-full max-w-2xl transform overflow-hidden rounded-3xl bg-base-bg shadow-soft transition-all duration-300 modal-enter">
        <div class="flex items-center justify-between border-b border-brand-light/60 bg-white px-6 py-4">
            <div class="flex items-center gap-3">
                 <div class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-light text-brand-dark">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <h2 id="modalTitle" class="text-lg font-semibold text-brand-dark">অর্ডারের বিবরণী</h2>
                    <p class="text-sm text-base-text/70">আপনার নির্বাচিত অর্ডারের সম্পূর্ণ তথ্য।</p>
                </div>
            </div>
            <button type="button" id="closeModal" class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-light/60 text-brand-dark transition-colors hover:bg-brand hover:text-white">
                <i class="fa-solid fa-times"></i>
            </button>
        </div>
        <div id="modalContent" class="max-h-[calc(90vh-140px)] overflow-y-auto p-6">
            <!-- Content will be loaded via JS -->
            <div class="py-10 text-center text-sm text-brand-dark">লোড হচ্ছে...</div>
        </div>
    </div>
</div>

<script>
    // Unchanged part of the script
    window.employeeDashboard = {
        csrfToken: <?php echo json_encode($csrfToken, JSON_UNESCAPED_SLASHES); ?>,
        statusLabels: <?php echo json_encode($statusLabels, JSON_UNESCAPED_UNICODE); ?>,
        statusBadges: <?php echo json_encode($statusBadgeClasses, JSON_UNESCAPED_UNICODE); ?>
    };
</script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Element references
        const landingFilter = document.getElementById('landingFilter');
        const searchInput = document.getElementById('searchInput');
        const statusButtons = document.querySelectorAll('.status-filter');
        const viewToggleButtons = document.querySelectorAll('.view-toggle-btn');
        
        const cardWrapper = document.getElementById('ordersCardWrapper');
        const tableWrapper = document.getElementById('ordersTableWrapper');
        const cardEmptyState = document.getElementById('ordersCardEmptyState');
        const tableEmptyState = document.getElementById('ordersTableEmptyState');

        const modal = document.getElementById('orderModal');
        const modalDialog = document.getElementById('modalDialog');
        const modalContent = document.getElementById('modalContent');
        const modalTitle = document.getElementById('modalTitle');
        const closeModalBtn = document.getElementById('closeModal');
        
        // Data from PHP
        const { csrfToken, statusLabels: statusLabelsMap, statusBadges: statusBadgeMap } = window.employeeDashboard;
        const defaultBadgeClass = 'bg-gray-100 text-gray-600 border border-gray-200';
        
        // State
        let activeStatus = 'all';
        let activeView = 'card';
        let lastVisibleOrderCount = <?php echo count($orders); ?>;
        let toastTimeoutId;

        const getOrderEntries = () => document.querySelectorAll('[data-order-entry]');

        const toggleEmptyStates = (visibleCount) => {
            const showEmpty = visibleCount === 0;
            if (activeView === 'card') {
                cardEmptyState?.classList.toggle('hidden', !showEmpty);
                tableEmptyState?.classList.add('hidden');
            } else {
                tableEmptyState?.classList.toggle('hidden', !showEmpty);
                cardEmptyState?.classList.add('hidden');
            }
        };

        const applyFilters = () => {
            const landingValue = landingFilter.value;
            const searchValue = searchInput.value.trim().toLowerCase();
            let visibleCount = 0;

            getOrderEntries().forEach((entry) => {
                const isEntryForActiveView = entry.dataset.orderEntry === activeView;
                if (!isEntryForActiveView && entry.closest('[data-order-entry]')) return;

                const rowLanding = entry.dataset.landing;
                const rowStatus = entry.dataset.status;
                const rowSearch = entry.dataset.search;

                const matchesLanding = landingValue === 'all' || rowLanding === landingValue;
                const matchesStatus = activeStatus === 'all' || rowStatus === activeStatus;
                const matchesSearch = searchValue === '' || rowSearch.includes(searchValue);

                const shouldBeVisible = matchesLanding && matchesStatus && matchesSearch;
                entry.classList.toggle('hidden', !shouldBeVisible);
                if (shouldBeVisible) visibleCount++;
            });
            
            lastVisibleOrderCount = visibleCount;
            toggleEmptyStates(lastVisibleOrderCount);
        };

        const setStatusButtonState = () => {
            statusButtons.forEach((button) => {
                button.classList.toggle('status-btn-active', button.dataset.status === activeStatus);
            });
        };

        const setView = (nextView) => {
            if (!nextView || activeView === nextView) return;
            activeView = nextView;

            cardWrapper?.classList.toggle('hidden', activeView !== 'card');
            tableWrapper?.classList.toggle('hidden', activeView !== 'list');
            
            viewToggleButtons.forEach((button) => {
                button.classList.toggle('view-toggle-btn-active', button.dataset.view === activeView);
            });
            
            try { localStorage.setItem('employeeDashboardOrderView', activeView); } catch (_) {}
            applyFilters();
        };

        const initView = () => {
            let storedViewPref = null;
            try { storedViewPref = localStorage.getItem('employeeDashboardOrderView'); } catch (_) {}
            const initialView = ['list', 'card'].includes(storedViewPref) ? storedViewPref : 'card'; // Card is default
            setView(initialView);
        };

        const showStatusToast = (message, type = 'info') => {
            let toast = document.getElementById('employee-status-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'employee-status-toast';
                Object.assign(toast.style, {
                    position: 'fixed', bottom: '20px', left: '50%', transform: 'translateX(-50%)', 
                    padding: '12px 24px', borderRadius: '999px', fontWeight: '600', fontSize: '14px', color: '#fff',
                    boxShadow: '0 10px 25px rgba(0,0,0,0.15)', zIndex: '9999', opacity: '0',
                    transition: 'opacity 0.3s ease, transform 0.3s ease'
                });
                document.body.appendChild(toast);
            }
            const palette = { success: '#35B36B', error: '#ef4444', info: '#E2568D' };
            toast.textContent = message;
            toast.style.backgroundColor = palette[type] || palette.info;
            toast.style.transform = 'translateX(-50%) translateY(20px)';
            
            requestAnimationFrame(() => {
              toast.style.transform = 'translateX(-50%) translateY(0)';
              toast.style.opacity = '1';
            });

            clearTimeout(toastTimeoutId);
            toastTimeoutId = setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(-50%) translateY(20px)';
            }, 3000);
        };

        const updateStatusLabelUi = (orderId, newStatus) => {
            const labelText = statusLabelsMap[newStatus] || newStatus;
            const badgeClass = statusBadgeMap[newStatus] || defaultBadgeClass;
            document.querySelectorAll(`[data-status-label-id="${orderId}"]`).forEach((label) => {
                label.textContent = labelText;
                label.className = `flex-shrink-0 rounded-full border px-3 py-1 text-xs font-semibold ${badgeClass}`;
            });
            document.querySelectorAll(`[data-order-entry][data-order-id="${orderId}"]`).forEach((entry) => {
                entry.dataset.status = newStatus;
            });
        };

        const syncSelectValues = (orderId, valueToApply) => {
            document.querySelectorAll(`.order-status-select[data-order-id="${orderId}"]`).forEach((selectEl) => {
                selectEl.value = valueToApply;
                selectEl.dataset.originalValue = valueToApply;
            });
        };

        const handleStatusUpdate = (event) => {
            const currentSelect = event.currentTarget;
            const orderId = currentSelect.dataset.orderId;
            const previousValue = currentSelect.dataset.originalValue || currentSelect.value;
            const newValue = currentSelect.value;

            if (!orderId || !newValue) {
                showStatusToast('অবৈধ স্ট্যাটাস নির্বাচন করা হয়েছে।', 'error');
                currentSelect.value = previousValue;
                return;
            }

            currentSelect.disabled = true;
            showStatusToast('স্ট্যাটাস আপডেট হচ্ছে...', 'info');

            fetch('ajax_update_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ order_id: orderId, new_status: newValue, csrf_token: csrfToken })
            })
            .then(res => res.json())
            .then(payload => {
                if (!payload?.success) throw new Error(payload?.message || 'স্ট্যাটাস আপডেট করা যায়নি।');
                updateStatusLabelUi(orderId, newValue);
                syncSelectValues(orderId, newValue);
                showStatusToast('স্ট্যাটাস সফলভাবে আপডেট হয়েছে।', 'success');
                setTimeout(applyFilters, 300); // Small delay to allow user to see the change
            })
            .catch(error => {
                syncSelectValues(orderId, previousValue);
                showStatusToast(error.message, 'error');
            })
            .finally(() => { currentSelect.disabled = false; });
        };
        
        // Modal logic
        const openModal = () => {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modal.classList.add('opacity-100');
                modalDialog.classList.remove('modal-enter');
                modalDialog.classList.add('modal-enter-active');
            }, 10);
        };
        const closeModal = () => {
            modalDialog.classList.add('modal-leave-active');
            modal.classList.remove('opacity-100');
            setTimeout(() => {
                modal.classList.add('hidden');
                modalDialog.classList.remove('modal-leave-active', 'modal-enter-active');
                modalDialog.classList.add('modal-enter');
            }, 300);
        };

        const renderOrderDetails = (payload) => {
            if (!payload?.order) {
                modalContent.innerHTML = '<p class="py-10 text-center text-sm text-red-600">তথ্য পাওয়া যায়নি।</p>';
                return;
            }
            const { order } = payload;
            modalTitle.textContent = `অর্ডার: ${order.order_number}`;

            const itemsHtml = (order.items || []).map(item => `
                <tr class="border-b border-brand-light/40 last:border-b-0">
                    <td class="p-3 font-medium text-base-text">${item.name}</td>
                    <td class="p-3 text-center text-base-text/80">${item.quantity}</td>
                    <td class="p-3 text-right font-semibold text-base-text">৳${parseFloat(item.price).toFixed(2)}</td>
                </tr>
            `).join('') || '<tr><td colspan="3" class="p-4 text-center text-sm text-base-text/60">কোনো পণ্য পাওয়া যায়নি।</td></tr>';

            modalContent.innerHTML = `
                <div class="space-y-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-2xl bg-white p-4">
                            <p class="text-xs font-semibold uppercase text-base-text/60">কাস্টমার</p>
                            <p class="text-lg font-bold text-base-text">${order.customer_name}</p>
                            <p class="text-sm text-base-text/70">${order.customer_phone || '-'}</p>
                        </div>
                        <div class="rounded-2xl bg-white p-4">
                            <p class="text-xs font-semibold uppercase text-base-text/60">স্ট্যাটাস ও তারিখ</p>
                            <p class="text-lg font-bold text-base-text">${order.status_label}</p>
                            <p class="text-sm text-base-text/70">${order.order_date}</p>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white p-4">
                        <p class="text-xs font-semibold uppercase text-base-text/60">ডেলিভারি ঠিকানা</p>
                        <p class="mt-1 whitespace-pre-line text-base-text">${order.shipping_address || '-'}</p>
                    </div>
                    <div>
                        <p class="mb-2 text-sm font-semibold text-base-text">অর্ডার আইটেম</p>
                        <div class="overflow-hidden rounded-2xl border border-brand-light/60 bg-white">
                            <table class="w-full text-sm">
                                <thead class="bg-brand-light/30 text-left text-xs uppercase text-base-text/70">
                                    <tr><th class="p-3 font-semibold">পণ্য</th><th class="p-3 text-center font-semibold">পরিমাণ</th><th class="p-3 text-right font-semibold">মূল্য</th></tr>
                                </thead>
                                <tbody>${itemsHtml}</tbody>
                            </table>
                        </div>
                    </div>
                    <div class="flex items-center justify-between rounded-2xl bg-brand-dark px-5 py-4 text-white">
                        <span class="text-lg font-medium">সর্বমোট</span>
                        <span class="text-3xl font-bold">৳${parseFloat(order.total_amount).toFixed(2)}</span>
                    </div>
                </div>
            `;
        };
        
        const fetchOrderDetails = (orderId) => {
            modalContent.innerHTML = '<div class="py-10 text-center text-sm text-brand-dark">লোড হচ্ছে...</div>';
            openModal();

            fetch('ajax_get_order_details.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ order_id: orderId, csrf_token: csrfToken })
            })
            .then(res => res.json())
            .then(payload => {
                if (!payload.success) throw new Error(payload.message || 'Failed to load details');
                renderOrderDetails(payload);
            })
            .catch(error => {
                console.error(error);
                modalContent.innerHTML = '<p class="py-10 text-center text-sm text-red-600">ডেটা লোড করতে সমস্যা হয়েছে।</p>';
            });
        };

        // Event Listeners
        landingFilter?.addEventListener('change', applyFilters);
        searchInput?.addEventListener('input', applyFilters);
        statusButtons.forEach(button => {
            button.addEventListener('click', () => {
                activeStatus = button.dataset.status;
                setStatusButtonState();
                applyFilters();
            });
        });
        viewToggleButtons.forEach(button => {
            button.addEventListener('click', () => setView(button.dataset.view));
        });
        document.body.addEventListener('change', e => {
            if (e.target.matches('.order-status-select')) handleStatusUpdate(e);
        });
        document.body.addEventListener('click', e => {
            const spotlightBtn = e.target.closest('.order-spotlight');
            if (spotlightBtn) fetchOrderDetails(spotlightBtn.dataset.orderId);
        });
        closeModalBtn?.addEventListener('click', closeModal);
        modal?.addEventListener('click', e => {
            if (e.target === modal) closeModal();
        });

        // Initial setup calls
        setStatusButtonState();
        initView();
        applyFilters();
    });
</script>
</body>
</html>