<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/website_product_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
WebsiteProductService::ensureTables($pdo);

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = $productId > 0 ? WebsiteProductService::getProduct($productId) : null;
$isEdit = $product !== null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!baby_katha_verify_csrf()) {
        $error = 'নিরাপত্তা যাচাইকরণ ব্যর্থ হয়েছে (CSRF Mismatch)। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
    $regularPrice = (float)($_POST['regular_price'] ?? 0);
    $salePrice = trim((string)($_POST['sale_price'] ?? ''));

    if ($name === '') {
        $error = 'প্রোডাক্টের নাম বাধ্যতামূলক!';
    } elseif ($regularPrice < 0) {
        $error = 'মূল্য সঠিক নয়!';
    } else {
        $variants = [];
        if (!empty($_POST['variant_names']) && is_array($_POST['variant_names'])) {
            $vTypes = $_POST['variant_types'] ?? []; $vPrices = $_POST['variant_prices'] ?? []; $vStocks = $_POST['variant_stocks'] ?? [];
            foreach ($_POST['variant_names'] as $idx => $vName) {
                $vNameTrimmed = trim((string)$vName);
                if ($vNameTrimmed === '') continue;
                $variants[] = ['variant_type' => $vTypes[$idx] ?? 'color', 'variant_name' => $vNameTrimmed, 'additional_price' => (float)($vPrices[$idx] ?? 0), 'stock_quantity' => (int)($vStocks[$idx] ?? 0)];
            }
        }

        $data = [
            'id' => $productId, 'name' => $name, 'sku' => trim((string)($_POST['sku'] ?? '')),
            'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
            'subcategory_id' => !empty($_POST['subcategory_id']) ? (int)$_POST['subcategory_id'] : null,
            'brand_id' => !empty($_POST['brand_id']) ? (int)$_POST['brand_id'] : null,
            'regular_price' => $regularPrice, 'sale_price' => $salePrice !== '' ? (float)$salePrice : null,
            'stock_quantity' => (int)($_POST['stock_quantity'] ?? 0),
            'is_flash_sale' => !empty($_POST['is_flash_sale']) ? 1 : 0,
            'badge' => trim((string)($_POST['badge'] ?? '')),
            'thumbnail_url' => trim((string)($_POST['thumbnail_url'] ?? '')),
            'short_description' => trim((string)($_POST['short_description'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'status' => in_array($_POST['status'] ?? '', ['Published', 'Draft', 'Archived'], true) ? $_POST['status'] : 'Published',
            'variants' => $variants,
        ];

        WebsiteProductService::saveProduct($data);
        baby_katha_set_flash('website_prod', $isEdit ? 'প্রোডাক্ট সফলভাবে আপডেট হয়েছে!' : 'নতুন প্রোডাক্ট যুক্ত হয়েছে!', 'success');
        baby_katha_redirect('admin/website_products.php');
        exit;
    }
}
}

$categories = WebsiteProductService::getCategories();
$subcategories = WebsiteProductService::getSubcategories();
$brands = WebsiteProductService::getBrands();
$variants = $product['variants'] ?? [];

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900"><?= $isEdit ? 'প্রোডাক্ট সম্পাদন (Edit Product)' : 'নতুন ওয়েবসাইট প্রোডাক্ট যোগ করুন' ?></h1>
            <p class="text-sm text-gray-500">মেইন ওয়েবসাইট ও ডোমেইন ক্যাটালগের জন্য প্রোডাক্ট তথ্য পূরণ করুন</p>
        </div>
        <a href="website_products.php" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> ফিরে যান
        </a>
    </div>

    <?php if ($error): ?>
        <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg text-sm"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="space-y-6">
        <?= baby_katha_csrf_field() ?>
        <!-- 1. General Info -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 space-y-4">
            <h3 class="font-bold text-gray-800 text-base border-b pb-2 flex items-center gap-2">
                <i class="fa-solid fa-info-circle text-orange-600"></i> সাধারণ তথ্য (General Info)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2"><label for="prod_name" class="block text-xs font-bold text-gray-700 uppercase mb-1">প্রোডাক্টের নাম <span class="text-red-500">*</span></label><input type="text" id="prod_name" name="name" value="<?= htmlspecialchars($product['name'] ?? '') ?>" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-orange-500 text-sm font-medium"></div>
                <div><label for="prod_sku" class="block text-xs font-bold text-gray-700 uppercase mb-1">SKU কোড</label><input type="text" id="prod_sku" name="sku" value="<?= htmlspecialchars($product['sku'] ?? 'SKU-' . rand(1000, 9999)) ?>" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-orange-500 text-sm"></div>
                <div><label for="prod_badge" class="block text-xs font-bold text-gray-700 uppercase mb-1">ব্যাজ (Badge Tag)</label><input type="text" id="prod_badge" name="badge" placeholder="যেমন: বেস্ট সেলার, ১০০% খাঁটি, অফার" value="<?= htmlspecialchars($product['badge'] ?? '') ?>" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-orange-500 text-sm"></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div><label for="prod_category_id" class="block text-xs font-bold text-gray-700 uppercase mb-1">ক্যাটাগরি</label><select id="prod_category_id" name="category_id" class="w-full px-3 py-2 border rounded-xl focus:ring-2 focus:ring-orange-500 text-sm bg-white"><option value="">-- ক্যাটাগরি বেছে নিন --</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ((int)($product['category_id'] ?? 0) === (int)$c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?></select></div>
                <div><label for="prod_subcategory_id" class="block text-xs font-bold text-gray-700 uppercase mb-1">সাব-ক্যাটাগরি</label><select id="prod_subcategory_id" name="subcategory_id" class="w-full px-3 py-2 border rounded-xl focus:ring-2 focus:ring-orange-500 text-sm bg-white"><option value="">-- সাব-ক্যাটাগরি (ঐচ্ছিক) --</option><?php foreach ($subcategories as $sc): ?><option value="<?= (int)$sc['id'] ?>" <?= ((int)($product['subcategory_id'] ?? 0) === (int)$sc['id']) ? 'selected' : '' ?>><?= htmlspecialchars($sc['name']) ?> (<?= htmlspecialchars($sc['category_name']) ?>)</option><?php endforeach; ?></select></div>
                <div><label for="prod_brand_id" class="block text-xs font-bold text-gray-700 uppercase mb-1">ব্র্যান্ড</label><select id="prod_brand_id" name="brand_id" class="w-full px-3 py-2 border rounded-xl focus:ring-2 focus:ring-orange-500 text-sm bg-white"><option value="">-- ব্র্যান্ড (ঐচ্ছিক) --</option><?php foreach ($brands as $b): ?><option value="<?= (int)$b['id'] ?>" <?= ((int)($product['brand_id'] ?? 0) === (int)$b['id']) ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?></select></div>
            </div>
        </div>

        <!-- 2. Pricing & Stock -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 space-y-4">
            <h3 class="font-bold text-gray-800 text-base border-b pb-2 flex items-center gap-2">
                <i class="fa-solid fa-bangladeshi-taka-sign text-orange-600"></i> মূল্য ও স্টক (Pricing & Stock)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div><label for="prod_regular_price" class="block text-xs font-bold text-gray-700 uppercase mb-1">রেগুলার মূল্য (৳) <span class="text-red-500">*</span></label><input type="number" step="0.01" id="prod_regular_price" name="regular_price" value="<?= htmlspecialchars((string)($product['regular_price'] ?? '')) ?>" required class="w-full px-4 py-2 border rounded-xl text-sm font-bold text-gray-800"></div>
                <div><label for="prod_sale_price" class="block text-xs font-bold text-gray-700 uppercase mb-1">বিক্রয় মূল্য / অফার (৳)</label><input type="number" step="0.01" id="prod_sale_price" name="sale_price" placeholder="যেমন: 850" value="<?= htmlspecialchars((string)($product['sale_price'] ?? '')) ?>" class="w-full px-4 py-2 border rounded-xl text-sm font-bold text-rose-600"></div>
                <div><label for="prod_stock_quantity" class="block text-xs font-bold text-gray-700 uppercase mb-1">স্টক পরিমাণ</label><input type="number" id="prod_stock_quantity" name="stock_quantity" value="<?= htmlspecialchars((string)($product['stock_quantity'] ?? 100)) ?>" class="w-full px-4 py-2 border rounded-xl text-sm font-semibold"></div>
                <div class="flex items-center pt-6"><label class="inline-flex items-center gap-2 cursor-pointer"><input type="checkbox" name="is_flash_sale" value="1" <?= !empty($product['is_flash_sale']) ? 'checked' : '' ?> class="w-4 h-4 text-orange-600 rounded"><span class="text-sm font-bold text-rose-600">⚡ ফ্ল্যাশ সেলে অন্তর্ভুক্ত</span></label></div>
            </div>
        </div>

        <!-- 3. Thumbnail & Description -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 space-y-4">
            <h3 class="font-bold text-gray-800 text-base border-b pb-2 flex items-center justify-between">
                <span class="flex items-center gap-2"><i class="fa-solid fa-image text-orange-600"></i> ছবি ও বিবরণ</span>
                <a href="media.php" target="_blank" class="text-xs font-semibold text-orange-600 hover:underline"><i class="fa-solid fa-photo-film"></i> মিডিয়া লাইব্রেরি ব্রাউজ করুন</a>
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-2 space-y-3">
                    <div><label for="thumbInput" class="block text-xs font-bold text-gray-700 uppercase mb-1">প্রাইমারি ছবি URL</label><input type="text" id="thumbInput" name="thumbnail_url" placeholder="https://..." value="<?= htmlspecialchars($product['thumbnail_url'] ?? '') ?>" oninput="document.getElementById('thumbPreview').src = this.value || 'https://placehold.co/120x120?text=Preview'" class="w-full px-4 py-2 border rounded-xl text-sm"></div>
                    <div><label for="prod_short_description" class="block text-xs font-bold text-gray-700 uppercase mb-1">সংক্ষিপ্ত বিবরণ</label><textarea id="prod_short_description" name="short_description" rows="2" class="w-full px-4 py-2 border rounded-xl text-sm"><?= htmlspecialchars($product['short_description'] ?? '') ?></textarea></div>
                </div>
                <div class="flex flex-col items-center justify-center p-3 border rounded-xl bg-gray-50 text-center"><img id="thumbPreview" src="<?= htmlspecialchars($product['thumbnail_url'] ?? 'https://placehold.co/120x120?text=Preview') ?>" class="w-24 h-24 object-cover rounded-lg border shadow-sm mb-2" alt=""><span class="text-xs text-gray-400">ছবির প্রিভিউ</span></div>
            </div>
            <div>
                <label for="prod_description" class="block text-xs font-bold text-gray-700 uppercase mb-1">বিস্তারিত বিবরণ (Description)</label>
                <textarea id="prod_description" name="description" rows="3" class="w-full px-4 py-2 border rounded-xl text-sm"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
            </div>
        </div>

        <!-- 4. Variants System -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 space-y-4">
            <div class="flex items-center justify-between border-b pb-2">
                <h3 class="font-bold text-gray-800 text-base flex items-center gap-2"><i class="fa-solid fa-swatchbook text-orange-600"></i> ভেরিয়েন্ট (কালার, সাইজ, ওজন)</h3>
                <button type="button" onclick="addVariantRow()" class="px-3 py-1 bg-orange-50 hover:bg-orange-100 text-orange-700 font-bold text-xs rounded-lg border border-orange-200 transition cursor-pointer">+ ভেরিয়েন্ট যোগ করুন</button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" id="variantTable">
                    <thead class="text-xs font-bold text-gray-500 uppercase bg-gray-50">
                        <tr><th class="p-2">টাইপ</th><th class="p-2">ভেরিয়েন্টের নাম</th><th class="p-2">অতিরিক্ত মূল্য (+/- ৳)</th><th class="p-2">স্টক</th><th class="p-2 text-center">অ্যাকশন</th></tr>
                    </thead>
                    <tbody id="variantContainer" class="divide-y divide-gray-100">
                        <?php if (!empty($variants)): ?>
                            <?php foreach ($variants as $v): $vt = $v['variant_type'] ?? ''; ?>
                                <tr>
                                    <td class="p-2"><select name="variant_types[]" aria-label="ভেরিয়েন্ট টাইপ" class="border rounded p-1 text-xs"><?php foreach (['color' => 'Color', 'size' => 'Size', 'weight' => 'Weight', 'custom' => 'Custom'] as $k => $lbl): ?><option value="<?= $k ?>" <?= $vt === $k ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?></select></td>
                                    <td class="p-2"><input type="text" name="variant_names[]" value="<?= htmlspecialchars($v['variant_name']) ?>" aria-label="ভেরিয়েন্টের নাম" class="border rounded px-2 py-1 text-xs w-full"></td>
                                    <td class="p-2"><input type="number" step="0.01" name="variant_prices[]" value="<?= (float)($v['additional_price'] ?? 0) ?>" aria-label="অতিরিক্ত মূল্য" class="border rounded px-2 py-1 text-xs w-24"></td>
                                    <td class="p-2"><input type="number" name="variant_stocks[]" value="<?= (int)($v['stock_quantity'] ?? 0) ?>" aria-label="ভেরিয়েন্ট স্টক পরিমাণ" class="border rounded px-2 py-1 text-xs w-20"></td>
                                    <td class="p-2 text-center"><button type="button" onclick="this.closest('tr').remove()" class="text-red-500 hover:text-red-700 text-xs cursor-pointer"><i class="fa-solid fa-trash-can"></i></button></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-gray-400">টিপস: যদি কালার বা সাইজ ভিত্তিক অপশন থাকে, তবে এখানে যুক্ত করুন। স্টোরফ্রন্টে ক্রেতা তা সিলেক্ট করতে পারবে।</p>
        </div>

        <!-- 5. Status & Submit -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <label for="prod_status" class="text-xs font-bold text-gray-700 uppercase">স্ট্যাটাস:</label>
                <select id="prod_status" name="status" aria-label="প্রোডাক্ট স্ট্যাটাস" class="px-3 py-1.5 border rounded-lg text-sm bg-white font-medium">
                    <option value="Published" <?= ($product['status'] ?? '') === 'Published' ? 'selected' : '' ?>>✓ Published (লাইভ)</option>
                    <option value="Draft" <?= ($product['status'] ?? '') === 'Draft' ? 'selected' : '' ?>>Draft (খসড়া)</option>
                </select>
            </div>
                    <option value="Published" <?= ($product['status'] ?? '') === 'Published' ? 'selected' : '' ?>>✓ Published (লাইভ)</option>
                    <option value="Draft" <?= ($product['status'] ?? '') === 'Draft' ? 'selected' : '' ?>>Draft (খসড়া)</option>
                </select>
            </div>
            <div class="flex items-center gap-3">
                <a href="website_products.php" class="px-5 py-2.5 text-sm text-gray-600 hover:text-gray-900 font-semibold">বাতিল</a>
                <button type="submit" class="px-8 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl font-bold text-sm shadow-lg transition cursor-pointer">
                    <?= $isEdit ? 'সংরক্ষণ করুন (Save Changes)' : 'প্রোডাক্ট পাবলিশ করুন' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function addVariantRow() {
    const tr = document.createElement('tr');
    tr.innerHTML = `<td class="p-2"><select name="variant_types[]" aria-label="ভেরিয়েন্ট টাইপ" class="border rounded p-1 text-xs"><option value="color">Color</option><option value="size">Size</option><option value="weight">Weight</option><option value="custom">Custom</option></select></td><td class="p-2"><input type="text" name="variant_names[]" placeholder="যেমন: নীল বা L" aria-label="ভেরিয়েন্টের নাম" class="border rounded px-2 py-1 text-xs w-full"></td><td class="p-2"><input type="number" step="0.01" name="variant_prices[]" value="0" aria-label="অতিরিক্ত মূল্য" class="border rounded px-2 py-1 text-xs w-24"></td><td class="p-2"><input type="number" name="variant_stocks[]" value="50" aria-label="ভেরিয়েন্ট স্টক পরিমাণ" class="border rounded px-2 py-1 text-xs w-20"></td><td class="p-2 text-center"><button type="button" onclick="this.closest('tr').remove()" class="text-red-500 hover:text-red-700 text-xs cursor-pointer"><i class="fa-solid fa-trash-can"></i></button></td>`;
    document.getElementById('variantContainer').appendChild(tr);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
