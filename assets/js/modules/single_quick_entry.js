/**
 * Single Quick Order Entry Controller
 * Handles 1-Click AI paste parsing, district-thana auto cascade, visual confirmation badges, and order dispatch.
 * Complies with strict 200-300 lines limit (FAANG Modular Rule 3).
 * @version 2.0.0
 */

(function (root) {
    'use strict';

    function getApi() {
        return (typeof root.getWizardApi === 'function')
            ? root.getWizardApi()
            : (document.getElementById('bulkWizardRoot')?.dataset.api || 'api_bulk_orders.php');
    }

    function getConfig() {
        return (typeof root.getBatchConfig === 'function')
            ? root.getBatchConfig()
            : {};
    }

    function toast(msg, type = 'success') {
        if (typeof root.showWizardToast === 'function') {
            root.showWizardToast(msg, type);
        }
    }

    function chime() {
        if (typeof root.playSuccessChime === 'function') {
            root.playSuccessChime();
        }
    }

    root.fillSampleSingle = function () {
        const el = document.getElementById('singlePasteInput');
        if (!el) return;
        el.value = "নাম: তানভীর আহমেদ\nমোবাইল: ০১৭১২৩৪৫৬৭৮\nবিকল্প ফোন: ০১৮৯৯৮৮৭৭৬৬\nঠিকানা: বাসা ১৪, রোড ৭, ধানমন্ডি, ঢাকা\nসুন্দরবনের মধু ১ কেজি ৯৫০ টাকা\nকালার: গোল্ডেন";
        root.parseSingleQuick();
    };

    root.onWizardDistrictChange = function (selectedThana = '') {
        const distEl = document.getElementById('s_district'), thanaEl = document.getElementById('s_thana');
        if (!distEl || !thanaEl) return;
        const dist = distEl.value.trim();
        thanaEl.innerHTML = '<option value="">-- থানা নির্বাচন করুন --</option>';

        const dB = document.getElementById('s_distBadge');
        if (dB) {
            if (dist) {
                dB.className = 'text-[10px] text-emerald-700 font-black bg-emerald-100 px-1.5 py-0.5 rounded border border-emerald-300';
                dB.innerHTML = '✓ ' + dist + ' (ম্যানুয়াল)';
            } else {
                dB.className = 'text-[10px] text-orange-600 font-bold bg-orange-100 px-1 rounded';
                dB.textContent = 'অটো-শনাক্ত';
            }
        }
        if (!dist) return;

        const map = root._wizardDistrictsMap || {};
        const thanas = Array.isArray(map[dist]) ? map[dist] : (root.BDGeoIntelligence ? root.BDGeoIntelligence.getThanas(dist) : ['সদর']);
        let target = (selectedThana || '').trim() || 'সদর', matched = false;
        thanas.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t; opt.textContent = t;
            if (target && (t === target || target.includes(t) || t.includes(target))) { opt.selected = true; matched = true; }
            thanaEl.appendChild(opt);
        });
        if (target && !matched) {
            const cOpt = document.createElement('option');
            cOpt.value = target; cOpt.textContent = target; cOpt.selected = true; thanaEl.appendChild(cOpt);
        }
    };

    root.clearSingleForm = function () {
        ['singlePasteInput', 's_name', 's_phone', 's_secondary_phone', 's_address', 's_district', 's_thana', 's_amount', 's_note'].forEach(id => {
            const el = document.getElementById(id); if (el) el.value = '';
        });
        const exEl = document.getElementById('s_is_exchange'); if (exEl) exEl.checked = false;
        const pEl = document.getElementById('s_product'); if (pEl) pEl.selectedIndex = 0;
        const qEl = document.getElementById('s_qty'); if (qEl) qEl.value = '1';
        document.getElementById('singleConfidenceBadge')?.classList.add('hidden');
        document.getElementById('s_phoneTrustBadge')?.classList.add('hidden');
        const dB = document.getElementById('s_distBadge'), tB = document.getElementById('s_thanaBadge');
        if (dB) { dB.className = 'text-[10px] text-orange-600 font-bold bg-orange-100 px-1 rounded'; dB.textContent = 'অটো-শনাক্ত'; }
        if (tB) { tB.className = 'text-[10px] text-indigo-600 font-bold bg-indigo-100 px-1 rounded'; tB.textContent = 'অটো-শনাক্ত'; }
    };

    function applySingleParsedResult(r, cfg) {
        if (typeof root.applySingleParsedResult === 'function') {
            root.applySingleParsedResult(r, cfg, getApi, toast, chime);
        }
    }

    root.parseSingleQuick = function () {
        const text = document.getElementById('singlePasteInput')?.value || '';
        if (!text.trim()) { toast('মেসেজ পেস্ট করুন।', 'error'); return; }
        const cfg = getConfig();

        if (root.CourierDeterministicParser && typeof root.CourierDeterministicParser.parseSingle === 'function') {
            const r = root.CourierDeterministicParser.parseSingle(text, 0);
            applySingleParsedResult(r, cfg);
            return;
        }

        fetch(getApi(), {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'parse', text, default_product_id: cfg.default_product_id })
        }).then(r => r.json()).then(d => {
            if (!d.success || !d.rows || !d.rows.length) { toast(d.message || 'শনাক্ত করা যায়নি', 'error'); return; }
            applySingleParsedResult(d.rows[0], cfg);
        }).catch(() => toast('পার্সিং নেটওয়ার্ক ত্রুটি', 'error'));
    };

    root.submitSingleOrder = function () {
        const prodVal = parseInt(document.getElementById('s_product')?.value || '0', 10);
        const batchProdVal = parseInt(document.getElementById('batchDefaultProduct')?.value || '0', 10);
        const productId = prodVal > 0 ? prodVal : batchProdVal;

        const row = {
            customer_name: document.getElementById('s_name')?.value.trim() || '',
            customer_phone: document.getElementById('s_phone')?.value.trim() || '',
            secondary_phone: document.getElementById('s_secondary_phone')?.value.trim() || '',
            shipping_address: document.getElementById('s_address')?.value.trim() || '',
            district: document.getElementById('s_district')?.value.trim() || '',
            thana: document.getElementById('s_thana')?.value.trim() || '',
            quantity: parseInt(document.getElementById('s_qty')?.value || '1', 10),
            amount: parseFloat(document.getElementById('s_amount')?.value || '0'),
            note: document.getElementById('s_note')?.value.trim() || '',
            is_exchange: document.getElementById('s_is_exchange')?.checked ? 1 : 0,
            exchange_note: document.getElementById('s_note')?.value.trim() || '',
            product_id: productId
        };
        if (!row.customer_phone || !row.shipping_address) { toast('মোবাইল ও ঠিকানা আবশ্যক!', 'error'); return; }
        const btn = document.getElementById('singleSubmitBtn'); if (btn) btn.disabled = true;

        fetch(getApi(), {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'import', rows: [row], batch: getConfig() })
        }).then(r => r.json()).then(d => {
            if (btn) btn.disabled = false;
            if (d.success && d.created > 0) {
                chime(); toast(`অর্ডার #${d.orders?.[0]?.order_number || ''} তৈরি হয়েছে!`); root.clearSingleForm();
            } else { toast(d.message || 'অর্ডার ব্যর্থ বা ডুপ্লিকেট স্কিপ।', 'error'); }
        }).catch(() => { if (btn) btn.disabled = false; });
    };

    document.addEventListener('DOMContentLoaded', () => {
        const inp = document.getElementById('singlePasteInput');
        if (inp) {
            inp.addEventListener('paste', () => {
                setTimeout(() => { if (inp.value.trim().length > 10) root.parseSingleQuick(); }, 60);
            });
        }

        const phoneInp = document.getElementById('s_phone');
        if (phoneInp) {
            phoneInp.addEventListener('blur', () => {
                const ph = phoneInp.value.trim();
                if (ph && typeof root.checkSingleCustomerTrust === 'function') {
                    root.checkSingleCustomerTrust(ph, getApi);
                }
            });
        }

        const prodSel = document.getElementById('s_product');
        if (prodSel) {
            prodSel.addEventListener('change', () => {
                const amtInp = document.getElementById('s_amount');
                const opt = prodSel.options[prodSel.selectedIndex];
                const price = parseFloat(opt?.dataset?.price || '0');
                if (price > 0 && amtInp && (!amtInp.value || parseFloat(amtInp.value) <= 0)) {
                    const qty = parseInt(document.getElementById('s_qty')?.value || '1', 10) || 1;
                    amtInp.value = price * qty;
                }
            });
        }
    });

}(typeof window !== 'undefined' ? window : this));
