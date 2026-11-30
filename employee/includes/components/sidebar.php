<?php
declare(strict_types=1);

/**
 * Employee Panel Left Sidebar Component
 * FAANG-grade categorized navigation, VIP Courier attempts submenu, avatar widget & mobile drawer.
 * Strictly < 200 lines (FAANG Modular Rule).
 */

require_once __DIR__ . '/../helpers/sidebar_nav_config.php';

$emp = baby_katha_current_employee() ?? [];
$empName = trim((string)($emp['name'] ?? 'Employee'));
$empEmail = trim((string)($emp['email'] ?? ''));
$empRole = !empty($emp['designation']) ? (string)$emp['designation'] : (!empty($emp['role_name']) ? (string)$emp['role_name'] : 'অর্ডার ম্যানেজার');
$isBranchManager = (!empty($emp['is_partner']) && (int)$emp['is_partner'] === 1) || (($emp['role_key'] ?? '') === 'partner_admin');
$isOwnerRole = (($emp['role_key'] ?? '') === 'owner' || (int)($emp['role_id'] ?? 0) === 99 || str_contains(strtolower($empName), 'owner'));
$activeTenant = function_exists('baby_katha_current_tenant') ? baby_katha_current_tenant() : null;
$projectName = !empty($activeTenant['name']) ? (string)$activeTenant['name'] : (defined('PROJECT_NAME') ? PROJECT_NAME : 'KhajuraBazar');

$empAvatarUrl = '';
$rawAvatar = trim((string)($emp['avatar'] ?? ''));
if ($rawAvatar !== '') {
    $empAvatarUrl = preg_match('#^(https?:)?//#i', $rawAvatar)
        ? $rawAvatar
        : rtrim(BASE_URL, '/') . '/' . ltrim($rawAvatar, '/');
}
$empInitials = mb_substr($empName, 0, 2, 'UTF-8');

$currentScript = basename($_SERVER['PHP_SELF'] ?? '');
$currentQuery = $_SERVER['QUERY_STRING'] ?? '';
$currentTab = (string)($_GET['tab'] ?? '');

$csSummary = null;
try {
    $csPdo = baby_katha_db();
    require_once __DIR__ . '/../services/employee_courier_service.php';
    $csObj = new EmployeeCourierService($csPdo, (int)($emp['id'] ?? 0));
    $csSummary = $csObj->getSummary();
    require_once __DIR__ . '/../services/employee_lead_recovery_service.php';
    $recObj = new EmployeeLeadRecoveryService($csPdo, (int)($emp['id'] ?? 0));
    $csSummary['recovery_count'] = $recObj->getPendingCount();
} catch (Throwable $e) {}

$navSections = employee_get_sidebar_nav_sections($currentScript, $currentQuery, $currentTab, $csSummary);
?>

<!-- Mobile Offcanvas Backdrop -->
<div id="empSidebarBackdrop" onclick="toggleEmpSidebar(false)" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[65] hidden lg:hidden transition-opacity"></div>

