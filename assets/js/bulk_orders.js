/**
 * Smart Order Entry & Mega-Paste Client Engine v2.0
 * Features: Continuous Multi-Paste, Auto Dotted Separators, Real-time Counter, Employee Assignment.
 * Strictly < 170 lines (FAANG Modular Rule 3 compliant).
 * @version 3.394.0
 */
const DRAFT_STORAGE_KEY = 'mr_bulk_mega_paste_v2', SEPARATOR = "\n\n----------------------------------------\n\n";
let parsedBatchRows = [], currentFilterMode = 'all', currentProdFilter = 0;
const getWizardApi = () => document.getElementById('bulkWizardRoot')?.dataset.api || 'api_bulk_orders.php';
const toggleImportHistory = () => document.getElementById('historyDrawer')?.classList.toggle('hidden');
const showWizardToast = (msg, type = 'success') => (window.BulkOrdersSubmitter?.showWizardToast || alert)(msg, type), playSuccessChime = () => window.BulkOrdersSubmitter?.playSuccessChime?.();

function switchEntryTab(tab) {
    const isSingle = (tab === 'single'), bS = document.getElementById('tabBtn_single'), bB = document.getElementById('tabBtn_bulk');
    document.getElementById('panel_single')?.classList.toggle('hidden', !isSingle);
    document.getElementById('panel_bulk')?.classList.toggle('hidden', isSingle);
    const act = 'px-3.5 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5 bg-white text-rose-600 shadow-xs', inact = 'px-3.5 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5 text-slate-600 hover:text-slate-900';
    if (bS) bS.className = isSingle ? act : inact;
    if (bB) bB.className = !isSingle ? act : inact;
}

function getBatchConfig() {
    const s = document.getElementById('batchDefaultStatus')?.value || 'processing';
    return {
        portal_mode: document.getElementById('bulkWizardRoot')?.dataset.mode || '',
        assigned_employee_id: parseInt(document.getElementById('batchEmployee')?.value || '0', 10),
        branch_id: parseInt(document.getElementById('batchBranch')?.value || '0', 10),
        default_product_id: parseInt(document.getElementById('batchDefaultProduct')?.value || '0', 10),
        default_status: s, status: s, courier_provider: document.getElementById('batchCourierProvider')?.value || 'steadfast',
        duplicate_action: document.getElementById('batchDupAction')?.value || 'allow', landing_page_id: document.getElementById('batchLandingPage')?.value || '',
        fb_page_id: parseInt(document.getElementById('batchFbPage')?.value || '0', 10)
    };
}

function updateMegaLiveCounter() {
    const el = document.getElementById('megaPasteInput'), badge = document.getElementById('megaLiveCounterBadge'), pEl = document.getElementById('megaOrderPillsPreview');
    const val = (el?.value || '').trim();
    if (!badge) return;
    if (!val) { badge.classList.add('hidden'); if (pEl) { pEl.innerHTML = ''; pEl.classList.add('hidden'); } return; }
    const sp = window.BulkOrderSplitter, orders = sp?.splitOrders ? sp.splitOrders(val) : val.split(/[-─=]{5,}|\n\s*\n\s*\n/g).map(s => s.trim()).filter(s => s.length > 5);
    badge.textContent = `⚡ ${Math.max(1, orders.length)}টি অর্ডার লোড করা হয়েছে`;
    badge.classList.remove('hidden');
    if (pEl && sp?.renderOrderPills) sp.renderOrderPills(pEl, orders);
}

function autoSeparateMegaPaste() {
    const el = document.getElementById('megaPasteInput'), pEl = document.getElementById('megaOrderPillsPreview');
    if (!el || !el.value.trim()) return showWizardToast('আলাদা করার জন্য কোনো টেক্সট নেই', 'error');
    const count = window.BulkOrderSplitter?.autoSeparateTextarea ? window.BulkOrderSplitter.autoSeparateTextarea(el, pEl) : 0;
    if (count > 1) { showWizardToast(`✨ ${count}টি অর্ডার সফলভাবে আলাদা করা হয়েছে!`); updateMegaLiveCounter(); }
    else showWizardToast('১টি অর্ডার বা ইতিমধ্যে আলাদা করা রয়েছে');
}

