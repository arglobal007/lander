/**
 * BulkFileIngestion - Universal Multi-Format File Ingestion Engine
 * Supports Excel (.xlsx, .xls, .xlsm), PDF (.pdf), Word (.docx), CSV (.csv, .tsv), and all text files.
 * Features binary magic-byte detection and direct drag-and-drop onto the textarea.
 * Strictly Rule 3 Compliant (< 300 lines).
 */
(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.BulkFileIngestion = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    const CDN = {
        xlsx: 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.mini.min.js',
        pdf: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
        pdfWorker: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js',
        jszip: 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js'
    };

    const notify = (msg, type = 'success') => {
        if (typeof window !== 'undefined' && typeof window.showWizardToast === 'function') {
            window.showWizardToast(msg, type);
        } else {
            console.log(`[FileIngestion] ${type}: ${msg}`);
        }
    };

    function loadScript(url) {
        return new Promise((resolve, reject) => {
            if (document.querySelector(`script[src="${url}"]`)) return resolve();
            const s = document.createElement('script');
            s.src = url; s.async = true;
            s.onload = () => resolve();
            s.onerror = () => reject(new Error(`Failed to load script: ${url}`));
            document.head.appendChild(s);
        });
    }

    function parseCsvToParcels(csvText) {
        const lines = (csvText || '').trim().split(/\r?\n/).map(l => l.trim()).filter(Boolean);
        if (!lines.length) return '';

        const parseLine = line => {
            const row = []; let cur = '', inQuotes = false;
            for (let i = 0; i < line.length; i++) {
                const ch = line[i];
                if (ch === '"') inQuotes = !inQuotes;
                else if ((ch === ',' || ch === '\t') && !inQuotes) { row.push(cur.trim()); cur = ''; }
                else cur += ch;
            }
            row.push(cur.trim());
            return row;
        };

        const header = parseLine(lines[0]);
        const lowerHeader = header.map(h => h.toLowerCase());
        const findIdx = patterns => lowerHeader.findIndex(h => patterns.some(p => p.test(h)));

        const nameIdx = findIdx([/name|customer|নাম|গ্রাহক|recipient/i]);
        const phoneIdx = findIdx([/phone|mobile|ফোন|মোবাইল|contact|cell|number|নম্বর/i]);
        const addrIdx = findIdx([/address|ঠিকানা|addr|location|গ্রাম|মহল্লা/i]);
        const distIdx = findIdx([/district|জেলা|jela|zila/i]);
        const thanaIdx = findIdx([/thana|থানা|upazila|উপজেলা/i]);
        const prodIdx = findIdx([/product|item|পণ্য|আইটেম|goods|description/i]);
        const priceIdx = findIdx([/amount|\bcod\b|price|cash|দাম|মূল্য|টাকা|total|collect/i]);
        const sizeIdx = findIdx([/size|সাইজ|variant/i]);
        const noteIdx = findIdx([/note|নোট|মন্তব্য|instruction|remark/i]);

        const hasHeaders = (phoneIdx !== -1 || nameIdx !== -1 || addrIdx !== -1);
        const startRow = hasHeaders ? 1 : 0;
        const blocks = [];

        for (let r = startRow; r < lines.length; r++) {
            const row = parseLine(lines[r]);
            if (!row.some(cell => cell.length > 0)) continue;

            if (hasHeaders) {
                const parts = [];
                if (nameIdx !== -1 && row[nameIdx]) parts.push(row[nameIdx]);
                if (phoneIdx !== -1 && row[phoneIdx]) parts.push(row[phoneIdx]);

                let addr = (addrIdx !== -1 && row[addrIdx]) ? row[addrIdx] : '';
                if (thanaIdx !== -1 && row[thanaIdx] && !addr.includes(row[thanaIdx])) addr += (addr ? ', ' : '') + row[thanaIdx];
                if (distIdx !== -1 && row[distIdx] && !addr.includes(row[distIdx])) addr += (addr ? ', ' : '') + row[distIdx];
                if (addr) parts.push(addr);

                if (prodIdx !== -1 && row[prodIdx]) parts.push(row[prodIdx]);
                if (priceIdx !== -1 && row[priceIdx]) parts.push(row[priceIdx]);
                if (sizeIdx !== -1 && row[sizeIdx]) parts.push('Size: ' + row[sizeIdx]);
                if (noteIdx !== -1 && row[noteIdx]) parts.push('Note: ' + row[noteIdx]);

                if (parts.length >= 2) blocks.push(parts.join('\n'));
            } else {
                blocks.push(row.filter(Boolean).join('\n'));
            }
        }

        return blocks.join('\n\n------------------------------\n\n');
    }

    async function extractFromExcel(file) {
        if (!window.XLSX) await loadScript(CDN.xlsx);
        const data = await file.arrayBuffer();
        const workbook = window.XLSX.read(data, { type: 'array' });
        const sheetName = workbook.SheetNames[0];
        const sheet = workbook.Sheets[sheetName];
        const csv = window.XLSX.utils.sheet_to_csv(sheet);
        return parseCsvToParcels(csv);
    }

    async function extractFromPdf(file) {
        if (!window.pdfjsLib) await loadScript(CDN.pdf);
        if (window.pdfjsLib && !window.pdfjsLib.GlobalWorkerOptions.workerSrc) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = CDN.pdfWorker;
        }
        const data = await file.arrayBuffer();
        const pdf = await window.pdfjsLib.getDocument({ data }).promise;
        const pageTexts = [];

        for (let i = 1; i <= pdf.numPages; i++) {
            if (i === 1 || i % 10 === 0 || i === pdf.numPages) {
                notify(`📄 পিডিএফ বিশ্লেষণ চলছে: পৃষ্ঠা ${i}/${pdf.numPages}...`, 'info');
            }
            const page = await pdf.getPage(i);
            const content = await page.getTextContent();
            let lastY = null, pageStr = '';
            for (const item of content.items) {
                if (lastY !== null && Math.abs(item.transform[5] - lastY) > 5) pageStr += '\n';
                else if (lastY !== null) pageStr += ' ';
                pageStr += item.str;
                lastY = item.transform[5];
            }
            if (pageStr.trim()) pageTexts.push(pageStr.trim());
        }

        return pageTexts.join('\n\n------------------------------\n\n');
    }

    async function extractFromDocx(file) {
        if (!window.JSZip) await loadScript(CDN.jszip);
        const data = await file.arrayBuffer();
        const zip = await window.JSZip.loadAsync(data);
        const docXml = zip.file('word/document.xml');
        if (!docXml) throw new Error('Invalid Word document: word/document.xml not found.');
        const xml = await docXml.async('text');
        return xml.replace(/<\/w:p>/g, '\n').replace(/<[^>]+>/g, '').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&').replace(/&quot;/g, '"').trim();
    }

    async function extractFromFile(file) {
        const name = (file?.name || '').toLowerCase();
        if (/\.(xlsx|xls|xlsm|xlsb|xltx)$/i.test(name)) return await extractFromExcel(file);
        if (/\.pdf$/i.test(name)) return await extractFromPdf(file);
        if (/\.(docx|doc)$/i.test(name)) return await extractFromDocx(file);
        if (/\.(csv|tsv)$/i.test(name)) {
            const text = await file.text();
            return parseCsvToParcels(text);
        }

        // Magic byte sniff for header detection
        const buf = await file.slice(0, 16).arrayBuffer();
        const bytes = new Uint8Array(buf);
        const headerStr = String.fromCharCode.apply(null, Array.from(bytes.slice(0, 5)));

        if (headerStr.startsWith('%PDF-')) return await extractFromPdf(file);
        if (bytes[0] === 0x50 && bytes[1] === 0x4B) { // ZIP header (XLSX or DOCX)
            try { return await extractFromExcel(file); } catch (_) { return await extractFromDocx(file); }
        }

        return await file.text();
    }

    async function handleFileUpload(input) {
        const file = input?.files?.[0];
        if (!file) return;

        notify(`⏳ "${file.name}" ফাইল প্রসেস করা হচ্ছে...`, 'info');

        try {
            const extractedText = await extractFromFile(file);
            if (!extractedText || !extractedText.trim()) {
                notify('ফাইল থেকে কোনো পড়ার মতো টেক্সট পাওয়া যায়নি!', 'error');
                if (input.value) input.value = '';
                return;
            }

            const ta = document.getElementById('megaPasteInput') || document.querySelector('textarea');
            if (!ta) {
                notify('ইনপুট বক্স পাওয়া যায়নি!', 'error');
                return;
            }

            const splitter = window.BulkOrderSplitter;
            if (splitter && typeof splitter.appendParcelBlock === 'function') {
                ta.value = splitter.appendParcelBlock(ta.value, extractedText);
            } else {
                ta.value = (ta.value ? ta.value + '\n\n------------------------------\n\n' : '') + extractedText;
            }

            if (typeof window.autoSeparateMegaPaste === 'function') window.autoSeparateMegaPaste();
            if (typeof window.updateMegaLiveCounter === 'function') window.updateMegaLiveCounter();
            if (typeof window.playSuccessChime === 'function') window.playSuccessChime();

            const orderCount = splitter && typeof splitter.splitOrders === 'function' ? splitter.splitOrders(extractedText).length : 1;
            notify(`📁 "${file.name}" থেকে ${orderCount}টি পার্সেল সফলভাবে লোড হয়েছে!`);
        } catch (err) {
            console.error('[BulkFileIngestion] Error:', err);
            notify(`ফাইলটি লোড করতে সমস্যা হয়েছে: ${err.message || 'অজানা ত্রুটি'}`, 'error');
        } finally {
            if (input.value) input.value = '';
        }
    }

    function initDragAndDrop(ta) {
        if (!ta) return;
        ['dragenter', 'dragover'].forEach(evt => {
            ta.addEventListener(evt, e => {
                if (e.dataTransfer && e.dataTransfer.types && Array.from(e.dataTransfer.types).includes('Files')) {
                    e.preventDefault();
                    ta.classList.add('ring-2', 'ring-orange-500', 'bg-orange-50/20');
                }
            });
        });
        ['dragleave', 'dragend'].forEach(evt => {
            ta.addEventListener(evt, () => {
                ta.classList.remove('ring-2', 'ring-orange-500', 'bg-orange-50/20');
            });
        });
        ta.addEventListener('drop', e => {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                e.preventDefault();
                ta.classList.remove('ring-2', 'ring-orange-500', 'bg-orange-50/20');
                handleFileUpload({ files: e.dataTransfer.files });
            }
        });
    }

    if (typeof document !== 'undefined') {
        document.addEventListener('DOMContentLoaded', () => {
            const ta = document.getElementById('megaPasteInput') || document.querySelector('textarea');
            if (ta) initDragAndDrop(ta);
        });
    }

    return {
        CDN,
        loadScript,
        parseCsvToParcels,
        extractFromFile,
        extractFromExcel,
        extractFromPdf,
        extractFromDocx,
        handleFileUpload,
        initDragAndDrop
    };
}));
