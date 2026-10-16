<?php
declare(strict_types=1);

/**
 * FAANG-Grade Website Demo Catalog Dataset
 * Provides structured static seed data for demo products, subcategories, and variants.
 * Strictly adheres to Rule 3 (< 150 lines).
 */
class WebsiteDemoDataset
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getDemoProducts(): array
    {
        return [
            [
                'name' => 'প্রিমিয়াম হ্যান্ডমেড বেবি কুইল্ট ও নকশিকাঁথা কম্বো (৫ পিস)',
                'slug' => 'premium-handmade-baby-quilt-combo-5pcs',
                'sku' => 'DEMO-BABY-01',
                'category_slug' => 'kids-item',
                'subcategory_slug' => 'baby-nakshikantha',
                'brand_slug' => 'baby-care-premium',
                'regular_price' => 1850.00,
                'sale_price' => 1450.00,
                'stock' => 85,
                'is_flash_sale' => 1,
                'badge' => 'হট ডিল',
                'short' => '১০০% সুতি নরম কাপড়ে দক্ষ কারিগরদের নিখুঁত হাতে সেলাই করা ৫ পিসের প্রিমিয়াম বেবি সেট।',
                'thumb' => 'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=800&auto=format&fit=crop&q=80',
                'variants' => [
                    ['variant_type' => 'color', 'variant_name' => 'গোলাপি (Baby Pink)', 'additional_price' => 0, 'stock_quantity' => 30],
                    ['variant_type' => 'color', 'variant_name' => 'আকাশি (Sky Blue)', 'additional_price' => 0, 'stock_quantity' => 35],
                    ['variant_type' => 'color', 'variant_name' => 'ক্রিম হোয়াইট (Cream)', 'additional_price' => 50, 'stock_quantity' => 20],
                ]
            ],
            [
                'name' => 'সুন্দরবনের প্রিমিয়াম খলিসা ফুলের মধু (১ কেজি)',
                'slug' => 'sundarban-premium-kholisa-flower-honey-1kg',
                'sku' => 'DEMO-HONEY-02',
                'category_slug' => 'groceries',
                'subcategory_slug' => 'honey-ghee',
                'brand_slug' => 'sundarban-pure',
                'regular_price' => 1650.00,
                'sale_price' => 1250.00,
                'stock' => 120,
                'is_flash_sale' => 1,
                'badge' => '১০০% খাঁটি',
                'short' => 'সুন্দরবনের গভীর ম্যানগ্রোভ অরণ্যের খলিসা ফুল থেকে সংগৃহীত কাঁচা ও অনফিল্টার্ড খাঁটি মধু।',
                'thumb' => 'https://images.unsplash.com/photo-1558642452-9d2a7deb7f62?w=800&auto=format&fit=crop&q=80',
                'variants' => [
                    ['variant_type' => 'weight', 'variant_name' => '৫০০ গ্রাম জার', 'additional_price' => -550, 'stock_quantity' => 50],
                    ['variant_type' => 'weight', 'variant_name' => '১ কেজি প্রিমিয়াম জার', 'additional_price' => 0, 'stock_quantity' => 50],
                    ['variant_type' => 'weight', 'variant_name' => '২ কেজি মেগা প্যাক', 'additional_price' => 1100, 'stock_quantity' => 20],
                ]
            ],
            [
                'name' => 'হ্যান্ডমেড নকশি কুশন কভার সেট (৫ পিস লাক্সারি)',
                'slug' => 'handmade-nakshi-cushion-cover-set-5pcs',
                'sku' => 'DEMO-DECOR-03',
                'category_slug' => 'home-appliances',
                'subcategory_slug' => 'home-decor',
                'brand_slug' => 'royal-craft',
                'regular_price' => 1400.00,
                'sale_price' => 990.00,
                'stock' => 60,
                'is_flash_sale' => 0,
                'badge' => 'বেস্ট সেলার',
                'short' => 'বসার ঘরের শোভা বাড়াতে ঐতিহ্যবাহী সুতি কাপড়ে জ্যামিতিক নকশার হাতের কাজের কুশন কভার।',
                'thumb' => 'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?w=800&auto=format&fit=crop&q=80',
                'variants' => [
                    ['variant_type' => 'color', 'variant_name' => 'রয়্যাল মেরুন', 'additional_price' => 0, 'stock_quantity' => 20],
                    ['variant_type' => 'color', 'variant_name' => 'নেভি ব্লু', 'additional_price' => 0, 'stock_quantity' => 20],
                    ['variant_type' => 'color', 'variant_name' => 'অলিভ গ্রিন', 'additional_price' => 0, 'stock_quantity' => 20],
                ]
            ],
            [
                'name' => 'অর্গানিক নিম ও শতমূলী ন্যাচারাল স্কিন ডিটক্স জেল',
                'slug' => 'organic-neem-shatamuli-natural-skin-detox-gel',
                'sku' => 'DEMO-SKIN-04',
                'category_slug' => 'health',
                'subcategory_slug' => 'organic-skincare',
                'brand_slug' => 'khajurabazar',
                'regular_price' => 650.00,
                'sale_price' => 480.00,
                'stock' => 95,
                'is_flash_sale' => 0,
                'badge' => '১০০% হারবাল',
                'short' => 'ত্বকের তৈলাক্ত ভাব, ব্রণের দাগ ও মেছতা দূর করতে সম্পূর্ণ প্রাকৃতিক ভেষজ উপাদানের জেল।',
                'thumb' => 'https://images.unsplash.com/photo-1556228720-195a672e8a03?w=800&auto=format&fit=crop&q=80',
                'variants' => [
                    ['variant_type' => 'size', 'variant_name' => '১০০ মি.লি.', 'additional_price' => 0, 'stock_quantity' => 55],
                    ['variant_type' => 'size', 'variant_name' => '২৫০ মি.লি. ফ্যামিলি প্যাক', 'additional_price' => 350, 'stock_quantity' => 40],
                ]
            ],
            [
                'name' => 'স্মার্ট রিচার্জেবল পোর্টেবল মিনি ব্লেন্ডার ও জুসার',
                'slug' => 'smart-rechargeable-portable-mini-blender-juicer',
                'sku' => 'DEMO-ELEC-05',
                'category_slug' => 'electronics',
                'subcategory_slug' => 'smart-gadgets',
                'brand_slug' => 'khajurabazar',
                'regular_price' => 1550.00,
                'sale_price' => 1190.00,
                'stock' => 70,
                'is_flash_sale' => 1,
                'badge' => 'ট্রেন্ডিং',
                'short' => 'যেকোনো জায়গায় ফ্রেশ ফলের জুস ও বেবি ফুড তৈরির জন্য শক্তিশালী ৬-ব্লেড ইউএসবি ব্লেন্ডার।',
                'thumb' => 'https://images.unsplash.com/photo-1570222094114-d054a817e56b?w=800&auto=format&fit=crop&q=80',
                'variants' => [
                    ['variant_type' => 'color', 'variant_name' => 'মিন্ট গ্রিন (Mint Green)', 'additional_price' => 0, 'stock_quantity' => 25],
                    ['variant_type' => 'color', 'variant_name' => 'রোজ পিঙ্ক (Rose Pink)', 'additional_price' => 0, 'stock_quantity' => 25],
                    ['variant_type' => 'color', 'variant_name' => 'ক্লাসিক ব্ল্যাক (Black)', 'additional_price' => 0, 'stock_quantity' => 20],
                ]
            ],
            [
                'name' => 'প্রিমিয়াম হ্যান্ডস্টিচ সুতি পাঞ্জাবি - ট্র্যাডিশনাল এম্ব্রয়ডারি',
                'slug' => 'premium-handstitch-cotton-panjabi-traditional',
                'sku' => 'DEMO-FASH-06',
                'category_slug' => 'fashion',
                'subcategory_slug' => 'handcrafted-apparel',
                'brand_slug' => 'royal-craft',
                'regular_price' => 2200.00,
                'sale_price' => 1650.00,
                'stock' => 50,
                'is_flash_sale' => 0,
                'badge' => 'হাতে সেলাই',
                'short' => 'উন্নত মানের আরামদায়ক সুতি কাপড়ে দক্ষ কারিগরদের নিখুঁত হাতের কাজের এক্সক্লুসিভ পাঞ্জাবি।',
                'thumb' => 'https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=800&auto=format&fit=crop&q=80',
                'variants' => [
                    ['variant_type' => 'size', 'variant_name' => 'সাইজ: ৪০ (M)', 'additional_price' => 0, 'stock_quantity' => 15],
                    ['variant_type' => 'size', 'variant_name' => 'সাইজ: ৪২ (L)', 'additional_price' => 0, 'stock_quantity' => 20],
                    ['variant_type' => 'size', 'variant_name' => 'সাইজ: ৪৪ (XL)', 'additional_price' => 50, 'stock_quantity' => 15],
                ]
            ]
        ];
    }
}
