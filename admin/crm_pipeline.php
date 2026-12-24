<?php
declare(strict_types=1);

/**
 * KhajuraBazar Visual Kanban CRM Pipeline & "To Chase" Hot Leads Hub
 * AiPraktor-Grade 5-Stage Drag & Drop Lead Board & Drop-off Retargeting Desk
 * 
 * Strict Line Limit: < 220 lines
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/crm_lead_service.php';
require_once __DIR__ . '/../includes/services/inbox_checkout_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

CrmLeadService::ensureSchema($pdo);
$products = InboxCheckoutService::searchProducts($pdo, $tenantId, '', 10);
?>

<div class="max-w-7xl mx-auto space-y-6 min-w-0 pb-24 lg:pb-6">
    <!-- Header Banner (Clean White + Orange VIP Theme) -->
    <div class="relative overflow-hidden bg-white rounded-3xl p-4 sm:p-6 border border-orange-200/90 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600"></div>
        <div>
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-orange-50 text-orange-700 border border-orange-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-table-columns text-orange-500"></i> AIPRAKTOR CRM PIPELINE
                </span>
                <span class="text-xs text-slate-500">• ৫-ধাপের লিড রূপান্তর ও ড্রপ-অফ রিকভারি</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-orange-500"></i>
                <span>ভিজ্যুয়াল লিড সিআরএম ও কানবান পাইপলাইন</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">দাম জেনে থেমে যাওয়া লিড পুনরুদ্ধার ➔ ৫-স্টেজ ড্র্যাগ অ্যান্ড ড্রপ ➔ ১-ক্লিক ফ্ল্যাশ ব্রডকাস্ট।</p>
        </div>
        <div class="flex flex-wrap lg:flex-nowrap items-center gap-2 shrink-0">
            <button type="button" onclick="CrmActions.openAddLeadModal()" class="whitespace-nowrap px-3.5 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-black rounded-2xl text-xs shadow-sm transition active:scale-95 flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-user-plus"></i> <span>নতুন লিড</span>
            </button>
            <button type="button" onclick="CrmActions.openBroadcastModal()" class="whitespace-nowrap px-3.5 py-2 bg-amber-100 hover:bg-amber-200 text-amber-900 border border-amber-300 font-black rounded-2xl text-xs shadow-2xs transition active:scale-95 flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-bolt text-orange-600"></i> <span>ফ্ল্যাশ অফার</span>
            </button>
            <a href="inbox.php" class="whitespace-nowrap px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-inbox text-orange-500"></i> <span>ইনবক্স</span>
            </a>
        </div>
    </div>

    <!-- Overdue Callback Urgent Banner -->
    <div id="crmOverdueBanner" class="hidden p-3.5 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 font-black text-xs flex items-center justify-between shadow-md">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-bell text-sm animate-bounce"></i>
            <span id="crmOverdueText">⏰ আপনার ১টি শিডিউল্ড কলব্যাক অপেক্ষমাণ রয়েছে!</span>
        </div>
        <button type="button" onclick="CrmPipeline.setFilter('callbacks')" class="px-3 py-1.5 bg-slate-950 hover:bg-slate-900 text-white rounded-xl text-[11px] font-bold transition shadow-2xs">
            কলব্যাক দেখুন ➔
        </button>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">মোট সক্রিয় লিড</span>
            <strong id="kpiTotalLeads" class="text-2xl font-black text-slate-900">0</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">পাইপলাইন ভ্যালু (সম্ভাব্য)</span>
            <strong id="kpiPipelineValue" class="text-2xl font-black text-emerald-800">৳0</strong>
        </div>
        <div class="p-4 bg-rose-50/80 rounded-2xl border border-rose-100 shadow-xs">
            <span class="text-xs font-bold text-rose-700 uppercase block mb-1 flex items-center gap-1.5">
                <i class="fa-solid fa-fire text-rose-500 animate-pulse"></i> To Chase (ড্রপ-অফ)
            </span>
            <strong id="kpiToChase" class="text-2xl font-black text-rose-800">0</strong>
        </div>
        <div class="p-4 bg-purple-50/80 rounded-2xl border border-purple-100 shadow-xs">
            <span class="text-xs font-bold text-purple-700 uppercase block mb-1">⏰ শিডিউল্ড কলব্যাক</span>
            <strong id="kpiCallbacks" class="text-2xl font-black text-purple-800">0</strong>
        </div>
    </div>

    <!-- Filter Pills & Search Bar -->
    <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-nowrap overflow-x-auto items-center gap-2 max-w-full pb-0.5">
            <button type="button" onclick="CrmPipeline.setFilter('all')" id="btnFilterAll" class="px-3 py-1.5 rounded-xl text-xs font-black bg-purple-600 text-white transition whitespace-nowrap shrink-0">
                সকল লিড
            </button>
            <button type="button" onclick="CrmPipeline.setFilter('to_chase')" id="btnFilterChase" class="px-3 py-1.5 rounded-xl text-xs font-black bg-slate-100 text-slate-700 hover:bg-slate-200 transition flex items-center gap-1 whitespace-nowrap shrink-0">
                <span>🔥 To Chase বাস্কেট</span>
                <span id="badgeChaseCount" class="px-1.5 py-0.5 rounded-full text-[10px] bg-rose-500 text-white font-bold">0</span>
            </button>
            <button type="button" onclick="CrmPipeline.setFilter('callbacks')" id="btnFilterCallbacks" class="px-3 py-1.5 rounded-xl text-xs font-black bg-slate-100 text-slate-700 hover:bg-slate-200 transition whitespace-nowrap shrink-0">
                ⏰ শিডিউল্ড কলব্যাক
            </button>
        </div>
        <div class="flex items-center gap-2">
            <div class="relative w-48 sm:w-60">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2 text-slate-400 text-xs"></i>
                <input type="text" id="crmSearchInput" aria-label="নাম, ফোন বা পণ্য দিয়ে লিড খুঁজুন" placeholder="নাম, ফোন বা পণ্য খুঁজুন..." oninput="CrmPipeline.setSearch(this.value)" class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-purple-400">
            </div>
            <button type="button" onclick="CrmPipeline.loadPipeline()" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-rotate-right"></i> <span>রিফ্রেশ</span>
            </button>
        </div>
    </div>

    <!-- 5-Stage Kanban Board Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3.5 items-start min-h-[600px] pb-8">
        <!-- Col 1: New Lead -->
        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-3 flex flex-col min-w-0">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200">
                <div class="flex items-center gap-1.5 font-black text-xs text-sky-800">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span> 📥 নতুন লিড
                </div>
                <span id="colCount_new" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-sky-100 text-sky-800">0</span>
            </div>
            <div id="col_new" data-stage="new" class="kanban-dropzone space-y-2.5 min-h-[450px]"></div>
        </div>

        <!-- Col 2: Contacted -->
        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-3 flex flex-col min-w-0">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200">
                <div class="flex items-center gap-1.5 font-black text-xs text-indigo-800">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span> 💬 যোগাযোগ চলছে
                </div>
                <span id="colCount_contacted" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 text-indigo-800">0</span>
            </div>
            <div id="col_contacted" data-stage="contacted" class="kanban-dropzone space-y-2.5 min-h-[450px]"></div>
        </div>

        <!-- Col 3: Hot Follow-up -->
        <div class="bg-amber-50/50 rounded-2xl border border-amber-200 p-3 flex flex-col min-w-0">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-amber-200">
                <div class="flex items-center gap-1.5 font-black text-xs text-amber-900">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> 🔥 হট ফলো-আপ
                </div>
                <span id="colCount_hot_followup" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-200 text-amber-900">0</span>
            </div>
            <div id="col_hot_followup" data-stage="hot_followup" class="kanban-dropzone space-y-2.5 min-h-[450px]"></div>
        </div>

        <!-- Col 4: Won / Ordered -->
        <div class="bg-emerald-50/50 rounded-2xl border border-emerald-200 p-3 flex flex-col min-w-0">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-emerald-200">
                <div class="flex items-center gap-1.5 font-black text-xs text-emerald-900">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> 🎉 অর্ডার কনফার্ম
                </div>
                <span id="colCount_won" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-200 text-emerald-900">0</span>
            </div>
            <div id="col_won" data-stage="won" class="kanban-dropzone space-y-2.5 min-h-[450px]"></div>
        </div>

        <!-- Col 5: Lost / Dropped -->
        <div class="bg-slate-100/70 rounded-2xl border border-slate-200 p-3 flex flex-col min-w-0">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200">
                <div class="flex items-center gap-1.5 font-black text-xs text-slate-600">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span> ❄️ ড্রপড / ক্লোজড
                </div>
                <span id="colCount_lost" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 text-slate-700">0</span>
            </div>
            <div id="col_lost" data-stage="lost" class="kanban-dropzone space-y-2.5 min-h-[450px]"></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/components/crm_modals.php'; ?>
<?php require_once __DIR__ . '/includes/components/crm_convert_modal.php'; ?>
<?php require_once __DIR__ . '/includes/components/crm_lead_drawer.php'; ?>
<?php require_once __DIR__ . '/includes/components/crm_broadcast_modal.php'; ?>

<script src="../assets/js/crm_actions.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_actions.js') ?: time() ?>"></script>
<script src="../assets/js/modules/crm_drawer_renderer.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/crm_drawer_renderer.js') ?: time() ?>"></script>
<script src="../assets/js/crm_drawer.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_drawer.js') ?: time() ?>"></script>
<script src="../assets/js/crm_broadcast.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_broadcast.js') ?: time() ?>"></script>
<script src="../assets/js/crm_pipeline.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_pipeline.js') ?: time() ?>"></script>
<script>
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        ['modalAddLead', 'modalCallback', 'modalConvertOrder'].forEach(id => {
            document.getElementById(id)?.classList.add('hidden');
        });
        if (typeof CrmBroadcast !== 'undefined' && CrmBroadcast.closeModal) CrmBroadcast.closeModal();
        if (typeof CrmDrawer !== 'undefined' && CrmDrawer.close) CrmDrawer.close();
        if (window.CrmDrawer?.close) window.CrmDrawer.close();
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
