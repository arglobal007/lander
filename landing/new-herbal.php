<?php
// ==========================================
// কনফিগারেশন সেটিংস
// ==========================================
$productName      = "Adfire Gold Performance Capsules";
$phone_display    = "+8801836-291136";   
$phone_link       = "01836291136";       
$whatsapp_number  = "8801836291136";     

$regular_price    = "৳১,২৩০";
$sale_price       = "৳৮৯০";
$order_anchor     = "#checkout"; 
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
?>

<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $productName; ?></title>
    <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>

    <!-- Tailwind CSS -->
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css"><script>window.tailwind = window.tailwind || { config: {} };</script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>

    <style>
        body {
            font-family: 'DM Sans', sans-serif;
            background: #000;
            color: #e8dcc0;
            scroll-behavior: smooth;
        }
        .display {
            font-family: 'Bebas Neue', sans-serif;
            letter-spacing: -0.02em;
        }
        /* সাদা বক্স ফিক্স করার জন্য ফর্মের কন্টেইনার */
        #order-form-container iframe, #order-form-container form {
            background: white !important;
            padding: 20px !important;
            border-radius: 15px !important;
        }
    </style>

    <!-- পিক্সেল কোড যদি অটো কাজ না করে তবে এখানে আপনার আইডিটি দিন -->
    <!-- বর্তমানে সিস্টেম থেকে কানেক্ট থাকলে এটি অটোমেটিক কাজ করবে -->
</head>

