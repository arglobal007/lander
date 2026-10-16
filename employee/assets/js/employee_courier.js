/**
 * Employee Personal Courier Desk Client Logic
 * VIP Delivery Attempts (1st, 2nd, 3rd+), Rider Communication, Live Tracking.
 * Strictly < 170 lines (FAANG Modular Rule).
 */

let activeCourierTab = (typeof window.activeCourierTab !== 'undefined' && window.activeCourierTab) ? window.activeCourierTab : 'all';
let currentTrackData = null;

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

async function courierApiPost(action, payload = {}) {
    const r = await fetch('api/courier_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: getCsrfToken(), action, ...payload })
    });
    return await r.json();
}

function showToast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = `fixed bottom-5 right-5 px-4 py-2.5 rounded-xl text-xs font-bold text-white z-50 shadow-lg flex items-center gap-2 transition-all transform duration-300 ${type === 'success' ? 'bg-emerald-600' : 'bg-rose-600'}`;
    t.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i> <span>${msg}</span>`;
    document.body.appendChild(t);
    setTimeout(() => {
        t.style.opacity = '0';
        t.style.transform = 'translateY(10px)';
        setTimeout(() => t.remove(), 300);
    }, 3000);
}

function switchCourierTab(tab) {
    activeCourierTab = tab;
    try {
        const u = new URL(window.location.href);
        u.searchParams.set('tab', tab);
        window.history.replaceState({}, '', u.toString());
    } catch (e) {}

    document.querySelectorAll('.courier-tab-btn').forEach(b => {
        b.className = 'courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 bg-gray-100 hover:bg-gray-200 text-gray-700';
    });
    const activeBtn = document.getElementById(`tabBtn_${tab}`);
    if (activeBtn) {
        const bg = tab === 'delivery_day' ? 'bg-indigo-600' : (tab === 'ready' ? 'bg-purple-700' : (tab === 'transit' ? 'bg-cyan-700' : (tab === 'attempt_2' ? 'bg-amber-600' : (tab === 'attempt_3' ? 'bg-rose-600' : (tab === 'all' ? 'bg-gray-900' : (tab === 'delivered' ? 'bg-emerald-600' : (tab === 'returned' ? 'bg-slate-800' : 'bg-blue-600')))))));
        activeBtn.className = `courier-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 shrink-0 ${bg} text-white shadow-xs`;
    }
    reloadCourierList();
}

function applyCourierSearch() {
    reloadCourierList();
}

async function reloadCourierList() {
    const icon = document.getElementById('courierRefreshIcon');
    if (icon) icon.classList.add('fa-spin');
    const search = document.getElementById('courierSearchInput')?.value?.trim() || '';

    try {
        const d = await courierApiPost('list', { tab: activeCourierTab, search });
        if (d.success) {
            window.parcelsCacheMap = {};
            (d.parcels || []).forEach(p => { window.parcelsCacheMap[p.id] = p; });
            updateCourierKpis(d.summary);
            renderCourierTable(d.parcels);
            renderCourierMobileCards(d.parcels);
        } else {
            showToast(d.message || 'পার্সেল লোড ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        showToast('নেটওয়ার্ক ত্রুটি! আবার চেষ্টা করুন।', 'error');
    } finally {
        if (icon) icon.classList.remove('fa-spin');
    }
}

function updateCourierKpis(s) {
    if (!s) return;
    const setT = (id, val) => { const el = document.getElementById(id); if (el) el.innerText = Number(val || 0).toLocaleString(); };
    ['All:all_count:all_cod', 'Attempt1:attempt_1_count:attempt_1_cod', 'Attempt2:attempt_2_count:attempt_2_cod',
     'Attempt3:attempt_3_count:attempt_3_cod', 'Transit:transit_count:transit_cod', 'Delivered:delivered_count:delivered_cod',
     'Returned:returned_count:returned_cod', 'Ready:ready_count:ready_cod'].forEach(item => {
        const [pfx, cK, codK] = item.split(':');
        setT(`kpi${pfx}Count`, s[cK] ?? (pfx === 'All' ? s.total_count : 0));
        setT(`kpi${pfx}Cod`, s[codK] ?? 0);
    });
    ['ready', 'delivery_day', 'attempt_1', 'attempt_2', 'attempt_3', 'transit', 'delivered', 'returned'].forEach(b => {
        setT(`badge_${b}_cnt`, s[`${b}_count`]);
    });
    setT('badge_all_cnt', s.all_count ?? s.total_count ?? 0);
}

function quickSetAttempt(orderId, attempt, btn) {
    updateParcelAttempt(orderId, attempt, btn);
}

async function updateParcelAttempt(orderId, attempt, elem) {
    try {
        const d = await courierApiPost('update_attempt', { order_id: Number(orderId), attempt: Number(attempt) });
        if (d.success) {
            showToast(d.message || 'অ্যাটেমপ্ট আপডেট হয়েছে', 'success');
            reloadCourierList();
        } else {
            showToast(d.message || 'আপডেট ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        showToast('নেটওয়ার্ক ত্রুটি!', 'error');
    }
}

async function saveRiderPhone(orderId, phone) {
    try {
        const d = await courierApiPost('save_rider', { order_id: Number(orderId), rider_phone: String(phone).trim() });
        showToast(d.success ? 'রাইডারের ফোন সেভ হয়েছে!' : (d.message || 'সেভ ব্যর্থ হয়েছে'), d.success ? 'success' : 'error');
    } catch (e) {
        showToast('নেটওয়ার্ক ত্রুটি!', 'error');
    }
}

async function openLiveTrackingModal(query, provider) {
    const modal = document.getElementById('courierTrackModal');
    const body = document.getElementById('trackModalBody');
    const badge = document.getElementById('trackModalProviderBadge');
    if (!modal || !body) return;
    modal.classList.remove('hidden');
    if (badge) badge.innerText = provider || 'Steadfast';
    body.innerHTML = `<div class="text-center py-8 text-gray-400"><i class="fas fa-spinner fa-spin text-2xl text-blue-600 mb-2 block"></i>লাইভ ট্র্যাকিং লোড হচ্ছে...</div>`;

    try {
        const d = await courierApiPost('track', { query });
        if (d.success && d.order) {
            currentTrackData = d;
            renderTrackModalContent(d);
        } else {
            body.innerHTML = `<div class="text-center py-6 text-rose-500"><i class="fas fa-exclamation-triangle text-2xl mb-2 block"></i>${escapeHtml(d.message || 'তথ্য পাওয়া যায়নি')}</div>`;
        }
    } catch (e) {
        body.innerHTML = `<div class="text-center py-6 text-rose-500">সংযোগ ব্যর্থ হয়েছে।</div>`;
    }
}

function renderTrackModalContent(data) {
    const o = data.order, l = data.live || {};
    const body = document.getElementById('trackModalBody');
    if (!body) return;
    body.innerHTML = `
        <div class="bg-blue-50/70 p-3 rounded-xl border border-blue-200/60 flex items-center justify-between">
            <div>
                <p class="text-[11px] text-blue-700 font-bold">অর্ডার #${escapeHtml(o.order_number)}</p>
                <p class="text-sm font-black text-gray-900 mt-0.5">${escapeHtml(o.customer_name)} (${escapeHtml(o.customer_phone)})</p>
            </div>
            <div class="text-right">
                <span class="px-2 py-0.5 bg-blue-600 text-white rounded-md text-[10px] font-black uppercase">${escapeHtml(l.status || o.courier_status)}</span>
                <p class="text-[10px] text-gray-500 font-mono mt-1">CID: ${escapeHtml(o.consignment_id)}</p>
            </div>
        </div>
        <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 mt-2">
            <p class="font-bold text-gray-700 text-xs mb-1"><i class="fas fa-location-arrow text-blue-500 mr-1"></i> বর্তমান অবস্থান ও হাব:</p>
            <p class="text-gray-900 font-semibold text-xs">${escapeHtml(l.hub || 'ডেলিভারি নেটওয়ার্কে প্রসেসিং হচ্ছে')}</p>
        </div>
        <div class="border border-dashed border-gray-200 rounded-xl p-3 mt-2">
            <p class="text-[11px] text-gray-500 mb-1">কাস্টমার ট্র্যাকিং লিংক:</p>
            <input type="text" readonly value="${escapeHtml(data.public_url || '')}" class="w-full px-2.5 py-1.5 bg-gray-50 border rounded-lg text-xs font-mono text-gray-700 select-all">
        </div>`;
}

function closeCourierTrackModal() {
    document.getElementById('courierTrackModal')?.classList.add('hidden');
    currentTrackData = null;
}

function copyCurrentTrackingLink() {
    if (currentTrackData?.public_url) copyToClipboard(currentTrackData.public_url, document.getElementById('trackModalCopyLinkBtn'));
}

function sendCurrentTrackingWhatsApp() {
    if (!currentTrackData?.order) return;
    const o = currentTrackData.order;
    const phone = String(o.customer_phone || '').replace(/\D+/g, '');
    const waPhone = phone.startsWith('88') ? phone : ('88' + phone);
    sendTrackingWhatsApp(waPhone, o.customer_name, o.order_number, o.consignment_id, currentTrackData.public_url);
}

function sendTrackingWhatsApp(waPhone, name, orderNo, cid, trackUrl) {
    const text = `আসসালামু আলাইকুম ${name},\nকিনতে চাই শপ থেকে আপনার অর্ডার #${orderNo} কুরিয়ারে বুকিং করা হয়েছে।\nট্র্যাকিং কোড: ${cid}\n\nআপনার পার্সেলটির লাইভ অবস্থান দেখতে এই লিংকে ক্লিক করুন:\n${trackUrl}\n\nধন্যবাদ!`;
    window.open(`https://wa.me/${waPhone}?text=${encodeURIComponent(text)}`, '_blank');
}

async function saveParcelNote(orderId, note) {
    try {
        const d = await courierApiPost('save_note', { order_id: Number(orderId), note });
        showToast(d.success ? 'নোট সেভ হয়েছে!' : (d.message || 'নোট সেভ ব্যর্থ হয়েছে'), d.success ? 'success' : 'error');
    } catch (e) {
        showToast('নেটওয়ার্ক ত্রুটি!', 'error');
    }
}

function escapeHtml(s) {
    return s ? String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') : '';
}

function escapeJs(s) {
    return s ? String(s).replace(/'/g, "\\'").replace(/"/g, '\\"') : '';
}

