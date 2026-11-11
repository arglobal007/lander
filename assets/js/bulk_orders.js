/**
 * Smart Order Entry & Mega-Paste Client Engine v2.0
 * 1:1 Port of Air Global BD Mini SmartPastePage Architecture.
 * Strictly 200-300 lines (FAANG Modular Rule 3 compliant).
 * @version 3.840.0
 */
const DRAFT_STORAGE_KEY = 'mr_bulk_mega_paste_v2', SEPARATOR = "\n\n------------------------------\n\n";
let parsedBatchRows = [], currentFilterMode = 'all', currentProdFilter = 0, currentMegaSearch = '';
const getWizardApi = () => document.getElementById('bulkWizardRoot')?.dataset.api || 'api_bulk_orders.php', toggleImportHistory = () => document.getElementById('historyDrawer')?.classList.toggle('hidden');
const showWizardToast = (msg, type = 'success') => (window.BulkOrdersSubmitter?.showWizardToast || alert)(msg, type), playSuccessChime = () => window.BulkOrdersSubmitter?.playSuccessChime?.();

const getDhakaYmd = (offset = 0) => {
    const d = new Date(Date.now() + (offset * 86400000));
    try { return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka' }).format(d); }
    catch (_) { const p = n => String(n).padStart(2, '0'); return `${d.getFullYear()}-${p(d.getMonth()+1)}-${p(d.getDate())}`; }
};
function setBatchDatePreset(range) {
    const inp = document.getElementById('batchOrderDate'); if (!inp) return;
    inp.value = (range === 'yesterday') ? getDhakaYmd(-1) : getDhakaYmd(0); onBatchDateChange(inp.value);
}
function onBatchDateChange(val) {
    const t = getDhakaYmd(0), y = getDhakaYmd(-1), bT = document.getElementById('btnDatePreset_today'), bY = document.getElementById('btnDatePreset_yesterday');
    const act = 'px-1.5 py-0.5 rounded text-[10px] font-black bg-orange-600 text-white shadow-2xs transition cursor-pointer', inact = 'px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-orange-100 hover:text-orange-700 transition cursor-pointer';
    if (bT) bT.className = (val === t) ? act : inact;
    if (bY) bY.className = (val === y) ? act : inact;
}
async function refreshImportHistory() {
    const list = document.getElementById('historyDrawerList'); if (!list) return;
    list.innerHTML = '<div class="p-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>লগ রিফ্রেশ হচ্ছে...</div>';
    try {
        const res = await fetch(getWizardApi(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'history' }) });
        const d = await res.json();
        if (d.success && Array.isArray(d.history) && d.history.length) {
            list.innerHTML = d.history.map(item => {
                const b = item.batch_code || 'N/A', c = Number(item.created_count || 0), s = Number(item.skipped_count || 0), f = Number(item.failed_count || 0);
                const dt = new Date(item.created_at || Date.now()), tStr = dt.toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }) + ', ' + dt.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }), dStr = dt.toISOString().slice(0, 10);
                return `<div class="p-3 rounded-xl border border-slate-200/90 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 space-y-2"><div class="flex items-center justify-between text-xs"><span class="font-mono font-black text-slate-800 dark:text-slate-200"><i class="fa-solid fa-barcode text-orange-500 text-[10px] mr-1"></i>${b}</span><span class="text-[10px] text-slate-400">${tStr}</span></div><div class="flex items-center justify-between text-[11px] text-slate-500"><span>কর্মী: <strong class="text-slate-700 dark:text-slate-300">${item.actor_name || 'Admin'}</strong></span><span>মোট: <strong class="text-slate-900 dark:text-white">${c + s + f}টি</strong></span></div><div class="flex items-center gap-1.5 text-[10px] font-bold"><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">✓ সফল: ${c}টি</span>${s ? `<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800">⚠ স্কিপ: ${s}টি</span>` : ''}${f ? `<span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800">✕ ব্যর্থ: ${f}টি</span>` : ''}</div><div class="pt-1 border-t border-slate-200/50 flex items-center justify-between"><a href="orders.php?start_date=${dStr}&end_date=${dStr}" class="text-[10px] font-bold text-orange-600 flex items-center gap-1">ঐ দিনের অর্ডার দেখুন <i class="fa-solid fa-arrow-right text-[8px]"></i></a><button type="button" onclick="navigator.clipboard?.writeText('${b}'); showWizardToast('ব্যাচ কোড কপি হয়েছে');" class="text-[10px] text-slate-400 hover:text-slate-600"><i class="fa-regular fa-copy"></i></button></div></div>`;
            }).join('');
        } else list.innerHTML = '<div class="p-8 text-center text-slate-400"><p class="text-xs font-bold">কোনো পূর্ববর্তী ইমপোর্ট লগ নেই।</p></div>';
    } catch (_) { list.innerHTML = '<div class="p-6 text-center text-rose-600 text-xs font-bold">লগ লোড ব্যর্থ হয়েছে</div>'; }
}

