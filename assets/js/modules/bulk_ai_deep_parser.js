/**
 * Bulk AI Deep Parser Module
 * Central AI Gateway (Gemini 2.5 Flash / OpenAI GPT-4o-mini) Integration for Bulk Order Entry.
 * Handles unstructured customer WhatsApp messages with deep neural natural language extraction.
 * Strictly FAANG Rule 3 Compliant (< 100 lines).
 * @version 1.0.0 (SemVer 2.0.0)
 */
(function (root, factory) {
    if (typeof define === 'function' && define.amd) define([], () => factory(root));
    else if (typeof module === 'object' && module.exports) module.exports = factory(typeof global !== 'undefined' ? global : root);
    else root.BulkAiDeepParser = factory(root);
}(typeof self !== 'undefined' ? self : this, function (root) {
    'use strict';

    async function parseWithGeminiAi() {
        const text = (document.getElementById('megaPasteInput')?.value || '').trim();
        if (!text) return (typeof showWizardToast === 'function') ? showWizardToast('পেস্ট বক্সে অন্তত একটি অর্ডারের তথ্য দিন।', 'error') : alert('খালি টেক্সট');
        const btn = document.getElementById('megaAiParseBtn'), origTxt = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-amber-300"></i> <span>AI প্রসেসিং চলছে...</span>'; }

        try {
            const api = (typeof getWizardApi === 'function') ? getWizardApi() : 'api_bulk_orders.php';
            const res = await fetch(api, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'ai_parse', text })
            });
            const d = await res.json();
            if (!d?.success || !d.rows?.length) throw new Error(d?.message || 'AI পার্সিং সফল হয়নি');

            const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
            const phoneFreq = {};
            d.rows.forEach(r => {
                const p = String(r.customer_phone || '').replace(/\D+/g, '');
                if (p) phoneFreq[p] = (phoneFreq[p] || 0) + 1;
            });

            parsedBatchRows = d.rows.map((r, i) => {
                let cleanP = String(r.customer_phone || '').replace(/\D+/g, '').replace(/^880/, '0').replace(/^88/, '');
                if (cleanP.length === 10 && cleanP.startsWith('1')) cleanP = '0' + cleanP;
                const m = (typeof resolveBilingualProduct === 'function') ? resolveBilingualProduct(r.product_name, r.special_note || r.note, prods, r.cod_amount || r.amount, r.quantity || 1) : null;
                const pId = m ? m.id : (prods[0]?.id || 0), pName = m ? m.name : (prods[0]?.name || '');
                let dist = r.district || '', thana = r.thana || 'সদর';
                if (!dist && window.BDGeoIntelligence?.resolveLocation) {
                    const gl = window.BDGeoIntelligence.resolveLocation(r.shipping_address || '');
                    dist = gl.district || 'ঢাকা'; thana = gl.thana || 'সদর';
                }
                const isValid = Boolean(cleanP && cleanP.length === 11 && dist && thana && pId);
                return {
                    id: i + 1, selected: true, customer_name: r.customer_name || 'গ্রাহক', customer_phone: cleanP,
                    secondary_phone: r.secondary_phone || '', shipping_address: r.shipping_address || '',
                    district: dist, thana: thana, thana_unresolved: false, thana_manually_selected: false,
                    quantity: r.quantity || 1, amount: r.cod_amount || r.amount || (parseFloat(prods[0]?.price) || 0),
                    product_id: pId, product_name: pName, variant: r.variant || '', size: r.size || '', color: r.color || '',
                    note: r.special_note || r.note || '', in_batch_dup: (phoneFreq[cleanP] || 0) > 1, existing_dup: null, issues: isValid ? [] : ['তথ্য অসম্পূর্ণ'],
                    raw_text: JSON.stringify(r), is_valid: isValid
                };
            });

            currentFilterMode = 'all'; currentProdFilter = 0;
            document.getElementById('megaPreviewSection')?.classList.remove('hidden');
            if (typeof updateMegaCounters === 'function') updateMegaCounters();
            if (typeof renderParsedCards === 'function') renderParsedCards();
            if (typeof playSuccessChime === 'function') playSuccessChime();
            const provTag = d.provider === 'openai' ? 'OpenAI GPT-4o' : 'Google Gemini 2.5';
            if (typeof showWizardToast === 'function') showWizardToast(`✨ AI ডিপ পার্সিং সম্পন্ন: ${parsedBatchRows.length}টি পার্সেল প্রস্তুত! (${provTag})`);
            if (typeof checkBatchExistingDuplicates === 'function') checkBatchExistingDuplicates();
        } catch (err) {
            console.warn('AI Parse fallback triggered:', err);
            if (typeof showWizardToast === 'function') showWizardToast('AI টাইমআউট, ফাজি পার্সার দিয়ে সম্পন্ন হচ্ছে...', 'error');
            if (typeof parseMegaBatch === 'function') parseMegaBatch();
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = origTxt; }
        }
    }

    if (typeof window !== 'undefined') window.parseWithGeminiAi = parseWithGeminiAi;

    return { parseWithGeminiAi };
}));
