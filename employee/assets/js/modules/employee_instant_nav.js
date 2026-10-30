/**
 * Employee Instant Universal Zero-Reload Turbo SPA Navigation Engine
 * High-performance 0ms DOM swap, speculative in-memory prefetch cache,
 * URL history synchronization, and seamless lifecycle management.
 * 
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 280 lines).
 * @package Khajurabazar Employee Portal
 * @version 3.778.0
 */
(function(window, document) {
    'use strict';

    if (window.__employeeTurboSpaInitialized) return;
    window.__employeeTurboSpaInitialized = true;

    const CACHE_TTL_MS = 180000; // 3 minutes
    const MAX_CACHE_ENTRIES = 20;
    const spaCache = new Map(); // url -> { html, title, timestamp }
    let progressBar = null;
    let progressTimer = null;
    let prewarmDebounceTimer = null;
    let isNavigating = false;

    // 1. Initialize Top Micro-Progress Bar
    function initProgressBar() {
        if (progressBar || !document.body) return;
        progressBar = document.createElement('div');
        progressBar.id = 'employee-instant-progress-bar';
        progressBar.style.cssText = [
            'position: fixed', 'top: 0', 'left: 0', 'width: 0%', 'height: 3px',
            'background: linear-gradient(90deg, #ea580c, #f97316, #fbbf24)',
            'box-shadow: 0 0 10px rgba(249, 115, 22, 0.7)', 'z-index: 99999',
            'transition: width 180ms ease-out, opacity 200ms ease-out',
            'pointer-events: none', 'opacity: 0'
        ].join(';');
        document.body.appendChild(progressBar);
    }

    function startProgress() {
        initProgressBar();
        if (!progressBar) return;
        clearTimeout(progressTimer);
        progressBar.style.opacity = '1';
        progressBar.style.width = '25%';
        progressTimer = setTimeout(() => {
            if (progressBar) progressBar.style.width = '70%';
        }, 100);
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

        // Strictly internal employee portal routes
        if (!parsed.pathname.includes('/employee/')) return false;
        if (parsed.pathname.includes('logout.php') || parsed.pathname.includes('switch_back.php')) return false;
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

    // 4. Update Employee Sidebar Active Item State
    function updateSidebarActiveState(targetUrl) {
        try {
            const parsedTarget = new URL(targetUrl, window.location.href);
            const targetScript = parsedTarget.pathname.split('/').pop() || 'orders.php';

            document.querySelectorAll('aside a[href]').forEach(el => {
                const h = el.getAttribute('href') || '';
                const scriptName = h.split('?')[0].split('/').pop();
                if (scriptName && scriptName === targetScript) {
                    el.classList.add('bg-orange-600', 'text-white', 'font-bold');
                    el.classList.remove('text-slate-600', 'hover:bg-slate-100');
                } else if (scriptName) {
                    el.classList.remove('bg-orange-600', 'text-white', 'font-bold');
                }
            });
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
            console.warn('[EmployeeTurboSPA] Fallback to native navigation:', e.message);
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

        // 3b. Sync Teleport-Safe Root Modals (0ms retention across views)
        const rootModalIds = ['orderEditModal', 'orderModal', 'statusModal', 'whatsappModal', 'orderEntryChoiceModal', 'manualOrderModal', 'assignedPagesModal'];
        rootModalIds.forEach(id => {
            const incModal = doc.getElementById(id);
            const curModal = document.getElementById(id);
            if (incModal) {
                if (curModal) {
                    curModal.innerHTML = incModal.innerHTML;
                    if (incModal.className) curModal.className = incModal.className;
                } else if (document.body) {
                    document.body.appendChild(incModal.cloneNode(true));
                }
            }
        });

        // 4. Update Sidebar Highlights
        updateSidebarActiveState(targetUrl);

        // 5. Execute Inline / Injected Scripts
        const scripts = currentMain.querySelectorAll('script');
        scripts.forEach(oldScript => {
            const newScript = document.createElement('script');
            Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
            newScript.textContent = oldScript.textContent;
            document.body.appendChild(newScript);
            newScript.remove();
        });

        // 5b. Dynamically load any missing external scripts
        doc.querySelectorAll('body script[src]').forEach(s => {
            const src = s.getAttribute('src');
            if (src && !document.querySelector(`script[src="${src}"]`)) {
                const sc = document.createElement('script');
                sc.src = src;
                document.body.appendChild(sc);
            }
        });

        // 6. Re-initialize Alpine.js if present
        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
            try { window.Alpine.initTree(currentMain); } catch (_) {}
        }

        // 7. Scroll reset
        currentMain.scrollTop = 0;
        window.scrollTo(0, 0);

        // 8. Dispatch Lifecycle Custom Events
        document.dispatchEvent(new CustomEvent('turbo:load', { detail: { url: targetUrl } }));
        window.dispatchEvent(new Event('resize'));
    }

    // 6. Global Event Listeners
    function setupListeners() {
        initProgressBar();

        // Hover & touch pre-warming (65ms debounce)
        document.addEventListener('pointerenter', (e) => {
            const anchor = e.target.closest('a');
            if (!isEligibleLink(anchor)) return;
            clearTimeout(prewarmDebounceTimer);
            prewarmDebounceTimer = setTimeout(() => prefetch(anchor.href), 65);
        }, { passive: true, capture: true });

        document.addEventListener('touchstart', (e) => {
            const anchor = e.target.closest('a');
            if (isEligibleLink(anchor)) prefetch(anchor.href);
        }, { passive: true, capture: true });

        // Click Interception
        document.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
            const anchor = e.target.closest('a');
            if (!isEligibleLink(anchor)) return;

            e.preventDefault();
            const targetUrl = anchor.href;

            if (cleanUrl(targetUrl) === cleanUrl(window.location.href)) {
                spaCache.delete(cleanUrl(targetUrl));
            }
            navigate(targetUrl, true);
        }, { capture: true });

        // Browser Back / Forward History (popstate)
        window.addEventListener('popstate', (e) => {
            const targetUrl = (e.state && e.state.url) ? e.state.url : window.location.href;
            navigate(targetUrl, false);
        });

        // Prime the current page in cache
        const initialUrl = cleanUrl(window.location.href);
        const main = document.querySelector('main');
        if (initialUrl && main) {
            spaCache.set(initialUrl, { html: document.documentElement.outerHTML, timestamp: Date.now() });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupListeners);
    } else {
        setupListeners();
    }
})(window, document);
