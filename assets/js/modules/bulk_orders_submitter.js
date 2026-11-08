/**
 * Bulk Orders Submitter & Notification Engine
 * Handles batch API submission, print stickers integration, audio feedback, and toast alerts.
 * @package Khajurabazar
 * @version 3.413.0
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

    async function submitMegaBatch(parsedBatchRows, getBatchConfig, getWizardApi, clearMegaPaste) {
        const defProd = getBatchConfig().default_product_id;
        const validRows = (parsedBatchRows || []).map(r => ({ ...r, product_id: r.product_id || defProd })).filter(r => r.customer_phone && (r.shipping_address || '').length >= 2);
        if (!validRows.length) return showWizardToast('কোনো বৈধ অর্ডার নেই!', 'error');

        const btn = document.getElementById('megaSubmitBtn'), btnSave = document.getElementById('megaSaveOrdersBtn');
        const origSubmitHtml = btn ? btn.innerHTML : '', origSaveHtml = btnSave ? btnSave.innerHTML : '';
        if (btn) btn.disabled = true;
        if (btnSave) btnSave.disabled = true;

        const CHUNK_SIZE = 100;
        const totalRows = validRows.length;
        const chunks = [];
        for (let i = 0; i < totalRows; i += CHUNK_SIZE) {
            chunks.push(validRows.slice(i, i + CHUNK_SIZE));
        }

        const aggregatedResult = {
            success: true,
            batch_code: '',
            total: totalRows,
            created: 0,
            skipped: 0,
            failed: 0,
            orders: []
        };

        const restoreButtons = () => {
            if (btn) { btn.disabled = false; btn.innerHTML = origSubmitHtml; }
            if (btnSave) { btnSave.disabled = false; btnSave.innerHTML = origSaveHtml; }
        };

        let processedCount = 0;
        for (let cIdx = 0; cIdx < chunks.length; cIdx++) {
            const chunk = chunks[cIdx];
            const endNum = Math.min(processedCount + chunk.length, totalRows);
            const pct = Math.round((endNum / totalRows) * 100);

            if (chunks.length > 1) {
                const progressMsg = `⏳ অর্ডার সংরক্ষণ চলছে (${endNum}/${totalRows} • ${pct}%)...`;
                if (btn) btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> <span>${progressMsg}</span>`;
                if (btnSave) btnSave.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> <span>${progressMsg}</span>`;
            }

            try {
                const res = await fetch(getWizardApi(), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'import', rows: chunk, batch: getBatchConfig() })
                });
                const d = await res.json();
                if (!d || !d.success) {
                    restoreButtons();
                    const errMsg = d?.message || `ব্যাচ চাঙ্ক ${cIdx + 1} ব্যর্থ হয়েছে।`;
                    if (aggregatedResult.created > 0) {
                        showWizardToast(`⚠️ ${aggregatedResult.created}টি সফল হওয়ার পর সমস্যা হয়েছে: ${errMsg}`, 'error');
                        showBulkSuccessModal(aggregatedResult);
                    } else {
                        showWizardToast(errMsg, 'error');
                    }
                    return;
                }

                if (!aggregatedResult.batch_code && d.batch_code) {
                    aggregatedResult.batch_code = d.batch_code;
                }
                aggregatedResult.created += (d.created || 0);
                aggregatedResult.skipped += (d.skipped || 0);
                aggregatedResult.failed += (d.failed || 0);
                if (Array.isArray(d.orders)) {
                    aggregatedResult.orders.push(...d.orders);
                }
                processedCount = endNum;
            } catch (err) {
                restoreButtons();
                const netErr = `নেটওয়ার্ক সংযোগ বিচ্ছিন্ন হয়েছে (${processedCount}/${totalRows} সম্পন্ন)।`;
                if (aggregatedResult.created > 0) {
                    showWizardToast(`⚠️ ${aggregatedResult.created}টি সফল হওয়ার পর নেটওয়ার্ক ড্রপ করেছে।`, 'error');
                    showBulkSuccessModal(aggregatedResult);
                } else {
                    showWizardToast(netErr, 'error');
                }
                return;
            }
        }

        restoreButtons();
        playSuccessChime();
        showBulkSuccessModal(aggregatedResult);

        const orderIds = aggregatedResult.orders.map(o => o.id).filter(Boolean);
        const printBase = (document.getElementById('bulkWizardRoot')?.dataset?.mode === 'employee') ? '../admin/print_stickers.php' : 'print_stickers.php';
        const printLink = orderIds.length ? ` <a href="${printBase}?ids=${orderIds.join(',')}&mark=1" target="_blank" class="underline ml-2 font-black text-amber-200">🖨️ ১২-পিস স্টিকার প্রিন্ট দিন</a>` : '';
        showWizardToast(`🎉 মোট ${aggregatedResult.created}টি অর্ডার নিশ্চিত হয়েছে!${printLink}`);
    }

    function showBulkSuccessModal(data) {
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

        const idsQuery = orderIds.join(',');
        const stickerBtn = document.getElementById('successPrintStickerBtn');
        if (stickerBtn) stickerBtn.href = `${printBase}?ids=${idsQuery}&layout=12&mark=1`;

        const manifestBtn = document.getElementById('successPrintManifestBtn');
        if (manifestBtn) manifestBtn.href = `${manifestBase}?ids=${idsQuery}`;

        const ordersBtn = document.getElementById('successViewOrdersBtn');
        if (ordersBtn) ordersBtn.href = ordersUrl;

        modal.classList.remove('hidden');
    }

    function closeBulkSuccessModal() {
        document.getElementById('bulkDispatchSuccessModal')?.classList.add('hidden');
    }

    window.BulkOrdersSubmitter = {
        showWizardToast,
        playSuccessChime,
        submitMegaBatch,
        showBulkSuccessModal,
        closeBulkSuccessModal
    };
    window.showWizardToast = showWizardToast;
    window.playSuccessChime = playSuccessChime;
    window.closeBulkSuccessModal = closeBulkSuccessModal;
})(window);
