<?php
/**
 * fb_tab_comments.php - Facebook Comments Moderation & Anti-Theft Shield
 * Modeled after Misty Rani Shop's FbCommentsTab.tsx & FbCommentCard.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
?>
<div class="space-y-4">
    <!-- Anti-Theft Shield Banner -->
    <div class="bg-gradient-to-r from-emerald-500 to-teal-600 text-white p-4 rounded-xl shadow-sm flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-white/20 flex items-center justify-center text-lg">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <h3 class="font-bold text-xs">লিড-চুরি প্রতিরোধ শিল্ড (Anti-Theft Active)</h3>
                <p class="text-[11px] text-emerald-100">কমেন্টে কোনো গ্রাহক ফোন নম্বর দেওয়ামাত্র স্বয়ংক্রিয়ভাবে হাইড হয়ে যায় যাতে প্রতিযোগী লিড চুরি করতে না পারে।</p>
            </div>
        </div>
        <span class="px-2.5 py-1 bg-white/20 rounded-full text-[10px] font-bold tracking-wide">
            স্বয়ংক্রিয় সুরক্ষা চালু
        </span>
    </div>

    <!-- Comments List -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-comments text-blue-600"></i>
                কমেন্ট তালিকা (<?= count($comments) ?>টি)
            </h2>
        </div>

        <div class="divide-y divide-gray-100">
            <?php if (empty($comments)): ?>
                <div class="p-10 text-center text-gray-400 text-xs">
                    <i class="fa-regular fa-comment-dots text-3xl mb-2 text-gray-300 block"></i>
                    এখনো কোনো কমেন্ট পাওয়া যায়নি। মেটা পেজের নতুন কমেন্ট স্বয়ংক্রিয়ভাবে এখানে সিঙ্ক হবে।
                </div>
            <?php else: ?>
                <?php foreach ($comments as $cm): ?>
                    <?php 
                        $hasPhone = preg_match('/(?:01[3-9]\d{8})/', $cm['message'] ?? '');
                    ?>
                    <div class="p-4 hover:bg-gray-50/80 transition flex items-start justify-between gap-4">
                        <div class="space-y-1.5 flex-1 min-w-0">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="font-bold text-gray-900"><?= htmlspecialchars($cm['from_name'] ?: 'Facebook User') ?></span>
                                <span class="text-[10px] text-gray-400 font-medium">on <?= htmlspecialchars($cm['page_name']) ?></span>
                                <span class="text-[10px] text-gray-400">• <?= date('d M Y, h:i A', strtotime($cm['created_at'])) ?></span>
                                
                                <?php if ($hasPhone): ?>
                                    <span class="px-2 py-0.2 bg-red-100 text-red-700 rounded text-[9px] font-bold">
                                        <i class="fa-solid fa-phone-slash mr-0.5"></i> ফোন ডিটেক্টেড
                                    </span>
                                <?php endif; ?>

                                <?php if ($cm['is_hidden']): ?>
                                    <span class="px-2 py-0.2 bg-gray-200 text-gray-700 rounded text-[9px] font-bold">
                                        <i class="fa-solid fa-eye-slash mr-0.5"></i> হাইড করা
                                    </span>
                                <?php endif; ?>
                            </div>

                            <p class="text-xs text-gray-800 bg-gray-50 p-2.5 rounded-lg border border-gray-100 font-medium">
                                <?= htmlspecialchars($cm['message']) ?>
                            </p>

                            <?php if (!empty($cm['reply_text'])): ?>
                                <div class="text-[11px] text-blue-700 bg-blue-50/60 p-2 rounded-lg border border-blue-100 flex items-start gap-1.5">
                                    <i class="fa-solid fa-reply text-blue-500 mt-0.5"></i>
                                    <div><strong>পেজ রিপ্লাই:</strong> <?= htmlspecialchars($cm['reply_text']) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-2 flex-shrink-0 pt-1">
                            <button type="button" onclick="window.openCommentReplyModal('<?= htmlspecialchars($cm['comment_id']) ?>', '<?= htmlspecialchars(addslashes($cm['from_name'] ?: 'Visitor')) ?>', <?= (int)$cm['page_id'] ?>)" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold rounded-lg border border-blue-200 transition">
                                <i class="fa-solid fa-reply"></i> উত্তর দিন
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
