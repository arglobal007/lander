<?php
declare(strict_types=1);

/**
 * Shared Continuous Mega-Paste & Single Quick Entry View Component
 * Supports Auto-Separator Gaps, Employee Assignment, Product & Status Presets.
 * Strictly < 250 lines (FAANG modular architecture).
 * @version 2.3.0
 */
$products = $wizardOptions['products'] ?? [];
$landingPages = $wizardOptions['landing_pages'] ?? [];
$employees = $wizardOptions['employees'] ?? [];
$fbPages = $wizardOptions['fb_pages'] ?? [];
$branches = $wizardOptions['branches'] ?? [];
$activeTenantId = (int)($wizardOptions['active_tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1));
require_once dirname(__DIR__) . '/helpers/bd_locations_helper.php';
$wizardDistrictsMap = function_exists('bd_get_district_thanas') ? bd_get_district_thanas() : [];
$wizardDistricts = array_keys($wizardDistrictsMap);
?>
<script>
window._wizardDistrictsMap = <?php echo json_encode($wizardDistrictsMap, JSON_UNESCAPED_UNICODE); ?>;
window._wizardProducts = <?php echo json_encode($products, JSON_UNESCAPED_UNICODE); ?>;
</script>
<div class="max-w-7xl mx-auto space-y-5" id="bulkWizardRoot" data-api="<?= htmlspecialchars($apiEndpoint) ?>" data-mode="<?= htmlspecialchars($portalMode) ?>">

    <!-- 1. Luxury Header Banner (Dark-Orange & Slate Theme) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-orange-950 to-slate-900 border border-orange-500/30 p-5 sm:p-6 text-white shadow-xl">
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="<?= htmlspecialchars($ordersBackUrl) ?>" class="w-10 h-10 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-200 border border-slate-700 flex items-center justify-center transition active:scale-95 shrink-0" title="অর্ডার লিস্ট">
                    <i class="fa-solid fa-arrow-left text-sm"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black tracking-tight text-white">মেগা বাল্ক এন্ট্রি ও ডিসপ্যাচ উইজার্ড</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-500/20 text-orange-300 border border-orange-500/40 uppercase tracking-wider"><?= htmlspecialchars($storeName ?? 'Misty Rani Shop') ?></span>
                        <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">Auto-Separator</span>
                    </div>
                    <p class="text-xs text-orange-200/80 mt-0.5 font-medium">একনাগাড়ে পেস্ট করুন (স্বয়ংক্রিয় ড্যাশ সেপারেটর), কর্মী ও প্রোডাক্ট সিলেক্ট করে ১-ক্লিকে কনফার্ম করুন।</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="inline-flex rounded-xl bg-slate-800/80 p-1 border border-slate-700 shadow-inner">
                    <button type="button" onclick="switchEntryTab('bulk')" id="tabBtn_bulk" class="px-3.5 py-2 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm active:scale-95">
                        <i class="fa-solid fa-layer-group"></i> <span>মেগা বাল্ক (৩০০-৫০০+)</span>
                    </button>
                    <button type="button" onclick="switchEntryTab('single')" id="tabBtn_single" class="px-3.5 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-slate-300 hover:text-white">
                        <i class="fa-solid fa-bolt text-amber-400"></i> <span>একক কুইক পেস্ট</span>
                    </button>
                </div>
                <button type="button" onclick="toggleImportHistory()" class="px-3.5 py-2 rounded-xl border border-slate-700 bg-slate-800/80 hover:bg-slate-700 text-xs font-bold text-slate-200 flex items-center gap-1.5 transition active:scale-95">
                    <i class="fa-solid fa-clock-rotate-left text-orange-400"></i> <span>ইমপোর্ট লগ</span>
                </button>
            </div>
        </div>
    </div>

    <?php require __DIR__ . '/bulk_wizard_batch_controls.php'; ?>

    <!-- 3A. Mega Bulk Continuous Paste Workspace -->
    <div id="panel_bulk" class="space-y-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-paste text-orange-600"></i>
                        <span>ক্লিপবোর্ড থেকে একাধারে পেস্ট করুন (Auto-Separator Enabled)</span>
                        <span id="megaLiveCounterBadge" class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-100 text-orange-700">০ টি অর্ডার</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">যেকোনো মেসেজ পেস্ট করলেই নিচে স্বয়ংক্রিয়ভাবে দাগ (----------------------------------------) পড়ে যাবে। আপনি শুধু পেস্ট করতেই থাকুন।</p>
                </div>
                <div class="flex items-center gap-2">
                    <input type="file" id="megaOrderFileInput" accept=".txt,.csv" class="hidden" onchange="handleMegaFileUpload(this)">
                    <button type="button" onclick="document.getElementById('megaOrderFileInput').click()" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm transition active:scale-95" title="টেক্সট বা সিএসভি ফাইল থেকে ২০০-৩০০ অর্ডার আপলোড করুন"><i class="fa-solid fa-file-arrow-up"></i> ফাইল আপলোড (.txt / .csv)</button>
                    <button type="button" onclick="pasteFromClipboardAuto()" class="px-3 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm transition"><i class="fa-regular fa-clipboard"></i> ১-ক্লিক ক্লিপবোর্ড পেস্ট</button>
                    <button type="button" onclick="autoSeparateMegaPaste()" id="btnAutoSeparate" title="একসাথে লেগে থাকা সব অর্ডার আলাদা করুন" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm transition active:scale-95"><i class="fa-solid fa-wand-magic-sparkles"></i> স্বয়ংক্রিয় আলাদা করুন</button>
                    <button type="button" onclick="fillSampleMega()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">৩টি ডেমো বসান</button>
                    <button type="button" onclick="clearMegaPaste()" class="px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-600 font-bold text-xs transition">মুছুন</button>
                </div>
            </div>

            <!-- Auto-Separating Continuous Textarea -->
            <textarea id="megaPasteInput" aria-label="মেগা বাল্ক ক্লিপবোর্ড পেস্ট টেক্সট" rows="12" placeholder="এখানে কাস্টমারের মেসেজগুলো একটার পর একটা পেস্ট (Ctrl+V) করতে থাকুন...&#10;&#10;প্রতিবার পেস্ট করার সাথে সাথে সিস্টেম স্বয়ংক্রিয়ভাবে নিচে ড্যাশ দাগ ও স্পেস বসিয়ে দেবে।" class="w-full min-h-[38vh] rounded-2xl border-2 border-slate-300 bg-slate-50/70 p-4 text-xs sm:text-sm font-mono text-slate-800 leading-relaxed focus:border-orange-500 focus:bg-white focus:outline-none"></textarea>
            <div id="megaOrderPillsPreview" class="hidden flex flex-wrap gap-1.5 p-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800"></div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <span class="text-xs font-semibold text-slate-500" id="megaDraftHint"><i class="fa-solid fa-sparkles text-emerald-600 mr-1"></i> পেস্ট করা মাত্রই অটো-সেপারেটর যুক্ত হবে। প্রতিটি নতুন ব্যাচের জন্য ফ্রেশ খালি বক্স।</span>
                <button type="button" onclick="parseMegaBatch()" id="megaParseBtn" class="py-3 px-6 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs sm:text-sm flex items-center gap-2 shadow-md transition active:scale-95"><i class="fa-solid fa-list-check text-amber-400"></i> <span>যাচাই ও পার্স করুন (Ctrl + Enter)</span></button>
            </div>
        </div>

        <!-- Parsed Verification Section -->
        <div id="megaPreviewSection" class="hidden space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-wrap items-center justify-between gap-3 sticky top-16 z-20">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="filterParsedRows('all')" class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-slate-900 text-white">মোট (<span id="cnt_total">0</span>)</button>
                    <button type="button" onclick="filterParsedRows('ready')" class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">প্রস্তুত (<span id="cnt_ready">0</span>)</button>
                    <button type="button" onclick="filterParsedRows('issues')" class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-rose-50 text-rose-700 border border-rose-200">ত্রুটি (<span id="cnt_issues">0</span>)</button>
                    <button type="button" onclick="filterParsedRows('dup')" class="px-3 py-1.5 rounded-xl text-xs font-extrabold bg-amber-50 text-amber-800 border border-amber-200">ডুপ্লিকেট (<span id="cnt_dup">0</span>)</button>
                </div>
                <button type="button" onclick="submitMegaBatch()" id="megaSubmitBtn" class="py-2.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs sm:text-sm flex items-center gap-2 shadow-md transition active:scale-95">
                    <i class="fa-solid fa-cloud-arrow-up"></i> <span>যাচাইকৃত সব অর্ডার ১-ক্লিকে তৈরি করুন</span>
                </button>
            </div>
            <div id="parsedCardsContainer" class="space-y-3"></div>
        </div>
    </div>

    <!-- 3B. Single Quick Entry Workspace -->
    <div id="panel_single" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col justify-between space-y-3">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-extrabold text-slate-800 flex items-center gap-1.5"><i class="fa-solid fa-paste text-orange-600"></i> একক কাস্টমারের মেসেজ</span>
                    <button type="button" onclick="fillSampleSingle()" class="text-[11px] font-bold text-orange-600 hover:underline">ডেমো মেসেজ</button>
                </div>
                <textarea id="singlePasteInput" aria-label="একক কাস্টমারের মেসেজ পেস্ট" rows="7" placeholder="নাম, ফোন, ঠিকানা ও টাকার পরিমাণ পেস্ট করুন..." class="w-full rounded-xl border border-slate-300 bg-slate-50 p-3 text-xs focus:border-orange-500 focus:bg-white focus:outline-none"></textarea>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="parseSingleQuick()" class="flex-1 py-2.5 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs flex items-center justify-center gap-2 transition"><i class="fa-solid fa-wand-magic-sparkles text-amber-400"></i> অটো-ফিল করুন</button>
                <button type="button" onclick="clearSingleForm()" class="py-2.5 px-3 rounded-xl border border-slate-200 text-slate-600 text-xs font-bold">মুছুন</button>
            </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                <h3 class="text-sm font-extrabold text-slate-900">একক অর্ডার তৈরি</h3>
                <span id="singleConfidenceBadge" class="hidden px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-emerald-50 text-emerald-700">প্রস্তুত</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div>
                    <label for="s_name" class="block font-bold text-slate-700 mb-1">গ্রাহকের নাম *</label>
                    <input type="text" id="s_name" autocomplete="name" aria-label="গ্রাহকের নাম" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-orange-500 focus:outline-none" placeholder="গ্রাহকের নাম" />
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="s_phone" class="block font-bold text-slate-700">মোবাইল নম্বর *</label>
                        <span id="s_phoneTrustBadge" class="hidden text-[10px] font-bold px-1.5 py-0.5 rounded transition"></span>
                    </div>
                    <input type="tel" inputmode="tel" id="s_phone" autocomplete="tel" aria-label="মোবাইল নম্বর" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono font-bold focus:border-orange-500 focus:outline-none" placeholder="01XXXXXXXXX" />
                </div>
                <div>
                    <label for="s_secondary_phone" class="block font-bold text-slate-700 mb-1">বিকল্প মোবাইল (ঐচ্ছিক)</label>
                    <input type="text" id="s_secondary_phone" autocomplete="tel" aria-label="বিকল্প মোবাইল" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-slate-700 focus:border-orange-500 focus:outline-none" placeholder="২য় বা অল্টারনেট ফোন" />
                </div>
                <div>
                    <label for="s_product" class="block font-bold text-slate-700 mb-1">প্রোডাক্ট *</label>
                    <select id="s_product" aria-label="প্রোডাক্ট নির্বাচন" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-semibold text-slate-800 bg-white focus:border-orange-500 focus:outline-none">
                        <option value="0">-- প্রোডাক্ট বাছাই করুন --</option>
                        <?php foreach ($products as $prod): ?>
                            <option value="<?= (int)$prod['id'] ?>" data-price="<?= (float)$prod['price'] ?>"><?= htmlspecialchars((string)$prod['name']) ?> (৳<?= number_format((float)$prod['price']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="s_district" class="block font-bold text-slate-700 mb-1 flex items-center justify-between"><span>জেলা (District) *</span><span id="s_distBadge" class="text-[10px] text-orange-600 font-bold bg-orange-100 px-1 rounded">অটো-শনাক্ত</span></label>
                    <select id="s_district" aria-label="জেলা নির্বাচন" onchange="onWizardDistrictChange()" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-semibold text-slate-800 bg-white focus:border-orange-500 focus:outline-none">
                        <option value="">-- জেলা নির্বাচন করুন --</option>
                        <?php foreach ($wizardDistricts as $wDist): ?><option value="<?= htmlspecialchars($wDist) ?>"><?= htmlspecialchars($wDist) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="s_thana" class="block font-bold text-slate-700 mb-1 flex items-center justify-between"><span>থানা / উপজেলা *</span><span id="s_thanaBadge" class="text-[10px] text-indigo-600 font-bold bg-indigo-100 px-1 rounded">অটো-শনাক্ত</span></label>
                    <select id="s_thana" aria-label="থানা নির্বাচন" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-semibold text-slate-800 bg-white focus:border-orange-500 focus:outline-none"><option value="">-- থানা নির্বাচন করুন --</option></select>
                </div>
                <div class="sm:col-span-2">
                    <label for="s_address" class="block font-bold text-slate-700 mb-1">ফুল ঠিকানা *</label>
                    <input type="text" id="s_address" autocomplete="street-address" aria-label="ফুল ঠিকানা" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-orange-500 focus:outline-none" placeholder="রোড, বাড়ি, গ্রাম, পোস্ট অফিস..." />
                </div>
                <div>
                    <label for="s_qty" class="block font-bold text-slate-700 mb-1">পরিমাণ</label>
                    <input type="number" inputmode="numeric" id="s_qty" aria-label="পরিমাণ" value="1" min="1" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-bold focus:border-orange-500 focus:outline-none" />
                </div>
                <div>
                    <label for="s_amount" class="block font-bold text-slate-700 mb-1 flex items-center justify-between">
                        <span>সিওডি বিল (৳) *</span>
                        <span class="text-[10px] text-emerald-600 font-semibold">(ডেলিভারি চার্জ অন্তর্ভুক্ত)</span>
                    </label>
                    <input type="number" inputmode="numeric" id="s_amount" aria-label="সিওডি বিল" class="w-full rounded-xl border border-slate-300 px-3 py-2 font-extrabold text-orange-600 focus:border-orange-500 focus:outline-none" placeholder="৳" />
                </div>
                <div class="sm:col-span-2">
                    <label for="s_note" class="block font-bold text-slate-700 mb-1">নোট / কালার / সাইজ</label>
                    <input type="text" id="s_note" aria-label="নোট কালার বা সাইজ" class="w-full rounded-xl border border-slate-300 px-3 py-2 focus:border-orange-500 focus:outline-none" placeholder="কালার, সাইজ বা কাস্টমারের বিশেষ নির্দেশনা..." />
                </div>
            </div>
            <button type="button" onclick="submitSingleOrder()" id="singleSubmitBtn" class="w-full py-3 px-5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-extrabold text-sm flex items-center justify-center gap-2 shadow-md transition active:scale-95"><i class="fa-solid fa-check-circle"></i> ১-ক্লিকে অর্ডার তৈরি করুন</button>
        </div>
    </div>

    <!-- 4. Import History Drawer -->
    <div id="historyDrawer" class="hidden bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-md space-y-3">
        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-clock-rotate-left text-orange-600"></i> সাম্প্রতিক বাল্ক ইমপোর্ট লগ</h3>
            <button type="button" onclick="toggleImportHistory()" class="text-xs font-bold text-slate-400 hover:text-slate-700">✕ বন্ধ করুন</button>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px]">
                    <tr><th class="py-2 px-3">ব্যাচ কোড</th><th class="py-2 px-3">মোট</th><th class="py-2 px-3 text-emerald-700">তৈরি</th><th class="py-2 px-3 text-amber-700">স্কিপ</th><th class="py-2 px-3">এন্ট্রিকারী</th><th class="py-2 px-3">সময়</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($importHistory)): ?>
                        <tr><td colspan="6" class="py-4 text-center text-slate-400">এখনো কোনো বাল্ক ইমপোর্ট রেকর্ড নেই।</td></tr>
                    <?php else: foreach ($importHistory as $log): ?>
                        <tr><td class="py-2 px-3 font-mono font-bold text-slate-800"><?= htmlspecialchars((string)$log['batch_code']) ?></td><td class="py-2 px-3 font-bold"><?= (int)$log['total_rows'] ?></td><td class="py-2 px-3 font-extrabold text-emerald-600"><?= (int)$log['created_count'] ?> টি</td><td class="py-2 px-3 font-bold text-amber-600"><?= (int)$log['skipped_count'] ?></td><td class="py-2 px-3"><?= htmlspecialchars((string)$log['actor_name']) ?></td><td class="py-2 px-3 text-slate-400"><?= htmlspecialchars((string)$log['created_at']) ?></td></tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php require __DIR__ . '/demo_fb_page_modal.php'; ?>
</div>
