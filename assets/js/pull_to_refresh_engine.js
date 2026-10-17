/**
 * Mobile Native App Touch Neutralizer (Zero Pull-To-Refresh Lock)
 * Standards: Native Android / iOS UX - Disables browser elastic reload
 * Strictly < 40 lines (Rule 3)
 */

(function (window) {
  'use strict';

  // Completely neutral stub to prevent any pull-to-refresh execution
  window.PullToRefresh = {
    isSupported: function () { return false; },
    trigger: function () {},
    reset: function () {}
  };

  // Remove any legacy indicator if exists in DOM
  try {
    var legacy = document.getElementById('kb-pull-to-refresh-indicator');
    if (legacy && legacy.parentNode) legacy.parentNode.removeChild(legacy);
  } catch (_) {}
})(window);
