<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin() ?? [];
$scope = lander_orders_scope($pdo, $currentAdmin);
$csrfToken = lander_orders_csrf_token();

$filters = lander_orders_parse_filters($_GET ?? [], $scope);
$ordersResult = lander_orders_fetch_orders($pdo, $filters, $scope);
$kpis = lander_orders_fetch_metrics($pdo, $filters, $scope);

$options = [
    'statuses' => lander_orders_status_options(),
    'per_page' => lander_orders_per_page_options(),
    'employees' => !empty($scope['is_admin']) ? lander_orders_collect_employees($pdo) : [],
    'landing_pages' => lander_orders_collect_landing_pages($pdo),
];

$bootstrap = [
    'filters' => $filters,
    'orders' => $ordersResult['orders'],
    'pagination' => [
        'page' => $ordersResult['page'],
        'per_page' => $ordersResult['per_page'],
        'pages' => $ordersResult['pages'],
        'total' => $ordersResult['total'],
        'from' => $ordersResult['from'],
        'to' => $ordersResult['to'],
    ],
    'kpis' => $kpis,
    'scope' => $scope,
    'options' => $options,
    'csrf' => $csrfToken,
];

$bootstrapJson = json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

require_once __DIR__ . '/includes/header.php';
?>
<div
    id="orderHub"
    data-bootstrap="<?php echo htmlspecialchars($bootstrapJson, ENT_QUOTES, 'UTF-8'); ?>"
    data-status-map="<?php echo htmlspecialchars(json_encode($options['statuses'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>"
    data-api="orders_api.php"
