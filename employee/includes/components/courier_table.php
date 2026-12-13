<?php
declare(strict_types=1);

/**
 * Employee Courier Orders Table & Responsive Toolbar Component
 * Strictly < 220 lines (FAANG Modular Rule).
 * @var array $parcels
 * @var array $summary
 * @var string $currentTab
 */
$tab = $currentTab ?? 'all';
?>
<div class="bg-white dark:bg-slate-900 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden mb-6">
    <!-- Toolbar: Status Tabs + Search -->
    <?php require __DIR__ . '/courier_table_toolbar.php'; ?>

    <!-- Desktop Table View (hidden lg:block) -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-gray-50/80 dark:bg-slate-800/80 border-b border-gray-200/80 dark:border-slate-700/80 text-gray-600 dark:text-slate-300 font-semibold uppercase tracking-wider text-[11px]">
                <tr>
                    <th class="px-2 py-3">Order</th>
                    <th class="px-2 py-3">Customer</th>
                    <th class="px-2 py-3">Items & COD</th>
                    <th class="px-2 py-3">Delivery Attempt</th>
                    <th class="px-2 py-3">Rider Contact</th>
                    <th class="px-2 py-3">Internal Note</th>
                    <th class="px-2 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody id="courierTableBody" class="divide-y divide-gray-100 dark:divide-slate-800">
                <?php if (empty($parcels)): ?>
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center text-gray-400 dark:text-slate-500">
                        <i class="fas fa-inbox text-3xl mb-2 block opacity-40"></i>
                        <span data-i18n="no_parcels_found">এই ক্যাটাগরিতে কোনো পার্সেল পাওয়া যায়নি</span>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($parcels as $p): 
                    $oid = (int)$p['id'];
                    $cid = (string)($p['consignment_id'] ?: $p['courier_tracking_code']);
                    $hasCid = ($cid !== '');
                    $attempt = (int)($p['delivery_attempt'] ?? 0);
                    $phone = (string)$p['customer_phone'];
                    $cleanPhone = preg_replace('/\D+/', '', $phone);
                    $waPhone = str_starts_with($cleanPhone, '88') ? $cleanPhone : ('88' . $cleanPhone);
                    $trackUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'mistyrani.store') . '/track.php?q=' . urlencode((string)($p['order_number'] ?: $phone));
                    $riderPhone = trim((string)($p['rider_phone'] ?? ''));
                    $riderName = trim((string)($p['rider_name'] ?? ''));
                    $cleanRiderPhone = preg_replace('/\D+/', '', $riderPhone);
                    $waRiderPhone = str_starts_with($cleanRiderPhone, '88') ? $cleanRiderPhone : ('88' . $cleanRiderPhone);
                ?>
                    <?php require __DIR__ . '/courier_table_row.php'; ?>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Cards View (< 768px Viewport) -->
    <?php require __DIR__ . '/courier_mobile_cards.php'; ?>
</div>
