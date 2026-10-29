<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/website_product_service.php';
require_once __DIR__ . '/../includes/services/website_taxonomy_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
WebsiteProductService::ensureTables($pdo);

// Handle inline stock updates or delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = $_POST['action'] ?? '';
    $variantId = (int)($_POST['variant_id'] ?? 0);
    if ($variantId > 0) {
        if ($action === 'update_stock') {
            $newStock = (int)($_POST['stock_quantity'] ?? 0);
            WebsiteTaxonomyService::updateVariantStock($variantId, $newStock);
            baby_katha_set_flash('v_msg', 'ভেরিয়েন্টের স্টক আপডেট হয়েছে!', 'success');
        } elseif ($action === 'delete') {
            WebsiteTaxonomyService::deleteVariant($variantId);
            baby_katha_set_flash('v_msg', 'ভেরিয়েন্ট মুছে ফেলা হয়েছে।', 'success');
        }
        baby_katha_redirect('admin/website_variants.php');
        exit;
    }
}

$variants = WebsiteTaxonomyService::getAllVariantsWithProducts();

// Quick KPIs
$totalVariants = count($variants);
$lowStockVariants = count(array_filter($variants, static fn($v) => (int)$v['stock_quantity'] <= 5));

require_once __DIR__ . '/includes/header.php';
$flashMsg = baby_katha_get_flash('v_msg', 'success');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">প্রোডাক্ট ভেরিয়েন্ট ও স্টক কন্ট্রোল</h1>
            <p class="text-sm text-gray-500">কালার, সাইজ ও ওজন ভিত্তিক সকল ভেরিয়েন্টের লাইভ স্টক এক নজরে নিয়ন্ত্রণ করুন</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="website_products.php" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-boxes-stacked mr-1"></i> সকল প্রোডাক্টস
            </a>
        </div>
    </div>

    <?php if ($flashMsg): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i> <?= htmlspecialchars((string)$flashMsg) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-gray-500 uppercase">মোট ভেরিয়েন্ট</p>
            <p class="text-2xl font-black text-gray-800 mt-1"><?= $totalVariants ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-amber-600 uppercase">লো স্টক ভেরিয়েন্ট (≤৫)</p>
            <p class="text-2xl font-black text-amber-600 mt-1"><?= $lowStockVariants ?></p>
        </div>
    </div>

    <!-- Variants Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">মূল প্রোডাক্ট</th>
                        <th class="px-4 py-3">টাইপ</th>
                        <th class="px-4 py-3">ভেরিয়েন্টের নাম</th>
                        <th class="px-4 py-3">মূল্য এডজাস্টমেন্ট</th>
                        <th class="px-4 py-3 text-center">বর্তমান স্টক ও দ্রুত আপডেট</th>
                        <th class="px-4 py-3 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($variants)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">কোনো ভেরিয়েন্ট তৈরি হয়নি। প্রোডাক্ট এডিট পেজ থেকে ভেরিয়েন্ট যোগ করুন।</td></tr>
                    <?php else: ?>
                        <?php foreach ($variants as $v): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <img src="<?= htmlspecialchars($v['thumbnail_url'] ?: 'https://placehold.co/60x60?text=Item') ?>" class="w-10 h-10 object-cover rounded-lg border bg-gray-50" alt="">
                                        <div>
                                            <a href="website_product_edit.php?id=<?= (int)$v['product_id'] ?>" class="font-bold text-gray-900 hover:text-orange-600 transition"><?= htmlspecialchars($v['product_name']) ?></a>
                                            <p class="text-xs text-gray-400">বেস মূল্য: ৳<?= number_format((float)($v['sale_price'] ?: $v['regular_price'])) ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-0.5 rounded text-xs font-bold uppercase <?= $v['variant_type'] === 'color' ? 'bg-purple-100 text-purple-700' : ($v['variant_type'] === 'size' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700') ?>">
                                        <?= htmlspecialchars($v['variant_type']) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-semibold text-gray-800">
                                    <?= htmlspecialchars($v['variant_name']) ?>
                                    <?php if (!empty($v['variant_sku'])): ?>
                                        <span class="block text-[11px] font-mono text-gray-400"><?= htmlspecialchars($v['variant_sku']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?php if ((float)$v['additional_price'] > 0): ?>
                                        <span class="text-xs font-bold text-emerald-600">+৳<?= number_format((float)$v['additional_price']) ?></span>
                                    <?php elseif ((float)$v['additional_price'] < 0): ?>
                                        <span class="text-xs font-bold text-rose-600">-৳<?= number_format(abs((float)$v['additional_price'])) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">মূল্যের পরিবর্তন নেই (৳০)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <form method="POST" class="inline-flex items-center gap-1.5 justify-center">
                                        <?= baby_katha_csrf_field() ?>
                                        <input type="hidden" name="action" value="update_stock">
                                        <input type="hidden" name="variant_id" value="<?= (int)$v['id'] ?>">
                                        <input type="number" id="variant_stock_<?= (int)$v['id'] ?>" name="stock_quantity" value="<?= (int)$v['stock_quantity'] ?>" aria-label="<?= htmlspecialchars($v['product_name'] . ' - ' . $v['variant_name']) ?> স্টক সংখ্যা" title="স্টক সংখ্যা" class="w-16 px-2 py-1 text-xs border rounded-lg text-center font-bold <?= (int)$v['stock_quantity'] <= 5 ? 'text-red-600 bg-red-50 border-red-200' : 'text-gray-800' ?>">
                                        <button type="submit" class="px-2 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded shadow-xs" title="স্টক সেভ করুন"><i class="fa-solid fa-check"></i></button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="website_product_edit.php?id=<?= (int)$v['product_id'] ?>" class="p-1.5 text-gray-500 hover:text-orange-600 rounded transition" title="প্রোডাক্ট এডিট"><i class="fa-solid fa-pen-to-square"></i></a>
                                        <form method="POST" onsubmit="return confirm('এই ভেরিয়েন্ট মুছে ফেলতে চান?');" class="inline">
                                            <?= baby_katha_csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="variant_id" value="<?= (int)$v['id'] ?>">
                                            <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded transition" title="মুছে ফেলুন"><i class="fa-solid fa-trash-can"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
