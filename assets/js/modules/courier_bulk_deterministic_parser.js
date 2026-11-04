/**
 * Courier Bulk Deterministic Parser Engine (Zero-Latency Client-Side)
 * Inspired by Air Global BD Mini Architecture. Handles 1 to 1,000+ orders synchronously.
 * Complies with strict 200-300 lines limit (FAANG Modular Rule 3).
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], () => factory(root));
    else if (typeof module === 'object' && module.exports) module.exports = factory(typeof global !== 'undefined' ? global : root);
    else root.CourierDeterministicParser = factory(root);
}(typeof self !== 'undefined' ? self : (typeof window !== 'undefined' ? window : this), function (root) {
    'use strict';

    const Helper = (typeof root !== 'undefined' && root.CourierParserRegexHelper)
        ? root.CourierParserRegexHelper
        : (typeof require === 'function' ? require('./courier_parser_regex_helper.js') : {});
    const bnToEnDigits = Helper.bnToEnDigits || (str => (str || '').replace(/[০-৯]/g, d => ({'০':'0','১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9'}[d] || d)));
    const normalizeBDPhone = Helper.normalizeBDPhone || (raw => {
        let d = bnToEnDigits(raw).replace(/\D/g, '');
        if (d.startsWith('8801') && d.length === 13) d = d.slice(2);
        if (d.length === 10 && d.startsWith('1')) d = '0' + d;
        return (/^01[3-9]\d{8}$/.test(d)) ? d : '';
    });
    const extractPhones = Helper.extractPhones || (text => [normalizeBDPhone(text)].filter(Boolean));
    const extractAmount = Helper.extractAmount || (() => null);
    const extractBareAmount = Helper.extractBareAmount || (() => null);
    const extractQuantity = Helper.extractQuantity || (() => null);
    const stripLocationLabel = Helper.stripLocationLabel || (val => (val || '').trim());
    const stripPhoneFromAddress = Helper.stripPhoneFromAddress || ((addr, phone) => (!addr || !phone) ? addr : addr.replace(new RegExp(`(?:\\+?88)?0?${phone}`, 'g'), '').replace(/^[,\s]+|[,\s]+$/g, ''));
    const splitNameAndAddress = Helper.splitNameAndAddress || (() => null);
    const LOC_WORDS = (Helper && Helper.LOC_WORDS) ? Helper.LOC_WORDS : 'district|jela|city|police\\s*station|thana|tana|upazila|union|village|market|area|post\\s*office|address|ঠিকানা|জেলা|থানা|উপজেলা|গ্রাম|বাজার|এলাকা';
    const MONEY_RE = (Helper && Helper.MONEY_RE) ? Helper.MONEY_RE : /(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম|price|amount|total)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-|\/(?!\d))/i;

    const BOUNDARY_PRE = '(?:^|[^a-zA-Z0-9\\u0980-\\u09FF])';
    const BOUNDARY_POST = '(?=[^a-zA-Z0-9\\u0980-\\u09FF]|$)';
    const COLOR_LIST = 'coffee|pink|chocolate|black|white|blue|green|red|yellow|golden|orange|navy|maroon|ash|grey|purple|violet|rose|skin|cream|স্কাই\\s*ব্লু|নেভি\\s*ব্লু|চকলেট|পিঙ্ক|পিংক|কালো|সাদা|নীল|লাল|হলুদ|মেরুন|গোলাপী|গোলাপি|আকাশি|আকাশী|ব্লু|পেস্ট|অ্যাশ|খয়েরি|খয়েরী|সবুজ|বেগুনি';
    const COLOR_WORDS_RE = new RegExp('^(?:' + COLOR_LIST + ')$', 'i');
    const NOTE_HINT_RE = new RegExp('(বিকাশ|নগদ|রকেট|অগ্রিম|পেমেন্ট|পেইড|পরিশোধ|bkash|nagad|advance|paid|কালার|রঙ|রং|সাইজ|অফিস\\s*টাইম|ডেলিভারি|delivery|কল\\s*(?:করে|করলে)?\\s*দিবেন|ফোন\\s*(?:করে|করলে)?\\s*দিবেন|দেখে\\s*(?:শুনে)?\\s*টাকা|সাবধানে|বক্স\\s*খোলা|' + BOUNDARY_PRE + '(?:' + COLOR_LIST + ')' + BOUNDARY_POST + '|\\b(?:size\\s*[:=-]?\\s*)?(?:free\\s*size|small|medium|large|extra\\s*large|xs|(?<![\'’])s|(?<![\'’])m|(?<![\'’])l|xl|xxl|xxxl|\\d{1,2}\\s*(?:inch|ইঞ্চি|মাস|বছর|months|years))\\b)', 'i');
    const NOTE_LINE_RE = /^\s*(?:note|নোট|মন্তব্য|n\.?\s*b\.?)\s*[:：\-–—.]/i;
    const PROD_LABEL_RE = /^\s*(?:product|পণ্য|আইটেম|item|মালামাল|মাল|প্রোডাক্ট)\s*[:：\-=]\s*/i;
    const WA_HEADER_RE = /^\[\d{1,2}[\/\-\.]\d{1,2}(?:[\/\-\.]\d{2,4})?,?\s*\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AaPp][Mm])?\]\s*(?:[^:\n]+:\s*)?/i;
    const INLINE_LABEL_WORDS = `name|নাম|mobile|phone|ফোন|backup|বিকল্প|address|ঠিকানা|amount|টাকা|cod|দাম|মূল্য|product|পণ্য|প্রোডাক্ট|আইটেম|item|${LOC_WORDS}`;
    const INLINE_LABEL_SPLIT_RE = new RegExp(`(?:^|[\\s,;।|])((?:${INLINE_LABEL_WORDS})\\s*(?:\\([^)]*\\))?\\s*(?:[:：\\-=]|\\s+(?=[A-Za-z\\u0980-\\u09FF]))|(?:name|নাম|mname)\\s+(?=[A-Za-z\\u0980-\\u09FF]))`, 'gi');

    function explodeInlineLabels(text) {
        let t = (text || '').split('\n').map(l => {
            if (extractPhones(l).length > 0 && (l.includes(',') || l.includes('|') || l.includes(';'))) {
                return l.split(/[,|;]+/).map(s => s.trim()).filter(Boolean).join('\n');
            }
            return l;
        }).join('\n');
        return t.split('\n').map(line => {
            INLINE_LABEL_SPLIT_RE.lastIndex = 0;
            const cuts = [];
            let m;
            while ((m = INLINE_LABEL_SPLIT_RE.exec(line)) !== null) cuts.push(m.index + m[0].length - m[1].length);
            if (cuts.length === 0 || (cuts.length === 1 && cuts[0] === 0)) return line;
            const parts = [], starts = cuts[0] === 0 ? cuts : [0, ...cuts];
            for (let i = 0; i < starts.length; i++) {
                const seg = line.slice(starts[i], starts[i + 1] || line.length).trim().replace(/^[,;।\s]+|[,;।\s]+$/g, '');
                if (seg) parts.push(seg);
            }
            return parts.join('\n');
        }).join('\n');
    }

    function splitParcelBlocks(input) {
        const raw = (input || '').replace(/\r\n?/g, '\n').trim();
        if (!raw) return [];
        const splitter = (root && root.BulkOrderSplitter) || (typeof require === 'function' ? (function() { try { return require('./bulk_order_splitter.js'); } catch(e) { return null; } })() : null);
        const cleaned = (splitter && typeof splitter.normalizeGluedOrderSeparators === 'function') ? splitter.normalizeGluedOrderSeparators(raw) : raw;
        if (splitter && typeof splitter.splitOrders === 'function') {
            const split = splitter.splitOrders(cleaned);
            if (split && split.length >= 1) return split;
        }
        const sepRegex = /\n\s*(?:-{3,}|—{3,}|={3,}|\*{3,})\s*\n/g;
        if (sepRegex.test(cleaned)) return cleaned.split(sepRegex).map(s => s.trim()).filter(s => s.length > 3);

        const lines = cleaned.split('\n');
        const blocks = [];
        let currentLines = [];

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i].trim();
            if (!line) {
                if (currentLines.length > 0) { blocks.push(currentLines.join('\n')); currentLines = []; }
                continue;
            }

            const linePhones = extractPhones(line);
            const currentHasPhone = currentLines.length > 0 && extractPhones(currentLines.join('\n')).length > 0;
            const isNumberedOrder = /^(?:order|অর্ডার|পার্সেল|parcel|\d+[\.\)\-:]|[১-৯]+[\.\)\-:])/i.test(line);
            const isExplicitName = /^(?:MName\b|name|নাম|গ্রাহক|কাস্টমার)\s*[:：\-=]?/i.test(line);
            const isWhatsAppHeader = WA_HEADER_RE.test(line);

            if (currentLines.length > 0 && ((linePhones.length > 0 && currentHasPhone) || isNumberedOrder || (isExplicitName && currentHasPhone) || (isWhatsAppHeader && currentHasPhone))) {
                blocks.push(currentLines.join('\n')); currentLines = [line];
            } else { currentLines.push(line); }
        }
        if (currentLines.length > 0) blocks.push(currentLines.join('\n'));
        return blocks;
    }

    const ADDR_HINTS = /(রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|গ্রাম|থানা|উপজেলা|জেলা|ডাকঘর|মহল্লা|সেক্টর|ব্লক|লেন|নগর|ঢাকা|চট্টগ্রাম|খুলনা|বরিশাল|রাজশাহী|রংপুর|সিলেট|ময়মনসিংহ|road|house|holding|flat|bazar|thana|district|dhaka|ctg|village|vill|gram|post|union|sector|sec|block|lane|dist|jela|police\s*station|ps|area)/i;
    const EN_PROD_RE = '(?:\\b(?:pcs?|pis|piece|pieces|pack|packet|packs|set|combo|box|bottle|jar|size|pant|pants|diaper|daiper|diper|daipar|dayaper|dp|napkin|oil|cream|soap|shampoo|lotion|powder|tshirt|shirt|panjabi|saree|kurti|honey|pillow|balis|methi|gain|iqra|book|blanket|bed|sheet|bedsheet)\\b|\\b\\d+\\s*(?:kg|gm|gram|ml|ltr)\\b)';
    const BN_PROD_WORDS = 'পিস|পিসিস|সাইজ|সেট|কম্বো|তেল|ক্রিম|সাবান|প্যান্ট|ডায়াপার|ডায়াপার|ডায়পার|ডিপি|বালিশ|মধু|শাড়ি|পাঞ্জাবি|মেথি|গেইন|ইকরা|বই|কম্বল|বেডশিট|চাদর|বেড|মশারি|প্রোডাক্ট|পণ্য|আইটেম';
    const BN_CLASSIFIERS = '(?:[০-৯0-9]+\\s*)?(?:টা|টি)';
    const PRODUCT_LINE_RE = new RegExp(`${EN_PROD_RE}|${BOUNDARY_PRE}(?:${BN_PROD_WORDS}|${BN_CLASSIFIERS})${BOUNDARY_POST}`, 'i');
    const looksLikeAddress = line => {
        if (NOTE_LINE_RE.test(line)) return false;
        if (ADDR_HINTS.test(line)) return true;
        const geoEngine = (root && root.BDGeoIntelligence) || (typeof require === 'function' ? require('./bd_geo_intelligence.js') : null);
        if (geoEngine && typeof geoEngine.resolveLocation === 'function' && geoEngine.resolveLocation(line).matched) return true;
        return (line.match(/,/g) || []).length >= 2 || (line.length >= 25 && !extractPhones(line).length && extractAmount(line) === null);
    };
    const isProductLine = line => PROD_LABEL_RE.test(line) || PRODUCT_LINE_RE.test(line);
    const looksLikeName = line => {
        const t = (line || '').trim();
        if (!t || t.length > 60 || isProductLine(t) || NOTE_LINE_RE.test(t) || NOTE_HINT_RE.test(t)) return false;
        if (COLOR_WORDS_RE.test(t) || extractPhones(t).length > 0 || extractAmount(t) !== null || extractBareAmount(t) !== null) return false;
        if (/^(?:station|village|market|address|district|jela|zila|jo|thana|upazila|গ্রাম|বাজার|ঠিকানা|জেলা|থানা|উপজেলা)\b/i.test(t)) return false;
        if (looksLikeAddress(t)) return false;
        return t.split(/\s+/).length <= 6 && /[A-Za-zঀ-৿]/.test(t);
    };

    const KNOWN_COLORS_RE = new RegExp(BOUNDARY_PRE + '(' + COLOR_LIST + ')' + BOUNDARY_POST, 'i');
    const KNOWN_SIZE_RE = new RegExp(BOUNDARY_PRE + '(free\\s*size|extra\\s*large|small|medium|large|xxxl|xxl|xl|xs|3l\\+3xl|3l|6xl|(?<![\'’])[sml]|ডাবল\\s*এক্সেল|এক্সএক্সএল|এক্সএল|এক্সেল|স্মল|লার্জ|মিডিয়াম|এম|এল|এস|[০-৯0-9]{1,2}\\s*[-–]\\s*[০-৯0-9]{1,2}\\s*(?:মাস|month|months|m)|[০-৯0-9]{1,2}\\s*(?:inch|ইঞ্চি|মাস|বছর|months|years)|[234]\\d|[২৩৪][০-৯])' + BOUNDARY_POST, 'i');

    function extractSizeAndColor(text) {
        let size = '', color = '';
        const t = (text || '').replace(new RegExp(WA_HEADER_RE.source, 'gmi'), '');
        const bnSizeMap = {'৩এল':'3L','৬এক্সএল':'6XL','এম':'M','এল':'L','এক্সএল':'XL','এক্সেল':'XL','ডাবল এক্সেল':'XXL','এক্সএক্সএল':'XXL','স্মল':'S','এস':'S'};
        const sl = t.match(/(?:সাইজ|size)\s*[:：=\-]?\s*([^\n\r,|;।]+)/i);
        if (sl && sl[1].trim()) {
            let rawSize = sl[1].trim().split(/(?:কালার|রং|রঙ|color)\s*[:：=\-]?/i)[0].trim();
            size = bnSizeMap[rawSize] || (/^[০-৯]+$/.test(rawSize) ? bnToEnDigits(rawSize) : rawSize);
        } else {
            const sk = t.match(KNOWN_SIZE_RE);
            if (sk) { const rSz = bnToEnDigits((sk[1] || sk[0]).trim()); size = bnSizeMap[rSz] || rSz; }
        }

        const cl = t.match(/(?:কালার|রং|রঙ|color)\s*[:：=\-]\s*([^\n\r,|;।]+)/i);
        const clSuffix = t.match(new RegExp('(' + COLOR_LIST + ')\\s*(?:কালার|রং|রঙ|color)', 'i'));
        if (cl && cl[1].trim()) {
            const rawCol = cl[1].trim(), ckInLabel = rawCol.match(KNOWN_COLORS_RE);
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
        const exploded = explodeInlineLabels(rawBlock.trim());
        const lines = exploded.split('\n').map(l => l.replace(WA_HEADER_RE, '').trim()).filter(Boolean);
        const phones = extractPhones(exploded), primaryPhone = phones[0] || '', secondaryPhone = phones[1] || '';
        let amount = 0, quantity = 1, customerName = '', product = '';
        const addressParts = [], noteParts = [];

        for (const l of lines) {
            const a = extractAmount(l); if (a !== null) amount = a;
            const q = extractQuantity(l); if (q !== null) quantity = q;
        }
        if (amount === 0) { for (const l of lines) { const a = extractBareAmount(l); if (a !== null) { amount = a; break; } } }
        for (const l of lines) {
            if (/^\s*(?:name|নাম|nam\b|গ্রাহক|কাস্টমার|customer|mname)\s*[:：\-=\.]?\s*/i.test(l) && !extractPhones(l).length) {
                let cn = l.replace(/^\s*(?:name|নাম|nam\b|গ্রাহক|কাস্টমার|customer|mname)\s*[:：\-=\.]?\s*/i, '').trim();
                cn = cn.replace(/^[\s.:\-=]+/, '').replace(/[\s.:\-=]+$/, '').trim();
                if (/^M[A-Z][a-z]+/.test(cn)) cn = cn.slice(1);
                const sp = splitNameAndAddress(cn);
                if (sp) { customerName = sp.name; if (sp.address) addressParts.push(stripLocationLabel(sp.address)); }
                else { customerName = cn; }
                break;
            }
        }
        for (const l of lines) {
            if (customerName && l.includes(customerName)) continue;
            const lPhones = extractPhones(l);
            if (lPhones.length > 0) {
                const pm = bnToEnDigits(l).match(/(?:\+?880|0{1,2}880)?[ \-.]?0?1[3-9](?:[ \-.()]?\d){8}/);
                if (pm) {
                    const before = l.slice(0, pm.index).trim().replace(/[,|;:\-=]+$/, '').trim();
                    const after = l.slice(pm.index + pm[0].length).trim().replace(/^[,|;:\-=]+/, '').trim();
                    const LABEL_ONLY_RE = /^(?:phone|mobile|cell|contact|tel|ফোন|মোবাইল|নাম্বার|নম্বর|বিকল্প|backup)$/i;
                    if (before && !customerName && !LABEL_ONLY_RE.test(before) && looksLikeName(before)) {
                        customerName = before.replace(/^\s*(?:name|নাম|গ্রাহক|কাস্টমার|customer)\s*[:：\-=]\s*/i, '').trim();
                    }
                    if (after) {
                        const aftAmt = extractAmount(after);
                        if (aftAmt !== null) {
                            if (amount === 0) amount = aftAmt;
                            const aftClean = bnToEnDigits(after).replace(MONEY_RE, '').replace(/[-:,=\d৳\s]+/g, ' ').trim();
                            if (aftClean.length >= 2) addressParts.push(stripLocationLabel(aftClean));
                        } else addressParts.push(stripLocationLabel(after));
                    }
                }
                continue;
            }
            const lineAmt = extractAmount(l);
            if (lineAmt !== null) {
                let p = bnToEnDigits(l).replace(MONEY_RE, '').replace(/(?:৳|tk\.?|taka|টাকা|ট(?![া-ৌ])|\/-|\bcod\b|মূল্য|দাম|বিল|bill|টোটাল|price|amount|total)\s*[:：\-=]?\s*/gi, '').trim();
                if (lineAmt) p = p.replace(new RegExp('(?:^|[\\s:=,-])' + lineAmt + '(?:[\\s:=,-]|$)', 'g'), ' ').trim();
                p = p.replace(/[-:,=]+/g, ' ').replace(/\s{2,}/g, ' ').trim();
                if (p.length >= 2) {
                    if (PROD_LABEL_RE.test(l) || PRODUCT_LINE_RE.test(p)) {
                        const cleanP = p.replace(/^(?:product|পণ্য|আইটেম|item|মালামাল|মাল|প্রোডাক্ট)\s*[:：\-=]?\s*/i, '').trim();
                        if (!product) product = cleanP || p;
                    } else addressParts.push(stripLocationLabel(p));
                }
                continue;
            }
            if (PROD_LABEL_RE.test(l)) {
                const p = l.replace(PROD_LABEL_RE, '').trim();
                if (!product) product = p; else noteParts.push(l);
                continue;
            }
            if (PRODUCT_LINE_RE.test(l)) {
                if (!product) product = l; else noteParts.push(l);
                continue;
            }
            if (NOTE_LINE_RE.test(l)) { noteParts.push(l); continue; }
            if (/^\s*(?:address|ঠিকানা|এড্রেস|addr|station|village|market)\s*[:：\-=]/i.test(l) || looksLikeAddress(l)) {
                if (!customerName) { const sp = splitNameAndAddress(l); if (sp) { customerName = sp.name; if (sp.address) addressParts.push(stripLocationLabel(sp.address)); continue; } }
                addressParts.push(stripLocationLabel(l)); continue;
            }
            const isNameTitle = new RegExp('^(?:md|mr|mrs|ms|dr|এমডি|মোঃ|মো:|মো|মোহাম্মদ|মুহাম্মদ)' + BOUNDARY_POST, 'i').test(l.trim());
            if (!customerName && (isNameTitle || looksLikeName(l))) {
                let cand = l.replace(/^\s*mname\b[:：\-]?\s*/i, '').trim();
                if (/^M[A-Z][a-z]+/.test(cand)) cand = cand.slice(1);
                customerName = cand; continue;
            }
            if (NOTE_HINT_RE.test(l)) { noteParts.push(l); continue; }
            addressParts.push(stripLocationLabel(l));
        }

        let address = addressParts.filter((v, i, a) => v && a.indexOf(v) === i).join(', ');
        phones.forEach(p => { address = stripPhoneFromAddress(address, p); });
        if (!customerName || customerName === 'গ্রাহক') {
            if (lines.length > 0 && looksLikeName(lines[0])) {
                let cand = lines[0].replace(/^[\s.:\-=]+/, '').replace(/[\s.:\-=]+$/, '').trim();
                if (/^M[A-Z][a-z]+/.test(cand)) cand = cand.slice(1);
                customerName = cand;
            } else {
                const sp = splitNameAndAddress(address);
                if (sp) { customerName = sp.name; address = sp.address; }
            }
        }
        if (customerName && address.startsWith(customerName)) address = address.slice(customerName.length).replace(/^[,\s;।|:-]+/, '').trim();

        let district = '', thana = '', district_en = '', thana_en = '';
        const geoEngine = (root && root.BDGeoIntelligence) || (typeof require === 'function' ? require('./bd_geo_intelligence.js') : null);
        if (geoEngine && typeof geoEngine.resolveLocation === 'function') {
            let g = geoEngine.resolveLocation(address);
            if (!g.district && exploded) { const fallbackG = geoEngine.resolveLocation(exploded); if (fallbackG.district) g = fallbackG; }
            district = g.district || ''; thana = g.thana || 'সদর'; district_en = g.district_en || ''; thana_en = g.thana_en || 'Sadar';
        }

        let health = 'ready'; const issues = [];
        if (!primaryPhone) { health = 'problem'; issues.push('ফোন নম্বর পাওয়া যায়নি'); }
        if (!address || address.length < 5) { health = 'problem'; issues.push('ঠিকানা অসম্পূর্ণ'); }
        if (amount <= 0) { if (health !== 'problem') health = 'warning'; issues.push('COD টাকার পরিমাণ ০'); }
        if (!customerName) { customerName = 'গ্রাহক'; issues.push('নাম পাওয়া যায়নি'); }
        const { size, color } = extractSizeAndColor(exploded);
        const vParts = [color?.replace(/^(?:কালার|color|রং|রঙ)\s*[:：\-]?\s*/i, '').trim(), size?.replace(/^(?:সাইজ|size)\s*[:：\-]?\s*/i, '').trim()].filter(Boolean);
        const pureVRe = /^(?:(?:সাইজ|size|কালার|color|রং|রঙ)\s*[:：\-]?\s*[^,|;]+|[^,|;\s]+\s*(?:কালার|color|রং|রঙ)|free\s*size|small|medium|large|extra\s*large|xs|s|m|l|xl|xxl|xxxl|[2-4]\d|[২৩৪][০-৯]|গোলাপি|নীল|লাল|হলুদ|কালো|সাদা|আকাশি|পিংক|ব্লু|রেড|pink|blue|black|white|red|yellow|green)$/i;
        const deliveryNotes = noteParts.filter(n => !pureVRe.test(n.trim()));

        return {
            id: idx + 1, customer_name: customerName, customer_phone: primaryPhone, secondary_phone: secondaryPhone,
            shipping_address: address, district: district, thana: thana,
            district_en: district_en, thana_en: thana_en, amount: amount, quantity: quantity,
            product_name: product, variant: vParts.join(', '), size: size, color: color,
            note: deliveryNotes.join(' | '), health: health, issues: issues, raw_text: rawBlock
        };
    }

    function parseBulk(rawText) {
        const blocks = splitParcelBlocks(rawText);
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
