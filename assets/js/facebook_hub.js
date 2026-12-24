/**
 * facebook_hub.js - Client-Side Engine for Meta Business Suite Workspace
 * Strictly Rule 3 Compliant (< 180 lines safe buffer)
 * @version 3.391.0
 */

(function () {
    'use strict';
    let currentConvId = null, currentConvData = null, lastMsgSig = '', currentPageFilter = '';

    const $ = id => document.getElementById(id);
    const escapeHtml = str => (str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    const formatTime = str => str ? new Date(str).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
    const mobileMap = { workspaceId: 'fb-inbox-workspace', listId: 'inbox-col-list', chatId: 'inbox-col-chat', profileId: 'customer-side-panel' };

    window.setInboxMobileView = mode => window.FbInboxSyncHelper?.setMobileView(mobileMap, mode);
    window.filterThreads = q => window.FbInboxSyncHelper?.filterThreads('.thread-item', q);

    window.reloadThreads = async function (silent = false) {
        const listEl = $('inbox-threads-list');
        if (!listEl) return;
        try {
            const qs = currentPageFilter ? `&page_id=${encodeURIComponent(currentPageFilter)}` : '';
            const res = await fetch(`api_facebook.php?action=get_conversations${qs}`);
            const json = await res.json();
            if (json.ok && window.FbInboxSyncHelper) {
                listEl.innerHTML = window.FbInboxSyncHelper.renderThreadList(json.conversations || [], {
                    itemClass: 'thread-item', fnName: 'selectConversation', activeId: currentConvId
                });
                const q = $('thread-search')?.value;
                if (q) window.filterThreads(q);
            }
        } catch { if (!silent) console.warn('Thread reload failed'); }
    };

    window.filterInboxByPage = function (pageId) {
        currentPageFilter = pageId || '';
        window.reloadThreads(false);
    };

    window.switchFbTab = function (tabKey) {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabKey);
        window.history.pushState({}, '', url.toString());

        document.querySelectorAll('.tab-content-container > div').forEach(el => el.classList.add('hidden'));
        $('tab-panel-' + tabKey)?.classList.remove('hidden');

        document.querySelectorAll('#fb-hub-nav-tabs button').forEach(btn => {
            const isMatch = btn.getAttribute('onclick')?.includes("'" + tabKey + "'");
            btn.className = `py-2.5 px-3 inline-flex items-center gap-1.5 border-b-2 transition whitespace-nowrap shrink-0 ${isMatch ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'}`;
        });
    };

    window.selectConversation = async function (convId, data, userInitiated = false) {
        currentConvId = convId; currentConvData = data; lastMsgSig = '';
        document.querySelectorAll('.thread-item').forEach(el => {
            const isTarget = el.getAttribute('data-id') == convId;
            el.classList.toggle('bg-blue-50/60', isTarget); el.classList.toggle('border-l-4', isTarget); el.classList.toggle('border-blue-600', isTarget);
        });

        if (userInitiated && window.innerWidth < 1024) window.setInboxMobileView('chat');

        $('chat-customer-name').textContent = data.customer_name || 'Facebook User';
        $('chat-avatar').textContent = (data.customer_name || 'U').charAt(0);
        $('chat-subtitle').innerHTML = `<i class="fa-solid fa-circle text-[6px] text-emerald-500 mr-1"></i> ${escapeHtml(data.page_name || 'মেটা মেসেঞ্জার')}`;
        ['name', 'phone', 'address'].forEach(k => { const el = $('panel-customer-' + k); if (el) el.textContent = data['customer_' + k] || '—'; });

        const container = $('messages-container');
        container.innerHTML = '<div class="text-center text-gray-400 text-xs py-6"><i class="fa-solid fa-spinner fa-spin mr-1"></i> মেসেজ লোড হচ্ছে...</div>';
        await loadConvMessages(convId, false);
    };

    async function loadConvMessages(convId, silent) {
        const container = $('messages-container');
        if (!container || !convId) return;
        try {
            const res = await fetch(`api_facebook.php?action=get_messages&conversation_id=${convId}`);
            const json = await res.json();
            if (json.ok && json.messages) renderMessages(json.messages, silent);
            else if (!silent) container.innerHTML = '<div class="text-center text-gray-400 text-xs py-6">কোনো মেসেজ নেই।</div>';
        } catch { if (!silent) container.innerHTML = '<div class="text-center text-red-500 text-xs py-6">মেসেজ আনতে ব্যর্থ।</div>'; }
    }

    function renderMessages(messages, silent = false) {
        const container = $('messages-container');
        const sig = messages.length ? `${messages.length}:${messages[messages.length - 1].id || ''}:${messages[messages.length - 1].created_at || ''}` : '0';
        if (silent && sig === lastMsgSig) return;
        const wasBottom = (container.scrollHeight - container.scrollTop - container.clientHeight) < 80;
        lastMsgSig = sig;
        if (!messages.length) { container.innerHTML = '<div class="text-center text-gray-400 text-xs py-6">কোনো পূর্বের মেসেজ পাওয়া যায়নি।</div>'; return; }
        container.innerHTML = messages.map(m => {
            const isOut = m.direction === 'outbound';
            const attHtml = window.FbMediaHelper ? window.FbMediaHelper.renderAttachments(m.attachments) : '';
            const rawBody = (m.body || '').trim();
            const showBody = !(attHtml && (rawBody === '' || rawBody === '[মিডিয়া অ্যাটাচমেন্ট]' || rawBody === '[মিডিয়া অ্যাটাচমেন্ট]'));
            return `<div class="flex flex-col ${isOut ? 'items-end' : 'items-start'}"><div class="max-w-[75%] p-3 rounded-2xl text-xs ${isOut ? 'bg-blue-600 text-white rounded-br-xs' : 'bg-white text-gray-800 border border-gray-200 rounded-bl-xs shadow-xs'}">${showBody ? escapeHtml(m.body || '') : ''}${attHtml}</div><span class="text-[9px] text-gray-400 mt-1 px-1">${m.sender_type === 'ai' ? '🤖 AI • ' : ''}${formatTime(m.created_at)}</span></div>`;
        }).join('');
        if (!silent || wasBottom) container.scrollTop = container.scrollHeight;
    }

    window.sendInboxMediaFile = function (input, kind) {
        const file = input?.files?.[0];
        if (!file) return;
        input.value = '';
        window.FbMediaHelper?.sendFile(file, kind, {
            convId: currentConvId,
            pageId: currentConvData?.page_id || 1,
            containerId: 'messages-container'
        });
    };

    window.toggleInboxVoiceRecord = function () {
        window.FbMediaHelper?.toggleVoiceRecord({
            btnId: 'btn-voice-rec',
            labelId: 'btn-voice-rec-label',
            audioInputId: 'inbox-audio-input',
            getContext: () => ({ convId: currentConvId, pageId: currentConvData?.page_id || 1, containerId: 'messages-container' })
        });
    };

    window.sendMessage = async function (e) {
        if (e) e.preventDefault();
        const input = $('message-input'), text = input.value.trim();
        if (!text || !currentConvId) return;

        const container = $('messages-container'), optimistic = document.createElement('div');
        optimistic.className = 'flex flex-col items-end';
        optimistic.innerHTML = `<div class="max-w-[75%] p-3 rounded-2xl text-xs bg-blue-600 text-white rounded-br-xs opacity-75">${escapeHtml(text)}</div><span class="text-[9px] text-gray-400 mt-1 px-1">পাঠানো হচ্ছে...</span>`;
        container.appendChild(optimistic); container.scrollTop = container.scrollHeight;
        input.value = '';

        try {
            const fd = new FormData();
            fd.append('conversation_id', currentConvId); fd.append('page_id', currentConvData?.page_id || 1); fd.append('body', text);
            const res = await fetch('api_facebook.php?action=send_message', { method: 'POST', body: fd });
            const json = await res.json(), s = optimistic.querySelector('span');
            if (json.ok) s.textContent = 'সবেমাত্র পাঠানো হয়েছে ✓';
            else { s.textContent = 'ব্যর্থ ✕ ' + (json.error || ''); s.classList.add('text-red-500'); }
        } catch { optimistic.querySelector('span').textContent = 'নেটওয়ার্ক ত্রুটি ✕'; }
    };

    window.insertQuickReply = function (text) {
        if (!text) return;
        const input = $('message-input'); input.value = (input.value ? input.value + '\n' : '') + text; input.focus();
    };

    window.generateAiDraftReply = function () {
        const activeId = currentConvId || Number(document.querySelector('.thread-item.border-blue-600')?.dataset.id || 0);
        if (!window.FbInboxSyncHelper || typeof window.FbInboxSyncHelper.draftAiReply !== 'function') {
            return alert('AI ড্রাফট হেল্পার লোড হয়নি। অনুগ্রহ করে পেজটি রিফ্রেশ দিন।');
        }
        window.FbInboxSyncHelper.draftAiReply({
            convId: activeId,
            pageId: currentConvData?.page_id || 1,
            msgContainerId: 'messages-container',
            inputId: 'message-input',
            btn: $('btn-ai-draft-reply')
        });
    };

    window.openOrderModalFromChat = function () {
        if (!currentConvData) return alert('প্রথমে একটি কাস্টমার চ্যাট সিলেক্ট করুন।');
        $('order-conv-id').value = currentConvId;
        $('order-name').value = currentConvData.customer_name || '';
        $('order-phone').value = currentConvData.customer_phone || '';
        $('order-address').value = currentConvData.customer_address || '';
        window.recalcOrderTotal();
        $('fb-order-modal')?.classList.remove('hidden');
    };

    window.closeOrderModal = () => $('fb-order-modal')?.classList.add('hidden');

    window.aiAutofillOrder = async function () {
        const btn = $('btn-ai-autofill');
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> AI চ্যাট বিশ্লেষণ করছে...'; btn.disabled = true;
        try {
            const msgs = Array.from(document.querySelectorAll('#messages-container div')).map(el => el.textContent.trim()).join('\n');
            const fd = new FormData(); fd.append('chat_history', msgs || (currentConvData?.customer_name || ''));
            const res = await fetch('api_facebook.php?action=extract_order', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok && json.draft) {
                ['name', 'phone', 'address', 'city'].forEach(k => { if (json.draft[k]) $('order-' + k).value = json.draft[k]; });
                window.recalcOrderShipping();
                alert('✓ AI চ্যাট থেকে কাস্টমারের তথ্য পূরণ করেছে! অনুগ্রহ করে যাচাই করুন।');
            } else alert('তথ্য বের করা সম্ভব হয়নি। ম্যানুয়ালি লিখুন।');
        } catch { alert('AI সার্ভার এরর।'); }
        finally {
            btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles text-purple-600 mr-1"></i> AI দিয়ে চ্যাট হিস্ট্রি থেকে কাস্টমার তথ্য পূরণ করুন';
            btn.disabled = false;
        }
    };

    window.recalcOrderShipping = function () {
        $('order-shipping').value = $('order-city').value.includes('ঢাকা') ? 70 : 130;
        window.recalcOrderTotal();
    };

    window.recalcOrderTotal = function () {
        const p = parseFloat($('order-price').value) || 0, q = parseInt($('order-qty').value) || 1, s = parseFloat($('order-shipping').value) || 0;
        $('order-total-banner').textContent = '৳' + ((p * q) + s).toLocaleString();
    };

    window.onOrderProductChange = function (sel) {
        const opt = sel.options[sel.selectedIndex];
        if (opt?.dataset.price) { $('order-price').value = opt.dataset.price; window.recalcOrderTotal(); }
    };

    window.submitChatOrder = async function (e) {
        e.preventDefault();
        const form = e.target, btn = $('btn-submit-chat-order');
        btn.textContent = 'অর্ডার প্রসেস হচ্ছে...'; btn.disabled = true;
        try {
            const res = await fetch('api_facebook.php?action=create_order_from_chat', { method: 'POST', body: new FormData(form) });
            const json = await res.json();
            if (json.ok) { alert('✓ ' + json.message); window.closeOrderModal(); $('fb-inbox-chime')?.play().catch(() => {}); }
            else alert('ত্রুটি: ' + (json.error || 'অর্ডার হয়নি।'));
        } catch { alert('সার্ভার যোগাযোগে ব্যর্থতা।'); }
        finally { btn.textContent = 'অর্ডার কনফার্ম করুন'; btn.disabled = false; }
    };

    window.generateAiCopy = async function (e) {
        e.preventDefault();
        const btn = $('btn-gen-copy');
        btn.textContent = 'AI তৈরি করছে...'; btn.disabled = true;
        try {
            const fd = new FormData();
            ['ai-prod-name', 'ai-prod-price', 'ai-prod-offer'].forEach((id, idx) => fd.append(['product', 'price', 'offer'][idx], $(id).value));
            const res = await fetch('api_facebook.php?action=generate_ai_copy', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok && json.copy) { $('post-caption-input').value = json.copy; $('ai-copy-modal')?.classList.add('hidden'); alert('✓ AI সেলস পোস্ট তৈরি হয়েছে!'); }
        } catch { alert('AI তৈরিতে ত্রুটি।'); }
        finally { btn.textContent = 'কপি তৈরি করুন'; btn.disabled = false; }
    };

    window.fetchMetaPages = async function () {
        const token = $('fb-user-token-input').value.trim();
        if (!token) return alert('User Access Token দিন।');
        const btn = $('btn-fetch-pages');
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> খোঁজা হচ্ছে...'; btn.disabled = true;
        try {
            const fd = new FormData(); fd.append('user_token', token);
            const res = await fetch('api_facebook.php?action=fetch_meta_pages', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok && json.pages) {
                $('discovered-pages-box')?.classList.remove('hidden');
                $('discovered-pages-list').innerHTML = json.pages.map(p => `<div class="p-3 bg-gray-50 rounded-lg border border-gray-200 flex items-center justify-between"><div><div class="font-bold text-gray-900">${escapeHtml(p.name)}</div><div class="text-[10px] text-gray-400">ID: ${p.fb_page_id}</div></div><button type="button" onclick='window.connectDiscoveredPage(${JSON.stringify(p)})' class="px-3 py-1 bg-emerald-600 text-white rounded text-xs font-bold">কানেক্ট</button></div>`).join('');
            } else alert('ত্রুটি: ' + (json.error || 'পেজ পাওয়া যায়নি।'));
        } catch { alert('সার্ভার যোগাযোগ ব্যর্থ।'); }
        finally { btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-down mr-1"></i> পেজ খুঁজুন'; btn.disabled = false; }
    };

    window.connectDiscoveredPage = async function (p) {
        const fd = new FormData();
        ['fb_page_id', 'name', 'category', 'access_token', 'picture_url'].forEach(k => fd.append(k, p[k] || ''));
        const res = await fetch('api_facebook.php?action=connect_page', { method: 'POST', body: fd });
        const json = await res.json();
        if (json.ok) { alert('✓ ' + json.message); window.location.reload(); }
        else alert('ব্যর্থ: ' + json.error);
    };

    function initFbHub() {
        if (window.__fbHubPollTimer) { clearInterval(window.__fbHubPollTimer); window.__fbHubPollTimer = null; }
        const first = document.querySelector('.thread-item');
        if (first && first.dataset.convJson) {
            try { window.selectConversation(Number(first.dataset.id), JSON.parse(first.dataset.convJson), false); } catch {}
        } else if (first) {
            first.click();
        }
        window.__fbHubPollTimer = window.FbInboxSyncHelper?.startLivePoll(
            () => !$('tab-panel-inbox')?.classList.contains('hidden'),
            async () => {
                await window.reloadThreads(true);
                if (currentConvId) await loadConvMessages(currentConvId, true);
            },
            10000
        );
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFbHub);
    } else {
        initFbHub();
    }
})();
