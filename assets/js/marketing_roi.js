/**
 * Sector 6: Marketing ROI & Multi-Asset Ad Spend Client Engine
 * Strictly 200 - 300 lines (FAANG Modular Standard Rule 3).
 * @version 2.0.0
 */
var MarketingRoi = (() => {
    let summary = {}, daily = [], spends = [], filterOptions = { employees: [], landing_pages: [] }, currentDateMode = 'single';

    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
    const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };

    const EMP_PRESETS = {
        28: { ct: 'landing_page', list: [
            { val: 'ma-baby-pant-diaper.php', txt: '🌐 মা বেবি প্যান্ট ডায়াপার (LP 159)', lpid: 159 },
            { val: 'misty-baby-shop-pant-diaper.php', txt: '🌐 মিষ্টি প্যান্ট ডায়াপার (LP 162)', lpid: 162 },
            { val: 'misty-baby-head-pellow-690.php', txt: '🌐 মিষ্টি হেড পিল্লো (LP 161)', lpid: 161 },
            { val: 'Website Diaper General', txt: '🌐 অল ওয়েবসাইট ডায়াপার জেনারেল', lpid: null }
        ]},
        20: { ct: 'facebook_page', list: [{ val: 'কিনতেই চাই শপ', txt: '📱 ফেসবুক পেজ: কিনতেই চাই শপ' }] },
        21: { ct: 'facebook_page', list: [{ val: 'মিষ্টি অনলাইন শপ', txt: '📱 ফেসবুক পেজ: মিষ্টি অনলাইন শপ' }] },
        19: { ct: 'facebook_page', list: [{ val: 'মিষ্টি বেবি ডায়পার', txt: '📱 ফেসবুক পেজ: মিষ্টি বেবি ডায়পার' }] },
        32: { ct: 'facebook_page', list: [{ val: 'মা বেবি শপ', txt: '📱 ফেসবুক পেজ: মা বেবি শপ' }, { val: 'কিনতেই চাই শপ', txt: '📱 ফেসবুক পেজ: কিনতেই চাই শপ' }] }
    };

    async function api(payload) {
        const res = await fetch('api_marketing_roi.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        return await res.json();
    }

    async function init() {
        await loadFilterOptions();
        await reload();
    }

    async function loadFilterOptions() {
        try {
            const data = await api({ action: 'filter_options' });
            if (data.success && data.options) { filterOptions = data.options; populateEmployeeDropdowns(); }
        } catch (e) { console.error('Filter options error:', e); }
    }

    function populateEmployeeDropdowns() {
        const filterSel = document.getElementById('roi-filter-employee'), modalSel = document.getElementById('spend-employee');
        if (!filterSel || !modalSel) return;
        let filterHtml = '<option value="">👤 সকল কর্মী</option>', modalHtml = '<option value="">-- সার্বিক / সাধারণ খরচ --</option>';
        (filterOptions.employees || []).forEach(emp => {
            const label = `${emp.name} (#${emp.id})`;
            filterHtml += `<option value="${emp.id}">${esc(label)}</option>`; modalHtml += `<option value="${emp.id}">${esc(label)}</option>`;
        });
        filterSel.innerHTML = filterHtml; modalSel.innerHTML = modalHtml;
    }

    async function reload() {
        const from = document.getElementById('roi-date-from')?.value || '', to = document.getElementById('roi-date-to')?.value || '';
        const empId = document.getElementById('roi-filter-employee')?.value || '', chType = document.getElementById('roi-filter-channel')?.value || '';
        try {
            const data = await api({ action: 'summary', from, to, employee_id: empId, channel_type: chType });
            if (!data.success) throw new Error(data.message || 'Failed to load');
            summary = data.summary || {}; daily = data.daily || []; spends = data.spends || [];
            renderKpis(); renderDailyTable(); renderSpendTable();
        } catch (e) { console.error(e); }
    }

    function renderKpis() {
        setTxt('roi-kpi-spend', fmt(summary.total_spend)); setTxt('roi-kpi-spend-usd', fmt(summary.total_spend_usd));
        setTxt('roi-kpi-revenue', fmt(summary.gross_revenue)); setTxt('roi-kpi-orders', fmt(summary.total_orders));
        setTxt('roi-kpi-roas', Number(summary.roas || 0).toFixed(2)); setTxt('roi-kpi-cpa', fmt(summary.cpa));
        setTxt('roi-kpi-aov', fmt(summary.aov)); setTxt('roi-kpi-unique', fmt(summary.unique_buyers));
    }

    function renderDailyTable() {
        const tbody = document.getElementById('roi-daily-tbody');
        const mob = document.getElementById('roi-daily-mobile');
        if (!daily.length) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="4" class="p-4 text-center text-slate-400">এই সময়সীমায় কোনো সেলস রেকর্ড নেই।</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-4 text-center text-xs text-slate-400 border border-orange-100 rounded-xl">এই সময়সীমায় কোনো সেলস রেকর্ড নেই।</div>';
            return;
        }
        if (mob) {
            mob.innerHTML = daily.map(d => `<div class="p-2.5 rounded-xl border border-orange-100 bg-orange-50/20 flex items-center justify-between gap-2 text-xs">
                <div><div class="font-mono font-bold text-slate-900">${esc(d.day)}</div><div class="text-[10px] text-slate-500 font-bold">${Number(d.orders_count || 0)} টি অর্ডার</div></div>
                <div class="text-right font-mono"><div class="font-bold text-orange-600">$${fmt(d.spend_usd)} <span class="text-[10px] text-slate-400">/ ৳${fmt(d.spend)}</span></div><div class="font-black text-emerald-700">৳${fmt(d.revenue)}</div></div>
            </div>`).join('');
        }
        if (!tbody) return;
        tbody.innerHTML = daily.map(d => `<tr class="hover:bg-orange-50/30 transition"><td class="p-2 font-bold text-slate-800 whitespace-nowrap font-mono text-[11px]">${esc(d.day)}</td><td class="p-2 font-semibold text-slate-700 whitespace-nowrap">${Number(d.orders_count || 0)} টি</td><td class="p-2 font-bold text-orange-600 whitespace-nowrap">$${fmt(d.spend_usd)} <span class="text-[10px] text-slate-400 font-normal">/ ৳${fmt(d.spend)}</span></td><td class="p-2 font-black text-emerald-700 whitespace-nowrap">৳${fmt(d.revenue)}</td></tr>`).join('');
    }

    function renderSpendTable() {
        const tbody = document.getElementById('roi-spend-tbody');
        const mob = document.getElementById('roi-spend-mobile');
        if (!spends.length) {
            if (tbody) tbody.innerHTML = '<tr><td colspan="7" class="p-4 text-center text-slate-400">কোনো অ্যাড খরচ এন্ট্রি পাওয়া যায়নি।</td></tr>';
            if (mob) mob.innerHTML = '<div class="p-4 text-center text-xs text-slate-400 border border-orange-100 rounded-xl">কোনো অ্যাড খরচ এন্ট্রি পাওয়া যায়নি।</div>';
            return;
        }
        if (mob) {
            mob.innerHTML = spends.map(s => {
                const channelBadge = (s.channel_type === 'facebook_page') ? `<span class="text-[10px] px-1.5 py-0.5 rounded bg-orange-50 text-orange-700 border border-orange-200 font-bold">FB Page</span>` : `<span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">Website</span>`;
                return `<div class="p-3 rounded-xl border border-orange-100 bg-orange-50/20 space-y-1.5 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><div class="font-bold text-slate-900 truncate">${esc(s.emp_name)}</div><div class="text-[10px] text-slate-500 font-mono">${esc(s.spend_date)} • ${esc(s.asset_display)}</div></div>
                        <div class="flex items-center gap-1.5 shrink-0">${channelBadge}<button type="button" onclick="MarketingRoi.deleteSpend(${s.id}, '${esc(s.batch_id || '')}')" class="text-rose-500 hover:text-rose-700 p-1 cursor-pointer" title="মুছে ফেলুন"><i class="fa-solid fa-trash-can"></i></button></div>
                    </div>
                    <div class="flex items-center justify-between pt-1 border-t border-orange-100 font-mono text-[11px]">
                        <span class="font-black text-orange-600">$${fmt(s.amount_usd)}</span>
                        <span class="font-bold text-slate-800">৳${fmt(s.amount)}</span>
                        <span class="font-sans text-[10px] text-slate-500 truncate" style="max-width:120px;">${esc(s.campaign_name)}</span>
                    </div>
                </div>`;
            }).join('');
        }
        if (!tbody) return;
        tbody.innerHTML = spends.map(s => {
            const dateDisplay = s.date_range_label ? `<span class="text-[10px] text-orange-700 bg-orange-50 px-1.5 py-0.5 rounded font-bold">${esc(s.date_range_label)}</span><br><span class="text-[10px] text-slate-400">${esc(s.spend_date)}</span>` : esc(s.spend_date);
            const channelBadge = (s.channel_type === 'facebook_page') ? `<span class="text-[10px] px-1.5 py-0.5 rounded bg-orange-50 text-orange-700 border border-orange-200 font-bold">FB Page</span>` : `<span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold">Website</span>`;
            return `<tr class="hover:bg-orange-50/30 transition"><td class="p-2.5 font-bold text-slate-700 text-xs whitespace-nowrap">${dateDisplay}</td><td class="p-2.5 font-bold text-slate-900">${esc(s.emp_name)}</td><td class="p-2.5">${channelBadge}<div class="font-semibold text-slate-700 text-xs mt-0.5">${esc(s.asset_display)}</div></td><td class="p-2.5 font-black text-orange-600 whitespace-nowrap">$${fmt(s.amount_usd)}</td><td class="p-2.5 font-black text-slate-900 whitespace-nowrap">৳${fmt(s.amount)}</td><td class="p-2.5 text-xs text-slate-600">${esc(s.campaign_name)}</td><td class="p-2.5 text-center"><button type="button" onclick="MarketingRoi.deleteSpend(${s.id}, '${esc(s.batch_id || '')}')" class="text-rose-500 hover:text-rose-700 p-1 rounded hover:bg-rose-50 transition cursor-pointer" title="মুছে ফেলুন"><i class="fa-solid fa-trash-can"></i></button></td></tr>`;
        }).join('');
    }

    const bdDateStr = (offsetDays = 0) => {
        const d = new Date(Date.now() + offsetDays * 86400000);
        return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka', year: 'numeric', month: '2-digit', day: '2-digit' }).format(d);
    };

    function setPreset(p) {
        const today = bdDateStr(0), fromInput = document.getElementById('roi-date-from'), toInput = document.getElementById('roi-date-to');
        if (!fromInput || !toInput) return;
        ['today', 'yesterday', 'last_7_days', 'this_month'].forEach(id => {
            const btn = document.getElementById('pill-' + id);
            if (btn) btn.className = (id === p) ? 'px-2.5 py-1 rounded-lg bg-white text-orange-700 font-black shadow-sm transition cursor-pointer' : 'px-2.5 py-1 rounded-lg hover:bg-white transition cursor-pointer';
        });
        toInput.value = today;
        if (p === 'today') fromInput.value = today;
        else if (p === 'yesterday') { const y = bdDateStr(-1); fromInput.value = y; toInput.value = y; }
        else if (p === 'last_7_days') fromInput.value = bdDateStr(-6);
        else if (p === 'this_month') fromInput.value = today.slice(0, 8) + '01';
        reload();
    }

    function setDateMode(mode) {
        currentDateMode = mode;
        const bSingle = document.getElementById('btn-mode-single'), bRange = document.getElementById('btn-mode-range');
        const act = 'py-1.5 px-3 rounded-lg font-bold text-xs bg-white text-blue-700 shadow-sm transition', inact = 'py-1.5 px-3 rounded-lg font-bold text-xs text-slate-600 hover:text-slate-900 transition';
        if (bSingle) bSingle.className = mode === 'single' ? act : inact;
        if (bRange) bRange.className = mode === 'single' ? inact : act;
        document.getElementById('spend-date-single-wrap')?.classList.toggle('hidden', mode !== 'single');
        document.getElementById('spend-date-range-wrap')?.classList.toggle('hidden', mode === 'single');
        if (mode !== 'single') calcRangeDays();
    }

    function calcRangeDays() {
        const s = document.getElementById('spend-date-start')?.value, e = document.getElementById('spend-date-end')?.value, badge = document.getElementById('range-days-badge');
        if (s && e && badge) badge.textContent = `${Math.max(1, Math.round((new Date(e) - new Date(s)) / (1000 * 60 * 60 * 24)) + 1)} দিন`;
    }

    function onEmployeeChange() {
        const empId = Number(document.getElementById('spend-employee')?.value || 0), ctSel = document.getElementById('spend-channel-type'), prSel = document.getElementById('spend-asset-preset');
        const nameInput = document.getElementById('spend-channel-name');
        if (!prSel || !ctSel) return;
        const presetObj = EMP_PRESETS[empId] || { ct: ctSel.value, list: [{ val: 'সাধারণ বিজ্ঞাপন', txt: '📌 সাধারণ বিজ্ঞাপন' }] };
        ctSel.value = presetObj.ct;
        prSel.innerHTML = presetObj.list.map(p => `<option value="${esc(p.val)}" data-lpid="${p.lpid || ''}">${esc(p.txt)}</option>`).join('') + '<option value="__custom__">✍️ কাস্টম নাম লিখুন...</option>';
        if (presetObj.list[0] && nameInput) nameInput.value = presetObj.list[0].val;
    }

    function onAssetPresetChange() {
        const prSel = document.getElementById('spend-asset-preset'), nameInput = document.getElementById('spend-channel-name');
        if (!prSel || !nameInput) return;
        if (prSel.value !== '__custom__') nameInput.value = prSel.value; else { nameInput.value = ''; nameInput.focus(); }
    }

    function calcFromUsd() {
        const usd = parseFloat(document.getElementById('spend-amount-usd')?.value || 0), rate = parseFloat(document.getElementById('spend-exchange-rate')?.value || 135), bdt = document.getElementById('spend-amount-bdt');
        if (bdt && usd > 0) bdt.value = (usd * rate).toFixed(2);
    }

    function calcFromBdt() {
        const bdt = parseFloat(document.getElementById('spend-amount-bdt')?.value || 0), rate = parseFloat(document.getElementById('spend-exchange-rate')?.value || 135), usd = document.getElementById('spend-amount-usd');
        if (usd && bdt > 0 && rate > 0) usd.value = (bdt / rate).toFixed(2);
    }

    function openSpendModal() {
        document.getElementById('spend-modal')?.classList.remove('hidden');
        onEmployeeChange();
    }
    function closeSpendModal() { document.getElementById('spend-modal')?.classList.add('hidden'); }

    async function submitSpend() {
        const mode = currentDateMode, startDate = (mode === 'single') ? document.getElementById('spend-date-single')?.value : document.getElementById('spend-date-start')?.value;
        const endDate = (mode === 'single') ? startDate : document.getElementById('spend-date-end')?.value, splitDaily = document.getElementById('spend-split-daily')?.checked || false;
        const empId = document.getElementById('spend-employee')?.value || null, chType = document.getElementById('spend-channel-type')?.value || 'landing_page';
        const chName = document.getElementById('spend-channel-name')?.value || '', prOpt = document.getElementById('spend-asset-preset')?.selectedOptions[0];
        const lpId = prOpt?.getAttribute('data-lpid') || null, usd = parseFloat(document.getElementById('spend-amount-usd')?.value || 0);
        const rate = parseFloat(document.getElementById('spend-exchange-rate')?.value || 135), bdt = parseFloat(document.getElementById('spend-amount-bdt')?.value || 0);
        const platform = document.getElementById('spend-platform')?.value || 'facebook', campaign = document.getElementById('spend-campaign')?.value.trim() || 'Facebook Ads', notes = document.getElementById('spend-notes')?.value.trim() || '';

        if (!bdt || bdt <= 0) return alert('সঠিক খরচের পরিমাণ (ডলার বা টাকা) প্রদান করুন।');
        const btn = document.getElementById('btn-submit-spend');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সেভ হচ্ছে...'; }

        try {
            const data = await api({
                action: 'log_spend',
                spend: { date_mode: mode, start_date: startDate, end_date: endDate, split_daily: splitDaily, employee_id: empId, channel_type: chType, channel_name: chName, landing_page_id: lpId, amount_usd: usd, exchange_rate: rate, amount_bdt: bdt, platform, campaign_name: campaign, notes }
            });
            if (!data.success) throw new Error(data.message || 'সংরক্ষণ ব্যর্থ হয়েছে।');
            closeSpendModal();
            await reload();
        } catch (e) { alert(e.message); } 
        finally { if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> কস্টিং সেভ করুন'; } }
    }

    async function deleteSpend(id, batchId) {
        const msg = batchId ? 'এই এন্ট্রিটি একটি ডেট রেঞ্জ ব্যাচের অংশ। পুরো ব্যাচটি মুছে ফেলতে চান?' : 'আপনি কি নিশ্চিত যে এই খরচ এন্ট্রিটি মুছে ফেলতে চান?';
        if (!confirm(msg)) return;
        try {
            const data = await api({ action: 'delete_spend', id, batch_id: batchId || null });
            if (!data.success) throw new Error(data.message || 'মুছে ফেলা ব্যর্থ হয়েছে।');
            await reload();
        } catch (e) { alert(e.message); }
    }

    return { init, reload, setPreset, setDateMode, calcRangeDays, onEmployeeChange, onAssetPresetChange, onChannelTypeChange: onEmployeeChange, calcFromUsd, calcFromBdt, openSpendModal, closeSpendModal, submitSpend, deleteSpend };
})();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { MarketingRoi.init(); });
} else {
    MarketingRoi.init();
}
