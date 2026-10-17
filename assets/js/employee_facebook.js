/**
 * employee_facebook.js - Employee Facebook Operations Client Engine
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * @version 3.391.0
 */
(() => {
    'use strict';
    let currentConvId = null, currentConvData = null;
    const $ = id => document.getElementById(id);
    const escapeHtml = str => (str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    const formatTime = str => str ? new Date(str).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';

    window.selectEmpConversation = async function (convId, convData) {
        currentConvId = convId; currentConvData = convData;
        document.querySelectorAll('.emp-thread-item').forEach(el => {
            const isTarget = parseInt(el.dataset.id, 10) === convId;
            el.classList.toggle('bg-blue-50/60', isTarget); el.classList.toggle('border-l-4', isTarget); el.classList.toggle('border-blue-600', isTarget);
        });

        $('emp-chat-customer-name').textContent = convData.customer_name || 'Facebook User';
        $('emp-chat-subtitle').textContent = convData.page_name ? `পেজ: ${convData.page_name}` : 'মেটা মেসেঞ্জার';
        ['name', 'phone', 'address'].forEach(k => { const el = $('emp-panel-customer-' + k); if (el) el.textContent = convData['customer_' + k] || (k === 'name' ? 'Facebook User' : '—'); });

        const container = $('emp-messages-container');
        container.innerHTML = '<div class="text-center text-gray-400 text-xs py-6"><i class="fa-solid fa-spinner fa-spin mr-1"></i> মেসেজ লোড হচ্ছে...</div>';
        try {
            const res = await fetch(`api_facebook.php?action=get_messages&conversation_id=${convId}`);
            const json = await res.json();
            if (json.ok) renderEmpMessages(json.messages || []);
            else container.innerHTML = `<div class="text-center text-red-500 text-xs py-6">${escapeHtml(json.error || 'মেসেজ লোড ব্যর্থ')}</div>`;
        } catch { container.innerHTML = '<div class="text-center text-red-500 text-xs py-6">নেটওয়ার্ক ত্রুটি!</div>'; }
    };

    window.filterEmpThreads = function (query) {
        const q = (query || '').toLowerCase().trim();
        document.querySelectorAll('.emp-thread-item').forEach(el => {
            el.style.display = (el.dataset.name || '').toLowerCase().includes(q) ? 'flex' : 'none';
        });
    };

    function renderEmpMessages(messages) {
        const container = $('emp-messages-container');
        if (!messages.length) { container.innerHTML = '<div class="text-center text-gray-400 text-xs py-6">কোনো মেসেজ নেই।</div>'; return; }
        container.innerHTML = messages.map(m => {
            const isOut = m.direction === 'outbound';
            return `<div class="flex flex-col ${isOut ? 'items-end' : 'items-start'}"><div class="max-w-[75%] p-3 rounded-2xl text-xs ${isOut ? 'bg-blue-600 text-white rounded-br-xs' : 'bg-white text-gray-800 border border-gray-200 rounded-bl-xs shadow-xs'}">${escapeHtml(m.body || '')}</div><span class="text-[9px] text-gray-400 mt-1 px-1">${m.sender_type === 'ai' ? '🤖 AI • ' : ''}${formatTime(m.created_at)}</span></div>`;
        }).join('');
        container.scrollTop = container.scrollHeight;
    }

    window.sendEmpMessage = async function (e) {
        if (e) e.preventDefault();
        const input = $('emp-message-input'), text = input.value.trim();
        if (!text || !currentConvId) return;

        const container = $('emp-messages-container'), optimistic = document.createElement('div');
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

    window.createEmpPost = async function (form) {
        const btn = form.querySelector('button[type="submit"]'), oldHtml = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> পাবলিশ হচ্ছে...'; }
        try {
            const res = await fetch('api_facebook.php?action=create_post', { method: 'POST', body: new FormData(form) });
            const json = await res.json();
            if (json.ok) { alert('✓ ' + json.message); window.location.reload(); }
            else alert('ব্যর্থ: ' + (json.error || 'পোস্ট করা সম্ভব হয়নি'));
        } catch { alert('নেটওয়ার্ক ত্রুটি!'); }
        finally { if (btn) { btn.disabled = false; btn.innerHTML = oldHtml; } }
    };

    window.replyEmpComment = async function (commentId, pageId, inputId) {
        const input = $(inputId), text = input ? input.value.trim() : '';
        if (!text) return alert('উত্তরের টেক্সট লিখুন।');
        try {
            const fd = new FormData();
            fd.append('comment_id', commentId); fd.append('page_id', pageId); fd.append('reply_text', text);
            const res = await fetch('api_facebook.php?action=reply_comment', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok) { alert('✓ ' + json.message); window.location.reload(); }
            else alert('ব্যর্থ: ' + (json.error || 'রিপ্লাই দেওয়া যায়নি'));
        } catch { alert('নেটওয়ার্ক ত্রুটি!'); }
    };

    window.insertEmpQuickReply = function (text) {
        if (!text) return;
        const input = $('emp-message-input'); input.value = (input.value ? input.value + '\n' : '') + text; input.focus();
    };

    window.openEmpOrderModal = function () {
        if (!currentConvData) return alert('প্রথমে একটি চ্যাট সিলেক্ট করুন।');
        $('order-conv-id').value = currentConvId;
        $('order-name').value = currentConvData.customer_name || '';
        $('order-phone').value = currentConvData.customer_phone || '';
        $('order-address').value = currentConvData.customer_address || '';
        $('fb-order-modal')?.classList.remove('hidden');
    };

    window.closeOrderModal = () => $('fb-order-modal')?.classList.add('hidden');

    window.aiAutofillOrder = async function () {
        const btn = $('btn-ai-autofill');
        btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> চ্যাট হিস্ট্রি পড়া হচ্ছে...';
        try {
            const history = Array.from(document.querySelectorAll('#emp-messages-container div')).map(el => el.textContent.trim()).join('\n');
            const fd = new FormData(); fd.append('chat_history', history);
            const res = await fetch('api_facebook.php?action=extract_order', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok && json.draft) {
                ['name', 'phone', 'address'].forEach(k => { if (json.draft[k]) $('order-' + k).value = json.draft[k]; });
            }
        } catch { alert('তথ্য অটোফিল ব্যর্থ'); }
        finally { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles mr-1"></i> AI দিয়ে চ্যাট হিস্ট্রি পূরণ'; }
    };

    window.submitChatOrder = async function (e) {
        e.preventDefault();
        const form = e.target, btn = form.querySelector('button[type="submit"]');
        btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> অর্ডার তৈরি হচ্ছে...';
        try {
            const res = await fetch('api_facebook.php?action=create_order_from_chat', { method: 'POST', body: new FormData(form) });
            const json = await res.json();
            if (json.ok) { alert(`✓ অভিনন্দন! অর্ডার #${json.order_id} সফলভাবে তৈরি হয়েছে!`); window.closeOrderModal(); }
            else alert('ত্রুটি: ' + (json.error || 'অর্ডার তৈরি ব্যর্থ'));
        } catch { alert('নেটওয়ার্ক সমস্যা!'); }
        finally { btn.disabled = false; btn.innerHTML = 'অর্ডার কনফার্ম করুন'; }
    };

    document.addEventListener('DOMContentLoaded', () => { document.querySelector('.emp-thread-item')?.click(); });
})();
