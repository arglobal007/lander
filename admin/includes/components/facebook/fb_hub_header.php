<?php
/**
 * fb_hub_header.php - Top Bar with Page Switcher & FAANG KPIs
 * Modeled after Misty Rani Shop's FacebookHubKpis.tsx & FbConnectionStatusBadge.tsx
 * Strict 200-300 lines limit enforced (Global Rule 3).
 */
?>
<div class="space-y-4">
    <!-- Header Title & Page Switcher -->
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-200">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-600 text-white flex items-center justify-center text-xl shadow-md">
                <i class="fa-brands fa-facebook"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    ফেসবুক পেজ কন্ট্রোল হাব
                    <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold <?= !empty($pages) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                        <i class="fa-solid fa-circle text-[8px] mr-1"></i>
                        <?= !empty($pages) ? count($pages) . 'টি পেজ কানেক্টেড' : 'কানেকশন প্রয়োজন' ?>
                    </span>
                </h1>
                <p class="text-xs text-gray-500">পেজের পোস্ট, কমেন্ট মডারেশন, ইনবক্স ও এআই অটোমেশন — মেটা বিজনেস স্যুটের বিকল্প হাব।</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($activeTab) ?>">
                <label for="fb-page-picker" class="text-xs font-semibold text-gray-600">ফিল্টার:</label>
                <select id="fb-page-picker" name="page_id" onchange="this.form.submit()" class="text-xs bg-gray-50 border border-gray-300 rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-blue-500 font-medium">
                    <option value="">-- সকল পেজ (All Pages) --</option>
                    <?php foreach ($pages as $pIdx => $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= ($activePageId === (int)$p['id']) ? 'selected' : '' ?>>
                            <?= sprintf('%02d. %s', $pIdx + 1, htmlspecialchars($p['name'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="fb-emp-picker" name="employee_id" aria-label="কর্মী ফিল্টার" onchange="this.form.submit()" class="text-xs bg-gray-50 border border-gray-300 rounded-lg px-2.5 py-1.5 focus:ring-2 focus:ring-blue-500 font-medium">
                    <option value="">-- সকল কর্মী (All Employees) --</option>
                    <?php foreach ($allEmployees ?? [] as $emp): ?>
                        <option value="<?= (int)$emp['id'] ?>" <?= ($activeEmployeeId === (int)$emp['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($emp['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <button type="button" onclick="MetaTokenManager.openModal()" class="whitespace-nowrap inline-flex items-center gap-1.5 px-3.5 py-2 bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold rounded-xl shadow-2xs border border-orange-200 transition cursor-pointer">
                <i class="fa-solid fa-key text-orange-600"></i> মেটা টোকেন গার্ড
            </button>
            <button type="button" onclick="window.switchFbTab('pages')" class="whitespace-nowrap inline-flex items-center gap-1.5 px-3.5 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-plus"></i> পেজ যোগ করুন
            </button>
        </div>
    </div>

    <!-- 5 KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                <i class="fa-brands fa-facebook"></i>
            </div>
            <div>
                <div class="text-xl font-bold text-gray-900"><?= (int)$kpis['activePages'] ?></div>
                <div class="text-xs text-gray-500 font-medium">সক্রিয় পেজ</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-newspaper"></i>
            </div>
            <div>
                <div class="text-xl font-bold text-gray-900"><?= (int)$kpis['totalPosts'] ?></div>
                <div class="text-xs text-gray-500 font-medium">মোট পোস্ট</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-comments"></i>
            </div>
            <div>
                <div class="text-xl font-bold text-gray-900"><?= (int)$kpis['comments7d'] ?></div>
                <div class="text-xs text-gray-500 font-medium">৭ দিনের কমেন্ট</div>
            </div>
        </div>

        <div class="bg-white p-3 sm:p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-2.5 sm:gap-3 min-w-0">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-base sm:text-lg shrink-0">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div class="min-w-0">
                <div class="text-lg sm:text-xl font-bold text-gray-900"><?= (int)$kpis['pendingComments'] ?></div>
                <div class="text-[11px] sm:text-xs text-gray-500 font-medium leading-tight">অপেক্ষমাণ কমেন্ট</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-message"></i>
            </div>
            <div>
                <div class="text-xl font-bold text-gray-900"><?= (int)$kpis['conversations'] ?></div>
                <div class="text-xs text-gray-500 font-medium">কথোপকথন</div>
            </div>
        </div>
    </div>
</div>
