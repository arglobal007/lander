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
    const LOC_WORDS = (Helper && Helper.LOC_WORDS) ? Helper.LOC_WORDS : 'district|jela|city|police\\s*station|thana|tana|upazila|union|village|market|area|post\\s*office|address|ঠিকানা|জেলা|থানা|উপজেলা|গ্রাম|বাজার|এলাকা';
    const MONEY_RE = (Helper && Helper.MONEY_RE) ? Helper.MONEY_RE : /(?:৳|tk\.?|taka|টাকা|\bcod\b|মূল্য|দাম|price|amount|total)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|\/-|\/(?!\d))/i;

    const COLOR_WORDS_RE = /^(?:coffee|pink|chocolate|black|white|blue|green|red|yellow|golden|orange|navy|maroon|ash|grey|purple|rose|skin|cream|চকলেট|পিঙ্ক|কালো|সাদা|নীল|লাল|হলুদ|মেরুন)$/i;
    const NOTE_HINT_RE = /(বিকাশ|নগদ|রকেট|অগ্রিম|পেমেন্ট|পেইড|পরিশোধ|bkash|nagad|advance|paid|কালার|রঙ|রং|সাইজ|অফিস\s*টাইম|ডেলিভারি|delivery|কল\s*(?:করে|করলে)?\s*দিবেন|ফোন\s*(?:করে|করলে)?\s*দিবেন|দেখে\s*(?:শুনে)?\s*টাকা|সাবধানে|বক্স\s*খোলা|coffee|pink|chocolate|black|white|blue|green|red|yellow|golden|orange|navy|maroon|ash|grey|purple|violet|rose|skin|cream|চকলেট|পিঙ্ক|কালো|সাদা|নীল|লাল|হলুদ|মেরুন|অ্যাশ|\b(?:size\s*[:=-]?\s*)?(?:free\s*size|small|medium|large|extra\s*large|xs|s|m|l|xl|xxl|xxxl|\d{1,2}\s*(?:inch|ইঞ্চি|মাস|বছর|months|years))\b)/i;
    const NOTE_LINE_RE = /^\s*(?:note|নোট|মন্তব্য|n\.?\s*b\.?)\s*[:：\-–—.]/i;
    const PROD_LABEL_RE = /^\s*(?:product|পণ্য|আইটেম|item|মালামাল|মাল|প্রোডাক্ট)\s*[:：\-=]\s*/i;
    const INLINE_LABEL_WORDS = `name|নাম|mobile|phone|ফোন|backup|বিকল্প|address|ঠিকানা|amount|টাকা|cod|দাম|মূল্য|product|পণ্য|প্রোডাক্ট|আইটেম|item|${LOC_WORDS}`;
    const INLINE_LABEL_SPLIT_RE = new RegExp(`(?:^|[\\s,;।])((?:${INLINE_LABEL_WORDS})\\s*(?:\\([^)]*\\))?\\s*[:：\\-=])`, 'gi');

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
            if (cuts.length < 2) return line;
            const parts = [], starts = cuts[0] === 0 ? cuts : [0, ...cuts];
            for (let i = 0; i < starts.length; i++) {
                const seg = line.slice(starts[i], starts[i + 1] || line.length).trim().replace(/[,;।\s]+$/, '');
                if (seg) parts.push(seg);
            }
            return parts.join('\n');
        }).join('\n');
    }

    function splitParcelBlocks(input) {
        const cleaned = (input || '').replace(/\r\n?/g, '\n').trim();
        if (!cleaned) return [];
        const sepRegex = /\n\s*(?:-{3,}|—{3,}|={3,}|\*{3,})\s*\n/g;
        if (sepRegex.test(cleaned)) {
            return cleaned.split(sepRegex).map(s => s.trim()).filter(s => s.length > 3);
        }
        const rawChunks = cleaned.split(/\n\s*\n+/g).map(s => s.trim()).filter(Boolean);
        const blocks = [];
        let currentBlock = [];
        for (const chunk of rawChunks) {
            const hasPhone = extractPhones(chunk).length > 0;
            if (hasPhone) {
                if (currentBlock.length > 0) blocks.push(currentBlock.join('\n'));
                currentBlock = [chunk];
            } else {
                if (currentBlock.length > 0) currentBlock.push(chunk);
                else currentBlock = [chunk];
            }
        }
        if (currentBlock.length > 0) blocks.push(currentBlock.join('\n'));
        return blocks;
    }

    const ADDR_HINTS = /(রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|গ্রাম|থানা|উপজেলা|জেলা|ঢাকা|চট্টগ্রাম|খুলনা|বরিশাল|রাজশাহী|রংপুর|সিলেট|ময়মনসিংহ|road|house|holding|flat|bazar|thana|district|dhaka|ctg)/i;
    const PRODUCT_LINE_RE = /(\b(?:pcs?|pis|piece|pieces|pack|packet|packs|set|combo|box|bottle|jar|kg|gm|gram|ml|ltr|size|pant|pants|diaper|daiper|diper|daipar|dayaper|dp|napkin|oil|cream|soap|shampoo|lotion|powder|tshirt|shirt|panjabi|saree|kurti|honey|pillow|balis|methi|gain|iqra|book|blanket|bed|sheet|bedsheet)\b|পিস|পিসিস|টা|টি|সাইজ|সেট|কম্বো|তেল|ক্রিম|সাবান|প্যান্ট|ডায়াপার|ডায়াপার|ডায়পার|ডিপি|বালিশ|মধু|শাড়ি|পাঞ্জাবি|মেথি|গেইন|ইকরা|বই|কম্বল|বেডশিট|চাদর|বেড|মশারি|প্রোডাক্ট|পণ্য|আইটেম)/i;
    const looksLikeAddress = line => !NOTE_LINE_RE.test(line) && (ADDR_HINTS.test(line) || (line.match(/,/g) || []).length >= 2 || (line.length >= 25 && !extractPhones(line).length && extractAmount(line) === null));
    const looksLikeName = line => !COLOR_WORDS_RE.test(line.trim()) && !extractPhones(line).length && extractAmount(line) === null && extractBareAmount(line) === null && !looksLikeAddress(line) && line.length <= 60 && line.trim().split(/\s+/).length <= 6 && /[A-Za-zঀ-৿]/.test(line);

    function extractSizeAndColor(text) {
        const sm = (text || '').match(/(?:সাইজ|size)\s*[:：\-=]?\s*([^\n\r,|;।]+)|\b(?:free\s*size|small|medium|large|extra\s*large|xs|s|m|l|xl|xxl|xxxl|\d{1,2}\s*(?:inch|ইঞ্চি|মাস|বছর|months|years)|[234]\d)\b/i);
        const cm = (text || '').match(/(?:কালার|রং|রঙ|color)\s*[:：\-=]?\s*([^\n\r,|;।]+)|\b(?:coffee|pink|chocolate|black|white|blue|green|red|yellow|golden|orange|navy|maroon|ash|grey|purple|violet|rose|skin|cream|চকলেট|পিঙ্ক|কালো|সাদা|নীল|লাল|হলুদ|মেরুন|গোলাপী|আকাশি)\b/i);
        return { size: sm ? (sm[1] || sm[0]).trim() : '', color: cm ? (cm[1] || cm[0]).trim() : '' };
    }

    function parseSingleParcel(rawBlock, idx) {
        const exploded = explodeInlineLabels(rawBlock.trim());
        const lines = exploded.split('\n').map(l => l.trim()).filter(Boolean);
        const phones = extractPhones(exploded);
        const primaryPhone = phones[0] || '', secondaryPhone = phones[1] || '';
        let amount = 0, quantity = 1, customerName = '', product = '';
        const addressParts = [], noteParts = [];

        for (const l of lines) {
            const a = extractAmount(l); if (a !== null) amount = a;
            const q = extractQuantity(l); if (q !== null) quantity = q;
        }
        if (amount === 0) {
            for (const l of lines) { const a = extractBareAmount(l); if (a !== null) { amount = a; break; } }
        }
        for (const l of lines) {
            if (/^\s*(?:name|নাম|গ্রাহক|কাস্টমার|customer)\s*[:：\-=]\s*/i.test(l) && !extractPhones(l).length) {
                customerName = l.replace(/^\s*(?:name|নাম|গ্রাহক|কাস্টমার|customer)\s*[:：\-=]\s*/i, '').trim(); break;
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
                let p = bnToEnDigits(l).replace(MONEY_RE, '').replace(/(?:৳|tk\.?|taka|টাকা|\/-|\bcod\b|মূল্য|দাম|price|amount|total)\s*[:：\-=]?\s*/gi, '').trim();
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
            if (NOTE_LINE_RE.test(l) || NOTE_HINT_RE.test(l)) { noteParts.push(l); continue; }
            if (/^\s*(?:address|ঠিকানা|এড্রেস|addr)\s*[:：\-=]/i.test(l) || looksLikeAddress(l)) {
                addressParts.push(stripLocationLabel(l));
                continue;
            }
            if (!customerName && looksLikeName(l)) { customerName = l; continue; }
            if (PRODUCT_LINE_RE.test(l)) { if (!product) product = l; else noteParts.push(l); continue; }
            addressParts.push(stripLocationLabel(l));
        }

        let address = addressParts.filter((v, i, a) => v && a.indexOf(v) === i).join(', ');
        phones.forEach(p => { address = stripPhoneFromAddress(address, p); });

        let district = '', thana = '';
        const geoEngine = (root && root.BDGeoIntelligence) || (typeof require === 'function' ? require('./bd_geo_intelligence.js') : null);
        if (geoEngine && typeof geoEngine.resolveLocation === 'function') {
            const g = geoEngine.resolveLocation(address || exploded);
            district = g.district || ''; thana = g.thana || '';
        }

        let health = 'ready';
        const issues = [];
        if (!primaryPhone) { health = 'problem'; issues.push('ফোন নম্বর পাওয়া যায়নি'); }
        if (!address || address.length < 5) { health = 'problem'; issues.push('ঠিকানা অসম্পূর্ণ'); }
        if (amount <= 0) { if (health !== 'problem') health = 'warning'; issues.push('COD টাকার পরিমাণ ০'); }
        if (!customerName) { customerName = 'গ্রাহক'; issues.push('নাম পাওয়া যায়নি'); }
        const { size, color } = extractSizeAndColor(exploded);

        return {
            id: idx + 1, customer_name: customerName, customer_phone: primaryPhone, secondary_phone: secondaryPhone,
            shipping_address: address, district: district, thana: thana, amount: amount, quantity: quantity,
            product_name: product, size: size, color: color,
            note: noteParts.join(' | '), health: health, issues: issues, raw_text: rawBlock
        };
    }

    function parseBulk(rawText) {
        const blocks = splitParcelBlocks(rawText);
        let ready = 0, warnings = 0, problems = 0;
        const rows = [];
        for (let i = 0; i < blocks.length; i++) {
            const r = parseSingleParcel(blocks[i], rows.length);
            if (!r.customer_phone && (!r.shipping_address || r.shipping_address.length < 3)) {
                continue;
            }
            if (r.health === 'ready') ready++;
            else if (r.health === 'warning') warnings++;
            else problems++;
            rows.push(r);
        }
        return { total: rows.length, stats: { total: rows.length, ready, warnings, problems }, rows };
    }

    return { bnToEnDigits, normalizeBDPhone, extractPhones, stripPhoneFromAddress, extractSizeAndColor, parseSingleParcel, parseSingle: parseSingleParcel, parseBulk };
}));
