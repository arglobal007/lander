<?php
/**
 * fb_tab_rules.php - Automated Comment & Keyword Trigger Rules
 * Modeled after Misty Rani Shop's FbCommentRulesTab.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Column: Add New Rule (4 cols) -->
    <div class="lg:col-span-4 bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2 border-b pb-3">
            <i class="fa-solid fa-bolt text-amber-500"></i> নতুন অটো-রুল যুক্ত করুন
        </h2>

        <form onsubmit="window.saveRule(event)" class="space-y-3.5 text-xs">
            <div>
                <label for="rule-keyword" class="block font-semibold text-gray-700 mb-1">ট্রিগার কিওয়ার্ড (Keyword) <span class="text-red-500">*</span></label>
                <input type="text" id="rule-keyword" name="keyword" autocomplete="off" required placeholder="যেমন: দাম কত, price, অর্ডার করব" class="w-full border border-gray-300 rounded-lg p-2 font-medium focus:ring-2 focus:ring-blue-500">
                <p class="text-[10px] text-gray-400 mt-0.5">গ্রাহক এই শব্দ কমেন্ট করলে রুলটি কার্যকর হবে।</p>
            </div>

            <div>
                <label for="rule-reply-text" class="block font-semibold text-gray-700 mb-1">স্বয়ংক্রিয় কমেন্ট রিপ্লাই (Auto-Reply)</label>
                <textarea id="rule-reply-text" name="reply_text" rows="3" placeholder="প্রিয় গ্রাহক, পণ্যটির মূল্য মাত্র ৯৯০ টাকা। বিস্তারিত আপনার ইনবক্সে পাঠানো হয়েছে।" class="w-full border border-gray-300 rounded-lg p-2"></textarea>
            </div>

            <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-2">
                <label class="flex items-center gap-2 cursor-pointer font-semibold text-gray-800">
                    <input type="checkbox" name="hide_comment" value="1" class="rounded text-red-600">
                    কমেন্টটি অটো-হাইড করুন (Auto-Hide)
                </label>
                <p class="text-[10px] text-gray-500">নেগেটিভ শব্দ বা স্প্যাম আটকানোর জন্য টিক দিন।</p>
            </div>

            <button type="submit" id="btn-save-rule" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition">
                রুল সেভ করুন
            </button>
        </form>
    </div>

    <!-- Right Column: Active Rules List (8 cols) -->
    <div class="lg:col-span-8 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
        <div class="p-4 border-b border-gray-200">
            <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-blue-600"></i>
                সক্রিয় অটোমেশন রুলস (<?= count($rules) ?>টি)
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600">
                <thead class="bg-gray-50 text-gray-500 font-semibold uppercase text-[10px] tracking-wider border-b">
                    <tr>
                        <th class="p-3.5">কিওয়ার্ড</th>
                        <th class="p-3.5">অটো-রিপ্লাই টেক্সট</th>
                        <th class="p-3.5">হাইড স্ট্যাটাস</th>
                        <th class="p-3.5 text-right">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($rules)): ?>
                        <tr>
                            <td colspan="4" class="p-8 text-center text-gray-400">
                                কোনো রুল যুক্ত করা হয়নি। বামপাশের ফর্ম দিয়ে প্রথম রুল যোগ করুন।
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rules as $rl): ?>
                            <tr class="hover:bg-gray-50/80 transition">
                                <td class="p-3.5 font-bold text-gray-900 font-mono">
                                    <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded border border-blue-200">
                                        <?= htmlspecialchars($rl['keyword']) ?>
                                    </span>
                                </td>
                                <td class="p-3.5 text-gray-700 max-w-xs truncate font-medium">
                                    <?= htmlspecialchars($rl['reply_text'] ?: '—') ?>
                                </td>
                                <td class="p-3.5">
                                    <?php if ($rl['hide_comment']): ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-red-100 text-red-700">হাইড করা হবে</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600">পাবলিক থাকবে</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-3.5 text-right">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">অ্যাক্টিভ</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
