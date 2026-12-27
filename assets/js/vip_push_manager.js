/**
 * VIP Push Manager: OS-Level Background Push Notification Engine
 * FAANG-Grade W3C WebPush + VAPID handshake for Lock-Screen Alerts
 * 
 * Line Limit: Strictly < 200 lines
 * @version 1.0.0
 */

(function (window, document) {
  'use strict';

  function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    const outputArray = new Uint8Array(rawData.length);
    for (let i = 0; i < rawData.length; ++i) {
      outputArray[i] = rawData.charCodeAt(i);
    }
    return outputArray;
  }

  const VipPushManager = {
    isSupported: false,
    vapidPublicKey: null,
    registration: null,
    currentSubscription: null,

    async init() {
      if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return;
      }
      this.isSupported = true;

      try {
        this.registration = await navigator.serviceWorker.ready;
        await this.fetchVapidKey();
        this.currentSubscription = await this.registration.pushManager.getSubscription();

        // If user already granted notification permission, auto-sync push subscription
        if (Notification.permission === 'granted' && !this.currentSubscription && this.vapidPublicKey) {
          await this.subscribe(false);
        }
      } catch (err) {
        console.warn('[VipPushManager] Init notice:', err.message);
      }
    },

    async fetchVapidKey() {
      if (this.vapidPublicKey) return this.vapidPublicKey;
      try {
        const res = await fetch('/api/push_vapid.php', { cache: 'default' });
        if (!res.ok) return null;
        const data = await res.json();
        if (data && (data.success || data.ok) && data.publicKey) {
          this.vapidPublicKey = data.publicKey;
          return this.vapidPublicKey;
        }
      } catch (e) {
        console.warn('[VipPushManager] Failed to fetch VAPID key:', e);
      }
      return null;
    },

    async subscribe(interactive = true) {
      if (!this.isSupported) {
        if (interactive) alert('Push notifications are not supported on this device/browser.');
        return null;
      }

      try {
        if (Notification.permission !== 'granted') {
          const perm = await Notification.requestPermission();
          if (perm !== 'granted') {
            if (interactive) alert('Notification permission was not granted.');
            return null;
          }
        }

        const vapidKey = await this.fetchVapidKey();
        if (!vapidKey) {
          throw new Error('VAPID key unavailable from server.');
        }

        const convertedKey = urlBase64ToUint8Array(vapidKey);
        this.currentSubscription = await this.registration.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: convertedKey
        });

        const subJson = this.currentSubscription.toJSON();
        const payload = {
          endpoint: subJson.endpoint,
          keys: {
            p256dh: subJson.keys?.p256dh || '',
            auth: subJson.keys?.auth || ''
          }
        };

        const response = await fetch('/api/push_subscription.php?action=subscribe', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });

        const result = await response.json();
        if (result && (result.success || result.ok)) {
          if (interactive && window.VipSoundNotifications?.toast) {
            window.VipSoundNotifications.toast('VIP OS Push Enabled (Lock-screen ready)!');
          }
          return this.currentSubscription;
        }
      } catch (err) {
        if (interactive) {
          console.error('[VipPushManager] Subscribe error:', err);
          alert('Could not subscribe to OS Push: ' + err.message);
        }
      }
      return null;
    },

    async unsubscribe() {
      if (!this.registration) return false;
      try {
        const sub = await this.registration.pushManager.getSubscription();
        if (sub) {
          const endpoint = sub.endpoint;
          await sub.unsubscribe();
          await fetch('/api/push_subscription.php?action=unsubscribe', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ endpoint })
          });
          this.currentSubscription = null;
          return true;
        }
      } catch (err) {
        console.error('[VipPushManager] Unsubscribe error:', err);
      }
      return false;
    },

    async sendTestPush() {
      try {
        // Ensure subscribed first
        if (!this.currentSubscription) {
          await this.subscribe(true);
        }
        const res = await fetch('/api/push_subscription.php?action=test', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' }
        });
        const json = await res.json();
        if (json && (json.success || json.ok)) {
          if (window.VipSoundNotifications?.toast) {
            window.VipSoundNotifications.toast('Test OS Push dispatched! Check phone/lock screen.');
          }
          return json;
        }
        throw new Error(json.error || json.message || 'Dispatch failed');
      } catch (e) {
        alert('Test Push Error: ' + e.message);
      }
    },

    async isSubscribed() {
      if (!this.registration) {
        this.registration = await navigator.serviceWorker?.ready;
      }
      if (!this.registration) return false;
      const sub = await this.registration.pushManager.getSubscription();
      return !!sub;
    }
  };

  window.VipPushManager = VipPushManager;

  function renderPushOptInBanner() {
    const path = (window.location.pathname || '').toLowerCase();
    const isOps = ['/admin', '/employee', '/partner', '/superadmin'].some((p) => path.includes(p));
    if (!isOps || !('Notification' in window) || Notification.permission !== 'default') return;
    try { if (localStorage.getItem('kb_push_banner_dismissed') === '1') return; } catch (_) {}
    if (document.getElementById('kb-push-optin-pill')) return;

    const pill = document.createElement('div');
    pill.id = 'kb-push-optin-pill';
    pill.style.cssText = 'position:fixed;bottom:86px;left:14px;z-index:99980;display:flex;align-items:center;gap:8px;background:#0f172a;color:#fff;padding:8px 12px;border-radius:9999px;font-size:12px;font-weight:700;box-shadow:0 10px 25px rgba(15,23,42,.35);border:1px solid rgba(251,146,60,.45)';
    pill.innerHTML = '<button type="button" id="kb-push-enable-btn" style="background:none;border:none;color:#fff;cursor:pointer;display:flex;align-items:center;gap:6px;font:inherit;padding:0"><span>🔔</span><span>লাইভ অর্ডার নোটিফিকেশন চালু করুন</span></button><button type="button" id="kb-push-dismiss-btn" aria-label="Close" style="background:rgba(255,255,255,.14);border:none;color:#cbd5e1;width:20px;height:20px;border-radius:9999px;cursor:pointer;line-height:1;font-size:12px">×</button>';
    document.body.appendChild(pill);

    pill.querySelector('#kb-push-enable-btn').addEventListener('click', async () => {
      await VipPushManager.subscribe(true);
      pill.remove();
    });
    pill.querySelector('#kb-push-dismiss-btn').addEventListener('click', () => {
      try { localStorage.setItem('kb_push_banner_dismissed', '1'); } catch (_) {}
      pill.remove();
    });
  }

  const bootPush = () => {
    VipPushManager.init();
    setTimeout(renderPushOptInBanner, 1200);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPush);
  } else {
    bootPush();
  }
})(window, document);
