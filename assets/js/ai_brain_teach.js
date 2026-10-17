/**
 * ai_brain_teach.js - Self-Learning & Unanswered Queries Client Controller (Sector 2)
 * Strict Line Limit: < 100 lines (Global Rule 3).
 */

const AiBrainTeach = {
    renderUnanswered(queries) {
        const container = document.getElementById('unansweredListContainer');
        if (!container) return;
        if (queries.length === 0) {
            container.innerHTML = `<div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-xs text-slate-400">
                <i class="fa-solid fa-circle-check text-emerald-500 text-2xl mb-2 block"></i>
                বর্তমানে কোনো অজানা প্রশ্ন অবশিষ্ট নেই! এআই সকল প্রশ্ন আত্মস্থ করেছে।
            </div>`;
            return;
        }

        const escape = (str) => String(str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m]);

        container.innerHTML = queries.map(q => `
            <div class="bg-white rounded-2xl border border-amber-200 shadow-xs p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">অজানা প্রশ্ন #${q.id}</span>
                        <span class="text-[10px] text-slate-400">${q.created_at || ''}</span>
                    </div>
                    <p class="text-xs font-bold text-slate-900">"${escape(q.query_text)}"</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="AiBrainTeach.openTeachModal(${q.id})" class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                        <i class="fa-solid fa-graduation-cap"></i> <span>উত্তর শিখিয়ে দিন</span>
                    </button>
                    <button type="button" onclick="AiBrainTeach.ignoreQuery(${q.id})" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-medium transition" title="উপেক্ষা করুন">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>`).join('');
    },

    openTeachModal(queryId) {
        const q = AiBrainDesk?.unansweredCache?.find(item => item.id == queryId);
        if (!q) return;
        document.getElementById('teachQueryId').value = q.id;
        document.getElementById('teachQuestionDisplay').textContent = q.query_text;
        document.getElementById('teachTopic').value = q.query_text.substring(0, 40);
        document.getElementById('teachAnswer').value = '';
        document.getElementById('modalTeachForm').classList.remove('hidden');
    },

    async submitTeachAi(e) {
        if (e) e.preventDefault();
        const fd = new FormData();
        fd.append('query_id', document.getElementById('teachQueryId').value);
        fd.append('category', document.getElementById('teachCategory').value);
        fd.append('topic', document.getElementById('teachTopic').value);
        fd.append('content', document.getElementById('teachAnswer').value);

        try {
            const res = await fetch('api_ai_brain.php?action=teach_ai', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.success) throw new Error(data.message);
            document.getElementById('modalTeachForm').classList.add('hidden');
            if (AiBrainDesk) {
                AiBrainDesk.loadUnanswered();
                AiBrainDesk.loadRules();
            }
            alert('অসাধারণ! এআই সফলভাবে উত্তরটি শিখে নিয়েছে এবং নলেজ বুকে অন্তর্ভুক্ত করেছে।');
        } catch (err) {
            alert('শেখানো ব্যর্থ: ' + err.message);
        }
    },

    async ignoreQuery(queryId) {
        const fd = new FormData();
        fd.append('query_id', queryId);
        await fetch('api_ai_brain.php?action=ignore_unanswered', { method: 'POST', body: fd });
        if (AiBrainDesk) AiBrainDesk.loadUnanswered();
    }
};

window.AiBrainTeach = AiBrainTeach;
// Proxy to AiBrainDesk for backward compatibility
if (typeof AiBrainDesk !== 'undefined') {
    AiBrainDesk.renderUnanswered = (q) => AiBrainTeach.renderUnanswered(q);
    AiBrainDesk.openTeachModal = (id) => AiBrainTeach.openTeachModal(id);
    AiBrainDesk.submitTeachAi = (e) => AiBrainTeach.submitTeachAi(e);
    AiBrainDesk.ignoreQuery = (id) => AiBrainTeach.ignoreQuery(id);
}
