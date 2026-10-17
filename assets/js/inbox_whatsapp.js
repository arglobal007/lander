/**
 * inbox_whatsapp.js - Meta WhatsApp Cloud API Client Module
 * Manages Settings Modal, Webhook Handshake & Inbound Simulation.
 * Strict Line Limit: < 150 lines (Global Rule 3).
 */

const InboxWhatsApp = {
    openModal() {
        const modal = document.getElementById('modalWhatsAppSettings');
        if (!modal) return;
        modal.classList.remove('hidden');
        this.fetchSettings();
    },

    closeModal() {
        const modal = document.getElementById('modalWhatsAppSettings');
        if (modal) modal.classList.add('hidden');
    },

    async fetchSettings() {
        try {
            const res = await fetch('api_whatsapp.php?action=get_settings');
            const data = await res.json();
            if (data.success && data.settings) {
                const s = data.settings;
                const phoneIdInput = document.getElementById('waPhoneNumberId');
                const wabaIdInput = document.getElementById('waWabaId');
                const verifyInput = document.getElementById('waVerifyToken');
                const activeInput = document.getElementById('waIsActive');
                const urlDisplay = document.getElementById('waWebhookUrlDisplay');
                const tokenStatus = document.getElementById('waTokenStatus');
                const verifyDisplay = document.getElementById('waVerifyTokenDisplay');

                if (phoneIdInput) phoneIdInput.value = s.phone_number_id || '';
                if (wabaIdInput) wabaIdInput.value = s.waba_id || '';
                if (verifyInput) verifyInput.value = s.verify_token || 'khajurabazar_meta_webhook_2026';
                if (activeInput) activeInput.checked = !!s.is_active;
                if (urlDisplay && s.webhook_url) urlDisplay.textContent = s.webhook_url;
                if (verifyDisplay && s.verify_token) verifyDisplay.textContent = s.verify_token;

                if (tokenStatus) {
                    if (s.has_token) {
                        tokenStatus.innerHTML = `<span class="text-emerald-600 font-bold"><i class="fa-solid fa-circle-check"></i> কানেক্টেড টোকেন:</span> <code class="font-mono">${s.token_preview}</code>`;
                    } else {
                        tokenStatus.innerHTML = `<span class="text-amber-600 font-bold"><i class="fa-solid fa-triangle-exclamation"></i> কোনো অ্যাক্সেস টোকেন সেভ করা নেই।</span>`;
                    }
                }
            }
        } catch (err) {
            console.error('[WhatsApp Settings Fetch Error]', err);
        }
    },

    toggleTokenVisibility() {
        const input = document.getElementById('waAccessToken');
        const icon = document.getElementById('iconWaEye');
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) icon.className = 'fa-solid fa-eye-slash text-xs';
        } else {
            input.type = 'password';
            if (icon) icon.className = 'fa-solid fa-eye text-xs';
        }
    },

    async copyWebhookUrl() {
        const urlEl = document.getElementById('waWebhookUrlDisplay');
        const text = urlEl ? urlEl.textContent.trim() : 'https://khajurabazar.store/webhook_whatsapp.php';
        try {
            await navigator.clipboard.writeText(text);
            alert('Webhook URL ক্লিপবোর্ডে কপি করা হয়েছে!\n' + text);
        } catch {
            prompt('Webhook URL কপি করুন:', text);
        }
    },

    async saveSettings(e) {
        if (e) e.preventDefault();
        const btn = document.getElementById('btnSaveWaSettings');
        const origText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সেভ হচ্ছে...';
        }

        try {
            const form = document.getElementById('formWhatsAppSettings');
            const formData = new FormData(form);
            formData.set('is_active', document.getElementById('waIsActive')?.checked ? '1' : '0');

            const res = await fetch('api_whatsapp.php?action=save_settings', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message || 'সেটিংস সফলভাবে সংরক্ষিত হয়েছে!');
                this.fetchSettings();
            } else {
                alert(data.message || 'সেটিংস সংরক্ষণ ব্যর্থ হয়েছে।');
            }
        } catch (err) {
            alert('সার্ভার এরর: ' + err.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        }
    },

    async simulateInbound() {
        const name = document.getElementById('simWaName')?.value.trim() || 'তানভীর আহমেদ';
        const phone = document.getElementById('simWaPhone')?.value.trim() || '01819204517';
        const text = document.getElementById('simWaText')?.value.trim() || 'ভাইয়া, পাঞ্জাবির দাম কত?';
        const btn = document.getElementById('btnSimulateWa');
        const resBox = document.getElementById('simWaResult');

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সিমুলেট হচ্ছে...';
        }

        try {
            const fd = new FormData();
            fd.append('name', name);
            fd.append('phone', phone);
            fd.append('message', text);

            const res = await fetch('api_whatsapp.php?action=simulate_inbound', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();

            if (data.success) {
                const item = data.processed?.[0] || {};
                if (resBox) {
                    resBox.classList.remove('hidden');
                    resBox.innerHTML = `✅ <strong>মেসেজ রিসিভ হয়েছে!</strong><br>চ্যাট আইডি: #${item.conversation_id || ''} | গ্রাহক: ${item.customer || name}<br>🤖 <strong>এআই অটো-রিপ্লাই:</strong> "${item.ai_reply || 'প্রসেস হয়েছে'}"`;
                }

                // Auto-refresh Omnichannel inbox
                const desk = (typeof InboxDesk !== 'undefined' ? InboxDesk : window.InboxDesk);
                if (desk && typeof desk.loadConversations === 'function') {
                    await desk.loadConversations();
                    if (item.conversation_id) {
                        desk.selectConversation(item.conversation_id);
                    }
                }
            } else {
                alert(data.message || 'সিমুলেশন ব্যর্থ হয়েছে');
            }
        } catch (err) {
            alert('ত্রুটি: ' + err.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-play"></i> <span>সিমুলেট করুন</span>';
            }
        }
    }
};

window.InboxWhatsApp = InboxWhatsApp;
