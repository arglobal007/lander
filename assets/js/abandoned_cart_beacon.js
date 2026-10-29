/**
 * abandoned_cart_beacon.js - Real-Time Phone Auto-Capture Beacon
 * Silently captures customer inputs on checkout form to recover abandoned carts.
 * Strict FAANG modular limit: < 70 lines (Rule 3)
 */
(function () {
  'use strict';

  var timer = null;
  var lastPhone = '';

  function sendBeacon() {
    var phoneEl = document.querySelector('input[name="customer_phone"], input[name="phone"], #phone, #customer_phone');
    if (!phoneEl) return;

    var rawPhone = window.KBPhoneSanitizer 
      ? window.KBPhoneSanitizer.normalize(phoneEl.value) 
      : (phoneEl.value || '').replace(/\D+/g, '');
    if (rawPhone.length < 11 || rawPhone === lastPhone) return;

    var nameEl = document.querySelector('input[name="customer_name"], input[name="full_name"], #name, #customer_name');
    var addrEl = document.querySelector('textarea[name="customer_address"], textarea[name="address"], input[name="address"], #address');
    var totalEl = document.querySelector('#summary-total') || document.querySelector('#cart-total') || document.querySelector('input[name="total_amount"], #checkout-total-amount');
    var rawTotal = totalEl ? (totalEl.value || totalEl.textContent || '') : '0';
    var totalVal = parseFloat(rawTotal.replace(/[^\d.]/g, '')) || 0;

    var prodEl = document.querySelector('#summary-product-name') || document.querySelector('input[name="product_name"], #checkout-product-name');
    var prodName = prodEl ? (prodEl.value || prodEl.textContent || '').trim() : (document.title || 'Product Order');

    var tenantId = (window.KB_CHECKOUT_CONFIG && window.KB_CHECKOUT_CONFIG.tenantId) ? window.KB_CHECKOUT_CONFIG.tenantId : (window.KB_TENANT_ID || 0);
    lastPhone = rawPhone;

    var payload = {
      tenant_id: tenantId,
      phone: rawPhone,
      name: nameEl ? nameEl.value.trim() : '',
      address: addrEl ? addrEl.value.trim() : '',
      total_amount: totalVal,
      product_name: prodName,
      source_url: window.location.href
    };

    var endpoint = (window.KB_BASE_URL ? window.KB_BASE_URL.replace(/\/+$/, '') : '') + '/api_track_cart.php';
    fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    }).catch(function () {});
  }

  function init() {
    document.addEventListener('input', function (e) {
      if (e.target && (e.target.name === 'customer_phone' || e.target.name === 'phone' || e.target.id === 'phone' || e.target.id === 'customer_phone')) {
        clearTimeout(timer);
        timer = setTimeout(sendBeacon, 700);
      }
    });

    document.addEventListener('blur', function (e) {
      if (e.target && (e.target.name === 'customer_phone' || e.target.name === 'phone' || e.target.id === 'phone' || e.target.id === 'customer_phone')) {
        sendBeacon();
      }
    }, true);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
