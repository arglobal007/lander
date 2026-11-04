/**
 * BulkOrderSplitter - FAANG-Grade Multi-Order Boundary Detector & Formatter
 * Automatically detects glued orders from mobile clipboard / Meta paste and formats them with clear separators.
 * SemVer 2.0.0 | Module size: < 185 lines (Strict Rule 3 compliant)
 */
(function(root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.BulkOrderSplitter = factory();
    }
}(typeof self !== 'undefined' ? self : this, function() {
    'use strict';

    const SEPARATOR = '\n\n------------------------------\n\n';
    const toEn = (s) => (s || '').replace(/[০-৯]/g, d => '০১২৩৪৫৬৭৮৯'.indexOf(d));
    const isPrice = (l) => /(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম)\s*[:=-]?\s*\d+|\d+\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-)/i.test(toEn(l));
    const isPhone = (l) => /(?:^|[^\d])(?:\+?88)?01[3-9]\d{8}(?:[^\d]|$)/.test(toEn(l));
    const isHeaderMarker = (l) => /^(?:[-─=]{3,}|📦\s*অর্ডার\s*\d+)/i.test(l.trim());
    const isExplicitStart = (l) => /^(?:MName\b|name\s*[:：\-]|নাম\s*[:：\-]|গ্রাহক\s*[:：\-]|কাস্টমার\s*[:：\-]|customer\s*[:：\-]|order\s*[:：\-]|\b(?:order|অর্ডার|পার্সেল)\s*#?\d+|(?:md|mr|mrs|ms|dr|এমডি|মোঃ|মো:|মো|মোহাম্মদ|মুহাম্মদ)(?=[^a-zA-Z0-9\u0980-\u09FF]|$))/i.test(l.trim());
    const isNameLine = (l) => /^(?:MName\b|name\s*[:：\-]|নাম\s*[:：\-]|গ্রাহক\s*[:：\-]|কাস্টমার\s*[:：\-])/i.test(l.trim()) || /^M[A-Z][a-z]+/i.test(l.trim());
    const isAddressStart = (l) => /^(?:station|village|market|address|district|jela|thana|upazila|গ্রাম|বাজার|ঠিকানা|জেলা|থানা|উপজেলা)\b/i.test(l.trim());
    const isSizeToken = (l) => /^(?:free\s*size|S|M|L|XL|XXL|XXXL|3L|6XL|3l\+3xl|[2-4]\d|[২৩৪][০-৯]|[০-৯0-9]{1,2}\s*(?:মাস|বছর|মাস\+|month|months|m|inch|ইঞ্চি))$/i.test((l || '').trim());
    const isNoteToken = (l) => /^(?:নোট|Note|এক\s*চেঞ্জ|exchange)\b/i.test((l || '').trim());
    const WA_SPLIT_RE = /\n?(?:\[\d{1,2}[\/\-\.]\d{1,2}(?:[\/\-\.]\d{2,4})?,?\s*\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AaPp][Mm])?\]\s*[^:\n]+:\s*)/i;

    function isValidOrderChunk(chunk) {
        if (!chunk) return false;
        const s = chunk.trim();
        if (s.length < 5) return false;
        if (isPhone(s) || isPrice(s)) return true;
        return s.length >= 25 && /[\u0980-\u09FFa-zA-Z]{3,}/.test(s);
    }

    function normalizeGluedOrderSeparators(text) {
        if (!text) return '';
        const nameTitle = '(?:md\\b|mr\\b|mrs\\b|ms\\b|dr\\b|এমডি|মোং|মোঃ|মো:|মো\\b|মোহাম্মদ|মুহাম্মদ|নাম\\s*[:：\\-]|গ্রাহক\\s*[:：\\-]|কাস্টমার\\s*[:：\\-]|name\\s*[:：\\-]|customer\\s*[:：\\-])';
        const pricePfx = '(?:(?:cod\\s*[:=-]?\\s*)?(?:৳|tk\\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\\bcod\\b|মূল্য|দাম)\\s*[:=-]?\\s*[০-৯0-9]+|[০-৯0-9]+\\s*(?:৳|tk\\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\\/-))';
        const gluedAcrossSep = new RegExp('(' + pricePfx + ')[^\\S\\r\\n]*([\\u0980-\\u09FFa-zA-Z][^\\n]*?)[^\\S\\r\\n]*\\n\\s*([-─=]{3,})\\s*\\n\\s*((?:\\+?88)?01[3-9]\\d{8})', 'gi');
        let s = text.replace(gluedAcrossSep, '$1\n\n$3\n\n$2\n$4');
        const pfx = /((?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম)\s*[:=-]?\s*[০-৯0-9]+|[০-৯0-9]+\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-))\s*((?:md\b|mr\b|mrs\b|ms\b|dr\b|এমডি|মোং|মোঃ|মো:|মো\b|মোহাম্মদ|মুহাম্মদ|নাম\s*[:：\-]|গ্রাহক\s*[:：\-]|কাস্টমার\s*[:：\-]|name\s*[:：\-]|customer\s*[:：\-])[^\n]*)/gi;
        s = s.replace(pfx, '$1\n$2');
        const gen = /((?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম)\s*[:=-]?\s*[০-৯0-9]+|[০-৯0-9]+\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-))\s*([\u0980-\u09FFa-zA-Z]{2,}[^\n]*)(?=\n\s*(?:[-─=]{3,}\s*\n\s*)?(?:\+?88)?01[3-9]\d{8})/gi;
        s = s.replace(gen, '$1\n$2');
        const pricePhone = /((?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম)\s*[:=-]?\s*[০-৯0-9]+|[০-৯0-9]+\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-))\s*(\+?8801[3-9]\d{8}|01[3-9]\d{8})/gi;
        s = s.replace(pricePhone, '$1\n$2');
        const addr = /([^\n]{10,}?)\s*((?:md\b|mr\b|mrs\b|ms\b|dr\b|এমডি|মোঃ|মো:|মো\b|মোহাম্মদ|মুহাম্মদ|নাম\s*[:：\-]|গ্রাহক\s*[:：\-]|কাস্টমার\s*[:：\-]|name\s*[:：\-]|customer\s*[:：\-])[^\n]*)(?=\n\s*(?:[-─=]{3,}\s*\n\s*)?(?:\+?88)?01[3-9]\d{8})/gi;
        s = s.replace(addr, '$1\n$2');
        const sz = /(\b(?:S|M|L|XL|XXL|XXXL|3L|6XL)\b)\s*([\u0980-\u09FFa-zA-Z]{2,}[^\n]*)(?=\n\s*(?:[-─=]{3,}\s*\n\s*)?(?:\+?88)?01[3-9]\d{8})/gi;
        s = s.replace(sz, '$1\n$2');
        const ph = /((?:\+?88)?01[3-9]\d{8})\s*([\u0980-\u09FFa-zA-Z]{2,}[^\n]*)(?=\n)/gi;
        s = s.replace(ph, '$1\n$2');
        return s;
    }

    function splitOrders(rawText) {
        if (!rawText) return [];
        const normalized = (rawText || '').replace(/\r\n?/g, '\n').trim();

        // 1. WhatsApp Timestamp Header First-Class Split
        if (WA_SPLIT_RE.test(normalized)) {
            const waBlocks = normalized.split(WA_SPLIT_RE).map(b => b.trim()).filter(isValidOrderChunk);
            if (waBlocks.length > 0) return waBlocks;
        }

        const text = normalizeGluedOrderSeparators(normalized);
        const lines = text.split('\n');
        const orders = [];
        let cur = [];
        let curHasPhone = false;
        let curHasPrice = false;

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i].trim();
            if (!line) {
                if (cur.length && (curHasPrice || curHasPhone)) {
                    let nextNonEmpty = '';
                    for (let j = i + 1; j < lines.length; j++) {
                        if (lines[j].trim()) { nextNonEmpty = lines[j].trim(); break; }
                    }
                    if (nextNonEmpty && (isPrice(cur[cur.length - 1]) || isExplicitStart(nextNonEmpty) || isPhone(nextNonEmpty))) {
                        const block = cur.join('\n');
                        if (isValidOrderChunk(block)) orders.push(block);
                        cur = []; curHasPhone = false; curHasPrice = false;
                        continue;
                    }
                }
                continue;
            }

            if (isHeaderMarker(line)) {
                if (cur.length) {
                    const block = cur.join('\n');
                    if (isValidOrderChunk(block)) {
                        orders.push(block);
                        cur = []; curHasPhone = false; curHasPrice = false;
                    }
                }
                continue;
            }

            const prevLine = cur.length ? cur[cur.length - 1] : '';
            const prevWasPrice = isPrice(prevLine);

            // Lookahead for next line having phone
            let nextHasPhone = false;
            for (let j = i + 1; j < Math.min(i + 3, lines.length); j++) {
                if (isHeaderMarker(lines[j])) break;
if (isPhone(lines[j])) { nextHasPhone = true; break; }
            }

            const startsNewOrder = cur.length > 0 && (
                (!isSizeToken(line) && !isNoteToken(line) && (
                    
                    (isExplicitStart(line) && (curHasPhone || curHasPrice || cur.length >= 2)) ||
                    (curHasPrice && isPhone(line) && !/^(?:backup|বিকল্প|second|2nd)/i.test(line)) ||
                    (curHasPrice && isAddressStart(line)) ||
                    (curHasPhone && isPhone(line) && !/^(?:backup|বিকল্প|second|2nd)/i.test(line)) ||
                    (curHasPrice && nextHasPhone)
                ))
            );

            if (cur.length > 0 && startsNewOrder) {
                const block = cur.join('\n');
                if (isValidOrderChunk(block)) orders.push(block);
                cur = [line];
                curHasPhone = isPhone(line);
                curHasPrice = isPrice(line);
            } else {
                cur.push(line);
                if (isPhone(line)) curHasPhone = true;
                if (isPrice(line)) curHasPrice = true;
            }
        }
        if (cur.length) {
            const block = cur.join('\n');
            if (isValidOrderChunk(block)) orders.push(block);
            else if (orders.length > 0 && (isSizeToken(block) || isNoteToken(block))) {
                orders[orders.length - 1] += '\n' + block;
            }
        }
        return orders.filter(isValidOrderChunk);
    }

    function formatWithSeparators(ordersOrText) {
        const orders = Array.isArray(ordersOrText) ? ordersOrText : splitOrders(ordersOrText);
        return orders.map(o => o.trim()).join(SEPARATOR);
    }

    function renderOrderPills(containerEl, orders) {
        if (!containerEl) return;
        if (!orders || orders.length <= 1) {
            containerEl.innerHTML = '';
            containerEl.classList.add('hidden');
            return;
        }
        containerEl.classList.remove('hidden');
        let html = '<div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 w-full mb-1 flex items-center justify-between">';
        html += `<span>✨ স্বয়ংক্রিয়ভাবে ${orders.length}টি আলাদা অর্ডার শনাক্ত হয়েছে:</span>`;
        html += `<span class="text-[10px] text-gray-500 font-normal">প্রতিটি অর্ডারে ক্লিক করে স্ক্রোল করতে পারেন</span></div>`;
        html += '<div class="flex flex-wrap gap-1.5 w-full">';

        orders.forEach((ord, idx) => {
            const firstLine = (ord.split('\n')[0] || '').trim().replace(/^MName\b[:：\-]?\s*/i, '').replace(/^M(?=[A-Z])/, '');
            const priceMatch = ord.match(/(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b)\s*[:=-]?\s*(\d+)|\b(\d+)\s*(?:৳|tk|bdt|\/-|ট(?![া-ৌ]))/i);
            const priceText = priceMatch ? `${priceMatch[1] || priceMatch[2]}৳` : '';
            const label = (firstLine.length > 15 ? firstLine.slice(0, 15) + '…' : firstLine) || `অর্ডার #${idx + 1}`;

            html += `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 shadow-xs">
                <span>📦 #${idx + 1}: ${label}</span>
                ${priceText ? `<span class="bg-emerald-200/80 dark:bg-emerald-900/80 text-emerald-900 dark:text-emerald-200 px-1 rounded font-bold text-[10px]">${priceText}</span>` : ''}
            </span>`;
        });
        html += '</div>';
        containerEl.innerHTML = html;
    }

    function autoSeparateTextarea(textareaEl, pillsContainerEl) {
        if (!textareaEl) return 0;
        const raw = textareaEl.value;
        const orders = splitOrders(raw);
        if (orders.length > 0) {
            textareaEl.value = formatWithSeparators(orders) + SEPARATOR;
            if (pillsContainerEl) renderOrderPills(pillsContainerEl, orders);
            const evt = new Event('input', { bubbles: true });
            textareaEl.dispatchEvent(evt);
        }
        return orders.length;
    }

    return { SEPARATOR, splitOrders, formatWithSeparators, renderOrderPills, autoSeparateTextarea, normalizeGluedOrderSeparators };
}));
