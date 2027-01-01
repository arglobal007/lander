/**
 * Employee Personal Courier Desk Client Logic
 * VIP Delivery Attempts (1st, 2nd, 3rd+), Rider Communication, Live Tracking.
 * Strictly < 170 lines (FAANG Modular Rule).
 */

let activeCourierTab = (typeof window.activeCourierTab !== 'undefined' && window.activeCourierTab) ? window.activeCourierTab : 'all';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

async function courierApiPost(action, payload = {}) {
    const r = await fetch('api/courier_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ csrf_token: getCsrfToken(), action, ...payload })
    });
    const text = await r.text();
    try {
        return JSON.parse(text);
    } catch (err) {
        console.error('[courierApiPost] Invalid JSON response:', text, err);
        throw new Error('সার্ভার থেকে ত্রুটিপূর্ণ উত্তর এসেছে (' + r.status + ')');
    }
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
        const bg = tab === 'delivery_day' ? 'bg-indigo-600' : (tab === 'ready' ? 'bg-purple-600' : (tab === 'transit' ? 'bg-cyan-600' : (tab === 'attempt_2' ? 'bg-amber-600' : (tab === 'attempt_3' ? 'bg-rose-600' : (tab === 'all' ? 'bg-orange-600' : (tab === 'delivered' ? 'bg-emerald-600' : (tab === 'returned' ? 'bg-red-600' : 'bg-blue-600')))))));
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
            if (typeof renderCourierCrossTenantBanner === 'function') {
                renderCourierCrossTenantBanner(d.cross_tenant);
            }
            renderCourierTable(d.parcels);
            renderCourierMobileCards(d.parcels);
        } else {
            console.error('[reloadCourierList] Server error:', d);
            showToast(d.message || 'পার্সেল লোড ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        console.error('[reloadCourierList Network Error]', e);
        showToast(e.message || 'নেটওয়ার্ক ত্রুটি! আবার চেষ্টা করুন।', 'error');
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
            console.error('[updateParcelAttempt] Rejected:', d);
            showToast(d.message || 'আপডেট ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        console.error('[updateParcelAttempt Error]', e);
        showToast(e.message || 'নেটওয়ার্ক ত্রুটি!', 'error');
    }
}

async function saveRiderPhone(orderId, phone) {
    try {
        const d = await courierApiPost('save_rider', { order_id: Number(orderId), rider_phone: String(phone).trim() });
        if (d.success) {
            showToast(d.message || 'রাইডারের ফোন সেভ হয়েছে!', 'success');
        } else {
            console.error('[saveRiderPhone] Rejected:', d);
            showToast(d.message || 'সেভ ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        console.error('[saveRiderPhone Error]', e);
        showToast(e.message || 'নেটওয়ার্ক ত্রুটি!', 'error');
    }
}

// Live tracking & WhatsApp logic extracted to modules/employee_courier_tracking.js

// Tracking modal & WhatsApp functions modularized in modules/employee_courier_tracking.js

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

async function syncAllCourierParcels() {
    const btn = document.getElementById('btnCourierSyncAll');
    const icon = document.getElementById('syncAllIcon');
    if (btn) btn.disabled = true;
    if (icon) icon.className = 'fas fa-spinner fa-spin text-[11px]';

    showToast('কুরিয়ার থেকে লাইভ আপডেট সিঙ্ক হচ্ছে...', 'success');

    try {
        const d = await courierApiPost('sync_all', { tab: activeCourierTab });
        if (d.success) {
            showToast(d.message || 'কুরিয়ার স্ট্যাটাস সিঙ্ক সম্পন্ন হয়েছে!', 'success');
            if (d.summary) updateCourierKpis(d.summary);
            if (d.parcels) {
                window.parcelsCacheMap = {};
                d.parcels.forEach(p => { window.parcelsCacheMap[p.id] = p; });
                renderCourierTable(d.parcels);
                renderCourierMobileCards(d.parcels);
            }
        } else {
            showToast(d.message || 'সিঙ্ক ব্যর্থ হয়েছে', 'error');
        }
    } catch (e) {
        showToast('নেটওয়ার্ক ত্রুটি! আবার চেষ্টা করুন।', 'error');
    } finally {
        if (btn) btn.disabled = false;
        if (icon) icon.className = 'fas fa-bolt text-[11px]';
    }
}
window.switchCourierTab = switchCourierTab;
if (window.__pendingCourierTab) {
    const _pt = window.__pendingCourierTab;
    window.__pendingCourierTab = null;
    switchCourierTab(_pt);
}
