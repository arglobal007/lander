<?php
/**
 * fb_tab_ai.php - Per-Page Gemini AI Sales Agent, VIP Self-Learning & Simulator
 * Strict 200-300 lines limit enforced (Global Rule 3: < 220 safe buffer).
 * Multi-Turn Sales Closer, Hero Product Locker & Real Employee Chat Learner.
 */
$targetPages = !empty($activePage) ? [$activePage] : $pages;
$allProducts = FacebookCommerceService::getOrderProducts($tenantId);
?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Column: Connected Pages AI Setup Cards (7 cols) -->
    <div class="lg:col-span-7 space-y-5">
        <?php if (empty($targetPages)): ?>
            <div class="bg-white p-8 rounded-xl border border-gray-200 text-center text-gray-500 text-xs">
                <i class="fa-solid fa-robot text-3xl mb-2 text-purple-400 block"></i>
                কোনো সক্রিয় ফেসবুক পেজ পাওয়া যায়নি। অনুগ্রহ করে "পেজসমূহ" ট্যাবে গিয়ে পেজ কানেক্ট করুন।
            </div>
        <?php else: ?>
            <?php foreach ($targetPages as $tp): 
                $ai = FacebookService::getAiSettings($tenantId, (int)$tp['id']) ?? [];
                $mode = $ai['mode'] ?? 'off';
                $autoOrder = !isset($ai['auto_order']) || !empty($ai['auto_order']);
                $schedEnabled = !empty($ai['schedule_enabled']);
                $schedStart = $ai['schedule_start'] ?? '22:00'; $schedEnd = $ai['schedule_end'] ?? '08:00';
                $persona = $ai['persona'] ?? 'বিনয়ী, সৎ, দ্রুত সেলস কনভার্সনে সহায়ক বাংলাদেশি ই-কমার্স এক্সপার্ট';
                $model = $ai['model'] ?? 'gemini-1.5-flash';
                $delInside = $ai['delivery_inside'] ?? 70; $delOutside = $ai['delivery_outside'] ?? 130;
                $kb = $ai['knowledge_base'] ?? ''; $trainingMode = $ai['training_mode'] ?? 'hybrid';
                $salesPlaybook = $ai['sales_playbook'] ?? ''; $autoLearned = $ai['auto_learned_knowledge'] ?? '';
                $lastLearnedAt = $ai['last_learned_at'] ?? '';
                $heroIds = !empty($ai['hero_product_ids']) ? (is_array($ai['hero_product_ids']) ? $ai['hero_product_ids'] : (json_decode($ai['hero_product_ids'], true) ?: [])) : [];
                if (!is_array($heroIds)) $heroIds = [];
            ?>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
                    <!-- Page Header & Master Toggle -->
                    <div class="flex items-center justify-between border-b pb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-purple-500 to-indigo-600 text-white flex items-center justify-center text-lg font-bold shadow-xs">
                                <i class="fa-solid fa-robot"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                                    <?= htmlspecialchars($tp['name']) ?>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full <?= $mode === 'on' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' ?>">
                                        <?= $mode === 'on' ? '● AI লাইভ অন' : '○ AI বন্ধ' ?>
                                    </span>
                                </h3>
                                <p class="text-[11px] text-gray-500">পেজ আইডি: <?= htmlspecialchars($tp['fb_page_id']) ?></p>
                            </div>
                        </div>

                        <!-- 1-Click Fast Mode Toggle -->
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold <?= $mode === 'on' ? 'text-emerald-700' : 'text-gray-500' ?>">অটো-রিপ্লাই:</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" <?= $mode === 'on' ? 'checked' : '' ?> onchange="window.quickToggleAi(this, <?= (int)$tp['id'] ?>)" class="sr-only peer">
                                <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-purple-600"></div>
                            </label>
                        </div>
                    </div>

                    <!-- AI Configuration Form -->
                    <form onsubmit="window.savePageAiSettings(this, <?= (int)$tp['id'] ?>); return false;" class="space-y-4 text-xs">
                        <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">

                        <!-- Autopilot Order Booking Switch -->
                        <div class="p-3 bg-emerald-50/80 rounded-xl border border-emerald-200 flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-cart-shopping text-emerald-600 text-base"></i>
                                <div>
                                    <span class="font-bold text-emerald-950 block">স্বয়ংক্রিয় অর্ডার বুকিং (Autopilot Order Creation)</span>
                                    <span class="text-[10px] text-emerald-700">কাস্টমার নাম, ফোন ও ঠিকানা দিলে চ্যাট থেকেই রিয়েল অর্ডার তৈরি হবে</span>
                                </div>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" name="auto_order" value="1" <?= $autoOrder ? 'checked' : '' ?> class="sr-only peer">
                                <div class="w-8 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-emerald-600"></div>
                            </label>
                        </div>

                        <!-- VIP Dual Training Engine & Hero Product Isolation -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="training_mode_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">ট্রেনিং মোড</label>
                                <select id="training_mode_<?= (int)$tp['id'] ?>" name="training_mode" class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 font-medium">
                                    <option value="hybrid" <?= $trainingMode === 'hybrid' ? 'selected' : '' ?>>💎 হাইব্রিড VIP (ম্যানুয়াল + এমপ্লয়ি লার্নিং)</option>
                                    <option value="manual" <?= $trainingMode === 'manual' ? 'selected' : '' ?>>✍️ শুধুমাত্র ম্যানুয়াল ট্রেনিং</option>
                                    <option value="auto_learning" <?= $trainingMode === 'auto_learning' ? 'selected' : '' ?>>🧠 শুধুমাত্র অটো-লার্নিং মোড</option>
                                </select>
                            </div>
                            <div>
                                <label for="hero_product_ids_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">হিরো প্রোডাক্ট লক (পেজের ১-২টি পণ্য)</label>
                                <select id="hero_product_ids_<?= (int)$tp['id'] ?>" name="hero_product_ids[]" multiple size="2" class="w-full bg-gray-50 border border-gray-300 rounded-lg p-1.5 font-medium text-[11px]">
                                    <?php foreach ($allProducts as $p): ?>
                                        <option value="<?= (int)$p['id'] ?>" <?= in_array((int)$p['id'], $heroIds) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($p['product_name']) ?> (৳<?= number_format($p['price']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- 1-Click Auto-Learning From Employee Chats -->
                        <div class="p-3 bg-indigo-50/70 rounded-xl border border-indigo-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-graduation-cap text-indigo-600 text-base"></i>
                                    <div>
                                        <span class="font-bold text-indigo-950 block">কর্মীদের সফল চ্যাট থেকে সেলফ-লার্নিং ব্রেইন</span>
                                        <span class="text-[10px] text-indigo-700">এমপ্লয়িরা কীভাবে কাস্টমারকে বুঝায় ও ছবি দেখে রিপ্লাই দেয় তা এআই শেখে</span>
                                    </div>
                                </div>
                                <button type="button" onclick="window.runAiAutoLearning(<?= (int)$tp['id'] ?>)" id="btn-learn-<?= (int)$tp['id'] ?>" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg shadow-xs transition flex items-center gap-1.5 text-[11px]">
                                    <i class="fa-solid fa-brain"></i> অটো-লার্ন রান করুন
                                </button>
                            </div>
                            <?php if (!empty($autoLearned)): ?>
                                <div class="pt-1 border-t border-indigo-100 text-[10px] text-indigo-900" id="box-learned-<?= (int)$tp['id'] ?>">
                                    <span class="font-semibold text-indigo-950">সর্বশেষ লার্নিং: <?= htmlspecialchars($lastLearnedAt ?: 'সম্পন্ন') ?></span>
                                    <div class="mt-1 p-2 bg-white rounded border border-indigo-200 max-h-24 overflow-y-auto whitespace-pre-line text-gray-700 leading-relaxed font-sans"><?= htmlspecialchars(mb_substr($autoLearned, 0, 300)) ?>...</div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Time Schedule System -->
                        <div class="p-3 bg-purple-50/70 rounded-xl border border-purple-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2"><i class="fa-solid fa-moon text-purple-600 text-base"></i><span class="font-bold text-purple-900 block">নাইট শিফট ও টাইম শিডিউল (অটো-অন / অফ)</span></div>
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="schedule_enabled" value="1" <?= $schedEnabled ? 'checked' : '' ?> class="sr-only peer">
                                    <div class="w-8 h-4 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-purple-600"></div>
                                </label>
                            </div>
                            <div class="grid grid-cols-2 gap-3 pt-1 border-t border-purple-100">
                                <div><label for="sched_start_<?= (int)$tp['id'] ?>" class="block text-[11px] font-semibold text-purple-900 mb-1">শুরুর সময়:</label><input type="time" id="sched_start_<?= (int)$tp['id'] ?>" name="schedule_start" value="<?= htmlspecialchars($schedStart) ?>" class="w-full bg-white border border-purple-200 rounded-lg p-1.5 font-mono text-purple-900"></div>
                                <div><label for="sched_end_<?= (int)$tp['id'] ?>" class="block text-[11px] font-semibold text-purple-900 mb-1">শেষের সময়:</label><input type="time" id="sched_end_<?= (int)$tp['id'] ?>" name="schedule_end" value="<?= htmlspecialchars($schedEnd) ?>" class="w-full bg-white border border-purple-200 rounded-lg p-1.5 font-mono text-purple-900"></div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="model_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">এআই মডেল</label>
                                <select id="model_<?= (int)$tp['id'] ?>" name="model" class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 font-medium">
                                    <option value="gemini-1.5-flash" <?= $model === 'gemini-1.5-flash' ? 'selected' : '' ?>>Google Gemini 1.5 Flash (Super Fast)</option>
                                    <option value="gemini-2.0-flash" <?= $model === 'gemini-2.0-flash' ? 'selected' : '' ?>>Google Gemini 2.0 Flash</option>
                                    <option value="gemini-1.5-pro" <?= $model === 'gemini-1.5-pro' ? 'selected' : '' ?>>Google Gemini 1.5 Pro (Advanced)</option>
                                </select>
                            </div>
                            <div>
                                <label for="persona_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">এআই ব্যক্তিত্ব ও টোন (Persona)</label>
                                <input type="text" id="persona_<?= (int)$tp['id'] ?>" name="persona" value="<?= htmlspecialchars($persona) ?>" class="w-full border border-gray-300 rounded-lg p-2">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="delivery_inside_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">ঢাকার ভেতর ডেলিভারি চার্জ (৳)</label>
                                <input type="number" id="delivery_inside_<?= (int)$tp['id'] ?>" name="delivery_inside" value="<?= htmlspecialchars((string)$delInside) ?>" class="w-full border border-gray-300 rounded-lg p-2 font-mono">
                            </div>
                            <div>
                                <label for="delivery_outside_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">ঢাকার বাইরে ডেলিভারি চার্জ (৳)</label>
                                <input type="number" id="delivery_outside_<?= (int)$tp['id'] ?>" name="delivery_outside" value="<?= htmlspecialchars((string)$delOutside) ?>" class="w-full border border-gray-300 rounded-lg p-2 font-mono">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="kb_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">ম্যানুয়াল শপ নির্দেশিকা ও পলিসি</label>
                                <textarea id="kb_<?= (int)$tp['id'] ?>" name="knowledge_base" rows="2" placeholder="যেমন: ১০০% অরিজিনাল, চেক করে নেয়ার সুবিধা।" class="w-full border border-gray-300 rounded-lg p-2"><?= htmlspecialchars($kb) ?></textarea>
                            </div>
                            <div>
                                <label for="playbook_<?= (int)$tp['id'] ?>" class="block font-semibold text-gray-700 mb-1">ভিআইপি সেলস প্লেবুক (আপত্তি সমাধান)</label>
                                <textarea id="playbook_<?= (int)$tp['id'] ?>" name="sales_playbook" rows="2" placeholder="যেমন: দাম বেশি বললে কোয়ালিটি বুঝিয়ে সেল ক্লোজ করা।" class="w-full border border-gray-300 rounded-lg p-2"><?= htmlspecialchars($salesPlaybook) ?></textarea>
                            </div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="submit" class="px-5 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-lg shadow-sm transition flex items-center gap-1.5">
                                <i class="fa-solid fa-floppy-disk"></i> পেজ AI সেটিংস সেভ করুন
                            </button>
                        </div>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/fb_ai_simulator_card.php'; ?>
</div>