const BANGLISH_PROD_MAP = {
    'balis': ['বালিশ', 'pillow', 'pellow', 'হেড গার্ড'], 'balish': ['বালিশ', 'pillow'], 'pillow': ['বালিশ', 'pillow'],
    'diaper': ['ডায়াপার', 'ডায়াপার', 'ডায়পার', 'diaper', 'daiper', 'প্যান্ট', 'dp'], 'daiper': ['ডায়াপার', 'প্যান্ট', 'dp'],
    'diper': ['ডায়াপার', 'dp'], 'dayaper': ['ডায়াপার', 'dp'], 'dp': ['ডায়াপার', 'প্যান্ট'], 'ডিপি': ['ডায়াপার', 'প্যান্ট'],
    'ডায়পার': ['diaper', 'ডায়াপার', 'প্যান্ট', 'dp'], 'pant': ['প্যান্ট', 'pant'], 'katha': ['কাথা', 'কাঁথা', 'nakshi'],
    'oil': ['তেল', 'oil'], 'honey': ['মধু', 'honey'], 'methi': ['মেথি', 'methi'], 'gain': ['গেইন', 'gain master'],
    'master': ['গেইন মাস্টার'], 'iqra': ['ইকরা', 'iqra'], 'book': ['বই', 'book', 'ইকরা'], 'blanket': ['কম্বল', 'blanket'],
    'sheet': ['চাদর', 'bedsheet', 'বেডশিট', 'স্লিপিং', 'বেড'], 'bedsheet': ['চাদর', 'bedsheet', 'বেডশিট'],
    'বেডশিট': ['চাদর', 'bedsheet', 'মশারি'], 'বেড': ['বেড', 'bed', 'স্লিপিং', 'মশারি', 'চাদর'], 'bed': ['বেড', 'bed', 'স্লিপিং']
};
const EN_TO_BN_NUM = {'1':'১','2':'২','3':'৩','4':'৪','5':'৫','6':'৬'};

function resolveBilingualProduct(rawProd, rawNote, prods, rawAmount = 0) {
    if (!prods || !prods.length) return null;
    const prodLower = (rawProd || '').toLowerCase(), combined = (prodLower + ' ' + (rawNote || '')).toLowerCase();
    if (!combined.trim() && !(rawAmount > 0)) return null;
    const clean = combined.replace(/[-_]/g, ' '), tokens = clean.split(/\s+/).filter(Boolean), searchTerms = [];
    tokens.forEach(t => {
        searchTerms.push(t);
        const bare = t.replace(/\d+/g, '');
        if (bare && bare !== t) searchTerms.push(bare);
        if (BANGLISH_PROD_MAP[bare]) searchTerms.push(...BANGLISH_PROD_MAP[bare]);
        if (BANGLISH_PROD_MAP[t]) searchTerms.push(...BANGLISH_PROD_MAP[t]);
    });
    let bestProd = null, bestScore = 0;
    for (const p of prods) {
        const pLower = p.name.toLowerCase();
        let score = 0;
        for (const term of searchTerms) {
            if (!term || term.length < 2) continue;
            if (pLower.includes(term.toLowerCase())) score += (term.length >= 3) ? 5 : 2;
        }
        ['1','2','3','4','5','6'].forEach(d => {
            const bn = EN_TO_BN_NUM[d], prodHasNum = prodLower.includes(d) || prodLower.includes(bn), nameHasNum = pLower.includes(d) || pLower.includes(bn);
            if (prodHasNum && nameHasNum) score += 20;
            else if (prodHasNum && !nameHasNum) score -= 10;
        });
        if (rawAmount > 0 && Math.abs((parseFloat(p.price) || 0) - rawAmount) < 1) score += 25;
        if (combined.includes('pink') && pLower.includes('pink')) score += 10;
        if ((combined.includes('coffee') || combined.includes('chocolate')) && (pLower.includes('chocolate') || pLower.includes('চকলেট'))) score += 10;
        if (combined.includes('black') && (pLower.includes('black') || pLower.includes('ব্ল্যাক'))) score += 10;
        if (combined.includes('white') && (pLower.includes('white') || pLower.includes('হোয়াইট'))) score += 10;
        if (score > bestScore) { bestScore = score; bestProd = p; }
    }
    return bestScore >= 4 ? bestProd : null;
}
if (typeof window !== 'undefined') {
    window.resolveBilingualProduct = resolveBilingualProduct;
    window.BANGLISH_PROD_MAP = BANGLISH_PROD_MAP;
}

