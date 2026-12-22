/**
 * Admin Orders Hub - Employee Parcel Issue Alert & Notification Engine
 * Enables 1-Click WhatsApp problem alert & formatted clipboard copy directly to assigned staff.
 * Strictly < 200 lines (Rule 3 Compliant).
 *
 * @package Khajurabazar
 * @version 1.0.0
 */

(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};
    window.CourierHub = window.CourierHub || {};

    function cleanPhone(phone) {
        return String(phone || '').replace(/\D/g, '');
    }

    function formatWa(phone) {
        let p = cleanPhone(phone);
        if (!p) return '';
        if (p.startsWith('880')) return p;
        if (p.startsWith('0')) return '88' + p;
        if (p.length === 10 && p.startsWith('1')) return '880' + p;
        if (p.startsWith('88') && !p.startsWith('880')) return '880' + p.substring(2);
        return '880' + p;
    }

    function showToast(msg, isSuccess = true) {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-6 right-6 z-99999 px-4 py-2.5 rounded-xl shadow-lg text-xs font-bold text-white transition-all transform duration-300 flex items-center gap-2 ${isSuccess ? 'bg-emerald-600' : 'bg-slate-800'}`;
        toast.innerHTML = `<i class="fa-solid ${isSuccess ? 'fa-circle-check text-emerald-200' : 'fa-info-circle text-slate-300'}"></i> <span>${msg}</span>`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 350);
        }, 3200);
    }

    function buildMessage(order) {
        const empName = (order.assigned_employees || order.assigned_employee_name || 'সহকর্মী').trim();
        const branchName = (order.branch_label || order.branch_name || '').trim();
        const code = order.order_number || ('#' + (order.id || ''));
        const custName = (order.customer_name || 'গ্রাহক').trim();
        const custPhone = (order.customer_phone || '').trim();
        const courier = (order.courier_provider || 'কুরিয়ার').toUpperCase();
        const cid = (order.consignment_id || order.courier_tracking_code || '').trim();
        const addr = (order.clean_address || order.shipping_address || order.address || '').trim();
        const rawCod = String(order.total_amount || '').trim();
        const cod = rawCod ? (rawCod.includes('৳') ? rawCod : '৳' + rawCod) : '';
        const note = (order.notes || '').trim();

        return `আসসালামু আলাইকুম ${empName} ভাই,\n⚠️ আপনার কনফার্ম করা অর্ডারে পার্সেল সমস্যা দেখা দিয়েছে:\n\n${branchName ? `🏢 ব্রাঞ্চ / স্টোর: ${branchName}\n` : ''}📦 অর্ডার নং: ${code}\n👤 কাস্টমার: ${custName} (${custPhone})\n🚚 কুরিয়ার: ${courier}${cid ? ' (CID: ' + cid + ')' : ''}\n📍 ঠিকানা: ${addr}\n💵 COD মূল্য: ${cod}${note ? '\n📝 নোট: ' + note : ''}\n\nদয়া করে দ্রুত কাস্টমার অথবা কুরিয়ারের সাথে যোগাযোগ করে ক্লিয়ার করুন। ধন্যবাদ!`;
    }

    function openPhoneModal(order, msg, empName, empId) {
        const existing = document.getElementById('employeeIssueModal');
        if (existing) existing.remove();

        const modal = document.createElement('div');
        modal.id = 'employeeIssueModal';
        modal.onclick = (e) => { if (e.target === modal) modal.remove(); };
        const escHandler = (e) => {
            if (e.key === 'Escape') {
                modal.remove();
                document.removeEventListener('keydown', escHandler);
            }
        };
        document.addEventListener('keydown', escHandler);
        modal.className = 'fixed inset-0 z-9999 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity animate-in fade-in duration-200';
        modal.innerHTML = `
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center text-sm font-black">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </span>
                        <div>
                            <h3 class="text-xs font-black text-slate-900">কর্মীকে পার্সেল সমস্যা জানান</h3>
                            <p class="text-[10px] text-slate-500">দায়িত্বশীল কর্মী: <strong class="text-indigo-700">${empName}</strong></p>
                        </div>
                    </div>
                    <button type="button" aria-label="বন্ধ করুন" onclick="document.getElementById('employeeIssueModal').remove()" class="w-7 h-7 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 flex items-center justify-center cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <div class="space-y-1.5">
                    <label class="text-[11px] font-black text-slate-700 flex items-center justify-between">
                        <span>মেসেজ প্রিভিউ (স্বয়ংক্রিয় কপি হয়েছে):</span>
                        <span class="text-[9.5px] font-bold text-emerald-600"><i class="fa-solid fa-check"></i> কপিড</span>
                    </label>
                    <textarea readonly id="empIssueMsgText" rows="6" class="w-full text-[11px] leading-relaxed p-2.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-800 font-mono resize-none focus:outline-none focus:ring-1 focus:ring-indigo-400">${msg}</textarea>
                </div>

                <div class="space-y-1">
                    <label for="empIssuePhoneInput" class="text-[11px] font-black text-slate-700 flex items-center gap-1">
                        <i class="fa-brands fa-whatsapp text-emerald-600"></i> ${empName}-এর WhatsApp নম্বর দিন:
                    </label>
                    <input type="tel" id="empIssuePhoneInput" placeholder="01XXXXXXXXX" class="w-full text-xs font-bold border border-slate-300 rounded-xl px-3 py-2 bg-white text-slate-800 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <p class="text-[9.5px] text-slate-400">নম্বরটি দিলে পরবর্তীতে সবসময় ১-ক্লিকেই হোয়াটসঅ্যাপ খুলবে।</p>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" id="empIssueCopyBtn" class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center gap-1.5 transition active:scale-95 cursor-pointer">
                        <i class="fa-regular fa-copy"></i> <span>কপি করুন</span>
                    </button>
                    <button type="button" id="empIssueSendWaBtn" class="py-2 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black flex items-center justify-center gap-1.5 shadow-sm transition active:scale-95 cursor-pointer">
                        <i class="fa-brands fa-whatsapp text-sm"></i> <span>WhatsApp পাঠান</span>
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);

        modal.querySelector('#empIssueCopyBtn').onclick = () => {
            navigator.clipboard.writeText(msg).then(() => showToast('✅ মেসেজ ক্লিপবোর্ডে কপি হয়েছে!'));
        };

        modal.querySelector('#empIssueSendWaBtn').onclick = async () => {
            const raw = modal.querySelector('#empIssuePhoneInput').value.trim();
            const wa = formatWa(raw);
            if (!wa || wa.length < 13) {
                alert('দয়া করে সঠিক ১১ ডিজিটের ফোন নম্বর দিন (যেমন: 017XXXXXXXX)');
                return;
            }
            if (empId > 0) {
                fetch('orders_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'update_employee_phone', employee_id: empId, phone: raw })
                }).catch(() => {});
            }
            window.open(`https://wa.me/${wa}?text=${encodeURIComponent(msg)}`, '_blank');
            modal.remove();
            showToast('✅ হোয়াটসঅ্যাপে মেসেজ পাঠানো হচ্ছে!');
        };
    }

    function notifyEmployeeIssue(orderOrId) {
        let order = orderOrId;
        if (typeof orderOrId === 'number' || typeof orderOrId === 'string') {
            const list = window.OrdersHub?.state?.orders || [];
            order = list.find(o => String(o.id) === String(orderOrId)) || { id: orderOrId };
        }
        if (!order) return;

        const empName = (order.assigned_employees || order.assigned_employee_name || 'সহকর্মী').trim();
        const empId = Number(order.assigned_employee_id || (order.assigned_employee_ids ? String(order.assigned_employee_ids).split(',')[0] : 0));
        const phone = (order.assigned_employee_phone || '').trim();
        const msg = buildMessage(order);

        navigator.clipboard?.writeText(msg).catch(() => {});

        const wa = formatWa(phone);
        if (wa && wa.length >= 13) {
            window.open(`https://wa.me/${wa}?text=${encodeURIComponent(msg)}`, '_blank');
            showToast(`✅ সমস্যা বার্তা কপি হয়েছে ও ${empName}-এর হোয়াটসঅ্যাপ চ্যাট ওপেন হচ্ছে!`);
        } else {
            openPhoneModal(order, msg, empName, empId);
        }
    }

    window.OrdersHub.notifyEmployeeIssue = notifyEmployeeIssue;
    window.CourierHub.notifyEmployeeIssue = notifyEmployeeIssue;
})(window);
