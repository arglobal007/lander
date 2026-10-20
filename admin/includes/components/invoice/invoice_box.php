<?php
declare(strict_types=1);

/**
 * Enterprise Digital Invoice Printable Box Partial
 * @var array $order
 * @var array $items
 * @var string $siteName
 * @var string $sitePhone
 * @var string $siteAddress
 * @var float $subtotal
 * @var float $deliveryFee
 */
?>
<!-- Printable Invoice Box -->
<div id="invoiceBox" class="invoice-container w-full max-w-3xl bg-white rounded-3xl p-8 shadow-md border border-slate-200 text-slate-800 transition-all">
    <!-- Header -->
    <div class="flex justify-between items-start border-b border-slate-100 pb-6 mb-6">
        <div>
            <h1 class="text-2xl font-black text-rose-600 tracking-tight"><?= htmlspecialchars($siteName) ?></h1>
            <p class="text-xs text-slate-500 mt-1">হটলাইন: <?= htmlspecialchars($sitePhone) ?></p>
            <p class="text-xs text-slate-500"><?= htmlspecialchars($siteAddress) ?></p>
        </div>
        <div class="text-right">
            <span class="inline-block px-3 py-1 bg-rose-50 text-rose-600 text-xs font-bold rounded-lg border border-rose-100 mb-2">ক্যাশ অন ডেলিভারি (COD)</span>
            <h2 class="text-lg font-bold text-slate-900">ইনভয়েস: #<?= htmlspecialchars((string)($order['order_number'] ?? '')) ?></h2>
            <p class="text-xs text-slate-500 mt-0.5">তারিখ: <?= htmlspecialchars((string)($order['order_date'] ?? date('d M, Y'))) ?></p>
            <?php if (!empty($order['consignment_id'])): ?>
                <div class="mt-2 text-right">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-800 text-xs font-black rounded-lg border border-emerald-200">
                        <i class="fa-solid fa-truck-fast text-emerald-600"></i>
                        <?= htmlspecialchars(strtoupper((string)($order['courier_provider'] ?? 'Steadfast'))) ?> CID: <?= htmlspecialchars((string)$order['consignment_id']) ?>
                    </span>
                    <?php if (!empty($order['courier_tracking_code']) && ($order['courier_tracking_code'] ?? '') !== ($order['consignment_id'] ?? '')): ?>
                        <div class="text-[10px] font-mono text-slate-500 font-bold mt-0.5">
                            ট্র্যাকিং: <?= htmlspecialchars((string)$order['courier_tracking_code']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Customer Details -->
    <div class="bg-slate-50 rounded-2xl p-4 mb-6 border border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">গ্রাহকের তথ্য</p>
            <p class="font-bold text-slate-900 text-sm"><?= htmlspecialchars((string)($order['customer_name'] ?? '')) ?></p>
            <p class="text-xs text-slate-600 font-mono mt-0.5"><i class="fa-solid fa-phone mr-1 text-slate-400"></i><?= htmlspecialchars((string)($order['customer_phone'] ?? '')) ?></p>
        </div>
        <div>
            <p class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">ডেলিভারি ঠিকানা</p>
            <p class="text-xs text-slate-700 leading-relaxed"><i class="fa-solid fa-location-dot mr-1 text-rose-500"></i><?= htmlspecialchars((string)($order['shipping_address'] ?: 'ঠিকানা প্রদান করা হয়নি')) ?></p>
        </div>
    </div>

    <!-- Items Table -->
    <div class="overflow-x-auto mb-6">
        <table class="w-full text-left text-xs">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-bold uppercase text-[10px] tracking-wider">
                    <th class="py-2.5 px-3">বিবরণ / আইটেম</th>
                    <th class="py-2.5 px-3 text-center">পরিমাণ</th>
                    <th class="py-2.5 px-3 text-right">দর</th>
                    <th class="py-2.5 px-3 text-right">মোট</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (!empty($items)): ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td class="py-3 px-3 font-semibold text-slate-800"><?= htmlspecialchars((string)($item['product_name'] ?? '')) ?></td>
                            <td class="py-3 px-3 text-center text-slate-600 font-bold"><?= (int)($item['quantity'] ?? 1) ?></td>
                            <td class="py-3 px-3 text-right text-slate-600"><?= htmlspecialchars((string)($item['unit_price'] ?? '0')) ?></td>
                            <td class="py-3 px-3 text-right font-bold text-slate-900"><?= htmlspecialchars((string)($item['line_total'] ?? '0')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td class="py-3 px-3 font-semibold text-slate-800"><?= htmlspecialchars((string)($order['product_summary'] ?: 'অর্ডার প্যাকেজ')) ?></td>
                        <td class="py-3 px-3 text-center text-slate-600 font-bold">১</td>
                        <td class="py-3 px-3 text-right text-slate-600"><?= htmlspecialchars((string)($order['total_amount'] ?? '0')) ?></td>
                        <td class="py-3 px-3 text-right font-bold text-slate-900"><?= htmlspecialchars((string)($order['total_amount'] ?? '0')) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Totals Calculation -->
    <div class="border-t border-slate-200 pt-4 flex justify-between items-center mb-6">
        <div class="text-xs text-slate-400">
            <p>পার্সেল হাতে পেয়ে মূল্য পরিশোধ করুন।</p>
            <p class="mt-1">কোনো সমস্যা হলে যোগাযোগ: <?= htmlspecialchars($sitePhone) ?></p>
        </div>
        <div class="w-60 space-y-1.5 text-xs text-right">
            <?php if ($deliveryFee > 0): ?>
                <div class="flex justify-between text-slate-500">
                    <span>সাব-টোটাল:</span>
                    <span>৳ <?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="flex justify-between text-slate-500">
                    <span>ডেলিভারি চার্জ:</span>
                    <span>৳ <?= number_format($deliveryFee, 2) ?></span>
                </div>
            <?php endif; ?>
            <div class="flex justify-between text-sm font-black text-rose-600 pt-1.5 border-t border-slate-100">
                <span>সর্বমোট প্রদেয়:</span>
                <span><?= htmlspecialchars((string)($order['total_amount'] ?? '0')) ?></span>
            </div>
        </div>
    </div>

    <!-- Footer Trust Note -->
    <div class="text-center border-t border-dashed border-slate-200 pt-4 text-[11px] text-slate-400">
        <p>আমাদের সাথে কেনাকাটা করার জন্য ধন্যবাদ! ❤️</p>
    </div>
</div>
