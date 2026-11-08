/**
 * BD Geo Intelligence Phonetic & Transliteration Aliases Engine
 * Resolves colloquial English/Bengali spellings, misspellings, and landmark mappings.
 * Strictly 200-300 lines limit (FAANG Modular Rule 3).
 * @package Khajurabazar
 * @version 3.879.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.BDGeoAliases = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    const norm = s => (s || '').toLowerCase().replace(/[\s\-_.,/|]+/g, '');

    // Canonical District Name Mapping for Common Bengali & English Phonetic Variants
    const RAW_DIST_ALIASES = {
        'ঢাকা': ['dhaka', 'dacca', 'sabar', 'hemayetpur', 'savar', 'keranigonj', 'dohar', 'dhamrai'],
        'চট্টগ্রাম': ['chattogram', 'chottagram', 'chittagong', 'ctg', 'chotogram', 'chattagram', 'chatagram', 'chottgram'],
        'কুমিল্লা': ['cumilla', 'comilla', 'kumilla', 'kumillah', 'komilla', 'qumilla'],
        'ব্রাহ্মণবাড়িয়া': ['brahmanbaria', 'brahman baria', 'brahmin baria', 'b baria', 'b,baria', 'b.baria', 'bbaria', 'baonbaria', 'bramhonbariya', 'bramhonbaria', 'বি-বাড়িয়া', 'বিবাড়িয়া', 'বি বাড়িয়া'],
        'সিলেট': ['sylhet', 'silet', 'shylet', 'syleth', 'সিলেত'],
        'মৌলভীবাজার': ['moulvibazar', 'moulavibazar', 'moulovibajar', 'mulobibazar', 'molvibazar', 'moulovibazar', 'মৌলভী বাজার'],
        'হবিগঞ্জ': ['habiganj', 'hobigonj', 'hobiganj', 'habigonj', 'হবি গঞ্জ'],
        'সুনামগঞ্জ': ['sunamganj', 'sunamgonj', 'সুনাম গঞ্জ'],
        'নোয়াখালী': ['noakhali', 'noakhally', 'noyakhali', 'noiakhali', 'নোয়াখালী'],
        'কিশোরগঞ্জ': ['kishoreganj', 'kishorgunj', 'kishorganj', 'কিশোর গঞ্জ'],
        'ময়মনসিংহ': ['mymensingh', 'moymonsingho', 'mymensing', 'ময়মন সিংহ'],
        'যশোর': ['jashore', 'jessore', 'জশোর'],
        'নওগাঁ': ['naogaon', 'nouga', 'nowgaon', 'নওগা'],
        'লক্ষ্মীপুর': ['lakshmipur', 'lakshipur', 'laxmipur', 'lokkhipur', 'lokkhibur', 'loksmipur', 'lokhipur', 'লক্ষীপুর'],
        'বরিশাল': ['barishal', 'barisal', 'borishal', 'borisal', 'বরিশাল', 'বরিসাল'],
        'কক্সবাজার': ['coxsbazar', 'coxsbazer', 'coxbazar', 'coxs bazar', 'cox bazar', "cox's bazar", 'কক্সবাজার', 'কক্স বাজার'],
        'দিনাজপুর': ['dinajpur', 'dinaspur', 'dinaj pur', 'দিনাজপুর'],
        'বাগেরহাট': ['bagerhat', 'bager hat', 'বাগেরহাট'],
        'চুয়াডাঙ্গা': ['chuadanga', 'chuadaga', 'cuadanga', 'cuadaga', 'chuyadanga', 'choyadanga', 'চুয়াডাঙ্গা', 'চুয়াডাঙ্গা'],
        'গাইবান্ধা': ['gaibandha', 'gaibanda', 'গাইবান্ধা'],
        'মানিকগঞ্জ': ['manikganj', 'manikgonj', 'মানিকগঞ্জ'],
        'রংপুর': ['rangpur', 'rongpur', 'রংপুর'],
        'পঞ্চগড়': ['panchagarh', 'পঞ্চগড়'],
        'ভোলা': ['bhola', 'ভোলা'],
        'নেত্রকোনা': ['netrokona', 'নেত্রকোনা'],
        'শরীয়তপুর': ['shariatpur', 'shoriyatpur', 'sariatpur', 'শরিয়তপুর'],
        'ঝালকাঠি': ['jhalokathi', 'jhalakathi', 'jhalakati', 'ঝালকাটি'],
        'পাবনা': ['pabna', 'পাবনা'],
        'ফরিদপুর': ['faridpur', 'ফরিদপুর'],
        'গাজীপুর': ['gazipur', 'gajipur', 'gajipura', 'gazipura', 'গাজিপুর'],
        'নারায়ণগঞ্জ': ['narayanganj', 'narayangonj', 'naraongonj', 'নারায়নগঞ্জ'],
        'টাঙ্গাইল': ['tangail', 'টাংগাইল'],
        'নরসিংদী': ['narsingdi', 'narsingdhi', 'নরসিংদি'],
        'রাজবাড়ী': ['rajbari', 'রাজবাড়ি'],
        'কুড়িগ্রাম': ['kurigram', 'কুড়িগ্রাম'],
        'ঠাকুরগাঁও': ['thakurgaon', 'thakurgaun', 'thakurgaw', 'takurgaw', 'takurgaon', 'ঠাকুরগাঁও']
    };

    // Landmark & Phonetic Thana Mappings to Specific District & Thana
    const RAW_THANA_MAP = {
        // Savar / Dhaka Landmarks
        'sabar': { dist: 'ঢাকা', thana: 'সাভার' },
        'savar': { dist: 'ঢাকা', thana: 'সাভার' },
        'hemayetpur': { dist: 'ঢাকা', thana: 'সাভার' },
        'jatrabari': { dist: 'ঢাকা', thana: 'যাত্রাবাড়ী' },
        'bashundhara': { dist: 'ঢাকা', thana: 'ভাটারা' },
        'bongsal': { dist: 'ঢাকা', thana: 'বংশাল' },
        'jinzira': { dist: 'ঢাকা', thana: 'কেরানীগঞ্জ' },
        'jinzirathana': { dist: 'ঢাকা', thana: 'কেরানীগঞ্জ' },
        'demra': { dist: 'ঢাকা', thana: 'ডেমরা' },

        // Brahmanbaria
        'nobingor': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নবীনগর' },
        'nobinagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নবীনগর' },
        'navinagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নবীনগর' },
        'navinagar.': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'নবীনগর' },
        'bijoynagar': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'বিজয়নগর' },
        'kasba': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'কসবা' },
        'ashuganj': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'আশুগঞ্জ' },
        'akhaura': { dist: 'ব্রাহ্মণবাড়িয়া', thana: 'আখাউড়া' },

        // Comilla
        'davider': { dist: 'কুমিল্লা', thana: 'দেবিদ্বার' },
        'debidwar': { dist: 'কুমিল্লা', thana: 'দেবিদ্বার' },
        'boroora': { dist: 'কুমিল্লা', thana: 'বরুড়া' },
        'barura': { dist: 'কুমিল্লা', thana: 'বরুড়া' },
        'daudkandi': { dist: 'কুমিল্লা', thana: 'দাউদকান্দি' },
        'muradnagar': { dist: 'কুমিল্লা', thana: 'মুরাদনগর' },
        'nangalkot': { dist: 'কুমিল্লা', thana: 'নাঙ্গলকোট' },

        // Barisal
        'kaunia': { dist: 'বরিশাল', thana: 'কাউনিয়া' },
        'rahmatpur': { dist: 'বরিশাল', thana: 'বাবুগঞ্জ' },
        'rahmotpur': { dist: 'বরিশাল', thana: 'বাবুগঞ্জ' },

        // Panchagarh, Bhola, Netrokona, Gaibandha
        'boda': { dist: 'পঞ্চগড়', thana: 'বোদা' },
        'borhanuddin': { dist: 'ভোলা', thana: 'বোরহানউদ্দিন' },
        'atpara': { dist: 'নেত্রকোনা', thana: 'আটপাড়া' },
        'fulchhari': { dist: 'গাইবান্ধা', thana: 'ফুলছড়ি' },
        'harirampur': { dist: 'মানিকগঞ্জ', thana: 'হরিরামপুর' },
        'sharsha': { dist: 'যশোর', thana: 'শার্শা' },
        'abhaynagar': { dist: 'যশোর', thana: 'অভয়নগর' },
        'keshabpur': { dist: 'যশোর', thana: 'কেশবপুর' },
        'morrelganj': { dist: 'বাগেরহাট', thana: 'মোড়েলগঞ্জ' },
        'batiaghata': { dist: 'খুলনা', thana: 'বটিয়াঘাটা' },
        'tarokhada': { dist: 'খুলনা', thana: 'তেরখাদা' },
        'terokhada': { dist: 'খুলনা', thana: 'তেরখাদা' },
        'sujanagar': { dist: 'পাবনা', thana: 'সুজানগর' },
        'shaistaganj': { dist: 'হবিগঞ্জ', thana: 'শায়েস্তাগঞ্জ' },
        'gajipura': { dist: 'গাজীপুর', thana: 'টঙ্গী' },
        'gazipura': { dist: 'গাজীপুর', thana: 'টঙ্গী' },
        'baliadagni': { dist: 'ঠাকুরগাঁও', thana: 'বালিয়াডাঙ্গী' },
        'baliadangi': { dist: 'ঠাকুরগাঁও', thana: 'বালিয়াডাঙ্গী' },
        'bakhergonj': { dist: 'বরিশাল', thana: 'বাকেরগঞ্জ' },
        'bissonath': { dist: 'সিলেট', thana: 'বিশ্বনাথ' },
        'sanbag': { dist: 'নোয়াখালী', thana: 'সেনবাগ' },

        // Noakhali
        'choidjobber': { dist: 'নোয়াখালী', thana: 'চরজব্বার' },
        'charjabbar': { dist: 'নোয়াখালী', thana: 'চরজব্বার' },
        'subarnachar': { dist: 'নোয়াখালী', thana: 'সুবর্ণচর' },
        'kabirhat': { dist: 'নোয়াখালী', thana: 'কবিরহাট' },

        // Jessore
        'jhikargacha': { dist: 'যশোর', thana: 'ঝিকরগাছা' },
        'jessoresadar': { dist: 'যশোর', thana: 'সদর' },

        // Sylhet & Moulvibazar
        'jointapur': { dist: 'সিলেট', thana: 'জৈন্তাপুর' },
        'jaintapur': { dist: 'সিলেট', thana: 'জৈন্তাপুর' },
        'sreemongol': { dist: 'মৌলভীবাজার', thana: 'শ্রীমঙ্গল' },
        'srimongol': { dist: 'মৌলভীবাজার', thana: 'শ্রীমঙ্গল' },
        'sreemangal': { dist: 'মৌলভীবাজার', thana: 'শ্রীমঙ্গল' },
        'rajnagar': { dist: 'মৌলভীবাজার', thana: 'রাজনগর' },
        'kamalganj': { dist: 'মৌলভীবাজার', thana: 'কমলগঞ্জ' },
        'kaspemnogor': { dist: 'মৌলভীবাজার', thana: 'রাজনগর' },

        // Kishoreganj & Mymensingh
        'kotiyadi': { dist: 'কিশোরগঞ্জ', thana: 'কটিয়াদী' },
        'kuliarchar': { dist: 'কিশোরগঞ্জ', thana: 'কুলিয়ারচর' },
        'phulpur': { dist: 'ময়মনসিংহ', thana: 'ফুলপুর' },
        'pagla': { dist: 'ময়মনসিংহ', thana: 'গফরগাঁও' },

        // Naogaon & Rajshahi
        'bodolgaci': { dist: 'নওগাঁ', thana: 'বদলগাছী' },
        'badalgachi': { dist: 'নওগাঁ', thana: 'বদলগাছী' },
        'godagari': { dist: 'রাজশাহী', thana: 'গোদাগাড়ী' },

        // Shariatpur & Madaripur
        'naria': { dist: 'শরীয়তপুর', thana: 'নড়িয়া' },
        'jajira': { dist: 'শরীয়তপুর', thana: 'জাজিরা' },
        'damudya': { dist: 'শরীয়তপুর', thana: 'ডামুড্যা' },
        'gosairhat': { dist: 'শরীয়তপুর', thana: 'গোসাইরহাট' },
        'vedorgonj': { dist: 'শরীয়তপুর', thana: 'ভেদরগঞ্জ' },
        'bhedarganj': { dist: 'শরীয়তপুর', thana: 'ভেদরগঞ্জ' },

        // Lakshmipur
        'bhavaniganj': { dist: 'লক্ষ্মীপুর', thana: 'সদর' },
        'raipur': { dist: 'লক্ষ্মীপুর', thana: 'রায়পুর' },

        // Tangail
        'dhanbadi': { dist: 'টাঙ্গাইল', thana: 'ধনবাড়ী' },
        'dhanbari': { dist: 'টাঙ্গাইল', thana: 'ধনবাড়ী' },

        // Habiganj
        'nabiganj': { dist: 'হবিগঞ্জ', thana: 'নবীগঞ্জ' },
        'nobigonj': { dist: 'হবিগঞ্জ', thana: 'নবীগঞ্জ' },
        'madhabpur': { dist: 'হবিগঞ্জ', thana: 'মাধবপুর' },
        'bahubal': { dist: 'হবিগঞ্জ', thana: 'বাহুবল' },
        'chunarughat': { dist: 'হবিগঞ্জ', thana: 'চুনারুঘাট' },
        'shayestaganj': { dist: 'হবিগঞ্জ', thana: 'শায়েস্তাগঞ্জ' },
        'baniachong': { dist: 'হবিগঞ্জ', thana: 'বানিয়াচং' },
        'ajmiriganj': { dist: 'হবিগঞ্জ', thana: 'আজমিরীগঞ্জ' },

        // Kurigram
        'rajibpur': { dist: 'কুড়িগ্রাম', thana: 'রাজিবপুর' },

        // Jhenaidah & Natore
        'shailkupa': { dist: 'ঝিনাইদহ', thana: 'শৈলকুপা' },
        'gurdaspur': { dist: 'নাটোর', thana: 'গুরুদাসপুর' },

        // Chittagong
        'mirsarai': { dist: 'চট্টগ্রাম', thana: 'মীরসরাই' },
        'jorarganj': { dist: 'চট্টগ্রাম', thana: 'মীরসরাই' },
        'raozan': { dist: 'চট্টগ্রাম', thana: 'রাউজান' },

        // Pabna & Kushtia
        'ishwardi': { dist: 'পাবনা', thana: 'ঈশ্বরদী' },
        'chatmohor': { dist: 'পাবনা', thana: 'চাটমোহর' },
        'mirpurmajihat': { dist: 'কুষ্টিয়া', thana: 'মিরপুর' }
    };

    // Precompute Normalized Lookups
    const NORM_DIST_MAP = {};
    for (const [dist, aliases] of Object.entries(RAW_DIST_ALIASES)) {
        for (const alias of aliases) {
            NORM_DIST_MAP[norm(alias)] = dist;
        }
    }

    const NORM_THANA_MAP = {};
    for (const [kw, entry] of Object.entries(RAW_THANA_MAP)) {
        NORM_THANA_MAP[norm(kw)] = entry;
    }

    /**
     * Finds explicit district or landmark match from phonetic aliases.
     * Prevents false positive matching of short strings like 'tala' in 'battala'.
     */
    function matchPhoneticAlias(cleanNormalizedText) {
        if (!cleanNormalizedText) return null;
        const clean = norm(cleanNormalizedText);

        // 1. Direct Thana / Landmark Index Scan (Longest Match First)
        const sortedThanas = Object.keys(NORM_THANA_MAP).sort((a, b) => b.length - a.length);
        for (const th of sortedThanas) {
            if (clean.includes(th)) {
                // Safeguard: Check false positive words like 'tala' in 'battala'
                if (th === 'tala' && (clean.includes('battala') || clean.includes('botola'))) continue;
                return NORM_THANA_MAP[th];
            }
        }

        // 2. Direct District Name Scan (Longest Match First)
        const sortedDists = Object.keys(NORM_DIST_MAP).sort((a, b) => b.length - a.length);
        for (const dKey of sortedDists) {
            if (clean.includes(dKey)) {
                return { dist: NORM_DIST_MAP[dKey], thana: 'সদর' };
            }
        }

        return null;
    }

    /**
     * Checks if a district has specific phonetic aliases to include in GEO_MAP.
     */
    function getAliasesForDistrict(districtBn) {
        return RAW_DIST_ALIASES[districtBn] || [];
    }

    /**
     * Guard to detect false positive matches in short names.
     */
    function isFalsePositiveThana(thanaCandidate, fullText) {
        const normCandidate = norm(thanaCandidate);
        const normFull = norm(fullText);
        if (normCandidate === 'tala' || normCandidate === 'তালা') {
            if (normFull.includes('battala') || normFull.includes('বটতলা') || normFull.includes('বারইতলা') || normFull.includes('ঘাটতলা')) {
                return true;
            }
        }
        return false;
    }

    function levenshtein(a, b) {
        const m = a.length, n = b.length;
        const dp = Array.from({ length: m + 1 }, () => Array(n + 1).fill(0));
        for (let i = 0; i <= m; i++) dp[i][0] = i;
        for (let j = 0; j <= n; j++) dp[0][j] = j;
        for (let i = 1; i <= m; i++) {
            for (let j = 1; j <= n; j++) {
                dp[i][j] = Math.min(dp[i - 1][j] + 1, dp[i][j - 1] + 1, dp[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            }
        }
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
        const maxAllowed = q.length >= 7 ? 2 : (q.length >= 4 ? 1 : 0);
        return (minScore <= maxAllowed && bestDist) ? { dist: bestDist, score: minScore } : null;
    }

    return {
        norm,
        matchPhoneticAlias,
        matchFuzzyDistrict,
        getAliasesForDistrict,
        isFalsePositiveThana,
        RAW_DIST_ALIASES,
        RAW_THANA_MAP,
        NORM_DIST_MAP
    };
}));
