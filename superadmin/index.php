<?php
declare(strict_types=1);

/**
 * Superadmin Master Dashboard Overview
 * Platform Analytics & Store Activity Command Center
 * 
 * @version 1.0.0
 * Line limit: < 230 lines
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/tenant_service.php';
require_once __DIR__ . '/../includes/services/platform_billing_service.php';
require_once __DIR__ . '/../includes/services/platform_sms_service.php';
require_once __DIR__ . '/../includes/services/platform_courier_arbitrage_service.php';
require_once __DIR__ . '/../includes/services/b2b_wholesale_service.php';
require_once __DIR__ . '/../includes/services/central_fraud_service.php';

superadmin_require();
$pdo = baby_katha_db();
$kpis = TenantService::getSuperadminKpis($pdo);
$recentStores = TenantService::getTenants($pdo);

// Monopoly 5-Pillar Stats
$billingStats = PlatformBillingService::getOverview($pdo);
$smsStats = PlatformSmsService::getStats($pdo);
$courierStats = PlatformCourierArbitrageService::getStats($pdo);
$wholesaleStats = B2BWholesaleService::getStats($pdo);
$fraudStats = CentralFraudService::getStats($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Top Welcome Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>👑 প্ল্যাটফর্ম মাস্টার কমান্ড সেন্টার</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">সকল মার্চেন্ট স্টোর, কাস্টম ডোমেইন ও ক্রস-প্ল্যাটফর্ম রেভিনিউ পর্যবেক্ষণ</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="tenants.php" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-xs transition shadow-md">
                <i class="fa-solid fa-plus mr-1"></i> নতুন স্টোর খুলুন
            </a>
            <button onclick="location.reload()" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs transition">
                <i class="fa-solid fa-rotate"></i>
            </button>
        </div>
    </div>

    <?php include __DIR__ . '/includes/dashboard_kpi_cards.php'; ?>

    <?php include __DIR__ . '/includes/dashboard_monopoly_pillars.php'; ?>

    <!-- Active Stores Table -->
    <div class="bg-slate-900 rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
        <div class="p-4 border-b border-slate-800 flex justify-between items-center">
            <div>
                <h3 class="text-sm font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-store text-amber-400"></i> সক্রিয় মার্চেন্ট স্টোরসমূহ
                </h3>
                <p class="text-[11px] text-slate-400 mt-0.5">প্রতিটি স্টোরের নিজস্ব ডোমেইন, ক্যাটালগ ও অর্ডার ট্র্যাকার</p>
            </div>
            <a href="tenants.php" class="text-xs font-bold text-amber-400 hover:text-amber-300 transition">
                সবগুলো দেখুন (<?= count($recentStores) ?>) <i class="fa-solid fa-arrow-right ml-1"></i>
            </a>
        </div>

        <!-- Mobile Store Cards (< md) -->
        <div class="md:hidden divide-y divide-slate-800">
            <?php if (!empty($recentStores)): ?>
                <?php foreach ($recentStores as $s): ?>
                <div class="p-3.5 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-white text-xs truncate">
                                <span class="text-slate-400 font-mono mr-1">#<?= $s['id'] ?></span><?= htmlspecialchars($s['name']) ?>
                                <?php if ((int)$s['id'] === 1): ?><span class="ml-1 px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-300 text-[9px] font-black">MASTER</span><?php endif; ?>
                            </div>
                            <div class="text-[11px] font-mono text-slate-400 truncate"><?= htmlspecialchars($s['subdomain']) ?>.khajurabazar.store</div>
                        </div>
                        <a href="switch_tenant.php?id=<?= $s['id'] ?>&csrf_token=<?= superadmin_csrf_token() ?>" class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-[11px] whitespace-nowrap">
                            <i class="fa-solid fa-arrow-right-to-bracket"></i> প্রবেশ
                        </a>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-300">
                        <span>অর্ডার: <strong class="text-white"><?= number_format((int)($s['total_orders'] ?? 0)) ?></strong></span>
                        <span class="font-bold text-emerald-400 whitespace-nowrap">৳ <?= number_format((float)($s['total_revenue'] ?? 0)) ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="p-6 text-center text-xs text-slate-500">কোনো স্টোর পাওয়া যায়নি।</div>
            <?php endif; ?>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-950/70 text-slate-400 font-bold uppercase text-[10px] tracking-wider border-b border-slate-800">
                    <tr>
                        <th class="py-2.5 px-2.5">আইডি</th>
                        <th class="py-2.5 px-2.5">স্টোরের নাম</th>
                        <th class="py-2.5 px-2.5">সাবডোমেইন</th>
                        <th class="py-2.5 px-2.5">কাস্টম ডোমেইন</th>
                        <th class="py-2.5 px-2 text-center">প্ল্যান</th>
                        <th class="py-2.5 px-2 text-center">মোট অর্ডার</th>
                        <th class="py-2.5 px-2 text-right">মোট বিক্রি</th>
                        <th class="py-2.5 px-2 text-center">স্ট্যাটাস</th>
                        <th class="py-2.5 px-2.5 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    <?php if (!empty($recentStores)): ?>
                        <?php foreach ($recentStores as $s): ?>
                        <tr class="hover:bg-slate-800/50 transition">
                            <td class="py-2.5 px-2.5 font-mono text-slate-500 font-bold whitespace-nowrap">#<?= $s['id'] ?></td>
                            <td class="py-2.5 px-2.5 font-bold text-white max-w-[150px] truncate">
                                <?= htmlspecialchars($s['name']) ?>
                                <?php if ((int)$s['id'] === 1): ?>
                                    <span class="ml-1 px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-400 text-[9px] font-black border border-amber-500/30">MASTER</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-2.5 font-mono text-slate-300 max-w-[170px] truncate">
                                <a href="https://<?= htmlspecialchars($s['subdomain']) ?>.khajurabazar.store" target="_blank" class="hover:text-amber-400">
                                    <?= htmlspecialchars($s['subdomain']) ?>.khajurabazar.store
                                </a>
                            </td>
                            <td class="py-2.5 px-2.5 font-mono max-w-[140px] truncate">
                                <?php if (!empty($s['custom_domain'])): ?>
                                    <a href="https://<?= htmlspecialchars($s['custom_domain']) ?>" target="_blank" class="text-blue-400 hover:underline inline-flex items-center gap-1">
                                        <i class="fa-solid fa-globe text-[10px]"></i> <?= htmlspecialchars($s['custom_domain']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-slate-600">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-2 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700 uppercase">
                                    <?= htmlspecialchars($s['plan']) ?>
                                </span>
                            </td>
                            <td class="py-2.5 px-2 text-center font-bold text-slate-200 whitespace-nowrap"><?= number_format((int)($s['total_orders'] ?? 0)) ?></td>
                            <td class="py-2.5 px-2 text-right font-bold text-emerald-400 whitespace-nowrap">৳ <?= number_format((float)($s['total_revenue'] ?? 0)) ?></td>
                            <td class="py-2.5 px-2 text-center whitespace-nowrap">
                                <?php if ($s['status'] === 'active'): ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">ACTIVE</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/20 text-rose-400 border border-rose-500/30"><?= strtoupper($s['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-2.5 text-right whitespace-nowrap">
                                <a href="switch_tenant.php?id=<?= $s['id'] ?>&csrf_token=<?= superadmin_csrf_token() ?>" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-[11px] transition shadow-xs whitespace-nowrap" title="সরাসরি এই স্টোরের অ্যাডমিন প্যানেলে প্রবেশ করুন">
                                    <i class="fa-solid fa-arrow-right-to-bracket"></i> প্রবেশ
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="py-8 text-center text-slate-500">কোনো স্টোর পাওয়া যায়নি।</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
