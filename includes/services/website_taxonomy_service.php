<?php
declare(strict_types=1);

/**
 * FAANG-Grade Website Taxonomy Service (Categories, Subcategories, Brands & Variants)
 * Strictly under 300 lines limit. Follows SOLID architecture.
 */

if (!function_exists('baby_katha_db')) {
    require_once dirname(__DIR__, 2) . '/system/bootstrap.php';
}

class WebsiteTaxonomyService
{
    private static ?PDO $pdo = null;

    private static function db(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = baby_katha_db();
        }
        return self::$pdo;
    }

    public static function saveCategory(array $data): int
    {
        $db = self::db();
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $name = trim($data['name'] ?? '');
        $slug = trim($data['slug'] ?? '');
        if ($slug === '') {
            $slug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($name)) ?: 'category';
            $slug = trim($slug, '-');
        }

        // Check unique slug
        $stmt = $db->prepare("SELECT id FROM `website_categories` WHERE slug = ? AND id != ? LIMIT 1");
        $stmt->execute([$slug, $id]);
        if ($stmt->fetch()) {
            $slug .= '-' . time();
        }

        $icon = trim($data['icon'] ?? 'fa-solid fa-box');
        $imageUrl = trim($data['image_url'] ?? '') ?: null;
        $sortOrder = (int)($data['sort_order'] ?? 0);
        $status = in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active';

        if ($id > 0) {
            $sql = "UPDATE `website_categories` SET `name`=?, `slug`=?, `icon`=?, `image_url`=?, `sort_order`=?, `status`=? WHERE `id`=?";
            $db->prepare($sql)->execute([$name, $slug, $icon, $imageUrl, $sortOrder, $status, $id]);
            return $id;
        }

        $sql = "INSERT INTO `website_categories` (`name`, `slug`, `icon`, `image_url`, `sort_order`, `status`) VALUES (?, ?, ?, ?, ?, ?)";
        $db->prepare($sql)->execute([$name, $slug, $icon, $imageUrl, $sortOrder, $status]);
        return (int)$db->lastInsertId();
    }

    public static function deleteCategory(int $id): bool
    {
        $db = self::db();
        // Unlink products
        $db->prepare("UPDATE `website_products` SET `category_id` = NULL, `subcategory_id` = NULL WHERE category_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM `website_subcategories` WHERE category_id = ?")->execute([$id]);
        return $db->prepare("DELETE FROM `website_categories` WHERE id = ?")->execute([$id]);
    }

    public static function saveSubcategory(array $data): int
    {
        $db = self::db();
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $categoryId = (int)($data['category_id'] ?? 0);
        $name = trim($data['name'] ?? '');
        $slug = trim($data['slug'] ?? '');
        if ($slug === '') {
            $slug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($name)) ?: 'subcat';
            $slug = trim($slug, '-');
        }

        $sortOrder = (int)($data['sort_order'] ?? 0);
        $status = in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active';

        if ($id > 0) {
            $sql = "UPDATE `website_subcategories` SET `category_id`=?, `name`=?, `slug`=?, `sort_order`=?, `status`=? WHERE `id`=?";
            $db->prepare($sql)->execute([$categoryId, $name, $slug, $sortOrder, $status, $id]);
            return $id;
        }

        $sql = "INSERT INTO `website_subcategories` (`category_id`, `name`, `slug`, `sort_order`, `status`) VALUES (?, ?, ?, ?, ?)";
        $db->prepare($sql)->execute([$categoryId, $name, $slug, $sortOrder, $status]);
        return (int)$db->lastInsertId();
    }

    public static function deleteSubcategory(int $id): bool
    {
        $db = self::db();
        $db->prepare("UPDATE `website_products` SET `subcategory_id` = NULL WHERE subcategory_id = ?")->execute([$id]);
        return $db->prepare("DELETE FROM `website_subcategories` WHERE id = ?")->execute([$id]);
    }

    public static function saveBrand(array $data): int
    {
        $db = self::db();
        $id = !empty($data['id']) ? (int)$data['id'] : 0;
        $name = trim($data['name'] ?? '');
        $slug = trim($data['slug'] ?? '');
        if ($slug === '') {
            $slug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($name)) ?: 'brand';
            $slug = trim($slug, '-');
        }

        $logoUrl = trim($data['logo_url'] ?? '') ?: null;
        $description = trim($data['description'] ?? '') ?: null;
        $status = in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active';

        if ($id > 0) {
            $sql = "UPDATE `website_brands` SET `name`=?, `slug`=?, `logo_url`=?, `description`=?, `status`=? WHERE `id`=?";
            $db->prepare($sql)->execute([$name, $slug, $logoUrl, $description, $status, $id]);
            return $id;
        }

        $sql = "INSERT INTO `website_brands` (`name`, `slug`, `logo_url`, `description`, `status`) VALUES (?, ?, ?, ?, ?)";
        $db->prepare($sql)->execute([$name, $slug, $logoUrl, $description, $status]);
        return (int)$db->lastInsertId();
    }

    public static function deleteBrand(int $id): bool
    {
        $db = self::db();
        $db->prepare("UPDATE `website_products` SET `brand_id` = NULL WHERE brand_id = ?")->execute([$id]);
        return $db->prepare("DELETE FROM `website_brands` WHERE id = ?")->execute([$id]);
    }

    public static function getAllVariantsWithProducts(): array
    {
        $sql = "SELECT v.*, p.name AS product_name, p.thumbnail_url, p.regular_price, p.sale_price 
                FROM `website_product_variants` v 
                JOIN `website_products` p ON p.id = v.product_id 
                WHERE p.deleted_at IS NULL 
                ORDER BY p.name ASC, v.variant_type ASC, v.id ASC";
        return self::db()->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function updateVariantStock(int $variantId, int $newStock): bool
    {
        return self::db()->prepare("UPDATE `website_product_variants` SET `stock_quantity` = ? WHERE `id` = ?")->execute([max(0, $newStock), $variantId]);
    }

    public static function deleteVariant(int $variantId): bool
    {
        return self::db()->prepare("DELETE FROM `website_product_variants` WHERE `id` = ?")->execute([$variantId]);
    }
}
