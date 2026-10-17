/**
 * Sector 3: Customer Recall & Re-Engagement Client Engine
 * Strictly < 250 lines (FAANG modular rule).
 */
const RecallCenter = (() => {
    let tasks = [];
    let activeStage = 'all';
    let debounceTimer = null;

    const root = () => document.getElementById('recall-center-root');
    const api = () => root()?.getAttribute('data-api') || 'api_recall.php';
    const isAdmin = () => root()?.getAttribute('data-admin') === '1';

    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    async function reload() {
        const stage = activeStage;
        const employeeId = document.getElementById('rc-emp-filter')?.value || 'all';
        const search = document.getElementById('rc-search-input')?.value || '';
        const tbody = document.getElementById('rc-tasks-tbody');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i>টাস্ক লোড হচ্ছে...</td></tr>';
        }

        try {
            const res = await fetch(api(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'list', stage, employee_id: employeeId, search })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to load');

            tasks = data.tasks || [];
            renderKpis(data.kpis || {});
            renderTable();
        } catch (err) {
            if (tbody) {
                tbody.innerHTML = `<tr><td colspan="6" class="p-6 text-center text-rose-600 font-bold">${esc(err.message)}</td></tr>`;
            }
        }
    }

    function debouncedReload() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(reload, 280);
    }

    function filterStage(st) {
        activeStage = st;
        const sel = document.getElementById('rc-stage-filter');
        if (sel) sel.value = st;
        reload();
    }

    function renderKpis(k) {
        const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
        setTxt('rc-kpi-open', fmt(k.open));
        setTxt('rc-kpi-working', fmt(k.working));
        setTxt('rc-kpi-reordered', fmt(k.reordered));
        setTxt('rc-kpi-done-today', fmt(k.done_today));
        setTxt('rc-kpi-overdue', fmt(k.overdue));
        setTxt('rc-kpi-total', fmt(k.total));
    }

    function renderTable() {
        const tbody = document.getElementById('rc-tasks-tbody');
        if (!tbody) return;
        if (!tasks.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="p-8 text-center text-slate-400 font-medium">কোনো রিকল টাস্ক পাওয়া যায়নি।</td></tr>';
            return;
        }

        tbody.innerHTML = tasks.map((t) => {
            const id = Number(t.id);
            const phone = esc(t.customer_phone);
            const cleanPhone = phone.replace(/\D/g, '');
            const stage = (t.stage || 'open').toLowerCase();

            const stageBadge = stage === 'open'
                ? '<span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold">🔔 ওপেন</span>'
                : stage === 'working'
                    ? '<span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-bold">⏳ চলমান</span>'
                    : stage === 'reordered'
                        ? '<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-bold">🛍️ রি-অর্ডার ✅</span>'
                        : stage === 'done'
                            ? '<span class="px-2 py-0.5 rounded bg-teal-100 text-teal-800 font-bold">✅ সম্পন্ন</span>'
                            : '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold">🚫 DNC</span>';

            const waMsg = encodeURIComponent(`আসসালামু আলাইকুম ${t.customer_name} স্যার! কিনতে চাই শপ থেকে কল করেছিলাম। আপনার আগের অর্ডারের পণ্যটি কেমন লেগেছে? আমাদের নতুন স্টক এসেছে, বিশেষ অফারে আজ অর্ডার করলে ডেলিভারি চার্জ সম্পূর্ণ ফ্রি!`);
            const waUrl = `https://wa.me/880${cleanPhone.slice(-10)}?text=${waMsg}`;

            return `<tr class="hover:bg-purple-50/40 transition">
                <td class="p-3">
                    <div class="font-extrabold text-slate-900">${esc(t.customer_name)}</div>
                    <div class="font-mono text-purple-700 font-bold">${phone}</div>
                    <div class="text-[11px] text-slate-500 max-w-xs truncate">${esc(t.customer_address || '')}</div>
                </td>
                <td class="p-3">
                    <div class="font-semibold text-slate-800">${esc(t.last_product || 'পণ্য')}</div>
                    <div class="text-[11px] text-slate-400">অর্ডার তারিখ: ${esc(t.last_order_date || 'N/A')}</div>
                </td>
                <td class="p-3">
                    <div class="font-black text-slate-900">৳${fmt(t.total_spent)}</div>
                    <div class="text-[10px] text-slate-500 font-bold">মোট অর্ডার: ${Number(t.total_orders || 1)}টি (${esc(t.source_bucket)})</div>
                </td>
                <td class="p-3">
                    <div class="font-bold text-slate-700">${esc(t.assigned_employee_name || 'Unassigned')}</div>
                    <div class="text-[10px] text-slate-400">ডিউ: ${esc(t.next_due_at || '')}</div>
                </td>
                <td class="p-3 space-y-1">
                    <div>${stageBadge}</div>
                    <div class="text-[11px] text-slate-600 italic max-w-xs truncate">${esc(t.last_note || t.last_outcome || 'কোনো নোট নেই')}</div>
                </td>
                <td class="p-3 text-right space-x-1.5 whitespace-nowrap">
                    <a href="tel:${cleanPhone}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs" title="সরাসরি কল করুন">
                        <i class="fa-solid fa-phone"></i> কল
                    </a>
                    <a href="${waUrl}" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-bold text-xs" title="WhatsApp অফার পাঠান">
                        <i class="fa-brands fa-whatsapp"></i> WhatsApp
                    </a>
                    <button type="button" onclick="RecallCenter.openOutcomeModal(${id}, '${esc(t.customer_name)} (${phone})')" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs">
                        <i class="fa-solid fa-pen-to-square"></i> ফলাফল লগ
                    </button>
                </td>
            </tr>`;
        }).join('');
    }

    async function autoGenerate(btn) {
        if (!confirm('অর্ডার ডাটাবেজ থেকে স্বয়ংক্রিয়ভাবে নতুন রিকল লিড তৈরি ও কর্মীদের মাঝে বণ্টন করবেন?')) return;
        const bucket = document.getElementById('rc-gen-bucket')?.value || 'delivered';
        const minDays = Number(document.getElementById('rc-gen-days')?.value || 14);
        const quota = Number(document.getElementById('rc-gen-quota')?.value || 25);

        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> জেনারেট হচ্ছে...';

        try {
            const res = await fetch(api(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'auto_generate', bucket, min_days: minDays, quota })
            });
            const data = await res.json();
            alert(data.message || 'সম্পন্ন');
            reload();
        } catch (e) {
            alert('Error: ' + e.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }

    function openOutcomeModal(taskId, label) {
        document.getElementById('rc-modal-task-id').value = taskId;
        document.getElementById('rc-modal-customer-label').textContent = label;
        document.getElementById('rc-modal-note').value = '';
        document.getElementById('rc-outcome-modal')?.classList.remove('hidden');
    }

    function closeOutcomeModal() {
        document.getElementById('rc-outcome-modal')?.classList.add('hidden');
    }

    async function submitOutcome() {
        const taskId = Number(document.getElementById('rc-modal-task-id').value);
        const outcome = document.getElementById('rc-modal-outcome').value;
        const note = document.getElementById('rc-modal-note').value.trim();

        if (!taskId || !outcome) return alert('সঠিক তথ্য দিন।');

        try {
            const res = await fetch(api(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'log_outcome', task_id: taskId, outcome, note })
            });
            const data = await res.json();
            if (data.success) {
                closeOutcomeModal();
                reload();
            } else {
                alert(data.message || 'ব্যর্থ হয়েছে');
            }
        } catch (e) {
            alert('Error: ' + e.message);
        }
    }

    document.addEventListener('DOMContentLoaded', reload);
    return { reload, debouncedReload, filterStage, autoGenerate, openOutcomeModal, closeOutcomeModal, submitOutcome };
})();
