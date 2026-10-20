<?php
declare(strict_types=1);

/**
 * Dynamic XML Sitemap Generator for KhajuraBazar Shop
 * Engineered by Meta Mama & Google Chacha VIP Architects
 * Strictly complies with FAANG-Grade Rule 3 (< 150 lines).
 */

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex, follow');

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/includes/components/store_data.php';

$baseUrl = 'https://khajurabazar.store';
$nowIso = date('Y-m-d\TH:i:sP');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <!-- Core Storefront Pages -->
  <url>
    <loc><?= $baseUrl ?>/</loc>
    <lastmod><?= $nowIso ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>1.0</priority>
  </url>
  <url>
    <loc><?= $baseUrl ?>/shop.php</loc>
    <lastmod><?= $nowIso ?></lastmod>
    <changefreq>daily</changefreq>
    <priority>0.9</priority>
  </url>
  <url>
    <loc><?= $baseUrl ?>/track.php</loc>
    <lastmod><?= $nowIso ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.5</priority>
  </url>
  <url>
    <loc><?= $baseUrl ?>/privacy-policy.php</loc>
    <lastmod><?= $nowIso ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.3</priority>
  </url>
  <url>
    <loc><?= $baseUrl ?>/terms.php</loc>
    <lastmod><?= $nowIso ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.3</priority>
  </url>
  <url>
    <loc><?= $baseUrl ?>/return-policy.php</loc>
    <lastmod><?= $nowIso ?></lastmod>
    <changefreq>monthly</changefreq>
    <priority>0.3</priority>
  </url>

<?php
// Dynamic Categories
try {
    $categories = kintecay_categories();
    foreach ($categories as $cat) {
        if (empty($cat['id']) || $cat['id'] === 'all') continue;
        $catUrl = $baseUrl . '/shop.php?cat=' . urlencode((string)$cat['id']);
        echo "  <url>\n";
        echo "    <loc>" . htmlspecialchars($catUrl, ENT_XML1, 'UTF-8') . "</loc>\n";
        echo "    <lastmod>{$nowIso}</lastmod>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>0.8</priority>\n";
        echo "  </url>\n";
    }
} catch (Throwable $e) {}

// Dynamic Active Products
try {
    $pdo = baby_katha_db();
    $stmt = $pdo->query("SELECT id, name, updated_at FROM products WHERE (status = 'Published' OR status = 'active' OR status = 1) AND deleted_at IS NULL ORDER BY id DESC LIMIT 500");
    while ($product = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $pId = (int)$product['id'];
        $pDate = !empty($product['updated_at']) ? date('Y-m-d\TH:i:sP', strtotime((string)$product['updated_at'])) : $nowIso;
        $pUrl = $baseUrl . '/product.php?id=' . $pId;
        echo "  <url>\n";
        echo "    <loc>" . htmlspecialchars($pUrl, ENT_XML1, 'UTF-8') . "</loc>\n";
        echo "    <lastmod>{$pDate}</lastmod>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>0.8</priority>\n";
        echo "  </url>\n";
    }
} catch (Throwable $e) {}

// Landing Pages
$landingDir = __DIR__ . '/landing';
if (is_dir($landingDir)) {
    $landingFiles = glob($landingDir . '/*.php');
    if ($landingFiles) {
        foreach ($landingFiles as $file) {
            $base = basename($file);
            if (str_starts_with($base, '_') || str_contains($base, 'test') || str_contains($base, 'copy') || str_contains($base, 'old')) {
                continue;
            }
            $modTime = date('Y-m-d\TH:i:sP', filemtime($file) ?: time());
            $lUrl = $baseUrl . '/landing/' . $base;
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($lUrl, ENT_XML1, 'UTF-8') . "</loc>\n";
            echo "    <lastmod>{$modTime}</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.7</priority>\n";
            echo "  </url>\n";
        }
    }
}
?>
</urlset>
