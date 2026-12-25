<?php
declare(strict_types=1);

/**
 * ai_brain.php - Executive AI Brain & Self-Learning Knowledge Desk (Sector 2)
 * Strict 200-300 lines limit enforced (< 215 lines, Global Rule 3 compliant).
 * Dual-Engine Brain Management, Self-Learning Queue, and Live Test Sandbox.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/ai_knowledge_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
AiKnowledgeService::ensureSchema($pdo);

$pageTitle = 'AI Brain & Self-Learning Knowledge Desk | Admin';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 pb-20 md:pb-6 max-w-[1550px] mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-2xl text-slate-900 shadow-sm border border-orange-200">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 inline-flex items-center gap-1 whitespace-nowrap"><i class="fa-solid fa-brain animate-pulse text-orange-600"></i> AI BRAIN SECTOR 2</span>
                <span class="text-xs text-slate-500">• সেলফ-লার্নিং ও কো-পাইলট স্নায়ুকেন্দ্র</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900">এআই ব্রেন, সেলফ-লার্নিং নলেজ বুক ও টেস্ট স্যান্ডবক্স</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="AiBrainDesk.openBulkModal()" class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center gap-1.5 active:scale-95" title="JSON বা CSV ফরম্যাটে নলেজ রুলস ইমপোর্ট ও ব্যাকআপ"><i class="fa-solid fa-file-import"></i> <span>বাল্ক ইমপোর্ট</span></button>
            <button type="button" onclick="AiBrainDesk.openAddModal()" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center gap-1.5 active:scale-95 whitespace-nowrap"><i class="fa-solid fa-plus"></i> <span>নতুন নিয়ম শেখান</span></button>
            <a href="inbox.php" class="px-4 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 rounded-xl text-xs font-bold transition border border-emerald-200 flex items-center gap-1.5"><i class="fa-solid fa-comments text-emerald-600"></i> <span>সোশ্যাল ইনবক্স</span></a>
        </div>
    </div>

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-book-bookmark"></i></div>
            <div><p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">মোট নলেজ রুলস</p><h3 id="statTotalRules" class="text-lg font-black text-slate-900">...</h3></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-graduation-cap"></i></div>
            <div><p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">লার্নিং কিউ (শেখা বাকি)</p><h3 id="statUnanswered" class="text-lg font-black text-amber-600">...</h3></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-bolt"></i></div>
            <div><p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">রুলস হিট ও ব্যবহার</p><h3 id="statRuleHits" class="text-lg font-black text-emerald-600">...</h3></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-lg"><i class="fa-solid fa-microchip"></i></div>
            <div><p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">এআই ইঞ্জিন মোড</p><h3 class="text-sm font-black text-slate-800">Gemini + NLP</h3></div>
        </div>
    </div>

    <!-- Main Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        <button type="button" onclick="AiBrainDesk.switchTab('rules')" id="tabBtnRules" class="px-4 py-2 rounded-xl font-bold text-xs bg-orange-600 text-white shadow-xs transition flex items-center gap-2"><i class="fa-solid fa-book"></i> <span>১. নলেজ বুক (Knowledge Base)</span></button>
        <button type="button" onclick="AiBrainDesk.switchTab('unanswered')" id="tabBtnUnanswered" class="px-4 py-2 rounded-xl font-bold text-xs bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition flex items-center gap-2"><i class="fa-solid fa-circle-question text-amber-500"></i> <span>২. সেলফ-লার্নিং কিউ</span> <span id="badgeUnanswered" class="px-1.5 py-0.2 text-[10px] rounded-full bg-amber-100 text-amber-800 font-black">0</span></button>
        <button type="button" onclick="AiBrainDesk.switchTab('sandbox')" id="tabBtnSandbox" class="px-4 py-2 rounded-xl font-bold text-xs bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition flex items-center gap-2"><i class="fa-solid fa-flask text-indigo-500"></i> <span>৩. ব্রেন স্যান্ডবক্স (Live Test)</span></button>
    </div>

    <!-- Tab 1: Knowledge Rules View -->
    <div id="tabContentRules" class="space-y-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 pb-1 text-xs">
                <button type="button" onclick="AiBrainDesk.filterCategory('all')" data-cat="all" class="cat-pill px-3 py-1.5 rounded-lg font-bold bg-orange-600 text-white shrink-0">সব ক্যাটাগরি</button>
                <button type="button" onclick="AiBrainDesk.filterCategory('shipping')" data-cat="shipping" class="cat-pill px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">🚚 ডেলিভারি চার্জ</button>
                <button type="button" onclick="AiBrainDesk.filterCategory('policy')" data-cat="policy" class="cat-pill px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">🛡️ পলিসি ও রিটার্ন</button>
                <button type="button" onclick="AiBrainDesk.filterCategory('discount')" data-cat="discount" class="cat-pill px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">🎁 অফার ও ডিসকাউন্ট</button>
                <button type="button" onclick="AiBrainDesk.filterCategory('product_qa')" data-cat="product_qa" class="cat-pill px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">🛍️ পণ্যের তথ্য</button>
                <button type="button" onclick="AiBrainDesk.filterCategory('rules')" data-cat="rules" class="cat-pill px-3 py-1.5 rounded-lg font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0">⚙️ শপ রুলস</button>
            </div>
            <div class="relative w-full md:w-72" role="search">
                <label for="knowledgeSearch" class="sr-only">নিয়ম বা কিওয়ার্ড খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs" aria-hidden="true"></i>
                <input type="text" id="knowledgeSearch" name="knowledge_search" autocomplete="off" aria-label="নিয়ম বা কিওয়ার্ড খুঁজুন" placeholder="নিয়ম বা কিওয়ার্ড খুঁজুন..." class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
        </div>
        <div id="rulesListContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="col-span-full py-12 text-center text-slate-400 text-xs">নলেজ রুলস লোড হচ্ছে...</div>
        </div>
    </div>

    <!-- Tab 2: Self-Learning Queue View -->
    <div id="tabContentUnanswered" class="hidden space-y-4">
        <div class="bg-amber-50 border border-amber-200 p-4 rounded-2xl flex items-start gap-3">
            <i class="fa-solid fa-circle-info text-amber-600 text-lg mt-0.5"></i>
            <div>
                <h4 class="text-xs font-bold text-amber-900">স্বয়ংক্রিয় সেলফ-লার্নিং কিউ (Autonomous Unanswered Queue)</h4>
                <p class="text-xs text-amber-800 mt-0.5">গ্রাহকরা ইনবক্সে এমন কোনো প্রশ্ন করলে যার নিশ্চিত উত্তর এআই-এর জানা নেই, তা তাৎক্ষণিক এখানে জমা হয়। ১-ক্লিক "উত্তর শিখিয়ে দিন" চাপলে এআই ভবিষ্যতে অনুরূপ সব প্রশ্নের সঠিক উত্তর দিবে!</p>
            </div>
        </div>
        <div id="unansweredListContainer" class="space-y-3"><div class="py-12 text-center text-slate-400 text-xs">লার্নিং কিউ লোড হচ্ছে...</div></div>
    </div>

    <!-- Tab 3: Brain Sandbox (Live Test Lab) -->
    <div id="tabContentSandbox" class="hidden">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 max-w-3xl mx-auto space-y-4">
            <div class="border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2"><i class="fa-solid fa-vial-virus text-indigo-600"></i> <span>এআই ব্রেন রেসপন্স ও রুল ভেরিফায়ার</span></h3>
                <p class="text-xs text-slate-500 mt-1">যেকোনো প্রশ্ন লিখে পরীক্ষা করুন এআই কোন নলেজ রুল কাজে লাগিয়ে কীভাবে উত্তর তৈরি করছে।</p>
            </div>
            <div>
                <label for="sandboxQuestionInput" class="block text-xs font-bold text-slate-700 mb-1.5">গ্রাহকের টেস্ট প্রশ্ন:</label>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="text" id="sandboxQuestionInput" name="sandbox_question" autocomplete="off" aria-label="গ্রাহকের টেস্ট প্রশ্ন" placeholder="যেমন: ঢাকার বাইরে ডেলিভারি কতদিন লাগবে? বা পার্সেল খুলে দেখতে পারব?" class="flex-1 px-4 py-2.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <button type="button" onclick="AiBrainDesk.runSandboxTest()" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center gap-1.5 shadow-xs"><i class="fa-solid fa-play"></i> <span>টেস্ট করুন</span></button>
                </div>
            </div>
            <div id="sandboxResultBox" class="hidden space-y-3 pt-3 border-t border-slate-100">
                <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-2">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="flex items-center gap-1.5 text-slate-700"><i class="fa-solid fa-gauge-high text-indigo-600"></i> কনফিডেন্স স্কোর:</span>
                        <div class="flex items-center gap-2">
                            <span id="sandboxConfidenceText" class="font-black font-mono text-sm text-slate-800">0%</span>
                            <span id="sandboxRoutingBadge" class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-200 text-slate-700"></span>
                        </div>
                    </div>
                    <div class="w-full bg-slate-200 h-2.5 rounded-full overflow-hidden">
                        <div id="sandboxConfidenceBar" class="h-full bg-emerald-500 rounded-full transition-all duration-500" style="width: 0%"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 pt-0.5">
                        <span id="sandboxMatchedKw"></span><span id="sandboxReasonText" class="italic text-slate-500"></span>
                    </div>
                </div>
                <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">প্রযুক্ত নলেজ রুলস:</span>
                    <pre id="sandboxSnippetText" class="text-xs text-slate-700 whitespace-pre-wrap font-sans"></pre>
                </div>
                <div class="bg-emerald-50/50 p-3.5 rounded-xl border border-emerald-200">
                    <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider block mb-1">এআই-এর প্রস্তুতকৃত উত্তর:</span>
                    <p id="sandboxReplyText" class="text-xs text-slate-900 font-medium whitespace-pre-wrap"></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/components/ai_brain_modals.php'; ?>

<?php require_once __DIR__ . '/includes/components/ai_bulk_modal.php'; ?>
<script src="../assets/js/modules/ai_brain_sandbox.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/ai_brain_sandbox.js') ?: time() ?>"></script>
<script src="../assets/js/ai_brain.js?v=<?= filemtime(__DIR__ . '/../assets/js/ai_brain.js') ?: time() ?>"></script>
<script src="../assets/js/ai_brain_teach.js?v=<?= filemtime(__DIR__ . '/../assets/js/ai_brain_teach.js') ?: time() ?>"></script>
<script src="../assets/js/ai_brain_bulk.js?v=<?= filemtime(__DIR__ . '/../assets/js/ai_brain_bulk.js') ?: time() ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
