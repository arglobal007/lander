/**
 * Courier Merchant Modal & Handshake Diagnostic Engine
 * @version 1.0.0
 */
const MerchantModals = (() => {
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function openImportModal() {
        document.getElementById('modalImportPathao')?.classList.remove('hidden');
    }

    function closeImportModal() {
        document.getElementById('modalImportPathao')?.classList.add('hidden');
    }

    async function submitImport(apiFn, reloadFn) {
        const input = document.getElementById('importCidInput');
        const cid = (input?.value || '').trim();
        if (!cid) return alert('অনুগ্রহ করে কনসাইনমেন্ট আইডি লিখুন');

        const btn = document.getElementById('btnSubmitImport');
        const orig = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সিঙ্ক হচ্ছে...';
        }
        try {
            const d = await apiFn('import_consignment', { consignment_id: cid });
            if (!d.success) throw new Error(d.message || 'সিঙ্ক ব্যর্থ');
            alert('🎉 ' + d.message);
            closeImportModal();
            if (input) input.value = '';
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            if (reloadFn) reloadFn();
        } catch (e) {
            alert('❌ ত্রুটি: ' + e.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-down mr-1"></i> সিঙ্ক ও যোগ করুন';
            }
        }
    }

    async function openTrackModal(cid, apiFn, provider = 'pathao') {
        const modal = document.getElementById('modalTrackPathao'), content = document.getElementById('trackModalContent');
        if (!modal || !content) return;
        modal.classList.remove('hidden');
        content.innerHTML = '<div class="p-6 text-center text-gray-400"><i class="fa-solid fa-spinner fa-spin mr-1"></i> লাইভ ট্র্যাকিং লোড হচ্ছে...</div>';
        try {
            const d = await apiFn('track_consignment', { consignment_id: cid, provider });
            const isSf = (d.provider === 'steadfast' || provider === 'steadfast');
            const provBadge = isSf ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-700 text-white">স্টেডফাস্ট লাইভ</span>' : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EA0029] text-white">পাঠাও লাইভ</span>';
            const bgBox = isSf ? 'bg-emerald-50 border-emerald-100' : 'bg-red-50 border-red-100';
            const dotActive = isSf ? 'bg-emerald-600 text-white' : 'bg-[#EA0029] text-white';
            const stagesHtml = (d.timeline || []).map(st => `<div class="relative flex items-start gap-3"><span class="absolute -left-6 top-1 w-5 h-5 rounded-full flex items-center justify-center text-[10px] ${st.status === 'completed' ? 'bg-emerald-600 text-white' : (st.status === 'active' ? dotActive : 'bg-gray-200 text-gray-500')}"><i class="fa-solid ${st.status === 'completed' ? 'fa-check' : 'fa-circle'}"></i></span><div><div class="text-xs font-bold text-gray-900">${esc(st.title)}</div><div class="text-[10px] text-gray-400">${esc(st.time)}</div></div></div>`).join('');
            content.innerHTML = `<div class="space-y-4"><div class="p-3 ${bgBox} rounded-xl border flex items-center justify-between text-xs"><div><span class="text-gray-500">কনসাইনমেন্ট ID:</span> <b class="font-mono text-gray-900">${esc(cid)}</b></div>${provBadge}</div><div class="relative pl-6 space-y-4 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-gray-200">${stagesHtml}</div></div>`;
        } catch (e) {
            content.innerHTML = '<div class="p-4 text-center text-rose-500 text-xs">ট্র্যাকিং লোড ব্যর্থ: ' + esc(e.message) + '</div>';
        }
    }

    function closeTrackModal() {
        document.getElementById('modalTrackPathao')?.classList.add('hidden');
    }

    async function syncAll(apiFn, reloadFn) {
        const btn = document.getElementById('btnSyncAll');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সিঙ্ক হচ্ছে...'; }
        try {
            const d = await apiFn('sync_all_active');
            alert(d.success ? '🎉 ' + d.message : '❌ ' + (d.message || 'সিঙ্ক ব্যর্থ'));
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            if (reloadFn) reloadFn();
        } catch (e) {
            alert('❌ সার্ভার ত্রুটি: ' + e.message);
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        }
    }

    async function testApiConnection(apiFn, reloadFn) {
        const btn = document.getElementById('btnTestApi'), alertBox = document.getElementById('courierHandshakeAlert');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> টেস্ট হচ্ছে...'; }
        if (alertBox) {
            alertBox.className = 'p-3 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl text-xs flex items-center gap-2';
            alertBox.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> লাইভ কুরিয়ার এপিআই হ্যান্ডশেক যাচাই হচ্ছে...';
            alertBox.classList.remove('hidden');
        }

        try {
            const d = await apiFn('test_connection');
            if (!d.success) throw new Error(d.message || 'টেস্ট ব্যর্থ');
            const testsHtml = Object.entries(d.tests || {}).map(([k, v]) => `<span class="px-2.5 py-1 rounded-lg border text-[11px] font-bold ${v.success ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-rose-100 text-rose-800 border-rose-300'}"><b>${esc(v.provider)}:</b> ${esc(v.message)} (${esc(v.latency || '0ms')})</span>`).join('');
            if (alertBox) {
                alertBox.className = 'p-3.5 bg-white border-2 border-emerald-300 text-gray-800 rounded-2xl text-xs shadow-xs';
                alertBox.innerHTML = `<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 w-full"><div class="flex items-center gap-2 font-bold"><i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i> কুরিয়ার হ্যান্ডশেক ফলাফল:</div><div class="flex flex-wrap items-center gap-2">${testsHtml}</div></div>`;
            }
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            if (reloadFn) reloadFn();
        } catch (e) {
            if (alertBox) {
                alertBox.className = 'p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs flex items-center gap-2';
                alertBox.innerHTML = '<i class="fa-solid fa-circle-exclamation text-rose-600"></i> এপিআই টেস্ট ত্রুটি: ' + esc(e.message);
            }
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        }
    }

    function openCreateParcelModal(stores = [], activeStoreId = null) {
        const storeSel = document.getElementById('cpStoreSelect');
        if (storeSel && Array.isArray(stores) && stores.length > 0) {
            storeSel.innerHTML = stores.map(st => `<option value="${esc(st.store_id)}" ${String(st.store_id) === String(activeStoreId) ? 'selected' : ''}>${esc(st.store_name)} (#${esc(st.store_id)})</option>`).join('');
        }
        document.getElementById('modalCreateParcel')?.classList.remove('hidden');
    }

    function closeCreateParcelModal() {
        document.getElementById('modalCreateParcel')?.classList.add('hidden');
    }

    async function submitCreateParcel(apiFn, reloadFn) {
        const provider = document.getElementById('cpProviderSelect')?.value || 'pathao';
        const store_id = document.getElementById('cpStoreSelect')?.value || '';
        const customer_name = (document.getElementById('cpCustomerName')?.value || '').trim();
        const customer_phone = (document.getElementById('cpCustomerPhone')?.value || '').trim();
        const customer_address = (document.getElementById('cpCustomerAddress')?.value || '').trim();
        const cod_amount = Number(document.getElementById('cpCodAmount')?.value || 0);
        const item_weight = Number(document.getElementById('cpItemWeight')?.value || 0.5);
        const item_description = (document.getElementById('cpItemNote')?.value || '').trim();

        if (!customer_name) return alert('অনুগ্রহ করে গ্রাহকের নাম লিখুন');
        if (!customer_phone || customer_phone.length < 11) return alert('সঠিক ১১ ডিজিটের ফোন নম্বর লিখুন');
        if (!customer_address || customer_address.length < 8) return alert('অনুগ্রহ করে পূর্ণাঙ্গ ডেলিভারি ঠিকানা লিখুন');

        const btn = document.getElementById('btnSubmitCreateParcel');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> বুকিং হচ্ছে...'; }

        try {
            const d = await apiFn('create_parcel', {
                provider, store_id, customer_name, customer_phone, customer_address,
                cod_amount, item_weight, item_description
            });
            if (!d.success) throw new Error(d.message || 'বুকিং ব্যর্থ');
            alert(d.message || '🎉 পার্সেল সফলভাবে তৈরি হয়েছে!');
            closeCreateParcelModal();
            ['cpCustomerName', 'cpCustomerPhone', 'cpCustomerAddress', 'cpCodAmount', 'cpItemNote'].forEach(id => {
                const el = document.getElementById(id); if (el) el.value = '';
            });
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
            if (reloadFn) reloadFn();
        } catch (e) {
            alert('❌ পার্সেল বুকিং ত্রুটি: ' + e.message);
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        }
    }

    function openPrintModal(r, storeName = 'Shopno Mart') {
        const area = document.getElementById('printStickerArea');
        if (!area || !r) return;
        const cid = esc(r.consignment_id || r.id || '');
        const cod = Number(r.total_amount || 0).toLocaleString('en-BD');
        const phone = esc(r.customer_phone || '');
        const name = esc(r.customer_name || 'Customer').replace(/^Name:\s*/i, '');
        const addr = esc(r.shipping_address || 'বাংলাদেশ');
        const date = esc(r.dispatched_at || r.order_date || '').slice(0, 10);
        const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${encodeURIComponent(cid)}`;

        area.innerHTML = `<div class="border-b-2 border-black pb-2 flex items-center justify-between"><div><span class="text-xs font-black uppercase tracking-wider text-[#EA0029] flex items-center gap-1"><i class="fa-solid fa-motorcycle"></i> PATHAO COURIER</span><div class="text-[10px] text-gray-600 font-bold mt-0.5">পিকআপ: ${esc(storeName)}</div></div><img src="${qrUrl}" alt="QR" class="w-12 h-12 border border-gray-300 rounded p-0.5" /></div><div class="py-2 border-b border-gray-300"><div class="text-[10px] text-gray-500 font-bold uppercase">প্রাপক / গ্রাহক:</div><div class="font-black text-sm text-gray-900">${name}</div><div class="font-mono font-bold text-xs text-gray-800 mt-0.5"><i class="fa-solid fa-phone text-[10px]"></i> ${phone}</div><div class="text-[11px] text-gray-700 mt-1 leading-snug"><i class="fa-solid fa-location-dot text-[10px]"></i> ${addr}</div></div><div class="pt-2 flex items-center justify-between bg-gray-50 p-2 rounded-lg"><div><div class="text-[9px] text-gray-500 font-bold uppercase">ক্যাশ অন ডেলিভারি (COD)</div><div class="text-xl font-black text-gray-900">৳${cod}</div></div><div class="text-right"><div class="text-[9px] text-gray-500 font-bold">তারিখ: ${date}</div><div class="font-mono text-xs font-black text-gray-700 mt-0.5">${cid}</div></div></div>`;
        document.getElementById('modalPrintSticker')?.classList.remove('hidden');
    }

    function closePrintModal() {
        document.getElementById('modalPrintSticker')?.classList.add('hidden');
    }

    function triggerPrint() {
        const content = document.getElementById('printStickerArea')?.innerHTML;
        if (!content) return;
        const win = window.open('', '_blank', 'width=450,height=600');
        win.document.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>Shipping Label</title><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><style>body { font-family: sans-serif; padding: 15px; margin: 0; } .sticker { width: 320px; border: 2px dashed #000; padding: 12px; border-radius: 8px; margin: auto; } @media print { body { padding: 0; } .sticker { border: 2px solid #000; width: 100%; } }</style></head><body><div class="sticker">${content}</div><script>window.onload = function() { window.print(); window.close(); }<\/script></body></html>`);
        win.document.close();
    }

    let activeSettingsProvider = 'pathao';
    function switchSettingsTab(prov) {
        activeSettingsProvider = prov;
        const sfF = document.getElementById('settingsSfFields');
        const ptF = document.getElementById('settingsPtFields');
        const btnSf = document.getElementById('btnTabSf');
        const btnPt = document.getElementById('btnTabPt');
        if (prov === 'steadfast') {
            sfF?.classList.remove('hidden'); ptF?.classList.add('hidden');
            btnSf?.classList.add('border-emerald-600', 'text-emerald-800'); btnSf?.classList.remove('border-transparent', 'text-gray-500');
            btnPt?.classList.add('border-transparent', 'text-gray-500'); btnPt?.classList.remove('border-red-600', 'text-red-800');
        } else {
            ptF?.classList.remove('hidden'); sfF?.classList.add('hidden');
            btnPt?.classList.add('border-red-600', 'text-red-800'); btnPt?.classList.remove('border-transparent', 'text-gray-500');
            btnSf?.classList.add('border-transparent', 'text-gray-500'); btnSf?.classList.remove('border-emerald-600', 'text-emerald-800');
        }
    }

    async function openSettingsModal() {
        const modal = document.getElementById('modalCourierSettings');
        if (!modal) return;
        modal.classList.remove('hidden');
        switchSettingsTab('pathao');
        try {
            const res = await fetch('api_courier_merchant.php?action=get_credentials&tenant_id=' + (window.COURIER_CONFIG?.tenantId || 1));
            const data = await res.json();
            if (data.success) {
                if (data.steadfast) {
                    const sfEn = document.getElementById('sfEnabled'); if (sfEn) sfEn.checked = !!data.steadfast.enabled;
                    const sfKey = document.getElementById('sfApiKey'); if (sfKey && !sfKey.value) sfKey.placeholder = data.steadfast.api_key || 'Steadfast API Key দিন';
                    const sfSec = document.getElementById('sfApiSecret'); if (sfSec && data.steadfast.has_secret) sfSec.placeholder = '•••••••• (সংরক্ষিত আছে)';
                }
                if (data.pathao) {
                    const ptEn = document.getElementById('ptEnabled'); if (ptEn) ptEn.checked = !!data.pathao.enabled;
                    const ptCid = document.getElementById('ptClientId'); if (ptCid) ptCid.value = data.pathao.client_id || '';
                    const ptSec = document.getElementById('ptClientSecret'); if (ptSec && data.pathao.has_secret) ptSec.placeholder = '•••••••• (সংরক্ষিত আছে)';
                    const ptUser = document.getElementById('ptUsername'); if (ptUser) ptUser.value = data.pathao.username || '';
                    const ptStore = document.getElementById('ptStoreId'); if (ptStore) ptStore.value = data.pathao.store_id || '';
                }
            }
        } catch (_) {}
    }

    function closeSettingsModal() {
        document.getElementById('modalCourierSettings')?.classList.add('hidden');
    }

    async function submitCourierSettings() {
        const btn = document.getElementById('btnSaveCourierSettings');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> সেভ হচ্ছে...'; }
        try {
            let payload = { action: 'save_credentials', provider: activeSettingsProvider, tenant_id: (window.COURIER_CONFIG?.tenantId || 1) };
            if (activeSettingsProvider === 'steadfast') {
                payload.enabled = document.getElementById('sfEnabled')?.checked ? 1 : 0;
                payload.api_key = document.getElementById('sfApiKey')?.value || '';
                payload.api_secret = document.getElementById('sfApiSecret')?.value || '';
            } else {
                payload.enabled = document.getElementById('ptEnabled')?.checked ? 1 : 0;
                payload.client_id = document.getElementById('ptClientId')?.value || '';
                payload.client_secret = document.getElementById('ptClientSecret')?.value || '';
                payload.username = document.getElementById('ptUsername')?.value || '';
                payload.password = document.getElementById('ptPassword')?.value || '';
                payload.store_id = document.getElementById('ptStoreId')?.value || '';
            }
            const res = await fetch('api_courier_merchant.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const d = await res.json();
            if (!d.success) throw new Error(d.message || 'সেভ ব্যর্থ');
            alert(d.message || '🎉 ক্রেডেনশিয়াল সংরক্ষিত হয়েছে!');
            closeSettingsModal();
        } catch (e) {
            alert('❌ ত্রুটি: ' + e.message);
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        }
    }

    // Auto-open if query parameter open_settings=1 present
    document.addEventListener('DOMContentLoaded', () => {
        if (new URLSearchParams(window.location.search).get('open_settings') === '1') {
            openSettingsModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { closeTrackModal(); closeCreateParcelModal(); closeImportModal(); closePrintModal(); closeSettingsModal(); }
    });

    return {
        openImportModal, closeImportModal, submitImport,
        openTrackModal, closeTrackModal, syncAll, testApiConnection,
        openCreateParcelModal, closeCreateParcelModal, submitCreateParcel,
        openPrintModal, closePrintModal, triggerPrint,
        openSettingsModal, closeSettingsModal, switchSettingsTab, submitCourierSettings
    };
})();
