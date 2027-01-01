<?php
declare(strict_types=1);

/**
 * Universal Storefront Localization Helper (i18n)
 * Provides server-side bilingual rendering for Lander storefronts.
 * Strict English default across all master and tenant shops.
 * 
 * Strict Line Limit: strictly < 150 lines (FAANG Modular Rule 3)
 * @version 1.0.0
 */

if (!function_exists('lander_current_lang')) {
    /**
     * Get the active language code.
     * Strictly defaults to 'en' (English).
     */
    function lander_current_lang(): string
    {
        $lang = $_COOKIE['_kb_lang'] ?? '';
        if (in_array($lang, ['en', 'bn'], true)) return $lang;
        // Maya Moni Shop: Bangla-first storefront (landing pages are
        // Bangla); the EN/BN toggle still works once a visitor picks one.
        return lander_is_mayamoni_host() ? 'bn' : 'en';
    }
}

if (!function_exists('lander_is_ayan_host')) {
    /** Ayan Shop (tenant 6) storefront host check. */
    function lander_is_ayan_host(): bool
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        return in_array($host, ['ayanbrand.com', 'www.ayanbrand.com'], true);
    }
}

if (!function_exists('lander_is_mayamoni_host')) {
    /** Maya Moni Shop (tenant 5) storefront host check. */
    function lander_is_mayamoni_host(): bool
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;
        return in_array($host, ['mayamonibd.com', 'www.mayamonibd.com'], true);
    }
}

if (!function_exists('lander_t')) {
    /**
     * Bilingual text selector.
     * Outputs English by default, or Bangla if 'bn' is active.
     */
    function lander_t(string $key, string $en, string $bn): string
    {
        // Ayan Shop: category vocabulary is always Bangla, even when the
        // storefront language toggle is on English.
        if (lander_is_ayan_host()) {
            if ($key === 'all_products' || $key === 'all') return 'সব পণ্য';
            if ($key === 'view_all_products') return 'সব পণ্য দেখুন';
            // Ayan homepage labels are Bangla-first (mobile audit 2027-01-01).
            $ayanBn = ['categories_title'=>'ক্যাটাগরি সমূহ','on_sale'=>'অন সেল','ends_in'=>'সময় বাকি:','order_now'=>'অর্ডার নাও','order_now_btn'=>'এখনই অর্ডার করুন','order_btn'=>'অর্ডার করুন','see_more'=>'আরও দেখুন','view_all'=>'সব দেখুন'];
            if (isset($ayanBn[$key])) return $ayanBn[$key];
        }
        return lander_current_lang() === 'bn' ? $bn : $en;
    }
}

if (!function_exists('lander_i18n_attr')) {
    /**
     * Output data-i18n attribute for client-side syncing.
     */
    function lander_i18n_attr(string $key): string
    {
        return 'data-i18n="' . htmlspecialchars($key) . '"';
    }
}

