<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';


baby_katha_require_admin();

$pdo = baby_katha_db();

baby_katha_products_ensure_size_options_column($pdo);

$uploadDirectory = __DIR__ . '/../storage/uploads/products/';
$uploadPrefix = 'storage/uploads/products/';
if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0775, true);
}

$productStatuses = [
    'Published' => 'Published',
    'Draft' => 'Draft',
    'Archived' => 'Archived',
];

if (!function_exists('lander_normalize_product_image_path')) {
    function lander_normalize_product_image_path(?string $path, string $relativePrefix): ?string
    {
        if ($path === null) {
            return null;
        }

        $clean = trim($path);
        if ($clean === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $clean)) {
            $base = rtrim(BASE_URL, '/');
            if (strpos($clean, $base) === 0) {
                $clean = ltrim(substr($clean, strlen($base)), '/');
            } else {
                return null;
            }
        }

        $clean = ltrim($clean, '/');
        if (strpos($clean, $relativePrefix) !== 0) {
            return null;
        }

        return $clean;
    }
}

if (!function_exists('lander_delete_product_image_file')) {
    function lander_delete_product_image_file(?string $path, string $uploadDir, string $relativePrefix): void
    {
        $normalized = lander_normalize_product_image_path($path, $relativePrefix);
        if ($normalized === null) {
            return;
        }

        $filename = substr($normalized, strlen($relativePrefix));
        if ($filename === '' || strpos($filename, '..') !== false) {
            return;
        }

        $fullPath = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

if (!function_exists('lander_store_product_image_file')) {
    function lander_store_product_image_file(array $file, string $uploadDir, string $relativePrefix, ?string $previousPath = null): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $previousPath ?? '';
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Image upload failed. Please try again.');
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new RuntimeException('Image must be smaller than 5MB.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : null;
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mimeType ?? ''])) {
            throw new RuntimeException('Unsupported image format. Use JPG, PNG, GIF, or WEBP.');
        }

        $filename = uniqid('product_', true) . '.' . $allowed[$mimeType];
        $targetPath = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new RuntimeException('Unable to store uploaded image.');
        }

        if ($previousPath) {
            lander_delete_product_image_file($previousPath, $uploadDir, $relativePrefix);
        }

        return $relativePrefix . $filename;
    }
}

