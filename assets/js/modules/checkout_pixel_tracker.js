/**
 * Checkout Meta Pixel Tracking & Advanced Matching Module
 * Dispatches ViewContent, InitiateCheckout, and AddToCart events with hashed customer attributes.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';

    function initPixelTracker(config, form, checkoutCurrencyCode) {
        const hasFbq = typeof window.fbq === 'function';
        const hasTtq = typeof window.ttq === 'object' && typeof window.ttq.track === 'function';
        if (!hasFbq && !hasTtq) return;

        const getSelectedProductData = () => {
            const checkedRadio = document.querySelector('input[name="package"]:checked');
            if (checkedRadio) {
                return {
                    content_name: checkedRadio.dataset.name || 'পণ্য',
                    content_ids: [String(checkedRadio.value)],
                    content_type: 'product',
                    value: parseFloat(checkedRadio.dataset.price) || 0,
                    currency: checkoutCurrencyCode
                };
            }
            return {
                content_name: config.initialProductName || 'পণ্য',
                content_ids: [String(config.initialSelectedProductId || '')],
                content_type: 'product',
                value: parseFloat(config.initialProductPrice) || 0,
                currency: checkoutCurrencyCode
            };
        };

        const genEventId = (prefix) => prefix + '_' + Date.now() + '_' + Math.random().toString(36).substring(2, 8);
        const pData = getSelectedProductData();

        // 1. ViewContent Tracking
        if (hasFbq) {
            window.fbq('track', 'ViewContent', pData, { eventID: genEventId('vc') });
        }
        if (hasTtq) {
            window.ttq.track('ViewContent', {
                content_id: pData.content_ids[0],
                content_type: 'product',
                content_name: pData.content_name,
                value: pData.value,
                currency: checkoutCurrencyCode
            });
        }

        // 2. Advanced Matching on Customer Inputs
        const phoneEl = document.querySelector('#phone'), nameEl = document.querySelector('#name');
        const pushAdvancedMatching = () => {
            const rawPhone = phoneEl ? phoneEl.value.replace(/\D+/g, '') : '', rawName = nameEl ? nameEl.value.trim() : '';
            const normalizedPhone = rawPhone.length === 11 && rawPhone.startsWith('01') ? '88' + rawPhone : rawPhone;
            const firstName = rawName.split(/\s+/)[0] || '';

            if (hasFbq && (normalizedPhone.length >= 11 || firstName.length > 1)) {
                window.fbq('set', 'userData', {
                    ph: normalizedPhone.length >= 11 ? normalizedPhone : undefined,
                    fn: firstName.length > 1 ? firstName.toLowerCase() : undefined,
                    country: 'bd'
                });
            }
            if (hasTtq && typeof window.ttq.identify === 'function') {
                const ttIdentity = {};
                if (normalizedPhone.length >= 11) ttIdentity.phone_number = '+' + normalizedPhone;
                if (firstName.length > 1) ttIdentity.first_name = firstName;
                if (Object.keys(ttIdentity).length > 0) window.ttq.identify(ttIdentity);
            }
        };
        if (phoneEl) { phoneEl.addEventListener('input', pushAdvancedMatching); phoneEl.addEventListener('blur', pushAdvancedMatching); }
        if (nameEl) { nameEl.addEventListener('input', pushAdvancedMatching); nameEl.addEventListener('blur', pushAdvancedMatching); }

        // 3. InitiateCheckout on Form Focus
        if (form) {
            form.addEventListener('focusin', () => {
                pushAdvancedMatching();
                const curData = getSelectedProductData();
                if (hasFbq) {
                    window.fbq('track', 'InitiateCheckout', curData, { eventID: genEventId('ic') });
                }
                if (hasTtq) {
                    window.ttq.track('InitiateCheckout', {
                        content_id: curData.content_ids[0],
                        content_type: 'product',
                        content_name: curData.content_name,
                        value: curData.value,
                        currency: checkoutCurrencyCode
                    });
                }
            }, { once: true });
        }

        // 4. AddToCart & InitiateCheckout on CTA Buttons
        document.querySelectorAll('a[href="#checkout"]').forEach(btn => {
            btn.addEventListener('click', () => {
                const curData = getSelectedProductData();
                if (hasFbq) {
                    window.fbq('track', 'AddToCart', curData, { eventID: genEventId('atc') });
                }
                if (hasTtq) {
                    window.ttq.track('AddToCart', {
                        content_id: curData.content_ids[0],
                        content_type: 'product',
                        content_name: curData.content_name,
                        value: curData.value,
                        currency: checkoutCurrencyCode
                    });
                    window.ttq.track('InitiateCheckout', {
                        content_id: curData.content_ids[0],
                        content_type: 'product',
                        content_name: curData.content_name,
                        value: curData.value,
                        currency: checkoutCurrencyCode
                    });
                }
            });
        });
    }

    window.CheckoutPixelTracker = {
        init: initPixelTracker
    };
})(window);
