/**
 * inbox_knowledge_desk.js - Knowledge Base & Modal Controller for Omnichannel Inbox
 * Modular Subsystem: Keeps inbox_copilot.js strictly under 300 lines (Global Rule 3).
 */

const InboxKnowledgeDesk = {
    currentKbFilter: 'all',

    openModal() {
        document.getElementById('modalAiKnowledge')?.classList.remove('hidden');
        this.loadModalKnowledge();
    },

    closeModal() {
        document.getElementById('modalAiKnowledge')?.classList.add('hidden');
    },

    filterKnowledge(cat) {
        this.currentKbFilter = cat;
        document.querySelectorAll('.kb-cat-btn').forEach(b => {
            const isMatch = b.getAttribute('onclick')?.includes(`'${cat}'`);
            b.className = `kb-cat-btn px-2.5 py-1 rounded-xl text-xs shrink-0 ${isMatch ? 'font-black bg-purple-600 text-white shadow-xs' : 'font-medium bg-slate-100 hover:bg-slate-200 text-slate-700'}`;
        });
        this.loadModalKnowledge();
    },

    async loadModalKnowledge() {
        const container = document.getElementById('kbListContainer');
        if (!container) return;
        container.innerHTML = `<div class="p-6 text-center text-purple-600 text-xs flex items-center justify-center gap-2">
            <i class="fa-solid fa-spinner fa-spin"></i> <span>নলেজ ডাটা লোড হচ্ছে...</span>
        </div>`;

        if (this.currentKbFilter === 'unanswered') {
            await this.renderUnansweredList(container);
        } else {
            await this.renderRulesList(container);
        }
    },

    async renderRulesList(container) {
        try {
            const res = await fetch(`api_ai_brain.php?action=get_rules&category=${this.currentKbFilter}`);
            const data = await res.json();
            const rules = data.rules || [];

            if (rules.length === 0) {
                container.innerHTML = `<div class="p-8 text-center text-slate-400 text-xs">কোনো নিয়ম পাওয়া যায়নি। "নতুন পলিসি" বাটনে ক্লিক করে তৈরি করুন।</div>`;
                return;
            }

            container.innerHTML = rules.map(r => `
            <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-xs space-y-1.5 text-xs hover:border-purple-200 transition">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-900 flex items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700">${this.escape(r.category || 'rules')}</span>
                        ${this.escape(r.topic)}
                    </span>
                    <button type="button" onclick="InboxKnowledgeDesk.deleteRule(${r.id})" class="text-slate-400 hover:text-rose-600 transition p-1" title="মুছে ফেলুন">
                        <i class="fa-solid fa-trash text-xs"></i>
                    </button>
                </div>
                <p class="text-slate-700 bg-slate-50 p-2.5 rounded-xl border border-slate-100 leading-relaxed">${this.escape(r.content)}</p>
                ${r.keywords ? `<div class="text-[10px] text-slate-400 flex items-center gap-1"><i class="fa-solid fa-tags"></i> ${this.escape(r.keywords)}</div>` : ''}
            </div>`).join('');
        } catch (err) {
            container.innerHTML = `<div class="p-4 text-center text-rose-500 text-xs">লোড ত্রুটি: ${err.message}</div>`;
        }
    },

    async renderUnansweredList(container) {
        try {
            const res = await fetch('api_ai_brain.php?action=get_unanswered&status=pending');
            const data = await res.json();
            const queries = data.queries || [];

            const badge = document.getElementById('modalUnansweredBadge');
            if (badge) badge.textContent = queries.length;

            if (queries.length === 0) {
                container.innerHTML = `<div class="p-8 text-center text-emerald-600 text-xs bg-emerald-50 rounded-2xl border border-emerald-200">
                    <i class="fa-solid fa-circle-check text-2xl mb-1 block"></i>
                    বর্তমানে কোনো অমীমাংসিত প্রশ্ন নেই! এআই সকল তথ্য আত্মস্থ করেছে।
                </div>`;
                return;
            }

            container.innerHTML = queries.map(q => `
            <div class="bg-white rounded-2xl border border-amber-200 p-3.5 shadow-xs space-y-2 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-amber-900 flex items-center gap-1">
                        <i class="fa-solid fa-circle-question text-amber-500"></i> অজানা প্রশ্ন #${q.id}
                    </span>
                    <span class="text-[10px] text-slate-400">${q.created_at || ''}</span>
                </div>
                <p class="font-bold text-slate-800 bg-amber-50/50 p-2 rounded-xl border border-amber-100">"${this.escape(q.query_text)}"</p>
                <div class="space-y-1.5 pt-1">
                    <textarea id="kbModalAns_${q.id}" rows="2" placeholder="সঠিক উত্তর লিখুন যা এআই শিখে নেবে..." class="w-full p-2 bg-slate-50 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-purple-500 focus:bg-white"></textarea>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" onclick="InboxKnowledgeDesk.ignoreQuery(${q.id})" class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-[11px] font-medium">উপেক্ষা</button>
                        <button type="button" onclick="InboxKnowledgeDesk.submitTeachAi(${q.id})" class="px-3.5 py-1 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-[11px] font-black shadow-xs flex items-center gap-1">
                            <i class="fa-solid fa-graduation-cap"></i> <span>শিখিয়ে দিন</span>
                        </button>
                    </div>
                </div>
            </div>`).join('');
        } catch (err) {
            container.innerHTML = `<div class="p-4 text-center text-rose-500 text-xs">ত্রুটি: ${err.message}</div>`;
        }
    },

    async submitTeachAi(queryId) {
        const input = document.getElementById(`kbModalAns_${queryId}`);
        const content = input?.value.trim() || '';
        if (!content) return alert('অনুগ্রহ করে সঠিক উত্তরটি লিখুন।');

        const fd = new FormData();
        fd.append('query_id', queryId);
        fd.append('content', content);
        fd.append('category', 'rules');

        try {
            const res = await fetch('api_ai_brain.php?action=teach_ai', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            alert('অসাধারণ! এআই নতুন উত্তরটি সফলভাবে শিখে নিয়েছে।');
            this.loadModalKnowledge();
            if (typeof InboxCopilot !== 'undefined') InboxCopilot.loadCopilotPanel();
        } catch (err) {
            alert('শেখানো ব্যর্থ: ' + err.message);
        }
    },

    async ignoreQuery(queryId) {
        const fd = new FormData();
        fd.append('query_id', queryId);
        await fetch('api_ai_brain.php?action=ignore_unanswered', { method: 'POST', body: fd });
        this.loadModalKnowledge();
    },

    toggleAddForm(show) {
        const form = document.getElementById('kbAddForm');
        if (!form) return;
        const willShow = (show !== undefined) ? show : form.classList.contains('hidden');
        form.classList.toggle('hidden', !willShow);
    },

    async handleSaveKnowledge(e) {
        e.preventDefault();
        const fd = new FormData();
        fd.append('category', document.getElementById('kbFormCategory')?.value || 'rules');
        fd.append('topic', document.getElementById('kbFormQuestion')?.value || '');
        fd.append('keywords', document.getElementById('kbFormKeywords')?.value || '');
        fd.append('content', document.getElementById('kbFormAnswer')?.value || '');

        try {
            const res = await fetch('api_ai_brain.php?action=save_rule', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            this.toggleAddForm(false);
            e.target.reset();
            this.loadModalKnowledge();
            alert('পলিসি সফলভাবে সংরক্ষণ হয়েছে!');
        } catch (err) {
            alert('সংরক্ষণ ব্যর্থ: ' + err.message);
        }
    },

    async deleteRule(id) {
        if (!confirm('আপনি কি এই নিয়মটি মুছে ফেলতে চান?')) return;
        const fd = new FormData();
        fd.append('id', id);
        await fetch('api_ai_brain.php?action=delete_rule', { method: 'POST', body: fd });
        this.loadModalKnowledge();
    },

    async seedDemoKnowledge() {
        if (!confirm('ডিফল্ট নলেজ রুলস রিলোড করবেন?')) return;
        await fetch('api_ai_brain.php?action=get_rules');
        this.loadModalKnowledge();
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    }
};

window.InboxKnowledgeDesk = InboxKnowledgeDesk;
