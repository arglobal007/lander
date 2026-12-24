/**
 * fraud_disputes.js - Enterprise Courier Dispute Center & High-Risk Radar Hub Client Logic
 */
let lastCheckedPhone = '';

function escHtml(v) {
    return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

const DISPUTE_TYPE_LABELS = {
    fake_attempt: 'ভুয়া অ্যাটেম্পট',
    damaged: 'ক্ষতিগ্রস্ত পার্সেল',
    lost: 'হারিয়ে যাওয়া পার্সেল',
    wrong_return: 'ভুল রিটার্ন',
    cod_shortage: 'COD ঘাটতি'
};

const DISPUTE_STATUS_MAP = {
    open: { label: 'ওপেন', cls: 'bg-amber-100 text-amber-800' },
    under_review: { label: 'তদন্তাধীন', cls: 'bg-sky-100 text-sky-800' },
    resolved_won: { label: 'জয়ী ক্লেইম', cls: 'bg-emerald-100 text-emerald-800' },
    resolved_lost: { label: 'বাতিল', cls: 'bg-rose-100 text-rose-800' },
    cancelled: { label: 'বাতিল', cls: 'bg-gray-100 text-gray-700' }
};

async function loadDisputeData() {
    try {
        const res = await fetch('api_fraud_disputes.php?action=summary');
        const d = await res.json();
        if (d?.success && d.data) {
            document.getElementById('kpiOpen').textContent = d.data.open_disputes || 0;
            document.getElementById('kpiRecovered').textContent = (d.data.total_recovered_amount || 0).toLocaleString();
            document.getElementById('kpiWinRate').textContent = d.data.win_rate || 0;
            document.getElementById('kpiBlacklist').textContent = d.data.total_blacklisted || 0;
        }
        loadDisputes();
    } catch (e) {}
}

async function loadDisputes() {
    const tbody = document.getElementById('disputesTbody');
    const mob = document.getElementById('disputesMobileList');
    try {
        const st = document.getElementById('filterStatus').value;
        const res = await fetch(`api_fraud_disputes.php?action=list&status=${encodeURIComponent(st)}`);
        const d = await res.json();
        if (!d?.success || !d.disputes?.length) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400">কোনো ডিসপিউট ক্লেইম পাওয়া যায়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="py-8 text-center text-xs text-gray-400">কোনো ডিসপিউট ক্লেইম পাওয়া যায়নি।</div>';
            return;
        }
        if (tbody) {
            tbody.innerHTML = d.disputes.map(r => {
                const stInfo = DISPUTE_STATUS_MAP[r.status] || { label: r.status, cls: 'bg-gray-100 text-gray-700' };
                const typeLabel = DISPUTE_TYPE_LABELS[r.dispute_type] || r.dispute_type;
                return `
                <tr class="hover:bg-gray-50/50">
                    <td class="py-2.5 px-4 font-mono font-bold text-gray-800 whitespace-nowrap">#${escHtml(r.order_number)}</td>
                    <td class="py-2.5 px-4"><span class="capitalize font-bold text-gray-700">${escHtml(r.courier_name)}</span> <span class="font-mono text-gray-400 text-[11px] block">${escHtml(r.tracking_code || 'N/A')}</span></td>
                    <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 whitespace-nowrap">${escHtml(typeLabel)}</span></td>
                    <td class="py-2.5 px-4 font-bold text-gray-900 whitespace-nowrap">৳${(parseFloat(r.claim_amount) || 0).toLocaleString()}</td>
                    <td class="py-2.5 px-4 font-bold text-emerald-600 whitespace-nowrap">৳${(parseFloat(r.settlement_amount) || 0).toLocaleString()}</td>
                    <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ${stInfo.cls}">${escHtml(stInfo.label)}</span></td>
                    <td class="py-2.5 px-4 text-right whitespace-nowrap">
                        ${r.status === 'open' ? `<button type="button" onclick="resolveDisputePrompt(${Number(r.id)}, ${Number(r.claim_amount) || 0})" class="px-2.5 py-1 text-[11px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded cursor-pointer">উদ্ধার নিষ্পন্ন</button>` : `<span class="text-gray-400 text-[10px]">সম্পন্ন</span>`}
                    </td>
                </tr>`;
            }).join('');
        }
        if (mob) {
            mob.innerHTML = d.disputes.map(r => {
                const stInfo = DISPUTE_STATUS_MAP[r.status] || { label: r.status, cls: 'bg-gray-100 text-gray-700' };
                const typeLabel = DISPUTE_TYPE_LABELS[r.dispute_type] || r.dispute_type;
                return `
                <div class="p-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono font-bold text-gray-900">#${escHtml(r.order_number)}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${stInfo.cls}">${escHtml(stInfo.label)}</span>
                    </div>
                    <div class="flex items-center justify-between text-gray-600">
                        <span class="capitalize font-semibold">${escHtml(r.courier_name)} · ${escHtml(r.tracking_code || 'N/A')}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">${escHtml(typeLabel)}</span>
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <div><span class="text-gray-500">ক্লেইম:</span> <strong class="text-gray-900">৳${(parseFloat(r.claim_amount) || 0).toLocaleString()}</strong> · <span class="text-emerald-600 font-bold">উদ্ধার: ৳${(parseFloat(r.settlement_amount) || 0).toLocaleString()}</span></div>
                        ${r.status === 'open' ? `<button type="button" onclick="resolveDisputePrompt(${Number(r.id)}, ${Number(r.claim_amount) || 0})" class="px-2.5 py-1 text-[11px] font-bold bg-emerald-600 text-white rounded">নিষ্পন্ন</button>` : ''}
                    </div>
                </div>`;
            }).join('');
        }
    } catch (e) {
        if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-rose-500">ডিসপিউট লোড করতে সমস্যা হয়েছে।</td></tr>';
        if (mob) mob.innerHTML = '<div class="py-8 text-center text-xs text-rose-500">ডিসপিউট লোড করতে সমস্যা হয়েছে।</div>';
    }
}

