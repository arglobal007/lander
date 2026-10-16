<?php
declare(strict_types=1);

/**
 * Landing Page Default Boilerplate Generator Helper
 * Modular component extracted from admin/includes/services/landing_page_editor_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class LandingPageTemplateHelper
{
    public static function getDefaultBoilerplateTemplate(string $suggestedTitle = ''): string
    {
        $template = <<<'EOD'
<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);

$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_url, p.size_options FROM products p JOIN checkout_profile_products cpp ON p.id = cpp.product_id WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Landing Page</title>
  <?php if (function_exists('render_tracking_codes')) { render_tracking_codes($pdo, $current_page_filename, 'head'); } ?>
  <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>body{font-family:'Hind Siliguri',sans-serif;overflow-x:hidden;}img,iframe,video{max-width:100%;}</style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
<?php if (function_exists('render_tracking_codes')) { render_tracking_codes($pdo, $current_page_filename, 'body'); } ?>

<!-- section:start -->
<div class="container mx-auto p-8">
  <h1 class="text-4xl text-center font-bold">My Awesome Product</h1>
  <p class="text-center text-gray-600 mt-2">This is the best product ever. You should buy it now!</p>
</div>
<!-- section:end -->

<!-- section:start -->
<section id="checkout">
<?php
if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
    require __DIR__ . '/../includes/sections/checkout_section.php';
} else {
    echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg"><h2 class="text-2xl font-semibold">Checkout Not Available</h2><p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p></div>';
}
?>
</section>
<!-- section:end -->
</body>
</html>
EOD;

        if (!empty($suggestedTitle)) {
            $escaped = htmlspecialchars(trim($suggestedTitle));
            $template = str_replace(['My Awesome Product', 'My Landing Page'], [$escaped, $escaped], $template);
        }

        return $template;
    }
}
