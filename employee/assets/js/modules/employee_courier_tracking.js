/**
 * Employee Courier Tracking & WhatsApp Modal Sub-Module
 * FAANG Modular Architecture - Safe Buffer 70-120 Lines
 */

window.currentTrackData = window.currentTrackData || null;
window.escapeHtml = window.escapeHtml || (s => s ? String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;') : '');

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
            // If rider phone returned and row exists, reflect in row
            if (d.order.id && d.order.rider_phone) {
                const deskInp = document.getElementById(`rider_phone_${d.order.id}`);
                if (deskInp && !deskInp.value) deskInp.value = d.order.rider_phone;
                const mobInp = document.getElementById(`mob_rider_phone_${d.order.id}`);
                if (mobInp && !mobInp.value) mobInp.value = d.order.rider_phone;
            }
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
        ${(o.rider_phone || o.rider_name) ? `
        <div class="bg-indigo-50/80 p-3 rounded-xl border border-indigo-200/60 mt-2 flex items-center justify-between">
            <div>
                <p class="text-[11px] text-indigo-700 font-bold"><i class="fas fa-motorcycle mr-1 text-indigo-500"></i> ডেলিভারি রাইডার</p>
                <p class="text-xs font-black text-gray-900 mt-0.5">${escapeHtml(o.rider_name || 'অ্যাসাইনড রাইডার')}</p>
                ${o.rider_phone ? `<p class="text-[11px] text-indigo-600 font-mono font-bold">${escapeHtml(o.rider_phone)}</p>` : ''}
            </div>
            ${o.rider_phone ? `
            <div class="flex items-center gap-1.5">
                <a href="tel:${escapeHtml(o.rider_phone)}" class="px-2.5 py-1 bg-indigo-600 text-white text-xs font-bold rounded-lg shadow-2xs hover:bg-indigo-700"><i class="fas fa-phone-alt mr-1"></i>কল</a>
                <a href="https://wa.me/88${escapeHtml(String(o.rider_phone).replace(/\D+/g, ''))}?text=${encodeURIComponent('আসসালামু আলাইকুম রাইডার ভাই, পার্সেল #' + (o.order_number || '') + ' নিয়ে কথা ছিল।')}" target="_blank" class="px-2.5 py-1 bg-emerald-600 text-white text-xs font-bold rounded-lg shadow-2xs hover:bg-emerald-700"><i class="fab fa-whatsapp mr-1"></i>চ্যাট</a>
            </div>` : ''}
        </div>` : ''}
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
    if (currentTrackData?.public_url && typeof copyToClipboard === 'function') {
        copyToClipboard(currentTrackData.public_url, document.getElementById('trackModalCopyLinkBtn'));
    }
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
