<?php
declare(strict_types=1);

/**
 * reviews.php - Customer Reviews, Ratings & NPS Command Center
 * Social Proof Management, Moderation Desk & 1-Click WhatsApp Survey.
 * Strict Line Limit: < 240 lines (Global Rule 3).
 */

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/review_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
ReviewService::ensureSchema($pdo);
?>

<div class="max-w-7xl mx-auto pb-20 sm:pb-8 space-y-6">
    <!-- Header Banner -->
    <div class="bg-white border border-orange-200 rounded-3xl p-4 sm:p-6 text-slate-900 shadow-sm flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-orange-50 text-orange-700 border border-orange-200 flex items-center gap-1.5 whitespace-nowrap">
                    <i class="fa-solid fa-star text-orange-500"></i> SOCIAL PROOF &amp; NPS
                </span>
                <span class="text-xs text-slate-500">• পোস্ট-ডেলিভারি রিভিউ ও সোশ্যাল প্রুফ হাব</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-award text-orange-500"></i>
                <span>কাস্টমার রিভিউ ও সোশ্যাল প্রুফ হাব</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">৫-স্টার রিভিউ স্বয়ংক্রিয়ভাবে ল্যান্ডিং পেজে প্রদর্শন করুন এবং কাস্টমার সন্তুষ্টি বৃদ্ধি করুন।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button" onclick="document.getElementById('modalInvite').classList.remove('hidden')" class="px-4 py-2.5 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-black rounded-2xl text-xs shadow-md transition active:scale-95 flex items-center gap-2 whitespace-nowrap shrink-0 cursor-pointer">
                <i class="fa-solid fa-paper-plane"></i> <span>রিভিউ ইনভাইট পাঠান</span>
            </button>
            <a href="<?= htmlspecialchars($storefrontUrl ?? '../') ?>" target="_blank" rel="noopener" class="px-4 py-2.5 bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 rounded-2xl text-xs font-bold transition flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-store text-orange-600"></i> <span>স্টোরফ্রন্ট</span>
            </a>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="p-4 bg-white rounded-2xl border border-slate-200 shadow-xs">
            <span class="text-xs font-bold text-slate-500 uppercase block mb-1">গড় কাস্টমার রেটিং</span>
            <strong id="kpiAvgRating" class="text-2xl font-black text-amber-500">0.0 ★</strong>
        </div>
        <div class="p-4 bg-emerald-50/80 rounded-2xl border border-emerald-100 shadow-xs">
            <span class="text-xs font-bold text-emerald-700 uppercase block mb-1">সর্বমোট রিভিউ</span>
            <strong id="kpiTotalReviews" class="text-2xl font-black text-emerald-800">0</strong>
        </div>
        <div class="p-4 bg-teal-50/80 rounded-2xl border border-teal-100 shadow-xs">
            <span class="text-xs font-bold text-teal-700 uppercase block mb-1">এনপিএস (NPS) স্কোর</span>
            <strong id="kpiNpsScore" class="text-2xl font-black text-teal-800">0%</strong>
        </div>
        <div class="p-4 bg-orange-50/80 rounded-2xl border border-orange-100 shadow-xs">
            <span class="text-xs font-bold text-orange-700 uppercase block mb-1">অপেক্ষমাণ মডারেশন</span>
            <strong id="kpiPendingReviews" class="text-2xl font-black text-orange-800">0</strong>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 pb-1 lg:pb-0 text-xs shrink-0">
            <button type="button" onclick="ReviewsManager.setFilter('all')" data-filter="all" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-orange-600 text-white transition whitespace-nowrap cursor-pointer">সবগুলো</button>
            <button type="button" onclick="ReviewsManager.setFilter('published')" data-filter="published" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition whitespace-nowrap cursor-pointer">✓ প্রকাশিত</button>
            <button type="button" onclick="ReviewsManager.setFilter('pending')" data-filter="pending" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition whitespace-nowrap cursor-pointer">⏳ অপেক্ষমাণ</button>
            <button type="button" onclick="ReviewsManager.setFilter('5')" data-filter="5" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition whitespace-nowrap cursor-pointer">⭐ ৫-স্টার</button>
            <button type="button" onclick="ReviewsManager.setFilter('low')" data-filter="low" class="filter-tab-btn px-3 py-1.5 rounded-xl font-bold bg-white text-slate-600 hover:text-slate-900 border border-slate-200 transition whitespace-nowrap cursor-pointer">⚠️ লো রেটিং</button>
        </div>
        <div class="relative w-full lg:w-64 shrink-0" role="search">
            <label for="reviewSearchInput" class="sr-only">নাম, ফোন বা অর্ডার খুঁজুন</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-400 text-xs"></i>
            <input type="text" id="reviewSearchInput" name="review_search" placeholder="নাম, ফোন বা অর্ডার খুঁজুন..." autocomplete="off" aria-label="নাম, ফোন বা অর্ডার খুঁজুন" class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-amber-500 font-medium">
        </div>
    </div>

    <!-- Review Cards Grid -->
    <div id="reviewsContainer" class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-4">
        <div class="col-span-full py-12 text-center text-slate-400 text-xs">রিভিউ লোড হচ্ছে...</div>
    </div>
