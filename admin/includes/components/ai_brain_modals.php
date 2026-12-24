<?php
declare(strict_types=1);

/**
 * ai_brain_modals.php - Knowledge Rule Editor & Self-Learning Query Modals
 * Sub-view for ai_brain.php (FAANG Modular Rule 3)
 */
?>

<!-- Modal: Add / Edit Knowledge Rule -->
<div id="modalRuleForm" onclick="if(event.target===this)AiBrainDesk.closeRuleModal()" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h4 id="modalRuleTitle" class="font-bold text-slate-900 text-sm flex items-center gap-2"><i class="fa-solid fa-book-medical text-emerald-600"></i> নলেজ রুল তৈরি করুন</h4>
            <button type="button" onclick="AiBrainDesk.closeRuleModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="formRule" onsubmit="AiBrainDesk.saveRuleSubmit(event)" class="space-y-3 text-xs">
            <input type="hidden" id="ruleId" value="0">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="ruleCategory" class="block font-bold text-slate-700 mb-1">ক্যাটাগরি:</label>
                    <select id="ruleCategory" name="rule_category" aria-label="ক্যাটাগরি" class="w-full p-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                        <option value="rules">⚙️ শপ রুলস</option><option value="shipping">🚚 ডেলিভারি চার্জ</option>
                        <option value="policy">🛡️ পলিসি ও রিটার্ন</option><option value="discount">🎁 অফার ও ডিসকাউন্ট</option>
                        <option value="product_qa">🛍️ পণ্যের তথ্য</option>
                    </select>
                </div>
                <div>
                    <label for="ruleTopic" class="block font-bold text-slate-700 mb-1">টপিক / শিরোনাম:</label>
                    <input type="text" id="ruleTopic" name="rule_topic" autocomplete="off" aria-label="টপিক বা শিরোনাম" required placeholder="যেমন: ডেলিভারি চার্জ কত?" class="w-full p-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
                </div>
            </div>
            <div>
                <label for="ruleKeywords" class="block font-bold text-slate-700 mb-1">ট্রিগার কিওয়ার্ডসমূহ:</label>
                <input type="text" id="ruleKeywords" name="rule_keywords" autocomplete="off" aria-label="ট্রিগার কিওয়ার্ডসমূহ" placeholder="যেমন: চার্জ, ভাড়া, delivery, কত টাকা" class="w-full p-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white">
            </div>
            <div>
                <label for="ruleContent" class="block font-bold text-slate-700 mb-1">এআই-এর নির্দিষ্ট উত্তর বা নির্দেশিকা:</label>
                <textarea id="ruleContent" name="rule_content" aria-label="এআই-এর নির্দিষ্ট উত্তর বা নির্দেশিকা" rows="4" required placeholder="কাস্টমার এই প্রশ্ন করলে এআই যে নিয়ম বা তথ্য জানাবে..." class="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="AiBrainDesk.closeRuleModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">বাতিল</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow-xs">সংরক্ষণ করুন</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Teach AI (1-Click Unanswered Query Trainer) -->
<div id="modalTeachForm" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-slate-100">
            <h4 class="font-bold text-slate-900 text-sm flex items-center gap-2"><i class="fa-solid fa-graduation-cap text-amber-500"></i> এআই-কে সঠিক উত্তর শিখিয়ে দিন</h4>
            <button type="button" onclick="document.getElementById('modalTeachForm').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="formTeach" onsubmit="AiBrainDesk.submitTeachAi(event)" class="space-y-3 text-xs">
            <input type="hidden" id="teachQueryId" value="0">
            <div class="bg-slate-50 p-3 rounded-xl border border-slate-200">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-0.5">কাস্টমারের জিজ্ঞাসা:</span>
                <p id="teachQuestionDisplay" class="font-bold text-slate-900"></p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="teachCategory" class="block font-bold text-slate-700 mb-1">ক্যাটাগরি:</label>
                    <select id="teachCategory" name="teach_category" aria-label="ক্যাটাগরি" class="w-full p-2 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="rules">⚙️ শপ রুলস</option><option value="shipping">🚚 ডেলিভারি চার্জ</option>
                        <option value="policy">🛡️ পলিসি ও রিটার্ন</option><option value="discount">🎁 অফার ও ডিসকাউন্ট</option>
                        <option value="product_qa">🛍️ পণ্যের তথ্য</option>
                    </select>
                </div>
                <div>
                    <label for="teachTopic" class="block font-bold text-slate-700 mb-1">টপিক শিরোনাম:</label>
                    <input type="text" id="teachTopic" name="teach_topic" autocomplete="off" aria-label="টপিক শিরোনাম" required placeholder="টপিক" class="w-full p-2 rounded-xl border border-slate-200 bg-slate-50">
                </div>
            </div>
            <div>
                <label for="teachAnswer" class="block font-bold text-slate-700 mb-1">সঠিক উত্তর শিখিয়ে দিন:</label>
                <textarea id="teachAnswer" name="teach_answer" aria-label="সঠিক উত্তর শিখিয়ে দিন" rows="3" required placeholder="এই প্রশ্নটি ভবিষ্যতে পেলে এআই কী উত্তর দিবে..." class="w-full p-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('modalTeachForm').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">বাতিল</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold shadow-xs flex items-center gap-1.5"><i class="fa-solid fa-brain"></i> <span>এআই-কে শেখান</span></button>
            </div>
        </form>
    </div>
</div>
<script>document.addEventListener('keydown',function(e){if(e.key==='Escape'){['modalRuleForm','modalTeachForm','modalBulkImport'].forEach(id=>document.getElementById(id)?.classList.add('hidden'));}});</script>
