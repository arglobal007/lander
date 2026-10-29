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
    if ($action === 'save_brand') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name !== '') {
            WebsiteTaxonomyService::saveBrand([
                'id' => (int)($_POST['id'] ?? 0),
                'name' => $name,
                'slug' => trim((string)($_POST['slug'] ?? '')),
                'logo_url' => trim((string)($_POST['logo_url'] ?? '')),
                'description' => trim((string)($_POST['description'] ?? '')),
                'status' => ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active',
            ]);
            baby_katha_set_flash('brand_msg', 'ব্র্যান্ড সংরক্ষিত হয়েছে!', 'success');
        }
    } elseif ($action === 'delete') {
        $brandId = (int)($_POST['id'] ?? 0);
        if ($brandId > 0) {
            WebsiteTaxonomyService::deleteBrand($brandId);
            baby_katha_set_flash('brand_msg', 'ব্র্যান্ড মুছে ফেলা হয়েছে।', 'success');
        }
    }
    baby_katha_redirect('admin/website_brands.php');
    exit;
}

$brands = WebsiteProductService::getBrands();
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editBrand = null;
if ($editId > 0) {
    foreach ($brands as $b) {
        if ((int)$b['id'] === $editId) { $editBrand = $b; break; }
    }
}

require_once __DIR__ . '/includes/header.php';
$flashMsg = baby_katha_get_flash('brand_msg', 'success');
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">ওয়েবসাইট ব্র্যান্ডস (Brands)</h1>
            <p class="text-sm text-gray-500">পণ্যের ব্র্যান্ড ও ম্যানুফ্যাকচারার তালিকা নিয়ন্ত্রণ করুন</p>
        </div>
        <a href="website_products.php" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-bold rounded-lg shadow-sm transition">
            <i class="fa-solid fa-boxes-stacked mr-1"></i> প্রোডাক্টস
        </a>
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
                <i class="fa-solid fa-certificate text-orange-600"></i> <?= $editBrand ? 'ব্র্যান্ড সম্পাদনা' : 'নতুন ব্র্যান্ড যোগ করুন' ?>
            </h3>
            <form method="POST" class="space-y-4">
                <?= baby_katha_csrf_field() ?>
                <input type="hidden" name="action" value="save_brand">
                <input type="hidden" name="id" value="<?= (int)($editBrand['id'] ?? 0) ?>">
                <div>
                    <label for="brand_name" class="block text-xs font-bold text-gray-700 uppercase mb-1">ব্র্যান্ডের নাম <span class="text-red-500">*</span></label>
                    <input type="text" id="brand_name" name="name" value="<?= htmlspecialchars($editBrand['name'] ?? '') ?>" required placeholder="যেমন: খাঁটি বাজার, বেবি কেয়ার" class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label for="brand_slug" class="block text-xs font-bold text-gray-700 uppercase mb-1">স্লাগ (URL Slug)</label>
                    <input type="text" id="brand_slug" name="slug" value="<?= htmlspecialchars($editBrand['slug'] ?? '') ?>" placeholder="khajurabazar" class="w-full px-3 py-2 border rounded-xl text-sm font-mono">
                </div>
                <div>
                    <label for="brand_logo_url" class="block text-xs font-bold text-gray-700 uppercase mb-1">লোগো URL</label>
                    <input type="text" id="brand_logo_url" name="logo_url" value="<?= htmlspecialchars($editBrand['logo_url'] ?? '') ?>" placeholder="https://..." class="w-full px-3 py-2 border rounded-xl text-sm">
                </div>
                <div>
                    <label for="brand_description" class="block text-xs font-bold text-gray-700 uppercase mb-1">বিবরণ (ঐচ্ছিক)</label>
                    <textarea id="brand_description" name="description" rows="2" class="w-full px-3 py-2 border rounded-xl text-sm"><?= htmlspecialchars($editBrand['description'] ?? '') ?></textarea>
                </div>
                <div>
                    <label for="brand_status" class="block text-xs font-bold text-gray-700 uppercase mb-1">স্ট্যাটাস</label>
                    <select id="brand_status" name="status" class="w-full px-3 py-2 border rounded-xl text-sm bg-white font-medium">
                        <option value="active" <?= ($editBrand['status'] ?? '') !== 'inactive' ? 'selected' : '' ?>>সক্রিয়</option>
                        <option value="inactive" <?= ($editBrand['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>নিষ্ক্রিয়</option>
                    </select>
                </div>
                <div class="flex items-center justify-between pt-2">
                    <?php if ($editBrand): ?>
                        <a href="website_brands.php" class="text-xs text-gray-500 hover:underline">নতুন তৈরি করুন</a>
                    <?php endif; ?>
                    <button type="submit" class="px-5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-sm font-bold shadow-md transition ml-auto">
                        <?= $editBrand ? 'আপডেট করুন' : 'তৈরি করুন' ?>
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
                            <th class="px-4 py-3">ব্র্যান্ড</th>
                            <th class="px-4 py-3">স্লাগ</th>
                            <th class="px-4 py-3 text-center">প্রোডাক্ট</th>
                            <th class="px-4 py-3 text-center">স্ট্যাটাস</th>
                            <th class="px-4 py-3 text-right">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php if (empty($brands)): ?>
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">কোনো ব্র্যান্ড যুক্ত করা হয়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach ($brands as $b): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <?php if (!empty($b['logo_url'])): ?>
                                                <img src="<?= htmlspecialchars($b['logo_url']) ?>" class="w-7 h-7 object-contain rounded border" alt="">
                                            <?php else: ?>
                                                <div class="w-7 h-7 rounded bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center text-xs font-bold">
                                                    <?= mb_substr($b['name'], 0, 1) ?>
                                                </div>
                                            <?php endif; ?>
                                            <span class="font-bold text-gray-900"><?= htmlspecialchars($b['name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($b['slug']) ?></td>
                                    <td class="px-4 py-3 text-center font-bold text-gray-700">
                                        <span class="px-2 py-0.5 rounded-full bg-gray-100 text-xs"><?= (int)$b['product_count'] ?></span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $b['status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' ?>">
                                            <?= $b['status'] === 'active' ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="website_brands.php?edit=<?= (int)$b['id'] ?>" class="p-1.5 text-gray-500 hover:text-orange-600 rounded transition"><i class="fa-solid fa-pen-to-square"></i></a>
                                            <form method="POST" onsubmit="return confirm('এই ব্র্যান্ড মুছে ফেলতে চান?');" class="inline">
                                                <?= baby_katha_csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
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
