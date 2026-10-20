<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/tracking_helper.php';
require_once __DIR__ . '/../includes/helpers/landing_profile_loader.php';

$pdo = baby_katha_db();
$current_page_filename = basename(__FILE__);
$assetBase = rtrim(BASE_URL, '/');
$checkoutProfile = baby_katha_get_checkout_profile_for_page($pdo, $current_page_filename);

$hotlinePhone = '01835441421';
$brandName = 'সততা বাজার';
$productTitle = 'ন্যাচারাল মেথির ছোঁয়া (মেথি মিক্স)';
?>
<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($productTitle) ?> - <?= htmlspecialchars($brandName) ?></title>
  <link rel="icon" type="image/svg+xml" href="/favicon.svg" /><link rel="alternate icon" href="/favicon.ico" />
  <?php render_tracking_codes($pdo, $current_page_filename, 'head'); ?>
  <link rel="stylesheet" href="<?php echo $assetBase ?: '..'; ?>/assets/css/tailwind.prod.css?v=<?php echo (string)(filemtime(__DIR__ . '/../assets/css/tailwind.prod.css') ?: time()); ?>" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Anek+Bangla:wght@600;700;800&display=swap" rel="stylesheet" />
  <style>
    body { font-family: 'Hind Siliguri', sans-serif; background-color: #F8FAFC; color: #1E293B; margin: 0; padding: 0; }
    .font-anek { font-family: 'Anek Bangla', sans-serif; }
    .pulse-btn { animation: pulse-green 1.8s infinite; }
    @keyframes pulse-green {
      0% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0.7); }
      70% { box-shadow: 0 0 0 14px rgba(22, 163, 74, 0); }
      100% { box-shadow: 0 0 0 0 rgba(22, 163, 74, 0); }
    }
    .btn-call { background: #16A34A !important; color: #FFFFFF !important; }
    .btn-wa { background: #25D366 !important; color: #FFFFFF !important; }
    .btn-order { background: #D97706 !important; color: #FFFFFF !important; }
  </style>
</head>
<body class="text-slate-800 antialiased pb-24 md:pb-0">
  <?php render_tracking_codes($pdo, $current_page_filename, 'body'); ?>

  <!-- Alert Banner -->
  <div style="background: linear-gradient(90deg, #DC2626 0%, #B45309 100%) !important; color: #FFFFFF !important; font-weight: 700; text-align: center; padding: 10px 14px; font-size: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.15);">
    🔥 আজকের অফার: রেগুলার ১৪০০৳ এর মেথি মিক্স মাত্র ৬৫০ টাকা + সারা দেশে হোম ডেলিভারি সম্পূর্ণ ফ্রি! 🔥
  </div>

  <!-- Hero Header -->
  <header style="background: linear-gradient(180deg, #F0FDF4 0%, #FFFFFF 100%); padding: 32px 16px; border-bottom: 1px solid #DCFCE7;">
    <div style="max-width: 1080px; margin: 0 auto;">
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-center">
        
        <!-- Left Column: Copy & CTAs -->
        <div class="text-center lg:text-left order-2 lg:order-1">
          <div style="display: inline-flex; align-items: center; gap: 8px; background: #DCFCE7; color: #166534; font-weight: 700; font-size: 13px; padding: 6px 14px; border-radius: 50px; border: 1px solid #86EFAC; margin-bottom: 14px;">
            <span style="width: 8px; height: 8px; border-radius: 50%; background: #16A34A;"></span>
            <span>১০০% খাঁটি ও ভেষজ গ্যাস্ট্রিক মেডিসিন</span>
          </div>

          <h1 style="color: #14532D; font-size: 34px; line-height: 1.25; margin: 0 0 12px 0; font-weight: 800;" class="font-anek md:text-5xl">
            ন্যাচারাল মেথির ছোঁয়া <br><span style="color: #D97706;">গ্যাস্ট্রিকের স্থায়ী সমাধান</span>
          </h1>

          <p style="color: #475569; font-size: 16px; line-height: 1.6; margin-bottom: 20px; font-weight: 500;">
            গ্যাস্ট্রিকের অসহ্য ব্যথা, আলসার, বুক জ্বালাপোড়া ও কোষ্ঠকাঠিন্য থেকে চিরতরে মুক্তি পান। রাসুলুল্লাহ (সাঃ) এর সুন্নতি নির্দেশনায় প্রস্তুত প্রাকৃতিক ভেষজ ফর্মুলা।
          </p>

          <!-- Pricing Badge -->
          <div style="background: #FFFFFF; border: 2px dashed #F59E0B; border-radius: 16px; padding: 16px; margin: 0 auto 24px auto; box-shadow: 0 4px 14px rgba(245,158,11,0.12); max-width: 440px;" class="lg:mx-0">
            <div style="display: flex; align-items: center; justify-content: center; gap: 14px;">
              <span style="color: #94A3B8; text-decoration: line-through; font-size: 18px; font-weight: 700;">১৪০০৳</span>
              <span style="font-size: 32px; font-weight: 800; color: #D97706;" class="font-anek">মাত্র ৬৫০ টাকা</span>
              <span style="background: #EF4444; color: #FFFFFF; font-size: 12px; font-weight: 800; padding: 4px 10px; border-radius: 50px;">৫৩% ছাড়</span>
            </div>
            <p style="color: #15803D; font-size: 13px; font-weight: 700; margin: 8px 0 0 0; text-align: center;">
              <i class="fa-solid fa-truck-fast"></i> সাথে পাচ্ছেন সারা বাংলাদেশে ক্যাশ অন ডেলিভারি একদম ফ্রি!
            </p>
          </div>

          <!-- Direct Website Order CTA Buttons -->
          <div style="display: flex; flex-direction: column; gap: 10px; align-items: center;" class="lg:items-start">
            <a href="#checkout" style="background: linear-gradient(135deg, #EA580C 0%, #D97706 100%) !important; color: #FFFFFF !important; display: inline-flex; align-items: center; justify-content: center; gap: 12px; padding: 16px 36px; border-radius: 50px; font-size: 20px; font-weight: 800; text-decoration: none; box-shadow: 0 10px 25px rgba(234,88,12,0.45); transition: transform 0.2s ease;" class="font-anek pulse-btn">
              <i class="fa-solid fa-cart-shopping text-xl" style="color: #FFFFFF !important;"></i>
              <span style="color: #FFFFFF !important;">সরাসরি অর্ডার করতে ক্লিক করুন (৬৫০৳)</span>
            </a>
            
            <p style="color: #64748B; font-size: 13px; margin: 4px 0 0 0; font-weight: 600;">
              🔒 ১০০% ক্যাশ অন ডেলিভারি • পণ্য হাতে পেয়ে চেক করে টাকা দিন
            </p>

            <div style="font-size: 13px; color: #64748B; font-weight: 600; margin-top: 2px;">
              প্রয়োজনে পরামর্শের জন্য: <a href="tel:<?= $hotlinePhone ?>" style="color: #16A34A; font-weight: 800; text-decoration: underline;"><i class="fa-solid fa-phone"></i> <?= $hotlinePhone ?></a> | <a href="https://wa.me/88<?= $hotlinePhone ?>?text=আমি%20ন্যাচারাল%20মেথির%20ছোঁয়া%20অর্ডার%20করতে%20চাই" target="_blank" style="color: #16A34A; font-weight: 800; text-decoration: underline;"><i class="fa-brands fa-whatsapp"></i> হোয়াটসঅ্যাপ</a>
            </div>
          </div>
        </div>

        <!-- Right Column: 3D Product Image -->
        <div class="order-1 lg:order-2 flex justify-center">
          <div style="position: relative; max-width: 380px; width: 100%;">
            <div style="position: absolute; inset: 0; background: #86EFAC; border-radius: 24px; filter: blur(20px); opacity: 0.35;"></div>
            <img src="<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/methi_mix_product.jpg" 
                 alt="ন্যাচারাল মেথির ছোঁয়া" 
                 style="position: relative; border-radius: 24px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); border: 4px solid #FFFFFF; width: 100%; display: block;" 
                 onerror="this.src='<?php echo htmlspecialchars($assetBase); ?>/storage/uploads/media/methi_bottles_crop.png'" />
            <div style="position: absolute; top: -12px; right: -12px; background: #DC2626; color: #FFFFFF; font-size: 12px; font-weight: 800; padding: 6px 14px; border-radius: 50px; box-shadow: 0 4px 10px rgba(220,38,38,0.4); border: 2px solid #FFFFFF; transform: rotate(4deg);">
              🔥 হট সেলিং
            </div>
          </div>
        </div>

      </div>
    </div>
  </header>

  <!-- Benefits & Hadith Section Component -->
  <?php require __DIR__ . '/components/methi_benefits_section.php'; ?>

  <!-- Checkout Section -->
  <div id="checkout" style="padding: 48px 16px; background-color: #F1F5F9;">
    <div style="max-width: 768px; margin: 0 auto;">
      <div style="background: #FFFFFF; border-radius: 24px; box-shadow: 0 15px 35px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid #E2E8F0;">
        
        <!-- High-Contrast Green Checkout Header (NO Faint / White Bug) -->
        <div style="background: linear-gradient(135deg, #15803D 0%, #14532D 100%) !important; color: #FFFFFF !important; padding: 24px 16px; text-align: center;">
          <h2 style="color: #FFFFFF !important; font-size: 26px; font-weight: 800; margin: 0 0 6px 0;" class="font-anek">ক্যাশ অন ডেলিভারিতে অর্ডার করুন</h2>
          <p style="color: #BBF7D0 !important; font-size: 15px; font-weight: 600; margin: 0;">
            নিচের ফর্মে আপনার নাম, মোবাইল নম্বর ও ঠিকানা দিন। ডেলিভারি চার্জ সম্পূর্ণ ফ্রি!
          </p>
        </div>

        <div style="padding: 24px 16px;">
          <?php
            if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
                require __DIR__ . '/../includes/sections/checkout_section.php';
            } else {
                echo '<div style="text-align: center; padding: 32px; color: #DC2626; font-weight: 700;">চেকআউট প্রোফাইল লোড হয়নি।</div>';
            }
          ?>
        </div>

      </div>
    </div>
  </div>

  <!-- Mobile Sticky Bottom Bar (100% Direct Website Order High-Converting Bar) -->
  <div style="position: fixed; bottom: 0; left: 0; width: 100%; z-index: 99999; background: #FFFFFF; border-top: 2px solid #E2E8F0; padding: 10px 14px; box-shadow: 0 -5px 25px rgba(0,0,0,0.18);" class="md:hidden">
    <div style="display: flex; gap: 8px; align-items: center; max-width: 500px; margin: 0 auto;">
      <a href="#checkout" style="flex: 1; background: linear-gradient(135deg, #EA580C 0%, #D97706 100%) !important; color: #FFFFFF !important; display: flex; align-items: center; justify-content: center; gap: 8px; padding: 14px 12px; border-radius: 14px; font-weight: 800; font-size: 16px; text-decoration: none; box-shadow: 0 4px 15px rgba(234,88,12,0.4);" class="font-anek pulse-btn">
        <i class="fa-solid fa-cart-shopping" style="color: #FFFFFF !important;"></i>
        <span style="color: #FFFFFF !important;">অর্ডার করুন — মাত্র ৬৫০৳ (ফ্রি ডেলিভারি)</span>
      </a>
      <a href="https://wa.me/88<?= $hotlinePhone ?>?text=আমি%20ন্যাচারাল%20মেথির%20ছোঁয়া%20অর্ডার%20করতে%20চাই" target="_blank" style="width: 48px; height: 48px; background: #25D366 !important; color: #FFFFFF !important; display: flex; align-items: center; justify-content: center; border-radius: 14px; font-size: 24px; text-decoration: none; box-shadow: 0 4px 12px rgba(37,211,102,0.35); flex-shrink: 0;" title="হোয়াটসঅ্যাপে চ্যাট">
        <i class="fa-brands fa-whatsapp" style="color: #FFFFFF !important;"></i>
      </a>
    </div>
  </div>

  <!-- Footer -->
  <footer style="background-color: #0F172A; color: #94A3B8; padding: 32px 16px; text-align: center; font-size: 14px; border-top: 1px solid #1E293B;">
    <div style="max-width: 600px; margin: 0 auto;">
      <p style="font-weight: 800; color: #FFFFFF; font-size: 18px; margin: 0 0 4px 0;" class="font-anek"><?= htmlspecialchars($brandName) ?></p>
      <p style="font-size: 13px; color: #94A3B8; margin: 0 0 10px 0;">হটলাইন: <a href="tel:<?= $hotlinePhone ?>" style="color: #F59E0B; font-weight: 800; text-decoration: none;"><?= $hotlinePhone ?></a></p>
      <p style="font-size: 12px; color: #64748B; margin: 0;">&copy; <?= date('Y') ?> <?= htmlspecialchars($brandName) ?>. All rights reserved.</p>
    </div>
  </footer>

</body>
</html>
