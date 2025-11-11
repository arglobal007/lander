window.dataLayer = window.dataLayer || [];
window.dataLayer.push({
    event: 'tracking_bootstrap',
    trackingLevel: 'Elite',
    project: 'Baby Katha'
});

(function ensurePixel(w, d, tag, url) {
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

if (typeof fbq === 'function') {
    fbq('init', '487984546578987');
    fbq('track', 'PageView');
}

window.metaTracking = Object.assign(window.metaTracking || {}, {
    level: 'Elite',
    project: 'Baby Katha',
    capiEndpoint: 'http://localhost/all-projects/lander/tracking/capi.php',
    dataLayerEvent: 'purchase'
});

window.metaTracking.pushPurchase = function(order) {
    var eventId = order && order.event_id ? order.event_id : 'evt-' + Math.random().toString(36).slice(2);
    var ecommerce = order && order.ecommerce ? order.ecommerce : {};

    window.dataLayer.push({
        event: 'purchase',
        eventId: eventId,
        ecommerce: ecommerce
    });

    try {
        navigator.sendBeacon(
            window.metaTracking.capiEndpoint,
            JSON.stringify({
                event_name: 'Purchase',
                event_id: eventId,
                event_time: Math.floor(Date.now() / 1000),
                custom_data: ecommerce,
                source_url: window.location.href
            })
        );
    } catch (err) {
        console.warn('Server event failed', err);
    }
};
