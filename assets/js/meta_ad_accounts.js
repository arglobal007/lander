/**
 * Meta Ad Accounts & Direct Boost Client Engine
 * Strictly < 220 lines (FAANG standard).
 */

function openDirectBoostModal(defaultActId) {
    const modal = document.getElementById('directBoostModal');
    if (!modal) return;
    modal.classList.remove('hidden');
    if (defaultActId) {
        const sel = document.getElementById('boostAdAccountSelect');
        if (sel) sel.value = defaultActId;
    }
}

function closeDirectBoostModal() {
    const modal = document.getElementById('directBoostModal');
    if (modal) modal.classList.add('hidden');
}

function closeCampaignsModal() {
    const modal = document.getElementById('campaignsModal');
    if (modal) modal.classList.add('hidden');
}

async function loadAccountCampaigns(actId, actName) {
    const modal = document.getElementById('campaignsModal');
    const title = document.getElementById('campaignsModalTitle');
    const sub = document.getElementById('campaignsModalSubtitle');
    const container = document.getElementById('campaignsListContainer');

    if (!modal || !container) return;
    title.textContent = `ক্যাম্পেইন তালিকা: ${actName}`;
    sub.textContent = `Ad Account ID: ${actId}`;
    container.innerHTML = '<div class="text-center py-10 text-slate-400 text-xs"><i class="fa-solid fa-spinner fa-spin text-lg text-orange-500 mb-2 block"></i>লাইভ ক্যাম্পেইন ফেচ হচ্ছে...</div>';
    modal.classList.remove('hidden');

    try {
        const res = await fetch(`/marketing/api_meta.php?action=get_campaigns&ad_account_id=${encodeURIComponent(actId)}`);
        const json = await res.json();

        if (!json.ok) {
            container.innerHTML = `<div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-xs">${json.error || 'ক্যাম্পেইন লোড করা সম্ভব হয়নি'}</div>`;
            return;
        }

        const campaigns = json.campaigns || [];
        if (campaigns.length === 0) {
            container.innerHTML = '<div class="text-center py-10 text-slate-500 text-xs">এই অ্যাকাউন্টে কোনো ক্যাম্পেইন পাওয়া যায়নি।</div>';
            return;
        }

        let html = '';
        campaigns.forEach(c => {
            const isActive = c.status === 'ACTIVE';
            const statusClass = isActive ? 'bg-emerald-500/15 text-emerald-400 border-emerald-500/30' : 'bg-slate-800 text-slate-400 border-slate-700';
            const nextStatus = isActive ? 'PAUSED' : 'ACTIVE';
            const btnColor = isActive ? 'bg-amber-600 hover:bg-amber-500' : 'bg-emerald-600 hover:bg-emerald-500';
            const btnText = isActive ? '<i class="fa-solid fa-pause"></i> পজ করুন' : '<i class="fa-solid fa-play"></i> চালু করুন';

            html += `
                <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800 flex items-center justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-white text-xs truncate">${c.name}</span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-bold border ${statusClass}">${c.status}</span>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-2">
                            <span>অবজেক্টিভ: <b class="text-slate-300 font-mono">${c.objective}</b></span>
                            ${c.daily_budget ? `<span>বাজেট: <b class="text-orange-400">$${c.daily_budget}/দিন</b></span>` : ''}
                        </div>
                    </div>
                    <button type="button" onclick="toggleCampaign('${c.id}', '${nextStatus}')" 
                            class="px-3 py-1.5 rounded-lg text-white text-xs font-bold transition flex items-center gap-1 ${btnColor}">
                        ${btnText}
                    </button>
                </div>
            `;
        });
        container.innerHTML = html;
    } catch (e) {
        container.innerHTML = '<div class="p-4 text-center text-rose-400 text-xs">কানেকশন এরর। আবার চেষ্টা করুন।</div>';
    }
}

async function toggleCampaign(campId, newStatus) {
    const csrf = document.querySelector('input[name="csrf_token"]')?.value;
    try {
        MarketingPortal.toast('স্ট্যাটাস আপডেট হচ্ছে...', 'success');
        const res = await fetch('/marketing/api_meta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'toggle_campaign',
                campaign_id: campId,
                status: newStatus,
                csrf_token: csrf
            })
        });
        const json = await res.json();
        if (json.ok) {
            MarketingPortal.toast(`ক্যাম্পেইন ${newStatus === 'ACTIVE' ? 'চালু' : 'পজ'} করা হয়েছে!`, 'success');
            // Refresh
            const sub = document.getElementById('campaignsModalSubtitle')?.textContent;
            const actMatch = sub?.match(/act_\d+/);
            if (actMatch) loadAccountCampaigns(actMatch[0], 'অ্যাকাউন্ট');
        } else {
            MarketingPortal.toast(json.error || 'আপডেট করা যায়নি', 'error');
        }
    } catch (e) {
        MarketingPortal.toast('সার্ভার ত্রুটি', 'error');
    }
}

async function loadPagePostsForBoost(pageId) {
    const postSelect = document.getElementById('boostPostSelect');
    if (!postSelect) return;
    if (!pageId) {
        postSelect.classList.add('hidden');
        return;
    }

    try {
        postSelect.innerHTML = '<option value="">পোস্ট ফেচ হচ্ছে...</option>';
        postSelect.classList.remove('hidden');

        const res = await fetch(`/marketing/api_meta.php?action=get_page_posts&page_id=${encodeURIComponent(pageId)}`);
        const json = await res.json();

        if (json.ok && Array.isArray(json.posts) && json.posts.length > 0) {
            let opts = '<option value="">-- পেজের পোস্ট সিলেক্ট করুন --</option>';
            json.posts.forEach(p => {
                opts += `<option value="${p.id}">${p.message}</option>`;
            });
            postSelect.innerHTML = opts;
        } else {
            postSelect.innerHTML = '<option value="">সরাসরি নিচের বক্সে পোস্ট আইডি লিখুন</option>';
        }
    } catch (e) {
        postSelect.classList.add('hidden');
    }
}

async function submitDirectBoost(e) {
    e.preventDefault();
    const btn = document.getElementById('boostSubmitBtn');
    const form = e.target;
    const fd = new FormData(form);
    const data = Object.fromEntries(fd.entries());
    data.action = 'launch_boost';

    if (!data.postId) {
        MarketingPortal.toast('অনুগ্রহ করে পোস্ট আইডি দিন', 'error');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>মেটা এপিআই-তে তৈরি হচ্ছে...</span>';

    try {
        const res = await fetch('/marketing/api_meta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });
        const json = await res.json();

        if (json.ok) {
            MarketingPortal.toast('🚀 অভিনন্দন! বুস্ট ক্যাম্পেইন সফলভাবে চালু হয়েছে!', 'success');
            closeDirectBoostModal();
            setTimeout(() => window.location.reload(), 1200);
        } else {
            MarketingPortal.toast(json.error || 'বুস্ট চালু করা যায়নি', 'error');
        }
    } catch (err) {
        MarketingPortal.toast('নেটওয়ার্ক সংযোগ ত্রুটি', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> <span>লাইভ বুস্ট চালু করুন</span>';
    }
}
