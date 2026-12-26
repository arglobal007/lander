/**
 * FAANG-Grade Native Haptic Touch Vibration Engine
 * Module: HapticFeedbackManager
 * Standards: W3C Vibration API with Zero-Lag Graceful Degradation
 * 
 * Provides tactile physical feedback for mobile PWA touch interactions:
 * - 1-tap dial / phone call actions
 * - Order clipboard copy & customer text formatters
 * - Order status changes (dropdown transitions)
 * - Biometric unlock & sound notification toggles
 * 
 * Line Limit: Strictly < 200 lines
 */

(function (window, document) {
  'use strict';

  var isVibrateSupported = typeof navigator !== 'undefined' && typeof navigator.vibrate === 'function';
  var lastVibrateTime = 0;
  var MIN_INTERVAL_MS = 60; // Throttle to prevent vibration fatigue

  var HapticFeedback = {
    isSupported: function () {
      return isVibrateSupported;
    },

    /**
     * Low-level trigger with safety throttle & error boundary
     * @param {number|number[]} pattern Duration in ms or pattern array
     */
    trigger: function (pattern) {
      if (!isVibrateSupported) return false;
      if (navigator.userActivation && !navigator.userActivation.hasBeenActive) return false;
      var now = Date.now();
      if (now - lastVibrateTime < MIN_INTERVAL_MS) return false;
      lastVibrateTime = now;

      try {
        return navigator.vibrate(pattern);
      } catch (err) {
        // Graceful silent fallback if blocked by browser policy
        return false;
      }
    },

    // Ultra-light 10ms tap for subtle navigation / tab switches
    tick: function () {
      return this.trigger(10);
    },

    // Standard 18ms crisp tap for buttons & toggles
    light: function () {
      return this.trigger(18);
    },

    // Medium 30ms tap for modal triggers & dropdown selections
    medium: function () {
      return this.trigger(30);
    },

    // Heavy 45ms tap for primary commit actions
    heavy: function () {
      return this.trigger(45);
    },

    // Elegant double-pulse [25ms, 40ms pause, 25ms] for copy & confirmation
    success: function () {
      return this.trigger([25, 40, 25]);
    },

    // Cautionary buzz [40ms, 50ms pause, 40ms] for on-hold & warnings
    warning: function () {
      return this.trigger([40, 50, 40]);
    },

    // Error alert [60ms, 40ms pause, 60ms, 40ms pause, 70ms] for cancellations & failures
    error: function () {
      return this.trigger([60, 40, 60, 40, 70]);
    },

    /**
     * Initializes global event delegation for touch/click elements
     */
    init: function () {
      if (!isVibrateSupported) return;

      // Click / Pointerdown delegation
      document.addEventListener('click', function (e) {
        var target = e.target;
        if (!target || !(target instanceof HTMLElement)) return;

        // Explicit data-haptic attribute has top priority
        var explicit = target.closest('[data-haptic]');
        if (explicit) {
          var type = explicit.getAttribute('data-haptic');
          if (type && typeof HapticFeedback[type] === 'function') {
            HapticFeedback[type]();
            return;
          }
        }

        var btnEl = target.closest('button');

        // Copy button triggers double-pulse success
        if (target.closest('.copy-btn, [data-action="copy"]') || (btnEl && btnEl.querySelector('.fa-copy, .fa-clipboard'))) {
          HapticFeedback.success();
          return;
        }

        // Dial / Call button triggers crisp medium tap
        if (target.closest('a[href^="tel:"], .dial-btn') || (btnEl && btnEl.querySelector('.fa-phone'))) {
          HapticFeedback.medium();
          return;
        }

        // General interactive buttons get a subtle light tap
        var btn = target.closest('button, .btn, a.btn, [role="button"], input[type="submit"]');
        if (btn && !btn.hasAttribute('disabled')) {
          HapticFeedback.light();
          return;
        }
      }, { passive: true });

      // Dropdown changes trigger selection tick
      document.addEventListener('change', function (e) {
        var target = e.target;
        if (target && target.tagName === 'SELECT') {
          var val = (target.value || '').toLowerCase();
          if (val.indexOf('cancel') !== -1) {
            HapticFeedback.error();
          } else if (val.indexOf('hold') !== -1) {
            HapticFeedback.warning();
          } else if (val.indexOf('confirm') !== -1 || val.indexOf('process') !== -1) {
            HapticFeedback.success();
          } else {
            HapticFeedback.tick();
          }
        }
      }, { passive: true });
    }
  };

  // Expose global singletons
  window.HapticFeedback = HapticFeedback;
  window.Haptics = HapticFeedback;

  // Auto-boot when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      HapticFeedback.init();
    });
  } else {
    HapticFeedback.init();
  }
})(window, document);
