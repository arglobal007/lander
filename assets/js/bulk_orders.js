/**
 * Smart Order Entry & Mega-Paste Client Engine v2.0
 * 1:1 Port of Air Global BD Mini SmartPastePage Architecture.
 * Strictly 200-300 lines (FAANG Modular Rule 3 compliant).
 * @version 3.840.0
 */
const DRAFT_STORAGE_KEY = 'mr_bulk_mega_paste_v2', SEPARATOR = "\n\n------------------------------\n\n";
let parsedBatchRows = [], currentFilterMode = 'all', currentProdFilter = 0, currentMegaSearch = '';
const getWizardApi = () => document.getElementById('bulkWizardRoot')?.dataset.api || 'api_bulk_orders.php';
const toggleImportHistory = () => document.getElementById('historyDrawer')?.classList.toggle('hidden');
const showWizardToast = (msg, type = 'success') => (window.BulkOrdersSubmitter?.showWizardToast || alert)(msg, type);
const playSuccessChime = () => window.BulkOrdersSubmitter?.playSuccessChime?.();

function switchEntryTab(tab) {
    const isSingle = (tab === 'single'), bS = document.getElementById('tabBtn_single'), bB = document.getElementById('tabBtn_bulk');
    document.getElementById('panel_single')?.classList.toggle('hidden', !isSingle);
    document.getElementById('panel_bulk')?.classList.toggle('hidden', isSingle);
    const act = 'px-3 py-1.5 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm';
    const inact = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-slate-300 hover:text-white';
    if (bS) bS.className = isSingle ? act : inact;
    if (bB) bB.className = !isSingle ? act : inact;
}

function getBatchConfig() {
    const s = document.getElementById('batchDefaultStatus')?.value || 'processing', ch = document.getElementById('batchOrderChannel')?.value || 'page';
    const bEl = document.getElementById('batchBranch'), bOpt = bEl?.options[bEl.selectedIndex], sId = parseInt(bOpt?.getAttribute('data-store-id') || '0', 10);
    return {
        portal_mode: document.getElementById('bulkWizardRoot')?.dataset.mode || '',
        assigned_employee_id: parseInt(document.getElementById('batchEmployee')?.value || '0', 10),
        branch_id: parseInt(bEl?.value || '0', 10),
        courier_store_id: sId,
        default_product_id: parseInt(document.getElementById('batchDefaultProduct')?.value || '0', 10),
        default_status: s, status: s,
        courier_provider: document.getElementById('batchCourierProvider')?.value || 'steadfast',
        duplicate_action: document.getElementById('batchDupAction')?.value || 'allow',
        landing_page_id: document.getElementById('batchLandingPage')?.value || '',
        fb_page_id: parseInt(document.getElementById('batchFbPage')?.value || '0', 10),
        order_channel: ch,
        is_recall: (ch === 'recall') ? 1 : 0,
        order_date: document.getElementById('batchOrderDate')?.value || ''
    };
}

function updateMegaLiveCounter() {
    const el = document.getElementById('megaPasteInput'), badge = document.getElementById('megaLiveCounterBadge'), pEl = document.getElementById('megaOrderPillsPreview'), val = (el?.value || '').trim();
    if (!badge) return;
    if (!val) { badge.classList.add('hidden'); if (pEl) { pEl.innerHTML = ''; pEl.classList.add('hidden'); } return; }
    const sp = window.BulkOrderSplitter, orders = sp?.splitOrders ? sp.splitOrders(val) : val.split(/\n\s*\n+/g).map(s => s.trim()).filter(s => s.length > 5);
    badge.textContent = `⚡ ${Math.max(1, orders.length)}টি অর্ডার লোড করা হয়েছে`; badge.classList.remove('hidden');
    if (pEl && sp?.renderOrderPills) sp.renderOrderPills(pEl, orders);
}

function autoSeparateMegaPaste() {
    const el = document.getElementById('megaPasteInput'), pEl = document.getElementById('megaOrderPillsPreview');
    if (!el || !el.value.trim()) return showWizardToast('আলাদা করার জন্য কোনো টেক্সট নেই', 'error');
    const count = window.BulkOrderSplitter?.autoSeparateTextarea ? window.BulkOrderSplitter.autoSeparateTextarea(el, pEl) : 0;
    if (count > 0) {
        showWizardToast(`✨ ${count}টি অর্ডার সফলভাবে আলাদা করা হয়েছে!`); updateMegaLiveCounter(); el.scrollTop = el.scrollHeight;
    } else showWizardToast('১টি অর্ডার বা ইতিমধ্যে আলাদা করা রয়েছে');
}

