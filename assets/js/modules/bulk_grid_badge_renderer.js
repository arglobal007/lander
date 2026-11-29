/**
 * Bulk Grid Badge Renderer & Row QC Decorator
 * Handles status pills, validation badges, cell highlight styling, and courier feedback.
 * Strictly 200-300 lines (FAANG Modular Rule 3 compliant).
 * @package Khajurabazar
 * @version 3.999.0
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
        return (str || '').toString()
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function renderStatusBadge(r) {
        if (!r) return '';

        // 1. Live Courier Dispatch Status Feedback
        if (r.consignment_id) {
            return `<span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-600 text-white flex items-center gap-1 shadow-2xs" title="কুরিয়ারে বুকিং সম্পন্ন (CID: ${escapeHtml(r.consignment_id)})"><i class="fa-solid fa-truck-fast"></i> CID: ${escapeHtml(r.consignment_id)}</span>`;
        }
        if (r.courier_error) {
            return `<span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-600 text-white flex items-center gap-1 shadow-2xs" title="কুরিয়ার ফেইল্ড: ${escapeHtml(r.courier_error)}"><i class="fa-solid fa-triangle-exclamation"></i> কুরিয়ার ব্যর্থ</span>`;
        }

        if (r.force_allowed) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300 flex items-center justify-center gap-1 shadow-2xs"><i class="fa-solid fa-check-double text-emerald-600"></i> অনুমোদিত</span>';
        }

        // 2. Duplicate Radar Badges
        if (r.in_batch_dup || r.existing_dup) {
            const rowIdx = (r.id ? r.id - 1 : 0);
            const subTitle = r.existing_dup?.returned > 0 ? `রিটার্ন রিস্ক (${r.existing_dup.returned})` : (r.existing_dup?.count ? `পূর্বে ${r.existing_dup.count}টি` : 'ডুপ্লিকেট');
            return `<div class="flex flex-col items-center gap-1">
                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300" title="পূর্বে অর্ডার হিস্ট্রি"><i class="fa-solid fa-repeat text-amber-600"></i> ${escapeHtml(subTitle)}</span>
                <button type="button" onclick="allowDuplicateRow(${rowIdx})" class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-600 hover:bg-emerald-700 text-white shadow-2xs transition active:scale-95" title="ডুপ্লিকেট সত্ত্বেও নতুন অর্ডার হিসেবে কুরিয়ারে পাঠান"><i class="fa-solid fa-check"></i> অনুমোদন দিন</button>
            </div>`;
        }

        // 3. Exchange Order Status
        const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
        const isAddrValid = Boolean(r.shipping_address && r.shipping_address.length >= 3);
        const hasDist = Boolean(r.district);
        const hasThana = Boolean(r.thana && (!r.thana_unresolved || r.thana_manually_selected));
        const hasProd = Boolean(r.product_id);

        if (r.is_exchange) {
            if (isPhValid && isAddrValid && hasDist && hasThana && hasProd) {
                return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-500 text-white flex items-center gap-1 shadow-2xs" title="এক্সচেঞ্জ পার্সেল — আগের পণ্য ফেরত"><i class="fa-solid fa-right-left"></i> এক্সচেঞ্জ রেডি</span>';
            }
            if (!hasProd && isPhValid && isAddrValid && hasDist) {
                return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 flex items-center gap-1"><i class="fa-solid fa-right-left text-amber-600"></i> এক্সচেঞ্জ (পণ্য বাকি)</span>';
            }
            if (!hasDist && isPhValid && isAddrValid) {
                return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-800 flex items-center gap-1"><i class="fa-solid fa-right-left text-amber-600"></i> এক্সচেঞ্জ (জেলা বাকি)</span>';
            }
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 flex items-center gap-1"><i class="fa-solid fa-right-left text-amber-600"></i> এক্সচেঞ্জ</span>';
        }

        // 4. Standard Operational Status Checks
        if (isPhValid && isAddrValid && hasDist && hasThana && hasProd) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 flex items-center gap-1"><i class="fa-solid fa-circle-check text-emerald-600"></i> রেডি</span>';
        }
        if (!hasProd && isPhValid && isAddrValid && hasDist && hasThana) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 flex items-center gap-1" title="প্রোডাক্ট নির্বাচন করুন"><i class="fa-solid fa-box-open text-amber-600"></i> প্রোডাক্ট বাকি</span>';
        }
        if (!hasDist && isPhValid && isAddrValid) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-800 flex items-center gap-1" title="জেলা নির্বাচন করুন"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i> জেলা বাকি</span>';
        }
        if (hasDist && !hasThana && isPhValid && isAddrValid) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-400 flex items-center gap-1 animate-pulse" title="থানা নির্বাচন করুন"><i class="fa-solid fa-location-dot text-amber-600"></i> থানা বাকি</span>';
        }
        if (!isPhValid) {
            return '<span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 border border-rose-300 flex items-center gap-1" title="সঠিক ১১-ডিজিট মোবাইল নম্বর প্রয়োজন"><i class="fa-solid fa-phone text-rose-600"></i> ফোন ভুল</span>';
        }

        const issues = (r.issues && r.issues.length) ? r.issues.join(' | ') : 'ত্রুটি';
        return `<span class="px-2 py-0.5 rounded text-[10px] font-black bg-rose-100 text-rose-800 flex items-center gap-1" title="${escapeHtml(issues)}"><i class="fa-solid fa-circle-xmark text-rose-600"></i> ত্রুটি</span>`;
    }

    function updateRowStatus(idx, r) {
        if (!r) return;
        const statusEl = document.getElementById('row_status_' + idx);
        if (statusEl) statusEl.innerHTML = renderStatusBadge(r);

        const phEl = document.getElementById('row_phone_' + idx);
        if (phEl) {
            const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
            phEl.className = isPhValid
                ? 'w-full text-xs font-mono font-bold px-2 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 focus:border-orange-500 focus:outline-none bg-white dark:bg-slate-900 shadow-2xs'
                : 'w-full text-xs font-mono font-bold px-2 py-1.5 rounded-lg border border-rose-400 bg-rose-50 dark:bg-rose-950/40 text-rose-900 dark:text-rose-200 focus:border-orange-500 focus:outline-none shadow-2xs';
        }

        const prEl = document.getElementById('row_prod_' + idx);
        if (prEl) {
            prEl.className = r.product_id
                ? 'w-full text-xs font-bold px-2 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:outline-none'
                : 'w-full text-xs font-bold px-2 py-1.5 rounded-lg border border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300 focus:border-orange-500 focus:outline-none';
        }

        const distEl = document.getElementById('row_dist_' + idx);
        if (distEl) {
            distEl.className = r.district
                ? 'w-1/2 text-[11px] font-bold px-1.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:outline-none'
                : 'w-1/2 text-[11px] font-bold px-1.5 py-1.5 rounded-lg border border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300 focus:border-orange-500 focus:outline-none';
        }

        const thEl = document.getElementById('row_thana_' + idx);
        if (thEl) {
            const hasThana = Boolean(r.thana && (!r.thana_unresolved || r.thana_manually_selected));
            thEl.className = hasThana
                ? 'w-1/2 text-[11px] font-semibold px-1.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:outline-none'
                : 'w-1/2 text-[11px] font-semibold px-1.5 py-1.5 rounded-lg border border-amber-400 bg-amber-50 text-amber-900 font-extrabold ring-1 ring-amber-300 focus:border-orange-500 focus:outline-none';
        }

        const trEl = document.getElementById('row_tr_' + idx);
        if (trEl) {
            const isPhValid = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
            const hasThana = Boolean(r.thana && (!r.thana_unresolved || r.thana_manually_selected));
            const isRowWarning = !r.product_id || !r.district || !hasThana || !isPhValid;
            if (r.consignment_id) {
                trEl.className = 'transition bg-emerald-50/20 dark:bg-emerald-950/20';
            } else if (r.courier_error) {
                trEl.className = 'transition bg-rose-50/30 dark:bg-rose-950/30';
            } else if (isRowWarning) {
                trEl.className = 'transition bg-amber-50/30 dark:bg-amber-950/20';
            } else {
                trEl.className = 'transition hover:bg-orange-50/20 dark:hover:bg-slate-800/40';
            }
        }
    }

    function computeBatchHealthSummary(rows) {
        if (!Array.isArray(rows)) return { total: 0, ready: 0, issues: 0, dups: 0, totalAmount: 0 };
        let ready = 0, issues = 0, dups = 0, totalAmount = 0;
        rows.forEach(r => {
            const isPh = Boolean(r.customer_phone && /^01[3-9]\d{8}$/.test(r.customer_phone));
            const isAddr = Boolean(r.shipping_address && r.shipping_address.length >= 3);
            const hasTh = Boolean(r.thana && (!r.thana_unresolved || r.thana_manually_selected));
            const isOk = isPh && isAddr && Boolean(r.district) && hasTh && Boolean(r.product_id);
            const isDup = Boolean(r.in_batch_dup || r.existing_dup);

            if (isDup) dups++;
            if (isOk && !isDup) ready++;
            else issues++;

            if (r.selected !== false) {
                totalAmount += (parseFloat(r.amount) || 0);
            }
        });
        return { total: rows.length, ready, issues, dups, totalAmount };
    }

    function renderCourierResultBanner(data) {
        if (!data) return '';
        const created = data.created || 0;
        const courierSuccess = data.courier_success || 0;
        const courierFailed = data.courier_failed || 0;
        const courierErrors = Array.isArray(data.courier_errors) ? data.courier_errors : [];

        let bannerHtml = `
        <div class="rounded-xl p-3 border mb-3 text-xs ${courierFailed === 0 ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-amber-50 border-amber-300 text-amber-900'}">
            <div class="flex items-center gap-2 font-bold">
                <i class="fa-solid ${courierFailed === 0 ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-amber-600'}"></i>
                <span>মোট ${created}টি অর্ডার ডাটাবেজে সংরক্ষিত হয়েছে।</span>
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-3 text-[11px]">
                <span class="font-extrabold text-emerald-700">🚚 কুরিয়ারে বুকিং: ${courierSuccess}টি সফল</span>`;

        if (courierFailed > 0) {
            bannerHtml += `<span class="font-extrabold text-rose-700">⚠️ কুরিয়ারে বুকিং ব্যর্থ: ${courierFailed}টি (ড্রাফট হিসেবে সেভ হয়েছে)</span>`;
        }
        bannerHtml += `</div>`;

        if (courierErrors.length > 0) {
            bannerHtml += `<div class="mt-2 text-[10px] bg-white/70 p-2 rounded-lg border border-amber-200 space-y-1"><strong class="text-rose-800">ব্যর্থতার কারণ:</strong><ul class="list-disc list-inside">`;
            courierErrors.forEach(err => {
                bannerHtml += `<li>${escapeHtml(err)}</li>`;
            });
            bannerHtml += `</ul></div>`;
        }

        bannerHtml += `</div>`;
        return bannerHtml;
    }

    return {
        escapeHtml: escapeHtml,
        renderStatusBadge: renderStatusBadge,
        updateRowStatus: updateRowStatus,
        computeBatchHealthSummary: computeBatchHealthSummary,
        renderCourierResultBanner: renderCourierResultBanner
    };
}));
