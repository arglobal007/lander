/**
 * Courier Bulk Deterministic Parser Engine (Zero-Latency Client-Side)
 * 1:1 Port of Air Global BD Mini Architecture. Handles 1 to 1,000+ orders synchronously.
 * Zero AI Cost, 0% Name-Address Swap, Strictly 200-300 lines limit (FAANG Modular Rule 3).
 * @version 3.840.0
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
    const Geo = (typeof root !== 'undefined' && root.BDGeoIntelligence)
        ? root.BDGeoIntelligence
        : (typeof require === 'function' ? require('./bd_geo_intelligence.js') : null);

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

    const MONEY_RE = (Helper && Helper.MONEY_RE) ? Helper.MONEY_RE : /(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম|price|amount|total)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-|\/(?!\d))/i;
    const NOTE_LINE_RE = /^\s*(?:note|notes|নোট|মন্তব্য|n\.?\s*b\.?)\s*[:：\-–—.]/i;
    const NOTE_HINT_RE = /(বিকাশ|নগদ|রকেট|অগ্রিম|পেমেন্ট|পেইড|পরিশোধ|bkash|nagad|rocket|advance|paid|payment|কালার|রঙ|রং|সাইজ|পছন্দ|কাছাকাছি|দিতে পার|না থাকলে|অফিস\s*(?:টাইম|সময়)|office\s*(?:time|hour)|ডেলিভারি|delivery|কল\s*(?:কর|দিবেন)|call\s*(?:before|first)|ফোন\s*(?:কর|দিবেন)|সাবধানে)/i;

    const EN_PROD_RE = '(?:\\b(?:pcs?|pis|piece|pieces|pack|packet|packs|set|combo|box|bottle|jar|size|pant|pants|diaper|daiper|diper|daipar|dayaper|dp|napkin|oil|cream|soap|shampoo|serum|lotion|powder|tshirt|shirt|panjabi|saree|kurti|honey|pillow|balis|methi|gain|iqra|book|blanket|bed|sheet|bedsheet)\\b|\\b\\d+\\s*(?:kg|gm|gram|ml|ltr)\\b)';
    const BN_PROD_WORDS = 'পিস|পিসিস|সাইজ|সেট|কম্বো|তেল|ক্রিম|সাবান|প্যান্ট|ডায়াপার|ডায়াপার|ডায়পার|ডিপি|বালিশ|মধু|শাড়ি|পাঞ্জাবি|মেথি|গেইন|ইকরা|বই|কম্বল|বেডশিট|চাদর|বেড|মশারি|প্রোডাক্ট|পণ্য|আইটেম';
    const BN_CLASSIFIERS = '(?:[০-৯0-9]+\\s*)?(?:টা|টি)';
    const BOUNDARY_PRE = '(?:^|[^a-zA-Z0-9\\u0980-\\u09FF])';
    const BOUNDARY_POST = '(?=[^a-zA-Z0-9\\u0980-\\u09FF]|$)';
    const PRODUCT_LINE_RE = new RegExp(`${EN_PROD_RE}|${BOUNDARY_PRE}(?:${BN_PROD_WORDS}|${BN_CLASSIFIERS})${BOUNDARY_POST}`, 'i');

    const ADDRESS_HINTS_EN = /\b(road|rd|street|st|lane|block|sector|po|p\.o\.|thana|district|upazila|union|village|vill|gram|ward|house|holding|flat|floor|building|academy|college|school|market|dhaka|chittagong|chattogram|sylhet|khulna|barisal|barishal|rajshahi|rangpur|mymensingh|cumilla|comilla|noakhali|gazipur|narayanganj|narayangonj|bazar|bajar|para)\b/i;
    const ADDRESS_HINTS_BN = /(উপজেলা|জেলা|থানা|ইউনিয়ন|গ্রাম|রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|একাডেমি|কলেজ|স্কুল|ভবন|মার্কেট|সড়ক|নগর|ঢাকা|চট্টগ্রাম|সিলেট|খুলনা|বরিশাল|রাজশাহী|রংপুর|ময়মনসিংহ|কুমিল্লা|গাজীপুর|নারায়ণগঞ্জ|কক্সবাজার)/;

    function looksLikeAddress(line) {
        if (!line) return false;
        if (ADDRESS_HINTS_EN.test(line) || ADDRESS_HINTS_BN.test(line)) return true;
        if (Geo && Geo.resolveLocation && Geo.resolveLocation(line).matched) return true;
        if ((line.match(/,/g) || []).length >= 2) return true;
        return line.length >= 25 && !/@/.test(line) && extractPhones(line).length === 0 && extractAmount(line) === null;
    }

    function looksLikeName(line) {
        const t = (line || '').trim();
        if (!t || extractPhones(t).length > 0 || extractAmount(t) !== null || extractBareAmount(t) !== null) return false;
        if (PRODUCT_LINE_RE.test(t) || NOTE_LINE_RE.test(t) || NOTE_HINT_RE.test(t)) return false;
        if (looksLikeAddress(t)) return false;
        if (Geo && Geo.resolveLocation && Geo.resolveLocation(t).matched) return false;
        const wordCount = t.split(/\s+/).length;
        return t.length <= 60 && wordCount <= 6 && /[A-Za-zঀ-৿]/.test(t);
    }

    function explodeInlineLabels(text) {
        const re = /(?:^|[\s,;।|])((?:name|নাম|mname|address|ঠিকানা|district|জেলা|thana|থানা|upazila|উপজেলা|village|গ্রাম|road|রোড)\s*[:：\-=]?\s*(?=[A-Za-z\u0980-\u09FF]))/gi;
        return (text || '').split('\n').map(line => {
            re.lastIndex = 0;
            const cuts = [];
            let m;
            while ((m = re.exec(line)) !== null) {
                const cutPos = m.index + m[0].length - m[1].length;
                if (cutPos > 0) cuts.push(cutPos);
            }
            if (cuts.length === 0) return line;
            const parts = [], starts = [0, ...cuts];
            for (let i = 0; i < starts.length; i++) {
                const seg = line.slice(starts[i], starts[i + 1] || line.length).trim().replace(/^[,;।\s]+|[,;।\s]+$/g, '');
                if (seg) parts.push(seg);
            }
            return parts.join('\n');
        }).join('\n');
    }

    function splitParcelBlocks(input) {
        const splitter = (root && root.BulkOrderSplitter) || (typeof require === 'function' ? (function() { try { return require('./bulk_order_splitter.js'); } catch(e) { return null; } })() : null);
        if (splitter && typeof splitter.splitOrders === 'function') {
            return splitter.splitOrders(input);
        }
        const cleaned = (input || '').replace(/\r\n?/g, '\n').trim();
        if (!cleaned) return [];
        const hardSplit = cleaned.split(/\n\s*(?:-{2,}|—{2,}|={2,}|\*{2,})\s*\n/g);
        const blocks = [];
        for (const block of hardSplit) {
            const parts = block.split(/\n\s*\n+/g).map(c => c.trim()).filter(Boolean);
            blocks.push(...parts);
        }
        return blocks;
    }

    function parseSingleParcel(rawBlock, idx) {
        const original = (rawBlock || '').trim();
        const exploded = explodeInlineLabels(original);
        const lines = exploded.split('\n').map(l => l.trim()).filter(Boolean);
        const phones = extractPhones(exploded);
        const primaryPhone = phones[0] || '';
        const secondaryPhone = phones[1] || '';

        let amount = 0, quantity = 1, customerName = '', product = '';
        const addressParts = [], noteParts = [];

        // 1. Pass 1: Amounts & Quantities
        for (const l of lines) {
            const a = extractAmount(l); if (a !== null) amount = a;
            const q = extractQuantity(l); if (q !== null) quantity = q;
        }
        if (amount === 0) {
            for (const l of lines) {
                const a = extractBareAmount(l); if (a !== null) { amount = a; break; }
            }
        }

        // 2. Pass 2: Explicit Name Labels
        const NAME_LABEL_RE = /^\s*(?:name|নাম|nam\b|mname|customer|গ্রাহক|কাস্টমার)\s*[:：\-=]?\s*/i;
        for (const l of lines) {
            if (!NAME_LABEL_RE.test(l)) continue;
            if (extractPhones(l).length > 0) continue;
            const nm = l.replace(NAME_LABEL_RE, '').trim().replace(/^[:：\-=]+|[,;।\s]+$/g, '');
            if (nm && nm.length <= 60 && !looksLikeAddress(nm) && !PRODUCT_LINE_RE.test(nm)) {
                customerName = nm;
                break;
            }
        }

        // 3. Pass 3: Classify Remaining Lines
        for (const l of lines) {
            if (customerName && l.includes(customerName)) continue;
            const lPhones = extractPhones(l);
            if (lPhones.length > 0) {
                const stripped = l.replace(/(?:\+?880|0{1,2}880)?[ \-.]?0?1[3-9](?:[ \-.()]?\d){8}/g, ' ').replace(/[-:,=]+/g, ' ').trim();
                if (stripped.length >= 2) {
                    if (NAME_LABEL_RE.test(stripped)) {
                        const nm = stripped.replace(NAME_LABEL_RE, '').trim();
                        if (!customerName && nm && nm.length <= 60) customerName = nm;
                    } else if (looksLikeAddress(stripped)) {
                        addressParts.push(stripLocationLabel(stripped));
                    } else if (!customerName && looksLikeName(stripped)) {
                        customerName = stripped;
                    }
                }
                continue;
            }

            if (extractAmount(l) !== null || extractBareAmount(l) !== null) continue;
            if (NOTE_LINE_RE.test(l) || NOTE_HINT_RE.test(l)) { noteParts.push(l); continue; }
            if (PRODUCT_LINE_RE.test(l)) {
                if (!product) product = l; else noteParts.push(l);
                continue;
            }
            if (looksLikeAddress(l)) {
                addressParts.push(stripLocationLabel(l));
                continue;
            }
            if (!customerName && looksLikeName(l)) {
                customerName = l.replace(NAME_LABEL_RE, '').trim();
                continue;
            }
            addressParts.push(stripLocationLabel(l));
        }

        let address = addressParts.filter((v, i, a) => v && a.indexOf(v) === i).join(', ');
        phones.forEach(p => { address = stripPhoneFromAddress(address, p); });
        if (!customerName) customerName = 'গ্রাহক';

        let district = '', thana = '', district_en = '', thana_en = '';
        if (Geo && typeof Geo.resolveLocation === 'function') {
            let g = Geo.resolveLocation(address);
            if (!g.district && exploded) {
                const fallbackG = Geo.resolveLocation(exploded);
                if (fallbackG.district) g = fallbackG;
            }
            district = g.district || '';
            thana = g.thana || 'সদর';
            district_en = g.district_en || '';
            thana_en = g.thana_en || 'Sadar';
        }

        let health = 'ready'; const issues = [];
        if (!primaryPhone) { health = 'problem'; issues.push('ফোন নম্বর পাওয়া যায়নি'); }
        if (!address || address.length < 4) { health = 'problem'; issues.push('ঠিকানা অসম্পূর্ণ'); }
        if (!district) { health = 'problem'; issues.push('জেলা শনাক্ত করা যায়নি'); }
        if (amount <= 0) { if (health !== 'problem') health = 'warning'; issues.push('COD টাকার পরিমাণ ০'); }

        return {
            id: (idx !== undefined ? idx + 1 : 1),
            customer_name: customerName,
            customer_phone: primaryPhone,
            secondary_phone: secondaryPhone,
            shipping_address: address,
            district: district,
            thana: thana,
            district_en: district_en,
            thana_en: thana_en,
            amount: amount,
            quantity: quantity,
            product_name: product,
            variant: '',
            size: '',
            color: '',
            note: noteParts.join(' | '),
            health: health,
            issues: issues,
            raw_text: rawBlock
        };
    }

    function parseBulk(rawText) {
        const blocks = splitParcelBlocks(rawText);
        let ready = 0, warnings = 0, problems = 0;
        const rows = [];
        for (let i = 0; i < blocks.length; i++) {
            const r = parseSingleParcel(blocks[i], rows.length);
            if (!r.customer_phone && (!r.shipping_address || r.shipping_address.length < 3)) continue;
            if (r.health === 'ready') ready++;
            else if (r.health === 'warning') warnings++;
            else problems++;
            rows.push(r);
        }
        return { total: rows.length, stats: { total: rows.length, ready, warnings, problems }, rows };
    }

    return { bnToEnDigits, normalizeBDPhone, extractPhones, stripPhoneFromAddress, parseSingleParcel, parseSingle: parseSingleParcel, parseBulk };
}));
