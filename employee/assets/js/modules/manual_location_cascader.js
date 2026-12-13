/**
 * Employee Manual Order AI Parser & Dynamic Location Cascader
 * Handles 64 districts & thanas cascading and 1-click AI parse & fill for employees.
 * Strictly < 200 lines (FAANG Modular Rule 3).
 */

function onManualDistrictChange(selectedThana = '') {
    const distEl = document.getElementById('moDistrict');
    const thanaEl = document.getElementById('moThana');
    if (!distEl || !thanaEl) return;

    const dist = distEl.value.trim();
    thanaEl.innerHTML = '<option value="">-- থানা নির্বাচন করুন --</option>';
    if (!dist) return;

    const map = window._bdDistrictsMap || (window.BDGeoIntelligence ? window.BDGeoIntelligence.getDistrictThanasMap() : {});
    const thanas = Array.isArray(map[dist]) ? map[dist] : (window.BDGeoIntelligence ? window.BDGeoIntelligence.getThanas(dist) : ['সদর']);
    let targetThana = (selectedThana || '').trim();
    if (!targetThana || targetThana === dist) {
        targetThana = 'সদর';
    }

    let matched = false;
    const tLower = targetThana.toLowerCase();

    thanas.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t;
        opt.textContent = t;
        const optLower = t.toLowerCase();
        if (targetThana && (optLower === tLower || optLower.includes(tLower) || tLower.includes(optLower))) {
            opt.selected = true;
            matched = true;
        }
        thanaEl.appendChild(opt);
    });

    if (targetThana && !matched) {
        const customOpt = document.createElement('option');
        customOpt.value = targetThana;
        customOpt.textContent = targetThana;
        customOpt.selected = true;
        thanaEl.appendChild(customOpt);
    }
}

async function setManualDistrictAndThana(district, thana) {
    const distEl = document.getElementById('moDistrict');
    if (!distEl || !district) return;
    const targetDist = district.trim().toLowerCase();
    for (let i = 0; i < distEl.options.length; i++) {
        const val = distEl.options[i].value.trim().toLowerCase();
        if (val && (val === targetDist || val.includes(targetDist) || targetDist.includes(val))) {
            distEl.selectedIndex = i;
            onManualDistrictChange(thana || '');
            break;
        }
    }
}

function matchProductForEmpOrder(text, detectedName) {
    const products = Array.isArray(window.MANUAL_ORDER_PRODUCTS) ? window.MANUAL_ORDER_PRODUCTS : [];
    if (!products.length) return null;
    const norm = (text + ' ' + (detectedName || '')).toLowerCase();

    const digitMap = {'২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9','দুই':'2','তিন':'3','চার':'4','পাঁচ':'5','ছয়':'6'};
    const pieceMatch = norm.match(/([২৩৪৫৬৭৮৯23456789]|\b(?:দুই|তিন|চার|পাঁচ|ছয়|সাত|আট))\s*(?:টি|টা|পিস|pcs?|pis|piece)/i)
        || norm.match(/([২৩৪৫৬৭৮৯23456789])\s*(?:ডায়পার|ডায়াপার|কাথা|বালিশ|কম্বো)/i);
    const targetQty = pieceMatch ? (digitMap[pieceMatch[1]] || pieceMatch[1]) : null;

    const tokens = [
        ['সরিষা|সরিষার', 40],
        ['বালিশ|বালি|balis|pellow|pillow', 35],
        ['ডায়াপার|ডায়পার|diaper', 35],
        ['প্যান্ট|pant', 25],
        ['বাটন|button', 25],
        ['স্কার্ট|skirt', 25],
        ['নকশী|নকশি|nakshi', 40],
        ['কাথা|কাঁথা|katha', 30],
        ['কম্বো|combo', 20],
        ['মসলিন|moslin', 35],
        ['মেথি|methi', 40],
        ['gain master|গেইন মাস্টার', 60],
        ['প্রোটিন|protein', 30],
        ['হেয়ার অয়েল|hair oil|তেল', 40]
    ];

    let best = null, maxScore = 20;
    for (const p of products) {
        const pName = (p.name || '').toLowerCase();
        let score = 0;
        if (norm.includes(pName)) score += 200;

        if (targetQty) {
            const pQtyMatch = pName.match(/([২৩৪৫৬৭৮৯23456789])\s*(?:টি|টা|পিস|pcs?|pis|piece)/i);
            if (pQtyMatch) {
                const pDigit = digitMap[pQtyMatch[1]] || pQtyMatch[1];
                if (pDigit === targetQty) score += 60;
                else score -= 50;
            }
        }

        for (const [pattern, weight] of tokens) {
            const re = new RegExp(pattern, 'i');
            if (re.test(norm) && re.test(pName)) score += weight;
        }

        const pr = Math.round(Number(p.price || 0));
        if (pr > 0 && norm.includes(String(pr))) score += 45;

        if (score > maxScore) {
            maxScore = score;
            best = p;
        }
    }
    return best;
}

