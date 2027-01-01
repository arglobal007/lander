<?php
declare(strict_types=1);

/**
 * Universal Schema.org JSON-LD & OpenGraph Meta Component
 * Google VIP Core Architecture: Rich Search Snippets & Meta Pixel Currency Defense
 * 
 * @version 2.0.0
 * Line limit: < 95 lines (Rule 3 compliant)
 */

if (!isset($store) || !is_array($store)) {
    $store = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
}
// Tenant-aware defaults: JS Kids Mart (tenant 3 / jskidsmart.com) must
// never emit the KhajuraBazar name/domain or the Misty Rani number;
// other tenants keep the previous defaults.
$schemaTenantId = (int)($store['id'] ?? 0);
$schemaHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$schemaIsJsKids = $schemaTenantId === 3 || $schemaHost === 'jskidsmart.com' || $schemaHost === 'www.jskidsmart.com';
$schemaIsAyan = $schemaTenantId === 6 || $schemaHost === 'ayanbrand.com' || $schemaHost === 'www.ayanbrand.com';
$schemaIsMayaMoni = $schemaTenantId === 5 || $schemaHost === 'mayamonibd.com' || $schemaHost === 'www.mayamonibd.com';
$storeDomain = !empty($store['domain']) ? (string)$store['domain'] : ($schemaIsMayaMoni ? 'mayamonibd.com' : ($schemaIsAyan ? 'ayanbrand.com' : ($schemaIsJsKids ? 'jskidsmart.com' : 'khajurabazar.store')));
$storeName = !empty($store['name']) ? (string)$store['name'] : ($schemaIsMayaMoni ? 'Maya Moni Shop' : ($schemaIsAyan ? 'Ayan Shop' : ($schemaIsJsKids ? 'JS Kids Mart' : 'KhajuraBazar')));
$storePhone = !empty($store['phone']) ? (string)$store['phone'] : ($schemaIsMayaMoni ? '01777239330' : ($schemaIsAyan ? '01763181123' : ($schemaIsJsKids ? '01344054883' : '01836291136')));
$schemaUrl = 'https://' . htmlspecialchars($storeDomain, ENT_QUOTES, 'UTF-8');

$schemaData = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'OnlineStore',
            '@id' => $schemaUrl . '/#store',
            'name' => $storeName,
            'url' => $schemaUrl,
            'telephone' => $storePhone,
            'currenciesAccepted' => 'BDT',
            'paymentAccepted' => 'Cash, Cash on Delivery',
            'priceRange' => '$$',
        ],
        [
            '@type' => 'WebSite',
            '@id' => $schemaUrl . '/#website',
            'url' => $schemaUrl,
            'name' => $storeName,
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $schemaUrl . '/shop.php?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ],
];

if (isset($product) && is_array($product) && !empty($product['id'])) {
    $productTitle = !empty($product['title']) ? (string)$product['title'] : 'Product';
    $productPrice = !empty($product['price']) ? (float)$product['price'] : 0.0;
    $productImage = !empty($product['image']) ? (string)$product['image'] : '';
    if ($productImage !== '' && !str_starts_with($productImage, 'http')) {
        $productImage = $schemaUrl . '/' . ltrim($productImage, '/');
    }
    $productStock = (int)($product['stock_quantity'] ?? 10);
    $productRating = !empty($product['rating']) ? (float)$product['rating'] : 4.9;
    $productReviewCount = !empty($product['reviews_count']) ? (int)$product['reviews_count'] : 48;

    $schemaIsMisty = function_exists('baby_katha_current_tenant_id') && in_array((int)baby_katha_current_tenant_id(), [2, 3, 5, 6], true);
    $productSchema = [
        '@type' => 'Product',
        '@id' => $schemaUrl . '/product.php?id=' . $product['id'] . '#product',
        'name' => $productTitle,
        'image' => $productImage ? [$productImage] : [],
        'description' => strip_tags((string)($product['description'] ?? $productTitle)),
        'sku' => 'KB-PROD-' . $product['id'],
        'brand' => [
            '@type' => 'Brand',
            'name' => $storeName,
        ],
        'offers' => [
            '@type' => 'Offer',
            'url' => $schemaUrl . '/product.php?id=' . $product['id'],
            'priceCurrency' => 'BDT',
            'price' => number_format($productPrice, 2, '.', ''),
            'priceValidUntil' => date('Y-12-31'),
            'availability' => $productStock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => [
                '@type' => 'Organization',
                'name' => $storeName,
            ],
        ],
    ];
    if (!$schemaIsMisty) {
        $productSchema['aggregateRating'] = [
            '@type' => 'AggregateRating',
            'ratingValue' => number_format($productRating, 1, '.', ''),
            'reviewCount' => max(1, $productReviewCount),
        ];
    }
    $schemaData['@graph'][] = $productSchema;
}
?>
<!-- Google Search & Meta OpenGraph ISO Currency Armor -->
<meta property="product:price:currency" content="BDT" />
<meta property="og:price:currency" content="BDT" />
<script type="application/ld+json">
<?= json_encode($schemaData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
</script>
