/**
 * Sector 2: Courier AI Fast Parse & Single Entry Handler
 * Client-Side Deterministic Auto-Fill, Live Duplicate Phone Radar & Dual Dispatch.
 * Strictly < 220 lines (FAANG Rule 3).
 */

let aiSmartParseTimer = null, dupCheckTimer = null;

const escapeHtml = str => (window.CourierAiRadar?.escapeHtml || ((s) => s))(str);
const setRadarBadge = (id, active, activeHtml, defHtml, isMono = false) => window.CourierAiRadar?.setRadarBadge?.(id, active, activeHtml, defHtml, isMono);
const updateAiRadarBadges = (p) => window.CourierAiRadar?.updateAiRadarBadges?.(p);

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
    if (p.product_name) window._detectedProductName = p.product_name;

    if (typeof setDistrictAndThana === 'function') await setDistrictAndThana(p.district || '', p.thana || '');
    updateAiRadarBadges(p);
    const swapEl = document.getElementById('swapAlert');
    if (swapEl) swapEl.classList.toggle('hidden', !p.was_swapped);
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
    if (!txt) return alert('দয়া করে কাস্টমারের মেসেজ বা ঠিকানা পেস্ট করুন।');
    await triggerSmartParse(txt);
}

async function pasteFromClipboard() {
    try {
        const text = await navigator.clipboard.readText();
        if (!text || !text.trim()) return alert('ক্লিপবোর্ডে কোনো টেক্সট পাওয়া যায়নি।');
        const input = document.getElementById('smartInputText');
        if (input) input.value = text;
        await triggerSmartParse(text);
    } catch { alert('ক্লিপবোর্ড পড়ার অনুমতি দিন অথবা ইনপুট বক্সে ম্যানুয়ালি পেস্ট করুন।'); }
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

const onSinglePhoneInput = val => checkPhoneDuplicates(normalizePhone(val));

function validateSinglePhone() {
    const el = document.getElementById('custPhone');
    if (!el) return;
    el.value = normalizePhone(el.value);
    checkPhoneDuplicates(el.value);
}

const checkPhoneDuplicates = phone => window.CourierAiRadar?.checkPhoneDuplicates?.(phone);

async function submitSingleOrder(pushToCourier = true) {
    const form = document.getElementById('singleParcelForm');
    if (form && !form.checkValidity()) { form.reportValidity(); return; }
    const name = document.getElementById('custName')?.value.trim(), phone = document.getElementById('custPhone')?.value.trim();
    const address = document.getElementById('custAddress')?.value.trim(), amount = parseFloat(document.getElementById('codAmount')?.value) || 0;
    if (!name || !phone || !address || amount <= 0) return alert('দয়া করে নাম, ফোন, ঠিকানা ও টাকার পরিমাণ সঠিকভাবে পূরণ করুন।');
    const activeBtn = document.getElementById(pushToCourier ? 'btnSingleSubmit' : 'btnSingleSaveOnly'), origHtml = activeBtn ? activeBtn.innerHTML : '';
    if (activeBtn) { activeBtn.disabled = true; activeBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেস হচ্ছে...'; }
    const provider = document.querySelector('input[name="courier_provider"]:checked')?.value || 'steadfast';
    const dist = document.getElementById('custDistrict')?.value.trim() || '', thanaEl = document.getElementById('custThana');
    const thanaText = thanaEl?.selectedOptions[0]?.dataset?.zoneName || thanaEl?.selectedOptions[0]?.textContent || thanaEl?.value || '';
    const cityId = (provider === 'pathao' && window._bdToPathaoCityMap?.[dist]) ? window._bdToPathaoCityMap[dist] : 1;
    const zoneId = (provider === 'pathao') ? (parseInt(thanaEl?.value || '1') || 1) : 1;
    const payload = {
        action: 'push_bulk_raw',
        orders: [{
            customer_name: name, customer_phone: phone, shipping_address: address, amount: amount,
            note: document.getElementById('courierNote')?.value.trim() || '', district: dist, thana: thanaText,
            city_id: cityId, zone_id: zoneId, store_id: parseInt(document.getElementById('pathaoStoreSelect')?.value || '0'),
            assigned_employee_id: parseInt(document.getElementById('singleEmployeeSelect')?.value || '0'),
            product_name: window._detectedProductName || 'Product Parcel',
            source: document.getElementById('singleSourceSelect')?.value || 'Free Order'
        }],
        provider: provider, branch_id: parseInt(document.getElementById('singleBranchSelect')?.value || '1'),
        skip_courier_push: !pushToCourier
    };
    try {
        const res = await fetch('api_courier_entry.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        const d = await res.json();
        if (d.success) {
            const r = (d.results && d.results[0]) ? d.results[0] : {};
            alert(pushToCourier ? `🎉 অর্ডার #${r.order_number || ''} তৈরি ও ${provider.toUpperCase()}-এ বুকিং সম্পন্ন!` : `💾 অর্ডার #${r.order_number || ''} সিস্টেমে Confirmed সেভ হয়েছে (কুরিয়ার পুশ ছাড়া)!`);
            resetSingleForm();
        } else alert('❌ ' + (d.message || 'বুকিং ব্যর্থ হয়েছে।'));
    } catch (err) { alert('❌ সার্ভার সমস্যা: ' + err.message); }
    finally { if (activeBtn) { activeBtn.disabled = false; activeBtn.innerHTML = origHtml; } }
}

const handleSingleSubmit = e => { e.preventDefault(); submitSingleOrder(true); };

function resetSingleForm() {
    window._detectedEmployeeName = ''; window._detectedProductName = '';
    document.getElementById('singleParcelForm')?.reset();
    const empSelect = document.getElementById('singleEmployeeSelect');
    if (empSelect) empSelect.value = '0';
    const smartIn = document.getElementById('smartInputText');
    if (smartIn) smartIn.value = '';
    document.getElementById('swapAlert')?.classList.add('hidden');
    document.getElementById('duplicatePhoneAlert')?.classList.add('hidden');
    if (typeof onDistrictDropdownChange === 'function') onDistrictDropdownChange('');
    updateAiRadarBadges({});
}

function onSingleBranchChange(branchId) {
    const bSel = document.getElementById('singleBranchSelect');
    const storeId = bSel?.selectedOptions[0]?.dataset?.storeId;
    const pStoreSel = document.getElementById('pathaoStoreSelect');
    if (pStoreSel && storeId) pStoreSel.value = storeId;
}

document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('smartInputText');
    if (input) {
        input.addEventListener('input', (e) => {
            clearTimeout(aiSmartParseTimer);
            const val = e.target.value.trim();
            if (val) aiSmartParseTimer = setTimeout(() => triggerSmartParse(val), 200);
        });
    }
});
