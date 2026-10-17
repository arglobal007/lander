/**
 * Sector 2: Courier Entry Client Logic (Single & Bulk Dispatch)
 * Enhanced with Air Global BD Mini Zero-Latency Parser & Inline Cell Editing.
 * Complies with 200-300 lines limit (< 220 lines, FAANG Rule 3 compliant).
 * @version 2.2.0
 */

let currentParsedBulkRows = [];
let pathaoCitiesCache = null;

const $ = (id) => document.getElementById(id);
const escapeHtml = (str) => (str || '').toString().replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

function getStatusBadge(health) {
    const map = { ready: 'bg-emerald-100 text-emerald-800">Ready', warning: 'bg-amber-100 text-amber-800">Warning', problem: 'bg-rose-100 text-rose-800">Invalid' };
    return `<span class="px-2 py-0.5 rounded text-[10px] font-bold ${map[health] || map.problem}</span>`;
}

function switchEntryTab(tab) {
    const isSingle = tab === 'single';
    $('panelSingleEntry').classList.toggle('hidden', !isSingle);
    $('panelBulkEntry').classList.toggle('hidden', isSingle);
    const base = 'px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm flex items-center gap-1.5 sm:gap-2 whitespace-nowrap border-b-2 ';
    $('tabBtnSingle').className = base + (isSingle ? 'font-bold border-orange-600 text-orange-600' : 'font-semibold border-transparent text-gray-500 hover:text-gray-700');
    $('tabBtnBulk').className = base + (!isSingle ? 'font-bold border-orange-600 text-orange-600' : 'font-semibold border-transparent text-gray-500 hover:text-gray-700');
}

