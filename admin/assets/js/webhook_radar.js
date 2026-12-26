/**
 * Webhook Radar Real-Time Client Controller
 * @version 1.0.0
 */
var logsCache = [];

async function loadRadarData() {
    try {
        const res = await fetch('api_webhook_radar.php?action=telemetry');
        const d = await res.json();
        if (d.success && d.data) {
            const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
            setTxt('kpiTotal', d.data.total_events || 0);
            setTxt('kpi24h', d.data.events_24h || 0);
            setTxt('kpiShield', d.data.duplicate_shielded || 0);
            setTxt('kpiFailed', d.data.failed_count || 0);
            setTxt('lastSeenAt', d.data.last_event_at || 'কোনো ইভেন্ট নেই');
        }
        loadLogs();
    } catch (e) {}
}

async function loadLogs() {
    try {
        const res = await fetch('api_webhook_radar.php?action=logs&limit=25');
        const d = await res.json();
        const tbody = document.getElementById('logsTbody');
        const mob = document.getElementById('webhookLogsMobile');
        if (!tbody && !mob) return;
        if (!d.success || !d.logs || d.logs.length === 0) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400">এখনও কোনো ইনকামিং ওয়েবহুক ইভেন্ট রেকর্ড হয়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="py-6 text-center text-gray-400 text-xs">এখনও কোনো ইনকামিং ওয়েবহুক ইভেন্ট রেকর্ড হয়নি।</div>';
            return;
        }
        logsCache = d.logs;
        if (mob) {
            mob.innerHTML = d.logs.map((l, i) => `<div class="p-3 rounded-xl border border-gray-200 bg-white space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-gray-800 truncate">${l.sender_name || l.sender_id || 'Unknown'}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 ${l.status === 'processed' ? 'bg-emerald-100 text-emerald-700' : (l.status === 'duplicate' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700')}">${l.status}</span>
                </div>
                <div class="text-[11px] text-gray-600 truncate">${l.payload_snippet || ''}</div>
                <div class="flex items-center justify-between text-[10px] text-gray-400">
                    <span>${l.channel} • ${l.created_at}</span>
                    <button onclick="viewPayload(${i})" class="text-cyan-600 font-bold"><i class="fa-solid fa-code mr-1"></i>পেলোড</button>
                </div>
            </div>`).join('');
        }
        if (!tbody) return;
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
        const viewer = document.getElementById('payloadViewer');
        if (viewer) viewer.textContent = JSON.stringify(JSON.parse(item.payload_json || '{}'), null, 2);
        document.getElementById('payloadModal')?.classList.remove('hidden');
    }
};

window.openSimModal = () => document.getElementById('simModal')?.classList.remove('hidden');
window.closeSimModal = () => document.getElementById('simModal')?.classList.add('hidden');
window.copyText = (str) => {
    navigator.clipboard.writeText(str);
    alert('✓ কপি সম্পন্ন হয়েছে!');
};

window.submitSimulation = async function(e) {
    e.preventDefault();
    const btn = document.getElementById('simBtn');
    if (btn) { btn.disabled = true; btn.textContent = 'প্রসেসিং...'; }
    try {
        const res = await fetch('api_webhook_radar.php?action=simulate_event', { method: 'POST', body: new FormData(e.target) });
        const d = await res.json();
        alert(d.message || 'ইভেন্ট প্রসেস হয়েছে!');
        window.closeSimModal();
        window.loadRadarData();
    } catch (err) {
        alert('ত্রুটি: ' + err.message);
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = '⚡ টেস্ট ফায়ার করুন'; }
    }
};

window.loadRadarData = loadRadarData;
window.loadLogs = loadLogs;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadRadarData);
} else {
    loadRadarData();
}
