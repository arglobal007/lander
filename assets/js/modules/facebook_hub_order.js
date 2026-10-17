/**
 * facebook_hub_order.js - 1-Click Chat Order Creation & AI Autofill Engine
 * Modularized Sub-Service for facebook_hub (< 120 lines, Global Rule 3).
 */

(function () {
    const $ = id => document.getElementById(id);

    window.openOrderModalFromChat = function () {
        const state = window.getFbChatState ? window.getFbChatState() : {};
        if (!state.convData) return alert('প্রথমে একটি কাস্টমার চ্যাট সিলেক্ট করুন।');
        $('order-conv-id').value = state.convId;
        $('order-name').value = state.convData.customer_name || '';
        $('order-phone').value = state.convData.customer_phone || '';
        $('order-address').value = state.convData.customer_address || '';
        window.recalcOrderTotal();
        $('fb-order-modal').classList.remove('hidden');
    };

    window.closeOrderModal = function () {
        $('fb-order-modal').classList.add('hidden');
    };

    window.aiAutofillOrder = async function () {
        const state = window.getFbChatState ? window.getFbChatState() : {};
        const btn = $('btn-ai-autofill');
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> AI চ্যাট বিশ্লেষণ করছে...';
        btn.disabled = true;
        try {
            const msgs = Array.from(document.querySelectorAll('#messages-container div')).map(el => el.textContent.trim()).join('\n');
            const fd = new FormData();
            fd.append('chat_history', msgs || (state.convData?.customer_name || ''));

            const res = await fetch('api_facebook.php?action=extract_order', { method: 'POST', body: fd });
            const json = await res.json();
            if (json.ok && json.draft) {
                if (json.draft.name) $('order-name').value = json.draft.name;
                if (json.draft.phone) $('order-phone').value = json.draft.phone;
                if (json.draft.address) $('order-address').value = json.draft.address;
                if (json.draft.city) $('order-city').value = json.draft.city;
                window.recalcOrderShipping();
                alert('✓ AI চ্যাট থেকে কাস্টমারের তথ্য পূরণ করেছে! অনুগ্রহ করে যাচাই করুন।');
            } else {
                alert('তথ্য বের করা সম্ভব হয়নি। ম্যানুয়ালি লিখুন।');
            }
        } catch (e) {
            alert('AI সার্ভার এরর।');
        } finally {
            btn.innerHTML = '<i class="fa-solid fa-wand-magic-sparkles text-purple-600 mr-1"></i> AI দিয়ে চ্যাট হিস্ট্রি থেকে কাস্টমার তথ্য পূরণ করুন';
            btn.disabled = false;
        }
    };

    window.recalcOrderShipping = function () {
        $('order-shipping').value = $('order-city').value.includes('ঢাকা') ? 70 : 130;
        window.recalcOrderTotal();
    };

    window.recalcOrderTotal = function () {
        const p = parseFloat($('order-price').value) || 0;
        const q = parseInt($('order-qty').value) || 1;
        const s = parseFloat($('order-shipping').value) || 0;
        $('order-total-banner').textContent = '৳' + ((p * q) + s).toLocaleString();
    };

    window.onOrderProductChange = function (sel) {
        const opt = sel.options[sel.selectedIndex];
        if (opt?.dataset.price) {
            $('order-price').value = opt.dataset.price;
            window.recalcOrderTotal();
        }
    };

    window.submitChatOrder = async function (e) {
        e.preventDefault();
        const form = e.target, btn = $('btn-submit-chat-order');
        btn.textContent = 'অর্ডার প্রসেস হচ্ছে...';
        btn.disabled = true;
        try {
            const res = await fetch('api_facebook.php?action=create_order_from_chat', { method: 'POST', body: new FormData(form) });
            const json = await res.json();
            if (json.ok) {
                alert('✓ ' + json.message);
                window.closeOrderModal();
                $('fb-inbox-chime')?.play().catch(() => {});
            } else {
                alert('ত্রুটি: ' + (json.error || 'অর্ডার হয়নি।'));
            }
        } catch (err) {
            alert('সার্ভার যোগাযোগে ব্যর্থতা।');
        } finally {
            btn.textContent = 'অর্ডার কনফার্ম করুন';
            btn.disabled = false;
        }
    };
})();
