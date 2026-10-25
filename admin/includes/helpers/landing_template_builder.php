<?php
declare(strict_types=1);

/**
 * Landing Page HTML5/PHP Document Template Builder
 * FAANG Modular Architecture (< 100 lines)
 */

if (!function_exists('lander_ensure_checkout_snippet')) {
    function lander_ensure_checkout_snippet(string $htmlDocument): string
    {
        if (
            stripos($htmlDocument, 'baby_katha_render_landing_checkout') !== false ||
            stripos($htmlDocument, 'checkout_section.php') !== false ||
            stripos($htmlDocument, 'landing_checkout_helper.php') !== false
        ) {
            return $htmlDocument;
        }

        // Safety Guard: Never append checkout snippet to pure PHP redirect/utility scripts without HTML tags
        if (stripos($htmlDocument, '<body') === false && stripos($htmlDocument, '<html') === false) {
            return $htmlDocument;
        }

        $snippet = "\n<!-- section:start -->\n<section id=\"checkout\" class=\"scroll-mt-6\">\n<?php\nrequire_once __DIR__ . '/../includes/landing_checkout_helper.php';\nbaby_katha_render_landing_checkout(__FILE__);\n?>\n</section>\n<!-- section:end -->\n";

        $bodyEndPos = strripos($htmlDocument, '</body>');
        if ($bodyEndPos !== false) {
            return substr($htmlDocument, 0, $bodyEndPos) . $snippet . substr($htmlDocument, $bodyEndPos);
        }

        return $htmlDocument . $snippet;
    }
}

if (!function_exists('lander_render_full_template')) {
    function lander_render_full_template(string $cleanTitle, string $trimmedSections, string $checkoutBlock): string
    {
        $escapedTitle = htmlspecialchars($cleanTitle, ENT_QUOTES, 'UTF-8');

        return <<<PHP_DOC
<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';

\$pdo = baby_katha_db();
\$current_page_filename = basename(__FILE__);

// Fetch assigned checkout profile for direct section compatibility
\$config_stmt = \$pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
\$config_stmt->execute([\$current_page_filename]);
\$profile_id = \$config_stmt->fetchColumn();

\$checkoutProfile = null;
if (\$profile_id) {
    \$stmt = \$pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    \$stmt->execute([\$profile_id]);
    \$checkoutProfile = \$stmt->fetch(PDO::FETCH_ASSOC);

    if (\$checkoutProfile) {
        \$prod_stmt = \$pdo->prepare("
            SELECT p.id, p.name, p.price, p.image_url, p.size_options
            FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL
        ");
        \$prod_stmt->execute([\$checkoutProfile['id']]);
        \$checkoutProfile['products'] = \$prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
  <title>{$escapedTitle}</title>
  <?php if (function_exists('render_tracking_codes')) { render_tracking_codes(\$pdo, \$current_page_filename, 'head'); } ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; overflow-x: hidden; }
    img, iframe, video { max-width: 100%; }
  </style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-rose-600 selection:text-white">
<?php if (function_exists('render_tracking_codes')) { render_tracking_codes(\$pdo, \$current_page_filename, 'body_top'); } ?>

{$trimmedSections}
{$checkoutBlock}

<?php if (function_exists('render_tracking_codes')) { render_tracking_codes(\$pdo, \$current_page_filename, 'body_bottom'); } ?>
</body>
</html>
PHP_DOC;
    }
}
