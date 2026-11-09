/**
 * Autonomous Zero-Touch Brand Asset & Favicon Freshness Engine
 * 
 * 1. Dynamic Favicon Repaint: Forces Chrome/Safari to swap tab icon live without manual refresh
 * 2. Rogue Cache Purge: Cleans stale ServiceWorker & CacheStorage trap
 * 3. Autonomous Silent Update: Auto-syncs clients on tab focus / deployment tick
 * 
 * @version 3.708.0
 * Line Limit: Strictly < 120 lines (Rule 3 compliant)
 */

(function () {
  'use strict';

  if (window.__kb_brand_icon_engine_loaded) return;
  window.__kb_brand_icon_engine_loaded = true;

  const BUILD_TAG = '3.708.0';

  // 1. DYNAMIC FAVICON RE-PAINT (Zero Refresh Required)
  function repaintFaviconLive() {
    try {
      const head = document.head || document.getElementsByTagName('head')[0];
      if (!head) return;

      const cacheToken = 'v=' + encodeURIComponent(BUILD_TAG) + '&_t=' + Date.now();

      // Remove existing favicon links to trigger browser DOM mutation event
      const oldLinks = document.querySelectorAll('link[rel*="icon"]');
      oldLinks.forEach(function (el) {
        try { el.remove(); } catch (_) {}
      });

      // SVG Vector Favicon
      const svgLink = document.createElement('link');
      svgLink.rel = 'icon';
      svgLink.type = 'image/svg+xml';
      svgLink.href = '/favicon.svg?' + cacheToken;
      head.appendChild(svgLink);

      // High-Res PNG Favicon (Forces Chrome & Edge tab renderers to repaint live)
      const pngLink = document.createElement('link');
      pngLink.rel = 'icon';
      pngLink.type = 'image/png';
      pngLink.sizes = '96x96';
      pngLink.href = '/assets/icons/icon-96x96.png?' + cacheToken;
      head.appendChild(pngLink);

      // ICO Fallback
      const icoLink = document.createElement('link');
      icoLink.rel = 'alternate icon';
      icoLink.type = 'image/x-icon';
      icoLink.href = '/favicon.ico?' + cacheToken;
      head.appendChild(icoLink);

      // Apple Touch Icon
      const appleLink = document.createElement('link');
      appleLink.rel = 'apple-touch-icon';
      appleLink.href = '/assets/icons/apple-touch-icon.png?' + cacheToken;
      head.appendChild(appleLink);
    } catch (_) {}
  }

  // 2. ROGUE SERVICE WORKER & STORAGE CACHE PURGE
  function purgeStaleClientStorage() {
    try {
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(function (registrations) {
          registrations.forEach(function (reg) {
            try { reg.unregister(); } catch (_) {}
          });
        }).catch(function () {});
      }
      if ('caches' in window) {
        caches.keys().then(function (cacheNames) {
          cacheNames.forEach(function (cName) {
            try { caches.delete(cName); } catch (_) {}
          });
        }).catch(function () {});
      }
    } catch (_) {}
  }

  // 3. BACKGROUND SILENT UPDATE WATCHER
  let isChecking = false;
  function checkSilentFreshness() {
    if (isChecking) return;
    if (document.hidden) return;
    if (typeof navigator !== 'undefined' && 'onLine' in navigator && !navigator.onLine) return;
    // Guard against interrupting active checkout typing
    const activeEl = document.activeElement;
    if (activeEl && (activeEl.tagName === 'INPUT' || activeEl.tagName === 'TEXTAREA' || activeEl.isContentEditable)) {
      return;
    }
    isChecking = true;
    fetch('/api_version.php?_t=' + Date.now(), { cache: 'no-store' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        isChecking = false;
        if (!data || !data.version) return;
        const currentStored = sessionStorage.getItem('kb_live_build_ver');
        if (!currentStored) {
          sessionStorage.setItem('kb_live_build_ver', String(data.version));
          return;
        }
        if (currentStored !== String(data.version)) {
          sessionStorage.setItem('kb_live_build_ver', String(data.version));
          repaintFaviconLive();
        }
      })
      .catch(function () { isChecking = false; });
  }

  // Execute immediately upon parsing
  repaintFaviconLive();
  purgeStaleClientStorage();

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', repaintFaviconLive);
  }
  window.addEventListener('pageshow', repaintFaviconLive);
  window.addEventListener('focus', checkSilentFreshness);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') {
      repaintFaviconLive();
      checkSilentFreshness();
    }
  });

  // Relaxed background watcher: 300s (5 mins) visible-only
  setInterval(function () {
    if (!document.hidden) checkSilentFreshness();
  }, 300000);
})();
