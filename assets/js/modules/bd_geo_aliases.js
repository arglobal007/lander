/**
 * BD Geo Intelligence Phonetic & Transliteration Aliases Engine
 * Resolves colloquial English/Bengali spellings, misspellings, and landmark mappings.
 * Strictly 200-300 lines limit (FAANG Modular Rule 3).
 * @package Khajurabazar
 * @version 3.896.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], factory);
    else if (typeof module === 'object' && module.exports) module.exports = factory();
    else root.BDGeoAliases = factory();
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    const norm = s => (s || '').toLowerCase().replace(/[\s\-_.,/|]+/g, '');

    // Canonical District Name Mapping for Common Bengali & English Phonetic Variants
    const RAW_DIST_ALIASES = {
        'ঢাকা': ['dhaka', 'dacca', 'sabar', 'hemayetpur', 'savar', 'ashuliya', 'ashulia', 'tongabari', 'keranigonj', 'dohar', 'dhamrai'],
        'চট্টগ্রাম': ['chattogram', 'chottagram', 'chittagong', 'chottogram', 'cottogram', 'ctg', 'chotogram', 'chattagram', 'chatagram', 'chottgram', 'chattgram', 'sottogram'],
        'কুমিল্লা': ['cumilla', 'comilla', 'kumilla', 'kumillah', 'kumilal', 'komilla', 'qumilla'],
        'ব্রাহ্মণবাড়িয়া': ['brahmanbaria', 'brahman baria', 'brahmin baria', 'brahmanyabariya', 'brahmanya bariya', 'bramonbariya', 'brammonbariya', 'b baria', 'b,baria', 'b.baria', 'bbaria', 'baonbaria', 'bramhonbariya', 'bramhonbaria', 'brakshanbaria', 'brammonbaiya', 'vromonbari', 'বি-বাড়িয়া', 'বিবাড়িয়া', 'বি বাড়িয়া'],
        'সিলেট': ['sylhet', 'silet', 'shylet', 'syleth', 'sylhte', 'sylet', 'সিলেত'],
        'মৌলভীবাজার': ['moulvibazar', 'moulavibazar', 'moulovibajar', 'mulobibazar', 'molvibazar', 'moulovibazar', 'মৌলভী বাজার'],
        'হবিগঞ্জ': ['habiganj', 'hobigonj', 'hobiganj', 'habigonj', 'হবি গঞ্জ'],
        'সুনামগঞ্জ': ['sunamganj', 'sunamgonj', 'সুনাম গঞ্জ'],
        'নোয়াখালী': ['noakhali', 'noakhally', 'noyakhali', 'noiakhali', 'নোয়াখালী'],
        'কিশোরগঞ্জ': ['kishoreganj', 'kishorgunj', 'kishorganj', 'কিশোর গঞ্জ'],
        'ময়মনসিংহ': ['mymensingh', 'moymonsingho', 'mymensing', 'moimonsingho', 'mymensigh', 'momonsing', 'ময়মন সিংহ'],
        'যশোর': ['jashore', 'jessore', 'জশোর'],
        'বরগুনা': ['borguna', 'barguna', 'বরগুনা'],
        'নওগাঁ': ['naogaon', 'naoga', 'nouga', 'nowgaon', 'নওগা'],
        'লক্ষ্মীপুর': ['lakshmipur', 'lakshipur', 'laxmipur', 'lokkhipur', 'lokkhibur', 'loksmipur', 'lokhipur', 'লক্ষীপুর'],
        'বরিশাল': ['barishal', 'barisal', 'borishal', 'borisal', 'বরিসাল'],
        'কক্সবাজার': ['coxsbazar', 'coxsbazer', 'coxbazar', 'coxs bazar', 'cox bazar', "cox's bazar", 'কক্স বাজার'],
        'দিনাজপুর': ['dinajpur', 'dinaspur', 'dinaj pur', 'ninajpur'],
        'বাগেরহাট': ['bagerhat', 'bager hat'],
        'চুয়াডাঙ্গা': ['chuadanga', 'chuadaga', 'cuadanga', 'cuadaga', 'chuyadanga', 'choyadanga', 'চুয়াডাঙ্গা'],
        'গাইবান্ধা': ['gaibandha', 'gaibanda'],
        'মানিকগঞ্জ': ['manikganj', 'manikgonj'],
        'রংপুর': ['rangpur', 'rongpur'],
        'পঞ্চগড়': ['panchagarh', 'পঞ্চগর', 'ponchogor'],
        'চাঁদপুর': ['chandpur', 'cadpur', 'chadpur', 'চাদপুর'],
        'ভোলা': ['bhola', 'vhola'],
        'নেত্রকোনা': ['netrokona', 'netrokuna', 'netrakona'],
        'পটুয়াখালী': ['patuakhali', 'potuyakhali', 'potuakhali'],
        'চাঁপাইনবাবগঞ্জ': ['chapainawabganj', 'chapai nawabganj', 'chapai'],
        'শরীয়তপুর': ['shariatpur', 'shoriyatpur', 'sariatpur', 'শরিয়তপুর'],
        'ঝালকাঠি': ['jhalokathi', 'jhalakathi', 'jhalakati', 'ঝালকাটি'],
        'পাবনা': ['pabna'],
        'ফরিদপুর': ['faridpur'],
        'গাজীপুর': ['gazipur', 'gajipur', 'gajipura', 'gazipura', 'গাজিপুর'],
        'নারায়ণগঞ্জ': ['narayanganj', 'narayangonj', 'naraongonj', 'naraiyongonj', 'naraiyon gonj', 'নারায়নগঞ্জ'],
        'টাঙ্গাইল': ['tangail', 'টাংগাইল'],
        'নরসিংদী': ['narsingdi', 'narsingdhi', 'নরসিংদি'],
        'রাজবাড়ী': ['rajbari', 'রাজবাড়ি'],
        'কুড়িগ্রাম': ['kurigram', 'কুড়িগ্রাম'],
        'ঠাকুরগাঁও': ['thakurgaon', 'thakurgaun', 'thakurgaw', 'takurgaw', 'takurgaon'],
        'কুষ্টিয়া': ['kushtia', 'kustia', 'কুষ্টিয়া']
    };

    // Landmark & Phonetic Thana Mappings to Specific District & Canonical Bengali Thana
    const RAW_THANA_MAP = {
        // Savar / Dhaka Landmarks
        'sabar': { dist: 'ঢাকা', thana: 'সাভার' }, 'savar': { dist: 'ঢাকা', thana: 'সাভার' },
        'ashulia': { dist: 'ঢাকা', thana: 'সাভার' }, 'ashuliya': { dist: 'ঢাকা', thana: 'সাভার' },
        'asulia': { dist: 'ঢাকা', thana: 'সাভার' }, 'tongabari': { dist: 'ঢাকা', thana: 'সাভার' },
        'uttorkhan': { dist: 'ঢাকা', thana: 'উত্তরখান' },
        'hemayetpur': { dist: 'ঢাকা', thana: 'সাভার' }, 'jatrabari': { dist: 'ঢাকা', thana: 'যাত্রাবাড়ী' },
        'bashundhara': { dist: 'ঢাকা', thana: 'ভাটারা' }, 'bongsal': { dist: 'ঢাকা', thana: 'বংশাল' },
        'jinzira': { dist: 'ঢাকা', thana: 'কেরানীগঞ্জ' }, 'jinzirathana': { dist: 'ঢাকা', thana: 'কেরানীগঞ্জ' },
        'keniganj': { dist: 'ঢাকা', thana: 'কেরানীগঞ্জ' }, 'demra': { dist: 'ঢাকা', thana: 'ডেমরা' },

        // Chattogram Landmarks
        'bakulia': { dist: 'চট্টগ্রাম', thana: 'বাকলিয়া' },
        'sadarghat': { dist: 'চট্টগ্রাম', thana: 'কোতোয়ালী' },

        // Naogaon Landmarks
        'mahadevpur': { dist: 'নওগাঁ', thana: 'মহাদেবপুর' },

        // Brahmanbaria
        'nobingor': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নবীনগর' }, 'nobinagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নবীনগর' },
        'navinagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নবীনগর' }, 'bijoynagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'বিজয়নগর' },
        'kasba': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'কসবা' }, 'ashuganj': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'আশুগঞ্জ' },
        'akhaura': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'আখাউড়া' },

        // Comilla
        'davider': { dist: 'কুমিল্লা', thana: 'দেবিদ্বার' }, 'debidwar': { dist: 'কুমিল্লা', thana: 'দেবিদ্বার' },
        'boroora': { dist: 'কুমিল্লা', thana: 'বরুড়া' }, 'barura': { dist: 'কুমিল্লা', thana: 'বরুড়া' },
        'daudkandi': { dist: 'কুমিল্লা', thana: 'দাউদকান্দি' }, 'muradnagar': { dist: 'কুমিল্লা', thana: 'মুরাদনগর' },
        'nangalkot': { dist: 'কুমিল্লা', thana: 'নাঙ্গলকোট' }, 'chandina': { dist: 'কুমিল্লা', thana: 'চান্দিনা' },
        'laksam': { dist: 'কুমিল্লা', thana: 'লাকসাম' },

        // Barisal & Barguna
        'kaunia': { dist: 'বরিশাল', thana: 'কাউনিয়া' }, 'rahmatpur': { dist: 'বরিশাল', thana: 'বাবুগঞ্জ' },
        'rahmotpur': { dist: 'বরিশাল', thana: 'বাবুগঞ্জ' }, 'bakhergonj': { dist: 'বরিশাল', thana: 'বাকেরগঞ্জ' },
        'patharghata': { dist: 'বরগুনা', thana: 'পাথরঘাটা' },

        // Panchagarh, Bhola, Netrokona, Gaibandha
        'boda': { dist: 'পঞ্চগড়', thana: 'বোদা' }, 'borhanuddin': { dist: 'ভোলা', thana: 'বোরহানউদ্দিন' },
        'atpara': { dist: 'নেত্রকোনা', thana: 'আটপাড়া' }, 'fulchhari': { dist: 'গাইবান্ধা', thana: 'ফুলছড়ি' },
        'harirampur': { dist: 'মানিকগঞ্জ', thana: 'হরিরামপুর' }, 'sharsha': { dist: 'যশোর', thana: 'শার্শা' },
        'abhaynagar': { dist: 'যশোর', thana: 'অভয়নগর' }, 'keshabpur': { dist: 'যশোর', thana: 'কেশবপুর' },
        'morrelganj': { dist: 'বাগেরহাট', thana: 'মোড়েলগঞ্জ' }, 'batiaghata': { dist: 'খুলনা', thana: 'বটিয়াঘাটা' }, 'batiyaghata': { dist: 'খুলনা', thana: 'বটিয়াঘাটা' },
        'tarokhada': { dist: 'খুলনা', thana: 'তেরখাদা' }, 'terokhada': { dist: 'খুলনা', thana: 'তেরখাদা' },
        'sujanagar': { dist: 'পাবনা', thana: 'সুজানগর' }, 'shaistaganj': { dist: 'হবিগঞ্জ', thana: 'শায়েস্তাগঞ্জ' },
        'gajipura': { dist: 'গাজীপুর', thana: 'টঙ্গী' }, 'gazipura': { dist: 'গাজীপুর', thana: 'টঙ্গী' },
        'kaliyakoir': { dist: 'গাজীপুর', thana: 'কালিয়াকৈর' }, 'kaliakair': { dist: 'গাজীপুর', thana: 'কালিয়াকৈর' },
        'konabari': { dist: 'গাজীপুর', thana: 'কোনাবাড়ী' }, 'chowrasta': { dist: 'গাজীপুর', thana: 'জয়দেবপুর' },
        'baliadagni': { dist: 'ঠাকুরগাঁও', thana: 'বালিয়াডাঙ্গী' }, 'baliadangi': { dist: 'ঠাকুরগাঁও', thana: 'বালিয়াডাঙ্গী' },
        'bissonath': { dist: 'সিলেট', thana: 'বিশ্বনাথ' }, 'jointapur': { dist: 'সিলেট', thana: 'জৈন্তাপুর' },

        // Noakhali & Feni
        'choidjobber': { dist: 'নোয়াখালী', thana: 'চরজব্বার' }, 'charjabbar': { dist: 'নোয়াখালী', thana: 'চরজব্বার' },
        'subarnachar': { dist: 'নোয়াখালী', thana: 'সুবর্ণচর' }, 'kabirhat': { dist: 'নোয়াখালী', thana: 'কবিরহাট' },
        'senbagh': { dist: 'নোয়াখালী', thana: 'সেনবাগ' }, 'senbag': { dist: 'নোয়াখালী', thana: 'সেনবাগ' },
        'sanbag': { dist: 'নোয়াখালী', thana: 'সেনবাগ' }, 'hatiya': { dist: 'নোয়াখালী', thana: 'হাতিয়া' },
        'hatia': { dist: 'নোয়াখালী', thana: 'হাতিয়া' },
        'dagonbhuiyan': { dist: 'ফেনী', thana: 'দাগনভূঞা' }, 'dagon bhuiyan': { dist: 'ফেনী', thana: 'দাগনভূঞা' },
        'daganbhuiyan': { dist: 'ফেনী', thana: 'দাগনভূঞা' }, 'dagan bhuiyan': { dist: 'ফেনী', thana: 'দাগনভূঞা' },
        'raipura': { dist: 'নরসিংদী', thana: 'রায়পুরা' }, 'madhabdi': { dist: 'নরসিংদী', thana: 'মাধবদী' },

        // Jessore, Sylhet & Moulvibazar
        'bagharpara': { dist: 'যশোর', thana: 'বাঘারপাড়া' }, 'bagarpara': { dist: 'যশোর', thana: 'বাঘারপাড়া' }, 'bogarpara': { dist: 'যশোর', thana: 'বাঘারপাড়া' },
        'jhikargacha': { dist: 'যশোর', thana: 'ঝিকরগাছা' }, 'jessoresadar': { dist: 'যশোর', thana: 'সদর' },
        'sreemongol': { dist: 'মৌলভীবাজার', thana: 'শ্রীমঙ্গল' }, 'srimongol': { dist: 'মৌলভীবাজার', thana: 'শ্রীমঙ্গল' },
        'sreemangal': { dist: 'মৌলভীবাজার', thana: 'শ্রীমঙ্গল' }, 'rajnagar': { dist: 'মৌলভীবাজার', thana: 'রাজনগর' },
        'kamalganj': { dist: 'মৌলভীবাজার', thana: 'কমলগঞ্জ' }, 'kaspemnogor': { dist: 'মৌলভীবাজার', thana: 'রাজনগর' },

        // Kishoreganj, Mymensingh, Naogaon
        'kotiyadi': { dist: 'কিশোরগঞ্জ', thana: 'কটিয়াদী' }, 'kuliarchar': { dist: 'কিশোরগঞ্জ', thana: 'কুলিয়ারচর' },
        'nikli': { dist: 'কিশোরগঞ্জ', thana: 'নিকলী' }, 'nikri': { dist: 'কিশোরগঞ্জ', thana: 'নিকলী' },
        'phulpur': { dist: 'ময়মনসিংহ', thana: 'ফুলপুর' }, 'pagla': { dist: 'ময়মনসিংহ', thana: 'গফরগাঁও' },
        'bodolgaci': { dist: 'নওগাঁ', thana: 'বদলগাছী' }, 'badalgachi': { dist: 'নওগাঁ', thana: 'বদলগাছী' },
        'godagari': { dist: 'রাজশাহী', thana: 'গোদাগাড়ী' },

        // Shariatpur, Madaripur, Faridpur, Munshiganj
        'naria': { dist: 'শরীয়তপুর', thana: 'নড়িয়া' }, 'jajira': { dist: 'শরীয়তপুর', thana: 'জাজিরা' },
        'damudya': { dist: 'শরীয়তপুর', thana: 'ডামুড্যা' }, 'gosairhat': { dist: 'শরীয়তপুর', thana: 'গোসাইরহাট' },
        'vedorgonj': { dist: 'শরীয়তপুর', thana: 'ভেদরগঞ্জ' }, 'bhedarganj': { dist: 'শরীয়তপুর', thana: 'ভেদরগঞ্জ' },
        'rajoir': { dist: 'মাদারীপুর', thana: 'রাজৈর' }, 'salta': { dist: 'ফরিদপুর', thana: 'সালথা' },
        'saltha': { dist: 'ফরিদপুর', thana: 'সালথা' }, 'gazaria': { dist: 'মুন্সীগঞ্জ', thana: 'গজারিয়া' },
        'gajaria': { dist: 'মুন্সীগঞ্জ', thana: 'গজারিয়া' },

        // Tangail
        'dhanbadi': { dist: 'টাঙ্গাইল', thana: 'ধনবাড়ী' }, 'dhanbari': { dist: 'টাঙ্গাইল', thana: 'ধনবাড়ী' },
        'mirzapur': { dist: 'টাঙ্গাইল', thana: 'মির্জাপুর' }, 'ghatail': { dist: 'টাঙ্গাইল', thana: 'ঘাটাইল' },
        'sokhipur': { dist: 'টাঙ্গাইল', thana: 'সখিপুর' }, 'sakhipur': { dist: 'টাঙ্গাইল', thana: 'সখিপুর' },

        // Habiganj, Bandarban, Chandpur
        'nabiganj': { dist: 'হবিগঞ্জ', thana: 'নবীগঞ্জ' }, 'nobigonj': { dist: 'হবিগঞ্জ', thana: 'নবীগঞ্জ' },
        'madhabpur': { dist: 'হবিগঞ্জ', thana: 'মাধবপুর' }, 'bahubal': { dist: 'হবিগঞ্জ', thana: 'বাহুবল' },
        'chunarughat': { dist: 'হবিগঞ্জ', thana: 'চুনারুঘাট' }, 'shayestaganj': { dist: 'হবিগঞ্জ', thana: 'শায়েস্তাগঞ্জ' },
        'baniachong': { dist: 'হবিগঞ্জ', thana: 'বানিয়াচং' }, 'ajmiriganj': { dist: 'হবিগঞ্জ', thana: 'আজমিরীগঞ্জ' },
        'naikhongchhari': { dist: 'বান্দরবান', thana: 'নাইক্ষ্যংছড়ি' },
        'hajiganj': { dist: 'চাঁদপুর', thana: 'হাজীগঞ্জ' }, 'hajigonj': { dist: 'চাঁদপুর', thana: 'হাজীগঞ্জ' },
        'matlab': { dist: 'চাঁদপুর', thana: 'মতলব উত্তর' }, 'mohanganj': { dist: 'নেত্রকোনা', thana: 'মোহনগঞ্জ' },
        'purbodhola': { dist: 'নেত্রকোনা', thana: 'পূর্বধলা' }, 'purbadhala': { dist: 'নেত্রকোনা', thana: 'পূর্বধলা' },
        'hossainpur': { dist: 'কিশোরগঞ্জ', thana: 'হোসেনপুর' }, 'karimganj': { dist: 'কিশোরগঞ্জ', thana: 'করিমগঞ্জ' },
        'banshkhali': { dist: 'চট্টগ্রাম', thana: 'বাঁশখালী' }, 'ojkhali': { dist: 'নোয়াখালী', thana: 'হাতিয়া' },
        'jury': { dist: 'মৌলভীবাজার', thana: 'জুড়ী' }, 'juri': { dist: 'মৌলভীবাজার', thana: 'জুড়ী' },
        'jokigong': { dist: 'সিলেট', thana: 'জকিগঞ্জ' }, 'zakiganj': { dist: 'সিলেট', thana: 'জকিগঞ্জ' },
        'cumpanigonj': { dist: 'সিলেট', thana: 'কোম্পানীগঞ্জ' }, 'companiganj': { dist: 'সিলেট', thana: 'কোম্পানীগঞ্জ' },
        'kashimpur': { dist: 'গাজীপুর', thana: 'গাজীপুর সদর' }, 'amtali': { dist: 'বরগুনা', thana: 'আমতলী' },
        'palashbari': { dist: 'গাইবান্ধা', thana: 'পলাশবাড়ী' }, 'atowary': { dist: 'পঞ্চগড়', thana: 'আটোয়ারী' },
        'atwari': { dist: 'পঞ্চগড়', thana: 'আটোয়ারী' }, 'doulutpur': { dist: 'কুষ্টিয়া', thana: 'দৌলতপুর' },
        'daulatpur': { dist: 'কুষ্টিয়া', thana: 'দৌলতপুর' }, 'siddirgonj': { dist: 'নারায়ণগঞ্জ', thana: 'সিদ্ধিরগঞ্জ' },
        'siddhirganj': { dist: 'নারায়ণগঞ্জ', thana: 'সিদ্ধিরগঞ্জ' },
        'baghmara': { dist: 'রাজশাহী', thana: 'বাগমারা' }, 'anowara': { dist: 'চট্টগ্রাম', thana: 'আনোয়ারা' },
        'debiganj': { dist: 'পঞ্চগড়', thana: 'দেবীগঞ্জ' }, 'madan': { dist: 'নেত্রকোনা', thana: 'মদন' },
        'bhandaria': { dist: 'পিরোজপুর', thana: 'ভান্ডারিয়া' }, 'saturia': { dist: 'মানিকগঞ্জ', thana: 'সাটুরিয়া' },
        'bhujpur': { dist: 'চট্টগ্রাম', thana: 'ফটিকছড়ি' }, 'borleka': { dist: 'মৌলভীবাজার', thana: 'বড়লেখা' },
        'langalkot': { dist: 'কুমিল্লা', thana: 'নাঙ্গলকোট' }, 'jalalabad': { dist: 'সিলেট', thana: 'সদর' },
        'khaliajuri': { dist: 'নেত্রকোনা', thana: 'খালিয়াজুরী' }, 'shahporan': { dist: 'সিলেট', thana: 'শাহপরান' },
        'dakshinaicha': { dist: 'ভোলা', thana: 'চরফ্যাশন' }, 'derai': { dist: 'সুনামগঞ্জ', thana: 'দিরাই' },
        'shibchar': { dist: 'মাদারীপুর', thana: 'শিবচর' }, 'dakshinkhan': { dist: 'ঢাকা', thana: 'দক্ষিণখান' },
        'gowainghat': { dist: 'সিলেট', thana: 'গোয়াইনঘাট' }, 'vijaynagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'বিজয়নগর' },
        'bijoynogor': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'বিজয়নগর' }, 'sasha': { dist: 'যশোর', thana: 'শার্শা' },
        'shalika': { dist: 'মাগুরা', thana: 'শালিখা' }, 'bianibazar': { dist: 'সিলেট', thana: 'বিয়ানীবাজার' },
        'kamalakand': { dist: 'নেত্রকোনা', thana: 'কলমাকান্দা' }, 'kalmakanda': { dist: 'নেত্রকোনা', thana: 'কলমাকান্দা' },
        'rajar': { dist: 'মাদারীপুর', thana: 'রাজৈর' }, 'bisnat': { dist: 'সিলেট', thana: 'বিশ্বনাথ' },
        'baniachang': { dist: 'হবিগঞ্জ', thana: 'বানিয়াচং' }, 'kamalnagar': { dist: 'লক্ষ্মীপুর', thana: 'কমলনগর' },
        'satkhania': { dist: 'চট্টগ্রাম', thana: 'সাতকানিয়া' }, 'tajhat': { dist: 'রংপুর', thana: 'তাজহাট' },
        'deviddar': { dist: 'কুমিল্লা', thana: 'দেবিদ্বার' }, 'parashuram': { dist: 'ফেনী', thana: 'পরশুরাম' },
        'usmaninogor': { dist: 'সিলেট', thana: 'ওসমানীনগর' }, 'khanaighat': { dist: 'সিলেট', thana: 'কানাইঘাট' },
        'fengchugonj': { dist: 'সিলেট', thana: 'ফেঞ্চুগঞ্জ' }, 'kolapara': { dist: 'পটুয়াখালী', thana: 'কলাপাড়া' },
        'alfadanga': { dist: 'ফরিদপুর', thana: 'আলফাডাঙ্গা' }, 'basil': { dist: 'টাঙ্গাইল', thana: 'বাসাইল' },
        'fatikchhari': { dist: 'চট্টগ্রাম', thana: 'ফটিকছড়ি' }, 'fatickchhari': { dist: 'চট্টগ্রাম', thana: 'ফটিকছড়ি' },
        'madhukhali': { dist: 'ফরিদপুর', thana: 'মধুখালী' },

        // Chattogram & Cox's Bazar
        'mirsarai': { dist: 'চট্টগ্রাম', thana: 'মীরসরাই' }, 'jorarganj': { dist: 'চট্টগ্রাম', thana: 'মীরসরাই' },
        'raozan': { dist: 'চট্টগ্রাম', thana: 'রাউজান' }, 'chawkbazar': { dist: 'চট্টগ্রাম', thana: 'চকবাজার' },
        'chandgaon': { dist: 'চট্টগ্রাম', thana: 'চান্দগাঁও' }, 'bandartila': { dist: 'চট্টগ্রাম', thana: 'বন্দর' }, 'eidgah': { dist: 'কক্সবাজার', thana: 'ঈদগাঁও' }, 'eidgaon': { dist: 'কক্সবাজার', thana: 'ঈদগাঁও' },
        'pakundia': { dist: 'কিশোরগঞ্জ', thana: 'পাকুন্দিয়া' }, 'nesarabad': { dist: 'পিরোজপুর', thana: 'নেছারাবাদ' }, 'swarupkathi': { dist: 'পিরোজপুর', thana: 'স্বরূপকাঠি' }, 'gangachara': { dist: 'রংপুর', thana: 'গঙ্গাচড়া' },
        'delduar': { dist: 'টাঙ্গাইল', thana: 'দেলদুয়ার' }, 'kashiani': { dist: 'গোপালগঞ্জ', thana: 'কাশিয়ানী' }, 'sonagazi': { dist: 'ফেনী', thana: 'সোনাগাজী' }, 'monpura': { dist: 'ভোলা', thana: 'মনপুরা' },
        'gacha': { dist: 'গাজীপুর', thana: 'গাছা' }, 'pirgonj': { dist: 'রংপুর', thana: 'পীরগঞ্জ' }, 'morelganj': { dist: 'বাগেরহাট', thana: 'মোড়েলগঞ্জ' }, 'mehendiganj': { dist: 'বরিশাল', thana: 'মেহেন্দিগঞ্জ' },
        'chattok': { dist: 'সুনামগঞ্জ', thana: 'ছাতক' }, 'kamrangirchar': { dist: 'ঢাকা', thana: 'কামরাঙ্গীরচর' }, 'bhaluka': { dist: 'ময়মনসিংহ', thana: 'ভালুকা' }, 'bhaloka': { dist: 'ময়মনসিংহ', thana: 'ভালুকা' }, 'gafargaon': { dist: 'ময়মনসিংহ', thana: 'গফরগাঁও' },
        'birol': { dist: 'দিনাজপুর', thana: 'বিরল' }, 'kulaura': { dist: 'মৌলভীবাজার', thana: 'কুলাউড়া' }, 'gouripur': { dist: 'ময়মনসিংহ', thana: 'গৌরীপুর' }, 'gauripur': { dist: 'ময়মনসিংহ', thana: 'গৌরীপুর' },
        'tarakanda': { dist: 'ময়মনসিংহ', thana: 'তারাকান্দা' }, 'tarakonda': { dist: 'ময়মনসিংহ', thana: 'তারাকান্দা' }, 'phulpur': { dist: 'ময়মনসিংহ', thana: 'ফুলপুর' }, 'fulpur': { dist: 'ময়মনসিংহ', thana: 'ফুলপুর' },
        'dhobaura': { dist: 'ময়মনসিংহ', thana: 'ধোবাউড়া' }, 'haluaghat': { dist: 'ময়মনসিংহ', thana: 'হালুয়াঘাট' }, 'nandail': { dist: 'ময়মনসিংহ', thana: 'নান্দাইল' }, 'ishwarganj': { dist: 'ময়মনসিংহ', thana: 'ঈশ্বরগঞ্জ' },
        'namdal': { dist: 'ময়মনসিংহ', thana: 'ঈশ্বরগঞ্জ' }, 'jhenaigati': { dist: 'শেরপুর', thana: 'ঝিনাইগাতী' }, 'sriravadi': { dist: 'শেরপুর', thana: 'শ্রীবরদী' }, 'sreebardi': { dist: 'শেরপুর', thana: 'শ্রীবরদী' },
        'melandhah': { dist: 'জামালপুর', thana: 'মেলান্দহ' }, 'melandaha': { dist: 'জামালপুর', thana: 'মেলান্দহ' }, 'mohanganj': { dist: 'নেত্রকোণা', thana: 'মোহনগঞ্জ' }, 'joydevpur': { dist: 'গাজীপুর', thana: 'জয়দেবপুর' },
        'kashimpur': { dist: 'গাজীপুর', thana: 'কাশিমপুর' }, 'sripur': { dist: 'গাজীপুর', thana: 'শ্রীপুর' }, 'sreepur': { dist: 'গাজীপুর', thana: 'শ্রীপুর' }, 'kaliganj': { dist: 'গাজীপুর', thana: 'কালীগঞ্জ' },
        'kaligonj': { dist: 'গাজীপুর', thana: 'কালীগঞ্জ' }, 'nagari': { dist: 'গাজীপুর', thana: 'কালীগঞ্জ' }, 'sabhar': { dist: 'ঢাকা', thana: 'সাভার' }, 'adabor': { dist: 'ঢাকা', thana: 'আদাবর' },
        'khilkhet': { dist: 'ঢাকা', thana: 'খিলক্ষেত' }, 'sabujbagh': { dist: 'ঢাকা', thana: 'সবুজবাগ' }, 'hazaribagh': { dist: 'ঢাকা', thana: 'হাজারীবাগ' }, 'monohardi': { dist: 'নরসিংদী', thana: 'মনোহরদী' },
        'palang': { dist: 'শরীয়তপুর', thana: 'পালং' }, 'palong': { dist: 'শরীয়তপুর', thana: 'পালং' }, 'bhanga': { dist: 'ফরিদপুর', thana: 'ভাঙ্গা' }, 'sadarpur': { dist: 'ফরিদপুর', thana: 'সদরপুর' },
        'shivchar': { dist: 'মাদারীপুর', thana: 'শিবচর' }, 'kalkini': { dist: 'মাদারীপুর', thana: 'কালকিনি' }, 'fotulla': { dist: 'নারায়ণগঞ্জ', thana: 'ফতুল্লা' }, 'fatulla': { dist: 'নারায়ণগঞ্জ', thana: 'ফতুল্লা' },
        'baralekha': { dist: 'মৌলভীবাজার', thana: 'বড়লেখা' }, 'beanibazar': { dist: 'সিলেট', thana: 'বিয়ানীবাজার' }, 'beani': { dist: 'সিলেট', thana: 'বিয়ানীবাজার' }, 'shahparan': { dist: 'সিলেট', thana: 'শাহপরাণ' },
        'dokkinsurma': { dist: 'সিলেট', thana: 'দক্ষিণ সুরমা' }, 'fenchuganj': { dist: 'সিলেট', thana: 'ফেঞ্চুগঞ্জ' }, 'fenchugonj': { dist: 'সিলেট', thana: 'ফেঞ্চুগঞ্জ' }, 'madhavpur': { dist: 'হবিগঞ্জ', thana: 'মাধবপুর' },
        'ajmirgonj': { dist: 'হবিগঞ্জ', thana: 'আজমিরীগঞ্জ' }, 'shantiganj': { dist: 'সুনামগঞ্জ', thana: 'শান্তিগঞ্জ' }, 'shantigonj': { dist: 'সুনামগঞ্জ', thana: 'শান্তিগঞ্জ' }, 'dowarabazar': { dist: 'সুনামগঞ্জ', thana: 'দোয়ারাবাজার' },
        'doyarabazar': { dist: 'সুনামগঞ্জ', thana: 'দোয়ারাবাজার' }, 'doarabazar': { dist: 'সুনামগঞ্জ', thana: 'দোয়ারাবাজার' }, 'doara': { dist: 'সুনামগঞ্জ', thana: 'দোয়ারাবাজার' }, 'fulgazi': { dist: 'ফেনী', thana: 'ফুলগাজী' },
        'nasirnagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নাসিরনগর' }, 'kasba': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'কসবা' }, 'kosba': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'কসবা' }, 'burichang': { dist: 'কুমিল্লা', thana: 'বুড়িচং' },
        'monohorganj': { dist: 'কুমিল্লা', thana: 'মনোহরগঞ্জ' }, 'raipur': { dist: 'লক্ষ্মীপুর', thana: 'রায়পুর' }, 'begumganj': { dist: 'নোয়াখালী', thana: 'বেগমগঞ্জ' }, 'begmagunj': { dist: 'নোয়াখালী', thana: 'বেগমগঞ্জ' },
        'haimchar': { dist: 'চাঁদপুর', thana: 'হাইমচর' }, 'motlob': { dist: 'চাঁদপুর', thana: 'মতলব উত্তর' }, 'motlobuttar': { dist: 'চাঁদপুর', thana: 'মতলব উত্তর' }, 'faridganj': { dist: 'চাঁদপুর', thana: 'ফরিদগঞ্জ' },
        'faridgonj': { dist: 'চাঁদপুর', thana: 'ফরিদগঞ্জ' }, 'baghaichhari': { dist: 'রাঙ্গামাটি', thana: 'বাঘাইছড়ি' }, 'chandraghona': { dist: 'রাঙ্গামাটি', thana: 'চন্দ্রঘোনা' }, 'satkaniya': { dist: 'চট্টগ্রাম', thana: 'সাতকানিয়া' },
        'chandogao': { dist: 'চট্টগ্রাম', thana: 'চান্দগাঁও' }, 'dakup': { dist: 'খুলনা', thana: 'দাকোপ' }, 'dakop': { dist: 'খুলনা', thana: 'দাকোপ' }, 'paikgacha': { dist: 'খুলনা', thana: 'পাইকগাছা' },
        'paikgachha': { dist: 'খুলনা', thana: 'পাইকগাছা' }, 'sundarban': { dist: 'বাগেরহাট', thana: 'মোংলা' }, 'sundorbon': { dist: 'বাগেরহাট', thana: 'মোংলা' }, 'mathbaria': { dist: 'পিরোজপুর', thana: 'মঠবাড়িয়া' },
        'kathalia': { dist: 'ঝালকাঠি', thana: 'কাঁঠালিয়া' }, 'bakarganj': { dist: 'বরিশাল', thana: 'বাকেরগঞ্জ' }, 'agailjhara': { dist: 'বরিশাল', thana: 'আগৈলঝাড়া' }, 'dashmina': { dist: 'পটুয়াখালী', thana: 'দশমিনা' },
        'mirzaganj': { dist: 'পটুয়াখালী', thana: 'মির্জাগঞ্জ' }, 'pathorghata': { dist: 'বরগুনা', thana: 'পাথরঘাটা' }, 'patharghata': { dist: 'বরগুনা', thana: 'পাথরঘাটা' }, 'harinakundu': { dist: 'ঝিনাইদহ', thana: 'হরিণাকুণ্ডু' },
        'harinakunda': { dist: 'ঝিনাইদহ', thana: 'হরিণাকুণ্ডু' }, 'darsana': { dist: 'চুয়াডাঙ্গা', thana: 'দর্শনা' }, 'monirampur': { dist: 'যশোর', thana: 'মণিরামপুর' }, 'jhikorgachha': { dist: 'যশোর', thana: 'ঝিকরগাছা' },
        'jhikargacha': { dist: 'যশোর', thana: 'ঝিকরগাছা' }, 'muksudpur': { dist: 'গোপালগঞ্জ', thana: 'মুকসুদপুর' }, 'moksedpur': { dist: 'গোপালগঞ্জ', thana: 'মুকসুদপুর' }, 'mohammadpur': { dist: 'মাগুরা', thana: 'মহম্মদপুর' },
        'gobindaganj': { dist: 'গাইবান্ধা', thana: 'গোবিন্দগঞ্জ' }, 'gobindagonj': { dist: 'গাইবান্ধা', thana: 'গোবিন্দগঞ্জ' }, 'sadullapur': { dist: 'গাইবান্ধা', thana: 'সাদুল্লাপুর' }, 'sadulapur': { dist: 'গাইবান্ধা', thana: 'সাদুল্লাপুর' },
        'gabtoli': { dist: 'বগুড়া', thana: 'গাবতলী' }, 'sariakandi': { dist: 'বগুড়া', thana: 'সারিয়াকান্দি' }, 'panchbibi': { dist: 'জয়পুরহাট', thana: 'পাঁচবিবি' }, 'dhamairhat': { dist: 'নওগাঁ', thana: 'ধামইরহাট' },
        'dhammoirhat': { dist: 'নওগাঁ', thana: 'ধামইরহাট' }, 'haripur': { dist: 'ঠাকুরগাঁও', thana: 'হরিপুর' }, 'ruhia': { dist: 'ঠাকুরগাঁও', thana: 'রুহিয়া' }, 'chirirbandar': { dist: 'দিনাজপুর', thana: 'চিরিরবন্দর' }, 'kalukhali': { dist: 'রাজবাড়ী', thana: 'কালুখালী' }
    };
    const NORM_DIST_MAP = {};
    for (const [dist, aliases] of Object.entries(RAW_DIST_ALIASES)) { for (const alias of aliases) NORM_DIST_MAP[norm(alias)] = dist; }
    const NORM_THANA_MAP = {};
    for (const [kw, entry] of Object.entries(RAW_THANA_MAP)) NORM_THANA_MAP[norm(kw)] = entry;
    function matchPhoneticAlias(cleanNormalizedText) {
        if (!cleanNormalizedText) return null;
        const clean = norm(cleanNormalizedText);
        const sortedThanas = Object.keys(NORM_THANA_MAP).sort((a, b) => b.length - a.length);
        for (const th of sortedThanas) {
            if (clean.includes(th)) {
                if (th === 'tala' && (clean.includes('battala') || clean.includes('botola'))) continue;
                return NORM_THANA_MAP[th];
            }
        }
        const sortedDists = Object.keys(NORM_DIST_MAP).sort((a, b) => b.length - a.length);
        for (const dKey of sortedDists) { if (clean.includes(dKey)) return { dist: NORM_DIST_MAP[dKey], thana: 'সদর' }; }
        return null;
    }
    const getAliasesForDistrict = (districtBn) => RAW_DIST_ALIASES[districtBn] || [];
    function isFalsePositiveThana(thanaCandidate, fullText) {
        const normCandidate = norm(thanaCandidate), normFull = norm(fullText);
        return (normCandidate === 'tala' || normCandidate === 'তালা') && (normFull.includes('battala') || normFull.includes('বটতলা') || normFull.includes('বারইতলা') || normFull.includes('ঘাটতলা'));
    }
    function levenshtein(a, b) {
        const m = a.length, n = b.length, dp = Array.from({ length: m + 1 }, () => Array(n + 1).fill(0));
        for (let i = 0; i <= m; i++) dp[i][0] = i;
        for (let j = 0; j <= n; j++) dp[0][j] = j;
        for (let i = 1; i <= m; i++) for (let j = 1; j <= n; j++) dp[i][j] = Math.min(dp[i - 1][j] + 1, dp[i][j - 1] + 1, dp[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
        return dp[m][n];
    }
    function matchFuzzyDistrict(query) {
        if (!query || typeof query !== 'string') return null;
        const q = norm(query).replace(/ph/g, 'f').replace(/z/g, 'j').replace(/sh/g, 's').replace(/w/g, 'u').replace(/y/g, 'i');
        if (q.length < 3) return null;
        let bestDist = null, minScore = 999;
        for (const [dist, aliases] of Object.entries(RAW_DIST_ALIASES)) {
            for (const alias of aliases) {
                const a = norm(alias).replace(/ph/g, 'f').replace(/z/g, 'j').replace(/sh/g, 's').replace(/w/g, 'u').replace(/y/g, 'i');
                if (q === a || (q.length >= 4 && (q.includes(a) || a.includes(q)))) return { dist, score: 0 };
                const d = levenshtein(q, a);
                if (d < minScore) { minScore = d; bestDist = dist; }
            }
        }
        return ((minScore <= (q.length >= 7 ? 2 : (q.length >= 4 ? 1 : 0))) && bestDist) ? { dist: bestDist, score: minScore } : null;
    }
    function normStem(s) {
        return (s || '').normalize('NFC').toLowerCase()
            .replace(/\u09A1\u09BC|\u09A2\u09BC|[ড়ঢ়র]/g, 'র').replace(/\u09AF\u09BC/g, 'য').replace(/[ঁংঃ্ািীুূৃেৈোৌ]/g, '')
            .replace(/[কখঘ]/g, 'গ').replace(/[ঝয]/g, 'জ').replace(/[ণ]/g, 'ন').replace(/[থধডদ]/g, 'দ')
            .replace(/[পফভ]/g, 'ব').replace(/[শষ]/g, 'স').replace(/[টঠ]/g, 'ট').replace(/[চছ]/g, 'চ').replace(/[-_.,;:|/\s]/g, '').trim();
    }
    function matchClosestThana(query, thanasList) {
        if (!query || !thanasList || thanasList.length === 0) return null;
        const q = String(query).trim().toLowerCase(), low = q.replace(/[^a-z0-9\u0980-\u09FF]/g, '');
        if (/^(?:সাত্তার|সাদার|সাদর|সদর|সদোর|sattar|stadar|stader|sador|sodor|sadur|shadar)/i.test(low) || low.endsWith('সাত্তার') || low.endsWith('sattar') || low.endsWith('stadar') || low.endsWith('sadar')) return 'সদর';
        const nQ = normStem(q);
        if (nQ.length < 2) return null;
        let bestTh = null, bestSim = 0;
        for (const th of thanasList) {
            if (th === 'সদর') continue;
            const nT = normStem(th);
            if (nQ === nT || (nQ.length >= 4 && (nQ.includes(nT) || nT.includes(nQ)))) return th;
            const sim = 1 - (levenshtein(nQ, nT) / Math.max(nQ.length, nT.length));
            if (sim > bestSim) { bestSim = sim; bestTh = th; }
        }
        return (bestSim >= 0.58 && bestTh) ? bestTh : null;
    }
    return { norm, matchPhoneticAlias, getAliasesForDistrict, isFalsePositiveThana, matchFuzzyDistrict, matchClosestThana, RAW_THANA_MAP, RAW_DIST_ALIASES };
}));
