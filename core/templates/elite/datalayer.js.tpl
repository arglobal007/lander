window.dataLayer = window.dataLayer || [];

(function(root, doc) {
    if (!root || !doc) {
        return;
    }

    var tracker = root.metaTracking = root.metaTracking || {};
    if (tracker.dataLayerReady) {
        return;
    }

    tracker.dataLayerReady = true;
    tracker.level = '{{LEVEL}}';
    tracker.project = '{{PROJECT_NAME}}';

    var SESSION_STORAGE_KEY = 'mt_session_id';
    var UTM_STORAGE_KEY = 'mt_utm_params';
    var SCROLL_MILESTONES = [25, 50, 75, 100];
    var scrollReached = {};
    var pageStart = performance.now ? performance.now() : Date.now();

    function nowIso() {
        return new Date().toISOString();
    }

    function makeId(prefix) {
        return (prefix || 'evt_') + Math.random().toString(36).slice(2, 10);
    }

    function safeStorage() {
        try {
            return root.sessionStorage;
        } catch (err) {
            return null;
        }
    }

    function loadSessionId() {
        var storage = safeStorage();
        if (storage) {
            var stored = storage.getItem(SESSION_STORAGE_KEY);
            if (stored) {
                return stored;
            }
        }
        var fresh = makeId('sess_');
        if (storage) {
            storage.setItem(SESSION_STORAGE_KEY, fresh);
        }
        return fresh;
    }

    function collectUtm() {
        var utm = {};
        var storage = safeStorage();
        var params;
        try {
            params = new URLSearchParams(root.location.search || '');
        } catch (err) {
            params = null;
        }

        var keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
        if (params) {
            keys.forEach(function(key) {
                var value = params.get(key);
                if (value) {
                    utm[key] = value;
                }
            });
        }

        if (Object.keys(utm).length === 0 && storage) {
            var cached = storage.getItem(UTM_STORAGE_KEY);
            if (cached) {
                try {
                    utm = JSON.parse(cached) || {};
                } catch (err) {
                    utm = {};
                }
            }
        } else if (storage) {
            storage.setItem(UTM_STORAGE_KEY, JSON.stringify(utm));
        }

        return utm;
    }

    var sessionId = loadSessionId();
    var utmParams = collectUtm();

    function basePayload(extra) {
        var payload = {
            sessionId: sessionId,
            project: '{{PROJECT_NAME}}',
            siteBrand: '{{PROJECT_NAME}}',
            currency: '{{CURRENCY_CODE}}',
            timestamp: nowIso()
        };
        Object.assign(payload, utmParams, extra || {});
        return payload;
    }

    function pushEvent(name, payload) {
        if (!name) {
            return null;
            }
        var eventPayload = basePayload(payload);
        eventPayload.event = name;
        eventPayload.eventId = eventPayload.eventId || makeId();
        window.dataLayer.push(eventPayload);
        return eventPayload;
    }

    tracker.pushEvent = pushEvent;

    tracker.bind = function(eventName) {
        doc.addEventListener(eventName, function(evt) {
            var detail = evt.detail || {};
            pushEvent(detail.event || eventName, detail);
        });
    };

    tracker.pushProductContext = function(product) {
        if (!product) {
            return;
        }
        pushEvent('product_view', normalizeProduct(product));
    };

    tracker.pushCommerceEvent = function(eventName, payload) {
        pushEvent(eventName, normalizeCommerce(payload));
    };

    function normalizeProduct(product) {
        var payload = Object.assign({}, product);
        payload.currency = payload.currency || '{{CURRENCY_CODE}}';
        if (typeof payload.productPrice === 'number') {
            payload.productPrice = Number(payload.productPrice.toFixed(2));
        }
        if (!payload.productID && payload.id) {
            payload.productID = payload.id;
        }
        return payload;
    }

    function normalizeCommerce(payload) {
        if (!payload) {
            return {};
        }
        var clone = Object.assign({}, payload);
        clone.currency = clone.currency || '{{CURRENCY_CODE}}';
        return clone;
    }

    function detectDeviceType() {
        var width = root.innerWidth || doc.documentElement.clientWidth || 0;
        if (width <= 768) {
            return 'mobile';
        }
        if (width <= 1024) {
            return 'tablet';
        }
        return 'desktop';
    }

    function collectPageContext() {
        return {
            pageType: doc.body.getAttribute('data-page-type') || 'landing',
            pageTitle: doc.title || '',
            pageURL: root.location.href,
            referrer: doc.referrer || '',
            deviceType: detectDeviceType(),
            language: doc.documentElement.lang || (navigator.language || 'en'),
            timestamp: nowIso()
        };
    }

    function handleScrollDepth() {
        var docEl = doc.documentElement;
        var scrollTop = root.scrollY || docEl.scrollTop || 0;
        var maxScrollable = (docEl.scrollHeight - root.innerHeight);
        if (maxScrollable <= 0) {
            return;
        }
        var depth = Math.min(100, Math.round((scrollTop / maxScrollable) * 100));
        SCROLL_MILESTONES.forEach(function(milestone) {
            if (depth >= milestone && !scrollReached[milestone]) {
                scrollReached[milestone] = true;
                pushEvent('scroll_depth', {
                    scrollDepth: milestone,
                    pageURL: root.location.href
                });
            }
        });
    }

    function setupScrollTracking() {
        var ticking = false;
        function onScroll() {
            if (!ticking) {
                ticking = true;
                root.requestAnimationFrame(function() {
                    handleScrollDepth();
                    ticking = false;
                });
            }
        }
        root.addEventListener('scroll', onScroll, { passive: true });
        handleScrollDepth();
    }

    function setupSectionObserver() {
        if (!('IntersectionObserver' in root)) {
            return;
        }
        var sections = doc.querySelectorAll('[data-section],[data-track-section]');
        if (!sections.length) {
            return;
        }

        var active = new Map();
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                var target = entry.target;
                var name = target.getAttribute('data-section') ||
                    target.getAttribute('data-track-section') ||
                    target.getAttribute('data-section-name') ||
                    target.id ||
                    'section';

                if (entry.isIntersecting && entry.intersectionRatio >= 0.4) {
                    if (!active.has(name)) {
                        active.set(name, Date.now());
                        pushEvent('section_view', {
                            sectionName: name,
                            sectionDuration: 0
                        });
                    }
                } else if (active.has(name)) {
                    var start = active.get(name);
                    active.delete(name);
                    pushEvent('section_exit', {
                        sectionName: name,
                        sectionDuration: Date.now() - start
                    });
                }
            });
        }, { threshold: [0.4] });

        sections.forEach(function(section) {
            observer.observe(section);
        });
    }

    function setupCtaTracking() {
        doc.addEventListener('click', function(event) {
            var target = event.target.closest('[data-cta],[data-track-cta],[data-cta-label]');
            if (!target) {
                return;
            }
            var label = target.getAttribute('data-cta-label') ||
                target.getAttribute('data-cta') ||
                target.textContent.trim();
            var section = target.getAttribute('data-section') ||
                target.getAttribute('data-track-section') ||
                target.closest('[data-section],[data-track-section]')?.getAttribute('data-section') ||
                null;
            pushEvent('cta_click', {
                ctaLabel: label,
                ctaHref: target.getAttribute('href') || null,
                sectionName: section,
                timeOnPage: getTimeOnPage()
            });
        });
    }

    function getTimeOnPage() {
        var now = performance.now ? performance.now() : Date.now();
        return Math.round(now - pageStart);
    }

    function setupPageExit() {
        root.addEventListener('beforeunload', function() {
            pushEvent('page_exit', {
                timeOnPage: getTimeOnPage(),
                scrollDepth: highestScrollDepth()
            });
        });
    }

    function highestScrollDepth() {
        var highest = 0;
        SCROLL_MILESTONES.forEach(function(milestone) {
            if (scrollReached[milestone] && milestone > highest) {
                highest = milestone;
            }
        });
        return highest;
    }

    pushEvent('tracking_ready', {
        pageURL: root.location.href
    });

    pushEvent('page_context', collectPageContext());
    setupScrollTracking();
    setupSectionObserver();
    setupCtaTracking();
    setupPageExit();
})(window, document);
