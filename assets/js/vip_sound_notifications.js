/**
 * VIP Realtime Sound & Push Notification Engine
 * Apple & Meta inspired harmonic Web Audio synthesizer & live order radar
 * 
 * @version 3.386.0
 * Line Limit: Strictly < 200 lines (FAANG Global Rule 3)
 */

(function () {
  'use strict';

  let audioCtx = null, isAudioUnlocked = false, lastKnownOrderId = 0, isPolling = false, pulseTimer = null;

  function getAudioContext() {
    if (!audioCtx) {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (AudioContextClass) audioCtx = new AudioContextClass();
    }
    if (audioCtx?.state === 'suspended') audioCtx.resume().catch(() => {});
    return audioCtx;
  }

  function unlockAudio() {
    if (isAudioUnlocked) return;
    const ctx = getAudioContext();
    if (ctx) {
      try {
        const buffer = ctx.createBuffer(1, 1, 22050), source = ctx.createBufferSource();
        source.buffer = buffer; source.connect(ctx.destination); source.start(0);
        isAudioUnlocked = true;
      } catch {}
    }
  }

  ['pointerdown', 'touchstart', 'click', 'keydown'].forEach(evt => {
    window.addEventListener(evt, unlockAudio, { once: true, passive: true });
  });

  function playChime(type = 'new_order') {
    if (localStorage.getItem('kb_order_sound_enabled') === 'false') return;
    try {
      const ctx = getAudioContext();
      if (!ctx) return;
      const now = ctx.currentTime;
      if (type === 'new_order') {
        const notes = [
          { freq: 587.33, start: now, stop: now + 0.45, gain: 0.28 },
          { freq: 880.00, start: now + 0.12, stop: now + 0.65, gain: 0.35 },
          { freq: 1174.66, start: now + 0.25, stop: now + 0.95, gain: 0.40 }
        ];
        notes.forEach(n => {
          const osc = ctx.createOscillator(), gainNode = ctx.createGain();
          osc.type = 'sine'; osc.frequency.setValueAtTime(n.freq, n.start);
          gainNode.gain.setValueAtTime(0.001, n.start);
          gainNode.gain.exponentialRampToValueAtTime(n.gain, n.start + 0.04);
          gainNode.gain.exponentialRampToValueAtTime(0.0001, n.stop);
          osc.connect(gainNode); gainNode.connect(ctx.destination);
          osc.onended = () => { try { osc.disconnect(); gainNode.disconnect(); } catch (_) {} };
          osc.start(n.start); osc.stop(n.stop);
        });
        if (navigator.userActivation?.hasBeenActive) navigator.vibrate?.([120, 80, 140]);
      } else if (type === 'success') {
        const osc = ctx.createOscillator(), gainNode = ctx.createGain();
        osc.type = 'triangle'; osc.frequency.setValueAtTime(659.25, now);
        osc.frequency.setValueAtTime(880.00, now + 0.10);
        gainNode.gain.setValueAtTime(0.2, now);
        gainNode.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc.connect(gainNode); gainNode.connect(ctx.destination);
        osc.onended = () => { try { osc.disconnect(); gainNode.disconnect(); } catch (_) {} };
        osc.start(now); osc.stop(now + 0.38);
        if (navigator.userActivation?.hasBeenActive) navigator.vibrate?.(40);
      }
    } catch {}
  }

  function escHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }

  function resolveOrderDeepLink(order) {
    const p = (window.location.pathname || '').toLowerCase();
    const q = encodeURIComponent(String(order?.order_number || order?.id || ''));
    if (p.includes('/admin')) return `/admin/orders.php?q=${q}`;
    if (p.includes('/partner')) return `/partner/orders.php?q=${q}`;
    if (p.includes('/superadmin')) return `/superadmin/index.php`;
    return `/employee/orders.php?q=${q}`;
  }

  function showFloatingOrderBanner(order) {
    try {
      const bannerId = 'kb-vip-order-toast-' + Number(order.id || 0);
      if (document.getElementById(bannerId)) return;
      const targetUrl = resolveOrderDeepLink(order);
      const toast = document.createElement('div');
      toast.id = bannerId;
      toast.style.cssText = 'position:fixed;top:14px;right:14px;z-index:999999;background:#0f172a;color:#ffffff;padding:12px 16px;border-radius:16px;border:1px solid rgba(234,88,12,0.4);box-shadow:0 20px 35px -5px rgba(0,0,0,0.5),0 0 15px rgba(234,88,12,0.3);max-width:360px;width:calc(100vw - 28px);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;display:flex;align-items:center;gap:12px;cursor:pointer;transform:translateY(-20px);opacity:0;transition:all 0.35s cubic-bezier(0.16,1,0.3,1)';
      toast.innerHTML = `
        <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#ea580c,#c2410c);display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">🔔</div>
        <div style="flex:1;min-width:0;">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
            <span style="font-weight:800;font-size:13px;color:#f97316;">${escHtml(order.order_number)}</span>
            <span style="font-size:11px;background:#22c55e;color:#fff;padding:1px 6px;border-radius:99px;font-weight:700;">৳${escHtml(order.total_amount)}</span>
          </div>
          <div style="font-size:12px;font-weight:600;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">
            ${escHtml(order.customer_name)} &bull; ${escHtml(order.customer_phone)}
          </div>
          <div style="font-size:10px;color:#fb923c;font-weight:700;margin-top:2px;">অর্ডার দেখতে ক্লিক করুন →</div>
        </div>
        <button type="button" data-close="1" style="background:none;border:none;color:#94a3b8;font-size:16px;cursor:pointer;padding:4px;">&times;</button>
      `;
      toast.addEventListener('click', (e) => {
        if (e.target && e.target.closest && e.target.closest('[data-close="1"]')) {
          toast.remove();
          return;
        }
        window.location.href = targetUrl;
      });
      document.body.appendChild(toast);
      requestAnimationFrame(() => { toast.style.transform = 'translateY(0)'; toast.style.opacity = '1'; });
      setTimeout(() => {
        toast.style.opacity = '0'; toast.style.transform = 'translateY(-15px)';
        setTimeout(() => toast.remove(), 400);
      }, 7000);
    } catch {}
  }

  function showNativeNotification(order) {
    try {
      if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
        const targetUrl = resolveOrderDeepLink(order);
        const n = new Notification(`🎉 নতুন অর্ডার: ${order.order_number}`, {
          body: `${order.customer_name} (${order.customer_phone}) — ৳${order.total_amount}`,
          icon: '/favicon.svg', badge: '/favicon.svg', tag: 'kb-order-' + order.id
        });
        n.onclick = () => {
          try { window.focus(); } catch (_) {}
          window.location.href = targetUrl;
          n.close();
        };
      }
    } catch {}
  }

  function isPublicOrLoginRoute() {
    const path = (window.location.pathname || '').toLowerCase();
    return path.includes('login') || path.includes('pay_advance') || path.includes('staff.php');
  }

  async function pollOrderPulse() {
    if (isPolling || isPublicOrLoginRoute()) return;
    isPolling = true;

    try {
      const url = `/api/order_pulse.php?last_id=${lastKnownOrderId}&_t=${Date.now()}`;
      const res = await fetch(url, { cache: 'no-store' });
      if (res.status === 401 || res.status === 403) {
        if (pulseTimer) clearInterval(pulseTimer);
        pulseTimer = null; isPolling = false; return;
      }
      if (!res.ok) { isPolling = false; return; }
      const data = await res.json();
      if (data?.ok) {
        if (typeof data.pending_count === 'number') {
          const formatted = data.pending_count.toLocaleString();
          document.querySelectorAll('[data-nav-badge="nav_orders"], [data-group-badge="grp_orders"]').forEach(el => {
            el.textContent = formatted;
            el.classList.toggle('hidden', data.pending_count <= 0);
          });
        }
        if (lastKnownOrderId === 0) {
          lastKnownOrderId = data.latest_id;
        } else if (data.has_new && Array.isArray(data.new_orders)) {
          lastKnownOrderId = data.latest_id;
          playChime('new_order');
          data.new_orders.forEach(order => {
            showFloatingOrderBanner(order);
            showNativeNotification(order);
          });
          window.dispatchEvent(new CustomEvent('kb:new_order', { detail: data }));
        }
      }
    } catch {} finally {
      isPolling = false;
    }
  }

  function startPulse() {
    if (isPublicOrLoginRoute()) return;
    if (pulseTimer) clearInterval(pulseTimer);
    
    // FAANG Anti-Flood Guard: Staggered jitter prevents thundering-herd DB spikes
    const jitter = Math.floor(Math.random() * 5000);
    const interval = (document.hidden ? 90000 : 30000) + jitter;
    pulseTimer = setInterval(() => {
      if (typeof navigator !== 'undefined' && 'onLine' in navigator && !navigator.onLine) return;
      pollOrderPulse();
    }, interval);

    if (!document.hidden) {
      pollOrderPulse();
    }
  }

  document.addEventListener('visibilitychange', startPulse);

  function requestNotificationPermission() {
    if ('Notification' in window && Notification.permission !== 'granted') {
      Notification.requestPermission().then(perm => { if (perm === 'granted') playChime('success'); });
    }
  }

  setTimeout(startPulse, 2500);

  window.VipAudio = { playChime, unlock: unlockAudio };
  window.VipNotifier = { startPulse, requestPermission: requestNotificationPermission, playChime };
})();
