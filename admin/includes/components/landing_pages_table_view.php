<?php
declare(strict_types=1);

/**
 * Landing Pages Table View Component
 * Renders luxury header, Media/Create buttons, and Dual-View (mobile cards + desktop table).
 *
 * FAANG Modular Architecture - khajurabazar.store
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */
?>
<?php
// Pixel-mismatch warning (display only; assignment is never changed here):
// detect product groups from the page filename and from each assigned
// tracking-profile name; warn when both sides clearly name different
// products (e.g. diaper page -> hair-oil pixel).
if (!function_exists('lander_lp_product_groups')) {
    function lander_lp_product_groups(string $text): array
    {
        $t = mb_strtolower($text, 'UTF-8');
        $groups = [
            'ডায়াপার' => ['diaper', 'ডায়াপার'],
            'কাঁথা' => ['katha', 'কাঁথা'],
            'বালিশ' => ['pillow', 'pellow', 'balish', 'বালিশ', 'সরিষা'],
            'বেডশিট' => ['bedsheet', 'bed-shit', 'bed_sheet', 'বেডশিট'],
            'হেয়ার অয়েল' => ['hair', 'হেয়ার'],
            'পাইলস' => ['piles', 'পাইলস'],
            'প্রোটিন' => ['protein', 'প্রোটিন'],
            'অ্যালার্জি' => ['allergy', 'অ্যালার্জি'],
            'হেড গার্ড' => ['head-guard', 'head_guard', 'headguard', 'হেড গার্ড'],
            'খেলনা' => ['toy', 'খেলনা'],
        ];
        $found = [];
        foreach ($groups as $label => $keywords) {
            foreach ($keywords as $kw) {
                if (mb_strpos($t, $kw) !== false) { $found[] = $label; break; }
            }
        }
        return $found;
    }
    function lander_lp_pixel_mismatch(string $file, array $profileList): ?string
    {
        $pageGroups = lander_lp_product_groups($file);
        if (!$pageGroups) return null;
        foreach ($profileList as $tp) {
            $profileGroups = lander_lp_product_groups((string)($tp['profile_name'] ?? ''));
            if ($profileGroups && !array_intersect($pageGroups, $profileGroups)) {
                return 'পেজটি ' . implode('/', $pageGroups) . ' পণ্যের, কিন্তু পিক্সেল “' . (string)$tp['profile_name'] . '” (' . implode('/', $profileGroups) . ') — ভুল পিক্সেল কিনা যাচাই করুন';
            }
        }
        return null;
    }
}
?>

