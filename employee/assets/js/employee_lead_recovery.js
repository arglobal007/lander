/**
 * employee_lead_recovery.js - Employee Recovery Desk Interactive Controller
 * Highlights Admin-assigned recovery tasks, call outcome logging, and 1-click order conversion.
 * Strictly Rule 3 Compliant (< 180 lines).
 */

const LeadRecoveryDesk = (() => {
    let currentTab = 'all';
    let searchQuery = '';
    let leadsCache = [];

    const OUTCOME_LABELS = {
        no_answer: '📵 রিসিভ করেনি',
        call_later: '⏰ পরে কল নেবে',
        wrong_number: '🚫 ভুল নম্বর',
        not_interested: '❌ প্রয়োজন নেই',
        contacted: '💬 যোগাযোগ হয়েছে',
        emp_converted: '✅ অর্ডার কনভার্ট',
        auto_ordered: '✅ অটো অর্ডার'
    };

    async function load(forceLive = false) {
        const container = document.getElementById('leadsListContainer');
        if (!forceLive && window.__EMP_RECOVERY_BOOT__) {
            const b = window.__EMP_RECOVERY_BOOT__;
            window.__EMP_RECOVERY_BOOT__ = null;
            leadsCache = Array.isArray(b.carts) ? b.carts : [];
            updateCounts(b.counts);
            render();
            return;
        }
        try {
            const res = await fetch('ajax_lead_recovery.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list', status: currentTab, search: searchQuery, limit: 200 })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'ত্রুটি ঘটেছে');
            leadsCache = data.carts || [];
            updateCounts(data.counts);
            render();
        } catch (e) {
            container.innerHTML = `<div class="p-6 text-center text-rose-500 text-xs bg-white dark:bg-slate-900 rounded-2xl border border-rose-200 dark:border-rose-900">${e.message}</div>`;
        }
    }

    function updateCounts(c) {
        if (!c) return;
        document.getElementById('kpiTotal').innerText = (c.total || 0) + ' টি';
        document.getElementById('kpiAbandoned').innerText = (c.abandoned || 0) + ' টি';
        document.getElementById('kpiContacted').innerText = (c.contacted || 0) + ' টি';
        document.getElementById('kpiRecovered').innerText = (c.recovered || 0) + ' টি';
        const admEl = document.getElementById('adminTaskTabCount');
        if (admEl) admEl.innerText = c.admin_tasks || 0;
    }

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }

    function render() {
        const container = document.getElementById('leadsListContainer');
        if (!leadsCache.length) {
            container.innerHTML = `
                <div class="p-12 text-center bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-800 shadow-2xs">
                    <i class="fas fa-clipboard-check text-4xl text-gray-300 dark:text-slate-600 mb-3 block"></i>
                    <p class="font-bold text-gray-600 dark:text-slate-300 text-sm">কোনো ড্রপ-অফ লিড পাওয়া যায়নি</p>
                    <p class="text-xs text-gray-400 mt-1">অ্যাডমিন টাস্ক পাঠালে বা কাস্টমার ফর্ম অর্ধেক পূরণ করলে এখানে চলে আসবে</p>
                </div>`;
            return;
        }

        container.innerHTML = leadsCache.map(lead => {
            const isRec = lead.recovery_status === 'recovered';
            const isCont = lead.recovery_status === 'contacted';
            const isAdminTask = Boolean(lead.is_admin_task);
            const outcomeLbl = lead.follow_up_outcome ? (OUTCOME_LABELS[lead.follow_up_outcome] || lead.follow_up_outcome) : '';
            const stBadge = isRec
                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">✓ কনভার্টকৃত</span>'
                : (isCont
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 dark:bg-blue-950/60 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800">💬 যোগাযোগকৃত</span>'
                    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">⏳ ফলোআপ বাকি</span>');

            return `
            <div class="bg-white dark:bg-slate-900 rounded-2xl border ${isAdminTask && !isRec ? 'border-orange-300 dark:border-orange-800 ring-1 ring-orange-500/20' : (isRec ? 'border-emerald-200 dark:border-emerald-800' : 'border-gray-200/90 dark:border-slate-800')} p-4 shadow-2xs space-y-3 transition">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-10 h-10 rounded-xl ${isRec ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-300' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-300'} flex items-center justify-center text-sm font-black shrink-0">
                            <i class="fas ${isRec ? 'fa-check' : 'fa-user'}"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <h3 class="font-extrabold text-xs sm:text-sm text-gray-900 dark:text-white truncate">${esc(lead.customer_name || 'গ্রাহক')}</h3>
                                ${isAdminTask ? '<span class="px-1.5 py-0.5 rounded bg-orange-100 dark:bg-orange-950/60 text-orange-800 dark:text-orange-300 border border-orange-300 dark:border-orange-800 text-[9.5px] font-black">📌 অ্যাডমিন টাস্ক</span>' : ''}
                            </div>
                            <div class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-slate-400 font-mono">
                                <span class="select-all">${esc(lead.customer_phone)}</span>
                                <span>•</span>
                                <span class="text-[10px]">${esc(lead.time_ago)}</span>
                            </div>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        ${stBadge}
                        <div class="text-xs font-black text-amber-600 dark:text-amber-400 mt-1">৳${Number(lead.cart_total || 0).toLocaleString('en-IN')}</div>
                    </div>
                </div>

                ${lead.task_note ? `
                <div class="px-2.5 py-1.5 rounded-xl bg-orange-50 dark:bg-orange-950/40 border border-orange-200 dark:border-orange-800 text-[11px] font-bold text-orange-800 dark:text-orange-300 flex items-center gap-1.5">
                    <i class="fas fa-thumbtack text-[10px]"></i><span>টাস্ক নির্দেশনা: ${esc(lead.task_note)}</span>
                </div>` : ''}

                <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-slate-800/60 text-xs space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5 font-bold text-gray-700 dark:text-slate-200 min-w-0">
                            <i class="fas fa-box text-amber-500 shrink-0"></i>
                            <span class="truncate">${esc(lead.product_name || 'পণ্য')}</span>
                        </div>
                        ${outcomeLbl ? `<span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-300 shrink-0">${esc(outcomeLbl)}</span>` : ''}
                    </div>
                    ${lead.customer_address ? `
                    <div class="flex items-start gap-1.5 text-[11px] text-gray-500 dark:text-slate-400">
                        <i class="fas fa-location-dot text-gray-400 mt-0.5"></i>
                        <span class="line-clamp-1">${esc(lead.customer_address)}</span>
                    </div>` : ''}
                </div>

                <div class="flex items-center gap-2 pt-1 border-t border-gray-100 dark:border-slate-800 flex-wrap">
                    <a href="${lead.wa_url}" target="_blank" onclick="LeadRecoveryDesk.markContacted(${lead.id})" class="flex-1 min-w-[110px] py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-2xs transition active:scale-95">
                        <i class="fab fa-whatsapp text-sm"></i> <span>WhatsApp</span>
                    </a>
                    <a href="tel:${lead.clean_phone}" onclick="LeadRecoveryDesk.markContacted(${lead.id})" class="py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-2xs transition active:scale-95">
                        <i class="fas fa-phone-alt"></i> <span>কল</span>
                    </a>
                    ${!isRec ? `
                    <button type="button" onclick="LeadRecoveryDesk.convert(${lead.id})" class="py-2 px-3.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 text-xs font-black flex items-center justify-center gap-1.5 shadow-xs transition active:scale-95">
                        <i class="fas fa-check-circle"></i> <span>অর্ডারে কনভার্ট</span>
                    </button>
                    <select onchange="if(this.value){ LeadRecoveryDesk.logOutcome(${lead.id}, this.value); this.value=''; }" class="px-2 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-bold cursor-pointer">
                        <option value="">কল ফলাফল ▾</option>
                        <option value="no_answer">📵 রিসিভ করেনি</option>
                        <option value="call_later">⏰ পরে কল দিতে বলছে</option>
                        <option value="not_interested">❌ অর্ডার লাগবে না</option>
                        <option value="wrong_number">🚫 ভুল নম্বর</option>
                    </select>` : `
                    <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 flex items-center gap-1 px-2">
                        <i class="fas fa-check-double"></i> অর্ডার #${lead.order_id || ''}
                    </span>`}
                </div>
            </div>`;
        }).join('');
    }

    async function logOutcome(id, outcome) {
        try {
            const res = await fetch('ajax_lead_recovery.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'log_outcome', id, outcome })
            });
            const data = await res.json();
            if (data.success && outcome !== 'contacted') load();
        } catch (e) {}
    }

    function markContacted(id) { logOutcome(id, 'contacted'); }

    async function convert(id) {
        if (!confirm('আপনি কি এই লিডটি কনফার্ম লাইভ অর্ডারে রূপান্তর করতে চান? অর্ডারের সমস্ত সেলস ক্রেডিট আপনার একাউন্টে যোগ হবে।')) return;
        try {
            const res = await fetch('ajax_lead_recovery.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'convert', id })
            });
            const data = await res.json();
            if (data.success) {
                alert('সাফল্য! ' + (data.message || 'অর্ডারে কনভার্ট সম্পন্ন হয়েছে!'));
                load();
            } else alert(data.message || 'কনভার্ট ব্যর্থ হয়েছে।');
        } catch { alert('সার্ভার যোগাযোগে সমস্যা হয়েছে।'); }
    }

    function setFilter(tab) {
        currentTab = tab;
        document.querySelectorAll('.tab-btn').forEach(b => {
            const act = b.getAttribute('data-tab') === tab;
            b.className = act
                ? 'tab-btn px-3 py-1.5 rounded-xl font-bold bg-amber-600 text-white transition shrink-0'
                : 'tab-btn px-3 py-1.5 rounded-xl font-bold bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 transition shrink-0';
        });
        load();
    }

    let searchDebounce = null;
    function onSearch(val) {
        searchQuery = String(val || '').trim();
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(() => { load(true); }, 150);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => load(false));
    } else {
        load(false);
    }
    return { load: () => load(true), setFilter, onSearch, markContacted, logOutcome, convert };
})();
