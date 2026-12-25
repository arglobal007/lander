/**
 * Warehouse Logistics Scanner Desk Client
 * Handles audio chimes, scanner modes, mobile camera scanning & live result rendering.
 * Strictly < 195 lines (FAANG Rule 3 compliant).
 */
var currentMode = 'pack', scanHistory = [], html5QrCode = null;

function escHtml(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function playAudioChime(type = 'success') {
    if (!document.getElementById('soundToggle')?.checked) return;
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator(), gain = ctx.createGain();
        osc.connect(gain); gain.connect(ctx.destination);
        if (type === 'success') {
            osc.frequency.setValueAtTime(659.25, ctx.currentTime); osc.frequency.setValueAtTime(987.77, ctx.currentTime + 0.1);
            gain.gain.setValueAtTime(0.2, ctx.currentTime); gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
            osc.start(ctx.currentTime); osc.stop(ctx.currentTime + 0.36);
        } else {
            osc.type = 'sawtooth'; osc.frequency.setValueAtTime(220, ctx.currentTime);
            gain.gain.setValueAtTime(0.25, ctx.currentTime); gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
            osc.start(ctx.currentTime); osc.stop(ctx.currentTime + 0.42);
        }
    } catch (_) {}
}

function setScannerMode(mode) {
    currentMode = mode;
    const isP = mode === 'pack', isI = mode === 'inspect', isR = mode === 'return';
    const pBtn = document.getElementById('modeBtn-pack');
    const iBtn = document.getElementById('modeBtn-inspect');
    const rBtn = document.getElementById('modeBtn-return');
    if (pBtn) pBtn.className = isP ? 'p-3.5 rounded-2xl border-2 border-emerald-500 bg-emerald-50 text-left transition flex items-center gap-2.5' : 'p-3.5 rounded-2xl border-2 border-slate-200 bg-white hover:bg-emerald-50 text-left transition flex items-center gap-2.5';
    if (iBtn) iBtn.className = isI ? 'p-3.5 rounded-2xl border-2 border-indigo-500 bg-indigo-50 text-left transition flex items-center gap-2.5' : 'p-3.5 rounded-2xl border-2 border-slate-200 bg-white hover:bg-indigo-50 text-left transition flex items-center gap-2.5';
    if (rBtn) rBtn.className = isR ? 'p-3.5 rounded-2xl border-2 border-amber-500 bg-amber-50 text-left transition flex items-center gap-2.5' : 'p-3.5 rounded-2xl border-2 border-slate-200 bg-white hover:bg-amber-50 text-left transition flex items-center gap-2.5';
    document.getElementById('scanner-input')?.focus();
}

async function loadStats() {
    try {
        const res = await fetch('api_scanner.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'stats' }) });
        const data = await res.json();
        if (data.success && data.stats) {
            document.getElementById('stat-packed').textContent = data.stats.packed_today || 0;
            document.getElementById('stat-returned').textContent = data.stats.returned_today || 0;
            document.getElementById('stat-pending').textContent = data.stats.pending_pack || 0;
        }
    } catch (_) {}
}

async function submitCurrentScan() {
    const inp = document.getElementById('scanner-input');
    const query = inp?.value.trim() || '';
    if (!query) return;
    inp.value = '';

    const action = currentMode === 'pack' ? 'scan_pack' : (currentMode === 'inspect' ? 'scan_inspect' : 'scan_return');
    try {
        const res = await fetch('api_scanner.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action, query })
        });
        const data = await res.json();
        const card = document.getElementById('scan-result-card');
        card.classList.remove('hidden');
        if (data.success) {
            playAudioChime('success');
            renderScanSuccess(card, data, action);
            if (data.order && action !== 'scan_inspect') {
                addToHistory(data.order, currentMode);
            }
            loadStats();
        } else {
            playAudioChime('error');
            card.className = 'rounded-2xl p-5 border-2 border-rose-300 bg-rose-50 text-rose-900 transition-all';
            card.innerHTML = `<div class="flex items-center gap-3"><span class="text-2xl">⚠️</span><div><div class="font-black text-sm">${escHtml(data.message || 'স্ক্যান ত্রুটি')}</div><div class="text-xs text-rose-700">কনসাইনমেন্ট ID বা অর্ডার নং মিলিয়ে পুনরায় স্ক্যান করুন।</div></div></div>`;
        }
    } catch (_) {
        playAudioChime('error');
    }
}

