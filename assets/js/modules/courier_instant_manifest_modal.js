/**
 * Sector 2: Courier Instant Manifest & Packing Radar Engine (Clean Minimal Standard)
 * Ultra-Clean Paper-Friendly Design: Pure White Surface, Zero Black Header,
 * Prominent Outline Parcel Code, Customer, Phone, Product, COD & 1-Click Copy.
 * Strictly < 240 lines (Global Rule 3 compliant).
 * @version 2.1.0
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
                : 'px-2 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-emerald-600 text-white shadow-xs';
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

        container.innerHTML = rows.map((r, idx) => {
            const cid = escapeHtml(r.consignment_id || r.tracking_code || r.order_number || ('#' + r.order_id));
            const name = escapeHtml(r.customer_name || 'গ্রাহক');
            const phone = escapeHtml(r.customer_phone || '');
            const address = escapeHtml(r.shipping_address || '');
            const prod = escapeHtml((r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : ''));
            const amount = parseFloat(r.amount) || 0;
            const ordNum = escapeHtml(r.order_number || ('#' + r.order_id));
            const shopBrand = escapeHtml((r.shop_name || document.title.split('—')[1] || 'STORE').trim());

            return `
            <div class="bg-white rounded-xl border border-slate-300 shadow-sm hover:border-slate-800 transition overflow-hidden flex flex-col justify-between">
                
                <!-- TOP HEADER: CLEAN WHITE WITH OUTLINE CODE ON RIGHT -->
                <div class="bg-slate-50 px-3.5 py-2 flex items-center justify-between border-b border-slate-200">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="px-2 py-0.5 rounded bg-white border border-slate-300 font-bold text-xs font-mono text-slate-700">#${idx + 1}</span>
                        <span class="font-extrabold text-xs text-slate-800 uppercase tracking-tight">${shopBrand}</span>
                    </div>
                    ${_currentProvider === 'steadfast' ? `
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="font-mono font-black text-sm text-slate-900 bg-white px-2.5 py-0.5 rounded border-1.5 border-slate-900 tracking-wider shadow-2xs">${cid}</span>
                        <button type="button" onclick="window.CourierInstantManifestModal.copySingleCid('${cid}', this)" class="px-2 py-0.5 rounded bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition flex items-center gap-1 border border-slate-300 active:scale-95 cursor-pointer" title="কোড কপি করুন">
                            <i class="fa-solid fa-copy text-[11px]"></i>
                            <span>কপি</span>
                        </button>
                    </div>` : `
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="font-mono font-bold text-xs text-emerald-800 bg-emerald-50 px-2.5 py-0.5 rounded border border-emerald-300">ফোন যাচাইকৃত</span>
                    </div>`}
                </div>

                <!-- CARD BODY: RECIPIENT & DETAILS -->
                <div class="p-3.5 space-y-1.5 flex-1 text-xs">
                    <!-- Recipient & Phone Row -->
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-1.5">
                        <span class="font-black text-xs text-slate-900 truncate">${name}</span>
                        <a href="tel:${phone}" class="font-mono font-bold text-xs text-emerald-800 bg-emerald-50 border border-emerald-300 px-2 py-0.5 rounded flex items-center gap-1 hover:bg-emerald-100 transition">
                            <i class="fa-solid fa-phone text-[9px] text-emerald-600"></i>
                            <span>${phone}</span>
                        </a>
                    </div>

                    <!-- Address Row -->
                    <div class="text-xs text-slate-600 leading-snug line-clamp-2" title="${address}">
                        ${address}
                    </div>

                    <!-- Product & Price Row -->
                    <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100">
                        <span class="font-bold text-slate-800 truncate">${prod}</span>
                        <span class="font-mono font-black text-sm text-rose-600 shrink-0">৳${amount.toLocaleString()}/-</span>
                    </div>
                </div>

            </div>`;
        }).join('');
    }

    function copyManifestText() {
        if (!_currentResults.length) return;

        const textBlocks = _currentResults.map((r, idx) => {
            const cid = r.consignment_id || r.tracking_code || r.order_number || ('#' + r.order_id);
            const prod = (r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : '');
            return [
                `#${idx + 1}. [ ${cid} ]`,
                `গ্রাহক: ${r.customer_name || 'গ্রাহক'}`,
                `মোবাইল: ${r.customer_phone || ''}`,
                `ঠিকানা: ${r.shipping_address || ''}`,
                `পণ্য: ${prod}`,
                `টাকা (COD): ৳${parseFloat(r.amount || 0).toLocaleString()}/-`,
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
                    btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> <span>কপি</span>';
                    setTimeout(() => { btn.innerHTML = origHtml; }, 1200);
                }
                if (window.courierToast) window.courierToast(`কোড ${cid} কপি হয়েছে!`, 'success');
            });
        }
    }

    function downloadCsv() {
        if (!_currentResults.length) return;
        const headers = ['ক্রমিক', 'পার্সেল কোড', 'কুরিয়ার', 'অর্ডার নম্বর', 'গ্রাহকের নাম', 'মোবাইল নম্বর', 'ঠিকানা', 'পণ্য বিবরণ', 'টাকা (COD)'];
        const esc = val => `"${String(val ?? '').replace(/"/g, '""')}"`;

        const rows = _currentResults.map((r, idx) => {
            const rawPhone = String(r.customer_phone || '').trim();
            const formattedPhone = rawPhone.startsWith('0') ? `="${rawPhone}"` : rawPhone;
            const prod = (r.product_name || 'প্যাকেজ') + (r.variant ? ` (${r.variant})` : '');
            return [
                idx + 1,
                r.consignment_id || r.tracking_code || r.order_number || '',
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
        a.download = `Packing_List_${new Date().toISOString().slice(0, 10)}_(${_currentResults.length}_parcels).csv`;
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
