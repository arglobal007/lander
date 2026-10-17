/**
 * Central Courier Hub - Diagnostics & Tracking Engine
 * Handles API latency testing, courier balance ping, and single consignment tracking.
 * 
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');

    const CourierHubDiagnostics = {
        async runApiTest(prov = 'all') {
            const con = document.getElementById('diag-console');
            if (con) con.textContent = 'API পিং করা হচ্ছে... দয়া করে অপেক্ষা করুন...';
            try {
                const res = await fetch('api_courier_hub.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'test_api', provider: prov })
                });
                const data = await res.json();
                if (con) con.textContent = JSON.stringify(data, null, 2);
                if (data.tests?.steadfast) {
                    const sf = data.tests.steadfast;
                    const elStat = document.getElementById('diag-sf-status');
                    const elLat = document.getElementById('diag-sf-latency');
                    const elBal = document.getElementById('diag-sf-balance');
                    const pinBal = document.getElementById('pinned-sf-balance');
                    if (elStat) elStat.textContent = sf.success ? 'Active (Connected)' : sf.message;
                    if (elLat) elLat.textContent = sf.latency;
                    if (elBal) elBal.textContent = `৳${fmt(sf.balance)}`;
                    if (pinBal) pinBal.textContent = `৳${fmt(sf.balance)}`;
                }
                if (data.tests?.pathao) {
                    const pt = data.tests.pathao;
                    const elStat = document.getElementById('diag-pt-status');
                    const elLat = document.getElementById('diag-pt-latency');
                    if (elStat) elStat.textContent = pt.success ? 'Active (Connected)' : pt.message;
                    if (elLat) elLat.textContent = pt.latency;
                }
            } catch (e) {
                if (con) con.textContent = 'টেস্ট এরর: ' + e.message;
            }
        },

        async trackSingleParcel(ev) {
            if (ev?.preventDefault) ev.preventDefault();
            const cid = document.getElementById('track-input-cid')?.value.trim();
            const prov = document.getElementById('track-provider')?.value;
            const box = document.getElementById('track-result-box');
            const badge = document.getElementById('track-res-badge');
            const details = document.getElementById('track-res-details');
            const raw = document.getElementById('track-res-raw');
            if (!cid) return;

            box?.classList.remove('hidden');
            if (details) details.textContent = 'ট্র্যাকিং তথ্য লোড হচ্ছে...';

            try {
                const res = await fetch('api_courier_hub.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'track_single', cid, provider: prov })
                });
                const data = await res.json();
                if (!data.success) throw new Error(data.message || 'Tracking failed');

                if (badge) {
                    badge.textContent = data.tracking?.status || 'Unknown';
                    badge.className = 'px-3 py-1 rounded-full text-xs font-black uppercase bg-emerald-100 text-emerald-800';
                }
                if (details) details.textContent = `কুরিয়ার: ${data.tracking?.provider} | স্ট্যাটাস: ${data.tracking?.status}`;
                if (raw) raw.textContent = JSON.stringify(data.tracking?.data, null, 2);
            } catch (e) {
                if (badge) {
                    badge.textContent = 'Error';
                    badge.className = 'px-3 py-1 rounded-full text-xs font-black uppercase bg-rose-100 text-rose-800';
                }
                if (details) details.textContent = e.message;
                if (raw) raw.textContent = '';
            }
        }
    };

    window.CourierHubDiagnostics = CourierHubDiagnostics;
})(window);
