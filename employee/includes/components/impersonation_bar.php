<?php
declare(strict_types=1);

$isSuperadmin = !empty($_SESSION['superadmin_impersonating']);
$isAdmin = !empty($_SESSION['admin_impersonating']);

if (!$isSuperadmin && !$isAdmin) {
    return;
}

$activeEmpName = $employeeName ?? ($_SESSION['employee_data']['name'] ?? 'Employee');
?>
<div class="bg-gradient-to-r <?= $isSuperadmin ? 'from-slate-900 via-amber-900 to-slate-900 border-amber-500/50' : 'from-amber-600 via-orange-600 to-rose-600 border-amber-400/40' ?> text-white px-4 py-2.5 shadow-xl sticky top-0 z-50 border-b w-full">
    <div class="w-full px-3 sm:px-6 md:px-8 flex flex-col sm:flex-row items-center justify-between gap-2.5">
        <div class="flex items-center gap-2 text-xs sm:text-sm font-medium tracking-wide text-center sm:text-left">
            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full <?= $isSuperadmin ? 'bg-amber-500 text-slate-950 font-black' : 'bg-white/20 text-yellow-200' ?> shrink-0">
                <i class="fa-solid fa-crown text-sm"></i>
            </span>
            <span>
                <strong class="font-bold text-amber-300"><?= $isSuperadmin ? '👑 প্ল্যাটফর্ম সুপার-অ্যাডমিন (God Mode):' : 'অ্যাডমিন সুপারইউজার মোড:' ?></strong> 
                আপনি বর্তমানে <span class="underline font-bold text-white"><?= htmlspecialchars((string)$activeEmpName, ENT_QUOTES, 'UTF-8'); ?></span>-এর অ্যাকাউন্টে ১০০% ফুল কন্ট্রোলে আছেন।
            </span>
        </div>
        <div class="flex items-center gap-2 shrink-0 text-xs">
            <?php if ($isSuperadmin): ?>
                <a href="../superadmin/employees.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-800 hover:bg-slate-700 rounded-lg text-slate-200 font-bold transition active:scale-95 border border-slate-700 shadow-sm">
                    <i class="fa-solid fa-users"></i>
                    <span>অন্য এমপ্লয়ি</span>
                </a>
                <a href="../superadmin/switch_back.php" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-500 hover:to-amber-600 text-slate-950 rounded-lg font-black transition active:scale-95 shadow-lg border border-amber-300">
                    <i class="fa-solid fa-crown"></i>
                    <span>সুপার-অ্যাডমিন হাব</span>
                </a>
            <?php else: ?>
                <a href="../admin/employees.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-black/25 hover:bg-black/40 rounded-lg text-white font-medium transition active:scale-95 border border-white/20 shadow-sm">
                    <i class="fa-solid fa-users-viewfinder"></i>
                    <span>অন্য এমপ্লয়ি</span>
                </a>
                <a href="switch_back.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white text-gray-900 hover:bg-amber-50 rounded-lg font-bold transition active:scale-95 shadow-md border border-white">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>অ্যাডমিন প্যানেল</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>
