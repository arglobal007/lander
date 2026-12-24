<?php
declare(strict_types=1);

/**
 * Enterprise Omni-Inbox Conversation List & Triage Sidebar Partial
 */
?>
<!-- Col 1: Conversations List & Triage Bar -->
<div id="inboxColList" class="inbox-side-col w-full lg:w-64 shrink-0 border-r border-slate-200 flex flex-col bg-slate-50/50 flex-1 lg:flex-none h-full min-h-0 overflow-hidden">
    <!-- Triage Tabs -->
    <div class="p-2.5 border-b border-slate-200 bg-white">
        <div class="flex items-center justify-between gap-0.5 p-1 bg-slate-100 rounded-xl text-[10.5px] text-slate-600">
            <button type="button" data-status="open" class="inbox-status-tab flex-1 py-1.5 px-1 rounded-lg text-center transition bg-white text-slate-900 shadow-xs font-bold whitespace-nowrap">
                Open <span id="inboxCountBadge" class="ml-0.5 px-1 py-0.2 rounded-full bg-slate-200 text-[9.5px]">0</span>
            </button>
            <button type="button" data-status="waiting" class="inbox-status-tab flex-1 py-1.5 px-1 rounded-lg text-center transition hover:text-slate-900 whitespace-nowrap">Waiting</button>
            <button type="button" data-status="snoozed" class="inbox-status-tab flex-1 py-1.5 px-1 rounded-lg text-center transition hover:text-slate-900 whitespace-nowrap">Later</button>
            <button type="button" data-status="done" class="inbox-status-tab flex-1 py-1.5 px-1 rounded-lg text-center transition hover:text-slate-900 whitespace-nowrap">Done</button>
        </div>

        <!-- Channel Pills (Single-row horizontal scroll on mobile/compact col) -->
        <div class="flex items-center gap-1 mt-2 pb-1 text-[10.5px] overflow-x-auto whitespace-nowrap">
            <button type="button" data-channel="all" class="inbox-channel-pill px-2 py-1 rounded-lg font-bold bg-emerald-500 text-white shrink-0 transition">সবগুলো</button>
            <button type="button" data-channel="messenger" class="inbox-channel-pill px-2 py-1 rounded-lg font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0 transition flex items-center gap-1">
                <i class="fa-brands fa-facebook-messenger text-blue-500"></i> FB
            </button>
            <button type="button" data-channel="whatsapp" class="inbox-channel-pill px-2 py-1 rounded-lg font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0 transition flex items-center gap-1">
                <i class="fa-brands fa-whatsapp text-emerald-500"></i> WA
            </button>
            <button type="button" data-channel="instagram" class="inbox-channel-pill px-2 py-1 rounded-lg font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0 transition flex items-center gap-1">
                <i class="fa-brands fa-instagram text-pink-500"></i> IG
            </button>
            <button type="button" data-channel="website" class="inbox-channel-pill px-2 py-1 rounded-lg font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0 transition flex items-center gap-1">
                <i class="fa-solid fa-globe text-indigo-500"></i> Web
            </button>
        </div>

        <!-- Search Input -->
        <div class="relative mt-2.5" role="search">
            <label for="inboxSearchInput" class="sr-only">নাম, ফোন, অর্ডার # বা কথা খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
            <input type="text" id="inboxSearchInput" name="inbox_search" placeholder="নাম, ফোন, অর্ডার # বা কথা খুঁজুন..." autocomplete="off" aria-label="নাম, ফোন, অর্ডার # বা কথা খুঁজুন" class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500">
        </div>
    </div>

    <!-- Scrollable List -->
    <div id="inboxListContainer" class="flex-1 min-h-0 overflow-y-auto divide-y divide-slate-100">
        <div class="p-8 text-center text-slate-400 text-xs">চ্যাট লোড হচ্ছে...</div>
    </div>
</div>
