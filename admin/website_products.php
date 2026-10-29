<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/website_product_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
WebsiteProductService::ensureTables($pdo);

// Handle actions (delete / toggle status)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'seed_demo') {
        if (file_exists(__DIR__ . '/../includes/services/website_demo_seeder.php')) {
            require_once __DIR__ . '/../includes/services/website_demo_seeder.php';
            WebsiteDemoSeeder::seedIfMissing($pdo);
            baby_katha_set_flash('website_prod', 'বিভিন্ন ক্যাটাগরিতে নতুন ডেমো প্রোডাক্ট ও ভেরিয়েন্ট সফলভাবে যোগ করা হয়েছে!', 'success');
        }
        baby_katha_redirect('admin/website_products.php');
        exit;
    }
    $productId = (int)($_POST['product_id'] ?? 0);
    if ($productId > 0) {
        if ($action === 'delete') {
            WebsiteProductService::deleteProduct($productId);
            baby_katha_set_flash('website_prod', 'প্রোডাক্ট সফলভাবে ট্র্যাশে সরানো হয়েছে।', 'success');
        } elseif ($action === 'toggle_status') {
            $newStatus = ($_POST['status'] ?? '') === 'Published' ? 'Draft' : 'Published';
            $pdo->prepare("UPDATE `website_products` SET `status` = ? WHERE `id` = ?")->execute([$newStatus, $productId]);
            baby_katha_set_flash('website_prod', 'স্ট্যাটাস আপডেট করা হয়েছে।', 'success');
        }
        baby_katha_redirect('admin/website_products.php');
        exit;
    }
}

$filters = [
    'search' => trim((string)($_GET['q'] ?? '')),
    'category_id' => isset($_GET['cat']) ? (int)$_GET['cat'] : 0,
    'status' => trim((string)($_GET['status'] ?? '')),
];

$products = WebsiteProductService::getProducts($filters);
$categories = WebsiteProductService::getCategories();

// KPI counts
$totalCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_products` WHERE deleted_at IS NULL AND is_website_product = 1")->fetchColumn();
$publishedCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_products` WHERE status = 'Published' AND deleted_at IS NULL AND is_website_product = 1")->fetchColumn();
$flashCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_products` WHERE is_flash_sale = 1 AND deleted_at IS NULL AND is_website_product = 1")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_products` WHERE stock_quantity <= 5 AND deleted_at IS NULL AND is_website_product = 1")->fetchColumn();

require_once __DIR__ . '/includes/header.php';
$flashMsg = baby_katha_get_flash('website_prod', 'success');
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">ওয়েবসাইট প্রোডাক্ট ক্যাটালগ</h1>
            <p class="text-sm text-gray-500">মেইন ডোমেইনে প্রদর্শিত প্রোডাক্টসমূহ নিয়ন্ত্রণ করুন (ফানেল ও ল্যান্ডিং পেজ থেকে সম্পূর্ণ আলাদা)</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="POST" class="inline" onsubmit="return confirm('বিভিন্ন ক্যাটাগরিতে নতুন ডেমো প্রোডাক্ট ও ভেরিয়েন্ট যোগ করতে চান?');">
                <?= baby_katha_csrf_field() ?>
                <input type="hidden" name="action" value="seed_demo">
                <button type="submit" class="px-3.5 py-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-sm font-semibold rounded-lg border border-emerald-200 shadow-xs transition flex items-center gap-1.5" title="বিভিন্ন ক্যাটাগরিতে ডেমো প্রোডাক্ট ও ভেরিয়েন্ট তৈরি করুন">
                    <i class="fa-solid fa-wand-magic-sparkles text-emerald-600"></i> + ডেমো প্রোডাক্ট তৈরি
                </button>
            </form>
            <a href="website_categories.php" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-layer-group mr-1.5"></i> ক্যাটাগরি
            </a>
            <a href="website_product_edit.php" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold rounded-lg shadow-md transition flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> + নতুন প্রোডাক্ট যোগ করুন
            </a>
        </div>
    </div>

    <?php if ($flashMsg): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i> <?= htmlspecialchars((string)$flashMsg) ?>
        </div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-gray-500 uppercase">মোট প্রোডাক্ট</p>
            <p class="text-2xl font-black text-gray-800 mt-1"><?= number_format($totalCount) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-emerald-600 uppercase">পাবলিশড (লাইভ)</p>
            <p class="text-2xl font-black text-emerald-600 mt-1"><?= number_format($publishedCount) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-rose-600 uppercase">ফ্ল্যাশ সেল</p>
            <p class="text-2xl font-black text-rose-600 mt-1"><?= number_format($flashCount) ?></p>
        </div>
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-100">
            <p class="text-xs font-semibold text-amber-600 uppercase">লো স্টক (≤৫)</p>
            <p class="text-2xl font-black text-amber-600 mt-1"><?= number_format($lowStockCount) ?></p>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
        <form method="GET" class="flex flex-wrap items-center gap-3" role="search">
            <div class="flex-1 min-w-[200px]">
                <label for="filter_q" class="sr-only">নাম বা SKU দিয়ে খুঁজুন</label>
                <input type="text" id="filter_q" name="q" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="নাম বা SKU দিয়ে খুঁজুন..." class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-orange-500" autocomplete="off" aria-label="নাম বা SKU দিয়ে খুঁজুন">
            </div>
            <div>
                <label for="filter_cat" class="sr-only">ক্যাটাগরি ফিল্টার</label>
                <select id="filter_cat" name="cat" aria-label="ক্যাটাগরি নির্বাচন করুন" class="px-3 py-2 border rounded-lg text-sm bg-white focus:ring-2 focus:ring-orange-500">
                    <option value="0">সকল ক্যাটাগরি</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $filters['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="filter_status" class="sr-only">স্ট্যাটাস ফিল্টার</label>
                <select id="filter_status" name="status" aria-label="স্ট্যাটাস নির্বাচন করুন" class="px-3 py-2 border rounded-lg text-sm bg-white focus:ring-2 focus:ring-orange-500">
                    <option value="">সকল স্ট্যাটাস</option>
                    <option value="Published" <?= $filters['status'] === 'Published' ? 'selected' : '' ?>>Published</option>
                    <option value="Draft" <?= $filters['status'] === 'Draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white rounded-lg text-sm font-semibold transition">ফিল্টার</button>
            <?php if ($filters['search'] || $filters['category_id'] || $filters['status']): ?>
                <a href="website_products.php" class="text-xs text-gray-500 hover:text-red-600 underline">রিসেট</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Products Table Component -->
    <?php require __DIR__ . '/includes/components/products/website_products_table.php'; ?>
</div>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
