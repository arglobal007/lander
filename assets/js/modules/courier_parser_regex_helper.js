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

    const MONEY_RE = /(?:৳|tk\.?|tik|tka|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম|price|amount|total|bill|বিল|অ্যামাউন্ট|মোট|টোটাল|cost)\s*[:：ঃ=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|tik|tka|taka|টাকা|bdt|ট(?![া-ৌ])|\/-|\/(?!\d))/i;
    function extractAmount(line) {
        const en = bnToEnDigits(line).replace(/[,،]/g, '').replace(/0?1[3-9]\d{8}/g, '');
        const m = en.match(MONEY_RE);
        if (m) return parseInt(m[1] || m[2] || '0', 10);
        const endAmt = en.match(/(?:pant|diaper|ডায়াপার|button|বাটন|baton|pcs?|pis|pic|pics|pc|পিস)\s+(\d{3,5})\s*$/i);
        if (endAmt) return parseInt(endAmt[1], 10);
        return null;
    }

    function extractBareAmount(line) {
        const en = bnToEnDigits(line).replace(/[,،]/g, '').trim();
        const m = en.match(/^[^\dA-Za-zঀ-৿]*(\d{2,7})\s*(?:\/-|\/)?[^\dA-Za-zঀ-৿]*$/);
        return (m && m[1].length < 10 && parseInt(m[1], 10) <= 999999) ? parseInt(m[1], 10) : null;
    }

    function extractQuantity(line) {
        const en = bnToEnDigits(line).toLowerCase();
        const explicitQty = en.match(/(?:^|\s)(?:qty|quantity|পরিমাণ|অর্ডার|order)\s*[:：ঃ\-=]?\s*(\d{1,3})/i);
        if (explicitQty) return parseInt(explicitQty[1], 10);
        const mult = en.match(/(?:^|\s)(?:x|×)\s*(\d{1,2})(?:\s|[.,;।\-=]|$)/i);
        if (mult) return parseInt(mult[1], 10);
        if (/(?:\d{1,2}\s*(?:pcs?|pis|pieces?|পিস|পিচ|টি|টা)\s*(?:pant|diaper|ডায়াপার|ডায়াপার|dp|ডিপি|button|baton|batton|bottom|botom|botton|বাটন|বটম|বাটম|বোতাম|baby|কাথা|কাঁথা|বালিশ|pillow|combos?|কম্বো|set|packs?|প্যাক))/i.test(en)) {
            const secondQty = en.match(/(?:pack|packet|প্যাকেট|সেট|set|বক্স|boxes)\s*[:：ঃ\-=]?\s*(\d{1,2})|(\d{1,2})\s*(?:pack|packet|প্যাকেট|সেট|set|বক্স|boxes)/i);
            if (secondQty) return parseInt(secondQty[1] || secondQty[2], 10);
            return 1;
        }
        const m = en.match(/(?:^|\D)(\d{1,3})\s*(?:pcs?|pis|pieces?|পিস|পিচ|টি|টা|প্যাকেট|জোড়া|জোড়া|বক্স|সেট|packs?|boxes|sets?|pairs?)(?:\s|[.,;।\-=]|$)/i);
        if (m) return parseInt(m[1], 10);
        if (/(?:diaper|pant|ডায়াপার|ডায়াপার|dp|ডিপি|button|baton|batton|bottom|botom|botton|বাটন|বটম)/i.test(en)) return 1;
        return null;
    }

    const LOC_WORDS = 'district|jela|zilla|zila|jila|city|police\\s*station|thana|tana|upazila|union|village|market|area|post\\s*office|address|ঠিকানা|এড্রেস|জেলা|থানা|উপজেলা|গ্রাম|বাজার|এলাকা';
    const LOC_LABEL_COLON_RE = new RegExp(`^\\s*(?:${LOC_WORDS})\\s*(?:\\([^)]*\\))?\\s*[:：ঃ\\-=]\\s*`, 'i');
    const LOC_LABEL_BARE_RE = new RegExp(`^\\s*(?:district|jela|zilla|zila|jila|police\\s*station|thana|upazila|village|address|ঠিকানা|এড্রেস|জেলা|থানা|উপজেলা|গ্রাম)\\s+(?![:：ঃ\\-=])`, 'i');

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
        if (!addr || !phone) return addr || '';
        const digitsOnly = s => bnToEnDigits(s).replace(/\D/g, '');
        const segs = addr.split(/[\n,;/|]+/).filter(seg => {
            const d = digitsOnly(seg);
            const textOnly = seg.replace(/(?:\+?88)?0?1[3-9]\d{8}/g, '').replace(/[0-9০-৯\s\-.,:()]+/g, '').trim();
            if ((d === phone || (d.includes(phone) && d.length <= 14)) && textOnly.length < 3) return false;
            return true;
        });
        const joined = segs.join(', ');
        return joined.replace(new RegExp('(?:\\+?880|0{1,2}880)?[ \\-.]?0?' + phone.replace(/^0/, '') + '(?:\\b|(?=\\D))', 'g'), ' ')
            .replace(/\s{2,}/g, ' ').replace(/^[,\s]+|[,\s]+$/g, '').trim();
    }

    const GEO_HINTS = /(রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|গ্রাম|থানা|উপজেলা|জেলা|ডাকঘর|মহল্লা|সেক্টর|ব্লক|লেন|নগর|ঢাকা|চট্টগ্রাম|খুলনা|বরিশাল|রাজশাহী|রংপুর|সিলেট|ময়মনসিংহ|শরীয়তপুর|road|house|holding|flat|bazar|thana|district|village|vill|gram|post|union|sector|sec|block|lane|area|station|market|ps|po|\bjo\b|\bzila\b|\bjela\b)/i;

    function splitNameAndAddress(line, geoEngine) {
        if (!line || typeof line !== 'string' || extractPhones(line).length > 0) return null;
        if (/^\s*(?:address|addres|ঠিকানা|এড্রেস|addr)\s*[:：ঃ\-=]/i.test(line)) {
            return { name: '', address: line.replace(/^\s*(?:address|addres|ঠিকানা|এড্রেস|addr)\s*[:：ঃ\-=]\s*/i, '').trim() };
        }
        let clean = line.replace(/^\s*(?:address|ঠিকানা|এড্রেস|addr|station|village|market)\s*[:：ঃ\-=]\s*/i, '').trim();
        const namePfx = clean.match(/^(?:name|নাম|nam\b|mname|customer|গ্রাহক|কাস্টমার)\s*[:：ঃ\-=]\s*([A-Za-z\u0980-\u09FF\s.'’-]{2,30})[,\s|;।]+(.+)$/i);
        if (namePfx) return { name: namePfx[1].trim(), address: namePfx[2].trim() };
        const honorificMatch = clean.match(/^((?:md\.?|mohammad|mohammed|mst\.?|dr\.?|engr\.?|বাবু|শ্রী|মোঃ|মো\.|মোছাঃ)\s+[A-Za-z\u0980-\u09FF\s.'’-]{2,30})[,\s|;।]+(.+)$/i);
        if (honorificMatch && (GEO_HINTS.test(honorificMatch[2]) || honorificMatch[2].length >= 4)) {
            return { name: honorificMatch[1].trim(), address: honorificMatch[2].trim() };
        }
        const cuts = clean.split(/[,\/|।]+/).map(s => s.trim()).filter(Boolean);
        if (cuts.length >= 2) {
            const isPhone = s => /^(?:\+?880?|0)?1[3-9]\d{8}$/.test((s || '').replace(/\D/g, ''));
            if (isPhone(cuts[0])) {
                const p2Name = cuts[1], p2Addr = cuts.slice(2).join(', ').trim();
                if (p2Name && p2Name.length >= 2 && p2Name.length <= 40 && !GEO_HINTS.test(p2Name) && !isPhone(p2Name)) {
                    return { name: p2Name, address: p2Addr };
                }
            }
            const p1 = cuts[0], p2 = cuts.slice(1).join(', ').trim();
            if (p1.length >= 2 && p1.length <= 40 && !GEO_HINTS.test(p1) && !isPhone(p1)) {
                if (geoEngine && typeof geoEngine.resolveLocation === 'function') {
                    const g = geoEngine.resolveLocation(p2);
                    if (g && g.matched && g.district) return { name: p1, address: p2 };
                } else if (GEO_HINTS.test(p2)) {
                    return { name: p1, address: p2 };
                }
            }
        }
        return null;
    }

    const KNOWN_SIZE_WORDS = 'free\\s*size|extra\\s*large|small|medium|large|xxxl|xxl|xl|xs|3l\\+3xl|3l|6xl|ডাবল\\s*এক্সেল|এক্সএক্সএল|এক্সএল|এক্সেল|স্মল|লার্জ|মিডিয়াম|(?:এম|এল|এস)(?![\\u0980-\\u09FF])';
    const SINGLE_ENG = '[sml]';
    const LEAD_SIZE_RE = new RegExp('^(?:(?:(?:' + KNOWN_SIZE_WORDS + ')|(?:' + SINGLE_ENG + '(?=[\\u0980-\\u09FF]|[-:–—/() ])))[-:–—/() ]*)+', 'i');
    const TRAIL_SIZE_RE = new RegExp('(?:[-:–—/() ]+(?:' + KNOWN_SIZE_WORDS + '|' + SINGLE_ENG + ')[()]*)+$', 'i');

    function cleanCustomerNameAndExtractSize(rawName, existingSize = '') {
        if (!rawName) return { name: '', size: existingSize };
        let nm = rawName.replace(/^\s*(?:name|নাম|nam\b|mname|customer|গ্রাহক|কাস্টমার)\s*[:：ঃ\-=]?\s*/i, '').trim();
        let detectedSize = existingSize;
        const lm = nm.match(LEAD_SIZE_RE);
        if (lm) {
            if (!detectedSize) detectedSize = lm[0].replace(/[-:–—/() ]+/g, '').trim();
            nm = nm.slice(lm[0].length).trim();
        }
        const tm = nm.match(TRAIL_SIZE_RE);
        if (tm) {
            if (!detectedSize) detectedSize = tm[0].replace(/[-:–—/() ]+/g, '').trim();
            nm = nm.replace(TRAIL_SIZE_RE, '').trim();
        }
        nm = nm.replace(/^M(?=[A-Z][a-z])/, '').trim();
        return { name: nm, size: detectedSize };
    }

    const MULTI_SIZE_RE = /(?:(?:(?:size|সাইজ)\s*[:=]?\s*)?(?:[SMLsml]|XXXL|XXL|3XL|2XL|XL|XS|3L|6XL|এম|এল|এস|এক্সএল)\s*[-=:'\s]?\s*\d+\s*(?:ta|টা|টি|pcs?|pis|pc)?|\d+\s*(?:ta|টা|টি|pcs?|pis|pc)?\s*[-=:'\s]?\s*(?:[SMLsml]|XXXL|XXL|3XL|2XL|XL|XS|3L|6XL|এম|এল|এস|এক্সএল))(?:\s*[\/+,&|—–\-]\s*(?:(?:(?:size|সাইজ)\s*[:=]?\s*)?(?:[SMLsml]|XXXL|XXL|3XL|2XL|XL|XS|3L|6XL|এম|এল|এস|এক্সএল)\s*[-=:'\s]?\s*\d+\s*(?:ta|টা|টি|pcs?|pis|pc)?|\d+\s*(?:ta|টা|টি|pcs?|pis|pc)?\s*[-=:'\s]?\s*(?:[SMLsml]|XXXL|XXL|3XL|2XL|XL|XS|3L|6XL|এম|এল|এস|এক্সএল)))+/i;

    function extractMultiSize(text) {
        if (!text) return null;
        const m = text.match(MULTI_SIZE_RE);
        if (m) return m[0].replace(/^(?:size|সাইজ)\s*[:=]?\s*/i, '').trim();
        const lines = text.split(/\r?\n/).map(l => l.trim());
        const sizeLines = lines.filter(l => /^(?:[SMLsml]|XXXL|XXL|3XL|2XL|XL|XS|3L|6XL)\s*[-=:]\s*\d+\s*(?:ta|টা|টি)?$/i.test(l));
        if (sizeLines.length >= 2) return sizeLines.join(' / ');
        return null;
    }

    function sumMultiSizeQty(sizeStr) {
        if (!sizeStr) return null;
        const en = bnToEnDigits(sizeStr);
        const digits = [];
        const re = /(?:([SMLsml]|XXXL|XXL|3XL|2XL|XL|XS|3L|6XL)\s*[-=:']?\s*(\d{1,2})|(\d{1,2})\s*[-=:']?\s*(?:ta|টা|টি)?\s*([SMLsml]|XXXL|XXL|3XL|2XL|XL|XS|3L|6XL))/gi;
        let m;
        while ((m = re.exec(en)) !== null) {
            const qty = parseInt(m[2] || m[3], 10);
            if (!isNaN(qty)) digits.push(qty);
        }
        return digits.length >= 2 ? digits.reduce((a, b) => a + b, 0) : null;
    }

    const TRAIL_PROD_RE = /(?:[,;।|]+|\s+)(?:([০-৯0-9]+\s*(?:pcs?|pis|pic|pics|pc|পিস)\s*(?:dgl|diaper|ডায়াপার|ডায়াপার|baton|বাটন|pant|প্যান্ট|dg)?|[০-৯0-9]+\s*(?:dgl|dg|diaper|ডায়াপার|ডায়াপার|baton|বাটন|pant|প্যান্ট)|(?:dgl|diaper|ডায়াপার|ডায়াপার|baton|বাটন|pant|প্যান্ট))\s*)$/i;

    function cleanAddressAndExtractProduct(rawAddr) {
        if (!rawAddr) return { address: '', extractedProduct: '' };
        let addr = rawAddr.replace(/^[\s,;:।|*~_#=-]+/, '').trim();
        let extractedProduct = '';
        const m = addr.match(TRAIL_PROD_RE);
        if (m) {
            extractedProduct = (m[1] || m[0]).replace(/^[,;।|\s]+|[,;।|\s]+$/g, '').trim();
            addr = addr.slice(0, m.index).replace(/[,;।|\s]+$/, '').trim();
        }
        const abbrev = addr.match(/(?:[;:]\s*(?:di|dp|pant|baton|bottom))\s*$/i);
        if (abbrev) {
            if (!extractedProduct) extractedProduct = abbrev[0].replace(/^[;:\s]+/, '');
            addr = addr.slice(0, abbrev.index).trim();
        }
        addr = addr.replace(/^[\s,;:।|*~_#=-]+|[\s,;:।|*~_#=-]+$/g, '').trim();
        return { address: addr, extractedProduct };
    }

    function extractProductFromAmountLine(line, productRegex, moneyRegex) {
        if (!line || !productRegex || !productRegex.test(line)) return null;
        const re = moneyRegex || MONEY_RE;
        const p = line.replace(re, '').replace(/^[,\s:：\-=|*~]+|[,\s:：\-=|*~]+$/g, '').trim();
        return p && p.length >= 2 ? p : null;
    }

    function cleanStickerAddressLine(line) {
        if (!line) return '';
        const stripped = stripLocationLabel(line);
        return stripped.replace(/^[📍👤\s,;:।|*~_#=-]+|[📍👤\s,;:।|*~_#=-]+$/g, '').trim();
    }

    function cleanPackagingNoteFromSize(sizeStr) {
        if (!sizeStr) return { size: '', note: '' };
        let size = sizeStr, note = '';
        const m = size.match(/\[([^\]]*)\]/);
        if (m) { note = m[0]; size = size.replace(/\[[^\]]*\]/g, '').trim(); }
        return { size, note };
    }

    return {
        LOC_WORDS,
        MONEY_RE,
        MULTI_SIZE_RE,
        bnToEnDigits,
        normalizeBDPhone,
        extractPhones,
        extractAmount,
        extractBareAmount,
        extractQuantity,
        extractMultiSize,
        sumMultiSizeQty,
        stripLocationLabel,
        stripPhoneFromAddress,
        splitNameAndAddress,
        cleanCustomerNameAndExtractSize,
        cleanAddressAndExtractProduct,
        extractProductFromAmountLine,
        cleanStickerAddressLine,
        cleanPackagingNoteFromSize
    };
}));
