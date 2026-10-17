/**
 * Mobile PWA Native-Feel & UX Assistant (FAANG Grade)
 * 1. Fluid Floating Scroll-To-Top Assistant (Zero Scroll-Lock)
 * 2. Realtime Network Connectivity Radar (Offline / Online Status Pill)
 * 3. Tactile Haptic Micro-Interactions
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 140 lines (Rule 3)
 */

(function () {
  'use strict';

  // 1. Create Floating Scroll-To-Top Assistant Button
  let scrollBtn = null;
  let isScrolling = false;

  function initScrollToTop() {
    if (document.getElementById('kb-scroll-top-btn')) return;

    scrollBtn = document.createElement('button');
    scrollBtn.id = 'kb-scroll-top-btn';
    scrollBtn.type = 'button';
    scrollBtn.setAttribute('aria-label', 'Scroll to top');
    scrollBtn.style.cssText = [
      'position: fixed',
      'bottom: 76px',
      'right: 16px',
      'z-index: 99998',
      'width: 42px',
      'height: 42px',
      'border-radius: 9999px',
      'background: #0f172a',
      'color: #ffffff',
      'border: 1.5px solid rgba(234, 88, 12, 0.7)',
      'box-shadow: 0 10px 25px -4px rgba(0, 0, 0, 0.4), 0 0 12px rgba(234, 88, 12, 0.3)',
      'display: flex',
      'align-items: center',
      'justify-content: center',
      'font-size: 16px',
      'cursor: pointer',
      'opacity: 0',
      'transform: translateY(20px) scale(0.85)',
      'pointer-events: none',
      'transition: opacity 0.25s cubic-bezier(0.16, 1, 0.3, 1), transform 0.25s cubic-bezier(0.16, 1, 0.3, 1)',
      '-webkit-tap-highlight-color: transparent'
    ].join(';');

    scrollBtn.innerHTML = '&#9650;'; // Up triangle arrow

    scrollBtn.addEventListener('click', function (e) {
      e.preventDefault();
      if (navigator.vibrate) navigator.vibrate(25);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    document.body ? document.body.appendChild(scrollBtn) : document.documentElement.appendChild(scrollBtn);

    window.addEventListener('scroll', function () {
      if (!isScrolling) {
        window.requestAnimationFrame(function () {
          const y = window.scrollY || document.documentElement.scrollTop || 0;
          if (y > 320) {
            scrollBtn.style.opacity = '1';
            scrollBtn.style.transform = 'translateY(0) scale(1)';
            scrollBtn.style.pointerEvents = 'auto';
          } else {
            scrollBtn.style.opacity = '0';
            scrollBtn.style.transform = 'translateY(20px) scale(0.85)';
            scrollBtn.style.pointerEvents = 'none';
          }
          isScrolling = false;
        });
        isScrolling = true;
      }
    }, { passive: true });
  }

  // 2. Realtime Network Connectivity Radar (Offline / Online Pill)
  let netPill = null;
  let netPillTimer = null;

  function showNetworkStatus(isOnline) {
    if (!netPill) {
      netPill = document.createElement('div');
      netPill.id = 'kb-net-status-pill';
      netPill.style.cssText = [
        'position: fixed',
        'top: 14px',
        'left: 50%',
        'transform: translateX(-50%) translateY(-25px)',
        'z-index: 999999',
        'padding: 7px 16px',
        'border-radius: 9999px',
        'font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
        'font-size: 12px',
        'font-weight: 700',
        'display: flex',
        'align-items: center',
        'gap: 8px',
        'box-shadow: 0 10px 25px -5px rgba(0,0,0,0.3)',
        'opacity: 0',
        'transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1)',
        'pointer-events: none'
      ].join(';');
      document.body ? document.body.appendChild(netPill) : document.documentElement.appendChild(netPill);
    }

    if (netPillTimer) clearTimeout(netPillTimer);

    if (!isOnline) {
      netPill.style.background = '#991b1b'; // Red / Rose
      netPill.style.color = '#fee2e2';
      netPill.style.border = '1px solid #ef4444';
      netPill.innerHTML = '<span>⚠️ ইন্টারনেট সংযোগ বিচ্ছিন্ন — অফলাইন মোড</span>';
      netPill.style.opacity = '1';
      netPill.style.transform = 'translateX(-50%) translateY(0)';
      if (navigator.vibrate) navigator.vibrate([80, 50, 80]);
    } else {
      netPill.style.background = '#15803d'; // Green
      netPill.style.color = '#dcfce7';
      netPill.style.border = '1px solid #22c55e';
      netPill.innerHTML = '<span>✅ ইন্টারনেট সংযোগ ফিরে এসেছে</span>';
      netPill.style.opacity = '1';
      netPill.style.transform = 'translateX(-50%) translateY(0)';
      if (navigator.vibrate) navigator.vibrate(30);

      netPillTimer = setTimeout(function () {
        netPill.style.opacity = '0';
        netPill.style.transform = 'translateX(-50%) translateY(-25px)';
      }, 3000);
    }
  }

  window.addEventListener('offline', function () { showNetworkStatus(false); });
  window.addEventListener('online', function () { showNetworkStatus(true); });

  // 3. Android Hardware Back Button & Swipe Back Modal Closer (Modal History Stack)
  let modalPushed = false;

  function getActiveModal() {
    const ids = [
      'manualOrderModal',
      'orderModal',
      'orderDrawer',
      'courierTrackingModal',
      'statusModal',
      'quickEditModal',
      'empSidebarOverlay'
    ];
    for (let i = 0; i < ids.length; i++) {
      const el = document.getElementById(ids[i]);
      if (el && !el.classList.contains('hidden') && getComputedStyle(el).display !== 'none') {
        return el;
      }
    }
    return document.querySelector('.admin-mobile-drawer:not(.hidden)');
  }

  function dismissActiveModal(modal) {
    if (!modal) return;
    if (modal.id === 'manualOrderModal' && typeof window.closeManualOrderModal === 'function') {
      window.closeManualOrderModal();
    } else if (modal.id === 'orderModal' && typeof window.closeOrderModal === 'function') {
      window.closeOrderModal();
    } else if (modal.id === 'orderDrawer' && window.OrdersHub?.DrawerManager) {
      window.OrdersHub.DrawerManager.toggleDrawer(false);
    } else if (modal.id === 'courierTrackingModal' && typeof window.closeCourierTrackingModal === 'function') {
      window.closeCourierTrackingModal();
    } else if (modal.id === 'empSidebarOverlay' && typeof window.toggleEmpSidebar === 'function') {
      window.toggleEmpSidebar(false);
    } else {
      const closeBtn = modal.querySelector('[data-drawer="close"], [data-modal-close], button.close, [onclick*="close"]');
      if (closeBtn) closeBtn.click();
      else modal.classList.add('hidden');
    }
  }

  function initModalBackStack() {
    if (!window.history || !window.history.pushState) return;

    const observer = new MutationObserver(function () {
      const active = getActiveModal();
      if (active && !modalPushed) {
        modalPushed = true;
        history.pushState({ kbModalOpen: true }, '');
      } else if (!active && modalPushed) {
        modalPushed = false;
      }
    });

    if (document.body) {
      observer.observe(document.body, { attributes: true, subtree: true, attributeFilter: ['class', 'style'] });
    }

    window.addEventListener('popstate', function () {
      const active = getActiveModal();
      if (active) {
        modalPushed = false;
        dismissActiveModal(active);
      }
    });
  }

  // Initial check
  if (typeof navigator.onLine === 'boolean' && !navigator.onLine) {
    setTimeout(function () { showNetworkStatus(false); }, 1200);
  }

  // Initialize on DOM load
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      initScrollToTop();
      initModalBackStack();
    });
  } else {
    initScrollToTop();
    initModalBackStack();
  }
})();
