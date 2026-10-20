<?php
declare(strict_types=1);

/**
 * WhatsApp & SMS Broadcast Hub View Component
 * Strictly < 240 lines (FAANG standard).
 */
$storeUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://khajurabazar.store';
?>
<!-- Top Header Strip -->
<div class="bg-slate-900 border border-slate-800 p-5 rounded-2xl flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
            <i class="fa-solid fa-comments text-teal-400"></i>
            <span>হোয়াটসঅ্যাপ ও SMS ক্যাম্পেইন ব্রডকাস্ট ডেস্ক</span>
        </h2>
        <p class="text-xs text-slate-400 mt-0.5">কাস্টমারদের রি-টার্গেটিং, নতুন প্রোডাক্ট লঞ্চ এবং বিশেষ ডিসকাউন্ট অফারের জন্য হাই-কনভার্টিং মেসেজ তৈরি করুন।</p>
    </div>
    <div class="flex items-center gap-2">
        <span class="px-3 py-1 rounded-xl bg-teal-500/10 text-teal-400 border border-teal-500/20 text-xs font-bold">
            BROADCAST ENGINE
        </span>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Template Library & Editor (7 cols) -->
    <div class="lg:col-span-7 bg-slate-900 border border-slate-800 p-6 rounded-2xl space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="font-bold text-sm text-white">📑 রেডিমেড মার্কেটিং মেসেজ টেমপ্লেট</h3>
            <span class="text-[11px] text-slate-500">সিলেক্ট করুন</span>
        </div>

        <!-- 4 Ready Templates Selector -->
        <div class="grid grid-cols-2 gap-3">
            <button type="button" onclick="loadBroadcastTemplate('launch')" class="p-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-teal-500 text-left transition group">
                <div class="text-xs font-bold text-white group-hover:text-teal-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-rocket text-teal-400"></i> নতুন কালেকশন লঞ্চ
                </div>
                <div class="text-[10px] text-slate-400 mt-1">নতুন প্রিমিয়াম প্রোডাক্টের প্রচারণা</div>
            </button>

            <button type="button" onclick="loadBroadcastTemplate('flash')" class="p-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-orange-500 text-left transition group">
                <div class="text-xs font-bold text-white group-hover:text-orange-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-bolt text-orange-400"></i> ফ্ল্যাশ সেল ধামাকা
                </div>
                <div class="text-[10px] text-slate-400 mt-1">সীমিত সময়ের জন্য বিশেষ ছাড়</div>
            </button>

            <button type="button" onclick="loadBroadcastTemplate('free_del')" class="p-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-emerald-500 text-left transition group">
                <div class="text-xs font-bold text-white group-hover:text-emerald-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-truck-fast text-emerald-400"></i> ফ্রি হোম ডেলিভারি
                </div>
                <div class="text-[10px] text-slate-400 mt-1">সারা দেশে ডেলিভারি চার্জ ফ্রি</div>
            </button>

            <button type="button" onclick="loadBroadcastTemplate('vip')" class="p-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-purple-500 text-left transition group">
                <div class="text-xs font-bold text-white group-hover:text-purple-400 flex items-center gap-1.5">
                    <i class="fa-solid fa-crown text-purple-400"></i> ভিআইপি লয়ালটি অফার
                </div>
                <div class="text-[10px] text-slate-400 mt-1">পুরাতন বিশ্বস্ত ক্রেতাদের জন্য</div>
            </button>
        </div>

        <!-- Customizer Fields -->
        <div class="space-y-4 pt-2">
            <div>
                <label class="block text-xs font-bold text-slate-300 mb-1">অফারের হেডলাইন / আকর্ষণীয় নাম</label>
                <input type="text" id="bcOfferName" value="গ্রীষ্মকালীন বিশেষ প্রিমিয়াম কালেকশন" oninput="updateBroadcastPreview()"
                       class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-teal-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">ডিসকাউন্ট কুপন কোড (যদি থাকে)</label>
                    <input type="text" id="bcCoupon" value="OFF10" oninput="updateBroadcastPreview()"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-teal-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1">অর্ডার ওয়েবসাইট লিঙ্ক</label>
                    <input type="text" id="bcLink" value="<?php echo htmlspecialchars($storeUrl); ?>/shop.php" oninput="updateBroadcastPreview()"
                           class="w-full px-3 py-2 rounded-xl bg-slate-950 border border-slate-800 text-white text-xs font-semibold focus:border-teal-500 focus:outline-none">
                </div>
            </div>
        </div>
    </div>

    <!-- Live Preview & WhatsApp Broadcast (5 cols) -->
    <div class="lg:col-span-5 bg-slate-900 border border-slate-800 p-6 rounded-2xl flex flex-col justify-between space-y-4">
        <div>
            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                <h3 class="font-bold text-sm text-white flex items-center gap-2">
                    <i class="fa-brands fa-whatsapp text-teal-400"></i>
                    <span>লাইভ মেসেজ প্রিভিউ</span>
                </h3>
                <span class="text-[10px] text-teal-400 font-bold bg-teal-500/10 px-2 py-0.5 rounded-full border border-teal-500/20">READY TO SEND</span>
            </div>

            <div class="mt-4">
                <textarea id="bcFullMessage" rows="9" readonly
                          class="w-full p-3.5 rounded-2xl bg-slate-950 border border-slate-800 text-slate-200 text-xs leading-relaxed focus:outline-none select-all resize-none"></textarea>
            </div>
        </div>

        <div class="space-y-2 pt-2">
            <button type="button" onclick="MarketingPortal.copy(document.getElementById('bcFullMessage').value, 'মেসেজ')" 
                    class="w-full py-3 rounded-xl bg-teal-600 hover:bg-teal-500 text-white text-xs font-bold shadow-lg shadow-teal-600/20 active:scale-[0.99] transition flex items-center justify-center gap-2">
                <i class="fa-solid fa-copy"></i>
                <span>১-ক্লিকে মেসেজ কপি করুন</span>
            </button>
            <a id="bcWaOpenLink" href="https://web.whatsapp.com" target="_blank"
               class="w-full py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white text-xs font-semibold transition flex items-center justify-center gap-2">
                <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                <span>WhatsApp Web ওপেন করুন</span>
            </a>
        </div>
    </div>
