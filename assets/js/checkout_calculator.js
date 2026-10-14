/**
 * Checkout Dynamic Calculator & Pixel Tracker Module
 * Handles package selection, size variants, real-time quantity/delivery calculations,
 * and Meta Pixel conversion event triggers.
 * Strictly modular (< 200 lines, FAANG Modular Rule 3).
 * @version 3.125.0
 */
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const config = window.KB_CHECKOUT_CONFIG || {};
        const isFreeDelivery = Boolean(config.isFreeDelivery);
        const productSizeOptionsMap = config.productSizeOptionsMap || {};
        const rawCurr = String(config.checkoutCurrencyCode || 'BDT').trim().toUpperCase();
        const checkoutCurrencyCode = (rawCurr.length === 3 && /^[A-Z]{3}$/.test(rawCurr)) ? rawCurr : 'BDT';

        const form = document.getElementById('checkout-form');
        if (!form) return;

        const summaryImg = document.getElementById('summary-img');
        const shippingOptionInput = document.getElementById('shipping-option-input');
        const summaryProductName = document.getElementById('summary-product-name');
        const summaryProductQty = document.getElementById('summary-product-qty');
        const summaryProductPrice = document.getElementById('summary-product-price');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const summaryDelivery = document.getElementById('summary-delivery');
        const summaryTotal = document.getElementById('summary-total');
        const btnTotal = document.getElementById('btn-total');
        const sizeCard = document.getElementById('size-options-card');
        const sizeOptionsList = document.getElementById('size-options-list');

        const formatAmount = (value) => {
            const number = Number.isFinite(value) ? value : parseFloat(value) || 0;
            try { return new Intl.NumberFormat('bn-BD').format(Math.round(number)); } 
            catch (error) { return Math.round(number).toString(); }
        };

        const escapeHtml = (value = '') => String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

        function syncPackageVisualState() {
            document.querySelectorAll('.package-card-label').forEach(label => {
                const radio = label.querySelector('.package-radio-input');
                label.classList.toggle('selected', Boolean(radio && radio.checked));
            });
        }

        function renderSizeOptions(options) {
            if (!sizeCard || !sizeOptionsList) return;
            const previousValue = form.querySelector('input[name="size"]:checked')?.value || '';
            const safeOptions = Array.isArray(options) ? options : [];

            if (!safeOptions.length) {
                sizeCard.style.display = 'none';
                sizeOptionsList.innerHTML = '';
                return;
            }

            sizeCard.style.display = '';
            const markup = safeOptions.map((option, index) => {
                const label = String(option?.label ?? '').trim();
                const value = String(option?.value ?? '').trim() || label;
                if (!label) return '';
                const optionId = `size-option-dynamic-${index}`;
                const isChecked = previousValue ? (previousValue === value) : (index === 0);
                return `
                    <label class="flex items-center gap-2 text-base font-medium text-[var(--secondary-color)] cursor-pointer" for="${optionId}">
                        <input type="radio" id="${optionId}" name="size" value="${escapeHtml(value)}" class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" ${isChecked ? 'checked' : ''}>
                        <span>${escapeHtml(label)}</span>
                    </label>
                `;
            }).join('');
            sizeOptionsList.innerHTML = markup;
        }

        function refreshSizeOptionsForSelectedPackage() {
            if (!sizeCard || !sizeOptionsList) return;
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) { renderSizeOptions([]); return; }
            const productId = selectedPackage.value;
            const rawOptions = productSizeOptionsMap[productId];
            const options = Array.isArray(rawOptions) ? rawOptions : [];
            renderSizeOptions(options);
        }

        function updateSummary() {
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) return;

            const basePrice = parseFloat(selectedPackage.dataset.price) || 0;
            const productName = selectedPackage.dataset.name || '';
            const productImage = selectedPackage.dataset.image || '';
            const labelEl = selectedPackage.closest('label');
            const quantityInput = labelEl ? labelEl.querySelector('.qty-input') : null;
            const quantity = quantityInput ? (parseInt(quantityInput.value, 10) || 1) : 1;
            const subtotal = basePrice * quantity;
            let deliveryCharge = 0;

            if (!isFreeDelivery) {
                const selectedDelivery = form.querySelector('input[name="delivery_area"]:checked');
                deliveryCharge = selectedDelivery ? parseFloat(selectedDelivery.value) : 0;
                if (shippingOptionInput && selectedDelivery) {
                    shippingOptionInput.value = selectedDelivery.dataset.optionKey;
                }
            } else if (shippingOptionInput) {
                shippingOptionInput.value = 'inside';
            }

            const total = subtotal + deliveryCharge;

            if (summaryImg) summaryImg.src = productImage;
            if (summaryProductName) summaryProductName.textContent = productName;
            if (summaryProductQty) summaryProductQty.textContent = '× ' + quantity;
            if (summaryProductPrice) summaryProductPrice.textContent = '৳' + formatAmount(subtotal);
            if (summarySubtotal) summarySubtotal.textContent = '৳' + formatAmount(subtotal);
            if (summaryDelivery) summaryDelivery.textContent = isFreeDelivery ? 'ফ্রি' : '৳' + formatAmount(deliveryCharge);
            if (summaryTotal) summaryTotal.textContent = '৳' + formatAmount(total);
            if (btnTotal) btnTotal.textContent = '৳' + formatAmount(total);
            syncPackageVisualState();
        }

        form.addEventListener('change', function(e) {
            if (e.target.name === 'package' || e.target.name === 'delivery_area') {
                if (e.target.name === 'package') refreshSizeOptionsForSelectedPackage();
                updateSummary();
            }
        });

        form.querySelectorAll('.qty-btn').forEach(button => {
            button.addEventListener('click', function() {
                const action = this.dataset.action;
                const input = this.parentElement.querySelector('.qty-input');
                if (!input) return;
                let currentValue = parseInt(input.value, 10) || 1;
                if (action === 'increase') currentValue++;
                else if (action === 'decrease' && currentValue > 1) currentValue--;
                input.value = currentValue;
                const parentRadio = this.closest('label')?.querySelector('input[type="radio"]');
                if (parentRadio && !parentRadio.checked) {
                    parentRadio.checked = true;
                    refreshSizeOptionsForSelectedPackage();
                }
                updateSummary();
            });
        });

        form.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('input', () => {
                if (parseInt(input.value, 10) < 1 || isNaN(parseInt(input.value, 10))) {
                    input.value = 1;
                }
                const parentRadio = input.closest('label')?.querySelector('input[type="radio"]');
                if (parentRadio && !parentRadio.checked) {
                    parentRadio.checked = true;
                    refreshSizeOptionsForSelectedPackage();
                }
                updateSummary();
            });
        });

        form.addEventListener('submit', function(e) {
            const phoneEl = form.querySelector('#phone');
            const clean = window.KBPhoneSanitizer 
                ? window.KBPhoneSanitizer.normalize(phoneEl ? phoneEl.value : '') 
                : (phoneEl ? phoneEl.value.replace(/\D+/g, '') : '');
            const isValid = window.KBPhoneSanitizer 
                ? window.KBPhoneSanitizer.isValid(clean) 
                : (clean.length === 11 && /^01[3-9]\d{8}$/.test(clean));

            if (!isValid) {
                e.preventDefault();
                alert('অনুগ্রহ করে সঠিক ১১ ডিজিটের মোবাইল নম্বর দিন (যেমন: 017XXXXXXXX)');
                if (phoneEl) {
                    phoneEl.focus();
                    phoneEl.classList.add('border-red-500');
                }
                return false;
            }
            const sBtn = document.getElementById('submit-order-btn');
            const sTxt = document.getElementById('submit-btn-text');
            if (sBtn && !sBtn.disabled) {
                sBtn.disabled = true;
                sBtn.classList.add('opacity-80', 'cursor-not-allowed');
                if (sTxt) {
                    sTxt.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> অর্ডার প্রসেস হচ্ছে...';
                }
            }
        });

        const firstErrorField = form.querySelector('.border-red-500');
        if (firstErrorField) firstErrorField.focus();

        refreshSizeOptionsForSelectedPackage();
        updateSummary();

        // Meta Pixel Tracking Integration
        if (typeof window.fbq === 'function') {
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

            const phoneEl = document.querySelector('#phone');
            const nameEl = document.querySelector('#name');
            const pushAdvancedMatching = () => {
                const rawPhone = phoneEl ? phoneEl.value.replace(/\D+/g, '') : '';
                const rawName = nameEl ? nameEl.value.trim() : '';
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

            form.addEventListener('focusin', () => {
                pushAdvancedMatching();
                window.fbq('track', 'InitiateCheckout', getSelectedProductData(), { eventID: genEventId('ic') });
            }, { once: true });

            document.querySelectorAll('a[href="#checkout"]').forEach(btn => {
                btn.addEventListener('click', () => {
                    window.fbq('track', 'AddToCart', getSelectedProductData(), { eventID: genEventId('atc') });
                });
            });
        }
    });
})();
