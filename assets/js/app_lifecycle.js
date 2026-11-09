/**
 * KB Desk & Storefront App Lifecycle Engine
 * 1. Pull-To-Refresh Neutralizer (Native App Scroll Geometry)
 * 2. Autonomous Zero-Touch Silent Auto-Updater (FAANG Production Standard)
 * 3. Screen Re-entry Auto-Sync for Staff: 0 Manual Cache Clears Required
 * @version 3.411.0
 * Line Limit: Strictly < 240 lines (Rule 3 safe buffer)
 */

(function () {
  'use strict';

  if (window.__kb_lifecycle_initialized) return;
  window.__kb_lifecycle_initialized = true;

  // 1. HARDWARE-ACCELERATED NATIVE SCROLL GEOMETRY
  try {
    const styleEl = document.createElement('style');
    styleEl.textContent = 'html, body { -webkit-overflow-scrolling: touch; touch-action: manipulation; overscroll-behavior: none !important; overscroll-behavior-y: none !important; }';
    document.head && document.head.appendChild(styleEl);
  } catch (_) {}

  // 2. AUTONOMOUS ZERO-TOUCH AUTO-UPDATER
  let isUpdating = false, pendingUpdateVersion = null, lastCheckTime = 0, lastActiveTime = Date.now();
  const isOperationalWorkspace = Boolean(window.location.pathname.match(/\/(?:employee|admin|superadmin)(?:\/|$)/i));

  // Clean URL parameter _v after successful reload to keep browser address clean
  try {
    if (window.location.search && window.location.search.includes('_v=')) {
      setTimeout(() => {
        const cleanUrl = new URL(window.location.href);
        cleanUrl.searchParams.delete('_v');
        window.history.replaceState({}, document.title, cleanUrl.toString());
      }, 2000);
    }
  } catch (_) {}

  function getCurrentClientVersion() {
    const metaVer = document.querySelector('meta[name="app-version"]');
    if (metaVer && metaVer.getAttribute('content')) {
      const v = metaVer.getAttribute('content').trim();
      if (v) return v;
    }
    const stored = sessionStorage.getItem('kb_app_build_version') || localStorage.getItem('kb_app_build_version');
    return stored ? stored.trim() : '';
  }

  const currentClientVer = getCurrentClientVersion();
  if (currentClientVer) {
    try {
      sessionStorage.setItem('kb_app_build_version', currentClientVer);
      localStorage.setItem('kb_app_build_version', currentClientVer);
    } catch (_) {}
  }

  function isUserInteracting() {
    if (typeof window !== 'undefined') {
      if (window.__kb_lock_reload_until && (Date.now() < window.__kb_lock_reload_until)) return true;
      if (window.__kb_last_copy_time && (Date.now() - window.__kb_last_copy_time < 120000)) return true;
    }
    if (document.body && document.body.getAttribute('data-prevent-auto-reload') === 'true') return true;
    const active = document.activeElement;
    if (active) {
      if (active.getAttribute && active.getAttribute('data-prevent-auto-reload') === 'true') return true;
      const tag = active.tagName ? active.tagName.toLowerCase() : '';
      if (tag === 'input' || tag === 'textarea' || active.isContentEditable) return true;
    }
    const modal = document.querySelector('#orderModal:not(.hidden), #quickEditModal:not(.hidden), [data-prevent-auto-reload="true"]');
    return Boolean(modal && modal.offsetParent !== null);
  }

  async function purgeAllCaches() {
    try {
      if ('caches' in window) {
        const keys = await caches.keys();
        await Promise.all(keys.map(k => caches.delete(k)));
      }
    } catch (_) {}
  }

  // Free staff workspace from rogue service worker cache traps
  if (isOperationalWorkspace && 'serviceWorker' in navigator) {
    navigator.serviceWorker.getRegistrations().then(regs => {
      regs.forEach(r => { try { r.unregister(); } catch (_) {} });
    }).catch(() => {});
    purgeAllCaches();
  }

  function showUpdateNotification() {
    try {
      if (document.getElementById('kb-auto-update-banner')) return;
      const banner = document.createElement('div');
      banner.id = 'kb-auto-update-banner';
      banner.style.cssText = 'position:fixed;top:14px;left:50%;transform:translateX(-50%);z-index:999999;background:linear-gradient(135deg,#059669,#047857);color:#ffffff;padding:8px 18px;border-radius:9999px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:12px;font-weight:700;box-shadow:0 10px 25px -5px rgba(5,150,105,0.4);display:flex;align-items:center;gap:8px;pointer-events:none;transition:opacity 0.3s ease';
      banner.innerHTML = '<span>⚡ নতুন ভার্সনে অটো সিঙ্ক হচ্ছে...</span>';
      (document.body || document.documentElement).appendChild(banner);
    } catch (_) {}
  }

  function executeReload(serverVer, forceImmediate = false) {
    if (isUpdating) return;
    if (!forceImmediate && isUserInteracting()) {
      pendingUpdateVersion = serverVer;
      return;
    }
    isUpdating = true;
    showUpdateNotification();

    purgeAllCaches().then(() => {
      try {
        sessionStorage.setItem('kb_app_build_version', serverVer);
        localStorage.setItem('kb_app_build_version', serverVer);
      } catch (_) {}
      setTimeout(() => {
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('_v', Date.now().toString());
        window.location.replace(nextUrl.toString());
      }, 300);
    });
  }

  function handleUpdateDetected(serverVer) {
    pendingUpdateVersion = serverVer;
    if (!isUserInteracting()) {
      executeReload(serverVer);
    }
  }

  window.checkKbAppFreshness = async function (force = false) {
    if (isUpdating) return;
    const now = Date.now();
    if (!force && (now - lastCheckTime < 10000)) return;
    // FAANG Anti-Flood Guard: Never background-poll when tab is hidden unless user forced/resumed
    if (!force && document.hidden) return;
    if (typeof navigator !== 'undefined' && 'onLine' in navigator && !navigator.onLine) return;
    lastCheckTime = now;

    try {
      let clientVer = getCurrentClientVersion();
      const res = await fetch('/api_version.php?v=' + encodeURIComponent(clientVer) + '&_t=' + now, {
        cache: 'no-store', headers: { 'Cache-Control': 'no-cache, no-store', 'Pragma': 'no-cache' }
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.version) {
        const serverVer = String(data.version).trim();
        if (!clientVer) {
          try {
            sessionStorage.setItem('kb_app_build_version', serverVer);
            localStorage.setItem('kb_app_build_version', serverVer);
          } catch (_) {}
          return;
        }
        if (serverVer && clientVer !== serverVer) {
          handleUpdateDetected(serverVer);
        }
      }
    } catch (_) {}
  };

  window.checkAppFreshness = window.checkKbAppFreshness;

  // 3. Screen Re-entry, Tab Switch & App Resume Triggers
  window.addEventListener('pageshow', e => {
    window.checkKbAppFreshness(true);
  });

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'hidden') {
      lastActiveTime = Date.now();
      if (pendingUpdateVersion && !isUserInteracting()) {
        executeReload(pendingUpdateVersion, true);
      }
    } else if (document.visibilityState === 'visible') {
      const elapsedMs = Date.now() - lastActiveTime;
      lastActiveTime = Date.now();
      // Idle re-entry: force check if asleep > 30 seconds
      if (pendingUpdateVersion && !isUserInteracting()) {
        executeReload(pendingUpdateVersion, true);
      } else if (elapsedMs > 30000) {
        window.checkKbAppFreshness(true);
      }
    }
  });

  window.addEventListener('focus', () => {
    if (pendingUpdateVersion && !isUserInteracting()) {
      executeReload(pendingUpdateVersion, true);
    } else {
      window.checkKbAppFreshness(false);
    }
  });

  window.addEventListener('online', () => window.checkKbAppFreshness(true));

  setTimeout(() => window.checkKbAppFreshness(false), 2500);
  // Relaxed visible-only polling: 180 seconds (3 mins) instead of 45s
  setInterval(() => {
    if (!document.hidden) {
      window.checkKbAppFreshness(false);
    }
  }, 180000);
})();