>
    <header class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-sm text-slate-500">Fulfilment Workflow</p>
            <h1 class="text-3xl font-semibold text-slate-900">Order Management Control Tower</h1>
            <p class="text-sm text-slate-500">Monitor every landing-page order, empower employees, and take action instantly.</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm text-sm text-slate-500 max-w-sm">
            <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($currentAdmin['name'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></p>
            <p>Role: <span class="text-indigo-600 font-semibold"><?php echo htmlspecialchars($scope['role'] !== '' ? $scope['role'] : 'admin', ENT_QUOTES, 'UTF-8'); ?></span></p>
        </div>
    </header>

    <?php if (!empty($scope['warning'])): ?>
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 flex items-start gap-3">
            <i class="fa-solid fa-circle-info mt-1"></i>
            <div><?php echo htmlspecialchars($scope['warning'], ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    <?php endif; ?>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 mb-6" id="ordersKpiCards">
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Today's New Orders</p>
            <p class="text-3xl font-semibold text-slate-900 mt-2" data-kpi="todays_new"><?php echo number_format($kpis['todays_new']); ?></p>
            <p class="text-xs text-emerald-600 mt-1">Realtime capture volume from every landing.</p>
        </article>
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Pending</p>
            <p class="text-3xl font-semibold text-slate-900 mt-2" data-kpi="total_pending"><?php echo number_format($kpis['total_pending']); ?></p>
            <p class="text-xs text-amber-600 mt-1">Needs confirmation or fulfillment.</p>
        </article>
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Processing Now</p>
            <p class="text-3xl font-semibold text-slate-900 mt-2" data-kpi="processing_now"><?php echo number_format($kpis['processing_now']); ?></p>
            <p class="text-xs text-sky-600 mt-1">Actively handled by ops.</p>
        </article>
        <article class="rounded-2xl border border-slate-100 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Shipped Today</p>
            <p class="text-3xl font-semibold text-slate-900 mt-2" data-kpi="shipped_today"><?php echo number_format($kpis['shipped_today']); ?></p>
            <p class="text-xs text-emerald-600 mt-1">Parcels dispatched to carriers.</p>
        </article>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <form id="ordersFilters" class="space-y-4 border-b border-slate-100 p-4">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <label class="text-sm text-slate-600">
                    <span class="mb-1 block font-medium">Live Search</span>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input
                            type="search"
                            name="search"
                            class="w-full rounded-2xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-800 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                            placeholder="Order ID, customer, phone..."
                        >
                    </div>
                </label>
                <label class="text-sm text-slate-600">
                    <span class="mb-1 block font-medium">Status</span>
                    <select
                        name="status"
                        class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                    >
                        <option value="all">All statuses</option>
                        <?php foreach ($options['statuses'] as $key => $meta): if ($key === 'all') { continue; } ?>
                            <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="text-sm text-slate-600">
                    <span class="mb-1 block font-medium">Start Date</span>
                    <input type="date" name="start_date" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </label>
                <label class="text-sm text-slate-600">
                    <span class="mb-1 block font-medium">End Date</span>
                    <input type="date" name="end_date" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </label>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                <label class="text-sm text-slate-600">
                    <span class="mb-1 block font-medium">Landing Page</span>
                    <select name="landing_page" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <option value="0">All landing pages</option>
                        <?php foreach ($options['landing_pages'] as $landing): ?>
                            <option value="<?php echo (int)$landing['id']; ?>"><?php echo htmlspecialchars($landing['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <?php if (!empty($scope['is_admin'])): ?>
                    <label class="text-sm text-slate-600">
                        <span class="mb-1 block font-medium">Employee</span>
                        <select name="employee" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                            <option value="0">Entire team</option>
                            <?php foreach ($options['employees'] as $employee): ?>
                                <option value="<?php echo (int)$employee['id']; ?>"><?php echo htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                <?php endif; ?>

                <label class="text-sm text-slate-600">
                    <span class="mb-1 block font-medium">Rows per page</span>
                    <select name="per_page" class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                        <?php foreach ($options['per_page'] as $size): ?>
                            <option value="<?php echo (int)$size; ?>"><?php echo (int)$size; ?> rows</option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="inline-flex items-center rounded-2xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                    Apply Filters
                </button>
                <button type="button" id="resetFilters" class="inline-flex items-center rounded-2xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-900 hover:border-slate-300">
                    Reset
                </button>
            </div>
        </form>

        <div class="p-4 sm:p-6 space-y-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-900">
                        <span id="ordersCountLabel"><?php echo number_format($ordersResult['total']); ?></span> orders
                        <span class="text-slate-500 font-normal">• BDT amounts displayed</span>
                    </p>
                    <p class="text-xs text-slate-500" id="ordersRangeLabel">
                        Showing <?php echo number_format($ordersResult['from']); ?>–<?php echo number_format($ordersResult['to']); ?>
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="bulk-action inline-flex items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-500 disabled:opacity-50" data-bulk="status" disabled>
                        <i class="fa-solid fa-arrows-rotate text-slate-400"></i> Change Status
                    </button>
                    <button type="button" class="bulk-action inline-flex items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-rose-600 disabled:opacity-50" data-bulk="delete" disabled>
                        <i class="fa-solid fa-trash text-rose-400"></i> Delete Selected
                    </button>
                    <button type="button" class="bulk-action inline-flex items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-500 disabled:opacity-50" data-bulk="export" disabled>
                        <i class="fa-solid fa-file-export text-slate-400"></i> Export CSV
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-100">
                <table class="min-w-full divide-y divide-slate-200 text-sm" aria-live="polite">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">
                                <input type="checkbox" id="ordersSelectAll" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </th>
                            <th scope="col" class="px-4 py-3 text-left">Order</th>
                            <th scope="col" class="px-4 py-3 text-left">Customer</th>
                            <th scope="col" class="px-4 py-3 text-left">Products</th>
                            <th scope="col" class="px-4 py-3 text-left">Total</th>
                            <th scope="col" class="px-4 py-3 text-left">Assigned To</th>
                            <th scope="col" class="px-4 py-3 text-left">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="ordersTableBody" class="divide-y divide-slate-100 bg-white">
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                                Loading orders...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between text-sm text-slate-600" id="ordersPaginationBar">
                <p>
                    Showing <span class="font-semibold text-slate-900" data-pagination="from"><?php echo number_format($ordersResult['from']); ?></span>
                    –
                    <span class="font-semibold text-slate-900" data-pagination="to"><?php echo number_format($ordersResult['to']); ?></span>
                    of
                    <span class="font-semibold text-slate-900" data-pagination="total"><?php echo number_format($ordersResult['total']); ?></span>
                    orders.
                </p>
                <div class="flex items-center gap-2">
                    <button type="button" class="pagination-btn rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold hover:border-slate-300 disabled:opacity-40" data-page-action="prev">Prev</button>
                    <span class="text-xs text-slate-500">
                        Page <span data-pagination="page"><?php echo (int)$ordersResult['page']; ?></span> /
                        <span data-pagination="pages"><?php echo (int)$ordersResult['pages']; ?></span>
                    </span>
                    <button type="button" class="pagination-btn rounded-full border border-slate-200 px-3 py-1 text-xs font-semibold hover:border-slate-300 disabled:opacity-40" data-page-action="next">Next</button>
                </div>
            </div>
        </div>
    </section>
</div>
<div id="ordersToastHost" class="fixed right-6 top-20 z-50 flex flex-col gap-3"></div>

<div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden bg-slate-900/40 p-4" role="dialog" aria-modal="true">
    <div class="mx-auto flex h-full max-w-md items-center justify-center">
        <div class="w-full rounded-2xl bg-white p-6 shadow-xl">
            <h2 class="text-lg font-semibold text-slate-900 mb-2">Confirm Deletion</h2>
            <p class="text-sm text-slate-600" data-confirm-message>Are you sure you want to delete the selected orders?</p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" class="rounded-full border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:text-slate-900" data-confirm="cancel">Cancel</button>
                <button type="button" class="rounded-full bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700" data-confirm="accept">Delete</button>
            </div>
        </div>
    </div>
</div>

<div id="orderDrawer" class="pointer-events-none fixed inset-0 z-40 hidden" role="dialog" aria-modal="true">
    <aside class="ml-auto flex h-full w-full max-w-xl flex-col bg-white shadow-2xl transition-transform duration-300 translate-x-full" data-drawer="panel">
        <header class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <div>
                <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Order Spotlight</p>
                <h2 class="text-lg font-semibold text-slate-900" data-drawer="title">—</h2>
            </div>
            <button type="button" class="rounded-full border border-slate-200 p-2 text-slate-500 hover:text-slate-900" data-drawer="close">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark"></i>
            </button>
        </header>
        <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6" data-drawer="body">
            <div class="space-y-2">
                <div class="h-6 w-2/3 animate-pulse rounded-2xl bg-slate-100"></div>
                <div class="h-4 w-full animate-pulse rounded-2xl bg-slate-100"></div>
                <div class="h-4 w-3/4 animate-pulse rounded-2xl bg-slate-100"></div>
            </div>
        </div>
        <footer class="border-t border-slate-100 px-6 py-4 text-xs text-slate-400">
            Collaborate on notes & fulfilment tasks without leaving the queue.
        </footer>
    </aside>
</div>

<template id="orderRowTemplate">
    <tr>
        <td class="px-4 py-3 align-top">
            <input type="checkbox" class="order-select rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
        </td>
        <td class="px-4 py-3 align-top">
            <p class="font-semibold text-slate-900" data-field="order_number"></p>
            <p class="text-xs text-slate-500" data-field="order_date"></p>
        </td>
        <td class="px-4 py-3 align-top">
            <p class="font-medium text-slate-900" data-field="customer_name"></p>
            <p class="text-xs text-slate-500" data-field="customer_phone"></p>
        </td>
        <td class="px-4 py-3 align-top">
            <p class="text-sm text-slate-700 leading-snug" data-field="product_summary"></p>
        </td>
        <td class="px-4 py-3 align-top font-semibold text-slate-900" data-field="total_amount"></td>
        <td class="px-4 py-3 align-top">
            <p class="text-sm text-slate-700" data-field="assigned_employees"></p>
            <p class="text-xs text-slate-400" data-field="landing_title"></p>
        </td>
        <td class="px-4 py-3 align-top">
            <button type="button" class="status-pill inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold" data-status></button>
        </td>
        <td class="px-4 py-3 align-top text-right">
            <div class="flex justify-end gap-2">
                <button type="button" class="inline-flex items-center rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600" data-action="view">
                    <i class="fa-solid fa-eye mr-1.5"></i> View
                </button>
                <button type="button" class="inline-flex items-center rounded-full border border-rose-100 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700" data-action="delete">
                    <i class="fa-solid fa-trash mr-1.5"></i> Delete
                </button>
            </div>
        </td>
    </tr>
</template>

<template id="toastTemplate">
    <div class="rounded-2xl border px-4 py-3 text-sm shadow">
        <span data-toast-message></span>
    </div>
</template>

<template id="noteTemplate">
    <article class="rounded-2xl border border-slate-100 bg-slate-50 px-3 py-2">
        <p class="text-xs text-slate-500 mb-1" data-note-meta></p>
        <p class="text-sm text-slate-700" data-note-body></p>
    </article>
</template>

<noscript>
    <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        JavaScript is required for the Order Management Hub. Please enable it to interact with orders.
    </div>
</noscript>
<script>
// Order Management Hub client-side controller
document.addEventListener('DOMContentLoaded', () => {
    const hub = document.getElementById('orderHub');
    if (!hub) {
        return;
    }

    const bootstrap = JSON.parse(hub.dataset.bootstrap || '{}');
    const statusMap = JSON.parse(hub.dataset.statusMap || '{}');
    const apiEndpoint = hub.dataset.api || 'orders_api.php';

    const state = {
        filters: bootstrap.filters || {},
        orders: bootstrap.orders || [],
        pagination: bootstrap.pagination || { page: 1, pages: 1, total: 0, from: 0, to: 0 },
        kpis: bootstrap.kpis || {},
        options: bootstrap.options || {},
        scope: bootstrap.scope || {},
        csrf: bootstrap.csrf || '',
        statusMap,
        selected: new Set(),
    };

    const elements = {
        filtersForm: document.getElementById('ordersFilters'),
        resetFilters: document.getElementById('resetFilters'),
        searchInput: document.querySelector('#ordersFilters input[name="search"]'),
        statusSelect: document.querySelector('#ordersFilters select[name="status"]'),
        startInput: document.querySelector('#ordersFilters input[name="start_date"]'),
        endInput: document.querySelector('#ordersFilters input[name="end_date"]'),
        landingSelect: document.querySelector('#ordersFilters select[name="landing_page"]'),
        employeeSelect: document.querySelector('#ordersFilters select[name="employee"]'),
        perPageSelect: document.querySelector('#ordersFilters select[name="per_page"]'),
        applyFiltersButton: document.querySelector('#ordersFilters button[type="submit"]'),
        tableBody: document.getElementById('ordersTableBody'),
        kpiNodes: document.querySelectorAll('[data-kpi]'),
        ordersCountLabel: document.getElementById('ordersCountLabel'),
        ordersRangeLabel: document.getElementById('ordersRangeLabel'),
        paginationBar: document.getElementById('ordersPaginationBar'),
        paginationButtons: document.querySelectorAll('.pagination-btn'),
        selectAll: document.getElementById('ordersSelectAll'),
        bulkButtons: document.querySelectorAll('.bulk-action'),
        toastHost: document.getElementById('ordersToastHost'),
        drawer: document.getElementById('orderDrawer'),
        drawerPanel: document.querySelector('[data-drawer="panel"]'),
        drawerTitle: document.querySelector('[data-drawer="title"]'),
        drawerBody: document.querySelector('[data-drawer="body"]'),
        drawerClose: document.querySelector('[data-drawer="close"]'),
        rowTemplate: document.getElementById('orderRowTemplate'),
        toastTemplate: document.getElementById('toastTemplate'),
        noteTemplate: document.getElementById('noteTemplate'),
        confirmModal: document.getElementById('deleteConfirmModal'),
        confirmMessage: document.querySelector('[data-confirm-message]'),
        confirmAccept: document.querySelector('[data-confirm="accept"]'),
        confirmCancel: document.querySelector('[data-confirm="cancel"]'),
    };

    const spinnerIcon = '<svg class="h-4 w-4 animate-spin text-current" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';
    const loadingRowHtml = '<tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">Loading orders...</td></tr>';

    const setButtonLoading = (button, isLoading, label = 'Working...') => {
        if (!button) {
            return;
        }
        if (isLoading) {
            if (button.dataset.loading === 'true') {
                return;
            }
            button.dataset.loading = 'true';
            button.dataset.originalHtml = button.innerHTML;
            if ('disabled' in button) {
                button.dataset.wasDisabled = button.disabled ? 'true' : 'false';
                button.disabled = true;
            }
            button.innerHTML = `<span class="inline-flex items-center justify-center gap-2">${spinnerIcon}<span>${label}</span></span>`;
        } else if (button.dataset.loading === 'true') {
            button.innerHTML = button.dataset.originalHtml || '';
            if ('disabled' in button) {
                button.disabled = button.dataset.wasDisabled === 'true';
            }
            delete button.dataset.originalHtml;
            delete button.dataset.loading;
            delete button.dataset.wasDisabled;
        }
    };

    const setOrdersLoading = (isLoading) => {
        if (!isLoading || !elements.tableBody) {
            return;
        }
        elements.tableBody.innerHTML = loadingRowHtml;
    };

    const getStatusMeta = (statusKey) => {
        const normalized = (statusKey || '').toLowerCase();
        return statusMap[normalized] || statusMap['pending'] || { label: normalized, badge: 'bg-slate-100 text-slate-600 border border-slate-200' };
    };

    const syncFilterInputs = () => {
        const { filters } = state;
        if (elements.searchInput) elements.searchInput.value = filters.search || '';
        if (elements.statusSelect) elements.statusSelect.value = filters.status || 'all';
        if (elements.startInput) elements.startInput.value = filters.start_date || '';
        if (elements.endInput) elements.endInput.value = filters.end_date || '';
        if (elements.landingSelect) elements.landingSelect.value = String(filters.landing_page || 0);
        if (elements.employeeSelect) elements.employeeSelect.value = String(filters.employee || 0);
        if (elements.perPageSelect) elements.perPageSelect.value = String(filters.per_page || state.options?.per_page?.[0] || 20);
    };

    const renderOrders = () => {
        if (!elements.tableBody || !elements.rowTemplate) return;
        elements.tableBody.innerHTML = '';
        if (!state.orders.length) {
            elements.tableBody.innerHTML = '<tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No orders match your filters.</td></tr>';
            return;
        }
        state.orders.forEach((order) => {
            const clone = elements.rowTemplate.content.cloneNode(true);
            const row = clone.querySelector('tr');
            const checkbox = clone.querySelector('.order-select');
            const statusButton = clone.querySelector('[data-status]');
            const viewButton = clone.querySelector('[data-action="view"]');
            const deleteButton = clone.querySelector('[data-action="delete"]');

            row.dataset.orderId = order.id;
            row.dataset.orderLabel = order.order_number || `Order #${order.id}`;
            checkbox.value = order.id;
            checkbox.checked = state.selected.has(String(order.id));

            clone.querySelector('[data-field="order_number"]').textContent = order.order_number || `Order #${order.id}`;
            clone.querySelector('[data-field="order_date"]').textContent = order.order_date ? new Date(order.order_date).toLocaleString() : '—';
            clone.querySelector('[data-field="customer_name"]').textContent = order.customer_name || 'Unknown';
            clone.querySelector('[data-field="customer_phone"]').textContent = order.customer_phone || '—';
            clone.querySelector('[data-field="product_summary"]').textContent = order.product_summary || 'No items recorded';
            clone.querySelector('[data-field="total_amount"]').textContent = order.total_amount || '৳ 0.00';
            clone.querySelector('[data-field="assigned_employees"]').textContent = (order.assigned_employees || '').trim() || 'Unassigned';
            clone.querySelector('[data-field="landing_title"]').textContent = order.landing_title || 'Landing Page';

            const statusMeta = getStatusMeta(order.status);
            statusButton.textContent = statusMeta.label || order.status;
            statusButton.className = `status-pill inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ${statusMeta.badge || ''}`;
            statusButton.dataset.orderId = order.id;

            if (viewButton) {
                viewButton.dataset.orderId = order.id;
            }
            if (deleteButton) {
                deleteButton.dataset.orderId = order.id;
            }

            elements.tableBody.appendChild(clone);
        });
    };

    const updateKpis = () => {
        elements.kpiNodes.forEach((node) => {
            const key = node.dataset.kpi;
            if (key && key in state.kpis) {
                node.textContent = Number(state.kpis[key]).toLocaleString();
            }
        });
    };

    const updatePagination = () => {
        const { pagination } = state;
        const setText = (selector, value) => {
            const target = elements.paginationBar?.querySelector(selector);
            if (target) {
                target.textContent = Number(value || 0).toLocaleString();
            }
        };
        setText('[data-pagination="from"]', pagination.from);
        setText('[data-pagination="to"]', pagination.to);
        setText('[data-pagination="total"]', pagination.total);
        setText('[data-pagination="page"]', pagination.page);
        setText('[data-pagination="pages"]', pagination.pages);
        elements.paginationButtons.forEach((button) => {
            if (button.dataset.pageAction === 'prev') {
                button.disabled = pagination.page <= 1;
            } else {
                button.disabled = pagination.page >= pagination.pages;
            }
        });
        if (elements.ordersCountLabel) elements.ordersCountLabel.textContent = Number(pagination.total || 0).toLocaleString();
        if (elements.ordersRangeLabel) elements.ordersRangeLabel.textContent = `Showing ${Number(pagination.from || 0).toLocaleString()}–${Number(pagination.to || 0).toLocaleString()}`;
    };

    const updateBulkButtons = () => {
        const hasSelection = state.selected.size > 0;
        elements.bulkButtons.forEach((button) => {
            button.disabled = !hasSelection;
        });
        if (elements.selectAll) {
            const checkboxes = elements.tableBody?.querySelectorAll('.order-select') || [];
            const selectedOnPage = Array.from(checkboxes).filter((cb) => cb.checked).length;
            elements.selectAll.checked = checkboxes.length > 0 && selectedOnPage === checkboxes.length;
        }
    };

    const showToast = (message, variant = 'info') => {
        if (!elements.toastHost || !elements.toastTemplate) return;
        const clone = elements.toastTemplate.content.cloneNode(true);
        const toast = clone.querySelector('div');
        toast.querySelector('[data-toast-message]').textContent = message;
        const palette = {
            success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
            error: 'border-rose-200 bg-rose-50 text-rose-800',
            info: 'border-slate-200 bg-white text-slate-700',
        };
        toast.className = `${toast.className} ${palette[variant] || palette.info}`;
        elements.toastHost.appendChild(toast);
        setTimeout(() => {
            toast.classList.add('opacity-0');
            toast.addEventListener('transitionend', () => toast.remove());
        }, 3500);
    };

    const removeOrdersFromState = (orderIds = []) => {
        const normalized = Array.from(new Set(orderIds.map((id) => Number(id)).filter((id) => id > 0)));
        if (!normalized.length) {
            return 0;
        }
        const idSet = new Set(normalized);
        const beforeCount = state.orders.length;
        state.orders = state.orders.filter((order) => !idSet.has(Number(order.id)));
        normalized.forEach((id) => state.selected.delete(String(id)));
        renderOrders();
        updateBulkButtons();
        const removedCount = beforeCount - state.orders.length;
        if (removedCount > 0) {
            state.pagination.total = Math.max(0, Number(state.pagination.total || 0) - removedCount);
            const perPage = Number(state.filters.per_page || state.options?.per_page?.[0] || 20);
            const currentPage = Number(state.pagination.page || 1);
            const pageStart = ((currentPage - 1) * perPage) + 1;
            if (state.orders.length > 0) {
                state.pagination.from = Math.min(pageStart, state.pagination.total || pageStart);
                state.pagination.to = state.pagination.from + state.orders.length - 1;
            } else if (state.pagination.total === 0) {
                state.pagination.from = 0;
                state.pagination.to = 0;
            } else {
                state.pagination.from = Math.min(pageStart, state.pagination.total);
                state.pagination.to = state.pagination.from;
            }
            updatePagination();
        }
        return removedCount;
    };

    const confirmState = { onConfirm: null };

    const openConfirmModal = ({ message, confirmLabel = 'Delete', onConfirm }) => {
        if (!elements.confirmModal) {
            if (typeof onConfirm === 'function') {
                onConfirm();
            }
            return;
        }
        if (elements.confirmMessage) {
            elements.confirmMessage.textContent = message;
        }
        if (elements.confirmAccept) {
            elements.confirmAccept.textContent = confirmLabel;
        }
        elements.confirmModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        confirmState.onConfirm = typeof onConfirm === 'function' ? onConfirm : null;
        elements.confirmAccept?.focus();
    };

    const closeConfirmModal = () => {
        if (!elements.confirmModal) {
            return;
        }
        elements.confirmModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        confirmState.onConfirm = null;
    };

    let drawerOutsideHandler = null;

    const attachDrawerOutsideHandler = () => {
        if (drawerOutsideHandler || !elements.drawerPanel) return;
        drawerOutsideHandler = (event) => {
            if (!elements.drawerPanel.contains(event.target)) {
                toggleDrawer(false);
            }
        };
        document.addEventListener('mousedown', drawerOutsideHandler);
    };

    const detachDrawerOutsideHandler = () => {
        if (!drawerOutsideHandler) return;
        document.removeEventListener('mousedown', drawerOutsideHandler);
        drawerOutsideHandler = null;
    };

    const toggleDrawer = (visible) => {
        if (!elements.drawer || !elements.drawerPanel) return;
        if (visible) {
            elements.drawer.classList.remove('hidden');
            elements.drawer.classList.add('pointer-events-auto');
            requestAnimationFrame(() => {
                elements.drawerPanel.classList.remove('translate-x-full');
            });
            attachDrawerOutsideHandler();
        } else {
            elements.drawerPanel.classList.add('translate-x-full');
            setTimeout(() => {
                elements.drawer.classList.add('hidden');
                elements.drawer.classList.remove('pointer-events-auto');
            }, 200);
            detachDrawerOutsideHandler();
        }
    };

    const setDrawerLoading = () => {
        if (elements.drawerBody) {
            elements.drawerBody.innerHTML = '<div class="py-10 text-center text-sm text-slate-500">Loading...</div>';
        }
    };

    const fetchJSON = async (payload = {}) => {
        const requestPayload = { ...payload };
        if (!requestPayload.action) {
            throw new Error('Missing action parameter.');
        }
        if (!('csrf_token' in requestPayload)) {
            requestPayload.csrf_token = state.csrf;
        }
        const response = await fetch(apiEndpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(requestPayload),
        });
        let data;
        try {
            data = await response.json();
        } catch (error) {
            throw new Error('Invalid server response.');
        }
        if (!response.ok || !data.success) {
            throw new Error((data && data.message) || 'Request failed.');
        }
        return data;
    };

    const refreshOrders = async ({ trigger = null, silent = false } = {}) => {
        if (!silent) {
            setOrdersLoading(true);
        }
        setButtonLoading(trigger, true, 'Loading...');
        try {
            const data = await fetchJSON({ action: 'list', filters: state.filters });
            state.orders = data.orders || [];
            state.pagination = data.pagination || state.pagination;
            state.kpis = data.kpis || state.kpis;
            state.filters.page = state.pagination.page;
            renderOrders();
            updateKpis();
            updatePagination();
            state.selected.clear();
            updateBulkButtons();
            if (data.scope_warning) {
                showToast(data.scope_warning, 'info');
            }
        } catch (error) {
            showToast(error.message || 'Unable to refresh orders.', 'error');
            if (!silent) {
                renderOrders();
                updatePagination();
                updateBulkButtons();
            }
        } finally {
            setButtonLoading(trigger, false);
        }
    };

    const handleFiltersSubmit = (event) => {
        event.preventDefault();
        state.filters = {
            search: elements.searchInput?.value ?? '',
            status: elements.statusSelect?.value ?? 'all',
            start_date: elements.startInput?.value ?? '',
            end_date: elements.endInput?.value ?? '',
            landing_page: Number(elements.landingSelect?.value || 0),
            employee: Number(elements.employeeSelect?.value || 0),
            per_page: Number(elements.perPageSelect?.value || state.filters.per_page || 20),
            page: 1,
        };
        refreshOrders({ trigger: elements.applyFiltersButton });
    };

    const handleResetFilters = (event) => {
        event?.preventDefault();
        state.filters = {
            search: '',
            status: 'all',
            start_date: '',
            end_date: '',
            landing_page: 0,
            employee: 0,
            per_page: state.options?.per_page?.[0] || 20,
            page: 1,
        };
        syncFilterInputs();
        refreshOrders({ trigger: event?.currentTarget || elements.resetFilters || null });
    };

    const handlePaginationClick = (event) => {
        event.preventDefault();
        const trigger = event.currentTarget;
        const action = event.currentTarget.dataset.pageAction;
        if (action === 'prev' && state.pagination.page > 1) {
            state.filters.page = state.pagination.page - 1;
            refreshOrders({ trigger });
        }
        if (action === 'next' && state.pagination.page < state.pagination.pages) {
            state.filters.page = state.pagination.page + 1;
            refreshOrders({ trigger });
        }
    };

    const handleCheckboxChange = (event) => {
        const checkbox = event.target;
        if (!checkbox.classList.contains('order-select')) return;
        if (checkbox.checked) {
            state.selected.add(checkbox.value);
        } else {
            state.selected.delete(checkbox.value);
        }
        updateBulkButtons();
    };

    const handleSelectAll = () => {
        const checkboxes = elements.tableBody?.querySelectorAll('.order-select') || [];
        if (!checkboxes.length) return;
        const shouldCheck = Boolean(elements.selectAll.checked);
        checkboxes.forEach((cb) => {
            cb.checked = shouldCheck;
            if (shouldCheck) {
                state.selected.add(cb.value);
            } else {
                state.selected.delete(cb.value);
            }
        });
        updateBulkButtons();
    };

    const openStatusMenu = (button, isBulk = false) => {
        const menu = document.createElement('div');
        menu.className = 'fixed z-50 w-48 rounded-2xl border border-slate-100 bg-white py-2 shadow-lg text-sm text-slate-700';
        const rect = button.getBoundingClientRect();
        Object.entries(statusMap).forEach(([key, meta]) => {
            if (key === 'all') return;
            const item = document.createElement('button');
            item.type = 'button';
            item.textContent = meta.label || key;
            item.className = 'block w-full px-4 py-2 text-left hover:bg-slate-50';
            item.addEventListener('click', async () => {
                cleanup();
                if (isBulk) {
                    await performBulkStatus(key, button);
                } else {
                    await updateSingleStatus(button.dataset.orderId, key, button);
                }
            });
            menu.appendChild(item);
        });
        menu.style.top = `${rect.bottom + window.scrollY + 8}px`;
        menu.style.left = `${rect.left + window.scrollX}px`;
        const cleanup = () => {
            if (document.body.contains(menu)) document.body.removeChild(menu);
            document.removeEventListener('click', onClickOutside);
        };
        const onClickOutside = (event) => {
            if (!menu.contains(event.target)) {
                cleanup();
            }
        };
        document.body.appendChild(menu);
        setTimeout(() => document.addEventListener('click', onClickOutside), 0);
    };

    const updateSingleStatus = async (orderId, status, triggerButton = null) => {
        if (!orderId) return;
        setButtonLoading(triggerButton, true, 'Updating...');
        try {
            await fetchJSON({ action: 'status', order_id: Number(orderId), status });
            showToast('Status updated.', 'success');
            await refreshOrders();
        } catch (error) {
            showToast(error.message || 'Unable to update status.', 'error');
        } finally {
            setButtonLoading(triggerButton, false);
        }
    };

    const performBulkStatus = async (status, triggerButton = null) => {
        if (!state.selected.size) {
            showToast('Select at least one order.', 'error');
            return;
        }
        const orderIds = Array.from(state.selected).map((id) => Number(id));
        setButtonLoading(triggerButton, true, 'Updating...');
        try {
            await fetchJSON({ action: 'bulk_status', order_ids: orderIds, status });
            showToast('Bulk status update complete.', 'success');
            state.selected.clear();
            await refreshOrders();
        } catch (error) {
            showToast(error.message || 'Unable to process bulk action.', 'error');
        } finally {
            setButtonLoading(triggerButton, false);
        }
    };

    const deleteSingleOrder = async (orderId, triggerButton = null) => {
        if (!orderId) {
            showToast('Select a valid order to delete.', 'error');
            return;
        }
        setButtonLoading(triggerButton, true, 'Deleting...');
        let deletionSucceeded = false;
        try {
            await fetchJSON({ action: 'delete', order_id: Number(orderId) });
            removeOrdersFromState([orderId]);
            const shouldLoadPreviousPage = state.orders.length === 0 && state.pagination.page > 1 && state.pagination.total > 0;
            if (shouldLoadPreviousPage) {
                state.filters.page = state.pagination.page - 1;
                state.pagination.page = state.filters.page;
            }
            showToast('Order deleted.', 'success');
            deletionSucceeded = true;
        } catch (error) {
            showToast(error.message || 'Unable to delete order.', 'error');
        }
        if (deletionSucceeded) {
            try {
                await refreshOrders({ silent: true });
            } catch (refreshError) {}
        }
        setButtonLoading(triggerButton, false);
    };

    const deleteSelectedOrders = async (triggerButton = null) => {
        if (!state.selected.size) {
            showToast('Select at least one order.', 'error');
            return;
        }
        const orderIds = Array.from(state.selected).map((id) => Number(id));
        setButtonLoading(triggerButton, true, 'Deleting...');
        let deletionSucceeded = false;
        try {
            await fetchJSON({ action: 'bulk_delete', order_ids: orderIds });
            removeOrdersFromState(orderIds);
            const shouldLoadPreviousPage = state.orders.length === 0 && state.pagination.page > 1 && state.pagination.total > 0;
            if (shouldLoadPreviousPage) {
                state.filters.page = state.pagination.page - 1;
                state.pagination.page = state.filters.page;
            }
            showToast('Selected orders deleted.', 'success');
            deletionSucceeded = true;
        } catch (error) {
            showToast(error.message || 'Unable to delete selected orders.', 'error');
        }
        if (deletionSucceeded) {
            try {
                await refreshOrders({ silent: true });
            } catch (refreshError) {}
        }
        setButtonLoading(triggerButton, false);
    };

    const openDrawerWithOrder = async (orderId, triggerButton = null) => {
        toggleDrawer(true);
        setDrawerLoading();
        setButtonLoading(triggerButton, true, 'Loading...');
        try {
            const data = await fetchJSON({ action: 'details', order_id: Number(orderId) });
            renderDrawerContent(data);
        } catch (error) {
            elements.drawerBody.innerHTML = `<div class="py-10 text-center text-sm text-rose-600">${error.message || 'Unable to load order details.'}</div>`;
        } finally {
            setButtonLoading(triggerButton, false);
        }
    };

    const renderDrawerContent = (data) => {
        if (!elements.drawerBody || !elements.drawerTitle) return;
        const { order, items, notes } = data;
        elements.drawerTitle.textContent = order.order_number || `Order #${order.id}`;
        const itemsHtml = (items || []).map((item) => `
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-3 py-2">
                <div>
                    <p class="text-sm font-medium text-slate-900">${item.product_name || 'Product'}</p>
                    <p class="text-xs text-slate-500">Qty: ${item.quantity || 1}</p>
                </div>
                <p class="text-sm font-semibold text-slate-900">${item.line_total || '৳ 0.00'}</p>
            </div>
        `).join('') || '<p class="text-sm text-slate-500">No items recorded.</p>';
        const notesHtml = (notes || []).map((note) => `
            <article class="rounded-2xl border border-slate-100 bg-slate-50 px-3 py-2">
                <p class="text-xs text-slate-500 mb-1">${note.author || 'Admin'} • ${note.created_at || ''}</p>
                <p class="text-sm text-slate-700">${note.message || ''}</p>
            </article>
        `).join('') || '<p class="text-sm text-slate-500">No notes yet.</p>';
        elements.drawerBody.innerHTML = `
            <div class="space-y-2">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-400">Customer</p>
                <h3 class="text-2xl font-semibold text-slate-900">${order.customer_name || ''}</h3>
                <p class="text-sm text-slate-500">${order.customer_phone || ''}</p>
                <p class="text-sm text-slate-500">${order.customer_email || ''}</p>
            </div>
            <section class="rounded-2xl border border-slate-100 bg-slate-50 p-4 space-y-2">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-400">Shipping Address</p>
                    <p class="text-sm text-slate-700 whitespace-pre-line">${order.shipping_address || '—'}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-400">Total Amount</p>
                    <p class="text-lg font-semibold text-slate-900">${order.total_amount || ''}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-400">Status</p>
                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold">${getStatusMeta(order.status).label}</span>
                </div>
            </section>
            <section>
                <div class="flex items-center justify-between mb-3">
                    <h4 class="text-sm font-semibold text-slate-900">Products</h4>
                    <span class="text-sm font-semibold text-slate-900">${order.total_amount || ''}</span>
                </div>
                <div class="space-y-2">${itemsHtml}</div>
            </section>
            <section class="space-y-3">
                <h4 class="text-sm font-semibold text-slate-900">Notes</h4>
                <div id="drawerNotes">${notesHtml}</div>
                <form id="drawerNoteForm" class="space-y-2">
                    <input type="hidden" name="order_id" value="${order.id}">
                    <textarea name="message" rows="3" class="w-full rounded-2xl border border-slate-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="Add a quick note"></textarea>
                    <button type="submit" class="inline-flex items-center rounded-full bg-indigo-600 px-4 py-2 text-xs font-semibold text-white"><i class="fa-solid fa-plus mr-1.5"></i> Save Note</button>
                </form>
            </section>
        `;
        document.getElementById('drawerNoteForm')?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const form = event.currentTarget;
            const message = form.message.value.trim();
            if (!message) {
                showToast('Note cannot be empty.', 'error');
                return;
            }
            const submitButton = form.querySelector('button[type="submit"]');
            setButtonLoading(submitButton, true, 'Saving...');
            try {
                const data = await fetchJSON({ action: 'add_note', order_id: Number(order.id), message });
                const notesContainer = document.getElementById('drawerNotes');
                if (notesContainer && elements.noteTemplate) {
                    const clone = elements.noteTemplate.content.cloneNode(true);
                    clone.querySelector('[data-note-meta]').textContent = `${data.note.author || 'You'} • ${data.note.created_at || ''}`;
                    clone.querySelector('[data-note-body]').textContent = data.note.message || '';
                    notesContainer.prepend(clone);
                }
                form.reset();
                showToast('Note added.', 'success');
            } catch (error) {
                showToast(error.message || 'Unable to add note.', 'error');
            } finally {
                setButtonLoading(submitButton, false);
            }
        });
    };

    elements.confirmCancel?.addEventListener('click', closeConfirmModal);
    elements.confirmModal?.addEventListener('click', (event) => {
        if (event.target === elements.confirmModal) {
            closeConfirmModal();
        }
    });
    elements.confirmAccept?.addEventListener('click', () => {
        const handler = confirmState.onConfirm;
        closeConfirmModal();
        if (typeof handler === 'function') {
            handler();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && elements.confirmModal && !elements.confirmModal.classList.contains('hidden')) {
            closeConfirmModal();
        }
    });

    elements.filtersForm?.addEventListener('submit', handleFiltersSubmit);
    elements.resetFilters?.addEventListener('click', handleResetFilters);
    elements.tableBody?.addEventListener('change', handleCheckboxChange);
    elements.selectAll?.addEventListener('change', handleSelectAll);
    elements.tableBody?.addEventListener('click', (event) => {
        const statusButton = event.target.closest('[data-status]');
        if (statusButton) {
            openStatusMenu(statusButton, false);
            return;
        }
        const deleteButton = event.target.closest('[data-action="delete"]');
        if (deleteButton) {
            const row = deleteButton.closest('tr');
            const orderId = row?.dataset.orderId;
            const orderLabel = row?.dataset.orderLabel || 'this order';
            openConfirmModal({
                message: `Delete ${orderLabel}? This action cannot be undone.`,
                confirmLabel: 'Delete Order',
                onConfirm: () => deleteSingleOrder(orderId, deleteButton),
            });
            return;
        }
        const viewButton = event.target.closest('[data-action="view"]');
        if (viewButton) {
            openDrawerWithOrder(viewButton.dataset.orderId, viewButton);
        }
    });
    elements.bulkButtons.forEach((button) => {
        if (button.dataset.bulk === 'status') {
            button.addEventListener('click', () => openStatusMenu(button, true));
        } else if (button.dataset.bulk === 'delete') {
            button.addEventListener('click', () => {
                if (!state.selected.size) {
                    showToast('Select at least one order.', 'error');
                    return;
                }
                openConfirmModal({
                    message: `Delete ${state.selected.size} selected order(s)? This action cannot be undone.`,
                    confirmLabel: 'Delete Selected',
                    onConfirm: () => deleteSelectedOrders(button),
                });
            });
        } else {
            button.addEventListener('click', () => showToast('CSV export will be available soon.', 'info'));
        }
    });
    elements.paginationButtons.forEach((button) => button.addEventListener('click', handlePaginationClick));
    elements.drawerClose?.addEventListener('click', () => toggleDrawer(false));

    syncFilterInputs();
    renderOrders();
    updateKpis();
    updatePagination();
    updateBulkButtons();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

