/**
 * Sector 2: Courier Live Tracking Radar Client Script
 * Strictly < 200 lines. Complies with 200-300 lines limit.
 */

var activeTrackedLocalOrder = null;

function initCourierTrackingPage() {
    const params = new URLSearchParams(window.location.search);
    const cid = params.get('cid');
    if (cid) {
        const input = document.getElementById('trackQuery');
        if (input) {
            input.value = cid;
            document.getElementById('trackingSearchForm')?.dispatchEvent(new Event('submit'));
        }
    }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initCourierTrackingPage);
else initCourierTrackingPage();

function setQuickTrack(val, prov) {
    document.getElementById('trackQuery').value = val;
    document.getElementById('trackProvider').value = prov;
    document.getElementById('trackingSearchForm').dispatchEvent(new Event('submit'));
}

async function handleTrackingSearch(e) {
    e.preventDefault();
    const query = document.getElementById('trackQuery').value.trim();
    const provider = document.getElementById('trackProvider').value;
    if (!query) return;

    const btn = document.getElementById('btnTrackSubmit');
    const errBanner = document.getElementById('trackErrorBanner');
    if (errBanner) { errBanner.classList.add('hidden'); errBanner.textContent = ''; }
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সার্চ হচ্ছে...';

    try {
        const res = await fetch('api_courier_hub.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'track_single', query, provider })
        });
        const d = await res.json();
        if (!d.success || !d.tracking) {
            throw new Error(d.message || 'ট্র্যাকিং তথ্য পাওয়া যায়নি।');
        }

        renderTrackingReport(d.tracking, d.local_order);
        document.getElementById('trackResultPanel').classList.remove('hidden');
        document.getElementById('trackResultPanel').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } catch (err) {
        if (errBanner) {
            errBanner.innerHTML = '<i class="fa-solid fa-circle-exclamation shrink-0"></i><span></span>';
            errBanner.querySelector('span').textContent = err.message;
            errBanner.classList.remove('hidden');
        } else {
            alert('❌ ' + err.message);
        }
    } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

