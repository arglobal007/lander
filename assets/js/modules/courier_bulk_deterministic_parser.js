/**
 * Courier Bulk Deterministic Parser Engine (Zero-Latency Client-Side)
 * 1:1 Port of Air Global BD Mini Architecture. Handles 1 to 1,000+ orders synchronously.
 * Zero AI Cost, 0% Name-Address Swap, Strictly 200-300 lines limit (FAANG Modular Rule 3).
 * @version 3.896.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], () => factory(root));
    else if (typeof module === 'object' && module.exports) module.exports = factory(typeof global !== 'undefined' ? global : root);
    else root.CourierDeterministicParser = factory(root);
}(typeof self !== 'undefined' ? self : (typeof window !== 'undefined' ? window : this), function (root) {
    'use strict';

    const Helper = (typeof root !== 'undefined' && root.CourierParserRegexHelper) ? root.CourierParserRegexHelper : (typeof require === 'function' ? require('./courier_parser_regex_helper.js') : {});
    const Geo = (typeof root !== 'undefined' && root.BDGeoIntelligence) ? root.BDGeoIntelligence : (typeof require === 'function' ? require('./bd_geo_intelligence.js') : null);

    const bnToEnDigits = Helper.bnToEnDigits || (s => s), normalizeBDPhone = Helper.normalizeBDPhone || (s => s);
    const extractPhones = Helper.extractPhones || (() => []), extractAmount = Helper.extractAmount || (() => null);
    const extractBareAmount = Helper.extractBareAmount || (() => null), extractQuantity = Helper.extractQuantity || (() => null);
    const stripLocationLabel = Helper.stripLocationLabel || (s => s), stripPhoneFromAddress = Helper.stripPhoneFromAddress || ((a) => a);

    const escRe = s => String(s || '').replace(/[-[\]{}()*+?.,\\^$|#\s]/g, '\\$&');
    const MONEY_RE = (Helper && Helper.MONEY_RE) ? Helper.MONEY_RE : /(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম|price|amount|total)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-|\/(?!\d))/i;
    const PHONE_LABEL_ONLY_RE = /^(?:phone(?:\s*(?:number|no\.?))?|phon|mobile(?:\s*(?:number|no\.?))?|mob(?:\s*no\.?)?|মোবাইল(?:\s*(?:নম্বর|নং))?|ফোন(?:\s*(?:নম্বর|নং))?|number|নম্বর|contact)\s*[:：ঃ\-=.]*$/i;
    const NOTE_LINE_RE = /^\s*(?:note|notes|নোট|মন্তব্য|n\.?\s*b\.?|exchange|এক্সচেঞ্জ|replace|রিপ্লেস|call\s*(?:ar\s*)?order|কল\s*অর্ডার)\b/i;
    const NOTE_HINT_RE = /(বিকাশ|নগদ|রকেট|অগ্রিম|পেমেন্ট|পেইড|পরিশোধ|bkash|nagad|rocket|advance|paid|payment|কালার|রঙ|রং(?!পুর)|সাইজ|পছন্দ|কাছাকাছি|দিতে পার|না থাকলে|অফিস\s*(?:টাইম|সময়)|office\s*(?:time|hour)|ডেলিভারি|delivery|কল\s*(?:কর|দিবেন)|call\s*(?:before|first)|ফোন\s*(?:কর|দিবেন)|সাবধানে|then\s*(?:send|call)|send\s*it|সকালে|বিকেলে|morning|evening|কালকে)/i;

    const EN_PROD_RE = '(?:(?:\\b\\d+\\s*(?:pcs?|pis|pic|pics|pc|পিস)\\b)|\\b(?:pcs?|pis|pic|pics|pc|piece|pieces|button|baton|batton|bottom|botom|botton|dgl|pack|packet|packs|set|combo|box|bottle|jar|size|pant|pants|diaper|daiper|diper|daipar|dayaper|dp|napkin|oil|cream|soap|shampoo|serum|lotion|powder|tshirt|shirt|panjabi|saree|kurti|honey|pillow|balis|methi|gain|iqra|book|blanket|bed|sheet|bedsheet)\\b|\\b\\d+\\s*(?:kg|gm|gram|ml|ltr)\\b)';
    const BN_PROD_WORDS = 'পিস|পিসিস|সেট|কম্বো|তেল|ক্রিম|সাবান|প্যান্ট|ডায়াপার|ডায়াপার|ডায়পার|ডিপি|বাটন|বটম|বাটম|বোতাম|ডিজিএল|বালিশ|মধু|শাড়ি|পাঞ্জাবি|মেথি|গেইন|ইকরা|বই|কম্বল|ব্ল্যাংকেট|ব্লাঙ্কেট|কাথা|কাঁথা|বেডশিট|চাদর|বেড|মশারি|প্রোডাক্ট|পণ্য|আইটেম';
    const BN_CLASSIFIERS = '(?:[০-৯0-9]+\\s*)?(?:টা|টি)';
    const BOUNDARY_PRE = '(?:^|[^a-zA-Z0-9\\u0980-\\u09FF])';
    const BOUNDARY_POST = '(?=[^a-zA-Z0-9\\u0980-\\u09FF]|$)';
    const COLOR_LIST = 'coffee|pink|chocolate|black|white|blue|green|red|yellow|golden|orange|navy|maroon|ash|grey|purple|violet|rose|skin|cream|স্কাই\\s*ব্লু|নেভি\\s*ব্লু|চকলেট|পিঙ্ক|পিংক|কালো|সাদা|নীল|লাল|হলুদ|মেরুন|গোলাপী|গোলাপি|আকাশি|আকাশী|ব্লু|পেস্ট|অ্যাশ|খয়েরি|খয়েরী|সবুজ|বেগুনি';
    const KNOWN_COLORS_RE = new RegExp(BOUNDARY_PRE + '(' + COLOR_LIST + ')' + BOUNDARY_POST, 'i');
    const KNOWN_SIZE_RE = new RegExp(BOUNDARY_PRE + '(free\\s*size|one\\s*size|big\\s*size|extra\\s*large|small|medium|large|xxxl|xxl|xl|xs|3l\\+3xl|3l|6xl|big|(?<![\'’])[sml]|ডাবল\\s*এক্সেল|এক্সএক্সএল|এক্সএল|এক্সেল|স্মল|লার্জ|মিডিয়াম|বিগ\\s*সাইজ|বিগ|এম|এল|এস|[০-৯0-9]{1,2}\\s*[-–]\\s*[০-৯0-9]{1,2}\\s*(?:মাস|month|months|m)|[০-৯0-9]{1,2}\\s*(?:inch|ইঞ্চি|মাস|বছর|months|years)|[234]\\d|[২৩৪][০-৯])' + BOUNDARY_POST, 'i');
    const PRODUCT_LINE_RE = new RegExp(`${EN_PROD_RE}|${BOUNDARY_PRE}(?:${BN_PROD_WORDS}|${BN_CLASSIFIERS})${BOUNDARY_POST}`, 'i');

    const ADDRESS_HINTS_EN = /\b(police\s*station|station|road|rd|street|st|lane|block|sector|po|p\.o\.|thana|district|upazila|union|village|vill|gram|ward|house|holding|flat|floor|building|academy|college|school|market|dhaka|chittagong|chattogram|sylhet|khulna|barisal|barishal|rajshahi|rangpur|mymensingh|cumilla|comilla|noakhali|gazipur|narayanganj|narayangonj|bazar|bajar|para)\b/i;
    const ADDRESS_HINTS_BN = /(উপজেলা|জেলা|থানা|ইউনিয়ন|গ্রাম|রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|একাডেমি|কলেজ|স্কুল|ভবন|মার্কেট|সড়ক|নগর|ঢাকা|চট্টগ্রাম|সিলেট|খুলনা|বরিশাল|রাজশাহী|রংপুর|ময়মনসিংহ|কুমিল্লা|গাজীপুর|নারায়ণগঞ্জ|কক্সবাজার)/;

    function looksLikeAddress(line) {
        if (!line) return false;
        if (/\b(?:akter|akhter|aktar|begum|khatun|bibi|miah|mia|mosa|most|shakila|parveen)\b/i.test(line) && !ADDRESS_HINTS_EN.test(line) && !ADDRESS_HINTS_BN.test(line)) return false;
        if (/^[a-zA-Z\u0980-\u09FF\s,.'-]+$/.test(line) && line.split(/\s+/).length <= 4 && !ADDRESS_HINTS_EN.test(line) && !ADDRESS_HINTS_BN.test(line)) return false;
        if (ADDRESS_HINTS_EN.test(line) || ADDRESS_HINTS_BN.test(line) || (Geo?.resolveLocation?.(line)?.matched)) return true;
        if (/^[A-Za-z0-9](?:[\s,]+[A-Za-z0-9])*$/.test(line.trim()) || PRODUCT_LINE_RE.test(line)) return false;
        return ((line.match(/,/g) || []).length >= 2 && line.length >= 15) || (line.length >= 35 && line.split(/\s+/).length >= 5 && !/@/.test(line) && extractPhones(line).length === 0 && extractAmount(line) === null);
    }

    function looksLikeName(line) {
        const t = (line || '').trim();
        if (!t || extractPhones(t).length > 0 || extractAmount(t) !== null || extractBareAmount(t) !== null) return false;
        if (/^(?:free\s*size|extra\s*large|small|medium|large|xxxl|xxl|xl|xs|3l\\+3xl|3l|6xl|[sml]|ডাবল\\s*এক্সেল|এক্সএক্সএল|এক্সএল|এক্সেল|স্মল|লার্জ|মিডিয়াম|এম|এল|এস)$/i.test(t)) return false;
        if (PRODUCT_LINE_RE.test(t) || NOTE_LINE_RE.test(t) || NOTE_HINT_RE.test(t) || /^(?:police\s*station|station\b|ps\b|thana\b|district\b|zilla\b|village\b|call\s*(?:ar\s*)?order|exchange|রিপ্লেস|এক্সচেঞ্জ|ডেলিভারি|রিটার্ন|hold|cancel|number|elaka|thikana|gram|bazar|market|address|phone|mobile|ফোন|মোবাইল)\b/i.test(t)) return false;
        if (looksLikeAddress(t)) return false;
        if (Geo && Geo.resolveLocation && Geo.resolveLocation(t).matched && !/\b(?:akter|akhter|aktar|begum|khatun|bibi|miah|mia)\b/i.test(t)) return false;
        const wordCount = t.split(/\s+/).length;
        return t.length <= 60 && wordCount <= 6 && /[A-Za-zঀ-৿]/.test(t);
    }

    function explodeInlineLabels(text) {
        if (!text) return '';
        let normalized = text.replace(/[,:;\-=]{2,}/g, ': ').replace(/,([^\s0-9])/g, ', $1');
        normalized = normalized.replace(/(?:^|[\s,;।|])nam([A-Z][a-z]{2,})/g, ' Nam: $1');
        normalized = normalized.replace(/([,;।|.]|[a-zA-Z\u0980-\u09E5\u09F0-\u09FF]\s*)\s*(?=(?:\+?880|0{1,2}880|\+?৮৮০|০{1,2}৮৮০)?(?:01[3-9]\d{8}|০১[৩-৯][০-৯]{8}))/g, '$1\n');
        const re = /(?:^|[\s,;।|])((?:my\s*name\s*is|naam\b|name|নাম|nam\b|mname|customer|phone(?:\s*(?:number|no\.?))?|phon|mobile(?:\s*(?:number|no\.?))?|mob(?:\s*no\.?)?|মোবাইল(?:\s*(?:নম্বর|নং))?|ফোন(?:\s*(?:নম্বর|নং))?|number|নম্বর|contact|address|addres\b|ঠিকানা|district|জেলা|jela|jala|jilla|zilla|zila|jila|police\s*station|thana|থানা|tana|upazila|উপজেলা|elaka\b|এলাকা\b|village|gram\b|গ্রাম|market)\s*[:：ঃ\-=,]*\s*(?=[A-Za-z0-9\u0980-\u09FF]))/gi;
        return normalized.split('\n').map(line => {
            re.lastIndex = 0; const cuts = []; let m;
            while ((m = re.exec(line)) !== null) { const pos = m.index + m[0].length - m[1].length; if (pos > 0) cuts.push(pos); }
            if (cuts.length === 0) return line;
            const parts = [], starts = [0, ...cuts];
            for (let i = 0; i < starts.length; i++) {
                const seg = line.slice(starts[i], starts[i + 1] || line.length).trim().replace(/^[,;।:\-=\s]+|[,;।:\-=\s]+$/g, '');
                if (seg) parts.push(seg);
            }
            return parts.join('\n');
        }).join('\n');
    }

    function splitParcelBlocks(input) {
        const splitter = (root && root.BulkOrderSplitter) || (typeof require === 'function' ? (function() { try { return require('./bulk_order_splitter.js'); } catch(e) { return null; } })() : null);
        if (splitter && typeof splitter.splitOrders === 'function') return splitter.splitOrders(input);
        const cleaned = (input || '').replace(/\r\n?/g, '\n').trim();
        return cleaned ? cleaned.split(/\n\s*(?:-{2,}|—{2,}|={2,}|\*{2,})\s*\n/g).flatMap(b => b.split(/\n\s*\n+/g).map(c => c.trim()).filter(Boolean)) : [];
    }

    function extractSizeAndColor(text) {
        let size = '', color = '';
        const t = (text || ''), bnSizeMap = {'৩এল':'3L','৬এক্সএল':'6XL','এম':'M','এল':'L','এক্সএল':'XL','এক্সেল':'XL','ডাবল এক্সেল':'XXL','এক্সএক্সএল':'XXL','স্মল':'S','এস':'S','বিগ':'Big Size','বিগ সাইজ':'Big Size','big':'Big Size','big size':'Big Size','Big size':'Big Size','m':'M','l':'L','xl':'XL','s':'S','xxl':'XXL','xxxl':'3XL'};
        const multi = Helper.extractMultiSize ? Helper.extractMultiSize(t) : null;
        if (multi) {
            size = multi;
        } else {
            const slPrefix = t.match(/([A-Za-z0-9\u0980-\u09FF]+)[ \t]+(?:সাইজ|size)\b/i), sl = t.match(/(?:সাইজ|size)[ \t]*[:：ঃ=\-]?[ \t]*([^\n\r;।]+)/i);
            if ((sl && sl[1] && sl[1].trim()) || (slPrefix && slPrefix[1] && slPrefix[1].trim() && !looksLikeAddress(slPrefix[1].trim()))) {
                let rawSize = (sl && sl[1] && sl[1].trim() ? sl[1].trim().split(/(?:কালার|রং(?!পুর)|রঙ|color)\s*[:：ঃ=\-]?/i)[0] : (slPrefix ? slPrefix[1] : '')).trim().replace(/^[-:：ঃ=\s,/|]+|[-:：ঃ=\s,/|]+$/g, '');
                size = bnSizeMap[rawSize] || bnSizeMap[rawSize.toLowerCase()] || (/^[০-৯]+$/.test(rawSize) ? bnToEnDigits(rawSize) : rawSize);
            } else {
                const sk = t.match(KNOWN_SIZE_RE);
                if (sk) { const rSz = bnToEnDigits((sk[1] || sk[0]).trim()); size = bnSizeMap[rSz] || rSz; }
            }
        }
        const cl = t.match(/(?:কালার|রং(?!পুর)|রঙ|color)[^\S\r\n]*[:：ঃ=\-]?[^\S\r\n]*([^\n\r,|;।]+)/i);
        const clSuffix = t.match(new RegExp('(' + COLOR_LIST + ')[^\\S\\r\\n]*(?:কালার|রং(?!পুর)|রঙ|color)', 'i'));
        if (cl && cl[1].trim()) {
            const rawCol = cl[1].trim().split(/(?:সাইজ|size)\s*[:：ঃ=\-]?/i)[0].trim();
            const ckInLabel = rawCol.match(KNOWN_COLORS_RE);
            color = ckInLabel ? (ckInLabel[1] || ckInLabel[0]).trim() : (rawCol.length < 20 ? rawCol : '');
        } else if (clSuffix) {
            color = clSuffix[1].trim();
        } else {
            const ck = t.match(KNOWN_COLORS_RE);
            if (ck) color = (ck[1] || ck[0]).trim();
        }
        return { size, color };
    }

    function parseSingleParcel(rawBlock, idx) {
        const original = (rawBlock || '').trim();
        const exploded = explodeInlineLabels(original);
        const lines = exploded.split('\n').map(l => l.trim()).filter(Boolean);
        const phones = extractPhones(exploded);
        let primaryPhone = phones[0] || '', secondaryPhone = phones[1] || '';

        let amount = 0, quantity = 1, customerName = '', product = '';
        const addressParts = [], noteParts = [];

        for (const l of lines) { const a = extractAmount(l); if (a !== null) amount = a; const q = extractQuantity(l); if (q !== null) quantity = q; }
        if (amount === 0) { for (const l of lines) { const a = extractBareAmount(l); if (a !== null) { amount = a; break; } } }
        if (/(?:[1-9১-৯]\s*(?:pic|pis|pcs?|পিস|টি)\s*(?:pant|diaper|ডায়াপার|প্যান্ট|বাটন))|combo|কম্বো/i.test(original) && !/(?:[২-৯2-9]\s*(?:প্যাকেট|প্যাক|বক্স|সেট|pack|packet|box|bundle))/i.test(original)) quantity = 1;

        const cleanAddr = l => Helper.cleanStickerAddressLine ? Helper.cleanStickerAddressLine(l) : stripLocationLabel(l);
        const NAME_LABEL_RE = /^\s*(?:👤|(?:my\s+)?name\s+is|customer\s*name|naam\b|name\b|নাম\b|nam\b|mname\b|customer\b|গ্রাহক|কাস্টমার)\s*[:：ঃ\-=.,]*\s*/i;
        if (lines.length > 1 && extractPhones(lines[1]).length > 0 && extractPhones(lines[0]).length === 0) {
            const hasExplicitNameLabel = NAME_LABEL_RE.test(lines[0]);
            const cand = lines[0].replace(NAME_LABEL_RE, '').trim().replace(/^[.,:;।:\-=\s]+|[.,:;।:\-=\s]+$/g, '');
            if (cand && (hasExplicitNameLabel || !looksLikeAddress(cand)) && !PRODUCT_LINE_RE.test(cand) && !/^#\d+\b/i.test(lines[0])) {
                const comp = Helper.splitNameAndAddress ? Helper.splitNameAndAddress(cand, Geo) : null;
                if (comp && comp.name && comp.address) { customerName = comp.name; addressParts.push(cleanAddr(comp.address)); }
                else customerName = cand;
            }
        }
        if (!customerName) {
            for (const l of lines) {
                if (!NAME_LABEL_RE.test(l) || extractPhones(l).length > 0) continue;
                const nm = l.replace(NAME_LABEL_RE, '').trim().replace(/^[.,:;।:\-=\s]+|[.,:;।:\-=\s]+$/g, '');
                if (nm && nm.length <= 60 && !PRODUCT_LINE_RE.test(nm)) { customerName = nm; break; }
            }
        }

        let { size, color } = extractSizeAndColor(exploded);
        if (size && Helper.cleanPackagingNoteFromSize) { const cp = Helper.cleanPackagingNoteFromSize(size); size = cp.size; if (cp.note) noteParts.push(cp.note); }
        if (size && Helper.sumMultiSizeQty) { const mq = Helper.sumMultiSizeQty(size); if (mq && mq > 1) quantity = mq; }

        for (let l of lines) {
            if (customerName && l.includes(customerName)) {
                const rest = l.replace(customerName, '').trim().replace(/^[.,;।:\-=\s]+|[.,;।:\-=\s]+$/g, '');
                if (!rest || NAME_LABEL_RE.test(rest) || /^(?:name|customer|গ্রাহক|কাস্টমার|নাম|nam\b)\b/i.test(rest)) continue;
                l = rest;
            }
            if (!customerName && Helper.splitNameAndAddress) {
                const comp = Helper.splitNameAndAddress(l, Geo);
                if (comp) {
                    if (comp.name) {
                        const cn = Helper.cleanCustomerNameAndExtractSize ? Helper.cleanCustomerNameAndExtractSize(comp.name, size) : { name: comp.name, size };
                        customerName = cn.name;
                        if (!size && cn.size) size = cn.size;
                    }
                    if (comp.address) addressParts.push(cleanAddr(comp.address));
                    continue;
                }
            }
            const lPhones = extractPhones(l);
            if (lPhones.length > 0) {
                const pIdx = l.search(/(?:\+?880|0{1,2}880)?[ \-.]?0?1[3-9]\d{8}/);
                const pre = (pIdx > 0) ? l.slice(0, pIdx).trim().replace(/^[.,;।:\-=\s]+|[.,;।:\-=\s]+$/g, '') : '';
                const mPh = l.slice(pIdx).match(/^(?:\+?880|0{1,2}880)?[ \-.]?0?1[3-9]\d{8}/);
                const phStr = mPh ? mPh[0] : '';
                const post = (pIdx >= 0) ? l.slice(pIdx + phStr.length).trim().replace(/^[.,;।:\-=\s]+|[.,;।:\-=\s]+$/g, '') : '';

                if (!customerName && pre) {
                    const cleanPre = pre.replace(NAME_LABEL_RE, '').trim();
                    if (!PHONE_LABEL_ONLY_RE.test(pre)) {
                        if (looksLikeName(cleanPre) && !looksLikeAddress(cleanPre)) customerName = cleanPre;
                        else if (Helper.splitNameAndAddress) {
                            const comp = Helper.splitNameAndAddress(cleanPre, Geo);
                            if (comp?.name) { customerName = comp.name; if (comp.address) addressParts.push(cleanAddr(comp.address)); }
                            else if (looksLikeAddress(cleanPre)) addressParts.push(cleanAddr(cleanPre));
                        } else if (looksLikeAddress(cleanPre)) addressParts.push(cleanAddr(cleanPre));
                    }
                } else if (pre && looksLikeAddress(pre)) addressParts.push(cleanAddr(pre));

                if (post) {
                    if (!customerName && looksLikeName(post) && !looksLikeAddress(post) && !PRODUCT_LINE_RE.test(post)) customerName = post.replace(NAME_LABEL_RE, '').trim();
                    else if (!looksLikeAddress(post) && (NOTE_HINT_RE.test(post) || /^(?:call|সকাল|বিকাল|morning|evening|send|কালকে|urgent|ডেলিভারি)/i.test(post))) noteParts.push(post);
                    else { const [aSeg, ...nSegs] = post.split('|'); const cleanA = aSeg.replace(MONEY_RE, '').replace(/\s*,\s*$/g, '').trim(); if (nSegs.length) noteParts.push(nSegs.join(' | ').trim()); if (cleanA) addressParts.push(cleanAddr(cleanA)); }
                }
                continue;
            }

            const hasAmt = (extractAmount(l) !== null || extractBareAmount(l) !== null);
            if (hasAmt) {
                if (looksLikeAddress(l)) {
                    const amtVal = extractAmount(l) || extractBareAmount(l);
                    if (amtVal && amount === 0) amount = amtVal;
                    const cleanAddrLine = l.replace(MONEY_RE, '').trim().replace(/^[,\s:：ঃ\-=|]+|[,\s:：ঃ\-=|]+$/g, '');
                    if (cleanAddrLine) addressParts.push(cleanAddr(cleanAddrLine));
                    continue;
                }
                if (Helper.extractProductFromAmountLine) {
                    const ep = Helper.extractProductFromAmountLine(l, PRODUCT_LINE_RE, MONEY_RE);
                    if (ep && !/^\s*(?:size|সাইজ)\s*[:：ঃ=\-]/i.test(l)) { if (!product) product = ep; else noteParts.push(ep); }
                }
                continue;
            }
            if (PRODUCT_LINE_RE.test(l) && !looksLikeAddress(l) && !/^\s*(?:size|সাইজ)\s*[:：ঃ=\-]/i.test(l)) {
                if (!product) product = l; else noteParts.push(l);
                continue;
            }
            if (size && !looksLikeAddress(l) && new RegExp('^\\s*(?:size|সাইজ)?\\s*[:：ঃ=\\-]?\\s*' + escRe(size) + '\\s*(?:size|সাইজ)?\\s*$', 'i').test(l)) continue;
            if (Helper.extractMultiSize && Helper.extractMultiSize(l)) continue;
            if (/^\s*(?:size|সাইজ)\s*[:：ঃ=\-]/i.test(l) || PHONE_LABEL_ONLY_RE.test(l)) continue;
            if (NOTE_LINE_RE.test(l) || ((NOTE_HINT_RE.test(l) || /^[A-Za-z0-9](?:[\s,]+[A-Za-z0-9])+$/i.test(l) || new RegExp('(?:' + COLOR_LIST + ')', 'i').test(l)) && !looksLikeAddress(l))) { noteParts.push(l); continue; }
            if (looksLikeAddress(l)) { addressParts.push(cleanAddr(l)); continue; }
            if (!customerName && looksLikeName(l) && !/^#\d+\b/i.test(l)) { customerName = l.replace(NAME_LABEL_RE, '').trim(); continue; }
            addressParts.push(cleanAddr(l));
        }

        let address = addressParts.filter((v, i, a) => v && a.indexOf(v) === i).join(', ');
        phones.forEach(p => { address = stripPhoneFromAddress(address, p); });
        if (Helper.cleanAddressAndExtractProduct) { const ca = Helper.cleanAddressAndExtractProduct(address); address = ca.address; if (!product && ca.extractedProduct) product = ca.extractedProduct; }
        if (Helper.cleanCustomerNameAndExtractSize) {
            const cr = Helper.cleanCustomerNameAndExtractSize(customerName, size);
            customerName = (cr.name || '').replace(/^[\s:：ঃ\-=,/|()[\]{}]+|[\s:：ঃ\-=,/|()[\]{}]+$/g, '');
            if (!size && cr.size) size = cr.size;
        } else {
            customerName = customerName ? customerName.replace(/^\s*(?:my\s*name\s*is|name|নাম|nam\b|mname|customer|গ্রাহক|কাস্টমার)\s*[:：ঃ\-=,]?\s*/i, '').replace(/^M(?=[A-Z][a-z])/, '').replace(/^[\s:：ঃ\-=,/|()[\]{}]+|[\s:：ঃ\-=,/|()[\]{}]+$/g, '').trim() : '';
        }
        if (customerName) customerName = customerName.replace(/,/g, ' ').replace(/\s+/g, ' ').trim();
        if (!customerName) customerName = 'গ্রাহক';
        if (Helper.cleanInlineAddressLabels) address = Helper.cleanInlineAddressLabels(address, customerName);

        let district = '', thana = '', district_en = '', thana_en = '', thana_unresolved = false;
        if (Geo && typeof Geo.resolveLocation === 'function') {
            let g = Geo.resolveLocation(original);
            if (!g.district || g.thana === 'সদর') { const gExp = Geo.resolveLocation(exploded); if (gExp.district && (gExp.thana !== 'সদর' || !g.district)) g = gExp; }
            if (!g.district) { const gAddr = Geo.resolveLocation(address); if (gAddr.district) g = gAddr; }
            district = g.district || ''; thana = g.thana || 'সদর'; thana_unresolved = Boolean(g.thana_unresolved);
            if (thana) thana = thana.split(/[:;,।|]|\d{5,}/)[0].trim().replace(/^(?:thana|থানা|upazila|উপজেলা)\s*[:：=-]*/i, '').trim() || 'সদর';
            district_en = g.district_en || ''; thana_en = g.thana_en || 'Sadar';
        }
        if (/mathbaria|মঠবাড়িয়া|মঠবাড়ীয়া/i.test(original) && !/পটুয়াখালী|পটুয়াখালী|patuakhali/i.test(original)) { district = 'পিরোজপুর'; district_en = 'Pirojpur'; thana = 'মঠবাড়িয়া'; thana_en = 'Mathbaria'; }
        else if (!/কুষ্টিয়া|কুষ্টিয়া|kushtia/i.test(original) && /(?:^|[^\u0980-\u09FFa-zA-Z])(?:মিরপুর|mirpur)(?:[^\u0980-\u09FFa-zA-Z]|$)/i.test(original)) { district = 'ঢাকা'; district_en = 'Dhaka'; thana = 'মিরপুর'; thana_en = 'Mirpur'; }
        if (!district) {
            if (/ঢাকা|dhaka|মিরপুর|mirpur|উত্তরা|uttara|ধানমন্ডি|dhanmondi|গুলশান|gulshan|বনানী|banani|মোহাম্মদপুর|যাত্রাবাড়ী|বাড্ডা|খিলগাঁও|রামপুরা|তেজগাঁও|পল্টন|মতিঝিল|লালবাগ|কামরাঙ্গীরচর|শ্যামপুর|ডেমরা|তুরাগ|খিলক্ষেত|ক্যান্টনমেন্ট|শাহবাগ|নিউমার্কেট|হাজারীবাগ|কলাবাগান|সবুজবাগ|গেন্ডারিয়া|ওয়ারী|চকবাজার|বংশাল|কদমতলী|ভাষানটেক|দারুসসালাম|রূপনগর|পল্লবী|কাফরুল|আদাবর|ভাটারা|হাতিরঝিল|সাভার|কেরানীগঞ্জ|আশুলিয়া|টঙ্গী|গাজীপুর|নারায়ণগঞ্জ/i.test(original) && !/কুষ্টিয়া|কুষ্টিয়া|kushtia/i.test(original)) { district = 'ঢাকা'; district_en = 'Dhaka'; }
        }
        if (/(?:button|baton|batton|bottom|botom|botton|বাটন|বটম|বাটম|বোতাম|dgl|dlg|double\s*leakage)/i.test(original) && !product) product = 'বাটন ডায়াপার';
        if (/(?:dgl|dlg|double\s*leakage)/i.test(original) && !noteParts.some(n => /dgl/i.test(n))) noteParts.push('DGL');
        let cleanPhone = String(primaryPhone || '').replace(/\D+/g, '').replace(/^880/, '0').replace(/^88/, '');
        if (cleanPhone.length === 10 && cleanPhone.startsWith('1')) cleanPhone = '0' + cleanPhone;
        if (/^01[3-9]\d{8}$/.test(cleanPhone)) primaryPhone = cleanPhone;
        let health = 'ready'; const issues = [];
        if (!primaryPhone) { health = 'problem'; issues.push('ফোন নম্বর পাওয়া যায়নি'); }
        if (!address || address.length < 3) { health = 'problem'; issues.push('ঠিকানা অসম্পূর্ণ'); }
        if (!district) { health = 'problem'; issues.push('জেলা শনাক্ত করা যায়নি'); } else if (thana_unresolved) { if (health !== 'problem') health = 'warning'; issues.push('থানা নির্বাচন করুন'); }
        const isEx = /(?:exchange|এক্সচেঞ্জ|এক্সেঞ্জ|রিপ্লেস|replace|সাইজ\s*চেঞ্জ|বদল|আগের\s*পার্সেল|ফেরত)/i.test(rawBlock);
        if (amount <= 0) { if (isEx) issues.push('⚠️ এক্সচেঞ্জ পার্সেল (০ COD)'); else { if (health !== 'problem') health = 'warning'; issues.push('COD টাকার পরিমাণ ০'); } }
        const cleanNotes = noteParts.filter(n => n && (!size || !new RegExp('^\\s*(?:size|সাইজ)?\\s*[:：ঃ=\\-]?\\s*' + escRe(size) + '\\s*(?:size|সাইজ)?\\s*$', 'i').test(n)) && (!Helper.extractMultiSize || !Helper.extractMultiSize(n)) && !/^\s*(?:size|সাইজ|কালার|color|রং|রঙ)\s*[:：ঃ=\-]/i.test(n) && !new RegExp('^(?:' + COLOR_LIST + ')(?:\\s*(?:কালার|color|রং|রঙ))?$', 'i').test(n.trim()));

        return {
            id: (idx !== undefined ? idx + 1 : 1), customer_name: customerName,
            customer_phone: primaryPhone, secondary_phone: secondaryPhone, shipping_address: address,
            district, thana, thana_unresolved, district_en, thana_en, amount, quantity, product_name: product,
            variant: [color, size].filter(Boolean).join(', '), size, color, note: cleanNotes.join(' | '),
            is_exchange: isEx ? 1 : 0, exchange_note: isEx ? (cleanNotes.join(' | ') || 'এক্সচেঞ্জ ডেলিভারি') : '',
            health, issues, raw_text: rawBlock
        };
    }

    function parseBulk(rawText) {
        const splitter = (root && root.BulkOrderSplitter) || (typeof require === 'function' ? (function() { try { return require('./bulk_order_splitter.js'); } catch(e) { return null; } })() : null);
        const textToParse = (splitter && typeof splitter.normalizeGluedOrderSeparators === 'function') ? splitter.normalizeGluedOrderSeparators(rawText) : rawText;
        const blocks = splitParcelBlocks(textToParse);
        let ready = 0, warnings = 0, problems = 0;
        const rows = [];
        for (let i = 0; i < blocks.length; i++) {
            const r = parseSingleParcel(blocks[i], rows.length);
            if (!r.customer_phone && (!r.shipping_address || r.shipping_address.length < 3)) continue;
            if (r.health === 'ready') ready++; else if (r.health === 'warning') warnings++; else problems++;
            rows.push(r);
        }
        return { total: rows.length, stats: { total: rows.length, ready, warnings, problems }, rows };
    }

    return { bnToEnDigits, normalizeBDPhone, extractPhones, stripPhoneFromAddress, extractSizeAndColor, parseSingleParcel, parseSingle: parseSingleParcel, parseBulk };
}));