<!-- Sidebar Container -->
<aside id="empSidebar" class="fixed top-0 bottom-0 left-0 w-64 bg-white dark:bg-slate-900 border-r border-gray-200/90 dark:border-slate-800 z-[70] transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col shadow-xl lg:shadow-none pointer-events-none lg:pointer-events-auto invisible lg:visible">
    <!-- Sidebar Header / Brand Logo & Drawer Switcher -->
    <div class="h-16 px-4 border-b border-gray-100 dark:border-slate-800 flex items-center justify-between shrink-0 bg-gradient-to-r from-orange-600 to-amber-600 text-white">
        <a href="dashboard.php" class="flex items-center gap-2 min-w-0">
            <img src="/assets/img/kb_brand_mark.svg" alt="KB Desk" class="w-8 h-8 rounded-xl object-contain shadow-2xs shrink-0" />
            <div class="min-w-0 truncate">
                <h1 class="font-extrabold text-xs tracking-wide leading-tight truncate"><?= htmlspecialchars($projectName) ?></h1>
                <p class="text-[9px] text-orange-100 uppercase tracking-wider font-semibold">Employee Portal</p>
            </div>
        </a>
        <div class="flex items-center gap-1.5 shrink-0">
            <?php require __DIR__ . '/../../../includes/components/lang_switcher.php'; ?>
            <button type="button" onclick="toggleEmpSidebar(false)" class="lg:hidden text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition" aria-label="বন্ধ করুন">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>
    </div>

    <!-- Employee Mini Profile Card -->
    <div class="p-3.5 border-b border-gray-100 dark:border-slate-800 bg-orange-50/40 dark:bg-slate-800/60">
        <div class="flex items-center gap-3">
            <a href="profile.php" class="relative group shrink-0">
                <?php if ($empAvatarUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($empAvatarUrl) ?>" alt="<?= htmlspecialchars($empName) ?>" class="w-10 h-10 rounded-full object-cover border-2 border-orange-500 shadow-xs group-hover:scale-105 transition">
                <?php else: ?>
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-orange-500 to-amber-600 text-white font-black text-xs flex items-center justify-center shadow-xs border-2 border-orange-300">
                        <?= htmlspecialchars($empInitials) ?>
                    </div>
                <?php endif; ?>
                <span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></span>
            </a>
            <div class="overflow-hidden flex-1">
                <a href="profile.php" class="font-bold text-gray-900 dark:text-white text-xs truncate block hover:text-orange-600 dark:hover:text-orange-400 transition" title="<?= htmlspecialchars($empName) ?>">
                    <?= htmlspecialchars($empName) ?>
                </a>
                <?php if ($isBranchManager): ?>
                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/80 text-emerald-900 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800 shadow-2xs">
                        <i class="fas fa-building text-[9px] text-emerald-600 dark:text-emerald-400"></i> <?= htmlspecialchars($empRole) ?>
                    </span>
                <?php elseif ($isOwnerRole): ?>
                    <span class="inline-flex items-center gap-1 mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-black bg-purple-100 dark:bg-purple-950/80 text-purple-900 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60 shadow-2xs">
                        <i class="fas fa-crown text-[9px] text-amber-500"></i> <?= htmlspecialchars($empRole) ?>
                    </span>
                <?php else: ?>
                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60">
                        <?= htmlspecialchars($empRole) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <!-- 1-Tap Mobile App Install Button -->
        <button type="button" onclick="if(window.triggerKbAppInstall){window.triggerKbAppInstall();}else{alert('আপনার ফোনের ব্রাউজার অপশন থেকে Add to Home Screen চাপুন');}" data-pwa-install-btn class="mt-2.5 w-full py-2 px-3 rounded-xl bg-gradient-to-r from-rose-500 to-rose-600 hover:from-rose-600 hover:to-rose-700 active:scale-95 text-white font-black text-xs flex items-center justify-center gap-2 shadow-sm transition">
            <i class="fas fa-mobile-screen-button text-sm animate-bounce"></i>
            <span data-i18n="app_install">ফোনে অ্যাপ ইনস্টল করুন</span>
        </button>
    </div>

    <!-- Navigation Menu Items -->
    <div class="flex-1 overflow-y-auto p-3 space-y-4 text-xs bg-white dark:bg-slate-900">
        <?php foreach ($navSections as $secKey => $sec): 
            $secTitle = $sec['title'];
            $items = $sec['items'];
        ?>
            <div>
                <p class="px-2.5 pb-1.5 text-[10px] font-black uppercase tracking-wider text-gray-400 dark:text-slate-500" data-i18n="<?= htmlspecialchars($secKey) ?>">
                    <?= htmlspecialchars($secTitle) ?>
                </p>
                <div class="space-y-1">
                    <?php foreach ($items as $item): 
                        $isActive = !empty($item['active']);
                        $linkClasses = $isActive
                            ? 'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold bg-orange-600 text-white shadow-xs transition'
                            : 'flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-gray-700 dark:text-slate-300 hover:bg-orange-50/70 dark:hover:bg-slate-800 hover:text-orange-700 dark:hover:text-orange-400 transition';
                        $iconClass = $isActive ? 'text-white' : ($item['color'] ?? 'text-gray-500 dark:text-slate-400');
                    ?>
                        <div>
                            <a href="<?= htmlspecialchars($item['href']) ?>" class="<?= $linkClasses ?>">
                                <i class="<?= htmlspecialchars($item['icon']) ?> w-4 text-center <?= $iconClass ?> text-sm"></i>
                                <span class="flex-1 truncate" <?= !empty($item['i18n']) ? 'data-i18n="' . htmlspecialchars($item['i18n']) . '"' : '' ?>><?= htmlspecialchars($item['label']) ?></span>
                                <?php if (!empty($item['submenu'])): ?>
                                    <i class="fas fa-chevron-down text-[9px] opacity-70"></i>
                                <?php elseif ($isActive): ?>
                                    <i class="fas fa-chevron-right text-[10px] opacity-70"></i>
                                <?php endif; ?>
                            </a>
                            <?php if (!empty($item['submenu'])): ?>
                                <div class="ml-4 pl-2.5 border-l-2 border-orange-200 dark:border-orange-900/60 space-y-1 mt-1.5 mb-1">
                                    <?php foreach ($item['submenu'] as $sub): 
                                        $isSubActive = !empty($sub['active']);
                                        $subClasses = $isSubActive
                                            ? 'flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] font-extrabold bg-orange-100 dark:bg-orange-950/80 text-orange-900 dark:text-orange-200 border border-orange-200 dark:border-orange-800 shadow-2xs'
                                            : 'flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-gray-600 dark:text-slate-400 hover:bg-orange-50 dark:hover:bg-slate-800 hover:text-orange-800 dark:hover:text-orange-300 transition';
                                    ?>
                                        <a href="<?= htmlspecialchars($sub['href']) ?>" class="<?= $subClasses ?>">
                                            <span class="flex items-center gap-1.5 truncate">
                                                <i class="<?= htmlspecialchars($sub['icon']) ?> text-[10px] <?= htmlspecialchars($sub['color'] ?? '') ?>"></i>
                                                <span <?= !empty($sub['i18n']) ? 'data-i18n="' . htmlspecialchars($sub['i18n']) . '"' : '' ?>><?= htmlspecialchars($sub['label']) ?></span>
                                            </span>
                                            <?php if (isset($sub['badge']) && $sub['badge'] >= 0): ?>
                                                <span class="<?= htmlspecialchars($sub['badge_class']) ?>">
                                                    <?= number_format((int)$sub['badge']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Sidebar Footer / Logout & Theme Switcher -->
    <div class="p-3 border-t border-gray-100 dark:border-slate-800 bg-gray-50/80 dark:bg-slate-900 flex items-center gap-2">
        <a href="logout.php" onclick="return confirm('আপনি কি নিশ্চিত যে লগআউট করতে চান?')" class="flex-1 flex items-center justify-center gap-2 py-2 px-3 rounded-xl text-xs font-bold text-rose-700 dark:text-rose-400 hover:bg-rose-100/70 dark:hover:bg-rose-950/50 border border-rose-200 dark:border-rose-900/60 transition">
            <i class="fas fa-power-off text-xs"></i>
            <span data-i18n="logout">লগআউট</span>
        </a>
        <button type="button" onclick="toggleEmployeeTheme()" class="w-9 h-9 flex items-center justify-center rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-700 dark:text-amber-300 shadow-2xs transition shrink-0 cursor-pointer" title="থিম পরিবর্তন (লাইট/নাইট)">
            <i class="fas fa-moon dark:hidden text-indigo-600 text-xs"></i>
            <i class="fas fa-sun hidden dark:inline text-amber-400 text-xs"></i>
        </button>
    </div>
</aside>

<!-- JavaScript to Toggle Mobile Sidebar -->
<script>
function toggleEmpSidebar(forceState) {
    const sb = document.getElementById('empSidebar');
    const bd = document.getElementById('empSidebarBackdrop');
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