function detectEmpAttributes(text) {
    const colorMatch = text.match(/(?:কালার|রং|রঙ|color)\s*[:：\-=]?\s*([^\n\r,|;।]+)/i);
    const sizeMatch = text.match(/(?:সাইজ|size)\s*[:：\-=]?\s*([^\n\r,|;।]+)/i);
    return {
        color: colorMatch ? colorMatch[1].trim() : '',
        size: sizeMatch ? sizeMatch[1].trim() : ''
    };
}

function extractFullAddress(rawText, fallback) {
    if (!rawText) return fallback || '';
    const lbls = '(?:name|নাম|গ্রাহক|কাস্টমার|mobile|phone|ফোন|মোবাইল|নাম্বার|নম্বর|product|প্রোডাক্ট|পণ্য|আইটেম|item|cod|টাকা|দাম|মূল্য|বিল|মোট|টোটাল|price|amount|note|নোট|size|সাইজ|color|কালার)';
    const re = new RegExp('(?:^|[\\r\\n,;\\s])(?:address|ঠিকানা|এড্রেস|addr|location)\\s*[:：=-]\\s*([\\s\\S]+?)(?=(?:[\\r\\n,;\\s]+' + lbls + '\\s*[:：=-]|(?:\\+|00)?88?01[3-9]\\d{8}|(?:৳|tk\\.?|taka|টাকা|\\bcod\\b)\\s*[:=-]?\\s*\\d+|$))', 'i');
    const match = rawText.match(re);
    if (match && match[1]) {
        const cleaned = match[1].replace(/\s*\r?\n\s*/g, ', ').trim().replace(/^[,\s]+|[,\s]+$/g, '');
        if (cleaned) return cleaned;
    }
    const geoHints = /(?:গ্রাম|রোড|বাড়ি|হাউস|মহল্লা|ব্লক|সেক্টর|থানা|উপজেলা|জেলা|বাজার|পোস্ট|স্টেশন|ঢাকা|চট্টগ্রাম|সিলেট|রাজশাহী|খুলনা|বরিশাল|রংপুর|ময়মনসিংহ|কুমিল্লা|গাজীপুর|নারায়ণগঞ্জ|house|road|village|thana|upazila|district|dhaka)/i;
    const skipLine = /^(?:name|নাম|গ্রাহক|কাস্টমার|mobile|phone|ফোন|মোবাইল|product|প্রোডাক্ট|পণ্য|cod|টাকা|দাম|মূল্য|বিল|মোট|price|amount|size|সাইজ|color|কালার)\s*[:：=-]/i;
    const lines = rawText.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
    const addrLines = [];
    for (const line of lines) {
        if (skipLine.test(line)) continue;
        if (/^(?:\+?88)?01[3-9]\d{8}$/.test(line.replace(/[\s-]/g, ''))) continue;
        if (/^(?:৳|tk\.?|taka|টাকা|\d+\s*(?:টাকা|tk|\/-))$/i.test(line)) continue;
        if (geoHints.test(line)) addrLines.push(line);
    }
    if (addrLines.length > 0) return addrLines.join(', ');
    if (fallback && fallback !== rawText.slice(0, 120)) return fallback;
    return lines.filter(l => !skipLine.test(l) && !/01[3-9]\d{8}/.test(l)).join(', ') || (fallback || '');
}

