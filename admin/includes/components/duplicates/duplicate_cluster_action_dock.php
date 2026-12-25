<?php
declare(strict_types=1);

/**
 * Enterprise Admin Duplicate Cluster Action Dock Component
 * Houses 1-click Delete, Merge, Dismiss, and Cancel decision buttons.
 * Strictly Rule 3 Compliant (< 90 lines).
 * 
 * @var array $c Current duplicate cluster
 * @var string $csrfToken CSRF token
 */

if (!isset($c) || !is_array($c)) return;
?>
<div class="bg-slate-50/90 px-4 py-2.5 border-t border-slate-100 flex items-center justify-between gap-2 flex-wrap lg:flex-nowrap">
    <span class="text-[11px] text-slate-500 font-bold hidden lg:inline whitespace-nowrap"><i class="fa-solid fa-gavel mr-1"></i> দ্রুত সিদ্ধান্ত নিন:</span>
    <div class="flex items-center gap-1.5 w-full lg:w-auto justify-end flex-wrap lg:flex-nowrap">
        <!-- 1. Delete Primary (Stale) Order & Activate Duplicate -->
        <?php if (!empty($c['pri_id'])): ?>
        <form method="POST" class="inline" onsubmit="return confirm('পূর্ববর্তী অর্ডার #<?= htmlspecialchars((string)($c['pri_order_no'] ?? $c['pri_id'])) ?> কি মুছে ফেলবেন?\n\nএটি মুছলে আগের অর্ডারটি ট্র্যাশে চলে যাবে এবং এই নতুন অর্ডারটি একক ও সক্রিয় হিসেবে সিস্টেমে থাকবে।');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="delete_primary">
            <input type="hidden" name="pri_id" value="<?= (int)$c['pri_id'] ?>">
            <input type="hidden" name="dup_id" value="<?= (int)$c['dup_id'] ?>">
            <button type="submit" class="h-8 px-2.5 sm:px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold shadow-2xs transition active:scale-95 flex items-center gap-1 cursor-pointer whitespace-nowrap" title="আগেরটি ট্র্যাশে পাঠান ও নতুনটি সক্রিয় রাখুন">
                <i class="fa-solid fa-trash-can text-rose-500 text-[10px]"></i> <span>আগেরটি মুছুন</span>
            </button>
        </form>
        <?php endif; ?>

        <!-- 2. Delete Duplicate Order to Trash -->
        <form method="POST" class="inline" onsubmit="return confirm('ডুপ্লিকেট অর্ডার #<?= htmlspecialchars((string)($c['dup_order_no'] ?? $c['dup_id'])) ?> কি ট্র্যাশে পাঠাবেন?\n\nমূল অর্ডারটি যথারীতি সক্রিয় থাকবে।');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="delete_duplicate">
            <input type="hidden" name="dup_id" value="<?= (int)$c['dup_id'] ?>">
            <input type="hidden" name="pri_id" value="<?= (int)($c['pri_id'] ?? 0) ?>">
            <button type="submit" class="h-8 px-2.5 sm:px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold shadow-2xs transition active:scale-95 flex items-center gap-1 cursor-pointer whitespace-nowrap" title="ডুপ্লিকেট অর্ডার ট্র্যাশে পাঠান">
                <i class="fa-solid fa-trash-can text-rose-500 text-[10px]"></i> <span>ডুপ্লিকেট মুছুন</span>
            </button>
        </form>

        <!-- 3. Merge Orders -->
        <?php if (!empty($c['pri_id'])): ?>
        <form method="POST" class="inline" onsubmit="return confirm('দুইটি অর্ডারের আইটেম কি একসাথে মার্জ করবেন?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="merge">
            <input type="hidden" name="dup_id" value="<?= (int)$c['dup_id'] ?>">
            <input type="hidden" name="pri_id" value="<?= (int)$c['pri_id'] ?>">
            <button type="submit" class="h-8 px-2.5 sm:px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-2xs transition active:scale-95 flex items-center gap-1 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-code-merge text-[11px]"></i> <span>মার্জ</span>
            </button>
        </form>
        <?php endif; ?>

        <!-- 4. Mark as Valid (Dismiss) -->
        <form method="POST" class="inline" onsubmit="return confirm('অর্ডারটিকে কি নিশ্চিতভাবে বৈধ ঘোষণা করে মূল অর্ডার তালিকায় পাঠাবেন?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="dismiss">
            <input type="hidden" name="dup_id" value="<?= (int)$c['dup_id'] ?>">
            <button type="submit" class="h-8 px-2.5 sm:px-3 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold shadow-2xs transition active:scale-95 flex items-center gap-1 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-check text-emerald-400 text-[11px]"></i> <span>বৈধ</span>
            </button>
        </form>

        <!-- 5. Cancel Duplicate -->
        <form method="POST" class="inline" onsubmit="return confirm('ডুপ্লিকেট অর্ডারটি কি নিশ্চিতভাবে বাতিল করবেন?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="dup_id" value="<?= (int)$c['dup_id'] ?>">
            <input type="hidden" name="pri_order_no" value="<?= htmlspecialchars((string)($c['pri_order_no'] ?? '')) ?>">
            <button type="submit" class="h-8 px-2.5 sm:px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold shadow-2xs transition active:scale-95 flex items-center gap-1 cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-ban text-slate-500 text-[10px]"></i> <span>বাতিল</span>
            </button>
        </form>
    </div>
</div>
