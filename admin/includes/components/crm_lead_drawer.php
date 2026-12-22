<?php
declare(strict_types=1);

/**
 * KhajuraBazar CRM Lead 360° Offcanvas Drawer Component
 * Visual customer timeline, past order history, notes feed & workload assignment
 * 
 * Strict Line Limit: < 180 lines (FAANG Modular Rule)
 */
?>

<!-- Lead 360 Drawer Backdrop -->
<div id="drawerLeadBackdrop" onclick="CrmDrawer.close()" class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs transition-opacity duration-300 hidden opacity-0"></div>

<!-- Lead 360 Drawer Container -->
<aside id="drawerLead360" class="fixed inset-y-0 right-0 z-50 w-full max-w-lg bg-white shadow-2xl flex flex-col transform translate-x-full transition-transform duration-300 ease-in-out border-l border-slate-200">
    <!-- Drawer Header -->
    <div class="p-4 sm:p-5 border-b border-slate-100 bg-gradient-to-r from-purple-900 to-indigo-950 text-white flex items-center justify-between">
        <div class="flex items-center gap-3 min-w-0">
            <div id="dLeadAvatar" class="w-10 h-10 rounded-2xl bg-white/10 text-white flex items-center justify-center text-lg font-black shrink-0 border border-white/20">
                <i class="fa-solid fa-user"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h3 id="dLeadName" class="font-black text-sm sm:text-base text-white truncate">গ্রাহকের নাম</h3>
                    <span id="dLeadStageBadge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-purple-500 text-white uppercase shrink-0">Stage</span>
                </div>
                <div class="flex items-center gap-2 text-xs text-purple-200 mt-0.5">
                    <span id="dLeadPhone" class="font-mono">01XXXXXXXXX</span>
                    <span>•</span>
                    <span id="dLeadChannel" class="capitalize">চ্যানেল</span>
                </div>
            </div>
        </div>
        <button type="button" aria-label="বন্ধ করুন" onclick="CrmDrawer.close()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition active:scale-95 cursor-pointer">
            <i class="fa-solid fa-xmark text-sm"></i>
        </button>
    </div>

    <!-- Quick Action Ribbon -->
    <div class="bg-purple-50/70 p-3 border-b border-purple-100 flex items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-2">
            <a id="dLeadCallBtn" href="#" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-800 font-bold border border-slate-200 shadow-2xs flex items-center gap-1.5 transition active:scale-95">
                <i class="fa-solid fa-phone text-emerald-600"></i> <span>কল</span>
            </a>
            <button type="button" id="dLeadWhatsAppBtn" onclick="CrmDrawer.openWhatsApp()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-2xs flex items-center gap-1.5 transition active:scale-95">
                <i class="fa-brands fa-whatsapp text-sm"></i> <span>হোয়াটসঅ্যাপ</span>
            </button>
        </div>
        <button type="button" id="dLeadConvertBtn" onclick="CrmDrawer.openConvert()" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black shadow-xs flex items-center gap-1.5 transition active:scale-95">
            <i class="fa-solid fa-cart-shopping"></i> <span>১-ক্লিক অর্ডার</span>
        </button>
    </div>

    <!-- Drawer Scrollable Content -->
    <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 text-xs">
        <!-- Card 1: Deal & Target Product -->
        <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-2">
            <div class="flex items-center justify-between">
                <span class="font-bold text-slate-500 uppercase text-[10px]">টার্গেট পণ্য ও সম্ভাব্য ভ্যালু</span>
                <strong id="dLeadValue" class="text-base font-black text-slate-900 font-mono">৳0</strong>
            </div>
            <div class="flex items-center gap-2 text-slate-800 font-semibold text-xs">
                <i class="fa-solid fa-box text-purple-600"></i>
                <span id="dLeadProduct">পণ্য লোড হচ্ছে...</span>
            </div>
        </div>

        <!-- Card 2: Customer Lifetime Order History (AiPraktor Feature) -->
        <div class="p-3.5 bg-gradient-to-br from-indigo-50/50 to-purple-50/50 rounded-2xl border border-indigo-100 space-y-2">
            <div class="flex items-center justify-between">
                <span class="font-black text-indigo-950 text-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i> লাইফটাইম পারচেজ হিস্ট্রি
                </span>
                <span id="dVipBadge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-100 text-indigo-800">নতুন গ্রাহক</span>
            </div>
            <div class="grid grid-cols-2 gap-2 text-center py-1">
                <div class="p-2 bg-white rounded-xl border border-indigo-50 shadow-2xs">
                    <span class="text-[10px] text-slate-500 block">মোট অর্ডার</span>
                    <strong id="dHistCount" class="text-sm font-black text-slate-900">0</strong>
                </div>
                <div class="p-2 bg-white rounded-xl border border-indigo-50 shadow-2xs">
                    <span class="text-[10px] text-slate-500 block">মোট স্পেন্ড</span>
                    <strong id="dHistSpent" class="text-sm font-black text-emerald-700">৳0</strong>
                </div>
            </div>
            <div id="dPastOrdersList" class="space-y-1.5 pt-1 text-[11px]"></div>
        </div>

        <!-- Card 3: Staff Assignment & Ownership -->
        <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-2">
            <label for="dStaffSelect" class="font-bold text-slate-500 uppercase text-[10px] block">স্টাফ অ্যাসাইনমেন্ট ও দায়িত্ব</label>
            <div class="flex items-center gap-2">
                <select id="dStaffSelect" name="assigned_staff_id" aria-label="স্টাফ অ্যাসাইনমেন্ট ও দায়িত্ব" class="flex-1 p-2 rounded-xl border border-slate-200 bg-white font-bold text-slate-800 text-xs focus:ring-2 focus:ring-purple-500 focus:outline-none">
                    <option value="0">কারো কাছে অ্যাসাইন করা নেই</option>
                </select>
                <button type="button" onclick="CrmDrawer.submitAssign()" class="px-3 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl shadow-xs transition active:scale-95 shrink-0">
                    সেভ
                </button>
            </div>
        </div>

        <!-- Card 4: Activity Timeline & Notes Feed -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <span class="font-black text-slate-900 text-xs flex items-center gap-1.5">
                    <i class="fa-solid fa-list-check text-purple-600"></i> অ্যাক্টিভিটি টাইমলাইন ও নোটস
                </span>
                <span id="dActCount" class="text-[10px] font-bold text-slate-400">0 এন্ট্রি</span>
            </div>

            <!-- Add Note Form -->
            <form onsubmit="event.preventDefault(); CrmDrawer.submitNote();" class="space-y-2">
                <label for="dNewNote" class="sr-only">নোট লিখুন</label>
                <textarea id="dNewNote" name="new_note" autocomplete="off" aria-label="নোট লিখুন" rows="2" placeholder="গ্রাহকের সাথে কি কথা হলো নোট রাখুন..." required class="w-full p-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-purple-500 focus:outline-none text-xs bg-white"></textarea>
                <button type="submit" id="btnSubmitNote" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-black rounded-xl shadow-xs transition active:scale-98 flex items-center justify-center gap-1.5 text-xs">
                    <i class="fa-solid fa-plus"></i> <span>নোট সংরক্ষণ করুন</span>
                </button>
            </form>

            <!-- Chronological Timeline Stream -->
            <div id="dTimelineFeed" class="space-y-2.5 pt-2 relative border-l-2 border-slate-200 ml-3 pl-4">
                <div class="text-slate-400 italic text-[11px]">টাইমলাইন লোড হচ্ছে...</div>
            </div>
        </div>
    </div>
</aside>
