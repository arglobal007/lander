<?php
declare(strict_types=1);

/**
 * Enterprise Partner Console - Context Sub-Navigation & Notification Bar
 * Displays impersonation alert banner and breadcrumb context.
 * Strictly < 60 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */

$isImpersonating = !empty($_SESSION['admin_impersonating']) || !empty($_SESSION['superadmin_impersonating']);
?>

<?php if ($isImpersonating): ?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-0 w-full">
    <div class="rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white p-3 sm:px-4 sm:py-2.5 shadow-md flex items-center justify-between gap-3 text-xs">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-crown text-base text-white"></i>
            </span>
            <div>
                <div class="font-extrabold tracking-tight text-white flex items-center gap-1.5">
                    <span>ভিউয়িং মোড: <strong><?= htmlspecialchars($partner['name'] ?? 'Partner') ?></strong></span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/20 text-white">ব্রাঞ্চ পার্টনার (<?= number_format((float)($partner['profit_share_pct'] ?? 50), 0) ?>% শেয়ার)</span>
                </div>
                <p class="text-[11px] text-amber-100 hidden sm:block">আপনি মাস্টার অ্যাডমিন হিসেবে এই ব্রাঞ্চের লাইভ ড্যাশবোর্ড ও আর্থিক হিসাব পর্যবেক্ষণ করছেন।</p>
            </div>
        </div>
        <a href="switch_back.php" class="px-3.5 py-2 bg-white text-orange-700 hover:bg-orange-50 hover:text-orange-800 rounded-xl text-xs font-black shadow-md transition active:scale-95 flex items-center gap-1.5 shrink-0">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
            <span>মাস্টার অ্যাডমিনে ফিরুন</span>
        </a>
    </div>
</div>
<?php endif; ?>
