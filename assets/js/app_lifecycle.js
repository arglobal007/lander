/**
 * KB Desk & Storefront App Lifecycle Engine
 * 1. Pull-To-Refresh Neutralizer (Native App Scroll Geometry)
 * 2. Autonomous Zero-Touch Silent Auto-Updater (FAANG Production Standard)
 * 
 * @version 2.0.0
 * Line Limit: Strictly < 200 lines
 */

(function () {
  'use strict';

  if (window.__kb_lifecycle_initialized) return;
  window.__kb_lifecycle_initialized = true;

  // ========================================================
  // 1. HARDWARE-ACCELERATED NATIVE SCROLL GEOMETRY
  // ========================================================
  try {
    const styleEl = document.createElement('style');
    styleEl.textContent = 'html, body { -webkit-overflow-scrolling: touch; touch-action: manipulation; overscroll-behavior: none !important; overscroll-behavior-y: none !important; }';
    document.head && document.head.appendChild(styleEl);
  } catch (_) {}

  // ========================================================
  // 2. AUTONOMOUS ZERO-TOUCH AUTO-UPDATER
  // ========================================================
  let isUpdating = false;
  let pendingUpdateVersion = null;
  let lastCheckTime = 0;

  function getCurrentClientVersion() {
    const metaVer = document.querySelector('meta[name="app-version"]');
    if (metaVer && metaVer.getAttribute('content')) {
      const v = metaVer.getAttribute('content').trim();
      if (v) return v;
    }
    const stored = sessionStorage.getItem('kb_app_build_version') || localStorage.getItem('kb_app_build_version');
    if (stored) return stored.trim();
    return '';
  }

  const currentClientVer = getCurrentClientVersion();
  if (currentClientVer) {
    try {
      sessionStorage.setItem('kb_app_build_version', currentClientVer);
      localStorage.setItem('kb_app_build_version', currentClientVer);
    } catch (_) {}
  }

  const isOperationalWorkspace = Boolean(window.location.pathname.match(/\/(?:employee|admin)\//i));

  function isUserInteracting() {
    if (typeof window !== 'undefined' && window.__kb_last_copy_time && (Date.now() - window.__kb_last_copy_time < 45000)) {
      return true;
    }
    if (document.body && document.body.getAttribute('data-prevent-auto-reload') === 'true') {
      return true;
    }
    const active = document.activeElement;
    if (active) {
      const tag = active.tagName ? active.tagName.toLowerCase() : '';
      if (tag === 'input' || tag === 'textarea' || active.isContentEditable) {
        return true;
      }
    }
    const modal = document.querySelector('#orderModal:not(.hidden), #quickEditModal:not(.hidden), [data-prevent-auto-reload="true"]');
    if (modal && modal.offsetParent !== null) {
      return true;
    }
    return false;
  }

  async function purgeAllCaches() {
    try {
      if ('caches' in window) {
        const keys = await caches.keys();
        await Promise.all(keys.map(k => caches.delete(k)));
      }
    } catch (_) {}
  }

  function showOperationalUpdatePill(serverVer) {
    try {
      if (document.getElementById('kb-operational-update-pill')) return;
      const pill = document.createElement('div');
      pill.id = 'kb-operational-update-pill';
      pill.style.cssText = [
        'position: fixed',
        'top: 10px',
        'right: 12px',
        'z-index: 999999',
        'background: #0f172a',
        'color: #f8fafc',
        'padding: 5px 12px',
        'border-radius: 9999px',
        'font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
        'font-size: 11px',
        'font-weight: 700',
        'border: 1px solid #f97316',
        'box-shadow: 0 10px 25px rgba(0,0,0,0.3)',
        'display: flex',
        'align-items: center',
        'gap: 8px',
        'cursor: pointer'
      ].join(';');
      pill.innerHTML = '<span>⚡ নতুন আপডেট</span><span style="background:#ea580c;color:#fff;padding:2px 7px;border-radius:6px;font-size:10px;">রিফ্রেশ</span>';
      pill.onclick = function () { executeReload(serverVer); };
      (document.body || document.documentElement).appendChild(pill);
    } catch (_) {}
  }

  function showUpdateNotification() {
    try {
      if (document.getElementById('kb-auto-update-banner')) return;
      const banner = document.createElement('div');
      banner.id = 'kb-auto-update-banner';
      banner.style.cssText = [
        'position: fixed',
        'top: 14px',
        'left: 50%',
        'transform: translateX(-50%)',
        'z-index: 999999',
        'background: linear-gradient(135deg, #ea580c, #c2410c)',
        'color: #ffffff',
        'padding: 8px 18px',
        'border-radius: 9999px',
        'font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
        'font-size: 12px',
        'font-weight: 700',
        'box-shadow: 0 10px 25px -5px rgba(234, 88, 12, 0.4), 0 8px 10px -6px rgba(0, 0, 0, 0.1)',
        'display: flex',
        'align-items: center',
        'gap: 8px',
        'pointer-events: none',
        'transition: opacity 0.3s ease'
      ].join(';');
      banner.innerHTML = '<span>⚡ অ্যাপ নতুন ভার্সনে অটো আপডেট হচ্ছে...</span>';
      (document.body || document.documentElement).appendChild(banner);
    } catch (_) {}
  }

  function executeReload(serverVer) {
    if (isUpdating) return;
    isUpdating = true;
    showUpdateNotification();

    // 1. Command Service Worker to drop all stale caches and skip waiting
    try {
      if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({ type: 'PURGE_CACHE' });
        navigator.serviceWorker.controller.postMessage({ type: 'SKIP_WAITING' });
      }
    } catch (_) {}

    // 2. Purge window CacheStorage API
    purgeAllCaches().then(() => {
      if ('serviceWorker' in navigator) {
        navigator.serviceWorker.getRegistrations().then(regs => {
          regs.forEach(r => {
            try { r.active && r.active.postMessage({ type: 'PURGE_CACHE' }); } catch (_) {}
            r.update().catch(() => {});
          });
        }).catch(() => {});
      }
      try {
        sessionStorage.setItem('kb_app_build_version', serverVer);
        localStorage.setItem('kb_app_build_version', serverVer);
      } catch (_) {}
      setTimeout(() => {
        const nextUrl = new URL(window.location.href);
        nextUrl.searchParams.set('_v', Date.now().toString());
        window.location.replace(nextUrl.toString());
      }, 350);
    });
  }

  function handleUpdateDetected(serverVer) {
    if (isOperationalWorkspace) {
      showOperationalUpdatePill(serverVer);
      return;
    }
    if (isUserInteracting()) {
      pendingUpdateVersion = serverVer;
      return;
    }
    executeReload(serverVer);
  }

  window.checkKbAppFreshness = async function (force) {
    if (isUpdating) return;
    const now = Date.now();
    if (!force && (now - lastCheckTime < 8000)) return;
    lastCheckTime = now;

    try {
      let clientVer = getCurrentClientVersion();
      const res = await fetch('/api_version.php?v=' + encodeURIComponent(clientVer) + '&_t=' + now, {
        cache: 'no-store',
        headers: { 'Cache-Control': 'no-cache, no-store', 'Pragma': 'no-cache' }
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

  // Alias for backward compatibility
  window.checkAppFreshness = window.checkKbAppFreshness;

  // Service Worker background sync & instant claim
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.ready.then(function (reg) {
      reg.addEventListener('updatefound', function () {
        const newWorker = reg.installing;
        if (newWorker) {
          newWorker.addEventListener('statechange', function () {
            if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
              newWorker.postMessage({ type: 'SKIP_WAITING' });
            }
          });
        }
      });
    }).catch(function () {});

    let refreshing = false;
    navigator.serviceWorker.addEventListener('controllerchange', function () {
      if (isOperationalWorkspace) {
        showOperationalUpdatePill('sw-updated');
        return;
      }
      if (!refreshing && !isUpdating) {
        if (!isUserInteracting()) {
          refreshing = true;
          window.location.reload();
        } else {
          pendingUpdateVersion = Date.now().toString();
        }
      }
    });
  }

  // Lifecycle event triggers
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) window.checkKbAppFreshness(true);
  });

  document.addEventListener('visibilitychange', function () {
    if (isOperationalWorkspace) return;
    if (document.visibilityState === 'hidden' && pendingUpdateVersion) {
      executeReload(pendingUpdateVersion);
    } else if (document.visibilityState === 'visible') {
      window.checkKbAppFreshness(false);
    }
  });

  window.addEventListener('focus', function () {
    if (!isOperationalWorkspace) {
      window.checkKbAppFreshness(false);
    }
  });

  window.addEventListener('online', function () {
    window.checkKbAppFreshness(true);
  });

  // Initial check & periodic heartbeat
  setTimeout(function () { window.checkKbAppFreshness(false); }, 2000);
  setInterval(function () { window.checkKbAppFreshness(false); }, 20000);
})();