if (!function_exists('lander_translate_category')) {
    /**
     * Translate well-known Bengali category names to English.
     */
    function lander_translate_category(string $catName): string
    {
        if (lander_is_mayamoni_host()) {
            // Maya Moni Shop (tenant 5): one Bangla category vocabulary on
            // nav, filter, breadcrumb and cards.
            static $mayaCategoryMap = [
                'Diapers' => 'ডায়াপার', 'Diaper' => 'ডায়াপার',
                'ডায়াপার' => 'ডায়াপার', 'ডায়পার' => 'ডায়াপার', 'ডায়পার' => 'ডায়াপার',
                'Handmade Katha' => 'নকশী কাঁথা', 'Handmade Nakshi Katha' => 'নকশী কাঁথা',
                'Baby Nakshi Katha' => 'নকশী কাঁথা', 'বেবি নকশিকাঁথা' => 'নকশী কাঁথা',
                'Waterproof Bedsheet' => 'ওয়াটারপ্রুফ বেডশিট', 'Bedsheet' => 'ওয়াটারপ্রুফ বেডশিট',
                'Baby Items' => 'বাচ্চাদের পণ্য', 'Baby Item' => 'বাচ্চাদের পণ্য',
                'All Products' => 'সকল পণ্য', 'All' => 'সকল পণ্য',
            ];
            $trimmedMaya = trim($catName);
            return $mayaCategoryMap[$trimmedMaya] ?? $trimmedMaya;
        }
        if (lander_is_ayan_host()) {
            // Ayan Shop (tenant 6): one Bangla category vocabulary on
            // nav, filter, breadcrumb and cards, whatever the source
            // label or language toggle says.
            static $ayanCategoryMap = [
                'Diapers' => 'ডায়াপার', 'Diaper' => 'ডায়াপার',
                'ডায়াপার' => 'ডায়াপার', 'ডায়পার' => 'ডায়াপার', 'ডায়পার' => 'ডায়াপার',
                'Handmade Katha' => 'নকশী কাঁথা', 'Handmade Nakshi Katha' => 'নকশী কাঁথা',
                'Baby Nakshi Katha' => 'নকশী কাঁথা', 'বেবি নকশিকাঁথা' => 'নকশী কাঁথা',
                'Baby Items' => 'বাচ্চাদের পণ্য', 'Baby Item' => 'বাচ্চাদের পণ্য',
                'All Products' => 'সব পণ্য', 'All' => 'সব পণ্য',
                'সকল পণ্য' => 'সব পণ্য', 'সব প্রোডাক্ট' => 'সব পণ্য', 'সব' => 'সব পণ্য',
                'Baby Pillows' => 'সরিষা বালিশ', 'বেবি পিলো' => 'সরিষা বালিশ',
            ];
            $trimmedAyan = trim($catName);
            return $ayanCategoryMap[$trimmedAyan] ?? $trimmedAyan;
        }
        if (lander_current_lang() === 'bn') {
            return $catName;
        }

        static $categoryMap = [
            'সকল পণ্য' => 'All Products', 'সব' => 'All', 'সব প্রোডাক্ট' => 'All Products',
            'বাচ্চাদের পণ্য' => 'Baby Items', 'খাদ্য ও মুদি' => 'Grocery & Foods',
            'পোশাক ও ফ্যাশন' => 'Fashion & Clothing', 'স্বাস্থ্য ও অর্গানিক' => 'Health & Organic',
            'ঘরের জিনিসপত্র' => 'Home & Living', 'ইলেকট্রনিক্স' => 'Electronics',
            'বিশেষ অফার' => 'Special Offers', 'অফার' => 'Offers',
            'ডায়পার' => 'Diapers', 'ডায়াপার' => 'Diapers',
            'প্যান্ট ডায়পার' => 'Pant Diapers', 'প্যান্ট ডায়াপার' => 'Pant Diapers',
            'স্কার্ট ডায়াপার' => 'Skirt Diapers', 'বাচ্চাদের বিছানা' => 'Baby Bedding',
            'বেবি নকশিকাঁথা' => 'Baby Nakshi Katha', 'নকশী কাঁথা' => 'Handmade Nakshi Katha',
            'প্রিমিয়াম কাঁথা' => 'Premium Katha', 'ডায়াপার ও ব্যাগ' => 'Diapers & Bags',
            'ডায়াপার ও ব্যাগ' => 'Diapers & Bags', 'খেলনা সামগ্রী' => 'Baby Toys',
            'খেলনা' => 'Baby Toys', 'বেবি টয়' => 'Baby Toys',
            'বেবি কেয়ার' => 'Baby Care', 'বেবি কেয়ার' => 'Baby Care',
            'বেবি ড্রেস' => 'Baby Dresses', 'বেবি পিলো' => 'Baby Pillows',
            'বেবি ডায়াপার' => 'Baby Diapers', 'বেবি ডায়াপার' => 'Baby Diapers',
            'বেবি ফিডার' => 'Baby Feeders', 'বেবি কম্বল' => 'Baby Blankets',
            'বেবি ওয়াইপস' => 'Baby Wipes', 'ম্যাজিক কেলিগ্রাফি' => 'Magic Calligraphy Books',
            'শীতের পোশাক' => 'Winter Clothing', 'ব্যাগ' => 'Bags',
        ];

        $trimmed = trim($catName);
        return $categoryMap[$trimmed] ?? $trimmed;
    }
}

