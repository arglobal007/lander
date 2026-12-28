/**
 * Unified Multi-Panel Notification Center & Deep-Link Inbox
 * Connects header bell icons (and provides a fallback inbox trigger) across
 * Admin, Employee, Partner, and Superadmin so clicking any problem opens the exact fix page.
 * Strictly <= 185 lines (FAANG Rule 3 Compliant).
 *
 * @version 1.0.0
 */
(function (window, document) {
  'use strict';

  const path = (window.location.pathname || '').toLowerCase();
  if (path.includes('login') || path.includes('staff.php') || path.includes('pay_advance')) return;

  let cachedFeed = { total_count: 0, items: [] };
  let isOpen = false;
  let isFetching = false;

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const isDarkTheme = () => document.documentElement.classList.contains('dark') || (document.body && document.body.dataset.theme === 'dark');

  const sevColors = {
    rose: 'border-l-4 border-rose-500 bg-rose-50/70 dark:bg-rose-950/30 hover:bg-rose-100/80',
    amber: 'border-l-4 border-amber-500 bg-amber-50/70 dark:bg-amber-950/30 hover:bg-amber-100/80',
    sky: 'border-l-4 border-sky-500 bg-sky-50/70 dark:bg-sky-950/30 hover:bg-sky-100/80',
    emerald: 'border-l-4 border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30 hover:bg-emerald-100/80',
  };

  function ensureDrawer() {
    let drawer = document.getElementById('kb-notif-center-drawer');
    if (drawer) return drawer;

    const dark = isDarkTheme();
    const pushGranted = ('Notification' in window) && Notification.permission === 'granted';
    drawer = document.createElement('div');
    drawer.id = 'kb-notif-center-drawer';
    drawer.style.cssText = `position:fixed;top:62px;right:14px;width:min(380px,calc(100vw - 28px));max-height:72vh;z-index:99995;display:none;flex-direction:column;background:${dark ? '#0f172a' : '#ffffff'};color:${dark ? '#f8fafc' : '#0f172a'};border-radius:18px;border:1px solid ${dark ? '#334155' : '#e2e8f0'};box-shadow:0 24px 48px -12px rgba(15,23,42,0.35);overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;`;
    drawer.innerHTML = `
      <div style="padding:12px 14px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:8px;">
        <div style="display:flex;align-items:center;gap:8px;min-width:0;">
          <span style="font-size:16px;flex-shrink:0;">🔔</span>
          <div style="min-width:0;">
            <div style="font-size:13px;font-weight:800;">সমস্যা ও নোটিফিকেশন ইনবক্স</div>
            <div style="font-size:10px;color:#94a3b8;">যেকোনো আইটেমে ক্লিক করলে সরাসরি সমাধানের পেজে নিয়ে যাবে</div>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
          <button type="button" id="kb-notif-sound-btn" title="সাউন্ড ও ডেস্কটপ পুশ চালু করুন" style="background:rgba(255,255,255,0.14);border:none;color:#fff;height:26px;padding:0 8px;border-radius:9999px;cursor:pointer;font-size:10px;font-weight:700;white-space:nowrap;">${pushGranted ? '🔊 চালু' : '🔔 সাউন্ড'}</button>
          <button type="button" id="kb-notif-close" aria-label="Close" style="background:rgba(255,255,255,0.12);border:none;color:#fff;width:26px;height:26px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;border-radius:9999px;cursor:pointer;font-size:15px;">&times;</button>
        </div>
      </div>
      <div id="kb-notif-list" style="overflow-y:auto;max-height:56vh;padding:10px;display:flex;flex-direction:column;gap:8px;"></div>
    `;
    document.body.appendChild(drawer);
    drawer.querySelector('#kb-notif-sound-btn').addEventListener('click', (e) => {
      window.VipAudio?.unlock?.();
      window.VipNotifier?.requestPermission?.();
      window.VipAudio?.playChime?.();
      e.currentTarget.textContent = '🔊 চালু';
    });
    drawer.querySelector('#kb-notif-close').addEventListener('click', () => toggleDrawer(false));
    document.addEventListener('click', (e) => {
      if (isOpen && !drawer.contains(e.target) && !e.target.closest('[data-kb-bell-trigger="1"]')) {
        toggleDrawer(false);
      }
    });
    return drawer;
  }

  function renderList() {
    const drawer = ensureDrawer();
    const list = drawer.querySelector('#kb-notif-list');
    const items = cachedFeed.items || [];
    if (!items.length) {
      list.innerHTML = '<div style="padding:28px 16px;text-align:center;color:#64748b;font-size:12px;font-weight:600;">✅ এই মুহূর্তে কোনো পেন্ডিং সমস্যা বা অ্যালার্ট নেই!</div>';
      return;
    }
    const dark = isDarkTheme();
    list.innerHTML = items.map((it) => {
      const cls = sevColors[it.severity] || sevColors.amber;
      return `
        <a href="${esc(it.url)}" class="${cls}" style="display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:12px;text-decoration:none;color:${dark ? '#f8fafc' : '#0f172a'};transition:background .15s;">
          <span style="font-size:18px;line-height:1.2;flex-shrink:0;">${esc(it.icon || '🔔')}</span>
          <div style="flex:1;min-width:0;">
            <div style="font-size:12px;font-weight:800;line-height:1.35;">${esc(it.title)}</div>
            <div style="font-size:11px;color:${dark ? '#94a3b8' : '#475569'};margin-top:2px;">${esc(it.subtitle)}</div>
          </div>
          <span style="font-size:11px;font-weight:800;color:#ea580c;flex-shrink:0;">দেখুন →</span>
        </a>
      `;
    }).join('');
  }

  function toggleDrawer(forceState) {
    const drawer = ensureDrawer();
    isOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    if (isOpen) {
      renderList();
      drawer.style.display = 'flex';
      fetchFeed();
    } else {
      drawer.style.display = 'none';
    }
  }

  function updateBadges(count) {
    document.querySelectorAll('[data-kb-bell-badge="1"]').forEach((badge) => {
      badge.textContent = count > 99 ? '99+' : String(count);
      badge.style.display = count > 0 ? 'inline-flex' : 'none';
    });
  }

  function attachBellTrigger() {
    const adminBell = document.querySelector('[data-kb-bell-trigger="1"], a[title="Pending Orders"], a[aria-label="Pending Orders"]');
    if (adminBell && !adminBell.dataset.kbBellBound) {
      adminBell.dataset.kbBellBound = '1';
      adminBell.setAttribute('data-kb-bell-trigger', '1');
      adminBell.setAttribute('data-turbo', 'false');
      adminBell.setAttribute('href', 'javascript:void(0)');
      adminBell.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (typeof e.stopImmediatePropagation === 'function') e.stopImmediatePropagation();
        toggleDrawer();
      }, true);
      if (!adminBell.querySelector('[data-kb-bell-badge="1"]')) {
        const b = document.createElement('span');
        b.setAttribute('data-kb-bell-badge', '1');
        b.style.cssText = 'position:absolute;top:-4px;right:-4px;min-width:17px;height:17px;padding:0 4px;border-radius:9999px;background:#ef4444;color:#fff;font-size:10px;font-weight:800;display:none;align-items:center;justify-content:center;';
        adminBell.style.position = 'relative';
        adminBell.appendChild(b);
      }
      return;
    }

    if (document.getElementById('kb-notif-bell-fab')) return;
    const fab = document.createElement('button');
    fab.id = 'kb-notif-bell-fab';
    fab.type = 'button';
    fab.setAttribute('data-kb-bell-trigger', '1');
    fab.setAttribute('aria-label', 'নোটিফিকেশন ইনবক্স');
    fab.style.cssText = 'position:fixed;bottom:calc(132px + env(safe-area-inset-bottom, 0px));right:12px;z-index:99979;width:42px;height:42px;border-radius:9999px;background:#ea580c;color:#fff;border:2px solid #fff;box-shadow:0 8px 20px rgba(234,88,12,0.4);display:flex;align-items:center;justify-content:center;font-size:17px;cursor:pointer;';
    fab.innerHTML = '🔔<span data-kb-bell-badge="1" style="position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 4px;border-radius:9999px;background:#0f172a;color:#fff;font-size:10px;font-weight:800;display:none;align-items:center;justify-content:center;border:1.5px solid #fff;">0</span>';
    fab.addEventListener('click', () => toggleDrawer());
    document.body.appendChild(fab);
  }

  async function fetchFeed() {
    if (isFetching) return;
    isFetching = true;
    try {
      const portalHint = path.includes('/partner') ? 'partner' : (path.includes('/admin') ? 'admin' : (path.includes('/superadmin') ? 'superadmin' : 'employee'));
      const res = await fetch('/api/notifications_feed.php?portal=' + portalHint + '&_t=' + Date.now(), { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.ok) {
        cachedFeed = data;
        updateBadges(Number(data.total_count || 0));
        if (isOpen) renderList();
      }
    } catch (_) {}
    finally {
      isFetching = false;
    }
  }

  function init() {
    attachBellTrigger();
    fetchFeed();
    setInterval(() => { if (!document.hidden) fetchFeed(); }, 45000);
    window.addEventListener('kb:new_order', fetchFeed);
    window.addEventListener('kb:mobile_inbox_view', (e) => {
      const fab = document.getElementById('kb-notif-bell-fab');
      if (!fab) return;
      const mode = e?.detail?.mode || 'list';
      fab.style.display = (window.innerWidth < 768 && (mode === 'chat' || mode === 'profile')) ? 'none' : 'flex';
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window, document);
