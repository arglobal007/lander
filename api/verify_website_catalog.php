<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/website_product_service.php';
require_once __DIR__ . '/../includes/services/website_demo_seeder.php';

try {
    $pdo = baby_katha_db();
    WebsiteProductService::ensureTables($pdo);

    $catCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_categories`")->fetchColumn();
    $subcatCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_subcategories`")->fetchColumn();
    $brandCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_brands`")->fetchColumn();
    $prodCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_products` WHERE deleted_at IS NULL AND is_website_product = 1")->fetchColumn();
    $varCount = (int)$pdo->query("SELECT COUNT(*) FROM `website_product_variants`")->fetchColumn();

    $recentProducts = $pdo->query("SELECT p.id, p.name, p.slug, p.regular_price, p.sale_price, p.stock_quantity, c.name AS category_name, b.name AS brand_name 
        FROM `website_products` p 
        LEFT JOIN `website_categories` c ON c.id = p.category_id 
        LEFT JOIN `website_brands` b ON b.id = p.brand_id 
        WHERE p.deleted_at IS NULL AND p.is_website_product = 1 
        ORDER BY p.id DESC LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'database' => 'connected',
        'counts' => [
            'products' => $prodCount,
            'categories' => $catCount,
            'subcategories' => $subcatCount,
            'brands' => $brandCount,
            'variants' => $varCount,
        ],
        'sample_products' => $recentProducts
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