if (!function_exists('lander_product_image_url')) {
    function lander_product_image_url(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $clean = trim((string)$path);
        if ($clean === '') {
            return null;
        }

        $normalizedClean = str_replace('\\', '/', $clean);
        if (preg_match('#^https?://#i', $normalizedClean)) {
            return $normalizedClean;
        }

        $uploadsPrefix = 'storage/uploads/products/';
        $uploadsPrefixLower = strtolower($uploadsPrefix);

        // When legacy data stored the absolute filesystem path, trim it down to a web path.
        static $projectRootNormalized = null;
        if ($projectRootNormalized === null) {
            $projectRoot = realpath(__DIR__ . '/..') ?: (__DIR__ . '/..');
            $projectRootNormalized = strtolower(str_replace('\\', '/', rtrim($projectRoot, '/')));
        }

        $candidateLower = strtolower($normalizedClean);
        if ($projectRootNormalized !== '' && strpos($candidateLower, $projectRootNormalized) === 0) {
            $normalizedClean = ltrim(substr($normalizedClean, strlen($projectRootNormalized)), '/');
            $candidateLower = strtolower($normalizedClean);
        }

        $pos = strpos($candidateLower, $uploadsPrefixLower);
        if ($pos !== false) {
            $normalizedClean = substr($normalizedClean, $pos);
        } elseif ($normalizedClean !== '') {
            // If only a filename (no slash) was stored, prefix it with the uploads directory.
            if (strpos($normalizedClean, '/') === false) {
                $normalizedClean = $uploadsPrefix . $normalizedClean;
            } else {
                $normalizedClean = $uploadsPrefix . ltrim($normalizedClean, '/');
            }
        }

        $normalizedClean = ltrim(str_replace('\\', '/', $normalizedClean), '/');
        if ($normalizedClean === '') {
            return null;
        }

        $segments = array_map(
            static fn(string $segment): string => rawurlencode($segment),
            array_filter(explode('/', $normalizedClean), static fn(string $segment): bool => $segment !== '')
        );

        if (empty($segments)) {
            return null;
        }

        return rtrim(BASE_URL, '/') . '/' . implode('/', $segments);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = baby_katha_array_string($_POST, 'action');

    if ($action === 'create_product' || $action === 'update_product') {
        $productIdRaw = $_POST['product_id'] ?? null;
        $productId = $action === 'update_product' && is_numeric($productIdRaw) ? (int)$productIdRaw : null;

        $name = baby_katha_array_string($_POST, 'name');
        $sku = baby_katha_array_string($_POST, 'sku');
        $categoryRaw = $_POST['category_id'] ?? null;
        $categoryId = is_numeric($categoryRaw) ? (int)$categoryRaw : null;
        $description = baby_katha_array_string($_POST, 'description', '', false);
        $priceRaw = baby_katha_array_string($_POST, 'price');
        $stockRaw = baby_katha_array_string($_POST, 'stock_quantity');
        $status = baby_katha_array_string($_POST, 'status');
        $existingImage = baby_katha_array_string($_POST, 'existing_image', '', false);
        $sizeOptionsRaw = baby_katha_array_string($_POST, 'size_options_raw', '', false);
        $normalizedSizeOptions = baby_katha_parse_size_options_input($sizeOptionsRaw);
        $sizeOptionsJson = !empty($normalizedSizeOptions)
            ? json_encode($normalizedSizeOptions, JSON_UNESCAPED_UNICODE)
            : null;

        $errors = [];
        if ($name === '') {
            $errors[] = 'Product name is required.';
        }
        if ($sku === '') {
            $errors[] = 'SKU is required.';
        }

        $price = is_numeric($priceRaw) ? (float)$priceRaw : null;
        if ($price === null || $price < 0) {
            $errors[] = 'Price must be a non-negative number.';
        }

        $stock = is_numeric($stockRaw) ? (int)$stockRaw : null;
        if ($stock === null || $stock < 0) {
            $errors[] = 'Stock quantity must be zero or greater.';
        }

        if (!isset($productStatuses[$status])) {
            $errors[] = 'Please choose a valid status.';
        }

        if ($categoryId !== null && $categoryId > 0) {
            $categoryCheckStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE id = :id');
            $categoryCheckStmt->execute(['id' => $categoryId]);
            if ((int)$categoryCheckStmt->fetchColumn() === 0) {
                $errors[] = 'Selected category does not exist.';
            }
        } else {
            $categoryId = null;
        }

        if (!empty($errors)) {
            baby_katha_set_flash('error', implode(' ', $errors));
            baby_katha_redirect('admin/products.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            $skuSql = 'SELECT COUNT(*) FROM products WHERE sku = :sku';
            $skuParams = ['sku' => $sku];
            if ($productId) {
                $skuSql .= ' AND id <> :id';
                $skuParams['id'] = $productId;
            }
            $skuStmt = $pdo->prepare($skuSql);
            $skuStmt->execute($skuParams);
            if ((int)$skuStmt->fetchColumn() > 0) {
                throw new RuntimeException('SKU must be unique.');
            }

            $imagePath = $existingImage !== '' ? $existingImage : null;
            if (!empty($_FILES['image']['name'])) {
                $imagePath = lander_store_product_image_file($_FILES['image'], $uploadDirectory, $uploadPrefix, $imagePath);
            }

            if ($productId) {
                $updateStmt = $pdo->prepare(
                    'UPDATE products
                     SET name = :name,
                         sku = :sku,
                         category_id = :category_id,
                         description = :description,
                         price = :price,
                         stock_quantity = :stock_quantity,
                         status = :status,
                         size_options = :size_options,
                         image_url = :image_url,
                         updated_at = NOW()
                     WHERE id = :id'
                );
                $updateStmt->execute([
                    'name' => $name,
                    'sku' => $sku,
                    'category_id' => $categoryId,
                    'description' => $description,
                    'price' => $price,
                    'stock_quantity' => $stock,
                    'status' => $status,
                    'size_options' => $sizeOptionsJson,
                    'image_url' => $imagePath,
                    'id' => $productId,
                ]);
                $message = 'Product updated successfully.';
            } else {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO products (name, sku, category_id, description, price, stock_quantity, status, image_url, size_options, created_at, updated_at)
                     VALUES (:name, :sku, :category_id, :description, :price, :stock_quantity, :status, :image_url, :size_options, NOW(), NOW())'
                );
                $insertStmt->execute([
                    'name' => $name,
                    'sku' => $sku,
                    'category_id' => $categoryId,
                    'description' => $description,
                    'price' => $price,
                    'stock_quantity' => $stock,
                    'status' => $status,
                    'image_url' => $imagePath,
                    'size_options' => $sizeOptionsJson,
                ]);
                $message = 'Product created successfully.';
            }

            $pdo->commit();
            baby_katha_set_flash('products', $message, 'success');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            baby_katha_set_flash('products', 'Unable to save product: ' . $e->getMessage(), 'error');
        }

        baby_katha_redirect('admin/products.php');
        exit;
    }

    if ($action === 'delete_product') {
        $productIdRaw = $_POST['product_id'] ?? null;
        $productId = is_numeric($productIdRaw) ? (int)$productIdRaw : 0;
        if ($productId <= 0) {
            baby_katha_set_flash('products', 'Invalid product selection.', 'error');
            baby_katha_redirect('admin/products.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            $imageStmt = $pdo->prepare('SELECT image_url FROM products WHERE id = :id AND deleted_at IS NULL');
            $imageStmt->execute(['id' => $productId]);
            $currentImage = $imageStmt->fetchColumn();
            if ($currentImage !== false) {
                $deleteStmt = $pdo->prepare('UPDATE products SET deleted_at = NOW() WHERE id = :id AND deleted_at IS NULL');
                $deleteStmt->execute(['id' => $productId]);
                if ($deleteStmt->rowCount() > 0) {
                    $pdo->commit();
                    baby_katha_set_flash('products', 'Product archived successfully.', 'success');
                } else {
                    $pdo->rollBack();
                    baby_katha_set_flash('products', 'Product was already archived.', 'warning');
                }
            } else {
                $pdo->rollBack();
                baby_katha_set_flash('products', 'Product not found.', 'error');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            baby_katha_set_flash('products', 'Unable to archive product: ' . $e->getMessage(), 'error');
        }

        baby_katha_redirect('admin/products.php');
        exit;
    }
}

$productsStmt = $pdo->query(
    'SELECT p.id,
            p.name,
            p.sku,
            p.description,
            p.price,
            p.stock_quantity,
            p.status,
            p.image_url,
            p.size_options,
            p.category_id,
            c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.deleted_at IS NULL
     ORDER BY p.created_at DESC'
);
$products = $productsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$categoriesStmt = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC');
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$normalizeFlash = static function ($payload): ?string {
    if (is_array($payload)) {
        return implode("\n", array_map(static fn($line) => (string)$line, $payload));
    }
    return $payload ? (string)$payload : null;
};

$successMessage = $normalizeFlash(baby_katha_get_flash('products', 'success'));
$errorMessage = $normalizeFlash(baby_katha_get_flash('products', 'error'));
$warningMessage = $normalizeFlash(baby_katha_get_flash('products', 'warning'));
$currencyCode = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'USD';

require_once __DIR__ . '/includes/header.php';

function lander_format_price(float $amount, string $currencyCode): string
{
    return sprintf('%s %s', $currencyCode, number_format($amount, 2, '.', ','));
}

$statusBadges = [
    'Published' => 'bg-green-100 text-green-800',
    'Draft' => 'bg-yellow-100 text-yellow-800',
    'Archived' => 'bg-gray-100 text-gray-600',
];
?>

<div class="p-6 space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Product Catalog</h1>
            <p class="text-sm text-gray-600">Manage inventory, pricing, and availability across all landing pages.</p>
        </div>
        <div>
            <button id="addProductBtn"
                    type="button"
                    class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <i class="fa-solid fa-box-open mr-2 text-xs"></i>
                Add New Product
            </button>
        </div>
    </div>

    <?php if ($successMessage): ?>
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <?php echo nl2br(htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8')); ?>
        </div>
    <?php endif; ?>

    <?php if ($warningMessage): ?>
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <?php echo nl2br(htmlspecialchars($warningMessage, ENT_QUOTES, 'UTF-8')); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <?php echo nl2br(htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8')); ?>
        </div>
    <?php endif; ?>

    <div class="rounded-2xl bg-white shadow">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Image</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Name &amp; SKU</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Category</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Price</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stock</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">
                            No products found. Use “Add New Product” to create your first listing.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $imageUrl = lander_product_image_url($product['image_url'] ?? null)
                            ?? 'https://via.placeholder.com/80x80.png?text=Product';
                        $normalizedImageValue = lander_normalize_product_image_path($product['image_url'] ?? null, $uploadPrefix);
                        $dataImageValue = $normalizedImageValue ?? ($product['image_url'] ?? '');
                        $status = $product['status'] ?? 'Draft';
                        $badgeClass = $statusBadges[$status] ?? $statusBadges['Draft'];
                        ?>
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-4">
                                <div class="h-16 w-16 overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                                    <img src="<?php echo htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                         class="h-full w-full object-cover">
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-900">
                                <div class="font-semibold"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></div>
                                <div class="text-xs text-gray-500">SKU: <?php echo htmlspecialchars($product['sku'], ENT_QUOTES, 'UTF-8'); ?></div>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-700">
                                <?php echo htmlspecialchars($product['category_name'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-900">
                                <?php echo htmlspecialchars(lander_format_price((float)$product['price'], $currencyCode), ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-900">
                                <?php echo (int)$product['stock_quantity']; ?>
                            </td>
                            <td class="px-4 py-4 text-sm">
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold <?php echo $badgeClass; ?>">
                                    <?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td class="px-4 py-4 text-right text-sm">
                                <div class="inline-flex gap-3">
                                    <button
                                        type="button"
                                        class="edit-product-btn text-indigo-600 hover:text-indigo-800 font-semibold"
                                        data-id="<?php echo (int)$product['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-sku="<?php echo htmlspecialchars($product['sku'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-category="<?php echo $product['category_id'] !== null ? (int)$product['category_id'] : ''; ?>"
                                        data-description="<?php echo htmlspecialchars($product['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                        data-price="<?php echo htmlspecialchars(number_format((float)$product['price'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>"
                                        data-stock="<?php echo htmlspecialchars((string)(int)$product['stock_quantity'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-status="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"
                                        data-image="<?php echo htmlspecialchars($dataImageValue, ENT_QUOTES, 'UTF-8'); ?>"
                                        data-sizes="<?php echo htmlspecialchars(baby_katha_size_options_to_text($product['size_options'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        class="delete-product-btn text-red-600 hover:text-red-800 font-semibold"
                                        data-id="<?php echo (int)$product['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                        Delete
                                    </button>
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

<div id="productModal" class="fixed inset-0 z-40 hidden items-center justify-center">
    <div class="absolute inset-0 bg-gray-900/60"></div>
    <div class="relative w-full max-w-3xl rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-start justify-between">
            <div>
                <h2 id="productModalTitle" class="text-xl font-semibold text-gray-900">Add New Product</h2>
                <p class="text-sm text-gray-500">Upload product details, pricing, and availability.</p>
            </div>
            <button type="button" class="product-modal-close text-gray-400 hover:text-gray-600">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="productForm" method="POST" enctype="multipart/form-data" class="mt-6 space-y-4">
            <input type="hidden" name="action" id="productAction" value="create_product">
            <input type="hidden" name="product_id" id="productId" value="">
            <input type="hidden" name="existing_image" id="existingImage" value="">

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="productName" class="text-sm font-medium text-gray-700">Product Name</label>
                    <input id="productName"
                           name="name"
                           type="text"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="productSku" class="text-sm font-medium text-gray-700">SKU</label>
                    <input id="productSku"
                           name="sku"
                           type="text"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="productCategory" class="text-sm font-medium text-gray-700">Category</label>
                    <select id="productCategory"
                            name="category_id"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Unassigned</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo (int)$category['id']; ?>">
                                <?php echo htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($categories)): ?>
                        <p class="mt-2 text-xs text-red-600">No categories found. Create categories first.</p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="productStatus" class="text-sm font-medium text-gray-700">Status</label>
                    <select id="productStatus"
                            name="status"
                            required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <?php foreach ($productStatuses as $statusKey => $statusLabel): ?>
                            <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label for="productDescription" class="text-sm font-medium text-gray-700">Description</label>
                <textarea id="productDescription"
                          name="description"
                          rows="4"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>
            </div>

            <div class="md:col-span-2">
                <label for="productSizes" class="text-sm font-medium text-gray-700">Size Options (one per line)</label>
                <textarea id="productSizes"
                          name="size_options_raw"
                          rows="4"
                          placeholder="0-3 Months | s&#10;3-15 Months | m&#10;15-36 Months | l"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>
                <p class="mt-1 text-xs text-gray-500">
                    Define each size on its own line using <strong>Label</strong> or <strong>Label | value</strong>. The value is optional and can be a short code like <code>m</code> or <code>l</code>.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="productPrice" class="text-sm font-medium text-gray-700">Price (<?php echo htmlspecialchars($currencyCode, ENT_QUOTES, 'UTF-8'); ?>)</label>
                    <input id="productPrice"
                           name="price"
                           type="number"
                           step="0.01"
                           min="0"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="productStock" class="text-sm font-medium text-gray-700">Stock Quantity</label>
                    <input id="productStock"
                           name="stock_quantity"
                           type="number"
                           min="0"
                           required
                           class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="text-sm font-medium text-gray-700" for="productImage">Product Image</label>
                    <input id="productImage"
                           name="image"
                           type="file"
                           accept="image/*"
                           class="mt-1 block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-600 hover:file:bg-indigo-100">
                    <p class="mt-1 text-xs text-gray-500">Accepted formats: JPG, PNG, GIF, WEBP. Max 5MB.</p>
                </div>
                <div id="productImagePreviewWrapper" class="hidden">
                    <span class="text-sm font-medium text-gray-700">Preview</span>
                    <div class="mt-2 h-32 w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
                        <img id="productImagePreview" src="" alt="Product preview" class="h-full w-full rounded-lg object-cover">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4">
                <button type="button" class="product-modal-close rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Save Product
                </button>
            </div>
        </form>
    </div>
</div>

<div id="deleteModal" class="fixed inset-0 z-40 hidden items-center justify-center">
    <div class="absolute inset-0 bg-gray-900/60"></div>
    <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-xl font-semibold text-gray-900">Delete Product</h2>
                <p class="text-sm text-gray-500">This action permanently removes the product from the catalog.</p>
            </div>
            <button type="button" class="delete-modal-close text-gray-400 hover:text-gray-600">
                <span class="sr-only">Close</span>
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
            Are you sure you want to delete <span id="deleteProductName" class="font-semibold"></span>?
        </div>
        <form id="deleteProductForm" method="POST" class="mt-6 space-y-4">
            <input type="hidden" name="action" value="delete_product">
            <input type="hidden" name="product_id" id="deleteProductId" value="">
            <div class="flex items-center justify-end gap-3">
                <button type="button" class="delete-modal-close rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                    Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const productModal = document.getElementById('productModal');
    const productForm = document.getElementById('productForm');
    const productActionField = document.getElementById('productAction');
    const productIdField = document.getElementById('productId');
    const existingImageField = document.getElementById('existingImage');
    const productModalTitle = document.getElementById('productModalTitle');
    const productImageInput = document.getElementById('productImage');
    const productImagePreview = document.getElementById('productImagePreview');
    const productImagePreviewWrapper = document.getElementById('productImagePreviewWrapper');
    const productSizesInput = document.getElementById('productSizes');
    const addProductBtn = document.getElementById('addProductBtn');
    const deleteModal = document.getElementById('deleteModal');
    const deleteProductName = document.getElementById('deleteProductName');
    const deleteProductId = document.getElementById('deleteProductId');
    const deleteProductForm = document.getElementById('deleteProductForm');

    const baseUrl = <?php echo json_encode(rtrim(BASE_URL, '/')); ?>;

    const closeModal = (modalEl) => {
        if (!modalEl) {
            return;
        }
        modalEl.classList.add('hidden');
        modalEl.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    };

    const openModal = (modalEl) => {
        if (!modalEl) {
            return;
        }
        modalEl.classList.remove('hidden');
        modalEl.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    };

    const clearPreview = () => {
        productImagePreviewWrapper.classList.add('hidden');
        productImagePreview.src = '';
    };

    const setPreview = (path) => {
        if (!path) {
            clearPreview();
            return;
        }
        const isAbsolute = path.startsWith('http://') || path.startsWith('https://');
        const previewUrl = isAbsolute ? path : `${baseUrl}/${path.replace(/^\/+/,'')}`;
        productImagePreview.src = previewUrl;
        productImagePreviewWrapper.classList.remove('hidden');
    };

    const resetForm = () => {
        productForm.reset();
        productActionField.value = 'create_product';
        productIdField.value = '';
        existingImageField.value = '';
        if (productSizesInput) {
            productSizesInput.value = '';
        }
        clearPreview();
    };

    const openCreateModal = () => {
        resetForm();
        productModalTitle.textContent = 'Add New Product';
        openModal(productModal);
        document.getElementById('productName').focus();
    };

    const openEditModal = (button) => {
        resetForm();
        productActionField.value = 'update_product';
        productModalTitle.textContent = 'Edit Product';

        productIdField.value = button.dataset.id || '';
        document.getElementById('productName').value = button.dataset.name || '';
        document.getElementById('productSku').value = button.dataset.sku || '';
        document.getElementById('productCategory').value = button.dataset.category || '';
        document.getElementById('productDescription').value = button.dataset.description || '';
        document.getElementById('productPrice').value = button.dataset.price || '';
        document.getElementById('productStock').value = button.dataset.stock || '';
        document.getElementById('productStatus').value = button.dataset.status || '';
        if (productSizesInput) {
            productSizesInput.value = button.dataset.sizes || '';
        }

        existingImageField.value = button.dataset.image || '';
        setPreview(button.dataset.image || '');

        openModal(productModal);
    };

    const openDeleteModal = (button) => {
        deleteProductId.value = button.dataset.id || '';
        deleteProductName.textContent = button.dataset.name || 'this product';
        openModal(deleteModal);
    };

    document.querySelectorAll('.product-modal-close').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(productModal));
    });

    document.querySelectorAll('.delete-modal-close').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(deleteModal));
    });

    productModal.addEventListener('click', (event) => {
        if (event.target === productModal) {
            closeModal(productModal);
        }
    });

    deleteModal.addEventListener('click', (event) => {
        if (event.target === deleteModal) {
            closeModal(deleteModal);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeModal(productModal);
            closeModal(deleteModal);
        }
    });

    if (addProductBtn) {
        addProductBtn.addEventListener('click', openCreateModal);
    }

    document.querySelectorAll('.edit-product-btn').forEach((button) => {
        button.addEventListener('click', () => openEditModal(button));
    });

    document.querySelectorAll('.delete-product-btn').forEach((button) => {
        button.addEventListener('click', () => openDeleteModal(button));
    });

    productImageInput.addEventListener('change', (event) => {
        const file = event.target.files && event.target.files[0];
        if (!file) {
            if (!existingImageField.value) {
                clearPreview();
            }
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            productImagePreview.src = e.target?.result || '';
            productImagePreviewWrapper.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    deleteProductForm.addEventListener('submit', () => {
        const submitBtn = deleteProductForm.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
        }
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>