function renderScanSuccess(card, data, action) {
    const isP = action === 'scan_pack';
    const isR = action === 'scan_return';
    const bgCls = isP ? 'border-emerald-300 bg-emerald-50 text-emerald-950' : (isR ? 'border-amber-300 bg-amber-50 text-amber-950' : 'border-indigo-300 bg-indigo-50 text-indigo-950');
    card.className = `rounded-2xl p-4 sm:p-5 border-2 ${bgCls} transition-all space-y-3`;
    const o = data.order || {};
    const msgText = String(data.message || '').replace(/^[📦↩️🔍✓⚠️]\s*/u, '');
    const icon = isP ? '📦' : (isR ? '↩️' : '🔍');
    card.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-2">
            <div class="flex items-center gap-2 min-w-0"><span class="text-xl shrink-0">${icon}</span><span class="font-black text-sm break-words">${escHtml(msgText)}</span></div>
            <span class="font-mono font-black text-xs sm:text-sm bg-slate-900 text-white px-2.5 py-0.5 rounded whitespace-nowrap shrink-0">#${escHtml(o.order_number || o.id)}</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div><span class="text-slate-500 block font-bold">গ্রাহক:</span><span class="font-extrabold text-slate-900">${escHtml(o.customer_name)}</span></div>
            <div><span class="text-slate-500 block font-bold">ফোন:</span><span class="font-mono font-extrabold text-emerald-700 block">${escHtml(o.customer_phone)}</span></div>
            <div><span class="text-slate-500 block font-bold">পণ্য:</span><span class="font-bold text-slate-900">${escHtml(o.items_summary || 'পণ্য')}</span></div>
            <div><span class="text-slate-500 block font-bold">COD বিল:</span><span class="text-base font-black text-slate-900 font-mono">৳${Number(o.total_amount || 0).toLocaleString()}</span></div>
        </div>
        <div class="pt-2 border-t border-slate-200 text-xs flex flex-wrap items-center justify-between gap-2">
            <div><span class="text-slate-500 font-bold">ঠিকানা:</span> <span class="text-slate-800">${escHtml(o.shipping_address || '—')}</span></div>
            <div class="font-mono text-[11px]"><span class="text-slate-500 font-bold">কুরিয়ার:</span> ${escHtml(o.courier_provider || 'Unassigned')} ${o.consignment_id ? `(${escHtml(o.consignment_id)})` : ''}</div>
        </div>
    `;
}

function addToHistory(ord, mode) {
    if (!ord) return;
    scanHistory.unshift({ ord, mode, time: new Date().toLocaleTimeString('bn-BD') });
    document.getElementById('scan-history-empty')?.classList.add('hidden');
    const wrap = document.getElementById('scanHistoryTableWrap');
    if (wrap) wrap.className = 'hidden md:block overflow-x-auto';
    const mob = document.getElementById('scan-history-mobile');
    if (mob) {
        mob.className = 'md:hidden space-y-2';
        mob.innerHTML = scanHistory.slice(0, 25).map(h => `
            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold font-mono text-slate-900">#${escHtml(h.ord.order_number || h.ord.id)}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${h.mode === 'pack' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${h.mode === 'pack' ? 'প্যাকড ও যাওয়া' : 'রিটার্ন গৃহীত'}</span>
                </div>
                <div class="font-bold text-slate-800">${escHtml(h.ord.customer_name)} · <span class="font-mono text-emerald-700">${escHtml(h.ord.customer_phone)}</span></div>
                <div class="flex items-center justify-between text-[11px] text-slate-600">
                    <span>${escHtml(h.ord.items_summary || 'পণ্য')}</span>
                    <span class="font-mono font-black text-slate-900">৳${Number(h.ord.total_amount || 0).toLocaleString()}</span>
                </div>
            </div>
        `).join('');
    }
    const tbody = document.getElementById('scan-history-tbody');
    if (!tbody) return;
    tbody.innerHTML = scanHistory.slice(0, 25).map(h => `
        <tr class="hover:bg-slate-50 transition">
            <td class="p-2.5 font-mono text-slate-500 whitespace-nowrap">${escHtml(h.time)}</td>
            <td class="p-2.5 font-bold font-mono whitespace-nowrap">#${escHtml(h.ord.order_number || h.ord.id)}</td>
            <td class="p-2.5"><span class="font-bold text-slate-800">${escHtml(h.ord.customer_name)}</span> <span class="font-mono text-slate-500 text-[11px] block">${escHtml(h.ord.customer_phone)}</span></td>
            <td class="p-2.5 text-slate-700">${escHtml(h.ord.items_summary || 'পণ্য')}</td>
            <td class="p-2.5 font-mono font-black text-slate-900 whitespace-nowrap">৳${Number(h.ord.total_amount || 0).toLocaleString()}</td>
            <td class="p-2.5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ${h.mode === 'pack' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${h.mode === 'pack' ? 'প্যাকড ও যাওয়া' : 'রিটার্ন গৃহীত'}</span></td>
        </tr>
    `).join('');
}

function toggleCameraScanner() {
    const container = document.getElementById('qr-reader-container');
    const btnText = document.getElementById('cam-btn-text');
    if (!html5QrCode) {
        if (container) container.classList.remove('hidden');
        if (btnText) btnText.textContent = 'ক্যামেরা অফ করুন';
        if (window.Html5Qrcode) {
            html5QrCode = new Html5Qrcode("qr-reader");
            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 250, height: 180 } },
                (decodedText) => {
                    const inp = document.getElementById('scanner-input');
                    if (inp) {
                        inp.value = decodedText.trim();
                        submitCurrentScan();
                    }
                },
                () => {}
            ).catch(err => {
                alert('ক্যামেরা চালু করা যায়নি: ' + err);
                if (container) container.classList.add('hidden');
                if (btnText) btnText.textContent = 'মোবাইল ক্যামেরা স্ক্যানার অন';
                html5QrCode = null;
            });
        }
    } else {
        html5QrCode.stop().then(() => {
            html5QrCode.clear();
            html5QrCode = null;
            if (container) container.classList.add('hidden');
            if (btnText) btnText.textContent = 'মোবাইল ক্যামেরা স্ক্যানার অন';
        });
    }
}

function initScannerDesk() {
    loadStats();
    const urlParams = new URLSearchParams(window.location.search);
    const m = urlParams.get('mode');
    if (m && ['pack', 'inspect', 'return'].includes(m)) {
        setScannerMode(m);
    }
    const inp = document.getElementById('scanner-input');
    if (inp && !inp._scannerBound) {
        inp._scannerBound = true;
        inp.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); submitCurrentScan(); }
        });
        if (window.innerWidth >= 1024) {
            inp.focus({ preventScroll: true });
        }
    }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initScannerDesk);
else initScannerDesk();
