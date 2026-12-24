/**
 * Omnichannel Inbox Desk Actions & Sync Module
 * FAANG Modular Architecture - Safe Buffer 40-70 Lines
 */
var InboxDeskActions = {
    openSnoozeModal() {
        document.getElementById('modalSnooze')?.classList.remove('hidden');
    },

    async applySnooze(postActionFn, minutes, reason, reloadFn) {
        if (typeof postActionFn === 'function') {
            await postActionFn('snooze', { minutes, reason });
        }
        document.getElementById('modalSnooze')?.classList.add('hidden');
        if (typeof reloadFn === 'function') reloadFn();
    },

    async pushToCrm(postActionFn, activeConvId, stage) {
        if (!activeConvId) return alert('একটি চ্যাট সিলেক্ট করুন।');
        if (typeof postActionFn === 'function') {
            const data = await postActionFn('push_to_crm', { stage: stage || 'hot_followup' });
            alert(data.success ? `সাফল্য! ${data.message}` : (data.message || 'সিআরএম-এ পুশ করা সম্ভব হয়নি।'));
        }
    },

    async seedDemo(reloadFn) {
        await fetch('api_inbox.php?action=seed_demo');
        if (typeof reloadFn === 'function') reloadFn();
    },

    async triggerLiveSync(reloadFn) {
        const btn = document.getElementById('btnLiveSync');
        if (btn) btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-emerald-400"></i> <span>সিঙ্ক হচ্ছে...</span>';
        try {
            const res = await fetch('api_webhook_sync.php?action=sync_recent_messages');
            const data = await res.json();
            if (data.success) {
                if (typeof reloadFn === 'function') await reloadFn();
                alert(data.message || 'সিঙ্ক সম্পন্ন হয়েছে!');
            }
        } catch (e) {
            console.error(e);
        } finally {
            if (btn) btn.innerHTML = '<i class="fa-solid fa-rotate text-emerald-400"></i> <span>লাইভ সিঙ্ক</span>';
        }
    },

    bindEvents(desk) {
        document.querySelectorAll('.inbox-status-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.inbox-status-tab').forEach(t => t.classList.remove('bg-white', 'text-slate-900', 'shadow-xs', 'font-bold'));
                tab.classList.add('bg-white', 'text-slate-900', 'shadow-xs', 'font-bold');
                desk.activeStatus = tab.dataset.status;
                desk.loadConversations();
            });
        });

        document.querySelectorAll('.inbox-channel-pill').forEach(pill => {
            pill.addEventListener('click', () => {
                document.querySelectorAll('.inbox-channel-pill').forEach(p => p.classList.remove('bg-emerald-500', 'text-white'));
                pill.classList.add('bg-emerald-500', 'text-white');
                desk.activeChannel = pill.dataset.channel;
                desk.loadConversations();
            });
        });

        const searchInput = document.getElementById('inboxSearchInput');
        if (searchInput) {
            let debounce;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(debounce);
                debounce = setTimeout(() => {
                    desk.searchQuery = e.target.value.trim();
                    desk.loadConversations();
                }, 300);
            });
        }

        const msgForm = document.getElementById('inboxMsgForm');
        if (msgForm) {
            msgForm.addEventListener('submit', (e) => {
                e.preventDefault();
                desk.sendMessage();
            });
        }

        const msgInput = document.getElementById('inboxMsgInput');
        if (msgInput) {
            msgInput.addEventListener('input', () => {
                msgInput.style.height = 'auto';
                msgInput.style.height = Math.min(msgInput.scrollHeight, 120) + 'px';
            });
            msgInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    desk.sendMessage();
                }
            });
        }
    }
};
window.InboxDeskActions = InboxDeskActions;