if (!function_exists('lander_translate_badge')) {
    /**
     * Translate product card badges (e.g. হট অফার -> Hot Offer).
     */
    function lander_translate_badge(?string $badge): string
    {
        if ($badge === null || trim($badge) === '') {
            return '';
        }
        if (lander_is_ayan_host()) {
            return trim($badge);
        }
        if (lander_current_lang() === 'bn') {
            return $badge;
        }

        static $badgeMap = [
            'হট অফার' => 'Hot Offer',
            'হট ডিল' => 'Hot Deal',
            'নতুন' => 'New',
            'নতুন কালেকশন' => 'New Collection',
            'জনপ্রিয়' => 'Popular',
            'বেস্ট সেলার' => 'Best Seller',
            'অফার' => 'Special Offer',
            'বিশেষ অফার' => 'Special Offer',
        ];

        $trimmed = trim($badge);
        return $badgeMap[$trimmed] ?? $trimmed;
    }
}

if (!function_exists('lander_translate_district')) {
    /**
     * Translate district names to English when English is active (All 64 Districts).
     */
    function lander_translate_district(string $distName): string
    {
        if (lander_current_lang() === 'bn') {
            return $distName;
        }

        static $districtMap = [
            'ঢাকা' => 'Dhaka', 'গাজীপুর' => 'Gazipur', 'নারায়ণগঞ্জ' => 'Narayanganj',
            'চট্টগ্রাম' => 'Chattogram', 'সিলেট' => 'Sylhet', 'রাজশাহী' => 'Rajshahi',
            'খুলনা' => 'Khulna', 'বরিশাল' => 'Barishal', 'রংপুর' => 'Rangpur',
            'ময়মনসিংহ' => 'Mymensingh', 'কুমিল্লা' => 'Cumilla', 'বগুড়া' => 'Bogura',
            'যশোর' => 'Jashore', 'কক্সবাজার' => "Cox's Bazar", 'নোয়াখালী' => 'Noakhali',
            'ফেনী' => 'Feni', 'ব্রাহ্মণবাড়িয়া' => 'Brahmanbaria', 'চাঁদপুর' => 'Chandpur',
            'লক্ষ্মীপুর' => 'Lakshmipur', 'টাঙ্গাইল' => 'Tangail', 'কিশোরগঞ্জ' => 'Kishoreganj',
            'নরসিংদী' => 'Narsingdi', 'মানিকগঞ্জ' => 'Manikganj', 'মুন্সীগঞ্জ' => 'Munshiganj',
            'ফরিদপুর' => 'Faridpur', 'মাদারীপুর' => 'Madaripur', 'শরীয়তপুর' => 'Shariatpur',
            'গোপালগঞ্জ' => 'Gopalganj', 'রাজবাড়ী' => 'Rajbari', 'দিনাজপুর' => 'Dinajpur',
            'পাবনা' => 'Pabna', 'সিরাজগঞ্জ' => 'Sirajganj', 'নাটোর' => 'Natore',
            'নওগাঁ' => 'Naogaon', 'চাঁপাইনবাবগঞ্জ' => 'Chapainawabganj', 'জয়পুরহাট' => 'Joypurhat',
            'কুষ্টিয়া' => 'Kushtia', 'ঝিনাইদহ' => 'Jhenaidah', 'চুয়াডাঙ্গা' => 'Chuadanga',
            'মেহেরপুর' => 'Meherpur', 'মাগুরা' => 'Magura', 'নড়াইল' => 'Narail',
            'সাতক্ষীরা' => 'Satkhira', 'বাগেরহাট' => 'Bagerhat', 'জামালপুর' => 'Jamalpur',
            'শেরপুর' => 'Sherpur', 'নেত্রকোনা' => 'Netrokona', 'মৌলভীবাজার' => 'Moulvibazar',
            'হবিগঞ্জ' => 'Habiganj', 'সুনামগঞ্জ' => 'Sunamganj', 'পটুয়াখালী' => 'Patuakhali',
            'ভোলা' => 'Bhola', 'পিরোজপুর' => 'Pirojpur', 'ঝালকাঠি' => 'Jhalakathi',
            'বরগুনা' => 'Barguna', 'কুড়িগ্রাম' => 'Kurigram', 'গাইবান্ধা' => 'Gaibandha',
            'নীলফামারী' => 'Nilphamari', 'লালমনিরহাট' => 'Lalmonirhat', 'ঠাকুরগাঁও' => 'Thakurgaon',
            'পঞ্চগড়' => 'Panchagarh', 'রাঙ্গামাটি' => 'Rangamati', 'বান্দরবান' => 'Bandarban',
            'খাগড়াছড়ি' => 'Khagrachhari',
        ];

        $trimmed = trim($distName);
        return $districtMap[$trimmed] ?? $trimmed;
    }
}