function switchEntryTab(tab) {
    const isSingle = (tab === 'single'), bS = document.getElementById('tabBtn_single'), bB = document.getElementById('tabBtn_bulk');
    document.getElementById('panel_single')?.classList.toggle('hidden', !isSingle);
    document.getElementById('panel_bulk')?.classList.toggle('hidden', isSingle);
    const act = 'px-3 py-1.5 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-gradient-to-r from-orange-500 to-amber-500 text-white shadow-sm', inact = 'px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-slate-300 hover:text-white';
    if (bS) bS.className = isSingle ? act : inact;
    if (bB) bB.className = !isSingle ? act : inact;
}

function getBatchConfig() {
    const s = document.getElementById('batchDefaultStatus')?.value || 'processing', ch = document.getElementById('batchOrderChannel')?.value || 'page';
    const bEl = document.getElementById('batchBranch'), bOpt = bEl?.options[bEl.selectedIndex], sId = parseInt(bOpt?.getAttribute('data-store-id') || '0', 10);
    return {
        portal_mode: document.getElementById('bulkWizardRoot')?.dataset.mode || '', assigned_employee_id: parseInt(document.getElementById('batchEmployee')?.value || '0', 10),
        branch_id: parseInt(bEl?.value || '0', 10), courier_store_id: sId, default_product_id: parseInt(document.getElementById('batchDefaultProduct')?.value || '0', 10),
        default_status: s, status: s, courier_provider: document.getElementById('batchCourierProvider')?.value || 'steadfast', duplicate_action: document.getElementById('batchDupAction')?.value || 'allow',
        landing_page_id: document.getElementById('batchLandingPage')?.value || '', fb_page_id: parseInt(document.getElementById('batchFbPage')?.value || '0', 10),
        order_channel: ch, is_recall: (ch === 'recall') ? 1 : 0, order_date: document.getElementById('batchOrderDate')?.value || ''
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
    if (count > 0) { showWizardToast(`✨ ${count}টি অর্ডার সফলভাবে আলাদা করা হয়েছে!`); updateMegaLiveCounter(); el.scrollTop = el.scrollHeight; }
    else showWizardToast('১টি অর্ডার বা ইতিমধ্যে আলাদা করা রয়েছে');
}

function resolveBilingualProduct(rawProd, rawNote, prods, rawAmount = 0, rawQty = 1) {
    if (!prods || !prods.length) return null;
    const cleanProd = (rawProd || '').replace(/^(?:পণ্য|প্রোডাক্ট|product|item|আইটেম)\s*[:：ঃ\-=]?\s*/iu, '').trim();
    const prodLower = cleanProd.toLowerCase(), combined = (prodLower + ' ' + (rawNote || '')).toLowerCase().trim();
    if (!combined) return null;
    let bestProd = null, bestScore = 0;
    const isBaton = /বাটন|বটম|বাটম|বোতাম|button|baton|batton|botton|botom|bottom/i.test(combined);
    const isPant = /প্যান্ট|pant|pants|dp/i.test(combined) && !isBaton;
    const isDiaper = /ডায়াপার|ডায়াপার|ডায়পার|diaper|daiper|dp/i.test(combined);
    const pieceMatch = combined.match(/([০-৯0-9]+)\s*(?:পিস|pis|pcs|টি|টা)/i);
    const pc = pieceMatch ? pieceMatch[1] : (rawQty > 1 ? String(rawQty) : null), enPc = pc ? ({'১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6'}[pc] || pc) : null, bnPc = enPc ? ({'1':'১','2':'২','3':'৩','4':'৪','5':'৫','6':'৬'}[enPc] || enPc) : null;

    for (const p of prods) {
        const pLower = p.name.toLowerCase();
        let score = 0, hasKw = false;
        if (prodLower.length >= 2 && !/^(?:কোনো|নাই|অর্ডার|পার্সেল|কাস্টমার)$/.test(prodLower)) {
            if (pLower.includes(prodLower) || (prodLower.length > 3 && prodLower.includes(pLower))) { score += 25; hasKw = true; }
            prodLower.split(/[\s,;।()/-]+/).forEach(t => { if (t.length >= 2 && pLower.includes(t)) { score += 8; hasKw = true; } });
        }
        if (isBaton) { if (/বাটন|বটম/i.test(pLower)) { score += 30; hasKw = true; } if (/প্যান্ট/i.test(pLower)) score -= 30; }
        if (isPant) { if (/প্যান্ট/i.test(pLower)) { score += 30; hasKw = true; } if (/বাটন/i.test(pLower)) score -= 30; }
        if (isDiaper && /ডায়াপার|ডায়াপার/i.test(pLower)) { score += 20; hasKw = true; }
        if (enPc && (pLower.includes(enPc + ' পিস') || pLower.includes(bnPc + ' পিস') || pLower.includes(enPc + ' pcs') || pLower.includes(enPc + ' pis'))) { score += 30; hasKw = true; }
        if (rawAmount > 0) {
            const diff = Math.abs((parseFloat(p.price) || 0) - rawAmount);
            score += diff < 2 ? (hasKw ? 30 : 15) : (diff < 50 ? (hasKw ? 20 : 10) : (diff <= 150 ? (hasKw ? 12 : 5) : 0));
        }
        [['কম্বল|blanket|ব্ল্যাংকেট', 35], ['বালিশ|pillow|balis', 35], ['চাদর|bedsheet', 35]].forEach(([rx, sc]) => {
            if (new RegExp(rx, 'i').test(combined) && new RegExp(rx, 'i').test(pLower)) { score += sc; hasKw = true; }
        });
        if (score > bestScore && hasKw) { bestScore = score; bestProd = p; }
    }
    return bestScore >= 20 ? bestProd : null;
}
if (typeof window !== 'undefined') window.resolveBilingualProduct = resolveBilingualProduct;

function appendToMegaPaste(textToAppend) {
    const el = document.getElementById('megaPasteInput'); if (!el || !textToAppend.trim()) return;
    const sp = window.BulkOrderSplitter;
    el.value = sp?.appendParcelBlock ? sp.appendParcelBlock(el.value, textToAppend) : (el.value + SEPARATOR + textToAppend);
    updateMegaLiveCounter(); el.scrollTop = el.scrollHeight;
}

function handleMegaFileUpload(input) {
    if (window.BulkFileIngestion?.handleFileUpload) return window.BulkFileIngestion.handleFileUpload(input);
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
    const cfg = getBatchConfig(), batchTotal = window.BulkBatchProducts?.getTotal ? window.BulkBatchProducts.getTotal() : 0;
    const primaryBatchProd = window.BulkBatchProducts?.getPrimaryProduct ? window.BulkBatchProducts.getPrimaryProduct() : (window.BulkBatchProducts?.getRows ? window.BulkBatchProducts.getRows()[0] : null);

    if (typeof window.CourierDeterministicParser !== 'undefined') {
        const parsed = window.CourierDeterministicParser.parseBulk(text);
        const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
        const defProd = prods.find(p => p.id == (primaryBatchProd?.product_id || cfg.default_product_id));
        const defPrice = primaryBatchProd ? primaryBatchProd.unit_price : (defProd ? (parseFloat(defProd.price) || 0) : 0), phoneFreq = {};
        parsed.rows.forEach(r => { if (r.customer_phone) phoneFreq[r.customer_phone] = (phoneFreq[r.customer_phone] || 0) + 1; });

        const buildRow = (r, idx) => {
            let pId = 0, pName = '', m = resolveBilingualProduct(r.product_name, r.note, prods, r.amount, r.quantity);
            if (m) { pId = m.id; pName = m.name; }
            else if (r.product_name && (m = prods.find(p => p.name.toLowerCase().includes(r.product_name.toLowerCase()) || r.product_name.toLowerCase().includes(p.name.toLowerCase())))) { pId = m.id; pName = m.name; }
            else if (primaryBatchProd?.product_id) { pId = primaryBatchProd.product_id; pName = defProd?.name || ''; }
            else if (cfg.default_product_id) { pId = cfg.default_product_id; pName = defProd?.name || ''; }
            else if (prods.length > 0) {
                const q = r.quantity || 1, qP = prods.find(p => new RegExp('(?:^|[^0-9])' + q + '\\s*(?:পিস|pcs|pis)', 'i').test(p.name)), pP = r.amount > 0 ? prods.find(p => Math.abs((parseFloat(p.price) || 0) - r.amount) < 100) : null, fb = qP || pP || prods[0];
                if (fb) { pId = fb.id; pName = fb.name; }
            }

            const isBundle = Boolean(pName && /(?:[০-৯0-9]+\s*(?:পিস|pcs|pis)|কম্বো|সেট|প্যাক|ডায়াপার|ডায়াপার|বাটন|প্যান্ট)/i.test(pName));
            const hasMulti = /(?:[২-৯2-9]\s*(?:প্যাকেট|প্যাক|বক্স|সেট|কার্টন|ডজন|packs?|sets?|boxes?))/i.test(r.raw_text || '');
            const rowQty = (isBundle && !hasMulti) ? 1 : (r.quantity || 1);
            const unitPrice = pId ? (parseFloat(prods.find(p => p.id == pId)?.price) || 0) : defPrice;
            const finalAmt = (batchTotal > 0 && (!r.amount || r.amount <= 0)) ? batchTotal : ((r.amount && r.amount > 0) ? r.amount : (unitPrice > 0 ? unitPrice * rowQty : 0));
            const rowIssues = (r.issues || []).filter(iss => !iss.includes('টাকার পরিমাণ ০') && !iss.includes('প্রোডাক্ট'));
            if (finalAmt <= 0) rowIssues.push('টাকার পরিমাণ ০');
            if (!pId) rowIssues.push('প্রোডাক্ট নির্বাচন করা হয়নি');
            return {
                id: idx + 1, selected: true, customer_name: r.customer_name || 'গ্রাহক', customer_phone: r.customer_phone || '', secondary_phone: r.secondary_phone || '',
                shipping_address: r.shipping_address || '', district: r.district || '', thana: r.thana || 'সদর', quantity: rowQty, amount: finalAmt, product_id: pId, product_name: pName,
                variant: r.variant || '', size: r.size || '', color: r.color || '', note: r.note || '', in_batch_dup: (phoneFreq[r.customer_phone] || 0) > 1, existing_dup: null, issues: rowIssues, raw_text: r.raw_text || '',
                is_valid: Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone) && (r.shipping_address || '').length >= 3 && r.district && pId)
            };
        };

        const finishBatch = () => {
            currentFilterMode = 'all'; currentProdFilter = 0;
            document.getElementById('megaPreviewSection')?.classList.remove('hidden');
            updateMegaCounters(); renderParsedCards(); playSuccessChime();
            showWizardToast(`✨ মোট ${parsedBatchRows.length}টি পার্সেল ৩-ধাপের অডিটে নির্ভুলভাবে প্রস্তুত হয়েছে!`);
            checkBatchExistingDuplicates();
        };

        const totalRows = parsed.rows.length;
        if (totalRows > 15) {
            let cur = 0; parsedBatchRows = [];
            const step = Math.max(3, Math.ceil(totalRows / 25)), btn = document.getElementById('megaParseBtn'), origTxt = btn ? btn.innerHTML : '';
            if (btn) btn.disabled = true;
            const tick = () => {
                const end = Math.min(cur + step, totalRows);
                for (let i = cur; i < end; i++) parsedBatchRows.push(buildRow(parsed.rows[i], i));
                cur = end; if (btn) btn.innerHTML = `⏳ ৩-ধাপের যাচাই চলছে (${cur}/${totalRows} • ${Math.round((cur / totalRows) * 100)}%)...`;
                if (cur < totalRows) setTimeout(tick, 45);
                else { if (btn) { btn.disabled = false; btn.innerHTML = origTxt; } finishBatch(); }
            };
            tick();
        } else { parsedBatchRows = parsed.rows.map(buildRow); finishBatch(); }
        return;
    }
}

