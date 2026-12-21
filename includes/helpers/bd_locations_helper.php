<?php
declare(strict_types=1);

/**
 * Bangladesh 64 Districts & 495 Thanas/Upazilas Universal Resolver Helper
 * Detects District, Thana/Upazila, and Delivery Zone (Inside/Outside Dhaka) from raw Bengali/English text.
 * Strictly < 280 lines (FAANG Modular Rule 3).
 */

if (!function_exists('bd_districts_map')) {
    function bd_districts_map(): array
    {
        return [
            'ঢাকা' => ['dhaka', 'ঢাকা', 'সাভার', 'আশুলিয়া', 'ashulia', 'ashuliya', 'tongabari', 'কেরানীগঞ্জ', 'দোহার', 'নবাবগঞ্জ', 'ধামরাই', 'মিরপুর', 'উত্তরা', 'ধানমন্ডি', 'গুলশান', 'বনানী', 'মোহাম্মদপুর', 'mohammad pur', 'যাত্রাবাড়ী', 'বাড্ডা', 'খিলগাঁও', 'রামপুরা', 'তেজগাঁও', 'পল্টন', 'মতিঝিল', 'লালবাগ', 'কামরাঙ্গীরচর', 'শ্যামপুর', 'ডেমরা', 'তুরাগ', 'খিলক্ষেত', 'ক্যান্টনমেন্ট', 'শাহবাগ', 'নিউমার্কেট', 'হাজারীবাগ', 'কলাবাগান', 'সবুজবাগ', 'গেন্ডারিয়া', 'ওয়ারী', 'চকবাজার', 'বংশাল', 'কদমতলী', 'ভাষানটেক', 'দারুসসালাম', 'রূপনগর', 'পল্লবী', 'কাফরুল', 'আদাবর', 'শেরবাংলা নগর', 'ভাটারা', 'হাতিরঝিল', 'savar', 'keraniganj', 'dohar', 'dhamrai', 'mirpur', 'uttara', 'gulshan', 'banani', 'dhanmondi'],
            'গাজীপুর' => ['gazipur', 'গাজীপুর', 'গাজিপুর', 'gazepur', 'gajipur', 'জয়দেবপুর', 'টঙ্গী', 'কালিয়াকৈর', 'শ্রীপুর', 'sreepur', 'serepur', 'sripur', 'কাপাসিয়া', 'কালীগঞ্জ', 'বাসন', 'কোনাবাড়ী', 'গাছা', 'পুবাইল', 'বোর্ড বাজার', 'চৌরাস্তা', 'tongi', 'kaliakair', 'kapasia', 'joydebpur'],
            'নারায়ণগঞ্জ' => ['narayanganj', 'নারায়ণগঞ্জ', 'নারায়নগঞ্জ', 'সিদ্ধিরগঞ্জ', 'ফতুল্লা', 'রূপগঞ্জ', 'সোনারগাঁও', 'আড়াইহাজার', 'বন্দর', 'কাঁচপুর', 'চাষাড়া', 'মদনপুর', 'সাইনবোর্ড', 'siddhirganj', 'fatullah', 'rupganj', 'sonargaon', 'araihazar', 'bandar'],
            'টাঙ্গাইল' => ['tangail', 'টাঙ্গাইল', 'মির্জাপুর', 'কালিহাতী', 'ঘাটাইল', 'মধুপুর', 'ধনবাড়ী', 'সখিপুর', 'বাসাইল', 'দেলদুয়ার', 'নাগরপুর', 'ভুঞাপুর', 'ভূঞাপুর', 'গোপালপুর', 'mirzapur', 'madhupur', 'ghatail', 'sakhipur'],
            'কিশোরগঞ্জ' => ['kishoreganj', 'kishorganj', 'কিশোরগঞ্জ', 'ভৈরব', 'বাজিতপুর', 'কুলিয়ারচর', 'পাকুন্দিয়া', 'কটিয়াদী', 'হোসেনপুর', 'করিমগঞ্জ', 'তাড়াইল', 'ইটনা', 'মিঠামইন', 'অষ্টগ্রাম', 'নিকলী', 'bhairab', 'bajitpur', 'kuliarchar', 'nikli', 'nikri'],
            'নরসিংদী' => ['narsingdi', 'নরসিংদী', 'নরসিংদি', 'মাধবদী', 'পলাশ', 'ঘোড়াশাল', 'শিবপুর', 'মনোহরদী', 'বেলাবো', 'রায়পুরা', 'madhabdi', 'palash', 'raipura', 'shibpur'],
            'মানিকগঞ্জ' => ['manikganj', 'মানিকগঞ্জ', 'সিংগাইর', 'সাটুরিয়া', 'ঘিওর', 'শিবালয়', 'হরিরামপুর', 'দৌলতপুর', 'singair', 'saturia', 'shibalaya'],
            'মুন্সীগঞ্জ' => ['munshiganj', 'মুন্সীগঞ্জ', 'মুন্সিগঞ্জ', 'মুন্সিগন্জ', 'শ্রীনগর', 'সিরাজদিখান', 'লৌহজং', 'টঙ্গীবাড়ী', 'গজারিয়া', 'sreenagar', 'sirajdikhan', 'louhajang', 'gajaria'],
            'ফরিদপুর' => ['faridpur', 'ফরিদপুর', 'ভাঙ্গা', 'বোয়ালমারী', 'মধুখালী', 'নগরকান্দা', 'সালথা', 'আলফাডাঙ্গা', 'চরভদ্রাসন', 'সদরপুর', 'bhanga', 'boalmari', 'madhukhali'],
            'মাদারীপুর' => ['madaripur', 'মাদারীপুর', 'শিবচর', 'কালকিনি', 'রাজৈর', 'ডাসার', 'shibchar', 'kalkini', 'rajoir'],
            'শরীয়তপুর' => ['shariatpur', 'shariat pur', 'shoriyotpur', 'shoriyot pur', 'শরীয়তপুর', 'শরিয়তপুর', 'শরিয়ত পুর', 'জাজিরা', 'নড়িয়া', 'ভেদরগঞ্জ', 'ডামুড্যা', 'গোসাইরহাট', 'jajira', 'naria', 'bhedarganj', 'damudya'],
            'গোপালগঞ্জ' => ['gopalganj', 'গোপালগঞ্জ', 'টুঙ্গিপাড়া', 'কোটালীপাড়া', 'মুকসুদপুর', 'কাশিয়ানী', 'tungipara', 'kotalipara', 'muksudpur', 'kashiani'],
            'রাজবাড়ী' => ['rajbari', 'রাজবাড়ী', 'রাজবাড়ি', 'গোয়ালন্দ', 'পাংশা', 'বালিয়াকান্দি', 'কালুখালী', 'goalanda', 'pangsha', 'baliakandi'],
            'চট্টগ্রাম' => ['chattogram', 'chittagong', 'chattgram', 'chottgram', 'chotogram', 'চট্টগ্রাম', 'চিটাগাং', 'চিটাগং', 'ctg', 'কোতোয়ালী', 'পাঁচলাইশ', 'হালিশহর', 'ডবলমুরিং', 'চান্দগাঁও', 'বাকলিয়া', 'বায়েজিদ', 'পাহাড়তলী', 'খুলশী', 'পতেঙ্গা', 'কর্ণফুলী', 'আকবর শাহ', 'চকবাজার', 'সীতাকুণ্ড', 'মীরসরাই', 'মিরসরাই', 'হাটহাজারী', 'রাউজান', 'রাঙ্গুনিয়া', 'পটিয়া', 'বোয়ালখালী', 'আনোয়ারা', 'চন্দনাইশ', 'সাতকানিয়া', 'লোহাগাড়া', 'বাঁশখালী', 'ফটিকছড়ি', 'সন্দ্বীপ', 'আগ্রাবাদ', 'sitakunda', 'mirsharai', 'hathazari', 'raozan', 'rangunia', 'patiya', 'anwara', 'satkania', 'lohagara', 'fatikchhari'],
            'কুমিল্লা' => ['cumilla', 'comilla', 'কুমিল্লা', 'কুমিল্রা', 'চৌদ্দগ্রাম', 'লাকসাম', 'দাউদকান্দি', 'দেবিদ্বার', 'মুরাদনগর', 'বুড়িচং', 'চান্দিনা', 'বরুড়া', 'বরুড়া', 'ব্রাহ্মণপাড়া', 'হোমনা', 'মেঘনা', 'তিতাস', 'মনোহরগঞ্জ', 'নাঙ্গলকোট', 'লালমাই', 'সদর দক্ষিণ', 'chauddagram', 'laksam', 'daudkandi', 'debidwar', 'muradnagar', 'barura', 'chandina', 'burichang'],
            'নোয়াখালী' => ['noakhali', 'নোয়াখালী', 'নোয়াখালী', 'মাইজদী', 'মাইজদি', 'বেগমগঞ্জ', 'চৌমুহনী', 'সেনবাগ', 'সোনাইমুড়ী', 'সোনাইমুড়ী', 'চাটখিল', 'কোম্পানীগঞ্জ', 'বসুরহাট', 'কবিরহাট', 'সুবর্ণচর', 'হাতিয়া', 'hatia', 'subarnachar', 'kabirhat', 'chatkhil', 'begumganj', 'choumuhani', 'senbagh'],
            'ফেনী' => ['feni', 'ফেনী', 'ফেনি', 'দাগনভূঞা', 'সোনাগাজী', 'ছাগলনাইয়া', 'ছাগলনাইয়া', 'পরশুরাম', 'ফুলগাজী', 'মহিপাল', 'daganbhuiyan', 'sonagazi', 'chhagalnaiya', 'parshuram', 'fulgazi', 'mahipal'],
            'ব্রাহ্মণবাড়িয়া' => ['brahmanbaria', 'ব্রাহ্মণবাড়িয়া', 'ব্রাহ্মনবাড়িয়া', 'বি-বাড়িয়া', 'বিবাড়িয়া', 'b-baria', 'আশুগঞ্জ', 'সরাইল', 'নবীনগর', 'কসবা', 'আখাউড়া', 'বাঞ্ছারামপুর', 'নাসিরনগর', 'বিজয়নগর', 'ashuganj', 'sarail', 'nabinagar', 'kasba', 'akhaura', 'bancharampur'],
            'চাঁদপুর' => ['chandpur', 'চাঁদপুর', 'চাদপুর', 'হাজীগঞ্জ', 'শাহরাস্তি', 'কচুয়া', 'মতলব', 'মতলব উত্তর', 'মতলব দক্ষিণ', 'ফরিদগঞ্জ', 'হাইমচর', 'hajiganj', 'shahrasti', 'kachua', 'matlab', 'faridganj'],
            'লক্ষ্মীপুর' => ['lakshmipur', 'laxmipur', 'লক্ষ্মীপুর', 'লক্ষীপুর', 'রায়পুর', 'রামগঞ্জ', 'রামগতি', 'কমলনগর', 'raipur', 'ramganj', 'ramgati', 'kamalnagar'],
            'কক্সবাজার' => ['coxsbazar', 'coxs bazar', 'cox\'s bazar', 'cox’s bazar', 'কক্সবাজার', 'কক্স বাজার', 'চকরিয়া', 'টেকনাফ', 'উখিয়া', 'উখিয়া', 'রামু', 'মহেশখালী', 'পেকুয়া', 'পেকুয়া', 'কুতুবদিয়া', 'ঈদগাঁও', 'chakaria', 'teknaf', 'ukhiya', 'ramu', 'maheshkhali', 'pekua', 'kutubdia'],
            'রাঙ্গামাটি' => ['rangamati', 'রাঙ্গামাটি', 'রাঙামাটি', 'কাপ্তাই', 'বাঘাইছড়ি', 'লংগদু', 'কাউখালী', 'রাজস্থলী', 'জুরাইছড়ি', 'বরকল', 'বিলাইছড়ি', 'নানিয়ারচর', 'kaptai', 'baghaichhari', 'langadu'],
            'বান্দরবান' => ['bandarban', 'বান্দরবান', 'বান্দর বান', 'লামা', 'আলীকদম', 'নাইক্ষ্যংছড়ি', 'রুমা', 'থানচি', 'রোয়াংছড়ি', 'lama', 'alikadam', 'naikhongchhari', 'ruma', 'thanchi'],
            'খাগড়াছড়ি' => ['khagrachhari', 'খাগড়াছড়ি', 'খাগড়াছড়ি', 'মাটিরাঙ্গা', 'রামগড়', 'রামগড়', 'দীঘিনালা', 'পানছড়ি', 'মানিকছড়ি', 'লক্ষ্মীছড়ি', 'মহালছড়ি', 'গুইমারা', 'matiranga', 'ramgarh', 'dighinala'],
            'সিলেট' => ['sylhet', 'shylet', 'sylet', 'সিলেট', 'সিলেত', 'দক্ষিণ সুরমা', 'বিয়ানীবাজার', 'বিয়ানীবাজার', 'গোলাপগঞ্জ', 'বিশ্বনাথ', 'ফেঞ্চুগঞ্জ', 'বালাগঞ্জ', 'ওসমানীনগর', 'জকিগঞ্জ', 'কানাইঘাট', 'জৈন্তাপুর', 'গোয়াইনঘাট', 'কোম্পানীগঞ্জ', 'শাহপরান', 'আম্বরখানা', 'জিন্দাবাজার', 'beanibazar', 'golapganj', 'bishwanath', 'fenchuganj', 'osmaninagar', 'jakiganj'],
            'মৌলভীবাজার' => ['moulvibazar', 'moulvibazar', 'মৌলভীবাজার', 'মৌলভী বাজার', 'শ্রীমঙ্গল', 'কুলাউড়া', 'কুলাউড়া', 'কমলগঞ্জ', 'বড়লেখা', 'জুড়ী', 'রাজনগর', 'sreemangal', 'kulaura', 'kamalganj', 'barlekha', 'juri', 'rajnagar'],
            'হবিগঞ্জ' => ['habiganj', 'হবিগঞ্জ', 'হবি গঞ্জ', 'মাধবপুর', 'চুনারুঘাট', 'বাহুবল', 'নবীগঞ্জ', 'বানিয়াচং', 'আজমিরীগঞ্জ', 'লাখাই', 'শায়েস্তাগঞ্জ', 'madhabpur', 'chunarughat', 'bahubal', 'nabiganj', 'baniachong'],
            'সুনামগঞ্জ' => ['sunamganj', 'সুনামগঞ্জ', 'সুনাম গঞ্জ', 'ছাতক', 'জগন্নাথপুর', 'দিরাই', 'শাল্লা', 'জামালগঞ্জ', 'ধর্মপাশা', 'তাহিরপুর', 'বিশ্বম্ভরপুর', 'দোয়ারাবাজার', 'শান্তিগঞ্জ', 'মধ্যনগর', 'chhatak', 'jagannathpur', 'dirai', 'tahirpur'],
            'রাজশাহী' => ['rajshahi', 'ragsahi', 'রাজশাহী', 'রাজসাহী', 'বোয়ালিয়া', 'মতিহার', 'রাজপাড়া', 'শাহ মখদুম', 'পবা', 'গোদাগাড়ী', 'তানোর', 'মোহনপুর', 'বাগমারা', 'দুর্গাপুর', 'পুঠিয়া', 'চারঘাট', 'বাঘা', 'সাহেব বাজার', 'paba', 'godagari', 'tanore', 'bagmara', 'puthia', 'charghat'],
            'বগুড়া' => ['bogura', 'bogra', 'বগুড়া', 'বগুড়া', 'শেরপুর', 'শাজাহানপুর', 'শিবগঞ্জ', 'সোনাতলা', 'গাবতলী', 'সারিয়াকান্দি', 'আদমদীঘি', 'দুপচাঁচিয়া', 'কাহালু', 'নন্দীগ্রাম', 'ধুনট', 'sherpur', 'shajahanpur', 'shibganj', 'sonatala', 'gabtali', 'adamdighi', 'dupchanchia', 'dhunat'],
            'পাবনা' => ['pabna', 'পাবনা', 'ঈশ্বরদী', 'ঈশ্বরদি', 'সাঁথিয়া', 'বেড়া', 'সুজানগর', 'আটঘরিয়া', 'চাটমোহর', 'ভাঙ্গুড়া', 'ফরিদপুর', 'ishwardi', 'santhia', 'bera', 'sujanagar', 'chatmohar', 'bhangura'],
            'সিরাজগঞ্জ' => ['sirajganj', 'সিরাজগঞ্জ', 'শাহজাদপুর', 'উল্লাপাড়া', 'বেলকুচি', 'রায়গঞ্জ', 'কামারখন্দ', 'কাজীপুর', 'তাড়াশ', 'চৌহালী', 'shahjadpur', 'ullapara', 'belkuchi', 'raiganj', 'tarash'],
            'নাটোর' => ['natore', 'নাটোর', 'সিংড়া', 'বড়াইগ্রাম', 'গুরুদাসপুর', 'লালপুর', 'বাগাতিপাড়া', 'নলডাঙ্গা', 'singra', 'baraigram', 'gurudaspur', 'lalpur', 'bagatipara', 'naldanga'],
            'নওগাঁ' => ['naogaon', 'naoga', 'nowgaon', 'নওগাঁ', 'নওগা', 'বদলগাছী', 'মহাদেবপুর', 'mahadevpur', 'পত্নীতলা', 'ধামইরহাট', 'সাপাহার', 'পোরশা', 'মান্দা', 'নিয়ামতপুর', 'রাণীনগর', 'আত্রাই', 'badalgachhi', 'mahadevpura', 'patnitala', 'manda', 'raninagar', 'atrai'],
            'চাঁপাইনবাবগঞ্জ' => ['chapainawabganj', 'chapainababganj', 'চাঁপাইনবাবগঞ্জ', 'চাপাইনবাবগঞ্জ', 'নবাবগঞ্জ', 'শিবগঞ্জ', 'গোমস্তাপুর', 'নাচোল', 'ভোলাহাট', 'shibganj', 'gomastapur', 'nachole', 'bholahat'],
            'জয়পুরহাট' => ['joypurhat', 'জয়পুরহাট', 'জয়পুরহাট', 'পাঁচবিবি', 'কালাই', 'ক্ষেতলাল', 'আক্কেলপুর', 'panchbibi', 'kalai', 'khetlal', 'akkelpur'],
            'খুলনা' => ['khulna', 'খুলনা', 'সোনাডাঙ্গা', 'খালিশপুর', 'দৌলতপুর', 'খান জাহান আলী', 'লবণচরা', 'হরিণটানা', 'রূপসা', 'দিঘলিয়া', 'তেরখাদা', 'বটিয়াঘাটা', 'ডুমুরিয়া', 'ফুলতলা', 'পাইকগাছা', 'কয়রা', 'দাকোপ', 'sonadanga', 'khalishpur', 'daulatpur', 'rupsha', 'dumuria', 'paikgachha', 'koyra'],
            'যশোর' => ['jashore', 'jessore', 'যশোর', 'যসোর', 'ঝিকরগাছা', 'ভিকারগাছা', 'ভিকরগাছা', 'শার্শা', 'সারসা', 'বেনাপোল', 'চৌগাছা', 'চোগাছা', 'অভয়নগর', 'অভয়নগর', 'নওয়াপাড়া', 'মণিরামপুর', 'মনিরামপুর', 'কেশবপুর', 'কেসবপুর', 'বাঘারপাড়া', 'বাগারপাড়া', 'বগারপাড়া', 'বগারপাড়া', 'বাঘারপাড়া', 'ভিকারপাড়া', 'ভিকারপাড়া', 'benapole', 'jhikargachha', 'sharsha', 'chaugachha', 'abhaynagar', 'manirampur', 'keshabpur', 'bagharpara', 'bagarpara'],
            'কুষ্টিয়া' => ['kushtia', 'কুষ্টিয়া', 'কুষ্টিয়া', 'কুমারখালী', 'খোকসা', 'মিরপুর', 'ভেড়ামারা', 'দৌলতপুর', 'kumarkhali', 'khoksa', 'mirpur', 'bheramara', 'daulatpur'],
            'ঝিনাইদহ' => ['jhenaidah', 'ঝিনাইদহ', 'ঝিনাইদা', 'কালীগঞ্জ', 'কোটচাঁদপুর', 'মহেশপুর', 'শৈলকুপা', 'হরিণাকুণ্ডু', 'kaliganj', 'kotchandpur', 'maheshpur', 'shailkupa', 'harinakundu'],
            'চুয়াডাঙ্গা' => ['chuadanga', 'চুয়াডাঙ্গা', 'চুয়াডাঙ্গা', 'আলমডাঙ্গা', 'দামুড়হুদা', 'জীবননগর', 'alamdanga', 'damurhuda', 'jibannagar'],
            'মেহেরপুর' => ['meherpur', 'মেহেরপুর', 'গাংনী', 'মুজিবনগর', 'gangni', 'mujibnagar'],
            'মাগুরা' => ['magura', 'মাগুরা', 'শ্রীপুর', 'মোহাম্মদপুর', 'মহম্মদপুর', 'শালিখা', 'mohammadpur', 'sreepur', 'shalikha'],
            'নড়াইল' => ['narail', 'নড়াইল', 'নড়াইল', 'লোহাগড়া', 'লোহাগড়া', 'কালিয়া', 'lohagara', 'kalia'],
            'সাতক্ষীরা' => ['satkhira', 'সাতক্ষীরা', 'কলারোয়া', 'তালা', 'আশাশুনি', 'দেবহাটা', 'কালীগঞ্জ', 'শ্যামনগর', 'kalaroa', 'tala', 'assasuni', 'debhatta', 'kaliganj', 'shyamnagar'],
            'বাগেরহাট' => ['bagerhat', 'বাগেরহাট', 'ফকিরহাট', 'মোল্লাহাট', 'চিতলমারী', 'কচুয়া', 'মোড়েলগঞ্জ', 'শরণখোলা', 'মোংলা', 'মংলা', 'রামপাল', 'fakirhat', 'mollahat', 'chitalmari', 'kachua', 'mongla', 'rampal'],
            'বরিশাল' => ['barishal', 'barisal', 'বরিশাল', 'বরিসাল', 'বাকেরগঞ্জ', 'বাবুগঞ্জ', 'উজিরপুর', 'বানারীপাড়া', 'গৌরনদী', 'আগৈলঝাড়া', 'মেহেন্দিগঞ্জ', 'মুলাদী', 'হিজলা', 'bakerganj', 'babuganj', 'wazirpur', 'gournadi', 'agailjhara', 'mehendiganj', 'muladi'],
            'পটুয়াখালী' => ['patuakhali', 'পটুয়াখালী', 'পটুয়াখালী', 'কলাপাড়া', 'কুয়াকাটা', 'গলাচিপা', 'বাউফল', 'দশমিনা', 'মির্জাগঞ্জ', 'দুমকি', 'রাঙ্গাবালী', 'kalapara', 'kuakata', 'galachipa', 'bauphal', 'dumki'],
            'ভোলা' => ['bhola', 'ভোলা', 'চরফ্যাশন', 'লালমোহন', 'বোরহানউদ্দিন', 'তজুমদ্দিন', 'দৌলতখান', 'মনপুরা', 'charfasson', 'lalmohan', 'borhanuddin', 'tazumuddin', 'daulatkhan', 'manpura'],
            'পিরোজপুর' => ['pirojpur', 'পিরোজপুর', 'ভান্ডারিয়া', 'মঠবাড়িয়া', 'নেছারাবাদ', 'স্বরূপকাঠি', 'কাউখালী', 'নাজিরপুর', 'ইন্দুরকানী', 'bhandaria', 'mathbaria', 'nesarabad', 'kawkhali', 'nazirpur'],
            'ঝালকাঠি' => ['jhalokati', 'jhalakathi', 'ঝালকাঠি', 'ঝালকাঠী', 'নলছিটি', 'রাজাপুর', 'কাঁঠালিয়া', 'কাঠালিয়া', 'nalchity', 'rajapur', 'kathalia'],
            'বরগুনা' => ['barguna', 'বরগুনা', 'আমতলী', 'পাথরঘাটা', 'বেতাগী', 'বামনা', 'তালতলী', 'amtali', 'patharghata', 'betagi', 'bamna', 'taltoli'],
            'রংপুর' => ['rangpur', 'রংপুর', 'মিঠাপুকুর', 'পীরগঞ্জ', 'পীরগাছা', 'কাউনিয়া', 'গঙ্গাচড়া', 'তারাগঞ্জ', 'বদরগঞ্জ', 'mithapukur', 'pirganj', 'pirgachha', 'kaunia', 'gangachhara', 'badarganj'],
            'দিনাজপুর' => ['dinajpur', 'দিনাজপুর', 'বীরগঞ্জ', 'পার্বতীপুর', 'ফুলবাড়ী', 'বিরামপুর', 'হাকিমপুর', 'হিলি', 'নবাবগঞ্জ', 'ঘোড়াঘাট', 'চিরিরবন্দর', 'বিরল', 'বোচাগঞ্জ', 'কাহারোল', 'খানসামা', 'birganj', 'parbatipur', 'phulbari', 'birampur', 'hakimpur', 'hili', 'ghoraghat', 'chirirbandar'],
            'কুড়িগ্রাম' => ['kurigram', 'কুড়িগ্রাম', 'কুড়িগ্রাম', 'উলিপুর', 'নাগেশ্বরী', 'ভূরুঙ্গামারী', 'ফুলবাড়ী', 'রাজারহাট', 'চিলমারী', 'রৌমারী', 'রাজিবপুর', 'ulipur', 'nageshwari', 'bhurungamari', 'rajarhat', 'chilmari', 'roumari'],
            'গাইবান্ধা' => ['gaibandha', 'গাইবান্ধা', 'গোবিন্দগঞ্জ', 'পলাশবাড়ী', 'সুন্দরগঞ্জ', 'সাদুল্লাপুর', 'সাঘাটা', 'ফুলছড়ি', 'gobindaganj', 'palashbari', 'sundarganj', 'sadullapur', 'saghata'],
            'নীলফামারী' => ['nilphamari', 'নীলফামারী', 'নীলফামারি', 'সৈয়দপুর', 'ডোমার', 'ডিমলা', 'জলঢাকা', 'কিশোরগঞ্জ', 'saidpur', 'domar', 'dimla', 'jaldhaka'],
            'লালমনিরহাট' => ['lalmonirhat', 'লালমনিরহাট', 'হাতীবান্ধা', 'কালীগঞ্জ', 'আদিতমারী', 'পাটগ্রাম', 'hatibandha', 'kaliganj', 'aditmari', 'patgram'],
            'ঠাকুরগাঁও' => ['thakurgaon', 'ঠাকুরগাঁও', 'ঠাকুরগা', 'পীরগঞ্জ', 'রাণীশংকৈল', 'বালিয়াডাঙ্গী', 'হরিপুর', 'pirganj', 'ranisankail', 'baliadangi', 'haripur'],
            'পঞ্চগড়' => ['panchagarh', 'পঞ্চগড়', 'পঞ্চগড়', 'তেঁতুলিয়া', 'বোদা', 'দেবীগঞ্জ', 'আটোয়ারী', 'tetulia', 'boda', 'debiganj', 'atwari'],
            'ময়মনসিংহ' => ['mymensingh', 'mymansingh', 'moymonsing', 'ময়মনসিংহ', 'ময়মনসিংহ', 'ময়মনসি্হ', 'মায়মানসিংহ', 'ত্রিশাল', 'ভালুকা', 'গফরগাঁও', 'মুক্তাগাছা', 'ফুলবাড়িয়া', 'ঈশ্বরগঞ্জ', 'ঈশ্বরগন্জ', 'গৌরীপুর', 'নান্দাইল', 'হালুয়াঘাট', 'ধোবাউড়া', 'ফুলপুর', 'তারাকান্দা', 'trishal', 'bhaluka', 'gafargaon', 'muktagachha', 'fulbaria', 'ishwarganj', 'gouripur', 'nandail', 'haluaghat', 'tarakanda'],
            'জামালপুর' => ['jamalpur', 'জামালপুর', 'সরিষাবাড়ী', 'মেলান্দহ', 'ইসলামপুর', 'দেওয়ানগঞ্জ', 'মাদারগঞ্জ', 'বকশীগঞ্জ', 'sarishabari', 'melandaha', 'islampur', 'dewanganj', 'madarganj', 'bakshiganj'],
            'শেরপুর' => ['sherpur', 'শেরপুর', 'নকলা', 'নালিতাবাড়ী', 'শ্রীবরদী', 'ঝিনাইগাতী', 'nakla', 'nalitabari', 'sribardi', 'jhinaigati'],
            'নেত্রকোনা' => ['netrokona', 'নেত্রকোনা', 'নেত্রকোণা', 'কেন্দুয়া', 'মদন', 'খালিয়াজুরী', 'মোহনগঞ্জ', 'বারহাট্টা', 'আটপাড়া', 'পূর্বধলা', 'দুর্গাপুর', 'কলমাকান্দা', 'kendua', 'madan', 'khaliajuri', 'mohanganj', 'barhatta', 'durgapur', 'kalmakanda']
        ];
    }
}

