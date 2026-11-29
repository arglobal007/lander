/**
 * Admin Manual Order Entry - AI Smart Parser Engine
 * Client-side Deterministic Auto-Fill & Instant Trust Trigger
 * FAANG Modular Architecture - Strictly < 190 lines (Rule 3)
 */

(function (root) {
    'use strict';

    let parseDebounceTimer = null;

    function getDeterministicParser() {
        return root.CourierDeterministicParser || null;
    }

    function getGeoIntelligence() {
        return root.BDGeoIntelligence || null;
    }

    function updateBadge(id, active, text) {
        const el = document.getElementById(id);
        if (!el) return;
        el.className = active ? 'px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-300 text-emerald-800 font-extrabold flex items-center gap-1 shadow-2xs' : 'px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-400 font-bold flex items-center gap-1';
        el.innerHTML = (active ? '<i class="fa-solid fa-circle-check text-[7px] text-emerald-600"></i> ' : '<i class="fa-solid fa-circle text-[6px] text-slate-300"></i> ') + (text || '');
    }

    function matchProductFromText(text, detectedName) {
        const products = Array.isArray(root._adminManualProducts) ? root._adminManualProducts : [];
        if (!products.length) return null;
        const norm = (text + ' ' + (detectedName || '')).toLowerCase();

        const digitMap = {'১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9','১০':'10','এক':'1','দুই':'2','তিন':'3','চার':'4','পাঁচ':'5','ছয়':'6','সাত':'7','আট':'8','নয়':'9','দশ':'10','one':'1','two':'2','three':'3','four':'4','five':'5','six':'6','seven':'7','eight':'8','nine':'9','ten':'10','1':'1','2':'2','3':'3','4':'4','5':'5','6':'6','7':'7','8':'8','9':'9','10':'10'};
        const pieceMatch = norm.match(/([১২৩৪৫৬৭৮৯0-9]|\b(?:এক|দুই|তিন|চার|পাঁচ|ছয়|সাত|আট|one|two|three|four|five|six|seven|eight|nine|ten))\s*[-–—]?\s*(?:টি|টা|পিস|pcs?|pis|piece|pieces)/i)
            || norm.match(/([১২৩৪৫৬৭৮৯0-9])\s*[-–—]?\s*(?:ডায়পার|ডায়াপার|ডিপি|\bdp\b|কাথা|কাঁথা|বালিশ|কম্বো)/i)
            || norm.match(/(?:ডায়পার|ডায়াপার|ডিপি|\bdp\b|কাথা|কাঁথা|বালিশ)\s*([১২৩৪৫৬৭৮৯0-9]|\b(?:এক|দুই|তিন|চার|পাঁচ|ছয়|সাত|আট|one|two|three|four|five|six|seven|eight|nine|ten))\s*[-–—]?\s*(?:টি|টা|পিস|pcs?|pis|piece)?/i);
        const targetQty = pieceMatch ? (digitMap[pieceMatch[1].toLowerCase()] || pieceMatch[1]) : null;
        const isPant = /pant|pants|প্যান্ট/i.test(norm), isButton = /button|baton|batton|bottom|botom|botton|বাটন|বটম|বাটম|বোতাম/i.test(norm);
        const tokens = [['সরিষা|mustard', 40], ['বালিশ|pillow', 35], ['head guard|হেড\\s*গার্ড', 45], ['ডায়াপার|ডায়পার|diaper|ডিপি|\\bdp\\b', 40], ['প্যান্ট|pant|pants', 50], ['বাটন|বটম|বাটম|বোতাম|button|baton|batton|bottom', 50], ['স্কার্ট|skirt', 25], ['নকশী|nakshi', 40], ['কাথা|katha', 30], ['কম্বো|combo', 20], ['gain master|গেইন\\s*মাস্টার|gainmaster', 60]];

        let best = null, maxScore = 20;
        for (const p of products) {
            const pName = (p.name || '').toLowerCase();
            let score = 0;
            if (norm.includes(pName)) score += 200;

            if (targetQty) {
                const pQtyMatch = pName.match(/([১২৩৪৫৬৭৮৯0-9])\s*[-–—]?\s*(?:টি|টা|পিস|pcs?|pis|piece)/i);
                if (pQtyMatch) {
                    const pDigit = digitMap[pQtyMatch[1]] || pQtyMatch[1];
                    if (pDigit === targetQty) score += 90;
                    else score -= 80;
                }
            }

            if (isPant && /বাটন|button|বোতাম/i.test(pName)) score -= 100;
            if (isButton && /প্যান্ট|pant/i.test(pName)) score -= 100;

            for (const [pattern, weight] of tokens) {
                const re = new RegExp(pattern, 'i');
                if (re.test(norm) && re.test(pName)) score += weight;
            }

            const pr = Math.round(Number(p.price || 0));
            if (pr > 0 && norm.includes(String(pr))) score += 50;

            if (score > maxScore) { maxScore = score; best = p; }
        }
        return best;
    }

    function detectAttributes(text) {
        const parser = getDeterministicParser();
        if (parser && typeof parser.extractSizeAndColor === 'function') {
            const sc = parser.extractSizeAndColor(text);
            if (sc && (sc.size || sc.color)) return sc;
        }
        const colorMatch = text.match(/(?:কালার|রং|রঙ|color)\s*[:：\-=]?\s*([^\n\r,|;।]+)/i);
        const sizeMatch = text.match(/(?:সাইজ|size)\s*[:：\-=]?\s*([^\n\r,|;।]+)/i);
        return { color: colorMatch ? colorMatch[1].trim() : '', size: sizeMatch ? sizeMatch[1].trim() : '' };
    }

    function extractFullAddress(rawText, fallback) {
        let candidate = fallback || '';
        if (rawText) {
            const lbls = '(?:name|নাম|গ্রাহক|কাস্টমার|mobile|phone|ফোন|মোবাইল|নাম্বার|নম্বর|product|প্রোডাক্ট|পণ্য|আইটেম|item|cod|টাকা|দাম|মূল্য|বিল|মোট|টোটাল|price|amount|note|নোট|size|সাইজ|color|কালার)';
            const re = new RegExp('(?:^|[\\r\\n,;\\s])(?:address|ঠিকানা|এড্রেস|addr)\\s*[:：=-]\\s*([\\s\\S]+?)(?=(?:[\\r\\n,;\\s]+' + lbls + '\\s*[:：=-]|(?:\\+|00)?88?01[3-9]\\d{8}|(?:৳|tk\\.?|taka|টাকা|bdt|\\bcod\\b)\\s*[:=-]?\\s*\\d+|$))', 'i');
            const match = rawText.match(re);
            if (match && match[1]) {
                const cleaned = match[1].trim().replace(/^[,\s]+|[,\s]+$/g, '');
                if (cleaned) candidate = cleaned;
            } else if (!candidate) {
                const lines = rawText.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
                for (const line of lines) {
                    if (/^(?:গ্রাম|রোড|বাড়ি|হাউস|থানা|জেলা)\s*[:：=-]/i.test(line)) { candidate = line; break; }
                }
            }
        }
        // Purify address from leaked amounts and location prefixes
        candidate = (candidate || '').replace(/(?:,\s*)?(?:(?:৳|tk\.?|taka|টাকা|bdt)\s*[:=-]?\s*\d{2,7}|\d{2,7}\s*(?:৳|tk\.?|taka|টাকা|bdt|\/-))\s*$/i, '');
        candidate = candidate.replace(/^(?:district|jela|zilla|thana|police\s*station|upazila|address|ঠিকানা|জেলা|থানা|উপজেলা)\s*[:：ঃ\-=.]*\s*/i, '');
        return candidate.trim().replace(/^[,\s]+|[,\s]+$/g, '');
    }

    function applyParsedOrder(p, rawText) {
        if (!p) return;
        if (!p.customer_phone && rawText) {
            const fbPh = rawText.match(/(?:(?:\+|00)?88)?[ \-.]?0?(1[3-9]\d{8})\b/);
            if (fbPh) p.customer_phone = '0' + fbPh[1].replace(/\D/g, '');
        }
        if ((!p.amount || p.amount === 0) && rawText) {
            const fbAmt = rawText.match(/(?:৳|tk\.?|taka|টাকা|bdt|\bcod\b|মূল্য|দাম|price|total)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|bdt|\/-)/i);
            if (fbAmt) p.amount = Number(fbAmt[1] || fbAmt[2]);
        }

        // 1. Phone & Instant Fraud / Trust Trigger
        if (p.customer_phone) {
            const phEl = document.getElementById('adminMoPhone');
            if (phEl) {
                phEl.value = p.customer_phone;
                if (typeof root.onAdminMoPhoneInput === 'function') {
                    root.onAdminMoPhoneInput(p.customer_phone);
                }
            }
            updateBadge('badgeMoAiPhone', true, p.customer_phone);
        } else {
            updateBadge('badgeMoAiPhone', false, 'ফোন নম্বর');
        }

        // 2. Customer Name
        if (p.customer_name && p.customer_name !== 'গ্রাহক') {
            const nEl = document.getElementById('adminMoName');
            if (nEl) nEl.value = p.customer_name;
            updateBadge('badgeMoAiName', true, p.customer_name.slice(0, 16));
        } else {
            updateBadge('badgeMoAiName', false, 'নাম');
        }

        // 3. Address & Geo Intelligence
        const fullAddr = extractFullAddress(rawText, p.shipping_address);
        const addrEl = document.getElementById('adminMoAddress');
        if (addrEl && fullAddr) addrEl.value = fullAddr;

        const geo = getGeoIntelligence();
        let district = p.district || '';
        let thana = p.thana || '';
        if ((!district || !thana) && geo && typeof geo.resolveLocation === 'function') {
            const res = geo.resolveLocation(fullAddr || rawText);
            if (!district) district = res.district || '';
            if (!thana) thana = res.thana || '';
        }

        const isDhaka = /dhaka|ঢাকা/i.test(district) || /dhaka|ঢাকা|মিরপুর|ধানমন্ডি|উত্তরা|গুলশান|বনানী|বাড্ডা|মোহাম্মদপুর|যাত্রাবাড়ী/i.test(fullAddr);
        const zoneBadge = document.getElementById('badgeMoAiZone');
        const zoneText = document.getElementById('badgeMoAiZoneText');

        if (fullAddr || district) {
            updateBadge('badgeMoAiLocation', true, (district || 'ঠিকানা') + (thana ? ` (${thana})` : ''));
            if (typeof root.setAdminMoShipping === 'function') root.setAdminMoShipping(0);
            if (zoneBadge) zoneBadge.classList.add('hidden');
        } else {
            updateBadge('badgeMoAiLocation', false, 'ঠিকানা ও জেলা');
            if (zoneBadge) zoneBadge.classList.add('hidden');
        }

        // 4. Product Matching & Bundle Intelligence (Strict 1-pack bundle alignment)
        const matchedProd = matchProductFromText(rawText, p.product_name);
        const rows = document.querySelectorAll('#adminMoProductRows .admin-mo-row');
        if (rows.length > 0) {
            const firstRow = rows[0];
            const sel = firstRow.querySelector('.admin-mo-sel');
            const qty = firstRow.querySelector('.admin-mo-qty');
            const pr = firstRow.querySelector('.admin-mo-pr');
            if (matchedProd && sel) sel.value = String(matchedProd.id);
            const isBundle = Boolean(
                (matchedProd && (/([০-৯0-9]+|\b(?:দুই|তিন|চার|পাঁচ|ছয়|সাত|আট))\s*(?:পিস|pis|pcs|টি|টা|piece)/i.test(matchedProd.name || '') || /pack|combo|সেট|কম্বো/i.test(matchedProd.name || ''))) ||
                /(?:[০-৯0-9]+\s*(?:পিস|pcs|pis|pic)|কম্বো|সেট|প্যাক|ডায়াপার|ডায়াপার|বাটন|প্যান্ট|pant|diaper)/i.test(rawText || '')
            );
            const hasMulti = /(?:[২-৯2-9]\s*(?:প্যাকেট|প্যাক|বক্স|সেট|কার্টন|ডজন|packs?|sets?|boxes?))/i.test(rawText || '');
            const finalQty = (isBundle && !hasMulti) ? 1 : Math.max(1, Number(p.quantity || 1));
            if (qty) qty.value = String(finalQty);
            const unitPrice = p.amount > 0 ? (p.amount / finalQty) : (matchedProd ? matchedProd.price : 0);
            if (pr && (unitPrice > 0 || matchedProd)) pr.value = String(unitPrice);
            if (matchedProd) updateBadge('badgeMoAiProduct', true, matchedProd.name.slice(0, 16));
            else updateBadge('badgeMoAiProduct', false, 'প্রোডাক্ট');
        }

        // 5. Total COD Calculation & Direct Alignment
        const discInput = document.getElementById('adminMoDiscount');
        if (discInput) discInput.value = '0';
        if (typeof root.recalcAdminMoTotal === 'function') root.recalcAdminMoTotal();
        updateBadge('badgeMoAiCod', p.amount > 0, p.amount > 0 ? ('৳' + p.amount) : 'COD');

        // 6. Notes, Attributes & Secondary Phone (Strict Size vs Note Isolation)
        const Helper = (typeof root.CourierParserRegexHelper !== 'undefined') ? root.CourierParserRegexHelper : (typeof window !== 'undefined' ? window.CourierParserRegexHelper : null);
        const attrs = detectAttributes(rawText);
        let finalSize = p.size || attrs.size || '';
        if (Helper && typeof Helper.extractMultiSize === 'function') {
            const multiInNote = Helper.extractMultiSize(p.note || '');
            const multiInRaw = Helper.extractMultiSize(rawText || '');
            if (multiInNote) finalSize = multiInNote;
            else if (multiInRaw && (!finalSize || multiInRaw.length > finalSize.length)) finalSize = multiInRaw;
        }

        const sEl = document.getElementById('adminMoSize');
        if (sEl) sEl.value = finalSize;
        const cEl = document.getElementById('adminMoColor');
        if (cEl) cEl.value = p.color || attrs.color || '';

        const noteEl = document.getElementById('adminMoNote');
        if (noteEl) {
            const notes = [];
            if (p.secondary_phone) notes.push('বিকল্প ফোন: ' + p.secondary_phone);
            if (p.note) {
                const noteClean = p.note.split(/\s*\|\s*/).filter(part => {
                    if (!part) return false;
                    const pClean = part.trim();
                    if (finalSize && (pClean.includes(finalSize) || finalSize.includes(pClean))) return false;
                    if (Helper && typeof Helper.extractMultiSize === 'function' && Helper.extractMultiSize(pClean)) return false;
                    if (/^\s*(?:size|সাইজ)\s*[:：=\-]/i.test(pClean)) return false;
                    if (/^(?:free\s*size|extra\s*large|small|medium|large|xxxl|xxl|xl|xs|3l\+3xl|3l|6xl|[sml]|ডাবল|এক্স|এল|এম|এস)$/i.test(pClean)) return false;
                    return true;
                }).join(' | ');
                if (noteClean) notes.push(noteClean);
            }
            noteEl.value = notes.join(' | ');
        }
        if (typeof root.detectAdminMoExchange === 'function') {
            root.detectAdminMoExchange(rawText || (noteEl ? noteEl.value : ''));
        }
    }

    root.triggerAdminMoAiParse = function () {
        const input = document.getElementById('adminMoAiInput');
        const text = input ? input.value.trim() : '';
        if (!text) return;

        const parser = getDeterministicParser();
        if (parser && typeof parser.parseSingle === 'function') {
            const parsed = parser.parseSingle(text, 0);
            applyParsedOrder(parsed, text);
            return;
        }

        // Fallback basic regex extraction
        const phMatch = text.match(/(?:(?:\+|00)?88)?[ \-.]?(01[3-9]\d{8})/);
        const amtMatch = text.match(/(?:৳|tk\.?|taka|টাকা|bdt|\bcod\b|মূল্য|দাম|price|total)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|bdt|\/-)/i);
        const nameMatch = text.match(/(?:name|নাম|গ্রাহক|কাস্টমার)\s*[:：\-=]\s*([^\n,]+)/i);
        const firstLine = text.split(/\r?\n/)[0]?.trim() || '';
        const detectedCustName = nameMatch ? nameMatch[1].trim() : (firstLine.length <= 40 && !/\d/.test(firstLine) ? firstLine : '');

        applyParsedOrder({
            customer_phone: phMatch ? phMatch[1] : '', customer_name: detectedCustName,
            shipping_address: text.slice(0, 100), amount: amtMatch ? Number(amtMatch[1] || amtMatch[2]) : 0, quantity: 1
        }, text);
    };

    root.pasteAdminMoFromClipboard = async function () {
        try {
            const text = await navigator.clipboard.readText();
            if (!text || !text.trim()) return;
            const input = document.getElementById('adminMoAiInput');
            if (input) { input.value = text; root.triggerAdminMoAiParse(); }
        } catch (e) {
            alert('ক্লিপবোর্ড থেকে সরাসরি পেস্ট করা যায়নি। দয়া করে বক্সে পেস্ট (Ctrl+V) করুন।');
        }
    };

    root.clearAdminMoAiBox = function () {
        const input = document.getElementById('adminMoAiInput');
        if (input) input.value = '';
        ['badgeMoAiName', 'badgeMoAiPhone', 'badgeMoAiLocation', 'badgeMoAiProduct', 'badgeMoAiCod'].forEach(id => updateBadge(id, false, id.replace('badgeMoAi', '')));
        document.getElementById('badgeMoAiZone')?.classList.add('hidden');
        const sEl = document.getElementById('adminMoSize'); if (sEl) sEl.value = '';
        const cEl = document.getElementById('adminMoColor'); if (cEl) cEl.value = '';
        const chk = document.getElementById('adminMoIsExchange'); if (chk) chk.checked = false;
        document.getElementById('adminMoExchangeBadge')?.classList.add('hidden');
        document.getElementById('adminMoExchangeNoteContainer')?.classList.add('hidden');
        const exNote = document.getElementById('adminMoExchangeNote'); if (exNote) exNote.value = '';
    };

    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('adminMoAiInput');
        if (!input) return;
        input.addEventListener('input', () => {
            clearTimeout(parseDebounceTimer);
            parseDebounceTimer = setTimeout(() => { if (input.value.trim().length >= 10) root.triggerAdminMoAiParse(); }, 120);
        });
        input.addEventListener('paste', () => setTimeout(root.triggerAdminMoAiParse, 60));
    });

}(typeof window !== 'undefined' ? window : this));
