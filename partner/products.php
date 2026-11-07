<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Products & Inventory Catalog
 * FAANG Modular Architecture - Strictly < 250 lines (Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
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
    $qty = (int)($_POST['quantity'] ?? 10);
    $notes = trim((string)($_POST['notes'] ?? ''));
    if ($pId > 0 && $qty > 0) {
        $res = BranchInventoryService::requestStockTransfer($pdo, $partnerId, $branchId, $pId, $qty, $notes, $tenantId);
        $flash = $res['message'] ?? 'রিস্টক আবেদন প্রধান ওয়্যারহাউজে জমা হয়েছে!';
    }
}

// Fetch Whitelisted or Tenant Products
$wIds = array_map('intval', $pdo->query("SELECT product_id FROM partner_product_assignments WHERE partner_employee_id = {$partnerId}")->fetchAll(PDO::FETCH_COLUMN) ?: []);
$wClause = !empty($wIds) ? " AND id IN (" . implode(',', $wIds) . ")" : "";
$tc = ($tenantId > 1) ? "(tenant_id = :tid OR tenant_id = 1 OR tenant_id IS NULL)" : "(tenant_id = 1 OR tenant_id IS NULL)";
$stmt = $pdo->prepare("SELECT id, name, price, buying_price, image_url, sku FROM products WHERE {$tc} {$wClause} AND deleted_at IS NULL ORDER BY id DESC LIMIT 50");
$params = ($tenantId > 1) ? ['tid' => $tenantId] : [];
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'প্রোডাক্ট ক্যাটালগ ও স্টক | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">

    <!-- Header Banner -->
    <div class="executive-card rounded-2xl p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6 border-indigo-500/30">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">
                    🛍️ ব্রাঞ্চ ক্যাটালগ
                </span>
                <span class="text-xs text-slate-400">সক্রিয় প্রোডাক্ট: <?= count($products) ?> টি</span>
            </div>
            <h1 class="text-2xl font-black text-white">প্রোডাক্ট ক্যাটালগ ও ব্রাঞ্চ স্টক</h1>
            <p class="text-sm text-slate-300 mt-1">
                <?= htmlspecialchars($partner['branch_name']) ?> ব্রাঞ্চের জন্য অনুমোদিত প্রোডাক্ট তালিকা এবং সেন্ট্রাল ওয়্যারহাউজ থেকে রিস্টকের আবেদন।
            </p>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
        <?= htmlspecialchars($flash) ?>
    </div>
    <?php endif; ?>

    <!-- Product Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($products as $p): 
            $sellingPrice = (float)($p['price'] ?? 0);
            $costPrice = (float)($p['buying_price'] ?? ($sellingPrice * 0.5));
            $estMargin = max(0, $sellingPrice - $costPrice);
        ?>
        <div class="executive-card rounded-2xl overflow-hidden flex flex-col justify-between group">
            <div class="p-5">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-400">SKU: <?= htmlspecialchars($p['sku'] ?? ('P-' . $p['id'])) ?></span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-500/20 text-emerald-400">সক্রিয়</span>
                </div>

                <h3 class="text-sm font-bold text-white group-hover:text-emerald-400 transition-colors line-clamp-2">
                    <?= htmlspecialchars($p['name']) ?>
                </h3>

                <div class="mt-4 pt-3 border-t border-slate-800/80 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">বিক্রয় মূল্য:</span>
                        <span class="font-bold text-white">৳<?= number_format($sellingPrice, 0) ?></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">হোলসেল বেস কস্ট:</span>
                        <span class="font-bold text-slate-400">৳<?= number_format($costPrice, 0) ?></span>
                    </div>
                    <div class="flex items-center justify-between text-emerald-400 font-semibold">
                        <span>গ্রস মার্জিন:</span>
                        <span>৳<?= number_format($estMargin, 0) ?> / পিস</span>
                    </div>
                </div>
            </div>

            <!-- Restock Request Action -->
            <div class="p-4 bg-slate-900/60 border-t border-slate-800">
                <form method="POST" class="flex items-center gap-2">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">
                    <input type="number" name="quantity" value="20" min="5" step="5" class="w-16 px-2 py-1.5 text-xs rounded-lg bg-slate-800 border border-slate-700 text-white text-center focus:outline-none">
                    <button type="submit" class="flex-1 py-1.5 px-3 rounded-lg text-xs font-bold bg-slate-800 hover:bg-emerald-600 hover:text-white text-slate-300 transition-colors text-center">
                        রিস্টক আবেদন
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</main>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
