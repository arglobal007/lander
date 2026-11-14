/**
 * Sector 2: Courier Instant Manifest & Packing Radar Engine
 * Handles real-time Steadfast/Pathao Consignment ID presentation,
 * 1-click clipboard copy for handwriting, and packing CSV export.
 * Strictly 120-180 lines (FAANG Modular Rule 3 compliant).
 * @version 1.0.0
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
                ? 'px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-white text-orange-700 shadow-xs'
                : 'px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-white text-red-700 shadow-xs';
        }

        const printBtn = document.getElementById('cdm_print_stickers_btn');
        if (printBtn) {
            printBtn.href = orderIds.length ? `print_stickers.php?ids=${orderIds.join(',')}&layout=12&mark=1` : '#';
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

        container.innerHTML = rows.map((r, idx) => {
            const cid = r.consignment_id || r.tracking_code || 'N/A';
            const name = escapeHtml(r.customer_name || 'গ্রাহক');
            const phone = escapeHtml(r.customer_phone || '');
            const address = escapeHtml(r.shipping_address || '');
            const prod = escapeHtml((r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : ''));
            const amount = parseFloat(r.amount) || 0;
            const ordNum = escapeHtml(r.order_number || ('#' + r.order_id));

            return `
            <div class="p-3 bg-white rounded-2xl border border-slate-200 hover:border-orange-300 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-start gap-3 min-w-0">
                    <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 text-xs font-black flex items-center justify-center shrink-0 mt-0.5 font-mono">${idx + 1}</span>
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-xs text-slate-900">${name}</span>
                            <span class="text-xs font-mono font-bold text-slate-600 bg-slate-100 px-1.5 py-0.2 rounded">${phone}</span>
                            <span class="text-[10px] font-mono text-slate-400 font-bold">${ordNum}</span>
                        </div>
                        <p class="text-xs text-slate-500 truncate max-w-lg" title="${address}"><i class="fa-solid fa-location-dot text-rose-500 text-[10px] mr-1"></i>${address}</p>
                        <div class="text-[11px] text-slate-700 flex items-center gap-2 pt-0.5">
                            <span class="font-semibold text-slate-800"><i class="fa-solid fa-box text-amber-600 mr-1 text-[10px]"></i>${prod}</span>
                            <span class="font-black text-emerald-700 font-mono">৳${amount.toLocaleString()}</span>
                        </div>
                    </div>
                </div>

                <div class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-1.5 shrink-0 bg-orange-50/80 p-2 sm:p-2.5 rounded-xl border border-orange-200">
                    <span class="text-[9.5px] font-bold text-orange-800 uppercase tracking-wider">${_currentProvider.toUpperCase()} CID</span>
                    <div class="flex items-center gap-1.5">
                        <span class="font-mono font-black text-sm text-orange-950 bg-white px-2 py-0.5 rounded-lg border border-orange-300 tracking-wider shadow-2xs">${cid}</span>
                        <button type="button" onclick="window.CourierInstantManifestModal.copySingleCid('${cid}', this)" class="w-7 h-7 rounded-lg bg-orange-600 hover:bg-orange-700 text-white flex items-center justify-center text-xs transition cursor-pointer active:scale-95" title="এই পার্সেল আইডি কপি করুন">
                            <i class="fa-solid fa-copy"></i>
                        </button>
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    function copyManifestText() {
        if (!_currentResults.length) return;

        const textBlocks = _currentResults.map((r, idx) => {
            const cid = r.consignment_id || r.tracking_code || 'N/A';
            const prod = (r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : '');
            return [
                `${idx + 1}.`,
                `অর্ডার: ${r.order_number || ('#' + r.order_id)}`,
                `গ্রাহক: ${r.customer_name || 'গ্রাহক'}`,
                `মোবাইল: ${r.customer_phone || ''}`,
                `ঠিকানা: ${r.shipping_address || ''}`,
                `পণ্য: ${prod}`,
                `টাকা (COD): ৳${parseFloat(r.amount || 0).toLocaleString()}`,
                `📦 ${_currentProvider.toUpperCase()} পার্সেল আইডি (CID): ${cid}`,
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
                    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-300"></i>';
                    setTimeout(() => { btn.innerHTML = origHtml; }, 1200);
                }
                if (window.courierToast) window.courierToast(`পার্সেল আইডি ${cid} কপি হয়েছে!`, 'success');
            });
        }
    }

    function downloadCsv() {
        if (!_currentResults.length) return;
        const headers = ['ক্রমিক (SL)', 'অর্ডার নম্বর', 'গ্রাহকের নাম', 'মোবাইল নম্বর', 'ঠিকানা', 'পণ্য বিবরণ', 'টাকা (COD)', 'কুরিয়ার', 'পার্সেল আইডি (CID)'];
        const esc = val => `"${String(val ?? '').replace(/"/g, '""')}"`;

        const rows = _currentResults.map((r, idx) => {
            const rawPhone = String(r.customer_phone || '').trim();
            const formattedPhone = rawPhone.startsWith('0') ? `="${rawPhone}"` : rawPhone;
            const prod = (r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : '');
            return [
                idx + 1,
                r.order_number || r.order_id,
                r.customer_name || '',
                formattedPhone,
                r.shipping_address || '',
                prod,
                Number(r.amount || 0),
                _currentProvider.toUpperCase(),
                r.consignment_id || r.tracking_code || ''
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