async function parseAndFillManualOrder() {
    const inputEl = document.getElementById('moAiPaste');
    const text = inputEl ? inputEl.value.trim() : '';
    if (!text) {
        const notify = (typeof showToast === 'function') ? showToast : alert;
        return notify('অনুগ্রহ করে মেসেজ বা পার্সেল টেক্সট পেস্ট করুন।', 'error');
    }

    const btn = document.querySelector('button[onclick="parseAndFillManualOrder()"]');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> প্রসেস হচ্ছে...'; }

    try {
        let p = null;
        if (window.CourierDeterministicParser && typeof window.CourierDeterministicParser.parseSingle === 'function') {
            p = window.CourierDeterministicParser.parseSingle(text, 0);
        } else {
            const ph = text.match(/(?:(?:\+|00)?88)?(01[3-9]\d{8})/);
            const amt = text.match(/(?:৳|tk\.?|taka|টাকা|\bcod\b|মূল্য|দাম|price|total)\s*[:=-]?\s*(\d{2,7})|(\d{2,7})\s*(?:৳|tk\.?|taka|টাকা|\/-)/i);
            const nm = text.match(/(?:name|নাম|গ্রাহক|কাস্টমার)\s*[:：\-=]\s*([^\n,]+)/i);
            p = {
                customer_phone: ph ? ph[1] : '',
                customer_name: nm ? nm[1].trim() : '',
                shipping_address: text.slice(0, 120),
                amount: amt ? Number(amt[1] || amt[2]) : 0,
                quantity: 1
            };
        }

        if (p.customer_name && p.customer_name !== 'গ্রাহক') {
            const nameEl = document.getElementById('moCustomerName');
            if (nameEl) nameEl.value = p.customer_name;
        }

        if (p.customer_phone) {
            const phoneEl = document.getElementById('moCustomerPhone');
            if (phoneEl) {
                phoneEl.value = p.customer_phone;
                if (typeof onManualPhoneInput === 'function') {
                    onManualPhoneInput(p.customer_phone);
                }
            }
        }

        const fullAddr = extractFullAddress(text, p.shipping_address);
        if (fullAddr) {
            const addrEl = document.getElementById('moAddress');
            if (addrEl) addrEl.value = fullAddr;
        }

        let district = p.district || '', thana = p.thana || '';
        if ((!district || !thana) && window.BDGeoIntelligence && typeof window.BDGeoIntelligence.resolveLocation === 'function') {
            const res = window.BDGeoIntelligence.resolveLocation(fullAddr || text);
            if (!district) district = res.district || '';
            if (!thana) thana = res.thana || '';
        }

        if (district) {
            await setManualDistrictAndThana(district, thana || '');
        }

        const shipEl = document.getElementById('moShippingCharge');
        if (shipEl) shipEl.value = '0';

        const Helper = (typeof window !== 'undefined' ? window.CourierParserRegexHelper : null);
        const attrs = detectEmpAttributes(text);
        let finalEmpSize = p.size || attrs.size || '';
        if (Helper && typeof Helper.extractMultiSize === 'function') {
            const multiInNote = Helper.extractMultiSize(p.note || '');
            const multiInRaw = Helper.extractMultiSize(text || '');
            if (multiInNote) finalEmpSize = multiInNote;
            else if (multiInRaw && (!finalEmpSize || multiInRaw.length > finalEmpSize.length)) finalEmpSize = multiInRaw;
        }

        const sizeEl = document.getElementById('moSize');
        if (sizeEl) sizeEl.value = finalEmpSize;
        const colorEl = document.getElementById('moColor');
        if (colorEl) colorEl.value = attrs.color || p.color || '';

        const noteEl = document.getElementById('moNote');
        if (noteEl) {
            const notes = [];
            if (p.secondary_phone) notes.push('বিকল্প ফোন: ' + p.secondary_phone);
            if (p.note) {
                const noteClean = p.note.split(/\s*\|\s*/).filter(part => {
                    if (!part) return false;
                    const pClean = part.trim();
                    if (finalEmpSize && (pClean.includes(finalEmpSize) || finalEmpSize.includes(pClean))) return false;
                    if (Helper && typeof Helper.extractMultiSize === 'function' && Helper.extractMultiSize(pClean)) return false;
                    if (/^\s*(?:size|সাইজ)\s*[:：=\-]/i.test(pClean)) return false;
                    if (/^(?:free\s*size|extra\s*large|small|medium|large|xxxl|xxl|xl|xs|3l\+3xl|3l|6xl|[sml]|ডাবল|এক্স|এল|এম|এস)$/i.test(pClean)) return false;
                    return true;
                }).join(' | ');
                if (noteClean) notes.push(noteClean);
            }
            noteEl.value = notes.join(' | ');
        }

        // Product matching & Bundle Intelligence (Strict 1-pack bundle alignment)
        const matchedProd = matchProductForEmpOrder(text, p.product_name);
        const rows = document.querySelectorAll('#moProductRows .mo-item-row');
        if (rows.length > 0) {
            const firstRow = rows[0];
            const sel = firstRow.querySelector('.mo-prod-select');
            const qty = firstRow.querySelector('.mo-prod-qty');
            const pr = firstRow.querySelector('.mo-prod-price');
            if (matchedProd && sel) sel.value = String(matchedProd.id);
            const isBundle = Boolean(
                (matchedProd && (/([০-৯0-9]+|\b(?:দুই|তিন|চার|পাঁচ|ছয়|সাত|আট))\s*(?:পিস|pis|pcs|টি|টা|piece)/i.test(matchedProd.name || '') || /pack|combo|সেট|কম্বো/i.test(matchedProd.name || ''))) ||
                /(?:[০-৯0-9]+\s*(?:পিস|pcs|pis|pic)|কম্বো|সেট|প্যাক|ডায়াপার|ডায়াপার|বাটন|প্যান্ট|pant|diaper)/i.test(text || '')
            );
            const hasMulti = /(?:[২-৯2-9]\s*(?:প্যাকেট|প্যাক|বক্স|সেট|কার্টন|ডজন|packs?|sets?|boxes?))/i.test(text || '');
            const finalQty = (isBundle && !hasMulti) ? 1 : Math.max(1, Number(p.quantity || 1));
            if (qty) qty.value = String(finalQty);
            const unitPrice = p.amount > 0 ? (p.amount / finalQty) : (matchedProd ? matchedProd.price : 0);
            if (pr && (unitPrice > 0 || matchedProd)) pr.value = String(unitPrice);
        }

        // Reset discount & calculate clean COD total
        const discInput = document.getElementById('moDiscount');
        if (discInput) discInput.value = '0';
        if (typeof recalcManualOrderTotal === 'function') recalcManualOrderTotal();

        if (typeof showToast === 'function') showToast('⚡ AI পার্সেল তথ্য সফলভাবে অটো-ফিল হয়েছে!', 'success');
    } catch (err) {
        if (typeof showToast === 'function') showToast('AI পার্সিং ব্যর্থ হয়েছে: ' + err.message, 'error');
    } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
    }
}

async function pasteMoAiFromClipboard() {
    try {
        const text = await navigator.clipboard.readText();
        if (!text || !text.trim()) return;
        const el = document.getElementById('moAiPaste');
        if (el) { el.value = text; parseAndFillManualOrder(); }
    } catch (_) {
        if (typeof showToast === 'function') showToast('ক্লিপবোর্ডে অনুমতি দিন বা বক্সে পেস্ট করুন।', 'warning');
    }
}

function clearMoAiPasteBox() {
    const el = document.getElementById('moAiPaste'); if (el) el.value = '';
}
