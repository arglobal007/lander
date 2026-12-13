<?php
declare(strict_types=1);

/**
 * Partner Product Wholesale & Margin Transparency Component
 * Displays assigned products, wholesale cost, retail price, and partner share.
 * Strictly < 120 lines (FAANG Modular Rule 3).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../../includes/services/manual_order_service.php';
$assignedProducts = ManualOrderService::getProducts($pdo, (int)($employee['tenant_id'] ?? 1), $employeeId);
$pSharePct = (float)($pnl['share_pct'] ?? $employee['profit_share_pct'] ?? 50.0);
?>
<div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 mb-6 shadow-xs">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-gray-100 dark:border-slate-800">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-boxes-packing text-amber-600"></i> অনুমোদিত প্রোডাক্ট ও প্রফিট মার্জিন ক্যাটালগ
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                সেন্ট্রাল ব্র্যান্ড থেকে আপনার ব্রাঞ্চের জন্য নির্ধারিত প্রোডাক্ট, পাইকারি খরচ ও প্রফিট মার্জিন।
            </p>
        </div>
        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-xl text-xs font-black bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800">
            <i class="fa-solid fa-handshake"></i> আপনার চুক্তি: <?= $pSharePct ?>% পার্টনারশিপ
        </span>
    </div>

    <?php if (empty($assignedProducts)): ?>
        <p class="text-xs text-gray-400 text-center py-6">কোনো প্রোডাক্ট পাওয়া যায়নি।</p>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($assignedProducts as $prod): ?>
                <?php
                $pId = (int)$prod['id'];
                $pStmt = $pdo->prepare("SELECT buying_price, stock_quantity FROM products WHERE id = ? LIMIT 1");
                $pStmt->execute([$pId]);
                $pMeta = $pStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $retailPrice = (float)($prod['price'] ?? 0);
                $buyPrice = (float)($pMeta['buying_price'] ?? 0);
                $grossMargin = max(0, $retailPrice - $buyPrice);
                $estPartnerProfit = $grossMargin * ($pSharePct / 100.0);
                ?>
                <div class="rounded-2xl border border-stone-200 dark:border-slate-800 bg-stone-50/50 dark:bg-slate-850 p-4 space-y-2.5 shadow-2xs hover:border-amber-400 transition">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="font-bold text-slate-900 dark:text-white text-xs truncate" title="<?= htmlspecialchars($prod['name']) ?>">
                                <?= htmlspecialchars($prod['name']) ?>
                            </h4>
                            <span class="text-[10px] text-slate-400 font-mono">আইডি: #<?= $pId ?></span>
                        </div>
                        <span class="shrink-0 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200/60">
                            সক্রিয়
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-stone-200/60 dark:border-slate-750 text-[11px]">
                        <div>
                            <span class="text-slate-400 block text-[10px]">খুচরা মূল্য (বিক্রি):</span>
                            <span class="font-extrabold font-mono text-slate-900 dark:text-white">৳<?= number_format($retailPrice) ?></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px]">পাইকারি / বাইং খরচ:</span>
                            <span class="font-bold font-mono text-stone-600 dark:text-slate-400">৳<?= number_format($buyPrice) ?></span>
                        </div>
                    </div>

                    <div class="p-2 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-between text-xs">
                        <span class="font-bold text-amber-900 dark:text-amber-300 text-[11px]">আপনার আনুমানিক শেয়ার:</span>
                        <span class="font-black font-mono text-amber-700 dark:text-amber-400">≈ ৳<?= number_format($estPartnerProfit) ?> /পিস</span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
