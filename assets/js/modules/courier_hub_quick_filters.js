/**
 * Sector 2: Courier Hub Quick Multi-Dimension Filters Module
 * Enables 1-click filtering and printing by Employee, Product, and Channel/Landing Page.
 * Strictly Rule 3 Compliant (< 200 lines).
 * 
 * @version 1.0.0
 */
const CourierHubQuickFilters = (() => {
    'use strict';

    const state = { employee: '', product: '', channel: '', zone: 'all' };
    let cachedParcels = [];

    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    function sync(parcels) {
        cachedParcels = parcels || [];
        populateEmployeeDropdown();
        populateProductDropdown();
        populateChannelDropdown();
        updateClearBtn();
    }

    function populateEmployeeDropdown() {
        const counts = {};
        cachedParcels.forEach(p => {
            const name = (p.assigned_employee_name || 'আনঅ্যাসাইনড').trim();
            counts[name] = (counts[name] || 0) + 1;
        });

        const sorted = Object.entries(counts).sort((a, b) => b[1] - a[1]);
        const curVal = state.employee || '';

        let html = '<option value="">👤 সকল কর্মী (All)</option>';
        sorted.forEach(([name, count]) => {
            const sel = curVal === name ? ' selected' : '';
            html += `<option value="${esc(name)}"${sel}>👤 ${esc(name)} (${count})</option>`;
        });
        ['hub-filter-employee', 'hub-table-employee-filter'].forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.innerHTML = html; if (state.employee) el.value = state.employee; }
        });
    }

    function populateProductDropdown() {
        const el = document.getElementById('hub-filter-product');
        if (!el) return;
        const counts = {};
        cachedParcels.forEach(p => {
            const items = (p.items_summary || '').split(/,(?![^(]*\))/).map(s => s.trim()).filter(Boolean);
            (items.length ? items : ['অন্যান্য পণ্য']).forEach(it => {
                const clean = it.replace(/\s*x\d+$/i, '').trim();
                counts[clean] = (counts[clean] || 0) + 1;
            });
        });

        const sorted = Object.entries(counts).sort((a, b) => b[1] - a[1]);
        const curVal = state.product || el.value;

        let html = '<option value="">📦 সকল প্রোডাক্ট (All)</option>';
        sorted.forEach(([name, count]) => {
            const sel = curVal === name ? ' selected' : '';
            html += `<option value="${esc(name)}"${sel}>📦 ${esc(name)} (${count})</option>`;
        });
        el.innerHTML = html;
        if (state.product) el.value = state.product;
    }

    function populateChannelDropdown() {
        const el = document.getElementById('hub-filter-channel');
        if (!el) return;
        const counts = {};
        cachedParcels.forEach(p => {
            const chan = (p.channel_title || 'ডাইরেক্ট স্টোর').trim();
            counts[chan] = (counts[chan] || 0) + 1;
        });

        const sorted = Object.entries(counts).sort((a, b) => b[1] - a[1]);
        const curVal = state.channel || el.value;

        let html = '<option value="">🌐 সকল চ্যানেল (All)</option>';
        sorted.forEach(([name, count]) => {
            const sel = curVal === name ? ' selected' : '';
            html += `<option value="${esc(name)}"${sel}>🌐 ${esc(name)} (${count})</option>`;
        });
        el.innerHTML = html;
        if (state.channel) el.value = state.channel;
    }

    function onEmployeeChange(val) {
        state.employee = (val || '').trim();
        ['hub-filter-employee', 'hub-table-employee-filter'].forEach(id => {
            const el = document.getElementById(id);
            if (el && el.value !== state.employee) el.value = state.employee;
        });
        apply();
    }

    function onZoneChange(zone) {
        state.zone = zone || 'all';
        document.querySelectorAll('.hub-zone-pill').forEach(btn => {
            const match = btn.getAttribute('data-zone') === state.zone;
            btn.className = `hub-zone-pill px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer active:scale-95 ${match ? 'bg-cyan-600 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'}`;
        });
        apply();
    }

    function onProductChange(val) {
        state.product = (val || '').trim();
        apply();
    }

    function onChannelChange(val) {
        state.channel = (val || '').trim();
        apply();
    }

    function hasActiveFilter() {
        return Boolean(state.employee || state.product || state.channel || (state.zone && state.zone !== 'all'));
    }

    function updateClearBtn() {
        const btn = document.getElementById('hub-clear-filters-btn');
        if (btn) btn.classList.toggle('hidden', !hasActiveFilter());
    }

    function filter(parcels) {
        if (!hasActiveFilter()) return parcels;
        return parcels.filter(p => {
            if (state.employee && (p.assigned_employee_name || 'আনঅ্যাসাইনড').trim() !== state.employee) return false;
            if (state.channel && (p.channel_title || 'ডাইরেক্ট স্টোর').trim() !== state.channel) return false;
            if (state.product) {
                const summary = (p.items_summary || '').toLowerCase();
                if (!summary.includes(state.product.toLowerCase())) return false;
            }
            if (state.zone && state.zone !== 'all') {
                const addr = (p.shipping_address || '').toLowerCase();
                const isDhaka = (p.geo_zone === 'dhaka') || addr.includes('ঢাকা') || addr.includes('dhaka');
                if (state.zone === 'dhaka' && !isDhaka) return false;
                if (state.zone === 'outside_dhaka' && isDhaka) return false;
                if (state.zone === 'jashore' && !(addr.includes('যশোর') || addr.includes('jashore') || addr.includes('jessore'))) return false;
            }
            return true;
        });
    }

    function apply() {
        updateClearBtn();
        if (window.CourierHubBreakdown) {
            if (state.employee) window.CourierHubBreakdown.setDirectFilter('employee', state.employee);
            else if (state.product) window.CourierHubBreakdown.setDirectFilter('product', state.product);
            else if (state.channel) window.CourierHubBreakdown.setDirectFilter('channel', state.channel);
            else window.CourierHubBreakdown.setDirectFilter(null, null);
        }

        if (window.CourierHub) {
            window.CourierHub.renderTable();
            window.CourierHub.updateSelectionSummary();
        }
    }

    function syncFromBreakdown(type, val) {
        if (type === 'employee') {
            state.employee = val || '';
            ['hub-filter-employee', 'hub-table-employee-filter'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.value = state.employee;
            });
        } else if (type === 'product') {
            state.product = val || '';
            const el = document.getElementById('hub-filter-product');
            if (el) el.value = state.product;
        } else if (type === 'channel') {
            state.channel = val || '';
            const el = document.getElementById('hub-filter-channel');
            if (el) el.value = state.channel;
        }
        updateClearBtn();
    }

    function resetDropdowns() {
        state.employee = '';
        state.product = '';
        state.channel = '';
        state.zone = 'all';
        ['hub-filter-employee', 'hub-table-employee-filter', 'hub-filter-product', 'hub-filter-channel'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        document.querySelectorAll('.hub-zone-pill').forEach(btn => {
            const match = btn.getAttribute('data-zone') === 'all';
            btn.className = `hub-zone-pill px-2.5 py-1 rounded-lg text-xs font-black transition cursor-pointer active:scale-95 ${match ? 'bg-cyan-600 text-white shadow-2xs' : 'bg-white text-slate-700 hover:bg-slate-100 border border-slate-200'}`;
        });
        updateClearBtn();
    }

    function clearAll() {
        resetDropdowns();
        if (window.CourierHubBreakdown) {
            window.CourierHubBreakdown.clearFilter();
        }
        if (window.CourierHub) {
            window.CourierHub.renderTable();
            window.CourierHub.updateSelectionSummary();
        }
    }

    return {
        sync, onEmployeeChange, onZoneChange, onProductChange, onChannelChange,
        filter, apply, clearAll, syncFromBreakdown, resetDropdowns,
        getState: () => ({ ...state })
    };
})();

if (typeof window !== 'undefined') {
    window.CourierHubQuickFilters = CourierHubQuickFilters;
}
