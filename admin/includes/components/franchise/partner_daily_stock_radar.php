<?php
declare(strict_types=1);

/**
 * Enterprise Partner Daily Branch Stock & Push Radar Component
 * Real-time monitoring of daily inward pieces, courier push, and shortage alerts.
 * Strictly < 270 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../../../includes/services/branch_daily_stock_radar_service.php';

$radarBranchId = (int)($adminUser['branch_id'] ?? ($partner['branch_id'] ?? 0));
$radarStoreId  = (int)($adminUser['pathao_store_id'] ?? ($partner['pathao_store_id'] ?? 0));
$radarTenantId = (int)($adminUser['tenant_id'] ?? ($partner['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1)));

// Resolve branch from partner employee if not present in session
if ($radarBranchId <= 0 && (!empty($adminUser['employee_id']) || !empty($partner['id']))) {
    try {
        $empLookupId = (int)($adminUser['employee_id'] ?? ($partner['id'] ?? 0));
        $bStmt = $pdo->prepare("SELECT branch_id, pathao_store_id FROM employees WHERE id = ? LIMIT 1");
        $bStmt->execute([$empLookupId]);
        $empRow = $bStmt->fetch(PDO::FETCH_ASSOC);
        if (!empty($empRow['branch_id'])) $radarBranchId = (int)$empRow['branch_id'];
        if (!empty($empRow['pathao_store_id'])) $radarStoreId = (int)$empRow['pathao_store_id'];
    } catch (Throwable) {}
}

if ($radarBranchId <= 0) {
    return; // Non-branch user
}

$selectedRadarDate = trim((string)($_GET['radar_date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedRadarDate)) {
    $selectedRadarDate = date('Y-m-d');
}

$radar = BranchDailyStockRadarService::getDailyRadar($pdo, $radarBranchId, $radarStoreId, $selectedRadarDate, $radarTenantId);
?>

<div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-5">
    <!-- Header with Live Pulse Indicator & Date Selector -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200/60 mb-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                <span>লাইভ ব্রাঞ্চ স্টক পালস</span>
            </div>
            <h2 class="text-base sm:text-lg font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-indigo-600"></i>
                <span>দৈনিক স্টক ইনওয়ার্ড, পুশ ও শর্ট রাডার</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                আপনার নির্ধারিত ব্রাঞ্চ স্টোরের প্রতিদিনের মাল এন্ট্রি, কুরিয়ারে পুশ এবং মালের ঘাটতি হিসাব
            </p>
        </div>

        <form method="GET" class="flex items-center gap-2 self-start sm:self-auto shrink-0">
            <?php foreach ($_GET as $gKey => $gVal): ?>
                <?php if ($gKey !== 'radar_date'): ?>
                    <input type="hidden" name="<?= htmlspecialchars((string)$gKey) ?>" value="<?= htmlspecialchars((string)$gVal) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <label for="radarDateInput" class="text-xs font-bold text-slate-500">তারিখ:</label>
            <input type="date" id="radarDateInput" name="radar_date" value="<?= htmlspecialchars($selectedRadarDate) ?>" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs font-bold font-mono rounded-xl border border-slate-200 bg-slate-50 text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
            <?php if ($selectedRadarDate !== date('Y-m-d')): ?>
                <a href="?radar_date=<?= date('Y-m-d') ?>" class="px-2 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-bold transition">আজকে</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- 4 Radar KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <!-- 1. Daily Inward -->
        <div class="rounded-2xl p-4 bg-gradient-to-br from-emerald-50/80 to-teal-50/40 border border-emerald-200/80 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black text-emerald-800 uppercase tracking-wider">আজকের মাল এন্ট্রি</span>
                <span class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-arrow-down-to-bracket"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black font-mono text-emerald-950">
                    +<?= number_format($radar['inward_pieces']) ?> <span class="text-xs font-bold font-sans text-emerald-700">পিস</span>
                </div>
                <div class="text-[11px] text-emerald-700/80 mt-1 font-medium">ওয়্যারহাউজ থেকে প্রাপ্ত মাল</div>
            </div>
        </div>

        <!-- 2. Daily Courier Pushed -->
        <div class="rounded-2xl p-4 bg-gradient-to-br from-indigo-50/80 to-blue-50/40 border border-indigo-200/80 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black text-indigo-800 uppercase tracking-wider">আজকের মাল পুশ</span>
                <span class="w-8 h-8 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-truck-fast"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black font-mono text-indigo-950">
                    <?= number_format($radar['pushed_pieces']) ?> <span class="text-xs font-bold font-sans text-indigo-700">পিস</span>
                </div>
                <div class="text-[11px] text-indigo-700/80 mt-1 font-medium">
                    মোট <?= number_format($radar['pushed_orders']) ?> টি অর্ডারে ডিসপ্যাচ
                </div>
            </div>
        </div>

        <!-- 3. Daily Stock Shortage -->
        <div class="rounded-2xl p-4 bg-gradient-to-br <?= $radar['shortage_pieces'] > 0 ? 'from-rose-50 to-orange-50/60 border-rose-300' : 'from-slate-50 to-gray-50 border-slate-200' ?> border flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black <?= $radar['shortage_pieces'] > 0 ? 'text-rose-800' : 'text-slate-600' ?> uppercase tracking-wider">মালের শর্ট / ঘাটতি</span>
                <span class="w-8 h-8 rounded-xl <?= $radar['shortage_pieces'] > 0 ? 'bg-rose-100 text-rose-700 animate-bounce' : 'bg-slate-200 text-slate-600' ?> flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black font-mono <?= $radar['shortage_pieces'] > 0 ? 'text-rose-700' : 'text-slate-700' ?>">
                    -<?= number_format($radar['shortage_pieces']) ?> <span class="text-xs font-bold font-sans">পিস</span>
                </div>
                <div class="text-[11px] <?= $radar['shortage_pieces'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-500' ?> mt-1">
                    <?= $radar['shortage_count'] > 0 ? "{$radar['shortage_count']} টি পণ্যে দ্রুত মাল প্রয়োজন" : 'কোনো ঘাটতি নেই (পর্যাপ্ত)' ?>
                </div>
            </div>
        </div>

        <!-- 4. Available Sellable Stock -->
        <div class="rounded-2xl p-4 bg-gradient-to-br from-amber-50/80 to-yellow-50/40 border border-amber-200/80 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black text-amber-800 uppercase tracking-wider">বর্তমান মজুদ স্টক</span>
                <span class="w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-warehouse"></i>
                </span>
            </div>
            <div class="mt-3">
                <div class="text-2xl sm:text-3xl font-black font-mono text-amber-950">
                    <?= $radar['available_pieces'] > 0 ? number_format($radar['available_pieces']) : 'সেন্ট্রাল' ?> <span class="text-xs font-bold font-sans text-amber-700">পিস</span>
                </div>
                <div class="text-[11px] text-amber-700/80 mt-1 font-medium">বিক্রয়যোগ্য বরাদ্দ কোটা</div>
            </div>
        </div>
    </div>

    <!-- Collapsible Detail Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2">
        <!-- Panel 1: Dispatched Items Breakdown -->
        <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-slate-200/70">
                <h3 class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-truck-ramp-box text-indigo-600"></i>
                    <span>আজ কোন মাল কত পিস পুশ হলো</span>
                </h3>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800">
                    মোট <?= count($radar['pushed_items']) ?> টি পণ্য
                </span>
            </div>

            <?php if (empty($radar['pushed_items'])): ?>
                <div class="py-6 text-center text-slate-400 text-xs font-medium">
                    <i class="fa-solid fa-box-open text-slate-300 text-2xl block mb-1"></i>
                    এই তারিখে এখনও কোনো পার্সেল কুরিয়ারে পুশ করা হয়নি।
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-400 uppercase border-b border-slate-200/80">
                                <th class="pb-2">পণ্য ও SKU</th>
                                <th class="pb-2 text-center font-mono">অর্ডার সংখ্যা</th>
                                <th class="pb-2 text-right font-mono">পুশ পিস</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/60 font-medium">
                            <?php foreach ($radar['pushed_items'] as $item): ?>
                                <tr class="hover:bg-white/80 transition">
                                    <td class="py-2 pr-2">
                                        <div class="font-bold text-slate-900 truncate max-w-[200px]" title="<?= htmlspecialchars((string)$item['product_name']) ?>">
                                            <?= htmlspecialchars((string)$item['product_name']) ?>
                                        </div>
                                        <div class="text-[10px] font-mono text-slate-400"><?= htmlspecialchars((string)$item['sku']) ?></div>
                                    </td>
                                    <td class="py-2 text-center font-mono text-slate-600">
                                        <?= (int)$item['orders_count'] ?> টি
                                    </td>
                                    <td class="py-2 text-right font-mono font-black text-indigo-600">
                                        <?= (int)$item['pieces_count'] ?> পিস
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Panel 2: Shortage & Restock Radar -->
        <div class="rounded-2xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-slate-200/70">
                <h3 class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                    <span>মালের শর্ট ও ঘাটতি রাডার</span>
                </h3>
                <?php if ($radar['shortage_count'] > 0): ?>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 animate-pulse">
                        ⚠️ <?= $radar['shortage_count'] ?> টিতে ঘাটতি
                    </span>
                <?php else: ?>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                        ✓ স্টক ঠিক আছে
                    </span>
                <?php endif; ?>
            </div>

            <?php if (empty($radar['shortage_items'])): ?>
                <div class="py-6 text-center text-emerald-600 text-xs font-bold">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-2xl block mb-1"></i>
                    বর্তমানে আপনার ব্রাঞ্চে কোনো পণ্যে শর্ট বা ঘাটতি নেই!
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="text-[10px] text-slate-400 uppercase border-b border-slate-200/80">
                                <th class="pb-2">পণ্য</th>
                                <th class="pb-2 text-center font-mono">অর্ডার চাহিদা</th>
                                <th class="pb-2 text-center font-mono">স্টকে আছে</th>
                                <th class="pb-2 text-right font-mono">ঘাটতি</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200/60 font-medium">
                            <?php foreach ($radar['shortage_items'] as $sItem): ?>
                                <tr class="hover:bg-white/80 transition">
                                    <td class="py-2 pr-2">
                                        <div class="font-bold text-slate-900 truncate max-w-[160px]" title="<?= htmlspecialchars((string)$sItem['product_name']) ?>">
                                            <?= htmlspecialchars((string)$sItem['product_name']) ?>
                                        </div>
                                        <div class="text-[10px] font-mono text-slate-400"><?= htmlspecialchars((string)$sItem['sku']) ?></div>
                                    </td>
                                    <td class="py-2 text-center font-mono text-slate-600">
                                        <?= (int)$sItem['required_pieces'] ?> পিস
                                    </td>
                                    <td class="py-2 text-center font-mono <?= (int)$sItem['effective_stock'] <= 0 ? 'text-rose-600 font-bold' : 'text-slate-600' ?>">
                                        <?= (int)$sItem['effective_stock'] ?> পিস
                                    </td>
                                    <td class="py-2 text-right font-mono font-black text-rose-600">
                                        <?= (int)$sItem['shortage_pieces'] > 0 ? ('-' . (int)$sItem['shortage_pieces'] . ' পিস') : 'স্টক শেষ' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
