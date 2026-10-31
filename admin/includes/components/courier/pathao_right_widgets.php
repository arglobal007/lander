<?php
declare(strict_types=1);

/**
 * Component: Pathao Official Right Sidebar Widgets
 * 100% Authentic Clone of merchant.pathao.com/courier/dashboard Side Widgets.
 * Strictly < 160 lines (FAANG Rule 3 Compliant).
 * @version 3.0.0
 */

$pickupStoreName = (string)($ptSnapshot['primary_store'] ?? 'Misty Rani Shop(Jashore)');
$pickupStoreId = (string)($ptSnapshot['primary_store_id'] ?? '258728');
$pickupHubId = (int)($ptSnapshot['hub_id'] ?? 67);
$pickupAddress = (string)($ptSnapshot['store_address'] ?? 'JASHORE, BAGHERPARA, KHAJURA BAZAR');
?>

<div class="space-y-4">
    <!-- Widget 1: Pick-up Summary Card -->
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-4 sm:p-5 hover:border-red-200 transition">
        <div class="flex items-center justify-between text-xs font-bold text-gray-700 cursor-pointer group">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-red-50 text-[#EA0029] flex items-center justify-center text-sm shadow-2xs">
                    <i class="fa-solid fa-box-open"></i>
                </span>
                <span class="text-sm font-black text-gray-900">Pick-up summary</span>
            </div>
            <i class="fa-solid fa-chevron-right text-gray-400 group-hover:translate-x-0.5 transition-transform text-xs"></i>
        </div>
        <div class="mt-3 p-3 bg-gray-50/80 rounded-xl border border-gray-100 text-xs space-y-1.5">
            <div class="flex items-center justify-between">
                <span class="text-gray-500 font-semibold">Primary Store:</span>
                <span class="font-bold text-gray-900 truncate max-w-[150px]"><?= htmlspecialchars($pickupStoreName) ?></span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-gray-500 font-semibold">Store & Hub ID:</span>
                <span class="font-mono font-bold text-[#EA0029]">#<?= htmlspecialchars($pickupStoreId) ?> (Hub #<?= $pickupHubId ?>)</span>
            </div>
            <div class="flex items-center justify-between pt-1 border-t border-gray-200/60 text-[11px]">
                <span class="text-emerald-700 font-bold flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span> Rider Assigned
                </span>
                <span class="text-gray-400">Regular Pickup: 4 PM</span>
            </div>
        </div>
    </div>

    <!-- Widget 2: Promo Banner (পাঠাও কমার্স ব্যবহার করলে পাবেন ১০টি ফ্রি ডেলিভারি!) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-amber-50 via-rose-50 to-orange-100 border border-amber-200/60 p-4 shadow-xs">
        <div class="relative z-10 space-y-2">
            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white shadow-2xs">SPECIAL OFFER</span>
            <h4 class="text-sm font-black text-gray-900 leading-snug">
                পাঠাও কমার্স ব্যবহার করলে পাবেন ১০টি ফ্রি ডেলিভারি!
            </h4>
            <p class="text-[11px] text-gray-600 font-medium leading-relaxed">
                আপনার বিজনেসের সেলস বৃদ্ধি করুন পাঠাও এর স্মার্ট মার্চেন্ট টুলস দিয়ে।
            </p>
            <button type="button" onclick="alert('অফারটি আপনার মার্চেন্ট একাউন্টে সক্রিয় করা হয়েছে!');" class="mt-1 px-3 py-1.5 bg-[#EA0029] hover:bg-[#c90023] text-white text-xs font-bold rounded-lg shadow-2xs transition cursor-pointer">
                বিস্তারিত দেখুন <i class="fa-solid fa-arrow-right text-[10px] ml-1"></i>
            </button>
        </div>
        <div class="absolute -right-4 -bottom-4 w-28 h-28 opacity-20 pointer-events-none">
            <i class="fa-solid fa-motorcycle text-8xl text-[#EA0029]"></i>
        </div>
    </div>

    <!-- Widget 3: InstaPay Promo Card -->
    <div class="rounded-2xl bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200/80 p-4 shadow-xs space-y-2">
        <div class="flex items-center justify-between">
            <span class="text-xs font-black text-blue-900 uppercase tracking-wider flex items-center gap-1.5">
                <i class="fa-solid fa-bolt text-blue-600"></i> InstaPay
            </span>
            <button type="button" class="w-6 h-6 rounded-lg bg-blue-600 hover:bg-blue-700 text-white flex items-center justify-center text-xs shadow-2xs transition">
                <i class="fa-solid fa-arrow-right"></i>
            </button>
        </div>
        <div class="text-xs font-black text-gray-900">
            Get paid just after the delivery
        </div>
        <div class="text-[11px] text-gray-600 leading-relaxed">
            Avoid 2-3 days waiting, receive your COD payments directly in your account immediately after delivery.
        </div>
    </div>

    <!-- Widget 4: Agent Messages (7 New >) -->
    <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-4 sm:p-5 space-y-3">
        <div class="flex items-center justify-between text-xs font-bold text-gray-700 cursor-pointer group">
            <div class="flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center text-sm shadow-2xs">
                    <i class="fa-solid fa-headset text-[#EA0029]"></i>
                </span>
                <span class="text-sm font-black text-gray-900">Agent Messages</span>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700 flex items-center gap-1">
                7 New <i class="fa-solid fa-chevron-right text-[9px]"></i>
            </span>
        </div>

        <!-- Chat Previews from Real Agents -->
        <div class="space-y-2.5 text-xs">
            <!-- Message 1 -->
            <div class="p-2.5 rounded-xl bg-gray-50/90 border border-gray-100 hover:bg-red-50/30 transition cursor-pointer">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-gray-900 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Agent - MD. ASADUZZAMAN
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono">09:32 PM</span>
                </div>
                <div class="text-gray-600 line-clamp-1 font-medium text-[11px]">
                    Customer parcel nibe na
                </div>
            </div>

            <!-- Message 2 -->
            <div class="p-2.5 rounded-xl bg-gray-50/90 border border-gray-100 hover:bg-red-50/30 transition cursor-pointer">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-gray-900 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-600"></span> Agent - Johirul Islam
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono">06:14 PM</span>
                </div>
                <div class="text-gray-600 line-clamp-1 font-medium text-[11px]">
                    Oni naki 499 tk dekhe order korche
                </div>
            </div>

            <!-- Message 3 -->
            <div class="p-2.5 rounded-xl bg-gray-50/90 border border-gray-100 hover:bg-red-50/30 transition cursor-pointer">
                <div class="flex items-center justify-between mb-1">
                    <span class="font-bold text-gray-900 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Agent - Tanvir Ahmed
                    </span>
                    <span class="text-[10px] text-gray-400 font-mono">02:45 PM</span>
                </div>
                <div class="text-gray-600 line-clamp-1 font-medium text-[11px]">
                    Customer phone dhorche na, 2nd attempt shuru
                </div>
            </div>
        </div>
    </div>
</div>
