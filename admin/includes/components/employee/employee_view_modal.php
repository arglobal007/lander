<?php
declare(strict_types=1);

/**
 * Enterprise Admin Employee View Modal Partial
 * Rendered by admin/ajax_get_employee_view.php
 * 
 * @var string $dashboardDomId
 * @var callable $escape
 * @var array $employee
 * @var int $totalOrders
 * @var int $totalLandingPages
 * @var array $kpis
 * @var array $statusLabels
 * @var array $landingPages
 * @var array $orders
 * @var callable $normalizeStatus
 * @var callable $formatCurrency
 * @var callable $formatDate
 */
?>
<div id="<?php echo $dashboardDomId; ?>" class="space-y-6" data-dashboard-root>
    <div class="flex flex-col gap-1 border-b border-gray-100 pb-4">
        <h3 class="text-lg font-semibold text-gray-900"><?php echo $escape($employee['name']); ?></h3>
        <p class="text-sm text-gray-500">
            <?php echo $escape($employee['email']); ?> <span class="mx-1 text-gray-400">•</span>
            <?php echo $totalOrders . ' orders • ' . ($totalLandingPages > 0 ? number_format($totalLandingPages) . ' landing pages' : 'Direct orders'); ?>
        </p>
    </div>
    <?php if ($totalOrders === 0 && $totalLandingPages === 0): ?>
        <div class="rounded-2xl border border-dashed border-gray-300 bg-gray-50 px-6 py-10 text-center text-sm text-gray-500">
            এই কর্মীর অধীনে এখনো কোনো অর্ডার বা ল্যান্ডিং পেজ পাওয়া যায়নি।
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

        <?php require __DIR__ . '/employee_channel_breakdown_card.php'; ?>

        <div class="flex flex-col gap-4 lg:flex-row lg:items-end">
            <label class="flex-1 text-sm text-gray-600">
                <span class="mb-1 block font-medium text-gray-700">Search</span>
                <input type="search" placeholder="Search by order #, customer, or phone" class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" data-dashboard-search>
            </label>
            <label class="text-sm text-gray-600">
                <span class="mb-1 block font-medium text-gray-700">Channel</span>
                <select class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" data-dashboard-channel>
                    <option value="all">All channels (সকল)</option>
                    <option value="web">🌐 Website (ল্যান্ডিং পেজ)</option>
                    <option value="fb">📱 Facebook (ফেসবুক পেজ)</option>
                </select>
            </label>
            <label class="text-sm text-gray-600">
                <span class="mb-1 block font-medium text-gray-700">Status</span>
                <select class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" data-dashboard-status>
                    <option value="all">All statuses</option>
                    <?php foreach ($statusLabels as $value => $label): ?>
                        <option value="<?php echo $escape($value); ?>"><?php echo $escape($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="text-sm text-gray-600">
                <span class="mb-1 block font-medium text-gray-700">Landing Page</span>
                <select class="w-full rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100" data-dashboard-landing>
                    <option value="all">All landing pages</option>
                    <?php foreach ($landingPages as $page): ?>
                        <option value="<?php echo (int)$page['id']; ?>"><?php echo $escape($page['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <?php if ($totalOrders === 0): ?>
            <div class="rounded-2xl border border-dashed border-gray-200 px-6 py-10 text-center text-sm text-gray-500">No orders have been captured for the assigned landing pages yet.</div>
        <?php else: ?>
            <div class="flex items-center justify-between text-xs text-gray-500">
                <span data-dashboard-count-label>Showing <?php echo number_format($totalOrders); ?> orders across <?php echo number_format($totalLandingPages); ?> landing pages</span>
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
                        <th class="px-4 py-3">Channel / Source</th>
                        <th class="px-4 py-3">Created</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100" data-dashboard-body>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        $landingTitle = $order['landing_title'] ?? 'Landing Page';
                        $normalizedStatus = $normalizeStatus($order['status'] ?? '');
                        $channelType = $order['channel_type'] ?? 'web';
                        $channelName = $order['channel_name'] ?? $landingTitle;
                        $searchBlob = strtolower(trim(($order['order_number'] ?? '') . ' ' . ($order['customer_name'] ?? '') . ' ' . ($order['customer_phone'] ?? '') . ' ' . $channelName));
                        ?>
                        <tr data-dashboard-row data-landing="<?php echo (int)($order['landing_page_id'] ?? 0); ?>" data-channel="<?php echo $escape($channelType); ?>" data-status="<?php echo $escape($normalizedStatus); ?>" data-search="<?php echo $escape($searchBlob); ?>" class="text-sm text-gray-700 hover:bg-gray-50">
                            <td class="px-4 py-3 font-semibold text-gray-900"><?php echo $escape($order['order_number'] ?? ('#' . (int)$order['id'])); ?></td>
                            <td class="px-4 py-3"><?php echo $escape($order['customer_name'] ?? ''); ?></td>
                            <td class="px-4 py-3 text-gray-500"><?php echo $escape($order['customer_phone'] ?? ''); ?></td>
                            <td class="px-4 py-3 font-bold text-slate-800"><?php echo $escape($formatCurrency($order['total_amount'] ?? null)); ?></td>
                            <td class="px-4 py-3"><span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold capitalize text-gray-700"><?php echo $escape($statusLabels[$normalizedStatus] ?? ucfirst($normalizedStatus)); ?></span></td>
                            <td class="px-4 py-3">
                                <?php if ($channelType === 'fb'): ?>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fa-brands fa-facebook text-blue-600 text-xs"></i>
                                        <span><?php echo $escape($channelName); ?></span>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-globe text-emerald-600 text-xs"></i>
                                        <span><?php echo $escape($channelName); ?></span>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-gray-500"><?php echo $escape($formatDate($order['order_date'] ?? null)); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div data-dashboard-empty class="hidden rounded-2xl border border-dashed border-gray-200 px-6 py-6 text-center text-sm text-gray-500">No orders match the filters above.</div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php if ($totalOrders > 0): ?>
    <script>
        (() => {
            const root = document.getElementById('<?php echo $dashboardDomId; ?>');
            if (!root) return;
            const searchInput = root.querySelector('[data-dashboard-search]');
            const channelSelect = root.querySelector('[data-dashboard-channel]');
            const statusSelect = root.querySelector('[data-dashboard-status]');
            const landingSelect = root.querySelector('[data-dashboard-landing]');
            const rows = Array.from(root.querySelectorAll('[data-dashboard-row]'));
            const emptyState = root.querySelector('[data-dashboard-empty]');
            const countLabel = root.querySelector('[data-dashboard-count-label]');
            const totalRows = rows.length;

            const applyFilters = () => {
                const term = (searchInput?.value ?? '').trim().toLowerCase();
                const channel = channelSelect?.value ?? 'all';
                const status = statusSelect?.value ?? 'all';
                const landing = landingSelect?.value ?? 'all';
                let visible = 0;
                rows.forEach((row) => {
                    const match = (term === '' || (row.dataset.search || '').includes(term)) &&
                                  (channel === 'all' || row.dataset.channel === channel) &&
                                  (status === 'all' || row.dataset.status === status) &&
                                  (landing === 'all' || row.dataset.landing === landing);
                    row.classList.toggle('hidden', !match);
                    if (match) visible += 1;
                });
                if (emptyState) emptyState.classList.toggle('hidden', visible !== 0);
                if (countLabel) countLabel.textContent = `Showing ${visible} of ${totalRows} orders`;
            };

            searchInput?.addEventListener('input', applyFilters);
            channelSelect?.addEventListener('change', applyFilters);
            statusSelect?.addEventListener('change', applyFilters);
            landingSelect?.addEventListener('change', applyFilters);
            applyFilters();
        })();
    </script>
<?php endif; ?>