<body class="bg-black text-[#e8dcc0] overflow-x-hidden">

    <!-- HERO SECTION -->
    <section class="min-h-screen flex items-center bg-gradient-to-br from-black via-[#111] to-[#1a140d]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 grid lg:grid-cols-2 gap-8 sm:gap-12 items-center py-12 sm:py-20 w-full min-w-0">
            <!-- Left Content -->
            <div class="min-w-0">
                <div class="inline-flex items-center gap-2 border border-yellow-400/30 bg-yellow-400/5 px-4 py-2 rounded-full text-yellow-400 text-sm font-semibold uppercase tracking-wide">
                    <span class="w-2 h-2 bg-yellow-400 rounded-full animate-pulse"></span>
                    USA Manufactured • GMP Certified
                </div>

                <h1 class="display text-4xl sm:text-6xl md:text-[85px] leading-[0.9] mt-6 break-words">
                    ADFIRE<br>
                    <span class="text-yellow-400">GOLD</span><br>
                    PERFORMANCE
                </h1>

                <p class="text-gray-400 mt-6 max-w-md leading-relaxed text-base sm:text-lg">
                    প্রিমিয়াম পমেগ্রানেট থেকে <span class="text-yellow-400 font-semibold">90% এলাজিক এসিড</span> সমৃদ্ধ। বৈজ্ঞানিকভাবে প্রমাণিত ফর্মুলা দিয়ে আপনার শক্তি ও ভাইটালিটি বাড়ান।
                </p>

                <div class="flex items-end gap-4 mt-8">
                    <div>
                        <span class="line-through text-gray-500"><?php echo $regular_price; ?></span>
                        <div class="display text-yellow-400 text-4xl sm:text-5xl md:text-6xl"><?php echo $sale_price; ?></div>
                    </div>
                    <span class="bg-orange-500 text-white px-3 py-1 rounded font-bold text-sm mb-2">২৮% ছাড়!</span>
                </div>

                <div class="flex gap-4 mt-8 flex-wrap">
                    <a href="<?php echo $order_anchor; ?>" class="bg-yellow-400 text-black font-bold px-6 sm:px-8 py-4 sm:py-5 rounded-lg shadow-lg hover:bg-yellow-300 transition flex items-center gap-2 text-lg sm:text-xl transform hover:scale-105">
                        <i class="fa-solid fa-cart-shopping"></i> অর্ডার করুন
                    </a>
                    <a href="tel:<?php echo $phone_link; ?>" class="border border-yellow-400 text-yellow-400 font-bold px-5 sm:px-6 py-4 sm:py-5 rounded-lg hover:bg-yellow-400/10 transition flex items-center gap-2 text-lg sm:text-xl">
                        <i class="fa-solid fa-phone"></i> কল করুন
                    </a>
                </div>
            </div>

            <!-- Right Image -->
            <div class="flex justify-center min-w-0 w-full">
                <img src="https://dailykart.xyz/wp-content/uploads/2026/02/692fedf089f04_800x800.jpg" class="max-w-full sm:max-w-md drop-shadow-[0_0_40px_rgba(255,215,0,0.2)] hover:scale-105 transition duration-500 rounded-xl" alt="Adfire Gold"/>
            </div>
        </div>
    </section>

    <!-- FEATURES & USAGE (Shortened for brevity) -->
    <section class="py-20 bg-[#111] text-center">
        <div class="max-w-4xl mx-auto px-6">
             <h2 class="display text-5xl md:text-6xl mb-6">কেন <span class="text-yellow-400">ADFIRE GOLD?</span></h2>
             <div class="grid md:grid-cols-3 gap-8 mt-12">
                 <div class="p-6 bg-[#181818] rounded-xl border border-white/5">
                     <i class="fa-solid fa-bolt text-yellow-400 text-3xl mb-4"></i>
                     <h3 class="display text-2xl">এনার্জি বুস্ট</h3>
                 </div>
                 <div class="p-6 bg-[#181818] rounded-xl border border-white/5">
                     <i class="fa-solid fa-shield-heart text-yellow-400 text-3xl mb-4"></i>
                     <h3 class="display text-2xl">প্রাকৃতিক উপাদান</h3>
                 </div>
                 <div class="p-6 bg-[#181818] rounded-xl border border-white/5">
                     <i class="fa-solid fa-check-circle text-yellow-400 text-3xl mb-4"></i>
                     <h3 class="display text-2xl">GMP সার্টিফাইড</h3>
                 </div>
             </div>
        </div>
    </section>

    <!-- CHECKOUT SECTION -->
    <section id="checkout" class="py-24 bg-black">
        <div class="max-w-4xl mx-auto px-6">
            <h2 class="display text-6xl text-center mb-10">
                আজই <span class="text-yellow-400">অর্ডার</span> করুন
            </h2>

            <div class="flex justify-center items-end gap-6 mb-10">
                <span class="line-through text-gray-500 text-2xl"><?php echo $regular_price; ?></span>
                <span class="display text-yellow-400 text-7xl"><?php echo $sale_price; ?></span>
            </div>

            <!-- সাদা বক্স ফিক্সড: bg-white সরিয়ে দিয়েছি, এটি ফর্ম লোড হলে অটো আসবে -->
            <div id="order-form-container" class="text-left">
                <?php
                $helperPath = __DIR__ . '/../includes/landing_checkout_helper.php';
                if (file_exists($helperPath)) {
                    require_once $helperPath;
                    if(function_exists('baby_katha_render_landing_checkout')) {
                        // এই ফাংশনটিই আপনার পিক্সেল এবং ফর্ম দুটোকেই কন্ট্রোল করে
                        baby_katha_render_landing_checkout(__FILE__);
                    }
                }
                ?>
            </div>

            <div class="flex justify-center gap-4 flex-wrap mt-12">
                <a href="tel:<?php echo $phone_link; ?>" class="bg-yellow-400 text-black font-bold px-8 py-4 rounded-lg hover:bg-yellow-300 transition flex items-center gap-2">
                    <i class="fa-solid fa-phone"></i> <?php echo $phone_display; ?>
                </a>
                <a href="https://wa.me/<?php echo $whatsapp_number; ?>" target="_blank" class="bg-green-600 text-white font-bold px-8 py-4 rounded-lg hover:bg-green-500 transition flex items-center gap-2">
                    <i class="fa-brands fa-whatsapp text-xl"></i> WhatsApp করুন
                </a>
            </div>
        </div>
    </section>

    <footer class="py-10 bg-black border-t border-[#222] text-center text-gray-600">
        <p>&copy; <?php echo date('Y'); ?> <?php echo $productName; ?>. All rights reserved.</p>
    </footer>

</body>
</html>