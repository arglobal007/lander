/**
 * Admin Tracking Profile Editor JS Engine
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 300 lines (FAANG Modular Rule 3)
 * @version 2.3.0
 */

(function () {
    'use strict';

    const cfg = window.TRACKING_EDITOR_CONFIG || { profileId: null, csrfToken: '', saveUrl: 'ajax_save_profile.php' };

    function showToast(message, type = 'success') {
        let toastContainer = document.getElementById('trackingToastContainer');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'trackingToastContainer';
            toastContainer.className = 'fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm';
            document.body.appendChild(toastContainer);
        }

        const toast = document.createElement('div');
        const isSuccess = type === 'success';
        toast.className = `flex items-center gap-2.5 px-4 py-3 rounded-xl text-xs font-bold shadow-lg transition-all transform duration-300 translate-y-2 opacity-0 ${
            isSuccess ? 'bg-emerald-800 text-white border border-emerald-700' : 'bg-rose-800 text-white border border-rose-700'
        }`;
        toast.innerHTML = `<i class="fa-solid ${isSuccess ? 'fa-circle-check text-emerald-300' : 'fa-circle-exclamation text-rose-300'} text-sm"></i><span>${message}</span>`;
        toastContainer.appendChild(toast);

        requestAnimationFrame(() => toast.classList.remove('translate-y-2', 'opacity-0'));
        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-y-2');
            setTimeout(() => toast.remove(), 300);
        }, 3200);
    }

    function togglePlatform(platform) {
        const checkbox = document.getElementById(`toggle-${platform}`);
        const card = document.getElementById(`card-${platform}`);
        const body = document.getElementById(`body-${platform}`);
        const statusBadge = document.getElementById(`status-${platform}`);
        if (!checkbox || !card || !statusBadge) return;

        const isChecked = checkbox.checked;
        if (body) body.classList.toggle('hidden', !isChecked);

        const styles = {
            meta: { border: 'border-blue-400', ring: 'ring-blue-500/10', activeBadge: 'bg-blue-100 text-blue-700' },
            google: { border: 'border-emerald-400', ring: 'ring-emerald-500/10', activeBadge: 'bg-emerald-100 text-emerald-700' },
            tiktok: { border: 'border-slate-800', ring: 'ring-slate-800/10', activeBadge: 'bg-slate-900 text-white' }
        }[platform] || { border: 'border-indigo-400', ring: 'ring-indigo-500/10', activeBadge: 'bg-indigo-100 text-indigo-700' };

        card.classList.toggle(styles.border, isChecked);
        card.classList.toggle('ring-2', isChecked);
        card.classList.toggle(styles.ring, isChecked);
        statusBadge.className = isChecked
            ? `text-[10px] font-black uppercase px-2 py-0.5 rounded-md ${styles.activeBadge}`
            : 'text-[10px] font-black uppercase px-2 py-0.5 rounded-md bg-slate-100 text-slate-400';
        statusBadge.textContent = isChecked ? 'সক্রিয় (Active)' : 'নিষ্ক্রিয় (Off)';
        updateJsonPreview();
    }

    function toggleSecretVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        const icon = btn.querySelector('i');
        if (icon) icon.className = isPassword ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
    }

    function getPlatformConfig() {
        const metaChecked = !!document.getElementById('toggle-meta')?.checked;
        const googleChecked = !!document.getElementById('toggle-google')?.checked;
        const tiktokChecked = !!document.getElementById('toggle-tiktok')?.checked;

        return {
            meta: {
                enabled: metaChecked,
                data: metaChecked ? {
                    pixel_id: document.getElementById('meta_pixel_id')?.value.trim() || '',
                    capi_token: document.getElementById('meta_capi_token')?.value.trim() || '',
                    test_event_code: document.getElementById('meta_test_event_code')?.value.trim() || ''
                } : null
            },
            google: {
                enabled: googleChecked,
                data: googleChecked ? {
                    gtm_id: document.getElementById('google_gtm_id')?.value.trim() || '',
                    ga4_id: document.getElementById('google_ga4_id')?.value.trim() || '',
                    conversion_id: document.getElementById('google_conv_id')?.value.trim() || '',
                    conversion_label: document.getElementById('google_conv_label')?.value.trim() || ''
                } : null
            },
            tiktok: {
                enabled: tiktokChecked,
                data: tiktokChecked ? {
                    pixel_id: document.getElementById('tiktok_pixel_id')?.value.trim() || '',
                    access_token: document.getElementById('tiktok_access_token')?.value.trim() || ''
                } : null
            }
        };
    }

    function updateJsonPreview() {
        const preview = document.getElementById('json_preview');
        if (!preview) return;
        const name = document.getElementById('profile_name')?.value.trim() || 'Untitled Profile';
        preview.value = JSON.stringify({
            profile_name: name,
            updated_at: new Date().toISOString(),
            platforms: getPlatformConfig()
        }, null, 2);
    }

    function copyJsonPreview() {
        const preview = document.getElementById('json_preview');
        if (!preview || !preview.value) return;
        const copySuccess = () => showToast('JSON কনফিগারেশন ক্লিপবোর্ডে কপি হয়েছে!');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(preview.value).then(copySuccess).catch(() => fallbackCopy(preview));
        } else {
            fallbackCopy(preview);
        }
    }

    function fallbackCopy(textarea) {
        textarea.select();
        document.execCommand('copy');
        showToast('JSON কনফিগারেশন ক্লিপবোর্ডে কপি হয়েছে!');
    }

    function downloadJsonPreview() {
        const preview = document.getElementById('json_preview');
        const name = (document.getElementById('profile_name')?.value.trim() || 'tracking_profile').toLowerCase().replace(/[^a-z0-9_-]+/g, '_');
        const blob = new Blob([preview ? preview.value : '{}'], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${name}_config.json`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        showToast('কনফিগারেশন ফাইল ডাউনলোড শুরু হয়েছে।');
    }

    async function saveConfiguration() {
        const nameInput = document.getElementById('profile_name');
        const name = nameInput ? nameInput.value.trim() : '';

        if (!name) {
            showToast('অনুগ্রহ করে প্রোফাইলের একটি নাম দিন।', 'error');
            nameInput?.focus();
            return;
        }

        const btnTop = document.getElementById('btnSaveTop');
        const btnBottom = document.getElementById('btnSaveBottom');
        const setSaving = (saving) => {
            [btnTop, btnBottom].forEach(btn => {
                if (!btn) return;
                btn.disabled = saving;
                btn.style.opacity = saving ? '0.7' : '1';
                const icon = btn.querySelector('i');
                if (icon) icon.className = saving ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-floppy-disk';
            });
        };

        setSaving(true);
        try {
            const response = await fetch(cfg.saveUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': cfg.csrfToken },
                body: JSON.stringify({
                    id: cfg.profileId,
                    name: name,
                    config: getPlatformConfig(),
                    csrf_token: cfg.csrfToken
                })
            });

            const data = await response.json();
            if (data && data.success) {
                showToast(data.message || 'প্রোফাইল সফলভাবে সংরক্ষিত হয়েছে!', 'success');
                setTimeout(() => { window.location.href = 'tracking_profiles.php'; }, 700);
            } else {
                showToast(data.message || 'সংরক্ষণ করতে সমস্যা হয়েছে।', 'error');
                setSaving(false);
            }
        } catch (err) {
            console.error('Save error:', err);
            showToast('সার্ভারের সাথে সংযোগে সমস্যা হয়েছে: ' + err.message, 'error');
            setSaving(false);
        }
    }

    // Attach to window
    window.togglePlatform = togglePlatform;
    window.toggleSecretVisibility = toggleSecretVisibility;
    window.updateJsonPreview = updateJsonPreview;
    window.copyJsonPreview = copyJsonPreview;
    window.downloadJsonPreview = downloadJsonPreview;
    window.saveConfiguration = saveConfiguration;

    // Initialize on DOMContentLoaded
    document.addEventListener('DOMContentLoaded', () => {
        ['profile_name', 'meta_pixel_id', 'meta_capi_token', 'meta_test_event_code',
         'google_gtm_id', 'google_ga4_id', 'google_conv_id', 'google_conv_label',
         'tiktok_pixel_id', 'tiktok_access_token'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('input', updateJsonPreview);
        });
        updateJsonPreview();
    });
})();