function updateMegaCounters() {
    const total = parsedBatchRows.length, selected = parsedBatchRows.filter(r => r.selected !== false).length;
    const ready = parsedBatchRows.filter(r => r.is_valid && !r.in_batch_dup && !r.existing_dup && r.product_id).length;
    const issues = parsedBatchRows.filter(r => !r.is_valid).length, dup = parsedBatchRows.filter(r => r.in_batch_dup || r.existing_dup).length;
    const totalAmount = parsedBatchRows.filter(r => r.selected !== false).reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
    const safeSet = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    [['cnt_total', 'pill_cnt_total', total], ['cnt_ready', 'pill_cnt_ready', ready], ['cnt_issues', 'pill_cnt_issues', issues], ['cnt_dup', 'pill_cnt_dup', dup]].forEach(([a, b, v]) => { safeSet(a, v); safeSet(b, v); });
    safeSet('cnt_selected', selected); safeSet('selectedCountDisplay', `${selected}টি পার্সেল`); safeSet('cnt_amount', '৳' + totalAmount.toLocaleString());
}

const setRowValid = r => { r.is_valid = Boolean(/^01[3-9]\d{8}$/.test(r.customer_phone || '') && (r.shipping_address || '').length >= 3 && r.district && r.product_id); };
const filterParsedRows = m => { currentFilterMode = m; renderParsedCards(); }, filterByProduct = p => { currentProdFilter = p; renderParsedCards(); };
const removeParsedRow = idx => { parsedBatchRows.splice(idx, 1); updateMegaCounters(); renderParsedCards(); };
const toggleSelectAllParsedRows = checked => { parsedBatchRows.forEach(r => { r.selected = checked; }); updateMegaCounters(); renderParsedCards(); };
const toggleRowSelect = (idx, checked) => { if (parsedBatchRows[idx]) { parsedBatchRows[idx].selected = checked; updateMegaCounters(); } };
const updateRowField = (idx, field, val) => { if (parsedBatchRows[idx]) { parsedBatchRows[idx][field] = val; setRowValid(parsedBatchRows[idx]); updateMegaCounters(); window.BulkGridRender?.updateRowStatus?.(idx, parsedBatchRows[idx]); } };
const onRowProductSelect = (idx, prodId) => {
    if (!parsedBatchRows[idx]) return;
    const pId = parseInt(prodId, 10) || 0; parsedBatchRows[idx].product_id = pId;
    const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [], prod = prods.find(p => p.id == pId);
    parsedBatchRows[idx].product_name = prod ? prod.name : '';
    if (prod && (!parsedBatchRows[idx].amount || parsedBatchRows[idx].amount <= 0)) parsedBatchRows[idx].amount = (parseFloat(prod.price) || 0) * (parsedBatchRows[idx].quantity || 1);
    setRowValid(parsedBatchRows[idx]); updateMegaCounters(); renderParsedCards();
};
const onRowDistrictSelect = (idx, dist) => { if (parsedBatchRows[idx]) { parsedBatchRows[idx].district = dist; parsedBatchRows[idx].thana = (window.BDGeoIntelligence?.getThanas(dist) || ['সদর'])[0] || 'সদর'; setRowValid(parsedBatchRows[idx]); updateMegaCounters(); renderParsedCards(); } };