<div class="space-y-5 max-w-7xl mx-auto pb-20 sm:pb-12">
    <?php require __DIR__ . '/landing_pages_header_banner.php'; ?>

    <?php if (empty($landingPages)): ?>
        <div class="rounded-2xl bg-white border border-slate-200 p-12 text-center text-sm text-slate-500 shadow-xs">
            <i class="fa-solid fa-file-circle-plus text-3xl text-slate-300 mb-2 block"></i>
            কোনো ল্যান্ডিং পেজ পাওয়া যায়নি। নতুন পেজ তৈরি করতে "নতুন ফানেল তৈরি" বাটনে ক্লিক করুন।
        </div>
    <?php else: 
        $trackingProfilesById = array_column($trackingProfiles, null, 'id');
    ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="relative flex-1 sm:max-w-md">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" id="landingSearchInput" placeholder="ল্যান্ডিং পেজ, ফানেল বা স্টাফের নাম দিয়ে খুঁজুন..." class="w-full pl-9 pr-3 py-2 text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
            </div>
            <span id="landingSearchCount" class="text-[11px] font-bold text-slate-500 shrink-0 whitespace-nowrap">মোট <?= count($landingPages) ?>টি ফানেল</span>
        </div>
        <script>document.getElementById('landingSearchInput')?.addEventListener('input',function(){var q=this.value.trim().toLowerCase(),n=0;document.querySelectorAll('.lp-table-row').forEach(function(r){var ok=!q||r.textContent.toLowerCase().includes(q);r.style.display=ok?'':'none';if(ok)n++;});document.querySelectorAll('.lp-card-item').forEach(function(c){c.style.display=!q||c.textContent.toLowerCase().includes(q)?'':'none';});var cnt=document.getElementById('landingSearchCount');if(cnt)cnt.textContent=q?(n+'টি পাওয়া গেছে'):'মোট <?= count($landingPages) ?>টি ফানেল';});</script>
        <!-- 2. Dual-View: Mobile & Tablet Landing Page Cards Container (grid lg:hidden) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:hidden gap-3">
            <?php foreach ($landingPages as $file):
                $trackingData = $trackingAssignments[$file] ?? [];
                $trackingDisabled = !empty($trackingData['disable_tracking']);
                $rawPids = !empty($trackingData['tracking_profile_ids']) ? (string)$trackingData['tracking_profile_ids'] : (string)($trackingData['tracking_profile_id'] ?? '');
                $assignedProfileIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawPids)))));
                $assignedProfileList = array_values(array_filter(array_map(static fn($pid) => $trackingProfilesById[$pid] ?? null, $assignedProfileIds)));
                $assignedStaffList = $employeeAssignments[$file] ?? [];
                $assignedStaffIds = array_column($assignedStaffList, 'id');
                $pixelMismatch = lander_lp_pixel_mismatch($file, $assignedProfileList);
                $checkoutMissing = empty($checkoutAssignments[$file]);
                $safeFileKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $file);
            ?>
                <div class="lp-card-item bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-6 h-6 rounded-lg bg-orange-50 text-orange-700 font-mono font-black text-xs flex items-center justify-center shrink-0 border border-orange-200">
                                <i class="fa-solid fa-file-lines text-[11px]"></i>
                            </span>
                            <span class="font-bold text-xs text-slate-900 truncate" title="<?= htmlspecialchars($file) ?>">
                                <?= htmlspecialchars($file) ?>
                            </span>
                        </div>
                        <a href="<?= htmlspecialchars((isset($storefrontUrl) ? rtrim((string)$storefrontUrl, '/') : '..') . '/landing/' . urlencode($file)) ?>" target="_blank" class="text-orange-600 hover:text-orange-700 text-xs shrink-0 p-1" title="লাইভ পেজ দেখুন">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                    </div>

                    <!-- Assigned Staff Section -->
                    <div class="bg-slate-50/80 p-3 rounded-xl border border-slate-100 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold text-slate-600 flex items-center gap-1">
                                <i class="fa-solid fa-user-tie text-orange-500"></i> নিয়োজিত কর্মী:
                            </span>
                            <button type="button"
                                    class="assign-staff-btn inline-flex items-center gap-1 px-2 py-0.5 text-[11px] font-bold rounded-lg bg-orange-100/70 text-orange-800 hover:bg-orange-200 transition cursor-pointer"
                                    data-filename="<?= htmlspecialchars($file) ?>"
                                    data-assigned-ids="<?= htmlspecialchars(json_encode($assignedStaffIds)) ?>">
                                <i class="fa-solid fa-users text-[10px]"></i>
                                <span class="btn-staff-label"><?= !empty($assignedStaffList) ? 'পরিবর্তন (' . count($assignedStaffList) . ')' : '+ এসাইন' ?></span>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 staff-badges-box" data-file-key="<?= $safeFileKey ?>">
                            <?php if (!empty($assignedStaffList)): ?>
                                <?php foreach ($assignedStaffList as $staff): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                        <i class="fa-solid fa-user-check text-[9px] text-emerald-600"></i>
                                        <?= htmlspecialchars($staff['name']) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-[11px] text-slate-400 italic no-staff-label">কেউ অ্যাসাইন নেই</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Config Selectors: Checkout & Multi-Pixel Tracking -->
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <label for="m_co_<?= $safeFileKey ?>" class="block text-[10px] font-bold text-slate-500 mb-0.5">চেকআউট প্রোফাইল</label>
                            <select id="m_co_<?= $safeFileKey ?>" data-filename="<?= htmlspecialchars($file) ?>"
                                    aria-label="<?= htmlspecialchars($file) ?> চেকআউট প্রোফাইল"
                                    class="checkout-assign-select border border-slate-300 rounded-xl px-2 py-1.5 w-full text-[11px] font-semibold bg-white focus:ring-1 focus:ring-orange-500">
                                <option value="0">-- None (প্রোফাইল নেই ⚠️) --</option>
                                <?php foreach ($checkoutProfiles as $profile): ?>
                                    <option value="<?= $profile['id'] ?>" <?= (isset($checkoutAssignments[$file]) && $checkoutAssignments[$file] == $profile['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($profile['profile_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <span class="block text-[10px] font-bold text-slate-500">পিক্সেল ট্র্যাকিং</span>
                                <button type="button"
                                        class="assign-tracking-btn inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded-lg bg-blue-50 text-blue-800 hover:bg-blue-100 border border-blue-200 transition cursor-pointer"
                                        data-filename="<?= htmlspecialchars($file) ?>"
                                        data-assigned-ids="<?= htmlspecialchars(json_encode($assignedProfileIds)) ?>">
                                    <i class="fa-solid fa-bullseye text-[9px] text-blue-600"></i>
                                    <span class="btn-tracking-label"><?= !empty($assignedProfileList) ? 'পিক্সেল (' . count($assignedProfileList) . ')' : '+ পিক্সেল' ?></span>
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center gap-1 tracking-badges-box" data-file-key="<?= $safeFileKey ?>">
                                <?php if (!empty($assignedProfileList)): ?>
                                    <?php foreach ($assignedProfileList as $tp): 
                                        $cfg = json_decode((string)($tp['platform_config'] ?? '{}'), true) ?: [];
                                    ?>
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200" title="<?= htmlspecialchars($tp['profile_name']) ?>">
                                            <?php if (!empty($cfg['meta']['enabled'])): ?><i class="fa-brands fa-facebook text-[8px] text-blue-600"></i><?php endif; ?>
                                            <?php if (!empty($cfg['tiktok']['enabled'])): ?><i class="fa-brands fa-tiktok text-[8px] text-slate-800"></i><?php endif; ?>
                                            <?php if (!empty($cfg['google']['enabled'])): ?><i class="fa-brands fa-google text-[8px] text-amber-600"></i><?php endif; ?>
                                            <span class="truncate max-w-[100px]"><?= htmlspecialchars($tp['profile_name']) ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="text-[10px] text-slate-400 italic no-tracking-label">কোনো পিক্সেল নেই</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($pixelMismatch || $checkoutMissing): ?>
                    <div class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-900 space-y-0.5">
                        <?php if ($pixelMismatch): ?><div>⚠️ <?= htmlspecialchars($pixelMismatch) ?></div><?php endif; ?>
                        <?php if ($checkoutMissing): ?><div>⚠️ চেকআউট প্রোফাইল None — ডেলিভারি চার্জ/অফার ঠিকমতো আসবে না, প্রোফাইল বসান</div><?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Action Dock -->
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" aria-label="<?= htmlspecialchars($file) ?> পিক্সেল ট্র্যাকিং সুইচ" class="sr-only peer tracking-toggle" data-filename="<?= htmlspecialchars($file) ?>" <?= !$trackingDisabled ? 'checked' : '' ?>>
                            <div class="w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                            <span class="ml-2 text-[10px] font-bold text-slate-600 status-text"><?= !$trackingDisabled ? 'Pixel On' : 'Pixel Off' ?></span>
                        </label>
                        <div class="flex items-center gap-1.5">
                            <button type="button" data-preview-file="<?= htmlspecialchars($file) ?>" data-preview-url="../landing/<?= urlencode($file) ?>" class="phone-preview-trigger px-2.5 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold border border-orange-200 transition active:scale-95 cursor-pointer" title="মোবাইল ফ্রেম প্রিভিউ">
                                <i class="fa-solid fa-mobile-screen-button"></i>
                            </button>
                            <button type="button" data-copy-url="<?= htmlspecialchars((isset($storefrontUrl) ? rtrim((string)$storefrontUrl, '/') : '..') . '/landing/' . urlencode($file)) ?>" class="copy-link-btn px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200 transition active:scale-95 cursor-pointer" title="অ্যাড লিংক কপি">
                                <i class="fa-solid fa-link text-emerald-600"></i>
                            </button>
                            <button type="button" data-rename-file="<?= htmlspecialchars($file) ?>" class="rename-page-btn px-2.5 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200 transition active:scale-95 cursor-pointer" title="রিনেম">
                                <i class="fa-solid fa-pen-nib text-amber-600"></i>
                            </button>
                            <a href="edit_landing_page.php?page=<?= urlencode($file) ?>&mode=edit" class="px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition active:scale-95" title="এডিট পেজ">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </a>
                            <button type="button" data-duplicate-file="<?= htmlspecialchars($file) ?>" class="duplicate-page-btn px-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition active:scale-95 cursor-pointer" title="ডুপ্লিকেট">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                            <button type="button" class="delete-btn px-2 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold transition active:scale-95 cursor-pointer" data-file="<?= htmlspecialchars($file) ?>" title="ডিলিট">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 3. Dual-View: Desktop Table Container (hidden lg:block) -->
        <div class="hidden lg:block rounded-2xl bg-white border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-slate-700">
                    <thead class="bg-slate-50 text-slate-600 uppercase font-black tracking-wider border-b border-slate-200 text-[10px]">
                        <tr>
                            <th class="px-1.5 py-2.5 w-6 text-center">#</th>
                            <th class="px-1.5 py-2.5">ফাইল / ফানেল</th>
                            <th class="px-1.5 py-2.5">চেকআউট প্রোফাইল</th>
                            <th class="px-1.5 py-2.5">পিক্সেল</th>
                            <th class="px-1.5 py-2.5">স্টাফ</th>
                            <th class="px-1.5 py-2.5 text-center">স্ট্যাটাস</th>
                            <th class="px-1.5 py-2.5 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <?php $i = 1; foreach ($landingPages as $file): 
                            $trackingData = $trackingAssignments[$file] ?? [];
                            $trackingDisabled = !empty($trackingData['disable_tracking']);
                            $rawPids = !empty($trackingData['tracking_profile_ids']) ? (string)$trackingData['tracking_profile_ids'] : (string)($trackingData['tracking_profile_id'] ?? '');
                            $assignedProfileIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawPids)))));
                            $assignedProfileList = array_values(array_filter(array_map(static fn($pid) => $trackingProfilesById[$pid] ?? null, $assignedProfileIds)));
                            $assignedStaffList = $employeeAssignments[$file] ?? [];
                            $assignedStaffIds = array_column($assignedStaffList, 'id');
                $pixelMismatch = lander_lp_pixel_mismatch($file, $assignedProfileList);
                $checkoutMissing = empty($checkoutAssignments[$file]);
                            $safeFileKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $file);
                        ?>
                            <tr class="lp-table-row hover:bg-orange-50/30 transition">
                                <td class="px-2 py-2.5 font-bold text-slate-400 text-center"><?= $i++; ?></td>
                                <td class="px-2 py-2.5 font-bold text-slate-900 max-w-[130px] xl:max-w-[190px] 2xl:max-w-[240px]"><span class="block truncate" title="<?= htmlspecialchars($file) ?>"><?= htmlspecialchars($file) ?></span><?php if ($pixelMismatch): ?><span class="block text-[9.5px] font-bold text-amber-700 whitespace-normal mt-0.5">⚠️ <?= htmlspecialchars($pixelMismatch) ?></span><?php endif; ?><?php if ($checkoutMissing): ?><span class="block text-[9.5px] font-bold text-amber-700 whitespace-normal mt-0.5">⚠️ চেকআউট প্রোফাইল None — প্রোফাইল বসান</span><?php endif; ?></td>
                                <td class="px-1.5 py-2.5">
                                    <select id="d_co_<?= $safeFileKey ?>" data-filename="<?= htmlspecialchars($file) ?>"
                                            aria-label="<?= htmlspecialchars($file) ?> চেকআউট প্রোফাইল"
                                            class="checkout-assign-select w-full min-w-[160px] xl:min-w-[210px] max-w-[260px] border border-slate-300 rounded-lg px-2 py-1.5 text-[11px] font-semibold focus:ring-1 focus:ring-orange-500">
                                        <option value="0">-- None (প্রোফাইল নেই ⚠️) --</option>
                                        <?php foreach ($checkoutProfiles as $profile): ?>
                                            <option value="<?= $profile['id'] ?>" <?= (isset($checkoutAssignments[$file]) && $checkoutAssignments[$file] == $profile['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($profile['profile_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="px-1.5 py-2.5 min-w-[120px] xl:min-w-[160px]" id="tracking-col-<?= $safeFileKey ?>">
                                    <div class="flex flex-wrap items-center gap-1 mb-1 tracking-badges-box" data-file-key="<?= $safeFileKey ?>">
                                        <?php if (!empty($assignedProfileList)): ?>
                                            <?php foreach ($assignedProfileList as $tp): 
                                                $cfg = json_decode((string)($tp['platform_config'] ?? '{}'), true) ?: [];
                                            ?>
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[9.5px] font-bold bg-blue-50 text-blue-800 border border-blue-200" title="<?= htmlspecialchars($tp['profile_name']) ?>">
                                                    <?php if (!empty($cfg['meta']['enabled'])): ?><i class="fa-brands fa-facebook text-[8px] text-blue-600"></i><?php endif; ?>
                                                    <?php if (!empty($cfg['tiktok']['enabled'])): ?><i class="fa-brands fa-tiktok text-[8px] text-slate-800"></i><?php endif; ?>
                                                    <?php if (!empty($cfg['google']['enabled'])): ?><i class="fa-brands fa-google text-[8px] text-amber-600"></i><?php endif; ?>
                                                    <span class="truncate" style="max-width: 72px;"><?= htmlspecialchars($tp['profile_name']) ?></span>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-[10.5px] text-slate-400 italic no-tracking-label">নেই</span>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button"
                                            class="assign-tracking-btn inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded-lg bg-blue-50 text-blue-800 hover:bg-blue-100 border border-blue-200 transition cursor-pointer whitespace-nowrap"
                                            data-filename="<?= htmlspecialchars($file) ?>"
                                            data-assigned-ids="<?= htmlspecialchars(json_encode($assignedProfileIds)) ?>">
                                        <i class="fa-solid fa-bullseye text-[9px] text-blue-600"></i>
                                        <span class="btn-tracking-label"><?= !empty($assignedProfileList) ? 'পিক্সেল (' . count($assignedProfileList) . ')' : '+ পিক্সেল' ?></span>
                                    </button>
                                </td>
                                <td class="px-1.5 py-2.5" id="staff-col-<?= $safeFileKey ?>" style="max-width: 95px;">
                                    <div class="flex flex-wrap items-center gap-1 mb-1 staff-badges-box" data-file-key="<?= $safeFileKey ?>">
                                        <?php if (!empty($assignedStaffList)): ?>
                                            <?php foreach ($assignedStaffList as $staff): ?>
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 truncate" style="max-width: 85px;">
                                                    <i class="fa-solid fa-user-check text-[8.5px] text-emerald-600 shrink-0"></i>
                                                    <span class="truncate"><?= htmlspecialchars($staff['name']) ?></span>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-[10.5px] text-slate-400 italic no-staff-label">কেউ নেই</span>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button"
                                            class="assign-staff-btn inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded-lg bg-orange-50 text-orange-800 hover:bg-orange-100 border border-orange-200 transition whitespace-nowrap"
                                            data-filename="<?= htmlspecialchars($file) ?>"
                                            data-assigned-ids="<?= htmlspecialchars(json_encode($assignedStaffIds)) ?>">
                                        <i class="fa-solid fa-users text-[9px]"></i>
                                        <span class="btn-staff-label"><?= !empty($assignedStaffList) ? 'স্টাফ (' . count($assignedStaffList) . ')' : '+ স্টাফ' ?></span>
                                    </button>
                                </td>
                                <td class="px-1.5 py-2.5 text-center whitespace-nowrap">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <input type="checkbox" aria-label="<?= htmlspecialchars($file) ?> পিক্সেল ট্র্যাকিং সুইচ" class="sr-only peer tracking-toggle" data-filename="<?= htmlspecialchars($file) ?>" <?= !$trackingDisabled ? 'checked' : '' ?>>
                                        <div class="w-8 h-4 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-emerald-500"></div>
                                        <span class="ml-1 text-[9.5px] font-bold text-slate-600 status-text"><?= !$trackingDisabled ? 'Active' : 'Off' ?></span>
                                    </label>
                                </td>
                                <td class="px-1.5 py-2.5 text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-1 ml-auto" style="max-width: 110px;">
                                        <button type="button" data-preview-file="<?= htmlspecialchars($file) ?>" data-preview-url="../landing/<?= urlencode($file) ?>" class="phone-preview-trigger px-1.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-800 text-[10.5px] font-bold border border-orange-200 transition active:scale-95 cursor-pointer" title="মোবাইল ফ্রেম প্রিভিউ">
                                            <i class="fa-solid fa-mobile-screen-button"></i>
                                        </button>
                                        <button type="button" data-copy-url="<?= htmlspecialchars((isset($storefrontUrl) ? rtrim((string)$storefrontUrl, '/') : '..') . '/landing/' . urlencode($file)) ?>" class="copy-link-btn px-1.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[10.5px] font-bold border border-emerald-200 transition active:scale-95 cursor-pointer" title="অ্যাড লিংক কপি">
                                            <i class="fa-solid fa-link text-emerald-600"></i>
                                        </button>
                                        <button type="button" data-rename-file="<?= htmlspecialchars($file) ?>" class="rename-page-btn px-1.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 text-[10.5px] font-bold border border-amber-300 transition active:scale-95 cursor-pointer inline-flex items-center gap-0.5" title="নাম পরিবর্তন">
                                            <i class="fa-solid fa-pen-nib text-amber-600"></i>
                                        </button>
                                        <button type="button" data-duplicate-file="<?= htmlspecialchars($file) ?>" class="duplicate-page-btn px-1.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10.5px] font-bold transition active:scale-95 cursor-pointer" title="ডুপ্লিকেট">
                                            <i class="fa-regular fa-copy"></i>
                                        </button>
                                        <a href="<?= htmlspecialchars((isset($storefrontUrl) ? rtrim((string)$storefrontUrl, '/') : '..') . '/landing/' . urlencode($file)) ?>" target="_blank" class="p-1 text-slate-400 hover:text-orange-600 transition" title="ওপেন নিউ ট্যাব">
                                            <i class="fas fa-external-link-alt text-[10.5px]"></i>
                                        </a>
                                        <a href="edit_landing_page.php?page=<?= urlencode($file) ?>&mode=edit" class="p-1 text-emerald-600 hover:text-emerald-700 transition" title="এডিট">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="delete-btn p-1 text-rose-500 hover:text-rose-700 transition cursor-pointer" data-file="<?= htmlspecialchars($file) ?>" title="ডিলিট">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
