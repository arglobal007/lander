/**
 * Sector 2: Courier AI Fast Parse & Single Entry Handler
 * Client-Side Deterministic Auto-Fill, Live Duplicate Phone Radar & Dual Dispatch.
 * Strictly < 220 lines (FAANG Rule 3).
 */

var aiSmartParseTimer = null, dupCheckTimer = null;

var escapeHtml = window.escapeHtml = window.escapeHtml || (str => (window.CourierAiRadar?.escapeHtml || ((s) => (s || '').toString().replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;')))(str));
window.setRadarBadge = window.setRadarBadge || ((id, active, activeHtml, defHtml, isMono = false) => window.CourierAiRadar?.setRadarBadge?.(id, active, activeHtml, defHtml, isMono));
window.updateAiRadarBadges = window.updateAiRadarBadges || ((p) => window.CourierAiRadar?.updateAiRadarBadges?.(p));

async function applySingleParsedData(p) {
    if (p.customer_name) document.getElementById('custName').value = p.customer_name;
    if (p.customer_phone) {
        document.getElementById('custPhone').value = p.customer_phone;
        checkPhoneDuplicates(p.customer_phone);
    }
    if (p.shipping_address) document.getElementById('custAddress').value = p.shipping_address;
    if (p.amount > 0) document.getElementById('codAmount').value = p.amount;
    if (p.note) appendNote(p.note);
    if (p.secondary_phone) appendNote('বিকল্প ফোন: ' + p.secondary_phone);

    if (p.employee_name) {
        window._detectedEmployeeName = p.employee_name;
        const empSelect = document.getElementById('singleEmployeeSelect');
        if (empSelect && Array.isArray(window._allEmployeesMap)) {
            const needle = p.employee_name.toLowerCase().trim();
            const matched = window._allEmployeesMap.find(e => (e.name || '').toLowerCase().includes(needle) || needle.includes((e.name || '').toLowerCase()));
            if (matched) empSelect.value = matched.id;
        }
    }
    if (p.product_name) {
        window._detectedProductName = p.product_name;
        const prodSelect = document.getElementById('singleProductSelect');
        if (prodSelect && Array.isArray(window._allProductsMap)) {
            const needle = p.product_name.toLowerCase().trim();
            const matched = window._allProductsMap.find(pr => {
                const pn = (pr.name || '').toLowerCase();
                return pn.includes(needle) || needle.includes(pn) || 
                       (needle.includes('ডায়াপার') && pn.includes('ডায়াপার')) ||
                       (needle.includes('বালিশ') && pn.includes('বালিশ')) ||
                       (needle.includes('কম্বল') && pn.includes('কম্বল'));
            });
            if (matched) {
                prodSelect.value = matched.name;
                const b = document.getElementById('productStatusBadge');
                if (b) { b.textContent = 'এআই-শনাক্ত'; b.className = 'text-[10px] text-emerald-700 font-bold bg-emerald-100 px-1.5 py-0.5 rounded'; }
            }
        }
    }
    const variantParts = [p.size, p.color].filter(Boolean);
    if (variantParts.length) {
        const vEl = document.getElementById('custVariant');
        if (vEl) vEl.value = variantParts.join(', ');
        appendNote(`ভ্যারিয়েন্ট: ${variantParts.join(', ')}`);
    }

    if (typeof setDistrictAndThana === 'function') await setDistrictAndThana(p.district || '', p.thana || '');
    updateAiRadarBadges(p);
    const swapEl = document.getElementById('swapAlert');
    if (swapEl) swapEl.classList.toggle('hidden', !p.was_swapped);
}

function onSingleProductSelectChange(sel) {
    const val = sel.value;
    window._detectedProductName = val;
    const opt = sel.selectedOptions[0];
    const price = parseFloat(opt?.dataset?.price || '0');
    const codIn = document.getElementById('codAmount');
    if (price > 0 && codIn && (!codIn.value || parseFloat(codIn.value) === 0)) {
        codIn.value = price;
    }
    const b = document.getElementById('productStatusBadge');
    if (b) {
        b.textContent = val ? 'ম্যানুয়াল সিলেক্ট' : 'অটো-শনাক্ত';
        b.className = val ? 'text-[10px] text-blue-700 font-bold bg-blue-100 px-1.5 py-0.5 rounded' : 'text-[10px] text-orange-600 font-bold bg-orange-100 px-1.5 py-0.5 rounded';
    }
}

async function triggerSmartParse(text) {
    if (!text || !text.trim()) return false;
    if (typeof window.CourierDeterministicParser !== 'undefined') {
        const parsed = window.CourierDeterministicParser.parseSingle(text);
        if (parsed && (parsed.customer_phone || parsed.customer_name || parsed.shipping_address)) {
            await applySingleParsedData(parsed);
            return true;
        }
    }

    const btn = document.querySelector('button[onclick*="triggerManualAiParse"]');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> পার্স হচ্ছে...'; }
    try {
        const res = await fetch('api_courier_entry.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'parse_single', text }) });
        const d = await res.json();
        if (d.success && d.parsed) { await applySingleParsedData(d.parsed); return true; }
        return false;
    } catch (err) {
        console.error('AI Smart Parse fallback failed:', err); return false;
    } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
    }
}

async function triggerManualAiParse() {
    const txt = document.getElementById('smartInputText')?.value.trim();
    if (!txt) {
        if (window.courierToast) window.courierToast('দয়া করে কাস্টমারের মেসেজ বা ঠিকানা পেস্ট করুন।', 'error');
        else alert('দয়া করে কাস্টমারের মেসেজ বা ঠিকানা পেস্ট করুন।');
        return;
    }
    await triggerSmartParse(txt);
}

async function pasteFromClipboard() {
    try {
        const text = await navigator.clipboard.readText();
        if (!text || !text.trim()) {
            if (window.courierToast) window.courierToast('ক্লিপবোর্ডে কোনো টেক্সট পাওয়া যায়নি।', 'info');
            else alert('ক্লিপবোর্ডে কোনো টেক্সট পাওয়া যায়নি।');
            return;
        }
        const input = document.getElementById('smartInputText');
        if (input) input.value = text;
        await triggerSmartParse(text);
    } catch {
        if (window.courierToast) window.courierToast('ক্লিপবোর্ড পড়ার অনুমতি দিন অথবা ম্যানুয়ালি পেস্ট করুন।', 'info');
        else alert('ক্লিপবোর্ড পড়ার অনুমতি দিন অথবা ইনপুট বক্সে ম্যানুয়ালি পেস্ট করুন।');
    }
}

function swapNameAddress() {
    const n = document.getElementById('custName'), a = document.getElementById('custAddress');
    if (!n || !a) return;
    const tmp = n.value; n.value = a.value; a.value = tmp;
    document.getElementById('swapAlert')?.classList.add('hidden');
}

function appendNote(txt) {
    const el = document.getElementById('courierNote');
    if (!el || !txt) return;
    const curr = (el.value || '').trim();
    el.value = !curr ? txt : (curr.includes(txt) ? curr : `${curr} | ${txt}`);
}

function normalizePhone(val) {
    let num = (val || '').replace(/\D/g, '');
    if (num.startsWith('8801') && num.length === 13) num = num.substring(2);
    if (num.length === 10 && num.startsWith('1')) num = '0' + num;
    return num;
}

var onSinglePhoneInput = val => checkPhoneDuplicates(normalizePhone(val));

function validateSinglePhone() {
    const el = document.getElementById('custPhone');
    if (!el) return;
    el.value = normalizePhone(el.value);
    checkPhoneDuplicates(el.value);
}

var checkPhoneDuplicates = phone => window.CourierAiRadar?.checkPhoneDuplicates?.(phone);

async function submitSingleOrder(pushToCourier = true) {
    const form = document.getElementById('singleParcelForm');
    if (form && !form.checkValidity()) { form.reportValidity(); return; }
    const name = document.getElementById('custName')?.value.trim(), phone = document.getElementById('custPhone')?.value.trim();
    const address = document.getElementById('custAddress')?.value.trim(), amount = parseFloat(document.getElementById('codAmount')?.value) || 0;
    if (!name || !phone || !address || amount <= 0) {
        if (window.courierToast) window.courierToast('দয়া করে নাম, ফোন, ঠিকানা ও টাকার পরিমাণ সঠিকভাবে পূরণ করুন।', 'error');
        else alert('দয়া করে নাম, ফোন, ঠিকানা ও টাকার পরিমাণ সঠিকভাবে পূরণ করুন।');
        return;
    }
    const activeBtn = document.getElementById(pushToCourier ? 'btnSingleSubmit' : 'btnSingleSaveOnly'), origHtml = activeBtn ? activeBtn.innerHTML : '';
    if (activeBtn) { activeBtn.disabled = true; activeBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেস হচ্ছে...'; }
    const provider = document.querySelector('input[name="courier_provider"]:checked')?.value || 'steadfast';
    const dist = document.getElementById('custDistrict')?.value.trim() || '', thanaEl = document.getElementById('custThana');
    const thanaText = thanaEl?.selectedOptions[0]?.dataset?.zoneName || thanaEl?.selectedOptions[0]?.textContent || thanaEl?.value || '';
    const cityId = (provider === 'pathao' && window._bdToPathaoCityMap?.[dist]) ? window._bdToPathaoCityMap[dist] : 1;
    const zoneId = (provider === 'pathao') ? (parseInt(thanaEl?.value || '1') || 1) : 1;
    const selectedProd = document.getElementById('singleProductSelect')?.value || window._detectedProductName || 'Product Parcel';
    const custVariant = document.getElementById('custVariant')?.value.trim();
    let finalNote = document.getElementById('courierNote')?.value.trim() || '';
    if (custVariant && !finalNote.includes(custVariant)) {
        finalNote = (finalNote ? finalNote + ' | ' : '') + `ভ্যারিয়েন্ট: ${custVariant}`;
    }

    const payload = {
        action: 'push_bulk_raw',
        orders: [{
            customer_name: name, customer_phone: phone, shipping_address: address, amount: amount,
            note: finalNote, variant: custVariant || '', district: dist, thana: thanaText,
            city_id: cityId, zone_id: zoneId, store_id: parseInt(document.getElementById('pathaoStoreSelect')?.value || '0'),
            assigned_employee_id: parseInt(document.getElementById('singleEmployeeSelect')?.value || '0'),
            fb_page_id: parseInt(document.getElementById('singleFbPageSelect')?.value || '0'),
            invoice_id: document.getElementById('invoiceId')?.value.trim() || '',
            product_name: selectedProd,
            source: document.getElementById('singleSourceSelect')?.value || 'Facebook Direct'
        }],
        provider: provider, branch_id: parseInt(document.getElementById('singleBranchSelect')?.value || '1'),
        skip_courier_push: !pushToCourier
    };
    try {
        const res = await fetch('api_courier_entry.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        const rawText = await res.text();
        let d;
        try { d = JSON.parse(rawText); } catch (_) { throw new Error(`HTTP ${res.status} — সার্ভার থেকে অবৈধ রেসপন্স এসেছে`); }
        const r = (d.results && d.results[0]) ? d.results[0] : {};
        const bookingOk = Boolean(d.success) && (!pushToCourier || r.success !== false);
        if (bookingOk) {
            const successMsg = pushToCourier ? `🎉 অর্ডার #${r.order_number || ''} তৈরি ও ${provider.toUpperCase()}-এ বুকিং সম্পন্ন!` : `💾 অর্ডার #${r.order_number || ''} সিস্টেমে Confirmed সেভ হয়েছে!`;
            if (window.courierToast) window.courierToast(successMsg, 'success');
            else alert(successMsg);
            if (pushToCourier && d.results && d.results.length) {
                window.CourierInstantManifestModal?.show(d.results, provider);
            }
            resetSingleForm();
        } else {
            const failMsg = r.message || d.message || 'বুকিং ব্যর্থ হয়েছে।';
            if (window.courierToast) window.courierToast(failMsg, 'error');
            else alert('❌ ' + failMsg);
        }
    } catch (err) {
        if (window.courierToast) window.courierToast('সার্ভার সমস্যা: ' + err.message, 'error');
        else alert('❌ সার্ভার সমস্যা: ' + err.message);
    }
    finally { if (activeBtn) { activeBtn.disabled = false; activeBtn.innerHTML = origHtml; } }
}

var handleSingleSubmit = e => { e.preventDefault(); submitSingleOrder(true); };

function resetSingleForm() {
    window._detectedEmployeeName = ''; window._detectedProductName = '';
    document.getElementById('singleParcelForm')?.reset();
    const empSelect = document.getElementById('singleEmployeeSelect');
    if (empSelect) empSelect.value = '0';
    if (typeof window.resetCourierFbCombobox === 'function') {
        window.resetCourierFbCombobox();
    }
    const invEl = document.getElementById('invoiceId');
    if (invEl) invEl.value = '';
    const prodSelect = document.getElementById('singleProductSelect');
    if (prodSelect) prodSelect.value = '';
    const vEl = document.getElementById('custVariant');
    if (vEl) vEl.value = '';
    const prodBadge = document.getElementById('productStatusBadge');
    if (prodBadge) { prodBadge.textContent = 'অটো-শনাক্ত'; prodBadge.className = 'text-[10px] text-orange-600 font-bold bg-orange-100 px-1.5 py-0.5 rounded'; }
    const smartIn = document.getElementById('smartInputText');
    if (smartIn) smartIn.value = '';
    document.getElementById('swapAlert')?.classList.add('hidden');
    document.getElementById('duplicatePhoneAlert')?.classList.add('hidden');
    if (typeof onDistrictDropdownChange === 'function') onDistrictDropdownChange('');
    const distBadge = document.getElementById('districtStatusBadge');
    if (distBadge) { distBadge.textContent = 'অটো-শনাক্ত'; distBadge.className = 'text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded transition'; }
    const thanaBadge = document.getElementById('thanaStatusBadge');
    if (thanaBadge) { thanaBadge.textContent = 'অটো-শনাক্ত'; thanaBadge.className = 'text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded transition'; }
    updateAiRadarBadges({});
}

function onSingleBranchChange(branchId) {
    const bSel = document.getElementById('singleBranchSelect');
    const storeId = bSel?.selectedOptions[0]?.dataset?.storeId;
    const pStoreSel = document.getElementById('pathaoStoreSelect');
    if (pStoreSel && storeId) pStoreSel.value = storeId;
}

function initSmartInputAutoParse() {
    const input = document.getElementById('smartInputText');
    if (input && !input._smartParseBound) {
        input._smartParseBound = true;
        input.addEventListener('input', (e) => {
            clearTimeout(aiSmartParseTimer);
            const val = e.target.value.trim();
            if (val) aiSmartParseTimer = setTimeout(() => triggerSmartParse(val), 200);
        });
    }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initSmartInputAutoParse);
else initSmartInputAutoParse();
