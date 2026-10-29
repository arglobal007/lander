/**
 * Khajurabazar Growth Suite - Frontend Engine
 * Handles UTM builder, Ad Spend modal, Toasts, Clipboard & Dynamic Filters
 * Strictly < 240 lines (Rule 3 safe buffer ~185 lines).
 * @version 3.384.0
 */

const MarketingPortal = {
    init() {
        this.setupMobileMenu();
        this.setupUtmBuilder();
    },

    setupMobileMenu() {
        const btn = document.getElementById('mobileMenuBtn'), sidebar = document.getElementById('sidebarNav'), backdrop = document.getElementById('mobileBackdrop');
        if (!btn || !sidebar || !backdrop) return;
        const toggle = () => { sidebar.classList.toggle('-translate-x-full'); backdrop.classList.toggle('hidden'); };
        btn.addEventListener('click', toggle);
        backdrop.addEventListener('click', toggle);
    },

    toast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const el = document.createElement('div'), isSuccess = type === 'success';
        el.className = `px-4 py-3 rounded-xl text-xs font-bold text-white shadow-xl transition transform duration-300 pointer-events-auto flex items-center gap-2 ${isSuccess ? 'bg-emerald-600 border border-emerald-500' : 'bg-rose-600 border border-rose-500'}`;
        el.innerHTML = `<i class="fa-solid ${isSuccess ? 'fa-circle-check' : 'fa-circle-exclamation'}"></i> <span>${message}</span>`;
        container.appendChild(el);
        setTimeout(() => { el.style.opacity = '0'; el.style.transform = 'translateY(10px)'; setTimeout(() => el.remove(), 300); }, 3000);
    },

    copy(text, label = 'লিঙ্ক') {
        if (!text) return;
        navigator.clipboard.writeText(text).then(() => {
            this.toast(`${label} সফলভাবে ক্লিপবোর্ডে কপি হয়েছে!`, 'success');
        }).catch(() => {
            const ta = document.createElement('textarea'); ta.value = text;
            document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
            this.toast(`${label} কপি হয়েছে!`, 'success');
        });
    },

    setDateRange(preset) {
        const today = new Date(), formatDate = (d) => d.toISOString().split('T')[0];
        let from = formatDate(today), to = formatDate(today);

        if (preset === 'yesterday') {
            const y = new Date(); y.setDate(today.getDate() - 1); from = formatDate(y); to = formatDate(y);
        } else if (preset === '7days') {
            const d7 = new Date(); d7.setDate(today.getDate() - 7); from = formatDate(d7);
        } else if (preset === '30days') {
            const d30 = new Date(); d30.setDate(today.getDate() - 30); from = formatDate(d30);
        } else if (preset === 'this_month') {
            from = formatDate(new Date(today.getFullYear(), today.getMonth(), 1));
        }

        const url = new URL(window.location.href);
        url.searchParams.set('from', from); url.searchParams.set('to', to);
        window.location.href = url.toString();
    },

    setupUtmBuilder() {
        const form = document.getElementById('utmBuilderForm');
        if (!form) return;
        form.querySelectorAll('input, select').forEach(inp => {
            inp.addEventListener('input', () => this.updateUtmPreview());
            inp.addEventListener('change', () => this.updateUtmPreview());
        });
        this.updateUtmPreview();
    },

    updateUtmPreview() {
        const baseSelect = document.getElementById('utmTargetUrl'), previewEl = document.getElementById('utmFullPreview');
        if (!baseSelect || !previewEl) return;
        const source = document.getElementById('utmSource')?.value.trim(), medium = document.getElementById('utmMedium')?.value.trim();
        const campaign = document.getElementById('utmCampaign')?.value.trim(), content = document.getElementById('utmContent')?.value.trim();

        let base = baseSelect.value || window.location.origin;
        if (!base.startsWith('http')) base = window.location.origin + '/' + base.replace(/^\/+/, '');

        try {
            const url = new URL(base);
            if (source) url.searchParams.set('utm_source', source);
            if (medium) url.searchParams.set('utm_medium', medium);
            if (campaign) url.searchParams.set('utm_campaign', campaign);
            if (content) url.searchParams.set('utm_content', content);
            previewEl.value = url.toString();
        } catch (e) {
            previewEl.value = base;
        }
    },

    applyPlatformPreset(platform) {
        const sourceInput = document.getElementById('utmSource'), mediumInput = document.getElementById('utmMedium');
        if (!sourceInput || !mediumInput) return;

        const presets = {
            fb_feed: { source: 'facebook', medium: 'cpc' }, fb_story: { source: 'facebook', medium: 'story_ad' },
            ig_reels: { source: 'instagram', medium: 'reels' }, tiktok: { source: 'tiktok', medium: 'spark_ad' },
            google_search: { source: 'google', medium: 'cpc' }, yt_shorts: { source: 'youtube', medium: 'shorts' },
            whatsapp: { source: 'whatsapp', medium: 'broadcast' }, sms: { source: 'sms', medium: 'blast' }
        };

        if (presets[platform]) {
            sourceInput.value = presets[platform].source;
            mediumInput.value = presets[platform].medium;
            this.updateUtmPreview();
            this.toast(`Preset applied: ${presets[platform].source} / ${presets[platform].medium}`);
        }
    },

    async saveUtmLink() {
        const previewEl = document.getElementById('utmFullPreview'), campaignInput = document.getElementById('utmCampaign');
        const targetSelect = document.getElementById('utmTargetUrl'), sourceInput = document.getElementById('utmSource');
        const mediumInput = document.getElementById('utmMedium'), csrf = document.getElementById('marketingCsrfToken')?.value;

        if (!previewEl || !campaignInput || !campaignInput.value.trim()) {
            return this.toast('অনুগ্রহ করে ক্যাম্পেইনের নাম লিখুন', 'error');
        }

        try {
            const payload = {
                action: 'save_utm', csrf_token: csrf, campaign_name: campaignInput.value.trim(),
                target_url: targetSelect ? targetSelect.value : '', utm_source: sourceInput ? sourceInput.value : '',
                utm_medium: mediumInput ? mediumInput.value : '', utm_campaign: campaignInput.value.trim(), full_utm_url: previewEl.value
            };
            const res = await fetch('/marketing/api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
            const data = await res.json();
            if (data.success) {
                this.toast('UTM ক্যাম্পেইন সফলভাবে সেভ হয়েছে!', 'success');
                setTimeout(() => window.location.reload(), 1000);
            } else {
                this.toast(data.message || 'সেভ করা সম্ভব হয়নি', 'error');
            }
        } catch (e) {
            this.toast('নেটওয়ার্ক ত্রুটি। আবার চেষ্টা করুন।', 'error');
        }
    },

    openSpendModal() { document.getElementById('spendModal')?.classList.remove('hidden'); },
    closeSpendModal() { document.getElementById('spendModal')?.classList.add('hidden'); },

    async submitSpendForm(e) {
        e.preventDefault();
        const obj = Object.fromEntries(new FormData(e.target).entries());
        obj.action = 'save_spend';

        try {
            const res = await fetch('/marketing/api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(obj) });
            const data = await res.json();
            if (data.success) {
                this.toast('বিজ্ঞাপন খরচ সফলভাবে সেভ হয়েছে!', 'success');
                this.closeSpendModal();
                setTimeout(() => window.location.reload(), 800);
            } else {
                this.toast(data.message || 'সংরক্ষণ ব্যর্থ হয়েছে', 'error');
            }
        } catch (err) {
            this.toast('রিকোয়েস্ট পাঠানো যায়নি', 'error');
        }
    }
};

document.addEventListener('DOMContentLoaded', () => MarketingPortal.init());
