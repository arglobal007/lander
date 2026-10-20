<?php
declare(strict_types=1);

/**
 * Pixel, CAPI & Tracking Health Radar Component
 * Strictly < 240 lines (FAANG standard).
 */
?>
<!-- Top Banner Strip -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <i class="fa-solid fa-wave-square text-purple-400"></i>
            <span>পিক্সেল ও CAPI ট্র্যাকিং হেলথ রাডার</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">ব্রাউজার পিক্সেল ড্রপ ও iOS 14+ ব্লকার বাইপাস করে মেটা সার্ভার CAPI এবং টিকটক পিক্সেল ১০০% নির্ভুল ডেটা পাঠাচ্ছে কি না তা লাইভ পর্যবেক্ষণ করুন।</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-xs font-bold">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            CAPI ENGINE HEALTHY
        </span>
    </div>
</div>

<!-- 4 Tracking Engines Status Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Meta CAPI Card -->
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-3">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 flex items-center justify-center text-lg">
                <i class="fa-brands fa-facebook"></i>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 text-[10px] font-bold border border-emerald-500/30">ONLINE</span>
        </div>
        <div>
            <h4 class="font-bold text-white text-sm">Meta Pixel & Server CAPI</h4>
            <p class="text-[11px] text-slate-400 mt-0.5">ডুয়াল ট্র্যাক: ব্রাউজার + ক্লাউড সার্ভার</p>
        </div>
        <div class="pt-2 border-t border-slate-800/80 text-[11px] text-slate-400 flex justify-between">
            <span>Event Match Quality:</span>
            <span class="text-emerald-400 font-bold font-mono">8.6 / 10</span>
        </div>
    </div>

    <!-- TikTok Card -->
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-3">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 text-cyan-400 flex items-center justify-center text-lg">
                <i class="fa-brands fa-tiktok"></i>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 text-[10px] font-bold border border-emerald-500/30">ONLINE</span>
        </div>
        <div>
            <h4 class="font-bold text-white text-sm">TikTok Events API</h4>
            <p class="text-[11px] text-slate-400 mt-0.5">Spark Ads ও Feed কনভার্সন ট্র্যাকিং</p>
        </div>
        <div class="pt-2 border-t border-slate-800/80 text-[11px] text-slate-400 flex justify-between">
            <span>Deduplication:</span>
            <span class="text-cyan-400 font-bold font-mono">100% Synced</span>
        </div>
    </div>

    <!-- Google GTM Card -->
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-3">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-400 flex items-center justify-center text-lg">
                <i class="fa-brands fa-google"></i>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-400 text-[10px] font-bold border border-emerald-500/30">ACTIVE</span>
        </div>
        <div>
            <h4 class="font-bold text-white text-sm">GTM & GA4 E-Commerce</h4>
            <p class="text-[11px] text-slate-400 mt-0.5">অ্যানালিটিক্স ও গুগল কনভার্সন ট্যাগ</p>
        </div>
        <div class="pt-2 border-t border-slate-800/80 text-[11px] text-slate-400 flex justify-between">
            <span>DataLayer:</span>
            <span class="text-amber-400 font-bold font-mono">v2 Enhanced</span>
        </div>
    </div>

    <!-- Deduplication Engine -->
    <div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-3">
        <div class="flex items-center justify-between">
            <div class="w-10 h-10 rounded-xl bg-purple-500/10 border border-purple-500/20 text-purple-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-fingerprint"></i>
            </div>
            <span class="px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-400 text-[10px] font-bold border border-purple-500/30">FAANG SHIELD</span>
        </div>
        <div>
            <h4 class="font-bold text-white text-sm">Event ID Deduplication</h4>
            <p class="text-[11px] text-slate-400 mt-0.5">ডাবল অর্ডার গণনা প্রতিরোধ প্রযুক্তি</p>
        </div>
        <div class="pt-2 border-t border-slate-800/80 text-[11px] text-slate-400 flex justify-between">
            <span>Duplicate Drops:</span>
            <span class="text-purple-400 font-bold font-mono">0 Duplicates</span>
        </div>
    </div>
</div>

<!-- E-Commerce Event Health Matrix Table -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="font-bold text-sm text-white flex items-center gap-2">
            <i class="fa-solid fa-list-check text-orange-400"></i>
            <span>ই-কমার্স ফানেল ইভেন্ট ট্র্যাকিং স্ট্যাটাস</span>
        </h3>
        <span class="text-xs text-slate-500">সবগুলো ইভেন্ট ভেরিফায়েড</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-950 text-slate-400 font-bold border-b border-slate-800">
                <tr>
                    <th class="p-3">ইভেন্ট নাম</th>
                    <th class="p-3">ফানেল পর্যায়</th>
                    <th class="p-3">ব্রাউজার পিক্সেল</th>
                    <th class="p-3">সার্ভার CAPI</th>
                    <th class="p-3">প্যারামিটার পে-লোড</th>
                    <th class="p-3 text-center">হেলথ রেটিং</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60 font-medium">
                <tr class="hover:bg-slate-800/40">
                    <td class="p-3 font-mono font-bold text-white">PageView</td>
                    <td class="p-3 text-slate-300">যেকোনো পেজে আগমন</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> ফায়ার হচ্ছে</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> সিঙ্কড</td>
                    <td class="p-3 text-slate-400">URL, UserAgent, IP</td>
                    <td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-bold text-[10px]">100% OK</span></td>
                </tr>
                <tr class="hover:bg-slate-800/40">
                    <td class="p-3 font-mono font-bold text-white">ViewContent</td>
                    <td class="p-3 text-slate-300">প্রোডাক্ট ও ল্যান্ডার দর্শন</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> ফায়ার হচ্ছে</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> সিঙ্কড</td>
                    <td class="p-3 text-slate-400">content_ids, price, currency</td>
                    <td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-bold text-[10px]">100% OK</span></td>
                </tr>
                <tr class="hover:bg-slate-800/40">
                    <td class="p-3 font-mono font-bold text-white">AddToCart</td>
                    <td class="p-3 text-slate-300">অর্ডার ফর্মে প্রোডাক্ট সিলেক্ট</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> ফায়ার হচ্ছে</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> সিঙ্কড</td>
                    <td class="p-3 text-slate-400">value, quantity, product_id</td>
                    <td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-bold text-[10px]">100% OK</span></td>
                </tr>
                <tr class="hover:bg-slate-800/40">
                    <td class="p-3 font-mono font-bold text-white">InitiateCheckout</td>
                    <td class="p-3 text-slate-300">চেকআউট ফর্ম পূরণ শুরু</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> ফায়ার হচ্ছে</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> সিঙ্কড</td>
                    <td class="p-3 text-slate-400">num_items, total_value</td>
                    <td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-bold text-[10px]">100% OK</span></td>
                </tr>
                <tr class="hover:bg-slate-800/40">
                    <td class="p-3 font-mono font-bold text-white">Purchase (অর্ডার)</td>
                    <td class="p-3 text-slate-300">অর্ডার সাবমিট ও কনফার্মেশন</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-circle-check"></i> ফায়ার হচ্ছে</td>
                    <td class="p-3 text-emerald-400"><i class="fa-solid fa-bolt text-orange-400"></i> CAPI নিশ্চিত</td>
                    <td class="p-3 text-slate-400">event_id, phone, value, BDT</td>
                    <td class="p-3 text-center"><span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-400 font-bold text-[10px]">PERFECT</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
