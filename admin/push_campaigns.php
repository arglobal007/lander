<?php
declare(strict_types=1);

/**
 * push_campaigns.php - Web Push Notification & Gamified Spin-Wheel Funnel Desk
 * Real-time browser push broadcasts, lucky draw lead acquisition, and WhatsApp conversion desk.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 1.4.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/gamified_funnel_service.php';

$pdo = baby_katha_db();
GamifiedFunnelService::ensureSchema($pdo);
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-6">
    <!-- Header Banner -->
    <div class="bg-white border border-orange-200 rounded-3xl p-6 text-slate-900 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-teal-50 text-teal-700 border border-teal-200 inline-flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-bell text-teal-600"></i> PUSH NOTIFICATIONS & SPIN FUNNEL
                </span>
                <span class="text-xs text-slate-500">• ওয়েব পুশ ও গ্যামিফাইড স্পিন লিড</span>
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-bullhorn text-orange-500"></i>
                <span>ওয়েব পুশ ক্যাম্পেইন ও স্পিন-হুইল লিড কমান্ড হাব</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">রিয়েল-টাইম ব্রাউজার পুশ ব্রডকাস্ট, গ্যামিফাইড লাকি-ড্র লিড সংগ্রহ এবং ওয়ান-ক্লিক হোয়াটসঅ্যাপ কুপন কনভার্সন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <button type="button" onclick="PushCampaignsManager.openBroadcastModal()" class="px-4 py-2.5 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white font-black rounded-2xl text-xs shadow-md transition active:scale-95 flex items-center gap-2 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-paper-plane"></i> <span>+ নতুন পুশ ক্যাম্পেইন</span>
            </button>
            <button type="button" onclick="PushCampaignsManager.openHistoryDrawer()" class="px-4 py-2.5 bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-clock-rotate-left text-teal-600"></i> <span>ক্যাম্পেইন হিস্ট্রি</span>
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">স্পিন-হুইল লিড সংখ্যা</span>
            <strong id="kpiSpinLeads" class="text-2xl font-black text-teal-700">0 জন</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">অ্যাক্টিভ পুশ গ্রাহক</span>
            <strong id="kpiActiveSubs" class="text-2xl font-black text-emerald-800">0 জন</strong>
        </div>
        <div class="p-4 bg-sky-50/80 rounded-2xl border border-sky-100 shadow-xs">
            <span class="text-xs font-bold text-sky-700 uppercase block mb-1">মোট পুশ নোটিফিকেশন</span>
            <strong id="kpiTotalBroadcasts" class="text-2xl font-black text-sky-800">0 টি</strong>
        </div>
        <div class="p-4 bg-amber-50/80 rounded-2xl border border-amber-100 shadow-xs">
            <span class="text-xs font-bold text-amber-700 uppercase block mb-1">কুপন রিডিম কনভার্সন</span>
            <strong id="kpiRedemptionRate" class="text-2xl font-black text-amber-800">0.0%</strong>
        </div>
    </div>

    <!-- Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-dharmachakra text-teal-600"></i> স্পিন-হুইল বিজয়ী লিড তালিকা
            </span>
            <span id="leadsBadgeCount" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-teal-100 text-teal-800">0 লিড</span>
        </div>
        <div class="flex items-center gap-2 w-full md:w-auto" role="search">
            <div class="relative flex-1 md:w-72">
                <label for="searchLeadsInput" class="sr-only">নাম, ফোন বা কুপন খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="searchLeadsInput" name="search_leads" autocomplete="off" aria-label="নাম, ফোন বা কুপন খুঁজুন" placeholder="নাম, ফোন বা কুপন খুঁজুন..." oninput="PushCampaignsManager.onSearch(this.value)" class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <button onclick="PushCampaignsManager.refreshAll()" class="p-2 text-slate-500 hover:text-teal-600 hover:bg-slate-50 rounded-xl transition" title="রিফ্রেশ"><i class="fa-solid fa-arrows-rotate text-xs"></i></button>
        </div>
    </div>

    <!-- Leads Table & Mobile/Tablet Cards -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div id="leadsMobileCards" class="block lg:hidden p-4 space-y-3">
            <div class="p-6 text-center text-slate-400 text-xs">লোড হচ্ছে...</div>
        </div>
        <div id="pushLeadsTableWrap" class="hidden lg:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-xs uppercase">
                    <tr>
                        <th class="p-4">গ্রাহকের নাম ও ফোন</th>
                        <th class="p-4">অর্জিত প্রাইজ ও অফার</th>
                        <th class="p-4 text-center">কুপন কোড & ছাড়</th>
                        <th class="p-4 text-center">স্ট্যাটাস</th>
                        <th class="p-4">তারিখ ও সময়</th>
                        <th class="p-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="leadsTableBody" class="divide-y divide-slate-100 text-xs">
                    <tr><td colspan="6" class="p-8 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$pushProto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$pushOrigin = $pushProto . '://' . ($_SERVER['HTTP_HOST'] ?? 'mistyrani.store');
?>
<!-- Modal: New Push Broadcast -->
<div id="modalBroadcast" onclick="if(event.target===this)PushCampaignsManager.closeBroadcastModal()" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h3 class="font-black text-slate-900 text-base flex items-center gap-2">
                <i class="fa-solid fa-bullhorn text-teal-600"></i> নতুন পুশ নোটিফিকেশন ব্রডকাস্ট
            </h3>
            <button type="button" onclick="PushCampaignsManager.closeBroadcastModal()" aria-label="বন্ধ করুন" class="w-8 h-8 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="formBroadcast" onsubmit="PushCampaignsManager.submitBroadcast(event)" class="space-y-3 text-xs">
            <div>
                <label for="pushTitle" class="block font-bold text-slate-700 mb-1">ক্যাম্পেইন শিরোনাম (Title) *</label>
                <input type="text" id="pushTitle" name="title" autocomplete="off" aria-label="ক্যাম্পেইন শিরোনাম" required placeholder="🔥 আজকের বিশেষ ফ্ল্যাশ সেল শুরু!" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500 font-bold">
            </div>
            <div>
                <label for="pushBody" class="block font-bold text-slate-700 mb-1">বার্তা (Message Body) *</label>
                <textarea id="pushBody" name="body" autocomplete="off" aria-label="বার্তা" rows="3" required placeholder="আপনার পছন্দের প্রিমিয়াম প্রডাক্টে অতিরিক্ত ১৫% ছাড় উপভোগ করুন..." class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500"></textarea>
            </div>
            <div>
                <label for="pushTargetUrl" class="block font-bold text-slate-700 mb-1">টার্গেট ল্যান্ডিং পেজ URL *</label>
                <input type="url" id="pushTargetUrl" name="target_url" autocomplete="url" aria-label="টার্গেট ল্যান্ডিং পেজ URL" value="<?= htmlspecialchars($pushOrigin, ENT_QUOTES, 'UTF-8') ?>/" required class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500 font-mono">
            </div>
            <div>
                <label for="pushIconUrl" class="block font-bold text-slate-700 mb-1">আইকন বা ইমেজ URL</label>
                <input type="url" id="pushIconUrl" name="icon_url" autocomplete="url" aria-label="আইকন বা ইমেজ URL" value="<?= htmlspecialchars($pushOrigin, ENT_QUOTES, 'UTF-8') ?>/favicon.svg" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-teal-500 font-mono">
            </div>
            <button type="submit" id="btnSubmitBroadcast" class="w-full py-3 bg-teal-600 hover:bg-teal-700 text-white font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> <span>অবিলম্বে ব্রডকাস্ট করুন</span>
            </button>
        </form>
    </div>
</div>

<!-- Drawer: Campaign History -->
<div id="drawerCampaigns" onclick="if(event.target===this)PushCampaignsManager.closeHistoryDrawer()" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex justify-end hidden">
    <div class="bg-white w-full max-w-xl h-full p-6 shadow-2xl flex flex-col space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-teal-600"></i> পুশ ক্যাম্পেইন ব্রডকাস্ট হিস্ট্রি
            </h4>
            <button type="button" onclick="PushCampaignsManager.closeHistoryDrawer()" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="flex-1 overflow-x-auto overflow-y-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold text-[10px] uppercase">
                    <tr>
                        <th class="p-2.5">শিরোনাম ও বার্তা</th>
                        <th class="p-2.5 text-center">পৌঁছেছে</th>
                        <th class="p-2.5 text-center">ক্লিক</th>
                        <th class="p-2.5 text-right">তারিখ</th>
                    </tr>
                </thead>
                <tbody id="campaignsDrawerBody" class="divide-y divide-slate-100 text-xs">
                    <tr><td colspan="4" class="p-6 text-center text-slate-400">লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/js/modules/push_campaigns_broadcast_modal.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/push_campaigns_broadcast_modal.js') ?: time() ?>"></script>
<script src="../assets/js/push_campaigns_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/push_campaigns_manager.js') ?: time() ?>"></script>
<script>
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        ['modalBroadcast', 'drawerCampaigns'].forEach(id => {
            const el = document.getElementById(id);
            if (el && !el.classList.contains('hidden')) el.classList.add('hidden');
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
