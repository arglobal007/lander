/**
 * Bulk Orders Submitter & Notification Engine
 * Handles chunked anti-timeout API submission, print stickers, audio feedback, and toast alerts.
 * Strictly 200-300 lines (FAANG Modular Rule 3 compliant).
 * @package Khajurabazar
 * @version 3.999.0
 */

(function (window) {
    'use strict';

    function showWizardToast(msg, type = 'success') {
        const t = document.createElement('div');
        t.className = `fixed bottom-5 right-5 px-4 py-3 rounded-xl text-xs font-extrabold text-white z-50 shadow-xl flex items-center gap-2 transition-all duration-300 ${type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'}`;
        t.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-circle-check' : 'fa-triangle-exclamation'}"></i> <span>${msg}</span>`;
        document.body.appendChild(t);
        setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 3500);
    }

    function playSuccessChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)(), osc = ctx.createOscillator(), gain = ctx.createGain();
            osc.connect(gain); gain.connect(ctx.destination);
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); osc.frequency.setValueAtTime(880, ctx.currentTime + 0.12);
            gain.gain.setValueAtTime(0.18, ctx.currentTime); gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.38);
            osc.start(ctx.currentTime); osc.stop(ctx.currentTime + 0.4);
        } catch (_) {}
    }

    let _pendingSubmitContext = null;
    let _lastSubmittedBatchData = null;

    function showPreSubmitModal(validRows, getBatchConfig, getWizardApi, clearMegaPaste) {
        const modal = document.getElementById('bulkPreSubmitModal');
        if (!modal) return executeChunkedSubmit(validRows, getBatchConfig, getWizardApi, clearMegaPaste);

        const total = validRows.length;
        const dups = validRows.filter(r => r.in_batch_dup || r.existing_dup).length;
        const risks = validRows.filter(r => r.existing_dup?.returned > 0).length;
        const fresh = Math.max(0, total - dups);
        const totalAmt = validRows.reduce((sum, r) => sum + (parseFloat(r.amount) || 0), 0);

        const sSet = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        sSet('pre_modal_total', `${total}টি`);
        sSet('pre_modal_fresh', `${fresh}টি`);
        sSet('pre_modal_dup', `${dups}টি`);
        sSet('pre_modal_risk', `${risks}টি`);
        sSet('pre_modal_amount', '৳' + totalAmt.toLocaleString());

        const dWrap = document.getElementById('pre_dup_wrapper'), rWrap = document.getElementById('pre_risk_wrapper');
        if (dWrap) dWrap.classList.toggle('hidden', dups === 0);
        if (rWrap) rWrap.classList.toggle('hidden', risks === 0);
        const dupCheck = document.getElementById('pre_opt_skip_duplicates');
        if (dupCheck) dupCheck.checked = (fresh > 0);

        _pendingSubmitContext = { validRows, getBatchConfig, getWizardApi, clearMegaPaste };
        modal.classList.remove('hidden');
    }

    function closePreSubmitModal() {
        document.getElementById('bulkPreSubmitModal')?.classList.add('hidden');
        _pendingSubmitContext = null;
    }

    function confirmPreSubmit() {
        if (!_pendingSubmitContext) return;
        const ctx = _pendingSubmitContext;
        closePreSubmitModal();

        const skipDups = document.getElementById('pre_opt_skip_duplicates')?.checked !== false;
        const holdRisks = document.getElementById('pre_opt_hold_risks')?.checked === true;

        let finalRows = ctx.validRows;
        if (skipDups) {
            finalRows = finalRows.filter(r => r.force_allowed || (!r.in_batch_dup && !r.existing_dup));
        }
        if (holdRisks) {
            finalRows = finalRows.map(r => (r.existing_dup?.returned > 0 ? { ...r, default_status: 'on_hold', status: 'on_hold' } : r));
        }

        if (!finalRows.length) return showWizardToast('ডুপ্লিকেট বাদ দেওয়ার পর কোনো পার্সেল অবশিষ্ট নেই!', 'error');
        executeChunkedSubmit(finalRows, ctx.getBatchConfig, ctx.getWizardApi, ctx.clearMegaPaste);
    }

    async function submitMegaBatch(parsedBatchRows, getBatchConfig, getWizardApi, clearMegaPaste) {
        const defProd = getBatchConfig().default_product_id;
        const validRows = (parsedBatchRows || []).map(r => ({ ...r, product_id: r.product_id || defProd })).filter(r => r.customer_phone && (r.shipping_address || '').length >= 2);
        if (!validRows.length) return showWizardToast('কোনো বৈধ অর্ডার নেই!', 'error');

        if (document.getElementById('bulkPreSubmitModal')) {
            return showPreSubmitModal(validRows, getBatchConfig, getWizardApi, clearMegaPaste);
        }
        return executeChunkedSubmit(validRows, getBatchConfig, getWizardApi, clearMegaPaste);
    }

    let _isSubmitting = false;

    async function executeChunkedSubmit(validRows, getBatchConfig, getWizardApi, clearMegaPaste) {
        if (_isSubmitting) {
            showWizardToast('⏳ ব্যাচ সাবমিশন ইতোমধ্যেই চলছে, অনুগ্রহ করে অপেক্ষা করুন...', 'warning');
            return;
        }
        _isSubmitting = true;
        const btn = document.getElementById('megaSubmitBtn'), btnSave = document.getElementById('megaSaveOrdersBtn');
        const origSubmitHtml = btn ? btn.innerHTML : '', origSaveHtml = btnSave ? btnSave.innerHTML : '';
        if (btn) btn.disabled = true;
        if (btnSave) btnSave.disabled = true;

        const batchCfg = getBatchConfig();
        const idempBase = 'BLK-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
        const isCourierPush = (batchCfg.default_status === 'push_courier' || batchCfg.status === 'push_courier');
        const CHUNK_SIZE = isCourierPush ? 5 : 25;
        const totalRows = validRows.length, chunks = [];
        for (let i = 0; i < totalRows; i += CHUNK_SIZE) chunks.push(validRows.slice(i, i + CHUNK_SIZE));

        const aggregatedResult = {
            success: true, batch_code: '', total: totalRows, created: 0, skipped: 0, failed: 0,
            courier_success: 0, courier_failed: 0, courier_errors: [], orders: []
        };
        const restoreButtons = () => {
            _isSubmitting = false;
            if (btn) { btn.disabled = false; btn.innerHTML = origSubmitHtml; }
            if (btnSave) { btnSave.disabled = false; btnSave.innerHTML = origSaveHtml; }
        };

        let processedCount = 0;
        for (let cIdx = 0; cIdx < chunks.length; cIdx++) {
            const chunk = chunks[cIdx], endNum = Math.min(processedCount + chunk.length, totalRows), pct = Math.round((endNum / totalRows) * 100);
            const progressMsg = isCourierPush
                ? `⏳ কুরিয়ার বুকিং চলছে (${endNum}/${totalRows} • ${pct}%)...`
                : `⏳ অর্ডার সংরক্ষণ চলছে (${endNum}/${totalRows} • ${pct}%)...`;
            if (btn) btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> <span>${progressMsg}</span>`;
            if (btnSave) btnSave.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> <span>${progressMsg}</span>`;

            let d = null, netFailed = false;
            for (let attempt = 0; attempt < 3; attempt++) {
                try {
                    const res = await fetch(getWizardApi(), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'import', rows: chunk, batch: Object.assign({}, batchCfg, { chunk_key: idempBase + '-c' + cIdx }) })
                    });
                    const rawText = await res.text();
                    try { d = JSON.parse(rawText); } catch (_) { d = null; }
                    if ((!d || res.status === 429 || res.status >= 500) && attempt < 2) {
                        await new Promise(r => setTimeout(r, 1200 * (attempt + 1)));
                        continue;
                    }
                    netFailed = false;
                    break;
                } catch (err) {
                    netFailed = true;
                    if (attempt < 2) {
                        await new Promise(r => setTimeout(r, 1200 * (attempt + 1)));
                        continue;
                    }
                }
            }
            if (netFailed) {
                restoreButtons();
                const netErr = `নেটওয়ার্ক সংযোগ বিচ্ছিন্ন হয়েছে (${processedCount}/${totalRows} সম্পন্ন)।`;
                if (aggregatedResult.created > 0) {
                    showWizardToast(`⚠️ ${aggregatedResult.created}টি সফল হওয়ার পর নেটওয়ার্ক ড্রপ করেছে।`, 'error');
                    showBulkSuccessModal(aggregatedResult);
                } else showWizardToast(netErr, 'error');
                return;
            }
            if (!d || !d.success) {
                restoreButtons();
                const errMsg = d?.message || `ব্যাচ চাঙ্ক ${cIdx + 1} ব্যর্থ হয়েছে।`;
                if (aggregatedResult.created > 0) {
                    showWizardToast(`⚠️ ${aggregatedResult.created}টি সফল হওয়ার পর সমস্যা হয়েছে: ${errMsg}`, 'error');
                    showBulkSuccessModal(aggregatedResult);
                } else showWizardToast(errMsg, 'error');
                return;
            }
            if (!aggregatedResult.batch_code && d.batch_code) aggregatedResult.batch_code = d.batch_code;
            aggregatedResult.created += (d.created || 0);
            aggregatedResult.skipped += (d.skipped || 0);
            aggregatedResult.failed += (d.failed || 0);
            aggregatedResult.courier_success += (d.courier_success || 0);
            aggregatedResult.courier_failed += (d.courier_failed || 0);
            if (Array.isArray(d.courier_errors)) aggregatedResult.courier_errors.push(...d.courier_errors);
            if (Array.isArray(d.orders)) {
                aggregatedResult.orders.push(...d.orders);
                d.orders.forEach(co => {
                    const targetRow = (window.parsedBatchRows || []).find(r => r.customer_phone === co.customer_phone);
                    if (targetRow) {
                        targetRow.consignment_id = co.consignment_id || '';
                        targetRow.courier_error = co.courier_error || null;
                        const idx = (window.parsedBatchRows || []).indexOf(targetRow);
                        if (idx >= 0) window.BulkGridRender?.updateRowStatus?.(idx, targetRow);
                    }
                });
            }
            processedCount = endNum;
        }

        restoreButtons();
        playSuccessChime();
        showBulkSuccessModal(aggregatedResult);

        if (aggregatedResult.created > 0) {
            try { localStorage.removeItem('mr_bulk_mega_paste_v2'); } catch (_) {}
            const el = document.getElementById('megaPasteInput');
            if (el) el.value = '';
            const pEl = document.getElementById('megaOrderPillsPreview');
            if (pEl) { pEl.innerHTML = ''; pEl.classList.add('hidden'); }
            const badge = document.getElementById('megaLiveCounterBadge');
            if (badge) badge.classList.add('hidden');
        }

        const orderIds = aggregatedResult.orders.map(o => o.id).filter(Boolean);
        const printBase = (document.getElementById('bulkWizardRoot')?.dataset?.mode === 'employee') ? '../admin/print_stickers.php' : 'print_stickers.php';
        const printLink = orderIds.length ? ` <a href="${printBase}?ids=${orderIds.join(',')}&layout=24&mark=1" target="_blank" class="underline ml-2 font-black text-emerald-200">🖨️ ২৪-পিস স্টিকার</a> <a href="${printBase}?ids=${orderIds.join(',')}&layout=16&mark=1" target="_blank" class="underline ml-1 font-black text-amber-200">১৬-পিস</a>` : '';
        const courierNote = isCourierPush ? ` (${aggregatedResult.courier_success}টি কুরিয়ারে বুকিং সম্পন্ন)` : '';
        showWizardToast(`🎉 মোট ${aggregatedResult.created}টি অর্ডার নিশ্চিত হয়েছে!${courierNote}${printLink}`);
    }

    function showBulkSuccessModal(data) {
        _lastSubmittedBatchData = data;
        const modal = document.getElementById('bulkDispatchSuccessModal');
        if (!modal) return;
        const orderIds = (data.orders || []).map(o => o.id).filter(Boolean);
        const totalCod = (data.orders || []).reduce((sum, o) => sum + (parseFloat(o.amount) || 0), 0);
        const isEmp = (document.getElementById('bulkWizardRoot')?.dataset?.mode === 'employee');
        const printBase = isEmp ? '../admin/print_stickers.php' : 'print_stickers.php';
        const manifestBase = isEmp ? '../admin/print_manifest.php' : 'print_manifest.php';
        const ordersUrl = isEmp ? '../employee/orders.php' : 'orders.php';

        const bEl = document.getElementById('successBatchCode');
        if (bEl) bEl.textContent = data.batch_code || ('BAT-' + Date.now());
        const cEl = document.getElementById('successCreatedCount');
        if (cEl) cEl.textContent = (data.created || orderIds.length) + 'টি';
        const aEl = document.getElementById('successTotalAmount');
        if (aEl) aEl.textContent = '৳' + totalCod.toLocaleString();

        const bannerBox = document.getElementById('successCourierBannerBox');
        if (bannerBox && window.BulkGridBadgeRenderer?.renderCourierResultBanner) {
            bannerBox.innerHTML = window.BulkGridBadgeRenderer.renderCourierResultBanner(data);
        }

        const idsQuery = orderIds.join(',');
        const print16Btn = document.getElementById('successPrint16Btn');
        if (print16Btn) print16Btn.href = `${printBase}?ids=${idsQuery}&layout=16&mark=1`;

        const print24Btn = document.getElementById('successPrint24Btn');
        if (print24Btn) print24Btn.href = `${printBase}?ids=${idsQuery}&layout=24&mark=1`;

        const stickerBtn = document.getElementById('successPrintStickerBtn');
        if (stickerBtn) stickerBtn.href = `${printBase}?ids=${idsQuery}&layout=12&mark=1`;

        const manifestBtn = document.getElementById('successPrintManifestBtn');
        if (manifestBtn) manifestBtn.href = `${manifestBase}?ids=${idsQuery}`;

        const ordersBtn = document.getElementById('successViewOrdersBtn');
        if (ordersBtn) ordersBtn.href = ordersUrl;

        modal.classList.remove('hidden');
    }

    const closeBulkSuccessModal = () => document.getElementById('bulkDispatchSuccessModal')?.classList.add('hidden');
    function copySuccessOrdersWhatsApp() {
        const list = _lastSubmittedBatchData?.orders || [];
        if (!list.length) return showWizardToast('কোনো পার্সেল পাওয়া যায়নি!', 'error');
        const lines = list.map((o, i) => `📦 পার্সেল #${i + 1}\nনাম: ${o.customer_name || 'N/A'}\nমোবাইল: ${o.customer_phone || 'N/A'}\nঠিকানা: ${o.shipping_address || 'N/A'}\nপণ্য: ${o.product_title || o.items_summary || 'প্যাকেজ'}\nটাকা (COD): ৳${Number(o.amount || 0)}/-\n👉 কুরিয়ার কোড (CID): ${o.consignment_id || o.tracking_code || 'বুকিং প্রক্রিয়াধীন'}`);
        const text = `📋 ডিসপ্যাচ পার্সেল তালিকা (মোট: ${list.length}টি)\n----------------------------\n` + lines.join('\n\n') + '\n----------------------------';
        navigator.clipboard.writeText(text).then(() => showWizardToast(`✓ ${list.length}টি পার্সেলের কোডসহ তালিকা ক্লিপবোর্ডে কপি হয়েছে!`)).catch(() => showWizardToast('ক্লিপবোর্ডে কপি করতে সমস্যা হয়েছে।', 'error'));
    }

    function exportSuccessOrdersCsv() {
        const list = _lastSubmittedBatchData?.orders || [];
        if (!list.length) return showWizardToast('কোনো পার্সেল পাওয়া যায়নি!', 'error');
        const headers = ['ক্রমিক (SL)', 'অর্ডার নম্বর', 'কাস্টমার নাম', 'মোবাইল নম্বর', 'ঠিকানা', 'পণ্য বিবরণ', 'টাকা (COD)', 'কুরিয়ার', 'কনসাইনমেন্ট ID (CID)'];
        const esc = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`;
        const rows = list.map((p, idx) => {
            const rawPhone = String(p.customer_phone || '').trim();
            return [idx + 1, p.order_number || p.id, p.customer_name || '', rawPhone.startsWith('0') ? `="${rawPhone}"` : rawPhone, p.shipping_address || '', p.product_title || p.items_summary || 'প্যাকেজ', Number(p.amount || 0), (p.courier_provider || 'Steadfast').toUpperCase(), p.consignment_id || p.tracking_code || ''].map(esc).join(',');
        });
        const blob = new Blob(['\uFEFF' + [headers.map(esc).join(','), ...rows].join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
        a.download = `Packing_Manifest_${_lastSubmittedBatchData?.batch_code || ('BAT-' + Date.now())}_(${list.length}_orders).csv`;
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        showWizardToast(`✓ ${list.length}টি পার্সেলের প্যাকার CSV ডাউনলোড হয়েছে!`);
    }

    window.BulkOrdersSubmitter = { showWizardToast, playSuccessChime, submitMegaBatch, showPreSubmitModal, closePreSubmitModal, confirmPreSubmit, showBulkSuccessModal, closeBulkSuccessModal, copySuccessOrdersWhatsApp, exportSuccessOrdersCsv };
    Object.assign(window, { showWizardToast, playSuccessChime, closeBulkSuccessModal, closePreSubmitModal, confirmPreSubmit });
})(window);
