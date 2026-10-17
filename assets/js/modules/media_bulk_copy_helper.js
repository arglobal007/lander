/**
 * Media Library Bulk Copy & Tag Generator Helper
 * Handles HTML <img> generation, multi-url copying, clipboard operations, and preview box display.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';

    async function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            try { await navigator.clipboard.writeText(text); navigator.vibrate?.(35); return true; } catch {}
        }
        const ta = Object.assign(document.createElement('textarea'), { value: text, style: 'position:fixed;left:-9999px' });
        document.body.appendChild(ta); ta.select();
        let ok = false;
        try { ok = document.execCommand('copy'); if (ok) navigator.vibrate?.(35); } catch { ok = false; }
        ta.remove();
        return ok;
    }

    const buildImgTag = m => `<img src="${m.url}" alt="${(m.filename || 'photo').replace(/\.[^.]+$/, '').replace(/["<>]/g, '')}" class="w-full h-auto">`;

    function getSelectedMetas(grid, getMeta) {
        const list = [];
        grid?.querySelectorAll('.media-card[data-selected="true"]').forEach(c => { const m = getMeta(c); if (m?.url) list.push(m); });
        return list;
    }

    async function handleBulkCopy(mode, grid, getMeta, showAlert, previewBox, previewTitle, previewArea) {
        const metas = getSelectedMetas(grid, getMeta);
        if (!metas.length) return showAlert('error', 'অনুগ্রহ করে প্রথমে ১টি বা একাধিক ছবি মার্ক করুন অথবা "Select All" বাটনে চাপ দিন।');
        const text = metas.map(m => mode === 'tag' ? buildImgTag(m) : m.url).join('\n');
        await copyToClipboard(text);
        if (previewBox && previewArea) {
            previewTitle.textContent = mode === 'tag' ? `✓ ${metas.length}টি HTML <img> ট্যাগ কপি হয়েছে:` : `✓ ${metas.length}টি ছবির লিঙ্ক কপি হয়েছে:`;
            previewArea.value = text;
            previewBox.classList.remove('hidden');
        }
        showAlert('success', mode === 'tag' ? `✓ ${metas.length}টি ছবির HTML <img> ট্যাগ নিচে নিচে কপি হয়েছে!` : `✓ ${metas.length}টি লিঙ্ক কপি হয়েছে!`);
    }

    window.MediaBulkCopyHelper = {
        copyToClipboard,
        buildImgTag,
        getSelectedMetas,
        handleBulkCopy
    };
})(window);
