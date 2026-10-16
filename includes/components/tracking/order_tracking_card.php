<?php
declare(strict_types=1);

/**
 * Order Tracking Result Card Component
 * Strictly under 110 lines (FAANG Modular Rule 3).
 */
?>
<div class="bg-white rounded-2xl border border-neutral-200 shadow-md overflow-hidden">
    <!-- Card Header -->
    <div class="bg-neutral-50 px-5 py-4 border-b border-neutral-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold text-rose-600 font-mono tracking-wide">
                <?= htmlspecialchars($ord['order_number']) ?>
            </span>
            <h3 class="text-base font-bold text-neutral-900 mt-0.5">
                <span data-i18n="buyer_label"><?= lander_t('buyer_label', 'Customer:', 'ক্রেতা:') ?></span> <?= htmlspecialchars($ord['customer_name']) ?> (<?= htmlspecialchars($ord['customer_phone']) ?>)
            </h3>
        </div>
        <div class="flex items-center gap-2">
            <?php if (!empty($ord['access_token'])): ?>
                <a href="invoice.php?token=<?= urlencode($ord['access_token']) ?>" target="_blank" class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-800 hover:bg-slate-900 text-white transition flex items-center gap-1 shadow-2xs">
                    <i class="fa-solid fa-file-invoice"></i> <span data-i18n="cash_memo"><?= lander_t('cash_memo', 'Cash Memo', 'ক্যাশ মেমো') ?></span>
                </a>
            <?php endif; ?>
            <a href="https://wa.me/8801836291136?text=<?= urlencode('আসসালামু আলাইকুম, আমি আমার অর্ডার #' . $ord['order_number'] . ' সম্পর্কে জানতে চাই।') ?>" target="_blank" rel="noopener" class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white transition flex items-center gap-1 shadow-2xs">
                <i class="fa-brands fa-whatsapp text-sm"></i> <span>সহায়তা</span>
            </a>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                <?= lander_current_lang() === 'bn' ? htmlspecialchars($ord['status_bangla'] ?? 'প্রসেসিং') : htmlspecialchars(ucfirst($ord['status_raw'] ?? 'Processing')) ?>
            </span>
        </div>
    </div>

    <div class="p-6 space-y-6">
        <!-- Step Timeline -->
        <div>
            <h4 class="text-xs font-bold uppercase text-neutral-400 tracking-wider mb-4" data-i18n="delivery_progress">
                <?= lander_t('delivery_progress', 'Delivery Progress', 'ডেলিভারি অগ্রগতি (Delivery Progress)') ?>
            </h4>
            
            <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                <?php foreach ($ord['timeline']['steps'] as $idx => $step): ?>
                    <div class="flex sm:flex-col items-center sm:items-center gap-3 sm:gap-2 p-3 rounded-xl border <?= $step['done'] ? 'bg-emerald-50/70 border-emerald-200 text-emerald-900' : 'bg-neutral-50 border-neutral-200 text-neutral-400' ?>">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs <?= $step['done'] ? 'bg-emerald-600 text-white' : 'bg-neutral-200 text-neutral-500' ?>">
                            <?= $step['done'] ? '<i class="fa-solid fa-check text-[10px]"></i>' : ($idx + 1) ?>
                        </div>
                        <div class="text-left sm:text-center">
                            <p class="text-xs font-bold leading-tight"><?= htmlspecialchars($step['label']) ?></p>
                            <p class="text-[10px] mt-0.5 opacity-80 leading-snug"><?= htmlspecialchars($step['desc']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Courier Dispatch Box -->
        <?php if (!empty($ord['consignment_id'])): ?>
            <div class="bg-blue-50/80 border border-blue-200 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-600 text-white flex items-center justify-center text-lg shrink-0">
                        <i class="fa-solid fa-box-check"></i>
                    </div>
                    <div>
                        <p class="text-xs text-blue-700 font-medium" data-i18n="consignment_label">
                            <?= lander_t('consignment_label', 'Courier Tracking Code (Consignment ID)', 'কুরিয়ার ট্র্যাকিং কোড (Consignment ID)') ?>
                        </p>
                        <p class="text-sm font-bold text-blue-950 font-mono">
                            <?= htmlspecialchars($ord['consignment_id']) ?> 
                            <span class="text-xs font-normal text-blue-700">(<?= htmlspecialchars(ucfirst($ord['courier_provider'])) ?>)</span>
                        </p>
                    </div>
                </div>
                <?php if (!empty($ord['tracking_url'])): ?>
                    <a href="<?= htmlspecialchars($ord['tracking_url']) ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5 shrink-0">
                        <span data-i18n="view_on_courier"><?= lander_t('view_on_courier', 'View on Courier', 'কুরিয়ারে দেখুন') ?></span> <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Items List & Total -->
        <div class="border-t border-neutral-100 pt-4 flex flex-wrap items-center justify-between gap-4 text-xs">
            <div class="space-y-1">
                <p class="font-bold text-neutral-700" data-i18n="ordered_items_label">
                    <?= lander_t('ordered_items_label', 'Ordered Items:', 'অর্ডারকৃত পণ্যসমূহ:') ?>
                </p>
                <?php foreach ($ord['items'] as $it): ?>
                    <p class="text-neutral-600">• <?= htmlspecialchars($it['name']) ?> × <?= (int)$it['quantity'] ?></p>
                <?php endforeach; ?>
            </div>
            <div class="text-right flex flex-col items-end gap-1.5">
                <div>
                    <p class="text-neutral-500" data-i18n="cod_label">
                        <?= lander_t('cod_label', 'Cash on Delivery (COD):', 'ক্যাশ অন ডেলিভারি (COD):') ?>
                    </p>
                    <p class="text-lg font-bold text-rose-600">৳<?= number_format($ord['total_amount'], 2) ?></p>
                </div>
                <a href="shop.php" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-rose-600 bg-slate-100 hover:bg-slate-200 px-3 py-1 rounded-lg transition">
                    <i class="fa-solid fa-repeat text-[10px]"></i> <span>আবার অর্ডার করুন</span>
                </a>
            </div>
        </div>
    </div>
</div>
