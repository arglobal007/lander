<?php
declare(strict_types=1);

/**
 * 1-Click Deep Product Intelligence Dossier Modal
 * Sub-Component for Winning Product Research Radar (Rule 3 Compliant: < 150 lines)
 */
?>
<div id="researchDossierModal" onclick="if(event.target===this) window.LanderResearchDossier.closeDossierModal();" class="fixed inset-0 z-[9999] bg-black/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 hidden">
    <div class="bg-white rounded-2xl max-w-2xl w-full p-4 sm:p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[90vh] flex flex-col overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center font-bold shadow-xs">
                    <i class="fa-solid fa-file-invoice-dollar text-sm"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-sm sm:text-base text-slate-800">পূর্ণাঙ্গ প্রোডাক্ট ইন্টেলিজেন্স ডসিয়ার</h3>
                        <span id="dossier_category_badge" class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-700">Category</span>
                    </div>
                    <p id="dossier_product_title" class="text-xs text-emerald-700 font-semibold font-mono">Product Name</p>
                </div>
            </div>
            <button type="button" onclick="window.LanderResearchDossier.closeDossierModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Scrollable Dossier Content -->
        <div class="flex-1 min-w-0 overflow-y-auto space-y-4 text-xs pr-1">
            <!-- 1. Market Demand & Seasonality Card -->
            <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-200/80 space-y-2.5">
                <h4 class="font-bold text-slate-900 flex items-center gap-1.5 text-xs">
                    <i class="fa-solid fa-fire text-amber-500"></i>
                    <span>মার্কেট ডিমান্ড, পিক সিজন ও বিজ্ঞাপন হিস্ট্রি:</span>
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-[11px]">
                    <div class="p-2.5 bg-white rounded-lg border border-slate-200/60">
                        <span class="text-slate-400 font-medium block">ডিমান্ড ও ট্রেন্ড স্ট্যাটাস:</span>
                        <span id="dossier_demand_status" class="font-bold text-slate-800">🔥 এভারগ্রিন</span>
                    </div>
                    <div class="p-2.5 bg-white rounded-lg border border-slate-200/60">
                        <span class="text-slate-400 font-medium block">পিক সেলিং মাস (সর্বোচ্চ সেলস):</span>
                        <span id="dossier_peak_months" class="font-bold text-indigo-600">নভেম্বর – ফেব্রুয়ারি</span>
                    </div>
                    <div class="p-2.5 bg-white rounded-lg border border-slate-200/60">
                        <span class="text-slate-400 font-medium block">অ্যাক্টিভ কম্পিটিটর পেজ (BD):</span>
                        <span id="dossier_active_ads" class="font-bold text-emerald-700">৫০+ পেজ বিজ্ঞাপন চালাচ্ছে</span>
                    </div>
                    <div class="p-2.5 bg-white rounded-lg border border-slate-200/60">
                        <span class="text-slate-400 font-medium block">প্রতি পেজের আনুমানিক অ্যাড বাজেট:</span>
                        <span id="dossier_ad_spend" class="font-bold text-orange-600">দৈনিক $২০ – $৫০</span>
                    </div>
                </div>
            </div>

            <!-- 2. Pricing, Bundles & Profit Economics -->
            <div class="p-3.5 bg-emerald-50/50 rounded-xl border border-emerald-100 space-y-2.5">
                <div class="flex items-center justify-between">
                    <h4 class="font-bold text-emerald-950 flex items-center gap-1.5 text-xs">
                        <i class="fa-solid fa-tags text-emerald-600"></i>
                        <span>কম্পিটিটর বিক্রয়মূল্য, পাইকারি খরচ ও লাভ টেবিল:</span>
                    </h4>
                    <span id="dossier_wholesale_range" class="text-[10px] font-bold text-emerald-800 bg-white px-2 py-0.5 rounded border border-emerald-200">পাইকারি: ৳৬৫–৳৮৫</span>
                </div>
                <div class="w-full overflow-x-auto bg-white rounded-lg border border-emerald-100">
                    <table class="w-full text-left text-[10px] sm:text-[11px]">
                        <thead class="bg-slate-50 text-slate-500 font-semibold border-b border-slate-100">
                            <tr>
                                <th class="px-1.5 sm:px-2 py-2">অফার / কম্বো</th>
                                <th class="px-1.5 sm:px-2 py-2 text-right">বিক্রয়মূল্য</th>
                                <th class="px-1.5 sm:px-2 py-2 text-right">পাইকারি</th>
                                <th class="px-1.5 sm:px-2 py-2 text-right">CPA</th>
                                <th class="px-1.5 sm:px-2 py-2 text-right text-emerald-700">নিট লাভ</th>
                            </tr>
                        </thead>
                        <tbody id="dossier_bundle_rows" class="divide-y divide-slate-100 font-medium">
                            <!-- Populated via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. Wholesale Markets & Negotiation Guide -->
            <div class="p-3.5 bg-amber-50/50 rounded-xl border border-amber-200/70 space-y-2.5">
                <h4 class="font-bold text-amber-950 flex items-center gap-1.5 text-xs">
                    <i class="fa-solid fa-store text-amber-600"></i>
                    <span>ঢাকার প্রধান পাইকারি মোকামের সুনির্দিষ্ট ঠিকানা:</span>
                </h4>
                <div id="dossier_markets_list" class="space-y-1.5 text-[11px]">
                    <!-- Populated via JS -->
                </div>

                <div class="pt-2 border-t border-amber-200/60">
                    <h5 class="font-bold text-amber-900 text-[11px] mb-1 flex items-center gap-1">
                        <i class="fa-solid fa-lightbulb text-amber-500"></i> পাইকারি মোকামে কম দামে দরদাম করার গোপন কৌশল:
                    </h5>
                    <ul id="dossier_tips_list" class="list-disc list-inside space-y-1 text-slate-700 text-[11px] leading-relaxed pl-1">
                        <!-- Populated via JS -->
                    </ul>
                </div>
            </div>

            <!-- 4. Courier RTO Advisory -->
            <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 text-[11px] space-y-1">
                <span class="font-bold text-blue-900 flex items-center gap-1.5">
                    <i class="fa-solid fa-truck-fast text-blue-600"></i> কুরিয়ার ডেলিভারি ও রিটার্ন ক্ষতি প্রতিরোধ গাইড:
                </span>
                <p id="dossier_logistics_advisory" class="text-slate-700 leading-relaxed font-medium">
                    <!-- Populated via JS -->
                </p>
            </div>

            <!-- 5. Top BD Competitor Live Watchlist -->
            <div class="p-3 bg-purple-50/60 rounded-xl border border-purple-100 text-[11px] space-y-2">
                <span class="font-bold text-purple-900 flex items-center gap-1.5">
                    <i class="fa-solid fa-users-viewfinder text-purple-600"></i> বাংলাদেশের শীর্ষ প্রতিযোগী পেজ ওয়াচলিস্ট (Live Ad Spy):
                </span>
                <div id="dossier_competitors_list" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <!-- Populated via JS -->
                </div>
            </div>
        </div>

        <!-- Modal Footer Actions -->
        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <button type="button" onclick="window.LanderResearchDossier.applyToSimulator()" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-xs shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-bolt"></i>
                <span>সিমুলেটরে ডাটা সেট করুন</span>
            </button>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.LanderResearch.openMetaAdLibrary()" class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-brands fa-facebook"></i> মেটা অ্যাডস
                </button>
                <button type="button" onclick="window.LanderResearchDossier.closeDossierModal()" class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs hover:bg-slate-200 cursor-pointer">
                    বন্ধ করুন
                </button>
            </div>
        </div>
    </div>
</div>
