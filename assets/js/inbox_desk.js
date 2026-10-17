/**
 * KhajuraBazar Omnichannel Social Inbox Desk (AiPraktor-Grade Client Engine)
 * Fast 3-Column Responsive Triage, Instant Messaging & Customer 360 Dossier
 * 
 * Strict Line Limit: < 220 lines (FAANG Modular standard)
 * @version 3.376.0
 */

const InboxDesk = {
    activeConvId: null,
    activeStatus: 'open',
    activeChannel: 'all',
    searchQuery: '',
    pollTimer: null,

    init() {
        this.bindEvents();
        this.loadConversations();
        this.startPolling();
    },

    bindEvents() {
        document.querySelectorAll('.inbox-status-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.inbox-status-tab').forEach(t => t.classList.remove('bg-white', 'text-slate-900', 'shadow-xs', 'font-bold'));
                tab.classList.add('bg-white', 'text-slate-900', 'shadow-xs', 'font-bold');
                this.activeStatus = tab.dataset.status;
                this.loadConversations();
            });
        });

        document.querySelectorAll('.inbox-channel-pill').forEach(pill => {
            pill.addEventListener('click', () => {
                document.querySelectorAll('.inbox-channel-pill').forEach(p => p.classList.remove('bg-emerald-500', 'text-white'));
                pill.classList.add('bg-emerald-500', 'text-white');
                this.activeChannel = pill.dataset.channel;
                this.loadConversations();
            });
        });

        const searchInput = document.getElementById('inboxSearchInput');
        if (searchInput) {
            let debounce;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(debounce);
                debounce = setTimeout(() => {
                    this.searchQuery = e.target.value.trim();
                    this.loadConversations();
                }, 300);
            });
        }

        const msgForm = document.getElementById('inboxMsgForm');
        if (msgForm) {
            msgForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.sendMessage();
            });
        }
    },

    async postAction(action, data = {}) {
        if (!this.activeConvId && !data.conversation_id) return { success: false };
        const fd = new FormData();
        fd.append('conversation_id', data.conversation_id || this.activeConvId);
        Object.entries(data).forEach(([k, v]) => fd.append(k, v));
        try {
            const res = await fetch(`api_inbox.php?action=${action}`, { method: 'POST', body: fd });
            return await res.json();
        } catch (e) {
            console.error(`Action ${action} error`, e);
            return { success: false };
        }
    },

    async loadConversations() {
        try {
            const url = `api_inbox.php?action=load_conversations&status=${this.activeStatus}&channel=${this.activeChannel}&q=${encodeURIComponent(this.searchQuery)}`;
            const res = await fetch(url);
            const data = await res.json();
            if (data.success) {
                const list = data.conversations || [];
                const container = document.getElementById('inboxListContainer');
                const countBadge = document.getElementById('inboxCountBadge');
                if (countBadge) countBadge.innerText = list.length;
                if (container) container.innerHTML = InboxUI.renderConversations(list, this.activeConvId);
                if (!this.activeConvId && list.length > 0) this.selectConversation(list[0].id);
            }
        } catch (e) { console.error('Failed to load conversations', e); }
    },

    async selectConversation(id) {
        this.activeConvId = id;
        document.querySelectorAll('#inboxListContainer > div').forEach(el => el.classList.remove('bg-amber-50/70', 'border-l-4', 'border-l-amber-500'));
        this.loadMessages(id);
        if (window.InboxCopilot?.activeSidebarTab === 'copilot') window.InboxCopilot.loadCopilotPanel();
    },

    async loadMessages(id) {
        try {
            const res = await fetch(`api_inbox.php?action=load_messages&conversation_id=${id}`);
            const data = await res.json();
            if (data.success) {
                this.activeDossier = data.dossier || {};
                const stream = document.getElementById('inboxMessageStream');
                const header = document.getElementById('inboxActiveHeader');
                const dossierContainer = document.getElementById('inboxDossierContainer');

                if (header) header.innerHTML = InboxUI.renderHeader(data.dossier?.conversation || {});
                if (stream) {
                    stream.innerHTML = InboxUI.renderMessages(data.messages || []);
                    stream.scrollTop = stream.scrollHeight;
                }
                if (dossierContainer) dossierContainer.innerHTML = InboxUI.renderDossier(data.dossier || {});
                if (typeof window.InboxCopilot?.onConversationLoaded === 'function') {
                    window.InboxCopilot.onConversationLoaded(id, data.dossier?.conversation || {}, data.messages || []);
                }
            }
        } catch (e) { console.error('Failed to load messages', e); }
    },

    async sendMessage() {
        const input = document.getElementById('inboxMsgInput');
        if (!input || !this.activeConvId) return;
        const text = input.value.trim();
        if (!text) return;
        input.value = '';

        await this.postAction('send_message', { message_text: text, sender_type: 'agent' });
        this.loadMessages(this.activeConvId);
        this.loadConversations();
    },

    sendQuick(text) {
        const input = document.getElementById('inboxMsgInput');
        if (input) { input.value = text; this.sendMessage(); }
    },

    async setStatus(status) {
        await this.postAction('set_status', { status });
        this.loadConversations();
    },

    async toggleAiMode(mode) {
        await this.postAction('toggle_ai', { mode });
        this.loadMessages(this.activeConvId);
        this.loadConversations();
    },

    async saveNote(note) {
        await this.postAction('save_note', { note });
    },

    openSnoozeModal() {
        document.getElementById('modalSnooze')?.classList.remove('hidden');
    },

    async applySnooze(minutes, reason) {
        await this.postAction('snooze', { minutes, reason });
        document.getElementById('modalSnooze')?.classList.add('hidden');
        this.loadConversations();
    },

    async pushToCrm(stage) {
        if (!this.activeConvId) return alert('একটি চ্যাট সিলেক্ট করুন।');
        const data = await this.postAction('push_to_crm', { stage: stage || 'hot_followup' });
        alert(data.success ? `সাফল্য! ${data.message}` : (data.message || 'সিআরএম-এ পুশ করা সম্ভব হয়নি।'));
    },

    async seedDemo() {
        await fetch('api_inbox.php?action=seed_demo');
        this.loadConversations();
    },

    async triggerLiveSync() {
        const btn = document.getElementById('btnLiveSync');
        if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-emerald-400"></i> <span>সিঙ্ক হচ্ছে...</span>';
        try {
            const res = await fetch('api_webhook_sync.php?action=sync_recent_messages');
            const data = await res.json();
            if (data.success) {
                await this.loadConversations();
                alert(data.message || 'সিঙ্ক সম্পন্ন হয়েছে!');
            }
        } catch (e) { console.error(e); }
        finally {
            if (btn) btn.innerHTML = '<i class="fa-solid fa-rotate text-emerald-400"></i> <span>লাইভ সিঙ্ক</span>';
        }
    },

    startPolling() {
        this.pollTimer = setInterval(() => {
            if (this.activeConvId) this.loadMessages(this.activeConvId);
            this.loadConversations();
        }, 5000);
    }
};

window.InboxDesk = InboxDesk;
document.addEventListener('DOMContentLoaded', () => InboxDesk.init());
