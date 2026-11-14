/**
 * Sector 2: Courier Instant Manifest & Packing Radar Engine (God Mode Standard)
 * Displays real-time Steadfast/Pathao Consignment IDs in true shipping label cards.
 * Provides 1-click 16-Up & 24-Up A4 Sticker sheet links, text copy, and CSV export.
 * Strictly 200-260 lines (Global Rule 3 compliant).
 * @version 2.0.0
 */

(function (window) {
    'use strict';

    let _currentResults = [];
    let _currentProvider = 'steadfast';

    const escapeHtml = str => (str || '').toString().replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    function show(results, provider = 'steadfast') {
        const modal = document.getElementById('courierDispatchSuccessModal');
        if (!modal) return;

        _currentResults = Array.isArray(results) ? results.filter(r => r && r.success !== false) : [];
        _currentProvider = (provider || 'steadfast').toLowerCase();

        if (!_currentResults.length) return;

        const totalCount = _currentResults.length;
        const totalCod = _currentResults.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);
        const orderIds = _currentResults.map(r => r.order_id).filter(Boolean);

        const countEl = document.getElementById('cdm_total_count');
        if (countEl) countEl.textContent = totalCount;

        const amtEl = document.getElementById('cdm_total_amount');
        if (amtEl) amtEl.textContent = totalCod.toLocaleString();

        const badgeEl = document.getElementById('cdm_provider_badge');
        if (badgeEl) {
            badgeEl.textContent = _currentProvider.toUpperCase();
            badgeEl.className = _currentProvider === 'steadfast' 
                ? 'px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-orange-500 text-white shadow-xs'
                : 'px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-red-600 text-white shadow-xs';
        }

        // 16-Up and 24-Up Sticker Sheet Links
        const print16Btn = document.getElementById('cdm_print_16_btn');
        if (print16Btn) {
            print16Btn.href = orderIds.length ? `print_stickers.php?ids=${orderIds.join(',')}&layout=16&mark=1` : '#';
        }
        const print24Btn = document.getElementById('cdm_print_24_btn');
        if (print24Btn) {
            print24Btn.href = orderIds.length ? `print_stickers.php?ids=${orderIds.join(',')}&layout=24&mark=1` : '#';
        }

        renderList(_currentResults);
        modal.classList.remove('hidden');
    }

    function close() {
        document.getElementById('courierDispatchSuccessModal')?.classList.add('hidden');
    }

    function renderList(rows) {
        const container = document.getElementById('cdm_parcels_list');
        if (!container) return;

        const provName = _currentProvider.toUpperCase();
        container.innerHTML = rows.map((r, idx) => {
            const cid = escapeHtml(r.consignment_id || r.tracking_code || 'N/A');
            const name = escapeHtml(r.customer_name || 'গ্রাহক');
            const phone = escapeHtml(r.customer_phone || '');
            const address = escapeHtml(r.shipping_address || '');
            const prod = escapeHtml((r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : ''));
            const amount = parseFloat(r.amount) || 0;
            const ordNum = escapeHtml(r.order_number || ('#' + r.order_id));

            return `
            <div class="bg-white rounded-2xl border border-slate-300 shadow-sm hover:shadow-md hover:border-orange-400 transition-all overflow-hidden flex flex-col justify-between">
                
                <!-- TOP DEDICATED HEADER: PROMINENT PARCEL ID -->
                <div class="bg-slate-900 text-white px-3.5 py-2.5 flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-6 h-6 rounded-md bg-orange-500 text-white font-black text-xs flex items-center justify-center font-mono shrink-0 shadow-xs">#${idx + 1}</span>
                        <div class="min-w-0">
                            <span class="text-[9px] uppercase tracking-wider text-slate-400 font-extrabold block leading-none mb-0.5">${provName} PARCEL ID (CID)</span>
                            <span class="font-mono font-black text-base text-amber-400 tracking-wider block leading-tight select-all truncate">${cid}</span>
                        </div>
                    </div>
                    <button type="button" onclick="window.CourierInstantManifestModal.copySingleCid('${cid}', this)" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-orange-600 text-white text-xs font-bold transition flex items-center gap-1.5 shrink-0 border border-slate-700 active:scale-95 cursor-pointer" title="এই পার্সেল আইডি কপি করুন">
                        <i class="fa-solid fa-copy text-[11px]"></i>
                        <span>কপি CID</span>
                    </button>
                </div>

                <!-- CARD BODY: RECIPIENT & DETAILS -->
                <div class="p-3.5 space-y-2 flex-1">
                    <!-- Recipient & Phone Row -->
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <i class="fa-solid fa-circle-user text-indigo-600 text-xs shrink-0"></i>
                            <span class="font-black text-xs text-slate-900 truncate">${name}</span>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="tel:${phone}" class="font-mono font-bold text-xs text-emerald-800 bg-emerald-50 border border-emerald-300 px-2 py-0.5 rounded-lg flex items-center gap-1 hover:bg-emerald-100 transition">
                                <i class="fa-solid fa-phone text-[9px] text-emerald-600"></i>
                                <span>${phone}</span>
                            </a>
                            <span class="text-[10px] font-mono text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded border border-slate-200">${ordNum}</span>
                        </div>
                    </div>

                    <!-- Address Row -->
                    <div class="text-xs text-slate-600 leading-snug flex items-start gap-1.5">
                        <i class="fa-solid fa-location-dot text-rose-500 text-[11px] shrink-0 mt-0.5"></i>
                        <span class="line-clamp-2" title="${address}">${address}</span>
                    </div>

                    <!-- Product & Variant Row -->
                    <div class="text-xs text-slate-800 font-semibold flex items-center gap-1.5 bg-amber-50/70 p-2 rounded-xl border border-amber-200/80">
                        <i class="fa-solid fa-box text-amber-600 text-[11px] shrink-0"></i>
                        <span class="truncate">${prod}</span>
                    </div>
                </div>

                <!-- CARD FOOTER: COD & STATUS -->
                <div class="px-3.5 py-2 bg-slate-50 border-t border-slate-200 flex items-center justify-between">
                    <div class="flex items-center gap-1">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-tight">ক্যাশ অন ডেলিভারি:</span>
                        <span class="font-mono font-black text-sm text-emerald-700 bg-emerald-100/60 px-2 py-0.5 rounded-lg border border-emerald-300">৳${amount.toLocaleString()}</span>
                    </div>
                    <span class="text-[10px] font-bold text-slate-500 bg-white px-2 py-0.5 rounded-md border border-slate-200 flex items-center gap-1">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-[9px]"></i>
                        <span>বুকড</span>
                    </span>
                </div>

            </div>`;
        }).join('');
    }

    function copyManifestText() {
        if (!_currentResults.length) return;

        const provName = _currentProvider.toUpperCase();
        const textBlocks = _currentResults.map((r, idx) => {
            const cid = r.consignment_id || r.tracking_code || 'N/A';
            const prod = (r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : '');
            return [
                `📦 [${provName}] PARCEL ID: ${cid}`,
                `SL: #${idx + 1} | অর্ডার: ${r.order_number || ('#' + r.order_id)}`,
                `গ্রাহক: ${r.customer_name || 'গ্রাহক'}`,
                `মোবাইল: ${r.customer_phone || ''}`,
                `ঠিকানা: ${r.shipping_address || ''}`,
                `পণ্য: ${prod}`,
                `টাকা (COD): ৳${parseFloat(r.amount || 0).toLocaleString()}`,
                '----------------------------------------'
            ].join('\n');
        });

        const fullText = textBlocks.join('\n\n');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(fullText).then(() => {
                if (window.courierToast) window.courierToast('📋 প্যাকিং ডাটা সফলভাবে কপি হয়েছে!', 'success');
                else alert('ক্লিপবোর্ডে প্যাকিং ডাটা কপি হয়েছে!');
            }).catch(() => fallbackCopy(fullText));
        } else {
            fallbackCopy(fullText);
        }
    }

    function fallbackCopy(text) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        try {
            document.execCommand('copy');
            if (window.courierToast) window.courierToast('📋 প্যাকিং ডাটা সফলভাবে কপি হয়েছে!', 'success');
        } catch (_) {
            prompt('নিচের টেক্সট কপি করুন:', text);
        }
        document.body.removeChild(ta);
    }

    function copySingleCid(cid, btn) {
        if (!cid || cid === 'N/A') return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(cid).then(() => {
                if (btn) {
                    const origHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-300"></i> <span>কপি হয়েছে</span>';
                    setTimeout(() => { btn.innerHTML = origHtml; }, 1400);
                }
                if (window.courierToast) window.courierToast(`পার্সেল আইডি ${cid} কপি হয়েছে!`, 'success');
            });
        }
    }

    function downloadCsv() {
        if (!_currentResults.length) return;
        const headers = ['ক্রমিক (SL)', 'পার্সেল আইডি (CID)', 'কুরিয়ার', 'অর্ডার নম্বর', 'গ্রাহকের নাম', 'মোবাইল নম্বর', 'ঠিকানা', 'পণ্য বিবরণ', 'টাকা (COD)'];
        const esc = val => `"${String(val ?? '').replace(/"/g, '""')}"`;

        const rows = _currentResults.map((r, idx) => {
            const rawPhone = String(r.customer_phone || '').trim();
            const formattedPhone = rawPhone.startsWith('0') ? `="${rawPhone}"` : rawPhone;
            const prod = (r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : '');
            return [
                idx + 1,
                r.consignment_id || r.tracking_code || '',
                _currentProvider.toUpperCase(),
                r.order_number || r.order_id,
                r.customer_name || '',
                formattedPhone,
                r.shipping_address || '',
                prod,
                Number(r.amount || 0)
            ].map(esc).join(',');
        });

        const csvContent = '\uFEFF' + [headers.map(esc).join(','), ...rows].join('\r\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `Steadfast_Packing_List_${new Date().toISOString().slice(0, 10)}_(${_currentResults.length}_parcels).csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    window.CourierInstantManifestModal = {
        show,
        close,
        copyManifestText,
        copySingleCid,
        downloadCsv
    };
})(window);