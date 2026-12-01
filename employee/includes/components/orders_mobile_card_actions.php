<?php
declare(strict_types=1);

/**
 * Mobile Card Interactive Bottom Action Bar (2-Tier High-Velocity UX)
 * Included by orders_mobile_card.php
 * 
 * @var int    $oid
 * @var string $copyText
 * @var bool   $isCourierPushed
 * @var string $normStatus
 * @var string $orderNumber
 * @var string $statusBadge
 */
?>
<div class="space-y-2 pt-1">
    <!-- Tier 1: Hero Full-Width 44px 1-Click Copy Button -->
    <button type="button" 
            onclick="copyRowOrder(this, event)" 
            data-copy="<?= htmlspecialchars($copyText, ENT_QUOTES, 'UTF-8') ?>" 
            class="copy-btn-primary w-full h-11 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 active:scale-[0.98] text-white rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-2 shadow-xs transition-all duration-150 cursor-pointer">
        <i class="fas fa-copy text-sm"></i>
        <span data-i18n="copy_full_order">অর্ডার কপি করুন (১-ক্লিক)</span>
    </button>

    <!-- Tier 2: Status Dropdown & Management Action Buttons -->
    <div class="flex items-center gap-1.5">
        <div class="flex-1 min-w-[92px]">
            <?php if ($isCourierPushed): ?>
                <?= employee_courier_stage_badge($order) ?>
            <?php else: ?>
            <label for="empMobileStatusSelect_<?= $oid ?>" class="sr-only">অর্ডার #<?= $orderNumber ?> স্ট্যাটাস</label>
            <select id="empMobileStatusSelect_<?= $oid ?>"
                    name="mobile_order_status"
                    aria-label="অর্ডার #<?= $orderNumber ?> স্ট্যাটাস"
                    onchange="handleStatusChange(<?= $oid ?>, this.value, this)" 
                    data-prev-status="<?= htmlspecialchars($normStatus) ?>" 
                    data-order-number="<?= $orderNumber ?>" 
                    class="w-full h-10 px-1.5 text-[11px] font-bold rounded-xl border cursor-pointer focus:outline-none focus:ring-2 focus:ring-orange-400 <?= $statusBadge ?> shadow-2xs">
                <option value="new" <?= in_array($normStatus, ['new', 'pending'], true) ? 'selected' : '' ?> data-i18n="status_new">নিউ অর্ডার</option>
                <option value="processing" <?= $normStatus === 'processing' ? 'selected' : '' ?> data-i18n="status_processing">কনফার্ম</option>
                <option value="on_hold" <?= $normStatus === 'on_hold' ? 'selected' : '' ?> data-i18n="status_on_hold">হোল্ড</option>
                <option value="canceled" <?= $normStatus === 'canceled' ? 'selected' : '' ?> data-i18n="status_canceled">বাতিল</option>
            </select>
            <?php endif; ?>
        </div>

        <?php if ($isCourierPushed): ?>
        <span class="h-10 px-2.5 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-400 dark:text-slate-500 rounded-xl text-[11px] font-bold flex items-center justify-center gap-1 shadow-2xs cursor-not-allowed shrink-0" title="কুরিয়ারে যাওয়ার পর এডিট লকড">
            <i class="fas fa-lock text-[11px]"></i>
        </span>
        <?php else: ?>
        <button type="button" onclick="openEditOrderModal(<?= $oid ?>)" class="h-10 px-2 bg-amber-500 hover:bg-amber-600 active:scale-95 text-white rounded-xl text-[11px] font-bold flex items-center justify-center gap-1 shadow-2xs transition shrink-0 whitespace-nowrap cursor-pointer" title="কল কনফার্মেশন ও পণ্য এডিট">
            <i class="fas fa-edit text-[11px]"></i> <span>এডিট</span>
        </button>
        <button type="button" onclick="quickDispatchSingle(<?= $oid ?>, '<?= htmlspecialchars((string)$orderNumber, ENT_QUOTES) ?>', '<?= htmlspecialchars((string)($order['customer_name'] ?? ''), ENT_QUOTES) ?>')" class="h-10 px-2 bg-purple-600 hover:bg-purple-700 active:scale-95 text-white rounded-xl text-[11px] font-bold flex items-center justify-center gap-1 shadow-2xs transition shrink-0 whitespace-nowrap cursor-pointer" title="কুরিয়ারে পার্সেল বুকিং দিন">
            <i class="fas fa-paper-plane text-[11px]"></i> <span>পুশ</span>
        </button>
        <?php endif; ?>

        <button type="button" onclick="viewOrder(<?= $oid ?>)" class="h-10 px-2 bg-gray-900 dark:bg-slate-800 hover:bg-black dark:hover:bg-slate-750 text-white rounded-xl text-[11px] font-bold flex items-center justify-center gap-1 shadow-2xs transition active:scale-95 shrink-0 whitespace-nowrap dark:border dark:border-slate-700 cursor-pointer" title="সম্পূর্ণ বিস্তারিত ও প্রিন্ট">
            <i class="fas fa-eye text-[11px]"></i> <span>ভিউ</span>
        </button>
    </div>
</div>
