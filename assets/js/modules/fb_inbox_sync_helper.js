/**
 * fb_inbox_sync_helper.js - Shared Mobile Navigation, Thread Filter & Live Inbox Poller
 * DRY helper shared by Admin Facebook Hub and Employee Facebook Portal (< 120 lines).
 */
(() => {
    'use strict';
    const esc = str => (str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    const fmtTime = str => {
        if (!str) return '';
        const d = new Date(str.replace(' ', 'T'));
        return isNaN(d) ? '' : d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    };

    function setMobileView({ workspaceId, listId, chatId, profileId }, mode) {
        const ws = document.getElementById(workspaceId);
        const cols = {
            list: document.getElementById(listId),
            chat: document.getElementById(chatId),
            profile: document.getElementById(profileId)
        };
        if (ws) ws.dataset.mobileView = mode;
        const inChat = (mode === 'chat' || mode === 'profile');
        document.documentElement.setAttribute('data-inbox-chat', inChat ? 'true' : 'false');
        const overlayCls = ['fixed', 'inset-0', 'z-50', 'h-[100dvh]', 'lg:static', 'lg:inset-auto', 'lg:z-auto', 'lg:h-auto'];
        Object.entries(cols).forEach(([k, el]) => {
            if (!el) return;
            const isOverlay = (k === 'chat' || k === 'profile') && mode === k;
            if (k === mode) {
                el.classList.remove('hidden');
                el.classList.add('flex');
                if (isOverlay) overlayCls.forEach(c => el.classList.add(c));
                else overlayCls.forEach(c => el.classList.remove(c));
            } else {
                el.classList.add('hidden');
                el.classList.remove('flex');
                overlayCls.forEach(c => el.classList.remove(c));
            }
        });
        window.dispatchEvent(new CustomEvent('kb:mobile_inbox_view', { detail: { mode } }));
        window.dispatchEvent(new Event('scroll'));
    }

    function filterThreads(selector, query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll(selector).forEach(el => {
            const hay = ((el.dataset.name || '') + ' ' + (el.dataset.page || '')).toLowerCase();
            el.style.display = hay.includes(q) ? 'flex' : 'none';
        });
    }

    function renderThreadList(conversations, { itemClass, fnName, activeId }) {
        if (!Array.isArray(conversations) || !conversations.length) {
            return '<div class="p-8 text-center text-gray-400 text-xs"><i class="fa-regular fa-comments text-3xl mb-2 text-gray-300 block"></i>কোনো সক্রিয় কথোপকথন পাওয়া যায়নি।</div>';
        }
        return conversations.map(c => {
            const id = Number(c.id || 0);
            const activeCls = id === Number(activeId) ? 'bg-blue-50/60 border-l-4 border-blue-600' : '';
            const custName = esc(c.customer_name || 'Facebook User');
            const initial = esc((c.customer_name || 'C').slice(0, 1));
            const preview = esc(c.last_message_preview || 'কোনো মেসেজ নেই');
            const pageName = esc(c.page_name || '');
            const unread = Number(c.unread_count || 0);
            const badge = unread > 0 ? `<span class="text-[9px] px-1.5 py-0.2 bg-blue-600 text-white rounded-full font-bold">${unread}</span>` : '';
            return `<div onclick='window.${fnName}(${id}, JSON.parse(this.dataset.convJson), true)' class="p-3 hover:bg-white cursor-pointer transition flex items-start gap-2.5 ${itemClass} ${activeCls}" data-id="${id}" data-conv-json="${esc(JSON.stringify(c))}" data-name="${esc((c.customer_name || '').toLowerCase())}" data-page="${esc((c.page_name || '').toLowerCase())}">
                <div class="w-9 h-9 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs flex-shrink-0 shadow-sm">${initial}</div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-0.5">
                        <span class="text-xs font-bold text-gray-900 truncate">${custName}</span>
                        <span class="text-[10px] text-gray-400">${fmtTime(c.last_message_at)}</span>
                    </div>
                    <p class="text-[11px] text-gray-500 truncate">${preview}</p>
                    <div class="flex items-center gap-1.5 mt-1">
                        <span class="text-[9px] px-1.5 py-0.2 bg-gray-200 text-gray-700 rounded font-medium">${pageName}</span>${badge}
                    </div>
                </div>
            </div>`;
        }).join('');
    }

    function startLivePoll(isVisibleFn, tickFn, intervalMs = 10000) {
        let busy = false;
        return setInterval(async () => {
            if (busy || document.hidden || !isVisibleFn()) return;
            if (typeof navigator !== 'undefined' && navigator.onLine === false) return;
            busy = true;
            try { await tickFn(); } catch {} finally { busy = false; }
        }, intervalMs);
    }

    async function draftAiReply({ convId, pageId, msgContainerId, inputId, btn }) {
        if (!convId) return alert('প্রথমে একটি কাস্টমার চ্যাট সিলেক্ট করুন।');
        const input = document.getElementById(inputId);
        const container = document.getElementById(msgContainerId);
        const msgs = container ? Array.from(container.querySelectorAll('.items-start div')).map(el => el.textContent.trim()).filter(Boolean) : [];
        const customerMsg = msgs.length ? msgs[msgs.length - 1] : 'দাম কত?';
        const oldHtml = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> তৈরি হচ্ছে...'; }
        try {
            const fd = new FormData();
            fd.append('page_id', pageId || 1);
            fd.append('message', customerMsg);
            const res = await fetch('api_facebook.php?action=generate_ai_reply', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok && json.reply && input) {
                input.value = json.reply;
                input.focus();
            } else {
                alert(json.error || 'AI উত্তর তৈরি করতে পারেনি।');
            }
        } catch {
            alert('AI সার্ভার সংযোগে ত্রুটি।');
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = oldHtml; }
        }
    }

    window.FbInboxSyncHelper = { setMobileView, filterThreads, renderThreadList, startLivePoll, draftAiReply };
})();
