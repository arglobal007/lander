<?php
require_once __DIR__ . '/../system/bootstrap.php';
// This is your new, "self-aware" landing page template.
require_once __DIR__ . '/../tracking/helpers.php';
$pdo = baby_katha_db();

// 1. Get the current page's filename
$current_page_filename = basename(__FILE__);
$pageTracking = baby_katha_fetch_landing_page($pdo, $current_page_filename);
$pageTrackingOverrides = baby_katha_landing_tracking_overrides($pageTracking);
if ($pageTrackingOverrides !== []) {
    baby_katha_set_tracking_override($pageTrackingOverrides);
}

// 2. Find the assigned checkout profile ID from the database
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

// 3. Fetch the complete profile and product data if an ID was found
$checkoutProfile = null;
if ($profile_id) {
    // Fetch the main profile details
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        // Fetch the associated products
        $prod_stmt = $pdo->prepare(
            "SELECT p.name, p.price, p.image_url 
             FROM products p 
             JOIN checkout_profile_products cpp ON p.id = cpp.product_id 
             WHERE cpp.checkout_profile_id = ?"
        );
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Landing Page Title</title>
    <!-- You might need to adjust paths for CSS/JS if you have them -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
    </style>
  <?php baby_katha_render_tracking_head_assets(); ?>
</head>
<body>
<?php baby_katha_render_tracking_body_assets(); ?>

    <!-- ======================================================= -->
    <!-- ============= YOUR LANDING PAGE CONTENT HERE ========== -->
    <!-- ======================================================= -->
    <div class="container mx-auto p-8">
        <h1 class="text-4xl text-center font-bold">My Awesome Product</h1>
        <p class="text-center text-gray-600 mt-2">This is the best product ever. You should buy it now!</p>
        <!-- Add your images, features, testimonials etc. here -->
    </div>


    <!-- ======================================================= -->
    <!-- ============= DYNAMIC CHECKOUT SECTION ============== -->
    <!-- ======================================================= -->
    <section id="checkout">
        <?php
        // 4. Include the checkout section if a profile was successfully loaded
        if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
            require __DIR__ . '/../includes/sections/checkout_section.php';
        } else {
            // Display a clear message if no profile is assigned in the admin panel
            echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
                      <h2 class="text-2xl font-semibold">Checkout Not Available</h2>
                      <p class="mt-2">A checkout profile has not been assigned to this landing page yet. Please configure it in the admin panel.</p>
                  </div>';
        }
        ?>
    </section>

</body>
</html>


