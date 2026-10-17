/**
 * Push Campaigns Broadcast Modal & History Drawer Module
 * FAANG Modular Architecture - Safe Buffer 70-100 Lines
 */
const PushBroadcastHelper = {
    openBroadcastModal() {
        document.getElementById('modalBroadcast')?.classList.remove('hidden');
    },

    closeBroadcastModal() {
        document.getElementById('modalBroadcast')?.classList.add('hidden');
    },

    async submitBroadcast(e, onSuccess) {
        e.preventDefault();
        const btn = document.getElementById('btnSubmitBroadcast');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> পাঠানো হচ্ছে...';
        }

        const form = e.target;
        const payload = {
            action: 'create_campaign',
            title: form.title.value.trim(),
            body: form.body.value.trim(),
            target_url: form.target_url.value.trim(),
            icon_url: form.icon_url.value.trim()
        };

        try {
            const res = await fetch('api_push_campaigns.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'পুশ নোটিফিকেশন ব্রডকাস্ট সম্পন্ন!');
                this.closeBroadcastModal();
                form.reset();
                if (typeof onSuccess === 'function') onSuccess();
            } else {
                alert(data.message || 'ব্রডকাস্ট ব্যর্থ');
            }
        } catch (err) {
            alert('সার্ভার যোগাযোগে ব্যর্থতা');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> অবিলম্বে ব্রডকাস্ট করুন';
            }
        }
    },

    async openHistoryDrawer(escapeFn) {
        document.getElementById('drawerCampaigns')?.classList.remove('hidden');
        const tbody = document.getElementById('campaignsDrawerBody');
        if (!tbody) return;
        tbody.innerHTML = '<tr><td colspan="4" class="p-6 text-center text-slate-400">লোড হচ্ছে...</td></tr>';

        try {
            const res = await fetch('api_push_campaigns.php?action=get_campaigns');
            const data = await res.json();
            const list = data.campaigns || [];
            if (list.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="p-6 text-center text-slate-400">কোনো পূর্ববর্তী ব্রডকাস্ট নেই।</td></tr>';
                return;
            }

            const esc = escapeFn || (s => String(s || ''));
            tbody.innerHTML = list.map(c => `
                <tr class="hover:bg-slate-50 transition border-b border-slate-100">
                    <td class="p-2.5">
                        <strong class="text-slate-900 block font-bold text-xs">${esc(c.title)}</strong>
                        <p class="text-slate-500 text-[11px] truncate max-w-xs">${esc(c.body)}</p>
                    </td>
                    <td class="p-2.5 text-center font-bold text-teal-700">${c.sent_count || 0}</td>
                    <td class="p-2.5 text-center font-bold text-slate-700">${c.click_count || 0}</td>
                    <td class="p-2.5 text-right text-slate-400 text-[10px] whitespace-nowrap">${esc(c.created_at)}</td>
                </tr>
            `).join('');
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="4" class="p-6 text-center text-rose-500">লোড ব্যর্থ।</td></tr>';
        }
    },

    closeHistoryDrawer() {
        document.getElementById('drawerCampaigns')?.classList.add('hidden');
    }
};
window.PushBroadcastHelper = PushBroadcastHelper;