const onMegaLiveSearch = q => { currentMegaSearch = q || ''; renderParsedCards(); };
function bulkAssignDefaultProduct() {
    const cfg = getBatchConfig(), prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
    const n = window.BulkBatchActions?.applyDefaultProductToUnassigned?.(parsedBatchRows, cfg.default_product_id, prods, (_, r) => setRowValid(r)) || 0;
    if (n > 0) { updateMegaCounters(); renderParsedCards(); playSuccessChime(); showWizardToast(`✨ ${n}টি অর্ডারে ডিফল্ট পণ্য সেট হয়েছে!`); }
}
const exportBatchToCSV = () => window.BulkBatchActions?.exportToCSV?.(parsedBatchRows, 'bulk_batch_' + Date.now());
const renderParsedCards = () => {
    const c = document.getElementById('parsedCardsContainer');
    if (c && window.BulkGridRender?.render) window.BulkGridRender.render(c, parsedBatchRows, currentFilterMode, updateRowField, removeParsedRow, onRowDistrictSelect, onRowProductSelect, currentProdFilter, currentMegaSearch);
};

function submitMegaBatch(mode = 'orders') {
    const selectedRows = parsedBatchRows.filter(r => r.selected !== false);
    if (!selectedRows.length) return showWizardToast('কোনো পার্সেল সিলেক্ট করা নেই!', 'error');
    const cfg = getBatchConfig();
    cfg.batch_products = window.BulkBatchProducts?.getRows ? window.BulkBatchProducts.getRows() : [];
    if (mode === 'queue' || document.getElementById('batchAutoCourierToggle')?.checked) cfg.status = cfg.default_status = 'push_courier';
    else cfg.status = cfg.default_status || 'processing';
    if (window.BulkOrdersSubmitter?.submitMegaBatch) window.BulkOrdersSubmitter.submitMegaBatch(selectedRows, () => cfg, getWizardApi, clearMegaPaste);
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
    try { const s = localStorage.getItem(DRAFT_STORAGE_KEY); if (s && !megaEl.value.trim()) megaEl.value = s; } catch (_) {}
    updateMegaLiveCounter();
    if (window.BulkOrderSplitter?.attachAutoSeparateListeners) window.BulkOrderSplitter.attachAutoSeparateListeners(megaEl, updateMegaLiveCounter, DRAFT_STORAGE_KEY);
    megaEl.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); parseMegaBatch(); } });
}

if (typeof window !== 'undefined') {
    Object.assign(window, {
        onMegaLiveSearch, bulkAssignDefaultProduct, exportBatchToCSV, toggleSelectAllParsedRows, toggleRowSelect, submitMegaBatch,
        addBatchProductRow: () => window.BulkBatchProducts?.openProductPicker?.(0), setBatchDatePreset, onBatchDateChange, refreshImportHistory, toggleImportHistory
    });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initBulkWizard);
else initBulkWizard();
document.addEventListener('turbo:load', initBulkWizard);
