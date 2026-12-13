<?php
declare(strict_types=1);

/**
 * Customer Self-Service Delivery Tracker & FAQ Card Component
 * Solves customer queries instantly and eliminates unnecessary WhatsApp inbox flood.
 *
 * Line Limit: Strictly < 220 lines (FAANG Rule 3: 200-300 lines limit).
 * @version 1.0.0
 *
 * @var array $order
 * @var string $orderNumber
 * @var string $status
 * @var string $supportPhone
 */

$rawStatus = strtolower(trim((string)($order['status'] ?? 'new')));
$consignmentId = trim((string)($order['consignment_id'] ?? ($order['courier_tracking_code'] ?? '')));
$courierProvider = strtolower(trim((string)($order['courier_provider'] ?? 'pathao')));

// Timeline Progress Calculation (5-Step FAANG Model)
$steps = [
    1 => ['id' => 'placed', 'label' => 'অর্ডার গৃহীত', 'desc' => 'অর্ডার সিস্টেমভুক্ত হয়েছে', 'done' => true],
    2 => ['id' => 'packed', 'label' => 'প্যাকিং ও প্রসেসিং', 'desc' => 'ওয়্যারহাউসে প্রস্তুত হচ্ছে', 'done' => false],
    3 => ['id' => 'handed', 'label' => 'কুরিয়ারে হস্তান্তর', 'desc' => 'কুরিয়ার হাবে পাঠানো হয়েছে', 'done' => false],
    4 => ['id' => 'transit', 'label' => 'ডেলিভারির পথে', 'desc' => 'রাইডারের কাছে রয়েছে', 'done' => false],
    5 => ['id' => 'completed', 'label' => 'ডেলিভারি সম্পন্ন', 'desc' => 'গ্রাহক পার্সেল গ্রহণ করেছেন', 'done' => false]
];

$statusMessage = 'আপনার অর্ডারটি সফলভাবে গ্রহণ করা হয়েছে। বর্তমানে আমাদের ওয়্যারহাউসে কোয়ালিটি চেকিং ও প্যাকিং চলছে।';

if (in_array($rawStatus, ['confirmed', 'processing', 'in_review', 'verified'], true)) {
    $steps[2]['done'] = true;
    $statusMessage = 'আপনার অর্ডারটি কনফার্ম হয়েছে। দ্রুত পার্সেল প্যাকিং সম্পন্ন করে কুরিয়ারে দেওয়া হচ্ছে।';
} elseif (in_array($rawStatus, ['dispatched', 'shipped', 'picked_up'], true)) {
    $steps[2]['done'] = true;
    $steps[3]['done'] = true;
    $statusMessage = 'পার্সেলটি কুরিয়ারে হস্তান্তর করা হয়েছে। খুব শীঘ্রই ডেলিভারি সম্পন্ন হবে।';
} elseif (in_array($rawStatus, ['out_for_delivery', 'in_transit'], true)) {
    $steps[2]['done'] = true;
    $steps[3]['done'] = true;
    $steps[4]['done'] = true;
    $statusMessage = 'পার্সেলটি ডেলিভারি রাইডারের কাছে আছে। রাইডার পৌঁছানোর পূর্বে আপনাকে কল করবেন।';
} elseif (in_array($rawStatus, ['delivered', 'completed'], true)) {
    foreach ($steps as &$s) { $s['done'] = true; }
    unset($s);
    $statusMessage = 'আলহামদুলিল্লাহ! আপনার পার্সেলটি সফলভাবে ডেলিভারি সম্পন্ন হয়েছে।';
} elseif (in_array($rawStatus, ['cancelled', 'rejected', 'failed'], true)) {
    $statusMessage = 'অর্ডারটি কোনো কারণে বাতিল করা হয়েছে। তথ্যের জন্য হেল্পলাইনে যোগাযোগ করুন।';
}

