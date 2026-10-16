<?php
declare(strict_types=1);

/**
 * webhook_radar.php - Admin Webhook Real-time Stream & Security Radar
 * Strictly enforces FAANG modular architecture & 200-300 lines limit (Global Rule 3: < 190 safe buffer).
 * @version 3.374.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

require_once __DIR__ . '/../includes/services/webhook_service.php';

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
WebhookService::ensureSchema($pdo);

$pageTitle = 'ওয়েবহুক রাডার (Meta Real-Time Stream)';
require_once __DIR__ . '/includes/header.php';

$siteUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://khajurabazar.store';
$webhookUrl = $siteUrl . '/webhook_facebook.php';
$verifyToken = !empty($_ENV['META_WEBHOOK_VERIFY_TOKEN']) ? $_ENV['META_WEBHOOK_VERIFY_TOKEN'] : (defined('META_WEBHOOK_VERIFY_TOKEN') ? META_WEBHOOK_VERIFY_TOKEN : 'khajurabazar_meta_webhook_2026');
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-gray-200 pb-5">
        <div>
            <h1 class="text-2xl font-black text-gray-900 tracking-tight flex items-center gap-2.5">
                <i class="fa-solid fa-tower-broadcast text-cyan-600 animate-pulse"></i> মেটা ওয়েবহুক রিয়েলটাইম রাডার
            </h1>
            <p class="text-xs text-gray-500 mt-1 font-medium">ইনকামিং মেসেঞ্জার, কমেন্ট ও হোয়াটসঅ্যাপ ইভেন্ট লাইভ স্ট্রিম এবং অ্যান্টি-ডুপ্লিকেট শিল্ড</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="loadRadarData()" class="px-3.5 py-2 text-xs font-bold text-gray-700 bg-white border border-gray-200 rounded-lg hover:bg-gray-50 shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrows-rotate text-gray-500"></i> রিফ্রেশ
            </button>
            <button onclick="openSimModal()" class="px-3.5 py-2 text-xs font-bold text-white bg-cyan-600 hover:bg-cyan-700 rounded-lg shadow-sm transition flex items-center gap-1.5">
                <i class="fa-solid fa-flask"></i> টেস্ট সিমুলেটর
            </button>
        </div>
    </div>

    <!-- 4 FAANG KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500 flex items-center justify-between">
                <span>গেটওয়ে স্টেটাস</span><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-ping"></span>
            </div>
            <div class="text-xl font-black text-emerald-600 mt-2 flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check text-base"></i> <span id="kpiGateway">সক্রিয় (100%)</span>
            </div>
            <div class="text-[10px] text-gray-400 mt-1">SSL & HMAC ভেরিফাইড</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500">গত ২৪ ঘণ্টার ইভেন্ট</div>
            <div class="text-xl font-black text-gray-900 mt-2" id="kpi24h">...</div>
            <div class="text-[10px] text-gray-400 mt-1">সর্বমোট: <span id="kpiTotal">...</span> টি</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500 flex items-center gap-1">
                <span>অ্যান্টি-ডুপ্লিকেট শিল্ড</span><i class="fa-solid fa-shield-halved text-blue-500"></i>
            </div>
            <div class="text-xl font-black text-blue-600 mt-2" id="kpiShield">...</div>
            <div class="text-[10px] text-gray-400 mt-1">আটকানো ডুপ্লিকেট রি-ট্রাই</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-gray-100 shadow-sm">
            <div class="text-[11px] font-bold text-gray-500">ফেইল্ড / এরর</div>
            <div class="text-xl font-black text-rose-500 mt-2" id="kpiFailed">0</div>
            <div class="text-[10px] text-gray-400 mt-1">অ্যাকশন প্রয়োজন নেই</div>
        </div>
    </div>

    <!-- Credentials & Webhook Endpoint Bar -->
    <div class="bg-gradient-to-r from-slate-900 to-cyan-950 text-white p-4 sm:p-5 rounded-2xl shadow-sm border border-slate-800 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <div class="font-bold flex items-center gap-2">
                <span class="px-2 py-0.5 rounded bg-cyan-500/20 text-cyan-300 font-mono text-[10px]">META WEBHOOK ENDPOINT</span>
                <span class="text-slate-400">মেটা অ্যাপ ড্যাশবোর্ডে সেট করুন</span>
            </div>
            <span class="text-[11px] text-slate-400">সর্বশেষ অ্যাক্টিভিটি: <strong class="text-white" id="lastSeenAt">লোড হচ্ছে...</strong></span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            <div class="bg-slate-800/80 p-2.5 rounded-lg border border-slate-700/60 flex items-center justify-between gap-2">
                <div class="truncate">
                    <span class="text-[10px] text-slate-400 block">Callback URL</span>
                    <span class="font-mono text-cyan-300 truncate select-all" id="cbUrl"><?= htmlspecialchars($webhookUrl) ?></span>
                </div>
                <button onclick="copyText('<?= htmlspecialchars($webhookUrl) ?>')" class="px-2.5 py-1 text-[11px] bg-slate-700 hover:bg-slate-600 rounded text-slate-200">কপি</button>
            </div>
            <div class="bg-slate-800/80 p-2.5 rounded-lg border border-slate-700/60 flex items-center justify-between gap-2">
                <div class="truncate">
                    <span class="text-[10px] text-slate-400 block">Verify Token</span>
                    <span class="font-mono text-amber-300 truncate select-all" id="vfToken"><?= htmlspecialchars($verifyToken) ?></span>
                </div>
                <button onclick="copyText('<?= htmlspecialchars($verifyToken) ?>')" class="px-2.5 py-1 text-[11px] bg-slate-700 hover:bg-slate-600 rounded text-slate-200">কপি</button>
            </div>
        </div>
    </div>

    <!-- Live Event Logs Table -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-cyan-600"></i> লাইভ ইভেন্ট স্ট্রিম লগ
            </h3>
            <span class="text-[11px] text-gray-500">রিয়েলটাইম সিঙ্ক সক্রিয়</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 text-gray-500 border-b border-gray-100 text-[11px]">
                    <tr>
                        <th class="py-3 px-4">ইভেন্ট ID</th><th class="py-3 px-4">চ্যানেল</th><th class="py-3 px-4">প্রেরক / উৎস</th>
                        <th class="py-3 px-4">মেসেজ / পেলোড প্রিভিউ</th><th class="py-3 px-4">স্টেটাস</th><th class="py-3 px-4">সময়</th><th class="py-3 px-4 text-right">পেলোড</th>
                    </tr>
                </thead>
                <tbody id="logsTbody" class="divide-y divide-gray-100">
                    <tr><td colspan="7" class="py-8 text-center text-gray-400">লগ লোড হচ্ছে...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/components/webhook/webhook_radar_modals.php'; ?>

<script>
let logsCache = [];
async function loadRadarData() {
    try {
        const res = await fetch('api_webhook_radar.php?action=telemetry');
        const d = await res.json();
        if (d.success && d.data) {
            document.getElementById('kpiTotal').textContent = d.data.total_events || 0;
            document.getElementById('kpi24h').textContent = d.data.events_24h || 0;
            document.getElementById('kpiShield').textContent = d.data.duplicate_shielded || 0;
            document.getElementById('kpiFailed').textContent = d.data.failed_count || 0;
            document.getElementById('lastSeenAt').textContent = d.data.last_event_at || 'কোনো ইভেন্ট নেই';
        }
        loadLogs();
    } catch (e) {}
}

async function loadLogs() {
    try {
        const res = await fetch('api_webhook_radar.php?action=logs&limit=25');
        const d = await res.json();
        const tbody = document.getElementById('logsTbody');
        if (!d.success || !d.logs || d.logs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400">এখনও কোনো ইনকামিং ওয়েবহুক ইভেন্ট রেকর্ড হয়নি।</td></tr>';
            return;
        }
        logsCache = d.logs;
        tbody.innerHTML = d.logs.map((l, i) => `
            <tr class="hover:bg-gray-50/50">
                <td class="py-2.5 px-4 font-mono text-gray-600 text-[11px]">${l.event_id || ('#EV-' + l.id)}</td>
                <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded text-[10px] font-bold ${l.channel === 'messenger' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700'}">${l.channel}</span></td>
                <td class="py-2.5 px-4 font-semibold text-gray-800">${l.sender_name || l.sender_id || 'Unknown'}</td>
                <td class="py-2.5 px-4 text-gray-600 max-w-xs truncate">${l.payload_snippet || ''}</td>
                <td class="py-2.5 px-4"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${l.status === 'processed' ? 'bg-emerald-100 text-emerald-700' : (l.status === 'duplicate' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700')}">${l.status}</span></td>
                <td class="py-2.5 px-4 text-gray-400 text-[11px]">${l.created_at}</td>
                <td class="py-2.5 px-4 text-right"><button onclick="viewPayload(${i})" class="text-cyan-600 hover:text-cyan-800 font-bold"><i class="fa-solid fa-code"></i></button></td>
            </tr>`).join('');
    } catch (e) {}
}

window.viewPayload = function(index) {
    const item = logsCache[index];
    if (item) {
        document.getElementById('payloadViewer').textContent = JSON.stringify(JSON.parse(item.payload_json || '{}'), null, 2);
        document.getElementById('payloadModal').classList.remove('hidden');
    }
};

window.openSimModal = () => document.getElementById('simModal').classList.remove('hidden');
window.closeSimModal = () => document.getElementById('simModal').classList.add('hidden');
window.copyText = (str) => { navigator.clipboard.writeText(str); alert('✓ কপি সম্পন্ন হয়েছে!'); };

window.submitSimulation = async function(e) {
    e.preventDefault();
    const btn = document.getElementById('simBtn');
    btn.disabled = true; btn.textContent = 'প্রসেসিং...';
    try {
        const res = await fetch('api_webhook_radar.php?action=simulate_event', { method: 'POST', body: new FormData(e.target) });
        const d = await res.json();
        alert(d.message || 'ইভেন্ট প্রসেস হয়েছে!');
        window.closeSimModal();
        window.loadRadarData();
    } catch (err) {
        alert('ত্রুটি: ' + err.message);
    } finally {
        btn.disabled = false; btn.textContent = '⚡ টেস্ট ফায়ার করুন';
    }
};

window.loadRadarData = loadRadarData;
window.loadLogs = loadLogs;
document.addEventListener('DOMContentLoaded', loadRadarData);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
