/**
 * Manual Order Phone Fraud, Shop History & Active Courier Duplicate Shield
 * Handles instant phone lookup, nationwide courier trust, internal shop order history,
 * active courier duplicate alerts, and submit confirmation warnings.
 * @package Khajurabazar
 * @version 3.500.0
 */

(function (window) {
    'use strict';

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    function renderShopHistoryHtml(sh) {
        if (!sh || !sh.total_orders) {
            return `<div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-800/70 px-3 py-2 text-[11px] text-slate-600 dark:text-slate-300 flex items-center gap-1.5">
                <i class="fas fa-user-plus text-slate-400"></i> <span>আমাদের শপে এই নম্বরে পূর্বের কোনো অর্ডার নেই (নতুন গ্রাহক)।</span>
            </div>`;
        }
        const actList = Array.isArray(sh.active_orders) ? sh.active_orders : [];
        const hasDup = (sh.active_count > 0 || sh.recent_7d_count > 0);
        const hasRisk = (sh.canceled > 0 || sh.returned > 0);

        let boxClass = 'border-emerald-300 bg-emerald-50/80 text-emerald-900 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-200';
        let icon = 'fa-circle-check text-emerald-600';
        let headline = `আমাদের শপের পুরোনো ক্রেতা (মোট: ${sh.total_orders}টি)`;
        if (hasDup) {
            boxClass = 'border-rose-400 bg-rose-50 text-rose-950 dark:bg-rose-950/60 dark:border-rose-700 dark:text-rose-100';
            icon = 'fa-triangle-exclamation text-rose-600 animate-pulse';
            headline = `সতর্কতা: এই নম্বরে অলরেডি ${sh.active_count > 0 ? 'চলমান/কুরিয়ারে পার্সেল' : 'সাম্প্রতিক (৭ দিনের) অর্ডার'} আছে!`;
        } else if (hasRisk) {
            boxClass = 'border-amber-300 bg-amber-50 text-amber-950 dark:bg-amber-950/50 dark:border-amber-700 dark:text-amber-100';
            icon = 'fa-shield-exclamation text-amber-600';
            headline = `সতর্কতা: এই গ্রাহকের শপে পূর্বের ক্যানসেল/রিটার্ন রেকর্ড রয়েছে`;
        }

        const activeRowsHtml = actList.map(o => `
            <div class="flex flex-wrap items-center justify-between gap-1.5 bg-white/90 dark:bg-slate-900/80 border border-rose-200 dark:border-rose-800 rounded-lg px-2.5 py-1.5 text-[11px]">
                <span class="font-mono font-black text-rose-700 dark:text-rose-300">#${esc(o.order_number)}</span>
                <span class="text-slate-600 dark:text-slate-300">${esc(o.order_time)}</span>
                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold uppercase text-[10px]">${esc(o.courier_status || o.status)}</span>
                <span class="font-bold text-slate-800 dark:text-slate-200">৳${Number(o.total_amount || 0).toLocaleString()}</span>
                <span class="text-slate-500 truncate max-w-[120px]">(${esc(o.staff_name)})</span>
            </div>`).join('');

        return `
            <div class="rounded-xl border p-3 ${boxClass} space-y-2 shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-extrabold text-xs flex items-center gap-1.5"><i class="fas ${icon}"></i> ${headline}</span>
                    <div class="flex flex-wrap items-center gap-1 text-[10px] font-black">
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200">ডেলিভারি: ${sh.delivered}</span>
                        ${sh.canceled > 0 ? `<span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200">ক্যানসেল: ${sh.canceled}</span>` : ''}
                        ${sh.returned > 0 ? `<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-200">রিটার্ন: ${sh.returned}</span>` : ''}
                    </div>
                </div>
                ${activeRowsHtml ? `<div class="space-y-1 pt-0.5">${activeRowsHtml}</div>` : ''}
            </div>`;
    }

    function buildDuplicateConfirmMessage(sh) {
        if (!sh) return null;
        const lines = [];
        if (sh.active_count > 0 || sh.recent_7d_count > 0) {
            lines.push(`⚠️ ডুপ্লিকেট/চলমান পার্সেল সতর্কতা!`);
            lines.push(`এই নম্বরে আমাদের শপে অলরেডি ${sh.active_count}টি চলমান/কুরিয়ার পার্সেল (গত ৭ দিনে ${sh.recent_7d_count}টি) রয়েছে:`);
            (sh.active_orders || []).slice(0, 3).forEach(o => {
                lines.push(`• #${o.order_number} | ${o.status} | ৳${o.total_amount} (${o.order_time})`);
            });
        } else if ((sh.canceled + sh.returned) >= 2 && sh.delivered === 0) {
            lines.push(`⚠️ হাই-রিস্ক কাস্টমার সতর্কতা!`);
            lines.push(`এই গ্রাহক আমাদের শপে ${sh.canceled}টি ক্যানসেল ও ${sh.returned}টি রিটার্ন করেছে (০ ডেলিভারি)।`);
        }
        if (!lines.length) return null;
        lines.push('', 'আপনি কি নিশ্চিত যে এটি নতুন/আসল অর্ডার এবং এন্ট্রি করতে চান?');
        return lines.join('\n');
    }

    function lookupPhoneShield(rawVal, bannerId, nameId, addrId, stateKey) {
        let phone = String(rawVal || '').replace(/\D+/g, '');
        if (phone.length === 13 && phone.startsWith('880')) phone = phone.slice(2);
        const banner = document.getElementById(bannerId);
        if (!banner) return;

        if (!/^01[0-9]{9}$/.test(phone)) {
            if (phone.length < 11) {
                banner.classList.add('hidden');
                window[stateKey] = '';
                window[stateKey + '_sh'] = null;
            }
            return;
        }
        if (window[stateKey] === phone) return;
        window[stateKey] = phone;

        banner.classList.remove('hidden');
        banner.innerHTML = `<div class="rounded-xl border border-orange-200 dark:border-orange-800 bg-orange-50/70 dark:bg-orange-950/40 p-2.5 text-xs text-orange-800 dark:text-orange-300 flex items-center gap-2"><i class="fas fa-spinner fa-spin"></i> <span>আমাদের শপের হিস্ট্রি ও কুরিয়ার ট্রাস্ট যাচাই হচ্ছে...</span></div>`;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || (window.csrfToken || '');
        const doCheck = (token, isRetry = false) => {
            const isAdmin = window.location.pathname.includes('/admin/');
            const reqPromise = isAdmin
                ? fetch('orders_api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'check_fraud', phone, csrf_token: token }) }).then(r => r.json())
                : (() => {
                    const fd = new FormData(); fd.append('phone', phone); fd.append('csrf_token', token);
                    return fetch('ajax_check_trust.php', { method: 'POST', body: fd }).then(r => r.json());
                })();

            reqPromise.then(async d => {
                if (d?.csrf_expired && !isRetry) {
                    const fresh = typeof window.refreshCsrfToken === 'function' ? await window.refreshCsrfToken() : '';
                    return doCheck(fresh, true);
                }
                if (!d?.success) { banner.classList.add('hidden'); return; }
                const sh = d.shop_history || null;
                window[stateKey + '_sh'] = sh;
                if (stateKey === '_lastMoCheckedPhone') window._moShopHistory = sh;

                const tr = d.trust || {};
                const tot = parseInt(tr.total || (d.history?.total || 0), 10);
                const del = parseInt(tr.delivered || (d.history?.success || 0), 10);
                const can = parseInt(tr.cancelled || (d.history?.cancel || 0), 10);
                const rate = tr.rate || tr.score || 'New';
                const badge = tr.badge || 'new';
                const prof = (tr.breakdown || {}).customer_profile || (tr.breakdown || {}).store || {};

                let autoFilled = false;
                const nameEl = document.getElementById(nameId), addrEl = document.getElementById(addrId);
                const fillName = prof.name || sh?.last_order?.customer_name || '';
                const fillAddr = prof.address || sh?.last_order?.shipping_address || '';
                if (fillName && nameEl && !nameEl.value.trim()) { nameEl.value = fillName; autoFilled = true; }
                if (fillAddr && addrEl && !addrEl.value.trim()) { addrEl.value = fillAddr; autoFilled = true; }

                const styles = {
                    vip: 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-300 text-emerald-900',
                    trusted: 'bg-blue-50 dark:bg-blue-950/40 border-blue-300 text-blue-900',
                    warning: 'bg-amber-50 dark:bg-amber-950/40 border-amber-300 text-amber-900',
                    danger: 'bg-rose-50 dark:bg-rose-950/40 border-rose-300 text-rose-900',
                    new: 'bg-slate-50 dark:bg-slate-800 border-slate-300 text-slate-800'
                };
                const titleBadge = tot > 0 ? `${badge.toUpperCase()} • ${rate} (${del}/${tot})` : `NEW CUSTOMER (${rate})`;
                banner.innerHTML = `<div class="space-y-2">
                    ${renderShopHistoryHtml(sh)}
                    <div class="rounded-xl border p-2.5 ${styles[badge] || styles.new} space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-[11px] flex items-center gap-1.5"><i class="fas fa-shield-halved"></i> সারাদেশ কুরিয়ার রাডার: ${esc(titleBadge)}</span>
                            <span class="text-[10px] font-bold bg-white px-2 py-0.5 rounded-full border border-slate-200 text-slate-700">${tot > 0 ? `মোট: ${tot} | সফল: ${del} | বাতিল: ${can}` : 'ক্লিন রেকর্ড'}</span>
                        </div>
                        ${autoFilled ? `<div class="text-[10px] font-bold text-emerald-700"><i class="fas fa-magic"></i> পূর্বের রেকর্ড থেকে নাম ও ঠিকানা অটো-ফিল হয়েছে!</div>` : ''}
                    </div>
                </div>`;
            }).catch(err => {
                console.error('[manual_order_phone_radar Error]', err);
                banner.classList.add('hidden');
            });
        };
        doCheck(csrf);
    }

    window.onManualPhoneInput = v => lookupPhoneShield(v, 'moTrustBanner', 'moCustomerName', 'moAddress', '_lastMoCheckedPhone');
    window.checkAdminManualPhone = v => lookupPhoneShield(v, 'manShopShieldBanner', 'man-name', 'man-address', '_lastAdminManPhone');
    window.buildDuplicateConfirmMessage = buildDuplicateConfirmMessage;
})(window);