</div>

<script>
let currentTemplateType = 'launch';

function loadBroadcastTemplate(type) {
    currentTemplateType = type;
    const nameInput = document.getElementById('bcOfferName');
    const couponInput = document.getElementById('bcCoupon');

    if (type === 'launch') {
        nameInput.value = 'নতুন প্রিমিয়াম কালেকশন লঞ্চ';
        couponInput.value = 'NEW2026';
    } else if (type === 'flash') {
        nameInput.value = '২৪ ঘণ্টার সুপার ফ্ল্যাশ সেল (৪০% পর্যন্ত ছাড়)';
        couponInput.value = 'FLASH40';
    } else if (type === 'free_del') {
        nameInput.value = 'সারা দেশে সম্পূর্ণ ফ্রি হোম ডেলিভারি অফার';
        couponInput.value = 'FREEDEL';
    } else if (type === 'vip') {
        nameInput.value = 'আমাদের স্পেশাল ভিআইপি মেম্বার ডিসকাউন্ট';
        couponInput.value = 'VIP100';
    }
    updateBroadcastPreview();
}

function updateBroadcastPreview() {
    const offer = document.getElementById('bcOfferName')?.value.trim() || 'বিশেষ অফার';
    const coupon = document.getElementById('bcCoupon')?.value.trim() || 'SPECIAL';
    const link = document.getElementById('bcLink')?.value.trim() || '<?php echo $storeUrl; ?>';
    const previewEl = document.getElementById('bcFullMessage');
    const waLink = document.getElementById('bcWaOpenLink');

    let text = `আসসালামু আলাইকুম প্রিয় গ্রাহক,\n\nখজুরা বাজার (Khajurabazar.store) এর পক্ষ থেকে শুভেচ্ছা! আপনার জন্য রয়েছে "${offer}"!\n\n🛒 ক্যাশ অন ডেলিভারিতে অর্ডার করতে ভিজিট করুন:\n${link}\n\n🎁 অতিরিক্ত ছাড় পেতে কুপন কোড ব্যবহার করুন: *${coupon}*\n\nপণ্য হাতে পেয়ে চেক করে সম্পূর্ণ নিশ্চিন্তে পেমেন্ট করার সুযোগ রয়েছে। স্টক সীমিত, তাই এখনই অর্ডার কনফার্ম করুন!\n\nধন্যবাদ,\nখজুরা বাজার টীম`;

    if (previewEl) previewEl.value = text;
    if (waLink) waLink.href = 'https://web.whatsapp.com/send?text=' + encodeURIComponent(text);
}

document.addEventListener('DOMContentLoaded', () => updateBroadcastPreview());
</script>
