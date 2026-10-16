/**
 * Service Worker: KB Desk Enterprise Operations PWA
 * Version: Dynamic (Managed by deploy.js)
 * Architecture: FAANG-Grade Network-First Dynamic + Autonomous Cache Purge
 */

const CACHE_NAME = 'kb-desk-pwa-v1792150616';
const OFFLINE_URL = '/offline.html';

const PRECACHE_ASSETS = [
  OFFLINE_URL,
  '/favicon.svg',
  '/assets/css/tailwind.prod.css',
  '/assets/css/storefront.css',
  '/assets/icons/icon-96x96.png',
  '/assets/icons/icon-144x144.png',
  '/assets/icons/icon-192x192.png',
  '/assets/icons/icon-512x512.png',
  '/assets/icons/icon-maskable-512x512.png',
  '/assets/icons/apple-touch-icon.png',
  '/assets/js/mobile_native_ux.js',
  '/assets/css/skeleton_shimmer.css',
  '/assets/js/skeleton_shimmer.js',
  '/assets/js/offline_order_queue.js',
  '/assets/js/biometric_auth_manager.js',
  '/assets/img/kb_brand_mark.svg',
  '/assets/js/haptic_feedback_manager.js',
  '/assets/js/crystal_audio_synthesizer.js',
  '/assets/js/pull_to_refresh_engine.js',
  '/assets/css/touch_ripple.css',
  '/assets/js/touch_ripple_engine.js'
];

// Install Event: Precache offline shell & essential assets, activate immediately
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(PRECACHE_ASSETS);
    }).then(() => self.skipWaiting())
  );
});

// Activate Event: Cleanup stale caches and claim clients immediately
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((cacheNames) => {
      return Promise.all(
        cacheNames.map((name) => {
          if (name !== CACHE_NAME) {
            return caches.delete(name);
          }
        })
      );
    }).then(() => self.clients.claim())
  );
});

// Message Event: Handle instant SKIP_WAITING & PURGE_CACHE commands
self.addEventListener('message', (event) => {
  if (!event.data) return;
  if (event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
  if (event.data.type === 'PURGE_CACHE') {
    event.waitUntil(
      caches.keys().then((names) => Promise.all(names.map((n) => caches.delete(n))))
    );
  }
});

// Helper: Determine if request is a mutable action or sensitive API
function isSensitiveApi(url, method) {
  if (method !== 'GET') return true;
  const path = url.pathname.toLowerCase();
  return (
    path.includes('/api_') ||
    path.includes('/ajax_') ||
    path.includes('/api/') ||
    path.includes('api_version') ||
    path.includes('orders_api') ||
    path.includes('process_order') ||
    path.includes('cart_checkout') ||
    path.includes('/admin/api/') ||
    path.includes('/admin/ajax/')
  );
}

// Helper: Determine if request is an application script or style (requires fresh network-first)
function isAppCode(url) {
  const path = url.pathname.toLowerCase();
  return path.includes('/assets/js/') || path.includes('/assets/css/') || path.endsWith('.js') || path.endsWith('.css');
}

// Helper: Determine if request is a static asset
function isStaticAsset(url) {
  const path = url.pathname.toLowerCase();
  return (
    path.includes('/assets/') ||
    path.endsWith('.svg') ||
    path.endsWith('.png') ||
    path.endsWith('.jpg') ||
    path.endsWith('.jpeg') ||
    path.endsWith('.webp') ||
    path.endsWith('.woff2') ||
    path.endsWith('.woff')
  );
}

// Fetch Event Router
self.addEventListener('fetch', (event) => {
  const request = event.request;
  const url = new URL(request.url);

  // Ignore cross-origin non-GET or external telemetry requests
  if (url.origin !== self.location.origin) {
    return;
  }

  // Strategy 1: HTML Navigations (Network-First with Graceful Offline Fallback)
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const offlinePage = await caches.match(OFFLINE_URL);
        return offlinePage || new Response('Offline', { status: 503, statusText: 'Offline' });
      })
    );
    return;
  }

  // Bypass cache completely for mutations & dynamic APIs
  if (isSensitiveApi(url, request.method)) {
    return;
  }

  // Strategy 2A: Application Code JS/CSS (Network-First with Offline Fallback)
  if (isAppCode(url)) {
    event.respondWith(
      fetch(request).then((networkResponse) => {
        if (networkResponse && networkResponse.status === 200) {
          const copy = networkResponse.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
        }
        return networkResponse;
      }).catch(() => {
        return caches.match(request);
      })
    );
    return;
  }

  // Strategy 2B: Static Media & Fonts (Stale-While-Revalidate)
  if (isStaticAsset(url)) {
    event.respondWith(
      caches.match(request).then((cachedResponse) => {
        const fetchPromise = fetch(request).then((networkResponse) => {
          if (networkResponse && networkResponse.status === 200) {
            const copy = networkResponse.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
          }
          return networkResponse;
        }).catch(() => cachedResponse);

        return cachedResponse || fetchPromise;
      })
    );
  }
});

// Strategy 3: OS-Level Push Notifications (Handles phone locked / background delivery)
self.addEventListener('push', (event) => {
  let pushData = {
    title: 'KB Desk Notification',
    body: 'You have a new update in KB Desk.',
    icon: '/assets/icons/icon-192x192.png',
    badge: '/favicon.svg',
    url: '/employee/orders.php',
    vibrate: [200, 100, 200]
  };

  const processPush = async () => {
    if (event.data) {
      try {
        const payload = event.data.json();
        pushData = { ...pushData, ...payload };
      } catch (e) {
        pushData.body = event.data.text() || pushData.body;
      }
    } else {
      // Fallback: Fetch latest notification payload if wake-up carries no binary payload
      try {
        const res = await fetch('/api/latest_push.php', { cache: 'no-store' });
        if (res.ok) {
          const json = await res.json();
          if (json && json.success && json.data) {
            pushData = { ...pushData, ...json.data };
          }
        }
      } catch (err) {
        // Fallback to default pushData
      }
    }

    const options = {
      body: pushData.body,
      icon: pushData.icon || '/assets/icons/icon-192x192.png',
      badge: pushData.badge || '/favicon.svg',
      data: { url: pushData.url || '/employee/orders.php' },
      vibrate: pushData.vibrate || [200, 100, 200],
      tag: pushData.tag || 'kb-desk-push',
      renotify: true,
      requireInteraction: pushData.requireInteraction || false
    };

    return self.registration.showNotification(pushData.title, options);
  };

  event.waitUntil(processPush());
});

// Notification Click Event: Focus existing window or open target URL
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/employee/orders.php';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url.includes(targetUrl) && 'focus' in client) {
          return client.focus();
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});

