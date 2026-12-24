/**
 * courier_remittance.js - Enterprise Courier Remittance & Payout Reconciliation Client Logic
 */
function escHtml(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

async function loadRemitData() {
    try {
        const res = await fetch('api_courier_remittance.php?action=summary');
        const d = await res.json();
        if (d.success && d.data) {
            document.getElementById('kpiNetDisbursed').textContent = (d.data.total_net_disbursed || 0).toLocaleString();
            document.getElementById('kpiUnsettled').textContent = (d.data.unsettled_cod_transit || 0).toLocaleString();
            document.getElementById('kpiTotalFees').textContent = (d.data.total_fees_deducted || 0).toLocaleString();
            document.getElementById('kpiDiscrepancy').textContent = d.data.discrepancy_batches || 0;
        }
        loadRemittances();
    } catch (e) {}
}

async function loadRemittances() {
    const tbody = document.getElementById('remitTbody');
    const mob = document.getElementById('remitMobileCards');
    try {
        const courier = document.getElementById('filterCourier').value;
        const res = await fetch(`api_courier_remittance.php?action=list&courier=${encodeURIComponent(courier)}`);
        const d = await res.json();
        if (!d.success || !d.remittances || d.remittances.length === 0) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-gray-400">কোনো রেমিট্যান্স ব্যাচ পাওয়া যায়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="py-6 text-center text-xs text-slate-400">কোনো রেমিট্যান্স ব্যাচ পাওয়া যায়নি।</div>';
            return;
        }
        const statusLabel = (st) => st === 'reconciled' ? 'রিকনসাইল্ড' : (st === 'discrepancy' ? 'গরমিল' : st);
        if (mob) {
            mob.innerHTML = d.remittances.map(r => {
                const fees = (parseFloat(r.delivery_fee_deducted) || 0) + (parseFloat(r.cod_fee_deducted) || 0);
                const actHtml = r.status === 'discrepancy'
                    ? `<div class="flex items-center justify-end gap-1.5 pt-1.5 border-t border-orange-100"><button type="button" onclick="copyClaimNote(${Number(r.id)})" class="px-2.5 py-1 text-[11px] font-bold bg-amber-500 text-white rounded"><i class="fa-solid fa-copy"></i> ক্লেইম</button><button type="button" onclick="markReconciled(${Number(r.id)})" class="px-2.5 py-1 text-[11px] font-bold bg-cyan-600 text-white rounded">মিটমাট</button></div>`
                    : '';
                return `<div class="p-3 rounded-xl border border-orange-100 bg-orange-50/20 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div><div class="font-mono font-bold text-slate-900">${escHtml(r.remittance_number)}</div><div class="text-[10px] text-slate-500 capitalize">${escHtml(r.courier_name)} • ${escHtml(r.disbursement_date)}</div></div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ${r.status === 'reconciled' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${escHtml(statusLabel(r.status))}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 pt-1.5 border-t border-orange-100 font-mono text-[11px]">
                        <div><span class="text-[10px] font-sans text-slate-400 block">মোট COD</span><span class="font-bold">৳${(parseFloat(r.gross_cod_collected) || 0).toLocaleString()}</span></div>
                        <div class="text-center"><span class="text-[10px] font-sans text-slate-400 block">কর্তন</span><span class="text-rose-500 font-semibold">৳${fees.toLocaleString()}</span></div>
                        <div class="text-right"><span class="text-[10px] font-sans text-slate-400 block">নেট জমা</span><span class="font-bold text-emerald-600">৳${(parseFloat(r.net_bank_disbursed) || 0).toLocaleString()}</span></div>
                    </div>
                    ${actHtml}
                </div>`;
            }).join('');
        }
        if (!tbody) return;
        tbody.innerHTML = d.remittances.map(r => `
            <tr class="hover:bg-gray-50/50">
                <td class="py-2.5 px-4 font-mono font-bold text-gray-800 whitespace-nowrap">${escHtml(r.remittance_number)}</td>
                <td class="py-2.5 px-4"><span class="capitalize font-bold text-gray-700">${escHtml(r.courier_name)}</span> <span class="text-gray-400 text-[11px] block">${escHtml(r.bank_account || '')}</span></td>
                <td class="py-2.5 px-4 text-gray-500 whitespace-nowrap">${escHtml(r.disbursement_date)}</td>
                <td class="py-2.5 px-4 font-bold text-gray-900 whitespace-nowrap">৳${(parseFloat(r.gross_cod_collected) || 0).toLocaleString()}</td>
                <td class="py-2.5 px-4 font-semibold text-rose-500 whitespace-nowrap">৳${((parseFloat(r.delivery_fee_deducted) || 0) + (parseFloat(r.cod_fee_deducted) || 0)).toLocaleString()}</td>
                <td class="py-2.5 px-4 font-bold text-emerald-600 whitespace-nowrap">৳${(parseFloat(r.net_bank_disbursed) || 0).toLocaleString()}</td>
                <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ${r.status === 'reconciled' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${escHtml(statusLabel(r.status))}</span></td>
                <td class="py-2.5 px-4 text-right whitespace-nowrap">
                    <div class="flex items-center justify-end gap-1.5">
                        ${r.status === 'discrepancy' ? `<button type="button" onclick="copyClaimNote(${Number(r.id)})" title="হোয়াটসঅ্যাপ ক্লেইম টেক্সট কপি" class="px-2 py-1 text-[11px] font-bold bg-amber-500 hover:bg-amber-600 text-white rounded shadow-sm cursor-pointer"><i class="fa-solid fa-copy"></i> ক্লেইম</button><button type="button" onclick="markReconciled(${Number(r.id)})" class="px-2 py-1 text-[11px] font-bold bg-cyan-600 hover:bg-cyan-700 text-white rounded cursor-pointer">মিটমাট</button>` : `<span class="text-gray-400 text-[10px]">✓ রিকনসাইল্ড</span>`}
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (e) {
        if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-rose-500">রেমিট্যান্স ডাটা লোড করতে সমস্যা হয়েছে।</td></tr>';
        if (mob) mob.innerHTML = '<div class="py-6 text-center text-xs text-rose-500">রেমিট্যান্স ডাটা লোড করতে সমস্যা হয়েছে।</div>';
    }
}

function calcNet() {
    const gross = parseFloat(document.getElementById('inGross').value) || 0;
    const del = parseFloat(document.getElementById('inDelFee').value) || 0;
    const cod = parseFloat(document.getElementById('inCodFee').value) || 0;
    document.getElementById('inNet').value = Math.max(0, gross - del - cod);
}

function openNewRemitModal() {
    document.getElementById('newRemitModal').classList.remove('hidden');
}

function closeNewRemitModal() {
    document.getElementById('newRemitModal').classList.add('hidden');
}

async function previewBatchAudit() {
    const ids = document.getElementById('modalConsignmentIds').value;
    const courier = document.getElementById('modalCourierName').value;
    const resBox = document.getElementById('auditPreviewResult');
    if (!ids.trim()) {
        alert('অনুগ্রহ করে অন্তত একটি কনসাইনমেন্ট আইডি লিখুন বা পেস্ট করুন।');
        return;
    }

    const fd = new FormData();
    fd.append('consignment_ids', ids);
    fd.append('courier_name', courier);

    resBox.classList.remove('hidden');
    resBox.className = 'p-2 rounded-lg text-[11px] bg-slate-100 text-slate-700';
    resBox.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ডাটাবেজের সাথে অডিট মিলানো হচ্ছে...';

    try {
        const res = await fetch('api_courier_remittance.php?action=audit_preview', { method: 'POST', body: fd });
        const d = await res.json();
        if (d.success && d.audit) {
            const a = d.audit;
            document.getElementById('inGross').value = a.expected_cod;
            document.getElementById('inParcelCount').value = a.matched_count;
            calcNet();

            let unmatchedText = a.unmatched_consignments && a.unmatched_consignments.length > 0 ? `<span class="text-rose-600 font-bold block">⚠️ অমিল আইডি (${a.unmatched_consignments.length}): ${a.unmatched_consignments.slice(0, 3).join(', ')}...</span>` : '';
            let remittedText = a.already_remitted_count > 0 ? `<span class="text-amber-600 font-bold block">⚠️ পূর্বেই রিকনসাইল করা হয়েছে: ${a.already_remitted_count} টি পার্সেল!</span>` : '';
            resBox.className = 'p-2 rounded-lg text-[11px] bg-emerald-50 border border-emerald-200 text-emerald-900';
            resBox.innerHTML = `✓ মিলেছে: <b>${a.matched_count}</b> টি পার্সেল | প্রত্যাশিত COD: <b>৳${a.expected_cod.toLocaleString()}</b>${unmatchedText}${remittedText}`;
        } else {
            resBox.className = 'p-2 rounded-lg text-[11px] bg-rose-50 text-rose-700';
            resBox.textContent = 'অডিটে কোনো রেকর্ড মেলেনি।';
        }
    } catch (e) {
        resBox.className = 'p-2 rounded-lg text-[11px] bg-rose-50 text-rose-700';
        resBox.textContent = 'অডিট প্রিভিউ ব্যর্থ হয়েছে: ' + e.message;
    }
}

async function copyClaimNote(id) {
    try {
        const res = await fetch(`api_courier_remittance.php?action=claim_note&remittance_id=${id}`);
        const d = await res.json();
        if (d.success && d.claim_note) {
            await navigator.clipboard.writeText(d.claim_note);
            alert('✓ হোয়াটসঅ্যাপ ক্লেইম নোট কপি হয়েছে!\n\n' + d.claim_note);
        } else {
            alert('ত্রুটি: ' + (d.error || 'নোট পাওয়া যায়নি'));
        }
    } catch (e) {
        alert('ত্রুটি: ' + e.message);
    }
}

async function submitNewRemit(e) {
    e.preventDefault();
    const btn = document.getElementById('remitSubBtn');
    btn.disabled = true;
    try {
        const res = await fetch('api_courier_remittance.php?action=create', { method: 'POST', body: new FormData(e.target) });
        const d = await res.json();
        alert(d.message || 'রেমিট্যান্স সংরক্ষিত হয়েছে!');
        closeNewRemitModal();
        e.target.reset(); 
        document.getElementById('auditPreviewResult').classList.add('hidden');
        loadRemitData();
    } catch (err) {
        alert('ত্রুটি: ' + err.message);
    } finally {
        btn.disabled = false;
    }
}

async function markReconciled(id) {
    if (!confirm('আপনি কি নিশ্চিত যে এই গরমিল ব্যাচটি রিকনসাইল্ড হিসেবে চিহ্নিত করবেন?')) return;
    const fd = new FormData();
    fd.append('remittance_id', id);
    await fetch('api_courier_remittance.php?action=reconcile', { method: 'POST', body: fd });
    alert('✓ ব্যাচ রিকনসাইল্ড সম্পন্ন হয়েছে!');
    loadRemitData();
}

Object.assign(window, {
    loadRemitData,
    loadRemittances,
    calcNet,
    openNewRemitModal,
    closeNewRemitModal,
    previewBatchAudit,
    copyClaimNote,
    submitNewRemit,
    markReconciled
});

document.addEventListener('DOMContentLoaded', loadRemitData);
