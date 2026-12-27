/**
 * Global Auto Error Radar Beacon
 * Captures uncaught JS errors, unhandled promise rejections, and 5xx/network fetch failures
 * across storefront, mobile/TWA app, employee desk, and admin panel.
 */
(function () {
    'use strict';

    if (window.__kbErrorRadarActive) return;
    window.__kbErrorRadarActive = true;

    var ENDPOINT = '/api/error_report.php';
    var seen = Object.create(null);
    var sentCount = 0;
    var MAX_PER_PAGE = 15;
    var pageUnloading = false;
    var NOISY_HOSTS = ['cloudflareinsights.com', 'doubleclick.net', 'googlesyndication.com', 'google-analytics.com', 'googletagmanager.com', 'connect.facebook.net', 'a.run.app', 'on.aws', 'facebook.com/tr', 'google.com/ccm', 'google.com/rmkt', 'googleadservices.com', 'tiktok.com', 'jsdelivr.net', 'cdnjs.cloudflare.com'];
    var IAB_NOISE = ['java object is gone', 'iabjs://', 'window.webkit.messagehandlers'];

    window.addEventListener('pagehide', function () { pageUnloading = true; });
    window.addEventListener('beforeunload', function () { pageUnloading = true; });

    function isNoisyThirdParty(str) {
        if (!str) return false;
        var low = String(str).toLowerCase();
        for (var i = 0; i < NOISY_HOSTS.length; i++) {
            if (low.indexOf(NOISY_HOSTS[i]) !== -1) return true;
        }
        return false;
    }

    function trimStr(val, max) {
        var s = val == null ? '' : String(val);
        return s.length > max ? s.slice(0, max) : s;
    }

    function sendReport(payload) {
        try {
            if (pageUnloading || sentCount >= MAX_PER_PAGE) return;
            var msg = trimStr(payload.message || 'Unknown error', 800);
            var lowMsg = msg.toLowerCase();
            var lowTrace = String(payload.stack_trace || '').toLowerCase();
            var ep = String(payload.api_endpoint || '').toLowerCase();
            if (!msg || msg.indexOf('ResizeObserver loop') !== -1) return;
            if (isNoisyThirdParty(msg) || isNoisyThirdParty(ep)) return;
            for (var j = 0; j < IAB_NOISE.length; j++) {
                if (lowMsg.indexOf(IAB_NOISE[j]) !== -1 || lowTrace.indexOf(IAB_NOISE[j]) !== -1) return;
            }
            if ((lowMsg.indexOf('failed to fetch') !== -1 || lowMsg.indexOf('load failed') !== -1) &&
                (ep.indexOf('/api_version.php') !== -1 || ep.indexOf('/api_track_cart.php') !== -1 || ep.indexOf('/api/order_pulse.php') !== -1)) {
                return;
            }

            var key = [payload.error_type || 'js', msg, payload.api_endpoint || ''].join('|');
            if (seen[key]) return;
            seen[key] = true;
            sentCount++;

            var body = JSON.stringify({
                error_type: trimStr(payload.error_type || 'js_error', 40),
                severity: trimStr(payload.severity || 'error', 20),
                message: msg,
                stack_trace: trimStr(payload.stack_trace || '', 3500),
                page_url: trimStr(window.location.pathname + window.location.search, 500),
                api_endpoint: trimStr(payload.api_endpoint || '', 300),
                http_status: Number(payload.http_status || 0) || 0
            });

            if (navigator.sendBeacon) {
                var blob = new Blob([body], { type: 'application/json' });
                if (navigator.sendBeacon(ENDPOINT, blob)) return;
            }
            if (window.fetch) {
                window.fetch(ENDPOINT, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: body,
                    keepalive: true
                }).catch(function () {});
            }
        } catch (e) {}
    }

    window.addEventListener('error', function (event) {
        if (!event) return;
        var target = event.target;
        if (target && target !== window && (target.tagName === 'SCRIPT' || target.tagName === 'LINK')) {
            var src = target.src || target.href || '';
            if (src && src.indexOf(ENDPOINT) === -1) {
                sendReport({
                    error_type: 'resource_error',
                    severity: 'warning',
                    message: 'Failed to load ' + target.tagName + ': ' + src,
                    api_endpoint: src
                });
            }
            return;
        }
        var err = event.error;
        var msg = event.message || (err && err.message) || '';
        var trace = (err && err.stack) || ((event.filename || '') + ':' + (event.lineno || 0) + ':' + (event.colno || 0));
        if (!msg || msg === 'Script error.' || trace === ':0:0') return;
        sendReport({
            error_type: 'js_error',
            severity: 'critical',
            message: msg,
            stack_trace: trace
        });
    }, true);

    window.addEventListener('unhandledrejection', function (event) {
        var reason = event ? event.reason : null;
        var msg = reason && reason.message ? reason.message : (typeof reason === 'string' ? reason : 'Unhandled promise rejection');
        sendReport({
            error_type: 'unhandled_rejection',
            severity: 'error',
            message: msg,
            stack_trace: reason && reason.stack ? reason.stack : ''
        });
    });

    if (window.fetch) {
        var origFetch = window.fetch.bind(window);
        window.fetch = function (input, init) {
            var url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
            if (url.indexOf(ENDPOINT) !== -1) {
                return origFetch(input, init);
            }
            return origFetch(input, init).then(function (res) {
                if (res && res.status >= 500) {
                    sendReport({
                        error_type: 'api_5xx',
                        severity: 'critical',
                        message: 'HTTP ' + res.status + ' on ' + url,
                        api_endpoint: url,
                        http_status: res.status
                    });
                }
                return res;
            }, function (err) {
                if (!err || err.name !== 'AbortError') {
                    sendReport({
                        error_type: 'network_error',
                        severity: 'warning',
                        message: 'Fetch failed: ' + (err && err.message ? err.message : 'Network error') + ' (' + url + ')',
                        api_endpoint: url,
                        stack_trace: err && err.stack ? err.stack : ''
                    });
                }
                throw err;
            });
        };
    }
})();
