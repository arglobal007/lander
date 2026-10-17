/**
 * Sector 5: Duplicate Circuit Breaker & Courier Dispute Client Engine
 * Strictly < 200 lines (FAANG modular rule).
 */
const DuplicatesDesk = (() => {
    let activeTab = 'duplicates';
    let pairs = [];
    let disputes = [];

    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');

    async function reload() {
        if (activeTab === 'duplicates') await loadDuplicates();
        else await loadDisputes();
    }

    async function loadDuplicates() {
        const cont = document.getElementById('duplicate-pairs-container');
        if (cont) cont.innerHTML = '<div class="p-8 text-center text-slate-400 font-medium"><i class="fa-solid fa-spinner fa-spin mr-2"></i>ডুপ্লিকেট স্ক্যান হচ্ছে...</div>';
        try {
            const res = await fetch('api_duplicates.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list_duplicates' })
            });
            const data = await res.json();
            pairs = data.pairs || [];
            const cnt = document.getElementById('dup-pairs-count');
            if (cnt) cnt.textContent = pairs.length;
            renderPairs();
        } catch (e) {
            if (cont) cont.innerHTML = `<div class="p-6 text-center text-rose-600 font-bold">${esc(e.message)}</div>`;
        }
    }

    function renderPairs() {
        const cont = document.getElementById('duplicate-pairs-container');
        if (!cont) return;
        if (!pairs.length) {
            cont.innerHTML = '<div class="p-12 text-center text-emerald-700 bg-emerald-50 rounded-2xl border border-emerald-200 font-bold">🎉 অসাধারণ! ডাটাবেজে কোনো আন-রিভিউড ডুপ্লিকেট অর্ডার পাওয়া যায়নি। সকল অর্ডার নিরাপদ।</div>';
            return;
        }

        cont.innerHTML = pairs.map((pair) => {
            const o = pair.original, d = pair.duplicate;
            return `
            <div class="rounded-2xl border-2 border-amber-300 bg-amber-50/20 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-200 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-full bg-amber-500 text-white text-xs font-black">⚠️ ডুপ্লিকেট শনাক্ত</span>
                        <span class="font-mono font-bold text-slate-900">${esc(pair.phone)}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="DuplicatesDesk.resolve(${Number(d.id)}, 'cancel_duplicate')" class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition"><i class="fa-solid fa-ban mr-1"></i> ডুপ্লিকেট #${esc(d.order_number || d.id)} বাতিল করুন</button>
                        <button type="button" onclick="DuplicatesDesk.resolve(${Number(d.id)}, 'confirm_both')" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition"><i class="fa-solid fa-check mr-1"></i> উভয়ই কনফার্ম করুন</button>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="p-3.5 rounded-xl bg-white border border-slate-200 space-y-1.5">
                        <div class="flex items-center justify-between font-bold text-slate-500 border-b pb-1">
                            <span>📌 মূল পূর্বের অর্ডার (#${esc(o.order_number || o.id)})</span>
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 uppercase">${esc(o.status)}</span>
                        </div>
                        <div class="font-extrabold text-slate-900 text-sm">${esc(o.customer_name)}</div>
                        <div class="text-slate-600">${esc(o.shipping_address || 'ঠিকানা নেই')}</div>
                        <div class="font-medium text-slate-800 bg-slate-50 p-2 rounded-lg">${esc(o.items_summary || 'পণ্য')}</div>
                        <div class="flex justify-between font-black text-slate-900 pt-1"><span>অ্যামাউন্ট: ৳${fmt(o.total_amount)}</span><span class="text-[11px] text-slate-400 font-normal">${esc(o.order_date)}</span></div>
                    </div>
                    <div class="p-3.5 rounded-xl bg-amber-50/60 border border-amber-200 space-y-1.5">
                        <div class="flex items-center justify-between font-bold text-amber-800 border-b border-amber-200 pb-1">
                            <span>⚡ নতুন ডুপ্লিকেট অর্ডার (#${esc(d.order_number || d.id)})</span>
                            <span class="px-2 py-0.5 rounded bg-amber-200 text-amber-900 uppercase font-bold">${esc(d.status)}</span>
                        </div>
                        <div class="font-extrabold text-slate-900 text-sm">${esc(d.customer_name)}</div>
                        <div class="text-slate-600">${esc(d.shipping_address || 'ঠিকানা নেই')}</div>
                        <div class="font-medium text-slate-800 bg-white p-2 rounded-lg border border-amber-100">${esc(d.items_summary || 'পণ্য')}</div>
                        <div class="flex justify-between font-black text-slate-900 pt-1"><span>অ্যামাউন্ট: ৳${fmt(d.total_amount)}</span><span class="text-[11px] text-slate-400 font-normal">${esc(d.order_date)}</span></div>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    async function resolve(dupId, action) {
        const msg = action === 'cancel_duplicate' ? `ডুপ্লিকেট অর্ডার #${dupId} বাতিল করতে চান?` : `অর্ডার #${dupId} নিশ্চিতভাবে কনফার্ম করবেন?`;
        if (!confirm(msg)) return;
        try {
            const res = await fetch('api_duplicates.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'resolve_duplicate', duplicate_order_id: dupId, resolve_action: action })
            });
            const data = await res.json();
            alert(data.message || 'সম্পন্ন');
            reload();
        } catch (e) {
            alert('Error: ' + e.message);
        }
    }

    async function loadDisputes() {
        const tbody = document.getElementById('disputes-tbody');
        if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="p-6 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>লোড হচ্ছে...</td></tr>';
        try {
            const res = await fetch('api_duplicates.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list_disputes' })
            });
            const data = await res.json();
            disputes = data.disputes || [];
            renderDisputes();
        } catch (e) {
            if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-4 text-center text-rose-600">${esc(e.message)}</td></tr>`;
        }
    }

    function renderDisputes() {
        const tbody = document.getElementById('disputes-tbody');
        if (!tbody) return;
        if (!disputes.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="p-6 text-center text-slate-400 font-medium">কোনো কুরিয়ার অভিযোগ নেই।</td></tr>';
            return;
        }
        tbody.innerHTML = disputes.map((d) => `
            <tr>
                <td class="p-3 text-slate-500">${esc(d.created_at)}</td>
                <td class="p-3 font-mono font-bold text-indigo-700">${esc(d.consignment_id || d.order_number || '-')}</td>
                <td class="p-3 uppercase font-bold text-slate-700">${esc(d.provider)}</td>
                <td class="p-3 font-bold text-rose-700">${esc(d.kind)}</td>
                <td class="p-3 font-black">৳${fmt(d.amount)}</td>
                <td class="p-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold uppercase">${esc(d.status)}</span></td>
                <td class="p-3 text-slate-600 max-w-xs truncate">${esc(d.note || '-')}</td>
                <td class="p-3 text-right"><button type="button" onclick="DuplicatesDesk.updateDispute(${Number(d.id)}, 'resolved')" class="px-2 py-1 rounded bg-emerald-600 text-white font-bold text-xs">নিষ্পত্তি</button></td>
            </tr>`).join('');
    }

    function switchTab(tab) {
        activeTab = tab;
        const btnDup = document.getElementById('tab-btn-duplicates');
        const btnDisp = document.getElementById('tab-btn-disputes');
        const pnlDup = document.getElementById('panel-duplicates');
        const pnlDisp = document.getElementById('panel-disputes');
        const btnNew = document.getElementById('btn-new-dispute');

        const isDup = tab === 'duplicates';
        if (btnDup) btnDup.className = `px-4 py-2 rounded-xl text-xs font-bold transition shadow-sm ${isDup ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}`;
        if (btnDisp) btnDisp.className = `px-4 py-2 rounded-xl text-xs font-bold transition shadow-sm ${!isDup ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}`;
        if (pnlDup) pnlDup.classList.toggle('hidden', !isDup);
        if (pnlDisp) pnlDisp.classList.toggle('hidden', isDup);
        if (btnNew) btnNew.classList.toggle('hidden', isDup);
        reload();
    }

    const openNewDisputeModal = () => document.getElementById('new-dispute-modal')?.classList.remove('hidden');
    const closeNewDisputeModal = () => document.getElementById('new-dispute-modal')?.classList.add('hidden');

    async function submitDispute() {
        const dispute = {
            consignment_id: document.getElementById('disp-cid')?.value.trim(),
            provider: document.getElementById('disp-provider')?.value,
            kind: document.getElementById('disp-kind')?.value,
            amount: Number(document.getElementById('disp-amount')?.value || 0),
            note: document.getElementById('disp-note')?.value.trim()
        };
        try {
            const res = await fetch('api_duplicates.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'create_dispute', dispute })
            });
            const data = await res.json();
            alert(data.message || 'রেকর্ড হয়েছে');
            closeNewDisputeModal();
            reload();
        } catch (e) { alert('Error: ' + e.message); }
    }

    async function updateDispute(id, status) {
        const note = prompt('নিষ্পত্তি সংক্রান্ত কোনো মন্তব্য লিখুন:', 'সমাধান হয়েছে');
        if (note === null) return;
        try {
            const res = await fetch('api_duplicates.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_dispute', id, status, note })
            });
            const data = await res.json();
            alert(data.message || 'আপডেট সম্পন্ন');
            reload();
        } catch (e) { alert('Error: ' + e.message); }
    }

    document.addEventListener('DOMContentLoaded', reload);
    return { reload, switchTab, resolve, openNewDisputeModal, closeNewDisputeModal, submitDispute, updateDispute };
})();
