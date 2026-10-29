<?php
declare(strict_types=1);

/**
 * 1-Click Chawkbazar & China 1688 Sourcing Intelligence Modal
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 95 lines)
 */
?>
<div id="sourcingModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 sm:p-6 shadow-xl border border-slate-200 space-y-4">
        <!-- Modal Header -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                    <i class="fa-solid fa-boxes-packing"></i>
                </div>
                <div>
                    <h3 class="font-bold text-sm sm:text-base text-slate-800">BD পাইকারি ও চায়না সোর্সিং ডিরেক্টরি</h3>
                    <p id="sourcing_prod_title" class="text-[11px] text-amber-700 font-semibold font-mono">Product Name</p>
                </div>
            </div>
            <button type="button" onclick="window.LanderResearch.closeSourcingModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Wholesale Price Benchmark Box -->
        <div class="p-3.5 bg-amber-50/60 rounded-xl border border-amber-200/80 text-xs space-y-1.5">
            <div class="flex justify-between items-center">
                <span class="font-bold text-amber-900">টার্গেট পাইকারি ক্রয়সীমা (Wholesale Target):</span>
                <span id="sourcing_benchmark_range" class="font-black text-amber-700 font-mono text-sm">৳160 - ৳220</span>
            </div>
            <p class="text-[11px] text-slate-600 leading-relaxed">
                টার্গেট বিক্রয়মূল্যের ২৫%–৩৫% এর মধ্যে পাইকারি সোর্স করলে কুরিয়ার রিটার্ন ক্ষতি ও বিজ্ঞাপন খরচের পরও ৩০%+ নিট লাভ থাকবে।
            </p>
        </div>

        <!-- 1-Click Sourcing Short-cuts -->
        <div class="space-y-2.5 text-xs">
            <a id="src_link_chawkbazar" href="#" target="_blank" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center justify-between gap-3 transition">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-sm">🏢</span>
                    <div>
                        <h4 class="font-bold text-slate-800">চকবাজার ও চক-মোগলটুলী হোলসেল ডিরেক্টরি</h4>
                        <p class="text-[10px] text-slate-500">ঢাকার লোকাল ইমপোর্টার ও হোলসেলারদের স্টকে খুঁজুন</p>
                    </div>
                </div>
                <i class="fa-solid fa-arrow-up-right-from-square text-slate-400 text-xs"></i>
            </a>

            <a id="src_link_1688" href="#" target="_blank" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center justify-between gap-3 transition">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-orange-100 text-orange-700 flex items-center justify-center font-bold text-sm">🇨🇳</span>
                    <div>
                        <h4 class="font-bold text-slate-800">China 1688.com (সরাসরি ফ্যাক্টরি রেট)</h4>
                        <p class="text-[10px] text-slate-500">চায়নার অরিজিনাল ম্যানুফ্যাকচারারদের ডিরেক্ট প্রাইস ও ফটো</p>
                    </div>
                </div>
                <i class="fa-solid fa-arrow-up-right-from-square text-slate-400 text-xs"></i>
            </a>

            <a id="src_link_alibaba" href="#" target="_blank" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center justify-between gap-3 transition">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm">📦</span>
                    <div>
                        <h4 class="font-bold text-slate-800">Alibaba Verified Supplier Search</h4>
                        <p class="text-[10px] text-slate-500">ভেরিফায়েড গ্লোবাল এক্সপোর্টার ও কাস্টম প্যাকেজিং</p>
                    </div>
                </div>
                <i class="fa-solid fa-arrow-up-right-from-square text-slate-400 text-xs"></i>
            </a>

            <a id="src_link_daraz" href="#" target="_blank" class="p-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 flex items-center justify-between gap-3 transition">
                <div class="flex items-center gap-2.5">
                    <span class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-sm">🛍️</span>
                    <div>
                        <h4 class="font-bold text-slate-800">Daraz BD বর্তমান মার্কেট প্রাইস</h4>
                        <p class="text-[10px] text-slate-500">বাংলাদেশে রিটেইল কাস্টমাররা কত দামে কিনছে যাচাই করুন</p>
                    </div>
                </div>
                <i class="fa-solid fa-arrow-up-right-from-square text-slate-400 text-xs"></i>
            </a>
        </div>

        <!-- Wholesale WhatsApp Negotiator Tool -->
        <div class="p-3.5 bg-emerald-50/60 rounded-xl border border-emerald-200/80 space-y-2.5 text-xs">
            <div class="flex items-center justify-between">
                <span class="font-bold text-emerald-950 flex items-center gap-1.5">
                    <i class="fa-brands fa-whatsapp text-emerald-600 text-sm"></i>
                    হোলসেলার ও ইমপোর্টার WhatsApp দরদাম চ্যাট:
                </span>
                <span class="text-[10px] font-bold text-emerald-700 bg-white px-2 py-0.5 rounded border border-emerald-200">কার্টন রেট ফর্মুলা</span>
            </div>
            
            <div class="space-y-1.5">
                <label for="sourcing_wholesaler_phone" class="sr-only">পাইকারের WhatsApp নম্বর</label>
                <input type="text" id="sourcing_wholesaler_phone" name="wholesaler_phone" autocomplete="tel" aria-label="পাইকারের WhatsApp নম্বর" placeholder="পাইকারের WhatsApp নম্বর (যেমন: 017xxxxxxxx, অপশনাল)" class="w-full px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-slate-800 text-[11px] focus:outline-none focus:ring-1 focus:ring-emerald-500 font-mono">
                <label for="sourcing_wa_script_preview" class="sr-only">হোয়াটসঅ্যাপ দরদাম স্ক্রিপ্ট প্রিভিউ</label>
                <textarea id="sourcing_wa_script_preview" name="wa_script_preview" aria-label="হোয়াটসঅ্যাপ দরদাম স্ক্রিপ্ট প্রিভিউ" rows="3" class="w-full p-2 bg-white border border-slate-200 rounded-lg text-slate-700 text-[11px] font-sans leading-relaxed resize-none focus:outline-none focus:ring-1 focus:ring-emerald-500"></textarea>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="window.LanderResearchSourcing.openWhatsAppNegotiator()" class="flex-1 py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer shadow-xs">
                    <i class="fa-brands fa-whatsapp"></i>
                    <span>হোয়াটসঅ্যাপে পাঠান</span>
                </button>
                <button type="button" onclick="window.LanderResearchSourcing.copyWholesaleNegotiationMsg(this)" class="py-2 px-3 rounded-xl bg-white hover:bg-emerald-50 text-emerald-800 font-bold text-xs transition flex items-center justify-center gap-1.5 cursor-pointer border border-emerald-200">
                    <i class="fa-regular fa-copy"></i>
                    <span>কপি স্ক্রিপ্ট</span>
                </button>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="pt-2 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="window.LanderResearch.closeSourcingModal()" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 cursor-pointer">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>
