/**
 * Admin Orders Hub - Trust Verifier & Anti-Fraud Module
 * Coordinates asynchronous trust badge formatting, batch verification, and on-demand customer trust checks.
 * Strictly modularized (< 120 lines, Global Rule 3).
 *
 * @package Khajurabazar
 * @version 1.0.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    const OrdersTrustVerifier = {
        formatTrustBadge(badge, rate, total, delivered, cancelled, guide) {
            const colors = {
                vip: 'bg-emerald-100 text-emerald-800 border-emerald-300',
                trusted: 'bg-blue-100 text-blue-800 border-blue-300',
                warning: 'bg-amber-100 text-amber-800 border-amber-300',
                danger: 'bg-rose-100 text-rose-800 border-rose-300',
                new: 'bg-slate-100 text-slate-800 border-slate-300',
                success: 'bg-emerald-100 text-emerald-800 border border-emerald-300'
            };
            const icons = {
                vip: 'fa-crown',
                trusted: 'fa-shield-halved',
                warning: 'fa-triangle-exclamation',
                danger: 'fa-skull-crossbones',
                new: 'fa-user-plus'
            };
            const cTot = parseInt(total || 0, 10), cDel = parseInt(delivered || 0, 10);
            const isNew = (badge === 'new' || badge === 'unknown' || !rate || rate === '0%' || rate === 'New') && cTot === 0;
            const label = (isNew && badge !== 'trusted' && badge !== 'vip')
                ? 'New Customer'
                : (cTot > 0 ? `${badge.toUpperCase()} • ${rate} (${cDel}/${cTot})` : `${badge.toUpperCase()}${rate && rate !== '0%' && rate !== 'New' ? ` (${rate})` : ''}`);
            const title = (cTot > 0 ? `সারা বাংলাদেশে: মোট ${cTot} টি, সফল ${cDel} টি, ক্যানসেল ${parseInt(cancelled || 0, 10)} টি` : 'কুরিয়ার রেকর্ড ক্লিন (কোনো ব্যাড রেকর্ড নেই)') + (guide ? ' | ' + guide : '');

            return {
                className: `trust-badge inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold border ${colors[badge] || 'bg-slate-100 text-slate-800 border-slate-300'}`,
                html: `<i class="fa-solid ${icons[badge] || 'fa-shield-halved'} mr-1"></i> ${label}`,
                title
            };
        },

        async fetchTrustScores() {
            const { state, elements, apiEndpoint } = window.OrdersHub;
            if (!elements?.tableBody) return;
            const rows = elements.tableBody.querySelectorAll('tr[data-order-id]');
            const pending = [], badgeMap = new Map();
            rows.forEach(r => {
                const oid = r.dataset.orderId, phone = r.querySelector('[data-field="customer_phone"]')?.textContent.trim(), badge = r.querySelector('[data-trust-badge]');
                if (phone && phone !== '—' && badge && badge.dataset.loaded !== 'true') {
                    pending.push({ order_id: parseInt(oid, 10), phone });
                    badgeMap.set(String(oid), badge);
                }
            });
            if (!pending.length) return;
            try {
                const res = await fetch(apiEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'batch_check_fraud', items: pending.slice(0, 30), csrf_token: state.csrf })
                });
                const data = await res.json();
                if (data.success && data.results) {
                    Object.entries(data.results).forEach(([id, item]) => {
                        const b = badgeMap.get(String(id));
                        if (!b || !item.trust) return;
                        const t = item.trust, meta = this.formatTrustBadge(t.badge, t.rate, t.total, t.delivered, t.cancelled, t.guide);
                        b.className = `${meta.className} cursor-pointer hover:opacity-80 transition select-none`;
                        b.innerHTML = meta.html;
                        b.title = `${meta.title} (ক্লিক করে রি-ভেরিফাই করুন)`;
                        b.dataset.loaded = 'true';
                    });
                }
            } catch (e) {
                console.error('Batch trust check error', e);
            }
        },

        async recheckSingleTrust(orderId, phone, badgeEl) {
            const { state, apiEndpoint } = window.OrdersHub;
            if (!phone || phone === '—' || !badgeEl) return;
            const orig = badgeEl.innerHTML;
            badgeEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Checking...';
            try {
                const res = await fetch(apiEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'check_fraud', phone, order_id: orderId, force_refresh: true, csrf_token: state.csrf })
                });
                const data = await res.json();
                if (data.success && data.trust) {
                    const hTot = data.history ? parseInt(data.history.total || 0, 10) : 0;
                    const hDel = data.history ? parseInt(data.history.success || 0, 10) : 0;
                    const hCan = data.history ? parseInt(data.history.cancelled || 0, 10) : 0;
                    const meta = this.formatTrustBadge(data.trust.badge || data.trust.variant, data.trust.rate, hTot, hDel, hCan, data.trust.guide);
                    badgeEl.className = `${meta.className} cursor-pointer hover:opacity-80 transition select-none`;
                    badgeEl.innerHTML = meta.html;
                    badgeEl.title = `${meta.title} (ক্লিক করে রি-ভেরিফাই করুন)`;
                    badgeEl.dataset.loaded = 'true';
                } else {
                    badgeEl.innerHTML = orig;
                }
            } catch (e) {
                badgeEl.innerHTML = orig;
            }
        }
    };

    window.OrdersHub.TrustVerifier = OrdersTrustVerifier;
})(window);