if (!function_exists('resolve_bd_location')) {
    function resolve_bd_location(string $rawText): array
    {
        $norm = static function(string $s): string {
            $t = preg_replace('/bajar\b/iu', 'bazar', preg_replace('/gonj\b/iu', 'ganj', mb_strtolower($s, 'UTF-8')));
            $r = str_replace(
                ['ঁ', 'য়', 'য়', 'ড়', 'ড়', 'ঢ়', 'ঢ়', 'ী', 'ূ', 'ণ', 'ষ', 'শ', 'িয়'],
                ['',  'য', 'য', 'র', 'র', 'র', 'র', 'ি', 'ু', 'ন', 'স', 'স', 'িয'],
                (string)$t
            );
            return trim(preg_replace('/[\s\-_.,;:|\/\\\\]+/u', ' ', $r));
        };

        $clean = $norm($rawText);
        $map = bd_districts_map();

        // Tier 1: Explicit Label Priority
        $explicitDist = '';
        $explicitThana = '';
        if (preg_match('/(?:^|[\r\n,;|\/\s])(?:জেলা|district|jela|jala|jilla|zilla|zila)\s*[:：=-]\s*([^\r\n,;|\/]+)/iu', $rawText, $dm)) {
            $dClean = $norm($dm[1]);
            foreach ($map as $dName => $kws) {
                if (mb_strpos($dClean, $norm($dName)) !== false || mb_strpos($dClean, $norm((string)$kws[0])) !== false) {
                    $explicitDist = $dName;
                    break;
                }
                for ($k = 1; $k < count($kws); $k++) {
                    $kn = $norm((string)$kws[$k]);
                    if (mb_strlen($kn, 'UTF-8') >= 4 && ($dClean === $kn || mb_strpos($dClean, $kn) !== false)) {
                        $explicitDist = $dName; break 2;
                    }
                }
            }
        }
        if (preg_match('/(?:^|[\r\n,;|\/\s])(?:(?:police\s*station|ps|থানা|উপজেলা|thana|tana|upazila)(?:\s*\(\s*(?:thana|থানা|upazila|উপজেলা)\s*\))?)\s*[:：=-]\s*([^\r\n,;|\/]+)/iu', $rawText, $tm)) {
            $rawCand = preg_split('/[:;,।|]|\b(?:01[3-9]\d{8}|(?:\+?880|0{1,2}880)1[3-9]\d{8})\b|\d{5,}/u', trim($tm[1]))[0] ?? '';
            $explicitThana = trim(preg_replace('/^(?:thana|থানা|upazila|উপজেলা)\s*[:：=-]*/iu', '', $rawCand));
            $explicitThana = trim(preg_replace('/^\(?(?:thana|থানা|upazila|উপজেলা)\)?$/iu', '', preg_replace('/[.\s,]+$/u', '', $explicitThana)));
        }

        if ($explicitDist !== '') {
            $kws = $map[$explicitDist] ?? [];
            $foundThana = '';
            if ($explicitThana !== '') {
                $etClean = $norm($explicitThana);
                for ($i = 1; $i < count($kws); $i++) {
                    if (mb_strpos($etClean, $norm((string)$kws[$i])) !== false) {
                        $foundThana = (string)$kws[$i];
                        break;
                    }
                }
                if ($foundThana === '') $foundThana = $explicitThana;
            } else {
                for ($i = 1; $i < count($kws); $i++) {
                    $kwNorm = $norm((string)$kws[$i]);
                    if ($kwNorm === $norm($explicitDist) || $kwNorm === $norm((string)$kws[0])) continue;
                    if (mb_strpos($clean, $kwNorm) !== false) {
                        $foundThana = (string)$kws[$i];
                        break;
                    }
                }
            }
            if (str_contains($foundThana, 'ভিকার') || str_contains($foundThana, 'বগার') || str_contains($foundThana, 'বাগার') || str_contains($foundThana, 'বাঘার')) $foundThana = 'বাঘারপাড়া';
            elseif (str_contains($foundThana, 'ভিকর') || str_contains($foundThana, 'ঝিকর')) $foundThana = 'ঝিকরগাছা';
            elseif (str_contains($foundThana, 'কেসব') || str_contains($foundThana, 'কেশব')) $foundThana = 'কেশবপুর';
            elseif (str_contains($foundThana, 'মনিরাম') || str_contains($foundThana, 'মণিরাম')) $foundThana = 'মণিরামপুর';
            elseif (str_contains($foundThana, 'চোগাছ') || str_contains($foundThana, 'চৌগাছ')) $foundThana = 'চৌগাছা';
            elseif (str_contains($foundThana, 'সারসা') || str_contains($foundThana, 'শারসা')) $foundThana = 'শার্শা';
            elseif (str_contains($foundThana, 'অভয়নগর')) $foundThana = 'অভয়নগর';
            if ($foundThana === '' || $foundThana === $explicitDist) $foundThana = 'সদর';
            return [
                'district'      => $explicitDist,
                'thana'         => $foundThana,
                'delivery_zone' => ($explicitDist === 'ঢাকা') ? 'inside' : 'outside',
            ];
        }

        // Tier 2: Token-Scoring Geo Matcher
        $bestDist = '';
        $bestThana = '';
        $bestScore = -1;

        foreach ($map as $dist => $kws) {
            $score = 0;
            $matchedThana = '';
            $dNorm = $norm($dist);
            $enNorm = $norm((string)$kws[0]);

            $distAliases = [$dNorm => true, str_replace(' ', '', $dNorm) => true, $enNorm => true, str_replace(' ', '', $enNorm) => true];
            $aliasOverrides = ['গাজীপুর'=>['gazepur','gajipur','গাজিপুর'],'চট্টগ্রাম'=>['চিটাগাং','চিটাগং','ctg'],'কুমিল্লা'=>['comilla','কুমিল্রা'],'বগুড়া'=>['bogra','বগুড়া'],'যশোর'=>['jessore','যসোর'],'ব্রাহ্মণবাড়িয়া'=>['বি-বাড়িয়া','বিবাড়িয়া','ব্রাহ্মনবাড়িয়া','b baria','b-baria'],'কক্সবাজার'=>['কক্স বাজার','coxs bazar','cox bazar'],'মৌলভীবাজার'=>['মৌলভী বাজার']];
            if (!empty($aliasOverrides[$dist])) { foreach ($aliasOverrides[$dist] as $a) $distAliases[$norm($a)] = true; }

            foreach ($distAliases as $a => $_) {
                if (mb_strpos($clean, $a) !== false) { $score += 50; break; }
            }

            for ($i = 1; $i < count($kws); $i++) {
                $kw = (string)$kws[$i];
                $kwNorm = $norm($kw);
                if (mb_strlen($kwNorm, 'UTF-8') < 3 || isset($distAliases[$kwNorm])) continue;
                if (mb_strpos($clean, $kwNorm) !== false) {
                    $score += 25 + mb_strlen($kwNorm, 'UTF-8');
                    if ($matchedThana === '' || mb_strlen($kwNorm, 'UTF-8') > mb_strlen($norm($matchedThana), 'UTF-8')) {
                        $matchedThana = $kw;
                    }
                }
            }

            if ($score > $bestScore && $score >= 20) {
                $bestScore = $score;
                $bestDist = $dist;
                $bestThana = $matchedThana;
            }
        }

        if ($bestDist === 'যশোর' && (str_contains($bestThana, 'ভিকার') || str_contains($bestThana, 'বগার') || str_contains($bestThana, 'বাগার') || str_contains($bestThana, 'বাঘার'))) {
            $bestThana = 'বাঘারপাড়া';
        } elseif (in_array(strtolower($bestThana), ['serepur', 'sreepur', 'sripur'], true)) {
            $bestThana = 'শ্রীপুর';
        } elseif (in_array(strtolower($bestThana), ['mohammadpur', 'mahammadpur'], true)) {
            $bestThana = 'মোহাম্মদপুর';
        } elseif ($bestThana === '' || $bestThana === $bestDist || in_array(strtolower($bestThana), ['gazipur', 'gazepur'], true)) {
            $bestThana = 'সদর';
        }

        return [
            'district'      => $bestDist,
            'thana'         => $bestThana,
            'delivery_zone' => ($bestDist === 'ঢাকা') ? 'inside' : 'outside',
        ];
    }
}

