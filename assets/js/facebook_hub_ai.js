/**
 * facebook_hub_ai.js - AI Controls & Employee Page Access Dispatcher
 * 
 * @version 3.373.0
 * Rule 3 Compliant: Modular architecture (< 220 lines safe buffer)
 */
(() => {
    async function apiPost(action, body) {
        const res = await fetch(`api_facebook.php?action=${action}`, { method: 'POST', body });
        return await res.json();
    }

    function escapeHtml(str) {
        return (str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }

    async function withBtn(btn, loadingHtml, fn) {
        if (!btn) return await fn();
        const oldHtml = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = loadingHtml;
        try { return await fn(); } finally { btn.disabled = false; btn.innerHTML = oldHtml; }
    }

    const handleRes = (json, successMsg, failMsg = 'অপারেশন ব্যর্থ হয়েছে') => {
        if (json.ok) { alert('✓ ' + (json.message || successMsg)); window.location.reload(); }
        else { alert('ব্যর্থ: ' + (json.error || failMsg)); }
    };

    window.savePageAiSettings = async function (form, pageId) {
        const btn = form.querySelector('button[type="submit"]');
        return withBtn(btn, '<i class="fa-solid fa-spinner fa-spin"></i> সেভ হচ্ছে...', async () => {
            try {
                const fd = new FormData(form);
                fd.append('page_id', pageId);
                const json = await apiPost('save_ai_settings', fd);
                alert(json.ok ? '✓ ' + (json.message || 'AI সেটিংস সফলভাবে সংরক্ষিত হয়েছে!') : 'ব্যর্থ: ' + (json.error || 'সেভ করা সম্ভব হয়নি'));
            } catch (e) { alert('নেটওয়ার্ক ত্রুটি!'); }
        });
    };

    window.quickToggleAi = async function (chk, pageId) {
        try {
            const fd = new FormData();
            fd.append('page_id', pageId);
            fd.append('mode', chk.checked ? 'on' : 'off');
            const json = await apiPost('toggle_ai_page', fd);
            if (!json.ok) { chk.checked = !chk.checked; alert('ব্যর্থ: ' + (json.error || 'মোড পরিবর্তন করা যায়নি')); }
        } catch (e) { chk.checked = !chk.checked; alert('নেটওয়ার্ক ত্রুটি!'); }
    };

    window.assignEmployeePage = async function (form) {
        const btn = document.getElementById('btn-assign-page');
        return withBtn(btn, '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেসিং...', async () => {
            try { handleRes(await apiPost('assign_page', new FormData(form)), 'পেজ অ্যাক্সেস দেওয়া হয়েছে'); }
            catch (e) { alert('নেটওয়ার্ক ত্রুটি!'); }
        });
    };

    window.removeEmployeeAssignment = async function (assignmentId) {
        if (!confirm('আপনি কি নিশ্চিত যে এই কর্মীর পেজ অ্যাক্সেস বাতিল করতে চান?')) return;
        try {
            const fd = new FormData();
            fd.append('assignment_id', assignmentId);
            handleRes(await apiPost('remove_assignment', fd), 'অ্যাক্সেস বাতিল করা হয়েছে');
        } catch (e) { alert('নেটওয়ার্ক ত্রুটি!'); }
    };

    window.testAiResponse = async function () {
        const input = document.getElementById('ai-test-query');
        const msg = input ? input.value.trim() : '';
        if (!msg) return alert('অনুগ্রহ করে কাস্টমারের কাল্পনিক মেসেজ লিখুন।');

        const pageSelect = document.getElementById('ai-sim-page-id');
        const pageId = pageSelect ? pageSelect.value : '';
        const resultBox = document.getElementById('ai-test-result');
        const btn = document.getElementById('btn-test-ai');
        if (resultBox) resultBox.innerHTML = '<div class="text-purple-600 font-bold py-4 flex items-center justify-center gap-2"><i class="fa-solid fa-robot fa-bounce"></i> AI Sales Agent অ্যানালাইসিস করছে...</div>';

        return withBtn(btn, '<i class="fa-solid fa-spinner fa-spin"></i> এআই রেসপন্স তৈরি হচ্ছে...', async () => {
            try {
                const fd = new FormData();
                fd.append('message', msg);
                fd.append('page_id', pageId);
                const json = await apiPost('generate_ai_reply', fd);
                if (json.ok && json.reply) {
                    let html = `<div class="p-2 bg-purple-50 text-purple-900 rounded-lg border border-purple-200 mb-2 font-bold flex items-center justify-between"><span class="flex items-center gap-1.5"><i class="fa-solid fa-wand-magic-sparkles text-purple-600"></i> এআই সেলস রেসপন্স:</span><span class="text-[10px] px-2 py-0.5 rounded bg-purple-200 text-purple-800">${escapeHtml(json.engine || 'AI Engine')}</span></div><div class="whitespace-pre-line text-gray-800 leading-relaxed bg-white p-3 rounded-lg border border-gray-200 mb-3">${escapeHtml(json.reply)}</div>`;

                    if (json.order) {
                        const o = json.order, isComp = !!o.is_complete;
                        html += `<div class="p-3 rounded-lg border text-xs ${isComp ? 'bg-emerald-50 border-emerald-300 text-emerald-950' : 'bg-amber-50 border-amber-300 text-amber-950'}"><div class="font-bold flex items-center gap-1.5 mb-1.5"><i class="fa-solid ${isComp ? 'fa-circle-check text-emerald-600' : 'fa-circle-exclamation text-amber-600'}"></i>${isComp ? 'অটো-অর্ডার রেডি (সব তথ্য শনাক্ত হয়েছে)' : 'অসম্পূর্ণ অর্ডার (বাকি তথ্য চাওয়া হয়েছে)'}</div><div class="grid grid-cols-2 gap-1.5 text-[11px]"><div><strong>কাস্টমার:</strong> ${escapeHtml(o.name || '(অনুপস্থিত)')}</div><div><strong>ফোন:</strong> ${escapeHtml(o.phone || '(অনুপস্থিত)')}</div><div class="col-span-2"><strong>ঠিকানা:</strong> ${escapeHtml(o.address || '(অনুপস্থিত)')}</div><div><strong>পণ্য:</strong> ${escapeHtml(o.product_name || '(ডিটেক্ট হয়নি)')}</div><div><strong>পরিমাণ:</strong> ${o.quantity || 1} টি</div></div></div>`;
                    }
                    if (resultBox) resultBox.innerHTML = html;
                } else if (resultBox) {
                    resultBox.innerHTML = `<span class="text-rose-500 font-bold">ত্রুটি: ${escapeHtml(json.error || 'রেসপন্স তৈরি সম্ভব হয়নি')}</span>`;
                }
            } catch (e) {
                if (resultBox) resultBox.innerHTML = '<span class="text-rose-500 font-bold">সার্ভার নেটওয়ার্ক ত্রুটি!</span>';
            }
        });
    };

    window.togglePageStatus = async function (pageId, isActive) {
        try {
            const fd = new FormData();
            fd.append('page_id', pageId);
            fd.append('is_active', isActive ? 1 : 0);
            const json = await apiPost('toggle_page', fd);
            if (!json.ok) alert('ব্যর্থ: ' + (json.error || 'স্ট্যাটাস আপডেট করা যায়নি'));
        } catch (e) { alert('নেটওয়ার্ক ত্রুটি!'); }
    };

    window.testPageToken = async function (token) {
        if (!token) return alert('টোকেন পাওয়া যায়নি।');
        try {
            const fd = new FormData();
            fd.append('token', token);
            const json = await apiPost('test_token', fd);
            if (json.ok) alert(`✓ টোকেন ভ্যালিড ও সক্রিয়!\nপেজ নাম: ${json.name || 'অফিসিয়াল পেজ'}\nআইডি: ${json.id || ''}`);
            else alert(`✕ টোকেন অকার্যকর বা মেয়াদোত্তীর্ণ:\n${json.error || 'অজ্ঞাত ত্রুটি'}`);
        } catch (e) { alert('নেটওয়ার্ক ত্রুটি!'); }
    };

    window.openCommentReplyModal = async function (commentId, fromName, pageId) {
        const text = prompt(`${fromName}-এর কমেন্টে কী উত্তর দিতে চান?`);
        if (!text || !text.trim()) return;
        try {
            const fd = new FormData();
            fd.append('comment_id', commentId);
            fd.append('reply_text', text.trim());
            if (pageId) fd.append('page_id', pageId);
            handleRes(await apiPost('reply_comment', fd), 'কমেন্টের উত্তর সফলভাবে পাঠানো হয়েছে!');
        } catch (e) { alert('নেটওয়ার্ক ত্রুটি!'); }
    };

    window.submitPost = async function (e) {
        if (e) e.preventDefault();
        const btn = document.getElementById('btn-submit-post');
        return withBtn(btn, '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেসিং...', async () => {
            try { handleRes(await apiPost('create_post', new FormData(e.target)), 'পোস্ট সফলভাবে সম্পন্ন হয়েছে!'); }
            catch (err) { alert('নেটওয়ার্ক ত্রুটি!'); }
        });
    };

    window.saveRule = async function (e) {
        if (e) e.preventDefault();
        const btn = document.getElementById('btn-save-rule');
        return withBtn(btn, '<i class="fa-solid fa-spinner fa-spin"></i> সেভ হচ্ছে...', async () => {
            try { handleRes(await apiPost('save_rule', new FormData(e.target)), 'রুল সফলভাবে যুক্ত হয়েছে!'); }
            catch (err) { alert('নেটওয়ার্ক ত্রুটি!'); }
        });
    };

    window.saveQuickReply = async function (e) {
        if (e) e.preventDefault();
        const btn = document.getElementById('btn-save-qr');
        return withBtn(btn, '<i class="fa-solid fa-spinner fa-spin"></i> সেভ হচ্ছে...', async () => {
            try { handleRes(await apiPost('save_quick_reply', new FormData(e.target)), 'কুইক রিপ্লাই সেভ হয়েছে!'); }
            catch (err) { alert('নেটওয়ার্ক ত্রুটি!'); }
        });
    };

    window.filterPageRows = function (query) {
        const q = (query || '').toLowerCase().trim();
        let visibleCount = 0;
        document.querySelectorAll('tbody tr[data-page-name]').forEach(tr => {
            const text = (tr.getAttribute('data-page-name') + ' ' + (tr.getAttribute('data-page-id') || '')).toLowerCase();
            const show = text.includes(q);
            tr.style.display = show ? '' : 'none';
            if (show) visibleCount++;
        });
        const badge = document.getElementById('pages-count-badge');
        if (badge && q) badge.innerText = visibleCount;
    };

    window.runAiAutoLearning = async function (pageId) {
        if (!pageId) return alert('পেজ আইডি পাওয়া যায়নি।');
        const btn = document.getElementById('btn-learn-' + pageId);
        return withBtn(btn, '<i class="fa-solid fa-spinner fa-spin"></i> শেখা হচ্ছে...', async () => {
            try {
                const fd = new FormData();
                fd.append('page_id', pageId);
                handleRes(await apiPost('run_ai_auto_learning', fd), 'সেলফ-লার্নিং সফল হয়েছে!');
            } catch (e) { alert('নেটওয়ার্ক ত্রুটি!'); }
        });
    };
})();
