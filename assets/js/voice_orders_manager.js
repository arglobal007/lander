/**
 * voice_orders_manager.js - Front-controller for Multimodal Voice Orders Desk
 * Strict Line Limit: strictly < 220 lines (FAANG Modular Rule 3)
 * @version 1.6.0 (SemVer 2.0.0)
 */

const VoiceOrdersManager = {
    voiceOrders: [],
    activeStatus: 'all',
    searchTimer: null,

    init() {
        this.fetchMetrics();
        this.fetchVoiceOrders();
    },

    async fetchMetrics() {
        try {
            const res = await fetch('api_voice_orders.php?action=get_metrics');
            const data = await res.json();
            if (!data.success) return;
            const m = data.metrics || {};
            document.getElementById('kpiTotalVoice').textContent = (m.total_voice_orders || 0) + ' টি';
            document.getElementById('kpiPendingVoice').textContent = (m.pending_reviews || 0) + ' টি';
            document.getElementById('kpiConvertedVoice').textContent = (m.converted_orders || 0) + ' টি';
            document.getElementById('kpiConversionRate').textContent = (m.conversion_rate || 0) + '%';
        } catch (err) {
            console.error('[VoiceOrdersManager] fetchMetrics failed:', err);
            const el = document.getElementById('kpiTotalVoice');
            if (el) el.textContent = '—';
        }
    },

    renderLoadError(message) {
        // Never leave the desk stuck on "লোড হচ্ছে..." — show what happened
        // and a retry button instead.
        const html = '<div class="p-6 text-center text-rose-600 text-xs font-bold">⚠️ ' + this.escape(message || 'ভয়েস অর্ডার লোড করা যায়নি।')
            + '<br><button type="button" onclick="VoiceOrdersManager.refreshAll()" class="mt-2 px-3 py-1.5 bg-orange-600 text-white rounded-xl text-xs font-bold">আবার চেষ্টা করুন</button></div>';
        const tbody = document.getElementById('voiceTableBody');
        const mob = document.getElementById('voiceMobileCards');
        if (tbody) tbody.innerHTML = '<tr><td colspan="6">' + html + '</td></tr>';
        if (mob) mob.innerHTML = html;
        const badge = document.getElementById('voiceCountBadge');
        if (badge) badge.textContent = 'লোড ব্যর্থ';
    },

    async fetchVoiceOrders() {
        const search = document.getElementById('searchVoiceInput')?.value.trim() || '';
        const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timer = ctrl ? setTimeout(() => ctrl.abort(), 15000) : null;
        try {
            const res = await fetch(`api_voice_orders.php?action=get_voice_orders&status=${encodeURIComponent(this.activeStatus)}&search=${encodeURIComponent(search)}`, ctrl ? { signal: ctrl.signal } : undefined);
            const data = await res.json().catch(() => null);
            if (!res.ok || !data || !data.success) {
                this.renderLoadError((data && data.message) ? data.message : 'সার্ভার থেকে ভয়েস অর্ডার আসেনি (HTTP ' + res.status + ')।');
                return;
            }
            this.voiceOrders = data.voice_orders || [];
            document.getElementById('voiceCountBadge').textContent = this.voiceOrders.length + ' টি অডিও';
            this.renderOrders(this.voiceOrders);
        } catch (err) {
            console.error('[VoiceOrdersManager] fetchVoiceOrders failed:', err);
            this.renderLoadError(err && err.name === 'AbortError' ? 'লোড হতে বেশি সময় লাগছে — নেটওয়ার্ক/সার্ভার যাচাই করে আবার চেষ্টা করুন।' : 'নেটওয়ার্ক ত্রুটি — ভয়েস অর্ডার লোড করা যায়নি।');
        } finally {
            if (timer) clearTimeout(timer);
        }
    },

    renderOrders(list) {
        const tbody = document.getElementById('voiceTableBody');
        const mob = document.getElementById('voiceMobileCards');
        if (!tbody && !mob) return;
        if (!list || list.length === 0) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400">🎙️ এখনো কোনো ভয়েস অর্ডার আসেনি। কাস্টমার ভয়েস নোট পাঠালে এখানে দেখা যাবে।</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-6 text-center text-slate-400 text-xs">🎙️ এখনো কোনো ভয়েস অর্ডার আসেনি। কাস্টমার ভয়েস নোট পাঠালে এখানে দেখা যাবে।</div>';
            return;
        }
        if (mob) {
            mob.innerHTML = list.map(item => {
                const statusConfig = {
                    pending: { label: '⏳ অপেক্ষমান', bg: 'bg-amber-100 text-amber-800' },
                    converted: { label: '✅ রূপান্তরিত', bg: 'bg-emerald-100 text-emerald-800' },
                    rejected: { label: '❌ বাতিল', bg: 'bg-rose-100 text-rose-800' }
                };
                const cfg = statusConfig[item.status] || statusConfig.pending;
                return `<div class="p-3.5 rounded-xl border border-slate-200 bg-white space-y-2.5 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><strong class="text-slate-900 block truncate">${this.escape(item.customer_name || 'ভয়েস গ্রাহক')}</strong><span class="text-slate-500 font-mono text-[11px]">${this.escape(item.customer_phone || 'ফোন নেই')}</span></div>
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] shrink-0 ${cfg.bg}">${cfg.label}</span>
                    </div>
                    <audio controls class="h-8 w-full rounded-lg bg-slate-100" src="../${this.escape(item.audio_url)}"></audio>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 italic">"${this.escape(item.transcript_text || 'কোনো ট্রান্সক্রিপ্ট নেই')}"</div>
                    <div class="flex items-center justify-between gap-2 pt-1">
                        ${item.wa_url !== '#' ? `<a href="${item.wa_url}" target="_blank" class="px-2.5 py-1.5 bg-emerald-500 text-white font-bold rounded-lg text-[11px] flex items-center gap-1"><i class="fa-brands fa-whatsapp"></i> রিপ্লাই</a>` : '<span></span>'}
                        <select onchange="VoiceOrdersManager.updateStatus(${item.id}, this.value)" class="p-1.5 rounded-lg border border-slate-200 text-[11px] font-bold bg-white text-slate-700">
                            <option value="" disabled selected>স্ট্যাটাস...</option>
                            <option value="converted">✅ রূপান্তরিত</option>
                            <option value="rejected">❌ বাতিল</option>
                        </select>
                    </div>
                </div>`;
            }).join('');
        }
        if (!tbody) return;

        tbody.innerHTML = list.map(item => {
            const statusConfig = {
                pending: { label: '⏳ অপেক্ষমান', bg: 'bg-amber-100 text-amber-800' },
                converted: { label: '✅ রূপান্তরিত', bg: 'bg-emerald-100 text-emerald-800' },
                rejected: { label: '❌ বাতিল', bg: 'bg-rose-100 text-rose-800' }
            };
            const cfg = statusConfig[item.status] || statusConfig.pending;

            return `
                <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                    <td class="p-4">
                        <strong class="text-slate-900 block font-bold">${this.escape(item.customer_name || 'ভয়েস গ্রাহক')}</strong>
                        <span class="text-slate-500 font-mono text-[11px]">${this.escape(item.customer_phone || 'ফোন নেই')}</span>
                    </td>
                    <td class="p-4">
                        <audio controls class="h-8 w-44 rounded-lg bg-slate-100" src="../${this.escape(item.audio_url)}"></audio>
                        <span class="text-[10px] text-slate-400 block mt-1">সময়কাল: ~${item.audio_duration || 5} সেকেন্ড</span>
                    </td>
                    <td class="p-4">
                        <div class="p-2 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-xs italic max-w-sm">
                            "${this.escape(item.transcript_text || 'কোনো ট্রান্সক্রিপ্ট নেই')}"
                        </div>
                    </td>
                    <td class="p-4 text-center">
                        <span class="px-2.5 py-1 rounded-full font-bold text-[10px] ${cfg.bg}">${cfg.label}</span>
                    </td>
                    <td class="p-4 text-slate-500 text-[11px] whitespace-nowrap">${this.escape(item.created_at)}</td>
                    <td class="p-4 text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            ${item.wa_url !== '#' ? `
                                <a href="${item.wa_url}" target="_blank" class="px-2.5 py-1 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-lg text-[10px] flex items-center gap-1 shadow-xs transition">
                                    <i class="fa-brands fa-whatsapp"></i> রিপ্লাই
                                </a>
                            ` : ''}
                            <select onchange="VoiceOrdersManager.updateStatus(${item.id}, this.value)" class="p-1 rounded-lg border border-slate-200 text-[10px] font-bold bg-white text-slate-700 focus:outline-none">
                                <option value="" disabled selected>স্ট্যাটাস...</option>
                                <option value="converted">✅ রূপান্তরিত</option>
                                <option value="rejected">❌ বাতিল</option>
                            </select>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    },

    async updateStatus(id, newStatus) {
        if (!newStatus) return;
        try {
            const res = await fetch('api_voice_orders.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'update_status', voice_order_id: id, status: newStatus })
            });
            const data = await res.json();
            if (data.success) {
                this.fetchMetrics();
                this.fetchVoiceOrders();
            } else {
                alert(data.message || 'আপডেট ব্যর্থ');
            }
        } catch (err) {
            alert('সার্ভার যোগাযোগে ব্যর্থতা');
        }
    },

    setStatus(status) {
        this.activeStatus = status;
        document.querySelectorAll('.voice-tab-btn').forEach(btn => {
            const isActive = btn.dataset.status === status;
            btn.className = `voice-tab-btn px-3 py-1.5 rounded-xl font-bold transition ${
                isActive ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:text-slate-900 border border-slate-200'
            }`;
        });
        this.fetchVoiceOrders();
    },

    onSearch(val) {
        clearTimeout(this.searchTimer);
        this.searchTimer = setTimeout(() => this.fetchVoiceOrders(), 300);
    },

    refreshAll() {
        this.fetchMetrics();
        this.fetchVoiceOrders();
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    }
};

document.addEventListener('DOMContentLoaded', () => VoiceOrdersManager.init());
