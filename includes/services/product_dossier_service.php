<?php
declare(strict_types=1);

/**
 * Product Intelligence Dossier Service (FAANG Modular Engine)
 * Provides comprehensive market demand, seasonality, competitor spend estimation,
 * wholesale pricing brackets, and curated BD sourcing mokam directories.
 * Strictly modular (< 230 lines, Rule 3 compliant)
 */
class ProductDossierService
{
    /**
     * Get deep intelligence profile for a given keyword/category
     */
    public static function getDossier(string $keyword, string $category = ''): array
    {
        $kw = mb_strtolower(trim($keyword), 'UTF-8');

        if (self::matches($kw, ['ডায়াপার', 'diaper', 'pampers', 'huggies', 'pant diaper', 'প্যান্ট ডায়াপার'])) {
            return self::diaperDossier();
        }
        if (self::matches($kw, ['বালিশ', 'pillow', 'head pillow', 'sleeping bag', 'কাঁথা', 'baby katha', 'সরিষা'])) {
            return self::babyGearDossier();
        }
        if (self::matches($kw, ['কিচেন', 'kitchen', 'চপার', 'chopper', 'blender', 'কাটার', 'knife', 'গ্যাজেট'])) {
            return self::kitchenDossier();
        }
        if (self::matches($kw, ['স্কিনকেয়ার', 'skincare', 'ক্রিম', 'cream', 'serum', 'সাবান', 'soap', 'অর্গানিক', 'beauty'])) {
            return self::beautyDossier();
        }
        if (self::matches($kw, ['বাইক', 'bike', 'ঘড়ি', 'watch', 'smartwatch', 'earphone', 'tws', 'gadget', 'টেক'])) {
            return self::gadgetDossier();
        }
        if (self::matches($kw, ['পোশাক', 'dress', 'শাড়ি', 'saree', 'পাঞ্জাবি', 'panjabi', 'টি-শার্ট', 'tshirt', 'থ্রি পিস'])) {
            return self::fashionDossier();
        }

        return self::genericDossier($keyword, $category);
    }

    private static function matches(string $text, array $words): bool
    {
        foreach ($words as $w) {
            if ($w !== '' && mb_strpos($text, $w) !== false) return true;
        }
        return false;
    }

