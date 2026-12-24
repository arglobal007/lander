/**
 * KhajuraBazar WhatsApp Cloud API Console Controller
 * Manages live test sending, credentials modal, and dispatch telemetry logs
 * 
 * Strict Line Limit: < 200 lines
 */

var WhatsappHub = {
    init() {
        this.loadStatus();
        this.loadLogs();
    },

    async loadStatus() {
        try {
            const res = await fetch('api_whatsapp.php?action=get_status');
            const data = await res.json();
            if (data.success && data.settings) {
                const s = data.settings;
                document.getElementById('kpiPhoneId').textContent = s.phone_number_id || 'Not Set';
                document.getElementById('kpiDisplayPhone').textContent = s.display_phone_number || '+880 1700-000000';
            }
        } catch (err) {
            console.error('WhatsApp status error:', err);
        }
    },

    async loadLogs() {
        const tbody = document.getElementById('waLogsTableBody');
        try {
            const res = await fetch('api_whatsapp.php?action=get_logs');
            const data = await res.json();
            if (data.success) {
                const logs = data.logs || [];
                if (logs.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-slate-400">কোনো ডিসপ্যাচ লগ পাওয়া যায়নি। উপরে থেকে টেস্ট মেসেজ পাঠান!</td></tr>`;
                    return;
                }

                tbody.innerHTML = logs.map(l => {
                    const statusBadges = {
                        sent: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800">✓ Sent</span>',
                        delivered: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">✓✓ Delivered</span>',
                        read: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-100 text-teal-800">✓✓ Read</span>',
                        failed: `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800" title="${this.escape(l.error_message || '')}">❌ Failed</span>`
                    };
                    const typeBadges = {
                        text: '<span class="font-bold text-slate-600">Text</span>',
                        interactive: '<span class="font-bold text-emerald-600">Buttons</span>',
                        template: '<span class="font-bold text-purple-600">Template</span>',
                        media: '<span class="font-bold text-amber-600">Media</span>'
                    };

                    return `
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-3 sm:px-4 font-mono font-bold text-slate-900 whitespace-nowrap text-[11px] sm:text-xs">${this.escape(l.recipient_phone)}</td>
                            <td class="py-3 px-3 sm:px-4 hidden sm:table-cell whitespace-nowrap">${typeBadges[l.message_type] || l.message_type}</td>
                            <td class="py-3 px-3 sm:px-4 text-slate-600 max-w-[130px] sm:max-w-xs truncate" title="${this.escape(l.message_body)}">${this.escape(l.message_body)}</td>
                            <td class="py-3 px-3 sm:px-4 whitespace-nowrap">${statusBadges[l.status] || l.status}</td>
                            <td class="py-3 px-3 sm:px-4 text-right text-slate-400 text-[11px] font-mono hidden md:table-cell whitespace-nowrap">${new Date(l.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</td>
                        </tr>
                    `;
                }).join('');
            }
        } catch (err) {
            console.error('Load logs error:', err);
        }
    },

    openSettingsModal() {
        document.getElementById('modalWaSettings').classList.remove('hidden');
    },

    async submitSettings() {
        const phoneId = document.getElementById('settingPhoneId').value.trim();
        const token = document.getElementById('settingAccessToken').value.trim();
        const display = document.getElementById('settingDisplayPhone').value.trim();

        const formData = new FormData();
        formData.append('phone_number_id', phoneId);
        formData.append('access_token', token);
        formData.append('display_phone_number', display);

        try {
            const res = await fetch('api_whatsapp.php?action=save_settings', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                alert('সাফল্য! হোয়াটসঅ্যাপ সেটিংস সংরক্ষিত হয়েছে।');
                document.getElementById('modalWaSettings').classList.add('hidden');
                this.loadStatus();
            } else {
                alert(data.message || 'সংরক্ষণ ব্যর্থ হয়েছে।');
            }
        } catch (err) {
            console.error('Save settings error:', err);
        }
    },

    async submitTestMessage() {
        const phone = document.getElementById('testPhone').value.trim();
        const type = document.getElementById('testMessageType').value;
        const text = document.getElementById('testMessageText').value.trim();
        const btn = document.getElementById('btnSendTestWa');

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> পাঠানো হচ্ছে...';

        const formData = new FormData();
        formData.append('recipient_phone', phone);
        if (type === 'text') {
            formData.append('message_text', text);
        } else {
            formData.append('message_body', text);
        }

        const endpoint = type === 'text' ? 'send_test_text' : 'send_test_interactive';
        try {
            const res = await fetch(`api_whatsapp.php?action=${endpoint}`, { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                alert(`সাফল্য! মেসেজ সফলভাবে মেটা ক্লাউড এপিআইতে পাঠানো হয়েছে। (WAMID: ${data.result.wamid || 'OK'})`);
                this.loadLogs();
            } else {
                alert(`ব্যর্থতা: ${data.result?.error || 'মেসেজ পাঠানো সম্ভব হয়নি।'}`);
                this.loadLogs();
            }
        } catch (err) {
            console.error('Send test error:', err);
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> <span>টেস্ট মেসেজ পাঠান</span>';
        }
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }
};

window.WhatsappHub = WhatsappHub;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => WhatsappHub.init());
} else {
    WhatsappHub.init();
}
