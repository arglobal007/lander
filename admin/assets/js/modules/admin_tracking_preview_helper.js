/**
 * Admin Tracking Profile - JSON Preview & Export Helper
 * Handles real-time JSON formatting, clipboard copy, and file download.
 *
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    function fallbackCopy(textarea, showToast) {
        textarea.select();
        document.execCommand('copy');
        showToast?.('JSON কনফিগারেশন ক্লিপবোর্ডে কপি হয়েছে!');
    }

    const AdminTrackingPreviewHelper = {
        updateJsonPreview(getPlatformConfig) {
            const preview = document.getElementById('json_preview');
            if (!preview) return;
            const name = document.getElementById('profile_name')?.value.trim() || 'Untitled Profile';
            preview.value = JSON.stringify({
                profile_name: name,
                updated_at: new Date().toISOString(),
                platforms: typeof getPlatformConfig === 'function' ? getPlatformConfig() : {}
            }, null, 2);
        },

        copyJsonPreview(showToast) {
            const preview = document.getElementById('json_preview');
            if (!preview || !preview.value) return;
            const copySuccess = () => showToast?.('JSON কনফিগারেশন ক্লিপবোর্ডে কপি হয়েছে!');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(preview.value).then(copySuccess).catch(() => fallbackCopy(preview, showToast));
            } else {
                fallbackCopy(preview, showToast);
            }
        },

        downloadJsonPreview(showToast) {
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
            showToast?.('কনফিগারেশন ফাইল ডাউনলোড শুরু হয়েছে।');
        }
    };

    window.AdminTrackingPreviewHelper = AdminTrackingPreviewHelper;
})(window);
