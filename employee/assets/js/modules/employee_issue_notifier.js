/**
 * Employee Portal - Parcel Issue Notifier & Task Forwarder Engine
 * Displays Owner/Manager parcel attribution alerts with 1-click Copy (WA/Messenger),
 * direct Employee WhatsApp dispatch, and order note task logging.
 * Strictly Rule 3 Compliant (< 220 lines).
 *
 * @package Khajurabazar
 * @version 1.0.0
 */

(function (window, document) {
    'use strict';

    function escHtml(str) {
        return String(str || '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function formatWaPhone(raw) {
        const d = String(raw || '').replace(/\D+/g, '');
        if (!d) return '';
        if (d.startsWith('880')) return d;
        if (d.startsWith('0')) return '88' + d;
        if (d.length === 10 && d.startsWith('1')) return '880' + d;
        return '880' + d.replace(/^88/, '');
    }

    function getCsrf() {
        return document.querySelector('meta[name="csrf-token"]')?.content || window.csrfToken || '';
    }

    function buildIssueMessage(data, customReason = '') {
        const empName = (data.employee_name || 'সহকর্মী').trim();
        const branch = (data.branch_label || 'মেইন ব্রাঞ্চ').trim();
        const orderNo = String(data.order_number || data.order_id || '').trim();
        const custName = (data.customer_name || 'গ্রাহক').trim();
        const custPhone = (data.customer_phone || '').trim();
        const addr = (data.address || '').trim();
        const prod = (data.product_summary || '').trim();
        const cid = (data.consignment_id || '').trim();
        const prov = (data.courier_provider || '').toUpperCase();
        const cod = data.total_amount ? `৳${Number(data.total_amount).toLocaleString()}` : '';
        const reason = customReason.trim() || 'রাইডার / কুরিয়ার থেকে এই পার্সেল নিয়ে কল এসেছে। দয়া করে দ্রুত কাস্টমার ও রাইডারের সাথে কথা বলে সমস্যা সমাধান করুন।';

        return [
            `⚠️ *পার্সেল সমস্যা / রাইডার টাস্ক*`,
            `👤 *দায়িত্বশীল কর্মী:* ${empName}`,
            `🏢 *ব্রাঞ্চ / স্টোর:* ${branch}`,
            `📦 *অর্ডার নং:* #${orderNo}`,
            cid ? `🚚 *কুরিয়ার:* ${prov || 'COURIER'} (CID: ${cid})` : (prov ? `🚚 *কুরিয়ার:* ${prov}` : ''),
            `🧑 *কাস্টমার:* ${custName}${custPhone ? ' (' + custPhone + ')' : ''}`,
            addr ? `📍 *ঠিকানা:* ${addr}` : '',
            prod ? `🛍️ *পণ্য:* ${prod}` : '',
            cod ? `💵 *COD বিল:* ${cod}` : '',
            ``,
            `📝 *করণীয় / নোট:* ${reason}`,
        ].filter(Boolean).join('\n');
    }

    function quickToast(msg, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(msg, type);
            return;
        }
        const t = document.createElement('div');
        t.className = `fixed bottom-20 right-4 z-[99999] px-4 py-2.5 rounded-xl text-xs font-bold text-white shadow-xl ${type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'}`;
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 3000);
    }

    function copyParcelIssueAlert(data, btn) {
        const msg = buildIssueMessage(data);
        if (window.copyToClipboard) {
            window.copyToClipboard(msg, btn);
        } else if (navigator.clipboard) {
            navigator.clipboard.writeText(msg).then(() => quickToast('✅ এমপ্লয়ি ও ব্রাঞ্চ অ্যালার্ট কপি হয়েছে!'));
        }
    }

    function openParcelIssueModal(data) {
        const existing = document.getElementById('empParcelIssueModal');
        if (existing) existing.remove();

        const empId = Number(data.employee_id || 0);
        const empName = (data.employee_name || 'আনঅ্যাসাইন্ড কর্মী').trim();
        const branchLabel = (data.branch_label || 'মেইন ব্রাঞ্চ').trim();
        const empPhone = (data.employee_phone || '').trim();
        const initialMsg = buildIssueMessage(data);

        const modal = document.createElement('div');
        modal.id = 'empParcelIssueModal';
        modal.className = 'fixed inset-0 z-[9999] flex items-end sm:items-center justify-center p-2 sm:p-4 bg-slate-900/70 backdrop-blur-xs';
        modal.innerHTML = `
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 max-w-md w-full overflow-hidden p-4 sm:p-5 space-y-3.5 max-h-[92vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-2 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-900/40 text-rose-600 dark:text-rose-400 flex items-center justify-center text-sm font-black shrink-0">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-black text-slate-900 dark:text-white leading-tight">পার্সেল ইস্যু / টাস্ক পাঠান</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                                <strong class="text-emerald-600 dark:text-emerald-400">${escHtml(empName)}</strong> • <span class="text-indigo-600 dark:text-indigo-400 font-bold">${escHtml(branchLabel)}</span>
                            </p>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('empParcelIssueModal').remove()" class="w-8 h-8 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 flex items-center justify-center cursor-pointer shrink-0">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div>
                    <p class="text-[11px] font-bold text-slate-600 dark:text-slate-300 mb-1.5">দ্রুত কারণ নির্বাচন করুন:</p>
                    <div class="flex flex-wrap gap-1.5" id="issueQuickChips">
                        <button type="button" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-orange-100 dark:hover:bg-orange-900/50 text-[10px] font-bold text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 cursor-pointer">রাইডার কল দিয়েছে, কাস্টমার রিসিভ করছে না</button>
                        <button type="button" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-orange-100 dark:hover:bg-orange-900/50 text-[10px] font-bold text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 cursor-pointer">ঠিকানা / ফোন নং ভুল বা রিশিডিউল চায়</button>
                        <button type="button" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-orange-100 dark:hover:bg-orange-900/50 text-[10px] font-bold text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 cursor-pointer">ডেলিভারি রিটার্ন হওয়ার আগে ফলোআপ দিন</button>
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="empIssueNoteInput" class="text-[11px] font-black text-slate-700 dark:text-slate-200 block">কাস্টম টাস্ক / রাইডার নোট:</label>
                    <input type="text" id="empIssueNoteInput" placeholder="যেমন: রাইডার 017... কে কল দিয়ে ঠিকানা কনফার্ম করো" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs text-slate-900 dark:text-white focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>

                <div class="space-y-1">
                    <div class="flex items-center justify-between text-[11px] font-bold text-slate-600 dark:text-slate-300">
                        <span>মেসেজ প্রিভিউ (WhatsApp / Messenger-এর জন্য):</span>
                        <span class="text-emerald-600 dark:text-emerald-400"><i class="fa-solid fa-check"></i> অটো কপিড</span>
                    </div>
                    <textarea id="empIssuePreviewBox" rows="6" class="w-full p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-[11px] font-mono text-slate-800 dark:text-slate-200 leading-relaxed resize-none focus:outline-none">${escHtml(initialMsg)}</textarea>
                </div>

                <div class="space-y-1">
                    <label for="empIssueWaInput" class="text-[11px] font-black text-slate-700 dark:text-slate-200 flex items-center gap-1">
                        <i class="fa-brands fa-whatsapp text-emerald-500"></i> ${escHtml(empName)}-এর WhatsApp নম্বর:
                    </label>
                    <input type="tel" id="empIssueWaInput" value="${escHtml(empPhone)}" placeholder="01XXXXXXXXX (একবার দিলে সেভ থাকবে)" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-mono font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                <div class="grid grid-cols-3 gap-2 pt-1">
                    <button type="button" id="empModalCopyBtn" class="py-2.5 px-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-100 text-[11px] font-black flex items-center justify-center gap-1 cursor-pointer transition active:scale-95">
                        <i class="fa-regular fa-copy"></i> <span>কপি</span>
                    </button>
                    <button type="button" id="empModalLogTaskBtn" class="py-2.5 px-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-black flex items-center justify-center gap-1 shadow-xs cursor-pointer transition active:scale-95">
                        <i class="fa-solid fa-thumbtack"></i> <span>টাস্ক লগ</span>
                    </button>
                    <button type="button" id="empModalWaBtn" class="py-2.5 px-2 rounded-xl bg-[#25D366] hover:bg-[#20bd5a] text-white text-[11px] font-black flex items-center justify-center gap-1 shadow-xs cursor-pointer transition active:scale-95">
                        <i class="fab fa-whatsapp text-sm"></i> <span>WhatsApp</span>
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        navigator.clipboard?.writeText(initialMsg).catch(() => {});

        const noteIn = modal.querySelector('#empIssueNoteInput');
        const prevBox = modal.querySelector('#empIssuePreviewBox');
        noteIn.addEventListener('input', () => {
            prevBox.value = buildIssueMessage(data, noteIn.value);
        });
        modal.querySelectorAll('#issueQuickChips button').forEach((chip) => {
            chip.onclick = () => {
                noteIn.value = chip.textContent.trim();
                prevBox.value = buildIssueMessage(data, noteIn.value);
            };
        });

        modal.querySelector('#empModalCopyBtn').onclick = () => {
            navigator.clipboard.writeText(prevBox.value).then(() => quickToast('✅ মেসেজ ক্লিপবোর্ডে কপি হয়েছে (Messenger/WA-তে পেস্ট করুন)!'));
        };

        modal.querySelector('#empModalLogTaskBtn').onclick = async () => {
            const btn = modal.querySelector('#empModalLogTaskBtn');
            btn.disabled = true;
            try {
                const res = await fetch('api/courier_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({
                        csrf_token: getCsrf(),
                        action: 'log_parcel_task',
                        order_id: Number(data.order_id || 0),
                        employee_name: empName,
                        task_text: noteIn.value.trim() || 'রাইডার/পার্সেল ইস্যু ফলোআপ প্রয়োজন',
                    }),
                });
                const d = await res.json();
                quickToast(d.message || 'টাস্ক সংরক্ষণ হয়েছে!', d.success ? 'success' : 'error');
                if (d.success) modal.remove();
            } catch (err) {
                quickToast('টাস্ক সেভ করা যায়নি', 'error');
            } finally {
                btn.disabled = false;
            }
        };

        modal.querySelector('#empModalWaBtn').onclick = () => {
            const rawWa = modal.querySelector('#empIssueWaInput').value.trim();
            const wa = formatWaPhone(rawWa);
            const txt = encodeURIComponent(prevBox.value);
            if (wa && wa.length >= 13) {
                if (empId > 0 && rawWa !== empPhone) {
                    fetch('api/courier_api.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: JSON.stringify({ csrf_token: getCsrf(), action: 'save_employee_phone', employee_id: empId, phone: rawWa }),
                    }).catch(() => {});
                }
                window.open(`https://wa.me/${wa}?text=${txt}`, '_blank');
                modal.remove();
            } else {
                window.open(`https://api.whatsapp.com/send?text=${txt}`, '_blank');
            }
        };
    }

    window.copyParcelIssueAlert = copyParcelIssueAlert;
    window.openParcelIssueModal = openParcelIssueModal;
})(window, document);
