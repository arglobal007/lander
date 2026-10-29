<?php
declare(strict_types=1);

/**
 * Employee CRM Pipeline & Hot Leads Mobile Desk View Component
 * Smartphone-optimized 1-tap call, WhatsApp, and instant order conversion
 * 
 * Strict Line Limit: < 220 lines (FAANG Modular Rule)
 */

$empObj = baby_katha_current_employee() ?? [];
$empName = htmlspecialchars(trim((string)($empObj['name'] ?? 'Employee')));
?>

<div class="space-y-4">
    <!-- Mobile Header Card -->
    <div class="bg-gradient-to-r from-purple-950 via-slate-900 to-indigo-950 rounded-3xl p-5 text-white shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-purple-400/20 text-purple-300 border border-purple-400/30 flex items-center gap-1">
                    <i class="fa-solid fa-fire text-rose-400 animate-pulse"></i> CRM RETARGETING DESK
                </span>
                <span class="text-[11px] text-slate-300">• <?= $empName ?>-এর লিড ডেস্ক</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-white flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-purple-400"></i>
                <span>সিআরএম লিড ফলো-আপ ও রূপান্তর</span>
            </h1>
            <p class="text-xs text-slate-300 mt-0.5">চ্যাটে দাম জেনে থেমে যাওয়া গ্রাহকদের ১-ট্যাপে রি-টার্গেট করুন এবং সরাসরি অর্ডারে রূপান্তর করুন।</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" onclick="CrmActions.openAddLeadModal()" class="px-3 py-2 bg-gradient-to-r from-purple-500 to-indigo-500 hover:from-purple-600 hover:to-indigo-600 text-white font-black rounded-xl text-xs shadow-md transition active:scale-95 flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-user-plus"></i> <span>+ লিড</span>
            </button>
            <button type="button" onclick="CrmActions.openBroadcastModal()" class="px-3 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 font-black rounded-xl text-xs shadow-md transition active:scale-95 flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-bolt"></i> <span>⚡ অফার</span>
            </button>
            <button type="button" onclick="CrmPipeline.loadPipeline()" class="p-2 bg-white/10 hover:bg-white/20 text-white rounded-xl text-xs transition cursor-pointer" title="রিফ্রেশ">
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>
    </div>

    <!-- Overdue Callback Urgent Banner -->
    <div id="crmOverdueBanner" class="hidden p-3 rounded-2xl bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 font-black text-xs flex items-center justify-between shadow-md">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-bell text-sm animate-bounce"></i>
            <span id="crmOverdueText">⏰ আপনার কলব্যাক অপেক্ষমাণ!</span>
        </div>
        <button type="button" onclick="CrmPipeline.setFilter('callbacks')" class="px-2.5 py-1 bg-slate-950 hover:bg-slate-900 text-white rounded-xl text-[10px] font-bold transition cursor-pointer">
            দেখুন ➔
        </button>
    </div>

    <!-- 4 Tactile KPI Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
        <div onclick="CrmPipeline.setFilter('all')" class="cursor-pointer p-3.5 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xs hover:border-purple-300 dark:hover:border-purple-500 transition">
            <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase block mb-0.5">মোট সক্রিয় লিড</span>
            <strong id="kpiTotalLeads" class="text-xl font-black text-slate-900 dark:text-slate-100">0</strong>
        </div>
        <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/40 rounded-2xl border border-emerald-100 dark:border-emerald-800 shadow-2xs">
            <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 uppercase block mb-0.5">পাইপলাইন ভ্যালু</span>
            <strong id="kpiPipelineValue" class="text-xl font-black text-emerald-800 dark:text-emerald-200">৳0</strong>
        </div>
        <div onclick="CrmPipeline.setFilter('to_chase')" class="cursor-pointer p-3.5 bg-rose-50/70 dark:bg-rose-950/40 rounded-2xl border border-rose-100 dark:border-rose-800 shadow-2xs hover:border-rose-300 dark:hover:border-rose-500 transition">
            <span class="text-[10px] font-bold text-rose-700 dark:text-rose-300 uppercase block mb-0.5 flex items-center gap-1">
                <i class="fa-solid fa-fire text-rose-500 animate-pulse"></i> To Chase
            </span>
            <strong id="kpiToChase" class="text-xl font-black text-rose-800 dark:text-rose-200">0</strong>
        </div>
        <div onclick="CrmPipeline.setFilter('callbacks')" class="cursor-pointer p-3.5 bg-purple-50/70 dark:bg-purple-950/40 rounded-2xl border border-purple-100 dark:border-purple-800 shadow-2xs hover:border-purple-300 dark:hover:border-purple-500 transition">
            <span class="text-[10px] font-bold text-purple-700 dark:text-purple-300 uppercase block mb-0.5">⏰ কলব্যাক</span>
            <strong id="kpiCallbacks" class="text-xl font-black text-purple-800 dark:text-purple-200">0</strong>
        </div>
    </div>

    <!-- Horizontal Swipeable Filter Bar for Mobile Phones -->
    <div class="bg-white dark:bg-slate-900 p-2.5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xs flex items-center gap-1.5 overflow-x-auto no-scrollbar text-xs">
        <button type="button" onclick="CrmPipeline.setFilter('all')" id="btnFilterAll" class="px-3 py-1.5 rounded-xl font-black bg-purple-600 text-white shrink-0 transition cursor-pointer">
            সকল লিড
        </button>
        <button type="button" onclick="CrmPipeline.setFilter('to_chase')" id="btnFilterChase" class="px-3 py-1.5 rounded-xl font-black bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-750 shrink-0 transition flex items-center gap-1 cursor-pointer">
            <span>🔥 To Chase বাস্কেট</span>
            <span id="badgeChaseCount" class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-500 text-white font-bold">0</span>
        </button>
        <button type="button" onclick="CrmPipeline.setFilter('callbacks')" id="btnFilterCallbacks" class="px-3 py-1.5 rounded-xl font-black bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-750 shrink-0 transition cursor-pointer">
            ⏰ শিডিউল্ড কলব্যাক
        </button>
    </div>

    <!-- Mobile-First 5-Stage Kanban Grid (Responsive Swipe & Multi-Column) -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-3 items-start min-h-[500px] pb-12 overflow-x-auto">
        <!-- Col 1: New -->
        <div class="bg-slate-50/90 dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-2.5 flex flex-col min-w-[260px]">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200 dark:border-slate-800">
                <span class="font-black text-xs text-sky-800 dark:text-sky-300 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span> 📥 নতুন লিড
                </span>
                <span id="colCount_new" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-sky-100 dark:bg-sky-950 text-sky-800 dark:text-sky-300">0</span>
            </div>
            <div id="col_new" data-stage="new" class="kanban-dropzone space-y-2 min-h-[350px]"></div>
        </div>

        <!-- Col 2: Contacted -->
        <div class="bg-slate-50/90 dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-2.5 flex flex-col min-w-[260px]">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200 dark:border-slate-800">
                <span class="font-black text-xs text-indigo-800 dark:text-indigo-300 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-indigo-500"></span> 💬 যোগাযোগ চলছে
                </span>
                <span id="colCount_contacted" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 dark:bg-indigo-950 text-indigo-800 dark:text-indigo-300">0</span>
            </div>
            <div id="col_contacted" data-stage="contacted" class="kanban-dropzone space-y-2 min-h-[350px]"></div>
        </div>

        <!-- Col 3: Hot Follow-up -->
        <div class="bg-amber-50/40 dark:bg-amber-950/20 rounded-2xl border border-amber-200 dark:border-amber-800/40 p-2.5 flex flex-col min-w-[260px]">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-amber-200 dark:border-amber-800/40">
                <span class="font-black text-xs text-amber-900 dark:text-amber-300 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span> 🔥 হট ফলো-আপ
                </span>
                <span id="colCount_hot_followup" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-200 dark:bg-amber-950 text-amber-900 dark:text-amber-300">0</span>
            </div>
            <div id="col_hot_followup" data-stage="hot_followup" class="kanban-dropzone space-y-2 min-h-[350px]"></div>
        </div>

        <!-- Col 4: Won -->
        <div class="bg-emerald-50/40 dark:bg-emerald-950/20 rounded-2xl border border-emerald-200 dark:border-emerald-800/40 p-2.5 flex flex-col min-w-[260px]">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-emerald-200 dark:border-emerald-800/40">
                <span class="font-black text-xs text-emerald-900 dark:text-emerald-300 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> 🎉 কনফার্ম অর্ডার
                </span>
                <span id="colCount_won" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-200 dark:bg-emerald-950 text-emerald-900 dark:text-emerald-300">0</span>
            </div>
            <div id="col_won" data-stage="won" class="kanban-dropzone space-y-2 min-h-[350px]"></div>
        </div>

        <!-- Col 5: Lost -->
        <div class="bg-slate-100/60 dark:bg-slate-900/60 rounded-2xl border border-slate-200 dark:border-slate-800 p-2.5 flex flex-col min-w-[260px]">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200 dark:border-slate-800">
                <span class="font-black text-xs text-slate-600 dark:text-slate-400 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span> ❄️ ড্রপড / ক্লোজড
                </span>
                <span id="colCount_lost" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300">0</span>
            </div>
            <div id="col_lost" data-stage="lost" class="kanban-dropzone space-y-2 min-h-[350px]"></div>
        </div>
    </div>
</div>
