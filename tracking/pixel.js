(function bootstrapMetaPixel(w, d, tag, url) {
    if (w.fbq) { return; }
    var n = w.fbq = function() {
        n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
    };
    if (!w._fbq) { w._fbq = n; }
    n.push = n;
    n.loaded = true;
    n.version = '2.0';
    n.queue = [];
    var t = d.createElement(tag);
    t.async = true;
    t.src = url;
    var s = d.getElementsByTagName(tag)[0];
    s.parentNode.insertBefore(t, s);
})(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');

window.metaTracking = window.metaTracking || { level: 'Robust' };
window.metaTracking.project = 'Lander';
window.metaTracking.capiEndpoint = 'https://offers.buybestbd.com/tracking/capi.php';

if (typeof fbq === 'function') {
    fbq('init', '');
    fbq('track', 'PageView');
}

window.metaTracking.sendEvent = function(eventName, payload) {
    if (typeof fbq === 'function') {
        fbq('track', eventName, payload || {});
    }

    try {
        var body = {
            event_name: eventName,
            event_time: Math.floor(Date.now() / 1000),
            event_id: payload && payload.event_id ? payload.event_id : 'evt-' + Math.random().toString(36).slice(2),
            custom_data: payload && payload.custom_data ? payload.custom_data : payload,
            user_data: payload && payload.user_data ? payload.user_data : undefined,
            source_url: window.location.href
        };
        navigator.sendBeacon(
            window.metaTracking.capiEndpoint,
            JSON.stringify(body)
        );
    } catch (err) {
        console.warn('CAPI beacon failed', err);
    }
};
