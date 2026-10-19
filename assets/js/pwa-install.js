/**
 * KB Desk PWA Install Engine & Service Worker Client
 * Handles 1-Click Android/Chrome Prompt, iOS Safari Guide & In-App WebView Detour Guard
 * @version 3.381.0
 */

(function () {
  'use strict';

  let deferredPrompt = null;
  const ua = navigator.userAgent.toLowerCase();
  const isIos = /iphone|ipad|ipod/.test(ua);
  const isInAppBrowser = /fban|fbav|instagram|messenger|musical_ly|tiktok|wv|micromessenger/.test(ua);
  const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  // 1. Service Worker Management: Bypass & Autonomous Cache Purge for Operational Portals
  const pathname = window.location.pathname.toLowerCase();
  const isOpsPortal = ['/employee', '/admin', '/superadmin', 'staff.php'].some(p => pathname.includes(p));

  if (isOpsPortal) {
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.getRegistrations().then((regs) => {
        for (const reg of regs) {
          reg.unregister();
        }
      });
    }
    if ('caches' in window) {
      caches.keys().then((keys) => {
        for (const key of keys) {
          caches.delete(key);
        }
      });
    }
  } else if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register('/sw.js')
        .then((reg) => {
          if (reg.waiting) reg.waiting.postMessage({ type: 'SKIP_WAITING' });
          reg.addEventListener('updatefound', () => {
            const newWorker = reg.installing;
            if (newWorker) {
              newWorker.addEventListener('statechange', () => {
                if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                  newWorker.postMessage({ type: 'SKIP_WAITING' });
                }
              });
            }
          });
        })
        .catch((err) => { console.warn('[PWA] Service Worker registration skipped:', err); });
    });
  }

  // 2. Capture beforeinstallprompt event (Chrome, Edge, Android)
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    window.kbDeferredInstallPrompt = e;
    revealInstallPrompts();
  });

  // 3. Listen for appinstalled
  window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    window.kbDeferredInstallPrompt = null;
    hideInstallPrompts();
    showToast('✓ অ্যাপটি সফলভাবে আপনার ফোনে ইনস্টল হয়েছে!');
  });

  function revealInstallPrompts() {
    document.querySelectorAll('[data-pwa-install-btn], #staff-app-install-btn, #header-app-install-btn, #strip-app-install-btn, #admin-app-install-btn').forEach((el) => {
      el.classList.remove('hidden');
      el.removeAttribute('style');
    });
  }

  function hideInstallPrompts() {
    document.querySelectorAll('[data-pwa-install-btn], #staff-app-install-btn').forEach((el) => el.classList.add('hidden'));
  }

  // 4. Universal Install Trigger Function
  window.triggerKbAppInstall = async function () {
    if (isStandalone) return showToast('✓ অ্যাপটি ইতিমধ্যে আপনার ফোনে ইনস্টল করা আছে!');
    if (isInAppBrowser) return showInAppBrowserModal();
    if (deferredPrompt) {
      deferredPrompt.prompt();
      const { outcome } = await deferredPrompt.userChoice;
      if (outcome === 'accepted') {
        deferredPrompt = null;
        window.kbDeferredInstallPrompt = null;
        hideInstallPrompts();
      }
      return;
    }
    if (isIos) return showIosInstallModal();
    showAndroidGuideModal();
  };

  // 5. In-App Browser Modal (Facebook/Messenger WebView Escape)
  function showInAppBrowserModal() {
    let modal = document.getElementById('kb-inapp-pwa-modal');
    if (!modal) {
      modal = document.createElement('div');
      modal.id = 'kb-inapp-pwa-modal';
      modal.className = 'fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/70 backdrop-blur-sm p-4';
      const currentUrl = window.location.href;
      const chromeIntent = `intent://${window.location.host}${window.location.pathname}${window.location.search}#Intent;scheme=https;package=com.android.chrome;end`;
      
      modal.innerHTML = `
        <div class="w-full max-w-sm max-h-[90vh] overflow-y-auto overscroll-contain rounded-3xl bg-white p-6 shadow-2xl text-center">
          <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
          </div>
          <h3 class="text-lg font-black text-neutral-900">ফেসবুক ব্রাউজারে অ্যাপ ইনস্টল হয় না</h3>
          <p class="mt-1 text-xs text-neutral-500">মেসেঞ্জার বা ফেসবুকের ভেতর থেকে সরাসরি অ্যাপ ইনস্টল ব্লক থাকে। আপনার আসল <strong>Google Chrome</strong> ব্রাউজারে খুলুন:</p>
          <div class="mt-4 space-y-2 text-left text-xs text-neutral-700 bg-neutral-50 rounded-2xl p-3.5">
            <div class="flex items-center gap-2.5 font-semibold text-rose-600"><span>👉 উপরের ডানপাশের ৩-ডট (⋮) চাপুন</span></div>
            <div class="text-[11px] text-neutral-600 pl-6">তারপর <strong>'Open in Chrome'</strong> বা <strong>'Open in browser'</strong> চাপ দিন।</div>
          </div>
          <div class="mt-4 flex flex-col gap-2">
            <a href="${chromeIntent}" class="w-full rounded-xl bg-rose-600 py-3 text-xs font-bold text-white hover:bg-rose-700 shadow-md">🌐 সরাসরি Chrome-এ খুলুন</a>
            <button type="button" onclick="navigator.clipboard.writeText('${currentUrl}'); alert('✓ লিঙ্ক কপি হয়েছে! যেকোনো ব্রাউজারে পেস্ট করুন।');" class="w-full rounded-xl border border-neutral-200 bg-white py-2.5 text-xs font-bold text-neutral-700 hover:bg-neutral-50">📋 লিঙ্ক কপি করুন</button>
            <button type="button" onclick="document.getElementById('kb-inapp-pwa-modal').remove()" class="w-full py-2 text-xs font-semibold text-neutral-400 hover:text-neutral-600">বন্ধ করুন</button>
          </div>
        </div>`;
      document.body.appendChild(modal);
    }
  }

  // 6. iOS Safari Visual Instructions Modal
  function showIosInstallModal() {
    let modal = document.getElementById('kb-ios-pwa-modal');
    if (!modal) {
      modal = document.createElement('div');
      modal.id = 'kb-ios-pwa-modal';
      modal.className = 'fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-4';
      modal.innerHTML = `
        <div class="w-full max-w-sm max-h-[90vh] overflow-y-auto overscroll-contain rounded-3xl bg-white p-6 shadow-2xl animate-in slide-in-from-bottom text-center">
          <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
          </div>
          <h3 class="text-lg font-extrabold text-neutral-900">আইফোনে অ্যাপ ইনস্টল করুন</h3>
          <p class="mt-1 text-xs text-neutral-500">Facebook বা YouTube-এর মতো হোমস্ক্রিন থেকে চালাতে নিচের ধাপ ২টি অনুসরণ করুন:</p>
          <div class="mt-4 space-y-3 text-left text-xs text-neutral-700">
            <div class="flex items-center gap-3 rounded-xl bg-neutral-50 p-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-600 text-xs font-bold text-white">১</span><span>Safari ব্রাউজারের নিচে <strong>Share (শেয়ার)</strong> আইকনে চাপ দিন।</span></div>
            <div class="flex items-center gap-3 rounded-xl bg-neutral-50 p-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-600 text-xs font-bold text-white">২</span><span>নিচে স্ক্রল করে <strong>'Add to Home Screen'</strong> (হোম স্ক্রিনে যোগ করুন) চাপুন।</span></div>
          </div>
          <button type="button" onclick="document.getElementById('kb-ios-pwa-modal').remove()" class="mt-5 w-full rounded-xl bg-neutral-900 py-3 text-xs font-bold text-white hover:bg-neutral-800">বুঝেছি, বন্ধ করুন</button>
        </div>`;
      document.body.appendChild(modal);
    }
  }

  // 7. Generic Android Guide Modal (if deferredPrompt not triggered yet)
  function showAndroidGuideModal() {
    let modal = document.getElementById('kb-android-pwa-modal');
    if (!modal) {
      modal = document.createElement('div');
      modal.id = 'kb-android-pwa-modal';
      modal.className = 'fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-4';
      modal.innerHTML = `
        <div class="w-full max-w-sm max-h-[90vh] overflow-y-auto overscroll-contain rounded-3xl bg-white p-6 shadow-2xl text-center">
          <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          </div>
          <h3 class="text-lg font-extrabold text-neutral-900">হোমস্ক্রিনে যুক্ত করুন</h3>
          <p class="mt-1 text-xs text-neutral-500">ব্রাউজারের উপরের ৩-ডট (⋮) মেনুতে চাপ দিয়ে <strong>'Install App'</strong> অথবা <strong>'Add to Home Screen'</strong> নির্বাচন করুন।</p>
          <button type="button" onclick="document.getElementById('kb-android-pwa-modal').remove()" class="mt-5 w-full rounded-xl bg-rose-600 py-3 text-xs font-bold text-white hover:bg-rose-700">ঠিক আছে</button>
        </div>`;
      document.body.appendChild(modal);
    }
  }

  // 8. Toast Notification Helper
  function showToast(message) {
    const toast = document.createElement('div');
    toast.className = 'fixed bottom-20 left-1/2 -translate-x-1/2 z-50 flex items-center gap-2 rounded-full bg-neutral-900/90 text-white px-5 py-2.5 text-xs font-semibold shadow-xl backdrop-blur-md transition-all duration-300';
    toast.innerText = message;
    document.body.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 300);
    }, 3000);
  }

  // 9. Auto-bind click events
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-pwa-install-btn], #staff-app-install-btn, #header-app-install-btn, #strip-app-install-btn').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        window.triggerKbAppInstall();
      });
    });
    if (isStandalone) hideInstallPrompts();
  });
})();
