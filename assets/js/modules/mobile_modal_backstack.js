/**
 * Mobile PWA Hardware Back Button & Modal Backstack Manager
 * Intercepts Android back gestures & browser popstate to gracefully dismiss active modals.
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
  'use strict';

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

  window.MobileModalBackstack = {
    getActiveModal,
    dismissActiveModal,
    init: initModalBackStack
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initModalBackStack);
  } else {
    initModalBackStack();
  }
})(window);
