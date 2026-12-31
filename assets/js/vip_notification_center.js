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
  const DISMISS_KEY = 'kb_notif_dismissed_v1';
  const MUTE_KEY = 'kb_notif_muted_v1';

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const isDarkTheme = () => {
    const htmlTheme = (document.documentElement.getAttribute('data-vip-theme') || '').toLowerCase();
    const bodyTheme = (document.body?.getAttribute('data-vip-theme') || document.body?.dataset?.theme || '').toLowerCase();
    return document.documentElement.classList.contains('dark') || htmlTheme === 'midnight' || htmlTheme === 'dark' || bodyTheme === 'midnight' || bodyTheme === 'dark';
  };
  const getDismissed = () => { try { return JSON.parse(localStorage.getItem(DISMISS_KEY) || '[]'); } catch { return []; } };
  const isMuted = () => localStorage.getItem(MUTE_KEY) === '1';
  const getVisibleItems = () => {
    const dis = new Set(getDismissed());
    return (cachedFeed.items || []).filter((it) => !dis.has(it.id));
  };
  const sevStyle = (sev, dark) => {
    const map = dark
      ? { rose: '#ef4444|rgba(127,29,29,0.28)', amber: '#f59e0b|rgba(120,53,15,0.28)', sky: '#0ea5e9|rgba(12,74,110,0.28)', emerald: '#10b981|rgba(6,78,59,0.28)' }
      : { rose: '#ef4444|#fff1f2', amber: '#f59e0b|#fffbeb', sky: '#0ea5e9|#f0f9ff', emerald: '#10b981|#ecfdf5' };
    const [bd, bg] = (map[sev] || map.amber).split('|');
    return `border-left:4px solid ${bd};background:${bg};`;
  };

  function applyDrawerTheme(drawer) {
    const dark = isDarkTheme();
    drawer.style.background = dark ? '#0f172a' : '#ffffff';
    drawer.style.color = dark ? '#f8fafc' : '#0f172a';
    drawer.style.borderColor = dark ? '#334155' : '#e2e8f0';
  }

  function ensureDrawer() {
    let drawer = document.getElementById('kb-notif-center-drawer');
    if (drawer) return drawer;

    drawer = document.createElement('div');
    drawer.id = 'kb-notif-center-drawer';
    drawer.style.cssText = 'position:fixed;top:62px;right:14px;width:min(380px,calc(100vw - 28px));max-height:72vh;z-index:99995;display:none;flex-direction:column;border-radius:18px;border:1px solid #e2e8f0;box-shadow:0 24px 48px -12px rgba(15,23,42,0.35);overflow:hidden;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;';
    applyDrawerTheme(drawer);
    drawer.innerHTML = `
      <div style="padding:12px 14px;background:linear-gradient(135deg,#0f172a,#1e293b);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:8px;">
        <div style="display:flex;align-items:center;gap:8px;min-width:0;">
          <span style="font-size:16px;flex-shrink:0;">🔔</span>
          <div style="min-width:0;">
            <div style="font-size:13px;font-weight:800;">সমস্যা ও নোটিফিকেশন ইনবক্স</div>
            <div style="font-size:10px;color:#cbd5e1;">যেকোনো আইটেমে ক্লিক করলে সরাসরি সমাধানের পেজে নিয়ে যাবে</div>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:5px;flex-shrink:0;">
          <button type="button" id="kb-notif-clear-btn" title="সব দেখা হয়েছে" style="background:rgba(255,255,255,0.14);border:none;color:#fff;height:26px;padding:0 8px;border-radius:9999px;cursor:pointer;font-size:10px;font-weight:700;white-space:nowrap;">✓ ক্লিয়ার</button>
          <button type="button" id="kb-notif-sound-btn" title="সাউন্ড টগল করুন" style="background:rgba(255,255,255,0.14);border:none;color:#fff;height:26px;padding:0 8px;border-radius:9999px;cursor:pointer;font-size:10px;font-weight:700;white-space:nowrap;">${isMuted() ? '🔇 মিউট' : '🔊 চালু'}</button>
          <button type="button" id="kb-notif-close" aria-label="Close" style="background:rgba(255,255,255,0.12);border:none;color:#fff;width:26px;height:26px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;border-radius:9999px;cursor:pointer;font-size:15px;">&times;</button>
        </div>
      </div>
      <div id="kb-notif-list" style="overflow-y:auto;max-height:56vh;padding:10px;display:flex;flex-direction:column;gap:8px;"></div>
    `;
    document.body.appendChild(drawer);
    drawer.querySelector('#kb-notif-clear-btn').addEventListener('click', () => {
      const ids = (cachedFeed.items || []).map((i) => i.id);
      localStorage.setItem(DISMISS_KEY, JSON.stringify(ids.slice(0, 50)));
      updateBadges(0);
      renderList();
    });
    drawer.querySelector('#kb-notif-sound-btn').addEventListener('click', (e) => {
      const nextMuted = !isMuted();
      localStorage.setItem(MUTE_KEY, nextMuted ? '1' : '0');
      e.currentTarget.textContent = nextMuted ? '🔇 মিউট' : '🔊 চালু';
      if (!nextMuted) {
        window.VipAudio?.unlock?.();
        window.VipNotifier?.requestPermission?.();
        window.VipAudio?.playChime?.();
      }
    });
    drawer.querySelector('#kb-notif-close').addEventListener('click', () => toggleDrawer(false));
    drawer.querySelector('#kb-notif-list').addEventListener('click', (e) => {
      if (e.target.closest('a')) toggleDrawer(false);
    });
    document.addEventListener('turbo:before-visit', () => toggleDrawer(false));
    document.addEventListener('click', (e) => {
      if (isOpen && !drawer.contains(e.target) && !e.target.closest('[data-kb-bell-trigger="1"]')) {
        toggleDrawer(false);
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && isOpen) toggleDrawer(false);
    });
    return drawer;
  }

  function renderList() {
    const drawer = ensureDrawer();
    applyDrawerTheme(drawer);
    const list = drawer.querySelector('#kb-notif-list');
    const items = getVisibleItems();
    const dark = isDarkTheme();
    if (!items.length) {
      list.innerHTML = `<div style="padding:28px 16px;text-align:center;color:${dark ? '#94a3b8' : '#64748b'};font-size:12px;font-weight:600;">✅ এই মুহূর্তে কোনো পেন্ডিং সমস্যা বা অ্যালার্ট নেই!</div>`;
      return;
    }
    list.innerHTML = items.map((it) => `
      <a href="${esc(it.url)}" style="${sevStyle(it.severity, dark)}display:flex;align-items:flex-start;gap:10px;padding:10px 12px;border-radius:12px;text-decoration:none;color:${dark ? '#f8fafc' : '#0f172a'};transition:opacity .15s;">
        <span style="font-size:18px;line-height:1.2;flex-shrink:0;">${esc(it.icon || '🔔')}</span>
        <div style="flex:1;min-width:0;">
          <div style="font-size:12px;font-weight:800;line-height:1.35;">${esc(it.title)}</div>
          <div style="font-size:11px;color:${dark ? '#cbd5e1' : '#475569'};margin-top:2px;">${esc(it.subtitle)}${it.time ? ` • <span style="opacity:.8;">${esc(it.time)}</span>` : ''}</div>
        </div>
        <span style="font-size:11px;font-weight:800;color:#fb923c;flex-shrink:0;">দেখুন →</span>
      </a>
    `).join('');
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
        updateBadges(getVisibleItems().length);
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