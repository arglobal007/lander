/**
 * Admin Instant Universal Zero-Reload Turbo SPA Navigation Engine
 * High-performance 0ms DOM swap, speculative in-memory prefetch cache,
 * URL history synchronization, and seamless lifecycle management.
 * 
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 280 lines).
 * @package Khajurabazar Admin
 * @version 3.778.0
 */
(function(window, document) {
    'use strict';

    if (window.__adminTurboSpaInitialized) return;
    window.__adminTurboSpaInitialized = true;

    const CACHE_TTL_MS = 180000; // 3 minutes
    const MAX_CACHE_ENTRIES = 25;
    const spaCache = new Map(); // url -> { html, title, timestamp }
    let progressBar = null;
    let progressTimer = null;
    let prewarmDebounceTimer = null;
    let isNavigating = false;

    // 1. Top Micro-Progress Bar
    function initProgressBar() {
        if (progressBar || !document.body) return;
        progressBar = document.createElement('div');
        progressBar.id = 'admin-instant-progress-bar';
        progressBar.style.cssText = 'position:fixed;top:0;left:0;width:0%;height:3px;background:linear-gradient(90deg,#ea580c,#f97316,#fbbf24);box-shadow:0 0 10px rgba(249,115,22,0.7);z-index:99999;transition:width 180ms ease-out,opacity 200ms ease-out;pointer-events:none;opacity:0;';
        document.body.appendChild(progressBar);
    }
    function startProgress() {
        initProgressBar();
        if (!progressBar) return;
        clearTimeout(progressTimer);
        progressBar.style.opacity = '1';
        progressBar.style.width = '25%';
        progressTimer = setTimeout(() => { if (progressBar) progressBar.style.width = '70%'; }, 100);
    }
    function finishProgress() {
        if (!progressBar) return;
        clearTimeout(progressTimer);
        progressBar.style.width = '100%';
        setTimeout(() => {
            if (progressBar) {
                progressBar.style.opacity = '0';
                setTimeout(() => { if (progressBar) progressBar.style.width = '0%'; }, 200);
            }
        }, 150);
    }

    // 2. URL Normalization & Validation Helper
    function cleanUrl(rawUrl) {
        try {
            const u = new URL(rawUrl, window.location.href);
            return u.origin === window.location.origin ? u.href : null;
        } catch (_) { return null; }
    }

    function isEligibleLink(anchor) {
        if (!anchor || !anchor.href) return false;
        if (anchor.target && anchor.target !== '_self') return false;
        if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-turbo') || anchor.hasAttribute('data-no-instant')) return false;
        const href = anchor.getAttribute('href') || '';
        if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('tel:') || href.startsWith('mailto:')) return false;

        const normalized = cleanUrl(anchor.href);
        if (!normalized) return false;
        const parsed = new URL(normalized);

        // Strictly internal admin routes
        if (!parsed.pathname.includes('/admin/')) return false;
        if (parsed.pathname.includes('logout.php') || parsed.pathname.includes('switch_employee.php')) return false;
        return true;
    }

    // 3. Speculative In-Memory Pre-warming
    async function prefetch(url) {
        const fullUrl = cleanUrl(url);
        if (!fullUrl || spaCache.has(fullUrl)) return;
        try {
            const res = await fetch(fullUrl, { headers: { 'X-Requested-With': 'Turbo-SPA' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const text = await res.text();
            if (spaCache.size >= MAX_CACHE_ENTRIES) {
                const oldest = spaCache.keys().next().value;
                spaCache.delete(oldest);
            }
            spaCache.set(fullUrl, { html: text, timestamp: Date.now() });
        } catch (_) {}
    }

    // 4. Update Sidebar Active Item State with exact query parameter discrimination
    function updateSidebarActiveState(targetUrl) {
        try {
            const parsedTarget = new URL(targetUrl, window.location.href);
            const targetScript = parsedTarget.pathname.split('/').pop() || 'index.php';
            const activeClasses = ['sidebar-active-item', 'bg-gradient-to-r', 'from-orange-500', 'via-orange-600', 'to-amber-500', 'text-white', 'font-bold', 'shadow-md', 'shadow-orange-500/25', 'border-l-4', 'border-amber-300', 'ring-1', 'ring-orange-400/40'];
            const inactiveClasses = ['border-l-4', 'border-transparent', 'text-slate-900', 'hover:text-orange-600', 'hover:bg-orange-50/70', 'hover:shadow-2xs'];
            const iconBase = 'w-7 h-7 rounded-lg flex items-center justify-center text-xs shrink-0 shadow-xs ring-1 ring-black/5 group-hover:scale-110 transition-transform duration-150 ';

            const setLinkActiveState = (el, active) => {
                el.classList.remove(...(active ? inactiveClasses : activeClasses));
                el.classList.add(...(active ? activeClasses : inactiveClasses));
                const label = el.querySelector('span[data-i18n-nav]');
                if (label) {
                    label.classList.remove(...(active ? ['font-semibold', 'font-bold', 'text-slate-700', 'text-slate-900', 'group-hover:text-orange-600'] : ['font-black', 'text-white', 'tracking-wide']));
                    label.classList.add(...(active ? ['font-black', 'text-white', 'tracking-wide'] : ['font-semibold', 'text-slate-700', 'group-hover:text-orange-600']));
                }
                const iconBox = el.querySelector('span[data-inactive-box]') || el.querySelector('span.w-7') || el.querySelector('span.w-6\\.5');
                if (iconBox) {
                    iconBox.className = iconBase + (active ? 'bg-white/25 text-white border border-white/40' : (iconBox.dataset.inactiveBox || 'bg-slate-100 text-slate-500 border border-slate-200/60'));
                }
                const badge = el.querySelector('span[data-inactive-badge]');
                if (badge) {
                    badge.className = 'px-2 py-0.5 text-[10px] font-black rounded-full shadow-xs shrink-0 ' + (active ? 'bg-white text-orange-600' : (badge.dataset.inactiveBadge || 'bg-orange-100 text-orange-700'));
                }
            };

            // 1. Reset all active states in sidebar (desktop & mobile)
            document.querySelectorAll('a.sidebar-active-item').forEach(el => setLinkActiveState(el, false));

            // 2. Identify candidate links matching current target script
            const candidates = Array.from(document.querySelectorAll('aside a[href], nav a[href]')).filter(el => {
                try {
                    return (new URL(el.getAttribute('href') || '', window.location.href)).pathname.split('/').pop() === targetScript;
                } catch (_) { return false; }
            });
            if (!candidates.length) return;

            // 3. Find matching link(s) across desktop sidebar & mobile drawer (exact query param precision)
            const exactMatches = candidates.filter(el => {
                const linkUrl = new URL(el.getAttribute('href'), window.location.href);
                let queryMatches = true, hasQuery = false;
                for (const [key, val] of linkUrl.searchParams.entries()) {
                    hasQuery = true;
                    if (parsedTarget.searchParams.get(key) !== val) { queryMatches = false; break; }
                }
                return hasQuery && queryMatches;
            });
            const matchesToActivate = exactMatches.length
                ? exactMatches
                : candidates.filter(el => (new URL(el.getAttribute('href'), window.location.href)).searchParams.size === 0);
            (matchesToActivate.length ? matchesToActivate : [candidates[0]]).forEach(el => setLinkActiveState(el, true));
        } catch (_) {}
    }

    // 5. Core Turbo DOM Swap Engine
    async function navigate(url, isPushState = true) {
        const fullUrl = cleanUrl(url);
        if (!fullUrl || isNavigating) return;

        const currentMain = document.querySelector('main');
        if (!currentMain) {
            window.location.href = fullUrl;
            return;
        }
        window.dispatchEvent(new CustomEvent('admin:close-mobile-drawer'));

        isNavigating = true;
        const cached = spaCache.get(fullUrl);
        const isFresh = cached && (Date.now() - cached.timestamp < CACHE_TTL_MS);

        if (isFresh) {
            applyHtml(cached.html, fullUrl, isPushState);
            isNavigating = false;
            // Silent background revalidation
            fetch(fullUrl, { headers: { 'X-Requested-With': 'Turbo-SPA' }, credentials: 'same-origin' })
                .then(r => r.text())
                .then(txt => spaCache.set(fullUrl, { html: txt, timestamp: Date.now() }))
                .catch(() => {});
            return;
        }

        startProgress();
        try {
            const res = await fetch(fullUrl, { headers: { 'X-Requested-With': 'Turbo-SPA' }, credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const html = await res.text();
            spaCache.set(fullUrl, { html: html, timestamp: Date.now() });
            applyHtml(html, fullUrl, isPushState);
        } catch (e) {
            console.warn('[TurboSPA] Fallback to native navigation:', e.message);
            window.location.href = fullUrl;
        } finally {
            finishProgress();
            isNavigating = false;
        }
    }

    function applyHtml(html, targetUrl, isPushState) {
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newMain = doc.querySelector('main');
        const currentMain = document.querySelector('main');

        if (!newMain || !currentMain) {
            window.location.href = targetUrl;
            return;
        }

        // 1. Update Document Title
        if (doc.title) document.title = doc.title;

        // 2. Update Browser History State
        if (isPushState && window.location.href !== targetUrl) {
            window.history.pushState({ url: targetUrl }, doc.title || '', targetUrl);
        }

        // 3. Smooth 0ms DOM Swap
        currentMain.innerHTML = newMain.innerHTML;
        if (newMain.className) currentMain.className = newMain.className;

        // 4. Update Sidebar Highlights
        updateSidebarActiveState(targetUrl);

        // 5. Execute Injected Scripts Sequentially & Deterministically
        const rawScripts = Array.from(currentMain.querySelectorAll('script'));
        const executableScripts = rawScripts.filter(s => {
            const type = (s.getAttribute('type') || '').toLowerCase();
            return !type || type === 'text/javascript' || type === 'application/javascript';
        });

        // Scroll reset
        currentMain.scrollTop = 0;
        window.scrollTo(0, 0);

        const runScriptsInSequence = async () => {
            for (const oldScript of executableScripts) {
                await new Promise((resolve) => {
                    const newScript = document.createElement('script');
                    Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                    newScript.async = false;
                    if (oldScript.src) {
                        newScript.onload = () => resolve();
                        newScript.onerror = () => resolve();
                        document.body.appendChild(newScript);
                    } else {
                        newScript.textContent = oldScript.textContent;
                        document.body.appendChild(newScript);
                        newScript.remove();
                        resolve();
                    }
                });
            }

            // 6. Re-initialize Alpine.js if present
            if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                try { window.Alpine.initTree(currentMain); } catch (_) {}
            }

            // 7. Dispatch Lifecycle Custom Events AFTER all scripts have executed
            document.dispatchEvent(new CustomEvent('turbo:load', { detail: { url: targetUrl } }));
            window.dispatchEvent(new Event('resize'));
        };

        runScriptsInSequence().catch(() => {});
    }

    // 6. Global Event Listeners
    function setupListeners() {
        initProgressBar();
        document.addEventListener('pointerenter', (e) => {
            const anchor = e.target?.closest?.('a');
            if (!anchor || !isEligibleLink(anchor)) return;
            clearTimeout(prewarmDebounceTimer);
            prewarmDebounceTimer = setTimeout(() => prefetch(anchor.href), 65);
        }, { passive: true, capture: true });

        document.addEventListener('touchstart', (e) => {
            const anchor = e.target?.closest?.('a');
            if (anchor && isEligibleLink(anchor)) prefetch(anchor.href);
        }, { passive: true, capture: true });

        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const anchor = e.target?.closest?.('a');
            if (!anchor || !isEligibleLink(anchor)) return;
            e.preventDefault();
            const targetUrl = anchor.href;
            if (cleanUrl(targetUrl) === cleanUrl(window.location.href)) spaCache.delete(cleanUrl(targetUrl));
            navigate(targetUrl, true);
        }, { capture: true });

        window.addEventListener('popstate', (e) => {
            navigate((e.state && e.state.url) ? e.state.url : window.location.href, false);
        });

        const initialUrl = cleanUrl(window.location.href);
        if (initialUrl && document.querySelector('main')) spaCache.set(initialUrl, { html: document.documentElement.outerHTML, timestamp: Date.now() });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setupListeners);
    else setupListeners();
})(window, document);
