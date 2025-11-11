(function(w, d, tag, url, n, t, s) {
    if (w.fbq) { return; }
    n = w.fbq = function() {
        n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
    };
    if (!w._fbq) { w._fbq = n; }
    n.push = n;
    n.loaded = true;
    n.version = '2.0';
    n.queue = [];
    t = d.createElement(tag);
    t.async = true;
    t.src = url;
    s = d.getElementsByTagName(tag)[0];
    s.parentNode.insertBefore(t, s);
})(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');

if (typeof fbq === 'function') {
    fbq('init', '{{PIXEL_ID}}', {
        external_id: '{{PROJECT_NAME}}'
    });
    fbq('track', 'PageView');
}

window.metaTracking = Object.assign(window.metaTracking || {}, {
    level: '{{LEVEL}}',
    project: '{{PROJECT_NAME}}',
    generatedAt: '{{GENERATED_AT}}'
});
