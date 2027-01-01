/**
 * inbox_copilot.js - Unified AI Co-Pilot & 1-Click Self-Learning Assistant
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * Dual-Engine: Gemini 2.0 + Heuristic NLP with Omnichannel Chat Stream Sync.
 * @version 3.346.0
 */

var InboxCopilot = {
    activeSidebarTab: 'dossier',
    _abortCtrl: null,
    _lastConvId: null,
    _loadedConvId: null,
    _loadedMsgCount: -1,

    switchSidebarTab(tab) {
        this.activeSidebarTab = tab;
        const isCopilot = (tab === 'copilot');
        const btnDossier = document.getElementById('tabBtnDossier'), btnCopilot = document.getElementById('tabBtnCopilot');
        const boxDossier = document.getElementById('inboxDossierContainer'), boxCopilot = document.getElementById('inboxCopilotContainer');

        ['bg-white', 'text-slate-900', 'shadow-xs'].forEach(cls => {
            btnDossier?.classList.toggle(cls, !isCopilot);
            btnCopilot?.classList.toggle(cls, isCopilot);
        });
        btnDossier?.classList.toggle('text-slate-600', isCopilot);
        btnCopilot?.classList.toggle('text-slate-600', !isCopilot);
        boxDossier?.classList.toggle('hidden', isCopilot);
        boxCopilot?.classList.toggle('hidden', !isCopilot);

        if (isCopilot) {
            const convId = (typeof InboxDesk !== 'undefined' ? InboxDesk.activeConvId : null) || window.InboxDesk?.activeConvId;
            if (this._loadedConvId !== convId || !boxCopilot?.querySelector('[data-copilot-ready]')) {
                this.loadCopilotPanel();
            }
        }
    },

    onConversationLoaded(convId, convData, messages) {
        const msgCount = Array.isArray(messages) ? messages.length : 0;
        if (this._lastConvId === convId && (this._abortCtrl || this._loadedMsgCount === msgCount)) return;
        this._lastConvId = convId;
        this._loadedMsgCount = msgCount;
        if (this.activeSidebarTab === 'copilot') this.loadCopilotPanel();
    },

    async loadCopilotPanel() {
        const convId = (typeof InboxDesk !== 'undefined' ? InboxDesk.activeConvId : null) || window.InboxDesk?.activeConvId;
        const container = document.getElementById('inboxCopilotContainer');
        if (!container) return;

        if (!convId) {
            container.innerHTML = `<div class="p-8 text-center text-slate-400 text-xs"><i class="fa-solid fa-wand-magic-sparkles text-purple-400 text-2xl mb-2 block"></i>চ্যাট সিলেক্ট করলে এআই কো-পাইলট স্বয়ংক্রিয়ভাবে স্মার্ট রিপ্লাই ও সামারি তৈরি করবে।</div>`;
            return;
        }

        if (this._abortCtrl) { try { this._abortCtrl.abort('superseded'); } catch (e) {} }
        this._abortCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const ctrl = this._abortCtrl;
        container.innerHTML = `<div class="p-6 text-center text-indigo-600 text-xs flex items-center justify-center gap-2"><i class="fa-solid fa-spinner fa-spin"></i> <span>এআই ব্রেন অ্যানালাইজ হচ্ছে...</span></div>`;

        try {
            const timer = ctrl ? setTimeout(() => ctrl.abort('timeout'), 12000) : null;
            const res = await fetch(`api_ai_brain.php?action=copilot_suggest&conversation_id=${convId}`, { signal: ctrl?.signal });
            if (timer) clearTimeout(timer);
            const data = await res.json();
            if (ctrl !== this._abortCtrl) return;
            this._abortCtrl = null;
            this._loadedConvId = convId;
            const replies = Array.isArray(data?.suggestions?.replies) ? data.suggestions.replies : [], unanswered = Array.isArray(data?.unanswered) ? data.unanswered : [];
            const engine = data?.suggestions?.engine === 'gemini' ? 'Gemini 2.0' : 'NLP Heuristic';

            container.innerHTML = `<div data-copilot-ready="1" class="space-y-3 text-xs">
                <div class="flex items-center justify-between bg-purple-50/80 p-2.5 rounded-xl border border-purple-100"><span class="font-black text-purple-900 flex items-center gap-1.5 text-[11px]"><i class="fa-solid fa-brain text-purple-600"></i> এআই কো-পাইলট</span><div class="flex items-center gap-1.5"><span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-purple-200 text-purple-800">${engine}</span><button type="button" onclick="InboxCopilot.loadCopilotPanel()" class="text-purple-600 hover:text-purple-900 cursor-pointer" title="রিফ্রেশ"><i class="fa-solid fa-rotate text-[10px]"></i></button></div></div>
                ${unanswered.length > 0 ? `<div class="space-y-2"><span class="text-[10px] font-bold text-amber-600 uppercase tracking-wider flex items-center gap-1"><i class="fa-solid fa-graduation-cap"></i> সেলফ-লার্নিং রিকোয়েস্ট (${unanswered.length}):</span>
                    ${unanswered.map(u => `<div class="bg-amber-50/90 rounded-2xl border border-amber-200 p-3 shadow-xs space-y-2"><div class="flex items-center justify-between"><span class="text-[10px] font-bold text-amber-900">অজানা প্রশ্ন #${u.id}</span><span class="text-[9px] text-slate-400">${u.created_at ? u.created_at.substring(11, 16) : ''}</span></div><p class="text-slate-800 font-semibold leading-snug">"${this.escape(u.query_text)}"</p><div class="space-y-1.5 pt-0.5"><textarea id="copilotTeachInput_${u.id}" rows="2" placeholder="সঠিক উত্তরটি লিখুন (যা এআই শিখে নেবে)..." class="w-full p-2 bg-white rounded-xl border border-amber-200 text-xs focus:ring-2 focus:ring-amber-500 leading-snug"></textarea><div class="flex items-center gap-1.5"><button type="button" onclick="InboxCopilot.teachAndInsert(${u.id})" class="flex-1 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-[10px] font-black transition flex items-center justify-center gap-1 shadow-xs"><i class="fa-solid fa-pen text-[9px]"></i> <span>শেখান ও ইনপুটে নিন</span></button><button type="button" onclick="InboxCopilot.teachAndSend(${u.id})" class="px-2.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-[10px] font-black transition shadow-xs" title="শেখান ও সরাসরি পাঠান"><i class="fa-solid fa-paper-plane text-[9px]"></i></button><button type="button" onclick="InboxCopilot.ignoreQuery(${u.id})" class="px-2 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-500 rounded-xl text-[10px] font-bold" title="উপেক্ষা করুন"><i class="fa-solid fa-xmark text-[10px]"></i></button></div></div></div>`).join('')}</div>` : ''}
                <div class="space-y-2"><span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">৩টি স্মার্ট রিপ্লাই ড্রাফট:</span>
                    ${replies.map(r => `<div class="bg-white rounded-xl border border-slate-200 p-2.5 shadow-xs hover:border-purple-300 transition space-y-1.5"><span class="inline-block text-[9px] font-bold px-2 py-0.2 rounded-full ${r.color === 'emerald' ? 'bg-emerald-100 text-emerald-800' : (r.color === 'amber' ? 'bg-amber-100 text-amber-800' : 'bg-sky-100 text-sky-800')}">${r.badge}</span><p class="text-slate-800 leading-snug line-clamp-3">${this.escape(r.text)}</p><div class="flex items-center gap-1.5 pt-1 border-t border-slate-100"><button type="button" onclick="InboxCopilot.insertReply('${this.escapeQuotes(r.text)}')" class="flex-1 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition flex items-center justify-center gap-1"><i class="fa-solid fa-pen text-[9px]"></i> <span>ইনপুট বক্সে নিন</span></button><button type="button" onclick="InboxCopilot.sendDirect('${this.escapeQuotes(r.text)}')" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition shadow-xs" title="সরাসরি পাঠান"><i class="fa-solid fa-paper-plane text-[9px]"></i></button></div></div>`).join('')}</div>
                <div class="pt-1"><button type="button" onclick="InboxCopilot.summarizeChat()" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl font-bold text-[11px] flex items-center justify-center gap-1.5 shadow-xs transition"><i class="fa-solid fa-file-invoice text-purple-400"></i> <span>১-ক্লিক চ্যাট সামারি</span></button></div>
                <div class="pt-1 border-t border-slate-200 flex items-center justify-between text-[11px]"><button type="button" onclick="InboxCopilot.openKnowledgeModal()" class="text-purple-600 font-bold hover:underline flex items-center gap-1"><i class="fa-solid fa-book-open"></i> <span>নলেজ বুক দেখুন</span></button><a href="ai_brain.php" class="text-slate-500 font-bold hover:text-slate-900 flex items-center gap-1"><span>ব্রেন ডেস্ক</span> <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i></a></div>
            </div>`;
        } catch (err) {
            if (err && (err.name === 'AbortError' || err === 'superseded') && err !== 'timeout') return;
            this._abortCtrl = null;
            const msg = err === 'timeout' ? 'এআই রেসপন্স সময় নিচ্ছে' : this.escape(err?.message || 'অ্যানালাইজ ব্যর্থ');
            container.innerHTML = `<div class="p-4 text-center text-rose-500 text-xs space-y-2"><p>${msg}</p><button type="button" onclick="InboxCopilot.loadCopilotPanel()" class="px-3 py-1.5 bg-purple-600 text-white rounded-xl text-[11px] font-bold cursor-pointer">আবার চেষ্টা করুন</button></div>`;
        }
    },

    async teachAndInsert(queryId) {
        const input = document.getElementById(`copilotTeachInput_${queryId}`), content = input?.value.trim() || '';
        if (!content) return alert('অনুগ্রহ করে সঠিক উত্তরটি লিখুন।');

        const fd = new FormData();
        fd.append('query_id', queryId);
        fd.append('content', content);
        fd.append('category', 'rules');

        try {
            const res = await fetch('api_ai_brain.php?action=teach_ai', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            this.insertReply(content);
            this.loadCopilotPanel();
            alert('অসাধারণ! এআই নতুন উত্তরটি শিখে নিয়েছে এবং চ্যাট ইনপুট বক্সে দেওয়া হয়েছে।');
        } catch (err) {
            alert('শেখানো ব্যর্থ: ' + err.message);
        }
    },

    async teachAndSend(queryId) {
        const input = document.getElementById(`copilotTeachInput_${queryId}`), content = input?.value.trim() || '';
        if (!content) return alert('অনুগ্রহ করে সঠিক উত্তরটি লিখুন।');

        const convId = (typeof InboxDesk !== 'undefined' ? InboxDesk.activeConvId : null) || window.InboxDesk?.activeConvId;
        const fd = new FormData();
        fd.append('query_id', queryId);
        fd.append('content', content);
        fd.append('category', 'rules');
        if (convId) { fd.append('conversation_id', convId); fd.append('send_message', '1'); }

        try {
            const res = await fetch('api_ai_brain.php?action=teach_ai', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            if (convId && typeof InboxDesk !== 'undefined' && InboxDesk.loadMessages) InboxDesk.loadMessages(convId);
            this.loadCopilotPanel();
            alert('চমৎকার! এআই উত্তরটি শিখে নিয়েছে এবং সরাসরি কাস্টমারকে পাঠানো হয়েছে।');
        } catch (err) {
            alert('পাঠানো ব্যর্থ: ' + err.message);
        }
    },

    async ignoreQuery(queryId) {
        const fd = new FormData();
        fd.append('query_id', queryId);
        await fetch('api_ai_brain.php?action=ignore_unanswered', { method: 'POST', body: fd });
        this.loadCopilotPanel();
    },

    insertReply(text) {
        const input = document.getElementById('inboxMsgInput');
        if (input) { input.value = text; input.focus(); }
    },

    sendDirect(text) {
        if (!text) return;
        const input = document.getElementById('inboxMsgInput');
        if (input) input.value = text;
        const desk = (typeof InboxDesk !== 'undefined' ? InboxDesk : null) || window.InboxDesk;
        desk?.sendMessage();
    },

    async summarizeChat() {
        const convId = (typeof InboxDesk !== 'undefined' ? InboxDesk.activeConvId : null) || window.InboxDesk?.activeConvId;
        if (!convId) return alert('চ্যাট সিলেক্ট করুন।');
        const box = document.getElementById('inboxCopilotContainer');
        if (!box) return;

        const sumEl = document.createElement('div');
        sumEl.className = 'p-3 bg-indigo-50 border border-indigo-200 rounded-xl text-xs space-y-1.5 shadow-xs mb-3';
        sumEl.innerHTML = `<div class="flex items-center gap-1.5 font-bold text-indigo-900"><i class="fa-solid fa-spinner fa-spin"></i> এআই সামারি প্রস্তুত হচ্ছে...</div>`;
        box.prepend(sumEl);

        try {
            const res = await fetch(`api_ai_brain.php?action=copilot_summarize&conversation_id=${convId}`);
            const data = await res.json();
            const s = data.data?.summary || {};
            sumEl.innerHTML = `<div class="flex items-center justify-between pb-1 border-b border-indigo-100"><span class="font-black text-indigo-900 flex items-center gap-1 text-[11px]"><i class="fa-solid fa-brain text-indigo-600"></i> চ্যাট সামারি</span><button type="button" onclick="this.closest('div.space-y-1\\\\.5').remove()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark text-xs"></i></button></div><p><strong>উদ্দেশ্য:</strong> ${this.escape(s.customer_intent || 'তথ্য জিজ্ঞাসা')}</p><p><strong>প্রস্তুতি:</strong> <span class="text-emerald-700 font-bold">${this.escape(s.order_readiness || 'প্রক্রিয়াধীন')}</span></p><p class="text-[11px] text-slate-600"><strong>পরামর্শ:</strong> ${this.escape(s.next_action || 'মেসেজ পাঠিয়ে ফলোআপ করুন')}</p>`;
        } catch (err) {
            sumEl.innerHTML = `<div class="text-rose-600">সামারি ব্যর্থ: ${err.message}</div>`;
        }
    },

    // Delegations to InboxKnowledgeDesk
    openKnowledgeModal() { InboxKnowledgeDesk.openModal(); },
    closeKnowledgeModal() { InboxKnowledgeDesk.closeModal(); },
    filterKnowledge(cat) { InboxKnowledgeDesk.filterKnowledge(cat); },
    toggleAddForm(show) { InboxKnowledgeDesk.toggleAddForm(show); },
    handleSaveKnowledge(e) { InboxKnowledgeDesk.handleSaveKnowledge(e); },
    deleteRule(id) { InboxKnowledgeDesk.deleteRule(id); },
    seedDemoKnowledge() { InboxKnowledgeDesk.seedDemoKnowledge(); },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    },

    escapeQuotes(str) {
        if (!str) return '';
        return String(str).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/"/g, '&quot;').replace(/\n/g, ' ');
    }
};

window.InboxCopilot = InboxCopilot;
if (window.__inboxCopilotPendingTab) {
    const _pendingTab = window.__inboxCopilotPendingTab;
    window.__inboxCopilotPendingTab = null;
    InboxCopilot.switchSidebarTab(_pendingTab);
}
