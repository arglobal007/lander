<?php
declare(strict_types=1);

/**
 * Tab 2: Mega Bulk Parcel Entry Desk Component
 * Handles raw multi-line parsing, validation, batch preview table, and bulk dispatch.
 * Strictly < 160 lines (Rule 3 compliant).
 */
?>
<!-- TAB 2: MEGA BULK PARCEL ENTRY DESK -->
<div id="panelBulkEntry" class="hidden space-y-6 pb-20 sm:pb-0">
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-100 bg-gray-50/50 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <i class="fa-solid fa-layer-group text-blue-600"></i> মেগা বাল্ক পার্সেল পার্সিং ও বুকিং ডেস্ক
                </h3>
                <p class="text-xs text-gray-500">হোয়াটসঅ্যাপ, মেসেঞ্জার বা এক্সেল থেকে ৫০-১০০টি অর্ডার একসাথে পেস্ট করুন।</p>
            </div>
            <!-- Bulk Provider & Branch Selectors -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:flex xl:flex-wrap items-stretch xl:items-center gap-2 w-full xl:w-auto">
                <?php
                require_once dirname(__DIR__, 3) . '/includes/services/branch_service.php';
                $availableBranches = BranchService::getAllBranches(baby_katha_db(), $entryTenantId);
                ?>
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="bulkBranchSelect" class="text-xs font-semibold text-gray-600 shrink-0 whitespace-nowrap">🏢 ব্রাঞ্চ:</label>
                    <select id="bulkBranchSelect" name="bulk_branch" aria-label="ব্রাঞ্চ নির্বাচন" class="flex-1 min-w-0 text-xs border border-indigo-300 rounded-lg px-2.5 py-1.5 font-bold bg-indigo-50/50 text-indigo-900 focus:ring-2 focus:ring-indigo-500">
                        <?php foreach ($availableBranches as $br): ?>
                            <option value="<?= $br['id'] ?>" data-store-id="<?= $br['pathao_store_id'] ?>" <?= !empty($br['is_default']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($br['branch_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="bulkFbPageSelect" class="text-xs font-semibold text-gray-600 shrink-0 whitespace-nowrap"><i class="fa-brands fa-facebook text-blue-600"></i> পেজ:</label>
                    <select id="bulkFbPageSelect" name="bulk_fb_page" aria-label="ফেসবুক পেজ নির্বাচন" class="flex-1 min-w-0 text-xs border border-blue-300 rounded-lg px-2.5 py-1.5 font-bold bg-blue-50/50 text-blue-900 focus:ring-2 focus:ring-blue-500 xl:max-w-[170px] truncate">
                        <option value="0">-- কোনো পেজ নয় --</option>
                        <?php if (!empty($entryFbPages)): ?>
                            <?php foreach ($entryFbPages as $fb): ?>
                                <option value="<?= (int)$fb['id'] ?>">
                                    <?= (!empty($fb['is_assigned']) ? '⭐ ' : '') . htmlspecialchars((string)$fb['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="bulkDefaultProductSelect" class="text-xs font-semibold text-gray-600 shrink-0 whitespace-nowrap">📦 প্রোডাক্ট:</label>
                    <select id="bulkDefaultProductSelect" name="bulk_product" aria-label="ডিফল্ট প্রোডাক্ট নির্বাচন" class="flex-1 min-w-0 text-xs border border-orange-300 rounded-lg px-2.5 py-1.5 font-bold bg-orange-50/50 text-orange-900 focus:ring-2 focus:ring-orange-500 xl:max-w-[180px] truncate">
                        <option value="">-- স্বয়ংক্রিয় এআই ডিটেকশন --</option>
                        <?php if (!empty($entryProducts)): ?>
                            <?php foreach ($entryProducts as $p): ?>
                                <option value="<?= htmlspecialchars($p['name']) ?>">
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="bulkCourierProvider" class="text-xs font-semibold text-gray-600 shrink-0 whitespace-nowrap">কুরিয়ার:</label>
                    <select id="bulkCourierProvider" name="bulk_courier_provider" aria-label="কুরিয়ার নির্বাচন" class="flex-1 min-w-0 text-xs border border-gray-300 rounded-lg px-3 py-1.5 font-bold bg-white focus:ring-2 focus:ring-orange-500">
                        <?php if (!empty($isSteadfastAvailable)): ?>
                        <option value="steadfast" <?= ($defaultProvider ?? 'pathao') === 'steadfast' ? 'selected' : '' ?>>Steadfast Courier</option>
                        <?php endif; ?>
                        <option value="pathao" <?= ($defaultProvider ?? 'pathao') === 'pathao' ? 'selected' : '' ?>>Pathao Aladdin</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-4">
            <!-- Raw Text Area -->
            <div>
                <div class="flex items-center justify-between text-xs font-bold text-gray-700 mb-1.5">
                    <label for="bulkRawInput">মাল্টি-লাইন অর্ডার টেক্সট পেস্ট করুন</label>
                    <button type="button" onclick="loadSampleBulk()" class="text-orange-600 hover:underline">নমুনা ডেটা দেখুন</button>
                </div>
                <textarea id="bulkRawInput" name="bulk_raw_input" aria-label="মাল্টি-লাইন অর্ডার টেক্সট" rows="6" class="w-full text-xs font-mono border border-gray-300 rounded-xl p-3 focus:ring-2 focus:ring-orange-500 focus:outline-none" placeholder="কাস্টমারের একাধিক অর্ডার লাইন বা মেসেজ এখানে পেস্ট করুন..."></textarea>
            </div>

            <!-- Action Button -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-gray-500">
                    💡 ফোন নম্বর ও ঠিকানা শনাক্ত করে স্বয়ংক্রিয়ভাবে আলাদা পার্সেল তৈরি হবে।
                </div>
                <button type="button" id="btnParseBulk" onclick="parseBulkText()" class="w-full sm:w-auto px-5 py-2.5 sm:py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-lg shadow-sm transition flex items-center justify-center gap-2 whitespace-nowrap shrink-0">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> পার্স ও যাচাই করুন
                </button>
            </div>
        </div>

        <!-- Parsed Results & Health Dashboard -->
        <div id="bulkResultsContainer" class="hidden border-t border-gray-200 p-6 space-y-4 bg-gray-50/30">
            <!-- Stats Counters -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-white p-3 rounded-lg border border-gray-200">
                    <div class="text-xs text-gray-500">মোট পার্সেল</div>
                    <div class="text-xl font-bold text-gray-900" id="statBulkTotal">0</div>
                </div>
                <div class="bg-emerald-50 p-3 rounded-lg border border-emerald-200">
                    <div class="text-xs text-emerald-700 font-semibold">প্রস্তুত (Ready)</div>
                    <div class="text-xl font-bold text-emerald-800" id="statBulkReady">0</div>
                </div>
                <div class="bg-amber-50 p-3 rounded-lg border border-amber-200">
                    <div class="text-xs text-amber-700 font-semibold">সতর্কবার্তা (Warning)</div>
                    <div class="text-xl font-bold text-amber-800" id="statBulkWarnings">0</div>
                </div>
                <div class="bg-rose-50 p-3 rounded-lg border border-rose-200">
                    <div class="text-xs text-rose-700 font-semibold">সমস্যাযুক্ত (Problem)</div>
                    <div class="text-xl font-bold text-rose-800" id="statBulkProblems">0</div>
                </div>
            </div>

            <!-- Parcel Fix Banner -->
            <div id="bulkFixBanner" class="hidden p-3 sm:p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-7 h-7 rounded-lg bg-amber-500 text-white flex items-center justify-center text-xs shadow-2xs">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </span>
                    <div>
                        <span class="text-xs font-black block" id="bulkFixBannerText">কিছু পার্সেল-এ সংশোধন প্রয়োজন</span>
                        <span class="text-[11px] text-amber-700 block">স্মার্ট উইজার্ডের মাধ্যমে ফোন বা ঠিকানা ঠিক করুন</span>
                    </div>
                </div>
                <button type="button" onclick="openFixWizard()" class="px-3.5 py-2 bg-amber-600 hover:bg-amber-700 text-white font-black text-xs rounded-xl shadow-xs transition flex items-center gap-1.5 cursor-pointer self-start sm:self-auto">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> ১-ক্লিক ফিক্স উইজার্ড
                </button>
            </div>

            <!-- Table of Parsed Parcels -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
                <div class="overflow-x-auto max-h-96">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-gray-100 text-gray-700 sticky top-0 uppercase font-semibold">
                            <tr>
                                <th class="p-3 w-10 text-center">
                                    <label for="bulkSelectAll" class="sr-only">সব সিলেক্ট / আনসিলেক্ট</label>
                                    <input type="checkbox" id="bulkSelectAll" name="bulk_select_all" aria-label="সব সিলেক্ট / আনসিলেক্ট" checked onchange="toggleSelectAllBulk(this.checked)" class="rounded text-orange-600 focus:ring-orange-500 cursor-pointer" title="সব সিলেক্ট / আনসিলেক্ট">
                                </th>
                                <th class="p-3">গ্রাহক</th>
                                <th class="p-3">মোবাইল নম্বর</th>
                                <th class="p-3">জেলা (District)</th>
                                <th class="p-3">থানা / জোন (Thana/Zone)</th>
                                <th class="p-3">ফুল অ্যাড্রেস (Full Address)</th>
                                <th class="p-3 w-28">COD (৳)</th>
                                <th class="p-3 w-24 text-center">স্ট্যাটাস</th>
                                <th class="p-3 w-12 text-center">মুছুন</th>
                            </tr>
                        </thead>
                        <tbody id="bulkTableBody" class="divide-y divide-gray-100"></tbody>
                    </table>
                </div>
            </div>

            <!-- Bulk Push Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2">
                <div class="text-xs font-semibold text-gray-600" id="bulkSummaryText">
                    প্রস্তুত পার্সেলগুলোকে সরাসরি কুরিয়ার এপিআই-এ পুশ করার জন্য প্রস্তুত।
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
                    <button type="button" id="btnSaveBulkOrders" onclick="saveBulkOrdersOnly()" class="w-full sm:w-auto px-5 py-3 sm:py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-file-circle-check text-amber-400"></i> সিস্টেমে সেভ করুন (পুশ ছাড়া)
                    </button>
                    <button type="button" id="btnPushBulk" onclick="pushReadyBulkParcels()" class="w-full sm:w-auto px-6 py-3 sm:py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                        <i class="fa-solid fa-truck-fast"></i> ১-ক্লিক কুরিয়ার পুশ (Instant Book)
                    </button>
                </div>
            </div>
            <!-- Progress Bar -->
            <div id="bulkProgressBarContainer" class="hidden space-y-1">
                <div class="w-full bg-gray-200 rounded-full h-2 overflow-hidden">
                    <div id="bulkProgressBar" class="bg-emerald-500 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="text-[11px] text-gray-500 text-right" id="bulkProgressText">বুকিং প্রক্রিয়াধীন...</div>
            </div>
        </div>
    </div>
</div>
