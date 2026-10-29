/**
 * Meta Ad Account Billing, Threshold & Card Vault Client Engine
 * Strictly < 140 lines (FAANG modular standard).
 */

function openBillingModal(actId, actName, currentDue, currentThreshold, directUrl) {
    const modal = document.getElementById('billingModal');
    if (!modal) return;

    const title = document.getElementById('billingModalTitle');
    const sub = document.getElementById('billingModalSubtitle');
    const directLink = document.getElementById('metaBillingDirectLink');
    const thActInput = document.getElementById('thresholdActIdInput');
    const cardActInput = document.getElementById('cardActIdInput');
    const cardNameInput = document.getElementById('cardActNameInput');
    const thSelect = document.getElementById('thresholdAmountSelect');

    if (title) title.textContent = `বিলিং ও কার্ড ভল্ট: ${actName}`;
    if (sub) sub.textContent = `Ad Account ID: ${actId} • আনবিল্ড ব্যালেন্স: $${Number(currentDue).toFixed(2)}`;
    if (directLink) directLink.href = directUrl;
    if (thActInput) thActInput.value = actId;
    if (cardActInput) cardActInput.value = actId;
    if (cardNameInput) cardNameInput.value = actName;

    if (thSelect) {
        const thVal = String(Math.round(currentThreshold));
        const matched = Array.from(thSelect.options).some(opt => opt.value === thVal);
        if (matched) {
            thSelect.value = thVal;
        } else {
            const opt = document.createElement('option');
            opt.value = thVal;
            opt.textContent = `$${thVal} USD (বর্তমান)`;
            thSelect.appendChild(opt);
            thSelect.value = thVal;
        }
    }

    const cards = window.META_VAULT_CARDS?.[actId] || [];
    renderSavedCardsList(actId, cards);
    modal.classList.remove('hidden');
}

function closeBillingModal() {
    const modal = document.getElementById('billingModal');
    if (modal) modal.classList.add('hidden');
}

function renderSavedCardsList(actId, cards) {
    const section = document.getElementById('savedCardsSection');
    const container = document.getElementById('savedCardsListContainer');
    const badge = document.getElementById('savedCardsCountBadge');
    if (!section || !container) return;

    if (!cards || cards.length === 0) {
        section.classList.add('hidden');
        container.innerHTML = '';
        return;
    }

    section.classList.remove('hidden');
    if (badge) badge.textContent = `${cards.length} টি`;

    let html = '';
    cards.forEach(card => {
        html += `
            <div class="p-3 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold">
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                    <div>
                        <div class="font-bold text-white flex items-center gap-2">
                            <span>${card.card_brand}</span>
                            <span class="font-mono text-emerald-400 font-bold">•••• ${card.last4}</span>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-0.5">
                            <span>হোল্ডার: <b class="text-slate-300">${card.cardholder_name}</b></span>
                            ${card.expiry ? `<span class="ml-2 font-mono">(${card.expiry})</span>` : ''}
                            ${card.issuing_bank ? `<span class="ml-2 text-slate-400">• ${card.issuing_bank}</span>` : ''}
                        </div>
                    </div>
                </div>
                <button type="button" onclick="deleteCardRecord(${card.id}, '${actId}')" 
                        class="p-2 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs transition" title="কার্ড রেকর্ড মুছুন">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>
        `;
    });
    container.innerHTML = html;
}

async function submitThresholdForm(e) {
    e.preventDefault();
    const csrf = document.querySelector('input[name="csrf_token"]')?.value;
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd.entries());
    data.action = 'update_threshold';
    data.csrf_token = csrf;

    try {
        MarketingPortal.toast('থ্রেশহোল্ড আপডেট হচ্ছে...', 'success');
        const res = await fetch('/marketing/api_meta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const json = await res.json();
        if (json.ok) {
            MarketingPortal.toast('✅ বিলিং থ্রেশহোল্ড সফলভাবে আপডেট হয়েছে!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            MarketingPortal.toast(json.error || 'আপডেট করা সম্ভব হয়নি', 'error');
        }
    } catch (err) {
        MarketingPortal.toast('সার্ভার যোগাযোগ ত্রুটি', 'error');
    }
}

async function submitCardForm(e) {
    e.preventDefault();
    const csrf = document.querySelector('input[name="csrf_token"]')?.value;
    const fd = new FormData(e.target);
    const data = Object.fromEntries(fd.entries());
    data.action = 'save_card';
    data.csrf_token = csrf;

    try {
        MarketingPortal.toast('কার্ড ভল্টে সংরক্ষিত হচ্ছে...', 'success');
        const res = await fetch('/marketing/api_meta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const json = await res.json();
        if (json.ok) {
            MarketingPortal.toast('💳 কার্ড রেকর্ড ভল্টে সফলভাবে যোগ হয়েছে!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            MarketingPortal.toast(json.error || 'সংরক্ষণ ব্যর্থ হয়েছে', 'error');
        }
    } catch (err) {
        MarketingPortal.toast('সার্ভার যোগাযোগ ত্রুটি', 'error');
    }
}

async function deleteCardRecord(cardId, actId) {
    if (!confirm('আপনি কি এই কার্ড রেকর্ডটি ভল্ট থেকে মুছে ফেলতে চান?')) return;
    const csrf = document.querySelector('input[name="csrf_token"]')?.value;

    try {
        MarketingPortal.toast('কার্ড মুছে ফেলা হচ্ছে...', 'success');
        const res = await fetch('/marketing/api_meta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'delete_card',
                card_id: cardId,
                csrf_token: csrf
            })
        });
        const json = await res.json();
        if (json.ok) {
            MarketingPortal.toast('কার্ড রেকর্ড সফলভাবে মুছে ফেলা হয়েছে!', 'success');
            setTimeout(() => window.location.reload(), 1000);
        } else {
            MarketingPortal.toast(json.error || 'মুছতে ব্যর্থ হয়েছে', 'error');
        }
    } catch (err) {
        MarketingPortal.toast('সার্ভার যোগাযোগ ত্রুটি', 'error');
    }
}
