/**
 * FAANG Instant Live Sync Engine (Zero-Manual-Refresh Architecture)
 * Automatically syncs stale browser tabs & eliminates bfcache without user intervention.
 * Strictly modular (< 85 lines, FAANG Rule 3 Compliant).
 */
(function() {
    'use strict';

    var metaEl = document.querySelector('meta[name="page-build-time"]');
    var currentVersion = metaEl ? parseInt(metaEl.getAttribute('content'), 10) : 0;
    var pageSlug = (metaEl ? metaEl.getAttribute('data-page-slug') : '') || window.location.pathname.replace(/^\/|\/$/g, '').split('/').pop() || '';
    var lastCheckTime = 0;
    var isChecking = false;

    // 1. Defeat Back-Forward Cache (bfcache): force fresh DOM if restored from memory
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    // 2. Autonomous Version Verifier
    function verifyFreshness() {
        var now = Date.now();
        if (isChecking || (now - lastCheckTime) < 10000 || !currentVersion || !pageSlug) {
            return;
        }
        lastCheckTime = now;
        isChecking = true;

        var endpoint = '/api/page_version.php?page=' + encodeURIComponent(pageSlug) + '&t=' + now;
        var xhr = new XMLHttpRequest();
        xhr.open('GET', endpoint, true);
        xhr.timeout = 4000;
        xhr.setRequestHeader('Cache-Control', 'no-cache, no-store, must-revalidate');
        xhr.setRequestHeader('Pragma', 'no-cache');

        xhr.onload = function() {
            isChecking = false;
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data && data.version && data.version > currentVersion) {
                        // Newer build exists on server: clear hash and reload immediately
                        if (window.location.hash) {
                            try { history.replaceState(null, document.title, window.location.pathname + window.location.search); } catch (e) {}
                        }
                        window.location.reload();
                    }
                } catch (e) {}
            }
        };
        xhr.onerror = function() { isChecking = false; };
        xhr.ontimeout = function() { isChecking = false; };
        xhr.send();
    }

    // 3. Tab Visibility & Focus Activation Trigger: fires the instant user switches to this tab
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            verifyFreshness();
        }
    });

    window.addEventListener('focus', function() {
        verifyFreshness();
    });

    // 4. Hash Change Guard (e.g. clicking #checkout anchor)
    window.addEventListener('hashchange', function() {
        verifyFreshness();
    });

    // 5. Periodic Background Heartbeat (every 45s while tab is active)
    setInterval(function() {
        if (document.visibilityState === 'visible') {
            verifyFreshness();
        }
    }, 45000);
})();
