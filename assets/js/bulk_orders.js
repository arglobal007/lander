/**
 * Smart Order Entry & Mega-Paste Client Engine v2.0
 * Strictly 200-300 lines (FAANG Modular Rule 3 compliant).
 * @version 3.837.0
 */
const DRAFT_STORAGE_KEY = 'mr_bulk_mega_paste_v2', SEPARATOR = "\n\n------------------------------\n\n";
let parsedBatchRows = [], currentFilterMode = 'all', currentProdFilter = 0, currentMegaSearch = '';
const getWizardApi = () => document.getElementById('bulkWizardRoot')?.dataset.api || 'api_bulk_orders.php', toggleImportHistory = () => document.getElementById('historyDrawer')?.classList.toggle('hidden');
const showWizardToast = (msg, type = 'success') => (window.BulkOrdersSubmitter?.showWizardToast || alert)(msg, type), playSuccessChime = () => window.BulkOrdersSubmitter?.playSuccessChime?.();

function switchEntryTab(tab) {
    const isSingle = (tab === 'single'), bS = document.getElementById('tabBtn_single'), bB = document.getElementById('tabBtn_bulk');
    document.getElementById('panel_single')?.classList.toggle('hidden', !isSingle); document.getElementById('panel_bulk')?.classList.toggle('hidden', isSingle);
    const act = 'px-3.5 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5 bg-white text-rose-600 shadow-xs', inact = 'px-3.5 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5 text-slate-600 hover:text-slate-900';
    if (bS) bS.className = isSingle ? act : inact; if (bB) bB.className = !isSingle ? act : inact;
}
function getBatchConfig() {
    const s = document.getElementById('batchDefaultStatus')?.value || 'processing';
    return {
        portal_mode: document.getElementById('bulkWizardRoot')?.dataset.mode || '',
        assigned_employee_id: parseInt(document.getElementById('batchEmployee')?.value || '0', 10), branch_id: parseInt(document.getElementById('batchBranch')?.value || '0', 10),
        default_product_id: parseInt(document.getElementById('batchDefaultProduct')?.value || '0', 10), default_status: s, status: s,
        courier_provider: document.getElementById('batchCourierProvider')?.value || 'steadfast', duplicate_action: document.getElementById('batchDupAction')?.value || 'allow',
        landing_page_id: document.getElementById('batchLandingPage')?.value || '', fb_page_id: parseInt(document.getElementById('batchFbPage')?.value || '0', 10)
    };
}

function updateMegaLiveCounter() {
    const el = document.getElementById('megaPasteInput'), badge = document.getElementById('megaLiveCounterBadge'), pEl = document.getElementById('megaOrderPillsPreview'), val = (el?.value || '').trim();
    if (!badge) return;
    if (!val) { badge.classList.add('hidden'); if (pEl) { pEl.innerHTML = ''; pEl.classList.add('hidden'); } return; }
    const sp = window.BulkOrderSplitter, orders = sp?.splitOrders ? sp.splitOrders(val) : val.split(/[-─=]{5,}|\n\s*\n\s*\n/g).map(s => s.trim()).filter(s => s.length > 5);
    badge.textContent = `⚡ ${Math.max(1, orders.length)}টি অর্ডার লোড করা হয়েছে`; badge.classList.remove('hidden');
    if (pEl && sp?.renderOrderPills) sp.renderOrderPills(pEl, orders);
}

function autoSeparateMegaPaste() {
    const el = document.getElementById('megaPasteInput'), pEl = document.getElementById('megaOrderPillsPreview');
    if (!el || !el.value.trim()) return showWizardToast('আলাদা করার জন্য কোনো টেক্সট নেই', 'error');
    const count = window.BulkOrderSplitter?.autoSeparateTextarea ? window.BulkOrderSplitter.autoSeparateTextarea(el, pEl) : 0;
    if (count > 0) {
        showWizardToast(`✨ ${count}টি অর্ডার সফলভাবে আলাদা করা হয়েছে!`); updateMegaLiveCounter(); el.scrollTop = el.scrollHeight; el.selectionStart = el.selectionEnd = el.value.length;
    } else showWizardToast('১টি অর্ডার বা ইতিমধ্যে আলাদা করা রয়েছে');
}

