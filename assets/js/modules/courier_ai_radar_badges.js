/**
 * Courier AI Radar Badges & Duplicate Phone Detector
 * Renders extraction confirmation badges and runs live phone duplicate warnings.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';

    const escapeHtml = str => (str || '').toString().replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    function setRadarBadge(id, active, activeHtml, defHtml, isMono = false) {
        const el = document.getElementById(id);
        if (!el) return;
        el.className = active ? `px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold flex items-center gap-1 ${isMono ? 'font-mono' : ''}` : 'px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1';
        el.innerHTML = active ? `<i class="fa-solid fa-circle-check text-emerald-600"></i> ${activeHtml}` : `<i class="fa-solid fa-circle text-[7px] text-slate-300"></i> ${defHtml}`;
    }

    function updateAiRadarBadges(p = {}) {
        setRadarBadge('badgeAiName', !!p.customer_name, escapeHtml(p.customer_name), 'নাম');
        setRadarBadge('badgeAiPhone', !!(p.customer_phone && p.customer_phone.length === 11), escapeHtml(p.customer_phone), 'ফোন নম্বর', true);
        setRadarBadge('badgeAiCod', p.amount > 0, `৳${p.amount}`, 'COD বিল', true);
        const bZone = document.getElementById('badgeAiZone'), bZoneText = document.getElementById('badgeAiZoneText');
        if (bZone && bZoneText) {
            const isIn = p.delivery_zone === 'inside', isOut = p.delivery_zone === 'outside';
            bZone.classList.toggle('hidden', !isIn && !isOut);
            if (isIn || isOut) {
                bZone.className = `px-2.5 py-1 rounded-lg border font-extrabold flex items-center gap-1 ${isIn ? 'bg-blue-50 border-blue-200 text-blue-700' : 'bg-amber-50 border-amber-200 text-amber-700'}`;
                bZoneText.textContent = isIn ? 'ঢাকার ভেতর' : 'ঢাকার বাইরে';
            }
        }
        const bLoc = document.getElementById('badgeAiLocation');
        if (bLoc) {
            const parts = [p.thana, p.district].filter(Boolean);
            bLoc.className = parts.length > 0 ? 'px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold flex items-center gap-1' : 'px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1';
            bLoc.innerHTML = parts.length > 0 ? `<i class="fa-solid fa-map-location-dot text-emerald-600"></i> ${escapeHtml(parts.join(', '))}` : '<i class="fa-solid fa-circle text-[7px] text-slate-300"></i> জেলা ও থানা';
        }
    }

    let dupTimer = null;
    function checkPhoneDuplicates(phone) {
        clearTimeout(dupTimer);
        const alertEl = document.getElementById('duplicatePhoneAlert'), textEl = document.getElementById('duplicatePhoneText');
        if (!phone || phone.length < 11) { if (alertEl) alertEl.classList.add('hidden'); return; }
        dupTimer = setTimeout(async () => {
            try {
                const res = await fetch('api_courier_entry.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'check_duplicate', phone }) });
                const d = await res.json();
                if (d.success && d.count > 0 && alertEl && textEl) {
                    const lat = d.duplicates[0] || {};
                    textEl.innerHTML = `<strong>⚠️ ডুপ্লিকেট সতর্কতা:</strong> এই নম্বরে <strong>${d.count}টি</strong> অর্ডার রয়েছে (সর্বশেষ: #${escapeHtml(lat.order_number || lat.id)}, ৳${lat.total_amount}, স্ট্যাটাস: ${escapeHtml(lat.status)})`;
                    alertEl.classList.remove('hidden');
                } else if (alertEl) alertEl.classList.add('hidden');
            } catch (e) { console.warn('Duplicate check warning:', e); }
        }, 250);
    }

    window.CourierAiRadar = {
        escapeHtml,
        setRadarBadge,
        updateAiRadarBadges,
        checkPhoneDuplicates
    };
    window.setRadarBadge = setRadarBadge;
    window.updateAiRadarBadges = updateAiRadarBadges;
    window.checkPhoneDuplicates = checkPhoneDuplicates;
})(window);
