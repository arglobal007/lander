<?php
declare(strict_types=1);

/**
 * Products Table View Component
 * Renders luxury header, notifications, and Dual-View (mobile cards + desktop table).
 *
 * FAANG Modular Architecture - khajurabazar.store
 * Line limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 */
?>

<div class="space-y-5 max-w-7xl mx-auto pb-20 sm:pb-12">
    <!-- 1. Clean White & Orange Header Banner -->
    <div class="relative overflow-hidden rounded-2xl bg-white border border-orange-200 p-4 sm:p-6 text-slate-900 shadow-sm">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center font-black text-xl shadow-md shadow-orange-500/20 shrink-0">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-lg sm:text-2xl font-black tracking-tight text-slate-900">প্রোডাক্ট ও ইনভেন্টরি ক্যাটালগ</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 uppercase tracking-wider whitespace-nowrap shrink-0"><?= htmlspecialchars($storeName ?? 'Misty Rani Shop') ?></span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5 font-medium">ইনভেন্টরি, সাইজ/ভ্যারিয়েন্ট, মূল্য এবং ল্যান্ডিং পেজের স্টক ম্যানেজমেন্ট</p>
                </div>
            </div>
            <?php if (!empty($isProductOwner)): ?>
            <div class="shrink-0">
                <button id="addProductBtn"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 px-4 py-2.5 text-xs font-bold text-white shadow-md transition active:scale-95 focus:outline-none cursor-pointer whitespace-nowrap shrink-0">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>নতুন প্রোডাক্ট যুক্ত করুন</span>
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-800 shadow-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span><?php echo nl2br(htmlspecialchars((string)$successMessage, ENT_QUOTES, 'UTF-8')); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($warningMessage)): ?>
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-bold text-amber-800 shadow-xs flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-amber-600 text-sm"></i>
            <span><?php echo nl2br(htmlspecialchars((string)$warningMessage, ENT_QUOTES, 'UTF-8')); ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800 shadow-xs flex items-center gap-2">
            <i class="fa-solid fa-circle-xmark text-rose-600 text-sm"></i>
            <span><?php echo nl2br(htmlspecialchars((string)$errorMessage, ENT_QUOTES, 'UTF-8')); ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($products)): ?>
        <div class="rounded-2xl bg-white border border-slate-200 p-12 text-center text-sm text-slate-500 shadow-xs">
            <i class="fa-solid fa-box-open text-3xl text-slate-300 mb-2 block"></i>
            কোনো প্রোডাক্ট পাওয়া যায়নি। নতুন প্রোডাক্ট যোগ করতে "নতুন প্রোডাক্ট যুক্ত করুন" বাটনে ক্লিক করুন।
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-3 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
            <div class="relative flex-1 min-w-0">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" id="productSearchInput" placeholder="প্রোডাক্টের নাম, SKU বা ক্যাটাগরি দিয়ে খুঁজুন..." class="w-full pl-9 pr-3 py-2 text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select id="productCategoryFilter" aria-label="ক্যাটাগরি ফিল্টার" class="text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 focus:outline-none focus:border-orange-500">
                    <option value="">সকল ক্যাটাগরি</option>
                    <option value="__unassigned">ক্যাটাগরি নেই ⚠️</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="productStatusFilter" aria-label="স্ট্যাটাস ফিল্টার" class="text-xs font-bold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 focus:outline-none focus:border-orange-500">
                    <option value="">সকল স্ট্যাটাস</option>
                    <?php foreach ($productStatuses as $stKey => $stLabel): ?>
                        <option value="<?= htmlspecialchars($stKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                <span id="productSearchCount" class="text-[11px] font-bold text-slate-500 whitespace-nowrap shrink-0 px-1">মোট <?= count($products) ?>টি প্রোডাক্ট</span>
            </div>
        </div>
        <?php $catHealth = lander_category_health($products); if ($catHealth['unassigned'] > 0 || $catHealth['toys_non_toy'] > 0): ?>
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-bold text-amber-900">
            📂 ক্যাটাগরি গোছানো বাকি:
            <?php if ($catHealth['unassigned'] > 0): ?><?= (int)$catHealth['unassigned'] ?>টি প্রোডাক্টের ক্যাটাগরি নেই। <?php endif; ?>
            <?php if ($catHealth['toys_non_toy'] > 0): ?><?= (int)$catHealth['toys_non_toy'] ?>টি non-toy প্রোডাক্ট “Toys” ক্যাটাগরিতে আছে। <?php endif; ?>
            প্রতিটা প্রোডাক্টে এডিট বাটনে সঠিক ক্যাটাগরি বসান — নাম দেখে প্রস্তাবিত ক্যাটাগরি কার্ডে দেখানো হয়েছে।
            <?php if ($catHealth['unlimited'] > 0): ?>(<?= (int)$catHealth['unlimited'] ?>টি প্রোডাক্টে আনলিমিটেড স্টক ∞)<?php endif; ?>
        </div>
        <?php endif; ?>
        <!-- 2. Dual-View: Mobile & Tablet Product Cards Container (block lg:hidden) -->
        <div id="productCardsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:hidden gap-3">
            <?php foreach ($products as $product):
                $imageUrl = lander_product_image_url($product['image_url'] ?? null) ?? '';
                $normalizedImageValue = lander_normalize_product_image_path($product['image_url'] ?? null, $uploadPrefix);
                $imgPath = ltrim((string)parse_url($imageUrl, PHP_URL_PATH), '/');
                if ($imageUrl === '' || ($imgPath !== '' && str_starts_with($imgPath, 'storage/') && !file_exists(__DIR__ . '/../../../' . $imgPath))) {
                    $imageUrl = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 80 80' fill='%23f1f5f9'%3E%3Crect width='80' height='80' fill='%23f1f5f9'/%3E%3Ctext x='50%25' y='52%25' dominant-baseline='middle' text-anchor='middle' fill='%2394a3b8' font-size='11' font-weight='bold' font-family='sans-serif'%3EProduct%3C/text%3E%3C/svg%3E";
                }
                $dataImageValue = $normalizedImageValue ?? ($product['image_url'] ?? '');
                $status = $product['status'] ?? 'Draft';
                $badgeClass = $statusBadges[$status] ?? 'bg-amber-100 text-amber-800';
                $prodSizesText = baby_katha_size_options_to_text($product['size_options'] ?? '');
                $prodSizesClean = trim(preg_replace('/\s*[\r\n]+\s*/', ', ', $prodSizesText));
                $prodPriceFmt = lander_format_price((float)$product['price'], $currencyCode);
                $prodStockQty = (int)$product['stock_quantity'];
                $prodStockLabel = lander_stock_label($prodStockQty);
                $prodStockClass = $prodStockQty > 0 ? "text-emerald-700 bg-emerald-50 border-emerald-200" : "text-rose-700 bg-rose-50 border-rose-200";
                $prodCategory = !empty($product['category_name']) ? $product['category_name'] : 'ক্যাটাগরি নেই ⚠️';
                $prodSuggestedCat = lander_suggest_category_name((string)$product['name']);
                $prodDesc = trim(strip_tags((string)($product['description'] ?? '')));

                $copyLines = [
                    "🛍️ প্রোডাক্ট: " . $product['name'],
                    "💰 বিক্রয় মূল্য: " . $prodPriceFmt,
                    "📦 SKU: " . $product['sku'],
                    "📂 ক্যাটাগরি: " . $prodCategory,
                    "📊 স্টক: " . $prodStockLabel,
                ];
                if ($prodSizesClean !== '') $copyLines[] = "📏 সাইজ/ভ্যারিয়েন্ট: " . $prodSizesClean;
                if ($prodDesc !== '') $copyLines[] = "📝 বিবরণ: " . $prodDesc;
                $copyLines[] = "🚚 ক্যাশ অন ডেলিভারি (পণ্য দেখে মূল্য পরিশোধ) সুবিধা রয়েছে।";
                $productCopyText = implode("\n", $copyLines);
            ?>
                <div class="product-card-item bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3 overflow-hidden" data-category-id="<?= $product['category_id'] !== null ? (int)$product['category_id'] : '' ?>" data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="flex items-start gap-3">
                        <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                            <img src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                 alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                 onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 80 80\' fill=\'%23f1f5f9\'%3E%3Crect width=\'80\' height=\'80\' fill=\'%23f1f5f9\'/%3E%3Ctext x=\'50%25\' y=\'52%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%2394a3b8\' font-size=\'11\' font-weight=\'bold\' font-family=\'sans-serif\'%3EProduct%3C/text%3E%3C/svg%3E';"
                                 class="h-full w-full object-cover">
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-xs text-slate-900 leading-snug line-clamp-2"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <div class="flex items-center gap-1.5 mt-1">
                                <span class="font-mono text-[10px] text-slate-400 font-bold">SKU: <?php echo htmlspecialchars($product['sku'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="text-[10px] px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-semibold truncate max-w-[100px]"><?php echo htmlspecialchars($prodCategory, ENT_QUOTES, 'UTF-8'); ?></span><?php if ($prodSuggestedCat && mb_strpos($prodCategory, $prodSuggestedCat) === false): ?><span class="text-[10px] px-1.5 py-0.2 rounded bg-amber-100 text-amber-800 font-bold truncate max-w-[130px]" title="নাম দেখে প্রস্তাবিত ক্যাটাগরি">প্রস্তাব: <?= htmlspecialchars($prodSuggestedCat, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                            </div>
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-sm font-black text-slate-900"><?php echo htmlspecialchars($prodPriceFmt, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?php echo $prodStockClass; ?>"><?php echo $prodStockLabel; ?></span>
                            </div>
                        </div>
                    </div>

                    <?php
                    $displaySizes = trim(preg_replace('/https?:\/\/\S+/i', '', $prodSizesClean), " ,|");
                    if ($displaySizes !== ''): ?>
                        <div class="text-[11px] text-slate-600 bg-slate-50 p-2 rounded-xl border border-slate-100 break-words line-clamp-2">
                            <span class="font-bold text-slate-500">সাইজ:</span> <?php echo htmlspecialchars($displaySizes, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php elseif ($prodSizesClean !== ''): ?>
                        <div class="text-[11px] text-slate-500 bg-slate-50 p-2 rounded-xl border border-slate-100">
                            <i class="fa-solid fa-images text-orange-500 mr-1"></i> মিডিয়া / ভ্যারিয়েন্ট সংযুক্ত
                        </div>
                    <?php endif; ?>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold <?php echo $badgeClass; ?>">
                            <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button"
                                    class="copy-product-btn inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold border border-emerald-200 transition active:scale-95 cursor-pointer"
                                    data-copy="<?php echo htmlspecialchars($productCopyText, ENT_QUOTES, 'UTF-8'); ?>"
                                    onclick="window.copyToClipboard(this.dataset.copy, this, event)"
                                    title="প্রোডাক্টের বিবরণ কপি">
                                <i class="fa-regular fa-copy text-xs text-emerald-600"></i> <span>কপি</span>
                            </button>
                            <?php if (!empty($isProductOwner)): ?>
                            <button type="button"
                                    class="edit-product-btn px-2.5 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold border border-orange-200 transition active:scale-95 cursor-pointer"
                                    data-id="<?php echo (int)$product['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-sku="<?php echo htmlspecialchars($product['sku'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-category="<?php echo $product['category_id'] !== null ? (int)$product['category_id'] : ''; ?>"
                                    data-description="<?php echo htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    data-price="<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>"
                                    data-stock="<?php echo htmlspecialchars((string)(int)$product['stock_quantity'], ENT_QUOTES, 'UTF-8'); ?>"
                                    data-status="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-image="<?php echo htmlspecialchars($dataImageValue, ENT_QUOTES, 'UTF-8'); ?>"
                                    data-sizes="<?php echo htmlspecialchars($prodSizesText, ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="fa-solid fa-pen-to-square text-orange-600 mr-0.5"></i> এডিট
                            </button>
                            <button type="button"
                                    class="delete-product-btn px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-800 text-xs font-bold border border-rose-200 transition active:scale-95 cursor-pointer"
                                    data-id="<?php echo (int)$product['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                <i class="fa-solid fa-trash text-rose-600"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 3. Dual-View: Desktop Table Container (hidden lg:block) -->
        <div class="hidden lg:block rounded-2xl bg-white border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200 text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 uppercase font-black tracking-wider text-[10.5px]">
                    <tr>
                        <th scope="col" class="px-2 py-2.5">ছবি</th>
                        <th scope="col" class="px-2 py-2.5">নাম ও SKU</th>
                        <th scope="col" class="px-2 py-2.5">ক্যাটাগরি</th>
                        <th scope="col" class="px-2 py-2.5">বিক্রয় মূল্য</th>
                        <th scope="col" class="px-2 py-2.5">স্টক</th>
                        <th scope="col" class="px-2 py-2.5">স্ট্যাটাস</th>
                        <th scope="col" class="px-2 py-2.5 text-right">অ্যাকশন</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                    <?php foreach ($products as $product):
                        $imageUrl = lander_product_image_url($product['image_url'] ?? null) ?? '';
                        $normalizedImageValue = lander_normalize_product_image_path($product['image_url'] ?? null, $uploadPrefix);
                        $imgPath = ltrim((string)parse_url($imageUrl, PHP_URL_PATH), '/');
                        if ($imageUrl === '' || ($imgPath !== '' && str_starts_with($imgPath, 'storage/') && !file_exists(__DIR__ . '/../../../' . $imgPath))) {
                            $imageUrl = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 80 80' fill='%23f1f5f9'%3E%3Crect width='80' height='80' fill='%23f1f5f9'/%3E%3Ctext x='50%25' y='52%25' dominant-baseline='middle' text-anchor='middle' fill='%2394a3b8' font-size='11' font-weight='bold' font-family='sans-serif'%3EProduct%3C/text%3E%3C/svg%3E";
                        }
                        $dataImageValue = $normalizedImageValue ?? ($product['image_url'] ?? '');
                        $status = $product['status'] ?? 'Draft';
                        $badgeClass = $statusBadges[$status] ?? 'bg-amber-100 text-amber-800';
                        $prodSizesText = baby_katha_size_options_to_text($product['size_options'] ?? '');
                        $prodSizesClean = trim(preg_replace('/\s*[\r\n]+\s*/', ', ', $prodSizesText));
                        $prodPriceFmt = lander_format_price((float)$product['price'], $currencyCode);
                        $prodStockQty = (int)$product['stock_quantity'];
                        $prodStockLabel = lander_stock_label($prodStockQty);
                        $prodStockClass = $prodStockQty > 0 ? "text-emerald-700 bg-emerald-50 border-emerald-200" : "text-rose-700 bg-rose-50 border-rose-200";
                        $prodCategory = !empty($product['category_name']) ? $product['category_name'] : 'ক্যাটাগরি নেই ⚠️';
                $prodSuggestedCat = lander_suggest_category_name((string)$product['name']);
                        $prodDesc = trim(strip_tags((string)($product['description'] ?? '')));

                        $copyLines = [
                            "🛍️ প্রোডাক্ট: " . $product['name'],
                            "💰 বিক্রয় মূল্য: " . $prodPriceFmt,
                            "📦 SKU: " . $product['sku'],
                            "📂 ক্যাটাগরি: " . $prodCategory,
                            "📊 স্টক: " . $prodStockLabel,
                        ];
                        if ($prodSizesClean !== '') $copyLines[] = "📏 সাইজ/ভ্যারিয়েন্ট: " . $prodSizesClean;
                        if ($prodDesc !== '') $copyLines[] = "📝 বিবরণ: " . $prodDesc;
                        $copyLines[] = "🚚 ক্যাশ অন ডেলিভারি (পণ্য দেখে মূল্য পরিশোধ) সুবিধা রয়েছে।";
                        $productCopyText = implode("\n", $copyLines);
                    ?>
                        <tr class="product-table-row hover:bg-orange-50/30 transition" data-category-id="<?= $product['category_id'] !== null ? (int)$product['category_id'] : '' ?>" data-status="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>">
                            <td class="px-2 py-2.5">
                                <div class="h-10 w-10 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 shrink-0">
                                    <img src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                         onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 80 80\' fill=\'%23f1f5f9\'%3E%3Crect width=\'80\' height=\'80\' fill=\'%23f1f5f9\'/%3E%3Ctext x=\'50%25\' y=\'52%25\' dominant-baseline=\'middle\' text-anchor=\'middle\' fill=\'%2394a3b8\' font-size=\'11\' font-weight=\'bold\' font-family=\'sans-serif\'%3EProduct%3C/text%3E%3C/svg%3E';"
                                         class="h-full w-full object-cover">
                                </div>
                            </td>
                            <td class="px-1.5 py-2.5">
                                <div class="font-bold text-slate-900 truncate" style="max-width: 145px;" title="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-[10px] font-mono text-slate-400 font-semibold truncate" style="max-width: 145px;">SKU: <?php echo htmlspecialchars($product['sku'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td class="px-1.5 py-2.5 text-slate-700 font-medium">
                                <span class="inline-block px-1.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold truncate" style="max-width: 85px;" title="<?php echo htmlspecialchars($prodCategory, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($prodCategory, ENT_QUOTES, 'UTF-8'); ?></span><?php if ($prodSuggestedCat && mb_strpos($prodCategory, $prodSuggestedCat) === false): ?><span class="block text-[9px] font-bold text-amber-700 mt-0.5" title="নাম দেখে প্রস্তাবিত ক্যাটাগরি">প্রস্তাব: <?= htmlspecialchars($prodSuggestedCat, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                            </td>
                            <td class="px-2 py-2.5 font-black text-slate-900 text-xs whitespace-nowrap">
                                <?php echo htmlspecialchars($prodPriceFmt, ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="px-2 py-2.5 whitespace-nowrap">
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold border whitespace-nowrap <?php echo $prodStockClass; ?>"><?php echo $prodStockLabel; ?></span>
                            </td>
                            <td class="px-2 py-2.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold <?php echo $badgeClass; ?>">
                                    <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td class="px-2 py-2.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" class="copy-product-btn inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[11px] font-bold border border-emerald-200 transition shadow-2xs active:scale-95 cursor-pointer" data-copy="<?php echo htmlspecialchars($productCopyText, ENT_QUOTES, 'UTF-8'); ?>" onclick="window.copyToClipboard(this.dataset.copy, this, event)" title="প্রোডাক্টের বিবরণ কপি">
                                        <i class="fa-regular fa-copy text-[11px] text-emerald-600"></i> <span>কপি</span>
                                    </button>
                                    <?php if (!empty($isProductOwner)): ?>
                                    <button type="button" class="edit-product-btn px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-800 text-xs font-bold border border-orange-200 transition active:scale-95 cursor-pointer" data-id="<?php echo (int)$product['id']; ?>" data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" data-sku="<?php echo htmlspecialchars($product['sku'], ENT_QUOTES, 'UTF-8'); ?>" data-category="<?php echo $product['category_id'] !== null ? (int)$product['category_id'] : ''; ?>" data-description="<?php echo htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" data-price="<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>" data-stock="<?php echo htmlspecialchars((string)(int)$product['stock_quantity'], ENT_QUOTES, 'UTF-8'); ?>" data-status="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>" data-image="<?php echo htmlspecialchars($dataImageValue, ENT_QUOTES, 'UTF-8'); ?>" data-sizes="<?php echo htmlspecialchars($prodSizesText, ENT_QUOTES, 'UTF-8'); ?>">এডিট</button>
                                    <button type="button" class="delete-product-btn px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-800 text-xs font-bold border border-rose-200 transition active:scale-95 cursor-pointer" data-id="<?php echo (int)$product['id']; ?>" data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-trash text-rose-600"></i></button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
