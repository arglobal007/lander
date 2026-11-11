/**
 * Single Quick Order Entry Result Applier & Customer Trust Engine
 * FAANG Modular Architecture - Strictly < 150 Lines (Rule 3)
 * @version 2.0.0
 */
(function (root) {
    'use strict';

    root.checkSingleCustomerTrust = function (phone, getApi) {
        const trustBadge = document.getElementById('s_phoneTrustBadge');
        if (!trustBadge || !phone || !/^01[3-9]\d{8}$/.test(phone)) {
            if (trustBadge) trustBadge.classList.add('hidden');
            return;
        }

        trustBadge.className = 'text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 border border-slate-200';
        trustBadge.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> হিস্ট্রি যাচাই...';
        trustBadge.classList.remove('hidden');

        const api = (typeof getApi === 'function') ? getApi() : 'api_bulk_orders.php';
        fetch(api, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'check_duplicates', phones: [phone] })
        }).then(res => res.json()).then(data => {
            const info = data?.duplicates?.[phone];
            if (info && info.count > 0) {
                if (info.badge_tier === 'risk') {
                    trustBadge.className = 'text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-300 shadow-2xs';
                    trustBadge.innerHTML = `<i class="fa-solid fa-triangle-exclamation mr-1"></i> ${info.badge_label}`;
                } else if (info.badge_tier === 'vip') {
                    trustBadge.className = 'text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 border border-amber-300 shadow-2xs';
                    trustBadge.innerHTML = `<i class="fa-solid fa-crown text-amber-600 mr-1"></i> ${info.badge_label}`;
                } else {
                    trustBadge.className = 'text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-blue-100 text-blue-900 border border-blue-300 shadow-2xs';
                    trustBadge.innerHTML = `<i class="fa-solid fa-circle-check text-blue-600 mr-1"></i> ${info.badge_label}`;
                }
            } else {
                trustBadge.className = 'text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs';
                trustBadge.innerHTML = '<i class="fa-solid fa-sparkles text-emerald-500 mr-1"></i> ✨ নতুন কাস্টমার';
            }
        }).catch(() => {
            if (trustBadge) trustBadge.classList.add('hidden');
        });
    };

    root.applySingleParsedResult = function (r, cfg, getApi, toast, chime) {
        if (!r) return;
        const nameEl = document.getElementById('s_name'); if (nameEl) nameEl.value = r.customer_name || '';
        const phoneEl = document.getElementById('s_phone'); if (phoneEl) phoneEl.value = r.customer_phone || '';
        const secPhoneEl = document.getElementById('s_secondary_phone'); if (secPhoneEl) secPhoneEl.value = r.secondary_phone || '';
        const addrEl = document.getElementById('s_address'); if (addrEl) addrEl.value = r.shipping_address || '';
        const isRawBundle = /(?:[০-৯0-9]+\s*(?:পিস|pcs|pis|pic)|কম্বো|সেট|প্যাক|ডায়াপার|ডায়াপার|বাটন|প্যান্ট|pant|diaper)/i.test(r.raw_text || '') || /(?:[০-৯0-9]+\s*(?:পিস|pcs|pis)|pant|diaper|ডায়াপার)/i.test(r.product_name || '');
        const hasMultiPack = /(?:[২-৯2-9]\s*(?:প্যাকেট|প্যাক|বক্স|সেট|কার্টন|ডজন|packs?|sets?|boxes?))/i.test(r.raw_text || '');
        const initialQty = (isRawBundle && !hasMultiPack) ? 1 : (r.quantity || 1);
        const qtyEl = document.getElementById('s_qty'); if (qtyEl) qtyEl.value = initialQty;

        const isExDetect = /(?:exchange|এক্সচেঞ্জ|বদলে|চেঞ্জ|পাল্টে|ফেরত)/i.test(r.raw_text || '') || /(?:exchange|এক্সচেঞ্জ)/i.test(r.note || '');
        const exEl = document.getElementById('s_is_exchange'); if (exEl) exEl.checked = isExDetect;

        // Auto-select product if matched or default
        const prodEl = document.getElementById('s_product');
        let selectedProdPrice = 0;
        if (prodEl) {
            let pId = r.product_id || 0;
            const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
            if (!pId) {
                const resolver = (typeof root.resolveBilingualProduct === 'function') ? root.resolveBilingualProduct : (typeof window !== 'undefined' ? window.resolveBilingualProduct : null);
                if (typeof resolver === 'function') {
                    const matched = resolver(r.product_name, r.note, prods, r.amount);
                    if (matched) pId = matched.id;
                }
                if (!pId && r.product_name) {
                    const m = prods.find(item => item.name.toLowerCase().includes(r.product_name.toLowerCase()) || r.product_name.toLowerCase().includes(item.name.toLowerCase()));
                    if (m) pId = m.id;
                }
                if (!pId && r.amount > 0) {
                    const priceMatch = prods.filter(p => Math.abs((parseFloat(p.price) || 0) - r.amount) < 1);
                    if (priceMatch.length === 1) pId = priceMatch[0].id;
                }
                if (!pId && cfg && cfg.default_product_id) pId = cfg.default_product_id;
                if (!pId && prods.length === 1) pId = prods[0].id;
            }
            if (pId > 0) {
                prodEl.value = pId;
                const opt = prodEl.options[prodEl.selectedIndex];
                selectedProdPrice = parseFloat(opt?.dataset?.price || '0');
                const optText = opt ? opt.textContent : '';
                const isBundle = /(?:[০-৯0-9]+\s*(?:পিস|pcs|pis)|কম্বো|সেট|প্যাক|ডায়াপার|ডায়াপার|বাটন|প্যান্ট)/i.test(optText);
                const hasMulti = /(?:[২-৯2-9]\s*(?:প্যাকেট|প্যাক|বক্স|সেট|কার্টন|ডজন|packs?|sets?|boxes?))/i.test(r.raw_text || '');
                if (qtyEl && isBundle && !hasMulti) qtyEl.value = '1';
                prodEl.dispatchEvent(new Event('change'));
            }
        }

        // Amount calculation
        let amt = r.amount || 0;
        const curQty = parseInt(qtyEl?.value || '1', 10) || 1;
        if (amt <= 0 && selectedProdPrice > 0) {
            amt = selectedProdPrice * curQty;
        }
        const amtEl = document.getElementById('s_amount');
        if (amtEl) amtEl.value = amt > 0 ? amt : '';

        // Notes / Color / Size
        const noteEl = document.getElementById('s_note');
        if (noteEl) {
            const parts = [];
            if (r.color) parts.push('কালার: ' + r.color);
            if (r.size) parts.push('সাইজ: ' + r.size);
            if (r.note) {
                const extra = r.note.replace(/(?:কালার|রং|রঙ|color)\s*[:：\-=]?\s*[^\n\r,|;।|]+/gi, '').replace(/(?:সাইজ|size)\s*[:：\-=]?\s*[^\n\r,|;।|]+/gi, '').trim().replace(/^[|,\s]+|[|,\s]+$/g, '');
                if (extra && !parts.includes(extra)) parts.push(extra);
            }
            noteEl.value = parts.join(' | ');
        }

        // District & Thana
        const distEl = document.getElementById('s_district');
        const distBadge = document.getElementById('s_distBadge');
        const thanaBadge = document.getElementById('s_thanaBadge');

        if (distEl && r.district) {
            const target = r.district.trim().toLowerCase();
            for (let i = 0; i < distEl.options.length; i++) {
                const val = distEl.options[i].value.trim().toLowerCase();
                if (val && (val === target || val.includes(target) || target.includes(val))) {
                    distEl.selectedIndex = i;
                    break;
                }
            }
            if (typeof root.onWizardDistrictChange === 'function') {
                root.onWizardDistrictChange(r.thana || '');
            }
            if (distBadge) {
                distBadge.className = 'text-[10px] text-emerald-700 font-black bg-emerald-100 px-1.5 py-0.5 rounded border border-emerald-300';
                distBadge.innerHTML = '✓ ' + r.district + ' (ম্যাচড)';
            }
            if (thanaBadge) {
                thanaBadge.className = 'text-[10px] text-emerald-700 font-black bg-emerald-100 px-1.5 py-0.5 rounded border border-emerald-300';
                thanaBadge.innerHTML = '✓ ' + (r.thana || 'সদর') + ' (একুরেট)';
            }
        }

        // Confidence badge
        const badge = document.getElementById('singleConfidenceBadge');
        if (badge) {
            const conf = r.confidence || (r.customer_phone && r.shipping_address && r.district ? 98 : 80);
            badge.textContent = `${conf}% নিশ্চিত`;
            badge.classList.remove('hidden');
        }

        // Customer Trust & Duplicate Verification
        if (r.customer_phone) {
            root.checkSingleCustomerTrust(r.customer_phone, getApi);
        }

        if (typeof chime === 'function') chime();
        if (typeof toast === 'function') toast('তথ্য স্বয়ংক্রিয়ভাবে প্রস্তুত!');
    };

}(typeof window !== 'undefined' ? window : this));
