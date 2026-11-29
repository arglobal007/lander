<?php
declare(strict_types=1);

/**
 * Sticker Demo Generator Helper (Pure Diaper Orders Benchmark Edition)
 * Provides 24 authentic Pathao diaper parcel samples for live review & print testing.
 * Strictly < 180 lines (Global Rule 3 compliant).
 */
class StickerDemoHelper
{
    public static function getDemoOrders(int $count = 24): array
    {
        $samples = [
            [
                'id' => 1012101, 'order_number' => 'JS-1012101', 'customer_name' => 'Mou',
                'customer_phone' => '01896295951', 'shipping_address' => 'Gazipur, Sreepur, Jaina Bazar Dalipara Gazipur Merit Development School',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261000',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: L | ডেলিভারির আগে ফোন দিবেন'
            ],
            [
                'id' => 1012102, 'order_number' => 'JS-1012102', 'customer_name' => 'Khejasai Marma',
                'customer_phone' => '01828357709', 'shipping_address' => 'Taikma, Guimara, Khagrachhari',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261001',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: M'
            ],
            [
                'id' => 1012103, 'order_number' => 'JS-1012103', 'customer_name' => 'Munna',
                'customer_phone' => '01720383082', 'shipping_address' => 'Barguna, Station: Betagi, South Bholanathpur, None',
                'total_amount' => 650, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261002',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '4 Pcs Pant Diaper',
                'last_note' => 'Size: m | শুক্রবার বন্ধ, শনিবারে ডেলিভারি চাই'
            ],
            [
                'id' => 1012104, 'order_number' => 'JS-1012104', 'customer_name' => 'Muhammad Hasan',
                'customer_phone' => '01924234406', 'shipping_address' => 'Narayonghonj, bondor, modonpur, Muradpur, Muradpur porchimpara jama mosjid aste hbe',
                'total_amount' => 550, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261003',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Button Diaper',
                'last_note' => 'Size: Big Size | B, F, H'
            ],
            [
                'id' => 1012105, 'order_number' => 'JS-1012105', 'customer_name' => 'Nahida Akhtar',
                'customer_phone' => '01768884899', 'shipping_address' => 'Rangpur, Gangachara, Nabanidas(Near Cold Storage)',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261004',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Button Diaper',
                'last_note' => 'Size: Big Size | G, H, K'
            ],
            [
                'id' => 1012106, 'order_number' => 'JS-1012106', 'customer_name' => 'Junir Ahmed',
                'customer_phone' => '01752429462', 'shipping_address' => 'Habiganj, Lakhai, Faridpur Madhyahati',
                'total_amount' => 550, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261005',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Button Diaper',
                'last_note' => 'Size: Big Size | অফিস টাইমে ডেলিভারি করবেন (১০টা-৫টা)'
            ],
            [
                'id' => 1012107, 'order_number' => 'JS-1012107', 'customer_name' => 'Morsalin',
                'customer_phone' => '01933691529', 'shipping_address' => 'Narayanganj, Sadar, Chashara, Bage Jannat Masjid',
                'total_amount' => 700, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261006',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '4 Pcs Button Diaper',
                'last_note' => 'Size: Big Size'
            ],
            [
                'id' => 1012108, 'order_number' => 'JS-1012108', 'customer_name' => 'Faisal Ahmed',
                'customer_phone' => '01746866477', 'shipping_address' => 'Golap Gaj, Sylhet, Rangnapi Bazar',
                'total_amount' => 650, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261007',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '4 Pcs Pant Diaper',
                'last_note' => 'Size: L | প্যাকেট খুলে দেখে টাকা দিব'
            ],
            [
                'id' => 1012109, 'order_number' => 'JS-1012109', 'customer_name' => 'Ruma akter',
                'customer_phone' => '01985621504', 'shipping_address' => 'Dhaka, kodomtuly, Rayerbag er por matuail medical er vitore jame moshjid er golir vitore duplex barir samne',
                'total_amount' => 900, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261008',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '6 Pcs Pant Diaper',
                'last_note' => 'Size: Xl'
            ],
            [
                'id' => 1012110, 'order_number' => 'JS-1012110', 'customer_name' => 'Muhsin',
                'customer_phone' => '01324225754', 'shipping_address' => 'Din, Mymensingh, Pagla, Bashiya Kandapara, Dutt\'s Market',
                'total_amount' => 600, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261009',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '4 Pcs Pant Diaper',
                'last_note' => 'Size: S'
            ],
            [
                'id' => 1012111, 'order_number' => 'JS-1012111', 'customer_name' => 'Meem Akhter',
                'customer_phone' => '01931501905', 'shipping_address' => 'Gachha Gazipur, Gazipur Sadar, Boardbazar Gacha Crossroads, Boardbazar',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261010',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: Xl'
            ],
            [
                'id' => 1012112, 'order_number' => 'JS-1012112', 'customer_name' => 'Monira',
                'customer_phone' => '01336108196', 'shipping_address' => 'Jail: Tangail, Mirzapur, Gorai Fakir Bari Mosque, Hatubhanga',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261011',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: m | বাসার নিচে দারোয়ানকে দিয়ে যাবেন'
            ],
            [
                'id' => 1012113, 'order_number' => 'JS-1012113', 'customer_name' => 'Bappi',
                'customer_phone' => '01884613381', 'shipping_address' => '📝To order, provide the following, information, Comilla, Manoharganj, Baduar, Hasnabad',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261012',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: xl'
            ],
            [
                'id' => 1012114, 'order_number' => 'JS-1012114', 'customer_name' => 'Mim',
                'customer_phone' => '01314323568', 'shipping_address' => 'Phone No., Barguna, Bhabna, Kalika Bari, Dushkhali',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261013',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: Xl'
            ],
            [
                'id' => 1012115, 'order_number' => 'JS-1012115', 'customer_name' => 'Mamun',
                'customer_phone' => '01874474331', 'shipping_address' => 'Bhola Char Fashion Madras Ward 2 Char Afzal',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261014',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: M'
            ],
            [
                'id' => 1012116, 'order_number' => 'JS-1012116', 'customer_name' => 'Sahida Akhter',
                'customer_phone' => '01909266330', 'shipping_address' => 'Munshiganj, Munshiganj., Hoglakandi, in front of the stairs, Ghatla',
                'total_amount' => 650, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261015',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '4 Pcs Pant Diaper',
                'last_note' => 'Size: L | জরুরি ডেলিভারি, দ্রুত পাঠাবেন'
            ],
            [
                'id' => 1012117, 'order_number' => 'JS-1012117', 'customer_name' => 'Rifat',
                'customer_phone' => '01401034353', 'shipping_address' => 'Jessore, Monirampur, Khalia School Ground, Rajganj',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261016',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: M'
            ],
            [
                'id' => 1012118, 'order_number' => 'JS-1012118', 'customer_name' => 'Sharmin Akhter',
                'customer_phone' => '01881435091', 'shipping_address' => 'Phone Number., Cox\'s Bazar, Chakaria, Jalia Para 2 No. Watt',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261017',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: m'
            ],
            [
                'id' => 1012119, 'order_number' => 'JS-1012119', 'customer_name' => 'Keya',
                'customer_phone' => '01787342072', 'shipping_address' => 'Brahmanbaria, Nabinagar, Krishnanagar',
                'total_amount' => 650, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261018',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '4 Pcs Pant Diaper',
                'last_note' => 'Size: L'
            ],
            [
                'id' => 1012120, 'order_number' => 'JS-1012120', 'customer_name' => 'Ayesha',
                'customer_phone' => '01317606482', 'shipping_address' => 'Baralla Crossroads., Manoharganj, Comilla',
                'total_amount' => 900, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261019',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '6 Pcs Pant Diaper',
                'last_note' => 'Size: M\'3/L\'3'
            ],
            [
                'id' => 1012121, 'order_number' => 'JS-1012121', 'customer_name' => 'Mim',
                'customer_phone' => '01915206428', 'shipping_address' => 'Gazipur mouchak Vannara baja',
                'total_amount' => 550, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261020',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => ''
            ],
            [
                'id' => 1012122, 'order_number' => 'JS-1012122', 'customer_name' => 'mo: cornel',
                'customer_phone' => '01332360711', 'shipping_address' => 'batiya kanda, dakshin goforgao, moymonsingho',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261021',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: M | বিকেল ৫টার পর ডেলিভারি চাই'
            ],
            [
                'id' => 1012123, 'order_number' => 'JS-1012123', 'customer_name' => 'rihan',
                'customer_phone' => '01832096145', 'shipping_address' => 'bari, wajid mella bari, miyapur, noakhali, begomgonj, mobai',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261022',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: L'
            ],
            [
                'id' => 1012124, 'order_number' => 'JS-1012124', 'customer_name' => 'jannat aktar',
                'customer_phone' => '01606443768', 'shipping_address' => 'atghuri, post: atghuri, mirjapur, tangail',
                'total_amount' => 500, 'courier_provider' => 'pathao', 'consignment_id' => 'DA1411261023',
                'tenant_id' => 5, 'status' => 'courier', 'items_summary' => '3 Pcs Pant Diaper',
                'last_note' => 'Size: L'
            ]
        ];

        return array_slice($samples, 0, max(1, min($count, 24)));
    }
}
