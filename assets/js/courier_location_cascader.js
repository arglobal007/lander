/**
 * Sector 2: Courier Dynamic Location Cascader
 * Unified 64 Districts & Thana/Zone Dynamic Cascader for Steadfast & Pathao.
 * Strictly < 200 lines (FAANG Modular Rule 3).
 */

window._pathaoZonesCache = window._pathaoZonesCache || {};

/**
 * Fetch zones for a Pathao city with client-side caching
 */
async function fetchPathaoZones(cityId) {
    if (window._pathaoZonesCache[cityId]) {
        return window._pathaoZonesCache[cityId];
    }
    try {
        const res = await fetch('api_courier_entry.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'pathao_zones', city_id: cityId })
        });
        const d = await res.json();
        const zones = (d.success && Array.isArray(d.zones)) ? d.zones : [];
        window._pathaoZonesCache[cityId] = zones;
        return zones;
    } catch (e) {
        console.error('Failed to fetch Pathao zones:', e);
        return [];
    }
}

/**
 * Handle District change & populate Thana/Zone dropdown
 */
async function onDistrictDropdownChange(selectedThana = '') {
    const distEl = document.getElementById('custDistrict');
    const thanaEl = document.getElementById('custThana');
    if (!distEl || !thanaEl) return;

    const dist = distEl.value.trim();
    const provider = document.querySelector('input[name="courier_provider"]:checked')?.value || 'steadfast';

    thanaEl.innerHTML = `<option value="">-- ${provider === 'pathao' ? 'পাঠাও জোন' : 'থানা / জোন'} নির্বাচন করুন --</option>`;
    if (!dist) return;

    let targetThana = (selectedThana || '').trim();
    if (targetThana === dist || !targetThana) {
        targetThana = 'সদর';
    }

    if (provider === 'pathao') {
        const cityId = window._bdToPathaoCityMap && window._bdToPathaoCityMap[dist] ? window._bdToPathaoCityMap[dist] : 1;
        thanaEl.innerHTML = '<option value="">জোন লোড হচ্ছে...</option>';
        const zones = await fetchPathaoZones(cityId);
        thanaEl.innerHTML = '<option value="">-- পাঠাও জোন নির্বাচন করুন --</option>';

        let matched = false;
        const tLower = targetThana.toLowerCase();
        zones.forEach(z => {
            const opt = document.createElement('option');
            opt.value = z.zone_id;
            opt.textContent = z.zone_name;
            opt.dataset.zoneName = z.zone_name;

            const zLower = (z.zone_name || '').toLowerCase();
            if (tLower && (zLower.includes(tLower) || tLower.includes(zLower))) {
                opt.selected = true;
                matched = true;
            } else if (!matched && tLower === 'সদর' && zLower.includes('sadar')) {
                opt.selected = true;
                matched = true;
            }
            thanaEl.appendChild(opt);
        });

        if (!matched && zones.length > 0) {
            thanaEl.selectedIndex = 1;
        }
    } else {
        const map = window._bdDistrictsMap || {};
        const thanas = Array.isArray(map[dist]) ? map[dist] : ['সদর'];

        let matched = false;
        thanas.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t;
            opt.textContent = t;
            if (targetThana && (t === targetThana || targetThana.includes(t) || t.includes(targetThana))) {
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

    onThanaDropdownChange();
}

/**
 * Update location radar badge on thana change
 */
function onThanaDropdownChange() {
    const distEl = document.getElementById('custDistrict');
    const thanaEl = document.getElementById('custThana');
    if (!distEl || !thanaEl) return;
    const dist = distEl.value.trim();
    const thanaText = thanaEl.selectedOptions[0]?.dataset?.zoneName || thanaEl.selectedOptions[0]?.textContent || thanaEl.value;
    const bThana = document.getElementById('thanaStatusBadge');
    if (bThana && thanaText && !thanaText.startsWith('--')) {
        bThana.className = 'text-[10px] text-indigo-800 font-bold bg-indigo-100 px-2 py-0.5 rounded flex items-center gap-1';
        bThana.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${thanaText} (একুরেট)`;
    }
    if (typeof updateAiRadarLocationBadge === 'function') {
        updateAiRadarLocationBadge(dist, (thanaText && !thanaText.startsWith('--')) ? thanaText : '');
    }
}

/**
 * Programmatically match & set District and Thana with Live Visual Confirmation
 */
async function setDistrictAndThana(district, thana) {
    const distEl = document.getElementById('custDistrict');
    const bDist = document.getElementById('districtStatusBadge');
    const bThana = document.getElementById('thanaStatusBadge');

    if (!distEl || !district) {
        if (bDist) {
            bDist.className = 'text-[10px] text-amber-800 font-bold bg-amber-100 px-2 py-0.5 rounded flex items-center gap-1';
            bDist.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> জেলা সিলেক্ট করুন';
        }
        return;
    }

    let distMatched = false;
    const targetDist = district.trim().toLowerCase();
    for (let i = 0; i < distEl.options.length; i++) {
        const opt = distEl.options[i];
        const val = opt.value.trim().toLowerCase();
        if (!val) continue;
        if (val === targetDist || val.includes(targetDist) || targetDist.includes(val)) {
            distEl.selectedIndex = i;
            distMatched = true;
            break;
        }
    }

    if (bDist) {
        if (distMatched) {
            bDist.className = 'text-[10px] text-emerald-800 font-bold bg-emerald-100 px-2 py-0.5 rounded flex items-center gap-1';
            bDist.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${district} (ম্যাচড)`;
        } else {
            bDist.className = 'text-[10px] text-amber-800 font-bold bg-amber-100 px-2 py-0.5 rounded flex items-center gap-1';
            bDist.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> ম্যানুয়াল নির্বাচন';
        }
    }

    await onDistrictDropdownChange(thana || '');

    if (bThana) {
        const thanaEl = document.getElementById('custThana');
        const selThana = thanaEl?.selectedOptions[0]?.textContent || '';
        if (selThana && !selThana.startsWith('--')) {
            bThana.className = 'text-[10px] text-indigo-800 font-bold bg-indigo-100 px-2 py-0.5 rounded flex items-center gap-1';
            bThana.innerHTML = `<i class="fa-solid fa-circle-check"></i> ${selThana} (একুরেট)`;
        } else {
            bThana.className = 'text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded';
            bThana.textContent = 'অটো-শনাক্ত';
        }
    }
}

/**
 * Handle courier provider radio change (Steadfast vs Pathao)
 */
async function onProviderChange(prov) {
    const isPa = prov === 'pathao';
    const lblPa = document.getElementById('lblProvPathao');
    const lblSf = document.getElementById('lblProvSteadfast');
    if (lblPa) lblPa.className = `cursor-pointer text-xs font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 ${isPa ? 'active-provider' : 'text-slate-600'}`;
    if (lblSf) lblSf.className = `cursor-pointer text-xs font-bold px-3 py-1.5 rounded-lg transition flex items-center gap-1.5 ${!isPa ? 'active-provider' : 'text-slate-600'}`;

    const pathaoExtra = document.getElementById('pathaoExtraFields');
    if (pathaoExtra) pathaoExtra.classList.toggle('hidden', !isPa);

    const lblZone = document.getElementById('lblThanaZone');
    if (lblZone) {
        lblZone.textContent = isPa ? 'পাঠাও জোন (Pathao Zone) *' : 'থানা / উপজেলা (Thana/Upazila) *';
    }

    const currentThana = document.getElementById('custThana')?.selectedOptions[0]?.textContent || '';
    await onDistrictDropdownChange(currentThana);
}
