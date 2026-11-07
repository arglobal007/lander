<?php
declare(strict_types=1);

/**
 * Product Action Handler
 * Processes POST requests for creating, updating, and archiving products.
 *
 * FAANG Modular Architecture - khajurabazar.store
 */

require_once __DIR__ . '/product_delete_action_helper.php';

function baby_katha_handle_product_actions(
    PDO $pdo,
    int $currentTenantId,
    string $uploadDirectory,
    string $uploadPrefix,
    array $productStatuses
): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    baby_katha_require_csrf();
    $action = baby_katha_array_string($_POST, 'action');

    // Strict FAANG Security Guard: Only store owner can modify or delete products
    require_once __DIR__ . '/admin_role_guard_service.php';
    if (!baby_katha_is_owner()) {
        baby_katha_set_flash('products', 'error', 'অননুমোদিত অ্যাক্সেস! শুধুমাত্র স্টোর ওনার প্রোডাক্ট যোগ, পরিবর্তন বা মুছে ফেলতে পারেন।');
        header('Location: products.php');
        exit;
    }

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
            baby_katha_set_flash('products', implode(' ', $errors), 'error');
            baby_katha_redirect('admin/products.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            $skuSql = 'SELECT COUNT(*) FROM products WHERE sku = :sku AND tenant_id = :tenant_id';
            $skuParams = ['sku' => $sku, 'tenant_id' => $currentTenantId];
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
                     WHERE id = :id AND tenant_id = :tenant_id'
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
                    'tenant_id' => $currentTenantId,
                ]);
                $message = 'Product updated successfully.';
            } else {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO products (tenant_id, name, sku, category_id, description, price, stock_quantity, status, image_url, size_options, created_at, updated_at)
                     VALUES (:tenant_id, :name, :sku, :category_id, :description, :price, :stock_quantity, :status, :image_url, :size_options, NOW(), NOW())'
                );
                $insertStmt->execute([
                    'tenant_id' => $currentTenantId,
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
            require_once __DIR__ . '/../../../../includes/services/fast_transient_cache.php';
            FastTransientCache::forget("admin_products_t{$currentTenantId}");
            FastTransientCache::forget("inventory_kpis_t{$currentTenantId}");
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
        baby_katha_handle_delete_product($pdo, $currentTenantId);
    }
}
