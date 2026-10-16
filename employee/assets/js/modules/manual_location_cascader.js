/**
 * Employee Manual Order AI Parser & Dynamic Location Cascader
 * Handles 64 districts & thanas cascading and 1-click AI parse & fill for employees.
 * Strictly < 200 lines (FAANG Modular Rule 3).
 */

function onManualDistrictChange(selectedThana = '') {
    const distEl = document.getElementById('moDistrict');
    const thanaEl = document.getElementById('moThana');
    if (!distEl || !thanaEl) return;

    const dist = distEl.value.trim();
    thanaEl.innerHTML = '<option value="">-- থানা নির্বাচন করুন --</option>';
    if (!dist) return;

    const map = window._bdDistrictsMap || {};
    const thanas = Array.isArray(map[dist]) ? map[dist] : ['সদর'];
    let targetThana = (selectedThana || '').trim();
    if (!targetThana || targetThana === dist) {
        targetThana = 'সদর';
    }

    let matched = false;
    const tLower = targetThana.toLowerCase();

    thanas.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t;
        opt.textContent = t;
        const optLower = t.toLowerCase();
        if (targetThana && (optLower === tLower || optLower.includes(tLower) || tLower.includes(optLower))) {
            opt.selected = true;
            matched = true;
        }
        thanaEl.appendChild(opt);
    });

    if (targetThana && !matched) {
        const customOpt = document.createElement('option');
        customOpt.value = targetThana;
        customOpt.textContent = targetThana;
        customOpt.selected = true;
        thanaEl.appendChild(customOpt);
    }
}

async function setManualDistrictAndThana(district, thana) {
    const distEl = document.getElementById('moDistrict');
    if (!distEl || !district) return;

    const targetDist = district.trim().toLowerCase();
    let found = false;

    for (let i = 0; i < distEl.options.length; i++) {
        const val = distEl.options[i].value.trim().toLowerCase();
        if (!val) continue;
        if (val === targetDist || val.includes(targetDist) || targetDist.includes(val)) {
            distEl.selectedIndex = i;
            found = true;
            break;
        }
    }

    if (found) {
        onManualDistrictChange(thana || '');
    }
}

async function parseAndFillManualOrder() {
    const inputEl = document.getElementById('moAiPaste');
    const text = inputEl ? inputEl.value.trim() : '';
    if (!text) {
        if (typeof showToast === 'function') {
            showToast('অনুগ্রহ করে মেসেজ বা পার্সেল টেক্সট পেস্ট করুন।', 'error');
        } else {
            alert('অনুগ্রহ করে মেসেজ বা পার্সেল টেক্সট পেস্ট করুন।');
        }
        return;
    }

    const btn = document.querySelector('button[onclick="parseAndFillManualOrder()"]');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> প্রসেস হচ্ছে...';
    }

    try {
        const apiEndpoint = window.location.pathname.includes('/admin/') ? 'api_courier_entry.php' : '../admin/api_courier_entry.php';
        const res = await fetch(apiEndpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'parse_single', text })
        });
        const d = await res.json();

        if (d.success && d.parsed) {
            const p = d.parsed;

            if (p.customer_name) {
                const nameEl = document.getElementById('moCustomerName');
                if (nameEl) nameEl.value = p.customer_name;
            }

            if (p.customer_phone) {
                const phoneEl = document.getElementById('moCustomerPhone');
                if (phoneEl) {
                    phoneEl.value = p.customer_phone;
                    if (typeof onManualPhoneInput === 'function') {
                        onManualPhoneInput(p.customer_phone);
                    }
                }
            }

            if (p.shipping_address) {
                const addrEl = document.getElementById('moAddress');
                if (addrEl) addrEl.value = p.shipping_address;
            }

            if (p.district) {
                await setManualDistrictAndThana(p.district, p.thana || '');
            }

            if (p.delivery_zone) {
                const shipEl = document.getElementById('moShippingCharge');
                if (shipEl) {
                    shipEl.value = (p.delivery_zone === 'inside') ? '60' : '120';
                }
            }

            if (p.size) {
                const sizeEl = document.getElementById('moSize');
                if (sizeEl) sizeEl.value = p.size;
            }

            if (p.color) {
                const colorEl = document.getElementById('moColor');
                if (colorEl) colorEl.value = p.color;
            }

            if (p.note) {
                const noteEl = document.getElementById('moNote');
                if (noteEl) noteEl.value = p.note;
            }

            // Set quantity or amount if detected
            if (p.amount > 0) {
                const priceInput = document.querySelector('#moProductRows .mo-prod-price');
                const qtyInput = document.querySelector('#moProductRows .mo-prod-qty');
                if (qtyInput && p.quantity > 0) qtyInput.value = p.quantity;
                if (priceInput) priceInput.value = p.amount;
            }

            if (typeof recalcManualOrderTotal === 'function') {
                recalcManualOrderTotal();
            }

            if (typeof showToast === 'function') {
                showToast('⚡ AI পার্সেল তথ্য সফলভাবে অটো-ফিল হয়েছে!', 'success');
            }
        } else {
            throw new Error(d.message || 'পার্স করা যায়নি');
        }
    } catch (err) {
        console.error('Smart parse error:', err);
        if (typeof showToast === 'function') {
            showToast('AI পার্সিং ব্যর্থ হয়েছে: ' + err.message, 'error');
        }
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}
