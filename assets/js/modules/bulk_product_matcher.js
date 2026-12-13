/**
 * Bulk Product Matcher Engine (Zero-Latency Intelligent Semantic Classifier)
 * Resolves raw order text and notes to the exact product catalog entity.
 * Supports bilingual synonyms, multi-piece variants, button/pant diapers, and FAANG Rule 3 (< 200 lines).
 * @version 1.0.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], factory);
    else if (typeof module === 'object' && module.exports) module.exports = factory();
    else {
        const mod = factory();
        root.BulkProductMatcher = mod;
        root.resolveBilingualProduct = mod.resolveBilingualProduct;
    }
}(typeof self !== 'undefined' ? self : (typeof window !== 'undefined' ? window : this), function () {
    'use strict';

    const DIGIT_MAP = {
        '১': '1', '২': '2', '৩': '3', '৪': '4', '৫': '5', '৬': '6', '৭': '7', '৮': '8', '৯': '9', '০': '0',
        '1': '১', '2': '২', '3': '৩', '4': '৪', '5': '৫', '6': '৬', '7': '৭', '8': '৮', '9': '৯', '0': '০'
    };

    const PIECE_RE = /([০-৯0-9]+)\s*(?:['’`]?\s*(?:পিস|pis|pcs|pic|pics|piece|pieces|টি|টা))/i;
    const BUTTON_RE = /(?:বাটন|বটম|বাটম|বোতাম|button|baton|batton|botton|botom|bottom|dgl|dlg|double\s*leakage)/i;
    const PANT_RE = /(?:প্যান্ট|pant|pants|dp)/i;
    const DIAPER_RE = /(?:ডায়াপার|ডায়াপার|ডায়পার|diaper|daiper|dp)/i;
    const NON_DIAPER_RE = /(?:কাঁথা|কাথা|চাদর|বেড|শাড়ি|পাঞ্জাবি|ব্ল্যাংকেট|কম্বল|বালিশ|katha|nakshi|bedsheet|blanket|pillow)/i;

    const APPAREL_CATEGORIES = [
        ['কম্বল|blanket|ব্ল্যাংকেট', 45],
        ['বালিশ|pillow|balis', 45],
        ['চাদর|bedsheet|বেডশিট|bed\\s*sheet', 45],
        ['নকশী|নকশি|nakshi', 55],
        ['কাঁথা|কাথা|katha', 50],
        ['হেয়ার|চুল|hair', 50],
        ['অয়েল|তেল|oil|মেথি|methi', 55],
        ['ডায়াপার|ডায়াপার|diaper', 35],
        ['শাড়ি|শাড়ী|saree|shari', 45],
        ['পাঞ্জাবি|panjabi|punjabi|পাঞ্জাবী', 45],
        ['ফ্রক|frock|dress|ড্রেস|জামা', 45],
        ['টি-শার্ট|t-shirt|tshirt', 45],
        ['হিজাব|বোরকা|burqa|hijab|borka', 45],
        ['বেবি\\s*সেট|baby\\s*set', 45]
    ];

    function resolveBilingualProduct(rawProd, rawNote, prods, rawAmount = 0, rawQty = 1) {
        if (!prods || !Array.isArray(prods) || prods.length === 0) return null;
        const cleanProd = (rawProd || '').replace(/^(?:পণ্য|প্রোডাক্ট|product|item|আইটেম)\s*[:：ঃ\-=]?\s*/iu, '').trim();
        const prodLower = cleanProd.toLowerCase();
        const combined = (prodLower + ' ' + (rawNote || '')).toLowerCase().trim();
        if (!combined) return null;

        let bestProd = null, bestScore = -999;

        const isBaton = BUTTON_RE.test(combined);
        const isPant = PANT_RE.test(combined) && !isBaton;
        const isDiaper = DIAPER_RE.test(combined) || isBaton || isPant;

        const pieceMatch = combined.match(PIECE_RE);
        const pc = pieceMatch ? pieceMatch[1] : (rawQty > 1 ? String(rawQty) : null);
        const enPc = pc ? (DIGIT_MAP[pc] || pc) : null;
        const bnPc = enPc ? (DIGIT_MAP[enPc] || enPc) : null;

        for (let i = 0; i < prods.length; i++) {
            const p = prods[i];
            const pLower = (p.name || '').toLowerCase();
            let score = 0, hasKw = false;

            if (prodLower.length >= 2 && !/^(?:কোনো|নাই|অর্ডার|পার্সেল|কাস্টমার)$/.test(prodLower)) {
                if (pLower.includes(prodLower) || (prodLower.length > 3 && prodLower.includes(pLower))) {
                    score += 25; hasKw = true;
                }
                const tokens = prodLower.split(/[\s,;।()/-]+/);
                for (let j = 0; j < tokens.length; j++) {
                    const t = tokens[j];
                    if (t.length >= 2 && pLower.includes(t)) { score += 8; hasKw = true; }
                }
            }

            if (isBaton) {
                if (/(?:বাটন|বটম)/i.test(pLower)) { score += 40; hasKw = true; }
                if (/(?:প্যান্ট)/i.test(pLower)) score -= 40;
                if (NON_DIAPER_RE.test(pLower)) score -= 70;
            }

            if (isPant) {
                if (/(?:প্যান্ট)/i.test(pLower)) { score += 40; hasKw = true; }
                if (/(?:বাটন)/i.test(pLower)) score -= 40;
                if (NON_DIAPER_RE.test(pLower)) score -= 70;
                if (/(?:জ্যাকেট|হুডি|jacket|hoodie)/i.test(pLower) && !/(?:জ্যাকেট|হুডি|jacket|hoodie)/i.test(combined)) score -= 70;
            }

            if (isDiaper && /(?:ডায়াপার|ডায়াপার)/i.test(pLower)) {
                score += 20; hasKw = true;
            }

            if (enPc) {
                const matchEn = pLower.includes(enPc + ' পিস') || pLower.includes(enPc + ' pcs') || pLower.includes(enPc + ' pis') || pLower.includes(enPc + ' pic');
                const matchBn = bnPc && pLower.includes(bnPc + ' পিস');
                if (matchEn || matchBn) {
                    score += 35;
                    if (isDiaper) hasKw = true;
                } else if (pLower.includes('পিস') || pLower.includes('pcs') || pLower.includes('pis')) {
                    score -= 25;
                }
            }

            if (rawAmount > 0) {
                const diff = Math.abs((parseFloat(p.price) || 0) - rawAmount);
                if (diff < 2) score += (hasKw ? 30 : 15);
                else if (diff <= 50) score += (hasKw ? 20 : 10);
                else if (diff <= 150) score += (hasKw ? 12 : 5);
            }

            for (let k = 0; k < APPAREL_CATEGORIES.length; k++) {
                const [rx, sc] = APPAREL_CATEGORIES[k];
                const re = new RegExp(rx, 'i');
                if (re.test(combined) && re.test(pLower)) { score += sc; hasKw = true; }
            }

            if (score > bestScore && hasKw) {
                bestScore = score;
                bestProd = p;
            }
        }

        return bestScore >= 20 ? bestProd : null;
    }

    return {
        resolveBilingualProduct: resolveBilingualProduct
    };
}));
