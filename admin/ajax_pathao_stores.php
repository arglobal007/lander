<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();
require_once __DIR__ . '/../includes/services/pathao_geo_service.php';

header('Content-Type: application/json; charset=utf-8');

$addresses = [
    ["name" => "Litan Roy", "phone" => "01824997521", "addr" => "Setapgoj cor rasta dinajpur gocagong", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "মুনিয়া", "phone" => "01602764223", "addr" => "চরসুভি ৭নং ওয়াড, দৌলাতখান, ভোলা", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "Tanbir Miya", "phone" => "01746543785", "addr" => "শায়েস্তাগঞ্জ পুরান বাজার জেলা হবিগঞ্জ", "amount" => 900, "items" => "৬ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: L=3, XL=3)", "qty" => 6, "size" => "L=3, XL=3"],
    ["name" => "জান্নাতি আক্তার", "phone" => "01998516256", "addr" => "গ্রাম আড়ুয়াডিহি নতুন বাজার, থানা মোল্লারহাট, জেলা বাগের হাট", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "Jakir", "phone" => "01742212278", "addr" => "Shapara Debidwar comilla", "amount" => 900, "items" => "৬ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: XL)", "qty" => 6, "size" => "XL"],
    ["name" => "Md Mamun", "phone" => "01756995991", "addr" => "বাঁশগাড়ী,উপজেলা :রায়পুরা,জেলা:নরসিংদী", "amount" => 900, "items" => "৬ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 6, "size" => "M"],
    ["name" => "MD. Momin Miah", "phone" => "01717313104", "addr" => "RayGonj Nageshwari Kurigram", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: S)", "qty" => 3, "size" => "S"],
    ["name" => "সাগর বাকতি", "phone" => "01874411318", "addr" => "লালচাঁদ চা বাগান নতুন টিলা জেলা হবিগঞ্জ থানা চুনারুঘাট", "amount" => 900, "items" => "৬ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: S)", "qty" => 6, "size" => "S"],
    ["name" => "কাউছার", "phone" => "01885499167", "addr" => "স্থল বল্লা, থানা বাসাইল, টাংগাইল", "amount" => 1400, "items" => "৯ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: S=3, L=3, XL=3)", "qty" => 9, "size" => "S=3, L=3, XL=3"],
    ["name" => "Mst Papia Sultana", "phone" => "01871839099", "addr" => "PABNA sadar chadmari mor", "amount" => 650, "items" => "৪ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: L)", "qty" => 4, "size" => "L"],
    ["name" => "সাজ্জাদ", "phone" => "01879394291", "addr" => "খাজা রোড পাক্কা দোকান বড় বাড়ী। চান্দ গাও চট্টগ্রাম", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "রেনু মিয়া", "phone" => "01604827150", "addr" => "কাট খাল বাজার থানা মিটা মইন জেলা কিশুর গন্জ", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "মনি", "phone" => "01707799010", "addr" => "বাংলাবাজার হাজী মার্কেট সরকার বাড়ী জামে মসজিদ, গাজিপুর সদর", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "খাদিজা পারভিন", "phone" => "01732065344", "addr" => "চরকালনা, চরকালনা সরকারি প্রাথমিক বিদ্যালয়ের দক্ষিণ পাশে, কামঠানা, লোহাগড়া, নড়াইল", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "ফইজুল ইসলাম", "phone" => "01311148226", "addr" => "রাখাল কান্দি গ্রাম, দোয়ারাবাজার, সুনামগঞ্জ, সিলেট", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "মীনহাজ", "phone" => "01917771390", "addr" => "ডাকঘর বড়খাতা সামনে নিবে, থানা হাতিবান্ধা, জেলা লালমনিরহাট", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: XXL)", "qty" => 3, "size" => "XXL"],
    ["name" => "কে এম নয়ন আশিক", "phone" => "01753224032", "addr" => "Nazirpur, Gurudaspur, Natore", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 3, "size" => "M"],
    ["name" => "Nargis", "phone" => "01616987013", "addr" => "থান সদর বাজার থেকে নিবে, মৌলভীবাজার", "amount" => 650, "items" => "৪ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: L)", "qty" => 4, "size" => "L"],
    ["name" => "ফিমা", "phone" => "01736414868", "addr" => "গ্রাম :শিকচাইল, ঠিকানা : মানোরগঞ্জে জেলা কুমিল্লা", "amount" => 750, "items" => "৫ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: M)", "qty" => 5, "size" => "M"],
    ["name" => "Md Reyad", "phone" => "01982706915", "addr" => "সোনারগাঁও টেক্সটাইল রুপাতলী বরিশাল সদর", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: S)", "qty" => 3, "size" => "S"],
    ["name" => "Rumon Das", "phone" => "01611681711", "addr" => "কোরাইমুন্সী বাজার, দাগনভুঞা, ফেনী", "amount" => 650, "items" => "৪ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: L)", "qty" => 4, "size" => "L"],
    ["name" => "md salman", "phone" => "01753411512", "addr" => "গেরাম গাজীপুর, গোরীপুর,, ময়মনসিংহ", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: XL)", "qty" => 3, "size" => "XL"],
    ["name" => "সাহান আহমদ", "phone" => "01718044457", "addr" => "থানা গোলাপগঞ্জ জেলা সিলেট গোলাপগঞ্জ পৌরসভা", "amount" => 500, "items" => "৩ পিস প্রিমিয়াম প্যান্ট ডায়াপার (Size: L)", "qty" => 3, "size" => "L"]
];

$resolved = [];
foreach ($addresses as $item) {
    $geo = PathaoGeoService::resolve($item['addr']);
    $resolved[] = array_merge($item, [
        'city_id' => $geo['city_id'],
        'zone_id' => $geo['zone_id'],
        'city_name' => $geo['city_name'],
        'zone_name' => $geo['zone_name'],
        'thana' => $geo['thana']
    ]);
}

echo json_encode([
    'total' => count($resolved),
    'resolved' => $resolved
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
