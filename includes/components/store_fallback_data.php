<?php
declare(strict_types=1);

/**
 * Fallback Curated Products Data for Kintecay Storefront
 * Modular extraction to adhere strictly to Rule 3 safe buffer (< 210 lines).
 */

if (!function_exists('kintecay_fallback_products')) {
    function kintecay_fallback_products(): array
    {
        return [
            [
                'id' => 1, 'title' => 'হ্যান্ডমেড বেবি নকশিকাঁথা সেট (৪ পিস)', 'slug' => 'handmade-baby-nakshikantha-set-4pcs',
                'category' => 'fashion', 'category_name' => 'পোশাক ও ফ্যাশন', 'price' => 1250, 'regular_price' => 1667, 'discount' => 25,
                'image' => 'storage/uploads/media/IMG-20251101-WA0002.jpg', 'rating' => 4.9, 'reviews' => 150, 'is_flash_sale' => true, 'badge' => 'বেস্ট সেলার',
                'description' => '১০০% সুতি নরম কাপড়ে দক্ষ কারিগরদের নিখুঁত হাতে সেলাই করা বেবি নকশিকাঁথা সেট।', 'landing_url' => 'product.php?id=1'
            ],
            [
                'id' => 2, 'title' => 'সুন্দরবনের খাঁটি প্রাকৃতিক মধু (১ কেজি)', 'slug' => 'sundarban-pure-honey-1kg',
                'category' => 'health', 'category_name' => 'স্বাস্থ্য ও অর্গানিক', 'price' => 950, 'regular_price' => 1583, 'discount' => 40,
                'image' => 'https://images.unsplash.com/photo-1558642452-9d2a7deb7f62?w=800&auto=format&fit=crop&q=80', 'rating' => 4.9, 'reviews' => 210, 'is_flash_sale' => true, 'badge' => '১০০% খাঁটি',
                'description' => 'সুন্দরবনের গভীর অরণ্য থেকে সংগৃহীত ১০০% খাঁটি ও প্রাকৃতিক মধু। কোনো প্রকার কৃত্রিম চিনি বা কেমিক্যাল মুক্ত।', 'landing_url' => 'product.php?id=2'
            ],
            [
                'id' => 3, 'title' => 'বেবি প্যান্ট ডায়াপার কম্বো অফার (৪ পিস)', 'slug' => 'baby-pant-diaper-combo-4pcs',
                'category' => 'kids-item', 'category_name' => 'বাচ্চাদের পণ্য', 'price' => 700, 'regular_price' => 950, 'discount' => 26,
                'image' => 'storage/uploads/media/diaper_bundle_4pcs.webp', 'rating' => 4.9, 'reviews' => 185, 'is_flash_sale' => true, 'badge' => '🔥 সেরা অফার',
                'description' => 'প্রিমিয়াম সুপার সফট কটন প্যান্ট ডায়াপার ৪ পিস কম্বো প্যাক। লিকপ্রুফ ও অ্যান্টি-র‍্যাশ প্রোটেকশন।', 'landing_url' => 'product.php?id=14'
            ],
            [
                'id' => 4, 'title' => 'অর্গানিক এক্সট্রা ভার্জিন কোকোনাট অয়েল (৫০০ মি.লি.)', 'slug' => 'organic-extra-virgin-coconut-oil',
                'category' => 'health', 'category_name' => 'স্বাস্থ্য ও অর্গানিক', 'price' => 550, 'regular_price' => 611, 'discount' => 10,
                'image' => 'https://images.unsplash.com/photo-1620916566398-39f1143ab7be?w=800&auto=format&fit=crop&q=80', 'rating' => 4.8, 'reviews' => 94, 'is_flash_sale' => true, 'badge' => 'কোল্ড প্রেস্ড',
                'description' => 'খাঁটি নারিকেল থেকে কোল্ড প্রেস পদ্ধতিতে তৈরি স্বাস্থ্যকর এক্সট্রা ভার্জিন অয়েল।', 'landing_url' => 'product.php?id=4'
            ],
            [
                'id' => 5, 'title' => 'প্রাকৃতিক সরিষার দানা হেডগার্ড নিউবর্ন পিলো', 'slug' => 'natural-mustard-seeds-headguard-pillow',
                'category' => 'kids-item', 'category_name' => 'বাচ্চাদের পণ্য', 'price' => 690, 'regular_price' => 1050, 'discount' => 34,
                'image' => 'storage/uploads/media/media_20260206_020407_44f08d55.jpeg', 'rating' => 4.9, 'reviews' => 240, 'is_flash_sale' => true, 'badge' => '⭐ ১০০% কটন কাভার',
                'description' => 'বাচ্চার মাথার সঠিক ও সুন্দর গোল শেপ নিশ্চিত করার জন্য ১০০% প্রাকৃতিক সরিষার দানা দিয়ে তৈরি নিরাপদ হেডগার্ড পিলো।', 'landing_url' => 'product.php?id=21'
            ],
            [
                'id' => 6, 'title' => 'খাঁটি সরিষার তৈল - কাঠের ঘানি ভাঙা (১ লিটার)', 'slug' => 'mustard-oil-wood-pressed-1l',
                'category' => 'groceries', 'category_name' => 'খাদ্য ও মুদি', 'price' => 340, 'regular_price' => 400, 'discount' => 15,
                'image' => 'https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=800&auto=format&fit=crop&q=80', 'rating' => 4.9, 'reviews' => 180, 'is_flash_sale' => false, 'badge' => 'কাঠের ঘানি',
                'description' => 'দেশি লাল সরিষা থেকে কাঠের ঘানিতে ভাঙানো শতভাগ খাঁটি ও তীব্র ঝাঁঝযুক্ত সরিষার তেল।', 'landing_url' => 'product.php?id=6'
            ],
            [
                'id' => 7, 'title' => 'প্রিমিয়াম তুলসীমালা সুগন্ধি পোলাও চাল (৫ কেজি)', 'slug' => 'premium-tulsimala-rice-5kg',
                'category' => 'groceries', 'category_name' => 'খাদ্য ও মুদি', 'price' => 650, 'regular_price' => 750, 'discount' => 13,
                'image' => 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=800&auto=format&fit=crop&q=80', 'rating' => 4.9, 'reviews' => 135, 'is_flash_sale' => false, 'badge' => 'সুগন্ধি চাল',
                'description' => 'শেরপুরের ঐতিহ্যবাহী ছোট দানার তুলসীমালা চাল, পোলাও ও বিরিয়ানির জন্য সেরা সুবাস।', 'landing_url' => 'product.php?id=7'
            ],
            [
                'id' => 8, 'title' => 'হ্যান্ডক্রাফটেড নরম সুতি বেবি ঝিনুক কাঁথা', 'slug' => 'handcrafted-baby-jhinuk-kantha',
                'category' => 'fashion', 'category_name' => 'পোশাক ও ফ্যাশন', 'price' => 450, 'regular_price' => 600, 'discount' => 25,
                'image' => 'https://images.unsplash.com/photo-1596870230751-ebdfce98ec42?w=800&auto=format&fit=crop&q=80', 'rating' => 4.8, 'reviews' => 74, 'is_flash_sale' => false, 'badge' => 'হাতে সেলাই',
                'description' => 'নবজাতকের সংবেদনশীল ত্বকের জন্য উপযোগী সুপার সফট সুতি কাপড়ের ঝিনুক পাড়ের কাঁথা।', 'landing_url' => 'product.php?id=8'
            ],
            [
                'id' => 9, 'title' => 'গাওয়া ঘি - পাবনার ঐতিহ্যবাহী দানাদার (৫০০ গ্রাম)', 'slug' => 'pabna-ghee-traditional-500g',
                'category' => 'groceries', 'category_name' => 'খাদ্য ও মুদি', 'price' => 780, 'regular_price' => 950, 'discount' => 18,
                'image' => 'https://images.unsplash.com/photo-1631451095765-2c91616fc9e6?w=800&auto=format&fit=crop&q=80', 'rating' => 5.0, 'reviews' => 310, 'is_flash_sale' => false, 'badge' => '১০০% খাঁটি ঘি',
                'description' => 'পাবনার চাটমোহরের খাঁটি গাভীর দুধের মালাই থেকে সনাতন পদ্ধতিতে তৈরি সোনালী দানাদার গাওয়া ঘি।', 'landing_url' => 'product.php?id=9'
            ],
            [
                'id' => 10, 'title' => 'বেবি সেফটি সিলিকন ফিডার ও ফ্রুট টিথার', 'slug' => 'baby-safety-silicone-feeder-teether',
                'category' => 'kids-item', 'category_name' => 'বাচ্চাদের পণ্য', 'price' => 290, 'regular_price' => 450, 'discount' => 35,
                'image' => 'https://images.unsplash.com/photo-1594824813588-e25f826372d8?w=800&auto=format&fit=crop&q=80', 'rating' => 4.7, 'reviews' => 53, 'is_flash_sale' => false, 'badge' => 'BPA ফ্রি',
                'description' => 'শিশুর ফল খাওয়ার জন্য নিরাপদ ফুড-গ্রেড নরম সিলিকন টিথার নিপল ফিডার।', 'landing_url' => 'product.php?id=10'
            ],
            [
                'id' => 11, 'title' => 'ন্যাচারাল হারবাল হেয়ার অয়েল (২০০ মি.লি.)', 'slug' => 'natural-herbal-hair-oil-200ml',
                'category' => 'health', 'category_name' => 'স্বাস্থ্য ও অর্গানিক', 'price' => 650, 'regular_price' => 850, 'discount' => 24,
                'image' => 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?w=800&auto=format&fit=crop&q=80', 'rating' => 4.9, 'reviews' => 142, 'is_flash_sale' => false, 'badge' => '১০০% ন্যাচারাল',
                'description' => 'চুল পড়া বন্ধ ও নতুন চুল গজাতে সম্পূর্ণ প্রাকৃতিক কোল্ড-প্রেসড হারবাল অয়েল।', 'landing_url' => 'product.php?id=11'
            ],
            [
                'id' => 12, 'title' => 'বেবি অ্যান্টি-ফ্ল্যাট হেড মেমোরি ফোম পিলো', 'slug' => 'baby-anti-flat-head-pillow',
                'category' => 'kids-item', 'category_name' => 'বাচ্চাদের পণ্য', 'price' => 520, 'regular_price' => 750, 'discount' => 31,
                'image' => 'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?w=800&auto=format&fit=crop&q=80', 'rating' => 4.8, 'reviews' => 98, 'is_flash_sale' => false, 'badge' => 'অর্থোপেডিক',
                'description' => 'নবজাতকের মাথার সঠিক গোল আকৃতি নিশ্চিত করার জন্য আরামদায়ক মেমোরি ফোম পিলো।', 'landing_url' => 'product.php?id=12'
            ],
            [
                'id' => 13, 'title' => 'অর্গানিক নিম ও তুলসি স্কিন ডিটক্স ফেসপ্যাক', 'slug' => 'organic-neem-tulsi-skin-detox-facepack',
                'category' => 'health', 'category_name' => 'স্বাস্থ্য ও অর্গানিক', 'price' => 390, 'regular_price' => 550, 'discount' => 29,
                'image' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&auto=format&fit=crop&q=80', 'rating' => 4.8, 'reviews' => 79, 'is_flash_sale' => false, 'badge' => '১০০% ভেষজ',
                'description' => 'ত্বকের তৈলাক্ত ভাব ও দাগ দূর করতে ১০০% ভেষজ নিম ও তুলসি ফেসপ্যাক।', 'landing_url' => 'product.php?id=13'
            ],
            [
                'id' => 14, 'title' => 'খাঁটি হোমমেড শাহী স্পাইস ও মশলা কম্বো', 'slug' => 'homemade-shahi-spice-masala-combo',
                'category' => 'groceries', 'category_name' => 'খাদ্য ও মুদি', 'price' => 790, 'regular_price' => 950, 'discount' => 17,
                'image' => 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=800&auto=format&fit=crop&q=80', 'rating' => 4.9, 'reviews' => 110, 'is_flash_sale' => false, 'badge' => '১০০% খাঁটি',
                'description' => 'বাছাইকৃত দেশি খাঁটি গোটা মশলা, গোলমরিচ, দারুচিনি, এলাচ ও জিরার সুগন্ধি কম্বো প্যাক।', 'landing_url' => 'product.php?id=14'
            ],
        ];
    }
}
