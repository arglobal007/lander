/**
 * FAANG-Grade Fluid Touch Ripple Engine
 * Module: TouchRippleEngine
 * Standards: 60fps GPU Hardware-Accelerated Wave Micro-Interactions
 * 
 * Creates expanding radial waves from touch/click coordinates:
 * - Automatically adapts ripple contrast (light wave for dark/colored buttons)
 * - Self-cleaning DOM geometry on animation completion (zero memory leaks)
 * - Safe boundary: skips disabled buttons and inputs
 * 
 * Line Limit: Strictly < 150 lines (Rule 3)
 */

(function (window, document) {
  'use strict';

  function isDarkOrSolid(el) {
    var style = window.getComputedStyle(el);
    var bg = style.backgroundColor || '';
    if (bg.indexOf('rgb') !== -1) {
      var nums = bg.match(/\d+/g);
      if (nums && nums.length >= 3) {
        var r = parseInt(nums[0], 10);
        var g = parseInt(nums[1], 10);
        var b = parseInt(nums[2], 10);
        var brightness = (r * 299 + g * 587 + b * 114) / 1000;
        return brightness < 170; // Dark or saturated
      }
    }
    // Check class names as quick heuristic
    var cls = el.className || '';
    return /bg-(orange|amber|indigo|blue|slate|zinc|gray|red|emerald|green)-[5-9]00|btn-primary|btn-danger|btn-success/.test(cls);
  }

  function spawnRipple(target, clientX, clientY) {
    if (!target || !(target instanceof HTMLElement)) return;
    if (target.hasAttribute('disabled') || target.classList.contains('disabled')) return;

    var rect = target.getBoundingClientRect();
    if (rect.width === 0 || rect.height === 0) return;

    // Apply clipping container class if missing
    if (!target.classList.contains('has-ripple')) {
      target.classList.add('has-ripple');
    }

    var ripple = document.createElement('span');
    ripple.className = 'kb-touch-ripple';

    // Contrast adaptation
    if (isDarkOrSolid(target)) {
      ripple.classList.add('kb-touch-ripple-light');
    }

    // Diameter covers hypotenuse of the target element
    var size = Math.max(rect.width, rect.height) * 1.5;
    ripple.style.width = size + 'px';
    ripple.style.height = size + 'px';

    // Position relative to element
    var x = clientX ? (clientX - rect.left) : (rect.width / 2);
    var y = clientY ? (clientY - rect.top) : (rect.height / 2);

    ripple.style.left = x + 'px';
    ripple.style.top = y + 'px';

    target.appendChild(ripple);

    // Self-destruct after animation completes
    var removeRipple = function () {
      if (ripple.parentNode) {
        ripple.parentNode.removeChild(ripple);
      }
    };

    ripple.addEventListener('animationend', removeRipple, { once: true });
    // Safety fallback timer
    setTimeout(removeRipple, 550);
  }

  function init() {
    // Delegated pointerdown / mousedown event listener
    var eventType = window.PointerEvent ? 'pointerdown' : 'mousedown';

    document.addEventListener(eventType, function (e) {
      var target = e.target;
      if (!target || !(target instanceof HTMLElement)) return;

      // Match interactive buttons, links and cards
      var btn = target.closest('button, .btn, a.btn, [role="button"], .has-ripple, .badge-clickable, .card-action');
      if (btn) {
        spawnRipple(btn, e.clientX, e.clientY);
      }
    }, { passive: true });
  }

  window.TouchRipple = {
    spawn: spawnRipple,
    init: init
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})(window, document);
