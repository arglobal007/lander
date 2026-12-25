/**
 * ai_telemetry_manager.js - Front-controller for AI Token Telemetry & Caching Desk
 * Strict Line Limit: strictly < 220 lines (FAANG Modular Rule 3)
 * @version 1.7.0 (SemVer 2.0.0)
 */

var AiTelemetryManager = {
    logs: [],
    searchTimer: null,

    init() {
        this.fetchMetrics();
        this.fetchLogs();
    },

    async fetchMetrics() {
        try {
            const res = await fetch('api_ai_telemetry.php?action=get_metrics');
            const data = await res.json();
            if (!data.success) return;
            const m = data.metrics || {};
            document.getElementById('kpiTotalTokens').textContent = Number(m.total_tokens || 0).toLocaleString();
            document.getElementById('kpiCacheHitRate').textContent = (m.cache_hit_rate || 0) + '%';
            document.getElementById('kpiSavedAmount').textContent = '৳' + (m.saved_cost_bdt || 0);
            document.getElementById('kpiAvgLatency').textContent = (m.avg_latency_ms || 0) + ' ms';
        } catch (err) {
            console.error('[AiTelemetryManager] fetchMetrics failed:', err);
        }
    },

    async fetchLogs(search = '') {
        try {
            const res = await fetch('api_ai_telemetry.php?action=get_logs&search=' + encodeURIComponent(search));
            const data = await res.json();
            if (!data.success) return;
            this.logs = data.logs || [];
            document.getElementById('logsCountBadge').textContent = this.logs.length + ' টি কল';
            this.renderLogs(this.logs);
        } catch (err) {
            console.error('[AiTelemetryManager] fetchLogs failed:', err);
        }
    },

    renderLogs(list) {
        const tbody = document.getElementById('telemetryTableBody');
        const mob = document.getElementById('telemetryMobileCards');
        if (!tbody && !mob) return;
        if (!list || list.length === 0) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400">কোনো এআই টেলিমেট্রি লগ পাওয়া যায়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-6 text-center text-slate-400 text-xs">কোনো এআই টেলিমেট্রি লগ পাওয়া যায়নি।</div>';
            return;
        }
        if (mob) {
            mob.innerHTML = list.map(item => {
                const isHit = parseInt(item.is_cache_hit, 10) === 1 || parseInt(item.cached_tokens, 10) > 0;
                const cacheBadge = isHit
                    ? '<span class="px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 text-[10px]">ক্যাশ হিট</span>'
                    : '<span class="px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-600 text-[10px]">ফুল এপিআই</span>';
                return `<div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><strong class="text-slate-900 block font-mono truncate">${this.escape(item.model_name)}</strong><span class="px-2 py-0.5 rounded bg-teal-50 text-teal-700 font-bold text-[10px] inline-block mt-0.5">${this.escape(item.caller_module)}</span></div>
                        ${cacheBadge}
                    </div>
                    <div class="grid grid-cols-3 gap-2 py-2 px-2 bg-slate-50 rounded-lg border border-slate-100 text-center font-mono">
                        <div><span class="text-[10px] text-slate-400 font-sans block">ইনপুট</span><strong>${Number(item.prompt_tokens || 0).toLocaleString()}</strong></div>
                        <div><span class="text-[10px] text-slate-400 font-sans block">আউটপুট</span><strong>${Number(item.completion_tokens || 0).toLocaleString()}</strong></div>
                        <div><span class="text-[10px] text-emerald-600 font-sans block">ক্যাশড</span><strong class="text-emerald-700">${Number(item.cached_tokens || 0).toLocaleString()}</strong></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px] font-mono text-slate-500"><span>${item.latency_ms || 0} ms</span><strong class="text-slate-900">$${parseFloat(item.cost_usd || 0).toFixed(6)}</strong></div>
                </div>`;
            }).join('');
        }
        if (!tbody) return;

        tbody.innerHTML = list.map(item => {
            const isHit = parseInt(item.is_cache_hit, 10) === 1 || parseInt(item.cached_tokens, 10) > 0;
            const cacheBadge = isHit
                ? '<span class="px-2 py-0.5 rounded-full font-bold bg-emerald-100 text-emerald-800 text-[10px]"><i class="fa-solid fa-bolt mr-1"></i>ক্যাশ হিট</span>'
                : '<span class="px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-600 text-[10px]"><i class="fa-solid fa-globe mr-1"></i>ফুল এপিআই</span>';

            return `
                <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                    <td class="p-4">
                        <strong class="text-slate-900 block font-mono text-xs">${this.escape(item.model_name)}</strong>
                        <span class="px-2 py-0.5 rounded-md bg-teal-50 text-teal-700 font-bold text-[10px] inline-block mt-0.5">${this.escape(item.caller_module)}</span>
                    </td>
                    <td class="p-4 text-center font-mono font-bold text-slate-700">
                        ${Number(item.prompt_tokens || 0).toLocaleString()}
                    </td>
                    <td class="p-4 text-center font-mono font-bold text-slate-700">
                        ${Number(item.completion_tokens || 0).toLocaleString()}
                    </td>
                    <td class="p-4 text-center font-mono font-bold text-emerald-700">
                        ${Number(item.cached_tokens || 0).toLocaleString()}
                    </td>
                    <td class="p-4 text-center">
                        <span class="text-slate-500 font-mono text-[11px] block mb-1">${item.latency_ms || 0} ms</span>
                        ${cacheBadge}
                    </td>
                    <td class="p-4 text-right font-mono font-bold text-slate-900 text-xs">
                        $${parseFloat(item.cost_usd || 0).toFixed(6)}
                    </td>
                </tr>
            `;
        }).join('');
    },

    async clearCache() {
        if (!confirm('আপনি কি সত্যিই সম্পূর্ণ প্রম্পট ক্যাশ খালি করতে চান?')) return;
        try {
            const res = await fetch('api_ai_telemetry.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'clear_cache' })
            });
            const data = await res.json();
            alert(data.message || 'ক্যাশ রিসেট সম্পন্ন');
            this.fetchMetrics();
        } catch (err) {
            alert('সার্ভার যোগাযোগ ব্যর্থ');
        }
    },

    onSearch(val) {
        clearTimeout(this.searchTimer);
        this.searchTimer = setTimeout(() => this.fetchLogs(val.trim()), 300);
    },

    refreshAll() {
        this.fetchMetrics();
        this.fetchLogs(document.getElementById('searchTelemetryInput')?.value || '');
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => AiTelemetryManager.init());
} else {
    AiTelemetryManager.init();
}
