<?php
declare(strict_types=1);

/**
 * Product Delete Action Helper
 * Handles product archival/soft-delete operations.
 *
 * FAANG Modular Architecture - khajurabazar.store
 */

function baby_katha_handle_delete_product(PDO $pdo, int $currentTenantId): void
{
    $productIdRaw = $_POST['product_id'] ?? null;
    $productId = is_numeric($productIdRaw) ? (int)$productIdRaw : 0;
    if ($productId <= 0) {
        baby_katha_set_flash('products', 'Invalid product selection.', 'error');
        baby_katha_redirect('admin/products.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        $imageStmt = $pdo->prepare('SELECT image_url FROM products WHERE id = :id AND tenant_id = :tenant_id AND deleted_at IS NULL');
        $imageStmt->execute(['id' => $productId, 'tenant_id' => $currentTenantId]);
        $currentImage = $imageStmt->fetchColumn();
        if ($currentImage !== false) {
            $deleteStmt = $pdo->prepare('UPDATE products SET deleted_at = NOW() WHERE id = :id AND tenant_id = :tenant_id AND deleted_at IS NULL');
            $deleteStmt->execute(['id' => $productId, 'tenant_id' => $currentTenantId]);
            if ($deleteStmt->rowCount() > 0) {
                $pdo->commit();
                require_once __DIR__ . '/../../../../includes/services/fast_transient_cache.php';
                FastTransientCache::forget("admin_products_t{$currentTenantId}");
                FastTransientCache::forget("inventory_kpis_t{$currentTenantId}");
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
