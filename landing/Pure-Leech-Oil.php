<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php'; 

$pdo = baby_katha_db(); // আপনার ডাটাবেস ফাংশন অনুযায়ী পরিবর্তন করতে পারেন

$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.name, p.price, p.image_url 
            FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL
            ");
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
    <title>Pure Leech Oil - Natural Solutions for Men's Health</title>
    
    <!-- Tracking Codes (Head) -->
    <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

    <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

    <style>
        body { font-family: 'Hind Siliguri', sans-serif; scroll-behavior: smooth; }
        .product-description img { width: 100%; margin-bottom: 15px; border-radius: 8px; display: block; }
        .sticky-bar { transition: transform 0.3s ease; }
        .sticky-bar.hide { transform: translateY(100%); }
    </style>
</head>
<body class="bg-gray-50 text-gray-800">

    <!-- Tracking Codes (Body) -->
    <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

    <!-- Hero / Main Product Section -->
    <section class="py-8 md:py-12 px-4">
        <div class="max-w-5xl mx-auto bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100">
            <div class="flex flex-col md:flex-row">
                
                <!-- Product Gallery -->
                <div class="md:w-1/2 p-6 bg-white text-center">
                    <img src="https://freshmart24.xyz/uploads/69da7ac23dd4a_800x800.gif" alt="Pure Leech Oil" class="w-full rounded-2xl shadow-md mb-4 border">
                    <div class="grid grid-cols-2 gap-3">
                        <img src="https://freshmart24.xyz/uploads/69da7ac23dd4a_800x800.gif" class="rounded-lg border-2 border-blue-600">
                        <img src="https://freshmart24.xyz/uploads/69da7ac251035_800x800.gif" class="rounded-lg border opacity-70">
                    </div>
                </div>

                <!-- Product Details -->
                <div class="md:w-1/2 p-8 md:p-12 flex flex-col justify-center bg-gray-50">
                    <div class="inline-block bg-blue-100 text-blue-700 px-4 py-1 rounded-full text-sm font-bold mb-4 w-max">১০০% অরিজিনাল প্রোডাক্ট</div>
                    
                    <h1 class="text-3xl md:text-4xl font-bold text-gray-900 leading-tight mb-6">
                        Pure Leech Oil - Natural Solutions for Men's Health
                    </h1>
                    
                    <div class="flex items-center space-x-4 mb-8">
                        <span class="text-4xl font-black text-red-600">৳ 890</span>
                        <span class="text-xl text-gray-400 line-through">৳ 1290</span>
                        <span class="bg-red-100 text-red-700 px-3 py-1 rounded text-sm font-bold">সেভ ৪০০ টাকা</span>
                    </div>

                    <div class="space-y-4 mb-10">
                        <div class="flex items-center text-gray-700">
                            <i class="fa fa-check-circle text-green-500 text-xl mr-3"></i>
                            <span class="text-lg">ঢাকার বাইরে ডেলিভারি চার্জ ১০০ টাকা</span>
                        </div>
                        <div class="flex items-center text-gray-700">
                            <i class="fa fa-check-circle text-green-500 text-xl mr-3"></i>
                            <span class="text-lg">ঢাকার ভিতরে ডেলিভারি চার্জ ৬০ টাকা</span>
                        </div>
                        <div class="flex items-center text-gray-700">
                            <i class="fa fa-check-circle text-green-500 text-xl mr-3"></i>
                            <span class="text-lg">পণ্য হাতে পেয়ে টাকা পরিশোধ (COD)</span>
                        </div>
                    </div>

                    <div class="flex flex-col space-y-4">
                        <a href="#checkout" class="bg-orange-500 hover:bg-orange-600 text-white text-center py-4 rounded-xl text-2xl font-bold shadow-lg transition-transform active:scale-95">
                            অর্ডার করতে চাই
                        </a>
                        <a href="tel:01345635552" class="bg-blue-900 hover:bg-blue-800 text-white text-center py-4 rounded-xl text-2xl font-bold shadow-lg transition">
                            <i class="fa fa-phone-alt mr-2"></i> 01345635552
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php require __DIR__ . '/components/leech_oil_description_section.php'; ?>

    <!-- Checkout Section -->
    <div id="checkout" class="py-1 bg-gray-100">
        <div class="max-w-6xl mx-auto px-4">
            <div class="text-center mb-10">
                <h2 class="text-3xl md:text-4xl font-black text-gray-900">অর্ডার কনফার্ম করতে নিচের ফর্মটি পূরণ করুন</h2>
                <p class="text-gray-600 mt-2">আপনার নাম, ঠিকানা এবং মোবাইল নাম্বার দিয়ে অর্ডার সাবমিট করুন</p>
            </div>

            <?php
            if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                require __DIR__ . '/../includes/sections/checkout_section.php';
            } else {
                echo '<div class="text-center p-10 bg-amber-100 text-amber-800 rounded-lg">
                        <h2 class="text-xl font-bold">Checkout Profile Not Set!</h2>
                      </div>';
            }
            ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="py-10 bg-gray-900 text-gray-400 text-center text-sm">
        <div class="mb-6 flex justify-center space-x-6 text-gray-300">
            <a href="#">আমাদের সম্পর্কে</a>
            <a href="#">ডেলিভারি পলিসি</a>
            <a href="#">রিটার্ন পলিসি</a>
        </div>
        <p>&copy; 2026 Fresh Mart. All Rights Reserved.</p>
    </footer>

    <!-- Mobile Sticky CTA -->
    <div id="stickyBar" class="fixed bottom-0 left-0 right-0 md:hidden flex shadow-2xl z-50 sticky-bar">
        <a href="tel:01345635552" class="flex-1 bg-blue-900 text-white font-bold py-4 flex items-center justify-center text-lg">
            <i class="fa fa-phone-alt mr-2"></i> কল করুন
        </a>
        <a href="#checkout" class="flex-1 bg-orange-500 text-white font-bold py-4 flex items-center justify-center text-lg">
            অর্ডার করুন
        </a>
    </div>

    <script>
        // Sticky Bar Auto Hide logic
        const stickyBar = document.getElementById('stickyBar');
        const checkoutSec = document.getElementById('checkout');

        window.addEventListener('scroll', () => {
            const rect = checkoutSec.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                stickyBar.classList.add('hide');
            } else {
                stickyBar.classList.remove('hide');
            }
        });
    </script>

</body>
</html>