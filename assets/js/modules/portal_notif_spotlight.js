/**
 * Shared Notification Deep-Link Spotlight for Employee & Partner Portals
 * Reads ?open_order=&alert_type=&alert_reason= and highlights the exact issue.
 * Strictly <= 110 lines (FAANG Rule 3 Compliant).
 */
(function (window, document) {
    'use strict';

    const sp = new URLSearchParams(window.location.search);
    const openOrderId = parseInt(sp.get('open_order') || '0', 10);
    const alertType = (sp.get('alert_type') || '').trim();
    const alertReason = (sp.get('alert_reason') || '').trim();
    if (!openOrderId || !alertType) return;

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const isOtp = alertType === 'otp_action';
    const isRisk = alertType === 'return_risk' || isOtp;
    const label = isOtp ? 'OTP / কুরিয়ার অ্যাকশন' : (isRisk ? 'রিটার্ন ঝুঁকি' : 'নতুন অর্ডার');
    const icon = isOtp ? '🔐' : (isRisk ? '⚠️' : '🛍️');
    const defaultReason = isOtp ? 'Pathao-তে OTP দিয়ে কনফার্ম প্রয়োজন' : (isRisk ? 'কাস্টমার বা রাইডারকে কল করে ফলোআপ করুন' : 'কল ও কনফার্ম বাকি');
    const reason = alertReason || defaultReason;

    const buildBannerHtml = (idAttr) => `
        <div id="${idAttr}" class="rounded-2xl border-2 p-3.5 shadow-sm space-y-2 ${isOtp || !isRisk ? 'border-amber-500 bg-amber-50 dark:bg-amber-950/50 text-amber-950 dark:text-amber-100' : 'border-rose-500 bg-rose-50 dark:bg-rose-950/50 text-rose-950 dark:text-rose-100'}">
            <div class="flex items-start gap-2.5">
                <span class="text-lg leading-none">${icon}</span>
                <div class="flex-1 min-w-0">
                    <div class="text-xs font-black uppercase tracking-wide ${isOtp || !isRisk ? 'text-amber-800 dark:text-amber-300' : 'text-rose-700 dark:text-rose-300'}">চিহ্নিত সমস্যা (${label})</div>
                    <div class="text-sm font-bold mt-0.5">${esc(reason)}</div>
                </div>
                <span class="whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-black ${isRisk ? 'bg-rose-600 text-white' : 'bg-amber-600 text-white'}">👈 এখানে সমস্যা</span>
            </div>
            ${isOtp ? `<div><a href="https://merchant.pathao.com/courier/news" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold">🔑 Pathao OTP দেখুন</a></div>` : ''}
        </div>`;

    document.addEventListener('DOMContentLoaded', () => {
        // 1. Employee Portal: Auto-open #orderModal via viewOrder() and inject spotlight inside #modalContent
        if (typeof window.viewOrder === 'function') {
            window.viewOrder(openOrderId);
            let tries = 0;
            const timer = setInterval(() => {
                tries += 1;
                const mc = document.getElementById('modalContent');
                const loading = mc && mc.querySelector('.fa-spinner');
                if (mc && !loading) {
                    clearInterval(timer);
                    if (!document.getElementById('portalNotifAlertBox')) {
                        mc.insertAdjacentHTML('afterbegin', buildBannerHtml('portalNotifAlertBox'));
                    }
                } else if (tries > 25) {
                    clearInterval(timer);
                }
            }, 150);
            return;
        }

        // 2. Partner Portal: Show banner above table & highlight matching order row
        const tableCard = document.querySelector('main .executive-card');
        if (tableCard && !document.getElementById('portalNotifAlertBox')) {
            tableCard.insertAdjacentHTML('beforebegin', buildBannerHtml('portalNotifAlertBox'));
        }
        const orderInput = document.querySelector(`input[name="order_id"][value="${openOrderId}"]`);
        const row = orderInput ? orderInput.closest('tr') : null;
        if (row) {
            row.classList.add(isRisk ? 'bg-rose-50/70' : 'bg-amber-50/70', 'ring-2', isRisk ? 'ring-rose-400' : 'ring-amber-400');
            const badgeCell = row.querySelector('td:nth-child(7)');
            if (badgeCell) {
                badgeCell.insertAdjacentHTML('beforeend', ` <span class="whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-black ${isRisk ? 'bg-rose-600 text-white' : 'bg-amber-600 text-white'}">👈 এখানে সমস্যা</span>`);
            }
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
})(window, document);
