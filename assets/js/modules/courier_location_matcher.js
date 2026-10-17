/**
 * Courier Location Matcher & Pathao Zones Fetcher Sub-Module
 * FAANG Modular Architecture - Safe Buffer 60-90 Lines
 */
window._pathaoZonesCache = window._pathaoZonesCache || {};

const CourierLocationMatcher = {
    async fetchPathaoZones(cityId) {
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
    },

    async setDistrictAndThana(district, thana, onDistrictChangeFn) {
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

        if (typeof onDistrictChangeFn === 'function') {
            await onDistrictChangeFn(thana || '');
        }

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
};
window.CourierLocationMatcher = CourierLocationMatcher;