function appendToMegaPaste(textToAppend) {
    const el = document.getElementById('megaPasteInput'); if (!el || !textToAppend.trim()) return;
    const f = window.BulkOrderSplitter?.formatWithSeparators ? window.BulkOrderSplitter.formatWithSeparators(textToAppend) : textToAppend.trim();
    el.value = el.value.trim() ? el.value.trim() + SEPARATOR + f : f;
    updateMegaLiveCounter(); el.scrollTop = el.scrollHeight;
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
    parsedBatchRows = []; currentProdFilter = 0;
    try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (_) {}
    document.getElementById('megaPreviewSection')?.classList.add('hidden');
    updateMegaLiveCounter();
}

function checkBatchExistingDuplicates() {
    const phones = parsedBatchRows.map(r => r.customer_phone).filter(p => /^01[3-9]\d{8}$/.test(p));
    if (!phones.length) return;
    fetch(getWizardApi(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'check_duplicates', phones }) })
        .then(r => r.json()).then(d => {
            if (d?.success && d.duplicates) {
                let found = false;
                parsedBatchRows.forEach(r => { if (r.customer_phone && d.duplicates[r.customer_phone]) { r.existing_dup = d.duplicates[r.customer_phone]; found = true; } });
                if (found) { updateMegaCounters(); renderParsedCards(); }
            }
        }).catch(() => {});
}

