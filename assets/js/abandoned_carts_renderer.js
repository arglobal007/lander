/**
 * abandoned_carts_renderer.js - Modular HTML Renderer for Admin Cart Recovery Desk
 * Renders employee task stats strip, desktop table rows, and mobile cards with bulk selection.
 * Strictly < 180 lines (Global FAANG Rule 3).
 */

const AbandonedCartsRenderer = (function () {
    'use strict';

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }

    function statusSelectClass(s) {
        return ({
            abandoned: 'bg-amber-50 text-amber-800 border-amber-200',
            contacted: 'bg-blue-50 text-blue-800 border-blue-200',
            recovered: 'bg-emerald-50 text-emerald-800 border-emerald-200',
            dismissed: 'bg-slate-100 text-slate-600 border-slate-200'
        })[s] || 'bg-slate-50 text-slate-700 border-slate-200';
    }

    function renderEmployeeStats(stats, activeAssignFilter) {
        const strip = document.getElementById('empStatsStrip');
        if (!strip) return;
        if (!Array.isArray(stats) || stats.length === 0) {
            strip.innerHTML = '<span class="text-slate-400">কোনো সক্রিয় কর্মী পাওয়া যায়নি</span>';
            return;
        }
        strip.innerHTML = stats.map(e => {
            const key = `emp:${e.employee_id}`;
            const isActive = activeAssignFilter === key;
            const pending = Number(e.pending_tasks || 0);
            const contacted = Number(e.contacted_tasks || 0);
            const rec = Number(e.recovered_by_emp || 0);
            return `<button type="button" onclick="AbandonedCartsManager.setAssignFilter('${isActive ? 'all' : key}')"
                class="shrink-0 px-3 py-1.5 rounded-xl border text-left transition cursor-pointer flex items-center gap-2 ${isActive ? 'bg-slate-900 text-white border-slate-900 shadow-xs' : 'bg-slate-50 hover:bg-amber-50 text-slate-700 border-slate-200'}">
                <div>
                    <div class="font-extrabold text-[11px] leading-tight">${esc(e.employee_name)}</div>
                    ${e.branch_label ? `<div class="text-[9.5px] ${isActive ? 'text-amber-300' : 'text-slate-400'}">${esc(e.branch_label)}</div>` : ''}
                </div>
                <div class="flex items-center gap-1 text-[10px] font-black">
                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800" title="বাকি">${pending}</span>
                    <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800" title="যোগাযোগ">${contacted}</span>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800" title="রিকভার্ড">${rec}✓</span>
                </div>
            </button>`;
        }).join('');
    }

    function assignBadgeHtml(c) {
        const emp = (c.assigned_employee_name || '').trim();
        const br = (c.branch_label || '').trim();
        const note = (c.task_note || '').trim();
        if (!emp) {
            return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold">আন-অ্যাসাইন্ড</span>`;
        }
        return `<div class="space-y-0.5">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10.5px] font-extrabold"><i class="fa-solid fa-user-check text-[9px]"></i> ${esc(emp)}</span>
            ${br ? `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[9.5px] font-bold ml-1">${esc(br)}</span>` : ''}
            ${note ? `<p class="text-[10px] text-amber-800 bg-amber-50 border border-amber-200/80 rounded px-1.5 py-0.5 line-clamp-1"><i class="fa-solid fa-thumbtack text-[8px] mr-1"></i>${esc(note)}</p>` : ''}
        </div>`;
    }

    function renderDesktopRows(list, selectedSet) {
        return list.map(c => {
            const clean = String(c.customer_phone || '').replace(/\D/g, '');
            const rawPhone = clean.startsWith('88') ? clean.slice(2) : clean;
            const checked = selectedSet.has(Number(c.id)) ? 'checked' : '';
            return `<tr class="hover:bg-slate-50 transition border-b border-slate-100 text-xs ${checked ? 'bg-amber-50/40' : ''}">
                <td class="p-2.5 text-center">
                    <input type="checkbox" ${checked} onchange="AbandonedCartsManager.toggleSelect(${c.id}, this.checked)" class="cart-row-chk rounded border-slate-300 text-orange-600 focus:ring-orange-500 cursor-pointer">
                </td>
                <td class="p-2.5">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-700 font-black flex items-center justify-center text-xs shrink-0">${(c.customer_name || 'G').charAt(0).toUpperCase()}</div>
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate" style="max-width:115px;">${esc(c.customer_name || 'গ্রাহক')}</div>
                            <div class="text-[11px] text-slate-500 font-mono">${esc(c.customer_phone)}</div>
                        </div>
                    </div>
                </td>
                <td class="p-2.5" style="max-width:165px;">
                    <div class="font-bold text-slate-800 line-clamp-1">${esc(c.product_name || 'পণ্য')}</div>
                    <div class="text-[10px] text-slate-400 line-clamp-1">${esc(c.customer_address || 'ঠিকানা দেওয়া হয়নি')}</div>
                </td>
                <td class="p-2.5" style="max-width:165px;">${assignBadgeHtml(c)}</td>
                <td class="p-2.5 text-right font-mono font-black text-amber-600 text-sm whitespace-nowrap">৳${Number(c.cart_total || 0).toLocaleString()}</td>
                <td class="p-2.5 text-slate-500 font-mono text-[11px] whitespace-nowrap">${esc(c.time_ago || 'এইমাত্র')}</td>
                <td class="p-2.5 text-center whitespace-nowrap">
                    <select onchange="AbandonedCartsManager.handleStatusChange(${c.id}, this.value)" style="min-width:108px;" class="px-2 py-1 rounded-xl text-[10px] font-bold border whitespace-nowrap focus:outline-none ${statusSelectClass(c.recovery_status)}">
                        <option value="abandoned" ${c.recovery_status === 'abandoned' ? 'selected' : ''}>⏳ ড্রপ-অফ</option>
                        <option value="contacted" ${c.recovery_status === 'contacted' ? 'selected' : ''}>💬 যোগাযোগ</option>
                        <option value="recovered" ${c.recovery_status === 'recovered' ? 'selected' : ''}>✓ রিকভার্ড</option>
                        <option value="dismissed" ${c.recovery_status === 'dismissed' ? 'selected' : ''}>✕ বাতিল</option>
                    </select>
                </td>
                <td class="p-3.5 text-right">
                    <div class="flex items-center justify-end gap-1.5">
                        ${c.recovery_status === 'recovered'
                            ? `<span class="px-2 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px] inline-flex items-center gap-1 shrink-0"><i class="fa-solid fa-check"></i> <span>#${c.order_id || 'অর্ডার'}</span></span>`
                            : `<button onclick="AbandonedCartsManager.convertToOrder(${c.id})" class="px-2.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-slate-950 font-black text-xs shadow-xs transition active:scale-95 flex items-center gap-1 shrink-0" title="১-ক্লিকে নিশ্চিত অর্ডার"><i class="fa-solid fa-cart-plus"></i></button>`
                        }
                        <a href="${c.wa_url}" target="_blank" onclick="AbandonedCartsManager.onWhatsAppClick(${c.id})" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1" title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                        <button onclick="AbandonedCartsManager.showPitchModal(${JSON.stringify(c).replace(/"/g, '&quot;')})" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition" title="মেসেজ প্রিভিউ"><i class="fa-solid fa-eye"></i></button>
                        <a href="tel:${rawPhone}" class="p-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-blue-600 transition" title="কল করুন"><i class="fa-solid fa-phone"></i></a>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }

    function renderMobileCards(list, selectedSet) {
        return list.map(c => {
            const clean = String(c.customer_phone || '').replace(/\D/g, '');
            const rawPhone = clean.startsWith('88') ? clean.slice(2) : clean;
            const checked = selectedSet.has(Number(c.id)) ? 'checked' : '';
            return `<div class="bg-white p-3.5 rounded-2xl border ${checked ? 'border-amber-400 ring-1 ring-amber-300' : 'border-slate-200/90'} shadow-2xs space-y-2.5">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <input type="checkbox" ${checked} onchange="AbandonedCartsManager.toggleSelect(${c.id}, this.checked)" class="w-4 h-4 rounded border-slate-300 text-orange-600 shrink-0 cursor-pointer">
                        <div class="min-w-0">
                            <h4 class="font-extrabold text-xs text-slate-900 truncate">${esc(c.customer_name || 'গ্রাহক')}</h4>
                            <span class="text-[10px] text-slate-400 font-mono">${esc(c.time_ago || 'এইমাত্র')}</span>
                        </div>
                    </div>
                    <span class="font-black text-sm text-amber-600 font-mono shrink-0">৳${Number(c.cart_total || 0).toLocaleString()}</span>
                </div>
                <div>${assignBadgeHtml(c)}</div>
                <div class="bg-slate-50/80 rounded-xl p-2.5 border border-slate-100 flex items-center justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-xs text-slate-800 truncate"><i class="fa-solid fa-cart-shopping text-amber-500 text-[10px] mr-1"></i>${esc(c.product_name || 'পণ্য')}</p>
                        <p class="text-[10px] text-slate-400 truncate mt-0.5"><i class="fa-solid fa-location-dot text-rose-400 text-[9px] mr-1"></i>${esc(c.customer_address || 'ঠিকানা দেওয়া হয়নি')}</p>
                        <span class="font-mono text-xs font-black text-slate-900 mt-1 block">${esc(c.customer_phone)}</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="tel:${rawPhone}" class="w-9 h-9 rounded-full bg-blue-50 text-blue-600 border border-blue-200 flex items-center justify-center text-xs"><i class="fa-solid fa-phone"></i></a>
                        <button onclick="AbandonedCartsManager.showPitchModal(${JSON.stringify(c).replace(/"/g, '&quot;')})" class="w-9 h-9 rounded-full bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-xs cursor-pointer"><i class="fa-solid fa-eye"></i></button>
                    </div>
                </div>
                <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-100">
                    <select onchange="AbandonedCartsManager.handleStatusChange(${c.id}, this.value)" class="px-2 py-1.5 rounded-xl text-[10px] font-bold border focus:outline-none ${statusSelectClass(c.recovery_status)} shrink-0">
                        <option value="abandoned" ${c.recovery_status === 'abandoned' ? 'selected' : ''}>⏳ ড্রপ-অফ</option>
                        <option value="contacted" ${c.recovery_status === 'contacted' ? 'selected' : ''}>💬 যোগাযোগ</option>
                        <option value="recovered" ${c.recovery_status === 'recovered' ? 'selected' : ''}>✓ রিকভার্ড</option>
                        <option value="dismissed" ${c.recovery_status === 'dismissed' ? 'selected' : ''}>✕ বাতিল</option>
                    </select>
                    ${c.recovery_status === 'recovered'
                        ? `<span class="flex-1 py-1.5 px-2 bg-emerald-50 text-emerald-800 border border-emerald-200 font-bold text-xs rounded-xl flex items-center justify-center gap-1"><i class="fa-solid fa-check-circle text-emerald-600"></i> #${c.order_id || 'অর্ডার'}</span>`
                        : `<button onclick="AbandonedCartsManager.convertToOrder(${c.id})" class="px-2.5 py-1.5 bg-gradient-to-r from-amber-500 to-orange-500 text-slate-950 font-black text-xs rounded-xl flex items-center gap-1 shrink-0"><i class="fa-solid fa-cart-plus"></i> অর্ডারে নিন</button>`
                    }
                    <a href="${c.wa_url}" target="_blank" onclick="AbandonedCartsManager.onWhatsAppClick(${c.id})" class="flex-1 py-1.5 px-2.5 bg-emerald-600 text-white font-black text-xs rounded-xl flex items-center justify-center gap-1"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                </div>
            </div>`;
        }).join('');
    }

    return { renderEmployeeStats, renderDesktopRows, renderMobileCards };
})();
