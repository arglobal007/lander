/**
 * BD Geo Intelligence Engine
 * Universal 64-District & 495-Upazila/Thana Resolver for Single & Bulk E-Commerce Dispatch.
 * Provides client-side instant phonetic resolution, Thana cascading, and zone mapping.
 * Strictly 200-300 lines limit (FAANG Modular Rule 3).
 * @version 3.896.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], () => factory(root));
    else if (typeof module === 'object' && module.exports) module.exports = factory(typeof global !== 'undefined' ? global : root);
    else root.BDGeoIntelligence = factory(root);
}(typeof self !== 'undefined' ? self : this, function (root) {
    'use strict';

    // 64 Districts with Upazilas/Thanas, key metro areas & phonetic aliases
    const GEO_MAP = {
        'ঢাকা': ['dhaka', 'ঢাকা', 'সাভার', 'আশুলিয়া', 'ashulia', 'কেরানীগঞ্জ', 'দোহার', 'নবাবগঞ্জ', 'ধামরাই', 'মিরপুর', 'উত্তরা', 'ধানমন্ডি', 'গুলশান', 'বনানী', 'মোহাম্মদপুর', 'যাত্রাবাড়ী', 'বাড্ডা', 'খিলগাঁও', 'রামপুরা', 'তেজগাঁও', 'পল্টন', 'মতিঝিল', 'লালবাগ', 'কামরাঙ্গীরচর', 'শ্যামপুর', 'ডেমরা', 'তুরাগ', 'খিলক্ষেত', 'ক্যান্টনমেন্ট', 'শাহবাগ', 'নিউমার্কেট', 'হাজারীবাগ', 'কলাবাগান', 'সবুজবাগ', 'গেন্ডারিয়া', 'ওয়ারী', 'চকবাজার', 'বংশাল', 'কদমতলী', 'ভাষানটেক', 'দারুসসালাম', 'রূপনগর', 'পল্লবী', 'কাফরুল', 'আদাবর', 'শেরবাংলা নগর', 'ভাটারা', 'হাতিরঝিল', 'savar', 'keraniganj', 'dohar', 'dhamrai', 'mirpur', 'uttara', 'utthara', 'gulshan', 'banani', 'dhanmondi', 'kamrangirchar', 'badda'],
        'গাজীপুর': ['gazipur', 'গাজীপুর', 'গাজিপুর', 'জয়দেবপুর', 'টঙ্গী', 'কালিয়াকৈর', 'শ্রীপুর', 'কাপাসিয়া', 'কালীগঞ্জ', 'বাসন', 'কোনাবাড়ী', 'konabari', 'গাছা', 'gacha', 'পুবাইল', 'বোর্ড বাজার', 'চৌরাস্তা', 'tongi', 'kaliakair', 'sreepur', 'kapasia', 'joydebpur'],
        'নারায়ণগঞ্জ': ['narayanganj', 'naraongonj', 'নারায়ণগঞ্জ', 'নারায়নগঞ্জ', 'সিদ্ধিরগঞ্জ', 'ফতুল্লা', 'রূপগঞ্জ', 'সোনারগাঁও', 'আড়াইহাজার', 'বন্দর', 'কাঁচপুর', 'চাষাড়া', 'মদনপুর', 'সাইনবোর্ড', 'siddhirganj', 'fatullah', 'rupganj', 'sonargaon', 'araihazar', 'bandar'],
        'টাঙ্গাইল': ['tangail', 'টাঙ্গাইল', 'মির্জাপুর', 'কালিহাতী', 'ঘাটাইল', 'মধুপুর', 'ধনবাড়ী', 'সখিপুর', 'বাসাইল', 'দেলদুয়ার', 'নাগরপুর', 'ভুঞাপুর', 'ভূঞাপুর', 'গোপালপুর', 'mirzapur', 'madhupur', 'ghatail', 'sakhipur', 'delduar'],
        'কিশোরগঞ্জ': ['kishoreganj', 'কিশোরগঞ্জ', 'ভৈরব', 'বাজিতপুর', 'কুলিয়ারচর', 'পাকুন্দিয়া', 'কটিয়াদী', 'হোসেনপুর', 'করিমগঞ্জ', 'তাড়াইল', 'ইটনা', 'মিঠামইন', 'অষ্টগ্রাম', 'নিকলী', 'bhairab', 'bajitpur', 'kuliarchar', 'nikli', 'nikri', 'pakundia'],
        'নরসিংদী': ['narsingdi', 'নরসিংদী', 'নরসিংদি', 'মাধবদী', 'পলাশ', 'ঘোড়াশাল', 'শিবপুর', 'মনোহরদী', 'বেলাবো', 'রায়পুরা', 'madhabdi', 'palash', 'raipura', 'shibpur'],
        'মানিকগঞ্জ': ['manikganj', 'মানিকগঞ্জ', 'সিংগাইর', 'সাটুরিয়া', 'ঘিওর', 'শিবালয়', 'হরিরামপুর', 'দৌলতপুর', 'singair', 'saturia', 'shibalaya'],
        'মুন্সীগঞ্জ': ['munshiganj', 'মুন্সীগঞ্জ', 'মুন্সিগঞ্জ', 'শ্রীনগর', 'সিরাজদিখান', 'লৌহজং', 'টঙ্গীবাড়ী', 'গজারিয়া', 'sreenagar', 'sirajdikhan', 'louhajang', 'gajaria', 'tongibari'],
        'ফরিদপুর': ['faridpur', 'ফরিদপুর', 'ভাঙ্গা', 'বোয়ালমারী', 'মধুখালী', 'নগরকান্দা', 'সালথা', 'আলফাডাঙ্গা', 'চরভদ্রাসন', 'সদরপুর', 'bhanga', 'boalmari', 'madhukhali', 'salta', 'saltha'],
        'মাদারীপুর': ['madaripur', 'মাদারীপুর', 'শিবচর', 'কালকিনি', 'রাজৈর', 'ডাসার', 'shibchar', 'kalkini', 'rajoir'],
        'শরীয়তপুর': ['shariatpur', 'শরীয়তপুর', 'শরিয়তপুর', 'জাজিরা', 'নড়িয়া', 'ভেদরগঞ্জ', 'ডামুড্যা', 'গোসাইরহাট', 'jajira', 'naria', 'bhedarganj', 'damudya'],
        'গোপালগঞ্জ': ['gopalganj', 'গোপালগঞ্জ', 'টুঙ্গিপাড়া', 'কোটালীপাড়া', 'মুকসুদপুর', 'কাশিয়ানী', 'tungipara', 'kotalipara', 'muksudpur', 'kashiani'],
        'রাজবাড়ী': ['rajbari', 'রাজবাড়ী', 'রাজবাড়ি', 'গোয়ালন্দ', 'পাংশা', 'বালিয়াকান্দি', 'কালুখালী', 'goalanda', 'pangsha', 'baliakandi'],
        'চট্টগ্রাম': ['chattogram', 'chottagram', 'chittagong', 'চট্টগ্রাম', 'চিটাগাং', 'চিটাগং', 'ctg', 'কোতোয়ালী', 'পাঁচলাইশ', 'হালিশহর', 'ডবলমুরিং', 'চান্দগাঁও', 'বাকলিয়া', 'বায়েজিদ', 'পাহাড়তলী', 'খুলশী', 'পতেঙ্গা', 'কর্ণফুলী', 'আকবর শাহ', 'চকবাজার', 'সীতাকুণ্ড', 'মীরসরাই', 'মিরসরাই', 'হাটহাজারী', 'রাউজান', 'রাঙ্গুনিয়া', 'পটিয়া', 'বোয়ালখালী', 'আনোয়ারা', 'চন্দনাইশ', 'সাতকানিয়া', 'লোহাগাড়া', 'বাঁশখালী', 'ফটিকছড়ি', 'সন্দ্বীপ', 'আগ্রাবাদ', 'sitakunda', 'mirsharai', 'hathazari', 'raozan', 'rangunia', 'patiya', 'anwara', 'satkania', 'lohagara', 'fatikchhari'],
        'কুমিল্লা': ['cumilla', 'comilla', 'কুমিল্লা', 'কুমিল্রা', 'চৌদ্দগ্রাম', 'লাকসাম', 'দাউদকান্দি', 'দেবিদ্বার', 'মুরাদনগর', 'বুড়িচং', 'চান্দিনা', 'বরুড়া', 'বরুড়া', 'ব্রাহ্মণপাড়া', 'হোমনা', 'মেঘনা', 'তিতাস', 'মনোহরগঞ্জ', 'নাঙ্গলকোট', 'লালমাই', 'সদর দক্ষিণ', 'chauddagram', 'laksam', 'daudkandi', 'debidwar', 'muradnagar', 'barura', 'chandina', 'burichang'],
        'নোয়াখালী': ['noakhali', 'নোয়াখালী', 'নোয়াখালী', 'মাইজদী', 'মাইজদি', 'বেগমগঞ্জ', 'চৌমুহনী', 'সেনবাগ', 'সোনাইমুড়ী', 'সোনাইমুড়ী', 'চাটখিল', 'কোম্পানীগঞ্জ', 'বসুরহাট', 'কবিরহাট', 'সুবর্ণচর', 'হাতিয়া', 'hatia', 'hatiya', 'subarnachar', 'kabirhat', 'chatkhil', 'begumganj', 'choumuhani', 'chowmuhani', 'senbagh'],
        'ফেনী': ['feni', 'ফেনী', 'ফেনি', 'দাগনভূঞা', 'সোনাগাজী', 'ছাগলনাইয়া', 'ছাগলনাইয়া', 'পরশুরাম', 'ফুলগাজী', 'মহিপাল', 'daganbhuiyan', 'dagon bhuiyan', 'sonagazi', 'chhagalnaiya', 'parshuram', 'fulgazi', 'mahipal', 'dagonbhuiyan'],
        'ব্রাহ্মণবাড়িয়া': ['brahmanbaria', 'ব্রাহ্মণবাড়িয়া', 'ব্রাহ্মনবাড়িয়া', 'বি-বাড়িয়া', 'বিবাড়িয়া', 'b-baria', 'আশুগঞ্জ', 'সরাইল', 'নবীনগর', 'কসবা', 'আখাউড়া', 'বাঞ্ছারামপুর', 'নাসিরনগর', 'বিজয়নগর', 'ashuganj', 'sarail', 'nabinagar', 'kasba', 'akhaura', 'bancharampur'],
        'চাঁদপুর': ['chandpur', 'cadpur', 'চাঁদপুর', 'চাদপুর', 'হাজীগঞ্জ', 'শাহরাস্তি', 'কচুয়া', 'মতলব', 'মতলব উত্তর', 'মতলব দক্ষিণ', 'ফরিদগঞ্জ', 'হাইমচর', 'hajiganj', 'hajigonj', 'shahrasti', 'kachua', 'matlab', 'faridganj'],
        'লক্ষ্মীপুর': ['lakshmipur', 'laxmipur', 'lakhipur', 'লক্ষ্মীপুর', 'লক্ষীপুর', 'রায়পুর', 'রামগঞ্জ', 'রামগতি', 'কমলনগর', 'raipur', 'ramganj', 'ramgati', 'kamalnagar'],
        'কক্সবাজার': ['coxsbazar', 'coxs bazar', "cox's bazar", 'কক্সবাজার', 'কক্স বাজার', 'চকরিয়া', 'টেকনাফ', 'উখিয়া', 'উখিয়া', 'রামু', 'মহেশখালী', 'পেকুয়া', 'পেকুয়া', 'কুতুবদিয়া', 'ঈদগাঁও', 'chakaria', 'teknaf', 'ukhiya', 'ramu', 'maheshkhali', 'pekua', 'kutubdia', 'eidgah', 'eidgaon'],
        'রাঙ্গামাটি': ['rangamati', 'রাঙ্গামাটি', 'রাঙামাটি', 'কাপ্তাই', 'বাঘাইছড়ি', 'লংগদু', 'কাউখালী', 'রাজস্থলী', 'জুরাইছড়ি', 'বরকল', 'বিলাইছড়ি', 'নানিয়ারচর', 'kaptai', 'baghaichhari', 'langadu'],
        'বান্দরবান': ['bandarban', 'বান্দরবান', 'বান্দর বান', 'লামা', 'আলীকদম', 'নাইক্ষ্যংছড়ি', 'রুমা', 'থানচি', 'রোয়াংছড়ি', 'lama', 'alikadam', 'naikhongchhari', 'ruma', 'thanchi'],
        'খাগড়াছড়ি': ['khagrachhari', 'khagrachari', 'khagrachhori', 'খাগড়াছড়ি', 'খাগড়াছড়ি', 'মাটিরাঙ্গা', 'রামগড়', 'রামগড়', 'দীঘিনালা', 'পানছড়ি', 'মানিকছড়ি', 'লক্ষ্মীছড়ি', 'মহালছড়ি', 'গুইমারা', 'matiranga', 'ramgarh', 'dighinala'],
        'সিলেট': ['sylhet', 'সিলেট', 'সিলেত', 'দক্ষিণ সুরমা', 'বিয়ানীবাজার', 'বিয়ানীবাজার', 'গোলাপগঞ্জ', 'বিশ্বনাথ', 'ফেঞ্চুগঞ্জ', 'বালাগঞ্জ', 'ওসমানীনগর', 'জকিগঞ্জ', 'কানাইঘাট', 'জৈন্তাপুর', 'গোয়াইনঘাট', 'কোম্পানীগঞ্জ', 'শাহপরান', 'আম্বরখানা', 'জিন্দাবাজার', 'beanibazar', 'golapganj', 'bishwanath', 'fenchuganj', 'osmaninagar', 'jakiganj'],
        'মৌলভীবাজার': ['moulvibazar', 'মৌলভীবাজার', 'মৌলভী বাজার', 'শ্রীমঙ্গল', 'কুলাউড়া', 'কুলাউড়া', 'কমলগঞ্জ', 'বড়লেখা', 'জুড়ী', 'রাজনগর', 'sreemangal', 'kulaura', 'kamalganj', 'barlekha', 'juri', 'rajnagar'],
        'হবিগঞ্জ': ['habiganj', 'হবিগঞ্জ', 'হবি গঞ্জ', 'মাধবপুর', 'চুনারুঘাট', 'বাহুবল', 'নবীগঞ্জ', 'বানিয়াচং', 'আজমিরীগঞ্জ', 'লাখাই', 'শায়েস্তাগঞ্জ', 'madhabpur', 'chunarughat', 'bahubal', 'nabiganj', 'baniachong'],
        'সুনামগঞ্জ': ['sunamganj', 'সুনামগঞ্জ', 'সুনাম গঞ্জ', 'ছাতক', 'জগন্নাথপুর', 'দিরাই', 'শাল্লা', 'জামালগঞ্জ', 'ধর্মপাশা', 'তাহিরপুর', 'বিশ্বম্ভরপুর', 'দোয়ারাবাজার', 'শান্তিগঞ্জ', 'মধ্যনগর', 'chhatak', 'chattok', 'jagannathpur', 'dirai', 'tahirpur'],
        'রাজশাহী': ['rajshahi', 'রাজশাহী', 'বোয়ালিয়া', 'মতিহার', 'রাজপাড়া', 'শাহ মখদুম', 'পবা', 'গোদাগাড়ী', 'তানোর', 'মোহনপুর', 'বাগমারা', 'দুর্গাপুর', 'পুঠিয়া', 'চারঘাট', 'বাঘা', 'সাহেব বাজার', 'boalia', 'motihar', 'paba', 'godagari', 'tanore', 'bagmara', 'puthia', 'charghat'],
        'বগুড়া': ['bogura', 'bogra', 'বগুড়া', 'বগুড়া', 'শেরপুর', 'শাজাহানপুর', 'শিবগঞ্জ', 'সোনাতলা', 'গাবতলী', 'সারিয়াকান্দি', 'আদমদীঘি', 'দুপচাঁচিয়া', 'কাহালু', 'নন্দীগ্রাম', 'ধুনট', 'sherpur', 'shajahanpur', 'shibganj', 'sonatala', 'gabtali', 'adamdighi', 'dupchanchia', 'dhunat'],
        'পাবনা': ['pabna', 'পাবনা', 'ঈশ্বরদী', 'ঈশ্বরদি', 'সাঁথিয়া', 'বেড়া', 'সুজানগর', 'আটঘরিয়া', 'চাটমোহর', 'ভাঙ্গুড়া', 'ফরিদপুর', 'ishwardi', 'santhia', 'bera', 'sujanagar', 'chatmohar', 'bhangura'],
        'সিরাজগঞ্জ': ['sirajganj', 'সিরাজগঞ্জ', 'শাহজাদপুর', 'উল্লাপাড়া', 'বেলকুচি', 'রায়গঞ্জ', 'কামারখন্দ', 'কাজীপুর', 'তাড়াশ', 'চৌহালী', 'shahjadpur', 'ullapara', 'belkuchi', 'raiganj', 'tarash'],
        'নাটোর': ['natore', 'নাটোর', 'সিংড়া', 'বড়াইগ্রাম', 'গুরুদাসপুর', 'লালপুর', 'বাগাতিপাড়া', 'নলডাঙ্গা', 'singra', 'baraigram', 'gurudaspur', 'lalpur', 'bagatipara', 'naldanga'],
        'নওগাঁ': ['naogaon', 'নওগাঁ', 'নওগা', 'বদলগাছী', 'মহাদেবপুর', 'পত্নীতলা', 'ধামইরহাট', 'সাপাহার', 'পোরশা', 'মান্দা', 'নিয়ামতপুর', 'রাণীনগর', 'আত্রাই', 'badalgachhi', 'mahadevpura', 'patnitala', 'manda', 'raninagar', 'atrai'],
        'চাঁপাইনবাবগঞ্জ': ['chapainawabganj', 'chapainababganj', 'চাঁপাইনবাবগঞ্জ', 'চাপাইনবাবগঞ্জ', 'নবাবগঞ্জ', 'শিবগঞ্জ', 'গোমস্তাপুর', 'নাচোল', 'ভোলাহাট', 'shibganj', 'gomastapur', 'nachole', 'bholahat'],
        'জয়পুরহাট': ['joypurhat', 'জয়পুরহাট', 'জয়পুরহাট', 'পাঁচবিবি', 'কালাই', 'ক্ষেতলাল', 'আক্কেলপুর', 'panchbibi', 'kalai', 'khetlal', 'akkelpur'],
        'খুলনা': ['khulna', 'খুলনা', 'সোনাডাঙ্গা', 'খালিশপুর', 'দৌলতপুর', 'খান জাহান আলী', 'লবণচরা', 'হরিণটানা', 'রূপসা', 'দিঘলিয়া', 'তেরখাদা', 'বটিয়াঘাটা', 'ডুমুরিয়া', 'ফুলতলা', 'পাইকগাছা', 'কয়রা', 'দাকোপ', 'sonadanga', 'khalishpur', 'daulatpur', 'rupsha', 'dumuria', 'paikgachha', 'koyra'],
        'যশোর': ['jashore', 'jessore', 'যশোর', 'যসোর', 'ঝিকরগাছা', 'শার্শা', 'বেনাপোল', 'চৌগাছা', 'অভয়নগর', 'নওয়াপাড়া', 'মণিরামপুর', 'কেশবপুর', 'বাঘারপাড়া', 'বাগারপাড়া', 'বাগারপাড়া', 'বগারপাড়া', 'বগারপাড়া', 'বাঘারপাড়া', 'benapole', 'jhikargachha', 'sharsha', 'chaugachha', 'abhaynagar', 'manirampur', 'keshabpur', 'bagharpara', 'bagarpara'],
        'কুষ্টিয়া': ['kushtia', 'কুষ্টিয়া', 'কুষ্টিয়া', 'কুমারখালী', 'খোকসা', 'মিরপুর', 'ভেড়ামারা', 'দৌলতপুর', 'kumarkhali', 'khoksa', 'mirpur', 'bheramara', 'daulatpur'],
        'ঝিনাইদহ': ['jhenaidah', 'ঝিনাইদহ', 'ঝিনাইদা', 'কালীগঞ্জ', 'কোটচাঁদপুর', 'মহেশপুর', 'শৈলকুপা', 'হরিণাকুণ্ডু', 'kaliganj', 'kotchandpur', 'maheshpur', 'shailkupa', 'harinakundu'],
        'চুয়াডাঙ্গা': ['chuadanga', 'chuadaga', 'cuadanga', 'cuadaga', 'chuyadanga', 'choyadanga', 'চুয়াডাঙ্গা', 'চুয়াডাঙ্গা', 'আলমডাঙ্গা', 'দামুড়হুদা', 'জীবননগর', 'alamdanga', 'alomdanga', 'damurhuda', 'jibannagar'],
        'মেহেরপুর': ['meherpur', 'মেহেরপুর', 'গাংনী', 'মুজিবনগর', 'gangni', 'mujibnagar'],
        'মাগুরা': ['magura', 'মাগুরা', 'শ্রীপুর', 'মহম্মদপুর', 'শালিখা', 'sreepur', 'mohammadpur', 'shalikha'],
        'নড়াইল': ['narail', 'নড়াইল', 'নড়াইল', 'লোহাগড়া', 'লোহাগড়া', 'কালিয়া', 'lohagara', 'kalia'],
        'সাতক্ষীরা': ['satkhira', 'সাতক্ষীরা', 'কলারোয়া', 'তালা', 'আশাশুনি', 'দেবহাটা', 'কালীগঞ্জ', 'শ্যামনগর', 'kalaroa', 'tala', 'assasuni', 'debhatta', 'kaliganj', 'shyamnagar'],
        'বাগেরহাট': ['bagerhat', 'বাগেরহাট', 'ফকিরহাট', 'মোল্লাহাট', 'চিতলমারী', 'কচুয়া', 'মোড়েলগঞ্জ', 'শরণখোলা', 'মোংলা', 'মংলা', 'রামপাল', 'fakirhat', 'mollahat', 'chitalmari', 'kachua', 'mongla', 'rampal', 'morelganj', 'morrelganj'],
        'বরিশাল': ['barishal', 'barisal', 'বরিশাল', 'বরিসাল', 'বাকেরগঞ্জ', 'বাবুগঞ্জ', 'উজিরপুর', 'বানারীপাড়া', 'গৌরনদী', 'আগৈলঝাড়া', 'মেহেন্দিগঞ্জ', 'মুলাদী', 'হিজলা', 'bakerganj', 'babuganj', 'wazirpur', 'gournadi', 'agailjhara', 'mehendiganj', 'muladi'],
        'পটুয়াখালী': ['patuakhali', 'পটুয়াখালী', 'পটুয়াখালী', 'কলাপাড়া', 'কুয়াকাটা', 'গলাচিপা', 'বাউফল', 'দশমিনা', 'মির্জাগঞ্জ', 'দুমকি', 'রাঙ্গাবালী', 'kalapara', 'kuakata', 'galachipa', 'bauphal', 'dumki'],
        'ভোলা': ['bhola', 'ভোলা', 'চরফ্যাশন', 'লালমোহন', 'বোরহানউদ্দিন', 'তজুমদ্দিন', 'দৌলতখান', 'মনপুরা', 'charfasson', 'lalmohan', 'borhanuddin', 'tazumuddin', 'daulatkhan', 'manpura', 'monpura'],
        'পিরোজপুর': ['pirojpur', 'পিরোজপুর', 'ভান্ডারিয়া', 'মঠবাড়িয়া', 'নেছারাবাদ', 'স্বরূপকাঠি', 'কাউখালী', 'নাজিরপুর', 'ইন্দুরকানী', 'bhandaria', 'mathbaria', 'nesarabad', 'kawkhali', 'nazirpur'],
        'ঝালকাঠি': ['jhalokati', 'jhalakathi', 'jhalkathi', 'ঝালকাঠি', 'নলছিটি', 'রাজাপুর', 'কাঁঠালিয়া', 'nalchity', 'rajapur', 'kathalia'],
        'বরগুনা': ['barguna', 'বরগুনা', 'আমতলী', 'পাথরঘাটা', 'বেতাগী', 'বামনা', 'তালতলী', 'amtali', 'patharghata', 'betagi', 'bamna', 'taltoli'],
        'রংপুর': ['rangpur', 'রংপুর', 'মিঠাপুকুর', 'পীরগঞ্জ', 'পীরগাছা', 'কাউনিয়া', 'গঙ্গাচড়া', 'তারাগঞ্জ', 'বদরগঞ্জ', 'mithapukur', 'pirganj', 'pirgonj', 'pirgachha', 'kaunia', 'gangachhara', 'gangachara', 'badarganj'],
        'দিনাজপুর': ['dinajpur', 'দিনাজপুর', 'বীরগঞ্জ', 'পার্বতীপুর', 'ফুলবাড়ী', 'বিরামপুর', 'হাকিমপুর', 'হিলি', 'নবাবগঞ্জ', 'ঘোড়াঘাট', 'চিরিরবন্দর', 'বিরল', 'বোচাগঞ্জ', 'কাহারোল', 'খানসামা', 'birganj', 'parbatipur', 'phulbari', 'birampur', 'hakimpur', 'hili', 'ghoraghat', 'chirirbandar', 'birol'],
        'কুড়িগ্রাম': ['kurigram', 'কুড়িগ্রাম', 'কুড়িগ্রাম', 'উলিপুর', 'নাগেশ্বরী', 'ভূরুঙ্গামারী', 'ফুলবাড়ী', 'রাজারহাট', 'চিলমারী', 'রৌমারী', 'রাজিবপুর', 'ulipur', 'nageshwari', 'bhurungamari', 'rajarhat', 'chilmari', 'roumari'],
        'গাইবান্ধা': ['gaibandha', 'গাইবান্ধা', 'গোবিন্দগঞ্জ', 'পলাশবাড়ী', 'সুন্দরগঞ্জ', 'সাদুল্লাপুর', 'সাঘাটা', 'ফুলছড়ি', 'gobindaganj', 'palashbari', 'sundarganj', 'sadullapur', 'saghata'],
        'নীলফামারী': ['nilphamari', 'নীলফামারী', 'নীলফামারি', 'সৈয়দপুর', 'ডোমার', 'ডিমলা', 'জলঢাকা', 'কিশোরগঞ্জ', 'saidpur', 'domar', 'dimla', 'jaldhaka'],
        'লালমনিরহাট': ['lalmonirhat', 'লালমনিরহাট', 'হাতীবান্ধা', 'কালীগঞ্জ', 'আদিতমারী', 'পাটগ্রাম', 'hatibandha', 'kaliganj', 'aditmari', 'patgram'],
        'ঠাকুরগাঁও': ['thakurgaon', 'takurgaw', 'takurgaon', 'ঠাকুরগাঁও', 'ঠাকুরগা', 'পীরগঞ্জ', 'রাণীশংকৈল', 'বালিয়াডাঙ্গী', 'হরিপুর', 'pirganj', 'ranisankail', 'baliadangi', 'haripur'],
        'পঞ্চগড়': ['panchagarh', 'পঞ্চগড়', 'পঞ্চগড়', 'তেঁতুলিয়া', 'বোদা', 'দেবীগঞ্জ', 'আটোয়ারী', 'tetulia', 'boda', 'debiganj', 'atwari'],
        'ময়মনসিংহ': ['mymensingh', 'mymensing', 'ময়মনসিংহ', 'ময়মনসিংহ', 'ত্রিশাল', 'ভালুকা', 'গফরগাঁও', 'মুক্তাগাছা', 'ফুলবাড়িয়া', 'ঈশ্বরগঞ্জ', 'গৌরীপুর', 'নান্দাইল', 'হালুয়াঘাট', 'ধোবাউড়া', 'ফুলপুর', 'তারাকান্দা', 'trishal', 'bhaluka', 'gafargaon', 'muktagachha', 'fulbaria', 'ishwarganj', 'gouripur', 'nandail', 'haluaghat', 'tarakanda'],
        'জামালপুর': ['jamalpur', 'জামালপুর', 'সরিষাবাড়ী', 'মেলান্দহ', 'ইসলামপুর', 'দেওয়ানগঞ্জ', 'মাদারগঞ্জ', 'বকশীগঞ্জ', 'sarishabari', 'melandaha', 'melandah', 'islampur', 'dewanganj', 'madarganj', 'bakshiganj'],
        'শেরপুর': ['sherpur', 'শেরপুর', 'নকলা', 'নালিতাবাড়ী', 'শ্রীবরদী', 'ঝিনাইগাতী', 'nakla', 'nalitabari', 'sribardi', 'jhinaigati'],
        'নেত্রকোনা': ['netrokona', 'নেত্রকোনা', 'নেত্রকোণা', 'কেন্দুয়া', 'মদন', 'খালিয়াজুরী', 'মোহনগঞ্জ', 'বারহাট্টা', 'আটপাড়া', 'পূর্বধলা', 'দুর্গাপুর', 'কলমাকান্দা', 'kendua', 'madan', 'khaliajuri', 'mohanganj', 'barhatta', 'durgapur', 'kalmakanda']
    };

    const ALL_DISTRICTS = Object.keys(GEO_MAP);

    const norm = function (s) {
        const t = (s || '').toLowerCase().replace(/gonj\b/g, 'ganj').replace(/bajar\b/g, 'bazar');
        return t.replace(/[ঁ]/g, '').replace(/য়/g, 'য').replace(/য়/g, 'য').replace(/ড়/g, 'র').replace(/ড়/g, 'র').replace(/ঢ়/g, 'র').replace(/ঢ়/g, 'র').replace(/ী/g, 'ি').replace(/ূ/g, 'ু').replace(/ণ/g, 'ন').replace(/ষ/g, 'স').replace(/শ/g, 'স').replace(/['’`´]/g, '').replace(/[-_.,;:|/\\]/g, ' ').replace(/\s+/g, ' ').trim();
    };

    const DISTRICT_ALIASES = {}, THANA_INDEX = {};

    for (const dist of ALL_DISTRICTS) {
        const list = GEO_MAP[dist] || [];
        const aliases = new Set([norm(dist), norm(dist).replace(/\s+/g, ''), norm(list[0]), norm(list[0]).replace(/\s+/g, '')]);
        if (dist === 'চট্টগ্রাম') ['চিটাগাং', 'চিটাগং', 'ctg'].forEach(a => aliases.add(norm(a)));
        if (dist === 'কুমিল্লা') ['comilla', 'কুমিল্রা'].forEach(a => aliases.add(norm(a)));
        if (dist === 'বগুড়া') ['bogra', 'বগুড়া'].forEach(a => aliases.add(norm(a)));
        if (dist === 'যশোর') ['jessore', 'যসোর'].forEach(a => aliases.add(norm(a)));
        if (dist === 'ব্রাহ্মণবাড়িয়া') ['বি-বাড়িয়া', 'বিবাড়িয়া', 'b baria', 'b-baria'].forEach(a => aliases.add(norm(a)));
        if (dist === 'কক্সবাজার') ['কক্স বাজার', 'coxs bazar', 'cox bazar'].forEach(a => aliases.add(norm(a)));
        if (dist === 'চাঁদপুর') ['cadpur', 'chadpur', 'চাদপুর'].forEach(a => aliases.add(norm(a)));
        if (dist === 'পঞ্চগড়') ['পঞ্চগর', 'ponchogor'].forEach(a => aliases.add(norm(a)));
        const _al = root.BDGeoAliases || null;
        if (_al?.getAliasesForDistrict) { (_al.getAliasesForDistrict(dist) || []).forEach(a => aliases.add(norm(a))); }
        DISTRICT_ALIASES[dist] = aliases;

        for (let i = 1; i < list.length; i++) {
            const th = list[i], n = norm(th);
            if (n.length < 3 || aliases.has(n)) continue;
            if (!THANA_INDEX[n]) THANA_INDEX[n] = [];
            THANA_INDEX[n].push({ dist, thana: th });
        }
    }

    const DIST_TO_EN = { 'ঢাকা':'Dhaka','চট্টগ্রাম':'Chattogram','সিলেট':'Sylhet','রাজশাহী':'Rajshahi','কুমিল্লা':'Cumilla','ফেনী':'Feni','নোয়াখালী':'Noakhali','চাঁদপুর':'Chandpur','বগুড়া':'Bogura','সিরাজগঞ্জ':'Sirajganj','কক্সবাজার':'Coxsbazar','মৌলভীবাজার':'Moulvibazar','টাঙ্গাইল':'Tangail','নাটোর':'Natore','চাঁপাইনবাবগঞ্জ':'Chapai Nawabganj','মানিকগঞ্জ':'Manikganj','বরিশাল':'Barishal','ফরিদপুর':'Faridpur','যশোর':'Jashore','খুলনা':'Khulna','নারায়ণগঞ্জ':'Narayanganj','গাজীপুর':'Gazipur','মুন্সীগঞ্জ':'Munshiganj','পাবনা':'Pabna','রংপুর':'Rangpur','ময়মনসিংহ':'Mymensingh','ঝালকাঠি':'Jhalokati','কুষ্টিয়া':'Kushtia','পটুয়াখালী':'Patuakhali','হবিগঞ্জ':'Habiganj','পিরোজপুর':'Pirojpur','ব্রাহ্মণবাড়িয়া':'Brahmanbaria','শেরপুর':'Sherpur','বরগুনা':'Barguna','দিনাজপুর':'Dinajpur','ঠাকুরগাঁও':'Thakurgaon','পঞ্চগড়':'Panchagarh','গাইবান্ধা':'Gaibandha','নীলফামারী':'Nilphamari','লক্ষ্মীপুর':'Lakshmipur','জামালপুর':'Jamalpur','কিশোরগঞ্জ':'Kishoreganj','মাদারীপুর':'Madaripur','নেত্রকোনা':'Netrokona','সুনামগঞ্জ':'Sunamganj','নওগাঁ':'Naogaon','নরসিংদী':'Narsingdi','জয়পুরহাট':'Joypurhat','ঝিনাইদহ':'Jhenaidah','মেহেরপুর':'Meherpur','সাতক্ষীরা':'Satkhira','বাগেরহাট':'Bagerhat','ভোলা':'Bhola','নড়াইল':'Narail','কুড়িগ্রাম':'Kurigram','গোপালগঞ্জ':'Gopalganj','লালমনিরহাট':'Lalmonirhat','রাজবাড়ী':'Rajbari','রাঙ্গামাটি':'Rangamati','মাগুরা':'Magura','চুয়াডাঙ্গা':'Chuadanga','বান্দরবান':'Bandarban','খাগড়াছড়ি':'Khagrachhari','শরীয়তপুর':'Shariatpur' };

    const EN_TO_BN_COMMON_THANA = {
        'dhanmondi':'ধানমন্ডি','mirpur':'মিরপুর','uttara':'উত্তরা','utthara':'উত্তরা','badda':'বাড্ডা','northbadda':'বাড্ডা','southbadda':'বাড্ডা','gulshan':'গুলশান','banani':'বনানী','savar':'সাভার','keraniganj':'কেরানীগঞ্জ','dhamrai':'ধামরাই','dohar':'দোহার','kamrangirchar':'কামরাঙ্গীরচর','lalbagh':'লালবাগ','lalbag':'লালবাগ','barura':'বরুড়া','debidwar':'দেবিদ্বার','daudkandi':'দাউদকান্দি','laksam':'লাকসাম','chauddagram':'চৌদ্দগ্রাম','choddogram':'চৌদ্দগ্রাম','tongibari':'টঙ্গীবাড়ী','tongi':'টঙ্গী','gacha':'গাছা','kaliakair':'কালিয়াকৈর','sreepur':'শ্রীপুর','sripur':'শ্রীপুর','kapasia':'কাপাসিয়া','joydebpur':'জয়দেবপুর','siddhirganj':'সিদ্ধিরগঞ্জ','fatullah':'ফতুল্লা','rupganj':'রূপগঞ্জ','sonargaon':'সোনারগাঁও','araihazar':'আড়াইহাজার','chilmari':'চিলমারী','rajibpur':'রাজিবপুর','rowmari':'রৌমারী','roumari':'রৌমারী','ulipur':'উলিপুর','chatkhil':'চাটখিল','begumganj':'বেগমগঞ্জ','senbagh':'সেনবাগ','senbag':'সেনবাগ','choumuhani':'চৌমুহনী','chowmuhani':'চৌমুহনী','posurhat':'বসুরহাট','basurhat':'বসুরহাট','kaptai':'কাপ্তাই','sadar':'সদর','kotwali':'সদর','kachua':'কচুয়া','naria':'নড়িয়া','hathazari':'হাটহাজারী','sitakunda':'সীতাকুণ্ড','patiya':'পটিয়া','boalkhali':'বোয়ালখালী','chakaria':'চকরিয়া','teknaf':'টেকনাফ','ukhiya':'উখিয়া','ukhia':'উখিয়া','ramu':'রামু','maheshkhali':'মহেশখালী','pekua':'পেকুয়া','kutubdia':'কুতুবদিয়া','eidgah':'ঈদগাঁও','eidgaon':'ঈদগাঁও','sreemangal':'শ্রীমঙ্গল','kulaura':'কুলাউড়া','kamalganj':'কমলগঞ্জ','barlekha':'বড়লেখা','juri':'জুড়ী','rajnagar':'রাজনগর','boalia':'বোয়ালিয়া','motihar':'মতিহার','rajpara':'রাজপাড়া','paba':'পবা','godagari':'গোদাগাড়ী','tanore':'তানোর','bagmara':'বাগমারা','sonadanga':'সোনাডাঙ্গা','khalishpur':'খালিশপুর','daulatpur':'দৌলতপুর','rupsha':'রূপসা','dumuria':'ডুমুরিয়া','paikgachha':'পাইকগাছা','koyra':'কয়রা','benapole':'বেনাপোল','jhikargachha':'ঝিকরগাছা','sharsha':'শার্শা','chaugachha':'চৌগাছা','abhaynagar':'অভয়নগর','manirampur':'মণিরামপুর','keshabpur':'কেশবপুর','bagharpara':'বাঘারপাড়া','bagarpara':'বাঘারপাড়া','bogarpara':'বাঘারপাড়া','sherpur':'শেরপুর','shajahanpur':'শাজাহানপুর','shibganj':'শিবগঞ্জ','sonatala':'সোনাতলা','gabtali':'গাবতলী','dhunat':'ধুনট','adamdighi':'আদমদীঘি','dupchanchia':'দুপচাঁচিয়া','alomdanga':'আলমডাঙ্গা','alomdaga':'আলমডাঙ্গা','alamdaga':'আলমডাঙ্গা','alamdanga':'আলমডাঙ্গা','damurhuda':'দামুড়হুদা','jibannagar':'জীবননগর','ishwardi':'ঈশ্বরদী','santhia':'সাঁথিয়া','bera':'বেড়া','sujanagar':'সুজানগর','chatmohar':'চাটমোহর','bhangura':'ভাঙ্গুড়া','atgharia':'আটঘরিয়া','kumarkhali':'কুমারখালী','khoksa':'খোকসা','bheramara':'ভেড়ামারা','nageshwari':'নাগেশ্বরী','bhurungamari':'ভূরুঙ্গামারী','rajarhat':'রাজারহাট','charfasson':'চরফ্যাশন','lalmohan':'লালমোহন','borhanuddin':'বোরহানউদ্দিন','tazumuddin':'তজুমদ্দিন','daulatkhan':'দৌলতখান','monpura':'মনপুরা','manpura':'মনপুরা','kalapara':'কলাপাড়া','kuakata':'কুয়াকাটা','galachipa':'গলাচিপা','bauphal':'বাউফল','dumki':'দুমকি','bakerganj':'বাকেরগঞ্জ','babuganj':'বাবুগঞ্জ','wazirpur':'উজিরপুর','gournadi':'গৌরনদী','agailjhara':'আগৈলঝাড়া','mehendiganj':'মেহেন্দিগঞ্জ','chhatak':'ছাতক','chattok':'ছাতক','jagannathpur':'জগন্নাথপুর','dirai':'দিরাই','tahirpur':'তাহিরপুর','jamalganj':'জামালগঞ্জ','saidpur':'সৈয়দপুর','domar':'ডোমার','dimla':'ডিমলা','jaldhaka':'জলঢাকা','hili':'হিলি','hakimpur':'হাকিমপুর','birganj':'বীরগঞ্জ','parbatipur':'পার্বতীপুর','phulbari':'ফুলবাড়ী','birampur':'বিরামপুর','birol':'বিরল','biral':'বিরল','sarishabari':'সরিষাবাড়ী','melandaha':'মেলান্দহ','melandah':'মেলান্দহ','islampur':'ইসলামপুর','dewanganj':'দেওয়ানগঞ্জ','madarganj':'মাদারগঞ্জ','bakshiganj':'বকশীগঞ্জ','bhaluka':'ভালুকা','trishal':'ত্রিশাল','gafargaon':'গফরগাঁও','muktagacha':'মুক্তাগাছা','muktagachha':'মুক্তাগাছা','fulbaria':'ফুলবাড়িয়া','ishwarganj':'ঈশ্বরগঞ্জ','patharghata':'পাথরঘাটা','naikhongchhari':'নাইক্ষ্যংছড়ি','rajoir':'রাজৈর','kaliyakoir':'কালিয়াকৈর','hajiganj':'হাজীগঞ্জ','hajigonj':'হাজীগঞ্জ','salta':'সালথা','saltha':'সালথা','ghatail':'ঘাটাইল','mirzapur':'মির্জাপুর','sakhipur':'সখিপুর','sokhipur':'সখিপুর','delduar':'দেলদুয়ার','dagonbhuiyan':'দাগনভূঞা','daganbhuiyan':'দাগনভূঞা','sonagazi':'সোনাগাজী','chandina':'চান্দিনা','lalmai':'লালমাই','chawkbazar':'চকবাজার','chandgaon':'চান্দগাঁও','gazaria':'গজারিয়া','nabinagar':'নবীনগর','sarail':'সরাইল','kalikachchh':'সরাইল','raipura':'রায়পুরা','hatiya':'হাতিয়া','hatia':'হাতিয়া','ashulia':'সাভার','asulia':'সাভার','konabari':'কোনাবাড়ী','chowrasta':'জয়দেবপুর','chourasta':'জয়দেবপুর','nikli':'নিকলী','nikri':'নিকলী','kendua':'কেন্দুয়া','pakundia':'পাকুন্দিয়া','nesarabad':'নেছারাবাদ','swarupkathi':'স্বরূপকাঠি','gangachara':'গঙ্গাচড়া','gangachhara':'গঙ্গাচড়া','kashiani':'কাশিয়ানী','bahubal':'বাহুবল','pirgonj':'পীরগঞ্জ','pirganj':'পীরগঞ্জ','morelganj':'মোড়েলগঞ্জ','morrelganj':'মোড়েলগঞ্জ','sapahar':'সাপাহার','ramgonj':'রামগঞ্জ','ramganj':'রামগঞ্জ','hobigonj':'সদর','habigonj':'সদর','moulvibazar':'সদর','mirerbazar':'পূবাইল'
    };

    function translit(s) {
        if (!s) return '';
        for (const [en, bn] of Object.entries(EN_TO_BN_COMMON_THANA)) { if (bn === s) return en.charAt(0).toUpperCase() + en.slice(1); }
        const prep = s.replace(/ড[\u09BC]/g, 'ড়').replace(/ঢ[\u09BC]/g, 'ঢ়').replace(/য[\u09BC]/g, 'য়');
        const m = {'অ':'o','আ':'a','ই':'i','ঈ':'i','উ':'u','ঊ':'u','এ':'e','ঐ':'oi','ও':'o','ঔ':'ou','ক':'k','খ':'kh','গ':'g','ঘ':'gh','ঙ':'ng','চ':'ch','ছ':'chh','জ':'j','ঝ':'jh','ট':'t','ঠ':'th','ড':'d','ঢ':'dh','ণ':'n','ত':'t','থ':'th','দ':'d','ধ':'dh','ন':'n','প':'p','ফ':'f','ব':'b','ভ':'bh','ম':'m','য':'j','র':'r','ল':'l','শ':'sh','ষ':'sh','স':'s','হ':'h','ড়':'r','ঢ়':'rh','য়':'y','ৎ':'t','ং':'ng','া':'a','ি':'i','ী':'i','ু':'u','ূ':'u','ে':'e','ৈ':'oi','ো':'o','ৌ':'au','্':''};
        const raw = prep.replace(/[\u0980-\u09FF]/g, c => m[c] || '').toLowerCase().replace(/[^a-z0-9]/g, '');
        return raw.charAt(0).toUpperCase() + raw.slice(1);
    }

    function toCanonicalBnThana(thana, dist) {
        if (!thana) return 'সদর';
        let rawT = String(thana).split(/[:;,।|]|\b(?:01[3-9]\d{8}|(?:\+?880|0{1,2}880)1[3-9]\d{8})\b|\d{5,}/)[0].replace(/^(?:thana|থানা|upazila|উপজেলা)\s*[:：=-]*/i, '').replace(/[.\s,]+$/g, '').trim();
        rawT = rawT.replace(/^\(?(?:thana|থানা|upazila|উপজেলা)\)?$/i, '').trim();
        if (!rawT || norm(rawT) === 'sadar' || norm(rawT) === 'সদর') return 'সদর';
        const low = rawT.toLowerCase().replace(/[^a-z0-9]/g, '');
        if (low.endsWith('sadar') || low.endsWith('সদর') || /^(?:kotwali|kotuali|stadar)/i.test(low) || low.includes('oldpolicestation') || low.includes('ahkishorganj')) return 'সদর';
        if (/^(?:বাঘারপাড়া|বাগারপাড়া|বাগারপাড়া|বগারপাড়া|বগারপাড়া|বাঘারপাড়া|ভিকারপাড়া|ভিকারপাড়া)$/.test(rawT)) return 'বাঘারপাড়া';
        if (/^(?:ঝিকরগাছা|ভিকরগাছা|ভিকারগাছা|ভিকারপাড়া|ভিকারপাড়া)$/.test(rawT)) return 'ঝিকরগাছা';
        if (/[\u0980-\u09FF]/.test(rawT)) return rawT;
        const Aliases = (typeof root !== 'undefined' && root.BDGeoAliases) ? root.BDGeoAliases : (typeof require === 'function' ? (function() { try { return require('./bd_geo_aliases.js'); } catch(e) { return null; } })() : null);
        if (Aliases?.RAW_THANA_MAP && Aliases.RAW_THANA_MAP[low]) return Aliases.RAW_THANA_MAP[low].thana;
        if (EN_TO_BN_COMMON_THANA[low]) return EN_TO_BN_COMMON_THANA[low];
        const list = GEO_MAP[dist] || [];
        for (let i = 1; i < list.length; i++) {
            const item = list[i];
            if (/[\u0980-\u09FF]/.test(item)) {
                const tr = translit(item).toLowerCase();
                if (tr === low || tr.includes(low) || low.includes(tr)) return item;
            }
        }
        return '';
    }

    return {
        getDistricts: () => ALL_DISTRICTS.slice(),
        getThanas: function (dist) {
            if (!dist || !GEO_MAP[dist]) return ['সদর'];
            const thanas = ['সদর'], seen = new Set([norm('সদর')]), list = GEO_MAP[dist], aliases = DISTRICT_ALIASES[dist] || new Set();
            for (let i = 1; i < list.length; i++) {
                const item = list[i], n = norm(item);
                if (/[\u0980-\u09FF]/.test(item) && !aliases.has(n) && !seen.has(n)) { thanas.push(item); seen.add(n); }
            }
            return thanas;
        },
        getDistrictThanasMap: function () { const res = {}; for (const d of ALL_DISTRICTS) res[d] = this.getThanas(d); return res; },
        resolveLocation: function (rawText) {
            if (!rawText || typeof rawText !== 'string') return { district: '', thana: 'সদর', district_en: '', thana_en: 'Sadar', delivery_zone: 'inside', matched: false };
            const clean = norm(rawText);
            const Aliases = (typeof root !== 'undefined' && root.BDGeoAliases) ? root.BDGeoAliases : (typeof require === 'function' ? (function() { try { return require('./bd_geo_aliases.js'); } catch(e) { return null; } })() : null);

            // 1. Explicit District Label takes Absolute Priority
            const distMatch = rawText.match(/(?:^|[\r\n,;|/\s])(?:জেলা|district|jela|jala|jilla|zilla|zila|jila|distrik)(?:\s*[:：=-]|\s+)\s*([^\r\n,;|/]+)/i);
            const thanaMatch = rawText.match(/(?:^|[\r\n,;|/\s])(?:(?:police\s*station|ps|থানা|উপজেলা|thana|tana|upazila|polisiestasie)(?:\s*\(\s*(?:thana|থানা|upazila|উপজেলা)\s*\))?)(?:\s*[:：=-]|\s+)\s*([^\r\n,;|/]+)/i);
            let explicitDist = '', explicitThana = '';

            if (distMatch) {
                const rawVal = norm(distMatch[1]);
                for (const [dist, aliases] of Object.entries(DISTRICT_ALIASES)) { for (const a of aliases) { if (rawVal.includes(a) || a.includes(rawVal)) { explicitDist = dist; break; } } if (explicitDist) break; }
                if (!explicitDist && Aliases?.NORM_DIST_MAP) { for (const [aKey, dist] of Object.entries(Aliases.NORM_DIST_MAP)) { if (rawVal.includes(aKey) || aKey.includes(rawVal)) { explicitDist = dist; break; } } }
                if (!explicitDist && Aliases?.matchFuzzyDistrict) { const fz = Aliases.matchFuzzyDistrict(rawVal); if (fz?.dist) explicitDist = fz.dist; }
            }
            const precThMatch = rawText.match(/([A-Za-z\u0980-\u09FF]{3,25})\s+(?:police\s*station|thana|থানা|উপজেলা)\b/i);
            if (precThMatch && (Aliases?.RAW_THANA_MAP?.[norm(precThMatch[1])] || /^(?:stadar|sadar|kotwali|kotuali)/i.test(norm(precThMatch[1])))) {
                explicitThana = precThMatch[1];
            } else if (thanaMatch) {
                explicitThana = thanaMatch[1].split(/[:：]/)[0].split(/\b(?:district|jela|jala|zilla|village|market|area|post|road|gram|bazar|জেলা|গ্রাম|বাজার|পোস্ট|রোড|মোবাইল|ফোন|phone|mobile|number|address|union)\b/i)[0].split(/[:;,।|]|\b(?:01[3-9]\d{8}|(?:\+?880|0{1,2}880)1[3-9]\d{8})\b|\d{5,}/)[0].replace(/[.\s,]+$/g, '').trim();
                explicitThana = explicitThana.replace(/^\(?(?:thana|থানা|upazila|উপজেলা)\)?$/i, '').trim();
            }

            if (explicitDist) {
                const list = GEO_MAP[explicitDist] || [];
                let foundThana = '';
                if (explicitThana) {
                    const normET = norm(explicitThana);
                    for (let i = 1; i < list.length; i++) {
                        if (DISTRICT_ALIASES[explicitDist]?.has(norm(list[i]))) continue;
                        if (normET.includes(norm(list[i])) || norm(list[i]).includes(normET)) { foundThana = list[i]; break; }
                    }
                    if (!foundThana) {
                        const cET = toCanonicalBnThana(explicitThana, explicitDist);
                        if (cET && cET !== 'সদর' && cET !== explicitThana) foundThana = cET;
                    }
                }
                if (!foundThana) {
                    for (let i = 1; i < list.length; i++) {
                        const kw = list[i];
                        if (!DISTRICT_ALIASES[explicitDist]?.has(norm(kw)) && (clean.includes(norm(kw)) || clean.includes(translit(kw).toLowerCase()))) { foundThana = kw; break; }
                    }
                    if (!foundThana && Aliases?.RAW_THANA_MAP) { for (const [k, e] of Object.entries(Aliases.RAW_THANA_MAP)) { if (e.dist === explicitDist && clean.includes(norm(k))) { foundThana = e.thana; break; } } }
                    if (!foundThana && Aliases?.matchClosestThana) {
                        const ct = Aliases.matchClosestThana(explicitThana || clean, this.getThanas(explicitDist));
                        if (ct) foundThana = ct;
                    }
                }
                let thanaUnresolved = false;
                foundThana = toCanonicalBnThana(foundThana || explicitThana, explicitDist);
                const nET = norm(explicitThana), lowET = nET.replace(/[^a-z0-9\u0980-\u09FF]/g, ''), isDistSame = (nET === norm(explicitDist) || nET === norm(DIST_TO_EN[explicitDist] || ''));
                const isSadar = /^(?:sadar|সদর|kotwali|kotuali|stadar|সাত্তার|sattar|সাদার|sador|sodor)/i.test(lowET) || lowET.endsWith('sadar') || lowET.endsWith('সদর') || lowET.endsWith('সাত্তার') || lowET.endsWith('sattar') || lowET.includes('oldpolicestation') || lowET.includes('kishorganj') || lowET.includes('kishoreganj');
                if (explicitThana && (!foundThana || foundThana === 'সদর') && !isDistSame && !isSadar) thanaUnresolved = true;
                if (!foundThana || norm(foundThana) === norm(explicitDist)) foundThana = 'সদর';
                return {
                    district: explicitDist, thana: foundThana, thana_unresolved: thanaUnresolved,
                    district_en: DIST_TO_EN[explicitDist] || explicitDist, thana_en: (foundThana === 'সদর') ? 'Sadar' : translit(foundThana),
                    delivery_zone: (explicitDist === 'ঢাকা') ? 'inside' : 'outside', matched: true
                };
            }

            // 2. Direct Explicit District in Text (Longest match first to avoid thana overriding)
            const sortedDistKeys = Object.keys(DISTRICT_ALIASES).sort((a, b) => b.length - a.length);
            for (const dist of sortedDistKeys) {
                for (const a of DISTRICT_ALIASES[dist]) {
                    if (new RegExp('(?:^|[^a-zA-Z0-9\\u0980-\\u09FF])' + a + '(?=[^a-zA-Z0-9\\u0980-\\u09FF]|$)', 'i').test(clean)) {
                        let foundTh = '';
                        const list = GEO_MAP[dist] || [];
                        for (let i = 1; i < list.length; i++) {
                            const kw = list[i];
                            if (!DISTRICT_ALIASES[dist]?.has(norm(kw)) && (clean.includes(norm(kw)) || clean.includes(translit(kw).toLowerCase()))) { foundTh = kw; break; }
                        }
                        if (!foundTh && Aliases?.RAW_THANA_MAP) { for (const [k, e] of Object.entries(Aliases.RAW_THANA_MAP)) { if (e.dist === dist && clean.includes(norm(k))) { foundTh = e.thana; break; } } }
                        if (!foundTh) { for (const [thNorm, entries] of Object.entries(THANA_INDEX)) { if (entries.some(e => e.dist === dist) && clean.includes(thNorm)) { foundTh = entries.find(e => e.dist === dist).thana; break; } } }
                        foundTh = toCanonicalBnThana(foundTh, dist);
                        if (!foundTh || norm(foundTh) === norm(dist)) foundTh = 'সদর';
                        return { district: dist, thana: foundTh, district_en: DIST_TO_EN[dist] || dist, thana_en: (foundTh === 'সদর') ? 'Sadar' : translit(foundTh), delivery_zone: (dist === 'ঢাকা') ? 'inside' : 'outside', matched: true };
                    }
                }
            }

            // 3. Phonetic Aliases & Thana/Landmark scan
            if (Aliases?.matchPhoneticAlias) {
                const am = Aliases.matchPhoneticAlias(clean);
                if (am?.dist) {
                    let mTh = (am.thana && am.thana !== 'সদর') ? am.thana : '';
                    if (!mTh) {
                        const list = GEO_MAP[am.dist] || [];
                        for (let i = 1; i < list.length; i++) {
                            const kw = list[i];
                            if (clean.includes(norm(kw)) || clean.includes(translit(kw).toLowerCase())) { mTh = kw; break; }
                        }
                    }
                    mTh = toCanonicalBnThana(mTh || 'সদর', am.dist) || 'সদর';
                    return { district: am.dist, thana: mTh, district_en: DIST_TO_EN[am.dist] || am.dist, thana_en: (mTh === 'সদর') ? 'Sadar' : translit(mTh), delivery_zone: (am.dist === 'ঢাকা') ? 'inside' : 'outside', matched: true };
                }
            }

            let bestDist = '', bestScore = -1, bestThana = '';
            for (const [dist, list] of Object.entries(GEO_MAP)) {
                let score = 0, matchedThana = '', distAliases = DISTRICT_ALIASES[dist];
                for (const a of distAliases) { if (clean.includes(a)) { score += 50; break; } }
                for (let i = 1; i < list.length; i++) {
                    const kw = list[i], normKw = norm(kw);
                    if (normKw.length < 3 || distAliases.has(normKw) || (Aliases?.isFalsePositiveThana?.(kw, rawText))) continue;
                    if (clean.includes(normKw)) {
                        score += 25 + normKw.length;
                        if (!matchedThana || normKw.length > norm(matchedThana).length) matchedThana = kw;
                    }
                }
                if (score > bestScore && score >= 20) { bestScore = score; bestDist = dist; bestThana = matchedThana; }
            }

            if (!bestDist) {
                let longestThanaLen = 0;
                for (const [thNorm, entries] of Object.entries(THANA_INDEX)) {
                    if (clean.includes(thNorm) && thNorm.length > longestThanaLen) {
                        longestThanaLen = thNorm.length;
                        bestDist = entries[0].dist;
                        bestThana = entries[0].thana;
                    }
                }
            }
            bestThana = toCanonicalBnThana(bestThana, bestDist);
            if (!bestThana || norm(bestThana) === norm(bestDist)) bestThana = 'সদর';
            const distEn = DIST_TO_EN[bestDist] || bestDist, thanaEn = (bestThana === 'সদর') ? 'Sadar' : translit(bestThana);
            return { district: bestDist, thana: bestThana, district_en: distEn, thana_en: thanaEn, delivery_zone: (bestDist === 'ঢাকা') ? 'inside' : 'outside', matched: Boolean(bestDist) };
        },
        isDhaka: dist => dist === 'ঢাকা'
    };
}));
