/**
 * KhajuraBazar Post Comment Hub & 20-Hour Bump Client Controller
 * 
 * Strict Line Limit: < 180 lines
 */

var CommentsHub = {
    allComments: [],
    activeFilter: 'all',
    searchQuery: '',

    init() {
        this.loadComments(false);
    },

    async loadComments(withSpin = false) {
        const icon = document.getElementById('iconRefreshComments');
        if (withSpin && icon) icon.classList.add('fa-spin');
        try {
            const res = await fetch('api_inbox_comments.php?action=load_comments');
            const data = await res.json();
            if (data.success) {
                this.allComments = data.comments || [];
                this.updateKpis(this.allComments);
                this.applyFilters();
            }
        } catch (e) {
            console.error('Failed to load comments', e);
        } finally {
            if (icon) icon.classList.remove('fa-spin');
        }
    },

    setFilter(filter) {
        this.activeFilter = filter || 'all';
        document.querySelectorAll('#commentFilterChips button').forEach(btn => {
            const isSel = btn.dataset.filter === this.activeFilter;
            btn.className = isSel
                ? 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-orange-500 text-white transition cursor-pointer'
                : 'px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-600 hover:bg-slate-200 transition cursor-pointer';
        });
        this.applyFilters();
    },

    setSearch(q) {
        this.searchQuery = String(q || '').trim().toLowerCase();
        this.applyFilters();
    },

    applyFilters() {
        let filtered = this.allComments;
        if (this.activeFilter !== 'all') {
            filtered = filtered.filter(c => c.bump_status === this.activeFilter);
        }
        if (this.searchQuery) {
            const q = this.searchQuery;
            filtered = filtered.filter(c =>
                String(c.commenter_name || '').toLowerCase().includes(q) ||
                String(c.comment_text || '').toLowerCase().includes(q) ||
                String(c.product_name || '').toLowerCase().includes(q) ||
                String(c.post_id || '').toLowerCase().includes(q)
            );
        }
        this.renderTable(filtered);
    },

    updateKpis(list) {
        document.getElementById('kpiTotalComments').innerText = list.length;
        document.getElementById('kpiInboxPushed').innerText = list.filter(c => c.inbox_conversation_id).length;
        document.getElementById('kpiScheduledBumps').innerText = list.filter(c => c.bump_status === 'scheduled').length;
        document.getElementById('kpiConverted').innerText = list.filter(c => c.bump_status === 'cancelled_converted').length;
    },

    renderTable(list) {
        const tbody = document.getElementById('commentsTableBody');
        if (!tbody) return;

        if (list.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-12 text-center text-slate-400">কোনো কমেন্ট পাওয়া যায়নি। উপরে থেকে টেস্ট কমেন্ট পোস্ট করুন!</td></tr>';
            return;
        }

        tbody.innerHTML = list.map(c => {
            const bumpBadge = c.bump_status === 'sent'
                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-100 text-purple-800">✓ বাম্প পাঠানো হয়েছে</span>'
                : (c.bump_status === 'cancelled_converted'
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">🎉 অর্ডার কনভার্টেড</span>'
                    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">⏳ ২০ঘণ্টা শিডিউল্ড</span>');

            return `
                <tr class="hover:bg-slate-50 transition">
                    <td class="py-3 px-2.5">
                        <strong class="text-slate-900 block">${this.escapeHtml(c.commenter_name)}</strong>
                        <span class="text-[10px] text-slate-400 font-mono">${this.escapeHtml(c.post_id)}</span>
                    </td>
                    <td class="py-3 px-2.5 max-w-xs">
                        <p class="text-slate-700 line-clamp-2">${this.escapeHtml(c.comment_text)}</p>
                        <span class="text-[10px] text-slate-400">${this.formatTime(c.created_at)}</span>
                    </td>
                    <td class="py-3 px-2.5 max-w-xs hidden lg:table-cell">
                        <p class="text-emerald-700 line-clamp-2 font-medium">${this.escapeHtml(c.public_reply_text || '—')}</p>
                    </td>
                    <td class="py-3 px-2.5 hidden lg:table-cell">
                        <span class="font-bold text-slate-800 block truncate">${this.escapeHtml(c.product_name || 'পণ্য')}</span>
                        <span class="text-rose-600 font-black">৳${c.product_price || 0}</span>
                    </td>
                    <td class="py-3 px-2.5">
                        ${bumpBadge}
                        <span class="block text-[10px] text-slate-400 mt-0.5">${this.formatTime(c.reminder_bump_at)}</span>
                    </td>
                    <td class="py-3 px-2.5 text-right">
                        ${c.bump_status === 'scheduled' ? `
                            <button type="button" onclick="CommentsHub.triggerBump(${c.id})" class="px-2.5 py-1 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-xl font-bold text-[11px] transition shadow-xs active:scale-95">
                                ⚡ বাম্প পাঠান
                            </button>
                        ` : `
                            <span class="text-[10px] text-slate-400 font-bold">সম্পন্ন</span>
                        `}
                    </td>
                </tr>
            `;
        }).join('');
    },

    openSimulateModal() {
        document.getElementById('modalSimulateComment').classList.remove('hidden');
    },

    async submitSimulation() {
        const btn = document.getElementById('btnSubmitSimComment');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> কমেন্ট প্রসেস হচ্ছে...';

        try {
            const name = document.getElementById('simCommenterName').value;
            const pid = document.getElementById('simProductId').value;
            const text = document.getElementById('simCommentText').value;

            const formData = new FormData();
            formData.append('name', name);
            formData.append('product_id', pid);
            formData.append('comment_text', text);

            const res = await fetch('api_inbox_comments.php?action=simulate_comment', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                document.getElementById('modalSimulateComment').classList.add('hidden');
                this.loadComments();
            } else {
                alert(data.message || 'সিমুলেশন ব্যর্থ হয়েছে');
            }
        } catch (e) {
            console.error('Simulation error', e);
        } finally {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    },

    async triggerBump(commentId) {
        if (!confirm('আপনি কি এই গ্রাহককে এখনই ২০-ঘণ্টা রিমাইন্ডার বাম্প মেসেজ পাঠাতে চান?')) return;

        try {
            const formData = new FormData();
            formData.append('comment_id', commentId);

            const res = await fetch('api_inbox_comments.php?action=trigger_bump', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                this.loadComments();
            }
        } catch (e) {
            console.error('Trigger bump error', e);
        }
    },

    async triggerAllDueBumps() {
        const btn = document.getElementById('btnBulkBump');
        const orig = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেস হচ্ছে...'; }
        try {
            const res = await fetch('api_inbox_comments.php?action=trigger_bump', { method: 'POST' });
            const data = await res.json();
            if (data.success) {
                this.loadComments(true);
            } else {
                alert(data.message || 'কোনো পেন্ডিং বাম্প পাওয়া যায়নি।');
            }
        } catch (e) {
            console.error('Bulk bump error', e);
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = orig; }
        }
    },

    formatTime(str) {
        if (!str) return '';
        const d = new Date(str);
        return isNaN(d) ? str : d.toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
    },

    escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'})[m]);
    }
};

window.CommentsHub = CommentsHub;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => CommentsHub.init());
} else {
    CommentsHub.init();
}
