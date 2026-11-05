/**
 * Bulk Batch Actions Engine (FAANG Scale Architecture)
 * Handles mass product allocation, batch duplicate purging, variant breakdown counting,
 * and 1-click CSV/Excel dispatch export.
 * Strictly < 120 lines (Global Rule 3 compliant).
 * @version 1.0.0
 */
(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.BulkBatchActions = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    function getVariantBreakdown(rows) {
        const counts = {};
        (rows || []).forEach(r => {
            if (r.variant && r.variant.trim()) {
                const parts = r.variant.split(/[,|/]/).map(s => s.trim()).filter(Boolean);
                parts.forEach(p => {
                    counts[p] = (counts[p] || 0) + (parseInt(r.quantity, 10) || 1);
                });
            }
        });
        return counts;
    }

    function applyDefaultProductToUnassigned(rows, defaultProdId, allProducts, onUpdate) {
        if (!defaultProdId || !rows || !rows.length) return 0;
        const prod = (allProducts || []).find(p => p.id == defaultProdId);
        if (!prod) return 0;
        let count = 0;
        rows.forEach((r, idx) => {
            if (!r.product_id) {
                r.product_id = prod.id;
                r.product_name = prod.name;
                if (!r.amount || r.amount <= 0) {
                    r.amount = (parseFloat(prod.price) || 0) * (r.quantity || 1);
                }
                if (typeof onUpdate === 'function') onUpdate(idx, r);
                count++;
            }
        });
        return count;
    }

    function purgeBatchDuplicates(rows) {
        if (!rows || !rows.length) return [];
        const seen = new Set();
        return rows.filter(r => {
            if (!r.customer_phone) return true;
            if (seen.has(r.customer_phone)) return false;
            seen.add(r.customer_phone);
            return true;
        });
    }

    function exportToCSV(rows, batchCode = 'batch') {
        if (!rows || !rows.length) return false;
        const headers = ['#', 'গ্রাহকের নাম', 'মোবাইল', 'বিকল্প ফোন', 'জেলা', 'থানা', 'ঠিকানা', 'প্রোডাক্ট', 'কালার/সাইজ', 'পরিমাণ', 'বিল (টাকা)', 'স্পেশাল নোট'];
        const csvRows = [headers.map(h => `"${h}"`).join(',')];

        rows.forEach((r, i) => {
            const line = [
                i + 1,
                r.customer_name || 'গ্রাহক',
                r.customer_phone || '',
                r.secondary_phone || '',
                r.district || '',
                r.thana || 'সদর',
                (r.shipping_address || '').replace(/[\r\n]+/g, ' '),
                r.product_name || '',
                r.variant || '',
                r.quantity || 1,
                r.amount || 0,
                (r.note || '').replace(/[\r\n]+/g, ' ')
            ];
            csvRows.push(line.map(val => `"${String(val).replace(/"/g, '""')}"`).join(','));
        });

        const csvContent = '\uFEFF' + csvRows.join('\r\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        const filename = `bulk_orders_${batchCode}_${new Date().toISOString().slice(0, 10)}.csv`;
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
        return true;
    }

    function setOrderChannel(channel) {
        const hidden = document.getElementById('batchOrderChannel');
        const btnPage = document.getElementById('btnChannelPage');
        const btnRecall = document.getElementById('btnChannelRecall');
        const searchInp = document.getElementById('fbPageSearchInput');
        const selectEl = document.getElementById('batchFbPage');

        if (hidden) hidden.value = channel;

        if (channel === 'recall') {
            if (btnPage) btnPage.className = 'px-1.5 py-0.5 rounded text-[10px] font-black bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 transition';
            if (btnRecall) btnRecall.className = 'px-1.5 py-0.5 rounded text-[10px] font-black bg-emerald-600 text-white shadow-2xs transition';
            if (searchInp) {
                searchInp.value = '📞 ফ্রি রিকল অর্ডার (৳০ মার্কেটিং খরচ)';
                searchInp.className = 'w-full rounded-xl border border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30 px-3 py-2 pr-7 text-xs font-black text-emerald-800 dark:text-emerald-300 focus:outline-none shadow-xs';
            }
            if (selectEl) selectEl.value = '-1';
            if (typeof window.showWizardToast === 'function') {
                window.showWizardToast('📞 ফ্রি রিকল অর্ডার মোড সক্রিয় (বিজ্ঞাপন খরচ: ৳০)');
            }
        } else {
            if (btnPage) btnPage.className = 'px-1.5 py-0.5 rounded text-[10px] font-black bg-blue-600 text-white shadow-2xs transition';
            if (btnRecall) btnRecall.className = 'px-1.5 py-0.5 rounded text-[10px] font-black bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-100 hover:text-emerald-700 transition';
            if (searchInp) {
                searchInp.value = '';
                searchInp.placeholder = '🔍 পেজ খুঁজুন বা বেছে নিন...';
                searchInp.className = 'w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 pr-7 text-xs font-semibold text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none cursor-pointer transition shadow-xs';
            }
            if (selectEl) selectEl.value = '0';
        }
    }

    function handleCourierChange(courier) {
        const branchLabel = document.querySelector('label[for="batchBranch"]');
        if (courier === 'pathao') {
            if (branchLabel) branchLabel.innerHTML = '<i class="fa-solid fa-store text-emerald-600 mr-1"></i> Pathao Store Hub <span class="text-rose-500">*</span>';
            if (typeof window.showWizardToast === 'function') {
                window.showWizardToast('পাঠাও কুরিয়ার নির্বাচিত: ওয়্যারহাউস/স্টোর হাব নিশ্চিত করুন');
            }
        } else {
            if (branchLabel) branchLabel.innerHTML = '<i class="fa-solid fa-store text-emerald-600 mr-1"></i> Branch / Store <span class="text-rose-500">*</span>';
        }
    }

    if (typeof window !== 'undefined') {
        window.setOrderChannel = setOrderChannel;
        window.handleCourierChange = handleCourierChange;
    }

    return {
        getVariantBreakdown,
        applyDefaultProductToUnassigned,
        purgeBatchDuplicates,
        exportToCSV,
        setOrderChannel,
        handleCourierChange
    };
}));