const BANGLISH_PROD_MAP = {
    'balis': ['বালিশ', 'pillow', 'pellow', 'হেড গার্ড'], 'balish': ['বালিশ', 'pillow'], 'pillow': ['বালিশ', 'pillow'],
    'diaper': ['ডায়াপার', 'ডায়াপার', 'ডায়পার', 'diaper', 'daiper', 'প্যান্ট', 'dp'], 'daiper': ['ডায়াপার', 'প্যান্ট', 'dp'], 'dp': ['ডায়াপার', 'প্যান্ট'],
    'katha': ['কাথা', 'কাঁথা', 'nakshi'], 'oil': ['তেল', 'oil'], 'honey': ['মধু', 'honey'], 'methi': ['মেথি', 'methi'], 'gain': ['গেইন', 'gain master'],
    'master': ['গেইন মাস্টার'], 'iqra': ['ইকরা', 'iqra'], 'book': ['বই', 'book', 'ইকরা'], 'blanket': ['কম্বল', 'blanket'],
    'sheet': ['চাদর', 'bedsheet', 'বেডশিট', 'স্লিপিং', 'বেড'], 'bedsheet': ['চাদর', 'bedsheet', 'বেডশিট'], 'bed': ['বেড', 'bed', 'স্লিপিং']
};
const EN_TO_BN_NUM = {'1':'১','2':'২','3':'৩','4':'৪','5':'৫','6':'৬'};

function resolveBilingualProduct(rawProd, rawNote, prods, rawAmount = 0) {
    if (!prods || !prods.length) return null;
    const prodLower = (rawProd || '').toLowerCase(), combined = (prodLower + ' ' + (rawNote || '')).toLowerCase();
    if (!combined.trim() && !(rawAmount > 0)) return null;
    const clean = combined.replace(/[-_]/g, ' '), tokens = clean.split(/\s+/).filter(Boolean), searchTerms = [];
    tokens.forEach(t => {
        searchTerms.push(t); const bare = t.replace(/\d+/g, '');
        if (bare && bare !== t) searchTerms.push(bare);
        if (BANGLISH_PROD_MAP[bare]) searchTerms.push(...BANGLISH_PROD_MAP[bare]);
        if (BANGLISH_PROD_MAP[t]) searchTerms.push(...BANGLISH_PROD_MAP[t]);
    });
    let bestProd = null, bestScore = 0;
    for (const p of prods) {
        const pLower = p.name.toLowerCase(); let score = 0;
        for (const term of searchTerms) { if (term && term.length >= 2 && pLower.includes(term.toLowerCase())) score += (term.length >= 3) ? 5 : 2; }
        ['1','2','3','4','5','6'].forEach(d => {
            const bn = EN_TO_BN_NUM[d], prodHasNum = prodLower.includes(d) || prodLower.includes(bn), nameHasNum = pLower.includes(d) || pLower.includes(bn);
            if (prodHasNum && nameHasNum) score += 20; else if (prodHasNum && !nameHasNum) score -= 10;
        });
        if (rawAmount > 0 && Math.abs((parseFloat(p.price) || 0) - rawAmount) < 1) score += 25;
        [['pink','pink'],['coffee','chocolate'],['chocolate','চকলেট'],['black','ব্ল্যাক'],['white','হোয়াইট']].forEach(([k,m]) => { if (combined.includes(k) && pLower.includes(m)) score += 10; });
        if (score > bestScore) { bestScore = score; bestProd = p; }
    }
    return bestScore >= 4 ? bestProd : null;
}
if (typeof window !== 'undefined') { window.resolveBilingualProduct = resolveBilingualProduct; window.BANGLISH_PROD_MAP = BANGLISH_PROD_MAP; }

function appendToMegaPaste(textToAppend) {
    const el = document.getElementById('megaPasteInput'); if (!el || !textToAppend.trim()) return;
    const sp = window.BulkOrderSplitter, orders = sp?.splitOrders ? sp.splitOrders(textToAppend) : [textToAppend.trim()];
    const f = (sp?.formatWithSeparators ? sp.formatWithSeparators(orders) : textToAppend.trim()).trim();
    const cur = el.value.replace(/[-─=]{5,}\s*$/g, '').trim();
    el.value = (cur.length > 0 ? (cur + SEPARATOR + f) : f).trim() + SEPARATOR;
    el.selectionStart = el.selectionEnd = el.value.length;
    updateMegaLiveCounter(); el.scrollTop = el.scrollHeight;
}

