<?php
declare(strict_types=1);

/**
 * Enterprise Multi-Tenant Sidebar Context & Branding Card
 * Visually distinguishes Master Admin, Franchise Partner & Employee Workspaces.
 * Strictly < 120 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../helpers/workspace_context_helper.php';

$wsAdmin = $adminUser ?? (function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : []);
$wsPdo = $pdo ?? (function_exists('baby_katha_db') ? baby_katha_db() : null);
$ws = baby_katha_get_workspace_context($wsAdmin, $wsPdo);
?>

<!-- Workspace Identity Card (Top of Sidebar) -->
<div class="px-3.5 py-3 border-b border-slate-200/90 <?= $ws['tier'] === 'partner' ? 'bg-gradient-to-br from-indigo-50/90 via-purple-50/30 to-white' : ($ws['tier'] === 'employee' ? 'bg-gradient-to-br from-sky-50/90 via-blue-50/30 to-white' : ($ws['tier'] === 'store_owner' ? 'bg-gradient-to-br from-orange-50/70 via-amber-50/20 to-white' : 'bg-gradient-to-br from-amber-50/70 via-orange-50/30 to-white')) ?> shrink-0 select-none shadow-3xs">
    <div class="flex items-center justify-between gap-1.5 mb-2 pr-8">
        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider <?= $ws['tier'] === 'partner' ? 'bg-indigo-600 text-white shadow-2xs' : ($ws['tier'] === 'employee' ? 'bg-sky-600 text-white shadow-2xs' : ($ws['tier'] === 'store_owner' ? 'bg-orange-600 text-white font-black shadow-2xs' : 'bg-amber-500 text-slate-950 font-black shadow-2xs')) ?>">
            <i class="fa-solid <?= $ws['tier_icon'] ?> text-[10px]"></i>
            <span><?= htmlspecialchars($ws['tier_badge']) ?></span>
        </span>
        
        <?php if ($ws['tier'] === 'partner' && $ws['pathao_store_id'] > 0): ?>
            <span class="inline-flex items-center gap-1 text-[10px] font-mono font-black text-indigo-700 bg-indigo-100/80 px-1.5 py-0.5 rounded-md border border-indigo-200/60" title="Pathao Store ID">
                <i class="fa-solid fa-truck-fast text-[9px]"></i> #<?= (int)$ws['pathao_store_id'] ?>
            </span>
        <?php elseif ($ws['tier'] === 'store_owner'): ?>
            <span class="text-[10px] font-black text-orange-700 bg-orange-100/80 px-1.5 py-0.5 rounded-md border border-orange-200/60">STORE OWNER</span>
        <?php elseif ($ws['tier'] === 'owner'): ?>
            <span class="text-[10px] font-black text-amber-700 bg-amber-100/80 px-1.5 py-0.5 rounded-md border border-amber-200/60">PLATFORM HQ</span>
        <?php endif; ?>
    </div>

    <div class="flex items-center gap-2.5">
        <div class="w-10 h-10 rounded-xl <?= $ws['tier'] === 'partner' ? 'bg-gradient-to-tr from-indigo-600 via-indigo-700 to-violet-600 text-white shadow-indigo-200' : ($ws['tier'] === 'employee' ? 'bg-gradient-to-tr from-sky-600 via-blue-600 to-indigo-600 text-white shadow-sky-200' : ($ws['tier'] === 'store_owner' ? 'bg-gradient-to-tr from-orange-500 via-amber-500 to-orange-600 text-white shadow-orange-200' : 'bg-gradient-to-tr from-amber-500 via-orange-500 to-amber-600 text-white shadow-amber-200')) ?> flex items-center justify-center font-black text-base shadow-md shrink-0">
            <i class="fa-solid <?= $ws['tier'] === 'partner' ? 'fa-store' : ($ws['tier'] === 'employee' ? 'fa-user-gear' : ($ws['tier'] === 'store_owner' ? 'fa-shop' : 'fa-building-shield')) ?>"></i>
        </div>

        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <h3 class="text-xs font-black text-slate-900 truncate leading-tight tracking-tight" title="<?= htmlspecialchars($ws['primary_name']) ?>">
                    <?= htmlspecialchars($ws['primary_name']) ?>
                </h3>
            </div>
            
            <p class="text-[11px] font-extrabold truncate mt-0.5 <?= $ws['tier'] === 'partner' ? 'text-indigo-800' : ($ws['tier'] === 'employee' ? 'text-sky-800' : 'text-slate-600') ?>" title="<?= htmlspecialchars($ws['sub_title']) ?>">
                <?php if ($ws['tier'] === 'partner'): ?>
                    <i class="fa-solid fa-user-tie text-[10px] text-indigo-500 mr-0.5"></i>
                <?php elseif ($ws['tier'] === 'employee'): ?>
                    <i class="fa-solid fa-id-badge text-[10px] text-sky-500 mr-0.5"></i>
                <?php else: ?>
                    <i class="fa-solid fa-network-wired text-[10px] text-amber-600 mr-0.5"></i>
                <?php endif; ?>
                <span><?= htmlspecialchars($ws['sub_title']) ?></span>
            </p>
        </div>
    </div>
</div>
