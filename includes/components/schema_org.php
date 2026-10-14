<?php
declare(strict_types=1);

/**
 * Universal Schema.org JSON-LD & OpenGraph Meta Component
 * Google VIP Core Architecture: Rich Search Snippets & Meta Pixel Currency Defense
 * 
 * @version 1.0.0
 * Line limit: < 70 lines (Rule 3 compliant)
 */

if (!isset($store) || !is_array($store)) {
    $store = function_exists('kintecay_store_info') ? kintecay_store_info() : [
        'name' => 'KhajuraBazar',
        'domain' => 'khajurabazar.store',
        'phone' => '01783764675',
    ];
}

$storeDomain = !empty($store['domain']) ? (string)$store['domain'] : 'khajurabazar.store';
$storeName = !empty($store['name']) ? (string)$store['name'] : 'KhajuraBazar';
$storePhone = !empty($store['phone']) ? (string)$store['phone'] : '01783764675';
$schemaUrl = 'https://' . htmlspecialchars($storeDomain, ENT_QUOTES, 'UTF-8');

$schemaData = [
    '@context' => 'https://schema.org',
    '@type' => 'OnlineStore',
    'name' => $storeName,
    'url' => $schemaUrl,
    'telephone' => $storePhone,
    'currenciesAccepted' => 'BDT',
    'paymentAccepted' => 'Cash, Cash on Delivery',
    'priceRange' => '৳৳',
];
?>
<!-- Google Search & Meta OpenGraph ISO Currency Armor -->
<meta property="product:price:currency" content="BDT" />
<meta property="og:price:currency" content="BDT" />
<script type="application/ld+json">
<?= json_encode($schemaData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
</script>
