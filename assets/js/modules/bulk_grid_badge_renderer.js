/**
 * Bulk Grid Badge Renderer & Row QC Decorator
 * Handles status pills, validation badges, and cell highlight styling.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.BulkGridBadgeRenderer = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    function escapeHtml(str) {
        return (str || '').toString().replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function renderStatusBadge(r) {
        const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
        const isAddrValid = Boolean(r.shipping_address && r.shipping_address.length >= 3);
        const hasDist = Boolean(r.district);
        const hasProd = Boolean(r.product_id);

        if (r.in_batch_dup) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-300">ব্যাচ ডুপ্লিকেট</span>';
        }
        if (r.existing_dup) {
            return `<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300" title="আগে ${r.existing_dup.count}টি অর্ডার">ডুপ্লিকেট (${r.existing_dup.count})</span>`;
        }
        if (isPhValid && isAddrValid && hasDist && hasProd) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 flex items-center gap-1"><i class="fa-solid fa-circle-check text-emerald-600"></i> রেডি</span>';
        }
        if (!hasProd && isPhValid && isAddrValid && hasDist) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 flex items-center gap-1" title="প্রোডাক্ট নির্বাচন করুন"><i class="fa-solid fa-box-open text-amber-600"></i> প্রোডাক্ট বাকি</span>';
        }
        if (!hasDist && isPhValid && isAddrValid) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-800 flex items-center gap-1" title="জেলা নির্বাচন করুন"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i> জেলা বাকি</span>';
        }
        const issues = (r.issues && r.issues.length) ? r.issues.join(' | ') : 'ত্রুটি';
        return `<span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 flex items-center gap-1" title="${escapeHtml(issues)}"><i class="fa-solid fa-circle-xmark text-rose-600"></i> ত্রুটি</span>`;
    }

    function updateRowStatus(idx, r) {
        const el = document.getElementById('row_status_' + idx);
        if (el && r) el.innerHTML = renderStatusBadge(r);

        const phEl = document.getElementById('row_phone_' + idx);
        if (phEl && r) {
            const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
            phEl.className = isPhValid
                ? 'w-full text-xs font-mono font-bold px-2 py-1.5 rounded-lg border border-slate-200 text-slate-900 focus:border-orange-500 focus:outline-none bg-white shadow-2xs'
                : 'w-full text-xs font-mono font-bold px-2 py-1.5 rounded-lg border border-rose-400 bg-rose-50 text-rose-900 focus:border-orange-500 focus:outline-none bg-white shadow-2xs';
        }
        const prEl = document.getElementById('row_prod_' + idx);
        if (prEl && r) {
            prEl.className = r.product_id
                ? 'w-full text-xs font-bold px-2 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-800 focus:border-orange-500 focus:outline-none'
                : 'w-full text-xs font-bold px-2 py-1.5 rounded-lg border border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300 focus:border-orange-500 focus:outline-none';
        }
    }

    return {
        escapeHtml: escapeHtml,
        renderStatusBadge: renderStatusBadge,
        updateRowStatus: updateRowStatus
    };
}));
