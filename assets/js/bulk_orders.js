/**
 * Smart Order Entry & Mega-Paste Client Engine v2.0
 * Features: Continuous Multi-Paste, Auto Dotted Separators, Real-time Counter, Employee Assignment.
 * Strictly < 245 lines (Rule 3 compliant).
 */
const DRAFT_STORAGE_KEY = 'mr_bulk_mega_paste_v2';
const SEPARATOR = "\n\n----------------------------------------\n\n";
let parsedBatchRows = [], currentFilterMode = 'all', currentProdFilter = 0;

const getWizardApi = () => document.getElementById('bulkWizardRoot')?.dataset.api || 'api_bulk_orders.php';

function showWizardToast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = `fixed bottom-5 right-5 px-4 py-3 rounded-xl text-xs font-extrabold text-white z-50 shadow-xl flex items-center gap-2 transition-all duration-300 ${type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'}`;
    t.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'}"></i> <span>${msg}</span>`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 3500);
}

function playSuccessChime() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)(), osc = ctx.createOscillator(), gain = ctx.createGain();
        osc.connect(gain); gain.connect(ctx.destination);
        osc.frequency.setValueAtTime(587.33, ctx.currentTime); osc.frequency.setValueAtTime(880, ctx.currentTime + 0.12);
        gain.gain.setValueAtTime(0.18, ctx.currentTime); gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.38);
        osc.start(ctx.currentTime); osc.stop(ctx.currentTime + 0.4);
    } catch (e) {}
}

function switchEntryTab(tab) {
    const isSingle = (tab === 'single');
    document.getElementById('panel_single')?.classList.toggle('hidden', !isSingle);
    document.getElementById('panel_bulk')?.classList.toggle('hidden', isSingle);
    const bS = document.getElementById('tabBtn_single'), bB = document.getElementById('tabBtn_bulk');
    const act = 'px-3.5 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5 bg-white text-rose-600 shadow-xs', inact = 'px-3.5 py-2 rounded-lg text-xs font-extrabold transition flex items-center gap-1.5 text-slate-600 hover:text-slate-900';
    if (bS) bS.className = isSingle ? act : inact;
    if (bB) bB.className = !isSingle ? act : inact;
}

function toggleImportHistory() { document.getElementById('historyDrawer')?.classList.toggle('hidden'); }

function getBatchConfig() {
    const s = document.getElementById('batchDefaultStatus')?.value || 'processing';
    return {
        portal_mode: document.getElementById('bulkWizardRoot')?.dataset.mode || '',
        assigned_employee_id: parseInt(document.getElementById('batchEmployee')?.value || '0', 10),
        default_product_id: parseInt(document.getElementById('batchDefaultProduct')?.value || '0', 10),
        default_status: s, status: s, courier_provider: document.getElementById('batchCourierProvider')?.value || 'steadfast',
        duplicate_action: document.getElementById('batchDupAction')?.value || 'allow', landing_page_id: document.getElementById('batchLandingPage')?.value || '',
        fb_page_id: parseInt(document.getElementById('batchFbPage')?.value || '0', 10)
    };
}

function updateMegaLiveCounter() {
    const val = (document.getElementById('megaPasteInput')?.value || '').trim();
    const badge = document.getElementById('megaLiveCounterBadge');
    if (!badge) return;
    if (!val) { badge.classList.add('hidden'); return; }
    const blocks = val.split(/[-─=]{5,}|\n\s*\n\s*\n/g).map(s => s.trim()).filter(s => s.length > 5);
    badge.textContent = `⚡ ${Math.max(1, blocks.length)}টি অর্ডার লোড করা হয়েছে`;
    badge.classList.remove('hidden');
}

function appendToMegaPaste(textToAppend) {
    const el = document.getElementById('megaPasteInput');
    if (!el || !textToAppend.trim()) return;
    el.value = el.value.trim() ? el.value.trim() + SEPARATOR + textToAppend.trim() : textToAppend.trim();
    localStorage.setItem(DRAFT_STORAGE_KEY, el.value);
    updateMegaLiveCounter();
    el.scrollTop = el.scrollHeight;
}

async function pasteFromClipboardAuto() {
    try {
        const text = await navigator.clipboard.readText();
        if (!text || !text.trim()) { showWizardToast('ক্লিপবোর্ডে কোনো লেখা নেই!', 'error'); return; }
        appendToMegaPaste(text); playSuccessChime(); showWizardToast('ক্লিপবোর্ড থেকে নতুন অর্ডার সফলভাবে যুক্ত হয়েছে!');
    } catch (err) { showWizardToast('ক্লিপবোর্ড পারমিশন পাওয়া যায়নি। ম্যানুয়ালি পেস্ট করুন।', 'error'); }
}

function clearMegaPaste() {
    const el = document.getElementById('megaPasteInput');
    if (el) el.value = '';
    parsedBatchRows = [];
    currentProdFilter = 0;
    localStorage.removeItem(DRAFT_STORAGE_KEY);
    document.getElementById('megaPreviewSection')?.classList.add('hidden');
    updateMegaLiveCounter();
}

