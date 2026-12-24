<?php
declare(strict_types=1);

/**
 * KhajuraBazar Post Comment Automation & 20-Hour Reminder Bump Hub
 * AiPraktor-Grade Public Comment Response & Gentle Reminder Command Center
 * 
 * Strict Line Limit: < 240 lines
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/inbox_comment_service.php';
require_once __DIR__ . '/../includes/services/inbox_checkout_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

InboxCommentService::ensureSchema($pdo);
$products = InboxCheckoutService::searchProducts($pdo, $tenantId, '', 10);
?>

<div class="max-w-7xl mx-auto space-y-6 min-w-0 pb-24 lg:pb-6">
    <!-- Header Banner (Clean White + Orange VIP Theme) -->
    <div class="relative overflow-hidden bg-white rounded-3xl p-4 sm:p-6 border border-orange-200/90 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div>
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-orange-50 text-orange-700 border border-orange-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-bolt text-orange-500"></i> 20-HOUR BUMP ENGINE
                </span>
                <span class="text-xs text-slate-500">• ফেসবুক ও ইনস্টাগ্রাম কমেন্ট অটোমেশন</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-comments text-orange-500"></i>
                <span>পোস্ট কমেন্ট অটো-রিপ্লাই ও ২০-ঘণ্টা রিমাইন্ডার হাব</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">কমেন্টে দাম জানান ➔ ইনবক্সে কার্ড পাঠান ➔ ২০ ঘণ্টা পর স্বয়ংক্রিয় রিমাইন্ডার দিন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 lg:shrink-0">
            <button type="button" onclick="CommentsHub.openSimulateModal()" class="whitespace-nowrap px-4 py-2.5 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-black rounded-2xl text-xs shadow-sm transition active:scale-95 flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-plus"></i> <span>কমেন্ট সিমুলেশন টেস্ট</span>
            </button>
            <a href="facebook_hub.php?tab=rules" class="whitespace-nowrap px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-bolt text-amber-600"></i> <span>অটো-রিপ্লাই রুলস</span>
            </a>
            <a href="inbox.php" class="whitespace-nowrap px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-inbox text-orange-500"></i> <span>ইনবক্সে যান</span>
            </a>
        </div>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">মোট কমেন্ট হ্যান্ডল</span>
            <strong id="kpiTotalComments" class="text-2xl font-black text-slate-900">0</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">ইনবক্স কার্ড পুশ</span>
            <strong id="kpiInboxPushed" class="text-2xl font-black text-emerald-800">0</strong>
        </div>
        <div class="p-4 bg-amber-50/80 rounded-2xl border border-amber-100 shadow-xs">
            <span class="text-xs font-bold text-amber-700 uppercase block mb-1">২০-ঘণ্টা বাম্প শিডিউল্ড</span>
            <strong id="kpiScheduledBumps" class="text-2xl font-black text-amber-800">0</strong>
        </div>
        <div class="p-4 bg-sky-50/80 rounded-2xl border border-sky-100 shadow-xs">
            <span class="text-xs font-bold text-sky-700 uppercase block mb-1">সফল কনভার্সন</span>
            <strong id="kpiConverted" class="text-2xl font-black text-sky-800">0</strong>
        </div>
    </div>

    <!-- Live Comments & Bump Watchdog Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-black text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-clock-rotate-left text-amber-500"></i>
                        <span>লাইভ কমেন্ট লগ ও বাম্প ওয়াচডগ</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">প্রতিটি কমেন্টের অটো-রিপ্লাই ও ২০ ঘণ্টা রিমাইন্ডার স্ট্যাটাস</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="btnBulkBump" onclick="CommentsHub.triggerAllDueBumps()" class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-bolt"></i> <span>পেন্ডিং বাম্প রান</span>
                    </button>
                    <button type="button" id="btnRefreshComments" onclick="CommentsHub.loadComments(true)" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-rotate-right" id="iconRefreshComments"></i> <span>রিফ্রেশ</span>
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex flex-wrap items-center gap-1.5" id="commentFilterChips">
                    <button type="button" data-filter="all" onclick="CommentsHub.setFilter('all')" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-orange-500 text-white transition cursor-pointer">সকল</button>
                    <button type="button" data-filter="scheduled" onclick="CommentsHub.setFilter('scheduled')" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">⏳ শিডিউল্ড</button>
                    <button type="button" data-filter="sent" onclick="CommentsHub.setFilter('sent')" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">✓ বাম্প পাঠানো</button>
                    <button type="button" data-filter="cancelled_converted" onclick="CommentsHub.setFilter('cancelled_converted')" class="px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer">🎉 কনভার্টেড</button>
                </div>
                <div class="relative w-full sm:w-60">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2 text-slate-400 text-xs"></i>
                    <input type="text" id="commentSearchInput" aria-label="কমেন্ট বা গ্রাহক খুঁজুন" placeholder="গ্রাহক, কমেন্ট বা পণ্য খুঁজুন..." oninput="CommentsHub.setSearch(this.value)" class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-400">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] whitespace-nowrap">
                    <tr>
                        <th class="py-2.5 px-2.5">গ্রাহক ও পোস্ট</th>
                        <th class="py-2.5 px-2.5">কমেন্ট টেক্সট</th>
                        <th class="py-2.5 px-2.5 hidden lg:table-cell">পাবলিক অটো-রিপ্লাই</th>
                        <th class="py-2.5 px-2.5 hidden lg:table-cell">পণ্য</th>
                        <th class="py-2.5 px-2.5">বাম্প স্ট্যাটাস</th>
                        <th class="py-2.5 px-2.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="commentsTableBody" class="divide-y divide-slate-100">
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">কমেন্ট লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Simulate Incoming Comment -->
<div id="modalSimulateComment" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-comments text-amber-500"></i> ফেসবুক কমেন্ট সিমুলেশন টেস্ট
            </h4>
            <button type="button" aria-label="বন্ধ করুন" onclick="document.getElementById('modalSimulateComment').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); CommentsHub.submitSimulation();" class="space-y-3 text-xs">
            <div>
                <label for="simCommenterName" class="block font-bold text-slate-700 mb-1">গ্রাহকের নাম:</label>
                <input type="text" id="simCommenterName" name="sim_commenter_name" autocomplete="name" aria-label="গ্রাহকের নাম" required value="নুসরাত জাহান" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <div>
                <label for="simProductId" class="block font-bold text-slate-700 mb-1">টার্গেট প্রোডাক্ট:</label>
                <select id="simProductId" name="sim_product_id" aria-label="টার্গেট প্রোডাক্ট" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 font-bold">
                    <?php foreach ($products as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?> (৳<?= $p['price'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="simCommentText" class="block font-bold text-slate-700 mb-1">গ্রাহকের কমেন্ট:</label>
                <textarea id="simCommentText" name="sim_comment_text" autocomplete="off" aria-label="গ্রাহকের কমেন্ট" required rows="2" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500">আপু এটার প্রাইস কত? ঢাকার বাইরে হোম ডেলিভারি হবে?</textarea>
            </div>
            <button type="submit" id="btnSubmitSimComment" class="w-full py-3 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> <span>কমেন্ট পোস্ট ও অটোমেশন রান করুন</span>
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('modalSimulateComment')?.classList.add('hidden');
});
</script>
<script src="../assets/js/comments_hub.js?v=<?= filemtime(__DIR__ . '/../assets/js/comments_hub.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