const BANGLISH_PROD_MAP = {
    'balis': ['বালিশ', 'pillow'], 'diaper': ['ডায়াপার', 'ডায়াপার', 'ডায়পার', 'diaper', 'daiper', 'প্যান্ট', 'dp'],
    'katha': ['কাথা', 'কাঁথা'], 'oil': ['তেল', 'oil'], 'honey': ['মধু', 'honey'], 'methi': ['মেথি', 'methi'], 'gain': ['গেইন', 'gain master'],
    'iqra': ['ইকরা', 'iqra'], 'book': ['বই', 'book'], 'blanket': ['কম্বল', 'blanket'], 'sheet': ['চাদর', 'bedsheet', 'বেডশিট'], 'pant': ['প্যান্ট', 'diaper']
};

function resolveBilingualProduct(rawProd, rawNote, prods, rawAmount = 0) {
    if (!prods || !prods.length) return null;
    const prodLower = (rawProd || '').toLowerCase(), combined = (prodLower + ' ' + (rawNote || '')).toLowerCase();
    if (!combined.trim() && !(rawAmount > 0)) return null;
    let bestProd = null, bestScore = 0;
    for (const p of prods) {
        const pLower = p.name.toLowerCase(); let score = 0;
        if (pLower.includes(prodLower) || (prodLower.length > 3 && prodLower.includes(pLower))) score += 15;
        if (rawAmount > 0 && Math.abs((parseFloat(p.price) || 0) - rawAmount) < 1) score += 20;
        Object.entries(BANGLISH_PROD_MAP).forEach(([k, words]) => {
            if (combined.includes(k) && words.some(w => pLower.includes(w))) score += 10;
        });
        if (score > bestScore) { bestScore = score; bestProd = p; }
    }
    return bestScore >= 5 ? bestProd : null;
}
if (typeof window !== 'undefined') { window.resolveBilingualProduct = resolveBilingualProduct; }

