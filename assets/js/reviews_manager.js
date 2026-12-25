/**
 * reviews_manager.js - Customer Reviews & NPS Hub Controller
 * Manages live review moderation, NPS analytics, and 1-click WhatsApp invites.
 * Strict Line Limit: < 200 lines (Global Rule 3).
 */

var ReviewsManager = {
    currentFilter: 'all',

    init() {
        this.loadStats();
        this.loadReviews();
        this.bindEvents();
    },

    bindEvents() {
        const search = document.getElementById('reviewSearchInput');
        if (search && !search.dataset.reviewsBound) {
            search.dataset.reviewsBound = '1';
            search.addEventListener('input', () => this.debounce(() => this.loadReviews(), 300)());
        }
        if (!window.__reviewsEscBound) {
            window.__reviewsEscBound = true;
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') document.getElementById('modalInvite')?.classList.add('hidden');
            });
        }
    },

    debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    },

    setFilter(filter) {
        this.currentFilter = filter;
        document.querySelectorAll('.filter-tab-btn').forEach(btn => {
            const isActive = btn.dataset.filter === filter;
            btn.classList.toggle('bg-orange-600', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('bg-white', !isActive);
            btn.classList.toggle('text-slate-600', !isActive);
            btn.classList.toggle('border', !isActive);
            btn.classList.toggle('border-slate-200', !isActive);
        });
        this.loadReviews();
    },

    async loadStats() {
        try {
            const res = await fetch('api_reviews.php?action=stats');
            const data = await res.json();
            if (data.success && data.stats) {
                const s = data.stats;
                document.getElementById('kpiAvgRating').textContent = `${s.avg_rating} ★`;
                document.getElementById('kpiTotalReviews').textContent = s.total_reviews;
                document.getElementById('kpiNpsScore').textContent = `${s.nps_score > 0 ? '+' : ''}${s.nps_score}%`;
                document.getElementById('kpiPendingReviews').textContent = s.pending_count;
            }
        } catch (e) {
            console.error('Failed to load stats:', e);
        }
    },

    async loadReviews() {
        const container = document.getElementById('reviewsContainer');
        if (!container) return;

        const search = document.getElementById('reviewSearchInput')?.value.trim() || '';
        let url = `api_reviews.php?action=list&search=${encodeURIComponent(search)}`;
        if (this.currentFilter === 'pending') url += '&status=pending';
        else if (this.currentFilter === 'published') url += '&status=published';
        else if (this.currentFilter === '5') url += '&rating=5';
        else if (this.currentFilter === 'low') url += '&rating=2';

        try {
            const res = await fetch(url);
            const data = await res.json();
            const reviews = data.reviews || [];

            if (reviews.length === 0) {
                container.innerHTML = `<div class="col-span-full py-12 text-center text-slate-400 text-xs">
                    <i class="fa-solid fa-star-half-stroke text-3xl mb-2 text-slate-300 block"></i>
                    কোনো রিভিউ পাওয়া যায়নি।
                </div>`;
                return;
            }

            container.innerHTML = reviews.map(r => this.renderCard(r)).join('');
        } catch (e) {
            container.innerHTML = `<div class="col-span-full py-8 text-center text-rose-500 text-xs">ডাটা লোড ব্যর্থ হয়েছে।</div>`;
        }
    },

    renderCard(r) {
        const stars = Array.from({ length: 5 }, (_, i) => 
            `<i class="fa-solid fa-star ${i < r.rating ? 'text-amber-400' : 'text-slate-200'}"></i>`
        ).join('');

        const isPublished = (r.status === 'published');
        const cleanPhone = (r.customer_phone || '').replace(/\D/g, '');
        const waTarget = cleanPhone.startsWith('88') ? cleanPhone : (cleanPhone.startsWith('0') ? '88' + cleanPhone : '880' + cleanPhone);
        const waUrl = `https://wa.me/${waTarget}`;

        return `
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs flex flex-col justify-between space-y-3 hover:shadow-md transition">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-1.5 text-xs">${stars}</div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase ${isPublished ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}">
                            ${isPublished ? '✓ প্রকাশিত' : 'অপেক্ষমাণ'}
                        </span>
                    </div>

                    <p class="text-xs text-slate-800 font-medium leading-relaxed">
                        "${this.escape(r.review_text || 'পণ্যটি খুব ভালো লেগেছে!')}"
                    </p>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <div class="flex items-center justify-between text-[11px]">
                        <div>
                            <h4 class="font-bold text-slate-900">${this.escape(r.customer_name)}</h4>
                            <span class="text-slate-400 font-mono text-[10px]">${this.escape(r.customer_phone)}</span>
                        </div>
                        <span class="text-slate-400 text-[10px] font-mono">#${this.escape(r.order_number)}</span>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1">
                        <a href="${waUrl}" target="_blank" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg text-[10px] font-bold transition flex items-center gap-1">
                            <i class="fa-brands fa-whatsapp"></i> <span>চ্যাট</span>
                        </a>
                        <div class="flex items-center gap-1">
                            <button onclick="ReviewsManager.toggleStatus(${r.id}, '${isPublished ? 'hidden' : 'published'}')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold transition ${isPublished ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'bg-emerald-600 text-white hover:bg-emerald-700'}">
                                ${isPublished ? 'হাইড' : 'পাবলিশ'}
                            </button>
                            <button onclick="ReviewsManager.deleteReview(${r.id})" class="px-2 py-1 text-slate-400 hover:text-rose-600 text-xs transition">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    },

    async toggleStatus(id, newStatus) {
        const fd = new FormData();
        fd.append('id', id);
        fd.append('status', newStatus);

        const res = await fetch('api_reviews.php?action=toggle_status', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            this.loadReviews();
            this.loadStats();
        }
    },

    async deleteReview(id) {
        if (!confirm('আপনি কি নিশ্চিতভাবে এই রিভিউটি মুছে ফেলতে চান?')) return;
        const fd = new FormData();
        fd.append('id', id);

        const res = await fetch('api_reviews.php?action=delete', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            this.loadReviews();
            this.loadStats();
        }
    },

    escape(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }
};

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => ReviewsManager.init());
else ReviewsManager.init();
