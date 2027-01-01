<?php
declare(strict_types=1);

/**
 * Enterprise Inventory & Stock Alert Command Center
 * Matches Misty Rani Shop inventory & stock-alert standard.
 * Rule 3 Compliant (< 180 lines safe buffer)
 * 
 * @version 3.376.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/inventory_service.php';
require_once __DIR__ . '/includes/services/product_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$flashMsg = '';
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

// Handle Stock Adjustments
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'quick_add' && $productId > 0) {
        $delta = (int)($_POST['delta'] ?? 0);
        if ($delta !== 0) {
            InventoryService::quickAddStock($pdo, $productId, $delta, $activeTenantId);
            $flashMsg = "স্টক সফলভাবে হালনাগাদ হয়েছে (+{$delta} পিস)!";
        }
    } elseif ($action === 'update_stock' && $productId > 0) {
        $stock = (int)($_POST['stock'] ?? 0);
        $buyingPrice = (float)($_POST['buying_price'] ?? 0.0);
        $threshold = (int)($_POST['threshold'] ?? 5);
        InventoryService::updateStockAndCost($pdo, $productId, $stock, $buyingPrice, $threshold, $activeTenantId);
        $flashMsg = "পণ্যের স্টক ও ক্রয়মূল্য সংরক্ষিত হয়েছে!";
    }
}

$tierFilter = $_GET['tier'] ?? 'all';
$search = trim((string)($_GET['q'] ?? ''));

$kpis = InventoryService::getKpis($pdo, $activeTenantId);
$products = InventoryService::getList($pdo, $tierFilter, $search, $activeTenantId);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Title & Action Bar -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-5 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <h1 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-amber-500"></i>
                <span>ইনভেন্টরি ও স্টক অ্যালার্ট রাডার</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">রিয়েলটাইম স্টক লেভেল, বিক্রির গতি ও আগাম স্টক আউটের পূর্বাভাস</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="products.php" class="px-3.5 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
                <i class="fa-solid fa-tags mr-1"></i> ক্যাটালগ ম্যানেজার
            </a>
            <button onclick="window.print()" class="px-3.5 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition">
                <i class="fa-solid fa-print mr-1"></i> প্রিন্ট তালিকা
            </button>
        </div>
    </div>

    <?php if ($flashMsg): ?>
        <div class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-bold"><?= htmlspecialchars($flashMsg) ?></div>
    <?php endif; ?>

    <!-- KPI Cards Component -->
    <?php require __DIR__ . '/includes/components/inventory/inventory_kpi_cards.php'; ?>

    <!-- Filters & Search -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-white p-3.5 rounded-2xl shadow-sm border border-slate-200">
        <div class="flex items-center gap-1.5 flex-wrap text-xs">
            <a href="?tier=all" class="px-3 py-1.5 rounded-xl font-bold <?= $tierFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">সকল (<?= $kpis['total_skus'] ?>)</a>
            <a href="?tier=out" class="px-3 py-1.5 rounded-xl font-bold <?= $tierFilter === 'out' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700 hover:bg-rose-100' ?>">🚨 স্টক শেষ (<?= $kpis['out_of_stock'] ?>)</a>
            <a href="?tier=low" class="px-3 py-1.5 rounded-xl font-bold <?= $tierFilter === 'low' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100' ?>">⚠️ সীমিত স্টক (<?= $kpis['low_stock'] ?>)</a>
            <a href="?tier=ok" class="px-3 py-1.5 rounded-xl font-bold <?= $tierFilter === 'ok' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">✅ পর্যাপ্ত স্টক</a>
        </div>

        <form method="GET" class="w-full sm:w-64" role="search">
            <input type="hidden" name="tier" value="<?= htmlspecialchars($tierFilter) ?>">
            <div class="relative">
                <label for="inventorySearchInput" class="sr-only">পণ্যের নাম বা SKU খুঁজুন</label>
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="inventorySearchInput" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="পণ্যের নাম বা SKU..." autocomplete="off" aria-label="পণ্যের নাম বা SKU খুঁজুন" class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>
        </form>
    </div>

    <!-- Inventory Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">পণ্য ও ক্যাটাগরি</th>
                        <th class="py-3 px-3">SKU</th>
                        <th class="py-3 px-3 text-right">ক্রয়মূল্য / বিক্রয়মূল্য</th>
                        <th class="py-3 px-3 text-center">বর্তমান স্টক</th>
                        <th class="py-3 px-3 text-center">৩০ দিনের বিক্রি</th>
                        <th class="py-3 px-3 text-center">স্টক পূর্বাভাস</th>
                        <th class="py-3 px-4 text-right">কুইক রিফিল</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!empty($products)): ?>
                        <?php foreach ($products as $p): ?>
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <?php 
                                            $imgUrl = lander_product_image_url($p['image'] ?? null); 
                                        ?>
                                        <?php if ($imgUrl): ?>
                                            <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>" 
                                                 class="w-9 h-9 object-cover rounded-lg border border-slate-200" 
                                                 alt="<?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                 onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 80 80\' fill=\'%23f1f5f9\'%3E%3Crect width=\'80\' height=\'80\' fill=\'%23f1f5f9\'/%3E%3Ctext x=\'50%25\' y=\'52%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%2394a3b8\' font-size=\'11\' font-weight=\'bold\' font-family=\'sans-serif\'%3EProduct%3C/text%3E%3C/svg%3E';">
                                        <?php else: ?>
                                            <div class="w-9 h-9 bg-slate-100 rounded-lg flex items-center justify-center text-slate-400"><i class="fa-solid fa-box text-xs"></i></div>
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-bold text-slate-900 leading-tight"><?= htmlspecialchars($p['name']) ?></p>
                                            <p class="text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars($p['category_name']) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-3 font-mono font-semibold text-slate-600"><?= htmlspecialchars($p['sku']) ?></td>
                                <td class="py-3 px-3 text-right">
                                    <span class="text-slate-400">৳<?= number_format($p['buying_price']) ?></span> / 
                                    <span class="font-bold text-slate-800">৳<?= number_format($p['price']) ?></span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-black border <?= $p['tier_badge'] ?>">
                                        <?= (int)$p['stock'] >= 9999 ? 'আনলিমিটেড (∞)' : ((int)$p['stock'] . ' পিস') ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center font-bold text-slate-700"><?= $p['sold_30'] ?> টি</td>
                                <td class="py-3 px-3 text-center">
                                    <?php if ($p['days_left'] !== null): ?>
                                        <span class="font-bold <?= $p['days_left'] <= 5 ? 'text-rose-600' : 'text-slate-600' ?>">
                                            <?= $p['days_left'] ?> দিন
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <form method="POST" class="inline">
                                            <?= baby_katha_csrf_field() ?>
                                            <input type="hidden" name="action" value="quick_add">
                                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="delta" value="10">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold hover:bg-indigo-100 transition">+১০</button>
                                        </form>
                                        <form method="POST" class="inline">
                                            <?= baby_katha_csrf_field() ?>
                                            <input type="hidden" name="action" value="quick_add">
                                            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="delta" value="50">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold hover:bg-indigo-100 transition">+৫০</button>
                                        </form>
                                        <button onclick="openEditModal(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['name'])) ?>', <?= $p['stock'] ?>, <?= $p['buying_price'] ?>, <?= $p['threshold'] ?>)" class="px-2 py-1 rounded-lg border border-slate-200 text-slate-600 text-[11px] font-bold hover:bg-slate-50 transition">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">কোনো পণ্য পাওয়া যায়নি।</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Component -->
<?php require __DIR__ . '/includes/components/inventory/inventory_edit_modal.php'; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
