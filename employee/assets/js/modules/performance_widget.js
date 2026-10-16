/**
 * Performance & Gamification Widget Client Controller
 * Strictly < 190 lines (Rule 3 compliant).
 */

const PerformanceWidget = (() => {
    let syncTimer = null;

    function init() {
        // Subscribe to OrderSyncBus events
        if (window.OrderSyncBus && typeof window.OrderSyncBus.subscribe === 'function') {
            window.OrderSyncBus.subscribe((evt) => {
                if (evt && (evt.type === 'order_status_changed' || evt.type === 'order_updated')) {
                    debouncedSync();
                }
            });
        }

        // Periodic light sync every 60 seconds
        setInterval(() => sync(false), 60000);
    }

    function debouncedSync() {
        clearTimeout(syncTimer);
        syncTimer = setTimeout(() => sync(false), 600);
    }

    function toggleLeaderboard() {
        const panel = document.getElementById('dt-leaderboard-panel');
        if (!panel) return;
        panel.classList.toggle('hidden');
    }

    async function sync(showFeedback = false) {
        try {
            const res = await fetch('ajax_get_performance.php', {
                method: 'GET',
                headers: { 'Cache-Control': 'no-cache' }
            });
            const data = await res.json();
            if (!data.success || !data.metrics) return;

            renderMetrics(data.metrics);
            if (data.leaderboard) {
                renderLeaderboard(data.leaderboard);
            }

            if (showFeedback && typeof showToast === 'function') {
                showToast('পারফরম্যান্স ও লিডারবোর্ড হালনাগাদ হয়েছে!', 'success');
            }
        } catch (err) {
            console.warn('[PerformanceWidget] sync error:', err);
        }
    }

    function renderMetrics(m) {
        const setTxt = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };

        setTxt('dt-confirmed-count', m.today_confirmed || 0);
        setTxt('dt-target-count', (m.target_count || 50) + ' টি');
        setTxt('dt-percentage', (m.target_percentage || 0) + '%');
        setTxt('dt-remaining-count', m.remaining_count || 0);
        setTxt('dt-pending-count', m.today_pending || 0);
        setTxt('dt-onhold-count', m.today_on_hold || 0);

        // Progress bar width
        const bar = document.getElementById('dt-progress-bar');
        if (bar) {
            const pct = Math.max(4, Math.min(100, Number(m.target_percentage) || 0));
            bar.style.width = pct + '%';
        }

        // Tier badge
        const badge = document.getElementById('dt-tier-badge');
        if (badge && m.tier_label && m.badge_class) {
            badge.textContent = m.tier_label;
            badge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border ' + m.badge_class;
        }

        // Urgent next lead card
        const urgentCard = document.getElementById('dt-urgent-card');
        if (urgentCard) {
            const next = m.next_urgent_order;
            if (next && next.customer_phone) {
                const cleanPhone = String(next.customer_phone).replace(/\D/g, '');
                urgentCard.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black text-emerald-800 dark:text-emerald-300 uppercase tracking-wider flex items-center gap-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                            ⚡ পরবর্তী জরুরি কল
                        </span>
                        <span class="text-[10px] font-mono font-bold text-emerald-700 dark:text-emerald-400">#${esc(next.order_number)}</span>
                    </div>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-black text-gray-900 dark:text-white truncate">${esc(next.customer_name)}</div>
                            <div class="text-[11px] font-mono font-bold text-emerald-700 dark:text-emerald-400">${esc(next.customer_phone)}</div>
                        </div>
                        <a href="tel:${cleanPhone}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-black text-xs shadow-xs transition shrink-0">
                            <i class="fas fa-phone"></i> ডায়াল
                        </a>
                    </div>
                `;
            } else {
                urgentCard.innerHTML = `
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-black text-emerald-800 dark:text-emerald-300 uppercase tracking-wider">⚡ পরবর্তী জরুরি কল</span>
                    </div>
                    <div class="text-[11px] text-gray-500 dark:text-gray-400 italic py-1 mt-1">
                        কোনো পেন্ডিং অর্ডার নেই!
                    </div>
                `;
            }
        }
    }

    function renderLeaderboard(board) {
        const tbody = document.getElementById('dt-leaderboard-tbody');
        if (!tbody) return;
        if (!board.length) {
            tbody.innerHTML = '<tr><td colspan="4" class="p-4 text-center text-gray-400">আজকের কোনো ডাটা পাওয়া যায়নি।</td></tr>';
            return;
        }

        tbody.innerHTML = board.map(b => `
            <tr class="hover:bg-amber-50/40 dark:hover:bg-slate-800/40 transition">
                <td class="p-2.5 text-center font-black text-sm">${b.medal || '#'}</td>
                <td class="p-2.5 font-bold text-gray-900 dark:text-white">${esc(b.employee_name)}</td>
                <td class="p-2.5 text-center font-black text-emerald-600 dark:text-emerald-400">${Number(b.today_confirmed || 0)} টি</td>
                <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300">${Number(b.delivery_ratio || 0)}%</td>
            </tr>
        `).join('');
    }

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    document.addEventListener('DOMContentLoaded', init);

    return {
        init,
        sync,
        toggleLeaderboard,
    };
})();

window.PerformanceWidget = PerformanceWidget;
