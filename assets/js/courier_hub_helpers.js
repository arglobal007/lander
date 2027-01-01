/**
 * Sector 2: Central Courier Hub Utilities & Helpers
 * Handles Label Printing, Packing Sheet, API Tester, Tracking & Manual Booking
 * Strictly < 250 lines (FAANG modular rule).
 */
var CourierHubHelpers = (() => {
    const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
    const fmt = (n) => Number(n || 0).toLocaleString('en-IN');

    function printLabels(list, layout = '15') {
        if (!list || !list.length) return alert('প্রিন্ট করার জন্য পার্সেল সিলেক্ট করুন!');
        const ids = list.map((p) => p.id).join(',');
        const layoutParam = (layout && layout !== '15') ? ('&layout=' + encodeURIComponent(layout)) : '';
        fetch('api_sticker_share.php?ids=' + encodeURIComponent(ids) + layoutParam + '&mark=1')
            .then(r => r.json())
            .then(data => {
                window.open(data.share_url || ('print_stickers.php?ids=' + encodeURIComponent(ids) + layoutParam + '&mark=1'), '_blank');
            }).catch(() => {
                window.open('print_stickers.php?ids=' + encodeURIComponent(ids) + layoutParam + '&mark=1', '_blank');
            });
    }

    function openPackingDocument(list) {
        return printLabels(list, 'table');
    }

    function exportPackingCsv(list) {
        if (!list || !list.length) return alert('প্যাকার এক্সপোর্ট ফাইলের জন্য অন্তত একটি পার্সেল সিলেক্ট করুন!');
        const headers = [
            'ক্রমিক (SL)',
            'অর্ডার নম্বর (Order #)',
            'কাস্টমার নাম (Customer Name)',
            'মোবাইল নম্বর (Phone)',
            'সম্পূর্ণ ঠিকানা (Address)',
            'পণ্য বিবরণ (Items)',
            'মোট পিস (Total Qty)',
            'ক্যাশ অন ডেলিভারি (COD ৳)',
            'কুরিয়ার প্রোভাইডার (Courier)',
            'কনসাইনমেন্ট / ট্র্যাকিং আইডি (CID)',
            'দায়িত্বরত স্টাফ (Staff)',
            'অর্ডার চ্যানেল / পেজ (Source)',
            'ব্রাঞ্চ (Branch)',
            'স্পেশাল নোট (Note)'
        ];

        const escapeCsv = (val) => {
            const s = String(val === null || val === undefined ? '' : val).replace(/"/g, '""');
            return `"${s}"`;
        };

        const rows = list.map((p, idx) => {
            const phone = String(p.customer_phone || '').trim();
            const formattedPhone = phone.startsWith('0') ? `="${phone}"` : phone;
            return [
                idx + 1,
                p.order_number || p.id,
                p.customer_name || '',
                formattedPhone,
                p.shipping_address || '',
                p.items_summary || p.item_desc || 'প্রোডাক্ট',
                p.total_pieces || p.total_quantity || 1,
                Number(p.total_amount || 0),
                (p.courier_provider || 'Unassigned').toUpperCase(),
                p.consignment_id || p.courier_tracking_code || '',
                p.assigned_employee_name || p.employee_name || 'Admin',
                p.channel_title || p.order_source || 'Direct',
                p.branch_name || 'Main Branch',
                p.last_note || p.notes || ''
            ].map(escapeCsv).join(',');
        });

        const csvContent = '\uFEFF' + [headers.map(escapeCsv).join(','), ...rows].join('\r\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        const now = new Date();
        const dateStr = now.toISOString().slice(0, 10);
        const timeStr = `${String(now.getHours()).padStart(2, '0')}${String(now.getMinutes()).padStart(2, '0')}`;
        a.href = url;
        a.download = `Packing_Manifest_${dateStr}_${timeStr}_(${list.length}_orders).csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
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
        let text = `📦 প্যাকিং ও ডিসপ্যাচ শিট (মোট: ${list.length}টি):\n------------------------\n`;
        list.forEach((p, idx) => {
            const cid = p.consignment_id || p.courier_tracking_code || 'বুকিং প্রক্রিয়াধীন';
            const courier = (p.courier_provider || 'Steadfast').toUpperCase();
            text += `${idx + 1}. #${p.order_number || p.id} - ${p.customer_name} (${p.customer_phone})\n`;
            text += `   👉 কুরিয়ার কোড (${courier} CID): ${cid}\n`;
            text += `   পণ্য: ${p.items_summary || p.item_desc || 'প্রোডাক্ট'} | COD: ৳${Number(p.total_amount || 0)}\n`;
            text += `   ঠিকানা: ${p.shipping_address}\n\n`;
        });
        navigator.clipboard.writeText(text).then(() => {
            alert(`✓ ${list.length}টি পার্সেলের কুরিয়ার কোডসহ প্যাকিং শিট কপি সম্পন্ন হয়েছে!`);
        }).catch(() => {
            alert('কপি ব্যর্থ হয়েছে।');
        });
    }

    function runApiTest(prov = 'all') {
        return window.CourierHubDiagnostics?.runApiTest(prov);
    }

    function trackSingleParcel(ev) {
        return window.CourierHubDiagnostics?.trackSingleParcel(ev);
    }

    function syncManualProviderCards() {
        const val = document.querySelector('input[name="manual_provider"]:checked')?.value || 'pathao';
        const sf = document.getElementById('man-card-sf'), pt = document.getElementById('man-card-pt');
        if (sf) sf.className = val === 'steadfast' ? 'flex items-center gap-3 p-3.5 rounded-xl border-2 border-emerald-500 bg-emerald-50/50 cursor-pointer transition' : 'flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition';
        if (pt) pt.className = val === 'pathao' ? 'flex items-center gap-3 p-3.5 rounded-xl border-2 border-rose-500 bg-rose-50/50 cursor-pointer transition' : 'flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 cursor-pointer transition';
    }

    async function submitManualEntry(ev, onSuccess) {
        ev.preventDefault();
        if (typeof window.buildDuplicateConfirmMessage === 'function') {
            const warnMsg = window.buildDuplicateConfirmMessage(window._lastAdminManPhone_sh);
            if (warnMsg && !window.confirm(warnMsg)) return;
        }
        const prov = document.querySelector('input[name="manual_provider"]:checked')?.value || 'pathao';
        const payload = {
            action: 'manual_entry',
            customer_name: document.getElementById('man-name')?.value.trim(),
            customer_phone: document.getElementById('man-phone')?.value.trim(),
            shipping_address: document.getElementById('man-address')?.value.trim(),
            total_amount: Number(document.getElementById('man-cod')?.value || 0),
            item_description: document.getElementById('man-items')?.value.trim(),
            product_id: Number(document.getElementById('man-product')?.value || 0),
            note: document.getElementById('man-note')?.value.trim(),
            provider: prov,
            store_id: Number(document.getElementById('man-pathao-store')?.value || 0)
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
        const gSt = document.getElementById('hub-global-pathao-store')?.value, mSt = document.getElementById('hub-pathao-store');
        if (gSt && mSt) mSt.value = gSt;
        try {
            const res = await fetch('orders_api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'get_pathao_cities' }) });
            const d = await res.json();
            const cities = Array.isArray(d?.data) ? d.data : (d?.data?.data || []);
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
            const zones = Array.isArray(d?.data) ? d.data : (d?.data?.data || []);
            const sel = document.getElementById('hub-pathao-zone');
            if (sel && zones.length) {
                sel.innerHTML = zones.map((z) => `<option value="${z.zone_id}">${esc(z.zone_name)}</option>`).join('');
            }
        } catch (e) {}
    }

    function formatWaPhone(phone) {
        const digits = String(phone || '').replace(/\D+/g, '');
        if (!digits) return '';
        if (digits.startsWith('880')) return digits;
        if (digits.startsWith('01')) return '88' + digits;
        if (digits.startsWith('1') && digits.length === 10) return '880' + digits;
        return '880' + digits.replace(/^0+/, '');
    }

    function sendCustomerDispatchWhatsApp(p) {
        if (!p) return;
        const phone = String(p.customer_phone || '').replace(/\D+/g, '');
        if (!phone) return alert('কাস্টমারের ফোন নম্বর পাওয়া যায়নি।');
        const waPhone = formatWaPhone(phone);
        const name = p.customer_name || 'সম্মানিত গ্রাহক';
        const ordNum = p.order_number || p.id;
        const prov = p.courier_provider || 'Steadfast';
        const cid = (p.consignment_id || p.courier_tracking_code || '').trim();
        const cod = Number(p.total_amount || 0).toLocaleString();
        const shopName = (document.title && document.title.includes('Misty Rani')) ? 'Misty Rani Shop' : (window.location.hostname || 'Misty Rani Shop');
        const cleanLocalPhone = phone.startsWith('880') ? ('0' + phone.slice(3)) : phone;
        const trackUrl = window.location.origin + '/track.php?q=' + encodeURIComponent(cleanLocalPhone);
        const msg = `আসসালামু আলাইকুম ${name}! 🌸\n\n` +
            `${shopName} থেকে আপনার অর্ডারকৃত পার্সেলটি (#${ordNum}) সফলভাবে ${prov}-এ বুকিং করা হয়েছে। 🚚\n\n` +
            (cid ? `📦 ট্র্যাকিং কোড: ${cid}\n` : '') +
            `💵 প্রদেয় ক্যাশ অন ডেলিভারি বিল: ৳${cod}\n` +
            `🔍 লাইভ ট্র্যাকিং লিংক: ${trackUrl}\n\n` +
            `খুব দ্রুতই ডেলিভারি রাইডার আপনাকে ফোন করে পার্সেলটি পৌঁছে দেবেন। অনুগ্রহ করে আপনার মোবাইল নম্বরটি সচল রাখুন এবং ক্যাশ টাকা প্রস্তুত রাখবেন।\n\n` +
            `ধন্যবাদ! ❤️`;
        window.open('https://wa.me/' + waPhone + '?text=' + encodeURIComponent(msg), '_blank');
    }

    async function reconcileCourier(onDone) {
        const btn = document.getElementById('btnCourierReconcile');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-sky-400"></i> সিঙ্ক হচ্ছে...';
        }
        try {
            const res = await fetch('api_courier_reconcile.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'reconcile' })
            });
            const d = await res.json();
            if (d.success) {
                const cnt = Number(d.reconciled_count || 0);
                if (cnt > 0) {
                    alert(`🎉 কুরিয়ার সিঙ্ক সফল!\n\nমোট ${cnt}টি পার্সেল সরাসরি কুরিয়ার থেকে শনাক্ত ও রিকনসাইল করা হয়েছে।`);
                } else {
                    alert('✅ কুরিয়ার ডাটা আপ-টু-ডেট!\n\nনতুন কোনো আনলিঙ্কড কুরিয়ার পার্সেল পাওয়া যায়নি।');
                }
                if (typeof onDone === 'function') onDone();
            } else {
                alert('কুরিয়ার সিঙ্কে ত্রুটি: ' + (d.message || d.reason || 'অজানা সমস্যা'));
            }
        } catch (err) {
            alert('নেটওয়ার্ক ত্রুটি: ' + err.message);
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    return { printLabels, openPackingDocument, exportPackingCsv, syncManualProviderCards, shareStickerLink, copyPackingSheet, runApiTest, trackSingleParcel, submitManualEntry, openPathaoModal, closePathaoModal, loadPathaoZones, sendCustomerDispatchWhatsApp, reconcileCourier };
})();
window.CourierHubHelpers = CourierHubHelpers;
