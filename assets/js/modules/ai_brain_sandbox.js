/**
 * AI Brain Desk - Interactive Sandbox Tester Module
 * Handles question simulation, confidence scoring, routing badge, and reply display.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const AiBrainSandbox = {
        async runSandboxTest(escapeFn) {
            const $ = (id) => document.getElementById(id);
            const escape = escapeFn || (s => String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m])));
            const q = $('sandboxQuestionInput')?.value?.trim();
            if (!q) return alert('অনুগ্রহ করে একটি প্রশ্ন লিখুন।');

            const resultBox = $('sandboxResultBox'), snippetEl = $('sandboxSnippetText'), replyEl = $('sandboxReplyText');
            resultBox?.classList.remove('hidden');
            if (snippetEl) snippetEl.textContent = 'নলেজ রুলস সার্চ হচ্ছে...';
            if (replyEl) replyEl.textContent = 'এআই উত্তর প্রস্তুত করছে...';

            const fd = new FormData();
            fd.append('question', q);
            try {
                const res = await fetch('api_ai_brain.php?action=test_brain', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.success || !data.result?.ok) throw new Error(data.message || data.result?.error);
                const r = data.result, conf = parseInt(r.confidence, 10) || 0;

                const confText = $('sandboxConfidenceText'), confBar = $('sandboxConfidenceBar'), badge = $('sandboxRoutingBadge');
                const kwEl = $('sandboxMatchedKw'), reasonEl = $('sandboxReasonText');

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
                        ? '<strong class="text-slate-700">ম্যাচড কিওয়ার্ড:</strong> ' + r.matched_keywords.map(k => `<code class="px-1.5 py-0.2 bg-slate-200 text-slate-800 rounded font-bold">${escape(k)}</code>`).join(' ') : '';
                }
                if (reasonEl) reasonEl.textContent = r.reason || '';
                if (snippetEl) snippetEl.textContent = r.knowledge_snippet || '(কোনো সরাসরি নলেজ রুল মেলেনি)';
                if (replyEl) replyEl.textContent = r.reply;
            } catch (err) {
                if (replyEl) replyEl.textContent = 'টেস্ট ত্রুটি: ' + err.message;
            }
        }
    };

    window.AiBrainSandbox = AiBrainSandbox;
})(window);