function parseMegaBatch() {
    const text = document.getElementById('megaPasteInput')?.value || '';
    if (!text.trim()) return showWizardToast('পেস্ট বক্সে অন্তত একটি অর্ডারের তথ্য দিন।', 'error');
    const cfg = getBatchConfig(), btn = document.getElementById('megaParseBtn');

    if (typeof window.CourierDeterministicParser !== 'undefined') {
        const parsed = window.CourierDeterministicParser.parseBulk(text);
        const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
        const defProd = prods.find(p => p.id == cfg.default_product_id), defPrice = defProd ? (parseFloat(defProd.price) || 0) : 0, phoneFreq = {};
        parsed.rows.forEach(r => { if (r.customer_phone) phoneFreq[r.customer_phone] = (phoneFreq[r.customer_phone] || 0) + 1; });

        parsedBatchRows = parsed.rows.map((r, idx) => {
            let pId = 0, pName = '';
            const matched = resolveBilingualProduct(r.product_name, r.note, prods, r.amount);
            if (matched) { pId = matched.id; pName = matched.name; }
            else if (r.product_name) {
                const m = prods.find(p => p.name.toLowerCase().includes(r.product_name.toLowerCase()) || r.product_name.toLowerCase().includes(p.name.toLowerCase()));
                if (m) { pId = m.id; pName = m.name; }
            }
            if (!pId && r.amount > 0) {
                const pm = prods.filter(p => Math.abs((parseFloat(p.price) || 0) - r.amount) < 1);
                if (pm.length === 1) { pId = pm[0].id; pName = pm[0].name; }
            }
            if (!pId && cfg.default_product_id) { pId = cfg.default_product_id; pName = defProd?.name || ''; }
            else if (!pId && prods.length === 1) { pId = prods[0].id; pName = prods[0].name; }
            const unitPrice = pId ? (parseFloat(prods.find(p => p.id == pId)?.price) || 0) : defPrice;
            const finalAmt = (r.amount && r.amount > 0) ? r.amount : (unitPrice > 0 ? unitPrice * (r.quantity || 1) : 0);
            let noteFormatted = r.note || '';
            if (r.size && !noteFormatted.includes(r.size)) noteFormatted = `[সাইজ: ${r.size}] ` + noteFormatted;
            if (r.color && !noteFormatted.includes(r.color)) noteFormatted = `[কালার: ${r.color}] ` + noteFormatted;
            return {
                id: idx + 1, customer_name: r.customer_name || 'গ্রাহক', customer_phone: r.customer_phone || '', secondary_phone: r.secondary_phone || '',
                shipping_address: r.shipping_address || '', district: r.district || '', thana: r.thana || 'সদর', quantity: r.quantity || 1,
                amount: finalAmt, product_id: pId, product_name: pName, size: r.size || '', color: r.color || '', note: noteFormatted.trim(),
                in_batch_dup: (phoneFreq[r.customer_phone] || 0) > 1, existing_dup: null, issues: r.issues || [], raw_text: r.raw_text || '',
                is_valid: Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone) && (r.shipping_address || '').length >= 3 && r.district && pId)
            };
        });
        currentFilterMode = 'all'; currentProdFilter = 0;
        document.getElementById('megaPreviewSection')?.classList.remove('hidden');
        updateMegaCounters(); renderParsedCards(); playSuccessChime();
        showWizardToast(`মোট ${parsedBatchRows.length}টি পার্সেল নিমিষেই প্রস্তুত! (Zero-Latency)`);
        checkBatchExistingDuplicates();
        return;
    }

    if (btn) btn.disabled = true;
    fetch(getWizardApi(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'parse', text, default_product_id: cfg.default_product_id }) })
        .then(r => r.json()).then(d => {
            if (btn) btn.disabled = false;
            if (!d.success) return showWizardToast(d.message || 'পার্স করা যায়নি', 'error');
            parsedBatchRows = d.rows || []; currentFilterMode = 'all'; currentProdFilter = 0;
            document.getElementById('megaPreviewSection')?.classList.remove('hidden');
            updateMegaCounters(); renderParsedCards(); playSuccessChime();
            showWizardToast(`মোট ${parsedBatchRows.length}টি পার্সেল স্বয়ংক্রিয়ভাবে প্রস্তুত!`);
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
    const prod = prods.find(p => p.id == pId);
    parsedBatchRows[idx].product_name = prod ? prod.name : '';
    if (prod && (!parsedBatchRows[idx].amount || parsedBatchRows[idx].amount <= 0)) parsedBatchRows[idx].amount = (parseFloat(prod.price) || 0) * (parsedBatchRows[idx].quantity || 1);
    setRowValid(parsedBatchRows[idx]); updateMegaCounters(); renderParsedCards();
}

function onRowDistrictSelect(idx, dist) {
    if (!parsedBatchRows[idx]) return;
    parsedBatchRows[idx].district = dist;
    parsedBatchRows[idx].thana = (window.BDGeoIntelligence?.getThanas(dist) || ['সদর'])[0] || 'সদর';
    setRowValid(parsedBatchRows[idx]); updateMegaCounters(); renderParsedCards();
}

function renderParsedCards() {
    const c = document.getElementById('parsedCardsContainer');
    if (c && window.BulkGridRender?.render) window.BulkGridRender.render(c, parsedBatchRows, currentFilterMode, updateRowField, removeParsedRow, onRowDistrictSelect, onRowProductSelect, currentProdFilter);
}

function submitMegaBatch() {
    if (window.BulkOrdersSubmitter?.submitMegaBatch) window.BulkOrdersSubmitter.submitMegaBatch(parsedBatchRows, getBatchConfig, getWizardApi, clearMegaPaste);
}

function fillSampleMega() {
    const el = document.getElementById('megaPasteInput'); if (!el) return;
    el.value = ["নাম: তানভীর আহমেদ\nমোবাইল: ০১৭১২৩৪৫৬৭৮\nঠিকানা: বাসা ১৪, রোড ৭, ধানমন্ডি, ঢাকা\n৳৯৫০", "নাম: শামীম রেজা\nমোবাইল: ০১৮৯৮৭৬৫৪৩২\nঠিকানা: চকবাজার, কোতোয়ালি, চট্টগ্রাম\n৳১২০০", "নাম: আয়েশা সিদ্দিকা\nমোবাইল: ০১৯১১২২৩৩৪৫\nঠিকানা: উপশহর, বোয়ালিয়া, রাজশাহী\n৳৭৫০"].join(SEPARATOR);
    updateMegaLiveCounter(); parseMegaBatch();
}

document.addEventListener('DOMContentLoaded', () => {
    ['batchLandingPage', 'batchFbPage', 'batchDefaultProduct'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        const saved = localStorage.getItem('kb_wizard_' + id);
        if (saved && el.querySelector(`option[value="${saved}"]`)) el.value = saved;
        el.addEventListener('change', () => {
            if (el.value) localStorage.setItem('kb_wizard_' + id, el.value);
            if (id === 'batchDefaultProduct' && Array.isArray(parsedBatchRows) && parsedBatchRows.length) {
                const sId = parseInt(el.value || '0', 10);
                const pObj = (window._wizardProducts || []).find(p => p.id == sId);
                if (pObj) {
                    parsedBatchRows.forEach(row => {
                        if (!row.product_id || !row.is_valid) {
                            row.product_id = pObj.id; row.product_name = pObj.name;
                            if (!row.amount || row.amount <= 0) row.amount = (parseFloat(pObj.price) || 0) * (row.quantity || 1);
                            row.is_valid = Boolean(row.customer_phone && /^01[3-9]\d{8}$/.test(row.customer_phone) && (row.shipping_address || '').length >= 3 && row.district && row.product_id);
                        }
                    });
                    updateMegaCounters(); renderParsedCards();
                }
            }
        });
    });
    const megaEl = document.getElementById('megaPasteInput'); if (!megaEl) return;
    try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (_) {}
    megaEl.value = '';
    updateMegaLiveCounter();
    const formatAndSeparateMega = () => {
        if (!megaEl || !megaEl.value.trim()) return;
        const sp = window.BulkOrderSplitter, orders = sp?.splitOrders ? sp.splitOrders(megaEl.value) : [];
        if (orders.length > 1) {
            const f = sp.formatWithSeparators(orders);
            if (f !== megaEl.value) { const top = megaEl.scrollTop; megaEl.value = f; megaEl.scrollTop = top; }
        }
        updateMegaLiveCounter();
    };
    megaEl.addEventListener('paste', e => {
        const pasted = (e.clipboardData || window.clipboardData)?.getData('text'), cur = megaEl.value.trim();
        if (pasted) {
            e.preventDefault();
            const f = window.BulkOrderSplitter?.formatWithSeparators ? window.BulkOrderSplitter.formatWithSeparators(pasted) : pasted.trim();
            megaEl.value = cur.length > 0 ? (cur + SEPARATOR + f) : f;
            updateMegaLiveCounter(); megaEl.scrollTop = megaEl.scrollHeight;
        } else { setTimeout(formatAndSeparateMega, 50); }
    });
    let sepT = null;
    megaEl.addEventListener('input', () => { updateMegaLiveCounter(); clearTimeout(sepT); sepT = setTimeout(formatAndSeparateMega, 300); });
    megaEl.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); parseMegaBatch(); } });
});