function handleMegaFileUpload(input) {
    const file = input?.files?.[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        const text = e.target?.result || '';
        if (!text.trim()) return showWizardToast('ফাইলটি সম্পূর্ণ খালি!', 'error');
        const el = document.getElementById('megaPasteInput');
        if (el) { el.value = text; autoSeparateMegaPaste(); playSuccessChime(); }
        showWizardToast(`📁 "${file.name}" থেকে সফলভাবে লোড হয়েছে!`); input.value = '';
    };
    reader.onerror = () => showWizardToast('ফাইল পড়তে ত্রুটি হয়েছে!', 'error');
    reader.readAsText(file, 'UTF-8');
}
async function pasteFromClipboardAuto() {
    try {
        const text = await navigator.clipboard.readText();
        if (!text?.trim()) return showWizardToast('ক্লিপবোর্ডে কোনো লেখা নেই!', 'error');
        appendToMegaPaste(text); playSuccessChime(); showWizardToast('ক্লিপবোর্ড থেকে নতুন অর্ডার সফলভাবে যুক্ত হয়েছে!');
    } catch (_) { showWizardToast('ক্লিপবোর্ড পারমিশন পাওয়া যায়নি। ম্যানুয়ালি পেস্ট করুন।', 'error'); }
}
function clearMegaPaste() {
    const el = document.getElementById('megaPasteInput'); if (el) el.value = '';
    parsedBatchRows = []; currentProdFilter = 0; try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (_) {}
    document.getElementById('megaPreviewSection')?.classList.add('hidden'); updateMegaLiveCounter();
}
function checkBatchExistingDuplicates() {
    const phones = parsedBatchRows.map(r => r.customer_phone).filter(p => /^01[3-9]\d{8}$/.test(p));
    if (!phones.length) return;
    fetch(getWizardApi(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'check_duplicates', phones }) })
        .then(r => r.json()).then(d => {
            if (d?.success && d.duplicates) {
                let f = false; parsedBatchRows.forEach(r => { if (r.customer_phone && d.duplicates[r.customer_phone]) { r.existing_dup = d.duplicates[r.customer_phone]; f = true; } });
                if (f) { updateMegaCounters(); renderParsedCards(); }
            }
        }).catch(() => {});
}