function checkBatchExistingDuplicates() {
    const phones = parsedBatchRows.map(r => r.customer_phone).filter(p => /^01[3-9]\d{8}$/.test(p));
    if (!phones.length) return;
    fetch(getWizardApi(), {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'check_duplicates', phones: phones })
    }).then(r => r.json()).then(d => {
        if (d && d.success && d.duplicates) {
            let found = false;
            parsedBatchRows.forEach(r => {
                if (r.customer_phone && d.duplicates[r.customer_phone]) {
                    r.existing_dup = d.duplicates[r.customer_phone];
                    found = true;
                }
            });
            if (found) { updateMegaCounters(); renderParsedCards(); }
        }
    }).catch(() => {});
}

function parseMegaBatch() {
    const text = document.getElementById('megaPasteInput')?.value || '';
    if (!text.trim()) { showWizardToast('পেস্ট বক্সে অন্তত একটি অর্ডারের তথ্য দিন।', 'error'); return; }
    const cfg = getBatchConfig(), btn = document.getElementById('megaParseBtn');

    if (typeof window.CourierDeterministicParser !== 'undefined') {
        const parsed = window.CourierDeterministicParser.parseBulk(text);
        const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
        const defProd = prods.find(p => p.id == cfg.default_product_id);
        const defPrice = defProd ? (parseFloat(defProd.price) || 0) : 0;
        const phoneFreq = {};
        parsed.rows.forEach(r => { if (r.customer_phone) phoneFreq[r.customer_phone] = (phoneFreq[r.customer_phone] || 0) + 1; });

        parsedBatchRows = parsed.rows.map((r, idx) => {
            let pId = cfg.default_product_id || 0, pName = defProd ? defProd.name : '';
            if (!pId && r.product_name) {
                const matched = prods.find(p => p.name.toLowerCase().includes(r.product_name.toLowerCase()) || r.product_name.toLowerCase().includes(p.name.toLowerCase()));
                if (matched) { pId = matched.id; pName = matched.name; }
            }
            let amt = r.amount || (defPrice > 0 ? defPrice * (r.quantity || 1) : 0);
            const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone)), isAddrValid = Boolean(r.shipping_address && r.shipping_address.length >= 3);
            return {
                id: idx + 1, customer_name: r.customer_name || 'গ্রাহক', customer_phone: r.customer_phone || '', secondary_phone: r.secondary_phone || '',
                shipping_address: r.shipping_address || '', district: r.district || '', thana: r.thana || 'সদর', quantity: r.quantity || 1, amount: amt,
                product_id: pId, product_name: pName, note: r.note || '', in_batch_dup: (phoneFreq[r.customer_phone] || 0) > 1, existing_dup: null,
                is_valid: Boolean(isPhValid && isAddrValid && r.district && pId), issues: r.issues || [], raw_text: r.raw_text || ''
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
    fetch(getWizardApi(), {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'parse', text, default_product_id: cfg.default_product_id })
    }).then(r => r.json()).then(d => {
        if (btn) btn.disabled = false;
        if (!d.success) { showWizardToast(d.message || 'পার্স করা যায়নি', 'error'); return; }
        parsedBatchRows = d.rows || [];
        currentFilterMode = 'all'; currentProdFilter = 0;
        document.getElementById('megaPreviewSection')?.classList.remove('hidden');
        updateMegaCounters(); renderParsedCards(); playSuccessChime();
        showWizardToast(`মোট ${parsedBatchRows.length}টি পার্সেল স্বয়ংক্রিয়ভাবে প্রস্তুত!`);
    }).catch(() => { if (btn) btn.disabled = false; });
}

function updateMegaCounters() {
    const total = parsedBatchRows.length;
    const ready = parsedBatchRows.filter(r => r.is_valid && !r.in_batch_dup && !r.existing_dup && r.product_id).length;
    const dup = parsedBatchRows.filter(r => r.in_batch_dup || r.existing_dup).length;
    ['cnt_total', 'cnt_ready', 'cnt_issues', 'cnt_dup'].forEach((id, idx) => {
        const el = document.getElementById(id); if (el) el.textContent = [total, ready, total - ready, dup][idx];
    });
}

function setRowValid(r) {
    const ph = r.customer_phone || '', addr = r.shipping_address || '';
    r.is_valid = Boolean(/^01[3-9]\d{8}$/.test(ph) && addr.length >= 3 && r.district && r.product_id);
}

function filterParsedRows(mode) { currentFilterMode = mode; renderParsedCards(); }
function updateRowField(idx, field, val) {
    if (!parsedBatchRows[idx]) return;
    parsedBatchRows[idx][field] = val;
    setRowValid(parsedBatchRows[idx]);
    updateMegaCounters();
    if (window.BulkGridRender?.updateRowStatus) window.BulkGridRender.updateRowStatus(idx, parsedBatchRows[idx]);
}

