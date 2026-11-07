<?php
declare(strict_types=1);

/**
 * Enterprise Partner Console - Executive Top Navigation
 * Strictly < 160 lines (FAANG Modular Rule 3 Compliant).
 */
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$navLinks = [
    ['href' => 'dashboard.php', 'icon' => 'fa-gauge-high', 'label' => 'ড্যাশবোর্ড'],
    ['href' => 'orders.php',    'icon' => 'fa-boxes-stacked', 'label' => 'অর্ডার হাব'],
    ['href' => 'employees.php', 'icon' => 'fa-users-gear', 'label' => 'আমার টিম'],
    ['href' => 'courier.php',   'icon' => 'fa-truck-fast', 'label' => 'কুরিয়ার ডেস্ক'],
    ['href' => 'pnl.php',       'icon' => 'fa-chart-pie',  'label' => 'লাভ-ক্ষতি (P&L)'],
    ['href' => 'products.php',  'icon' => 'fa-cubes',      'label' => 'প্রোডাক্ট ও স্টক'],
];
?>
<header class="sticky top-0 z-50 executive-glass border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16">
            
            <!-- Brand & Branch Identity -->
            <div class="flex items-center gap-3">
                <a href="dashboard.php" class="flex items-center gap-2.5 group">
                    <div class="w-9 h-9 rounded-xl executive-gradient flex items-center justify-center text-white font-black shadow-lg shadow-emerald-500/20 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                    <div>
                        <span class="text-xs uppercase tracking-wider font-extrabold text-emerald-400 block leading-none">Partner Admin</span>
                        <span class="text-sm font-bold text-white leading-none">KhajuraBazar</span>
                    </div>
                </a>

                <div class="hidden md:flex items-center gap-2 pl-3 border-l border-slate-700/60">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-300 border border-emerald-500/20">
                        <i class="fa-solid fa-building-columns text-[10px]"></i>
                        <?= htmlspecialchars($partner['branch_name'] ?? 'Main Branch') ?>
                    </span>
                    <?php if (!empty($partner['pathao_store_id'])): ?>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-cyan-500/10 text-cyan-300 border border-cyan-500/20">
                        <i class="fa-solid fa-store text-[10px]"></i>
                        Store #<?= (int)$partner['pathao_store_id'] ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Desktop Nav Links -->
            <nav class="hidden lg:flex items-center gap-1">
                <?php foreach ($navLinks as $item): 
                    $isActive = ($currentScript === $item['href']);
                ?>
                <a href="<?= $item['href'] ?>" 
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium transition-colors <?= $isActive ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30 font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' ?>">
                    <i class="fa-solid <?= $item['icon'] ?> text-xs"></i>
                    <span><?= $item['label'] ?></span>
                </a>
                <?php endforeach; ?>
            </nav>

            <!-- User Profile & Actions -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex flex-col text-right">
                    <span class="text-sm font-bold text-slate-100 flex items-center justify-end gap-1.5">
                        <?= htmlspecialchars($partner['name'] ?? 'Partner') ?>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                            ⭐ <?= number_format((float)($partner['profit_share_pct'] ?? 50), 0) ?>%
                        </span>
                    </span>
                    <span class="text-xs text-slate-400">সহ-মালিক ও ব্রাঞ্চ ডিরেক্টর</span>
                </div>

                <?php if (!empty($_SESSION['admin_impersonating']) || !empty($_SESSION['superadmin_impersonating'])): ?>
                <a href="switch_back.php" 
                   title="অ্যাডমিন প্যানেলে ফিরে যান"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500 hover:bg-amber-600 text-slate-950 shadow-md transition-all active:scale-95">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span class="hidden sm:inline">অ্যাডমিন ব্যাক</span>
                </a>
                <?php endif; ?>

                <a href="logout.php" 
                   title="লগআউট"
                   class="w-9 h-9 rounded-lg flex items-center justify-center text-slate-400 hover:text-rose-400 hover:bg-rose-500/10 border border-transparent hover:border-rose-500/20 transition-all">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>

                <!-- Mobile Menu Button -->
                <button id="mobileNavToggle" 
                        type="button"
                        class="lg:hidden w-9 h-9 rounded-lg flex items-center justify-center text-slate-300 hover:bg-slate-800 border border-slate-700/50">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Dropdown Navigation -->
        <div id="mobileNavMenu" class="hidden lg:hidden py-3 border-t border-slate-800/80 space-y-1">
            <div class="px-3 py-2 text-xs font-semibold text-slate-400 flex items-center justify-between">
                <span>🏢 <?= htmlspecialchars($partner['branch_name'] ?? 'Branch') ?></span>
                <span class="text-emerald-400 font-bold">Store #<?= (int)($partner['pathao_store_id'] ?? 0) ?></span>
            </div>
            <?php foreach ($navLinks as $item): 
                $isActive = ($currentScript === $item['href']);
            ?>
            <a href="<?= $item['href'] ?>" 
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium <?= $isActive ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' ?>">
                <i class="fa-solid <?= $item['icon'] ?> w-5 text-center"></i>
                <span><?= $item['label'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</header>
<script>
    document.getElementById('mobileNavToggle')?.addEventListener('click', function() {
        document.getElementById('mobileNavMenu')?.classList.toggle('hidden');
    });
</script>
