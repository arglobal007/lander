/**
 * Sector 2: Courier Hub Smart Batch Dispatcher
 * Automatically chunks large bulk push requests into safe batches to prevent server timeouts and JSON parse errors.
 * Strictly Rule 3 Compliant (< 150 lines).
 * 
 * @version 1.0.0 (v3.999.36)
 */
window.CourierBatchDispatcher = (function () {
    'use strict';

    const DEFAULT_CHUNK_SIZE = 5;

    function chunkArray(arr, size) {
        const chunks = [];
        for (let i = 0; i < arr.length; i += size) {
            chunks.push(arr.slice(i, i + size));
        }
        return chunks;
    }

    async function dispatchSingleChunk(chunkIds, provider, extra) {
        let lastErr = null;
        for (let attempt = 0; attempt < 3; attempt++) {
            try {
                const res = await fetch('api_courier_hub.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'push_bulk', order_ids: chunkIds, provider, extra })
                });

                const rawText = await res.text();
                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (err) {
                    if ((res.status === 429 || res.status >= 500 || rawText.includes('<!DOCTYPE')) && attempt < 2) {
                        await new Promise(r => setTimeout(r, 1200 * (attempt + 1)));
                        continue;
                    }
                    if (rawText.includes('<!DOCTYPE') || res.status >= 500) {
                        throw new Error(`সার্ভার টাইমআউট বা সংযোগ বিচ্ছিন্ন হয়েছে (HTTP ${res.status})। অনুগ্রহ করে পেজ রিফ্রেশ করে আবার চেষ্টা করুন।`);
                    }
                    throw new Error(`সার্ভার থেকে ত্রুটিপূর্ণ উত্তর এসেছে: ${err.message}`);
                }
                if ((res.status === 429 || res.status >= 500) && attempt < 2) {
                    await new Promise(r => setTimeout(r, 1200 * (attempt + 1)));
                    continue;
                }
                return data;
            } catch (err) {
                lastErr = err;
                if (attempt < 2) {
                    await new Promise(r => setTimeout(r, 1200 * (attempt + 1)));
                    continue;
                }
            }
        }
        throw lastErr || new Error('নেটওয়ার্ক সংযোগ ব্যর্থ হয়েছে।');
    }

    async function pushInBatches(orderIds, provider, extra = {}, options = {}) {
        const ids = Array.isArray(orderIds) ? orderIds.map(Number).filter(Boolean) : [];
        if (!ids.length) return { success: false, ok: 0, failed: 0, results: [], message: 'বুকিংয়ের জন্য কোনো পার্সেল নেই।' };

        const chunkSize = options.chunkSize || DEFAULT_CHUNK_SIZE;
        const chunks = chunkArray(ids, chunkSize);
        const total = ids.length;

        const banner = document.getElementById(options.bannerId || 'hub-progress-banner');
        const progressText = document.getElementById(options.progressTextId || 'hub-progress-text');
        if (banner) banner.classList.remove('hidden');

        let totalOk = 0;
        let totalFailed = 0;
        let combinedResults = [];
        let processed = 0;

        try {
            for (let i = 0; i < chunks.length; i++) {
                const chunk = chunks[i];
                const chunkStart = processed + 1;
                const chunkEnd = Math.min(processed + chunk.length, total);
                const percent = Math.round((chunkEnd / total) * 100);

                if (progressText) {
                    const provLabel = provider === 'pathao' ? 'Pathao' : (provider === 'steadfast' ? 'Steadfast' : 'Courier');
                    progressText.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-1.5 text-amber-300"></i> ${provLabel}-এ পাঠানো হচ্ছে: <b>${chunkEnd}/${total}</b> (${percent}%) — ব্যাচ ${i + 1}/${chunks.length}...`;
                }

                if (typeof options.onProgress === 'function') {
                    options.onProgress(chunkEnd, total, percent, i + 1, chunks.length);
                }

                const chunkResult = await dispatchSingleChunk(chunk, provider, extra);
                totalOk += (chunkResult.ok || 0);
                totalFailed += (chunkResult.failed || 0);
                if (Array.isArray(chunkResult.results)) {
                    combinedResults = combinedResults.concat(chunkResult.results);
                }
                processed += chunk.length;
            }

            return {
                success: totalOk > 0,
                ok: totalOk,
                failed: totalFailed,
                results: combinedResults,
                message: `🎉 মোট ${total}টি পার্সেলের বুকিং সম্পন্ন!\n• সফল: ${totalOk}টি\n• ব্যর্থ: ${totalFailed}টি`
            };
        } finally {
            if (banner) banner.classList.add('hidden');
        }
    }

    return {
        chunkArray,
        pushInBatches
    };
})();