function parseMegaBatch() {
    const text = (document.getElementById('megaPasteInput')?.value || '').replace(/[-─=]{5,}\s*$/g, '').trim();
    if (!text) return showWizardToast('পেস্ট বক্সে অন্তত একটি অর্ডারের তথ্য দিন।', 'error');
    const cfg = getBatchConfig(), btn = document.getElementById('megaParseBtn');

    if (typeof window.CourierDeterministicParser !== 'undefined') {
        const parsed = window.CourierDeterministicParser.parseBulk(text);
        const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
        const defProd = prods.find(p => p.id == cfg.default_product_id), defPrice = defProd ? (parseFloat(defProd.price) || 0) : 0, phoneFreq = {};
        parsed.rows.forEach(r => { if (r.customer_phone) phoneFreq[r.customer_phone] = (phoneFreq[r.customer_phone] || 0) + 1; });

        parsedBatchRows = parsed.rows.map((r, idx) => {
            let pId = 0, pName = '', m = resolveBilingualProduct(r.product_name, r.note, prods, r.amount);
            if (m) { pId = m.id; pName = m.name; }
            else if (r.product_name && (m = prods.find(p => p.name.toLowerCase().includes(r.product_name.toLowerCase()) || r.product_name.toLowerCase().includes(p.name.toLowerCase())))) { pId = m.id; pName = m.name; }
            else if (!pId && r.amount > 0 && (m = prods.filter(p => Math.abs((parseFloat(p.price) || 0) - r.amount) < 1)).length === 1) { pId = m[0].id; pName = m[0].name; }
            else if (cfg.default_product_id) { pId = cfg.default_product_id; pName = defProd?.name || ''; }
            else if (prods.length === 1) { pId = prods[0].id; pName = prods[0].name; }
            const unitPrice = pId ? (parseFloat(prods.find(p => p.id == pId)?.price) || 0) : defPrice;
            const finalAmt = (r.amount && r.amount > 0) ? r.amount : (unitPrice > 0 ? unitPrice * (r.quantity || 1) : 0);
            const vParts = [r.color?.replace(/^(?:কালার|color|রং|রঙ)\s*[:：\-]?\s*/i, '').trim(), r.size?.replace(/^(?:সাইজ|size)\s*[:：\-]?\s*/i, '').trim()].filter(Boolean);
            const vInitial = r.variant || vParts.join(', ') || '';
            const cleanNote = (r.note || '').replace(/\[(?:সাইজ|কালার|variant)[^\]]*\]/gi, '').trim();
            return {
                id: idx + 1, customer_name: r.customer_name || 'গ্রাহক', customer_phone: r.customer_phone || '', secondary_phone: r.secondary_phone || '',
                shipping_address: r.shipping_address || '', district: r.district || '', thana: r.thana || 'সদর', quantity: r.quantity || 1,
                amount: finalAmt, product_id: pId, product_name: pName, variant: vInitial, size: r.size || '', color: r.color || '', note: cleanNote,
                in_batch_dup: (phoneFreq[r.customer_phone] || 0) > 1, existing_dup: null, issues: r.issues || [], raw_text: r.raw_text || '',
                is_valid: Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone) && (r.shipping_address || '').length >= 3 && r.district && pId)
            };
        });
        currentFilterMode = 'all'; currentProdFilter = 0;
        document.getElementById('megaPreviewSection')?.classList.remove('hidden');
        updateMegaCounters(); renderParsedCards(); playSuccessChime();
        showWizardToast(`মোট ${parsedBatchRows.length}টি পার্সেল নিমিষেই প্রস্তুত! (Zero-Latency)`);
        checkBatchExistingDuplicates(); return;
    }
    if (btn) btn.disabled = true;
    fetch(getWizardApi(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'parse', text, default_product_id: cfg.default_product_id }) })
        .then(r => r.json()).then(d => {
            if (btn) btn.disabled = false; if (!d.success) return showWizardToast(d.message || 'পার্স করা যায়নি', 'error');
            parsedBatchRows = d.rows || []; currentFilterMode = 'all'; currentProdFilter = 0;
            document.getElementById('megaPreviewSection')?.classList.remove('hidden');
            updateMegaCounters(); renderParsedCards(); playSuccessChime(); showWizardToast(`মোট ${parsedBatchRows.length}টি পার্সেল স্বয়ংক্রিয়ভাবে প্রস্তুত!`);
        }).catch(() => { if (btn) btn.disabled = false; });
}

function updateMegaCounters() {
    const total = parsedBatchRows.length, ready = parsedBatchRows.filter(r => r.is_valid && !r.in_batch_dup && !r.existing_dup && r.product_id).length, dup = parsedBatchRows.filter(r => r.in_batch_dup || r.existing_dup).length;
    ['cnt_total', 'cnt_ready', 'cnt_issues', 'cnt_dup'].forEach((id, idx) => {
        const el = document.getElementById(id); if (el) el.textContent = [total, ready, total - ready, dup][idx];
    });
}

const setRowValid = r => { r.is_valid = Boolean(/^01[3-9]\d{8}$/.test(r.customer_phone || '') && (r.shipping_address || '').length >= 3 && r.district && r.product_id); };
const filterParsedRows = m => { currentFilterMode = m; renderParsedCards(); };
const filterByProduct = p => { currentProdFilter = p; renderParsedCards(); };
const removeParsedRow = idx => { parsedBatchRows.splice(idx, 1); updateMegaCounters(); renderParsedCards(); };

