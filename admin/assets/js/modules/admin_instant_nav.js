/**
 * Admin Instant Navigation & Prefetch Module (FAANG Standard)
 * Ultra-responsive 0ms click feel via debounced 85ms hover intent and touch pre-warm.
 * Strictly Rule 3 Compliant (< 90 lines).
 * 
 * @package Khajurabazar
 * @version 3.520.0
 */

(function (window, document) {
    'use strict';

    if (window.__adminInstantNavInitialized) return;
    window.__adminInstantNavInitialized = true;

    const prefetched = new Set();
    const currentPath = window.location.pathname.split('/').pop() || 'index.php';
    let hoverTimer = null;
    let prefetchCount = 0;
    const MAX_PREFETCH_PER_SESSION = 15;

    function prefetchUrl(url) {
        if (!url || typeof url !== 'string' || prefetchCount >= MAX_PREFETCH_PER_SESSION) return;
        try {
            const parsed = new URL(url, window.location.href);
            if (parsed.origin !== window.location.origin) return;
            const path = parsed.pathname.split('/').pop();
            if (!path || path === currentPath || prefetched.has(parsed.href)) return;
            if (path.includes('logout') || path.includes('api') || path.includes('trash') || path.includes('delete')) return;

            prefetched.add(parsed.href);
            prefetchCount++;

            // Native Browser Cache Speculative Document Prefetch
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = parsed.href;
            link.as = 'document';
            document.head.appendChild(link);
        } catch (_) {}
    }

    function initInstantNav() {
        // Debounced 85ms Hover-Intent Listener (Eliminates accidental hover barrage)
        document.addEventListener('mouseover', (e) => {
            const anchor = e.target?.closest?.('a[href]');
            if (!anchor || !anchor.href || anchor.target) return;
            clearTimeout(hoverTimer);
            hoverTimer = setTimeout(() => {
                prefetchUrl(anchor.href);
            }, 85);
        }, { passive: true });

        document.addEventListener('mouseout', (e) => {
            const anchor = e.target?.closest?.('a[href]');
            if (anchor) {
                clearTimeout(hoverTimer);
            }
        }, { passive: true });

        // Touchstart listener for instant pre-touch warming on mobile
        document.addEventListener('touchstart', (e) => {
            const anchor = e.target?.closest?.('a[href]');
            if (anchor && anchor.href && !anchor.target) {
                prefetchUrl(anchor.href);
            }
        }, { passive: true });

        // Idle prefetch for high-priority navigation links & core hubs
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(() => {
                const coreHubs = ['orders.php', 'courier_hub.php', 'duplicates.php', 'abandoned_carts.php', 'rto_radar.php'];
                coreHubs.forEach(h => prefetchUrl(h));
                const topLinks = document.querySelectorAll('a[data-prefetch]');
                topLinks.forEach(l => prefetchUrl(l.href));
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initInstantNav);
    } else {
        initInstantNav();
    }
})(window, document);
