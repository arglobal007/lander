<?php
declare(strict_types=1);

/**
 * Component: Facebook AI Simulator & Playground Card
 * Modular component extracted from fb_tab_ai.php respecting Rule 3.
 *
 * @version 1.0.0
 */
?>
<!-- Right Column: Interactive AI Test Playground (5 cols) -->
<div class="lg:col-span-5 bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col space-y-4">
    <div class="flex items-center gap-3 border-b pb-3">
        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
            <i class="fa-solid fa-flask-vial"></i>
        </div>
        <div>
            <h2 class="text-sm font-bold text-gray-900">10x VIP AI Sales Agent টেস্ট সিমুলেটর</h2>
            <p class="text-[11px] text-gray-500">পেজের হিরো প্রোডাক্ট ও সেলফ-লার্নড কৌশল অনুযায়ী এআই টেস্ট করুন।</p>
        </div>
    </div>

    <div class="space-y-3 flex-1 flex flex-col text-xs">
        <div>
            <label for="ai-sim-page-id" class="block font-semibold text-gray-700 mb-1">পেজ নির্বাচন:</label>
            <select id="ai-sim-page-id" class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 font-medium">
                <?php foreach ($pages as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (!empty($activePage['id']) && $activePage['id'] == $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="ai-test-query" class="block font-semibold text-gray-700 mb-1">কাস্টমারের মেসেজ:</label>
            <input type="text" id="ai-test-query" autocomplete="off" placeholder="যেমন: ভাইয়া প্রোডাক্ট নিতে চাই, নাম: শাকিব, ফোন: 01712345678, ঠিকানা: মিরপুর ১০, ঢাকা" class="w-full border border-gray-300 rounded-lg p-2">
        </div>

        <!-- Quick Template Chips -->
        <div class="flex flex-wrap gap-1.5 pt-0.5">
            <button type="button" onclick="document.getElementById('ai-test-query').value='দাম কত? পণ্য কি অরিজিনাল? ডেলিভারি চার্জ কত?'; window.testAiResponse();" class="px-2 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-md text-[10px] font-medium transition">💡 দাম ও পলিসি প্রশ্ন</button>
            <button type="button" onclick="document.getElementById('ai-test-query').value='আমি ২টা নিব। নাম: তানভীর, মোবাইল: 01819223344, ঠিকানা: উত্তরা সেক্টর ৩, ঢাকা'; window.testAiResponse();" class="px-2 py-1 bg-emerald-100 hover:bg-emerald-200 text-emerald-800 rounded-md text-[10px] font-medium transition">🛒 সম্পূর্ণ অর্ডার টেস্ট</button>
            <button type="button" onclick="document.getElementById('ai-test-query').value='দাম তো বেশি মনে হচ্ছে, কিছুটা কমানো যাবে কি?'; window.testAiResponse();" class="px-2 py-1 bg-purple-100 hover:bg-purple-200 text-purple-800 rounded-md text-[10px] font-medium transition">💬 আপত্তি দূরীকরণ (VIP)</button>
        </div>

        <button type="button" onclick="window.testAiResponse()" id="btn-test-ai" class="w-full py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-lg shadow-sm transition flex items-center justify-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles"></i> এআই সেলস এজেন্ট সিমুলেট করুন
        </button>

        <div class="flex-1 min-h-[180px] p-3.5 bg-gray-50 rounded-xl border border-gray-200 mt-2 font-medium text-gray-800 whitespace-pre-line leading-relaxed overflow-y-auto" id="ai-test-result">
            উপরে মেসেজ লিখে বা কুইক চিপসে ক্লিক করে সিমুলেটর চালু করুন।
        </div>
    </div>
</div>