function updateRowField(idx, field, val) {
    if (!parsedBatchRows[idx]) return;
    parsedBatchRows[idx][field] = val; setRowValid(parsedBatchRows[idx]); updateMegaCounters();
    window.BulkGridRender?.updateRowStatus?.(idx, parsedBatchRows[idx]);
}
function onRowProductSelect(idx, prodId) {
    if (!parsedBatchRows[idx]) return;
    const pId = parseInt(prodId, 10) || 0; parsedBatchRows[idx].product_id = pId;
    const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
    const prod = prods.find(p => p.id == pId); parsedBatchRows[idx].product_name = prod ? prod.name : '';
    if (prod && (!parsedBatchRows[idx].amount || parsedBatchRows[idx].amount <= 0)) parsedBatchRows[idx].amount = (parseFloat(prod.price) || 0) * (parsedBatchRows[idx].quantity || 1);
    setRowValid(parsedBatchRows[idx]); updateMegaCounters(); renderParsedCards();
}
function onRowDistrictSelect(idx, dist) {
    if (!parsedBatchRows[idx]) return;
    parsedBatchRows[idx].district = dist; parsedBatchRows[idx].thana = (window.BDGeoIntelligence?.getThanas(dist) || ['সদর'])[0] || 'সদর';
    setRowValid(parsedBatchRows[idx]); updateMegaCounters(); renderParsedCards();
}

const onMegaLiveSearch = q => { currentMegaSearch = q || ''; renderParsedCards(); };
function bulkAssignDefaultProduct() {
    const cfg = getBatchConfig(), prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
    const n = window.BulkBatchActions?.applyDefaultProductToUnassigned?.(parsedBatchRows, cfg.default_product_id, prods, (_, r) => setRowValid(r)) || 0;
    if (n > 0) { updateMegaCounters(); renderParsedCards(); playSuccessChime(); showWizardToast(`✨ ${n}টি অর্ডারে ডিফল্ট পণ্য সেট হয়েছে!`); }
    else showWizardToast('কোনো বাকি পণ্য নেই বা ডিফল্ট পণ্য সিলেক্ট করা নেই', 'error');
}
function bulkRemoveBatchDuplicates() {
    const n = window.BulkBatchActions?.purgeBatchDuplicates?.(parsedBatchRows) || 0;
    if (n > 0) { updateMegaCounters(); renderParsedCards(); playSuccessChime(); showWizardToast(`🗑️ ${n}টি ডুপ্লিকেট বাদ দেওয়া হয়েছে!`); }
    else showWizardToast('কোনো ডুপ্লিকেট অর্ডার নেই');
}
function exportBatchToCSV() {
    const ok = window.BulkBatchActions?.exportToCSV?.(parsedBatchRows, 'bulk_batch_' + Date.now());
    if (ok) showWizardToast('📊 এক্সেল CSV ডাউনলোড হয়েছে!'); else showWizardToast('ডাউনলোড করার কোনো অর্ডার নেই', 'error');
}
function renderParsedCards() {
    const c = document.getElementById('parsedCardsContainer');
    if (c && window.BulkGridRender?.render) window.BulkGridRender.render(c, parsedBatchRows, currentFilterMode, updateRowField, removeParsedRow, onRowDistrictSelect, onRowProductSelect, currentProdFilter, currentMegaSearch);
}
if (typeof window !== 'undefined') {
    window.onMegaLiveSearch = onMegaLiveSearch; window.bulkAssignDefaultProduct = bulkAssignDefaultProduct;
    window.bulkRemoveBatchDuplicates = bulkRemoveBatchDuplicates; window.exportBatchToCSV = exportBatchToCSV;
}
function submitMegaBatch() {
    if (window.BulkOrdersSubmitter?.submitMegaBatch) window.BulkOrdersSubmitter.submitMegaBatch(parsedBatchRows, getBatchConfig, getWizardApi, clearMegaPaste);
}

function fillSampleMega() {
    const el = document.getElementById('megaPasteInput'); if (!el) return;
    el.value = ["নাম: তানভীর আহমেদ\nমোবাইল: ০১৭১২৩৪৫৬৭৮\nঠিকানা: বাসা ১৪, রোড ৭, ধানমন্ডি, ঢাকা\n৳৯৫০", "নাম: শামীম রেজা\nমোবাইল: ০১৮৯৮৭৬৫৪৩২\nঠিকানা: চকবাজার, কোতোয়ালি, চট্টগ্রাম\n৳১২০০", "নাম: আয়েশা সিদ্দিকা\nমোবাইল: ০১৯১১২২৩৩৪৫\nঠিকানা: উপশহর, বোয়ালিয়া, রাজশাহী\n৳৭৫০"].join(SEPARATOR) + SEPARATOR;
    el.selectionStart = el.selectionEnd = el.value.length; updateMegaLiveCounter(); parseMegaBatch();
}

