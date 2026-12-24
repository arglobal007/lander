<?php
declare(strict_types=1);

/**
 * google_campaigns_tab.php - 1-Click Campaign Presets & Copy Generator
 * Strictly modular (< 180 lines, FAANG Rule 3)
 */
?>
<div class="space-y-6" x-data="{ activePreset: 'diaper' }">
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-xs flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h2 class="text-base font-bold text-gray-900">হাই-কনভার্সন ক্যাম্পেইন ও বুস্ট টেমপ্লেট</h2>
            <p class="text-xs text-gray-500 font-anek">
                নিচে থেকে প্রোডাক্ট নির্বাচন করুন এবং এক ক্লিকে হাই-ইনটেন্ট কি-ওয়ার্ড ও রেসপনসিভ অ্যাড কপি সংগ্রহ করে ক্যাম্পেইনে বসিয়ে দিন।
            </p>
        </div>
        <div class="inline-flex rounded-lg border border-gray-200 p-1 bg-gray-50 text-xs font-bold">
            <button @click="activePreset = 'diaper'" :class="activePreset === 'diaper' ? 'bg-white shadow-xs text-blue-600' : 'text-gray-600'" class="px-3 py-1.5 rounded-md transition">
                বেবি ডায়াপার
            </button>
            <button @click="activePreset = 'pillow'" :class="activePreset === 'pillow' ? 'bg-white shadow-xs text-blue-600' : 'text-gray-600'" class="px-3 py-1.5 rounded-md transition">
                সরিষার বালিশ
            </button>
            <button @click="activePreset = 'katha'" :class="activePreset === 'katha' ? 'bg-white shadow-xs text-blue-600' : 'text-gray-600'" class="px-3 py-1.5 rounded-md transition">
                নকশী কাঁথা
            </button>
        </div>
    </div>

    <?php foreach ($campaignPresets as $key => $preset): ?>
        <div x-show="activePreset === '<?php echo $key; ?>'" class="space-y-4" style="display: <?php echo $key === 'diaper' ? 'block' : 'none'; ?>;">
            <div class="bg-blue-50/60 border border-blue-200 rounded-xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                <div>
                    <div class="font-bold text-blue-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-bullseye text-blue-600"></i> <?php echo htmlspecialchars($preset['name']); ?>
                    </div>
                    <div class="text-gray-600 font-mono text-[11px] mt-0.5">
                        টার্গেটেড ল্যান্ডিং পেজ: <a href="<?php echo htmlspecialchars($preset['landing_url']); ?>" target="_blank" class="text-blue-600 underline font-semibold"><?php echo htmlspecialchars($preset['landing_url']); ?></a>
                    </div>
                </div>
                <a href="https://ads.google.com/aw/campaigns/new" target="_blank" class="inline-flex items-center gap-1.5 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold shadow-xs transition">
                    <i class="fa-solid fa-rocket"></i> গুগলে ক্যাম্পেইন খুলুন
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <!-- Target Keywords -->
                <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-2 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-gray-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-magnifying-glass text-emerald-600"></i> হাই-ইনটেন্ট সার্চ কি-ওয়ার্ড (Phrase Match)
                        </span>
                        <button type="button" data-copy="<?php echo htmlspecialchars(implode("\n", $preset['target_keywords']), ENT_QUOTES, 'UTF-8'); ?>" onclick="window.copyGoogleHubText(this)" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1 cursor-pointer">
                            <i class="fa-regular fa-copy"></i> সব কপি
                        </button>
                    </div>
                    <textarea readonly rows="6" class="w-full p-2.5 font-mono text-xs bg-gray-50 border rounded-lg text-gray-800 outline-hidden"><?php echo implode("\n", $preset['target_keywords']); ?></textarea>
                    <p class="text-[11px] text-gray-500 font-anek">💡 এগুলো গুগল সার্চ ক্যাম্পেইনের "Keywords" বক্সে পেস্ট করবেন।</p>
                </div>

                <!-- Negative Keywords -->
                <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-2 shadow-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-gray-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-ban text-rose-600"></i> নেগেটিভ কি-ওয়ার্ড (টাকা অপচয় রোধে)
                        </span>
                        <button type="button" data-copy="<?php echo htmlspecialchars(implode("\n", $preset['negative_keywords']), ENT_QUOTES, 'UTF-8'); ?>" onclick="window.copyGoogleHubText(this)" class="text-[11px] font-bold text-rose-600 hover:text-rose-800 flex items-center gap-1 cursor-pointer">
                            <i class="fa-regular fa-copy"></i> সব কপি
                        </button>
                    </div>
                    <textarea readonly rows="6" class="w-full p-2.5 font-mono text-xs bg-rose-50/40 border border-rose-200 rounded-lg text-rose-900 outline-hidden"><?php echo implode("\n", $preset['negative_keywords']); ?></textarea>
                    <p class="text-[11px] text-gray-500 font-anek">🛡️ অপ্রয়োজনীয় সার্চ ট্রাফিকের বাজেট অপচয় শূন্যে নামিয়ে আনে।</p>
                </div>
            </div>

            <!-- Ad Copy Headlines & Descriptions -->
            <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3 shadow-xs text-xs">
                <div class="font-bold text-gray-900 flex items-center gap-1.5">
                    <i class="fa-solid fa-pen-fancy text-purple-600"></i> রেসপনসিভ সার্চ অ্যাড কপি (Headlines & Descriptions)
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <div class="font-bold text-gray-700">হেডলাইনস (Headlines - যেকোনো ৩টি দেখাবে):</div>
                        <ul class="space-y-1">
                            <?php foreach ($preset['headlines'] as $hl): ?>
                                <li class="flex items-center justify-between p-2 bg-gray-50 rounded-lg border border-gray-100 text-gray-800 font-medium">
                                    <span><?php echo htmlspecialchars($hl); ?></span>
                                    <button type="button" data-copy="<?php echo htmlspecialchars($hl, ENT_QUOTES, 'UTF-8'); ?>" onclick="window.copyGoogleHubText(this)" class="text-gray-400 hover:text-blue-600 cursor-pointer shrink-0">
                                        <i class="fa-regular fa-copy"></i>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="space-y-1.5">
                        <div class="font-bold text-gray-700">ডেসক্রিপশনস (Descriptions - সর্বোচ্চ কনভার্সন ড্রাইভ করতে):</div>
                        <ul class="space-y-1.5">
                            <?php foreach ($preset['descriptions'] as $desc): ?>
                                <li class="p-2.5 bg-gray-50 rounded-lg border border-gray-100 text-gray-800">
                                    <div class="flex items-start justify-between gap-2">
                                        <span><?php echo htmlspecialchars($desc); ?></span>
                                        <button type="button" data-copy="<?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?>" onclick="window.copyGoogleHubText(this)" class="text-gray-400 hover:text-blue-600 shrink-0 cursor-pointer">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
