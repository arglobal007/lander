<?php
declare(strict_types=1);

/**
 * Employee Profile Summary Header Card Component
 * Extracted from employee/profile.php respecting FAANG Modular Rule 3.
 *
 * @version 1.0.0
 */
?>
<div class="bg-gradient-to-r from-orange-600 via-amber-600 to-orange-700 rounded-3xl p-5 md:p-6 text-white shadow-md relative overflow-hidden">
    <div class="relative z-10 flex flex-col sm:flex-row items-center sm:items-start gap-5 text-center sm:text-left">
        <div class="relative group shrink-0">
            <div class="w-24 h-24 rounded-full border-4 border-white/90 shadow-lg overflow-hidden bg-white/20 flex items-center justify-center">
                <?php if ($empAvatarUrl !== ''): ?>
                    <img id="profileHeaderAvatar" src="<?= htmlspecialchars($empAvatarUrl) ?>" alt="<?= $empName ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <span id="profileHeaderAvatarFallback" class="text-3xl font-black text-white"><?= htmlspecialchars($empInitials) ?></span>
                <?php endif; ?>
            </div>
            <label for="avatarInput" class="absolute bottom-0 right-0 w-8 h-8 rounded-full bg-white text-orange-600 shadow-md flex items-center justify-center cursor-pointer hover:bg-orange-50 transition" title="ছবি পরিবর্তন করুন"><i class="fas fa-camera text-xs"></i></label>
        </div>

        <div class="flex-1">
            <div class="flex items-center justify-center sm:justify-start gap-2 flex-wrap">
                <h2 class="text-xl md:text-2xl font-black"><?= $empName ?></h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-black bg-white/20 backdrop-blur-xs text-white border border-white/30"><?= $empRole ?></span>
            </div>
            <p class="text-xs text-orange-100 mt-1 flex items-center justify-center sm:justify-start gap-3 flex-wrap">
                <span><i class="fas fa-envelope mr-1"></i><?= $empEmail ?></span>
                <?php if ($empPhone !== ''): ?><span><i class="fas fa-phone mr-1"></i><?= $empPhone ?></span><?php endif; ?>
            </p>
            <div class="mt-4 flex items-center justify-center sm:justify-start gap-3 flex-wrap">
                <div class="px-3 py-1.5 bg-black/20 rounded-xl backdrop-blur-xs text-xs font-bold border border-white/10">🎯 এসাইন পেজ: <span class="text-amber-200"><?= number_format($assignedPagesCnt) ?>টি</span></div>
                <div class="px-3 py-1.5 bg-black/20 rounded-xl backdrop-blur-xs text-xs font-bold border border-white/10">📦 হ্যান্ডেল করা অর্ডার: <span class="text-amber-200"><?= number_format($totalOrdersCnt) ?>টি</span></div>
                <div class="px-3 py-1.5 bg-emerald-500/30 rounded-xl backdrop-blur-xs text-xs font-bold border border-emerald-300/30">🟢 একটিভ এমপ্লয়ি</div>
            </div>
        </div>
    </div>
</div>