</div>

<!-- Modal: Send Review Invite -->
<div id="modalInvite" onclick="if(event.target===this) this.classList.add('hidden');" class="fixed inset-0 z-[9999] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto hidden">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <h4 class="font-black text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-paper-plane text-amber-500"></i> কাস্টমারকে রিভিউ ইনভাইট পাঠান
            </h4>
            <button type="button" onclick="document.getElementById('modalInvite').classList.add('hidden')" class="w-7 h-7 rounded-full bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); submitInviteForm();" class="space-y-3 text-xs">
            <div>
                <label for="invOrderNumber" class="block font-bold text-slate-700 mb-1">অর্ডার নম্বর (#):</label>
                <input type="text" id="invOrderNumber" name="order_number" required placeholder="AR-12345" autocomplete="off" aria-label="অর্ডার নম্বর" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 font-mono font-bold">
            </div>
            <div>
                <label for="invCustomerName" class="block font-bold text-slate-700 mb-1">কাস্টমারের নাম:</label>
                <input type="text" id="invCustomerName" name="customer_name" required placeholder="গ্রাহকের নাম" autocomplete="name" aria-label="কাস্টমারের নাম" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 font-bold">
            </div>
            <div>
                <label for="invCustomerPhone" class="block font-bold text-slate-700 mb-1">মোবাইল নম্বর (BD Format):</label>
                <input type="tel" id="invCustomerPhone" name="customer_phone" required placeholder="017xxxxxxxx" autocomplete="tel" aria-label="মোবাইল নম্বর" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 font-mono font-bold">
            </div>
            <div>
                <label for="invProductName" class="block font-bold text-slate-700 mb-1">পণ্যের নাম:</label>
                <input type="text" id="invProductName" name="product_name" value="প্রিমিয়াম পণ্য" autocomplete="off" aria-label="পণ্যের নাম" class="w-full p-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <button type="submit" id="btnGenInvite" class="w-full py-3 bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black rounded-2xl shadow-md transition active:scale-98 flex items-center justify-center gap-2">
                <i class="fa-solid fa-link"></i> <span>ইনভাইট লিংক তৈরি ও WhatsApp এ পাঠান</span>
            </button>
        </form>
    </div>
</div>

<script>
async function submitInviteForm() {
    const btn = document.getElementById('btnGenInvite');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> তৈরি হচ্ছে...';

    const orderNum = document.getElementById('invOrderNumber').value.trim();
    const custName = document.getElementById('invCustomerName').value.trim();
    const phone = document.getElementById('invCustomerPhone').value.trim();
    const prod = document.getElementById('invProductName').value.trim();

    const fd = new FormData();
    fd.append('order_id', '999');
    fd.append('order_number', orderNum);
    fd.append('customer_name', custName);
    fd.append('customer_phone', phone);
    fd.append('product_name', prod);

    try {
        const res = await fetch('api_reviews.php?action=generate_invite', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success && data.message) {
            const cleanPhone = phone.replace(/\D/g, '');
            const targetPhone = cleanPhone.startsWith('88') ? cleanPhone : (cleanPhone.startsWith('0') ? '88' + cleanPhone : '880' + cleanPhone);
            const waUrl = `https://wa.me/${targetPhone}?text=${encodeURIComponent(data.message)}`;
            window.open(waUrl, '_blank');
            document.getElementById('modalInvite').classList.add('hidden');
        } else {
            alert(data.message || 'লিংক তৈরি ব্যর্থ হয়েছে।');
        }
    } catch (e) {
        alert('ত্রুটি: ' + e.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-link"></i> <span>ইনভাইট লিংক তৈরি ও WhatsApp এ পাঠান</span>';
    }
}
</script>

<script src="../assets/js/reviews_manager.js?v=<?= filemtime(__DIR__ . '/../assets/js/reviews_manager.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
