/**
 * VIP Realtime Sound & Push Notification Engine
 * Apple & Meta inspired harmonic Web Audio synthesizer & live order radar
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 200 lines (FAANG Global Rule 3)
 */

(function () {
  'use strict';

  let audioCtx = null;
  let isAudioUnlocked = false;
  let lastKnownOrderId = 0;
  let isPolling = false;
  let pulseTimer = null;

  // 1. Web Audio API Initialization & Autoplay Unlock
  function getAudioContext() {
    if (!audioCtx) {
      const AudioContextClass = window.AudioContext || window.webkitAudioContext;
      if (AudioContextClass) audioCtx = new AudioContextClass();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    return audioCtx;
  }

  function unlockAudio() {
    if (isAudioUnlocked) return;
    const ctx = getAudioContext();
    if (ctx) {
      // Play a 1ms silent buffer to satisfy mobile browser autoplay policy
      try {
        const buffer = ctx.createBuffer(1, 1, 22050);
        const source = ctx.createBufferSource();
        source.buffer = buffer;
        source.connect(ctx.destination);
        source.start(0);
        isAudioUnlocked = true;
      } catch (_) {}
    }
  }

  ['pointerdown', 'touchstart', 'click', 'keydown'].forEach(evt => {
    window.addEventListener(evt, unlockAudio, { once: true, passive: true });
  });

  // 2. VIP Harmonic Sound Synthesizer
  function playChime(type = 'new_order') {
    const isSoundEnabled = localStorage.getItem('kb_order_sound_enabled') !== 'false';
    if (!isSoundEnabled) return;

    try {
      const ctx = getAudioContext();
      if (!ctx) return;

      const now = ctx.currentTime;
      if (type === 'new_order') {
        // 3-Tone Crystalline Harmonic Chord (D5 -> A5 -> D6)
        const notes = [
          { freq: 587.33, start: now, stop: now + 0.45, gain: 0.28 },
          { freq: 880.00, start: now + 0.12, stop: now + 0.65, gain: 0.35 },
          { freq: 1174.66, start: now + 0.25, stop: now + 0.95, gain: 0.40 }
        ];

        notes.forEach(n => {
          const osc = ctx.createOscillator();
          const gainNode = ctx.createGain();
          osc.type = 'sine';
          osc.frequency.setValueAtTime(n.freq, n.start);
          gainNode.gain.setValueAtTime(0.001, n.start);
          gainNode.gain.exponentialRampToValueAtTime(n.gain, n.start + 0.04);
          gainNode.gain.exponentialRampToValueAtTime(0.0001, n.stop);
          osc.connect(gainNode);
          gainNode.connect(ctx.destination);
          osc.start(n.start);
          osc.stop(n.stop);
        });

        // Mobile Haptic Vibration
        if (navigator.vibrate) navigator.vibrate([120, 80, 140]);
      } else if (type === 'success') {
        // Crisp 2-Tone Confirmation
        const osc = ctx.createOscillator();
        const gainNode = ctx.createGain();
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(659.25, now);
        osc.frequency.setValueAtTime(880.00, now + 0.10);
        gainNode.gain.setValueAtTime(0.2, now);
        gainNode.gain.exponentialRampToValueAtTime(0.001, now + 0.35);
        osc.connect(gainNode);
        gainNode.connect(ctx.destination);
        osc.start(now);
        osc.stop(now + 0.38);
        if (navigator.vibrate) navigator.vibrate(40);
      }
    } catch (_) {}
  }

  // 3. Floating VIP Notification Banner
  function showFloatingOrderBanner(order) {
    try {
      const bannerId = 'kb-vip-order-toast-' + order.id;
      if (document.getElementById(bannerId)) return;

      const toast = document.createElement('div');
      toast.id = bannerId;
      toast.style.cssText = [
        'position: fixed', 'top: 14px', 'right: 14px', 'z-index: 999999',
        'background: #0f172a', 'color: #ffffff', 'padding: 12px 16px',
        'border-radius: 16px', 'border: 1px solid rgba(234, 88, 12, 0.4)',
        'box-shadow: 0 20px 35px -5px rgba(0, 0, 0, 0.5), 0 0 15px rgba(234, 88, 12, 0.3)',
        'max-width: 360px', 'width: calc(100vw - 28px)',
        'font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
        'display: flex', 'align-items: center', 'gap: 12px',
        'transform: translateY(-20px)', 'opacity: 0',
        'transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1)'
      ].join(';');

      toast.innerHTML = `
        <div style="width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#ea580c,#c2410c);display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">
          🔔
        </div>
        <div style="flex:1;min-width:0;">
          <div style="display:flex;align-items:center;justify-content:between;gap:6px;">
            <span style="font-weight:800;font-size:13px;color:#f97316;">${order.order_number}</span>
            <span style="font-size:11px;background:#22c55e;color:#fff;padding:1px 6px;border-radius:99px;font-weight:700;">৳${order.total_amount}</span>
          </div>
          <div style="font-size:12px;font-weight:600;color:#e2e8f0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px;">
            ${order.customer_name} &bull; ${order.customer_phone}
          </div>
        </div>
        <button type="button" onclick="this.closest('#${bannerId}').remove()" style="background:none;border:none;color:#94a3b8;font-size:16px;cursor:pointer;padding:4px;">&times;</button>
      `;

      document.body.appendChild(toast);
      requestAnimationFrame(() => {
        toast.style.transform = 'translateY(0)';
        toast.style.opacity = '1';
      });

      setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-15px)';
        setTimeout(() => toast.remove(), 400);
      }, 7000);
    } catch (_) {}
  }

  // 4. Native OS Web Notification
  function showNativeNotification(order) {
    try {
      if ('Notification' in window && Notification.permission === 'granted' && document.hidden) {
        new Notification(`🎉 নতুন অর্ডার: ${order.order_number}`, {
          body: `${order.customer_name} (${order.customer_phone}) — ৳${order.total_amount}`,
          icon: '/favicon.svg',
          badge: '/favicon.svg',
          tag: 'kb-order-' + order.id
        });
      }
    } catch (_) {}
  }

  // 5. Realtime Pulse Heartbeat
  async function pollOrderPulse() {
    if (isPolling) return;
    const path = (window.location.pathname || '').toLowerCase();
    if (path.includes('login') || path.includes('pay_advance')) return;
    isPolling = true;

    try {
      const url = `/api/order_pulse.php?last_id=${lastKnownOrderId}&_t=${Date.now()}`;
      const res = await fetch(url, { cache: 'no-store' });
      if (res.status === 401 || res.status === 403) {
        if (pulseTimer) clearInterval(pulseTimer);
        pulseTimer = null;
        isPolling = false;
        return;
      }
      if (!res.ok) {
        isPolling = false;
        return;
      }
      const data = await res.json();

      if (data && data.ok) {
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
    } catch (_) {} finally {
      isPolling = false;
    }
  }

  function startPulse() {
    const path = (window.location.pathname || '').toLowerCase();
    if (path.includes('login') || path.includes('pay_advance')) return;
    pollOrderPulse();
    if (pulseTimer) clearInterval(pulseTimer);
    const interval = document.hidden ? 25000 : 12000;
    pulseTimer = setInterval(pollOrderPulse, interval);
  }

  document.addEventListener('visibilitychange', () => {
    startPulse();
  });

  // Request browser Notification permission on explicit trigger
  function requestNotificationPermission() {
    if ('Notification' in window && Notification.permission !== 'granted') {
      Notification.requestPermission().then(perm => {
        if (perm === 'granted') playChime('success');
      });
    }
  }

  // Start radar after initial DOM load
  setTimeout(startPulse, 2500);

  // Global APIs
  window.VipAudio = { playChime, unlock: unlockAudio };
  window.VipNotifier = { startPulse, requestPermission: requestNotificationPermission, playChime };
})();
