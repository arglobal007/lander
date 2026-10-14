/**
 * KhajuraBazar Shield Armor: Client-Side Device Fingerprint & Bot Trap
 */
(function() {
    'use strict';

    function getOrCreateDeviceId() {
        var key = '_kb_did';
        var did = null;
        try {
            did = localStorage.getItem(key);
        } catch (e) {}

        if (!did) {
            var match = document.cookie.match(new RegExp('(^|;\\s*)' + key + '=([^;]+)'));
            if (match) {
                did = match[2];
            }
        }

        if (!did || did.length < 32) {
            var raw = [
                navigator.userAgent,
                screen.width + 'x' + screen.height,
                screen.colorDepth,
                new Date().getTimezoneOffset(),
                navigator.language,
                Math.random().toString(36).substring(2),
                Date.now()
            ].join('###');

            // Fast SHA-256 equivalent / random hex
            did = 'dev_' + Array.from(crypto.getRandomValues(new Uint8Array(16)))
                .map(function(b) { return b.toString(16).padStart(2, '0'); }).join('');
        }

        try {
            localStorage.setItem(key, did);
        } catch (e) {}

        // Set cookie for 365 days
        document.cookie = key + '=' + did + '; path=/; max-age=31536000; SameSite=Lax';
        return did;
    }

    var deviceId = getOrCreateDeviceId();

    // Attach to checkout forms automatically
    function attachToForms() {
        document.querySelectorAll('form').forEach(function(form) {
            if (form.querySelector('input[name="device_fingerprint"]')) return;

            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'device_fingerprint';
            input.value = deviceId;
            form.appendChild(input);

            // Invisible Honeypot field for bot trapping
            if (!form.querySelector('input[name="website_url"]')) {
                var trap = document.createElement('input');
                trap.type = 'text';
                trap.name = 'website_url';
                trap.tabIndex = -1;
                trap.autocomplete = 'off';
                trap.setAttribute('aria-label', 'Website');
                trap.setAttribute('aria-hidden', 'true');
                trap.style.cssText = 'position:absolute;left:-9999px;top:-9999px;opacity:0;pointer-events:none;';
                form.appendChild(trap);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', attachToForms);
    } else {
        attachToForms();
    }
})();
