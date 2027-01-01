/**
 * Storefront Cart Drawer - DOM Renderer Module
 * Renders drawer items, quantity controls, price calculations, and coupon discounts.
 * 
 * @package Khajurabazar
 * @version 3.415.0
 */

(function (window) {
    'use strict';

    const StorefrontCartRenderer = {
        renderCart(cart, appliedCoupon) {
            const container = document.getElementById('cart-items-container'), emptyState = document.getElementById('empty-cart-state');
            const checkoutSec = document.getElementById('cart-checkout-section'), itemCountEl = document.getElementById('drawer-item-count');
            const subtotalEl = document.getElementById('cart-subtotal'), totalEl = document.getElementById('cart-total');
            const totalQty = (cart || []).reduce((sum, i) => sum + i.qty, 0), totalPrice = (cart || []).reduce((sum, i) => sum + i.price * i.qty, 0);

            ['cart-badge-desktop', 'cart-badge-mobile', 'mobile-nav-cart-badge'].forEach(id => {
                const el = document.getElementById(id); if (el) el.textContent = totalQty;
            });

            if (itemCountEl) {
                const isEn = window.kbI18n ? window.kbI18n.getLanguage() === 'en' : true;
                itemCountEl.textContent = isEn ? `${totalQty} ${totalQty === 1 ? 'item' : 'items'}` : `${totalQty} টি পণ্য`;
            }

            if (!container) return;
            if (!cart || cart.length === 0) {
                container.innerHTML = '';
                if (emptyState) container.appendChild(emptyState);
                if (checkoutSec) checkoutSec.classList.add('hidden');
                return;
            }
            if (checkoutSec) checkoutSec.classList.remove('hidden');

            container.innerHTML = cart.map(item => `
                <div class="flex items-center gap-3 py-3">
                    <img src="${item.image}" alt="${item.title}" width="64" height="64" loading="lazy" decoding="async" class="h-16 w-16 rounded-xl object-cover border border-neutral-200 shrink-0" />
                    <div class="flex-1 min-w-0">
                        <h4 class="text-xs font-bold text-neutral-900 truncate">${item.title}</h4>
                        <div class="text-xs font-black text-rose-600 mt-0.5">৳${item.price.toLocaleString()}</div>
                        <div class="flex items-center gap-2 mt-1.5">
                            <button type="button" class="cart-qty-btn grid h-6 w-6 place-items-center rounded-md border border-neutral-300 text-neutral-700 hover:bg-neutral-100" data-id="${item.id}" data-delta="-1" aria-label="Decrease quantity">-</button>
                            <span class="text-xs font-bold tabular-nums">${item.qty}</span>
                            <button type="button" class="cart-qty-btn grid h-6 w-6 place-items-center rounded-md border border-neutral-300 text-neutral-700 hover:bg-neutral-100" data-id="${item.id}" data-delta="1" aria-label="Increase quantity">+</button>
                        </div>
                    </div>
                    <button type="button" class="cart-remove-btn text-neutral-400 hover:text-rose-600 p-1" data-id="${item.id}" aria-label="Remove item" title="Remove item">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
            `).join('');

            const hasDiscount = appliedCoupon?.code && Number(appliedCoupon.discount) > 0;
            const finalPrice = hasDiscount ? Math.max(0, totalPrice - appliedCoupon.discount) : totalPrice;
            document.getElementById('cart-discount-row')?.classList.toggle('hidden', !hasDiscount);

            if (hasDiscount) {
                const dCode = document.getElementById('cart-discount-code'); if (dCode) dCode.textContent = appliedCoupon.code;
                const dVal = document.getElementById('cart-discount-val'); if (dVal) dVal.textContent = `-৳${Number(appliedCoupon.discount).toLocaleString()}`;
            }
            const cInput = document.getElementById('checkout-coupon-code'); if (cInput) cInput.value = hasDiscount ? appliedCoupon.code : '';
            const dInput = document.getElementById('checkout-discount-amount'); if (dInput) dInput.value = hasDiscount ? appliedCoupon.discount : '0';
            const deliveryEl = document.getElementById('cart-delivery-value');
            if (deliveryEl) {
                // JS Kids Mart only (element is tenant-3-only): delivery is
                // ৳0 when every cart product is a "ফ্রি ডেলিভারি" product.
                const allFree = cart.length > 0 && cart.every(i => String(i.title || '').includes('ফ্রি ডেলিভারি') || /free delivery/i.test(String(i.title || '')));
                deliveryEl.textContent = allFree ? 'ডেলিভারি চার্জ ৳০ (ফ্রি ডেলিভারি)' : 'ডেলিভারি চার্জ অর্ডারের সময় যোগ হবে';
            }
            if (subtotalEl) subtotalEl.textContent = `৳${totalPrice.toLocaleString()}`;
            if (totalEl) totalEl.textContent = `৳${finalPrice.toLocaleString()}`;

            const payloadInput = document.getElementById('cart-payload-input'), totalInput = document.getElementById('checkout-total-amount');
            if (payloadInput) payloadInput.value = JSON.stringify(cart);
            if (totalInput) totalInput.value = finalPrice;
        }
    };

    window.StorefrontCartRenderer = StorefrontCartRenderer;
})(window);