async function checkPhoneRisk() {
    const phone = document.getElementById('checkPhoneInput').value.trim();
    if (!phone) return alert('ফোন নম্বর লিখুন');
    try {
        const res = await fetch(`api_fraud_disputes.php?action=check_risk&phone=${encodeURIComponent(phone)}`);
        const d = await res.json();
        if (d?.success && d.data) {
            lastCheckedPhone = d.data.phone;
            document.getElementById('riskResultBox').classList.remove('hidden');
            document.getElementById('riskPhoneDisplay').textContent = d.data.phone;
            document.getElementById('riskRecText').textContent = d.data.recommendation;
            const badge = document.getElementById('riskScoreBadge');
            badge.textContent = `স্কোর: ${d.data.risk_score}/100`;
            badge.className = `px-2 py-0.5 rounded font-black text-xs font-mono ${d.data.risk_level === 'high' || d.data.is_blacklisted ? 'bg-rose-500 text-white' : (d.data.risk_level === 'medium' ? 'bg-amber-500 text-slate-900' : 'bg-emerald-500 text-white')}`;
        }
    } catch (e) {
        alert('যাচাই ব্যর্থ হয়েছে');
    }
}

async function quickBlacklist() {
    if (!lastCheckedPhone || !confirm(`${lastCheckedPhone} নম্বরটি ব্ল্যাকলিস্ট করবেন?`)) return;
    const fd = new FormData();
    fd.append('type', 'phone');
    fd.append('value', lastCheckedPhone);
    fd.append('reason', 'হাই-রিস্ক ফেক রিটার্ন বা ফ্রড');
    await fetch('api_fraud_disputes.php?action=add_blacklist', { method: 'POST', body: fd });
    alert('✓ নম্বরটি ব্ল্যাকলিস্টে যুক্ত হয়েছে!');
    checkPhoneRisk();
    loadDisputeData();
}

async function resolveDisputePrompt(id, claimAmt) {
    const amt = prompt('উদ্ধারকৃত নিষ্পত্তিকৃত টাকা লিখুন (৳):', claimAmt);
    if (amt === null) return;
    const fd = new FormData();
    fd.append('dispute_id', id);
    fd.append('status', 'resolved_won');
    fd.append('settlement_amount', amt);
    await fetch('api_fraud_disputes.php?action=update_status', { method: 'POST', body: fd });
    alert('✓ ডিসপিউট সফলভাবে নিষ্পন্ন হয়েছে!');
    loadDisputeData();
}

function openNewDisputeModal() {
    document.getElementById('newDisputeModal').classList.remove('hidden');
}

function closeNewDisputeModal() {
    document.getElementById('newDisputeModal').classList.add('hidden');
}

async function submitNewDispute(e) {
    e.preventDefault();
    const btn = document.getElementById('disputeSubBtn');
    btn.disabled = true;
    try {
        const res = await fetch('api_fraud_disputes.php?action=create', { method: 'POST', body: new FormData(e.target) });
        const d = await res.json();
        alert(d.message || 'ডিসপিউট সাবমিট হয়েছে!');
        closeNewDisputeModal();
        e.target.reset();
        loadDisputeData();
    } catch (err) {
        alert('ত্রুটি: ' + err.message);
    } finally {
        btn.disabled = false;
    }
}

Object.assign(window, {
    loadDisputeData,
    loadDisputes,
    checkPhoneRisk,
    quickBlacklist,
    resolveDisputePrompt,
    openNewDisputeModal,
    closeNewDisputeModal,
    submitNewDispute
});

document.addEventListener('DOMContentLoaded', loadDisputeData);
