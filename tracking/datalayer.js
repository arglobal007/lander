/**
 * DataLayer Core Engine
 * Rule 3 Compliant: Modular event tracking and payload orchestrator (< 200 lines)
 */

window.dataLayer = window.dataLayer || [];

(function(root, doc) {
    'use strict';

    if (!root || !doc) {
        return;
    }

    var tracker = root.metaTracking = root.metaTracking || {};
    if (tracker.dataLayerReady) {
        return;
    }

    tracker.dataLayerReady = true;
    tracker.level = 'Elite';
    tracker.project = 'Lander';

    var SESSION_STORAGE_KEY = 'mt_session_id';
    var UTM_STORAGE_KEY = 'mt_utm_params';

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
            project: 'Lander',
            siteBrand: 'Lander',
            currency: 'BDT',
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
        payload.currency = payload.currency || 'BDT';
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
        clone.currency = clone.currency || 'BDT';
        return clone;
    }

    pushEvent('tracking_ready', {
        pageURL: root.location.href
    });

    // Auto-load observers if not already present
    function ensureObservers() {
        if (tracker.observersReady) {
            return;
        }
        var currentScript = doc.currentScript || doc.querySelector('script[src*="datalayer.js"]');
        if (currentScript && currentScript.src) {
            var obsScript = doc.createElement('script');
            obsScript.src = currentScript.src.replace('datalayer.js', 'datalayer_observers.js');
            obsScript.defer = true;
            doc.head.appendChild(obsScript);
        }
    }

    if (doc.readyState === 'loading') {
        doc.addEventListener('DOMContentLoaded', ensureObservers);
    } else {
        ensureObservers();
    }
})(window, document);