async function parseBulkText() {
    const raw = $('bulkRawInput').value.trim();
    if (!raw) return alert('দয়া করে অর্ডার টেক্সট পেস্ট করুন।');
    const btn = $('btnParseBulk');
    btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> পার্স হচ্ছে...';

    try {
        if (typeof window.CourierDeterministicParser !== 'undefined') {
            const parsed = window.CourierDeterministicParser.parseBulk(raw);
            currentParsedBulkRows = (parsed.rows || []).map(r => ({ ...r, selected: r.health !== 'problem' }));
            updateBulkStats(parsed.stats); checkBulkDuplicates(currentParsedBulkRows);
        } else {
            const res = await fetch('api_courier_entry.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ action: 'parse_bulk', text: raw }) });
            const d = await res.json();
            if (!d.success) throw new Error(d.message || 'পার্স করতে সমস্যা হয়েছে');
            currentParsedBulkRows = (d.rows || []).map(r => ({ ...r, selected: r.health !== 'problem' }));
            updateBulkStats(d.stats); checkBulkDuplicates(currentParsedBulkRows);
        }
        renderBulkTable(currentParsedBulkRows);
        $('bulkResultsContainer').classList.remove('hidden');
    } catch (e) { alert('❌ ' + e.message); }
    finally { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles"></i> পার্স ও যাচাই করুন'; }
}

function updateBulkStats(stats) {
    if (!stats) return;
    ['Total', 'Ready', 'Warnings', 'Problems'].forEach(k => {
        const el = $('statBulk' + k); if (el) el.textContent = stats[k.toLowerCase()] || 0;
    });
    const banner = $('bulkFixBanner'), bText = $('bulkFixBannerText');
    const needFix = ((stats.problems || 0) > 0 || (stats.warnings || 0) > 0);
    if (banner) banner.classList.toggle('hidden', !needFix);
    if (bText && needFix) bText.textContent = `${stats.problems + stats.warnings}টি পার্সেল-এ সংশোধন প্রয়োজন (${stats.problems}টি সমস্যা, ${stats.warnings}টি সতর্কবার্তা)`;
}

function checkBulkDuplicates(rows) {
    const counts = {};
    rows.forEach(r => {
        const ph = (r.customer_phone || '').replace(/\D/g, '');
        if (ph.length === 11) counts[ph] = (counts[ph] || 0) + 1;
    });
    rows.forEach(r => {
        const ph = (r.customer_phone || '').replace(/\D/g, '');
        if (ph.length === 11 && counts[ph] > 1) r.in_batch_dup = true;
    });

    const unique = Object.keys(counts);
    if (!unique.length) return;
    fetch('api_courier_entry.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({ action: 'check_duplicates_bulk', phones: unique }) })
        .then(res => res.json()).then(d => {
            if (d.success && d.duplicates) {
                let found = false;
                rows.forEach(r => {
                    const ph = (r.customer_phone || '').replace(/\D/g, '');
                    if (d.duplicates[ph]?.length) { r.existing_dup = true; found = true; }
                });
                if (found) renderBulkTable(rows);
            }
        }).catch(() => {});
}

function recalculateStats() {
    let ready = 0, warnings = 0, problems = 0;
    currentParsedBulkRows.forEach(r => {
        if (r.health === 'ready') ready++; else if (r.health === 'warning') warnings++; else problems++;
    });
    updateBulkStats({ total: currentParsedBulkRows.length, ready, warnings, problems });
}

function toggleSelectAllBulk(checked) {
    currentParsedBulkRows.forEach((r, i) => {
        r.selected = checked;
        const cb = $(`cbBulkRow_${i}`); if (cb) cb.checked = checked;
        const tr = $(`bulkRow-${i}`); if (tr) tr.classList.toggle('opacity-50', !checked);
    });
}

function toggleRowSelect(idx, checked) {
    if (!currentParsedBulkRows[idx]) return;
    currentParsedBulkRows[idx].selected = checked;
    const tr = $(`bulkRow-${idx}`); if (tr) tr.classList.toggle('opacity-50', !checked);
}

function updateBulkField(idx, field, val) {
    if (!currentParsedBulkRows[idx]) return;
    currentParsedBulkRows[idx][field] = val;
    if (field === 'customer_phone') {
        const ph = (val || '').replace(/\D/g, '');
        currentParsedBulkRows[idx].customer_phone = ph;
        currentParsedBulkRows[idx].health = (!/^01[3-9]\d{8}$/.test(ph)) ? 'problem' :
            (currentParsedBulkRows[idx].amount > 0 && currentParsedBulkRows[idx].shipping_address.length >= 5 ? 'ready' : currentParsedBulkRows[idx].health);
        recalculateStats(); updateRowStatusBadge(idx);
    } else if (field === 'amount') {
        currentParsedBulkRows[idx].amount = parseFloat(val) || 0;
        if (currentParsedBulkRows[idx].amount <= 0 && currentParsedBulkRows[idx].health === 'ready') currentParsedBulkRows[idx].health = 'warning';
        recalculateStats(); updateRowStatusBadge(idx);
    }
}

function updateRowStatusBadge(idx) {
    const r = currentParsedBulkRows[idx], el = $(`bulkStatus_${idx}`);
    if (el && r) el.innerHTML = getStatusBadge(r.health);
}

function removeBulkRow(idx) {
    if (!confirm('এই পার্সেলটি তালিকা থেকে মুছে ফেলতে চান?')) return;
    currentParsedBulkRows.splice(idx, 1);
    currentParsedBulkRows.forEach((r, i) => { r.id = i + 1; });
    recalculateStats(); renderBulkTable(currentParsedBulkRows);
}

function renderBulkTable(rows) {
    const tbody = $('bulkTableBody');
    if (!tbody) return;
    tbody.innerHTML = rows.map((r, i) => {
        const dist = r.district ? `<span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-orange-50 text-orange-700 border border-orange-200">${escapeHtml(r.district)}</span>` : `<span class="text-slate-400 italic text-[11px]">অটো</span>`;
        const thana = r.thana ? `<span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">${escapeHtml(r.thana)}</span>` : `<span class="text-slate-400 italic text-[11px]">সদর</span>`;
        const secPh = r.secondary_phone ? `<span class="ml-1 px-1.5 py-0.2 rounded text-[10px] font-mono bg-blue-100 text-blue-800 border border-blue-200" title="বিকল্প ফোন: ${escapeHtml(r.secondary_phone)}">📞 +1</span>` : '';
        const dup = (r.in_batch_dup || r.existing_dup) ? `<span class="ml-1 px-1.5 py-0.2 rounded text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300" title="${r.in_batch_dup ? 'এই ব্যাচেই রয়েছে' : 'পূর্বে অর্ডার করা হয়েছে'}">⚠️ ডুপ্লিকেট</span>` : '';
        const isChecked = r.selected !== false;
        const fixBtn = (r.health !== 'ready') ? `<button type="button" onclick="openFixWizard(${i})" class="p-1 text-amber-600 hover:text-amber-800 transition mr-1 cursor-pointer" title="ফিক্স উইজার্ড"><i class="fa-solid fa-wand-magic-sparkles text-xs"></i></button>` : '';

        return `
            <tr class="hover:bg-gray-50/80 transition ${isChecked ? '' : 'opacity-50'}" id="bulkRow-${i}">
                <td class="p-2.5 text-center"><input type="checkbox" id="cbBulkRow_${i}" ${isChecked ? 'checked' : ''} onchange="toggleRowSelect(${i}, this.checked)" class="rounded text-orange-600 focus:ring-orange-500 cursor-pointer"></td>
                <td class="p-2.5"><input type="text" value="${escapeHtml(r.customer_name)}" onchange="updateBulkField(${i}, 'customer_name', this.value)" class="w-full text-xs font-semibold px-2 py-1 rounded border border-gray-200 focus:border-orange-500 focus:outline-none bg-white"></td>
                <td class="p-2.5"><div class="flex items-center"><input type="text" value="${escapeHtml(r.customer_phone)}" onchange="updateBulkField(${i}, 'customer_phone', this.value)" class="w-28 text-xs font-mono font-bold px-2 py-1 rounded border border-gray-200 focus:border-orange-500 focus:outline-none bg-white">${secPh}${dup}</div></td>
                <td class="p-2.5">${dist}</td>
                <td class="p-2.5">${thana}</td>
                <td class="p-2.5"><input type="text" value="${escapeHtml(r.shipping_address)}" onchange="updateBulkField(${i}, 'shipping_address', this.value)" class="w-full text-xs px-2 py-1 rounded border border-gray-200 focus:border-orange-500 focus:outline-none bg-white truncate" title="${escapeHtml(r.shipping_address)}"></td>
                <td class="p-2.5"><div class="flex items-center"><span class="text-xs text-gray-500 mr-1">৳</span><input type="number" min="0" value="${r.amount}" onchange="updateBulkField(${i}, 'amount', parseFloat(this.value)||0)" class="w-20 text-xs font-bold font-mono px-2 py-1 rounded border border-gray-200 focus:border-orange-500 focus:outline-none bg-white text-orange-600"></div></td>
                <td class="p-2.5 text-center" id="bulkStatus_${i}">${getStatusBadge(r.health)}</td>
                <td class="p-2.5 text-center"><div class="flex items-center justify-center">${fixBtn}<button type="button" onclick="removeBulkRow(${i})" class="p-1 text-gray-400 hover:text-rose-600 transition cursor-pointer" title="মুছুন"><i class="fa-solid fa-trash-can text-xs"></i></button></div></td>
            </tr>`;
    }).join('');
}

async function pushReadyBulkParcels() {
    const ready = currentParsedBulkRows.filter(r => r.selected !== false && r.health !== 'problem');
    if (!ready.length) return alert('বুকিং করার মতো কোনো সঠিক পার্সেল সিলেক্ট করা নেই।');
    if (confirm(`${ready.length} টি পার্সেল কুরিয়ারে সরাসরি বুকিং দিতে চান?`)) executeBulkDispatch(ready, true);
}

async function saveBulkOrdersOnly() {
    const ready = currentParsedBulkRows.filter(r => r.selected !== false && r.health !== 'problem');
    if (!ready.length) return alert('সেভ করার মতো কোনো সঠিক পার্সেল সিলেক্ট করা নেই।');
    if (confirm(`${ready.length} টি পার্সেল সিস্টেমে Confirmed হিসেবে সেভ করতে চান (কুরিয়ার পুশ ছাড়া)?`)) executeBulkDispatch(ready, false);
}

async function executeBulkDispatch(readyRows, pushToCourier) {
    const btn = $(pushToCourier ? 'btnPushBulk' : 'btnSaveBulkOrders');
    const pContainer = $('bulkProgressBarContainer'), pBar = $('bulkProgressBar'), pText = $('bulkProgressText');
    if (btn) btn.disabled = true;
    pContainer.classList.remove('hidden'); pBar.style.width = '30%'; pText.textContent = `${readyRows.length} টি পার্সেল প্রসেস হচ্ছে...`;

    try {
        const provider = $('bulkCourierProvider').value, branchId = $('bulkBranchSelect')?.value || 0;
        const res = await fetch('api_courier_entry.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'push_bulk_raw', orders: readyRows, provider: provider, branch_id: branchId, skip_courier_push: !pushToCourier })
        });
        const d = await res.json();
        pBar.style.width = '100%'; pText.textContent = d.message || 'সম্পন্ন';
        alert((d.success ? '🎉 ' : '❌ ') + (d.message || 'প্রক্রিয়া শেষ'));
    } catch (e) { alert('❌ ত্রুটি: ' + e.message); }
    finally { if (btn) btn.disabled = false; }
}

function loadSampleBulk() {
    $('bulkRawInput').value = `মোঃ নাঈম ইসলাম, 01711223344, বাড়ি #১২, রোড #৫, ধানমন্ডি, ঢাকা, ৭৫০ টাকা\nজান্নাতুল ফেরদৌস, 01822334455, নিউ মার্কেট এলাকা, খুলনা সদর, ৮২০ টাকা | কল করে ডেলিভারি\nসাকিব আল হাসান, 01933445566, স্টেশন রোড, যশোর, ৬০০ টাকা, দেখে টাকা দিবে`;
}
