<?php
declare(strict_types=1);

/**
 * FAANG-Grade Website Product & Catalog Service
 * Strictly adheres to 200-300 lines limit and modular architecture.
 * Manages Website Products, Categories, Subcategories, Brands, and Variants.
 */

if (!function_exists('baby_katha_db')) {
    require_once dirname(__DIR__, 2) . '/system/bootstrap.php';
}

require_once __DIR__ . '/website_product_schema.php';

class WebsiteProductService
{
    private static ?PDO $pdo = null;

    private static function db(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = baby_katha_db();
            self::ensureTables(self::$pdo);
        }
        return self::$pdo;
    }

    public static function ensureTables(PDO $pdo): void
    {
        WebsiteProductSchema::ensureTables($pdo);
    }

    public static function getCategories(bool $activeOnly = false): array
    {
        $sql = "SELECT c.*, (SELECT COUNT(*) FROM `website_products` p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS product_count FROM `website_categories` c";
        if ($activeOnly) $sql .= " WHERE c.status = 'active'";
        $sql .= " ORDER BY c.sort_order ASC, c.name ASC";
        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getSubcategories(?int $categoryId = null, bool $activeOnly = false): array
    {
        $sql = "SELECT s.*, c.name AS category_name FROM `website_subcategories` s JOIN `website_categories` c ON c.id = s.category_id";
        $conditions = [];
        $params = [];
        if ($categoryId !== null) { $conditions[] = "s.category_id = ?"; $params[] = $categoryId; }
        if ($activeOnly) { $conditions[] = "s.status = 'active'"; }
        if ($conditions) { $sql .= " WHERE " . implode(' AND ', $conditions); }
        $sql .= " ORDER BY s.sort_order ASC, s.name ASC";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getBrands(bool $activeOnly = false): array
    {
        $sql = "SELECT b.*, (SELECT COUNT(*) FROM `website_products` p WHERE p.brand_id = b.id AND p.deleted_at IS NULL) AS product_count FROM `website_brands` b";
        if ($activeOnly) $sql .= " WHERE b.status = 'active'";
        $sql .= " ORDER BY b.name ASC";
        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getProducts(array $filters = []): array
    {
        $db = self::db();
        $sql = "SELECT p.*, c.name AS category_name, sc.name AS subcategory_name, b.name AS brand_name 
                FROM `website_products` p 
                LEFT JOIN `website_categories` c ON c.id = p.category_id 
                LEFT JOIN `website_subcategories` sc ON sc.id = p.subcategory_id 
                LEFT JOIN `website_brands` b ON b.id = p.brand_id 
                WHERE p.is_website_product = 1 AND p.deleted_at IS NULL";
        $params = [];

        if (!empty($filters['search'])) {
            $sql .= " AND (p.name LIKE ? OR p.sku LIKE ? OR p.description LIKE ?)";
            $term = '%' . trim($filters['search']) . '%';
            $params[] = $term; $params[] = $term; $params[] = $term;
        }
        if (!empty($filters['category_id'])) {
            $sql .= " AND p.category_id = ?";
            $params[] = (int)$filters['category_id'];
        }
        if (!empty($filters['brand_id'])) {
            $sql .= " AND p.brand_id = ?";
            $params[] = (int)$filters['brand_id'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND p.status = ?";
            $params[] = $filters['status'];
        }
        if (isset($filters['is_flash_sale']) && $filters['is_flash_sale'] !== '') {
            $sql .= " AND p.is_flash_sale = ?";
            $params[] = (int)$filters['is_flash_sale'];
        }

        $sql .= " ORDER BY p.id DESC";
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT " . (int)$filters['limit'];
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getProduct(int $id): ?array
    {
        $stmt = self::db()->prepare("SELECT p.*, c.name AS category_name, sc.name AS subcategory_name, b.name AS brand_name 
            FROM `website_products` p 
            LEFT JOIN `website_categories` c ON c.id = p.category_id 
            LEFT JOIN `website_subcategories` sc ON sc.id = p.subcategory_id 
            LEFT JOIN `website_brands` b ON b.id = p.brand_id 
            WHERE p.id = ? AND p.deleted_at IS NULL LIMIT 1");
        $stmt->execute([$id]);
        $prod = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$prod) return null;

        $vStmt = self::db()->prepare("SELECT * FROM `website_product_variants` WHERE product_id = ? ORDER BY id ASC");
        $vStmt->execute([$id]);
        $prod['variants'] = $vStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return $prod;
    }

    public static function saveProduct(array $data): int
    {
        $db = self::db();
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $slug = trim($data['slug'] ?? '');
        if ($slug === '') {
            $slug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower(trim($data['name'] ?? 'product'))) ?: 'product';
            $slug = trim($slug, '-');
        }

        // Ensure unique slug
        $chk = $db->prepare("SELECT id FROM `website_products` WHERE slug = ? AND id != ? LIMIT 1");
        $chk->execute([$slug, $id]);
        if ($chk->fetch()) {
            $slug .= '-' . time();
        }

        $gallery = !empty($data['gallery_images']) && is_array($data['gallery_images']) 
            ? json_encode($data['gallery_images'], JSON_UNESCAPED_UNICODE) 
            : ($data['gallery_images'] ?? null);

        if ($id > 0) {
            $sql = "UPDATE `website_products` SET `name`=?, `slug`=?, `sku`=?, `category_id`=?, `subcategory_id`=?, `brand_id`=?, `regular_price`=?, `sale_price`=?, `stock_quantity`=?, `is_flash_sale`=?, `badge`=?, `short_description`=?, `description`=?, `thumbnail_url`=?, `gallery_images`=?, `status`=? WHERE `id`=?";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $data['name'], $slug, $data['sku'] ?? null, $data['category_id'] ?: null, $data['subcategory_id'] ?: null, $data['brand_id'] ?: null,
                (float)($data['regular_price'] ?? 0), !empty($data['sale_price']) ? (float)$data['sale_price'] : null, (int)($data['stock_quantity'] ?? 0),
                !empty($data['is_flash_sale']) ? 1 : 0, $data['badge'] ?: null, $data['short_description'] ?? null, $data['description'] ?? null,
                $data['thumbnail_url'] ?? null, $gallery, $data['status'] ?? 'Published', $id
            ]);
            $productId = $id;
        } else {
            $sql = "INSERT INTO `website_products` (`name`, `slug`, `sku`, `category_id`, `subcategory_id`, `brand_id`, `regular_price`, `sale_price`, `stock_quantity`, `is_flash_sale`, `badge`, `short_description`, `description`, `thumbnail_url`, `gallery_images`, `status`, `is_website_product`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $data['name'], $slug, $data['sku'] ?? null, $data['category_id'] ?: null, $data['subcategory_id'] ?: null, $data['brand_id'] ?: null,
                (float)($data['regular_price'] ?? 0), !empty($data['sale_price']) ? (float)$data['sale_price'] : null, (int)($data['stock_quantity'] ?? 0),
                !empty($data['is_flash_sale']) ? 1 : 0, $data['badge'] ?: null, $data['short_description'] ?? null, $data['description'] ?? null,
                $data['thumbnail_url'] ?? null, $gallery, $data['status'] ?? 'Published'
            ]);
            $productId = (int)$db->lastInsertId();
        }

        // Save variants if provided
        if (isset($data['variants']) && is_array($data['variants'])) {
            WebsiteProductSchema::saveVariants($db, $productId, $data['variants']);
        }

        return $productId;
    }

    public static function deleteProduct(int $id, bool $permanent = false): bool
    {
        if ($permanent) {
            self::db()->prepare("DELETE FROM `website_product_variants` WHERE product_id = ?")->execute([$id]);
            return self::db()->prepare("DELETE FROM `website_products` WHERE id = ?")->execute([$id]);
        }
        return self::db()->prepare("UPDATE `website_products` SET `deleted_at` = NOW() WHERE id = ?")->execute([$id]);
    }
}
