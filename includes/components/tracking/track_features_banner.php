<?php
declare(strict_types=1);

/**
 * Public Tracking Features Banner Component
 * Strictly under 40 lines (FAANG Modular Rule 3).
 */
?>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-8">
    <div class="bg-white p-5 rounded-xl border border-neutral-200 text-center shadow-xs">
        <div class="w-10 h-10 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-3">
            <i class="fa-solid fa-bolt"></i>
        </div>
        <h4 class="text-sm font-bold text-neutral-800"><?= lander_t('realtime_updates', 'Real-Time Updates', 'রিয়েল-টাইম আপডেট') ?></h4>
        <p class="text-xs text-neutral-500 mt-1"><?= lander_t('realtime_desc', 'Live tracking information directly from couriers & warehouse.', 'কুরিয়ার ও ওয়্যারহাউস থেকে সরাসরি লাইভ ট্র্যাকিং তথ্য।') ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl border border-neutral-200 text-center shadow-xs">
        <div class="w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3">
            <i class="fa-solid fa-shield-heart"></i>
        </div>
        <h4 class="text-sm font-bold text-neutral-800"><?= lander_t('hundred_cod', '100% Cash on Delivery', '১০০% ক্যাশ অন ডেলিভারি') ?></h4>
        <p class="text-xs text-neutral-500 mt-1"><?= lander_t('cod_desc', 'Pay in cash after inspecting the product upon arrival.', 'পণ্য হাতে পেয়ে দেখে মূল্য পরিশোধের সুযোগ।') ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl border border-neutral-200 text-center shadow-xs">
        <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center mx-auto mb-3">
            <i class="fa-solid fa-headset"></i>
        </div>
        <h4 class="text-sm font-bold text-neutral-800"><?= lander_t('need_help', 'Need Help?', 'সহায়তা প্রয়োজন?') ?></h4>
        <p class="text-xs text-neutral-500 mt-1"><?= lander_t('help_desc', 'Feel free to contact our customer care for any inquiries.', 'যেকোনো তথ্যে আমাদের কাস্টমার কেয়ারে কল করুন।') ?></p>
    </div>
</div>