    private static function diaperDossier(): array
    {
        return [
            'product_name' => 'বেবি প্যান্ট ডায়াপার ও ওয়াশেবল কমফোর্ট ওয়্যার',
            'category' => 'Baby Care',
            'demand_status' => '🔥 সুপারহিট এভারগ্রিন (শীতকালে ডিমান্ড দ্বিগুণ)',
            'peak_months' => 'নভেম্বর – ফেব্রুয়ারি (প্রধান পিক) এবং জুন – আগস্ট (বর্ষা পিক)',
            'active_ads_est' => '৮০ – ১২০+ পেজ বর্তমানে বাংলাদেশে ফেসবুক/টিকটকে সক্রিয় বুস্ট চালাচ্ছে',
            'avg_ad_spend' => 'সফল পেজগুলো দৈনিক $২৫ – $৬০ (মাসিক ৳৯০,০০০ – ৳২,২০,০০০) স্কেল করছে',
            'retail_bundles' => [
                ['bundle' => '৩ পিস ডায়াপার কম্বো', 'retail' => 499, 'wholesale' => 210, 'cpa' => 120, 'net_profit' => 139],
                ['bundle' => '৪ পিস ডায়াপার কম্বো', 'retail' => 650, 'wholesale' => 280, 'cpa' => 120, 'net_profit' => 220],
                ['bundle' => '৫ পিস ডায়াপার কম্বো', 'retail' => 799, 'wholesale' => 350, 'cpa' => 130, 'net_profit' => 274],
                ['bundle' => '৬ পিস ডায়াপার কম্বো', 'retail' => 899, 'wholesale' => 420, 'cpa' => 140, 'net_profit' => 294],
            ],
            'wholesale_range' => '৳৬৫ – ৳৮৫ প্রতি পিস (কার্টনে কিনলে প্রতি পিস ৳৫–৳১০ কমে পাওয়া যায়)',
            'wholesale_markets' => [
                ['name' => 'চকবাজার ও চক-মোগলটুলী (ঢাকা)', 'location' => 'চক সুপার মার্কেট, রহমতগঞ্জ ও মোগলটুলী গলি', 'items' => 'চায়না প্যান্ট ডায়াপার, ডায়াপার স্কার্ট ও বেবি ট্রেইনিং প্যান্টের প্রধান আমদানিকারক মোকাম'],
                ['name' => 'বাবু বাজার ও ইসলামপুর (ঢাকা)', 'location' => 'বাবু বাজার ব্রিজ সংলগ্ন মার্কেট ও ইসলামপুর রোড', 'items' => 'দেশি কটন ডায়াপার, ওয়াশেবল ডায়াপার ও বেবি কাঁথা/বিছানা মোকাম'],
                ['name' => 'মিটফোর্ড ও ইমামগঞ্জ (ঢাকা)', 'location' => 'মিটফোর্ড রোড', 'items' => 'মেডিকেল গ্রেড ডায়াপার ও হাইজিন পণ্য আমদানিকারক'],
            ],
            'negotiation_tips' => [
                'দোকানে গিয়ে কখনো বলবেন না অনলাইনে বুস্ট দিয়ে বেচবেন। বলবেন আপনার শোরুম/দোকান আছে।',
                'শুরুতেই "স্যাম্পল হিসেবে ১ কার্টন রেট দিন, মাল ভালো হলে সপ্তাহে ২ কার্টন করে টানব" বলবেন।',
                'লুজ পিস না চেয়ে সবসময় "মাস্টার কার্টন (Master Carton)" রেট নেবেন, এতে ১০-১৫% সাশ্রয় হয়।',
            ],
            'logistics_advisory' => 'ডায়াপারে রিটার্ন রেট খুবই কম (৮৩%-৮৫% ডেলিভারি রেট)। তবে সাইজ (M, L, XL, XXL) নিশ্চিত করতে ফোনে বাচ্চার বয়স ও ওজন জিজ্ঞেস করে কনফার্ম করবেন।',
            'top_competitors' => ['Diaper BD', 'Baby Mart Bangladesh', 'Misty Online Shop', 'Kids Haven BD'],
            'simulator_preset' => ['buy' => 250, 'sell' => 650, 'cpa' => 120, 'del' => 85, 'pkg' => 30],
        ];
    }

    private static function babyGearDossier(): array
    {
        return [
            'product_name' => 'বেবি সরিষা বালিশ, স্লিপিং ব্যাগ ও নকশী কাঁথা',
            'category' => 'Baby Care',
            'demand_status' => '🔥 হাই-কনভার্শন এভারগ্রিন আইটেম',
            'peak_months' => 'অক্টোবর – মার্চ (শীত ও বসন্তকাল)',
            'active_ads_est' => '৪৫ – ৭০+ পেজ সক্রিয় বিজ্ঞাপন চালাচ্ছে',
            'avg_ad_spend' => 'দৈনিক $১৫ – $৪০ (মাসিক ৳৫০,০০০ – ৳১,৪০,০০০)',
            'retail_bundles' => [
                ['bundle' => 'সিঙ্গেল হেড বালিশ', 'retail' => 450, 'wholesale' => 140, 'cpa' => 110, 'net_profit' => 170],
                ['bundle' => 'ডাবল সাইড কম্বো বালিশ', 'retail' => 690, 'wholesale' => 220, 'cpa' => 120, 'net_profit' => 320],
                ['bundle' => 'ফুল সেট (বালিশ + কাঁথা)', 'retail' => 990, 'wholesale' => 360, 'cpa' => 130, 'net_profit' => 470],
            ],
            'wholesale_range' => '৳১২০ – ৳২৫০ প্রতি সেট (লোকাল কারিগরদের থেকে নিলে আরও সাশ্রয়ী)',
            'wholesale_markets' => [
                ['name' => 'বাবু বাজার ও ইসলামপুর (ঢাকা)', 'location' => 'ইসলামপুর কাপড় পট্টি ও বাবু বাজার মার্কেট', 'items' => 'তুলা, সরিষা দানা ও বেবি সেটের বৃহত্তম পাইকারি মোকাম'],
                ['name' => 'চকবাজার রহমতগঞ্জ (ঢাকা)', 'location' => 'রহমতগঞ্জ গলি', 'items' => 'রেডিমেড বেবি বেডিং ও ফেন্সি বালিশ'],
            ],
            'negotiation_tips' => [
                'সরাসরি ম্যানুফ্যাকচারার বা কারিগরদের খুঁজুন যারা ইসলামপুরে থ্রি-পিস বা বেবি সেট বানায়।',
                'ফেব্রিকে কটন নাকি পলিয়েস্টার তা হাত দিয়ে চেক করে কার্টন রেট ফিক্স করবেন।',
            ],
            'logistics_advisory' => 'ওজন হালকা হওয়ায় কুরিয়ার চার্জ কম কাটে। ডেলিভারি রেট সাধারণত ৮৫%-৮৮% থাকে।',
            'top_competitors' => ['Little Star BD', 'Baby Care BD', 'Toggy BD', 'Chotoder Duniya'],
            'simulator_preset' => ['buy' => 220, 'sell' => 690, 'cpa' => 120, 'del' => 86, 'pkg' => 30],
        ];
    }

