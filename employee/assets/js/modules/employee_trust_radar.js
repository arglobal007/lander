/**
 * employee_trust_radar.js - Real-Time Courier Trust Score Client Engine
 * Strictly Rule 3 Compliant (< 120 lines, Global Rule 3).
 */

function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function handleTrustSearch(e) {
    e.preventDefault();
    const phone = document.getElementById('trustPhoneInput')?.value?.trim();
    if (!phone) return;

    const btn = document.getElementById('trustSubmitBtn');
    const box = document.getElementById('trustResultBox');
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>যাচাই হচ্ছে...</span>';

    fetch('ajax_check_trust.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: new URLSearchParams({
            csrf_token: getCsrf(),
            phone: phone,
            refresh: '1'
        })
    })
    .then(async r => {
        const text = await r.text();
        try {
            return JSON.parse(text);
        } catch (jsonErr) {
            console.error('[employee_trust_radar] ajax_check_trust.php invalid JSON:', text, jsonErr);
            throw new Error('সার্ভার থেকে সঠিক তথ্য আসেনি (' + r.status + ')');
        }
    })
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        if (data.success && data.trust) {
            renderTrustResult(phone, data.trust);
        } else {
            console.error('[employee_trust_radar] Request failed:', data);
            alert(data.message || 'স্কোর পেতে ব্যর্থ হয়েছে');
        }
    })
    .catch((err) => {
        console.error('[employee_trust_radar Network Error]', err);
        btn.disabled = false;
        btn.innerHTML = origHtml;
        alert(err.message || 'নেটওয়ার্ক সমস্যা! আবার চেষ্টা করুন।');
    });
}

function renderTrustResult(phone, t) {
    const box = document.getElementById('trustResultBox');
    const total = Number(t.total || 0);
    const delivered = Number(t.delivered || 0);
    const cancelled = Number(t.cancelled || 0);
    const rate = t.rate || '0%';
    const badge = (t.badge || 'new').toLowerCase();
    const guide = t.guide || 'তথ্য বিশ্লেষণ সম্পন্ন';

    let badgeStyle = 'bg-gray-100 text-gray-800 border-gray-300';
    let badgeText = 'নতুন কাস্টমার (New)';
    let cardBg = 'border-gray-200';

    if (badge === 'vip' || badge === 'safe' || badge === 'green') {
        badgeStyle = 'bg-emerald-100 text-emerald-800 border-emerald-300';
        badgeText = '🟢 বিশ্বস্ত ক্রেতা (VIP)';
        cardBg = 'border-emerald-200';
    } else if (badge === 'medium' || badge === 'moderate') {
        badgeStyle = 'bg-amber-100 text-amber-800 border-amber-300';
        badgeText = '🟡 মাঝারি ঝুঁকি (Moderate)';
        cardBg = 'border-amber-200';
    } else if (badge === 'high_risk' || badge === 'danger' || badge === 'red') {
        badgeStyle = 'bg-rose-100 text-rose-800 border-rose-300';
        badgeText = '🔴 উচ্চ ঝুঁকি (High Return Risk)';
        cardBg = 'border-rose-200';
    }

    box.innerHTML = `
        <div class="bg-white rounded-3xl p-6 border-2 ${cardBg} shadow-md space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-gray-100">
                <div>
                    <span class="text-xs text-gray-400 font-mono">ফোন নম্বর:</span>
                    <h3 class="text-xl font-black text-gray-900 font-mono">${phone}</h3>
                </div>
                <span class="px-3.5 py-1.5 rounded-full text-xs font-black border ${badgeStyle} self-start sm:self-auto">
                    ${badgeText}
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="p-3.5 bg-gray-50 rounded-2xl text-center border border-gray-100">
                    <span class="text-2xl font-black text-indigo-600 font-mono">${rate}</span>
                    <p class="text-[10px] text-gray-500 font-bold uppercase mt-0.5">ডেলিভারি সাকসেস রেট</p>
                </div>
                <div class="p-3.5 bg-gray-50 rounded-2xl text-center border border-gray-100">
                    <span class="text-2xl font-black text-gray-900 font-mono">${total}</span>
                    <p class="text-[10px] text-gray-500 font-bold uppercase mt-0.5">মোট পার্সেল রেকর্ড</p>
                </div>
                <div class="p-3.5 bg-emerald-50 rounded-2xl text-center border border-emerald-100">
                    <span class="text-2xl font-black text-emerald-600 font-mono">${delivered}</span>
                    <p class="text-[10px] text-emerald-800 font-bold uppercase mt-0.5">সফল ডেলিভারি</p>
                </div>
                <div class="p-3.5 bg-rose-50 rounded-2xl text-center border border-rose-100">
                    <span class="text-2xl font-black text-rose-600 font-mono">${cancelled}</span>
                    <p class="text-[10px] text-rose-800 font-bold uppercase mt-0.5">রিটার্ন / ক্যানসেল</p>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3">
                <i class="fas fa-lightbulb text-amber-500 text-lg mt-0.5 shrink-0"></i>
                <div>
                    <p class="text-xs font-bold text-gray-900">ফ্রড প্রতিরোধ পরামর্শ:</p>
                    <p class="text-xs text-gray-600 mt-0.5">${guide}</p>
                </div>
            </div>
        </div>
    `;
    box.classList.remove('hidden');
}
