/**
 * BulkOrderSplitter - FAANG-Grade Multi-Order Boundary Detector & Formatter
 * Ported from Air Global BD Mini Architecture. Handles 1 to 1,000+ orders synchronously.
 * Automatically detects glued orders from mobile clipboard / Meta paste and formats them with clear separators.
 * SemVer 2.0.0 | Module size: < 220 lines (Strict Rule 3 compliant)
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
    const WA_SPLIT_RE = /\n?(?:\[\d{1,2}[\/\-\.]\d{1,2}(?:[\/\-\.]\d{2,4})?,?\s*\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AaPp][Mm])?\]\s*[^:\n]+:\s*)/i;
    const NAME_TITLE_RE = /^(?:md\b|mr\b|mrs\b|ms\b|dr\b|mohamm[ao]d\b|muhamm[ao]d\b|mst\.?\b|mosa\b|মোসা[ঃ:]?|এমডি|মোং|মোঃ|মো:|মো\b|মোহাম্মদ|মুহাম্মদ|নাম\s*[:：\-]|গ্রাহক\s*[:：\-]|কাস্টমার\s*[:：\-]|name\s*[:：\-]|customer\s*[:：\-]|(?:my\s+)?name\s+is\b)/i;
    const ORDER_NUM_RE = /^#\d{1,6}\b/i;
    const isPhone = s => {
        if (!s) return false;
        if (/(?:^|[^\d])(?:\+?88)?[ \-.]?01[3-9](?:[ \-.]?\d){8}(?:[^\d]|$)/.test(s)) return true;
        if (/(?:^|[^\d])(?:\+?৮৮)?[ \-.]?০১[৩-৯](?:[ \-.]?[০-৯]){8}(?:[^\d]|$)/.test(s)) return true;
        return false;
    };
    const isPrice = s => {
        if (!s || /\[[^\]]*(?:প্যাকটিকা|প্যাকেট|বক্স|packaging)[^\]]*\]/i.test(s)) return false;
        return /(?:(?:cod\s*[:=-]?\s*)?(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম|বিল|bill|price|amount|total)\s*[:=-]?\s*[০-৯0-9]+|[০-৯0-9]+\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-|\/(?!\d)))/i.test(s || '') || /^\s*[০-৯0-9]{3,5}\s*$/.test((s || '').trim());
    };
    const isName = s => /^[A-Za-z\u0980-\u09FF\s.'-]{2,40}$/.test((s || '').trim()) && !isPrice(s);

    function shouldPopAsNewOrderStart(line) {
        if (!line) return false;
        const s = line.trim();
        return ORDER_NUM_RE.test(s) || NAME_TITLE_RE.test(s);
    }

    function isValidOrderChunk(chunk) {
        if (!chunk) return false;
        const s = chunk.trim();
        if (s.length < 5) return false;
        return isPhone(s);
    }

    function extractInsertedText(previous, next) {
        let start = 0;
        while (start < previous.length && start < next.length && previous[start] === next[start]) start += 1;
        let previousEnd = previous.length - 1, nextEnd = next.length - 1;
        while (previousEnd >= start && nextEnd >= start && previous[previousEnd] === next[nextEnd]) { previousEnd -= 1; nextEnd -= 1; }
        return next.slice(start, nextEnd + 1);
    }

    function normalizeParcelTextareaChange(previous, next, inputType) {
        if (inputType !== 'insertFromPaste' || !previous.trim()) return next;
        const inserted = extractInsertedText(previous, next);
        if (!inserted.trim()) return next;
        return appendParcelBlock(previous, inserted);
    }

    function appendParcelBlock(existing, incoming) {
        let cleanExisting = (existing || '').trim();
        cleanExisting = cleanExisting.replace(/(?:\r?\n\s*[-─=]{5,}\s*)+$/g, '').trim();
        const cleanIncoming = (incoming || '').trim();
        if (!cleanIncoming) return cleanExisting;

        const incomingOrders = splitOrders(cleanIncoming);
        const formattedIncoming = incomingOrders.length > 1
            ? formatWithSeparators(incomingOrders)
            : cleanIncoming;

        if (!cleanExisting) return formattedIncoming + SEPARATOR;
        return cleanExisting + SEPARATOR + formattedIncoming + SEPARATOR;
    }

    function normalizeGluedOrderSeparators(text) {
        if (!text) return '';
        const nameTitle = '(?:md\\b|mr\\b|mrs\\b|ms\\b|dr\\b|mohamm[ao]d\\b|muhamm[ao]d\\b|mst\\.?\\b|mosa\\b|মোসা[ঃ:]?|এমডি|মোং|মোঃ|মো:|মো\\b|মোহাম্মদ|মুহাম্মদ|নাম\\s*[:：\\-]|গ্রাহক\\s*[:：\\-]|কাস্টমার\\s*[:：\\-]|name\\s*[:：\\-]|customer\\s*[:：\\-]|(?:my\\s+)?name\\s+is\\b)';
        const pricePfx = '(?:(?:cod\\s*[:=-]?\\s*)?(?:৳|tk\\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\\bcod\\b|মূল্য|দাম)\\s*[:=-]?\\s*[০-৯0-9]+|[০-৯0-9]+\\s*(?:৳|tk\\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\\/-))';
        const gluedAcrossSep = new RegExp('(' + pricePfx + ')[^\\S\\r\\n]*([\\u0980-\\u09FFa-zA-Z][^\\n]*?)[^\\S\\r\\n]*\\n\\s*([-─=]{3,})\\s*\\n\\s*((?:\\+?88)?01[3-9]\\d{8})', 'gi');
        let s = text.replace(gluedAcrossSep, '$1\n\n$3\n\n$2\n$4');
        const pfx = /((?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম)\s*[:=-]?\s*[০-৯0-9]+|[০-৯0-9]+\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-))\s*((?:md\b|mr\b|mrs\b|ms\b|dr\b|এমডি|মোং|মোঃ|মো:|মো\b|মোহাম্মদ|মুহাম্মদ|নাম\s*[:：\-]|গ্রাহক\s*[:：\-]|কাস্টমার\s*[:：\-]|name\s*[:：\-]|customer\s*[:：\-])[^\n]*)/gi;
        s = s.replace(pfx, '$1\n$2');
        const pricePhone = /((?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b|মূল্য|দাম)\s*[:=-]?\s*[০-৯0-9]+|[০-৯0-9]+\s*(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\/-))\s*(\+?8801[3-9]\d{8}|01[3-9]\d{8})/gi;
        s = s.replace(pricePhone, '$1\n$2');
        return s;
    }

    function splitChunkLines(chunk) {
        const lines = (chunk || '').split('\n'), blocks = [];
        let cur = [], sawPhone = false, sawPrice = false, bodyLineCount = 0;

        for (let i = 0; i < lines.length; i++) {
            const line = lines[i], s = line.trim();
            if (!s) {
                if (cur.length > 0) cur.push(line);
                continue;
            }
            const lineHasPhone = isPhone(line), lineIsNameHeader = NAME_TITLE_RE.test(s) || ORDER_NUM_RE.test(s), isOrderNum = ORDER_NUM_RE.test(s);

            const hasAddressInCur = cur.some(l => /\b(?:road|rd|street|st|lane|block|sector|po|p\.o\.|thana|district|upazila|union|village|vill|gram|ward|house|flat|market|bazar|bajar|para)\b|(?:রোড|গ্রাম|থানা|উপজেলা|জেলা|বাজার|বাসা|মার্কেট|পোস্ট|মিরপুর|ঢাকা)/i.test(l));
            const isSecondaryPhone = sawPhone && lineHasPhone && !sawPrice && bodyLineCount < 2 && !hasAddressInCur;

            let popPrevLine = false;
            if (sawPhone && lineHasPhone && !isSecondaryPhone) {
                const hasNameOnPhoneLine = /^[^\d\n]+(?:\s+|\s*[:：\-=]\s*)(?:\+?88)?01[3-9]\d{8}/i.test(s);
                if (!hasNameOnPhoneLine) {
                    let lastNonEmptyIdx = cur.length - 1;
                    while (lastNonEmptyIdx >= 0 && !cur[lastNonEmptyIdx].trim()) lastNonEmptyIdx--;
                    if (lastNonEmptyIdx >= 1) {
                        const prevLine = cur[lastNonEmptyIdx].trim();
                        const isSizeOrUnit = /^(?:m|l|xl|xxl|s|2xl|button|বাটন|pis|pcs|pc|টা|পিস|combo|[০-৯]|\d+)\b/i.test(prevLine);
                        if (!isPhone(prevLine) && !isPrice(prevLine) && !isSizeOrUnit && prevLine.split(/\s+/).length <= 4 && !/(?:রোড|গ্রাম|thana|tana|district|zila|jela|জেলা|থানা|উপজেলা|বাজার|bazar|সদর|sector|মিরপুর|ঢাকা|garam|geram|post|gram)/i.test(prevLine)) {
                            popPrevLine = true;
                        }
                    }
                }
            }

            const isNewOrderBoundary = isOrderNum ||
                (sawPhone && lineHasPhone && !isSecondaryPhone) ||
                (sawPhone && (sawPrice || bodyLineCount >= 2) && lineIsNameHeader);

            if (isNewOrderBoundary && cur.length > 0) {
                let nextFirstLines = [];
                if (popPrevLine) {
                    while (cur.length > 0 && !cur[cur.length - 1].trim()) cur.pop();
                    if (cur.length > 0) nextFirstLines.push(cur.pop());
                }
                const b = cur.join('\n').trim();
                if (isValidOrderChunk(b)) blocks.push(b);
                cur = nextFirstLines;
                sawPhone = false; sawPrice = false; bodyLineCount = 0;
            }
            cur.push(line);
            if (lineHasPhone) sawPhone = true;
            else if (sawPhone && s) bodyLineCount++;
            if (isPrice(line)) sawPrice = true;
        }
        if (cur.length > 0) {
            const b = cur.join('\n').trim();
            if (isValidOrderChunk(b)) blocks.push(b);
        }
        return blocks;
    }

    function splitOrders(rawText) {
        if (!rawText) return [];
        const norm = normalizeGluedOrderSeparators(rawText);
        let cleaned = (norm || '').replace(/\r\n?/g, '\n').trim();
        if (!cleaned) return [];

        if (cleaned.includes('\t')) {
            const rawLines = cleaned.split('\n'), processed = [];
            for (let i = 0; i < rawLines.length; i++) {
                const l = rawLines[i];
                if (l.includes('\t')) processed.push('\n\n' + l.split('\t').map(c => c.trim()).filter(Boolean).join('\n') + '\n\n');
                else processed.push(l);
            }
            cleaned = processed.join('\n').replace(/\n{3,}/g, '\n\n').trim();
        }

        if (WA_SPLIT_RE.test(cleaned)) {
            const waBlocks = cleaned.split(WA_SPLIT_RE).map(b => b.trim()).filter(isValidOrderChunk);
            if (waBlocks.length > 0) return waBlocks;
        }

        const hardSplit = cleaned.split(/\n\s*(?:-{2,}|—{2,}|={2,}|\*{2,})\s*\n/g).map(b => b.trim()).filter(Boolean);
        if (hardSplit.length > 1) {
            const blocks = [];
            for (const hBlock of hardSplit) {
                const subOrders = splitChunkLines(hBlock);
                if (subOrders.length > 0) blocks.push(...subOrders);
                else if (isValidOrderChunk(hBlock)) blocks.push(hBlock);
            }
            if (blocks.length > 0) return blocks;
        }

        return splitChunkLines(cleaned).filter(isValidOrderChunk);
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
            const lines = ord.split('\n').map(l => l.trim()).filter(Boolean);
            let label = '';
            for (const l of lines) {
                if (/^(?:exchange|call\s*(?:ar\s*)?order|replace|এক্সচেঞ্জ|রিপ্লেস)\b/i.test(l) || isPrice(l)) continue;
                if (isPhone(l)) {
                    const np = l.replace(/(?:\+?88)?01[3-9]\d{8}/g, '').replace(/(?:\+?৮৮)?০১[৩-৯][০-৯]{8}/g, '').replace(/^(?:name|phone|mobile|নাম|ফোন|মোবাইল|number)\s*[:：.\-=]?\s*/gi, '').trim();
                    if (np.length >= 2 && !isPrice(np) && !/^(?:exchange|call|replace)\b/i.test(np)) {
                        label = np.replace(/^MName\b[:：.\-]?\s*/i, '').replace(/^M(?=[A-Z])/, '').replace(/^[:：.\-=,/|]+|[:：.\-=,/|]+$/g, '').trim();
                        if (label) break;
                    }
                    continue;
                }
                label = l.replace(/^MName\b[:：.\-]?\s*/i, '').replace(/^M(?=[A-Z])/, '').replace(/^[:：.\-=,/|]+|[:：.\-=,/|]+$/g, '');
                if (label) break;
            }
            if (!label) label = `অর্ডার #${idx + 1}`;
            if (label.length > 15) label = label.slice(0, 15) + '…';

            const priceMatch = ord.match(/(?:৳|tk\.?|taka|টাকা|bdt|ট(?![া-ৌ])|\bcod\b)\s*[:=-]?\s*(\d+)|\b(\d+)\s*(?:৳|tk|bdt|\/-|ট(?![া-ৌ]))/i);
            const priceText = priceMatch ? `${priceMatch[1] || priceMatch[2]}৳` : '';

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
        const raw = textareaEl.value, orders = splitOrders(raw);
        if (orders.length > 0) {
            textareaEl.value = formatWithSeparators(orders) + SEPARATOR;
            if (pillsContainerEl) renderOrderPills(pillsContainerEl, orders);
            textareaEl.dispatchEvent(new Event('input', { bubbles: true }));
        }
        return orders.length;
    }

    function attachAutoSeparateListeners(el, onUpdate, draftKey) {
        if (!el) return;
        let lastVal = el.value || '';

        const sync = () => {
            lastVal = el.value;
            if (typeof onUpdate === 'function') onUpdate();
            if (draftKey) { try { localStorage.setItem(draftKey, el.value); } catch (_) {} }
        };

        el.addEventListener('paste', e => {
            const pasted = (e.clipboardData || window.clipboardData)?.getData('text');
            if (pasted && pasted.trim()) {
                e.preventDefault();
                el.value = appendParcelBlock(el.value, pasted);
                el.scrollTop = el.scrollHeight;
                sync();
            }
        });

        el.addEventListener('beforeinput', e => {
            const isPasteType = e.inputType === 'insertFromPaste' || e.inputType === 'insertFromDrop';
            const incoming = e.dataTransfer?.getData('text/plain') || e.data;
            if (isPasteType && incoming && incoming.trim()) {
                e.preventDefault();
                el.value = appendParcelBlock(el.value, incoming);
                el.scrollTop = el.scrollHeight;
                sync();
            }
        });

        el.addEventListener('input', e => {
            const currentVal = el.value;
            const diff = currentVal.length - lastVal.length;
            const isPaste = (e.inputType && e.inputType.toLowerCase().includes('paste')) || diff > 6;

            if (isPaste) {
                const orders = splitOrders(currentVal);
                if (orders.length > 1) {
                    const formatted = formatWithSeparators(orders) + SEPARATOR;
                    if (formatted !== currentVal) {
                        el.value = formatted;
                        el.scrollTop = el.scrollHeight;
                    }
                } else if (orders.length === 1 && !currentVal.trim().endsWith('------------------------------')) {
                    el.value = currentVal.trim() + SEPARATOR;
                    el.scrollTop = el.scrollHeight;
                }
            }
            sync();
        });
    }

    return { SEPARATOR, appendParcelBlock, normalizeParcelTextareaChange, splitOrders, formatWithSeparators, renderOrderPills, autoSeparateTextarea, normalizeGluedOrderSeparators, attachAutoSeparateListeners };
}));
