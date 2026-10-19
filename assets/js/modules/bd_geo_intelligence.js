/**
 * BD Geo Intelligence Engine
 * Universal 64-District & Thana Resolver for Single & Bulk E-Commerce Dispatch.
 * Provides client-side instant phonetic resolution, Thana cascading, and zone mapping.
 * Strictly < 250 lines (FAANG Modular Rule 3).
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.BDGeoIntelligence = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    // 64 Districts with synonyms and key Thanas/Areas
    const GEO_MAP = {
        'ঢাকা': ['dhaka', 'ঢাকা', 'সাভার', 'কেরানীগঞ্জ', 'দোহার', 'ধামরাই', 'মিরপুর', 'উত্তরা', 'ধানমন্ডি', 'গুলশান', 'বনানী', 'মোহাম্মদপুর', 'যাত্রাবাড়ী', 'বাড্ডা', 'খিলগাঁও', 'রামপুরা', 'তেজগাঁও', 'পল্টন', 'মতিঝিল', 'লালবাগ', 'কামরাঙ্গীরচর', 'শ্যামপুর', 'ডেমরা', 'তুরাগ', 'খিলক্ষেত', 'ক্যান্টনমেন্ট', 'শাহবাগ', 'কলাবাগান', 'ওয়ারী', 'চকবাজার', 'ভাষানটেক', 'পল্লবী', 'কাফরুল', 'আদাবর'],
        'গাজীপুর': ['gazipur', 'গাজীপুর', 'টঙ্গী', 'কালিয়াকৈর', 'শ্রীপুর', 'কাপাসিয়া', 'কালীগঞ্জ', 'জয়দেবপুর', 'কোনাবাড়ী', 'বোর্ড বাজার', 'কাশিমপুর'],
        'নারায়ণগঞ্জ': ['narayanganj', 'নারায়ণগঞ্জ', 'সিদ্ধিরগঞ্জ', 'ফতুল্লা', 'রূপগঞ্জ', 'সোনারগাঁও', 'আড়াইহাজার', 'বন্দর', 'কাঁচপুর', 'চাষাড়া'],
        'চট্টগ্রাম': ['chattogram', 'chittagong', 'চট্টগ্রাম', 'চিটাগাং', 'ctg', 'পতেঙ্গা', 'হালিশহর', 'পাঁচলাইশ', 'কোতোয়ালী', 'ডবলমুরিং', 'চান্দগাঁও', 'বাকলিয়া', 'বায়েজিদ', 'পাহাড়তলী', 'খুলশী', 'কর্ণফুলী', 'সীতাকুণ্ড', 'মীরসরাই', 'হাটহাজারী', 'রাউজান', 'পটিয়া', 'আগ্রাবাদ', 'চকবাজার'],
        'সিলেট': ['sylhet', 'সিলেট', 'বিয়ানীবাজার', 'গোলাপগঞ্জ', 'বিশ্বনাথ', 'ফেঞ্চুগঞ্জ', 'বালাগঞ্জ', 'জকিগঞ্জ', 'কানাইঘাট', 'কোম্পানীগঞ্জ', 'দক্ষিণ সুরমা', 'আম্বরখানা', 'জিন্দাবাজার'],
        'রাজশাহী': ['rajshahi', 'রাজশাহী', 'বোয়ালিয়া', 'মতিহার', 'রাজপাড়া', 'পবা', 'গোদাগাড়ী', 'তানোর', 'বাগমারা', 'পুঠিয়া', 'চারঘাট', 'সাহেব বাজার'],
        'খুলনা': ['khulna', 'খুলনা', 'সোনাডাঙ্গা', 'খালিশপুর', 'দৌলতপুর', 'রূপসা', 'দিঘলিয়া', 'তেরখাদা', 'বটিয়াঘাটা', 'ডুমুরিয়া', 'ফুলতলা', 'পাইকগাছা'],
        'বরিশাল': ['barishal', 'বরিশাল', 'বাকেরগঞ্জ', 'বাবুগঞ্জ', 'উজিরপুর', 'বানারীপাড়া', 'গৌরনদী', 'আগৈলঝাড়া', 'মেহেন্দিগঞ্জ', 'মুলাদী'],
        'রংপুর': ['rangpur', 'রংপুর', 'মিঠাপুকুর', 'পীরগঞ্জ', 'পীরগাছা', 'কাউনিয়া', 'গঙ্গাচড়া', 'তারাগঞ্জ', 'বদরগঞ্জ'],
        'ময়মনসিংহ': ['mymensingh', 'ময়মনসিংহ', 'ত্রিশাল', 'ভালুকা', 'গফরগাঁও', 'মুক্তাগাছা', 'ফুলবাড়িয়া', 'ঈশ্বরগঞ্জ', 'গৌরীপুর', 'নান্দাইল', 'হালুয়াঘাট'],
        'কুমিল্লা': ['cumilla', 'comilla', 'কুমিল্লা', 'চৌদ্দগ্রাম', 'লাকসাম', 'দাউদকান্দি', 'দেবিদ্বার', 'মুরাদনগর', 'বুড়িচং', 'চান্দিনা', 'হোমনা', 'নাঙ্গলকোট'],
        'বগুড়া': ['bogura', 'bogra', 'বগুড়া', 'বগুড়া', 'শেরপুর', 'শাজাহানপুর', 'শিবগঞ্জ', 'সোনাতলা', 'গাবতলী', 'সারিয়াকান্দি', 'দুপচাঁচিয়া', 'কাহালু', 'ধুনট'],
        'যশোর': ['jashore', 'jessore', 'যশোর', 'ঝিকরগাছা', 'শার্শা', 'বেনাপোল', 'চৌগাছা', 'অভয়নগর', 'নওয়াপাড়া', 'মণিরামপুর', 'কেশবপুর'],
        'কক্সবাজার': ['coxsbazar', 'কক্সবাজার', 'চকরিয়া', 'টেকনাফ', 'উখিয়া', 'রামু', 'মহেশখালী', 'পেকুয়া', 'কুতুবদিয়া'],
        'নোয়াখালী': ['noakhali', 'নোয়াখালী', 'মাইজদী', 'বেগমগঞ্জ', 'চৌমুহনী', 'সেনবাগ', 'সোনাইমুড়ী', 'চাটখিল', 'কোম্পানীগঞ্জ', 'বসুরহাট', 'হাতিয়া', 'hatia', 'সুবর্ণচর', 'subarnachar', 'subarn char', 'কবিরহাট', 'kabirhat'],
        'ফেনী': ['feni', 'ফেনী', 'দাগনভূঞা', 'সোনাগাজী', 'ছাগলনাইয়া', 'পরশুরাম', 'ফুলগাজী', 'মহিপাল'],
        'ব্রাহ্মণবাড়িয়া': ['brahmanbaria', 'ব্রাহ্মণবাড়িয়া', 'বি-বাড়িয়া', 'আশুগঞ্জ', 'সরাইল', 'নবীনগর', 'কসবা', 'আখাউড়া', 'বাঞ্ছারামপুর'],
        'চাঁদপুর': ['chandpur', 'চাঁদপুর', 'হাজীগঞ্জ', 'শাহরাস্তি', 'কচুয়া', 'মতলব', 'ফরিদগঞ্জ'],
        'লক্ষ্মীপুর': ['lakshmipur', 'লক্ষ্মীপুর', 'রায়পুর', 'রামগঞ্জ', 'রামগতি', 'কমলনগর'],
        'টাঙ্গাইল': ['tangail', 'টাঙ্গাইল', 'মির্জাপুর', 'কালিহাতী', 'সখিপুর', 'বাসাইল', 'ঘাটাইল', 'মধুপুর', 'ধনবাড়ী', 'গোপালপুর'],
        'কিশোরগঞ্জ': ['kishoreganj', 'কিশোরগঞ্জ', 'ভৈরব', 'বাজিতপুর', 'কুলিয়ারচর', 'পাকুন্দিয়া', 'কটিয়াদী', 'হোসেনপুর', 'করিমগঞ্জ'],
        'নরসিংদী': ['narsingdi', 'নরসিংদী', 'মাধবদী', 'পলাশ', 'ঘোড়াশাল', 'শিবপুর', 'মনোহরদী', 'রায়পুরা'],
        'মানিকগঞ্জ': ['manikganj', 'মানিকগঞ্জ', 'সিংগাইর', 'সাটুরিয়া', 'ঘিওর', 'শিবালয়', 'হরিরামপুর'],
        'মুন্সীগঞ্জ': ['munshiganj', 'মুন্সীগঞ্জ', 'শ্রীনগর', 'সিরাজদিখান', 'লৌহজং', 'টঙ্গীবাড়ী', 'গজারিয়া'],
        'ফরিদপুর': ['faridpur', 'ফরিদপুর', 'ভাঙ্গা', 'বোয়ালমারী', 'মধুখালী', 'নগরকান্দা', 'সদরপুর'],
        'মাদারীপুর': ['madaripur', 'মাদারীপুর', 'শিবচর', 'কালকিনি', 'রাজৈর'],
        'শরীয়তপুর': ['shariatpur', 'শরীয়তপুর', 'জাজিরা', 'নড়িয়া', 'ভেদরগঞ্জ', 'ডামুড্যা'],
        'গোপালগঞ্জ': ['gopalganj', 'গোপালগঞ্জ', 'টুঙ্গিপাড়া', 'কোটালীপাড়া', 'মুকসুদপুর', 'কাশিয়ানী'],
        'রাজবাড়ী': ['rajbari', 'রাজবাড়ী', 'গোয়ালন্দ', 'পাংশা', 'বালিয়াকান্দি'],
        'দিনাজপুর': ['dinajpur', 'দিনাজপুর', 'বীরগঞ্জ', 'পার্বতীপুর', 'ফুলবাড়ী', 'বিরামপুর', 'হাকিমপুর', 'হিলি', 'চিরিরবন্দর'],
        'পাবনা': ['pabna', 'পাবনা', 'ঈশ্বরদী', 'সাঁথিয়া', 'বেড়া', 'সুজানগর', 'চাটমোহর'],
        'সিরাজগঞ্জ': ['sirajganj', 'সিরাজগঞ্জ', 'শাহজাদপুর', 'উল্লাপাড়া', 'বেলকুচি', 'রায়গঞ্জ', 'তাড়াশ'],
        'নাটোর': ['natore', 'নাটোর', 'সিংড়া', 'বড়াইগ্রাম', 'গুরুদাসপুর', 'লালপুর', 'বাগাতিপাড়া'],
        'নওগাঁ': ['naogaon', 'নওগাঁ', 'বদলগাছী', 'মহাদেবপুর', 'পত্নীতলা', 'সাপাহার', 'মান্দা'],
        'চাঁপাইনবাবগঞ্জ': ['chapainawabganj', 'চাঁপাইনবাবগঞ্জ', 'শিবগঞ্জ', 'গোমস্তাপুর', 'নাচোল', 'ভোলাহাট'],
        'জয়পুরহাট': ['joypurhat', 'জয়পুরহাট', 'পাঁচবিবি', 'কালাই', 'ক্ষেতলাল', 'আক্কেলপুর'],
        'কুষ্টিয়া': ['kushtia', 'কুষ্টিয়া', 'কুমারখালী', 'খোকসা', 'মিরপুর', 'ভেড়ামারা', 'দৌলতপুর'],
        'ঝিনাইদহ': ['jhenaidah', 'ঝিনাইদহ', 'কালীগঞ্জ', 'কোটচাঁদপুর', 'মহেশপুর', 'শৈলকুপা', 'হরিণাকুণ্ডু'],
        'চুয়াডাঙ্গা': ['chuadanga', 'চুয়াডাঙ্গা', 'আলমডাঙ্গা', 'দামুড়হুদা', 'জীবননগর'],
        'মেহেরপুর': ['meherpur', 'মেহেরপুর', 'গাংনী', 'মুজিবনগর'],
        'মাগুরা': ['magura', 'মাগুরা', 'শ্রীপুর', 'মহম্মদপুর', 'শালিখা'],
        'নড়াইল': ['narail', 'নড়াইল', 'লোহাগড়া', 'কালিয়া'],
        'সাতক্ষীরা': ['satkhira', 'সাতক্ষীরা', 'কলারোয়া', 'তালা', 'আশাশুনি', 'দেবহাটা', 'শ্যামনগর'],
        'বাগেরহাট': ['bagerhat', 'বাগেরহাট', 'ফকিরহাট', 'মোল্লাহাট', 'চিতলমারী', 'মোংলা', 'রামপাল'],
        'জামালপুর': ['jamalpur', 'জামালপুর', 'সরিষাবাড়ী', 'মেলান্দহ', 'ইসলামপুর', 'দেওয়ানগঞ্জ', 'মাদারগঞ্জ'],
        'শেরপুর': ['sherpur', 'শেরপুর', 'নকলা', 'নালিতাবাড়ী', 'শ্রীবরদী', 'ঝিনাইগাতী'],
        'নেত্রকোনা': ['netrokona', 'নেত্রকোনা', 'কেন্দুয়া', 'মদন', 'মোহনগঞ্জ', 'বারহাট্টা', 'দুর্গাপুর'],
        'মৌলভীবাজার': ['moulvibazar', 'মৌলভীবাজার', 'শ্রীমঙ্গল', 'কুলাউড়া', 'কমলগঞ্জ', 'বড়লেখা'],
        'হবিগঞ্জ': ['habiganj', 'হবিগঞ্জ', 'মাধবপুর', 'চুনারুঘাট', 'বাহুবল', 'নবীগঞ্জ', 'বানিয়াচং'],
        'সুনামগঞ্জ': ['sunamganj', 'সুনামগঞ্জ', 'ছাতক', 'জগন্নাথপুর', 'দিরাই', 'তাহিরপুর'],
        'পটুয়াখালী': ['patuakhali', 'পটুয়াখালী', 'কলাপাড়া', 'কুয়াকাটা', 'গলাচিপা', 'বাউফল'],
        'ভোলা': ['bhola', 'ভোলা', 'চরফ্যাশন', 'লালমোহন', 'বোরহানউদ্দিন', 'দৌলতখান'],
        'পিরোজপুর': ['pirojpur', 'পিরোজপুর', 'ভান্ডারিয়া', 'মঠবাড়িয়া', 'স্বরূপকাঠি', 'নাজিরপুর'],
        'ঝালকাঠি': ['jhalokati', 'ঝালকাঠি', 'নলছিটি', 'রাজাপুর', 'কাঁঠালিয়া'],
        'বরগুনা': ['barguna', 'বরগুনা', 'আমতলী', 'পাথরঘাটা', 'বেতাগী', 'বামনা'],
        'কুড়িগ্রাম': ['kurigram', 'কুড়িগ্রাম', 'উলিপুর', 'নাগেশ্বরী', 'ভূরুঙ্গামারী', 'রৌমারী'],
        'গাইবান্ধা': ['gaibandha', 'গাইবান্ধা', 'গোবিন্দগঞ্জ', 'পলাশবাড়ী', 'সুন্দরগঞ্জ', 'সাদুল্লাপুর'],
        'নীলফামারী': ['nilphamari', 'নীলফামারী', 'সৈয়দপুর', 'ডোমার', 'ডিমলা', 'জলঢাকা'],
        'লালমনিরহাট': ['lalmonirhat', 'লালমনিরহাট', 'হাতীবান্ধা', 'কালীগঞ্জ', 'পাটগ্রাম'],
        'ঠাকুরগাঁও': ['thakurgaon', 'ঠাকুরগাঁও', 'পীরগঞ্জ', 'রাণীশংকৈল', 'বালিয়াডাঙ্গী'],
        'পঞ্চগড়': ['panchagarh', 'পঞ্চগড়', 'তেঁতুলিয়া', 'বোদা', 'দেবীগঞ্জ', 'আটোয়ারী'],
        'রাঙ্গামাটি': ['rangamati', 'রাঙ্গামাটি', 'কাপ্তাই', 'বাঘাইছড়ি', 'লংগদু'],
        'বান্দরবান': ['bandarban', 'বান্দরবান', 'লামা', 'আলীকদম', 'নাইক্ষ্যংছড়ি', 'রুমা'],
        'খাগড়াছড়ি': ['khagrachhari', 'খাগড়াছড়ি', 'মাটিরাঙ্গা', 'রামগড়', 'দীঘিনালা']
    };

    const ALL_DISTRICTS = Object.keys(GEO_MAP);

    const normText = function(s) {
        return (s || '').toLowerCase()
            .replace(/য়/g, 'য়').replace(/ড়/g, 'ড়').replace(/ঢ়/g, 'ঢ়').replace(/িয়/g, 'িয়')
            .replace(/ী/g, 'ি').replace(/ূ/g, 'ু');
    };

    // Pre-compiled District Identifiers for Pass-1 Deterministic Matching
    const DISTRICT_IDENTIFIERS = {};
    for (const dist of ALL_DISTRICTS) {
        const aliases = [dist.toLowerCase()];
        const list = GEO_MAP[dist];
        if (list[0]) aliases.push(list[0].toLowerCase());
        if (list[1] && list[1] !== dist) aliases.push(list[1].toLowerCase());
        if (dist === 'চট্টগ্রাম') aliases.push('চিটাগাং', 'ctg');
        if (dist === 'কুমিল্লা') aliases.push('comilla');
        if (dist === 'বগুড়া') aliases.push('bogra', 'বগুড়া');
        if (dist === 'যশোর') aliases.push('jessore');
        if (dist === 'ব্রাহ্মণবাড়িয়া') aliases.push('বি-বাড়িয়া', 'ব্রাহ্মনবাড়িয়া', 'বিবাড়িয়া');
        if (dist === 'কক্সবাজার') aliases.push('কক্স বাজার');
        DISTRICT_IDENTIFIERS[dist] = aliases;
    }

    const THANA_CANONICAL = {
        'hatia': 'হাতিয়া', 'subarnachar': 'সুবর্ণচর', 'subarn char': 'সুবর্ণচর', 'kabirhat': 'কবিরহাট',
        'savar': 'সাভার', 'uttara': 'উত্তরা', 'mirpur': 'মিরপুর', 'dhanmondi': 'ধানমন্ডি', 'gulshan': 'গুলশান'
    };

    const isDistrictAlias = function (term, dist) {
        if (!term || !dist) return false;
        const norm = normText(term);
        const aliases = DISTRICT_IDENTIFIERS[dist] || [];
        return aliases.some(a => normText(a) === norm);
    };

    return {
        getDistricts: function () {
            return ALL_DISTRICTS.slice();
        },

        getThanas: function (district) {
            if (!district || !GEO_MAP[district]) return ['সদর'];
            const thanas = ['সদর'];
            const list = GEO_MAP[district];
            for (let i = 1; i < list.length; i++) {
                const item = list[i];
                if (/[\u0980-\u09FF]/.test(item) && !isDistrictAlias(item, district) && !thanas.includes(item)) {
                    thanas.push(item);
                }
            }
            return thanas;
        },

        resolveLocation: function (rawText) {
            if (!rawText || typeof rawText !== 'string') {
                return { district: '', thana: '', delivery_zone: 'inside', matched: false };
            }
            const clean = normText(rawText);
            let foundDist = '', foundThana = '';

            // Pass 1: Explicit 64-District Matching (Top Priority)
            const matchedDists = [];
            for (const [dist, aliases] of Object.entries(DISTRICT_IDENTIFIERS)) {
                for (const alias of aliases) {
                    const normAlias = normText(alias);
                    if (clean.includes(normAlias)) {
                        matchedDists.push(dist);
                        break;
                    }
                }
            }

            if (matchedDists.length > 0) {
                let bestDist = matchedDists[0];
                let bestScore = -1;
                let bestThana = '';

                for (const dist of matchedDists) {
                    let score = 5;
                    let localThana = '';
                    const list = GEO_MAP[dist] || [];
                    // Search thanas of this candidate district
                    for (let i = 1; i < list.length; i++) {
                        const th = list[i];
                        if (isDistrictAlias(th, dist)) continue;
                        if (clean.includes(normText(th))) {
                            localThana = th;
                            score += 10;
                            break;
                        }
                    }
                    if (score > bestScore) {
                        bestScore = score;
                        bestDist = dist;
                        bestThana = localThana;
                    }
                }
                foundDist = bestDist;
                foundThana = THANA_CANONICAL[bestThana] || bestThana || 'সদর';
            } else {
                // Pass 2: Implicit Thana / Area Matching (when district is omitted)
                let longestThanaLen = 0;
                for (const [dist, keywords] of Object.entries(GEO_MAP)) {
                    for (let i = 1; i < keywords.length; i++) {
                        const th = keywords[i];
                        if (isDistrictAlias(th, dist)) continue;
                        const normTh = normText(th);
                        if (clean.includes(normTh) && normTh.length > longestThanaLen) {
                            longestThanaLen = normTh.length;
                            foundDist = dist;
                            foundThana = THANA_CANONICAL[th] || th;
                        }
                    }
                }
            }

            if (!foundThana || foundThana === foundDist) {
                foundThana = 'সদর';
            }

            const zone = (foundDist === 'ঢাকা') ? 'inside' : 'outside';
            return {
                district: foundDist,
                thana: foundThana,
                delivery_zone: zone,
                matched: Boolean(foundDist)
            };
        },

        isDhaka: function (district) {
            return district === 'ঢাকা';
        }
    };
}));
