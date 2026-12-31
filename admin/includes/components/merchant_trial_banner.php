<?php
declare(strict_types=1);

/**
 * Merchant SaaS Plan & Domain Status Banner (Sub-tenants > 1)
 * Strictly < 70 lines (FAANG Modular Rule 3 Compliant).
 */

if (!isset($pdo, $activeTenantId) || (int)$activeTenantId <= 1) {
    return;
}

require_once LANDER_ROOT_PATH . '/includes/services/tenant_service.php';
$mTenant = TenantService::getTenantById($pdo, (int)$activeTenantId);
if (!$mTenant) {
    return;
}

$planLabel = match ((string)($mTenant['plan'] ?? 'pro')) {
    'enterprise' => 'Enterprise Plan',
    'starter'    => 'Starter Plan (14-Day Trial)',
    default      => 'Growth Pro Plan',
};
$masterRoot = function_exists('baby_katha_master_domain') ? baby_katha_master_domain($pdo) : 'bebshabd.com';
$shopDomain = !empty($mTenant['custom_domain'])
    ? (string)$mTenant['custom_domain']
    : ((string)($mTenant['subdomain'] ?? 'shop') . '.' . $masterRoot);
?>
<div class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-sm border border-slate-700/80">
    <div class="space-y-1">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-500 text-slate-950">
                <i class="fa-solid fa-crown mr-1"></i> <?= htmlspecialchars($planLabel) ?>
            </span>
            <span class="text-xs font-mono text-emerald-400 font-bold">
                <i class="fa-solid fa-globe mr-1"></i><?= htmlspecialchars($shopDomain) ?>
            </span>
        </div>
        <p class="text-xs text-slate-300">নিজস্ব <code class="px-1 py-0.5 rounded bg-slate-800/80 font-mono text-[11px] text-amber-300">.com</code> ডোমেইন কানেক্ট করতে বা স্টোর সেটিংস আপডেট করতে সেটিংস হাব ব্যবহার করুন।</p>
    </div>
    <div class="flex items-center gap-2 shrink-0">
        <a href="https://<?= htmlspecialchars($shopDomain) ?>" target="_blank" class="px-3 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition">
            <i class="fa-solid fa-arrow-up-right-from-square mr-1"></i> শপ দেখুন
        </a>
        <a href="settings.php" class="px-3 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-black transition">
            <i class="fa-solid fa-plug mr-1"></i> ডোমেইন কানেক্ট
        </a>
    </div>
</div>