    private static function kitchenDossier(): array
    {
        return [
            'product_name' => 'স্মার্ট কিচেন চপার, স্লাইসার ও ড্রেন বাস্কেট',
            'category' => 'Kitchen',
            'demand_status' => '⚡ ভাইরাল ভিডিও নির্ভর হট উইনার',
            'peak_months' => 'সারা বছর (বিশেষ করে রমজান ও ঈদ মৌসুমে তুঙ্গে থাকে)',
            'active_ads_est' => '৬০ – ৯০+ পেজ বর্তমানে বিজ্ঞাপন চালাচ্ছে',
            'avg_ad_spend' => 'দৈনিক $২০ – $৫০ (মাসিক ৳৭০,০০০ – ৳১,৮০,০০০)',
            'retail_bundles' => [
                ['bundle' => 'স্মার্ট ম্যানুয়াল চপার', 'retail' => 590, 'wholesale' => 180, 'cpa' => 130, 'net_profit' => 250],
                ['bundle' => 'মাল্টিফাংশন ১২-ইন-১ কাটার', 'retail' => 850, 'wholesale' => 310, 'cpa' => 140, 'net_profit' => 370],
                ['bundle' => 'ইলেকট্রিক রিচার্জেবল চপার', 'retail' => 1150, 'wholesale' => 450, 'cpa' => 150, 'net_profit' => 510],
            ],
            'wholesale_range' => '৳১৬০ – ৳৪৫০ কোয়ালিটি ও মেকানিজম ভেদে',
            'wholesale_markets' => [
                ['name' => 'চকবাজার মোগলটুলী (ঢাকা)', 'location' => 'চকবাজার চক সুপার মার্কেট ২য় তলা', 'items' => 'চায়না প্লাস্টিক ও মেটাল কিচেন গ্যাজেটের ডিরেক্ট ইমপোর্টার'],
                ['name' => 'মৌলভীবাজার (ঢাকা)', 'location' => 'মৌলভীবাজার মেইন গলি', 'items' => 'স্মার্ট হাউসহোল্ড ও কিচেন অ্যাক্সেসরিজ'],
            ],
            'negotiation_tips' => [
                'ভেতরের ব্লেডের মেটাল কোয়ালিটি (স্টেইনলেস স্টিল 304 গ্রেড) নিশ্চিত করে রেট করুন।',
                'চায়না কার্টনের গায়ে মডেল নম্বর মিলিয়ে নিলে পাইকাররা বুঝতে পারে আপনি অভিজ্ঞ ব্যবসায়ী।',
            ],
            'logistics_advisory' => 'প্লাস্টিক বা ব্লেড ভাঙা এড়াতে ভালো বাবল র‍্যাপ দিয়ে প্যাকেজিং করবেন। ডেলিভারি রেট ৭৮%-৮২%।',
            'top_competitors' => ['Smart Kitchen BD', 'Gadget Hub BD', 'Kitchen Mart Dhaka', 'Home Essentials BD'],
            'simulator_preset' => ['buy' => 280, 'sell' => 750, 'cpa' => 135, 'del' => 80, 'pkg' => 40],
        ];
    }

