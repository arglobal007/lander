<?php
declare(strict_types=1);

/**
 * Product Order Form Client-Side Logic (Geo Thana & Live Coupon Verification)
 * Extracted from product_order_form.php (Rule 3 Modularization: < 90 lines).
 */
?>
<script>
(() => {
    const geoData = <?= json_encode($districtsMap, JSON_UNESCAPED_UNICODE) ?>;
    const basePrice = <?= (float)$baseProductPrice ?>;
    const rateInside = <?= $deliveryInside ?>, rateOutside = <?= $deliveryOutside ?>;
    const distSelect = document.getElementById('select_district');
    const thanaSelect = document.getElementById('select_thana');
    const hiddenShipping = document.getElementById('hidden_shipping_charge');
    const hiddenCoupon = document.getElementById('hidden_coupon_code');
    const hiddenDiscount = document.getElementById('hidden_discount_amount');
    const summaryDelivery = document.getElementById('summary_delivery'), summaryDiscount = document.getElementById('summary_discount'), summaryTotal = document.getElementById('summary_total');
    const deliveryLabel = document.getElementById('delivery_label'), discountRow = document.getElementById('discount_row');
    let currentDiscount = 0;

    function populateThana(district) {
        const isEn = window.kbI18n ? window.kbI18n.getLanguage() === 'en' : true;
        thanaSelect.innerHTML = '<option value="">' + (isEn ? '-- Select Thana --' : '-- থানা বেছে নিন --') + '</option>';
        (geoData[district] || []).forEach(t => {
            const opt = document.createElement('option');
            opt.value = opt.textContent = t;
            thanaSelect.appendChild(opt);
        });
    }

    function calculateBill() {
        const isEn = window.kbI18n ? window.kbI18n.getLanguage() === 'en' : true;
        const dist = distSelect.value;
        const isDhaka = (dist === 'ঢাকা');
        const shipping = dist === '' ? rateInside : (isDhaka ? rateInside : rateOutside);
        hiddenShipping.value = shipping;
        summaryDelivery.textContent = shipping;
        const distName = (isEn && window.kbI18n?.translateDistrict) ? window.kbI18n.translateDistrict(dist) : dist;
        deliveryLabel.textContent = isDhaka ? (isEn ? 'Delivery Charge (Dhaka City):' : 'ডেলিভারি চার্জ (ঢাকা সিটি):') : (isEn ? `Delivery Charge (${distName}):` : `ডেলিভারি চার্জ (${dist}):`);
        const total = Math.max(0, (basePrice + shipping) - currentDiscount);
        summaryTotal.textContent = Math.round(total).toLocaleString();
    }

    distSelect.addEventListener('change', function() { populateThana(this.value); calculateBill(); });
    if (distSelect.value) { populateThana(distSelect.value); calculateBill(); }

    const couponInput = document.getElementById('coupon_input');
    const applyBtn = document.getElementById('apply_coupon_btn');
    const feedback = document.getElementById('coupon_feedback');

    applyBtn.addEventListener('click', async () => {
        const isEn = window.kbI18n ? window.kbI18n.getLanguage() === 'en' : true;
        const code = couponInput.value.trim().toUpperCase();
        if (!code) return;
        applyBtn.disabled = true;
        applyBtn.textContent = isEn ? 'Checking...' : 'যাচাই হচ্ছে...';

        try {
            const formData = new FormData();
            formData.append('code', code);
            formData.append('subtotal', basePrice);
            const res = await fetch('api_coupon.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                currentDiscount = parseFloat(data.discount) || 0;
                hiddenCoupon.value = code;
                hiddenDiscount.value = currentDiscount;
                feedback.className = 'text-xs font-bold text-emerald-600 block';
                feedback.textContent = '✓ ' + (data.message || (isEn ? 'Coupon applied!' : 'কুপন সফলভাবে প্রয়োগ হয়েছে!'));
                summaryDiscount.textContent = Math.round(currentDiscount);
                discountRow.classList.remove('hidden');
                discountRow.classList.add('flex');
                calculateBill();
            } else {
                feedback.className = 'text-xs font-bold text-rose-600 block';
                feedback.textContent = '✕ ' + (data.message || (isEn ? 'Invalid coupon.' : 'কুপনটি সঠিক নয়।'));
            }
        } catch (e) {
            feedback.className = 'text-xs font-bold text-rose-600 block';
            feedback.textContent = '✕ ' + (isEn ? 'Could not verify coupon.' : 'কুপন যাচাই করা সম্ভব হয়নি।');
        } finally {
            applyBtn.disabled = false;
            applyBtn.textContent = isEn ? 'Apply' : 'প্রয়োগ করুন';
        }
    });

    window.addEventListener('kb:languageChanged', calculateBill);
})();
</script>
