/**
 * ceo_cockpit_manager.js - Front-controller for Master AI CEO Executive Cockpit
 * Strict Line Limit: strictly < 220 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

window.CeoCockpitManager = window.CeoCockpitManager || {
    pulseData: null,

    init() {
        this.fetchPulse();
    },

    async fetchPulse() {
        try {
            const res = await fetch('api_ceo_cockpit.php?action=get_pulse');
            const data = await res.json();
            if (!data.success) return;
            this.pulseData = data.pulse || {};
            this.renderPulse(this.pulseData);
        } catch (err) {
            console.error('[CeoCockpitManager] fetchPulse failed:', err);
        }
    },

    renderPulse(p) {
        // 1. Health Score
        const score = p.health_score || 0;
        document.getElementById('gaugeScore').textContent = score;
        const tier = document.getElementById('gaugeTier');
        if (tier) {
            tier.textContent = p.health_tier || 'Optimal';
            tier.className = score >= 85 ? 'mt-2 inline-block px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200'
                           : (score >= 70 ? 'mt-2 inline-block px-2.5 py-0.5 rounded-full text-[11px] font-black bg-orange-50 text-orange-700 border border-orange-200'
                           : 'mt-2 inline-block px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-50 text-amber-700 border border-amber-200');
        }

        // 2. Financial & Orders
        document.getElementById('kpiRevenue').textContent = '৳' + Number(p.total_revenue || 0).toLocaleString('en-US', { minimumFractionDigits: 2 });
        document.getElementById('kpiOrders').textContent = Number(p.total_orders || 0).toLocaleString() + ' টি সর্বমোট অর্ডার';
        document.getElementById('kpiDeliveryRate').textContent = (p.delivery_rate || 0) + '%';

        // 3. Directives
        const dContainer = document.getElementById('directivesContainer');
        if (dContainer) {
            const list = p.directives || [];
            if (list.length === 0) {
                dContainer.innerHTML = '<div class="p-4 rounded-xl bg-slate-50 text-slate-400 text-xs text-center col-span-2">কোনো জরুরি ডিরেক্টিভ নেই। ব্যবসা স্বাভাবিক গতিতে চলছে!</div>';
            } else {
                dContainer.innerHTML = list.map(d => {
                    const typeCfg = {
                        critical: 'bg-rose-50 border-rose-200 text-rose-900',
                        warning:  'bg-amber-50 border-amber-200 text-amber-900',
                        info:     'bg-purple-50 border-purple-200 text-purple-900',
                        success:  'bg-emerald-50 border-emerald-200 text-emerald-900'
                    }[d.type] || 'bg-slate-50 border-slate-200 text-slate-900';

                    const waUrl = d.whatsapp ? `https://wa.me/?text=${encodeURIComponent(d.whatsapp)}` : '#';

                    return `
                        <div class="p-4 rounded-2xl border ${typeCfg} flex flex-col justify-between space-y-3 shadow-2xs">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-xl bg-white/80 flex items-center justify-center text-sm shadow-xs flex-shrink-0">
                                    <i class="fa-solid ${d.icon}"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-xs">${this.escape(d.title)}</h4>
                                    <p class="text-[11px] opacity-80 mt-0.5">স্বয়ংক্রিয় এআই রিকমেন্ডেশন</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-black/5">
                                <a href="${d.link}" class="px-3.5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-[11px] font-bold transition flex items-center gap-1.5 shadow-xs">
                                    <span>${this.escape(d.action)}</span> <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                </a>
                                ${d.whatsapp ? `
                                    <a href="${waUrl}" target="_blank" class="px-3 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-[11px] font-bold transition flex items-center gap-1.5" title="টিমকে হোয়াটসঅ্যাপে পাঠান">
                                        <i class="fa-brands fa-whatsapp"></i> টিমকে পাঠান
                                    </a>
                                ` : ''}
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }

        // 4. 15-Sector Operational Matrix (Clickable + Live Status)
        const sGrid = document.getElementById('sectorsMatrixGrid');
        if (sGrid) {
            const sectors = p.sectors_pulse || [];
            const okCount = sectors.filter(s => s.ok !== false).length;
            const badge = document.getElementById('sectorsActiveBadge');
            if (badge && sectors.length) {
                badge.textContent = `${okCount}/${sectors.length} সচল`;
            }
            sGrid.innerHTML = sectors.map(s => {
                const badgeCls = s.status === 'MASTER HEAD'
                    ? 'bg-orange-100 text-orange-800 border border-orange-200'
                    : (s.ok === false ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-emerald-100 text-emerald-800');
                return `
                <a href="${this.escape(s.href || '#')}" class="group p-3 bg-slate-50 hover:bg-orange-50/60 rounded-xl border border-slate-200 hover:border-orange-200 transition text-center space-y-1.5 block">
                    <div class="w-7 h-7 mx-auto rounded-lg bg-white border border-slate-200 group-hover:border-orange-200 flex items-center justify-center text-orange-600 text-xs shadow-2xs">
                        <i class="${this.escape(s.icon)}"></i>
                    </div>
                    <span class="block font-bold text-slate-800 group-hover:text-orange-700 text-[11px] leading-snug" title="${this.escape(s.name)}">${s.id}. ${this.escape(s.name)}</span>
                    <span class="inline-block px-2 py-0.5 rounded text-[10px] font-black ${badgeCls}">${this.escape(s.status)}</span>
                </a>`;
            }).join('');
        }
    },

    async refreshAll() {
        const btn = document.querySelector('button[onclick*="CeoCockpitManager.refreshAll"]');
        const icon = btn?.querySelector('i');
        const label = btn?.querySelector('span');
        if (icon) icon.classList.add('fa-spin');
        if (label) label.textContent = 'রিফ্রেশ হচ্ছে...';
        await this.fetchPulse();
        if (icon) icon.classList.remove('fa-spin');
        if (label) {
            label.textContent = 'লাইভ পালস আপডেটেড ✓';
            setTimeout(() => { label.textContent = 'লাইভ পালস রিফ্রেশ'; }, 1800);
        }
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => CeoCockpitManager.init());
} else {
    CeoCockpitManager.init();
}
