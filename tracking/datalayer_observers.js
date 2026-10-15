/**
 * DataLayer Observers & Interaction Module
 * Rule 3 Compliant: Modular observer subsystem for tracking/datalayer.js (< 200 lines)
 */

(function(root, doc) {
    'use strict';

    if (!root || !doc) {
        return;
    }

    var tracker = root.metaTracking = root.metaTracking || {};
    if (tracker.observersReady) {
        return;
    }
    tracker.observersReady = true;

    var SCROLL_MILESTONES = [25, 50, 75, 100];
    var scrollReached = {};
    var pageStart = root.performance && root.performance.now ? root.performance.now() : Date.now();

    function nowIso() {
        return new Date().toISOString();
    }

    function detectDeviceType() {
        var width = root.innerWidth || (doc.documentElement && doc.documentElement.clientWidth) || 0;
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
            pageType: (doc.body && doc.body.getAttribute('data-page-type')) || 'landing',
            pageTitle: doc.title || '',
            pageURL: root.location.href,
            referrer: doc.referrer || '',
            deviceType: detectDeviceType(),
            language: (doc.documentElement && doc.documentElement.lang) || (navigator.language || 'en'),
            timestamp: nowIso()
        };
    }

    function pushEvent(name, payload) {
        if (typeof tracker.pushEvent === 'function') {
            return tracker.pushEvent(name, payload);
        }
        root.dataLayer = root.dataLayer || [];
        var evt = Object.assign({ event: name, timestamp: nowIso() }, payload || {});
        root.dataLayer.push(evt);
        return evt;
    }

    function handleScrollDepth() {
        var docEl = doc.documentElement;
        if (!docEl) return;
        var scrollTop = root.scrollY || docEl.scrollTop || 0;
        var maxScrollable = docEl.scrollHeight - root.innerHeight;
        if (maxScrollable <= 0) return;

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
        if (!('IntersectionObserver' in root)) return;
        var sections = doc.querySelectorAll('[data-section],[data-track-section]');
        if (!sections.length) return;

        var active = new Map();
        var observer = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                var target = entry.target;
                var name = target.getAttribute('data-section') ||
                    target.getAttribute('data-track-section') ||
                    target.getAttribute('data-section-name') ||
                    target.id || 'section';

                if (entry.isIntersecting && entry.intersectionRatio >= 0.4) {
                    if (!active.has(name)) {
                        active.set(name, Date.now());
                        pushEvent('section_view', { sectionName: name, sectionDuration: 0 });
                    }
                } else if (active.has(name)) {
                    var start = active.get(name);
                    active.delete(name);
                    pushEvent('section_exit', { sectionName: name, sectionDuration: Date.now() - start });
                }
            });
        }, { threshold: [0.4] });

        sections.forEach(function(section) { observer.observe(section); });
    }

    function getTimeOnPage() {
        var now = root.performance && root.performance.now ? root.performance.now() : Date.now();
        return Math.round(now - pageStart);
    }

    function highestScrollDepth() {
        var highest = 0;
        SCROLL_MILESTONES.forEach(function(m) {
            if (scrollReached[m] && m > highest) highest = m;
        });
        return highest;
    }

    function setupCtaTracking() {
        doc.addEventListener('click', function(event) {
            var target = event.target && event.target.closest ? event.target.closest('[data-cta],[data-track-cta],[data-cta-label]') : null;
            if (!target) return;

            var label = target.getAttribute('data-cta-label') ||
                target.getAttribute('data-cta') ||
                target.textContent.trim();
            var sectionEl = target.closest('[data-section],[data-track-section]');
            var section = target.getAttribute('data-section') ||
                target.getAttribute('data-track-section') ||
                (sectionEl ? sectionEl.getAttribute('data-section') : null);

            pushEvent('cta_click', {
                ctaLabel: label,
                ctaHref: target.getAttribute('href') || null,
                sectionName: section,
                timeOnPage: getTimeOnPage()
            });
        });
    }

    function setupPageExit() {
        root.addEventListener('beforeunload', function() {
            pushEvent('page_exit', {
                timeOnPage: getTimeOnPage(),
                scrollDepth: highestScrollDepth()
            });
        });
    }

    function initObservers() {
        pushEvent('page_context', collectPageContext());
        setupScrollTracking();
        setupSectionObserver();
        setupCtaTracking();
        setupPageExit();
    }

    if (doc.readyState === 'loading') {
        doc.addEventListener('DOMContentLoaded', initObservers);
    } else {
        initObservers();
    }
})(window, document);
