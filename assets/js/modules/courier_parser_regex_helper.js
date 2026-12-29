/**
 * Courier Parser Regex & String Normalization Helpers
 * Pure utility functions for the Deterministic Bulk Parser.
 * Strictly 200-300 lines limit (FAANG Modular Rule 3).
 * @version 3.896.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], factory);
    else if (typeof module === 'object' && module.exports) module.exports = factory();
    else root.CourierParserRegexHelper = factory();
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    const DIGIT_MAP = {
        '০':'0','১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9'
    };

    function bnToEnDigits(str) {
        if (!str || typeof str !== 'string') return '';
        return str.replace(/[০-৯]/g, d => DIGIT_MAP[d] || d);
    }

    function normalizeBDPhone(raw) {
        if (!raw || typeof raw !== 'string') return '';
        let d = bnToEnDigits(raw).replace(/\D/g, '');
        if (d.startsWith('8801') && d.length === 13) d = d.slice(2);
        if (d.length === 10 && d.startsWith('1')) d = '0' + d;
        if (d.length === 11 && /^01[3-9]\d{8}$/.test(d)) return d;
        return '';
    }

    function extractPhones(text) {
        if (!text || typeof text !== 'string') return [];
        const en = bnToEnDigits(text);
        const re = /(?:(?:\+?88|0{1,2}88)?[ \-.]?0?)(1[3-9](?:[ \-.()]?\d){8})(?:[^\d]|$)/g;
        const phones = [];
        let m;
        while ((m = re.exec(en)) !== null) {
            const raw = '0' + m[1].replace(/\D/g, '');
            if (raw.length === 11 && /^01[3-9]\d{8}$/.test(raw) && !phones.includes(raw)) {
                phones.push(raw);
            }
        }
        return phones;
    }

    const PROD_WORDS_PRICE = '(?:pant|pants|daypar|diaper|daiper|daipar|diper|dp|ডায়াপার|ডায়পার|ড্যাপার|প্যান্ট|বাটন|button|boton|baton|bottom|piece|pieces|pic|pics|pcs|pis|পিস|টি|টা|set|সেট|combo|কম্বো|জোড়া|shirt|শার্ট)';
    const MONEY_RE = new RegExp('(?:৳|tk\\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\\bcod\\b|\\bcash\\b|ক্যাশ|\\bbill\\b|বিল|মূল্য|দাম|price|amount|total)\\s*[:=-]?\\s*(?:৳|tk\\.?|bdt\\.?)?[,\\.\\s-]*(\\d{2,7})|(\\d{2,7})\\s*(?:৳|tk\\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\\/-|\\/(?!\\d)|&)|(?:' + PROD_WORDS_PRICE + '\\s*(?:[-=:–—]\\s*)?(\\d{3,5})\\s*$)', 'i');

    function extractAmount(line) {
        if (!line || typeof line !== 'string') return null;
        if (/\[[^\]]*(?:প্যাকটিকা|প্যাকেট|বক্স|packaging)[^\]]*\]/i.test(line)) return null;
        const en = bnToEnDigits(line);
        const m = en.match(MONEY_RE);
        if (m) {
            const raw = m[1] || m[2] || m[3];
            const val = parseInt(raw, 10);
            if (!isNaN(val) && val >= 50 && val <= 500000) return val;
        }
        return null;
    }

    function extractBareAmount(line) {
        if (!line || typeof line !== 'string') return null;
        const en = bnToEnDigits(line.replace(/&/g, '').trim());
        if (/^\d{2,6}$/.test(en)) {
            const val = parseInt(en, 10);
            if (!isNaN(val) && val >= 50 && val <= 500000) return val;
        }
        return null;
    }

    function extractQuantity(line) {
        if (!line || typeof line !== 'string') return null;
        const en = bnToEnDigits(line);
        const m = en.match(/\b(\d{1,3})\s*(?:pcs?|pis|pic|pics|pc|পিস|টা|টি)\b/i) || en.match(/(?:qty|পরিমাণ|কোয়ান্টিটি)\s*[:=-]?\s*(\d{1,3})/i);
        if (m) {
            const q = parseInt(m[1], 10);
            if (!isNaN(q) && q > 0 && q <= 999) return q;
        }
        return null;
    }

    function stripLocationLabel(val) {
        if (!val || typeof val !== 'string') return '';
        let out = val.trim();
        out = out.replace(/^(?:district|jela|jala|jilla|zilla|zila|jila|জেলা|upazila|উপজেলা|thana|থana|থানা|ps|area|ঠিকানা|address|addres|location|vill(?:age)?|গ্রাম|বাজার|bazar|market|marker|road|রোড)\s*[:：ঃ\-=.,]*\s*/i, '');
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

    const GEO_HINTS = /(রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|গ্রাম|থানা|উপজেলা|জেলা|ডাকঘর|মহল্লা|সেক্টর|ব্লক|লেন|নগর|ঢাকা|চট্টগ্রাম|খুলনা|বরিশাল|রাজশাহী|রংপুর|সিলেট|ময়মনসিংহ|শরীয়তপুর|কুমিল্লা|বগুড়া|কুষ্টিয়া|যশোর|চাঁদপুর|টাঙ্গাইল|ফরিদপুর|নোয়াখালী|road|house|holding|flat|bazar|thana|district|village|vill|gram|post|union|sector|sec|block|lane|area|station|market|ps|po|\bjo\b|\bzila\b|\bjela\b)/i;

    function splitNameAndAddress(line, geoEngine) {
        if (!line || typeof line !== 'string' || extractPhones(line).length > 0) return null;
        if (/^\s*(?:address|addres|ঠিকানা|এড্রেস|addr)\s*[:：ঃ\-=]/i.test(line)) {
            return { name: '', address: line.replace(/^\s*(?:address|addres|ঠিকানা|এড্রেস|addr)\s*[:：ঃ\-=]\s*/i, '').trim() };
        }
        const isGeo = s => Boolean(s && (GEO_HINTS.test(s) || (geoEngine && typeof geoEngine.resolveLocation === 'function' && geoEngine.resolveLocation(s)?.matched)));
        let clean = line.replace(/^\s*(?:address|ঠিকানা|এড্রেস|addr|station|village|market)\s*[:：ঃ\-=]\s*/i, '').trim();

        // 1. Explicit Name label prefix with delimiter or geo remainder
        const namePfx = clean.match(/^(?:name|নাম|nam\b|mname|customer|গ্রাহক|কাস্টমার)\s*[:：ঃ\-=]\s*([A-Za-z\u0980-\u09FF\s.'’-]{2,30})([,\s|;।]+)(.+)$/i);
        if (namePfx) {
            const sep = namePfx[2], rest = namePfx[3].trim();
            if (sep.includes(',') || sep.includes(';') || sep.includes('|') || sep.includes('।') || isGeo(rest)) {
                if (isGeo(rest) || rest.length >= 8) return { name: namePfx[1].trim(), address: rest };
            }
        }

        // 2. Honorific match (only split if rest is confirmed geo address)
        const honorificMatch = clean.match(/^((?:md\.?|mohammad|mohammed|mst\.?|dr\.?|engr\.?|বাবু|শ্রী|মোঃ|মো\.|মোছাঃ)\s+[A-Za-z\u0980-\u09FF\s.'’-]{2,30})([,\s|;।]+)(.+)$/i);
        if (honorificMatch) {
            const rest = honorificMatch[3].trim();
            if (isGeo(rest)) return { name: honorificMatch[1].trim(), address: rest };
        }

        // 3. Delimited cuts (e.g. "Name, Address")
        const cuts = clean.split(/[,\/|।]+/).map(s => s.trim()).filter(Boolean);
        if (cuts.length >= 2) {
            const isPhone = s => /^(?:\+?880?|0)?1[3-9]\d{8}$/.test((s || '').replace(/\D/g, ''));
            if (isPhone(cuts[0])) {
                const p2Name = cuts[1], p2Addr = cuts.slice(2).join(', ').trim();
                if (p2Name && p2Name.length >= 2 && p2Name.length <= 40 && !isGeo(p2Name) && !isPhone(p2Name)) {
                    return { name: p2Name, address: p2Addr };
                }
            }
            const p1 = cuts[0], p2 = cuts.slice(1).join(', ').trim();
            if (p1.length >= 2 && p1.length <= 40 && !isGeo(p1) && !isPhone(p1)) {
                if (isGeo(p2)) return { name: p1, address: p2 };
            }
        }
        const words = clean.split(/\s+/);
        if (words.length >= 3 && words[0].length >= 2 && words[0].length <= 25) {
            const firstWord = words[0], rest = words.slice(1).join(' ');
            if (!isGeo(firstWord) && isGeo(rest) && !/^\d+$/.test(firstWord)) return { name: firstWord, address: rest };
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

    const LABEL_PREFIX_RE = /^(?:[#*•\->\s]*)(?:my\s*name\s*is|customer\s*name|naam\b|name\b|nam\b|mname\b|customer\b|গ্রাহক|কাস্টমার|elaka\b|gram\b|village\b|vill\b|thana\b|tana\b|police\s*station|ps\b|upazila\b|bazar\b|bajar\b|market\b|location\b|loketion\b|addres\b|address\b|ঠিকানা|এড্রেস|addr\b|jela\b|jala\b|jilla\b|zilla\b|zila\b|jila\b|district\b|জেলা|থানা|উপজেলা|গ্রাম|বাজার|মার্কেট|লোকেশন)\s*[:：ঃ\-=.,/]*\s*/i;

    function cleanStickerAddressLine(line) {
        if (!line || typeof line !== 'string') return '';
        let s = line.trim().replace(LABEL_PREFIX_RE, '').trim();
        s = s.replace(/^[#*•\->]+\s*/, '').replace(/[:：ঃ\-]+$/, '').trim();
        return s;
    }

    function cleanInlineAddressLabels(text, customerName) {
        if (!text || typeof text !== 'string') return '';
        let s = text.trim().replace(/^[#*•\->:：ঃ\s]+/, '');
        s = s.replace(/^(?:[#*•\->:：ঃ\s]*)(?:my\s*name\s*is|customer\s*name|naam\b|name\b|nam\b|mname\b|customer\b|গ্রাহক|কাস্টমার)\s*[:：ঃ\-=.,]*\s*/i, '');
        if (customerName && customerName !== 'গ্রাহক') {
            try {
                const cleanNm = customerName.replace(/^[#*•\->:：ঃ\s()]+|[#*•\->:：ঃ\s()]+$/g, '');
                if (cleanNm.length >= 2) {
                    const reName = new RegExp('^(?:' + cleanNm.replace(/[-[\]{}()*+?.,\\^$|#\s]/g, '\\$&') + ')[,\\s:：ঃ\\-=|/।]*', 'i');
                    s = s.replace(reName, '');
                }
            } catch (_) {}
        }
        const ALWAYS_LABELS = '(?:name\\b|naam\\b|nam\\b|elaka\\b|গ্রাম\\b|gram\\b|village\\b|vill\\b|thana\\b|tana\\b|thanat\\b|police\\s*station|ps\\b|upazila\\b|location\\b|loketion\\b|addres\\b|address\\b|ঠিকানা|addr\\b|jela\\b|jala\\b|jilla\\b|zilla\\b|zila\\b|jila\\b|district\\b|জেলা|উপজেলা|এলাকা)';
        const PUNCT_LABELS = '(?:bazar\\b|bajar\\b|market\\b|বাজার\\b|মার্কেট\\b)';
        const RE_ALWAYS = new RegExp('(?:^|[\\n,;/|।\\s:：ঃ\\-=*#•]+)(?:\\*|\\b)' + ALWAYS_LABELS + '\\s*[:：ঃ\\-=.,/]*\\s*', 'gi');
        const RE_PUNCT = new RegExp('(?:^|[\\n,;/|।\\s:：ঃ\\-=*#•]+)(?:\\*|\\b)' + PUNCT_LABELS + '\\s*[:：ঃ\\-=]+[.,/\\s]*', 'gi');
        let prev;
        do {
            prev = s;
            s = s.replace(RE_ALWAYS, ', ').replace(RE_PUNCT, ', ');
        } while (s !== prev && (RE_ALWAYS.test(s) || RE_PUNCT.test(s)));
        s = s.replace(/(?:^|[,\s]+)[:：ঃ\-]+(?=\s*[A-Za-z\u0980-\u09FF])/g, ', ');
        return s.replace(/^[,\s:：ঃ\-=|/।]+|[,\s:：ঃ\-=|/।]+$/g, '').replace(/,\s*,+/g, ', ').replace(/\s{2,}/g, ' ').trim();
    }

    function cleanAddressAndExtractProduct(addr) {
        if (!addr || typeof addr !== 'string') return { address: '', extractedProduct: null };
        let a = addr;
        const m = a.match(/,\s*([০-৯0-9]+\s*(?:পিস|পিসিস|টা|টি|pcs?|pis|pic|pics|pc)\s*[^\n,;]+)$/i);
        let extractedProduct = null;
        if (m && m[1]) {
            extractedProduct = m[1].trim();
            a = a.slice(0, a.length - m[0].length).trim();
        }
        return { address: a, extractedProduct };
    }

    function cleanPackagingNoteFromSize(sizeStr) {
        if (!sizeStr || typeof sizeStr !== 'string') return { size: '', note: null };
        const m = sizeStr.match(/\s*\[([^\]]+)\]/);
        if (m) {
            return { size: sizeStr.replace(m[0], '').trim(), note: `[${m[1].trim()}]` };
        }
        return { size: sizeStr.trim(), note: null };
    }

    function extractProductFromAmountLine(line, productRegex, moneyRegex) {
        if (!line || typeof line !== 'string') return null;
        let s = line.replace(moneyRegex, ' ').replace(/\s{2,}/g, ' ').trim();
        s = s.replace(/^[\s,;।:\-=\\/|]+|[\s,;।:\-=\\/|]+$/g, '');
        if (s.length >= 2 && productRegex.test(s)) return s;
        return null;
    }

    return {
        bnToEnDigits, normalizeBDPhone, extractPhones, extractAmount, extractBareAmount,
        extractQuantity, stripLocationLabel, stripPhoneFromAddress, splitNameAndAddress,
        cleanCustomerNameAndExtractSize, extractMultiSize, sumMultiSizeQty,
        cleanStickerAddressLine, cleanInlineAddressLabels, cleanAddressAndExtractProduct, cleanPackagingNoteFromSize,
        extractProductFromAmountLine, MONEY_RE, GEO_HINTS
    };
}));
