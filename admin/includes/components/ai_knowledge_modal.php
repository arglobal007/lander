<!-- AiPraktor Knowledge Base & Policy Management Modal -->
<div id="modalAiKnowledge" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 hidden backdrop-blur-xs">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl space-y-4 max-h-[90vh] flex flex-col border border-slate-200">
        <!-- Header -->
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-base">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h3 class="font-black text-slate-900 text-sm flex items-center gap-1.5">
                        <span>বিজনেস নলেজ বেস ও সেলফ-লার্নিং পলিসি সেন্টার</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800">AI BRAIN</span>
                    </h3>
                    <p class="text-[11px] text-slate-400">দোকানের নিয়ম ও পলিসি যা এআই স্বয়ংক্রিয়ভাবে শিখে কাস্টমারকে উত্তর দেবে</p>
                </div>
            </div>
            <button type="button" onclick="InboxCopilot.closeKnowledgeModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center text-xs transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Category Filters & Add CTA -->
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-1 overflow-x-auto pb-1" id="kbCategoryFilters">
                <button type="button" onclick="InboxCopilot.filterKnowledge('all')" class="kb-cat-btn px-2.5 py-1 rounded-xl font-bold bg-purple-600 text-white shrink-0">সবগুলো</button>
                <button type="button" onclick="InboxCopilot.filterKnowledge('shipping')" class="kb-cat-btn px-2.5 py-1 rounded-xl font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0">🚚 ডেলিভারি</button>
                <button type="button" onclick="InboxCopilot.filterKnowledge('returns')" class="kb-cat-btn px-2.5 py-1 rounded-xl font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0">🔄 রিটার্ন</button>
                <button type="button" onclick="InboxCopilot.filterKnowledge('payment')" class="kb-cat-btn px-2.5 py-1 rounded-xl font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0">💳 পেমেন্ট</button>
                <button type="button" onclick="InboxCopilot.filterKnowledge('quality')" class="kb-cat-btn px-2.5 py-1 rounded-xl font-medium bg-slate-100 hover:bg-slate-200 text-slate-700 shrink-0">⭐ কোয়ালিটি</button>
                <button type="button" onclick="InboxCopilot.filterKnowledge('unanswered')" class="kb-cat-btn px-2.5 py-1 rounded-xl font-medium bg-amber-50 hover:bg-amber-100 text-amber-800 shrink-0 flex items-center gap-1">
                    <i class="fa-solid fa-circle-question text-amber-500"></i>
                    <span>শিখিয়ে দিন</span>
                    <span id="modalUnansweredBadge" class="ml-1 px-1.5 py-0.2 rounded-full bg-amber-500 text-white text-[9px] font-black">0</span>
                </button>
            </div>
            <button type="button" onclick="InboxCopilot.toggleAddForm()" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs transition flex items-center gap-1 shrink-0">
                <i class="fa-solid fa-plus text-[10px]"></i> <span>নতুন পলিসি</span>
            </button>
        </div>

        <!-- Add / Edit Form (Toggleable) -->
        <form id="kbAddForm" onsubmit="InboxCopilot.handleSaveKnowledge(event)" class="p-3.5 bg-purple-50/60 rounded-2xl border border-purple-100 space-y-2.5 hidden text-xs">
            <input type="hidden" id="kbFormId" value="">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label for="kbFormCategory" class="block font-bold text-slate-700 mb-1">ক্যাটাগরি</label>
                    <select id="kbFormCategory" name="kb_category" aria-label="ক্যাটাগরি" class="w-full p-2 bg-white rounded-xl border border-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="shipping">ডেলিভারি চার্জ ও সময় (Shipping)</option>
                        <option value="returns">রিটার্ন ও এক্সচেঞ্জ (Returns)</option>
                        <option value="payment">পেমেন্ট ও সিওডি (Payment)</option>
                        <option value="quality">পণ্যের মান ও গ্যারান্টি (Quality)</option>
                        <option value="general">সাধারণ পলিসি (General FAQ)</option>
                    </select>
                </div>
                <div>
                    <label for="kbFormKeywords" class="block font-bold text-slate-700 mb-1">কীওয়ার্ড (কমা দিয়ে লিখুন)</label>
                    <input type="text" id="kbFormKeywords" name="kb_keywords" placeholder="ডেলিভারি, চার্জ, কতদিন" autocomplete="off" aria-label="কীওয়ার্ড" class="w-full p-2 bg-white rounded-xl border border-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500">
                </div>
            </div>
            <div>
                <label for="kbFormQuestion" class="block font-bold text-slate-700 mb-1">কাস্টমারের সম্ভাব্য প্রশ্ন</label>
                <input type="text" id="kbFormQuestion" name="kb_question" required placeholder="যেমন: ডেলিভারি চার্জ কত?" autocomplete="off" aria-label="কাস্টমারের সম্ভাব্য প্রশ্ন" class="w-full p-2 bg-white rounded-xl border border-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
            <div>
                <label for="kbFormAnswer" class="block font-bold text-slate-700 mb-1">এআই এর স্ট্যান্ডার্ড উত্তর</label>
                <textarea id="kbFormAnswer" name="kb_answer" rows="2" required placeholder="যেমন: ঢাকার ভিতরে ৭০ টাকা, ঢাকার বাইরে ১৩০ টাকা।" autocomplete="off" aria-label="এআই এর স্ট্যান্ডার্ড উত্তর" class="w-full p-2 bg-white rounded-xl border border-purple-200 focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1">
                <button type="button" onclick="InboxCopilot.toggleAddForm(false)" class="px-3 py-1.5 bg-white border border-slate-200 text-slate-600 rounded-xl font-bold">বাতিল</button>
                <button type="submit" class="px-4 py-1.5 bg-purple-600 hover:bg-purple-700 text-white rounded-xl font-black shadow-xs">সেভ করুন</button>
            </div>
        </form>

        <!-- Knowledge / Unanswered List Container -->
        <div id="kbListContainer" class="flex-1 overflow-y-auto space-y-2.5 pr-1 min-h-[220px]">
            <div class="p-8 text-center text-slate-400 text-xs">নলেজ লোড হচ্ছে...</div>
        </div>

        <!-- Footer Notice -->
        <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
            <span>✨ এখানে সংরক্ষিত প্রতিটি নিয়ম এআই স্বয়ংক্রিয়ভাবে মুখস্থ করে ফেলে।</span>
            <button type="button" onclick="InboxCopilot.seedDemoKnowledge()" class="text-purple-600 font-bold hover:underline">রিসেট ডেমো</button>
        </div>
    </div>
</div>
