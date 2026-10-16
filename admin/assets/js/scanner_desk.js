/**
 * Warehouse Logistics Scanner Desk Client
 * Handles audio chimes, scanner modes, API calls, and live result rendering.
 */
let currentMode = 'pack', scanHistory = [];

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
    } catch (e) {}
}

function setScannerMode(mode) {
    currentMode = mode;
    const isP = mode === 'pack';
    document.getElementById('modeBtn-pack').className = isP ? 'p-4 rounded-2xl border-2 border-emerald-500 bg-emerald-50 text-left transition flex items-center gap-3' : 'p-4 rounded-2xl border-2 border-slate-200 bg-white hover:bg-emerald-50 text-left transition flex items-center gap-3';
    document.getElementById('modeBtn-return').className = !isP ? 'p-4 rounded-2xl border-2 border-amber-500 bg-amber-50 text-left transition flex items-center gap-3' : 'p-4 rounded-2xl border-2 border-slate-200 bg-white hover:bg-amber-50 text-left transition flex items-center gap-3';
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
    } catch (e) {}
}

async function submitCurrentScan() {
    const inp = document.getElementById('scanner-input');
    const query = inp?.value.trim() || '';
    if (!query) return;
    inp.value = '';

    const action = currentMode === 'pack' ? 'scan_pack' : 'scan_return';
    try {
        const res = await fetch('api_scanner.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action, query })
        });
        const data = await res.json();
        renderScanResult(data);
        if (data.success) {
            playAudioChime('success');
            addToHistory(data.order, currentMode);
            loadStats();
        } else {
            playAudioChime('error');
        }
    } catch (e) {
        playAudioChime('error');
    } finally {
        inp?.focus();
    }
}

function renderScanResult(data) {
    const card = document.getElementById('scan-result-card');
    if (!card) return;
    card.classList.remove('hidden');

    if (!data.success) {
        card.className = 'rounded-2xl p-5 border-2 border-rose-300 bg-rose-50 text-rose-900 space-y-2';
        card.innerHTML = `<div class="flex items-center gap-3"><i class="fa-solid fa-triangle-exclamation text-2xl text-rose-600"></i><div><div class="font-extrabold text-sm">${data.message}</div></div></div>`;
        return;
    }

    const o = data.order || {};
    const isPack = data.action === 'pack';
    card.className = `rounded-2xl p-5 border-2 ${isPack ? 'border-emerald-400 bg-emerald-50 text-emerald-950' : 'border-amber-400 bg-amber-50 text-amber-950'} space-y-3`;
    card.innerHTML = `
        <div class="flex flex-wrap items-center justify-between gap-2 border-b ${isPack ? 'border-emerald-200' : 'border-amber-200'} pb-2">
            <div class="flex items-center gap-2">
                <span class="text-xl">${isPack ? '✓' : '↩️'}</span>
                <span class="font-black text-sm">${data.message}</span>
            </div>
            <span class="font-mono font-black text-sm bg-slate-900 text-white px-2 py-0.5 rounded">#${o.order_number || o.id}</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div><span class="text-slate-500 block font-bold">গ্রাহক:</span><span class="font-extrabold text-slate-900">${o.customer_name}</span> <span class="font-mono font-bold block">${o.customer_phone}</span></div>
            <div><span class="text-slate-500 block font-bold">পণ্য ও সংখ্যা:</span><span class="font-bold text-slate-900">${o.items_summary || 'পণ্য'}</span></div>
            <div><span class="text-slate-500 block font-bold">COD বিল:</span><span class="text-base font-black text-slate-900 font-mono">৳${Number(o.total_amount || 0).toLocaleString()}</span></div>
        </div>
    `;
}

function addToHistory(ord, mode) {
    if (!ord) return;
    scanHistory.unshift({ ord, mode, time: new Date().toLocaleTimeString('bn-BD') });
    const tbody = document.getElementById('scan-history-tbody');
    if (!tbody) return;
    tbody.innerHTML = scanHistory.slice(0, 25).map(h => `
        <tr class="hover:bg-slate-50 transition">
            <td class="p-2.5 font-mono text-slate-500">${h.time}</td>
            <td class="p-2.5 font-bold font-mono">#${h.ord.order_number || h.ord.id}</td>
            <td class="p-2.5"><span class="font-bold text-slate-800">${h.ord.customer_name}</span> <span class="font-mono text-slate-500 text-[11px] block">${h.ord.customer_phone}</span></td>
            <td class="p-2.5 text-slate-700">${h.ord.items_summary || 'পণ্য'}</td>
            <td class="p-2.5 font-mono font-black text-slate-900">৳${Number(h.ord.total_amount || 0).toLocaleString()}</td>
            <td class="p-2.5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${h.mode === 'pack' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">${h.mode === 'pack' ? 'প্যাকড' : 'রিটার্ন ইনটেক'}</span></td>
        </tr>
    `).join('');
}

document.addEventListener('DOMContentLoaded', () => {
    loadStats();
    const inp = document.getElementById('scanner-input');
    inp?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); submitCurrentScan(); }
    });
});
