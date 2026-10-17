/**
 * Sector 2: Central Courier Hub Utilities & Helpers
 * Handles Label Printing, Packing Sheet, API Tester, Tracking & Manual Booking
 * Strictly < 250 lines (FAANG modular rule).
 */
const CourierHubHelpers = (() => {
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');

    function printLabels(list) {
        if (!list.length) return alert('প্রিন্ট করার জন্য পার্সেল সিলেক্ট করুন!');
        const ids = list.map((p) => p.id).join(',');
        fetch('api_sticker_share.php?ids=' + encodeURIComponent(ids))
            .then(r => r.json())
            .then(data => {
                window.open(data.share_url || ('print_stickers.php?ids=' + encodeURIComponent(ids)), '_blank');
            }).catch(() => {
                window.open('print_stickers.php?ids=' + encodeURIComponent(ids), '_blank');
            });
    }

    function shareStickerLink(list) {
        if (!list.length) return alert('শেয়ার করার জন্য পার্সেল সিলেক্ট করুন!');
        const ids = list.map((p) => p.id).join(',');
        fetch('api_sticker_share.php?ids=' + encodeURIComponent(ids))
            .then(r => r.json())
            .then(data => {
                if (data.whatsapp_message) {
                    navigator.clipboard.writeText(data.whatsapp_message).then(() => {
                        alert('✓ ' + data.total_orders + ' টি পার্সেলের A4 স্টিকার প্রিন্ট লিংক ও মেসেজ কপি হয়েছে!\n\nহোয়াটসঅ্যাপে প্যাকারের কাছে পাঠিয়ে দিন। সে সরাসরি ঢুকে ১-ক্লিকে প্রিন্ট করতে পারবে (কোনো লগইন লাগবে না)।');
                    }).catch(() => {
                        prompt('নিচের লিংকটি কপি করে প্যাকারের কাছে পাঠান:', data.share_url);
                    });
                }
            }).catch(e => alert('লিংক তৈরিতে সমস্যা: ' + e.message));
    }

    function copyPackingSheet(list) {
        if (!list || !list.length) return alert('প্যাকিং শিট তৈরি করার জন্য পার্সেল সিলেক্ট করুন!');
        let text = "📦 প্যাকিং ও ডিসপ্যাচ শিট:\n------------------------\n";
        list.forEach((p, idx) => {
            text += `${idx + 1}. #${p.order_number || p.id} - ${p.customer_name} (${p.customer_phone})\n`;
            text += `   পণ্য: ${p.item_desc || 'প্রোডাক্ট'} | COD: ৳${p.total_amount}\n`;
            text += `   ঠিকানা: ${p.shipping_address}\n\n`;
        });
        navigator.clipboard.writeText(text).then(() => {
            alert(`✓ ${list.length}টি পার্সেলের প্যাকিং শিট কপি সম্পন্ন হয়েছে!`);
        }).catch(() => {
            alert('কপি ব্যর্থ হয়েছে।');
        });
    }

    async function runApiTest(prov = 'all') {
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
    }

    async function trackSingleParcel(ev) {
        ev.preventDefault();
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

    async function submitManualEntry(ev, onSuccess) {
        ev.preventDefault();
        const payload = {
            action: 'manual_entry',
            customer_name: document.getElementById('man-name')?.value.trim(),
            customer_phone: document.getElementById('man-phone')?.value.trim(),
            shipping_address: document.getElementById('man-address')?.value.trim(),
            total_amount: Number(document.getElementById('man-cod')?.value || 0),
            item_description: document.getElementById('man-items')?.value.trim(),
            note: document.getElementById('man-note')?.value.trim(),
            provider: document.querySelector('input[name="manual_provider"]:checked')?.value || 'steadfast'
        };

        const btn = document.getElementById('btn-manual-submit');
        if (btn) btn.disabled = true;

        try {
            const res = await fetch('api_courier_hub.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.message || 'Failed to create order');
            alert(data.message);
            document.getElementById('hub-manual-form')?.reset();
            if (typeof onSuccess === 'function') onSuccess();
        } catch (e) {
            alert('বুকিং ব্যর্থ: ' + e.message);
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    async function openPathaoModal(selectedIds, esc) {
        if (!selectedIds.size) return alert('আগে অন্তত একটি পার্সেল মার্ক করুন!');
        document.getElementById('hub-pathao-modal')?.classList.remove('hidden');
        try {
            const res = await fetch('orders_api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'get_pathao_cities' }) });
            const d = await res.json();
            const cities = d?.data?.data || [];
            const sel = document.getElementById('hub-pathao-city');
            if (sel && cities.length) {
                sel.innerHTML = cities.map((c) => `<option value="${c.city_id}">${esc(c.city_name)}</option>`).join('');
                loadPathaoZones(cities[0].city_id, esc);
            }
        } catch (e) {}
    }

    function closePathaoModal() {
        document.getElementById('hub-pathao-modal')?.classList.add('hidden');
    }

    async function loadPathaoZones(cityId, esc) {
        try {
            const res = await fetch('orders_api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'get_pathao_zones', city_id: Number(cityId) }) });
            const d = await res.json();
            const zones = d?.data?.data || [];
            const sel = document.getElementById('hub-pathao-zone');
            if (sel && zones.length) {
                sel.innerHTML = zones.map((z) => `<option value="${z.zone_id}">${esc(z.zone_name)}</option>`).join('');
            }
        } catch (e) {}
    }

    function sendCustomerDispatchWhatsApp(p) {
        if (!p) return;
        const phone = String(p.customer_phone || '').replace(/\D+/g, '');
        if (!phone) return alert('কাস্টমারের ফোন নম্বর পাওয়া যায়নি।');
        const waPhone = phone.startsWith('88') ? phone : ('88' + phone);
        const name = p.customer_name || 'সম্মানিত গ্রাহক';
        const ordNum = p.order_number || p.id;
        const prov = p.courier_provider || 'Steadfast';
        const cid = (p.consignment_id || p.courier_tracking_code || '').trim();
        const cod = Number(p.total_amount || 0).toLocaleString();
        const trackUrl = 'https://khajurabazar.store/track.php?q=' + encodeURIComponent(phone);
        const msg = `আসসালামু আলাইকুম ${name}! 🌸\n\n` +
            `khajurabazar.store থেকে আপনার অর্ডারকৃত পার্সেলটি (#${ordNum}) সফলভাবে ${prov}-এ বুকিং করা হয়েছে। 🚚\n\n` +
            (cid ? `📦 ট্র্যাকিং কোড: ${cid}\n` : '') +
            `💵 প্রদেয় ক্যাশ অন ডেলিভারি বিল: ৳${cod}\n` +
            `🔍 লাইভ ট্র্যাকিং লিংক: ${trackUrl}\n\n` +
            `খুব দ্রুতই ডেলিভারি রাইডার আপনাকে ফোন করে পার্সেলটি পৌঁছে দেবেন। অনুগ্রহ করে আপনার মোবাইল নম্বরটি সচল রাখুন এবং ক্যাশ টাকা প্রস্তুত রাখবেন।\n\n` +
            `ধন্যবাদ! ❤️`;
        window.open('https://wa.me/' + waPhone + '?text=' + encodeURIComponent(msg), '_blank');
    }

    return { printLabels, shareStickerLink, copyPackingSheet, runApiTest, trackSingleParcel, submitManualEntry, openPathaoModal, closePathaoModal, loadPathaoZones, sendCustomerDispatchWhatsApp };
})();
window.CourierHubHelpers = CourierHubHelpers;
