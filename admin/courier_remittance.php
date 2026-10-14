<?php
declare(strict_types=1);

/**
 * courier_remittance.php - Enterprise Courier Remittance & Payout Reconciliation Hub
 * Strictly enforces FAANG modular architecture & 200-300 lines limit (Global Rule 3).
 *
 * @version 2.1.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

require_once __DIR__ . '/../includes/services/courier_remittance_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
CourierRemittanceService::ensureSchema($pdo);

$pageTitle = 'কুরিয়ার রেমিট্যান্স ও ব্যাংক পেআউট লেজার';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-200 pb-5">
        <div>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-money-check-dollar text-emerald-600"></i>
                কুরিয়ার রেমিট্যান্স ও ব্যাংক পেআউট লেজার
            </h1>
            <p class="text-xs text-gray-500 mt-1 font-medium">Steadfast ও Pathao থেকে ব্যাংকে জমা হওয়া COD কালেকশন ও ডেলিভারি চার্জ রিকনসিলিয়েশন</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="courier_reconciliation.php" class="px-3.5 py-2 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-boxes-packing text-indigo-600"></i> পার্সেল অডিট হাব
            </a>
            <button onclick="openNewRemitModal()" class="px-3.5 py-2 text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-plus-circle"></i> + নতুন রেমিট্যান্স ব্যাচ
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500">মোট ব্যাংক পেআউট (Net)</div>
            <div class="text-xl font-black text-emerald-600 mt-2">৳<span id="kpiNetDisbursed">0</span></div>
            <div class="text-[10px] text-gray-400 mt-1">ব্যাংক অ্যাকাউন্টে জমাকৃত</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500">বকেয়া COD পাওনা (In-Transit)</div>
            <div class="text-xl font-black text-amber-600 mt-2">৳<span id="kpiUnsettled">0</span></div>
            <div class="text-[10px] text-gray-400 mt-1">কুরিয়ারে ডেলিভারি চলমান</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500">কুরিয়ার চার্জ ও ফি কর্তন</div>
            <div class="text-xl font-black text-rose-600 mt-2">৳<span id="kpiTotalFees">0</span></div>
            <div class="text-[10px] text-gray-400 mt-1">ডেলিভারি চার্জ ও COD ফি</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500">অমিল / ডিসক্রিপেন্সি ব্যাচ</div>
            <div class="text-xl font-black text-cyan-600 mt-2" id="kpiDiscrepancy">0</div>
            <div class="text-[10px] text-gray-400 mt-1">টাকার গরমিল শনাক্ত</div>
        </div>
    </div>

    <!-- Remittances Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-600"></i> রেমিট্যান্স স্টেটমেন্ট ও ইনভয়েস তালিকা
            </h3>
            <div class="flex items-center gap-2 text-xs">
                <select id="filterCourier" onchange="loadRemittances()" class="p-1.5 border border-gray-200 rounded-lg bg-gray-50 text-xs">
                    <option value="">সকল কুরিয়ার</option>
                    <option value="steadfast">Steadfast</option>
                    <option value="pathao">Pathao</option>
                    <option value="redx">RedX</option>
                </select>
                <button onclick="loadRemitData()" class="p-1.5 px-3 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700 font-bold"><i class="fa-solid fa-rotate"></i></button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 text-gray-500 border-b border-gray-100 text-[11px]">
                    <tr>
                        <th class="py-3 px-4">ইনভয়েস / ব্যাচ নং</th>
                        <th class="py-3 px-4">কুরিয়ার ও ব্যাংক</th>
                        <th class="py-3 px-4">তারিখ</th>
                        <th class="py-3 px-4">মোট COD (৳)</th>
                        <th class="py-3 px-4">কর্তন (৳)</th>
                        <th class="py-3 px-4">নেট ব্যাংক জমা (৳)</th>
                        <th class="py-3 px-4">স্টেটাস</th>
                        <th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="remitTbody" class="divide-y divide-gray-100">
                    <tr><td colspan="8" class="py-8 text-center text-gray-400">ডাটা লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/components/courier_remittance_modal.php'; ?>

<script>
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
    try {
        const courier = document.getElementById('filterCourier').value;
        const res = await fetch(`api_courier_remittance.php?action=list&courier=${courier}`);
        const d = await res.json();
        const tbody = document.getElementById('remitTbody');
        if (!d.success || !d.remittances || d.remittances.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="py-8 text-center text-gray-400">কোনো রেমিট্যান্স ব্যাচ পাওয়া যায়নি।</td></tr>';
            return;
        }
        tbody.innerHTML = d.remittances.map(r => `
            <tr class="hover:bg-gray-50/50">
                <td class="py-2.5 px-4 font-mono font-bold text-gray-800">${r.remittance_number}</td>
                <td class="py-2.5 px-4"><span class="capitalize font-bold text-gray-700">${r.courier_name}</span> <span class="text-gray-400 text-[11px] block">${r.bank_account || ''}</span></td>
                <td class="py-2.5 px-4 text-gray-500">${r.disbursement_date}</td>
                <td class="py-2.5 px-4 font-bold text-gray-900">৳${parseFloat(r.gross_cod_collected).toLocaleString()}</td>
                <td class="py-2.5 px-4 font-semibold text-rose-500">৳${(parseFloat(r.delivery_fee_deducted) + parseFloat(r.cod_fee_deducted)).toLocaleString()}</td>
                <td class="py-2.5 px-4 font-bold text-emerald-600">৳${parseFloat(r.net_bank_disbursed).toLocaleString()}</td>
                <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${r.status === 'reconciled' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">${r.status}</span></td>
                <td class="py-2.5 px-4 text-right flex items-center justify-end gap-1.5">
                    ${r.status === 'discrepancy' ? `
                        <button onclick="copyClaimNote(${r.id})" title="হোয়াটসঅ্যাপ ক্লেইম টেক্সট কপি" class="px-2 py-1 text-[11px] font-bold bg-amber-500 hover:bg-amber-600 text-white rounded shadow-sm">
                            <i class="fa-solid fa-copy"></i> ক্লেইম
                        </button>
                        <button onclick="markReconciled(${r.id})" class="px-2 py-1 text-[11px] font-bold bg-cyan-600 hover:bg-cyan-700 text-white rounded">মিটমাট</button>
                    ` : `<span class="text-gray-400 text-[10px]">✓ রিকনসাইল্ড</span>`}
                </td>
            </tr>
        `).join('');
    } catch (e) {}
}

function calcNet() {
    const gross = parseFloat(document.getElementById('inGross').value) || 0;
    const del = parseFloat(document.getElementById('inDelFee').value) || 0;
    const cod = parseFloat(document.getElementById('inCodFee').value) || 0;
    document.getElementById('inNet').value = Math.max(0, gross - del - cod);
}

function openNewRemitModal() { document.getElementById('newRemitModal').classList.remove('hidden'); }
function closeNewRemitModal() { document.getElementById('newRemitModal').classList.add('hidden'); }

async function previewBatchAudit() {
    const ids = document.getElementById('modalConsignmentIds').value;
    const courier = document.getElementById('modalCourierName').value;
    const resBox = document.getElementById('auditPreviewResult');
    if (!ids.trim()) { alert('অনুগ্রহ করে অন্তত একটি কনসাইনমেন্ট আইডি লিখুন বা পেস্ট করুন।'); return; }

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

            let unmatchedText = a.unmatched_consignments && a.unmatched_consignments.length > 0 
                ? `<span class="text-rose-600 font-bold block">⚠️ অমিল আইডি (${a.unmatched_consignments.length}): ${a.unmatched_consignments.slice(0, 3).join(', ')}...</span>` : '';
            let remittedText = a.already_remitted_count > 0 
                ? `<span class="text-amber-600 font-bold block">⚠️ পূর্বেই রিকনসাইল করা হয়েছে: ${a.already_remitted_count} টি পার্সেল!</span>` : '';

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
    } catch (e) { alert('ত্রুটি: ' + e.message); }
}

async function submitNewRemit(e) {
    e.preventDefault();
    const btn = document.getElementById('remitSubBtn'); btn.disabled = true;
    try {
        const res = await fetch('api_courier_remittance.php?action=create', { method: 'POST', body: new FormData(e.target) });
        const d = await res.json();
        alert(d.message || 'রেমিট্যান্স সংরক্ষিত হয়েছে!');
        closeNewRemitModal(); e.target.reset(); 
        document.getElementById('auditPreviewResult').classList.add('hidden');
        loadRemitData();
    } catch (err) { alert('ত্রুটি: ' + err.message); }
    finally { btn.disabled = false; }
}

async function markReconciled(id) {
    if (!confirm('আপনি কি নিশ্চিত যে এই গরমিল ব্যাচটি রিকনসাইল্ড হিসেবে চিহ্নিত করবেন?')) return;
    const fd = new FormData(); fd.append('remittance_id', id);
    await fetch('api_courier_remittance.php?action=reconcile', { method: 'POST', body: fd });
    alert('✓ ব্যাচ রিকনসাইল্ড সম্পন্ন হয়েছে!');
    loadRemitData();
}

window.loadRemitData = loadRemitData;
window.loadRemittances = loadRemittances;
window.calcNet = calcNet;
window.openNewRemitModal = openNewRemitModal;
window.closeNewRemitModal = closeNewRemitModal;
window.previewBatchAudit = previewBatchAudit;
window.copyClaimNote = copyClaimNote;
window.submitNewRemit = submitNewRemit;
window.markReconciled = markReconciled;

document.addEventListener('DOMContentLoaded', loadRemitData);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