if (!function_exists('bd_get_district_thanas')) {
    function bd_get_district_thanas(): array
    {
        $map = bd_districts_map();
        $res = [];
        $norm = static function(string $s): string {
            return trim(str_replace(['ঁ', 'য়', 'ড়', 'ঢ়', 'ী', 'ূ', 'ণ', 'ষ', 'শ'], ['', 'য', 'র', 'র', 'ি', 'ু', 'ন', 'স', 'স'], mb_strtolower($s, 'UTF-8')));
        };
        foreach ($map as $district => $words) {
            $thanas = ['সদর'];
            $dNorm = $norm($district);
            $enNorm = $norm((string)$words[0]);
            $aliases = [$dNorm => true, str_replace(' ', '', $dNorm) => true, $enNorm => true, 'সদর' => true];
            if ($district === 'চট্টগ্রাম') { foreach (['চিটাগাং', 'চিটাগং', 'ctg'] as $a) $aliases[$norm($a)] = true; }
            if ($district === 'কুমিল্লা') { foreach (['comilla', 'কুমিল্রা'] as $a) $aliases[$norm($a)] = true; }
            if ($district === 'বগুড়া') { foreach (['bogra', 'বগুড়া'] as $a) $aliases[$norm($a)] = true; }
            if ($district === 'যশোর') { foreach (['jessore', 'যসোর'] as $a) $aliases[$norm($a)] = true; }
            if ($district === 'ব্রাহ্মণবাড়িয়া') { foreach (['বি-বাড়িয়া', 'বিবাড়িয়া', 'ব্রাহ্মনবাড়িয়া', 'b baria', 'b-baria'] as $a) $aliases[$norm($a)] = true; }
            if ($district === 'কক্সবাজার') { foreach (['কক্স বাজার', 'coxs bazar', 'cox bazar'] as $a) $aliases[$norm($a)] = true; }
            if ($district === 'মৌলভীবাজার') { foreach (['মৌলভী বাজার'] as $a) $aliases[$norm($a)] = true; }

            foreach ($words as $idx => $w) {
                $str = (string)$w;
                $wNorm = $norm($str);
                if (preg_match('/[\x{0980}-\x{09FF}]/u', $str) && !isset($aliases[$wNorm])) {
                    $thanas[] = $str;
                    $aliases[$wNorm] = true;
                }
            }
            $res[$district] = $thanas;
        }
        return $res;
    }
}

