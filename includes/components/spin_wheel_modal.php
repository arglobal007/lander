<?php
declare(strict_types=1);

/**
 * spin_wheel_modal.php - Gamified Spin-Wheel Lucky Draw Popup Component
 * Engages storefront visitors, captures verified leads, and drives immediate purchases.
 * Strict Line Limit: strictly < 100 lines (FAANG Modular Rule 3)
 * @version 1.5.0
 */
require_once dirname(__DIR__) . '/i18n_helper.php';
// Mistyrani (tenant 2) mobile: shrink floating trigger so it covers less card content.
$spinIsTenant2 = function_exists('kintecay_store_info') && in_array((int)(kintecay_store_info()['id'] ?? 0), [2, 3], true); // tenant 3: same smaller mobile trigger
?>
<?php if ($spinIsTenant2): ?><style>@media(max-width:639px){#spinWheelTrigger{bottom:calc(4.5rem + env(safe-area-inset-bottom,0px));left:.5rem}#spinWheelTrigger button{padding:.55rem .7rem}#spinWheelTrigger .fa-dharmachakra{font-size:1rem}}</style><?php endif; ?>

<!-- Floating Spin Wheel Trigger Launcher -->
<div id="spinWheelTrigger" class="fixed bottom-20 sm:bottom-6 left-3 sm:left-6 z-40">
    <button type="button" onclick="KhajuraSpinWheel.open()" class="group relative flex items-center gap-2.5 px-4 py-3 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 text-white font-black rounded-full shadow-2xl hover:scale-105 active:scale-95 transition-all duration-300">
        <span class="absolute -top-2 -right-2 px-2 py-0.5 bg-red-600 text-[10px] font-black rounded-full animate-bounce shadow" data-i18n="spin_reward"><?= lander_t('spin_reward', '🎁 Reward', '🎁 উপহার') ?></span>
        <i class="fa-solid fa-dharmachakra text-xl animate-spin" style="animation-duration: 8s;"></i>
        <span class="text-xs tracking-wide hidden sm:inline" data-i18n="spin_launcher"><?= lander_t('spin_launcher', 'Lucky Spin Wheel', 'লাকি স্পিন হুইল') ?></span>
    </button>
</div>

<!-- Spin Wheel Fullscreen Modal Backdrop -->
<div id="spinWheelModal" class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="relative bg-gradient-to-b from-slate-900 via-slate-900 to-amber-950 rounded-3xl max-w-sm sm:max-w-md w-full p-6 text-white shadow-2xl border border-amber-500/30 overflow-hidden text-center">
        <!-- Close Button -->
        <button type="button" onclick="KhajuraSpinWheel.close()" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 flex items-center justify-center text-sm transition">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <!-- Header -->
        <div class="mb-4">
            <span data-i18n="spin_badge" class="px-3 py-1 rounded-full text-[10px] font-black bg-amber-500/20 text-amber-300 border border-amber-500/30">
                <?= lander_t('spin_badge', '🎉 Special Lucky Offer', '🎉 বিশেষ সৌভাগ্য অফার') ?>
            </span>
            <h3 data-i18n="spin_title" class="text-xl font-black mt-2 text-amber-400">
                <?= lander_t('spin_title', 'Spin the Wheel to Win Discounts!', 'হুইল ঘুরিয়ে নিশ্চিত ছাড় জিতুন!') ?>
            </h3>
            <p data-i18n="spin_sub" class="text-xs text-slate-300 mt-1">
                <?= lander_t('spin_sub', 'Get special cash discount coupons for your shopping right now.', 'আপনার পছন্দের কেনাকাটায় স্পেশাল ক্যাশ ডিসকাউন্ট কুপন বুঝে নিন এখনই।') ?>
            </p>
        </div>

        <!-- Wheel Canvas Container -->
        <div class="relative w-64 h-64 mx-auto my-3 flex items-center justify-center">
            <!-- Needle Marker -->
            <div class="absolute -top-3 left-1/2 -translate-x-1/2 z-20 w-0 h-0 border-l-[10px] border-l-transparent border-r-[10px] border-r-transparent border-t-[18px] border-t-amber-400 filter drop-shadow"></div>
            <!-- Canvas -->
            <canvas id="spinCanvas" width="250" height="250" class="rounded-full shadow-2xl border-4 border-amber-400/80 transition-transform"></canvas>
            <!-- Center Hub -->
            <div class="absolute w-12 h-12 rounded-full bg-amber-500 border-4 border-slate-900 flex items-center justify-center shadow-lg pointer-events-none z-10">
                <i class="fa-solid fa-gift text-slate-950 text-sm"></i>
            </div>
        </div>

        <!-- Lead Form Stage -->
        <div id="spinFormStage" class="space-y-3 mt-4 text-left">
            <div>
                <label for="spinLeadPhone" data-i18n="spin_phone_label" class="block text-xs font-bold text-amber-200 mb-1">
                    <?= lander_t('spin_phone_label', 'Your Mobile Number *', 'আপনার মোবাইল নম্বর *') ?>
                </label>
                <input type="tel" id="spinLeadPhone" placeholder="01XXXXXXXXX" maxlength="11" class="w-full p-2.5 rounded-xl bg-slate-800/90 border border-amber-500/30 text-white font-mono font-bold text-center text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 placeholder-slate-500">
            </div>
            <button type="button" id="btnSpinNow" onclick="KhajuraSpinWheel.startSpin()" class="w-full py-3 bg-gradient-to-r from-amber-500 via-orange-500 to-rose-600 hover:from-amber-600 hover:to-rose-700 text-white font-black rounded-2xl shadow-lg transition active:scale-98 flex items-center justify-center gap-2 text-sm">
                <i class="fa-solid fa-play"></i> <span data-i18n="spin_btn"><?= lander_t('spin_btn', 'Spin Wheel & Win Offer', 'হুইল ঘোরান ও অফার জিতুন') ?></span>
            </button>
        </div>

        <!-- Reward Won Stage -->
        <div id="spinRewardStage" class="space-y-3 mt-4 hidden">
            <div class="p-4 rounded-2xl bg-amber-400/10 border border-amber-400/30 text-center">
                <span class="text-3xl">🎉</span>
                <h4 id="rewardPrizeLabel" class="text-base font-black text-amber-300 mt-1">৳100 Mega Discount</h4>
                <p data-i18n="spin_coupon_desc" class="text-xs text-slate-300 mt-1"><?= lander_t('spin_coupon_desc', 'Your winning coupon code:', 'আপনার বিজয়ী স্পেশাল কুপন কোড:') ?></p>
                <div class="mt-2 inline-flex items-center gap-2 px-4 py-2 bg-slate-900/90 border-2 border-dashed border-amber-400 rounded-xl">
                    <span id="rewardCouponCode" class="font-mono font-black text-amber-400 text-lg tracking-wider">SPIN100</span>
                    <button type="button" onclick="KhajuraSpinWheel.copyCoupon()" class="px-2 py-1 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold rounded transition">
                        <span data-i18n="spin_copy"><?= lander_t('spin_copy', 'Copy', 'কপি') ?></span>
                    </button>
                </div>
            </div>
            <button type="button" onclick="KhajuraSpinWheel.applyCouponAndOrder()" class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-black rounded-2xl shadow-lg transition active:scale-98 flex items-center justify-center gap-2 text-sm">
                <i class="fa-solid fa-cart-shopping"></i> <span data-i18n="spin_use_order"><?= lander_t('spin_use_order', 'Use in Order Form', 'অর্ডার ফর্মে ব্যবহার করুন') ?></span>
            </button>
        </div>
    </div>
</div>

<script src="assets/js/spin_wheel.js?v=<?= (string)(@filemtime(__DIR__ . '/../../assets/js/spin_wheel.js') ?: time()) ?>"></script>
