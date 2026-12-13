/**
 * VIP Theme Customizer & Dynamic Palette Engine
 * Strictly < 150 lines (FAANG Modular Rule 3).
 * Architecture: Instant LocalStorage Persistence + Cross-Tab Live Sync
 */

(function () {
  'use strict';

  const STORAGE_KEY = 'kb_vip_theme';
  const VALID_THEMES = ['royal', 'sapphire', 'emerald', 'midnight'];
  const DEFAULT_THEME = 'royal';

  function getSavedTheme() {
    try {
      const saved = localStorage.getItem(STORAGE_KEY);
      if (saved && VALID_THEMES.includes(saved)) {
        return saved;
      }
    } catch (_) {}
    return DEFAULT_THEME;
  }

  function applyTheme(themeName) {
    if (!VALID_THEMES.includes(themeName)) {
      themeName = DEFAULT_THEME;
    }
    document.documentElement.setAttribute('data-vip-theme', themeName);
    if (document.body) {
      document.body.setAttribute('data-vip-theme', themeName);
    }
  }

  // Early application before DOM render to prevent theme flashing
  applyTheme(getSavedTheme());

  window.setVipTheme = function (themeName) {
    if (!VALID_THEMES.includes(themeName)) return;

    try {
      localStorage.setItem(STORAGE_KEY, themeName);
    } catch (_) {}

    applyTheme(themeName);

    // Audio & Haptic VIP feedback on theme switch
    try {
      if (typeof window.playCrystalTone === 'function') {
        window.playCrystalTone('chime');
      }
      if (typeof window.triggerHapticFeedback === 'function') {
        window.triggerHapticFeedback('light');
      }
    } catch (_) {}

    window.dispatchEvent(new CustomEvent('vip-theme-changed', { detail: { theme: themeName } }));

    // Update active checkmarks inside the VIP theme switcher popover if open
    document.querySelectorAll('[data-vip-theme-option]').forEach((el) => {
      const optTheme = el.getAttribute('data-vip-theme-option');
      const checkIcon = el.querySelector('.vip-theme-check');
      if (checkIcon) {
        if (optTheme === themeName) {
          checkIcon.classList.remove('hidden');
          checkIcon.style.display = 'inline-block';
        } else {
          checkIcon.classList.add('hidden');
          checkIcon.style.display = 'none';
        }
      }
    });
  };

  window.getVipTheme = function () {
    return getSavedTheme();
  };

  // Cross-Tab Live Synchronization
  window.addEventListener('storage', function (e) {
    if (e.key === STORAGE_KEY && e.newValue) {
      applyTheme(e.newValue);
    }
  });

  // Ensure body receives theme attribute once ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      applyTheme(getSavedTheme());
    });
  } else {
    applyTheme(getSavedTheme());
  }
})();
