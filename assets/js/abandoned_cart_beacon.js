/**
 * abandoned_cart_beacon.js - Real-Time Phone Auto-Capture Beacon
 * Silently captures customer inputs on checkout form to recover abandoned carts.
 * Strict FAANG modular limit: < 65 lines (Rule 3)
 */
(function () {
  'use strict';

  var timer = null;
  var lastPhone = '';

  function sendBeacon() {
    var phoneEl = document.querySelector('input[name="customer_phone"], input[name="phone"], #customer_phone');
    if (!phoneEl) return;

    var rawPhone = window.KBPhoneSanitizer 
      ? window.KBPhoneSanitizer.normalize(phoneEl.value) 
      : (phoneEl.value || '').replace(/\D+/g, '');
    if (rawPhone.length < 11 || rawPhone === lastPhone) return;

    var nameEl = document.querySelector('input[name="customer_name"], input[name="full_name"], #customer_name');
    var addrEl = document.querySelector('textarea[name="customer_address"], input[name="address"], textarea[name="address"]');
    var totalEl = document.querySelector('input[name="total_amount"], #checkout-total-amount');
    var prodEl = document.querySelector('input[name="product_name"], #checkout-product-name');

    lastPhone = rawPhone;

    var payload = {
      phone: rawPhone,
      name: nameEl ? nameEl.value.trim() : '',
      address: addrEl ? addrEl.value.trim() : '',
      total_amount: totalEl ? parseFloat(totalEl.value) || 0 : 0,
      product_name: prodEl ? prodEl.value.trim() : (document.title || 'KhajuraBazar Order'),
      source_url: window.location.href
    };

    fetch('api_track_cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    }).catch(function () {});
  }

  function init() {
    document.addEventListener('input', function (e) {
      if (e.target && (e.target.name === 'customer_phone' || e.target.name === 'phone' || e.target.id === 'customer_phone')) {
        clearTimeout(timer);
        timer = setTimeout(sendBeacon, 700);
      }
    });

    document.addEventListener('blur', function (e) {
      if (e.target && (e.target.name === 'customer_phone' || e.target.name === 'phone' || e.target.id === 'customer_phone')) {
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
