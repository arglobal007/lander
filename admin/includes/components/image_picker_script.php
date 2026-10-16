<?php
declare(strict_types=1);

/**
 * Universal Image Picker Modal - Client Controller Script
 * Handles image selection, URL syncing, preview, and landing builder section insertion.
 * Strictly < 110 lines (Rule 3 compliant).
 */
?>
<script>
(function() {
    const modal = document.getElementById('image-picker-modal');
    const urlInput = document.getElementById('image-url-input');
    const captionInput = document.getElementById('image-section-caption');
    const ctaInput = document.getElementById('image-section-cta');
    const extraFields = document.getElementById('image-section-extra-fields');
    const headingEl = document.getElementById('image-modal-heading');
    const submitBtn = document.getElementById('image-modal-submit-btn');
    const submitLabel = document.getElementById('image-modal-submit-label');
    const closeBtn = document.getElementById('image-modal-close-btn');
    const cancelBtn = document.getElementById('image-modal-cancel-btn');
    const previewImg = document.getElementById('image-live-preview');
    const emptyHint = document.getElementById('image-empty-hint');

    let onReplaceCallback = null;

    function syncPreview() {
        const val = (urlInput?.value || '').trim();
        if (val) {
            previewImg.src = val;
            previewImg.classList.remove('hidden');
            emptyHint?.classList.add('hidden');
            submitBtn.disabled = false;
        } else {
            previewImg.src = '';
            previewImg.classList.add('hidden');
            emptyHint?.classList.remove('hidden');
            submitBtn.disabled = true;
        }
    }

    function openImagePicker(options = {}) {
        onReplaceCallback = typeof options.onReplace === 'function' ? options.onReplace : null;
        if (urlInput) urlInput.value = options.initialUrl || '';
        if (onReplaceCallback) {
            if (headingEl) headingEl.textContent = 'ছবি পরিবর্তন করুন (Replace Image)';
            if (submitLabel) submitLabel.textContent = 'ছবি আপডেট করুন';
            extraFields?.classList.add('hidden');
        } else {
            if (headingEl) headingEl.textContent = 'ছবি ও ব্যানার সেকশন যুক্ত করুন';
            if (submitLabel) submitLabel.textContent = 'সেকশনে যুক্ত করুন';
            extraFields?.classList.remove('hidden');
        }
        syncPreview();
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        urlInput?.focus();
    }

    function closeModal() {
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
        onReplaceCallback = null;
    }

    urlInput?.addEventListener('input', syncPreview);
    document.querySelectorAll('.gallery-thumb-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (urlInput) {
                urlInput.value = btn.dataset.galleryUrl || '';
                syncPreview();
            }
        });
    });

    submitBtn?.addEventListener('click', () => {
        const url = (urlInput?.value || '').trim();
        if (!url) return;

        if (onReplaceCallback) {
            onReplaceCallback(url);
            closeModal();
            return;
        }

        const caption = (captionInput?.value || '').trim();
        const cta = (ctaInput?.value || '').trim();
        const sectionHtml = `<section class="py-6 px-4 bg-white font-sans">
  <div class="max-w-xl mx-auto text-center space-y-4">
    ${caption ? `<h2 class="text-xl sm:text-2xl font-bold text-slate-900">${caption}</h2>` : ''}
    <div class="rounded-3xl overflow-hidden shadow-lg border border-slate-200 bg-slate-50">
      <img src="${url}" alt="${caption || 'Product Showcase'}" class="w-full h-auto object-cover mx-auto">
    </div>
    ${cta ? `<div class="pt-1"><a href="#checkout" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-base shadow-lg transition"><i class="fa-solid fa-cart-shopping"></i> ${cta}</a></div>` : ''}
  </div>
</section>`;

        if (typeof window.addSectionToCanvas === 'function') {
            window.addSectionToCanvas({
                id: 'img-' + Date.now(),
                name: caption || 'Product Image Banner',
                category: 'Image',
                html_code: sectionHtml
            });
        }
        closeModal();
    });

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    window.openImagePickerModal = openImagePicker;
})();
</script>