if (!function_exists('get_bd_districts_thanas')) {
    function get_bd_districts_thanas(): array
    {
        return bd_get_district_thanas();
    }
}

if (!function_exists('bd_district_to_pathao_city_map')) {
    function bd_district_to_pathao_city_map(): array
    {
        return [
            'ঢাকা' => 1, 'dhaka' => 1, 'চট্টগ্রাম' => 2, 'chattogram' => 2, 'chittagong' => 2, 'সিলেট' => 3, 'sylhet' => 3, 'রাজশাহী' => 4, 'rajshahi' => 4,
            'কুমিল্লা' => 5, 'cumilla' => 5, 'comilla' => 5, 'ফেনী' => 6, 'feni' => 6, 'নোয়াখালী' => 7, 'noakhali' => 7, 'চাঁদপুর' => 8, 'chandpur' => 8,
            'বগুড়া' => 9, 'bogura' => 9, 'bogra' => 9, 'সিরাজগঞ্জ' => 10, 'sirajganj' => 10, 'কক্সবাজার' => 11, 'coxsbazar' => 11, 'মৌলভীবাজার' => 12, 'moulvibazar' => 12,
            'টাঙ্গাইল' => 13, 'tangail' => 13, 'নাটোর' => 14, 'natore' => 14, 'চাঁপাইনবাবগঞ্জ' => 15, 'chapainawabganj' => 15, 'মানিকগঞ্জ' => 16, 'manikganj' => 16,
            'বরিশাল' => 17, 'barishal' => 17, 'barisal' => 17, 'ফরিদপুর' => 18, 'faridpur' => 18, 'যশোর' => 19, 'jashore' => 19, 'jessore' => 19,
            'খুলনা' => 20, 'khulna' => 20, 'নারায়ণগঞ্জ' => 21, 'narayanganj' => 21, 'গাজীপুর' => 22, 'gazipur' => 22, 'মুন্সীগঞ্জ' => 23, 'munshiganj' => 23,
            'পাবনা' => 24, 'pabna' => 24, 'রংপুর' => 25, 'rangpur' => 25, 'ময়মনসিংহ' => 26, 'mymensingh' => 26, 'ঝালকাঠি' => 27, 'jhalokati' => 27,
            'কুষ্টিয়া' => 28, 'kushtia' => 28, 'পটুয়াখালী' => 29, 'patuakhali' => 29, 'হবিগঞ্জ' => 30, 'habiganj' => 30, 'পিরোজপুর' => 31, 'pirojpur' => 31,
            'ব্রাহ্মণবাড়িয়া' => 32, 'brahmanbaria' => 32, 'শেরপুর' => 33, 'sherpur' => 33, 'বরগুনা' => 34, 'barguna' => 34, 'দিনাজপুর' => 35, 'dinajpur' => 35,
            'ঠাকুরগাঁও' => 36, 'thakurgaon' => 36, 'পঞ্চগড়' => 37, 'panchagarh' => 37, 'গাইবান্ধা' => 38, 'gaibandha' => 38, 'নীলফামারী' => 39, 'nilphamari' => 39,
            'লক্ষ্মীপুর' => 40, 'lakshmipur' => 40, 'জামালপুর' => 41, 'jamalpur' => 41, 'কিশোরগঞ্জ' => 42, 'kishoreganj' => 42, 'মাদারীপুর' => 43, 'madaripur' => 43,
            'নেত্রকোনা' => 44, 'netrokona' => 44, 'সুনামগঞ্জ' => 45, 'sunamganj' => 45, 'নওগাঁ' => 46, 'naogaon' => 46, 'নরসিংদী' => 47, 'narsingdi' => 47,
            'জয়পুরহাট' => 48, 'joypurhat' => 48, 'ঝিনাইদহ' => 49, 'jhenaidah' => 49, 'মেহেরপুর' => 50, 'meherpur' => 50, 'সাতক্ষীরা' => 51, 'satkhira' => 51,
            'বাগেরহাট' => 52, 'bagerhat' => 52, 'ভোলা' => 53, 'bhola' => 53, 'নড়াইল' => 54, 'narail' => 54, 'কুড়িগ্রাম' => 55, 'kurigram' => 55,
            'গোপালগঞ্জ' => 56, 'gopalganj' => 56, 'লালমনিরহাট' => 57, 'lalmonirhat' => 57, 'রাজবাড়ী' => 58, 'rajbari' => 58, 'রাঙ্গামাটি' => 59, 'rangamati' => 59,
            'মাগুরা' => 60, 'magura' => 60, 'চুয়াডাঙ্গা' => 61, 'chuadanga' => 61, 'বান্দরবান' => 62, 'bandarban' => 62, 'খাগড়াছড়ি' => 63, 'khagrachhari' => 63,
            'শরীয়তপুর' => 64, 'shariatpur' => 64
        ];
    }
}

if (!function_exists('bd_to_pathao_city_id')) {
    function bd_to_pathao_city_id(?string $districtName): int
    {
        if (!$districtName) return 1;
        $map = bd_district_to_pathao_city_map();
        $name = trim($districtName);
        if (isset($map[$name])) return (int)$map[$name];
        $low = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
        if (isset($map[$low])) return (int)$map[$low];
        foreach ($map as $k => $id) {
            if (mb_stripos($name, (string)$k) !== false || mb_stripos((string)$k, $name) !== false) {
                return (int)$id;
            }
        }
        return 1;
    }
}
