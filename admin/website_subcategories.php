<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/website_product_service.php';
require_once __DIR__ . '/../includes/services/website_taxonomy_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
WebsiteProductService::ensureTables($pdo);

// Handle Save/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save_subcategory') {
        $name = trim((string)($_POST['name'] ?? ''));
        $catId = (int)($_POST['category_id'] ?? 0);
        if ($name !== '' && $catId > 0) {
            WebsiteTaxonomyService::saveSubcategory([
                'id' => (int)($_POST['id'] ?? 0),
                'category_id' => $catId,
                'name' => $name,
                'slug' => trim((string)($_POST['slug'] ?? '')),
                'sort_order' => (int)($_POST['sort_order'] ?? 0),
                'status' => ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active',
            ]);
            baby_katha_set_flash('subcat_msg', 'সাব-ক্যাটাগরি সংরক্ষিত হয়েছে!', 'success');
        }
    } elseif ($action === 'delete') {
        $subId = (int)($_POST['id'] ?? 0);
        if ($subId > 0) {
            WebsiteTaxonomyService::deleteSubcategory($subId);
            baby_katha_set_flash('subcat_msg', 'সাব-ক্যাটাগরি মুছে ফেলা হয়েছে।', 'success');
        }
    }
    baby_katha_redirect('admin/website_subcategories.php');
    exit;
}

$categories = WebsiteProductService::getCategories();
$subcategories = WebsiteProductService::getSubcategories();

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editSub = null;
if ($editId > 0) {
    foreach ($subcategories as $sc) {
        if ((int)$sc['id'] === $editId) { $editSub = $sc; break; }
    }
}

require_once __DIR__ . '/includes/header.php';
$flashMsg = baby_katha_get_flash('subcat_msg', 'success');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">ওয়েবসাইট সাব-ক্যাটাগরি</h1>
            <p class="text-sm text-gray-500">মূল ক্যাটাগরির অধীনে নির্দিষ্ট সাব-ক্যাটাগরি গ্রুপ তৈরি করুন</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="website_categories.php" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition">
                <i class="fa-solid fa-layer-group mr-1"></i> মূল ক্যাটাগরি
            </a>
            <a href="website_products.php" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-boxes-stacked mr-1"></i> প্রোডাক্টস
            </a>
        </div>
    </div>

    <?php if ($flashMsg): ?>
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600"></i> <?= htmlspecialchars((string)$flashMsg) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200 h-fit">
            <h3 class="font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                <i class="fa-solid fa-diagram-project text-orange-600"></i> <?= $editSub ? 'সাব-ক্যাটাগরি সম্পাদনা' : 'নতুন সাব-ক্যাটাগরি' ?>
            </h3>
            <form method="POST" class="space-y-4">
                <?= baby_katha_csrf_field() ?>
                <input type="hidden" name="action" value="save_subcategory">
                <input type="hidden" name="id" value="<?= (int)($editSub['id'] ?? 0) ?>">
                <div>
                    <label for="subcat_category_id" class="block text-xs font-bold text-gray-700 uppercase mb-1">মূল ক্যাটাগরি <span class="text-red-500">*</span></label>
                    <select id="subcat_category_id" name="category_id" required class="w-full px-3 py-2 border rounded-xl text-sm bg-white focus:ring-2 focus:ring-orange-500">
                        <option value="">-- ক্যাটাগরি বেছে নিন --</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= ((int)($editSub['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="subcat_name" class="block text-xs font-bold text-gray-700 uppercase mb-1">সাব-ক্যাটাগরির নাম <span class="text-red-500">*</span></label>
                    <input type="text" id="subcat_name" name="name" value="<?= htmlspecialchars($editSub['name'] ?? '') ?>" required placeholder="যেমন: খাঁটি মধু, নকশিকাঁথা" class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label for="subcat_slug" class="block text-xs font-bold text-gray-700 uppercase mb-1">স্লাগ (URL Slug)</label>
                    <input type="text" id="subcat_slug" name="slug" value="<?= htmlspecialchars($editSub['slug'] ?? '') ?>" placeholder="pure-honey" class="w-full px-3 py-2 border rounded-xl text-sm font-mono">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="subcat_sort_order" class="block text-xs font-bold text-gray-700 uppercase mb-1">সর্ট অর্ডার</label>
                        <input type="number" id="subcat_sort_order" name="sort_order" value="<?= (int)($editSub['sort_order'] ?? 0) ?>" class="w-full px-3 py-2 border rounded-xl text-sm">
                    </div>
                    <div>
                        <label for="subcat_status" class="block text-xs font-bold text-gray-700 uppercase mb-1">স্ট্যাটাস</label>
                        <select id="subcat_status" name="status" class="w-full px-3 py-2 border rounded-xl text-sm bg-white font-medium">
                            <option value="active" <?= ($editSub['status'] ?? '') !== 'inactive' ? 'selected' : '' ?>>সক্রিয়</option>
                            <option value="inactive" <?= ($editSub['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>নিষ্ক্রিয়</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-between pt-2">
                    <?php if ($editSub): ?>
                        <a href="website_subcategories.php" class="text-xs text-gray-500 hover:underline">নতুন তৈরি করুন</a>
                    <?php endif; ?>
                    <button type="submit" class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-sm font-bold shadow-md transition ml-auto">
                        <?= $editSub ? 'আপডেট করুন' : 'তৈরি করুন' ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">সাব-ক্যাটাগরি</th>
                            <th class="px-4 py-3">মূল ক্যাটাগরি</th>
                            <th class="px-4 py-3">স্লাগ</th>
                            <th class="px-4 py-3 text-center">স্ট্যাটাস</th>
                            <th class="px-4 py-3 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($subcategories)): ?>
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">কোনো সাব-ক্যাটাগরি তৈরি হয়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($subcategories as $sc): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-3 font-bold text-gray-900"><?= htmlspecialchars($sc['name']) ?></td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 bg-orange-50 text-orange-700 border border-orange-200 rounded text-xs font-semibold"><?= htmlspecialchars($sc['category_name']) ?></span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($sc['slug']) ?></td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $sc['status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' ?>">
                                            <?= $sc['status'] === 'active' ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="website_subcategories.php?edit=<?= (int)$sc['id'] ?>" class="p-1.5 text-gray-500 hover:text-orange-600 rounded transition"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <form method="POST" onsubmit="return confirm('এই সাব-ক্যাটাগরি মুছে ফেলতে চান?');" class="inline">
                                                <?= baby_katha_csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$sc['id'] ?>">
                                                <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded transition"><i class="fa-solid fa-trash-can"></i></button>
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
