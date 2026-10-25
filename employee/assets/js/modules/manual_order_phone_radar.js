/**
 * Manual Order Phone Fraud & Trust Radar Module
 * Handles instant phone lookup, courier history preview, and auto-filling details.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';

    function onManualPhoneInput(rawVal) {
        let phone = String(rawVal || '').replace(/\D+/g, '');
        if (phone.length === 13 && phone.startsWith('880')) phone = phone.slice(2);
        const banner = document.getElementById('moTrustBanner');
        if (!banner) return;

        if (!/^01[0-9]{9}$/.test(phone)) {
            if (phone.length < 11) { banner.classList.add('hidden'); window._lastMoCheckedPhone = ''; }
            return;
        }
        if (window._lastMoCheckedPhone === phone) return;
        window._lastMoCheckedPhone = phone;

        banner.classList.remove('hidden');
        banner.innerHTML = `<div class="rounded-xl border border-orange-200 bg-orange-50/70 p-2.5 text-xs text-orange-800 flex items-center gap-2"><i class="fas fa-spinner fa-spin"></i> <span>সারা বাংলাদেশের কুরিয়ার রেকর্ড ও পূর্বের তথ্য খোঁজা হচ্ছে...</span></div>`;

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
                if (!d?.success || !d.trust) { banner.classList.add('hidden'); return; }
                const tr = d.trust, tot = parseInt(tr.total || 0, 10), del = parseInt(tr.delivered || 0, 10), can = parseInt(tr.cancelled || 0, 10);
                const prof = (tr.breakdown || {}).customer_profile || (tr.breakdown || {}).store || {};
                let autoFilled = false;
                const nameEl = document.getElementById('moCustomerName'), addrEl = document.getElementById('moAddress');
                if (prof.name && nameEl && !nameEl.value.trim()) { nameEl.value = prof.name; autoFilled = true; }
                if (prof.address && addrEl && !addrEl.value.trim()) { addrEl.value = prof.address; autoFilled = true; }
                const styles = { vip: 'bg-emerald-50 border-emerald-300 text-emerald-900', trusted: 'bg-blue-50 border-blue-300 text-blue-900', warning: 'bg-amber-50 border-amber-300 text-amber-900', danger: 'bg-rose-50 border-rose-300 text-rose-900', new: 'bg-slate-50 border-slate-300 text-slate-800' };
                const badgeStyle = styles[tr.badge] || styles.new;
                const titleBadge = tot > 0 ? `${(tr.badge || 'VIP').toUpperCase()} • ${tr.rate} (${del}/${tot})` : (tr.badge === 'new' ? 'NEW CUSTOMER' : `${(tr.badge || '').toUpperCase()} (${tr.rate})`);
                banner.innerHTML = `
                    <div class="rounded-xl border p-3 ${badgeStyle} space-y-1.5 shadow-2xs">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-xs flex items-center gap-1.5"><i class="fas fa-shield-halved"></i> কুরিয়ার ট্রাস্ট রাডার: ${titleBadge}</span>
                            ${tot > 0 ? `<span class="text-[11px] font-bold bg-white px-2 py-0.5 rounded-full border">মোট: ${tot} | সফল: ${del} | বাতিল: ${can}</span>` : `<span class="text-[11px] font-semibold bg-white px-2 py-0.5 rounded-full border">ক্লিন রেকর্ড</span>`}
                        </div>
                        ${tr.guide ? `<p class="text-[11px] leading-snug opacity-90">${tr.guide}</p>` : ''}
                        ${autoFilled ? `<div class="text-[11px] font-bold text-emerald-700 bg-white/90 px-2 py-1 rounded-lg border border-emerald-200 flex items-center gap-1"><i class="fas fa-magic"></i> পূর্বের রেকর্ড থেকে নাম ও ঠিকানা অটো-ফিল হয়েছে!</div>` : ''}
                    </div>`;
            }).catch(err => {
                console.error('[manual_order_phone_radar Error]', err);
                banner.classList.add('hidden');
            });
        };
        doCheck(csrf);
    }

    window.onManualPhoneInput = onManualPhoneInput;
})(window);