    private static function beautyDossier(): array
    {
        return [
            'product_name' => 'অর্গানিক স্কিনকেয়ার, ব্রাইটেনিং ক্রিম ও হেয়ার সিরাম',
            'category' => 'Beauty',
            'demand_status' => '💄 হাই-মার্জিন সুপার রিপিট প্রোডাক্ট',
            'peak_months' => 'সারা বছর (বিশেষ করে শীতকালে ময়েশ্চারাইজার এবং বিয়ের মৌসুমে মেকআপ)',
            'active_ads_est' => '১০০ – ১৫০+ পেজ সক্রিয় বুস্ট চালাচ্ছে',
            'avg_ad_spend' => 'দৈনিক $৩০ – $৮০ (মাসিক ৳১,০০,০০০ – ৳২,৮০,০০০)',
            'retail_bundles' => [
                ['bundle' => 'সিঙ্গেল সিরাম / ক্রিম', 'retail' => 650, 'wholesale' => 190, 'cpa' => 110, 'net_profit' => 325],
                ['bundle' => 'ফুল ব্রাইটেনিং কম্বো (৩ পিস)', 'retail' => 1250, 'wholesale' => 420, 'cpa' => 140, 'net_profit' => 660],
            ],
            'wholesale_range' => '৳১২০ – ৳৪৫০ (অথবা লোকাল ফর্মুলেশন বাল্ক ৳৮০–৳১৩০)',
            'wholesale_markets' => [
                ['name' => 'চকবাজার ও মৌলভীবাজার (ঢাকা)', 'location' => 'চকবাজার রয়েল হোটেলের বিপরীত গলি ও মৌলভীবাজার', 'items' => 'কসমেটিকস ও স্কিনকেয়ারের বৃহত্তম পাইকারি আড়ত'],
                ['name' => 'মিটফোর্ড মার্কেট (ঢাকা)', 'location' => 'মিটফোর্ড মেইন রোড', 'items' => 'অর্গানিক অয়েল ও স্কিনকেয়ার ইনগ্রিডিয়েন্টস'],
            ],
            'negotiation_tips' => [
                'কখনোই নকল প্রোডাক্ট কিনবেন না। ইনগ্রিডিয়েন্ট অথেনটিসিটি ও মেয়াদ চেক করবেন।',
                'ব্র্যান্ডের মাস্টার কার্টনে নিলে প্রতিটি কৌটায় ২০-৪০ টাকা পর্যন্ত ডিসকাউন্ট মেলে।',
            ],
            'logistics_advisory' => 'ডেলিভারি রেট সাধারণত ৮২%-৮৫% থাকে। গ্রাহকদের ব্যবহারবিধি বিস্তারিত বুঝিয়ে দিলে রিটার্ন কমে যায়।',
            'top_competitors' => ['Organic Care BD', 'Glow & Glam BD', 'Bio Beauty BD', 'Skin Secret BD'],
            'simulator_preset' => ['buy' => 220, 'sell' => 750, 'cpa' => 115, 'del' => 84, 'pkg' => 25],
        ];
    }

