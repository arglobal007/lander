<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/website_product_service.php';
require_once __DIR__ . '/../includes/services/website_taxonomy_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
WebsiteProductService::ensureTables($pdo);

// Handle Form Submit (Add/Edit/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'save_category') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name !== '') {
            WebsiteTaxonomyService::saveCategory([
                'id' => (int)($_POST['id'] ?? 0),
                'name' => $name,
                'slug' => trim((string)($_POST['slug'] ?? '')),
                'icon' => trim((string)($_POST['icon'] ?? 'fa-solid fa-box')),
                'image_url' => trim((string)($_POST['image_url'] ?? '')),
                'sort_order' => (int)($_POST['sort_order'] ?? 0),
                'status' => ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active',
            ]);
            baby_katha_set_flash('cat_msg', 'ক্যাটাগরি সফলভাবে সংরক্ষণ করা হয়েছে!', 'success');
        }
    } elseif ($action === 'delete') {
        $catId = (int)($_POST['id'] ?? 0);
        if ($catId > 0) {
            WebsiteTaxonomyService::deleteCategory($catId);
            baby_katha_set_flash('cat_msg', 'ক্যাটাগরি মুছে ফেলা হয়েছে।', 'success');
        }
    }
    baby_katha_redirect('admin/website_categories.php');
    exit;
}

$categories = WebsiteProductService::getCategories();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editCat = null;
if ($editId > 0) {
    foreach ($categories as $c) {
        if ((int)$c['id'] === $editId) { $editCat = $c; break; }
    }
}

require_once __DIR__ . '/includes/header.php';
$flashMsg = baby_katha_get_flash('cat_msg', 'success');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">ওয়েবসাইট ক্যাটাগরি ম্যানেজমেন্ট</h1>
            <p class="text-sm text-gray-500">মেইন স্টোরফ্রন্টের জন্য ক্যাটাগরি ও আইকন সাজান</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="website_subcategories.php" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition">
                <i class="fa-solid fa-diagram-project mr-1"></i> সাব-ক্যাটাগরি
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
        <!-- Form Column -->
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200 h-fit">
            <h3 class="font-bold text-gray-800 text-base mb-4 flex items-center gap-2">
                <i class="fa-solid fa-folder-plus text-orange-600"></i> <?= $editCat ? 'ক্যাটাগরি সম্পাদনা (Edit)' : 'নতুন ক্যাটাগরি তৈরি' ?>
            </h3>
            <form method="POST" class="space-y-4">
                <?= baby_katha_csrf_field() ?>
                <input type="hidden" name="action" value="save_category">
                <input type="hidden" name="id" value="<?= (int)($editCat['id'] ?? 0) ?>">
                <div>
                    <label for="cat_name" class="block text-xs font-bold text-gray-700 uppercase mb-1">ক্যাটাগরির নাম <span class="text-red-500">*</span></label>
                    <input type="text" id="cat_name" name="name" value="<?= htmlspecialchars($editCat['name'] ?? '') ?>" required placeholder="যেমন: স্বাস্থ্য ও অর্গানিক" class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label for="cat_slug" class="block text-xs font-bold text-gray-700 uppercase mb-1">স্লাগ (URL Slug)</label>
                    <input type="text" id="cat_slug" name="slug" value="<?= htmlspecialchars($editCat['slug'] ?? '') ?>" placeholder="health-organic" class="w-full px-3 py-2 border rounded-xl text-sm font-mono">
                </div>
                <div>
                    <label for="cat_icon" class="block text-xs font-bold text-gray-700 uppercase mb-1">FontAwesome আইকন ক্লাস</label>
                    <div class="flex items-center gap-2">
                        <input type="text" id="cat_icon" name="icon" value="<?= htmlspecialchars($editCat['icon'] ?? 'fa-solid fa-box') ?>" class="w-full px-3 py-2 border rounded-xl text-sm font-mono">
                        <i class="<?= htmlspecialchars($editCat['icon'] ?? 'fa-solid fa-box') ?> text-xl text-orange-600"></i>
                    </div>
                </div>
                <div>
                    <label for="cat_image_url" class="block text-xs font-bold text-gray-700 uppercase mb-1">ব্যানার / ইমেজ URL</label>
                    <input type="text" id="cat_image_url" name="image_url" value="<?= htmlspecialchars($editCat['image_url'] ?? '') ?>" placeholder="https://..." class="w-full px-3 py-2 border rounded-xl text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="cat_sort_order" class="block text-xs font-bold text-gray-700 uppercase mb-1">সর্ট অর্ডার</label>
                        <input type="number" id="cat_sort_order" name="sort_order" value="<?= (int)($editCat['sort_order'] ?? 0) ?>" class="w-full px-3 py-2 border rounded-xl text-sm">
                    </div>
                    <div>
                        <label for="cat_status" class="block text-xs font-bold text-gray-700 uppercase mb-1">স্ট্যাটাস</label>
                        <select id="cat_status" name="status" class="w-full px-3 py-2 border rounded-xl text-sm bg-white font-medium">
                            <option value="active" <?= ($editCat['status'] ?? '') !== 'inactive' ? 'selected' : '' ?>>সক্রিয় (Active)</option>
                            <option value="inactive" <?= ($editCat['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>নিষ্ক্রিয় (Inactive)</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center justify-between pt-2">
                    <?php if ($editCat): ?>
                        <a href="website_categories.php" class="text-xs text-gray-500 hover:underline">নতুন তৈরি করুন</a>
                    <?php endif; ?>
                    <button type="submit" class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-sm font-bold shadow-md transition ml-auto">
                        <?= $editCat ? 'আপডেট করুন' : 'তৈরি করুন' ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Table Column -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600 font-semibold text-xs uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">আইকন ও নাম</th>
                            <th class="px-4 py-3">স্লাগ</th>
                            <th class="px-4 py-3 text-center">প্রোডাক্ট সংখ্যা</th>
                            <th class="px-4 py-3 text-center">স্ট্যাটাস</th>
                            <th class="px-4 py-3 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($categories)): ?>
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">কোনো ক্যাটাগরি তৈরি হয়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($categories as $c): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-3 flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-lg bg-orange-50 border border-orange-200 flex items-center justify-center text-orange-600 text-base">
                                            <i class="<?= htmlspecialchars($c['icon'] ?: 'fa-solid fa-box') ?>"></i>
                                        </div>
                                        <span class="font-bold text-gray-900"><?= htmlspecialchars($c['name']) ?></span>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($c['slug']) ?></td>
                                    <td class="px-4 py-3 text-center font-bold text-gray-700">
                                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-xs"><?= (int)$c['product_count'] ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $c['status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' ?>">
                                            <?= $c['status'] === 'active' ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="website_categories.php?edit=<?= (int)$c['id'] ?>" class="p-1.5 text-gray-500 hover:text-orange-600 rounded transition"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <form method="POST" onsubmit="return confirm('এই ক্যাটাগরি মুছে ফেলতে চান?');" class="inline">
                                                <?= baby_katha_csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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
