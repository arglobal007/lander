<?php
declare(strict_types=1);

/**
 * fraud_disputes.php - Enterprise Courier Dispute Center & High-Risk Radar Hub
 * 
 * @version 3.351.0
 * Rule 3 Compliant: Modular architecture (< 220 lines safe buffer)
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

require_once __DIR__ . '/../includes/services/fraud_dispute_service.php';
require_once __DIR__ . '/../includes/services/anti_fraud_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
FraudDisputeService::ensureSchema($pdo);
AntiFraudService::ensureSchema($pdo);

$pageTitle = 'কুরিয়ার ডিসপিউট ও ফ্রড শিল্ড';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-200 pb-5">
        <div>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-shield-halved text-rose-600"></i> কুরিয়ার ডিসপিউট ও ফ্রড রাডার
            </h1>
            <p class="text-xs text-gray-500 mt-1 font-medium">ফেক ডেলিভারি অ্যাটেম্পট ক্লেইম, কুরিয়ার ক্ষতিপূরণ ট্র্যাকিং ও ফোন নম্বর ফ্রড স্কোরিং</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="fraud_manager.php" class="px-3.5 py-2 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-ban text-rose-500"></i> ব্লকলিস্ট ম্যানেজার
            </a>
            <button onclick="openNewDisputeModal()" class="px-3.5 py-2 text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-plus-circle"></i> + নতুন ডিসপিউট ক্লেইম
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">ওপেন ডিসপিউট ক্লেইম</div><div class="text-xl font-black text-amber-600 mt-2" id="kpiOpen">...</div><div class="text-[10px] text-gray-400 mt-1">তদন্তাধীন পার্সেল</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">উদ্ধারকৃত ক্লেইম টাকা</div><div class="text-xl font-black text-emerald-600 mt-2">৳<span id="kpiRecovered">0</span></div><div class="text-[10px] text-gray-400 mt-1">কুরিয়ার ক্ষতিপূরণ আদায়</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">ডিসপিউট উইন রেট</div><div class="text-xl font-black text-cyan-600 mt-2"><span id="kpiWinRate">0</span>%</div><div class="text-[10px] text-gray-400 mt-1">সফল নিষ্পত্তি হার</div></div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm"><div class="text-[11px] font-bold text-gray-500">ব্ল্যাকলিস্টেড সত্ত্বা</div><div class="text-xl font-black text-rose-600 mt-2" id="kpiBlacklist">0</div><div class="text-[10px] text-gray-400 mt-1">আইপি, ফোন ও ডিভাইস</div></div>
    </div>

    <!-- Live Customer Phone Risk Radar Tool -->
    <div class="bg-gradient-to-r from-slate-900 to-rose-950 text-white p-4 sm:p-5 rounded-2xl shadow-sm border border-slate-800 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <span class="font-bold flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-rose-500/20 text-rose-300 font-mono text-[10px]">PHONE RISK RADAR</span>
                <span>অর্ডার কনফার্ম করার আগে গ্রাহকের ফ্রড স্কোর যাচাই করুন</span>
            </span>
            <span class="text-[11px] text-slate-400">রিস্ক স্কোরিং ইঞ্জিন সক্রিয়</span>
        </div>
        <div class="flex flex-col sm:flex-row items-center gap-2">
            <input type="text" id="checkPhoneInput" placeholder="গ্রাহকের ১১ ডিজিটের মোবাইল নম্বর লিখুন (017...)" class="flex-1 w-full bg-slate-800/90 border border-slate-700 rounded-lg p-2.5 text-xs text-white focus:outline-none focus:border-rose-400 font-mono">
            <button onclick="checkPhoneRisk()" class="w-full sm:w-auto px-5 py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-lg transition flex items-center justify-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-magnifying-glass"></i> ফ্রড স্কোর চেক
            </button>
        </div>
        <div id="riskResultBox" class="hidden bg-slate-800/80 p-3 rounded-xl border border-slate-700 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span id="riskScoreBadge" class="px-2 py-0.5 rounded font-black text-xs font-mono">...</span>
                    <strong id="riskPhoneDisplay" class="font-mono text-white"></strong>
                </div>
                <p id="riskRecText" class="text-slate-300 text-[11px]"></p>
            </div>
            <button id="quickBanBtn" onclick="quickBlacklist()" class="px-3 py-1.5 bg-rose-900/60 hover:bg-rose-800 border border-rose-700 rounded text-rose-200 text-xs font-bold transition cursor-pointer">
                🚫 নম্বরটি ব্ল্যাকলিস্ট করুন
            </button>
        </div>
    </div>

    <!-- Disputes Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-rose-600"></i> কুরিয়ার ডিসপিউট ও ক্লেইম তালিকা
            </h3>
            <div class="flex items-center gap-2 text-xs">
                <select id="filterStatus" onchange="loadDisputes()" class="p-1.5 border border-gray-200 rounded-lg bg-gray-50 text-xs">
                    <option value="">সকল স্ট্যাটাস</option>
                    <option value="open">ওপেন (Open)</option>
                    <option value="under_review">তদন্তাধীন (Under Review)</option>
                    <option value="resolved_won">জয়ী ক্লেইম (Won)</option>
                    <option value="resolved_lost">বাতিল (Lost)</option>
                </select>
                <button onclick="loadDisputes()" class="p-1.5 px-3 bg-gray-100 hover:bg-gray-200 rounded-lg text-gray-700 font-bold cursor-pointer"><i class="fa-solid fa-rotate"></i></button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 text-gray-500 border-b border-gray-100 text-[11px]">
                    <tr>
                        <th class="py-3 px-4">অর্ডার নং</th><th class="py-3 px-4">কুরিয়ার ও ট্র্যাকিং</th><th class="py-3 px-4">ডিসপিউট টাইপ</th>
                        <th class="py-3 px-4">ক্লেইম টাকা</th><th class="py-3 px-4">উদ্ধার টাকা</th><th class="py-3 px-4">স্টেটাস</th><th class="py-3 px-4 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="disputesTbody" class="divide-y divide-gray-100">
                    <tr><td colspan="7" class="py-8 text-center text-gray-400">ডিসপিউট ডাটা লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: New Dispute -->
<div id="newDisputeModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full p-5 space-y-3 shadow-xl">
        <div class="flex items-center justify-between border-b pb-2">
            <h3 class="font-bold text-gray-900 text-sm">নতুন কুরিয়ার ডিসপিউট দায়ের</h3>
            <button onclick="closeNewDisputeModal()" class="text-gray-400 hover:text-gray-600 cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="disputeForm" onsubmit="submitNewDispute(event)" class="space-y-2.5 text-xs">
            <div><label class="font-bold text-gray-700 block mb-0.5">অর্ডার নাম্বার (#AR-XXXXX)</label><input type="text" name="order_number" required placeholder="AR-10943" class="w-full p-2 border border-gray-200 rounded-lg font-mono"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="font-bold text-gray-700 block mb-0.5">কুরিয়ার</label><select name="courier_name" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50"><option value="steadfast">Steadfast</option><option value="pathao">Pathao</option><option value="redx">RedX</option></select></div>
                <div><label class="font-bold text-gray-700 block mb-0.5">ট্র্যাকিং কোড</label><input type="text" name="tracking_code" placeholder="TRK12345" class="w-full p-2 border border-gray-200 rounded-lg font-mono"></div>
            </div>
            <div><label class="font-bold text-gray-700 block mb-0.5">ডিসপিউট টাইপ</label><select name="dispute_type" class="w-full p-2 border border-gray-200 rounded-lg bg-gray-50"><option value="fake_attempt">ভুয়া অ্যাটেম্পট (রাইডার কল দেয়নি)</option><option value="damaged">ক্ষতিগ্রস্ত পার্সেল (Damaged Goods)</option><option value="lost">হারিয়ে যাওয়া পার্সেল (Lost Parcel)</option><option value="cod_shortage">COD টাকার ঘাটতি (Shortage)</option></select></div>
            <div><label class="font-bold text-gray-700 block mb-0.5">ক্লেইমকৃত টাকার পরিমাণ (৳)</label><input type="number" step="0.01" name="claim_amount" required placeholder="1250" class="w-full p-2 border border-gray-200 rounded-lg"></div>
            <div><label class="font-bold text-gray-700 block mb-0.5">বিবরণ ও প্রমাণ নোট</label><textarea name="dispute_notes" rows="2" placeholder="কাস্টমারের সাথে কথা হয়েছে, রাইডার কল না দিয়ে ক্যান্সেল করেছে..." class="w-full p-2 border border-gray-200 rounded-lg"></textarea></div>
            <button type="submit" id="disputeSubBtn" class="w-full py-2.5 font-bold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-sm cursor-pointer">সাবমিট করুন</button>
        </form>
    </div>
</div>

<script>
let lastCheckedPhone = '';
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
    try {
        const st = document.getElementById('filterStatus').value;
        const res = await fetch(`api_fraud_disputes.php?action=list&status=${st}`);
        const d = await res.json();
        const tbody = document.getElementById('disputesTbody');
        if (!d?.success || !d.disputes?.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400">কোনো ডিসপিউট ক্লেইম পাওয়া যায়নি।</td></tr>';
            return;
        }
        tbody.innerHTML = d.disputes.map(r => `
            <tr class="hover:bg-gray-50/50">
                <td class="py-2.5 px-4 font-mono font-bold text-gray-800">#${r.order_number}</td>
                <td class="py-2.5 px-4"><span class="capitalize font-bold text-gray-700">${r.courier_name}</span> <span class="font-mono text-gray-400 text-[11px] block">${r.tracking_code || 'N/A'}</span></td>
                <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">${r.dispute_type}</span></td>
                <td class="py-2.5 px-4 font-bold text-gray-900">৳${parseFloat(r.claim_amount).toLocaleString()}</td>
                <td class="py-2.5 px-4 font-bold text-emerald-600">৳${parseFloat(r.settlement_amount).toLocaleString()}</td>
                <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${r.status === 'resolved_won' ? 'bg-emerald-100 text-emerald-800' : (r.status === 'open' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700')}">${r.status}</span></td>
                <td class="py-2.5 px-4 text-right">
                    ${r.status === 'open' ? `<button onclick="resolveDisputePrompt(${r.id}, ${r.claim_amount})" class="px-2.5 py-1 text-[11px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded cursor-pointer">উদ্ধার নিষ্পন্ন</button>` : `<span class="text-gray-400 text-[10px]">সম্পন্ন</span>`}
                </td>
            </tr>`).join('');
    } catch (e) {}
}

async function checkPhoneRisk() {
    const phone = document.getElementById('checkPhoneInput').value.trim(); if (!phone) return alert('ফোন নম্বর লিখুন');
    try {
        const res = await fetch(`api_fraud_disputes.php?action=check_risk&phone=${encodeURIComponent(phone)}`);
        const d = await res.json();
        if (d?.success && d.data) {
            lastCheckedPhone = d.data.phone; document.getElementById('riskResultBox').classList.remove('hidden');
            document.getElementById('riskPhoneDisplay').textContent = d.data.phone; document.getElementById('riskRecText').textContent = d.data.recommendation;
            const badge = document.getElementById('riskScoreBadge'); badge.textContent = `স্কোর: ${d.data.risk_score}/100`;
            badge.className = `px-2 py-0.5 rounded font-black text-xs font-mono ${d.data.risk_level === 'high' || d.data.is_blacklisted ? 'bg-rose-500 text-white' : (d.data.risk_level === 'medium' ? 'bg-amber-500 text-slate-900' : 'bg-emerald-500 text-white')}`;
        }
    } catch (e) { alert('যাচাই ব্যর্থ হয়েছে'); }
}

async function quickBlacklist() {
    if (!lastCheckedPhone || !confirm(`${lastCheckedPhone} নম্বরটি ব্ল্যাকলিস্ট করবেন?`)) return;
    const fd = new FormData(); fd.append('type', 'phone'); fd.append('value', lastCheckedPhone); fd.append('reason', 'হাই-রিস্ক ফেক রিটার্ন বা ফ্রড');
    await fetch('api_fraud_disputes.php?action=add_blacklist', { method: 'POST', body: fd });
    alert('✓ নম্বরটি ব্ল্যাকলিস্টে যুক্ত হয়েছে!'); checkPhoneRisk(); loadDisputeData();
}
async function resolveDisputePrompt(id, claimAmt) {
    const amt = prompt('উদ্ধারকৃত নিষ্পত্তিকৃত টাকা লিখুন (৳):', claimAmt); if (amt === null) return;
    const fd = new FormData(); fd.append('dispute_id', id); fd.append('status', 'resolved_won'); fd.append('settlement_amount', amt);
    await fetch('api_fraud_disputes.php?action=update_status', { method: 'POST', body: fd });
    alert('✓ ডিসপিউট সফলভাবে নিষ্পন্ন হয়েছে!'); loadDisputeData();
}
function openNewDisputeModal() { document.getElementById('newDisputeModal').classList.remove('hidden'); }
function closeNewDisputeModal() { document.getElementById('newDisputeModal').classList.add('hidden'); }
async function submitNewDispute(e) {
    e.preventDefault(); const btn = document.getElementById('disputeSubBtn'); btn.disabled = true;
    try {
        const res = await fetch('api_fraud_disputes.php?action=create', { method: 'POST', body: new FormData(e.target) });
        const d = await res.json(); alert(d.message || 'ডিসপিউট সাবমিট হয়েছে!'); closeNewDisputeModal(); e.target.reset(); loadDisputeData();
    } catch (err) { alert('ত্রুটি: ' + err.message); } finally { btn.disabled = false; }
}

Object.assign(window, { loadDisputeData, loadDisputes, checkPhoneRisk, quickBlacklist, resolveDisputePrompt, openNewDisputeModal, closeNewDisputeModal, submitNewDispute });
document.addEventListener('DOMContentLoaded', loadDisputeData);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
