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

    const Helper = (typeof root !== 'undefined' && root.CourierParserRegexHelper) ? root.CourierParserRegexHelper : {};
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

    const NOTE_HINT_RE = /(বিকাশ|নগদ|রকেট|অগ্রিম|পেমেন্ট|পেইড|পরিশোধ|bkash|nagad|advance|paid|কালার|রঙ|রং|সাইজ|অফিস\s*টাইম|ডেলিভারি|delivery|কল\s*(?:করে|করলে)?\s*দিবেন|ফোন\s*(?:করে|করলে)?\s*দিবেন|দেখে\s*(?:শুনে)?\s*টাকা|সাবধানে|বক্স\s*খোলা)/i;
    const NOTE_LINE_RE = /^\s*(?:note|নোট|মন্তব্য|n\.?\s*b\.?)\s*[:：\-–—.]/i;
    const INLINE_LABEL_WORDS = `name|নাম|mobile|phone|ফোন|backup|বিকল্প|address|ঠিকানা|amount|টাকা|cod|দাম|মূল্য|${LOC_WORDS}`;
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
        const blocks = [];
        for (const block of cleaned.split(/\n\s*(?:-{2,}|—{2,}|={2,}|\*{2,})\s*\n/g)) {
            for (const p of block.split(/\n\s*\n\s*\n+/g)) {
                for (const chunk of p.split(/\n\s*\n/g).map(c => c.trim()).filter(Boolean)) {
                    let current = [], sawPhone = false, sawAmount = false;
                    const phonesSeen = new Set();
                    for (const l of chunk.split('\n')) {
                        const lPhones = extractPhones(l);
                        if (sawPhone && sawAmount && lPhones.some(ph => !phonesSeen.has(ph))) {
                            if (current.length) blocks.push(current.join('\n').trim());
                            current = []; sawPhone = false; sawAmount = false; phonesSeen.clear();
                        }
                        current.push(l);
                        if (lPhones.length) { sawPhone = true; lPhones.forEach(ph => phonesSeen.add(ph)); }
                        if (extractAmount(l) !== null) sawAmount = true;
                    }
                    if (current.length) blocks.push(current.join('\n').trim());
                }
            }
        }
        return blocks;
    }

    const ADDR_HINTS = /(রোড|বাড়ি|হোল্ডিং|ফ্ল্যাট|বাজার|পাড়া|গ্রাম|থানা|উপজেলা|জেলা|ঢাকা|চট্টগ্রাম|খুলনা|বরিশাল|রাজশাহী|রংপুর|সিলেট|ময়মনসিংহ|road|house|holding|flat|bazar|thana|district|dhaka|ctg)/i;
    const PRODUCT_LINE_RE = /(\b(?:pcs?|pis|piece|pieces|pack|packet|packs|set|combo|box|bottle|jar|kg|gm|gram|ml|ltr|size|pant|pants|diaper|daiper|napkin|oil|cream|soap|shampoo|lotion|powder|tshirt|shirt|panjabi|saree|kurti|honey|pillow|balis)\b|পিস|সাইজ|সেট|কম্বো|তেল|ক্রিম|সাবান|প্যান্ট|ডায়াপার|বালিশ|মধু|শাড়ি|পাঞ্জাবি)/i;
    const looksLikeAddress = line => ADDR_HINTS.test(line) || (line.match(/,/g) || []).length >= 2 || (line.length >= 25 && !extractPhones(line).length && extractAmount(line) === null);
    const looksLikeName = line => !extractPhones(line).length && extractAmount(line) === null && extractBareAmount(line) === null && !looksLikeAddress(line) && line.length <= 60 && line.trim().split(/\s+/).length <= 6 && /[A-Za-zঀ-৿]/.test(line);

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
            if (/^\s*(?:name|নাম)\s*[:：\-=]\s*/i.test(l) && !extractPhones(l).length) {
                customerName = l.replace(/^\s*(?:name|নাম)\s*[:：\-=]\s*/i, '').trim(); break;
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
                    if (before && !customerName && looksLikeName(before)) customerName = before;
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
            if (extractAmount(l) !== null) {
                const p = bnToEnDigits(l).replace(MONEY_RE, '').replace(/(?:৳|tk\.?|taka|টাকা|\/-|\bcod\b|মূল্য|দাম|price|amount|total)/gi, '').replace(/[-:,=\d\s]+/g, ' ').trim();
                if (p.length >= 2) {
                    if (PRODUCT_LINE_RE.test(p)) { if (!product) product = p; }
                    else addressParts.push(stripLocationLabel(p));
                }
                continue;
            }
            if (NOTE_LINE_RE.test(l) || NOTE_HINT_RE.test(l)) { noteParts.push(l); continue; }
            if (!customerName && looksLikeName(l)) { customerName = l; continue; }
            if (PRODUCT_LINE_RE.test(l)) { if (!product) product = l; else noteParts.push(l); continue; }
            addressParts.push(stripLocationLabel(l));
        }

        let address = addressParts.filter((v, i, a) => v && a.indexOf(v) === i).join(', ');
        phones.forEach(p => { address = stripPhoneFromAddress(address, p); });

        let district = '', thana = '';
        if (root && root.BDGeoIntelligence && typeof root.BDGeoIntelligence.resolveLocation === 'function') {
            const g = root.BDGeoIntelligence.resolveLocation(address || exploded);
            district = g.district || ''; thana = g.thana || '';
        }

        let health = 'ready';
        const issues = [];
        if (!primaryPhone) { health = 'problem'; issues.push('ফোন নম্বর পাওয়া যায়নি'); }
        if (!address || address.length < 5) { health = 'problem'; issues.push('ঠিকানা অসম্পূর্ণ'); }
        if (amount <= 0) { if (health !== 'problem') health = 'warning'; issues.push('COD টাকার পরিমাণ ০'); }
        if (!customerName) { customerName = 'গ্রাহক'; issues.push('নাম পাওয়া যায়নি'); }

        return {
            id: idx + 1, customer_name: customerName, customer_phone: primaryPhone, secondary_phone: secondaryPhone,
            shipping_address: address, district: district, thana: thana, amount: amount, quantity: quantity,
            product_name: product, note: noteParts.join(' | '), health: health, issues: issues, raw_text: rawBlock
        };
    }

    function parseBulk(rawText) {
        const blocks = splitParcelBlocks(rawText);
        let ready = 0, warnings = 0, problems = 0;
        const rows = blocks.map((b, i) => {
            const r = parseSingleParcel(b, i);
            if (r.health === 'ready') ready++;
            else if (r.health === 'warning') warnings++;
            else problems++;
            return r;
        });
        return { total: rows.length, stats: { total: rows.length, ready, warnings, problems }, rows };
    }

    return { bnToEnDigits, normalizeBDPhone, extractPhones, stripPhoneFromAddress, parseSingleParcel, parseSingle: parseSingleParcel, parseBulk };
}));
