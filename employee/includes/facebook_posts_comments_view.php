<?php
declare(strict_types=1);

/**
 * Employee Facebook Operations Posts, Comments & Quick Replies Tab Views
 * Modular sub-view extracted from employee/facebook.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
if (!defined('BOOTSTRAP_LOADED') && !isset($tab)) {
    exit;
}
?>
<!-- TAB 2: POSTS -->
<?php if ($tab === 'posts'): ?>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 p-5 rounded-xl border border-gray-200 dark:border-slate-800 shadow-sm space-y-4">
            <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 flex items-center gap-2 border-b border-gray-100 dark:border-slate-800 pb-3"><i class="fa-solid fa-paper-plane text-blue-600"></i> পেজে নতুন পোস্ট করুন</h3>
            <form onsubmit="window.createEmpPost(this); return false;" class="space-y-3 text-xs">
                <div>
                    <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1">টার্গেট পেজ</label>
                    <select name="page_id" required class="w-full bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-800 dark:text-slate-200 rounded-lg p-2 font-medium">
                        <?php foreach ($assignedPages as $ap): ?>
                            <option value="<?= (int)$ap['id'] ?>"><?= htmlspecialchars($ap['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1">পোস্টের বার্তা / ক্যাপশন</label>
                    <textarea name="message" rows="4" required class="w-full bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-800 dark:text-slate-200 rounded-lg p-2" placeholder="পোস্টের চমৎকার ক্যাপশন লিখুন..."></textarea>
                </div>
                <div>
                    <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1">ছবির লিঙ্ক (ঐচ্ছিক)</label>
                    <input type="url" name="media_url" class="w-full bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 text-gray-800 dark:text-slate-200 rounded-lg p-2" placeholder="https://...">
                </div>
                <button type="submit" class="w-full py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition cursor-pointer"><i class="fa-solid fa-share mr-1"></i> ফেসবুক পেজে পাবলিশ করুন</button>
            </form>
        </div>
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 p-5 rounded-xl border border-gray-200 dark:border-slate-800 shadow-sm space-y-3">
            <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 border-b border-gray-100 dark:border-slate-800 pb-3">সাম্প্রতিক পোস্টসমূহ (<?= count($posts) ?>)</h3>
            <div class="divide-y divide-gray-100 dark:divide-slate-800 max-h-[500px] overflow-y-auto space-y-3">
                <?php if (empty($posts)): ?><p class="text-xs text-gray-400 dark:text-slate-500 py-6 text-center">কোনো পোস্ট পাওয়া যায়নি।</p><?php else: ?>
                    <?php foreach ($posts as $po): ?>
                        <div class="pt-3 text-xs space-y-1">
                            <div class="flex justify-between text-[11px] text-gray-500 dark:text-slate-400 font-medium">
                                <span class="text-blue-600 dark:text-blue-400 font-bold"><?= htmlspecialchars($po['page_name']) ?></span>
                                <span><?= date('d M, h:i A', strtotime($po['created_at'])) ?></span>
                            </div>
                            <p class="text-gray-800 dark:text-slate-200 whitespace-pre-line leading-relaxed"><?= nl2br(htmlspecialchars($po['message'] ?? '')) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

<!-- TAB 3: COMMENTS -->
<?php elseif ($tab === 'comments'): ?>
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-800 shadow-sm p-5 space-y-4">
        <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 border-b border-gray-100 dark:border-slate-800 pb-3 flex items-center gap-2"><i class="fa-solid fa-comments text-blue-600"></i> কমেন্টস ও রিপ্লাই (<?= count($comments) ?>)</h3>
        <div class="divide-y divide-gray-100 dark:divide-slate-800 max-h-[600px] overflow-y-auto space-y-4">
            <?php if (empty($comments)): ?><p class="text-xs text-gray-400 dark:text-slate-500 py-6 text-center">কোনো কমেন্ট পাওয়া যায়নি।</p><?php else: ?>
                <?php foreach ($comments as $c): ?>
                    <div class="pt-3 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-gray-900 dark:text-slate-100"><?= htmlspecialchars($c['from_name'] ?: 'Visitor') ?> <span class="text-[10px] text-gray-400 dark:text-slate-500 font-normal">• <?= htmlspecialchars($c['page_name']) ?></span></span>
                            <span class="text-[10px] text-gray-400 dark:text-slate-500"><?= date('d M, h:i A', strtotime($c['created_at'])) ?></span>
                        </div>
                        <p class="text-gray-800 dark:text-slate-200 bg-gray-50 dark:bg-slate-800 p-2.5 rounded-lg border border-gray-200 dark:border-slate-700"><?= htmlspecialchars($c['message']) ?></p>
                        <?php if (!empty($c['reply_text'])): ?>
                            <p class="text-[11px] text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 p-2 rounded border border-emerald-200 dark:border-emerald-800"><i class="fa-solid fa-reply mr-1"></i> <?= htmlspecialchars($c['reply_text']) ?></p>
                        <?php else: ?>
                            <div class="flex gap-2">
                                <input type="text" id="comm-reply-<?= (int)$c['id'] ?>" placeholder="কমেন্টের উত্তর লিখুন..." class="flex-1 bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 dark:text-slate-100 rounded-lg p-1.5 text-xs">
                                <button type="button" onclick="window.replyEmpComment('<?= htmlspecialchars($c['comment_id']) ?>', <?= (int)$c['page_id'] ?>, 'comm-reply-<?= (int)$c['id'] ?>')" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold text-xs cursor-pointer"><i class="fa-solid fa-paper-plane"></i></button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

<!-- TAB 4: QUICK REPLIES -->
<?php elseif ($tab === 'replies'): ?>
    <div class="bg-white dark:bg-slate-900 rounded-xl border border-gray-200 dark:border-slate-800 shadow-sm p-5 space-y-3">
        <h3 class="text-sm font-bold text-gray-900 dark:text-slate-100 border-b border-gray-100 dark:border-slate-800 pb-3">সংরক্ষিত কুইক রিপ্লাইসমূহ</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <?php foreach ($quickReplies as $qr): ?>
                <div class="p-3 bg-gray-50 dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 space-y-1">
                    <span class="font-bold text-gray-900 dark:text-slate-100 block"><?= htmlspecialchars($qr['title']) ?></span>
                    <p class="text-gray-600 dark:text-slate-300 leading-relaxed"><?= htmlspecialchars($qr['body']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
