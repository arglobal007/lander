/**
 * TikTok Marketing Hub Frontend Controller
 * FAANG Modular Architecture - khajurabazar.store
 */
const TikTokManager = {
    csrfToken: '',

    init() {
        const el = document.getElementById('tiktok-csrf-token');
        if (el) this.csrfToken = el.value;
    },

    openBoostModal() {
        const m = document.getElementById('tiktokBoostModal');
        if (m) m.classList.remove('hidden');
    },

    closeBoostModal() {
        const m = document.getElementById('tiktokBoostModal');
        if (m) m.classList.add('hidden');
    },

    async toggleCampaign(newStatus) {
        const btn = document.getElementById('btn-toggle-campaign');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেসিং...';
        }

        try {
            const res = await fetch('/marketing/api_tiktok.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'toggle_campaign',
                    status: newStatus,
                    csrf_token: this.csrfToken
                })
            });

            const data = await res.json();
            if (data.ok) {
                location.reload();
            } else {
                alert('ত্রুটি: ' + (data.error || 'স্ট্যাটাস পরিবর্তন করা সম্ভব হয়নি।'));
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            }
        } catch (e) {
            alert('নেটওয়ার্ক এরর: ' + e.message);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    },

    async submitBoost(event) {
        event.preventDefault();
        const btn = document.getElementById('btn-submit-boost');
        const origText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> বুস্ট সক্রিয় হচ্ছে...';
        }

        const payload = {
            action: 'launch_boost',
            campaignName: document.getElementById('tt-campaign-name').value,
            videoUrl: document.getElementById('tt-video-url').value,
            dailyBudget: parseFloat(document.getElementById('tt-daily-budget').value) || 10,
            targetAudience: document.getElementById('tt-target-audience').value,
            csrf_token: this.csrfToken
        };

        try {
            const res = await fetch('/marketing/api_tiktok.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            if (data.ok) {
                alert('🎉 ' + data.message);
                location.reload();
            } else {
                alert('ত্রুটি: ' + (data.error || 'বুস্ট শুরু করতে ব্যর্থ হয়েছে।'));
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origText;
                }
            }
        } catch (e) {
            alert('নেটওয়ার্ক এরর: ' + e.message);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        }
    },

    openAccountSettingsModal() {
        const m = document.getElementById('tiktokAccountModal');
        if (m) m.classList.remove('hidden');
    },

    closeAccountSettingsModal() {
        const m = document.getElementById('tiktokAccountModal');
        if (m) m.classList.add('hidden');
    },

    async submitAccountSettings(event) {
        event.preventDefault();
        const btn = document.getElementById('btn-save-account');
        const origText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> সেভ হচ্ছে...';
        }

        const payload = {
            action: 'save_account_settings',
            advertiserName: document.getElementById('cfg-adv-name').value,
            advertiserId: document.getElementById('cfg-adv-id').value,
            pixelId: document.getElementById('cfg-pixel-id').value,
            cardLast4: document.getElementById('cfg-card-last4').value,
            csrf_token: this.csrfToken
        };

        try {
            const res = await fetch('/marketing/api_tiktok.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            if (data.ok) {
                alert('🎉 ' + data.message);
                location.reload();
            } else {
                alert('ত্রুটি: ' + (data.error || 'সেভ করতে ব্যর্থ হয়েছে।'));
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origText;
                }
            }
        } catch (e) {
            alert('নেটওয়ার্ক এরর: ' + e.message);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origText;
            }
        }
    },

    copyAdScript() {
        const text = `বাচ্চার মাথার আকৃতি কি দিন দিন চ্যাপ্টা বা অসমান হয়ে যাচ্ছে? এই ভুলটি একদম করবেন না!\nসাধারণ বালিশে নবজাতকের নরম মাথা সহজে শেপ হারাতে পারে, যা পরবর্তীতে ঠিক করা অসম্ভব হয়ে পড়ে।\nএর প্রাকৃতিক ও নিরাপদ সমাধান—১০০% আসল সরিষার দানা দিয়ে তৈরি এই হেড গার্ড নিউবর্ন পিলো।\nআজকের অর্ডারে পাচ্ছেন সারা দেশে ক্যাশ অন ডেলিভারি সুবিধা (মাত্র ৬৯০ টাকা)! কোনো অগ্রিম টাকা লাগবে না—নিচের 'Order Now' বাটনে ক্লিক করে এখনই অর্ডার করুন!`;
        navigator.clipboard.writeText(text).then(() => {
            alert('✅ ৩-সেকেন্ড হুক অ্যাড স্ক্রিপ্ট ক্লিপবোর্ডে কপি করা হয়েছে!');
        }).catch(() => {
            prompt('স্ক্রিপ্টটি কপি করুন:', text);
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    TikTokManager.init();
});
