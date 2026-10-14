/**
 * Admin Instant Navigation & Speculative Pre-warming Engine
 * Eliminates click delay and provides instant native top progress bar feedback.
 * 
 * @package Khajurabazar Admin
 * @version 3.238.0
 */
(function() {
    'use strict';

    if (window.__adminInstantNavInitialized) return;
    window.__adminInstantNavInitialized = true;

    const prefetchedUrls = new Set();
    let progressBar = null;
    let progressTimer = null;

    // 1. Initialize Top Progress Bar
    function initProgressBar() {
        if (progressBar) return;
        progressBar = document.createElement('div');
        progressBar.id = 'admin-instant-progress-bar';
        progressBar.style.cssText = [
            'position: fixed',
            'top: 0',
            'left: 0',
            'width: 0%',
            'height: 3px',
            'background: linear-gradient(90deg, #ea580c, #f97316, #fbbf24)',
            'box-shadow: 0 0 10px rgba(249, 115, 22, 0.7)',
            'z-index: 99999',
            'transition: width 200ms ease-out, opacity 250ms ease-out',
            'pointer-events: none',
            'opacity: 0'
        ].join(';');
        document.body.appendChild(progressBar);
    }

    function startProgress() {
        if (!progressBar) initProgressBar();
        clearTimeout(progressTimer);
        progressBar.style.opacity = '1';
        progressBar.style.width = '15%';

        progressTimer = setTimeout(() => {
            progressBar.style.width = '60%';
            progressTimer = setTimeout(() => {
                progressBar.style.width = '85%';
            }, 300);
        }, 120);
    }

    function finishProgress() {
        if (!progressBar) return;
        clearTimeout(progressTimer);
        progressBar.style.width = '100%';
        setTimeout(() => {
            progressBar.style.opacity = '0';
            setTimeout(() => {
                progressBar.style.width = '0%';
            }, 250);
        }, 200);
    }

    // 2. Speculative Prefetcher
    function prefetchUrl(url) {
        if (!url || prefetchedUrls.has(url)) return;
        try {
            const parsed = new URL(url, window.location.href);
            // Only prefetch same-origin internal admin pages
            if (parsed.origin !== window.location.origin) return;
            if (!parsed.pathname.includes('/admin/')) return;
            if (parsed.pathname.endsWith('.php') || parsed.pathname.endsWith('/')) {
                prefetchedUrls.add(url);
                const link = document.createElement('link');
                link.rel = 'prefetch';
                link.href = parsed.href;
                link.as = 'document';
                document.head.appendChild(link);
            }
        } catch (e) {}
    }

    // 3. Hover & Touch Pre-warming
    function handleLinkPrewarm(e) {
        if (!e || !e.target || typeof e.target.closest !== 'function') return;
        const anchor = e.target.closest('a');
        if (!anchor || !anchor.href) return;
        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;
        prefetchUrl(anchor.href);
    }

    // 4. Click Feedback Handler
    function handleLinkClick(e) {
        if (e.defaultPrevented || e.button !== 0) return;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (!e || !e.target || typeof e.target.closest !== 'function') return;

        const anchor = e.target.closest('a');
        if (!anchor || !anchor.href) return;
        if (anchor.target && anchor.target !== '_self') return;
        if (anchor.hasAttribute('download')) return;

        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:')) return;

        try {
            const parsed = new URL(anchor.href, window.location.href);
            if (parsed.origin === window.location.origin && parsed.pathname.includes('/admin/')) {
                // If it's the exact same page without query diff, let normal browser handle
                if (parsed.pathname === window.location.pathname && parsed.search === window.location.search) {
                    return;
                }
                startProgress();
            }
        } catch (err) {}
    }

    // 5. Idle Prefetch for Common Hubs (orders.php)
    function idlePrewarmHubs() {
        const hubs = ['/admin/orders.php', '/admin/index.php'];
        hubs.forEach(hub => {
            if (window.location.pathname !== hub) {
                prefetchUrl(hub);
            }
        });
    }

    // Mount listeners
    document.addEventListener('DOMContentLoaded', () => {
        initProgressBar();

        document.addEventListener('pointerenter', handleLinkPrewarm, { passive: true, capture: true });
        document.addEventListener('touchstart', handleLinkPrewarm, { passive: true, capture: true });
        document.addEventListener('click', handleLinkClick, { capture: true });

        // Idle prefetch after 1.2 seconds of initial load
        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(idlePrewarmHubs, { timeout: 2500 });
        } else {
            setTimeout(idlePrewarmHubs, 1500);
        }
    });

    // Reset progress on bfcache restore
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) finishProgress();
    });
})();
