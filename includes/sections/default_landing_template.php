<?php
/**
 * Default template for new landing pages.
 */
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>আপনার পণ্যের আকর্ষণীয় শিরোনাম</title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
    </style>
    <?php
        // This will render GTM or Meta Pixel based on the tracking settings
        if (file_exists(__DIR__ . '/../../tracking/helpers.php')) {
            require_once __DIR__ . '/../../tracking/helpers.php';
            baby_katha_render_tracking_head_assets();
        }
    ?>
</head>
<body class="bg-gray-50">
    <?php
        // This will render GTM noscript for Elite plan
        if (function_exists('baby_katha_render_tracking_body_assets')) {
            baby_katha_render_tracking_body_assets();
        }
    ?>

    <div class="container mx-auto p-4 md:p-8">
        <header class="text-center my-12">
            <h1 class="text-3xl md:text-5xl font-bold text-gray-800">আপনার পণ্যের আকর্ষণীয় শিরোনাম</h1>
            <p class="text-gray-600 mt-4 max-w-2xl mx-auto">
                আপনার পণ্যটি কেন সেরা এবং এটি কীভাবে গ্রাহকের সমস্যার সমাধান করবে, তা এখানে সংক্ষেপে লিখুন।
            </p>
        </header>

        <!-- You can add more sections here like Features, Testimonials, Gallery etc. -->

    </div>

    <?php
        // This helper will automatically render the checkout form if a profile is assigned.
        if (file_exists(__DIR__ . '/../../includes/landing_checkout_helper.php')) {
            require_once __DIR__ . '/../../includes/landing_checkout_helper.php';
            baby_katha_render_landing_checkout(__FILE__);
        }
    ?>

</body>
</html>