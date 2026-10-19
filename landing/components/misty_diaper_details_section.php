<?php
/**
 * Misty Pant Diaper Story Steps & Offer Package Cards Component
 * FAANG Modular Rule 3 Compliant (< 45 lines).
 * 
 * @var string $assetBase
 * @var int $pkg4Id
 * @var int $pkg5Id
 * @var int $pkg6Id
 * @var string $supportPhone
 * @var string $supportPhoneRaw
 */
?>
<!-- STEP 1: নরম ও র‍্যাশ-ফ্রি ফেব্রিক -->
<?php render_diaper_story_step([
  'title' => 'সোনামণির ত্বকের জন্য ১০০% নরম ও র‍্যাশ-ফ্রি',
  'desc' => '১০০% সফট কটন ফেব্রিক ও ওয়াটারপ্রুফ ব্যারিয়ার থাকায় প্রস্রাব বা পানি বাইরে লিক করে না এবং বাচ্চার ত্বক থাকে শুষ্ক ও কোমল।',
  'badges' => [['🌿 কেমিক্যাল ফ্রি', 'bg-emerald-50 text-emerald-800 border-emerald-100'], ['💧 সম্পূর্ণ ওয়াটারপ্রুফ', 'bg-blue-50 text-blue-800 border-blue-100'], ['🧼 সহজে ওয়াশযোগ্য', 'bg-amber-50 text-amber-800 border-amber-100'], ['👶 ০–৩ বছর ফিট', 'bg-purple-50 text-purple-800 border-purple-100']],
  'images' => ['media_20251119_013114_23a5a6a4.jpg', 'media_20251119_013134_3935eb5e.jpg']
], $assetBase); ?>

<!-- খন্ড ১: ৪ পিস অফার ব্লক -->
<?php render_diaper_offer_card('৪ পিস', 650, 1000, '⭐ বেস্ট ভ্যালু অফার', 'bg-orange-100 text-orange-800', 'bg-orange-600 hover:bg-orange-700', $pkg4Id, $supportPhone, $supportPhoneRaw); ?>

<!-- STEP 2: সাশ্রয় ও ওয়াশেবল স্থায়িত্ব -->
<?php render_diaper_story_step(['title' => 'প্রতি মাসে হাজার টাকার সাশ্রয় · বারবার ব্যবহারযোগ্য', 'desc' => 'ওয়ান-টাইম ডায়াপারের পেছনে প্রতি মাসে হাজার হাজার টাকা অপচয় না করে, এই ওয়াশেবল ডায়াপার বারবার ধুয়ে শুকিয়ে মাসের পর মাস ব্যবহার করতে পারবেন।', 'bg' => 'bg-[#fefcf7]', 'images' => ['media_20251119_013145_ca5d5179.jpg', 'media_20251119_013114_010444b0.jpg']], $assetBase); ?>

<!-- খন্ড ২: ৫ পিস অফার ব্লক -->
<?php render_diaper_offer_card('৫ পিস', 799, 1350, '💎 মেগা সেভিংস অফার', 'bg-blue-100 text-blue-800', 'bg-blue-600 hover:bg-blue-700', $pkg5Id, $supportPhone, $supportPhoneRaw); ?>

<!-- STEP 3: ক্যাশ অন ডেলিভারি ও শতভাগ নিশ্চিন্তে কেনাকাটা -->
<?php 
$trustStoreTitle = (!empty($diaperStoreName) ? $diaperStoreName : 'মিষ্টি রানী শপ') . ' থেকে শতভাগ নিশ্চিন্তে কিনুন';
render_diaper_story_step(['title' => $trustStoreTitle, 'desc' => 'অগ্রিম কোনো টাকা দিতে হবে না। পার্সেল হাতে পেয়ে কোয়ালিটি দেখে তারপর মূল্য পরিশোধ করবেন।', 'trust' => true, 'images' => ['media_20251119_013115_0a74ebba.jpg', 'media_20251119_013115_d088485c.jpg']], $assetBase); 
?>

<!-- খন্ড ৩: ৬ পিস অফার ব্লক -->
<?php render_diaper_offer_card('৬ পিস', 899, 1600, '👑 সুপার কম্বো অফার', 'bg-purple-100 text-purple-800', 'bg-purple-600 hover:bg-purple-700', $pkg6Id, $supportPhone, $supportPhoneRaw); ?>
