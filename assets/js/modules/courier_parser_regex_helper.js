/**
 * Courier Bulk Parser Regex & Extraction Helper
 * Provides Bengali digit normalization, phone detection, COD/amount extraction, and label cleaning.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], () => factory(root));
    else if (typeof module === 'object' && module.exports) module.exports = factory(typeof global !== 'undefined' ? global : root);
    else root.CourierParserRegexHelper = factory(root);
}(typeof self !== 'undefined' ? self : this, function (root) {
    'use strict';

    const BN_DIGITS = {'০':'0','১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9'};
    const bnToEnDigits = str => (str || '').replace(/[০-৯]/g, d => BN_DIGITS[d] || d);

    function normalizeBDPhone(raw) {
        let d = bnToEnDigits(raw).replace(/\D/g, '');
        if (d.startsWith('8801') && d.length === 13) d = d.slice(2);
        if (d.length === 10 && d.startsWith('1')) d = '0' + d;
        return (/^01[3-9]\d{8}$/.test(d)) ? d : '';
    }

    function extractPhones(text) {
        const found = [], en = bnToEnDigits(text);
        const re = /(?<!\d)(?:\+?880|0{1,2}880)?[ \-.]?0?1[3-9](?:[ \-.()]?\d){8}(?!\d)/g;
        let m;
        while ((m = re.exec(en)) !== null) {
            const p = normalizeBDPhone(m[0]);
            if (p && !found.includes(p)) found.push(p);
        }
        return found;
    }

    const MONEY_RE = /(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম|price|amount|total|অ্যামাউন্ট|বিল|মোট|টোটাল)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-|\/(?!\d))/i;
    function extractAmount(line) {
        const en = bnToEnDigits(line).replace(/[,،]/g, '').replace(/0?1[3-9]\d{8}/g, '');
        const m = en.match(MONEY_RE);
        return m ? parseInt(m[1] || m[2] || '0', 10) : null;
    }

    function extractBareAmount(line) {
        const en = bnToEnDigits(line).replace(/[,،]/g, '').trim();
        const m = en.match(/^[^\dA-Za-zঀ-৿]*(\d{2,7})\s*(?:\/-)?[^\dA-Za-zঀ-৿]*$/);
        return (m && m[1].length < 10 && parseInt(m[1], 10) <= 999999) ? parseInt(m[1], 10) : null;
    }

    function extractQuantity(line) {
        const en = bnToEnDigits(line).toLowerCase();
        const explicitQty = en.match(/(?:^|\s)(?:qty|quantity|পরিমাণ|অর্ডার|order)\s*[:：\-=]?\s*(\d{1,3})/i);
        if (explicitQty) return parseInt(explicitQty[1], 10);
        const mult = en.match(/(?:^|\s)(?:x|×)\s*(\d{1,2})(?:\s|[.,;।\-=]|$)/i);
        if (mult) return parseInt(mult[1], 10);
        if (/(?:\d{1,2}\s*(?:pcs?|pis|pieces?|পিস|পিচ|টি|টা)\s*(?:pant|diaper|ডায়াপার|ডায়াপার|dp|ডিপি|baby|কাথা|কাঁথা|বালিশ|pillow|combos?|কম্বো|set|packs?|প্যাক))/i.test(en)) {
            const secondQty = en.match(/(?:pack|packet|প্যাকেট|সেট|set|বক্স|boxes)\s*[:：\-=]?\s*(\d{1,2})|(\d{1,2})\s*(?:pack|packet|প্যাকেট|সেট|set|বক্স|boxes)/i);
            if (secondQty) return parseInt(secondQty[1] || secondQty[2], 10);
            return 1;
        }
        const m = en.match(/(?:^|\D)(\d{1,3})\s*(?:pcs?|pis|pieces?|পিস|পিচ|টি|টা|প্যাকেট|জোড়া|জোড়া|বক্স|সেট|packs?|boxes|sets?|pairs?)(?:\s|[.,;।\-=]|$)/i);
        if (m) return parseInt(m[1], 10);
        if (/(?:diaper|pant|ডায়াপার|ডায়াপার|dp|ডিপি)/i.test(en)) return 1;
        return null;
    }

    const LOC_WORDS = 'district|jela|city|police\\s*station|thana|tana|upazila|union|village|market|area|post\\s*office|address|ঠিকানা|জেলা|থানা|উপজেলা|গ্রাম|বাজার|এলাকা';
    const LOC_LABEL_COLON_RE = new RegExp(`^\\s*(?:${LOC_WORDS})\\s*(?:\\([^)]*\\))?\\s*[:：\\-=]\\s*`, 'i');
    const LOC_LABEL_BARE_RE = new RegExp(`^\\s*(?:district|jela|police\\s*station|thana|upazila|village|address|ঠিকানা|জেলা|থানা|উপজেলা|গ্রাম)\\s+(?![:：\\-=])`, 'i');

    function stripLocationLabel(val) {
        let out = (val || '');
        for (let i = 0; i < 3; i++) {
            const next = out.replace(LOC_LABEL_COLON_RE, '').replace(LOC_LABEL_BARE_RE, '');
            if (next === out) break;
            out = next;
        }
        return out.trim().replace(/^[,\s]+|[,\s]+$/g, '');
    }

    function stripPhoneFromAddress(addr, phone) {
        if (!addr || !phone) return addr;
        return addr.replace(new RegExp(`(?:\\+?88)?0?${phone}`, 'g'), '').replace(/^[,\s]+|[,\s]+$/g, '');
    }

    const GEO_HINTS = /(রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|গ্রাম|থানা|উপজেলা|জেলা|ডাকঘর|মহল্লা|সেক্টর|ব্লক|লেন|নগর|ঢাকা|চট্টগ্রাম|খুলনা|বরিশাল|রাজশাহী|রংপুর|সিলেট|ময়মনসিংহ|শরীয়তপুর|road|house|holding|flat|bazar|thana|district|village|vill|gram|post|union|sector|sec|block|lane|area|station|market|ps|po|\bjo\b|\bzila\b|\bjela\b)/i;

    function splitNameAndAddress(line) {
        if (!line || typeof line !== 'string') return null;
        let clean = line.replace(/^\s*(?:address|ঠিকানা|এড্রেস|addr|station|village|market)\s*[:：\-=]\s*/i, '').trim();
        const honorificMatch = clean.match(/^((?:md\.?|mohammad|mohammed|mst\.?|dr\.?|engr\.?|বাবু|শ্রী|মোঃ|মো\.|মোছাঃ)\s+[A-Za-z\u0980-\u09FF\s.'’-]{2,30})[,\s|;।]+(.+)$/i);
        if (honorificMatch) {
            const potentialName = honorificMatch[1].trim();
            const rest = honorificMatch[2].trim();
            if (GEO_HINTS.test(rest) || rest.length >= 4) {
                return { name: potentialName, address: rest };
            }
        }
        const parts = clean.split(/[,|;।]+/);
        if (parts.length >= 2) {
            let first = parts[0].trim().replace(/^\s*mname\b[:：\-]?\s*/i, '').trim();
            if (/^M[A-Z][a-z]+/.test(first)) first = first.slice(1);
            const rest = parts.slice(1).join(', ').trim();
            const words = first.split(/\s+/);
            const geoResolver = (typeof root !== 'undefined' && root?.BDGeoIntelligence) || (typeof window !== 'undefined' && window.BDGeoIntelligence);
            const isGeo = (geoResolver?.resolveLocation && geoResolver.resolveLocation(first).matched)
                || (typeof require === 'function' ? (function() { try { return require('./bd_geo_intelligence.js').resolveLocation(first).matched; } catch(e) { return false; } })() : false);
            if (words.length >= 1 && words.length <= 4 && !/\d/.test(first) && !GEO_HINTS.test(first) && !isGeo && first.length <= 35 && /[A-Za-z\u0980-\u09FF]/.test(first)) {
                if (GEO_HINTS.test(rest) || rest.length >= 5) {
                    return { name: first, address: rest };
                }
            }
        }
        return null;
    }

    return {
        LOC_WORDS,
        MONEY_RE,
        bnToEnDigits,
        normalizeBDPhone,
        extractPhones,
        extractAmount,
        extractBareAmount,
        extractQuantity,
        stripLocationLabel,
        stripPhoneFromAddress,
        splitNameAndAddress
    };
}));
