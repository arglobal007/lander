/**
 * KhajuraBazar AI Brain & Self-Learning Knowledge Engine
 * Manages No-Code Knowledge Book, Unanswered Questions Logger, and Teaching Modal
 * Strict Line Limit: < 240 lines (Rule 3 safe buffer ~190 lines)
 * @version 3.383.0
 */

const AiKnowledge = {
    currentCategory: 'all',
    cachedRules: [],

    init() {
        this.loadRules();
        this.loadUnanswered();
    },

    async loadRules() {
        try {
            const res = await fetch('api_ai_knowledge.php?action=get_rules'), data = await res.json();
            if (data.success) {
                this.cachedRules = data.rules || [];
                this.renderRules();
                const activeCount = this.cachedRules.filter(r => Number(r.is_active) === 1).length;
                document.getElementById('kpiActiveRules').textContent = activeCount;
            }
        } catch (err) { console.error('Load rules error:', err); }
    },

    renderRules() {
        const container = document.getElementById('rulesCardsGrid');
        if (!container) return;

        let filtered = (this.currentCategory !== 'all') ? this.cachedRules.filter(r => r.category === this.currentCategory) : this.cachedRules;
        if (filtered.length === 0) {
            container.innerHTML = `<div class="col-span-2 text-center py-8 text-slate-400 text-xs italic">এই ক্যাটাগরিতে কোনো নিয়ম যোগ করা হয়নি।</div>`;
            return;
        }

        const catNames = { delivery: '🚚 ডেলিভারি', payment: '💵 পেমেন্ট / COD', return: '🔄 রিটার্ন ও এক্সচেঞ্জ', product: '🏷️ পণ্য ও ফেব্রিক', general: 'ℹ️ সাধারণ' };
        container.innerHTML = filtered.map(r => `
            <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 shadow-xs space-y-2 hover:border-teal-400 transition">
                <div class="flex items-start justify-between gap-2">
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-teal-100 text-teal-800 border border-teal-200">${catNames[r.category] || r.category}</span>
                    <button type="button" onclick="AiKnowledge.deleteRule(${r.id})" class="text-slate-400 hover:text-rose-500 text-xs p-1" title="নিয়ম মুছুন"><i class="fa-solid fa-trash-can"></i></button>
                </div>
                <strong class="text-xs text-slate-900 block font-bold">${this.escape(r.rule_title)}</strong>
                <p class="text-xs text-slate-600 leading-relaxed">${this.escape(r.rule_content)}</p>
                <div class="pt-2 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-400">
                    <span class="flex items-center gap-1"><i class="fa-solid fa-circle-check text-emerald-500"></i> ২৪/৭ এআই ক্যাশে সক্রিয়</span>
                    <span>#${r.id}</span>
                </div>
            </div>
        `).join('');
    },

    filterCategory(cat) {
        this.currentCategory = cat;
        ['all', 'delivery', 'payment', 'return', 'product'].forEach(c => {
            const b = document.getElementById('btnCat' + c.charAt(0).toUpperCase() + c.slice(1));
            if (b) b.className = (c === cat) ? 'px-3 py-1 rounded-xl text-xs font-bold bg-teal-600 text-white transition' : 'px-3 py-1 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition';
        });
        this.renderRules();
    },

    async loadUnanswered() {
        try {
            const res = await fetch('api_ai_knowledge.php?action=get_unanswered'), data = await res.json();
            if (data.success) {
                const list = data.questions || [];
                document.getElementById('kpiPendingQuestions').textContent = list.filter(q => q.status === 'pending').length;
                document.getElementById('kpiLearnedQuestions').textContent = list.filter(q => q.status === 'learned').length;
                this.renderUnanswered(list);
            }
        } catch (err) { console.error('Load unanswered error:', err); }
    },

    renderUnanswered(questions) {
        const container = document.getElementById('unansweredQuestionsList');
        if (!container) return;

        if (questions.length === 0) {
            container.innerHTML = `<div class="text-center py-6 text-slate-400 text-xs">সব অজানা প্রশ্নের উত্তর দেওয়া সম্পন্ন হয়েছে! চমৎকার! 🎉</div>`;
            return;
        }

        container.innerHTML = questions.map(q => {
            const isPending = q.status === 'pending';
            return `
                <div class="py-3 flex flex-col md:flex-row md:items-center justify-between gap-3 ${isPending ? 'bg-rose-50/40 p-3 rounded-2xl border border-rose-200' : 'p-3'}">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            ${isPending ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white flex items-center gap-1"><i class="fa-solid fa-triangle-exclamation"></i> উত্তর প্রয়োজন</span>`
                                        : `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center gap-1"><i class="fa-solid fa-check"></i> শেখা হয়েছে</span>`}
                            <strong class="text-xs text-slate-800">${this.escape(q.customer_name)}</strong>
                            <span class="text-[10px] text-slate-400 font-mono">${new Date(q.asked_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</span>
                        </div>
                        <p class="text-xs text-slate-800 font-medium">"${this.escape(q.question_text)}"</p>
                        ${q.suggested_answer ? `<p class="text-[11px] text-emerald-700 bg-emerald-50 p-1.5 rounded-lg border border-emerald-100 font-mono">✓ শেখা উত্তর: ${this.escape(q.suggested_answer)}</p>` : ''}
                    </div>
                    <div>
                        ${isPending ? `
                            <button type="button" onclick="AiKnowledge.openTeachModal(${q.id}, '${this.escape(q.question_text)}')" class="px-3.5 py-2 bg-gradient-to-r from-teal-500 to-emerald-500 hover:from-teal-600 hover:to-emerald-600 text-slate-950 font-black rounded-xl text-xs shadow-md transition active:scale-95 flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-graduation-cap"></i> <span>⚡ উত্তর শিখিয়ে দিন</span>
                            </button>
                        ` : `<span class="text-xs text-slate-400 font-bold">সম্পন্ন</span>`}
                    </div>
                </div>`;
        }).join('');
    },

    openAddRuleModal() {
        document.getElementById('ruleId').value = '0';
        document.getElementById('ruleTitle').value = '';
        document.getElementById('ruleContent').value = '';
        document.getElementById('modalAddRule').classList.remove('hidden');
    },

    async submitRule() {
        const id = document.getElementById('ruleId').value, cat = document.getElementById('ruleCategory').value;
        const title = document.getElementById('ruleTitle').value.trim(), content = document.getElementById('ruleContent').value.trim();

        const formData = new FormData();
        formData.append('id', id); formData.append('category', cat);
        formData.append('rule_title', title); formData.append('rule_content', content);
        formData.append('is_active', '1');

        try {
            const res = await fetch('api_ai_knowledge.php?action=save_rule', { method: 'POST', body: formData }), data = await res.json();
            if (data.success) {
                document.getElementById('modalAddRule').classList.add('hidden');
                this.loadRules();
            } else { alert(data.message || 'সংরক্ষণ ব্যর্থ হয়েছে।'); }
        } catch (err) { console.error('Submit rule error:', err); }
    },

    async deleteRule(id) {
        if (!confirm('আপনি কি নিশ্চিত যে এই নিয়মটি এআই মেমোরি থেকে মুছে ফেলতে চান?')) return;
        const formData = new FormData();
        formData.append('rule_id', id);
        try {
            const res = await fetch('api_ai_knowledge.php?action=delete_rule', { method: 'POST', body: formData }), data = await res.json();
            if (data.success) this.loadRules();
        } catch (err) { console.error('Delete rule error:', err); }
    },

    openTeachModal(qId, qText) {
        document.getElementById('teachQuestionId').value = qId;
        document.getElementById('teachQuestionText').textContent = qText;
        document.getElementById('teachAnswerText').value = '';
        document.getElementById('modalTeachAnswer').classList.remove('hidden');
    },

    async submitTeachAnswer() {
        const qId = document.getElementById('teachQuestionId').value, ans = document.getElementById('teachAnswerText').value.trim(), cat = document.getElementById('teachCategory').value;
        if (!ans) return alert('দয়া করে সঠিক উত্তরটি টাইপ করুন।');

        const formData = new FormData();
        formData.append('question_id', qId); formData.append('answer', ans); formData.append('category', cat);
        try {
            const res = await fetch('api_ai_knowledge.php?action=teach_answer', { method: 'POST', body: formData }), data = await res.json();
            if (data.success) {
                alert('সাফল্য! এআই স্থায়ীভাবে এই উত্তরটি শিখে নিয়েছে এবং নলেজ বুকে যুক্ত করেছে।');
                document.getElementById('modalTeachAnswer').classList.add('hidden');
                this.loadUnanswered(); this.loadRules();
            } else { alert(data.message || 'শিক্ষা দেওয়া ব্যর্থ হয়েছে।'); }
        } catch (err) { console.error('Teach answer error:', err); }
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }
};

document.addEventListener('DOMContentLoaded', () => AiKnowledge.init());
