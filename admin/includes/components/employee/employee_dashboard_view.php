<?php
declare(strict_types=1);

/**
 * Enterprise Admin Employee Dashboard View Partial
 * @var array $employee
 * @var array $landingPages
 * @var array $orders
 * @var callable $escape
 * @var callable $formatCurrency
 * @var callable $formatDate
 * @var callable $statusClass
 * @var int $ordersCount
 * @var int $landingPageCount
 */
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
                        $dateValue = $order['order_date'] ?? null;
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