function initBulkWizard() {
    ['batchLandingPage', 'batchFbPage', 'batchDefaultProduct'].forEach(id => {
        const el = document.getElementById(id); if (!el || el.dataset.wizardBound) return;
        el.dataset.wizardBound = '1';
        const saved = localStorage.getItem('kb_wizard_' + id);
        if (saved && el.querySelector(`option[value="${saved}"]`)) el.value = saved;
        el.addEventListener('change', () => {
            if (el.value) localStorage.setItem('kb_wizard_' + id, el.value);
            if (id === 'batchDefaultProduct' && Array.isArray(parsedBatchRows) && parsedBatchRows.length) {
                const sId = parseInt(el.value || '0', 10), pObj = (window._wizardProducts || []).find(p => p.id == sId);
                if (pObj) {
                    parsedBatchRows.forEach(row => { if (!row.product_id || !row.is_valid) { row.product_id = pObj.id; row.product_name = pObj.name; if (!row.amount || row.amount <= 0) row.amount = (parseFloat(pObj.price) || 0) * (row.quantity || 1); setRowValid(row); } });
                    updateMegaCounters(); renderParsedCards();
                }
            }
        });
    });

    const megaEl = document.getElementById('megaPasteInput');
    if (!megaEl || megaEl.dataset.wizardBound) return;
    megaEl.dataset.wizardBound = '1';
    try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (_) {}
    updateMegaLiveCounter();

    const formatAndSeparateMega = (forceTrailing = false) => {
        if (!megaEl || !megaEl.value.trim()) return;
        const sp = window.BulkOrderSplitter, orders = sp?.splitOrders ? sp.splitOrders(megaEl.value) : [];
        if (!orders.length) return;
        let f = (sp?.formatWithSeparators ? sp.formatWithSeparators(orders) : orders.join(SEPARATOR)).trim();
        if (forceTrailing || orders.length > 0) f += SEPARATOR;
        if (f !== megaEl.value) { megaEl.value = f; megaEl.selectionStart = megaEl.selectionEnd = f.length; megaEl.scrollTop = megaEl.scrollHeight; }
        updateMegaLiveCounter();
    };

    megaEl.addEventListener('paste', e => {
        const pasted = (e.clipboardData || window.clipboardData)?.getData('text');
        if (pasted) {
            e.preventDefault();
            const cur = megaEl.value.replace(/[-─=]{5,}\s*$/g, '').trim(), sp = window.BulkOrderSplitter;
            const orders = sp?.splitOrders ? sp.splitOrders(pasted) : [pasted.trim()];
            const f = (sp?.formatWithSeparators ? sp.formatWithSeparators(orders) : pasted.trim()).trim();
            megaEl.value = (cur.length > 0 ? (cur + SEPARATOR + f) : f).trim() + SEPARATOR;
            megaEl.selectionStart = megaEl.selectionEnd = megaEl.value.length; updateMegaLiveCounter(); megaEl.scrollTop = megaEl.scrollHeight;
        } else setTimeout(() => formatAndSeparateMega(true), 40);
    });

    let sepT = null;
    megaEl.addEventListener('input', e => {
        updateMegaLiveCounter(); clearTimeout(sepT);
        const val = megaEl.value, isPaste = e?.inputType?.includes('Paste') || e?.inputType === 'insertFromDrop';
        const glued = /(?:৳|tk|\bcod\b|\d{3,4})\s*[A-Za-z\u0980-\u09FF]/i.test(val) || /(?:\+?88)?01[3-9]\d{8}[A-Za-z\u0980-\u09FF]/i.test(val);
        if (isPaste || glued) formatAndSeparateMega(true); else sepT = setTimeout(() => formatAndSeparateMega(false), 350);
    });
    megaEl.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); parseMegaBatch(); } });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initBulkWizard);
else initBulkWizard();
document.addEventListener('turbo:load', initBulkWizard);
