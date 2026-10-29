<?php
declare(strict_types=1);

/**
 * Customer Review Card & Thank You Coupon Partial
 * Extracted from review.php to adhere to Global Rule 3 (< 100 lines).
 */
?>
        <?php if ($submitted || $alreadyReviewed): ?>
            <!-- Thank You Screen -->
            <div class="bg-white rounded-3xl p-6 shadow-xl border border-orange-100 text-center space-y-4">
                <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto text-2xl">
                    <i class="fa-solid fa-check"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-slate-900">মতামত দেওয়ার জন্য ধন্যবাদ!</h2>
                    <p class="text-xs text-slate-500 mt-1">আপনার রিভিউ আমাদের সার্ভিস আরও উন্নত করতে সাহায্য করবে।</p>
                </div>

                <!-- Gift Coupon Box -->
                <div class="bg-gradient-to-r from-orange-500 to-amber-500 p-4 rounded-2xl text-white shadow-md space-y-1">
                    <span class="text-[11px] font-bold tracking-wider uppercase block opacity-90">🎁 পরবর্তী অর্ডারে ১০০ টাকা ছাড়</span>
                    <div class="text-xl font-black tracking-widest font-mono bg-white/20 py-1.5 px-3 rounded-xl inline-block">
                        THANKYOU100
                    </div>
                    <p class="text-[10px] opacity-80">চেকআউট করার সময় এই কুপন কোডটি ব্যবহার করুন</p>
                </div>

                <div class="pt-2">
                    <a href="<?= htmlspecialchars($shopUrl) ?>" class="inline-flex items-center justify-center gap-2 w-full py-3 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl text-xs font-bold shadow-sm transition">
                        <i class="fa-solid fa-store"></i> <span>শপে ফিরে যান</span>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Review Submission Card -->
            <div class="bg-white rounded-3xl p-6 shadow-xl border border-orange-100 space-y-5">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-bold text-orange-600 uppercase tracking-wider block">অর্ডার #<?= $orderNumber ?></span>
                        <h2 class="text-base font-bold text-slate-900"><?= $customerName ?></h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 flex items-center gap-1">
                        <i class="fa-solid fa-certificate"></i> ভেরিফাইড বায়ার
                    </span>
                </div>

                <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-box"></i>
                    </div>
                    <div>
                        <p class="text-[11px] font-bold text-slate-400">ডেলিভারিকৃত পণ্য:</p>
                        <h4 class="text-xs font-bold text-slate-800"><?= $productName ?></h4>
                    </div>
                </div>

                <form method="POST" action="review.php" class="space-y-4" id="reviewForm">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                    <input type="hidden" name="rating" id="selectedRating" value="5">

                    <!-- Interactive Star Rating -->
                    <div class="text-center space-y-2">
                        <span class="block text-xs font-bold text-slate-700">আপনার সামগ্রিক অভিজ্ঞতা কেমন ছিল?</span>
                        <div class="flex justify-center items-center gap-2 text-3xl py-1 text-slate-300 cursor-pointer" id="starContainer">
                            <i class="fa-solid fa-star star-active transition transform hover:scale-110" data-star="1"></i>
                            <i class="fa-solid fa-star star-active transition transform hover:scale-110" data-star="2"></i>
                            <i class="fa-solid fa-star star-active transition transform hover:scale-110" data-star="3"></i>
                            <i class="fa-solid fa-star star-active transition transform hover:scale-110" data-star="4"></i>
                            <i class="fa-solid fa-star star-active transition transform hover:scale-110" data-star="5"></i>
                        </div>
                        <p class="text-xs font-bold text-amber-600" id="ratingLabel">অসাধারণ! (৫/৫)</p>
                    </div>

                    <!-- Review Textarea -->
                    <div>
                        <label for="review_text_input" class="block text-xs font-bold text-slate-700 mb-1">পণ্যটি সম্পর্কে আপনার মতামত:</label>
                        <textarea id="review_text_input" aria-label="পণ্যটি সম্পর্কে আপনার মতামত" name="review_text" rows="3" required placeholder="পণ্যের মান, কাপড়ের ফিনিশিং বা ডেলিভারি কেমন ছিল..." class="w-full p-3 text-xs rounded-2xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-orange-500 font-medium"></textarea>
                    </div>

                    <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 text-white font-bold rounded-2xl text-xs shadow-lg shadow-orange-500/20 transition active:scale-98 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i> <span>মতামত জমা দিন ও কুপন পান</span>
                    </button>
                </form>
            </div>
        <?php endif; ?>
