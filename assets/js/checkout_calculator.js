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
        const requireExplicitSelection = Boolean(config.requireExplicitSelection);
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
        const summarySizeCard = get('summary-size-options-card'), summarySizeOptionsList = get('summary-size-options-list');

        const formatAmount = (value) => {
            const number = Number.isFinite(value) ? value : parseFloat(value) || 0;
            return Math.round(number).toString();
        };

        const escapeHtml = (value = '') => String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');

        // Tenant 2 (Misty Rani) only: raw image-URL color labels render as a
        // swatch + human label instead of the URL. Option values never change.
        const isMistyTenant2 = Number(config.tenantId) === 2
            || ['mistyrani.store', 'www.mistyrani.store'].includes(String(window.location.hostname || '').toLowerCase());

        function mistyColorDisplay(option, index) {
            const label = String(option?.label ?? '').trim();
            if (!isMistyTenant2 || !label) return { label, swatchUrl: '' };
            if (option?.display_label) return { label: String(option.display_label), swatchUrl: String(option.swatch_url || '') };
            const urlMatch = label.match(/(?:https?:)?\/\/[^\s'"<>]+/i)
                || (label.includes('/') && /^[^\s'"<>]+\.(?:jpe?g|png|webp|gif|avif)(?:\?[^\s'"<>]*)?$/i.test(label) ? [label] : null);
            if (!urlMatch) return { label, swatchUrl: '' };
            const url = urlMatch[0];
            const rest = label.replace(url, '').replace(/^[\s\-|·:]+|[\s\-|·:]+$/g, '');
            if (rest) return { label: rest, swatchUrl: url };
            const file = (url.split(/[?#]/)[0].split('/').pop() || '').toLowerCase();
            const colors = [
                ['royal-blue', 'রয়েল ব্লু'], ['royal_blue', 'রয়েল ব্লু'], ['navy', 'নেভি ব্লু'],
                ['sky-blue', 'স্কাই ব্লু'], ['sky_blue', 'স্কাই ব্লু'], ['deep-purple', 'ডিপ পার্পল'],
                ['deep_purple', 'ডিপ পার্পল'], ['maroon', 'মেরুন'], ['purple', 'পার্পল'],
                ['violet', 'ভায়োলেট'], ['lavender', 'ল্যাভেন্ডার'], ['magenta', 'ম্যাজেন্টা'],
                ['pink', 'গোলাপি'], ['rose', 'রোজ'], ['red', 'লাল'], ['orange', 'কমলা'],
                ['mustard', 'সরিষা'], ['yellow', 'হলুদ'], ['mint', 'মিন্ট'], ['olive', 'অলিভ'],
                ['teal', 'টিল'], ['turquoise', 'ফিরোজা'], ['green', 'সবুজ'], ['blue', 'ব্লু'],
                ['brown', 'বাদামি'], ['beige', 'বেইজ'], ['cream', 'ক্রিম'], ['peach', 'পিচ'],
                ['gold', 'গোল্ডেন'], ['silver', 'সিলভার'], ['black', 'কালো'], ['white', 'সাদা'],
                ['grey', 'ধূসর'], ['gray', 'ধূসর']
            ];
            for (const [needle, name] of colors) {
                if (file.includes(needle)) return { label: name, swatchUrl: url };
            }
            const bnIndex = String(index + 1).replace(/\d/g, d => '০১২৩৪৫৬৭৮৯'[d]);
            return { label: 'কালার ' + bnIndex, swatchUrl: url };
        }

        function sizeOptionDisplayHtml(option, index, swatchSize) {
            const display = mistyColorDisplay(option, index);
            const swatch = display.swatchUrl
                ? `<img src="${escapeHtml(display.swatchUrl)}" alt="${escapeHtml(display.label)}" width="${swatchSize}" height="${swatchSize}" loading="lazy" decoding="async" class="rounded-full object-cover border border-gray-300 shrink-0" style="width:${swatchSize}px;height:${swatchSize}px">`
                : '';
            return swatch + `<span>${escapeHtml(display.label)}</span>`;
        }

        function syncPackageVisualState() {
            document.querySelectorAll('.package-card-label').forEach(label => {
                const radio = label.querySelector('.package-radio-input');
                label.classList.toggle('selected', Boolean(radio && radio.checked));
            });
        }

        function renderSizeOptions(options) {
            const previousValue = form.querySelector('input[name="size"]:checked')?.value 
                || form.querySelector('input[name="size_summary"]:checked')?.value || '';
            const safeOptions = Array.isArray(options) ? options : [];

            if (!safeOptions.length) {
                if (sizeCard) sizeCard.style.display = 'none';
                if (sizeOptionsList) sizeOptionsList.innerHTML = '';
                if (summarySizeCard) summarySizeCard.style.display = 'none';
                if (summarySizeOptionsList) summarySizeOptionsList.innerHTML = '';
                return;
            }

            if (sizeCard) {
                sizeCard.style.display = '';
                const titleTextEl = document.getElementById('size-card-title-text');
                if (titleTextEl) {
                    const isSize = safeOptions.some((o, i) => /(কেজি|kg|সাইজ|size|\bS\b|\bM\b|\bL\b|\bXL\b)/iu.test(mistyColorDisplay(o, i).label));
                    titleTextEl.textContent = isSize ? 'সাইজ বাছাই করুন' : 'কালার বাছাই করুন';
                }
                if (sizeOptionsList) {
                    sizeOptionsList.innerHTML = safeOptions.map((option, index) => {
                        const label = String(option?.label ?? '').trim();
                        const value = String(option?.value ?? '').trim() || label;
                        if (!label) return '';
                        const optionId = `size-option-dynamic-${index}`;
                        const isChecked = previousValue ? (previousValue === value) : (!requireExplicitSelection && index === 0);
                        return `
                            <label class="flex items-center gap-2 text-base font-medium text-[var(--secondary-color)] cursor-pointer" for="${optionId}">
                                <input type="radio" id="${optionId}" name="size" value="${escapeHtml(value)}" class="h-4 w-4 text-[var(--primary-color)] border-gray-300 focus:ring-[var(--primary-color)]" ${isChecked ? 'checked' : ''}>
                                ${sizeOptionDisplayHtml(option, index, 28)}
                            </label>`;
                    }).join('');
                }
            }

            if (summarySizeCard) {
                summarySizeCard.style.display = '';
                if (summarySizeOptionsList) {
                    summarySizeOptionsList.innerHTML = safeOptions.map((option, index) => {
                        const label = String(option?.label ?? '').trim();
                        const value = String(option?.value ?? '').trim() || label;
                        if (!label) return '';
                        const isChecked = previousValue ? (previousValue === value) : (!requireExplicitSelection && index === 0);
                        return `
                            <label class="summary-size-pill flex items-center gap-1.5 px-3 py-1.5 rounded-lg border-2 border-gray-200 bg-white text-xs font-bold text-gray-700 cursor-pointer transition-all duration-150 hover:border-orange-400 has-[:checked]:border-orange-500 has-[:checked]:bg-orange-500 has-[:checked]:text-white has-[:checked]:shadow-xs">
                                <input type="radio" name="size_summary" value="${escapeHtml(value)}" class="h-3.5 w-3.5 accent-orange-500 cursor-pointer" ${isChecked ? 'checked' : ''}>
                                ${sizeOptionDisplayHtml(option, index, 20)}
                            </label>`;
                    }).join('');
                }
            }
        }

        function refreshSizeOptionsForSelectedPackage() {
            if (!sizeCard && !summarySizeCard) return;
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) { renderSizeOptions([]); return; }
            const rawOptions = productSizeOptionsMap[selectedPackage.value];
            renderSizeOptions(Array.isArray(rawOptions) ? rawOptions : []);
        }

        function updateSummary() {
            const selectedPackage = form.querySelector('input[name="package"]:checked');
            if (!selectedPackage) {
                if (requireExplicitSelection) {
                    if (summaryProductName) summaryProductName.textContent = 'প্যাকেজ বাছাই করুন';
                    if (summaryProductPrice) summaryProductPrice.textContent = '৳0';
                    if (summarySubtotal) summarySubtotal.textContent = '৳0';
                    if (summaryDelivery) summaryDelivery.textContent = isFreeDelivery ? 'ফ্রি' : 'এলাকা বাছুন';
                    if (summaryTotal) summaryTotal.textContent = '৳0';
                    if (btnTotal) btnTotal.textContent = '৳0';
                    if (shippingOptionInput && !isFreeDelivery) shippingOptionInput.value = '';
                    syncPackageVisualState();
                }
                return;
            }

            const basePrice = parseFloat(selectedPackage.dataset.price) || 0;
            const productName = selectedPackage.dataset.name || '', productImage = selectedPackage.dataset.image || '';
            const labelEl = selectedPackage.closest('label');
            const quantityInput = labelEl ? labelEl.querySelector('.qty-input') : null;
            const quantity = quantityInput ? (parseInt(quantityInput.value, 10) || 1) : 1;
            const subtotal = basePrice * quantity;
            let bumpsTotal = 0;
            const bumpSummaryContainer = document.getElementById('summary-bump-items');
            const bumpLines = [];

            form.querySelectorAll('.order-bump-checkbox').forEach(cb => {
                const card = cb.closest('.order-bump-card');
                if (cb.checked) {
                    const bPrice = parseFloat(cb.dataset.price) || 0;
                    const bName = cb.dataset.name || 'অ্যাড-অন পণ্য';
                    bumpsTotal += bPrice;
                    bumpLines.push(`<div class="flex justify-between items-center text-[11px] text-orange-700 font-semibold py-0.5"><span class="truncate pr-1">+ ${escapeHtml(bName)}</span><span class="shrink-0 font-bold">+৳${formatAmount(bPrice)}</span></div>`);
                    if (card) card.classList.add('border-orange-500', 'bg-orange-50/70', 'ring-1', 'ring-orange-400');
                } else if (card) {
                    card.classList.remove('border-orange-500', 'bg-orange-50/70', 'ring-1', 'ring-orange-400');
                }
            });

            if (bumpSummaryContainer) {
                if (bumpLines.length > 0) {
                    bumpSummaryContainer.innerHTML = bumpLines.join('');
                    bumpSummaryContainer.classList.remove('hidden');
                } else {
                    bumpSummaryContainer.innerHTML = '';
                    bumpSummaryContainer.classList.add('hidden');
                }
            }

            let deliveryCharge = 0;

            let deliveryChosen = true;
            if (!isFreeDelivery) {
                const selectedDelivery = form.querySelector('input[name="delivery_area"]:checked');
                deliveryChosen = Boolean(selectedDelivery);
                deliveryCharge = selectedDelivery ? parseFloat(selectedDelivery.value) : 0;
                if (shippingOptionInput) {
                    shippingOptionInput.value = selectedDelivery ? selectedDelivery.dataset.optionKey : (requireExplicitSelection ? '' : shippingOptionInput.value);
                }
            } else if (shippingOptionInput) {
                shippingOptionInput.value = 'inside';
            }

            const effectiveSubtotal = subtotal + bumpsTotal;
            const total = effectiveSubtotal + deliveryCharge, fmtSub = '৳' + formatAmount(effectiveSubtotal), fmtTot = '৳' + formatAmount(total);
            if (summaryImg) summaryImg.src = productImage;
            if (summaryProductName) summaryProductName.textContent = productName;
            if (summaryProductQty) summaryProductQty.textContent = '× ' + quantity;
            if (summaryProductPrice) summaryProductPrice.textContent = fmtSub;
            if (summarySubtotal) summarySubtotal.textContent = fmtSub;
            if (summaryDelivery) summaryDelivery.textContent = isFreeDelivery ? 'ফ্রি' : (requireExplicitSelection && !deliveryChosen ? 'এলাকা বাছুন' : '৳' + formatAmount(deliveryCharge));
            if (summaryTotal) summaryTotal.textContent = fmtTot;
            if (btnTotal) btnTotal.textContent = fmtTot;
            syncPackageVisualState();
        }

        form.addEventListener('change', function(e) {
            if (e.target.name === 'package' || e.target.name === 'delivery_area' || e.target.classList.contains('order-bump-checkbox')) {
                if (e.target.name === 'package') refreshSizeOptionsForSelectedPackage();
                updateSummary();
            } else if (e.target.name === 'size_summary') {
                const escapedVal = e.target.value.replace(/"/g, '\\"');
                const targetRadio = form.querySelector(`input[name="size"][value="${escapedVal}"]`);
                if (targetRadio && !targetRadio.checked) {
                    targetRadio.checked = true;
                }
            } else if (e.target.name === 'size') {
                const escapedVal = e.target.value.replace(/"/g, '\\"');
                const summaryRadio = form.querySelector(`input[name="size_summary"][value="${escapedVal}"]`);
                if (summaryRadio && !summaryRadio.checked) {
                    summaryRadio.checked = true;
                }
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

        let isOrderSubmitting = false;
        const sBtn = document.getElementById('submit-order-btn') || form.querySelector('button[type="submit"]');
        const sTxt = document.getElementById('submit-btn-text');

        if (sBtn) {
            sBtn.addEventListener('click', function(e) {
                if (isOrderSubmitting) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    return false;
                }
            }, true);
        }

        form.addEventListener('submit', function(e) {
            if (isOrderSubmitting) {
                e.preventDefault();
                return false;
            }

            if (requireExplicitSelection) {
                const chosenPackage = form.querySelector('input[name="package"]:checked');
                if (!chosenPackage) {
                    e.preventDefault();
                    alert('অনুগ্রহ করে প্রথমে একটি প্যাকেজ বাছাই করুন।');
                    const firstPackage = form.querySelector('.package-card-label');
                    if (firstPackage) firstPackage.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return false;
                }
                const sizeOptions = productSizeOptionsMap[chosenPackage.value];
                if (Array.isArray(sizeOptions) && sizeOptions.length
                    && !form.querySelector('input[name="size"]:checked')
                    && !form.querySelector('input[name="size_summary"]:checked')) {
                    e.preventDefault();
                    alert('অনুগ্রহ করে সাইজ/কালার বাছাই করুন।');
                    const sizeEl = document.getElementById('size-options-card');
                    if (sizeEl) sizeEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return false;
                }
                if (!isFreeDelivery && !form.querySelector('input[name="delivery_area"]:checked')) {
                    e.preventDefault();
                    alert('অনুগ্রহ করে ডেলিভারি এলাকা বাছাই করুন (ঢাকার ভিতরে / বাইরে)।');
                    const areaEl = document.getElementById('customer-form-delivery-area');
                    if (areaEl) areaEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return false;
                }
            }

            const sizeVal = form.querySelector('input[name="size"]:checked')?.value || form.querySelector('input[name="size_summary"]:checked')?.value;
            if (sizeVal) {
                let mainRadio = form.querySelector('input[name="size"]:checked');
                if (!mainRadio) {
                    let hiddenSize = form.querySelector('input[type="hidden"][name="size"]');
                    if (!hiddenSize) {
                        hiddenSize = document.createElement('input');
                        hiddenSize.type = 'hidden';
                        hiddenSize.name = 'size';
                        form.appendChild(hiddenSize);
                    }
                    hiddenSize.value = sizeVal;
                }
            }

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
                    phoneEl.classList.add('border-red-500', 'ring-2', 'ring-red-400');
                    phoneEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return false;
            }

            const addressEl = form.querySelector('textarea[name="address"], input[name="address"], #address');
            const addressVal = addressEl ? addressEl.value.trim() : '';
            if (addressVal.length < 10) {
                e.preventDefault();
                alert('অনুগ্রহ করে আপনার পূর্ণ ডেলিভারি ঠিকানা দিন (যেমন: গ্রাম/রোড, থানা ও জেলাসহ কমপক্ষে ১০ অক্ষর)।');
                if (addressEl) { 
                    addressEl.focus(); 
                    addressEl.classList.add('border-red-500', 'ring-2', 'ring-red-400');
                    addressEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return false;
            }

            isOrderSubmitting = true;
            if (sBtn) {
                sBtn.disabled = true;
                sBtn.classList.add('opacity-80', 'cursor-not-allowed', 'pointer-events-none');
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