$cleanSupportDigits = preg_replace('/\D+/', '', $supportPhone);
?>
<section id="trackingSection" class="no-print w-full max-w-2xl mt-5 space-y-4">
    <!-- Live Status & Timeline Card -->
    <div class="bg-white rounded-2xl shadow-md border border-slate-200 p-5 sm:p-6 transition-all">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4 mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg font-bold">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold text-slate-800">ডেলিভারি স্ট্যাটাস ও ট্র্যাকিং</h3>
                    <p class="text-xs text-slate-500">মেমো #<?= $orderNumber ?></p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 bg-amber-50 text-amber-800 border border-amber-200 text-xs font-bold rounded-lg flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <?= htmlspecialchars($status) ?>
                </span>
            </div>
        </div>

        <!-- Reassuring Message Box -->
        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs sm:text-sm text-slate-700 flex items-start gap-3 mb-5">
            <i class="fa-solid fa-circle-info text-blue-500 text-base shrink-0 mt-0.5"></i>
            <div>
                <p class="font-bold text-slate-800 mb-0.5">বর্তমান অবস্থা:</p>
                <p class="text-slate-600 leading-relaxed"><?= htmlspecialchars($statusMessage) ?></p>
            </div>
        </div>

        <!-- 5-Step Visual Stepper -->
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5 mb-5">
            <?php foreach ($steps as $idx => $step): ?>
                <div class="flex sm:flex-col items-center sm:items-center gap-3 sm:gap-2 p-2.5 rounded-xl border <?= $step['done'] ? 'bg-emerald-50/80 border-emerald-300 text-emerald-950 font-bold' : 'bg-slate-50/70 border-slate-200 text-slate-400' ?> transition-colors">
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-xs font-black shrink-0 <?= $step['done'] ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-200 text-slate-500' ?>">
                        <?= $step['done'] ? '<i class="fa-solid fa-check text-[11px]"></i>' : $idx ?>
                    </div>
                    <div class="text-left sm:text-center min-w-0">
                        <p class="text-xs leading-tight font-extrabold"><?= htmlspecialchars($step['label']) ?></p>
                        <p class="text-[10px] mt-0.5 opacity-80 leading-snug hidden sm:block"><?= htmlspecialchars($step['desc']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Delivery Estimates & Pathao Direct Link -->
        <div class="bg-gradient-to-br from-slate-50 to-blue-50/40 rounded-xl p-3.5 border border-slate-200 text-xs flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <p class="font-bold text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-clock text-amber-600"></i>
                    <span>সম্ভাব্য ডেলিভারি সময় (EDT):</span>
                </p>
                <p class="text-slate-600">ঢাকার ভিতরে: <strong class="text-slate-800">২৪ থেকে ৪৮ ঘণ্টা</strong> | ঢাকার বাইরে: <strong class="text-slate-800">২ থেকে ৩ কার্যদিবস</strong></p>
            </div>
            <?php if ($consignmentId !== ''): ?>
                <a href="https://merchant.pathao.com/tracking?consignment_id=<?= urlencode($consignmentId) ?>" target="_blank" rel="noopener noreferrer" class="px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs transition flex items-center gap-1.5 shadow-xs shrink-0">
                    <i class="fa-solid fa-location-crosshairs"></i>
                    <span>পাঠাও লাইভ ট্র্যাকিং</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Self-Service Customer FAQ Accordion -->
    <div class="bg-white rounded-2xl shadow-md border border-slate-200 p-5 sm:p-6">
        <h4 class="text-xs sm:text-sm font-extrabold text-slate-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-circle-question text-rose-500"></i>
            <span>সাধারণ কাস্টমার জিজ্ঞাসা ও তাৎক্ষণিক সমাধান (FAQ)</span>
        </h4>

        <div class="space-y-2.5 text-xs">
            <details class="group border border-slate-200 rounded-xl p-3 bg-slate-50/50 open:bg-white transition-all cursor-pointer">
                <summary class="font-bold text-slate-800 flex justify-between items-center list-none select-none">
                    <span>১. আমি পার্সেল কখন হাতে পাব?</span>
                    <i class="fa-solid fa-chevron-down text-slate-400 group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="mt-2 text-slate-600 leading-relaxed pl-1 border-t border-slate-100 pt-2">
                    ঢাকার ভিতরে সাধারণত ২৪ থেকে ৪৮ ঘণ্টার মধ্যে এবং ঢাকার বাইরের জেলাগুলোতে ২ থেকে ৩ কার্যদিবসের মধ্যে ডেলিভারি রাইডার আপনার ঠিকানায় পার্সেল পৌঁছে দেবেন।
                </p>
            </details>

            <details class="group border border-slate-200 rounded-xl p-3 bg-slate-50/50 open:bg-white transition-all cursor-pointer">
                <summary class="font-bold text-slate-800 flex justify-between items-center list-none select-none">
                    <span>২. ডেলিভারির সময় কি রাইডার কল দিবে?</span>
                    <i class="fa-solid fa-chevron-down text-slate-400 group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="mt-2 text-slate-600 leading-relaxed pl-1 border-t border-slate-100 pt-2">
                    হ্যাঁ, ডেলিভারি রাইডার আপনার দেওয়া ঠিকানায় পৌঁছানোর পূর্বেই আপনার মোবাইল নম্বরে কল করবেন। দয়া করে আপনার ফোন নম্বরটি সচল রাখুন।
                </p>
            </details>

            <details class="group border border-slate-200 rounded-xl p-3 bg-slate-50/50 open:bg-white transition-all cursor-pointer">
                <summary class="font-bold text-slate-800 flex justify-between items-center list-none select-none">
                    <span>৩. পার্সেল কি খুলে দেখে রিসিভ করা যাবে?</span>
                    <i class="fa-solid fa-chevron-down text-slate-400 group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="mt-2 text-slate-600 leading-relaxed pl-1 border-t border-slate-100 pt-2">
                    অবশ্যই! পার্সেলটি ডেলিভারিম্যানের সামনে চেক করে দেখে নিশ্চিত হয়ে তবেই ক্যাশ অন ডেলিভারিতে নির্ধারিত মূল্য পরিশোধ করবেন।
                </p>
            </details>

            <details class="group border border-slate-200 rounded-xl p-3 bg-slate-50/50 open:bg-white transition-all cursor-pointer">
                <summary class="font-bold text-slate-800 flex justify-between items-center list-none select-none">
                    <span>৪. ঠিকানা বা সাইজ পরিবর্তনের প্রয়োজন হলে কী করব?</span>
                    <i class="fa-solid fa-chevron-down text-slate-400 group-open:rotate-180 transition-transform"></i>
                </summary>
                <p class="mt-2 text-slate-600 leading-relaxed pl-1 border-t border-slate-100 pt-2">
                    পার্সেল ওয়্যারহাউস থেকে কুরিয়ারে হস্তান্তরের পূর্বেই ঠিকানা বা সাইজ পরিবর্তন সম্ভব। আপনার যদি অতি জরুরি পরিবর্তনের প্রয়োজন হয়, তবে সরাসরি আমাদের হটলাইনে কল দিন: <a href="tel:<?= $cleanSupportDigits ?>" class="text-rose-600 font-bold underline"><?= htmlspecialchars($supportPhone) ?></a>।
                </p>
            </details>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
            <span>সরাসরি কথা বলতে প্রয়োজন হলে:</span>
            <a href="tel:<?= $cleanSupportDigits ?>" class="font-bold text-slate-800 hover:text-rose-600 transition flex items-center gap-1.5 bg-slate-100 px-3 py-1.5 rounded-lg">
                <i class="fa-solid fa-phone text-rose-500"></i>
                <span>হটলাইন: <?= htmlspecialchars($supportPhone) ?></span>
            </a>
        </div>
    </div>
</section>
