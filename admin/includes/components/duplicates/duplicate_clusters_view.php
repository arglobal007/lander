<?php
declare(strict_types=1);

/**
 * Enterprise Admin Duplicate Clusters Cards View Component
 * Rendered by admin/duplicates.php
 * 
 * @var array $clusters
 * @var string $csrfToken
 */
?>
<div class="space-y-6">
    <?php foreach ($clusters as $c): ?>
        <div class="bg-white rounded-xl border border-orange-200 shadow-md overflow-hidden">
            <div class="bg-orange-50/80 px-5 py-3 border-b border-orange-200 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-1 bg-orange-600 text-white rounded-md text-xs font-bold uppercase tracking-wider">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> ডুপ্লিকেট সতর্কতা
                    </span>
                    <span class="text-xs text-gray-600 font-medium">
                        ম্যাচ: <?php echo htmlspecialchars(DuplicateService::REASONS[$c['duplicate_reason'] ?? ''] ?? 'একই কাস্টমার/ফোন'); ?>
                    </span>
                </div>
                <span class="text-xs text-gray-500">
                    শনাক্ত সময়: <?php echo htmlspecialchars((string)($c['dup_created_at'] ?? '')); ?>
                </span>
            </div>

            <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Primary Original Order -->
                <div class="bg-gray-50/70 p-4 rounded-xl border border-gray-200 relative">
                    <span class="absolute top-3 right-3 text-xs font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">
                        মূল অর্ডার (#<?php echo htmlspecialchars((string)($c['pri_order_no'] ?? $c['pri_id'])); ?>)
                    </span>
                    <h4 class="font-bold text-gray-900 text-sm mb-2">১. পূর্ববর্তী অর্ডার (Primary)</h4>
                    <div class="text-xs space-y-1.5 text-gray-700">
                        <p><span class="text-gray-500">নাম:</span> <strong><?php echo htmlspecialchars((string)($c['pri_name'] ?? 'N/A')); ?></strong></p>
                        <p><span class="text-gray-500">ফোন:</span> <strong><?php echo htmlspecialchars((string)($c['pri_phone'] ?? 'N/A')); ?></strong></p>
                        <p><span class="text-gray-500">ঠিকানা:</span> <?php echo nl2br(htmlspecialchars((string)($c['pri_address'] ?? 'N/A'))); ?></p>
                        <p><span class="text-gray-500">টোটাল বিল:</span> <strong class="text-orange-600">৳<?php echo htmlspecialchars((string)($c['pri_amount'] ?? '0.00')); ?></strong></p>
                        <p><span class="text-gray-500">স্ট্যাটাস:</span> <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded font-semibold"><?php echo htmlspecialchars((string)($c['pri_status'] ?? 'Pending')); ?></span></p>
                    </div>
                </div>

                <!-- Secondary Suspected Duplicate Order -->
                <div class="bg-red-50/40 p-4 rounded-xl border border-red-200 relative">
                    <span class="absolute top-3 right-3 text-xs font-bold text-red-700 bg-red-100 px-2 py-0.5 rounded-full">
                        ডুপ্লিকেট (#<?php echo htmlspecialchars((string)($c['dup_order_no'] ?? $c['dup_id'])); ?>)
                    </span>
                    <h4 class="font-bold text-red-900 text-sm mb-2">২. পুনরাবৃত্ত অর্ডার (Duplicate)</h4>
                    <div class="text-xs space-y-1.5 text-gray-700">
                        <p><span class="text-gray-500">নাম:</span> <strong><?php echo htmlspecialchars((string)($c['dup_name'] ?? 'N/A')); ?></strong></p>
                        <p><span class="text-gray-500">ফোন:</span> <strong><?php echo htmlspecialchars((string)($c['dup_phone'] ?? 'N/A')); ?></strong></p>
                        <p><span class="text-gray-500">ঠিকানা:</span> <?php echo nl2br(htmlspecialchars((string)($c['dup_address'] ?? 'N/A'))); ?></p>
                        <p><span class="text-gray-500">টোটাল বিল:</span> <strong class="text-red-600">৳<?php echo htmlspecialchars((string)($c['dup_amount'] ?? '0.00')); ?></strong></p>
                    </div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="bg-gray-50 px-5 py-3 border-t border-gray-200 flex flex-wrap items-center justify-end gap-3">
                <!-- Approve & Move to Main Orders Action -->
                <form method="POST" class="inline" onsubmit="return confirm('অর্ডারটিকে কি নিশ্চিতভাবে বৈধ ঘোষণা করে মূল অর্ডার তালিকায় পাঠাবেন?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="action" value="dismiss">
                    <input type="hidden" name="dup_id" value="<?php echo (int)$c['dup_id']; ?>">
                    <button type="submit" class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold shadow-xs transition active:scale-95">
                        <i class="fa-solid fa-check-double mr-1"></i> বৈধ অর্ডার — মূল প্যানেলে পাঠান
                    </button>
                </form>

                <!-- Merge Action -->
                <?php if (!empty($c['pri_id'])): ?>
                <form method="POST" class="inline" onsubmit="return confirm('দুইটি অর্ডারের আইটেম কি একসাথে মার্জ করবেন?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="action" value="merge">
                    <input type="hidden" name="dup_id" value="<?php echo (int)$c['dup_id']; ?>">
                    <input type="hidden" name="pri_id" value="<?php echo (int)$c['pri_id']; ?>">
                    <button type="submit" class="px-3.5 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-semibold hover:bg-emerald-700 shadow-sm transition">
                        <i class="fa-solid fa-code-merge mr-1"></i> মার্জ করুন (Merge Items)
                    </button>
                </form>
                <?php endif; ?>

                <!-- Cancel Duplicate Action -->
                <form method="POST" class="inline" onsubmit="return confirm('ডুপ্লিকেট অর্ডারটি কি নিশ্চিতভাবে বাতিল করবেন?');">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="dup_id" value="<?php echo (int)$c['dup_id']; ?>">
                    <input type="hidden" name="pri_order_no" value="<?php echo htmlspecialchars((string)($c['pri_order_no'] ?? '')); ?>">
                    <button type="submit" class="px-3.5 py-1.5 bg-red-600 text-white rounded-lg text-xs font-semibold hover:bg-red-700 shadow-sm transition">
                        <i class="fa-solid fa-trash-can mr-1"></i> ডুপ্লিকেট বাতিল (Cancel)
                    </button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>