    private static function gadgetDossier(): array
    {
        return [
            'product_name' => 'বাইক গ্যাজেট, স্মার্ট ওয়াচ ও পোর্টেবল টেক এক্সেসরিজ',
            'category' => 'Gadget',
            'demand_status' => '🏍️ টেক-প্রেমী তরুণদের মধ্যে হাই-ডিমান্ড',
            'peak_months' => 'সারা বছর (ঈদ ও পূজা উৎসবে সর্বোচ্চ)',
            'active_ads_est' => '৭০ – ১০০+ পেজ সক্রিয় বিজ্ঞাপন চালাচ্ছে',
            'avg_ad_spend' => 'দৈনিক $২০ – $৫৫ (মাসিক ৳৭০,০০০ – ৳২,০০,০০০)',
            'retail_bundles' => [
                ['bundle' => 'স্মার্ট গ্যাজেট সিঙ্গেল', 'retail' => 850, 'wholesale' => 350, 'cpa' => 140, 'net_profit' => 320],
                ['bundle' => 'প্রিমিয়াম কম্বো সেট', 'retail' => 1450, 'wholesale' => 620, 'cpa' => 160, 'net_profit' => 625],
            ],
            'wholesale_range' => '৳২৫০ – ৳৭৫০ মডেল ও ব্যাটারি কোয়ালিটি ভেদে',
            'wholesale_markets' => [
                ['name' => 'নবাবপুর ও স্টেডিয়াম মার্কেট (ঢাকা)', 'location' => 'নবাবপুর রোড ও বঙ্গবন্ধু জাতীয় স্টেডিয়াম মার্কেট', 'items' => 'ইলেকট্রনিক্স ও বাইক লাইটিং গ্যাজেটের প্রধান পাইকারি আড়ত'],
                ['name' => 'মোতালিব প্লাজা ও সুন্দরবন মার্কেট (ঢাকা)', 'location' => 'হাতিরপুল ও গুলিস্তান সুন্দরবন স্কয়ার', 'items' => 'স্মার্ট ওয়াচ, ব্লুটুথ ও গ্যাজেট মোকাম'],
            ],
            'negotiation_tips' => [
                'ওয়ারেন্টি পলিসি নিশ্চিত করুন। পাইকার থেকে ১ মাসের রিপ্লেসমেন্ট গ্যারান্টি চেয়ে নিন।',
            ],
            'logistics_advisory' => 'ডেলিভারি রেট সাধারণত ৭২%-৭৮% থাকে। গ্রাহককে ফোনের মাধ্যমে পণ্য নিশ্চিত করার পর পার্সেল পাঠাবেন।',
            'top_competitors' => ['Gadget Freak BD', 'Gear Up Bangladesh', 'Tech Zone BD', 'Rider Shop BD'],
            'simulator_preset' => ['buy' => 380, 'sell' => 890, 'cpa' => 140, 'del' => 76, 'pkg' => 45],
        ];
    }

    private static function fashionDossier(): array
    {
        return [
            'product_name' => 'ট্রেন্ডি সিজনাল পোশাক, কুর্তি ও ঐতিহ্যবাহী কালেকশন',
            'category' => 'Fashion',
            'demand_status' => '👗 সিজনাল ট্রেন্ড ও উৎসব নির্ভর',
            'peak_months' => 'রমজান, দুই ঈদ ও শীতের বিয়ের মৌসুম',
            'active_ads_est' => '১৫০ – ২৫০+ পেজ সক্রিয় বিজ্ঞাপন চালাচ্ছে',
            'avg_ad_spend' => 'দৈনিক $২৫ – $৭০ (মাসিক ৳৯০,০০০ – ৳২,৫০,০০০)',
            'retail_bundles' => [
                ['bundle' => 'রেগুলার ওয়্যার', 'retail' => 750, 'wholesale' => 320, 'cpa' => 130, 'net_profit' => 260],
                ['bundle' => 'প্রিমিয়াম পার্টি ওয়্যার', 'retail' => 1350, 'wholesale' => 580, 'cpa' => 160, 'net_profit' => 560],
            ],
            'wholesale_range' => '৳২৫০ – ৳৬৫০ কাপড় ও সেলাই মান ভেদে',
            'wholesale_markets' => [
                ['name' => 'ইসলামপুর ও সদরঘাট (ঢাকা)', 'location' => 'ইসলামপুর কাপড় পট্টি', 'items' => 'বাংলাদেশের বৃহত্তম থ্রি-পিস ও পোশাক পাইকারি মোকাম'],
                ['name' => 'বঙ্গবাজার ও কেরানীগঞ্জ (ঢাকা)', 'location' => 'কেরানীগঞ্জ পোশাক পল্লী', 'items' => 'টি-শার্ট, প্যান্ট ও শিশুদের পোশাক মোকাম'],
            ],
            'negotiation_tips' => [
                'এক থান কাপড় বা ডজন প্রতি দরদাম করবেন। রঙ পাকা কিনা যাচাই করবেন।',
            ],
            'logistics_advisory' => 'সাইজ ও রঙ পরিবর্তনের অনুরোধ বেশি আসে। সাইজ চার্ট ইনবক্সে ক্লিয়ার করে অর্ডার নেবেন। ডেলিভারি রেট ৭৪%-৭৮%।',
            'top_competitors' => ['Trendz BD', 'Klubhaus BD', 'Style Mart BD', 'Aarong Lifestyle'],
            'simulator_preset' => ['buy' => 350, 'sell' => 850, 'cpa' => 130, 'del' => 76, 'pkg' => 35],
        ];
    }

