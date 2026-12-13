<?php
declare(strict_types=1);

/**
 * Shared Continuous Mega-Paste & Single Quick Entry View Component
 * 1:1 Port of Air Global BD Mini SmartPastePage Architecture.
 * Supports BatchProductSelector, Auto-Separator Gaps, Employee/Page Assignment,
 * 6-Card Stats Radar, High-Density Table, and Dual Action Dispatch.
 * Strictly < 250 lines (FAANG modular architecture).
 * @version 3.840.0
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
<div class="max-w-7xl mx-auto space-y-4" id="bulkWizardRoot" data-api="<?= htmlspecialchars($apiEndpoint) ?>" data-mode="<?= htmlspecialchars($portalMode) ?>">

    <!-- 1. Clean White + Orange Header Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-white border border-orange-200/90 p-4 sm:p-5 shadow-xs">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="<?= htmlspecialchars($ordersBackUrl) ?>" class="w-10 h-10 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-600 border border-orange-200 flex items-center justify-center transition active:scale-95 shrink-0" title="অর্ডার লিস্ট">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-lg sm:text-xl font-black tracking-tight text-slate-900">স্মার্ট পেস্ট ও বাল্ক এন্ট্রি</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 uppercase tracking-wider whitespace-nowrap shrink-0"><?= htmlspecialchars($storeName ?? 'Misty Rani Shop') ?></span>
                        <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">Air Global BD Core</span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5 font-medium">একনাগাড়ে পেস্ট করুন, পার্স করুন এবং ১-ক্লিকে কুরিয়ারে বুকিং পাঠান।</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200 shadow-inner">
                    <button type="button" onclick="switchEntryTab('bulk')" id="tabBtn_bulk" class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm active:scale-95 whitespace-nowrap cursor-pointer">
                        <i class="fa-solid fa-layer-group"></i> <span>স্মার্ট পেস্ট</span>
                    </button>
                    <button type="button" onclick="switchEntryTab('single')" id="tabBtn_single" class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-slate-700 hover:text-orange-600 whitespace-nowrap cursor-pointer">
                        <i class="fa-solid fa-bolt text-amber-500"></i> <span>একক কুইক পেস্ট</span>
                    </button>
                </div>
                <button type="button" onclick="toggleImportHistory()" class="min-h-[38px] px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-orange-50 text-xs font-bold text-slate-700 hover:text-orange-600 flex items-center gap-1.5 transition active:scale-95 whitespace-nowrap cursor-pointer shadow-2xs">
                    <i class="fa-solid fa-clock-rotate-left text-orange-500"></i> <span>ইমপোর্ট লগ</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Primary Toolbar (Employee, Page, Courier, Date) -->
    <?php require __DIR__ . '/bulk_wizard_batch_controls.php'; ?>

    <!-- 3. Batch Product Selector (Air Global BD Mini 1:1) -->
    <?php require __DIR__ . '/bulk_batch_product_selector.php'; ?>

    <!-- 4. Smart Paste Continuous Workspace -->
    <div id="panel_bulk" class="space-y-4">
        <!-- Paste Input Box -->
        <div class="rounded-2xl border border-orange-500/20 bg-gradient-to-br from-orange-500/5 via-white to-amber-50/20 dark:from-slate-900 dark:via-slate-900 dark:to-orange-950/20 p-4 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-2">
                <div class="flex items-center gap-2">
                    <div class="h-8 w-8 rounded-lg bg-gradient-to-r from-orange-500 to-amber-500 flex items-center justify-center text-white shadow-xs">
                        <i class="fa-regular fa-clipboard text-sm"></i>
                    </div>
                    <div>
                        <span class="text-sm font-bold text-slate-900 dark:text-slate-100">Paste customer messages here</span>
                        <span id="megaLiveCounterBadge" class="ml-2 px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-100 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300">০ টি অর্ডার</span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5">
                    <input type="file" id="megaOrderFileInput" accept="*/*" class="hidden" onchange="handleMegaFileUpload(this)">
                    <button type="button" onclick="document.getElementById('megaOrderFileInput').click()" class="min-h-[38px] px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs flex items-center gap-1 transition cursor-pointer" title="যেকোনো ফাইল আপলোড (Excel, PDF, CSV, Word, Text)"><i class="fa-solid fa-file-arrow-up"></i> ফাইল</button>
                    <button type="button" onclick="pasteFromClipboardAuto()" class="min-h-[38px] px-3.5 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white font-bold text-xs flex items-center gap-1 shadow-xs transition cursor-pointer"><i class="fa-solid fa-paste"></i> পেস্ট করুন</button>
                    <button type="button" onclick="fillSampleMega()" class="min-h-[38px] px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">ডেমো</button>
                    <button type="button" onclick="clearMegaPaste()" class="min-h-[38px] px-3 py-1.5 rounded-lg border border-slate-200 text-rose-600 font-bold text-xs hover:bg-rose-50 transition cursor-pointer">মুছুন</button>
                </div>
            </div>

            <!-- Auto-Separating Textarea -->
            <textarea id="megaPasteInput" aria-label="Paste customer messages" rows="10" placeholder="একসাথে অনেক parcel paste করুন। প্রতিটা parcel এর মাঝে blank line অথবা --- দিন। (বারবার পেস্ট করলে auto আলাদা হবে)" class="w-full min-h-[30vh] rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 p-3.5 text-xs font-mono text-slate-800 dark:text-slate-100 leading-relaxed focus:border-orange-500 focus:outline-none"></textarea>
            <div id="megaOrderPillsPreview" class="hidden flex flex-wrap gap-1.5 p-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800"></div>
            <button type="button" id="btnAutoSeparate" onclick="BulkOrderSplitter.autoSeparateTextarea(document.getElementById('megaPasteInput'), document.getElementById('megaOrderPillsPreview'))" class="hidden" aria-hidden="true"></button>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 font-bold border border-emerald-500/20">
                        <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>FAANG AI ফাজি ও নিউরাল ইঞ্জিন সক্রিয়</span>
                    </span>
                    <span class="hidden sm:inline">টাইপো কারেকশন, ক্লোজেস্ট থানা রেজোলিউশন ও ডুপ্লিকেট চেকার রেডি।</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="parseWithGeminiAi()" id="megaAiParseBtn" class="py-2.5 px-4 rounded-xl bg-gradient-to-r from-purple-600 via-indigo-600 to-purple-700 hover:from-purple-500 hover:to-indigo-500 text-white font-black text-xs sm:text-sm flex items-center gap-2 shadow-md shadow-purple-500/20 transition active:scale-95" title="Google Gemini 2.5 ও OpenAI দিয়ে ডিপ ন্যাচারাল ল্যাঙ্গুয়েজ পার্সিং">
                        <i class="fa-solid fa-wand-magic-sparkles text-amber-300 animate-pulse"></i> <span>🤖 AI ডিপ পার্সিং</span>
                    </button>
                    <button type="button" onclick="parseMegaBatch()" id="megaParseBtn" class="py-2.5 px-5 rounded-xl bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 hover:from-orange-600 hover:to-orange-700 text-white font-black text-xs sm:text-sm flex items-center gap-2 shadow-md transition active:scale-95">
                        <i class="fa-solid fa-bolt text-white"></i> <span>⚡ ইনস্ট্যান্ট পার্স (০ms)</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- 5. Parsed Preview & Radar Section (Air Global BD Mini: SmartPastePreviewSection) -->
        <div id="megaPreviewSection" class="hidden space-y-3">
            <!-- 6-Stat Radar Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3 shadow-2xs">
                    <div class="flex items-center justify-between text-slate-500 text-[11px] font-bold">
                        <span>Parsed</span> <i class="fa-solid fa-file-lines text-indigo-500"></i>
                    </div>
                    <p class="text-lg font-black text-slate-900 dark:text-slate-100 mt-1" id="cnt_total">0</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3 shadow-2xs">
                    <div class="flex items-center justify-between text-slate-500 text-[11px] font-bold">
                        <span>Selected</span> <i class="fa-solid fa-cart-shopping text-blue-500"></i>
                    </div>
                    <p class="text-lg font-black text-slate-900 dark:text-slate-100 mt-1" id="cnt_selected">0</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-3 shadow-2xs">
                    <div class="flex items-center justify-between text-slate-500 text-[11px] font-bold">
                        <span>Total (৳)</span> <i class="fa-solid fa-sparkles text-amber-500"></i>
                    </div>
                    <p class="text-lg font-black text-slate-900 dark:text-slate-100 mt-1" id="cnt_amount">৳0</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/40 dark:bg-emerald-950/20 p-3 shadow-2xs">
                    <div class="flex items-center justify-between text-emerald-700 dark:text-emerald-400 text-[11px] font-bold">
                        <span>Queue ready</span> <i class="fa-solid fa-circle-check text-emerald-500"></i>
                    </div>
                    <p class="text-lg font-black text-emerald-700 dark:text-emerald-300 mt-1" id="cnt_ready">0</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50/40 dark:bg-rose-950/20 p-3 shadow-2xs">
                    <div class="flex items-center justify-between text-rose-700 dark:text-rose-400 text-[11px] font-bold">
                        <span>Location needed</span> <i class="fa-solid fa-location-dot text-rose-500"></i>
                    </div>
                    <p class="text-lg font-black text-rose-700 dark:text-rose-300 mt-1" id="cnt_issues">0</p>
                </div>
                <div class="bg-white dark:bg-slate-900 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/40 dark:bg-amber-950/20 p-3 shadow-2xs">
                    <div class="flex items-center justify-between text-amber-700 dark:text-amber-400 text-[11px] font-bold">
                        <span>Duplicates</span> <i class="fa-solid fa-triangle-exclamation text-amber-500"></i>
                    </div>
                    <p class="text-lg font-black text-amber-700 dark:text-amber-300 mt-1" id="cnt_dup">0</p>
                </div>
            </div>

            <!-- Selection & Filter Bar -->
            <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 p-2.5 shadow-xs flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" onclick="filterParsedRows('all')" class="px-2.5 py-1 rounded-lg font-bold text-xs bg-slate-900 text-white" id="filterBtn_all">Parsed (<span id="pill_cnt_total">0</span>)</button>
                    <button type="button" onclick="filterParsedRows('ready')" class="px-2.5 py-1 rounded-lg font-bold text-xs bg-emerald-50 text-emerald-700 border border-emerald-200" id="filterBtn_ready">Ready (<span id="pill_cnt_ready">0</span>)</button>
                    <button type="button" onclick="filterParsedRows('issues')" class="px-2.5 py-1 rounded-lg font-bold text-xs bg-rose-50 text-rose-700 border border-rose-200" id="filterBtn_issues">Needs Attention (<span id="pill_cnt_issues">0</span>)</button>
                    <button type="button" onclick="filterParsedRows('dup')" class="px-2.5 py-1 rounded-lg font-bold text-xs bg-amber-50 text-amber-800 border border-amber-200" id="filterBtn_dup">Duplicates (<span id="pill_cnt_dup">0</span>)</button>
                </div>

                <div class="flex items-center gap-3">
                    <label class="flex items-center gap-1.5 cursor-pointer text-xs font-bold text-slate-700 dark:text-slate-300">
                        <input type="checkbox" id="batchSelectAllToggle" onchange="toggleSelectAllParsedRows(this.checked)" checked class="rounded border-slate-300 text-orange-600 focus:ring-orange-500 h-4 w-4">
                        <span>Select All</span>
                    </label>
                    <label class="flex items-center gap-1.5 cursor-pointer text-xs font-bold text-blue-700 dark:text-blue-400 bg-blue-50 dark:bg-blue-950/40 px-2 py-1 rounded-lg border border-blue-200 dark:border-blue-800">
                        <input type="checkbox" id="batchAutoCourierToggle" class="rounded border-blue-300 text-blue-600 focus:ring-blue-500 h-4 w-4">
                        <span>Auto-send to courier</span>
                    </label>
                </div>
            </div>

            <!-- Table Container -->
            <div id="parsedCardsContainer" class="space-y-3 pb-32" style="padding-bottom: 140px;"></div>

            <!-- Bottom Save Action Bar (Air Global BD Mini 1:1) -->
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-md flex flex-wrap items-center justify-between gap-3 sticky bottom-4 z-20">
                <div class="text-xs text-slate-600 dark:text-slate-300 font-semibold">
                    <span id="selectedCountDisplay" class="font-bold text-slate-900 dark:text-slate-100">0টি পার্সেল</span> নির্বাচিত হয়েছে
                </div>
                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="submitMegaBatch('orders')" id="megaSaveOrdersBtn" class="py-2.5 px-5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 text-slate-800 dark:text-slate-100 font-bold text-xs sm:text-sm flex items-center gap-2 shadow-2xs transition active:scale-95">
                        <i class="fa-solid fa-floppy-disk text-indigo-500"></i> <span>অর্ডার হিসেবে সংরক্ষণ</span>
                    </button>
                    <button type="button" onclick="submitMegaBatch('queue')" id="megaSubmitBtn" class="py-2.5 px-6 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs sm:text-sm flex items-center gap-2 shadow-md transition active:scale-95">
                        <i class="fa-solid fa-truck-fast text-white"></i> <span>সরাসরি কুরিয়ারে পাঠান</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Single Quick Entry Workspace -->
    <div id="panel_single" class="hidden grid grid-cols-1 lg:grid-cols-12 gap-4 pb-28 sm:pb-8">
        <div class="lg:col-span-5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs flex flex-col justify-between space-y-3">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5"><i class="fa-solid fa-paste text-orange-600"></i> একক কাস্টমারের মেসেজ</span>
                    <button type="button" onclick="fillSampleSingle()" class="text-[11px] font-bold text-orange-600 hover:underline">ডেমো</button>
                </div>
                <textarea id="singlePasteInput" aria-label="একক কাস্টমারের মেসেজ পেস্ট" rows="7" placeholder="নাম, ফোন, ঠিকানা ও টাকার পরিমাণ পেস্ট করুন..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 p-3 text-xs focus:border-orange-500 focus:bg-white focus:outline-none"></textarea>
            </div>
            <div class="flex items-center gap-2 pt-1">
                <button type="button" onclick="parseSingleQuick()" class="flex-1 py-2.5 px-4 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-black text-xs flex items-center justify-center gap-2 shadow-xs transition active:scale-95"><i class="fa-solid fa-wand-magic-sparkles text-white"></i> অটো-ফিল করুন</button>
                <button type="button" onclick="clearSingleForm()" class="py-2.5 px-3 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-bold hover:bg-slate-50 transition">মুছুন</button>
            </div>
        </div>
        <div class="lg:col-span-7 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs space-y-3">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-500"></i> একক অর্ডার প্রিভিউ ও ভ্যালিডেশন
                </h3>
                <span id="s_phoneTrustBadge" class="hidden text-[10px] font-bold px-2 py-0.5 rounded"></span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div>
                    <label class="block font-bold mb-1 text-slate-700 dark:text-slate-300">গ্রাহকের নাম *</label>
                    <input type="text" id="s_name" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs font-semibold focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950" placeholder="গ্রাহকের নাম" />
                </div>
                <div>
                    <label class="block font-bold mb-1 text-slate-700 dark:text-slate-300">মোবাইল নম্বর *</label>
                    <input type="tel" id="s_phone" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs font-mono font-bold focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950" placeholder="01XXXXXXXXX" />
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1 text-slate-700 dark:text-slate-300">ডেলিভারি ঠিকানা *</label>
                    <input type="text" id="s_address" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950" placeholder="গ্রাম/মহল্লা, রোড, বাড়ি, বাজার..." />
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-bold text-slate-700 dark:text-slate-300">জেলা *</label>
                        <span id="s_distBadge" class="text-[10px] text-orange-600 font-bold bg-orange-100 px-1 rounded">অটো-শনাক্ত</span>
                    </div>
                    <select id="s_district" onchange="onWizardDistrictChange()" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs font-bold focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950">
                        <option value="">-- জেলা নির্বাচন --</option>
                        <?php foreach ($wizardDistricts as $d): ?>
                            <option value="<?= htmlspecialchars($d) ?>"><?= htmlspecialchars($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-bold text-slate-700 dark:text-slate-300">থানা *</label>
                        <span id="s_thanaBadge" class="text-[10px] text-indigo-600 font-bold bg-indigo-100 px-1 rounded">অটো-শনাক্ত</span>
                    </div>
                    <select id="s_thana" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs font-semibold focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950">
                        <option value="">-- থানা নির্বাচন --</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold mb-1 text-slate-700 dark:text-slate-300">প্রোডাক্ট *</label>
                    <select id="s_product" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs font-bold focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950">
                        <option value="0">-- প্রোডাক্ট বাছাই --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" data-price="<?= (float)($p['price'] ?? 0) ?>"><?= htmlspecialchars($p['name']) ?> (৳<?= (float)($p['price'] ?? 0) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold mb-1 text-slate-700 dark:text-slate-300">পরিমাণ</label>
                        <input type="number" id="s_qty" min="1" value="1" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs font-bold text-center focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950" />
                    </div>
                    <div>
                        <label class="block font-bold mb-1 text-slate-700 dark:text-slate-300">বিল (৳) *</label>
                        <input type="number" id="s_amount" min="0" step="1" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs font-mono font-black text-rose-600 text-center focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950" placeholder="0" />
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold mb-1 text-slate-700 dark:text-slate-300">কালার / সাইজ / স্পেশাল নোট</label>
                    <input type="text" id="s_note" class="w-full rounded-xl border border-slate-200 dark:border-slate-700 p-2 text-xs focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-950" placeholder="সাইজ, কালার বা ডেলিভারি নির্দেশনা..." />
                </div>
                <div class="sm:col-span-2 pt-0.5">
                    <label class="flex items-center gap-2 cursor-pointer select-none bg-purple-50/70 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 p-2 rounded-xl">
                        <input type="checkbox" id="s_is_exchange" class="rounded border-purple-400 text-purple-600 focus:ring-purple-500 h-4 w-4">
                        <span class="text-xs font-bold text-purple-900 dark:text-purple-300 flex items-center gap-1.5">
                            <i class="fa-solid fa-arrows-rotate text-purple-600"></i> এটি এক্সচেঞ্জ পার্সেল (আগের পণ্য ফেরত নিয়ে নতুনটি দিন)
                        </span>
                    </label>
                </div>
            </div>
            <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-end gap-2">
                <button type="button" onclick="submitSingleOrder()" id="singleSubmitBtn" class="py-2.5 px-6 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs sm:text-sm flex items-center gap-2 shadow-md transition active:scale-95">
                    <i class="fa-solid fa-truck-fast text-white"></i> <span>অর্ডার কনফার্ম ও কুরিয়ারে পাঠান</span>
                </button>
            </div>
        </div>
    </div>
    <?php require __DIR__ . '/bulk_dispatch_success_modal.php'; ?>
    <?php require __DIR__ . '/bulk_pre_submit_modal.php'; ?>
    <?php require __DIR__ . '/bulk_wizard_history_drawer.php'; ?>
</div>
