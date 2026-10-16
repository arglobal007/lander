/**
 * Video Section Modal Controller
 * Manages video embedding, live ratio switching and preview generation.
 * FAANG Modular Rule 3 Compliance (v3.400.0).
 */
(function() {
    const modal = document.getElementById('video-section-modal');
    const input = document.getElementById('video-raw-input');
    const titleInput = document.getElementById('video-section-title');
    const badgeInput = document.getElementById('video-section-badge');
    const closeBtn = document.getElementById('video-modal-close-btn');
    const cancelBtn = document.getElementById('video-modal-cancel-btn');
    const insertBtn = document.getElementById('video-modal-insert-btn');
    const portraitCard = document.getElementById('ratio-portrait-card');
    const landscapeCard = document.getElementById('ratio-landscape-card');
    const formatTag = document.getElementById('preview-format-tag');
    const emptyPreview = document.getElementById('video-empty-preview');
    const activePreview = document.getElementById('video-active-preview');
    const playerContainer = document.getElementById('video-player-container');
    const previewIframe = document.getElementById('video-preview-iframe');

    let currentRatio = 'portrait', parsedEmbedUrl = '', onReplaceVideoCallback = null;

    function parseVideoUrl(raw) {
        if (!raw) return '';
        const text = raw.trim();
        const iframeMatch = text.match(/<iframe.*?src=["'](.*?)["']/i);
        if (iframeMatch?.[1]) return iframeMatch[1];
        const shortsMatch = text.match(/youtube\.com\/shorts\/([a-zA-Z0-9_-]+)/i);
        if (shortsMatch?.[1]) return 'https://www.youtube.com/embed/' + shortsMatch[1] + '?rel=0&playsinline=1';
        const ytWatchMatch = text.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/i);
        if (ytWatchMatch?.[1]) return 'https://www.youtube.com/embed/' + ytWatchMatch[1] + '?rel=0&playsinline=1';
        const vimeoMatch = text.match(/vimeo\.com\/(?:channels\/(?:\w+\/)?|groups\/(?:[^\/]*)\/videos\/|album\/(?:\d+)\/video\/|)(\d+)/i);
        if (vimeoMatch?.[1]) return 'https://player.vimeo.com/video/' + vimeoMatch[1];
        return /^https?:\/\//i.test(text) ? text : '';
    }

    function updatePreview() {
        parsedEmbedUrl = parseVideoUrl(input?.value ?? '');
        if (parsedEmbedUrl) {
            emptyPreview?.classList.add('hidden');
            activePreview?.classList.remove('hidden');
            if (previewIframe) previewIframe.src = parsedEmbedUrl;
            if (insertBtn) insertBtn.disabled = false;
        } else {
            emptyPreview?.classList.remove('hidden');
            activePreview?.classList.add('hidden');
            if (previewIframe) previewIframe.src = 'about:blank';
            if (insertBtn) insertBtn.disabled = true;
        }
    }

    function setRatio(ratio) {
        currentRatio = ratio;
        const isPort = ratio === 'portrait';
        if (portraitCard) portraitCard.className = `relative flex flex-col items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition ${isPort ? 'border-rose-500 bg-rose-50/50' : 'border-slate-200 hover:border-slate-300'}`;
        if (landscapeCard) landscapeCard.className = `relative flex flex-col items-center justify-center p-3 border-2 rounded-2xl cursor-pointer transition ${!isPort ? 'border-rose-500 bg-rose-50/50' : 'border-slate-200 hover:border-slate-300'}`;
        if (formatTag) {
            formatTag.textContent = isPort ? '৯:১৬ মোড' : '১৬:৯ মোড';
            formatTag.className = `text-[10px] font-bold uppercase px-2 py-0.5 rounded-full ${isPort ? 'bg-rose-100 text-rose-700' : 'bg-indigo-100 text-indigo-700'}`;
        }
        if (playerContainer) playerContainer.className = `relative mx-auto rounded-xl overflow-hidden shadow-2xl bg-black ${isPort ? 'max-w-[260px] aspect-[9/16]' : 'max-w-[420px] aspect-video'}`;
    }

    function generateSectionMarkup() {
        if (!parsedEmbedUrl) return '';
        const title = titleInput?.value.trim() ?? 'আমাদের পণ্যের লাইভ ভিডিও দেখুন';
        const badge = badgeInput?.value.trim() ?? 'LIVE DEMO';
        const ctaEl = document.getElementById('video-section-cta');
        const ctaText = ctaEl ? ctaEl.value.trim() : '';
        const aspectClass = currentRatio === 'portrait' ? 'aspect-[9/16] max-w-[340px]' : 'aspect-video max-w-2xl';

        return `<section class="py-8 px-4 bg-slate-50 font-sans">
  <div class="max-w-3xl mx-auto text-center space-y-4">
    <div>
      ${badge ? `<span class="inline-block bg-rose-600 text-white text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wider mb-2 shadow-sm">${badge}</span>` : ''}
      ${title ? `<h2 class="text-xl sm:text-2xl font-bold text-slate-800 leading-snug">${title}</h2>` : ''}
    </div>
    <div class="relative w-full ${aspectClass} mx-auto rounded-3xl overflow-hidden shadow-2xl border-4 border-white bg-black">
      <iframe class="w-full h-full" src="${parsedEmbedUrl}" title="Product Video Review" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
    </div>
    ${ctaText ? `<div class="pt-2"><a href="#checkout" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-base shadow-lg transition"><i class="fa-solid fa-cart-shopping"></i> ${ctaText}</a></div>` : ''}
  </div>
</section>`;
    }

    function openModal(options = {}) {
        onReplaceVideoCallback = typeof options?.onReplace === 'function' ? options.onReplace : null;
        if (input && typeof options?.initialUrl === 'string') input.value = options.initialUrl;
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        input?.focus();
        updatePreview();
    }

    function closeModal() {
        modal?.classList.add('hidden');
        modal?.classList.remove('flex');
        if (previewIframe) previewIframe.src = 'about:blank';
        onReplaceVideoCallback = null;
    }

    input?.addEventListener('input', updatePreview);
    portraitCard?.addEventListener('click', () => setRatio('portrait'));
    landscapeCard?.addEventListener('click', () => setRatio('landscape'));
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);

    insertBtn?.addEventListener('click', () => {
        if (onReplaceVideoCallback && parsedEmbedUrl) {
            onReplaceVideoCallback(parsedEmbedUrl);
            closeModal();
            return;
        }
        const html = generateSectionMarkup();
        if (html && typeof window.addSectionToCanvas === 'function') {
            window.addSectionToCanvas({
                name: 'ভিডিও সেকশন (' + (currentRatio === 'portrait' ? '৯:১৬' : '১৬:৯') + ')',
                html_code: html,
            });
            closeModal();
            if (input) input.value = '';
            updatePreview();
        }
    });

    window.openVideoSectionModal = openModal;
    window.closeVideoSectionModal = closeModal;
})();
