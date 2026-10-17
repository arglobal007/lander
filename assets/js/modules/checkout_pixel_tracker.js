/**
 * Checkout Meta Pixel Tracking & Advanced Matching Module
 * Dispatches ViewContent, InitiateCheckout, and AddToCart events with hashed customer attributes.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';

    function initPixelTracker(config, form, checkoutCurrencyCode) {
        if (typeof window.fbq !== 'function') return;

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
        window.fbq('track', 'ViewContent', getSelectedProductData(), { eventID: genEventId('vc') });

        const phoneEl = document.querySelector('#phone'), nameEl = document.querySelector('#name');
        const pushAdvancedMatching = () => {
            const rawPhone = phoneEl ? phoneEl.value.replace(/\D+/g, '') : '', rawName = nameEl ? nameEl.value.trim() : '';
            const normalizedPhone = rawPhone.length === 11 && rawPhone.startsWith('01') ? '88' + rawPhone : rawPhone;
            const firstName = rawName.split(/\s+/)[0] || '';
            if (normalizedPhone.length >= 11 || firstName.length > 1) {
                window.fbq('set', 'userData', {
                    ph: normalizedPhone.length >= 11 ? normalizedPhone : undefined,
                    fn: firstName.length > 1 ? firstName.toLowerCase() : undefined,
                    country: 'bd'
                });
            }
        };
        if (phoneEl) { phoneEl.addEventListener('input', pushAdvancedMatching); phoneEl.addEventListener('blur', pushAdvancedMatching); }
        if (nameEl) { nameEl.addEventListener('input', pushAdvancedMatching); nameEl.addEventListener('blur', pushAdvancedMatching); }

        if (form) {
            form.addEventListener('focusin', () => {
                pushAdvancedMatching();
                window.fbq('track', 'InitiateCheckout', getSelectedProductData(), { eventID: genEventId('ic') });
            }, { once: true });
        }

        document.querySelectorAll('a[href="#checkout"]').forEach(btn => {
            btn.addEventListener('click', () => {
                window.fbq('track', 'AddToCart', getSelectedProductData(), { eventID: genEventId('atc') });
            });
        });
    }

    window.CheckoutPixelTracker = {
        init: initPixelTracker
    };
})(window);
