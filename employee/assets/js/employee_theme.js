/**
 * Employee Dashboard Theme & Audio Engine
 * Strictly < 60 lines (Rule 3 FAANG Modular Architecture)
 */

function toggleEmployeeTheme() {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('kb_emp_theme', isDark ? 'dark' : 'light');
    const label = document.getElementById('themeToggleText');
    if (label) {
        label.textContent = isDark ? 'লাইট' : 'নাইট';
    }
    document.querySelectorAll('#themeToggleBtn').forEach((btn) => {
        btn.title = isDark ? 'ডে মোড চালু করুন (লাইট মোড)' : 'নাইট মোড চালু করুন (ডার্ক মোড)';
    });
}

function toggleEmployeeAudio() {
    const isMuted = localStorage.getItem('kb_emp_muted') === 'true';
    const newMuted = !isMuted;
    localStorage.setItem('kb_emp_muted', newMuted ? 'true' : 'false');
    const icon = document.getElementById('audioToggleIcon');
    const btn = document.getElementById('audioToggleBtn');
    if (icon) {
        icon.className = newMuted ? 'fas fa-bell-slash' : 'fas fa-bell';
    }
    if (btn) {
        btn.classList.toggle('text-rose-500', newMuted);
        btn.classList.toggle('text-emerald-600', !newMuted);
        btn.title = newMuted ? 'সাউন্ড বন্ধ আছে (ক্লিক করে চালু করুন)' : 'সাউন্ড চালু আছে (ক্লিক করে মিউট করুন)';
    }
}

function refreshOrdersWithSpin(btn) {
    forcePurgeAndReload(btn);
}

function forcePurgeAndReload(btn) {
    if (btn) {
        const icon = btn.querySelector('.fa-rotate') || btn.querySelector('i');
        if (icon) icon.classList.add('fa-spin');
    }
    // 1. Trigger Service Worker update check (without breaking Push subscriptions)
    try {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function(regs) {
                regs.forEach(function(r) { r.update(); });
            });
        }
    } catch (e) {}

    // 2. Clear all browser CacheStorage
    try {
        if ('caches' in window) {
            caches.keys().then(function(names) {
                names.forEach(function(n) { caches.delete(n); });
            });
        }
    } catch (e) {}

    // 3. Clear session storage
    try {
        sessionStorage.clear();
    } catch (e) {}

    // 4. Force reload with cache-busting timestamp
    setTimeout(() => {
        const u = new URL(window.location.href);
        u.searchParams.set('_v', Date.now().toString());
        window.location.replace(u.toString());
    }, 200);
}
window.forcePurgeAndReload = forcePurgeAndReload;

document.addEventListener('DOMContentLoaded', () => {
    // Sync theme label on load
    const isDark = document.documentElement.classList.contains('dark');
    const themeLabel = document.getElementById('themeToggleText');
    if (themeLabel) themeLabel.textContent = isDark ? 'লাইট' : 'নাইট';
    document.querySelectorAll('#themeToggleBtn').forEach((btn) => {
        btn.title = isDark ? 'ডে মোড চালু করুন (লাইট মোড)' : 'নাইট মোড চালু করুন (ডার্ক মোড)';
    });

    // Sync audio button state on load
    const isMuted = localStorage.getItem('kb_emp_muted') === 'true';
    const audioIcon = document.getElementById('audioToggleIcon');
    const audioBtn = document.getElementById('audioToggleBtn');
    if (audioIcon && isMuted) audioIcon.className = 'fas fa-bell-slash';
    if (audioBtn && isMuted) {
        audioBtn.classList.remove('text-emerald-600');
        audioBtn.classList.add('text-rose-500');
    }
});
