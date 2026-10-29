<?php
/**
 * fb_tab_posts.php - Facebook Post Composer, AI Copywriter & Auto-Scheduler
 * Modeled after Misty Rani Shop's FbPostsTab.tsx & FbPostComposerCard.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Column: Post Composer (5 cols) -->
    <div class="lg:col-span-5 bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-blue-600"></i>
                নতুন পোস্ট কম্পোজার
            </h2>
            <button type="button" onclick="document.getElementById('ai-copy-modal').classList.remove('hidden')" class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-purple-50 text-purple-700 hover:bg-purple-100 font-bold rounded-lg border border-purple-200 text-xs transition">
                <i class="fa-solid fa-wand-magic-sparkles"></i> AI কপিরাইটার
            </button>
        </div>

        <form onsubmit="window.submitPost(event)" class="space-y-4 text-xs">
            <div>
                <label for="post-page-id" class="block font-semibold text-gray-700 mb-1">কোন পেজে পোস্ট করবেন?</label>
                <select id="post-page-id" name="page_id" required class="w-full border border-gray-300 rounded-lg p-2 bg-gray-50 font-medium">
                    <?php foreach ($pages as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= ($activePageId === (int)$p['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="post-caption-input" class="block font-semibold text-gray-700 mb-1">পোস্টের বিবরণ ও ক্যাপশন</label>
                <textarea id="post-caption-input" name="message" rows="5" required placeholder="আপনার অফার, পণ্যের সুবিধা ও অর্ডারের নিয়ম লিখুন..." class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500"></textarea>
            </div>

            <div>
                <label for="post-media-url" class="block font-semibold text-gray-700 mb-1">ছবির লিঙ্ক (ঐচ্ছিক)</label>
                <input type="url" id="post-media-url" name="media_url" placeholder="https://khajurabazar.store/storage/uploads/..." class="w-full border border-gray-300 rounded-lg p-2 font-mono">
            </div>

            <div class="p-3 bg-gray-50 rounded-xl border border-gray-200 space-y-2">
                <label class="flex items-center gap-2 cursor-pointer font-semibold text-gray-800">
                    <input type="checkbox" id="schedule-checkbox" onchange="document.getElementById('schedule-time-box').classList.toggle('hidden', !this.checked)" class="rounded text-blue-600">
                    ভবিষ্যতের জন্য শিডিউল করুন (Auto-Schedule)
                </label>
                <div id="schedule-time-box" class="hidden pt-1">
                    <input type="datetime-local" id="post-scheduled-at" name="scheduled_at" aria-label="শিডিউল সময়" class="w-full border border-gray-300 rounded-lg p-2 bg-white font-medium">
                </div>
            </div>

            <button type="submit" id="btn-submit-post" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> পোস্ট পাবলিশ করুন
            </button>
        </form>
    </div>

    <!-- Right Column: Scheduled & Published Posts List (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
                পোস্ট হিস্ট্রি ও শিডিউল কিউ (<?= count($posts) ?>টি)
            </h2>
        </div>

        <div class="flex-1 overflow-y-auto divide-y divide-gray-100 max-h-[640px]">
            <?php if (empty($posts)): ?>
                <div class="p-10 text-center text-gray-400 text-xs">
                    <i class="fa-regular fa-newspaper text-3xl mb-2 text-gray-300 block"></i>
                    এখনো কোনো পোস্ট করা হয়নি। বামপাশের ফর্ম দিয়ে পোস্ট করুন।
                </div>
            <?php else: ?>
                <?php foreach ($posts as $po): ?>
                    <div class="p-4 hover:bg-gray-50/80 transition space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold text-gray-900 flex items-center gap-1.5">
                                <i class="fa-brands fa-facebook text-blue-600"></i>
                                <?= htmlspecialchars($po['page_name']) ?>
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $po['status'] === 'scheduled' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                    <?= $po['status'] === 'scheduled' ? 'শিডিউলড' : 'পাবলিশড' ?>
                                </span>
                                <span class="text-gray-400 text-[10px]">
                                    <?= date('d M Y, h:i A', strtotime($po['created_at'])) ?>
                                </span>
                            </div>
                        </div>

                        <p class="text-xs text-gray-700 whitespace-pre-line leading-relaxed">
                            <?= htmlspecialchars(mb_substr($po['message'] ?? '', 0, 240)) . (mb_strlen($po['message'] ?? '') > 240 ? '...' : '') ?>
                        </p>

                        <?php if (!empty($po['media_url'])): ?>
                            <div class="pt-1">
                                <img src="<?= htmlspecialchars($po['media_url']) ?>" alt="media" class="h-28 w-auto rounded-lg border object-cover">
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- AI Copywriter Generator Modal -->
<div id="ai-copy-modal" class="hidden fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl max-w-md w-full p-5 space-y-4">
        <div class="flex items-center justify-between border-b pb-3">
            <h3 class="font-bold text-sm text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-wand-magic-sparkles text-purple-600"></i> AI সেলস পোস্ট কপিরাইটার
            </h3>
            <button type="button" onclick="document.getElementById('ai-copy-modal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600">✕</button>
        </div>

        <form onsubmit="window.generateAiCopy(event)" class="space-y-3 text-xs">
            <div>
                <label for="ai-prod-name" class="block font-semibold mb-1">পণ্যের নাম</label>
                <input type="text" id="ai-prod-name" name="product_name" autocomplete="off" required placeholder="যেমন: প্রিমিয়াম কাশ্মীরি শাল" class="w-full border rounded-lg p-2">
            </div>
            <div>
                <label for="ai-prod-price" class="block font-semibold mb-1">মূল্য (৳)</label>
                <input type="number" id="ai-prod-price" name="product_price" required placeholder="যেমন: ৯৯০" class="w-full border rounded-lg p-2 font-mono">
            </div>
            <div>
                <label for="ai-prod-offer" class="block font-semibold mb-1">অফার বা প্রধান সুবিধা</label>
                <input type="text" id="ai-prod-offer" name="product_offer" autocomplete="off" placeholder="যেমন: ৫০% ছাড়, ফ্রি ডেলিভারি" class="w-full border rounded-lg p-2">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('ai-copy-modal').classList.add('hidden')" class="px-4 py-2 border rounded-lg">বাতিল</button>
                <button type="submit" id="btn-gen-copy" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg font-bold">
                    কপি তৈরি করুন
                </button>
            </div>
        </form>
    </div>
</div>
