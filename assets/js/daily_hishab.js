/**
 * Enterprise Daily Hishab & Ad Spend Matrix Client Engine
 * Strictly < 230 lines (FAANG Modular Rule 3 Compliant).
 * @version 1.0.0 (SemVer 2.0.0)
 */
const DailyHishab = (() => {
    let apiEndpoint = '/api/api_daily_hishab.php', isPartner = false, matrixData = [], summaryData = {}, filterOptions = { employees: [], branches: [] };
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
    const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };

    async function api(payload) {
        const res = await fetch(apiEndpoint, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        return await res.json();
    }

    async function init(opts = {}) {
        if (opts.endpoint) apiEndpoint = opts.endpoint;
        if (opts.isPartner) isPartner = !!opts.isPartner;
        await loadFilterOptions();
        await reload();
    }

    async function loadFilterOptions() {
        try {
            const data = await api({ action: 'filter_options' });
            if (data.success && data.options) { filterOptions = data.options; populateDropdowns(); }
        } catch (e) { console.error('[DailyHishab] Filter options load error:', e); }
    }

    function populateDropdowns() {
        const empSel = document.getElementById('dh-filter-employee'), modalEmpSel = document.getElementById('dh-modal-employee'), brSel = document.getElementById('dh-filter-branch');
        if (empSel) {
            let h = '<option value="">👤 সকল কর্মী / অপারেটর</option>';
            (filterOptions.employees || []).forEach(e => { h += `<option value="${e.id}">${esc(e.name)} (#${e.id})</option>`; });
            empSel.innerHTML = h;
        }
        if (modalEmpSel) {
            let mh = '<option value="">-- দায়িত্বপ্রাপ্ত কর্মী নির্বাচন করুন --</option>';
            (filterOptions.employees || []).forEach(e => { mh += `<option value="${e.id}">${esc(e.name)} (#${e.id})</option>`; });
            modalEmpSel.innerHTML = mh;
        }
        if (brSel) {
            let bh = '<option value="">🏢 সকল ব্রাঞ্চ</option>';
            (filterOptions.branches || []).forEach(b => { bh += `<option value="${b.id}">${esc(b.branch_name)}</option>`; });
            brSel.innerHTML = bh;
        }
    }

    async function reload() {
        const start = document.getElementById('dh-date-from')?.value || '', end = document.getElementById('dh-date-to')?.value || '';
        const empId = document.getElementById('dh-filter-employee')?.value || '', brId = document.getElementById('dh-filter-branch')?.value || '';
        const tbody = document.getElementById('dh-matrix-tbody');
        if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-slate-400 font-bold"><i class="fa-solid fa-spinner fa-spin mr-2"></i>দৈনিক হিসাব প্রস্তুত হচ্ছে...</td></tr>';
        try {
            const data = await api({ action: 'matrix', start_date: start, end_date: end, employee_id: empId, branch_id: brId });
            if (!data.success) throw new Error(data.message || 'ডেটা লোড ব্যর্থ হয়েছে।');
            summaryData = data.summary || {}; matrixData = data.matrix || [];
            renderKpis(); renderTable();
        } catch (e) {
            console.error(e);
            if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-rose-500 font-bold">${esc(e.message)}</td></tr>`;
        }
    }

    function renderKpis() {
        setTxt('dh-kpi-usd', '$' + fmt(summaryData.total_spend_usd));
        setTxt('dh-kpi-bdt', '৳' + fmt(summaryData.total_spend_bdt));
        setTxt('dh-kpi-orders', fmt(summaryData.total_orders));
        setTxt('dh-kpi-cpo-usd', '$' + fmt(summaryData.avg_cpo_usd));
        setTxt('dh-kpi-cpo-bdt', '৳' + fmt(summaryData.avg_cpo_bdt));
        setTxt('dh-kpi-rev', '৳' + fmt(summaryData.total_revenue));
        setTxt('dh-kpi-roas', Number(summaryData.overall_roas || 0).toFixed(2) + 'x');
    }

    function renderTable() {
        const tbody = document.getElementById('dh-matrix-tbody');
        const mob = document.getElementById('dh-matrix-mobile');
        if (!matrixData.length) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="8" class="p-8 text-center text-slate-400 font-medium">এই সময়সীমায় কোনো বিজ্ঞাপন খরচ বা অর্ডারের হিসাব পাওয়া যায়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-6 text-center text-xs text-slate-400 font-medium border border-orange-100 rounded-xl">এই সময়সীমায় কোনো বিজ্ঞাপন খরচ বা অর্ডারের হিসাব পাওয়া যায়নি।</div>';
            return;
        }
        if (mob) {
            mob.innerHTML = matrixData.map(r => {
                const usd = Number(r.spend_usd || 0), bdt = Number(r.spend_bdt || 0), orders = Number(r.order_count || 0);
                const cpoUsd = Number(r.cpo_usd || 0), rev = Number(r.total_revenue || 0);
                const badge = orders > 0 && usd > 0
                    ? `<span class="px-1.5 py-0.5 rounded text-[10px] font-black ${cpoUsd <= 0.80 ? 'bg-emerald-100 text-emerald-800' : (cpoUsd <= 1.50 ? 'bg-orange-100 text-orange-800' : 'bg-amber-100 text-amber-900')}">CPO $${fmt(cpoUsd)}</span>`
                    : (usd > 0 ? `<span class="px-1.5 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800">অর্ডার নেই</span>` : `<span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600">অর্গানিক</span>`);
                return `<div class="p-3 rounded-xl border border-orange-100 bg-orange-50/20 space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0"><div class="font-extrabold text-slate-900 truncate">${esc(r.employee_name)}</div><div class="text-[10px] text-slate-500 font-mono">${esc(r.report_date)} • ${esc(r.branch_name)}</div></div>
                        ${badge}
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 pt-1.5 border-t border-orange-100 font-mono text-[11px]">
                        <div><span class="text-[10px] font-sans text-slate-400 block">অ্যাড</span><span class="font-bold text-orange-600">$${fmt(usd)}</span> <span class="text-[10px] text-slate-500">(৳${fmt(bdt)})</span></div>
                        <div class="text-center"><span class="text-[10px] font-sans text-slate-400 block">অর্ডার</span><span class="font-black text-slate-800">${orders} টি</span></div>
                        <div class="text-right"><span class="text-[10px] font-sans text-slate-400 block">বিক্রয়</span><span class="font-black text-emerald-700">৳${fmt(rev)}</span></div>
                    </div>
                </div>`;
            }).join('');
        }
        if (!tbody) return;
        tbody.innerHTML = matrixData.map(r => {
            const usd = Number(r.spend_usd || 0), bdt = Number(r.spend_bdt || 0), orders = Number(r.order_count || 0);
            const cpoUsd = Number(r.cpo_usd || 0), cpoBdt = Number(r.cpo_bdt || 0), rev = Number(r.total_revenue || 0);
            let cpoBadge = '';
            if (orders > 0 && usd > 0) {
                const badgeColor = cpoUsd <= 0.80 ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : (cpoUsd <= 1.50 ? 'bg-blue-100 text-blue-800 border-blue-300' : 'bg-amber-100 text-amber-900 border-amber-300');
                const label = cpoUsd <= 0.80 ? '🔥 চমৎকার' : (cpoUsd <= 1.50 ? '👌 ভালো' : '⚠️ বেশি');
                cpoBadge = `<span class="px-2 py-0.5 rounded-md text-[10px] font-black ${badgeColor} border">${label} ($${fmt(cpoUsd)})</span>`;
            } else if (usd > 0 && orders === 0) {
                cpoBadge = `<span class="px-2 py-0.5 rounded-md text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-300">🛑 অর্ডার নেই ($${fmt(usd)})</span>`;
            } else {
                cpoBadge = `<span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600">অর্গানিক</span>`;
            }

            return `
            <tr class="hover:bg-orange-50/40 transition-colors">
                <td class="px-2 py-2 font-mono font-bold text-slate-900 text-[11px] whitespace-nowrap">${esc(r.report_date)}</td>
                <td class="px-2 py-2 text-[11px] text-slate-600 font-medium">${esc(r.branch_name)}</td>
                <td class="px-2 py-2 font-bold text-slate-900 text-[11px]"><span class="inline-flex items-center gap-1"><i class="fa-solid fa-user-tie text-[10px] text-orange-500"></i>${esc(r.employee_name)}</span></td>
                <td class="px-2 py-2 font-mono font-black text-orange-600 text-xs whitespace-nowrap">$${fmt(usd)}</td>
                <td class="px-2 py-2 font-mono font-bold text-slate-800 text-[11px] whitespace-nowrap">৳${fmt(bdt)}</td>
                <td class="px-2 py-2 text-center whitespace-nowrap"><span class="px-2 py-0.5 rounded-full text-[11px] font-black ${orders > 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-500'}">${orders} টি</span></td>
                <td class="px-2 py-2 text-[11px] whitespace-nowrap"><div class="font-mono font-bold text-slate-800">${orders > 0 && usd > 0 ? '$' + fmt(cpoUsd) + ' / ৳' + fmt(cpoBdt) : '—'}</div><div class="mt-0.5">${cpoBadge}</div></td>
                <td class="px-2 py-2 font-mono font-black text-emerald-700 text-[11px] text-right whitespace-nowrap">৳${fmt(rev)}</td>
            </tr>`;
        }).join('');
    }

    const bdDateStr = (offsetDays = 0) => {
        const d = new Date(Date.now() + offsetDays * 86400000);
        return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka', year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);
    };

    function setPreset(p) {
        const today = bdDateStr(0), fromInput = document.getElementById('dh-date-from'), toInput = document.getElementById('dh-date-to');
        if (!fromInput || !toInput) return;
        ['today', 'yesterday', 'last_7_days', 'this_month'].forEach(id => {
            const btn = document.getElementById('dh-pill-' + id);
            if (btn) btn.className = (id === p) ? 'px-2.5 py-1 rounded-lg bg-white text-orange-700 font-black shadow-sm transition cursor-pointer' : 'px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer';
        });
        toInput.value = today;
        if (p === 'today') fromInput.value = today;
        else if (p === 'yesterday') { const y = bdDateStr(-1); fromInput.value = y; toInput.value = y; }
        else if (p === 'last_7_days') fromInput.value = bdDateStr(-6);
        else if (p === 'this_month') fromInput.value = today.slice(0, 8) + '01';
        reload();
    }

    function openSpendModal() { document.getElementById('dh-spend-modal')?.classList.remove('hidden'); }
    function closeSpendModal() { document.getElementById('dh-spend-modal')?.classList.add('hidden'); }

    function calcModalFromUsd() {
        const usd = parseFloat(document.getElementById('dh-modal-usd')?.value || 0), rate = parseFloat(document.getElementById('dh-modal-rate')?.value || 135);
        const bdt = document.getElementById('dh-modal-bdt');
        if (bdt && usd > 0) bdt.value = (usd * rate).toFixed(2);
    }

    function calcModalFromBdt() {
        const bdt = parseFloat(document.getElementById('dh-modal-bdt')?.value || 0), rate = parseFloat(document.getElementById('dh-modal-rate')?.value || 135);
        const usd = document.getElementById('dh-modal-usd');
        if (usd && bdt > 0 && rate > 0) usd.value = (bdt / rate).toFixed(2);
    }

    async function submitSpend() {
        const date = document.getElementById('dh-modal-date')?.value || '', empId = document.getElementById('dh-modal-employee')?.value || '';
        const usd = parseFloat(document.getElementById('dh-modal-usd')?.value || 0), rate = parseFloat(document.getElementById('dh-modal-rate')?.value || 135);
        const bdt = parseFloat(document.getElementById('dh-modal-bdt')?.value || 0), campaign = document.getElementById('dh-modal-campaign')?.value.trim() || 'Facebook Ads';
        const notes = document.getElementById('dh-modal-notes')?.value.trim() || '';

        if (!date) return alert('তারিখ নির্বাচন করুন।');
        if (!bdt || bdt <= 0) return alert('সঠিক খরচের পরিমাণ (ডলার বা টাকা) প্রদান করুন।');

        const btn = document.getElementById('dh-btn-submit-spend');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> সেভ হচ্ছে...'; }

        try {
            const data = await api({
                action: 'log_spend',
                spend: { date_mode: 'single', start_date: date, end_date: date, employee_id: empId || null, amount_usd: usd, exchange_rate: rate, amount_bdt: bdt, platform: 'facebook', campaign_name: campaign, notes }
            });
            if (!data.success) throw new Error(data.message || 'সংরক্ষণ ব্যর্থ হয়েছে।');
            closeSpendModal();
            await reload();
        } catch (e) { alert(e.message); } 
        finally { if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up mr-1"></i> কস্টিং সেভ করুন'; } }
    }

    function exportCsv() {
        if (!matrixData.length) return alert('এক্সপোর্ট করার মতো কোনো ডেটা নেই।');
        let csv = "তারিখ,ব্রাঞ্চ,কর্মী,ডলার খরচ ($),টাকা খরচ (৳),অর্ডার সংখ্যা,CPO ($),মোট সেলস (৳)\n";
        matrixData.forEach(r => { csv += `"${r.report_date}","${r.branch_name}","${r.employee_name}",${r.spend_usd},${r.spend_bdt},${r.order_count},${r.cpo_usd},${r.total_revenue}\n`; });
        const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement("a");
        link.href = URL.createObjectURL(blob);
        link.download = `daily_hishab_${new Date().toISOString().slice(0, 10)}.csv`;
        link.click();
    }

    return { init, reload, setPreset, openSpendModal, closeSpendModal, calcModalFromUsd, calcModalFromBdt, submitSpend, exportCsv };
})();
