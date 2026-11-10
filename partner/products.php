<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Products & Inventory Catalog
 * Light Theme (Admin Aligned) - Strictly < 140 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/branch_inventory_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$tenantId = (int)$partner['tenant_id'];

$pdo = baby_katha_db();
$flash = '';

// Handle Restock Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && partner_verify_csrf()) {
    $pId = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 10));

    if ($pId > 0) {
        $res = BranchInventoryService::requestStockTransfer($pdo, $partnerId, $branchId, $pId, $qty, 'Partner restock request', $tenantId);
        $flash = !empty($res['success']) ? "পণ্যটির {$qty} পিস রিস্টক আবেদন সফলভাবে ওনারের কাছে পাঠানো হয়েছে!" : 'আবেদন ব্যর্থ হয়েছে।';
    }
}

// Fetch Catalog Products
$products = BranchInventoryService::getBranchInventory($pdo, $branchId, $tenantId);

$pageTitle = 'প্রোডাক্ট ও ইনভেন্টরি | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Header Banner (Amber & Orange Theme) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white p-6 sm:p-8 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20 text-white border border-white/30">
                    🛍️ ব্রাঞ্চ ক্যাটালগ
                </span>
                <span class="text-xs text-amber-100 font-semibold">সক্রিয় প্রোডাক্ট: <?= count($products) ?> টি</span>
            </div>
            <h1 class="text-2xl font-black text-white">প্রোডাক্ট ক্যাটালগ ও ব্রাঞ্চ স্টক</h1>
            <p class="text-sm text-amber-50 mt-1">
                <?= htmlspecialchars($partner['branch_name']) ?> ব্রাঞ্চের জন্য অনুমোদিত প্রোডাক্ট তালিকা এবং সেন্ট্রাল ওয়্যারহাউজ থেকে রিস্টকের আবেদন।
            </p>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 shadow-xs">
        <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <!-- Branch Daily Stock Pulse & Radar (Phase 622) -->
    <?php require_once __DIR__ . '/../admin/includes/components/franchise/partner_daily_stock_radar.php'; ?>

    <!-- Product Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($products as $p): 
            $pId = (int)($p['product_id'] ?? $p['id']);
            $pName = (string)($p['product_name'] ?? $p['name']);
            $sellingPrice = (float)($p['price'] ?? 0);
            $costPrice = (float)($p['buying_price'] ?? ($sellingPrice * 0.5));
            $estMargin = max(0, $sellingPrice - $costPrice);
        ?>
        <div class="executive-card rounded-2xl overflow-hidden flex flex-col justify-between group bg-white border border-stone-200 shadow-xs hover:border-amber-300 transition-all">
            <div class="p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-stone-100 text-slate-600 font-semibold">SKU: <?= htmlspecialchars($p['sku'] ?? ('P-' . $pId)) ?></span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">সক্রিয়</span>
                </div>

                <h3 class="text-sm font-bold text-slate-900 group-hover:text-amber-600 transition-colors line-clamp-2">
                    <?= htmlspecialchars($pName) ?>
                </h3>

                <div class="mt-4 pt-3 border-t border-stone-100 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-medium">বিক্রয় মূল্য:</span>
                        <span class="font-bold text-slate-900">৳<?= number_format($sellingPrice, 0) ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500 font-medium">হোলসেল বেস কস্ট:</span>
                        <span class="font-medium text-slate-500">৳<?= number_format($costPrice, 0) ?></span>
                    </div>
                    <div class="flex items-center justify-between text-amber-700 font-bold">
                        <span>গ্রস মার্জিন:</span>
                        <span>৳<?= number_format($estMargin, 0) ?> / পিস</span>
                    </div>
                </div>
            </div>

            <!-- Restock Request Action -->
            <div class="p-4 bg-stone-50 border-t border-stone-200">
                <form method="POST" class="flex items-center gap-2">
                    <input type="hidden" name="product_id" value="<?= $pId ?>">
                    <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">
                    <input type="number" name="quantity" value="20" min="5" step="5" class="w-16 px-2 py-1.5 text-xs rounded-lg bg-white border border-stone-300 text-slate-900 text-center font-bold focus:outline-none focus:ring-1 focus:ring-amber-500 shadow-2xs">
                    <button type="submit" class="flex-1 py-1.5 px-3 rounded-lg text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-2xs transition-all text-center cursor-pointer">
                        রিস্টক আবেদন
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</main>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
