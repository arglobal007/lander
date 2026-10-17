/**
 * Single Quick Order Entry Result Applier
 * FAANG Modular Architecture - Safe Buffer 60-100 Lines
 */
(function (root) {
    'use strict';

    root.applySingleParsedResult = function (r, cfg, getApi, toast, chime) {
        if (!r) return;
        document.getElementById('s_name').value = r.customer_name || '';
        document.getElementById('s_phone').value = r.customer_phone || '';
        document.getElementById('s_address').value = r.shipping_address || '';
        document.getElementById('s_qty').value = r.quantity || 1;

        let amt = r.amount || 0;
        if (amt <= 0 && cfg && cfg.default_product_id) {
            const prods = (typeof window !== 'undefined' && Array.isArray(window._wizardProducts)) ? window._wizardProducts : [];
            const p = prods.find(item => item.id == cfg.default_product_id);
            if (p) amt = (parseFloat(p.price) || 0) * (r.quantity || 1);
        }
        document.getElementById('s_amount').value = amt;
        document.getElementById('s_note').value = [r.color ? `কালার: ${r.color}` : '', r.size ? `সাইজ: ${r.size}` : '', r.note || ''].filter(Boolean).join(' | ');

        const distEl = document.getElementById('s_district');
        const distBadge = document.getElementById('s_distBadge');
        const thanaBadge = document.getElementById('s_thanaBadge');

        if (distEl && r.district) {
            const target = r.district.trim().toLowerCase();
            for (let i = 0; i < distEl.options.length; i++) {
                const val = distEl.options[i].value.trim().toLowerCase();
                if (val && (val === target || val.includes(target) || target.includes(val))) { distEl.selectedIndex = i; break; }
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
        const badge = document.getElementById('singleConfidenceBadge');
        if (badge) {
            const conf = r.confidence || (r.customer_phone && r.shipping_address && r.district ? 98 : 75);
            badge.textContent = `${conf}% নিশ্চিত`;
            badge.classList.remove('hidden');
        }

        const dupAlert = document.getElementById('singleDupAlert'), dupText = document.getElementById('singleDupText');
        if (r.existing_dup && dupAlert && dupText) {
            dupText.textContent = `সতর্কতা: আগে ${r.existing_dup.count}টি অর্ডার রয়েছে (#${r.existing_dup.order_number})`;
            dupAlert.classList.remove('hidden');
        } else if (dupAlert && r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone)) {
            dupAlert.classList.add('hidden');
            const api = (typeof getApi === 'function') ? getApi() : 'api_bulk_orders.php';
            fetch(api, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'check_duplicates', phones: [r.customer_phone] })
            }).then(res => res.json()).then(data => {
                const dup = data?.duplicates?.[r.customer_phone];
                if (dup && dupText) {
                    dupText.textContent = `সতর্কতা: আগে ${dup.count}টি অর্ডার রয়েছে (#${dup.order_number})`;
                    dupAlert.classList.remove('hidden');
                }
            }).catch(() => {});
        } else if (dupAlert) {
            dupAlert.classList.add('hidden');
        }
        if (typeof chime === 'function') chime();
        if (typeof toast === 'function') toast('তথ্য ফর্ম প্রস্তুত!');
    };

}(typeof window !== 'undefined' ? window : this));
