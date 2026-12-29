/**
 * KhajuraBazar Omnichannel Social Inbox Desk (AiPraktor-Grade Client Engine)
 * Fast 3-Column Responsive Triage, Instant Messaging & Customer 360 Dossier
 * 
 * Strict Line Limit: < 220 lines (FAANG Modular standard)
 * @version 3.376.0
 */

var InboxDesk = {
    activeConvId: null,
    activeStatus: 'open',
    activeChannel: 'all',
    searchQuery: '',
    mobileView: 'list',
    pollTimer: null,
    lastGraphSyncAt: 0,
    isSyncing: false,
    _lastListSig: '',
    _lastMsgSig: '',

    init() {
        if (this.pollTimer) { clearInterval(this.pollTimer); this.pollTimer = null; }
        this.bindEvents();
        if (window.PRELOADED_INBOX_DATA && Array.isArray(window.PRELOADED_INBOX_DATA.conversations) && window.PRELOADED_INBOX_DATA.conversations.length > 0) {
            const list = window.PRELOADED_INBOX_DATA.conversations;
            const container = document.getElementById('inboxListContainer');
            const countBadge = document.getElementById('inboxCountBadge');
            if (countBadge) countBadge.innerText = list.length;
            this.activeConvId = window.PRELOADED_INBOX_DATA.active_conv_id || list[0].id;
            if (container) container.innerHTML = InboxUI.renderConversations(list, this.activeConvId);

            if (window.PRELOADED_INBOX_DATA.dossier && window.PRELOADED_INBOX_DATA.messages) {
                this.activeDossier = window.PRELOADED_INBOX_DATA.dossier || {};
                const stream = document.getElementById('inboxMessageStream');
                const header = document.getElementById('inboxActiveHeader');
                const dossierContainer = document.getElementById('inboxDossierContainer');

                if (header) header.innerHTML = InboxUI.renderHeader(window.PRELOADED_INBOX_DATA.dossier?.conversation || {});
                if (stream) {
                    stream.innerHTML = InboxUI.renderMessages(window.PRELOADED_INBOX_DATA.messages || []);
                    stream.scrollTop = stream.scrollHeight;
                }
                if (dossierContainer) dossierContainer.innerHTML = InboxUI.renderDossier(window.PRELOADED_INBOX_DATA.dossier || {});
                if (typeof window.InboxCopilot?.onConversationLoaded === 'function') {
                    window.InboxCopilot.onConversationLoaded(this.activeConvId, window.PRELOADED_INBOX_DATA.dossier?.conversation || {}, window.PRELOADED_INBOX_DATA.messages || []);
                }
            } else {
                this.selectConversation(this.activeConvId);
            }
        } else {
            this.loadConversations();
        }
        this.backgroundAutoSync();
        this.startPolling();
        document.addEventListener('visibilitychange', () => { if (!document.hidden) { this.backgroundAutoSync(); this.loadConversations(); } });
    },

    bindEvents() {
        if (window.InboxDeskActions) {
            InboxDeskActions.bindEvents(this);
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
                const sig = list.map(c => `${c.id}:${c.last_message_at}:${c.unread_count}:${c.last_sender_type || ''}:${this.activeConvId}`).join('|');
                if (sig === this._lastListSig) return;
                this._lastListSig = sig;
                const container = document.getElementById('inboxListContainer');
                const countBadge = document.getElementById('inboxCountBadge');
                if (countBadge && this.activeStatus === 'open' && !this.searchQuery && this.activeChannel === 'all') {
                    countBadge.innerText = list.length;
                }
                if (container) container.innerHTML = InboxUI.renderConversations(list, this.activeConvId);
                if (!this.activeConvId && list.length > 0) this.selectConversation(list[0].id);
            }
        } catch (e) { console.error('Failed to load conversations', e); }
    },

    setMobileView(view) {
        this.mobileView = view;
        const listEl = document.getElementById('inboxColList');
        const chatEl = document.getElementById('inboxColChat');
        const dossierEl = document.getElementById('inboxColDossier');
        const bannerEl = document.getElementById('inboxPageBanner');
        if (listEl) {
            listEl.classList.toggle('hidden', view !== 'list');
            listEl.classList.toggle('flex', view === 'list');
            listEl.classList.add('lg:flex');
        }
        if (chatEl) {
            chatEl.classList.toggle('hidden', view !== 'chat');
            chatEl.classList.toggle('flex', view === 'chat');
            chatEl.classList.add('lg:flex');
        }
        if (dossierEl) {
            dossierEl.classList.toggle('hidden', view !== 'dossier');
            dossierEl.classList.toggle('block', view === 'dossier');
            dossierEl.classList.add('lg:block');
        }
        if (bannerEl) bannerEl.classList.toggle('hidden', view !== 'list');
        const map = { list: 'mobTabList', chat: 'mobTabChat', dossier: 'mobTabDossier' };
        Object.entries(map).forEach(([k, id]) => {
            const btn = document.getElementById(id), active = k === view;
            if (!btn) return;
            btn.classList.toggle('bg-white', active); btn.classList.toggle('text-slate-900', active); btn.classList.toggle('shadow-xs', active); btn.classList.toggle('text-slate-600', !active);
        });
        const wsEl = document.getElementById('inboxWorkspace');
        if (window.innerWidth < 1024) {
            const inChatPane = (view === 'chat' || view === 'dossier');
            document.documentElement.setAttribute('data-inbox-chat', inChatPane ? 'true' : 'false');
            if (wsEl) {
                if (window.innerWidth >= 768) {
                    wsEl.style.height = inChatPane ? 'calc(100vh - 125px)' : 'calc(100vh - 175px)';
                } else {
                    wsEl.style.height = inChatPane ? 'calc(100vh - 82px)' : 'calc(100vh - 150px)';
                }
            }
            window.scrollTo({ top: 0, behavior: 'instant' });
        } else {
            document.documentElement.removeAttribute('data-inbox-chat');
            if (wsEl) wsEl.style.height = '';
        }
        if (view === 'chat') {
            const stream = document.getElementById('inboxMessageStream');
            if (stream) setTimeout(() => { stream.scrollTop = stream.scrollHeight; }, 30);
        }
    },

    async selectConversation(id) {
        this.activeConvId = id;
        document.querySelectorAll('#inboxListContainer > div').forEach(el => el.classList.remove('bg-amber-50/70', 'border-l-4', 'border-l-amber-500'));
        this.setMobileView('chat');
        this.loadMessages(id);
        if (window.InboxCopilot?.activeSidebarTab === 'copilot') window.InboxCopilot.loadCopilotPanel();
    },

    async loadMessages(id) {
        try {
            const res = await fetch(`api_inbox.php?action=load_messages&conversation_id=${id}`);
            const data = await res.json();
            if (data.success) {
                const msgs = data.messages || [];
                const mSig = `${id}:${msgs.length}:${msgs[msgs.length - 1]?.id || 0}`;
                if (mSig === this._lastMsgSig) return;
                this._lastMsgSig = mSig;
                this.activeDossier = data.dossier || {};
                const stream = document.getElementById('inboxMessageStream');
                const header = document.getElementById('inboxActiveHeader');
                const dossierContainer = document.getElementById('inboxDossierContainer');

                if (header) header.innerHTML = InboxUI.renderHeader(data.dossier?.conversation || {});
                if (stream) {
                    stream.innerHTML = InboxUI.renderMessages(msgs);
                    stream.scrollTop = stream.scrollHeight;
                }
                if (dossierContainer) dossierContainer.innerHTML = InboxUI.renderDossier(data.dossier || {});
                if (typeof window.InboxCopilot?.onConversationLoaded === 'function') {
                    window.InboxCopilot.onConversationLoaded(id, data.dossier?.conversation || {}, msgs);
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
        input.style.height = 'auto';

        await this.postAction('send_message', { message_text: text, sender_type: 'agent' });
        this.loadMessages(this.activeConvId);
        this.loadConversations();
    },

    insertQuick(text) {
        const input = document.getElementById('inboxMsgInput');
        if (!input) return;
        input.value = text;
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 120) + 'px';
        input.focus();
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
        const res = await this.postAction('save_note', { note });
        const badge = res && res.success !== false ? document.getElementById('teamNoteSavedBadge') : null;
        if (badge) { badge.classList.remove('hidden'); setTimeout(() => badge.classList.add('hidden'), 2000); }
    },
    openSnoozeModal() { if (window.InboxDeskActions) InboxDeskActions.openSnoozeModal(); },
    async applySnooze(minutes, reason) { if (window.InboxDeskActions) await InboxDeskActions.applySnooze(this.postAction.bind(this), minutes, reason, () => this.loadConversations()); },
    async pushToCrm(stage) { if (window.InboxDeskActions) await InboxDeskActions.pushToCrm(this.postAction.bind(this), this.activeConvId, stage); },
    async seedDemo() { if (window.InboxDeskActions) await InboxDeskActions.seedDemo(() => this.loadConversations()); },
    async triggerLiveSync() { if (window.InboxDeskActions) await InboxDeskActions.triggerLiveSync(() => this.loadConversations()); },

    async backgroundAutoSync() {
        if (this.isSyncing) return;
        this.isSyncing = true;
        this.lastGraphSyncAt = Date.now();
        try {
            const res = await fetch('api_webhook_sync.php?action=sync_recent_messages&auto_graph=1');
            const data = await res.json();
            if (data.success && ((data.synced_conversations || 0) > 0 || (data.new_messages || 0) > 0)) {
                await this.loadConversations();
                if (this.activeConvId) await this.loadMessages(this.activeConvId);
            }
        } catch (e) {
            console.warn('Background inbox sync skipped', e);
        } finally {
            this.isSyncing = false;
        }
    },

    startPolling() {
        this.pollTimer = setInterval(() => {
            if (document.hidden) return;
            if (Date.now() - this.lastGraphSyncAt >= 15000) {
                this.backgroundAutoSync();
            }
            if (this.activeConvId) this.loadMessages(this.activeConvId);
            this.loadConversations();
        }, 4000);
    }
};

window.InboxDesk = InboxDesk;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => InboxDesk.init());
} else {
    InboxDesk.init();
}
