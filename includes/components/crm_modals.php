<?php
declare(strict_types=1);

/**
 * Shared CRM Modals Component (Add Lead, Callback Alarm & Flash Broadcast)
 * Reusable across Admin CRM Pipeline and Employee Follow-up Desk
 * 
 * Strict Line Limit: < 130 lines (FAANG Modular Rule)
 */

$modalProducts = $products ?? [];
?>

<!-- Modal: Quick Add Lead -->
<div id="modalAddLead" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-user-plus text-purple-600"></i> নতুন লিড যোগ করুন
            </h4>
            <button type="button" aria-label="বন্ধ করুন" onclick="document.getElementById('modalAddLead').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); CrmActions.submitAddLead();" class="space-y-3 text-xs">
            <div>
                <label for="addLeadName" class="block font-bold text-slate-700 mb-1">গ্রাহকের নাম:</label>
                <input type="text" id="addLeadName" name="add_lead_name" autocomplete="name" aria-label="গ্রাহকের নাম" required placeholder="যেমন: আয়েশা সিদ্দিকা" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="addLeadPhone" class="block font-bold text-slate-700 mb-1">মোবাইল নম্বর:</label>
                    <input type="tel" id="addLeadPhone" name="add_lead_phone" autocomplete="tel" aria-label="মোবাইল নম্বর" placeholder="017xxxxxxxx" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-mono">
                </div>
                <div>
                    <label for="addLeadChannel" class="block font-bold text-slate-700 mb-1">চ্যানেল:</label>
                    <select id="addLeadChannel" name="add_lead_channel" aria-label="চ্যানেল" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
                        <option value="messenger">ফেসবুক মেসেঞ্জার</option>
                        <option value="whatsapp">হোয়াটসঅ্যাপ</option>
                        <option value="instagram">ইনস্টাগ্রাম</option>
                        <option value="comment">পোস্ট কমেন্ট</option>
                        <option value="website">ওয়েবসাইট চ্যাট</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="addLeadProduct" class="block font-bold text-slate-700 mb-1">টার্গেট পণ্য:</label>
                <select id="addLeadProduct" name="add_lead_product" aria-label="টার্গেট পণ্য" onchange="const opt=this.options[this.selectedIndex];if(opt&&opt.dataset.price)document.getElementById('addLeadValue').value=opt.dataset.price;" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
                    <?php foreach ($modalProducts as $p): ?>
                        <option value="<?= htmlspecialchars($p['name']) ?>" data-price="<?= $p['price'] ?>"><?= htmlspecialchars($p['name']) ?> (৳<?= $p['price'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="addLeadValue" class="block font-bold text-slate-700 mb-1">সম্ভাব্য ভ্যালু (৳):</label>
                    <input type="number" id="addLeadValue" name="add_lead_value" aria-label="সম্ভাব্য ভ্যালু" value="<?= (int)($modalProducts[0]['price'] ?? 890) ?>" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
                </div>
                <div>
                    <label for="addLeadStage" class="block font-bold text-slate-700 mb-1">পাইপলাইন স্টেজ:</label>
                    <select id="addLeadStage" name="add_lead_stage" aria-label="পাইপলাইন স্টেজ" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
                        <option value="new">📥 নতুন লিড</option>
                        <option value="contacted">💬 যোগাযোগ চলছে</option>
                        <option value="hot_followup" selected>🔥 হট ফলো-আপ</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="addLeadNote" class="block font-bold text-slate-700 mb-1">নোট / বিস্তারিত:</label>
                <textarea id="addLeadNote" name="add_lead_note" autocomplete="off" aria-label="নোট / বিস্তারিত" rows="2" placeholder="কাস্টমারের পছন্দ, সাইজ বা কোনো বিশেষ চাহিদা..." class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500"></textarea>
            </div>
            <button type="submit" class="w-full py-3 bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 text-white font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-plus"></i> <span>পাইপলাইনে যুক্ত করুন</span>
            </button>
        </form>
    </div>
</div>

<!-- Modal: Schedule Callback Alarm -->
<div id="modalCallback" onclick="if(event.target===this)this.classList.add('hidden')" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-clock text-purple-600"></i> কলব্যাক শিডিউল ও অ্যালার্ম
            </h4>
            <button type="button" aria-label="বন্ধ করুন" onclick="document.getElementById('modalCallback').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); CrmActions.submitCallback();" class="space-y-3 text-xs">
            <input type="hidden" id="cbLeadId" name="cb_lead_id" value="0">
            <div>
                <label for="cbDatetime" class="block font-bold text-slate-700 mb-1">তারিখ ও সময়:</label>
                <input type="datetime-local" id="cbDatetime" name="cb_datetime" aria-label="তারিখ ও সময়" required class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500 font-bold">
            </div>
            <div>
                <label for="cbNote" class="block font-bold text-slate-700 mb-1">রিমাইন্ডার নোট:</label>
                <input type="text" id="cbNote" name="cb_note" autocomplete="off" aria-label="রিমাইন্ডার নোট" placeholder="যেমন: শুক্রবারে ফ্রি থাকবেন, সাইজ কনফার্ম করবেন..." class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-purple-500">
            </div>
            <button type="submit" class="w-full py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-black rounded-2xl shadow transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-check"></i> <span>শিডিউল সেভ করুন</span>
            </button>
        </form>
    </div>
</div>

<!-- Modal: Flash Offer Broadcast -->
<div id="modalBroadcast" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-bolt text-amber-500"></i> ১-ক্লিক ফ্ল্যাশ অফার ব্রডকাস্ট
            </h4>
            <button type="button" onclick="document.getElementById('modalBroadcast').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); CrmActions.submitBroadcast();" class="space-y-3 text-xs">
            <div>
                <label for="bcTargetStage" class="block font-bold text-slate-700 mb-1">টার্গেট অডিয়েন্স:</label>
                <select id="bcTargetStage" name="bc_target_stage" aria-label="টার্গেট অডিয়েন্স" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 font-bold">
                    <option value="to_chase">🔥 To Chase বাস্কেট (ড্রপ-অফ লিড)</option>
                    <option value="hot_followup">🔥 হট ফলো-আপ লিডসমূহ</option>
                    <option value="contacted">💬 যোগাযোগ চলছে এমন লিডসমূহ</option>
                </select>
            </div>
            <div>
                <label for="bcOfferMessage" class="block font-bold text-slate-700 mb-1">অফার বার্তা:</label>
                <textarea id="bcOfferMessage" name="bc_offer_message" autocomplete="off" aria-label="অফার বার্তা" required rows="3" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 font-bold">🎉 বিশেষ অফার: আজ রাত ১২টার মধ্যে অর্ডার করলেই ডেলিভারি সম্পূর্ণ ফ্রি! স্টক দ্রুত ফুরিয়ে যাচ্ছে, এখনি কনফার্ম করুন।</textarea>
            </div>
            <button type="submit" id="btnSendBroadcast" class="w-full py-3 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black rounded-2xl shadow-lg transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> <span>ব্রডকাস্ট পুশ করুন</span>
            </button>
        </form>
    </div>
</div>