function appendToMegaPaste(textToAppend) {
    const el = document.getElementById('megaPasteInput'); if (!el || !textToAppend.trim()) return;
    const sp = window.BulkOrderSplitter;
    el.value = sp?.appendParcelBlock ? sp.appendParcelBlock(el.value, textToAppend) : (el.value + SEPARATOR + textToAppend);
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
    parsedBatchRows = []; currentProdFilter = 0;
    try { localStorage.removeItem(DRAFT_STORAGE_KEY); } catch (_) {}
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
    const cfg = getBatchConfig();
    const batchTotal = window.BulkBatchProducts?.getTotal ? window.BulkBatchProducts.getTotal() : 0;
    const primaryBatchProd = window.BulkBatchProducts?.getPrimaryProduct ? window.BulkBatchProducts.getPrimaryProduct() : null;

    if (typeof window.CourierDeterministicParser !== 'undefined') {
        const parsed = window.CourierDeterministicParser.parseBulk(text);
        const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
        const defProd = prods.find(p => p.id == (primaryBatchProd?.product_id || cfg.default_product_id));
        const defPrice = primaryBatchProd ? primaryBatchProd.unit_price : (defProd ? (parseFloat(defProd.price) || 0) : 0), phoneFreq = {};
        parsed.rows.forEach(r => { if (r.customer_phone) phoneFreq[r.customer_phone] = (phoneFreq[r.customer_phone] || 0) + 1; });

        parsedBatchRows = parsed.rows.map((r, idx) => {
            let pId = 0, pName = '', m = resolveBilingualProduct(r.product_name, r.note, prods, r.amount);
            if (m) { pId = m.id; pName = m.name; }
            else if (r.product_name && (m = prods.find(p => p.name.toLowerCase().includes(r.product_name.toLowerCase()) || r.product_name.toLowerCase().includes(p.name.toLowerCase())))) { pId = m.id; pName = m.name; }
            else if (primaryBatchProd && primaryBatchProd.product_id) { pId = primaryBatchProd.product_id; pName = defProd?.name || ''; }
            else if (cfg.default_product_id) { pId = cfg.default_product_id; pName = defProd?.name || ''; }
            else if (prods.length === 1) { pId = prods[0].id; pName = prods[0].name; }

            const unitPrice = pId ? (parseFloat(prods.find(p => p.id == pId)?.price) || 0) : defPrice;
            const finalAmt = (batchTotal > 0 && (!r.amount || r.amount <= 0)) ? batchTotal : ((r.amount && r.amount > 0) ? r.amount : (unitPrice > 0 ? unitPrice * (r.quantity || 1) : 0));
            const rowIssues = (r.issues || []).filter(iss => !iss.includes('টাকার পরিমাণ ০') && !iss.includes('প্রোডাক্ট'));
            if (finalAmt <= 0) rowIssues.push('টাকার পরিমাণ ০');
            if (!pId) rowIssues.push('প্রোডাক্ট নির্বাচন করা হয়নি');
            return {
                id: idx + 1, selected: true, customer_name: r.customer_name || 'গ্রাহক',
                customer_phone: r.customer_phone || '', secondary_phone: r.secondary_phone || '',
                shipping_address: r.shipping_address || '', district: r.district || '', thana: r.thana || 'সদর',
                quantity: r.quantity || 1, amount: finalAmt, product_id: pId, product_name: pName,
                variant: r.variant || '', size: r.size || '', color: r.color || '', note: r.note || '',
                in_batch_dup: (phoneFreq[r.customer_phone] || 0) > 1, existing_dup: null, issues: rowIssues, raw_text: r.raw_text || '',
                is_valid: Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone) && (r.shipping_address || '').length >= 3 && r.district && pId)
            };
        });
        currentFilterMode = 'all'; currentProdFilter = 0;
        document.getElementById('megaPreviewSection')?.classList.remove('hidden');
        updateMegaCounters(); renderParsedCards(); playSuccessChime();
        showWizardToast(`মোট ${parsedBatchRows.length}টি পার্সেল নিমিষেই প্রস্তুত! (Air Global BD Engine)`);
        checkBatchExistingDuplicates(); return;
    }
}

function updateMegaCounters() {
    const total = parsedBatchRows.length;
    const selected = parsedBatchRows.filter(r => r.selected !== false).length;
    const ready = parsedBatchRows.filter(r => r.is_valid && !r.in_batch_dup && !r.existing_dup && r.product_id).length;
    const issues = parsedBatchRows.filter(r => !r.is_valid).length;
    const dup = parsedBatchRows.filter(r => r.in_batch_dup || r.existing_dup).length;
    const totalAmount = parsedBatchRows.filter(r => r.selected !== false).reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);

    const safeSet = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    safeSet('cnt_total', total); safeSet('cnt_selected', selected); safeSet('cnt_amount', '৳' + totalAmount.toLocaleString());
    safeSet('cnt_ready', ready); safeSet('cnt_issues', issues); safeSet('cnt_dup', dup);
    safeSet('pill_cnt_total', total); safeSet('pill_cnt_ready', ready); safeSet('pill_cnt_issues', issues); safeSet('pill_cnt_dup', dup);
    safeSet('selectedCountDisplay', `${selected}টি পার্সেল`);
}

const setRowValid = r => { r.is_valid = Boolean(/^01[3-9]\d{8}$/.test(r.customer_phone || '') && (r.shipping_address || '').length >= 3 && r.district && r.product_id); };
const filterParsedRows = m => { currentFilterMode = m; renderParsedCards(); };
const filterByProduct = p => { currentProdFilter = p; renderParsedCards(); };
const removeParsedRow = idx => { parsedBatchRows.splice(idx, 1); updateMegaCounters(); renderParsedCards(); };
function toggleSelectAllParsedRows(checked) { parsedBatchRows.forEach(r => { r.selected = checked; }); updateMegaCounters(); renderParsedCards(); }
function toggleRowSelect(idx, checked) { if (parsedBatchRows[idx]) { parsedBatchRows[idx].selected = checked; updateMegaCounters(); } }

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
}
function exportBatchToCSV() { window.BulkBatchActions?.exportToCSV?.(parsedBatchRows, 'bulk_batch_' + Date.now()); }

