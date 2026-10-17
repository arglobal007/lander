/**
 * Checkout Dynamic Calculator & Pixel Tracker Module
 * Handles package selection, size variants, real-time quantity/delivery calculations,
 * and Meta Pixel conversion event triggers.
 * Strictly modular (< 240 lines safe buffer, FAANG Modular Rule 3).
 * @version 3.384.0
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

        const get = id => document.getElementById(id);
        const summaryImg = get('summary-img'), shippingOptionInput = get('shipping-option-input');
        const summaryProductName = get('summary-product-name'), summaryProductQty = get('summary-product-qty');
        const summaryProductPrice = get('summary-product-price'), summarySubtotal = get('summary-subtotal');
        const summaryDelivery = get('summary-delivery'), summaryTotal = get('summary-total'), btnTotal = get('btn-total');
        const sizeCard = get('size-options-card'), sizeOptionsList = get('size-options-list');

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
            sizeOptionsList.innerHTML = safeOptions.map((option, index) => {
                const label = String(option?.label ?? '').trim();
                const value = String(option?.value ?? '').trim() || label;
                if (!label) return '';
                const optionId = `size-option-dynamic-${index}`;
                const isChecked = previousValue ? (previousValue === value) : (index === 0);
                return `
                    <label class="flex items-center gap-2 text-base font-medium text-[var(--secondary-color)] cursor-pointer" for="${optionId}">
                        <input type="radio" id="${optionId}" name="size" value="${escapeHtml(value)}" class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" ${isChecked ? 'checked' : ''}>
                        <span>${escapeHtml(label)}</span>
                    </label>`;
            }).join('');
        }

        function refreshSizeOptionsForSelectedPackage() {
            if (!sizeCard || !sizeOptionsList) return;
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) { renderSizeOptions([]); return; }
            const rawOptions = productSizeOptionsMap[selectedPackage.value];
            renderSizeOptions(Array.isArray(rawOptions) ? rawOptions : []);
        }

        function updateSummary() {
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) return;

            const basePrice = parseFloat(selectedPackage.dataset.price) || 0;
            const productName = selectedPackage.dataset.name || '', productImage = selectedPackage.dataset.image || '';
            const labelEl = selectedPackage.closest('label');
            const quantityInput = labelEl ? labelEl.querySelector('.qty-input') : null;
            const quantity = quantityInput ? (parseInt(quantityInput.value, 10) || 1) : 1;
            const subtotal = basePrice * quantity;
            let deliveryCharge = 0;

            if (!isFreeDelivery) {
                const selectedDelivery = form.querySelector('input[name="delivery_area"]:checked');
                deliveryCharge = selectedDelivery ? parseFloat(selectedDelivery.value) : 0;
                if (shippingOptionInput && selectedDelivery) shippingOptionInput.value = selectedDelivery.dataset.optionKey;
            } else if (shippingOptionInput) {
                shippingOptionInput.value = 'inside';
            }

            const total = subtotal + deliveryCharge, fmtSub = '৳' + formatAmount(subtotal), fmtTot = '৳' + formatAmount(total);
            if (summaryImg) summaryImg.src = productImage;
            if (summaryProductName) summaryProductName.textContent = productName;
            if (summaryProductQty) summaryProductQty.textContent = '× ' + quantity;
            if (summaryProductPrice) summaryProductPrice.textContent = fmtSub;
            if (summarySubtotal) summarySubtotal.textContent = fmtSub;
            if (summaryDelivery) summaryDelivery.textContent = isFreeDelivery ? 'ফ্রি' : '৳' + formatAmount(deliveryCharge);
            if (summaryTotal) summaryTotal.textContent = fmtTot;
            if (btnTotal) btnTotal.textContent = fmtTot;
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
                const action = this.dataset.action, input = this.parentElement.querySelector('.qty-input');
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
                if (parseInt(input.value, 10) < 1 || isNaN(parseInt(input.value, 10))) input.value = 1;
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
                if (phoneEl) { phoneEl.focus(); phoneEl.classList.add('border-red-500'); }
                return false;
            }
            const sBtn = document.getElementById('submit-order-btn'), sTxt = document.getElementById('submit-btn-text');
            if (sBtn && !sBtn.disabled) {
                sBtn.disabled = true;
                sBtn.classList.add('opacity-80', 'cursor-not-allowed');
                if (sTxt) sTxt.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> অর্ডার প্রসেস হচ্ছে...';
            }
        });

        const firstErrorField = form.querySelector('.border-red-500');
        if (firstErrorField) firstErrorField.focus();

        refreshSizeOptionsForSelectedPackage();
        updateSummary();

        // Meta Pixel Tracking Integration
        window.CheckoutPixelTracker?.init(config, form, checkoutCurrencyCode);
    });
})();
