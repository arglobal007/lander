/**
 * Service Worker: KB Desk Enterprise Operations PWA
 * Version: Dynamic (Managed by deploy.js)
 * Architecture: FAANG-Grade Network-First Dynamic + Autonomous Cache Purge
 */

const CACHE_NAME = 'bebshabd-v1798126818';
const OFFLINE_URL = '/offline.html';

const PRECACHE_ASSETS = [
  OFFLINE_URL,
  '/favicon.svg',
  '/assets/icons/icon-96x96.png',
  '/assets/icons/icon-144x144.png',
  '/assets/icons/icon-192x192.png',
  '/assets/icons/icon-512x512.png',
  '/assets/icons/icon-maskable-512x512.png',
  '/assets/icons/apple-touch-icon.png'
];

// Install: Pre-cache offline shell & activate immediately without waiting
self.addEventListener('install', (e) => {
  e.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_ASSETS).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

// Activate: Purge ONLY outdated caches (never self-unregister, so WebPush & PWA install stay alive)
self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

// Control Messages: Instant skip-waiting and cache purge
self.addEventListener('message', (e) => {
  if (!e.data) return;
  if (e.data.type === 'SKIP_WAITING') self.skipWaiting();
  if (e.data.type === 'PURGE_CACHE') {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.map((k) => caches.delete(k)))));
  }
});

// Route Classifier Helpers
const isSensitiveApi = (url, method) => {
  if (method !== 'GET') return true;
  const p = url.pathname.toLowerCase();
  return ['/api_', '/ajax_', '/api/', 'api_version', 'orders_api', 'process_order', 'cart_checkout', '/admin/api/', '/admin/ajax/'].some((s) => p.includes(s));
};

const isAppCode = (url) => {
  const p = url.pathname.toLowerCase();
  return p.includes('/assets/js/') || p.includes('/assets/css/') || p.endsWith('.js') || p.endsWith('.css');
};

const isStaticAsset = (url) => {
  const p = url.pathname.toLowerCase();
  return p.includes('/assets/') || /\.(svg|png|jpe?g|webp|woff2?)$/i.test(p);
};

// Fetch Event Router: Network-first for code/nav, Stale-while-revalidate for assets
self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  const pathname = url.pathname.toLowerCase();
  // Strictly bypass Service Worker cache for ALL requests in operational workspaces and staff/auth routes
  const isOperationalWorkspace = ['/employee', '/admin', '/superadmin', '/partner', 'staff', 'login', '/er', '/emp', 'switch_'].some(kw => pathname.includes(kw));
  if (isOperationalWorkspace) {
    if (req.mode === 'navigate') {
      event.respondWith(
        fetch(req).catch(async () => (await caches.match(OFFLINE_URL)) || new Response('Offline', { status: 503, statusText: 'Offline' }))
      );
    }
    return;
  }

  // 1. Navigation: Network-First with Offline Fallback
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(async () => (await caches.match(OFFLINE_URL)) || new Response('Offline', { status: 503, statusText: 'Offline' }))
    );
    return;
  }

  // Bypass cache completely for mutations & dynamic APIs
  if (isSensitiveApi(url, req.method)) return;

  // 2. Application Code JS/CSS: Network-First
  if (isAppCode(url)) {
    event.respondWith(
      fetch(req).then((res) => {
        if (res && res.status === 200) {
          const clone = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
        }
        return res;
      }).catch(() => caches.match(req))
    );
    return;
  }

  // 3. Static Media & Fonts: Stale-While-Revalidate
  if (isStaticAsset(url)) {
    event.respondWith(
      caches.match(req).then((cached) => {
        const fetchPromise = fetch(req).then((res) => {
          if (res && res.status === 200) {
            const clone = res.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
          }
          return res;
        }).catch(() => cached);
        return cached || fetchPromise;
      })
    );
  }
});

// OS-Level Push Notifications
self.addEventListener('push', (event) => {
  let pushData = {
    title: 'BebshaBD Desk Notification',
    body: 'BebshaBD-এ নতুন আপডেট এসেছে।',
    icon: '/assets/icons/icon-192x192.png',
    badge: '/favicon.svg',
    url: '/employee/orders.php',
    vibrate: [200, 100, 200]
  };

  const processPush = async () => {
    if (event.data) {
      try {
        pushData = { ...pushData, ...event.data.json() };
      } catch (_) {
        pushData.body = event.data.text() || pushData.body;
      }
    } else {
      try {
        const res = await fetch('/api/latest_push.php', { cache: 'no-store' });
        if (res.ok) {
          const json = await res.json();
          const latest = json?.payload || json?.data;
          if (latest && (json?.ok || json?.success)) pushData = { ...pushData, ...latest };
        }
      } catch (_) {}
    }

    const targetUrl = pushData.data?.url || pushData.url || '/employee/orders.php';
    return self.registration.showNotification(pushData.title, {
      body: pushData.body,
      icon: pushData.icon || '/assets/icons/icon-192x192.png',
      badge: pushData.badge || '/favicon.svg',
      data: { url: targetUrl },
      vibrate: pushData.vibrate || [200, 100, 200],
      tag: pushData.tag || 'bebshabd-desk-push',
      renotify: true,
      requireInteraction: Boolean(pushData.requireInteraction)
    });
  };

  event.waitUntil(processPush());
});

// Notification Click Event: Focus or Navigate to Exact Role-Aware Deep-Link Target
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const rawUrl = event.notification.data?.url || '/employee/orders.php';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url.startsWith(self.location.origin) && 'focus' in client) {
          let resolvedPath = rawUrl;
          if (rawUrl.startsWith('/employee/orders.php')) {
            if (client.url.includes('/admin')) resolvedPath = rawUrl.replace('/employee/orders.php', '/admin/orders.php');
            else if (client.url.includes('/partner')) resolvedPath = rawUrl.replace('/employee/orders.php', '/partner/orders.php');
          }
          const targetUrl = new URL(resolvedPath, self.location.origin).href;
          client.focus();
          if ('navigate' in client) return client.navigate(targetUrl);
          return client;
        }
      }
      const fallbackUrl = new URL(rawUrl, self.location.origin).href;
      if (clients.openWindow) return clients.openWindow(fallbackUrl);
    })
  );
});
