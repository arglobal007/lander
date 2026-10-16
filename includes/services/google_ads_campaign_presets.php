<?php
declare(strict_types=1);

/**
 * Google Ads Campaign Presets & Policy Shield Audit Matrix
 * Extracted from google_ads_service.php respecting Rule 3.
 *
 * @version 1.0.0
 */
class GoogleAdsCampaignPresets
{
    public static function getCampaignPresets(): array
    {
        return [
            'diaper' => [
                'name' => 'বেবি প্যান্ট ডায়াপার (Baby Diaper)',
                'landing_url' => 'https://khajurabazar.store/landing/ma-baby-pant-diaper.php',
                'target_keywords' => [
                    '"বেবি প্যান্ট ডায়াপার"',
                    '"baby diaper price in bangladesh"',
                    '"বাচ্চাদের ডায়াপার অফার"',
                    '"baby pant diaper combo pack"',
                    '"প্রিমিয়াম বেবি ডায়াপার"',
                    '"pant diaper cash on delivery"',
                    '"ডায়াপার হোম ডেলিভারি"'
                ],
                'negative_keywords' => ['পাইকারি', 'হোলসেল', 'wholesale', 'ডায়াপার তৈরির মেশিন', 'চাকরি', 'job', 'free diaper'],
                'headlines' => [
                    'বেবি প্যান্ট ডায়াপার অফার',
                    '১২ ঘণ্টা লিকপ্রুফ সুরক্ষা',
                    'ক্যাশ অন ডেলিভারি সুবিধা',
                    'মা বেবি শপ - সেরা ডায়াপার',
                    'আজকের স্পেশাল কম্বো অফার',
                    '১০০% সফট ও র্যাশমুক্ত',
                    'সারা বাংলাদেশে হোম ডেলিভারি'
                ],
                'descriptions' => [
                    'আপনার সোনামণির আরামদায়ক ঘুমের জন্য ১০০% তুলতুলে সফট বেবি প্যান্ট ডায়াপার। এখনই অর্ডার করুন।',
                    'ডায়াপার কম্বো প্যাকেজে চলছে বিশেষ ছাড় ও ফ্রি ডেলিভারি অফার! পণ্য হাতে পেয়ে মূল্য পরিশোধ করুন।'
                ]
            ],
            'pillow' => [
                'name' => 'সরিষার বালিশ (Mustard Seed Pillow)',
                'landing_url' => 'https://khajurabazar.store/landing/balis-690-update-colour.php',
                'target_keywords' => [
                    '"বাচ্চার সরিষার বালিশ"',
                    '"baby mustard pillow bd"',
                    '"সরিষা দানার বালিশ দাম"',
                    '"নবজাতকের বালিশ অফার"',
                    '"বাচ্চার মাথার শেপ ঠিক করার বালিশ"'
                ],
                'negative_keywords' => ['সরিষার তেল', 'সরিষা চাষ', 'wholesale', 'machine', 'free'],
                'headlines' => [
                    'নবজাতকের সরিষার বালিশ',
                    'মাথার নিখুঁত গোল শেপ তৈরি',
                    '১০০% খাঁটি সরিষা দানা',
                    'ক্যাশ অন ডেলিভারি সুবিধা',
                    'বিশেষ কম্বো অফার চলছে'
                ],
                'descriptions' => [
                    'নবজাতকের মাথার গোল ও সুন্দর শেপ ধরে রাখতে ১০০% খাঁটি সরিষা দানার আরামদায়ক বালিশ।',
                    'সারা বাংলাদেশে ক্যাশ অন ডেলিভারি সুবিধা। পণ্য হাতে পেয়ে নিশ্চিত হয়ে টাকা দিন।'
                ]
            ],
            'katha' => [
                'name' => 'হাতে সেলাই নকশী কাঁথা (Nakshi Katha)',
                'landing_url' => 'https://khajurabazar.store/landing/NAKSHI-KATHA-1500-COMBO.php',
                'target_keywords' => [
                    '"হাতে সেলাই নকশী কাঁথা"',
                    '"nakshi katha price in bd"',
                    '"খাঁটি সুতি নকশী কাঁথা"',
                    '"নকশী কাঁথা কম্বো অফার"'
                ],
                'negative_keywords' => ['ডিজাইন শেখার বই', 'free download', 'পাইকারি', 'সুতা তৈরির মেশিন'],
                'headlines' => [
                    'হাতে সেলাই নকশী কাঁথা',
                    '১০০% খাঁটি সুতি কাপড়',
                    'ঐতিহ্যবাহী নজরকাড়া ডিজাইন',
                    'বিশেষ কম্বো ডিসকাউন্ট'
                ],
                'descriptions' => [
                    'গ্রাম্য শিল্পীদের নিখুঁত হাতে সেলাই করা প্রিমিয়াম খাঁটি সুতি নকশী কাঁথা কম্বো সেট।',
                    'সারা দেশে হোম ডেলিভারি ও ক্যাশ অন ডেলিভারি সুবিধা। আজই অর্ডার কনফার্ম করুন।'
                ]
            ]
        ];
    }

    public static function getPolicyShieldAudit(): array
    {
        return [
            ['title' => 'ক্যাশ অন ডেলিভারি স্বচ্ছতা (COD Disclosure)', 'status' => 'pass', 'desc' => 'কাস্টমার পণ্য হাতে পেয়ে টাকা দিতে পারেন, কোনো হিডেন বা অগ্রিম ফি নেই।'],
            ['title' => 'সরাসরি রিটার্ন ও রিফান্ড সুবিধা (Return Policy)', 'status' => 'pass', 'desc' => 'পণ্য পছন্দ না হলে বা ত্রুটি থাকলে তাৎক্ষণিক পরিবর্তনের সুবিধা বিদ্যমান।'],
            ['title' => 'প্রাইভেসি ও নিরাপদ ব্রাউজিং (SSL & HTTPS)', 'status' => 'pass', 'desc' => 'সম্পূর্ণ ওয়েবসাইট শক্তিশালী SSL এনক্রিপশনে সুরক্ষিত।'],
            ['title' => 'প্রোডাক্ট প্রাইস ও কারেন্সি স্পষ্টতা (Clear Pricing)', 'status' => 'pass', 'desc' => 'প্রতিটি প্রোডাক্টের দাম পরিষ্কারভাবে BDT টাকায় উল্লেখ রয়েছে।'],
            ['title' => 'গোপনীয়তা ও কার্ড সুরক্ষা (Zero Stored Card Data)', 'status' => 'pass', 'desc' => 'সার্ভারে কোনো কার্ড ইনফো সেভ হয় না, যা PCI-DSS এবং গুগল মামার পলিসির সাথে ১০০% সামঞ্জস্যপূর্ণ।']
        ];
    }
}
