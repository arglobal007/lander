<?php
/**
 * fb_tab_replies.php - Saved Canned Quick Replies
 * Modeled after Misty Rani Shop's FbSavedRepliesTab.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Column: Add New Reply (4 cols) -->
    <div class="lg:col-span-4 bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2 border-b pb-3">
            <i class="fa-solid fa-bolt-lightning text-amber-500"></i> নতুন কুইক রিপ্লাই যুক্ত করুন
        </h2>

        <form onsubmit="window.saveQuickReply(event)" class="space-y-3.5 text-xs">
            <div>
                <label for="qr-title" class="block font-semibold text-gray-700 mb-1">টাইটেল (লেবেল) <span class="text-red-500">*</span></label>
                <input type="text" id="qr-title" name="title" autocomplete="off" required placeholder="যেমন: ডেলিভারি চার্জ তথ্য" class="w-full border border-gray-300 rounded-lg p-2 font-medium">
            </div>

            <div>
                <label for="qr-shortcut" class="block font-semibold text-gray-700 mb-1">শর্টকাট কী</label>
                <input type="text" id="qr-shortcut" name="shortcut" autocomplete="off" placeholder="যেমন: /delivery" class="w-full border border-gray-300 rounded-lg p-2 font-mono">
            </div>

            <div>
                <label for="qr-body" class="block font-semibold text-gray-700 mb-1">রেডিমেড মেসেজ টেক্সট <span class="text-red-500">*</span></label>
                <textarea id="qr-body" name="body" rows="4" required placeholder="ঢাকার ভেতরে ডেলিভারি চার্জ ৭০ টাকা এবং ঢাকার বাইরে ১৩০ টাকা। ক্যাশ অন ডেলিভারি সুবিধা রয়েছে।" class="w-full border border-gray-300 rounded-lg p-2"></textarea>
            </div>

            <button type="submit" id="btn-save-qr" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition">
                কুইক রিপ্লাই সেভ করুন
            </button>
        </form>
    </div>

    <!-- Right Column: Active Replies List (8 cols) -->
    <div class="lg:col-span-8 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
        <div class="p-4 border-b border-gray-200">
            <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-message text-blue-600"></i>
                সংরক্ষিত কুইক রিপ্লাই টেমপ্লেট (<?= count($quickReplies) ?>টি)
            </h2>
        </div>

        <div class="divide-y divide-gray-100">
            <?php if (empty($quickReplies)): ?>
                <div class="p-8 text-center text-gray-400 text-xs">
                    কোনো কুইক রিপ্লাই নেই। বামপাশের ফর্ম দিয়ে তৈরি করুন।
                </div>
            <?php else: ?>
                <?php foreach ($quickReplies as $qr): ?>
                    <div class="p-4 hover:bg-gray-50/80 transition flex items-start justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-gray-900 text-xs"><?= htmlspecialchars($qr['title']) ?></span>
                                <?php if (!empty($qr['shortcut'])): ?>
                                    <span class="px-2 py-0.2 bg-gray-100 text-gray-600 rounded font-mono text-[10px] font-bold"><?= htmlspecialchars($qr['shortcut']) ?></span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-gray-600 font-medium"><?= htmlspecialchars($qr['body']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
