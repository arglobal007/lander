/**
 * Sector 2: Courier Live Tracking Radar Client Script
 * Strictly < 200 lines. Complies with 200-300 lines limit.
 */

let activeTrackedLocalOrder = null;

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const cid = params.get('cid');
    if (cid) {
        const input = document.getElementById('trackQuery');
        if (input) {
            input.value = cid;
            document.getElementById('trackingSearchForm')?.dispatchEvent(new Event('submit'));
        }
    }
});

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
        alert('❌ ' + err.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = origHtml;
    }
}

function renderTrackingReport(tracking, localOrder) {
    activeTrackedLocalOrder = localOrder;
    const data = tracking.data || {};
    const prov = tracking.provider || 'Courier';
    const status = (tracking.status || '').toLowerCase();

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
        'in_transit': { label: 'হাবে ট্রানজিটে রয়েছে', color: 'bg-blue-500/20 text-blue-300 border-blue-500/30' },
        'pending': { label: 'বুকিং গৃহীত (পেন্ডিং)', color: 'bg-amber-500/20 text-amber-300 border-amber-500/30' },
        'cancelled': { label: 'অর্ডার বাতিল', color: 'bg-rose-500/20 text-rose-300 border-rose-500/30' },
        'return': { label: 'পার্সেল রিটার্ন', color: 'bg-rose-500/20 text-rose-300 border-rose-500/30' },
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

    if (['picked', 'received', 'in_transit', 'out_for_delivery', 'delivered'].includes(status)) {
        activate('stepNode2', 'fa-box', 'bg-emerald-500');
    }
    if (['in_transit', 'out_for_delivery', 'delivered'].includes(status)) {
        activate('stepNode3', 'fa-truck-fast', 'bg-emerald-500');
    }
    if (['out_for_delivery', 'delivered'].includes(status)) {
        activate('stepNode4', 'fa-person-biking', 'bg-emerald-500');
    }
    if (status === 'delivered') {
        activate('stepNode5', 'fa-flag-checkered', 'bg-emerald-500');
        document.getElementById('stepNode5Label').textContent = 'সফল ডেলিভারি';
    } else if (['cancelled', 'return'].includes(status)) {
        activate('stepNode5', 'fa-triangle-exclamation', 'bg-rose-500');
        document.getElementById('stepNode5Label').textContent = 'রিটার্ন / বাতিল';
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