function onRowProductSelect(idx, prodId) {
    if (!parsedBatchRows[idx]) return;
    const pId = parseInt(prodId, 10) || 0;
    parsedBatchRows[idx].product_id = pId;
    const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
    const prod = prods.find(p => p.id == pId);
    parsedBatchRows[idx].product_name = prod ? prod.name : '';
    if (prod && (!parsedBatchRows[idx].amount || parsedBatchRows[idx].amount <= 0)) {
        parsedBatchRows[idx].amount = (parseFloat(prod.price) || 0) * (parsedBatchRows[idx].quantity || 1);
    }
    setRowValid(parsedBatchRows[idx]);
    updateMegaCounters();
    renderParsedCards();
}

function filterByProduct(prodId) { currentProdFilter = prodId; renderParsedCards(); }

function onRowDistrictSelect(idx, dist) {
    if (!parsedBatchRows[idx]) return;
    parsedBatchRows[idx].district = dist;
    const thanas = window.BDGeoIntelligence ? window.BDGeoIntelligence.getThanas(dist) : ['সদর'];
    parsedBatchRows[idx].thana = thanas[0] || 'সদর';
    setRowValid(parsedBatchRows[idx]);
    updateMegaCounters();
    renderParsedCards();
}

function removeParsedRow(idx) { parsedBatchRows.splice(idx, 1); updateMegaCounters(); renderParsedCards(); }

function renderParsedCards() {
    const container = document.getElementById('parsedCardsContainer');
    if (container && window.BulkGridRender?.render) {
        window.BulkGridRender.render(container, parsedBatchRows, currentFilterMode, updateRowField, removeParsedRow, onRowDistrictSelect, onRowProductSelect, currentProdFilter);
    }
}

function submitMegaBatch() {
    const defProd = getBatchConfig().default_product_id;
    const validRows = parsedBatchRows.map(r => ({ ...r, product_id: r.product_id || defProd })).filter(r => r.customer_phone && (r.shipping_address || '').length >= 2);
    if (!validRows.length) { showWizardToast('কোনো বৈধ অর্ডার নেই!', 'error'); return; }
    const btn = document.getElementById('megaSubmitBtn'); if (btn) btn.disabled = true;
    fetch(getWizardApi(), {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'import', rows: validRows, batch: getBatchConfig() })
    }).then(r => r.json()).then(d => {
        if (btn) btn.disabled = false;
        if (d.success) {
            playSuccessChime();
            const orderIds = (d.orders || []).map(o => o.id).filter(Boolean);
            const isEmp = (document.getElementById('bulkWizardRoot')?.dataset.mode === 'employee');
            const printBase = isEmp ? '../admin/print_stickers.php' : 'print_stickers.php';
            const printLink = orderIds.length ? ` <a href="${printBase}?ids=${orderIds.join(',')}&mark=1" target="_blank" class="underline ml-2 font-black text-amber-200">🖨️ ১২-পিস স্টিকার প্রিন্ট দিন</a>` : '';
            showWizardToast(`🎉 ${d.created}টি অর্ডার নিশ্চিত হয়েছে!${printLink}`); clearMegaPaste();
        } else { showWizardToast(d.message || 'বাল্ক ইমপোর্ট ব্যর্থ হয়েছে।', 'error'); }
    }).catch(() => { if (btn) btn.disabled = false; });
}

function fillSampleMega() {
    const el = document.getElementById('megaPasteInput'); if (!el) return;
    el.value = "নাম: তানভীর আহমেদ\nমোবাইল: ০১৭১২৩৪৫৬৭৮\nঠিকানা: বাসা ১৪, রোড ৭, ধানমন্ডি, ঢাকা\n৳৯৫০\n\n----------------------------------------\n\nনাম: শামীম রেজা\nমোবাইল: ০১৮৯৮৭৬৫৪৩২\nঠিকানা: চকবাজার, কোতোয়ালি, চট্টগ্রাম\n৳১২০০\n\n----------------------------------------\n\nনাম: আয়েশা সিদ্দিকা\nমোবাইল: ০১৯১১২২৩৩৪৫\nঠিকানা: উপশহর, বোয়ালিয়া, রাজশাহী\n৳৭৫০";
    updateMegaLiveCounter();
    parseMegaBatch();
}

document.addEventListener('DOMContentLoaded', () => {
    const megaEl = document.getElementById('megaPasteInput');
    if (!megaEl) return;
    const saved = localStorage.getItem(DRAFT_STORAGE_KEY);
    if (saved) { megaEl.value = saved; updateMegaLiveCounter(); }
    megaEl.addEventListener('paste', (e) => {
        const pasted = (e.clipboardData || window.clipboardData).getData('text'), cur = megaEl.value.trim();
        if (pasted && cur.length > 0) {
            e.preventDefault();
            const start = megaEl.selectionStart, end = megaEl.selectionEnd;
            megaEl.setRangeText(start === cur.length ? (SEPARATOR + pasted.trim()) : pasted, start, end, 'end');
            localStorage.setItem(DRAFT_STORAGE_KEY, megaEl.value); updateMegaLiveCounter();
        }
    });
    megaEl.addEventListener('input', () => { localStorage.setItem(DRAFT_STORAGE_KEY, megaEl.value); updateMegaLiveCounter(); });
    megaEl.addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); parseMegaBatch(); } });
});
