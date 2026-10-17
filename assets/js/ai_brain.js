/**
 * ai_brain.js - Interactive Client Controller for AI Brain & Self-Learning Desk
 * Strict 200-300 lines limit enforced (< 215 lines, Global Rule 3 compliant).
 */

const AiBrainDesk = {
    currentTab: 'rules',
    currentCategory: 'all',
    rulesCache: [],
    unansweredCache: [],
    $: (id) => document.getElementById(id),

    init() {
        this.loadRules();
        this.loadUnanswered();
        const searchInput = this.$('knowledgeSearch');
        if (searchInput) {
            let timer;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(timer);
                timer = setTimeout(() => this.loadRules(this.currentCategory, e.target.value), 300);
            });
        }
    },

    switchTab(tab) {
        this.currentTab = tab;
        ['rules', 'unanswered', 'sandbox'].forEach(t => {
            const cap = t.charAt(0).toUpperCase() + t.slice(1);
            const btn = this.$(`tabBtn${cap}`), content = this.$(`tabContent${cap}`), isActive = (t === tab);
            btn?.classList.toggle('bg-slate-900', isActive); btn?.classList.toggle('text-white', isActive);
            btn?.classList.toggle('bg-white', !isActive); btn?.classList.toggle('text-slate-600', !isActive);
            content?.classList.toggle('hidden', !isActive);
        });
    },

    filterCategory(cat) {
        this.currentCategory = cat;
        document.querySelectorAll('.cat-pill').forEach(btn => {
            btn.className = `cat-pill px-3 py-1.5 rounded-lg font-bold shrink-0 ${btn.dataset.cat === cat ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'}`;
        });
        this.loadRules(cat, this.$('knowledgeSearch')?.value || '');
    },

    async loadRules(cat = this.currentCategory, q = '') {
        const container = this.$('rulesListContainer');
        try {
            const res = await fetch(`api_ai_brain.php?action=get_rules&category=${encodeURIComponent(cat)}&q=${encodeURIComponent(q)}`);
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            this.rulesCache = data.rules || [];
            this.updateStats();
            this.renderRules(this.rulesCache);
        } catch (err) {
            if (container) container.innerHTML = `<div class="col-span-full py-8 text-center text-rose-500 text-xs">ডাটা লোড ব্যর্থ: ${err.message}</div>`;
        }
    },

    renderRules(rules) {
        const container = this.$('rulesListContainer');
        if (!container) return;
        if (rules.length === 0) {
            container.innerHTML = `<div class="col-span-full py-12 text-center text-slate-400 text-xs bg-white rounded-2xl border border-slate-200 p-8">কোনো নলেজ রুল পাওয়া যায়নি। "+ নতুন নিয়ম শেখান" বাটনে ক্লিক করে যোগ করুন।</div>`;
            return;
        }

        const catIcons = {
            shipping: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">🚚 ডেলিভারি</span>',
            policy: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">🛡️ পলিসি</span>',
            discount: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">🎁 অফার</span>',
            product_qa: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">🛍️ পণ্য</span>',
            rules: '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">⚙️ রুলস</span>'
        };

        container.innerHTML = rules.map(r => `
            <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 flex flex-col justify-between hover:border-slate-300 transition">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <div class="flex items-center gap-1">${catIcons[r.category] || catIcons.rules}${r.source === 'learned' ? '<span class="px-1.5 py-0.2 rounded text-[9px] font-black bg-rose-50 text-rose-600 border border-rose-200 ml-1">🧠 লার্নড</span>' : ''}</div>
                        <span class="text-[10px] font-bold text-slate-400"><i class="fa-solid fa-bolt text-amber-500"></i> ${r.usage_count} হিট</span>
                    </div>
                    <h4 class="font-bold text-slate-900 text-xs mb-1.5">${this.escape(r.topic)}</h4>
                    ${r.keywords ? `<p class="text-[10px] text-slate-400 mb-2 truncate"><i class="fa-solid fa-key text-[9px]"></i> ${this.escape(r.keywords)}</p>` : ''}
                    <p class="text-xs text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 line-clamp-3">${this.escape(r.content)}</p>
                </div>
                <div class="flex items-center justify-between pt-3 mt-3 border-t border-slate-100 text-xs">
                    <span class="text-[10px] text-slate-400">#${r.id}</span>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="AiBrainDesk.openEditModal(${r.id})" class="text-slate-500 hover:text-indigo-600 font-bold text-[11px]"><i class="fa-solid fa-pen-to-square"></i> এডিট</button>
                        <button type="button" onclick="AiBrainDesk.deleteRule(${r.id})" class="text-slate-400 hover:text-rose-600 font-bold text-[11px]"><i class="fa-solid fa-trash"></i></button>
                    </div>
                </div>
            </div>`).join('');
    },

    async loadUnanswered() {
        const container = this.$('unansweredListContainer');
        try {
            const res = await fetch('api_ai_brain.php?action=get_unanswered&status=pending');
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            this.unansweredCache = data.queries || [];
            this.updateStats();
            if (typeof AiBrainTeach !== 'undefined') AiBrainTeach.renderUnanswered(this.unansweredCache);
        } catch (err) {
            if (container) container.innerHTML = `<div class="py-8 text-center text-rose-500 text-xs">লার্নিং কিউ লোড ব্যর্থ: ${err.message}</div>`;
        }
    },

    updateStats() {
        const total = this.rulesCache.length, totalHits = this.rulesCache.reduce((sum, r) => sum + (parseInt(r.usage_count) || 0), 0);
        const unansweredCount = this.unansweredCache.length;
        const setTxt = (id, val) => { const el = this.$(id); if (el) el.textContent = val; };
        setTxt('statTotalRules', total); setTxt('statRuleHits', totalHits);
        setTxt('statUnanswered', unansweredCount); setTxt('badgeUnanswered', unansweredCount);
    },

    openAddModal() {
        this.$('ruleId').value = '0';
        this.$('modalRuleTitle').innerHTML = '<i class="fa-solid fa-book-medical text-emerald-600"></i> নতুন নলেজ রুল শেখান';
        this.$('formRule').reset();
        this.$('modalRuleForm').classList.remove('hidden');
    },

    openEditModal(id) {
        const rule = this.rulesCache.find(r => r.id == id);
        if (!rule) return;
        this.$('ruleId').value = rule.id; this.$('ruleCategory').value = rule.category;
        this.$('ruleTopic').value = rule.topic; this.$('ruleKeywords').value = rule.keywords || '';
        this.$('ruleContent').value = rule.content;
        this.$('modalRuleTitle').innerHTML = '<i class="fa-solid fa-pen-to-square text-indigo-600"></i> নলেজ রুল এডিট করুন';
        this.$('modalRuleForm').classList.remove('hidden');
    },

    closeRuleModal() { this.$('modalRuleForm').classList.add('hidden'); },

    async saveRuleSubmit(e) {
        e.preventDefault();
        const fd = new FormData();
        ['ruleId', 'ruleCategory', 'ruleTopic', 'ruleKeywords', 'ruleContent'].forEach(id => {
            fd.append(id.replace('rule', '').toLowerCase(), this.$(id).value);
        });
        try {
            const res = await fetch('api_ai_brain.php?action=save_rule', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            this.closeRuleModal();
            this.loadRules();
        } catch (err) { alert('সংরক্ষণে সমস্যা: ' + err.message); }
    },

    async deleteRule(id) {
        if (!confirm('আপনি কি নিশ্চিতভাবে এই নলেজ রুলটি ডিলিট করতে চান?')) return;
        const fd = new FormData(); fd.append('id', id);
        try {
            const res = await fetch('api_ai_brain.php?action=delete_rule', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            this.loadRules();
        } catch (err) { alert('ডিলিট ব্যর্থ: ' + err.message); }
    },

    openTeachModal(queryId) { if (typeof AiBrainTeach !== 'undefined') AiBrainTeach.openTeachModal(queryId); },
    submitTeachAi(e) { if (typeof AiBrainTeach !== 'undefined') AiBrainTeach.submitTeachAi(e); },
    openBulkModal() { if (typeof AiBrainBulk !== 'undefined') AiBrainBulk.openModal(); },
    closeBulkModal() { if (typeof AiBrainBulk !== 'undefined') AiBrainBulk.closeModal(); },
    submitBulkImport(e) { if (typeof AiBrainBulk !== 'undefined') AiBrainBulk.submitImport(e); },

    async runSandboxTest() {
        const q = this.$('sandboxQuestionInput')?.value?.trim();
        if (!q) return alert('অনুগ্রহ করে একটি প্রশ্ন লিখুন।');

        const resultBox = this.$('sandboxResultBox'), snippetEl = this.$('sandboxSnippetText'), replyEl = this.$('sandboxReplyText');
        resultBox.classList.remove('hidden');
        snippetEl.textContent = 'নলেজ রুলস সার্চ হচ্ছে...'; replyEl.textContent = 'এআই উত্তর প্রস্তুত করছে...';

        const fd = new FormData(); fd.append('question', q);
        try {
            const res = await fetch('api_ai_brain.php?action=test_brain', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success || !data.result.ok) throw new Error(data.message || data.result?.error);
            const r = data.result, conf = parseInt(r.confidence) || 0;

            const confText = this.$('sandboxConfidenceText'), confBar = this.$('sandboxConfidenceBar'), badge = this.$('sandboxRoutingBadge');
            const kwEl = this.$('sandboxMatchedKw'), reasonEl = this.$('sandboxReasonText');

            if (confText) confText.textContent = conf + '%';
            if (confBar) {
                confBar.style.width = conf + '%';
                confBar.className = 'h-full rounded-full transition-all duration-500 ' + (conf >= 80 ? 'bg-emerald-500' : (conf >= 50 ? 'bg-amber-500' : 'bg-rose-500'));
            }
            if (badge) {
                const map = { auto_reply: ['স্বয়ংক্রিয় এআই উত্তর', 'bg-emerald-100 text-emerald-800'], copilot_draft: ['কো-পাইলট ড্রাফট', 'bg-amber-100 text-amber-800'] };
                const cur = map[r.routing_action] || ['লার্নিং কিউ', 'bg-rose-100 text-rose-800'];
                badge.className = `px-2 py-0.5 rounded-full text-[10px] font-black uppercase ${cur[1]}`;
                badge.textContent = cur[0];
            }
            if (kwEl) {
                kwEl.innerHTML = (r.matched_keywords && r.matched_keywords.length > 0)
                    ? '<strong class="text-slate-700">ম্যাচড কিওয়ার্ড:</strong> ' + r.matched_keywords.map(k => `<code class="px-1.5 py-0.2 bg-slate-200 text-slate-800 rounded font-bold">${this.escape(k)}</code>`).join(' ') : '';
            }
            if (reasonEl) reasonEl.textContent = r.reason || '';
            snippetEl.textContent = r.knowledge_snippet || '(কোনো সরাসরি নলেজ রুল মেলেনি)';
            replyEl.textContent = r.reply;
        } catch (err) { replyEl.textContent = 'টেস্ট ত্রুটি: ' + err.message; }
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);
    }
};

document.addEventListener('DOMContentLoaded', () => AiBrainDesk.init());
