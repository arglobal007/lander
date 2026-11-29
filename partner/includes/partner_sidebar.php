<?php
declare(strict_types=1);

/**
 * Enterprise Partner Console - Left Sidebar Component
 * FAANG-grade categorized navigation, workspace context & mobile offcanvas drawer.
 * Strictly < 200 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/helpers/partner_nav_config.php';

$partner = $partner ?? (function_exists('partner_require_auth') ? partner_require_auth() : []);
$partnerName = trim((string)($partner['name'] ?? 'Branch Partner'));
$branchName = trim((string)($partner['branch_name'] ?? 'Main Branch'));
$storeId = (int)($partner['pathao_store_id'] ?? 0);
$profitPct = number_format((float)($partner['profit_share_pct'] ?? 50), 0);

$activeTenant = function_exists('baby_katha_current_tenant') ? baby_katha_current_tenant() : null;
$projectName = !empty($activeTenant['name']) ? (string)$activeTenant['name'] : (defined('PROJECT_NAME') ? PROJECT_NAME : 'KhajuraBazar');
$partnerInitials = function_exists('mb_substr') ? mb_substr($partnerName, 0, 2, 'UTF-8') : substr($partnerName, 0, 2);

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$pdo = function_exists('baby_katha_db') ? baby_katha_db() : null;
$sidebarSections = partner_get_sidebar_sections($currentScript, $partner, $pdo);
$appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : '3.934.0';
?>

<!-- Mobile Offcanvas Backdrop -->
<div id="partnerSidebarBackdrop" onclick="togglePartnerSidebar(false)" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[65] hidden lg:hidden transition-opacity"></div>

<!-- Left Vertical Sidebar (w-64, Aligned with Admin & Employee Panels) -->
<aside id="partnerSidebar" class="fixed top-0 bottom-0 left-0 w-64 bg-white border-r border-slate-200/90 z-[70] transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col shadow-xl lg:shadow-none pointer-events-none lg:pointer-events-auto invisible lg:visible select-none">
    
    <!-- Sidebar Header / Brand Logo & Drawer Dismiss -->
    <div class="h-16 px-4 border-b border-orange-600/30 flex items-center justify-between shrink-0 bg-gradient-to-r from-orange-600 via-amber-600 to-orange-500 text-white shadow-xs">
        <a href="dashboard.php" class="flex items-center gap-2.5 min-w-0 group">
            <img src="/assets/img/kb_brand_mark.svg" alt="KB Logo" class="w-8 h-8 rounded-xl object-contain shadow-2xs shrink-0 group-hover:scale-105 transition-transform" onerror="this.outerHTML='<div class=\'w-8 h-8 rounded-xl bg-white/20 flex items-center justify-center font-black text-white text-sm\'><i class=\'fa-solid fa-handshake\'></i></div>'">
            <div class="min-w-0 truncate">
                <h1 class="font-extrabold text-xs tracking-wide leading-tight truncate"><?= htmlspecialchars($projectName) ?></h1>
                <p class="text-[9px] text-orange-100 uppercase tracking-wider font-semibold">Partner Console</p>
            </div>
        </a>
        <button type="button" onclick="togglePartnerSidebar(false)" class="lg:hidden text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition" aria-label="বন্ধ করুন">
            <i class="fa-solid fa-xmark text-base"></i>
        </button>
    </div>

    <!-- Partner Workspace Context Card (Admin Theme Aligned) -->
    <div class="p-3.5 border-b border-slate-200/90 bg-gradient-to-br from-amber-50/80 via-orange-50/40 to-white">
        <div class="flex items-center justify-between gap-1 mb-2">
            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-2xs">
                <i class="fa-solid fa-briefcase text-[10px]"></i>
                <span>ব্রাঞ্চ পার্টনার</span>
            </span>
            <span class="inline-flex items-center gap-1 text-[10px] font-mono font-black text-amber-900 bg-amber-100/90 px-1.5 py-0.5 rounded-md border border-amber-300 shadow-3xs" title="লাভের অংশীদারিত্ব">
                ⭐ <?= $profitPct ?>% শেয়ার
            </span>
        </div>
        <div class="flex items-center gap-2.5">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 via-orange-500 to-amber-600 text-white flex items-center justify-center font-black text-sm shadow-sm border border-amber-300/40 shrink-0">
                <?= htmlspecialchars($partnerInitials) ?>
            </div>
            <div class="min-w-0 flex-1">
                <h3 class="text-xs font-black text-slate-900 truncate leading-tight tracking-tight" title="<?= htmlspecialchars($partnerName) ?>">
                    <?= htmlspecialchars($partnerName) ?>
                </h3>
                <p class="text-[11px] font-bold text-amber-800 truncate mt-0.5" title="<?= htmlspecialchars($branchName) ?>">
                    <i class="fa-solid fa-building-columns text-[10px] text-amber-600 mr-0.5"></i>
                    <?= htmlspecialchars($branchName) ?>
                </p>
                <?php if ($storeId > 0): ?>
                    <p class="text-[10px] font-mono font-bold text-slate-500 truncate mt-0.5">
                        <i class="fa-solid fa-store text-[9px] text-slate-400 mr-0.5"></i>
                        Store #<?= $storeId ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Scrollable Categorized Navigation Sections -->
    <div class="flex-1 overflow-y-auto p-3 space-y-4 text-xs bg-white custom-scrollbar">
        <?php foreach ($sidebarSections as $secKey => $sec): ?>
            <div>
                <p class="px-2.5 pb-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400">
                    <?= htmlspecialchars($sec['title']) ?>
                </p>
                <div class="space-y-1">
                    <?php foreach ($sec['items'] as $item): 
                        $isActive = !empty($item['active']);
                        $linkClasses = $isActive
                            ? 'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-black bg-gradient-to-r from-amber-500 to-orange-600 text-white shadow-xs transition'
                            : 'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:bg-orange-50/80 hover:text-orange-700 transition';
                        $iconClass = $isActive ? 'text-white' : ($item['color'] ?? 'text-slate-500');
                    ?>
                        <a href="<?= htmlspecialchars($item['href']) ?>" 
                           <?= !empty($item['target']) ? 'target="' . htmlspecialchars($item['target']) . '"' : '' ?>
                           class="<?= $linkClasses ?>">
                            <i class="<?= htmlspecialchars($item['icon']) ?> w-4 text-center <?= $iconClass ?> text-sm"></i>
                            <span class="flex-1 truncate"><?= htmlspecialchars($item['label']) ?></span>
                            <?php if (!empty($item['badge'])): ?>
                                <span class="px-1.5 py-0.2 rounded-md text-[9px] font-bold <?= htmlspecialchars($item['badge_class'] ?? 'bg-amber-100 text-amber-800') ?>">
                                    <?= htmlspecialchars((string)$item['badge']) ?>
                                </span>
                            <?php elseif ($isActive): ?>
                                <i class="fa-solid fa-chevron-right text-[10px] opacity-75"></i>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Sidebar Footer / System Status & Logout -->
    <div class="p-3 border-t border-slate-100 bg-slate-50/80 flex items-center justify-between gap-2 shrink-0">
        <div class="flex items-center gap-1.5">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            <span class="text-[11px] font-bold text-slate-600">Online</span>
            <span class="text-[10px] font-mono font-bold text-slate-400 ml-1"><?= htmlspecialchars($appVer) ?></span>
        </div>
        <div class="flex items-center gap-1">
            <?php if (!empty($_SESSION['admin_impersonating']) || !empty($_SESSION['superadmin_impersonating'])): ?>
                <a href="switch_back.php" title="অ্যাডমিন প্যানেলে ফিরুন" class="p-1.5 rounded-lg text-amber-700 hover:bg-amber-100 text-xs font-bold transition">
                    <i class="fa-solid fa-crown text-xs"></i>
                </a>
            <?php endif; ?>
            <a href="logout.php" onclick="return confirm('লগআউট করতে চান?')" title="লগআউট" class="p-1.5 rounded-lg text-rose-600 hover:bg-rose-100 text-xs font-bold transition">
                <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
            </a>
        </div>
    </div>
</aside>

<!-- JavaScript to Toggle Mobile Sidebar -->
<script>
function togglePartnerSidebar(forceState) {
    const sb = document.getElementById('partnerSidebar');
    const bd = document.getElementById('partnerSidebarBackdrop');
    if (!sb || !bd) return;
    const isCurrentlyOpen = !sb.classList.contains('-translate-x-full');
    const newState = (typeof forceState === 'boolean') ? forceState : !isCurrentlyOpen;
    if (newState) {
        sb.classList.remove('-translate-x-full', 'pointer-events-none', 'invisible');
        sb.classList.add('pointer-events-auto', 'visible');
        bd.classList.remove('hidden');
    } else {
        sb.classList.add('-translate-x-full', 'pointer-events-none', 'invisible');
        sb.classList.remove('pointer-events-auto', 'visible');
        bd.classList.add('hidden');
    }
}
</script>
