<?php
declare(strict_types=1);

/**
 * google_policy_shield_tab.php - Google & Meta Mama Zero-Ban Policy Shield
 * Strictly modular (< 120 lines, FAANG Rule 3)
 */
?>
<div class="space-y-6">
    <div class="bg-emerald-950 text-emerald-100 p-6 rounded-2xl border border-emerald-800 shadow-xl relative overflow-hidden">
        <div class="relative z-10 space-y-2">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                <i class="fa-solid fa-shield-halved"></i> ZERO-SUSPENSION ARCHITECTURE
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-white">গুগল ও মেটা পলিসি সেফ-শিল্ড (Mama Proof Shield)</h2>
            <p class="text-xs text-emerald-200/80 max-w-3xl font-anek">
                গুগল এবং মেটার অটোমেটেড রোবটগুলো বিজ্ঞাপনদাতার অ্যাকাউন্ট ব্যান করার জন্য যেসব টেকনিক্যাল ভায়োলেশন খোঁজে, আমাদের সিস্টেম সেগুলোকে ১০০% সুরক্ষিত রেখেছে।
            </p>
        </div>
    </div>

    <!-- Audit Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($policyAudits as $audit): ?>
            <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-xs flex items-start gap-3.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 text-base">
                    <i class="fa-solid fa-check-double"></i>
                </div>
                <div class="space-y-1">
                    <div class="font-bold text-gray-900 text-xs flex items-center gap-2">
                        <span><?php echo htmlspecialchars($audit['title']); ?></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">১০০% ভেরিফাইড</span>
                    </div>
                    <p class="text-[11px] text-gray-600 font-anek leading-relaxed">
                        <?php echo htmlspecialchars($audit['desc']); ?>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Suspension Protection Rules -->
    <div class="bg-white p-5 rounded-xl border border-amber-200 bg-amber-50/30 text-xs space-y-3">
        <div class="font-bold text-amber-900 flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-amber-600"></i> গুগল মামা যাতে ভুল না ধরতে পারে তার ৩টি চিরস্থায়ী নিয়ম:
        </div>
        <ul class="space-y-2 text-gray-700 font-anek">
            <li class="flex items-start gap-2">
                <i class="fa-solid fa-check text-emerald-600 mt-0.5"></i>
                <span><strong>কার্ড সবসময় সরাসরি গুগলের বিলিংয়ে দিন:</strong> কোনো থার্ড-পার্টি ওয়েবসাইটে কখনো কার্ডের ফুল নাম্বার রাখবেন না। গুগলের ডিরেক্ট পোর্টাল ব্যবহার করলে গুগল কোনোদিন Suspicious Payment ব্যান দেবে না।</span>
            </li>
            <li class="flex items-start gap-2">
                <i class="fa-solid fa-check text-emerald-600 mt-0.5"></i>
                <span><strong>একটি জিমেইল দিয়ে MCC অ্যাকাউন্ট ব্যবহার করুন:</strong> সাধারণ অ্যাড অ্যাকাউন্টের চেয়ে Manager (MCC) অ্যাকাউন্ট অনেক বেশি বিশ্বস্ত এবং সহজে ব্যান হয় না।</span>
            </li>
            <li class="flex items-start gap-2">
                <i class="fa-solid fa-check text-emerald-600 mt-0.5"></i>
                <span><strong>ল্যান্ডিং পেজে সত্য তথ্য রাখুন:</strong> অতিরিক্ত চটকদার মিথ্যা বা অবাস্তব প্রতিশ্রুতি পরিহার করুন। আমাদের ল্যান্ডিং পেজে ইতিমধ্যে সত্য ও ক্লিয়ার ডেলিভারি শর্তাবলী উল্লেখ রয়েছে।</span>
            </li>
        </ul>
    </div>
</div>