function renderParsedCards() {
    const c = document.getElementById('parsedCardsContainer');
    if (c && window.BulkGridRender?.render) window.BulkGridRender.render(c, parsedBatchRows, currentFilterMode, updateRowField, removeParsedRow, onRowDistrictSelect, onRowProductSelect, currentProdFilter, currentMegaSearch);
}

function submitMegaBatch(mode = 'orders') {
    const selectedRows = parsedBatchRows.filter(r => r.selected !== false);
    if (!selectedRows.length) return showWizardToast('কোনো পার্সেল সিলেক্ট করা নেই!', 'error');
    const cfg = getBatchConfig();
    const batchProds = window.BulkBatchProducts?.getRows ? window.BulkBatchProducts.getRows() : [];
    cfg.batch_products = batchProds;
    if (mode === 'queue' || document.getElementById('batchAutoCourierToggle')?.checked) {
        cfg.status = 'push_courier'; cfg.default_status = 'push_courier';
    } else {
        cfg.status = cfg.default_status || 'processing';
    }
    if (window.BulkOrdersSubmitter?.submitMegaBatch) {
        window.BulkOrdersSubmitter.submitMegaBatch(selectedRows, () => cfg, getWizardApi, clearMegaPaste);
    }
}

function fillSampleMega() {
    const el = document.getElementById('megaPasteInput'); if (!el) return;
    el.value = ["Yousuf\n01620716552\ndhaka, dhamrai, barobaria\n৳৯৫০", "Village: Satra\nMoulvibazar, Station: Kulaura\n01765995212\n৳১২০০", "3pc pant diaper\n01872205150\nName Zubair Talukdar\nChandpur Sadar\n৳৭৫০"].join(SEPARATOR) + SEPARATOR;
    updateMegaLiveCounter(); parseMegaBatch();
}

function initBulkWizard() {
    window.BulkBatchProducts?.init?.();
    const megaEl = document.getElementById('megaPasteInput');
    if (!megaEl || megaEl.dataset.wizardBound) return;
    megaEl.dataset.wizardBound = '1';

    try {
        const savedDraft = localStorage.getItem(DRAFT_STORAGE_KEY);
        if (savedDraft && !megaEl.value.trim()) {
            megaEl.value = savedDraft;
        }
    } catch (_) {}
    updateMegaLiveCounter();

    megaEl.addEventListener('paste', e => {
        const pasted = (e.clipboardData || window.clipboardData)?.getData('text');
        if (pasted) {
            e.preventDefault();
            const sp = window.BulkOrderSplitter;
            megaEl.value = sp?.appendParcelBlock ? sp.appendParcelBlock(megaEl.value, pasted) : (megaEl.value + SEPARATOR + pasted);
            updateMegaLiveCounter(); megaEl.scrollTop = megaEl.scrollHeight;
            try { localStorage.setItem(DRAFT_STORAGE_KEY, megaEl.value); } catch (_) {}
        }
    });
    megaEl.addEventListener('input', e => {
        const sp = window.BulkOrderSplitter;
        if (e.inputType === 'insertFromPaste' && sp?.splitOrders && sp?.formatWithSeparators) {
            const raw = megaEl.value;
            if (!raw.includes('------------------------------') && !raw.includes('──────────')) {
                const orders = sp.splitOrders(raw);
                if (orders.length > 1) megaEl.value = sp.formatWithSeparators(orders) + SEPARATOR;
            }
        }
        updateMegaLiveCounter();
        try { localStorage.setItem(DRAFT_STORAGE_KEY, megaEl.value); } catch (_) {}
    });
    megaEl.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); parseMegaBatch(); } });
}

if (typeof window !== 'undefined') {
    window.onMegaLiveSearch = onMegaLiveSearch; window.bulkAssignDefaultProduct = bulkAssignDefaultProduct;
    window.exportBatchToCSV = exportBatchToCSV; window.toggleSelectAllParsedRows = toggleSelectAllParsedRows;
    window.toggleRowSelect = toggleRowSelect; window.submitMegaBatch = submitMegaBatch;
    window.addBatchProductRow = () => window.BulkBatchProducts?.openProductPicker?.(0);
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initBulkWizard);
else initBulkWizard();
document.addEventListener('turbo:load', initBulkWizard);