function renderTrackingReport(tracking, localOrder) {
    activeTrackedLocalOrder = localOrder;
    const data = tracking.data || {};
    const prov = tracking.provider || 'Courier';
    const status = (tracking.status || '').toLowerCase().trim().replace(/\s+/g, '_');

    // 1. Header Information
    const cid = data.consignment_id || data.cid || (localOrder ? localOrder.consignment_id : '-') || document.getElementById('trackQuery').value;
    document.getElementById('resCidDisplay').textContent = 'CID #' + cid;
    document.getElementById('resProviderBadge').textContent = prov;
    document.getElementById('resTimestampDisplay').textContent = new Date().toLocaleString('bn-BD');

    // 2. Status Badge & Colors
    const statusBadge = document.getElementById('resStatusBadge');
    const statusText = document.getElementById('resStatusText');
    const statusMap = {
        'delivered': { label: 'ডেলিভার্ড (সফল)', color: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' },
        'partial_delivery': { label: 'আংশিক ডেলিভারি', color: 'bg-amber-500/20 text-amber-300 border-amber-500/30' },
        'assigned_for_delivery': { label: 'ডেলিভারির জন্য বের হয়েছে', color: 'bg-sky-500/20 text-sky-300 border-sky-500/30' },
        'out_for_delivery': { label: 'ডেলিভারির জন্য বের হয়েছে', color: 'bg-sky-500/20 text-sky-300 border-sky-500/30' },
        'in_transit': { label: 'হাবে ট্রানজিটে রয়েছে', color: 'bg-blue-500/20 text-blue-300 border-blue-500/30' },
        'at_sorting_hub': { label: 'সর্টিং হাবে রয়েছে', color: 'bg-blue-500/20 text-blue-300 border-blue-500/30' },
        'received_at_last_mile_hub': { label: 'ডেলিভারি হাবে পৌঁছেছে', color: 'bg-blue-500/20 text-blue-300 border-blue-500/30' },
        'picked': { label: 'পিকআপ সম্পন্ন', color: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30' },
        'pickup_requested': { label: 'পিকআপ অনুরোধ গৃহীত', color: 'bg-amber-500/20 text-amber-300 border-amber-500/30' },
        'assigned_for_pickup': { label: 'পিকআপ রাইডার নির্ধারিত', color: 'bg-amber-500/20 text-amber-300 border-amber-500/30' },
        'pending': { label: 'বুকিং গৃহীত (পেন্ডিং)', color: 'bg-amber-500/20 text-amber-300 border-amber-500/30' },
        'cancelled': { label: 'অর্ডার বাতিল', color: 'bg-rose-500/20 text-rose-300 border-rose-500/30' },
        'return': { label: 'পার্সেল রিটার্ন', color: 'bg-rose-500/20 text-rose-300 border-rose-500/30' },
        'returned': { label: 'পার্সেল রিটার্ন', color: 'bg-rose-500/20 text-rose-300 border-rose-500/30' },
        'delivery_failed': { label: 'ডেলিভারি ব্যর্থ', color: 'bg-rose-500/20 text-rose-300 border-rose-500/30' },
        'pickup_failed': { label: 'পিকআপ ব্যর্থ', color: 'bg-rose-500/20 text-rose-300 border-rose-500/30' },
        'hold': { label: 'হোল্ড করা হয়েছে', color: 'bg-purple-500/20 text-purple-300 border-purple-500/30' },
    };
    const sInfo = statusMap[status] || { label: status.toUpperCase(), color: 'bg-gray-500/20 text-gray-300 border-gray-500/30' };
    statusBadge.className = `px-4 py-2 rounded-xl text-sm font-black flex items-center gap-2 border ${sInfo.color}`;
    statusText.textContent = sInfo.label;

    // 3. Visual Timeline Nodes
    updateTimelineNodes(status);

    // 4. Details Grid
    if (localOrder) {
        document.getElementById('resCustomerName').textContent = localOrder.customer_name || '-';
        document.getElementById('resCustomerPhone').textContent = localOrder.customer_phone || '-';
        document.getElementById('resCustomerAddress').textContent = localOrder.shipping_address || '-';
        document.getElementById('resCodAmount').textContent = '৳' + Number(localOrder.total_amount || 0).toLocaleString();
        document.getElementById('resOrderNumber').textContent = localOrder.order_number || ('#' + localOrder.id);
        document.getElementById('resTrackingCode').textContent = localOrder.courier_tracking_code || '-';
        document.getElementById('resSyncLocalBox').classList.remove('hidden');
    } else {
        document.getElementById('resCustomerName').textContent = data.recipient_name || '-';
        document.getElementById('resCustomerPhone').textContent = data.recipient_phone || '-';
        document.getElementById('resCustomerAddress').textContent = data.recipient_address || '-';
        document.getElementById('resCodAmount').textContent = '৳' + Number(data.cod_amount || 0).toLocaleString();
        document.getElementById('resOrderNumber').textContent = data.invoice || '-';
        document.getElementById('resTrackingCode').textContent = data.tracking_code || '-';
        document.getElementById('resSyncLocalBox').classList.add('hidden');
    }

    const fee = data.delivery_fee || data.delivery_charge || 0;
    document.getElementById('resDeliveryFee').textContent = '৳' + Number(fee).toFixed(2);
    document.getElementById('resPaymentStatus').textContent = (status === 'delivered') ? 'কালেকশন সম্পন্ন (সেটেলমেন্ট পেন্ডিং)' : 'ডেলিভারি সাপেক্ষ';

    // 5. Raw JSON Response Viewer
    document.getElementById('rawJsonResponse').textContent = JSON.stringify(tracking, null, 2);
}

function updateTimelineNodes(status) {
    const activate = (nodeId, iconClass, bgClass) => {
        const n = document.getElementById(nodeId);
        if (!n) return;
        const iconDiv = n.querySelector('div:first-child');
        iconDiv.className = `w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs ${bgClass} text-white shadow-sm ring-4 ring-white`;
    };
    const deactivate = (nodeId) => {
        const n = document.getElementById(nodeId);
        if (!n) return;
        const iconDiv = n.querySelector('div:first-child');
        iconDiv.className = 'w-10 h-10 rounded-full flex items-center justify-center font-bold text-xs bg-gray-200 text-gray-500 ring-4 ring-white';
    };

    // Reset all
    [1, 2, 3, 4, 5].forEach(i => deactivate('stepNode' + i));
    activate('stepNode1', 'fa-receipt', 'bg-emerald-500');

    const pickedSet = ['picked', 'received', 'at_sorting_hub', 'in_transit', 'received_at_last_mile_hub', 'assigned_for_delivery', 'out_for_delivery', 'delivered', 'partial_delivery'];
    const transitSet = ['at_sorting_hub', 'in_transit', 'received_at_last_mile_hub', 'assigned_for_delivery', 'out_for_delivery', 'delivered', 'partial_delivery'];
    const outSet = ['assigned_for_delivery', 'out_for_delivery', 'delivered', 'partial_delivery'];

    if (pickedSet.includes(status)) {
        activate('stepNode2', 'fa-box', 'bg-emerald-500');
    }
    if (transitSet.includes(status)) {
        activate('stepNode3', 'fa-truck-fast', 'bg-emerald-500');
    }
    if (outSet.includes(status)) {
        activate('stepNode4', 'fa-person-biking', 'bg-emerald-500');
    }
    if (status === 'delivered' || status === 'partial_delivery') {
        activate('stepNode5', 'fa-flag-checkered', 'bg-emerald-500');
        document.getElementById('stepNode5Label').textContent = status === 'partial_delivery' ? 'আংশিক ডেলিভারি' : 'সফল ডেলিভারি';
        document.getElementById('stepNode5Desc').textContent = 'গ্রাহকের হাতে পৌঁছেছে';
    } else if (['cancelled', 'return', 'returned', 'delivery_failed', 'pickup_failed'].includes(status)) {
        activate('stepNode5', 'fa-triangle-exclamation', 'bg-rose-500');
        document.getElementById('stepNode5Label').textContent = 'রিটার্ন / বাতিল';
        document.getElementById('stepNode5Desc').textContent = 'পার্সেল ডেলিভারি হয়নি';
    } else {
        document.getElementById('stepNode5Label').textContent = 'চূড়ান্ত ফলাফল';
        document.getElementById('stepNode5Desc').textContent = 'ডেলিভার্ড / ফেরত';
    }
}

async function syncWithLocalDb() {
    if (!activeTrackedLocalOrder || !activeTrackedLocalOrder.id) return;
    try {
        const res = await fetch('api_courier_hub.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'sync_bulk', order_ids: [activeTrackedLocalOrder.id] })
        });
        const d = await res.json();
        if (d.success) {
            alert('✅ অর্ডার #' + activeTrackedLocalOrder.id + ' এর লাইভ স্ট্যাটাস লোকাল ডেটাবেজে সিঙ্ক হয়েছে!');
        } else {
            alert('❌ সিঙ্ক ব্যর্থ: ' + d.message);
        }
    } catch (e) {
        alert('❌ সার্ভার ত্রুটি: ' + e.message);
    }
}