    private static function genericDossier(string $keyword, string $category): array
    {
        $name = trim($keyword) !== '' ? $keyword : 'জেনারেল উইনিং প্রোডাক্ট';
        return [
            'product_name' => $name,
            'category' => $category ?: 'General',
            'demand_status' => '📈 সক্রিয় মার্কেট পটেনশিয়াল',
            'peak_months' => 'সারা বছর নিয়মিত চাহিদা বজায় থাকে',
            'active_ads_est' => '৩০ – ৬০+ পেজ বাংলাদেশে বর্তমানে বিজ্ঞাপন চালাচ্ছে',
            'avg_ad_spend' => 'দৈনিক $১০ – $৩০ (মাসিক ৳৩৫,০০০ – ৳১,০০,০০০)',
            'retail_bundles' => [
                ['bundle' => 'স্ট্যান্ডার্ড প্যাকেজ', 'retail' => 750, 'wholesale' => 280, 'cpa' => 130, 'net_profit' => 310],
                ['bundle' => 'প্রিমিয়াম কম্বো অফার', 'retail' => 1250, 'wholesale' => 450, 'cpa' => 150, 'net_profit' => 610],
            ],
            'wholesale_range' => 'টার্গেট বিক্রয়মূল্যের ২৫%–৩৫% এর মধ্যে সোর্স করা লাভজনক',
            'wholesale_markets' => [
                ['name' => 'চকবাজার ও চক-মোগলটুলী (ঢাকা)', 'location' => 'চক সুপার মার্কেট ও আশপাশের গলি', 'items' => 'চায়না ও লোকাল জেনারেল পণ্যের প্রধান পাইকারি হাব'],
                ['name' => 'মৌলভীবাজার ও মিটফোর্ড (ঢাকা)', 'location' => 'মৌলভীবাজার রোড', 'items' => 'আমদানিকৃত নিত্যপ্রয়োজনীয় ও লাইফস্টাইল পণ্য'],
            ],
            'negotiation_tips' => [
                'দোকানদারকে স্পষ্ট বলুন যে আপনার রেগুলার কাস্টমার আছে এবং নিয়মিত কার্টন টানবেন।',
                'শুরুতে একটি স্যাম্পল নিয়ে কোয়ালিটি ও ফিনিশিং চেক করে চূড়ান্ত অর্ডার দিন।',
            ],
            'logistics_advisory' => 'অর্ডার কনফার্ম করার সময় গ্রাহকের ডেলিভারি ঠিকানা ও ফোন নম্বর ফোনে কল দিয়ে ডাবল-চেক করবেন।',
            'top_competitors' => ['Top BD Shop', 'Smart Buy BD', 'Deal Hunter BD'],
            'simulator_preset' => ['buy' => 280, 'sell' => 750, 'cpa' => 130, 'del' => 80, 'pkg' => 30],
        ];
    }
}
