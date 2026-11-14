<?php
declare(strict_types=1);

/**
 * Sticker Demo Generator Helper for JS Kids Mart & Multi-Tenant Staging
 * Provides realistic 16-Up & 24-Up sample orders for live review & print testing.
 * Strictly < 120 lines (Global Rule 3 compliant).
 */
class StickerDemoHelper
{
    public static function getDemoOrders(int $count = 16): array
    {
        $samples = [
            [
                'id' => 1012101, 'order_number' => 'JS-1012101', 'customer_name' => 'মো: আরিফুল ইসলাম',
                'customer_phone' => '01712345678', 'shipping_address' => 'বাসা-১৪, রোড-৭, সেক্টর-৩, উত্তরা, ঢাকা',
                'total_amount' => 1100, 'courier_provider' => 'steadfast', 'consignment_id' => '12498211',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '৩ পিস ওয়াফেল কাঁথা (আকাশী, গোলাপী)',
                'last_note' => 'কালার: আকাশী, গোলাপী | যত্ন করে প্যাক করবেন'
            ],
            [
                'id' => 1012102, 'order_number' => 'JS-1012102', 'customer_name' => 'মোছা: সুমাইয়া আক্তার',
                'customer_phone' => '01823456789', 'shipping_address' => 'রূপনগর আবাসিক এলাকা, মিরপুর-২, ঢাকা',
                'total_amount' => 890, 'courier_provider' => 'steadfast', 'consignment_id' => '12498212',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'বেবি ডাবল-সাইড শেপিং পিলো (৮৯০ অফার)',
                'last_note' => 'কালার: নেভি ব্লু | সাইজ: Standard'
            ],
            [
                'id' => 1012103, 'order_number' => 'JS-1012103', 'customer_name' => 'ফারহানা হক',
                'customer_phone' => '01934567890', 'shipping_address' => 'কাজির দেউড়ী, কোতোয়ালী, চট্টগ্রাম',
                'total_amount' => 999, 'courier_provider' => 'steadfast', 'consignment_id' => '12498213',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '২ পিস প্রিমিয়াম ওয়াশেবল স্কার্ট ডায়াপার',
                'last_note' => 'সাইজ: L (১-৩ বছর) | ফ্রি ডেলিভারি'
            ],
            [
                'id' => 1012104, 'order_number' => 'JS-1012104', 'customer_name' => 'তানভীর হোসেন',
                'customer_phone' => '01645678901', 'shipping_address' => 'জলশ্বরীতলা, বগুড়া সদর, বগুড়া',
                'total_amount' => 1500, 'courier_provider' => 'steadfast', 'consignment_id' => '12498214',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '১০ পিস কটন বেবি কাঁথা মেগা প্যাক',
                'last_note' => 'মিক্সড কালার ও প্রিন্ট দেবেন'
            ],
            [
                'id' => 1012105, 'order_number' => 'JS-1012105', 'customer_name' => 'শাহীন আলম',
                'customer_phone' => '01756789012', 'shipping_address' => 'জিন্দাবাজার, সিলেট সদর, সিলেট',
                'total_amount' => 650, 'courier_provider' => 'steadfast', 'consignment_id' => '12498215',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'প্রাকৃতিক সরিষার দানা বেবি হেড গার্ড পিলো',
                'last_note' => 'কালার: চকলেট | ডেলিভারির আগে কল দেবেন'
            ],
            [
                'id' => 1012106, 'order_number' => 'JS-1012106', 'customer_name' => 'মমতাজ বেগম',
                'customer_phone' => '01567890123', 'shipping_address' => 'নিউ মার্কেট মোড়, সোনাডাঙ্গা, খুলনা',
                'total_amount' => 1600, 'courier_provider' => 'steadfast', 'consignment_id' => '12498216',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'সুকদেব ১৬০০ কম্বো অফার (কাঁথা + পিলো)',
                'last_note' => 'জরুরি পার্সেল | রিসিভার খুব দরকারি'
            ],
            [
                'id' => 1012107, 'order_number' => 'JS-1012107', 'customer_name' => 'আশরাফুল ইসলাম',
                'customer_phone' => '01778901234', 'shipping_address' => 'কান্দিরপাড়, কুমিল্লা সদর, কুমিল্লা',
                'total_amount' => 1100, 'courier_provider' => 'steadfast', 'consignment_id' => '12498217',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '৩ পিস ওয়াফেল কাঁথা (হলুদ, গোলাপী)',
                'last_note' => 'কালার: হলুদ, গোলাপী'
            ],
            [
                'id' => 1012108, 'order_number' => 'JS-1012108', 'customer_name' => 'নুসরাত জাহান',
                'customer_phone' => '01889012345', 'shipping_address' => 'মাদানী এভিনিউ, ১০০ ফিট রোড, বাড্ডা, ঢাকা',
                'total_amount' => 890, 'courier_provider' => 'steadfast', 'consignment_id' => '12498218',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'বেবি ডাবল-সাইড শেপিং পিলো',
                'last_note' => 'কালার: পিঙ্ক'
            ],
            [
                'id' => 1012109, 'order_number' => 'JS-1012109', 'customer_name' => 'সাইফুল ইসলাম',
                'customer_phone' => '01990123456', 'shipping_address' => 'উপশহর মোড়, রাজশাহী সদর, রাজশাহী',
                'total_amount' => 999, 'courier_provider' => 'steadfast', 'consignment_id' => '12498219',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '২ পিস প্রিমিয়াম ওয়াশেবল স্কার্ট ডায়াপার',
                'last_note' => 'সাইজ: XL (৩-৫ বছর)'
            ],
            [
                'id' => 1012110, 'order_number' => 'JS-1012110', 'customer_name' => 'জান্নাতুল ফেরদৌস',
                'customer_phone' => '01701234567', 'shipping_address' => 'সদর রোড, বরিশাল সদর, বরিশাল',
                'total_amount' => 1100, 'courier_provider' => 'steadfast', 'consignment_id' => '12498220',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '৩ পিস ওয়াফেল কাঁথা (আকাশী, সাদা)',
                'last_note' => 'কালার: আকাশী, সাদা'
            ],
            [
                'id' => 1012111, 'order_number' => 'JS-1012111', 'customer_name' => 'রাকিবুল হাসান',
                'customer_phone' => '01612345678', 'shipping_address' => 'চাষাঢ়া, নারায়ণগঞ্জ সদর, নারায়ণগঞ্জ',
                'total_amount' => 890, 'courier_provider' => 'steadfast', 'consignment_id' => '12498221',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'বেবি ডাবল-সাইড শেপিং পিলো',
                'last_note' => 'কালার: গ্রে/অ্যাশ'
            ],
            [
                'id' => 1012112, 'order_number' => 'JS-1012112', 'customer_name' => 'মেহজাবিন চৌধুরী',
                'customer_phone' => '01723456780', 'shipping_address' => 'ধানমন্ডি ২৭, ঢাকা',
                'total_amount' => 1500, 'courier_provider' => 'steadfast', 'consignment_id' => '12498222',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '১০ পিস কটন বেবি কাঁথা কম্বো',
                'last_note' => 'গিফট প্যাক করে দেবেন'
            ],
            [
                'id' => 1012113, 'order_number' => 'JS-1012113', 'customer_name' => 'কামরুল ইসলাম',
                'customer_phone' => '01834567891', 'shipping_address' => 'ঘাটাইল বাজার, টাঙ্গাইল',
                'total_amount' => 650, 'courier_provider' => 'steadfast', 'consignment_id' => '12498223',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'প্রাকৃতিক সরিষার দানা বেবি হেড গার্ড পিলো',
                'last_note' => 'কালার: নেভি ব্লু'
            ],
            [
                'id' => 1012114, 'order_number' => 'JS-1012114', 'customer_name' => 'নাজমুন নাহার',
                'customer_phone' => '01945678902', 'shipping_address' => 'কালীবাড়ি রোড, ময়মনসিংহ সদর, ময়মনসিংহ',
                'total_amount' => 1100, 'courier_provider' => 'steadfast', 'consignment_id' => '12498224',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '৩ পিস ওয়াফেল কাঁথা (গোলাপী, হলুদ)',
                'last_note' => 'কালার: গোলাপী, হলুদ'
            ],
            [
                'id' => 1012115, 'order_number' => 'JS-1012115', 'customer_name' => 'সোহেল রানা',
                'customer_phone' => '01756789013', 'shipping_address' => 'পাইলট স্কুল রোড, পাবনা সদর, পাবনা',
                'total_amount' => 999, 'courier_provider' => 'steadfast', 'consignment_id' => '12498225',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '২ পিস প্রিমিয়াম ওয়াশেবল স্কার্ট ডায়াপার',
                'last_note' => 'সাইজ: M (৬-১২ মাস)'
            ],
            [
                'id' => 1012116, 'order_number' => 'JS-1012116', 'customer_name' => 'আনোয়ার হোসেন',
                'customer_phone' => '01867890124', 'shipping_address' => 'স্টেডিয়াম রোড, দিনাজপুর সদর, দিনাজপুর',
                'total_amount' => 1600, 'courier_provider' => 'steadfast', 'consignment_id' => '12498226',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'সুকদেব ১৬০০ কম্বো অফার (কাঁথা + পিলো)',
                'last_note' => 'প্যাকিং যেন মজবুত হয়'
            ],
            [
                'id' => 1012117, 'order_number' => 'JS-1012117', 'customer_name' => 'রোকসানা পারভীন',
                'customer_phone' => '01711223344', 'shipping_address' => 'কলেজ রোড, কুষ্টিয়া সদর, কুষ্টিয়া',
                'total_amount' => 890, 'courier_provider' => 'steadfast', 'consignment_id' => '12498227',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'বেবি ডাবল-সাইড শেপিং পিলো',
                'last_note' => 'কালার: আকাশী'
            ],
            [
                'id' => 1012118, 'order_number' => 'JS-1012118', 'customer_name' => 'মাহবুবুর রহমান',
                'customer_phone' => '01822334455', 'shipping_address' => 'আগ্রাবাদ সি/এ, চট্টগ্রাম',
                'total_amount' => 1100, 'courier_provider' => 'steadfast', 'consignment_id' => '12498228',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '৩ পিস ওয়াফেল কাঁথা (৩টি কালার)',
                'last_note' => 'কালার: হলুদ, গোলাপী, আকাশী'
            ],
            [
                'id' => 1012119, 'order_number' => 'JS-1012119', 'customer_name' => 'সাবরিনা সুলতানা',
                'customer_phone' => '01933445566', 'shipping_address' => 'বটতলা, যশোর সদর, যশোর',
                'total_amount' => 650, 'courier_provider' => 'steadfast', 'consignment_id' => '12498229',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'প্রাকৃতিক সরিষার দানা বেবি হেড গার্ড পিলো',
                'last_note' => 'কালার: পিঙ্ক'
            ],
            [
                'id' => 1012120, 'order_number' => 'JS-1012120', 'customer_name' => 'তারেক মাহমুদ',
                'customer_phone' => '01644556677', 'shipping_address' => 'চৌহাট্টা, সিলেট সদর, সিলেট',
                'total_amount' => 999, 'courier_provider' => 'steadfast', 'consignment_id' => '12498230',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '২ পিস প্রিমিয়াম ওয়াশেবল স্কার্ট ডায়াপার',
                'last_note' => 'সাইজ: L'
            ],
            [
                'id' => 1012121, 'order_number' => 'JS-1012121', 'customer_name' => 'ফারজানা আক্তার',
                'customer_phone' => '01755667788', 'shipping_address' => 'মিরপুর ১০ গোলচত্বর, ঢাকা',
                'total_amount' => 1500, 'courier_provider' => 'steadfast', 'consignment_id' => '12498231',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '১০ পিস কটন বেবি কাঁথা কম্বো',
                'last_note' => 'জরুরি ডেলিভারি'
            ],
            [
                'id' => 1012122, 'order_number' => 'JS-1012122', 'customer_name' => 'জাহিদুল ইসলাম',
                'customer_phone' => '01866778899', 'shipping_address' => 'নবাবপুর রোড, পুরান ঢাকা, ঢাকা',
                'total_amount' => 890, 'courier_provider' => 'steadfast', 'consignment_id' => '12498232',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'বেবি ডাবল-সাইড শেপিং পিলো',
                'last_note' => 'কালার: নেভি ব্লু'
            ],
            [
                'id' => 1012123, 'order_number' => 'JS-1012123', 'customer_name' => 'নাসরিন জাহান',
                'customer_phone' => '01977889900', 'shipping_address' => 'আম্বালা কমপ্লেক্স, ধানমন্ডি, ঢাকা',
                'total_amount' => 1100, 'courier_provider' => 'steadfast', 'consignment_id' => '12498233',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => '৩ পিস ওয়াফেল কাঁথা (আকাশী, গোলাপী)',
                'last_note' => 'কালার: আকাশী, গোলাপী'
            ],
            [
                'id' => 1012124, 'order_number' => 'JS-1012124', 'customer_name' => 'দেলোয়ার হোসেন',
                'customer_phone' => '01588990011', 'shipping_address' => 'বাঘারপাড়া, যশোর',
                'total_amount' => 1600, 'courier_provider' => 'steadfast', 'consignment_id' => '12498234',
                'tenant_id' => 3, 'status' => 'courier', 'items_summary' => 'সুকদেব ১৬০০ কম্বো অফার (কাঁথা + পিলো)',
                'last_note' => 'কুরিয়ারে যাওয়ার আগে ফোন দিতে বলবেন'
            ]
        ];

        return array_slice($samples, 0, max(1, min($count, 24)));
    }
}
