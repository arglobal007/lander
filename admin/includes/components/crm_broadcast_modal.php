<?php
declare(strict_types=1);

/**
 * KhajuraBazar CRM Flash Broadcast & Retargeting Modal Component
 * Audience segmentation, dynamic variable composer & sequential dispatch runner
 * 
 * Strict Line Limit: < 180 lines (FAANG Modular Rule 3)
 */
?>

<!-- Broadcast Modal Backdrop -->
<div id="crmBroadcastBackdrop" onclick="CrmBroadcast.closeModal()" class="fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-xs transition-opacity duration-300 hidden opacity-0"></div>

<!-- Broadcast Modal Window -->
<div id="crmBroadcastModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 pointer-events-none hidden opacity-0 transition-opacity duration-300">
    <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full max-h-[92vh] flex flex-col pointer-events-auto border border-purple-100 overflow-hidden">
        <!-- Header -->
        <div class="p-4 sm:p-5 bg-gradient-to-r from-purple-900 via-indigo-900 to-slate-950 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-purple-500/20 text-purple-300 border border-purple-400/30 flex items-center justify-center text-lg shrink-0">
                    <i class="fa-solid fa-bullhorn"></i>
                </div>
                <div>
                    <h3 class="font-black text-sm sm:text-base flex items-center gap-2">
                        <span>স্মার্ট ফ্ল্যাশ ব্রডকাস্ট ও রিটার্গেটিং হাব</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-400 text-amber-950">BETA</span>
                    </h3>
                    <p class="text-xs text-purple-200">ড্রপ-অফ লিডদের কাছে ১-ক্লিক পারসোনালাইজড অফার পাঠান</p>
                </div>
            </div>
            <button type="button" onclick="CrmBroadcast.closeModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition active:scale-95">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Scrollable Body -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 text-xs">
            <!-- Step 1: Audience Filters -->
            <div class="bg-slate-50 p-3.5 rounded-2xl border border-slate-200/80 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="font-black text-slate-800 uppercase text-[10px] tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-filter text-purple-600"></i> ১. টার্গেটেড অডিয়েন্স ফিল্টার
                    </span>
                    <span id="bAudiencePill" class="px-2.5 py-1 rounded-full text-[11px] font-black bg-purple-100 text-purple-900 border border-purple-200">
                        🎯 হিসাব হচ্ছে...
                    </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <div>
                        <label for="bFilterStage" class="text-[10px] font-bold text-slate-500 block mb-1">স্টেজ</label>
                        <select id="bFilterStage" name="b_filter_stage" aria-label="স্টেজ ফিল্টার" onchange="CrmBroadcast.refreshAudienceCount()" class="w-full p-2 rounded-xl border border-slate-200 bg-white font-bold text-slate-800 text-xs">
                            <option value="all">সকল স্টেজ</option>
                            <option value="new">নতুন লিড</option>
                            <option value="contacted" selected>যোগাযোগ চলছে</option>
                            <option value="hot_followup">হট ফলো-আপ</option>
                            <option value="lost">ড্রপ-অফ / লস্ট</option>
                        </select>
                    </div>
                    <div>
                        <label for="bFilterChannel" class="text-[10px] font-bold text-slate-500 block mb-1">চ্যানেল</label>
                        <select id="bFilterChannel" name="b_filter_channel" aria-label="চ্যানেল ফিল্টার" onchange="CrmBroadcast.refreshAudienceCount()" class="w-full p-2 rounded-xl border border-slate-200 bg-white font-bold text-slate-800 text-xs">
                            <option value="all">সকল চ্যানেল</option>
                            <option value="messenger">Messenger</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="comment">Comment</option>
                        </select>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <label for="bFilterMinValue" class="text-[10px] font-bold text-slate-500 block mb-1">সর্বনিম্ন ডিল ভ্যালু (৳)</label>
                        <input type="number" id="bFilterMinValue" name="b_filter_min_value" aria-label="সর্বনিম্ন ডিল ভ্যালু" oninput="CrmBroadcast.refreshAudienceCount()" placeholder="0" class="w-full p-2 rounded-xl border border-slate-200 bg-white font-bold text-slate-800 text-xs" />
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-slate-700 font-bold select-none">
                        <input type="checkbox" id="bFilterOnlyChase" onchange="CrmBroadcast.refreshAudienceCount()" class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500" />
                        <span>শুধুমাত্র <span class="text-rose-600">To Chase</span> বাস্কেটের লিড</span>
                    </label>
                </div>
            </div>

            <!-- Step 2: Message Template Composer -->
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200 space-y-2">
                <span class="font-black text-slate-800 uppercase text-[10px] tracking-wider block">
                    <i class="fa-solid fa-pen-nib text-indigo-600"></i> ২. অফার মেসেজ ও ডাইনামিক ট্যাগ
                </span>
                <div class="flex flex-wrap gap-1.5 pb-1">
                    <button type="button" onclick="CrmBroadcast.insertTag('{{customer_name}}')" class="px-2 py-1 bg-purple-50 hover:bg-purple-100 text-purple-800 font-bold rounded-lg border border-purple-200 text-[10px] transition active:scale-95">+ {{নাম}}</button>
                    <button type="button" onclick="CrmBroadcast.insertTag('{{product}}')" class="px-2 py-1 bg-purple-50 hover:bg-purple-100 text-purple-800 font-bold rounded-lg border border-purple-200 text-[10px] transition active:scale-95">+ {{পণ্য}}</button>
                    <button type="button" onclick="CrmBroadcast.insertTag('{{deal_value}}')" class="px-2 py-1 bg-purple-50 hover:bg-purple-100 text-purple-800 font-bold rounded-lg border border-purple-200 text-[10px] transition active:scale-95">+ {{দাম}}</button>
                    <button type="button" onclick="CrmBroadcast.insertTag('{{shop_name}}')" class="px-2 py-1 bg-purple-50 hover:bg-purple-100 text-purple-800 font-bold rounded-lg border border-purple-200 text-[10px] transition active:scale-95">+ {{শপ}}</button>
                </div>
                <label for="bMessageTemplate" class="sr-only">মেসেজ টেমপ্লেট</label>
                <textarea id="bMessageTemplate" name="b_message_template" aria-label="মেসেজ টেমপ্লেট" rows="3" oninput="CrmBroadcast.updateLivePreview()" class="w-full p-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-purple-500 focus:outline-none text-xs leading-relaxed" placeholder="মেসেজ টেমপ্লেট লিখুন...">আসসালামু আলাইকুম {{customer_name}}, {{shop_name}} থেকে আপনার পছন্দের {{product}}-এর জন্য আজকেই পাচ্ছেন বিশেষ ছাড়! মাত্র {{deal_value}}-এ অর্ডার কনফার্ম করতে এখনই রিপ্লাই দিন।</textarea>
            </div>

            <!-- Step 3: WhatsApp Bubble Live Preview -->
            <div class="bg-slate-100/70 p-3 rounded-2xl border border-slate-200 space-y-1.5">
                <span class="text-[10px] font-bold text-slate-500 block uppercase">লাইভ হোয়াটসঅ্যাপ প্রিভিউ (নমুনা লিড দিয়ে):</span>
                <div class="bg-[#dcf8c6] text-slate-900 p-3 rounded-2xl rounded-tr-none shadow-2xs border border-emerald-200 font-sans text-xs whitespace-pre-wrap leading-relaxed" id="bLivePreview">
                    লাইভ প্রিভিউ লোড হচ্ছে...
                </div>
            </div>

            <!-- Dispatch Runner Progress (Hidden initially) -->
            <div id="bRunnerBox" class="hidden p-3.5 bg-gradient-to-r from-emerald-50 to-teal-50 rounded-2xl border border-emerald-200 space-y-2">
                <div class="flex items-center justify-between text-xs font-black text-emerald-950">
                    <span>🚀 ডিসপ্যাচ অগ্রগতি: <span id="bRunCurrent">0</span> / <span id="bRunTotal">0</span></span>
                    <span id="bRunPercent">0%</span>
                </div>
                <div class="w-full bg-emerald-200/50 rounded-full h-2 overflow-hidden">
                    <div id="bRunBar" class="bg-emerald-600 h-2 rounded-full transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="flex items-center justify-between pt-1">
                    <span id="bRunLeadInfo" class="text-[11px] text-slate-600 font-bold truncate">পরবর্তী লিড প্রস্তুত...</span>
                    <button type="button" id="btnNextLead" onclick="CrmBroadcast.sendNextInQueue()" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black rounded-xl shadow-xs transition active:scale-95 text-xs flex items-center gap-1.5 shrink-0">
                        <span>মেসেজ পাঠান ➔</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer Actions -->
        <div class="p-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <button type="button" onclick="CrmBroadcast.exportCsv()" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-bold border border-slate-200 shadow-2xs flex items-center gap-1.5 transition active:scale-95 text-xs">
                <i class="fa-solid fa-file-csv text-emerald-600"></i> <span>CSV / SMS লিস্ট এক্সপোর্ট</span>
            </button>
            <div class="flex items-center gap-2">
                <button type="button" onclick="CrmBroadcast.closeModal()" class="px-4 py-2 rounded-xl text-slate-600 hover:bg-slate-200/60 font-bold text-xs">
                    বাতিল
                </button>
                <button type="button" id="btnStartRunner" onclick="CrmBroadcast.startRunner()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white font-black shadow-xs transition active:scale-95 text-xs flex items-center gap-1.5">
                    <i class="fa-brands fa-whatsapp text-sm"></i> <span>১-ক্লিক ব্রডকাস্ট রানার</span>
                </button>
            </div>
        </div>
    </div>
</div>
