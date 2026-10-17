/**
 * Landing Page Editor - Visual Canvas Interactivity Helper
 * Handles inline text editing, image picker modal triggers, and video replacement controls.
 *
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const VisualCanvasInteractivity = {
        extractCleanSectionHtml(contentEl) {
            if (!contentEl) return '';
            const clone = contentEl.cloneNode(true);
            clone.querySelectorAll('[data-visual-only="true"]').forEach(el => el.remove());
            clone.querySelectorAll('[contenteditable]').forEach(el => {
                ['contenteditable', 'spellcheck'].forEach(a => el.removeAttribute(a));
                el.classList.remove('outline-2', 'outline-dashed', 'outline-indigo-400', 'rounded');
            });
            clone.querySelectorAll('img[data-visual-img-hint="true"]').forEach(img => {
                img.removeAttribute('data-visual-img-hint');
                img.classList.remove('cursor-pointer', 'hover:ring-2', 'hover:ring-amber-400');
                if (img.getAttribute('title') === 'ক্লিক করে ছবি পরিবর্তন করুন (Click to change image)') img.removeAttribute('title');
            });
            return clone.innerHTML.trim();
        },

        refreshVisualSectionControls(block, contentEl, rawSourceEl, onMutate) {
            if (!contentEl || !rawSourceEl || block?.dataset?.isPlaceholder === 'true') return;
            contentEl.querySelectorAll('img').forEach(img => {
                img.setAttribute('data-visual-img-hint', 'true');
                img.classList.add('cursor-pointer', 'hover:ring-2', 'hover:ring-amber-400');
                if (!img.getAttribute('title')) img.setAttribute('title', 'ক্লিক করে ছবি পরিবর্তন করুন (Click to change image)');
            });

            contentEl.querySelectorAll('iframe').forEach(iframe => {
                const parent = iframe.parentElement;
                if (!parent) return;
                if (getComputedStyle(parent).position === 'static') parent.classList.add('relative');
                if (!parent.querySelector('.visual-video-change-btn')) {
                    const vBtn = document.createElement('button');
                    vBtn.type = 'button'; vBtn.setAttribute('data-visual-only', 'true');
                    vBtn.className = 'visual-video-change-btn absolute top-2 right-2 z-20 inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-rose-600/95 hover:bg-rose-700 text-white text-xs font-bold shadow-lg backdrop-blur transition';
                    vBtn.innerHTML = '<i class="fa-solid fa-video"></i> ভিডিও পরিবর্তন';
                    vBtn.addEventListener('click', (e) => {
                        e.preventDefault(); e.stopPropagation();
                        const oldSrc = iframe.getAttribute('src') || '';
                        window.openVideoSectionModal?.({
                            initialUrl: oldSrc,
                            onReplace: (newEmbedUrl) => {
                                iframe.setAttribute('src', newEmbedUrl);
                                if (oldSrc && rawSourceEl.value.includes(oldSrc)) rawSourceEl.value = rawSourceEl.value.split(oldSrc).join(newEmbedUrl);
                                else if (!/<\?php|<form\b/i.test(rawSourceEl.value)) rawSourceEl.value = this.extractCleanSectionHtml(contentEl);
                                onMutate?.();
                            }
                        });
                    });
                    parent.appendChild(vBtn);
                }
            });
        },

        attachVisualSectionInteractivity(block, contentEl, rawSourceEl, onMutate) {
            if (!contentEl || !rawSourceEl) return;
            this.refreshVisualSectionControls(block, contentEl, rawSourceEl, onMutate);

            contentEl.addEventListener('click', (event) => {
                if (block.dataset?.isPlaceholder === 'true' || event.target.closest('[data-visual-only="true"]')) return;
                const clickedImg = event.target.closest('img');
                if (clickedImg) {
                    event.preventDefault(); event.stopPropagation();
                    const oldSrc = clickedImg.getAttribute('src') || '';
                    window.openImagePickerModal?.({
                        initialUrl: oldSrc,
                        onReplace: (newImageUrl) => {
                            clickedImg.setAttribute('src', newImageUrl);
                            if (oldSrc && rawSourceEl.value.includes(oldSrc)) rawSourceEl.value = rawSourceEl.value.split(oldSrc).join(newImageUrl);
                            else if (!/<\?php|<form\b/i.test(rawSourceEl.value)) rawSourceEl.value = this.extractCleanSectionHtml(contentEl);
                            onMutate?.();
                        }
                    });
                    return;
                }

                if (event.target.closest('a, button')) event.preventDefault();
                if (!/<\?php|<form\b/i.test(rawSourceEl.value)) {
                    const textTarget = event.target.closest('h1, h2, h3, h4, h5, h6, p, span, a, button, li, del, strong, summary');
                    if (textTarget && contentEl.contains(textTarget) && !textTarget.querySelector('img, iframe')) {
                        if (textTarget.getAttribute('contenteditable') !== 'true') {
                            textTarget.setAttribute('contenteditable', 'true');
                            textTarget.setAttribute('spellcheck', 'false');
                            textTarget.classList.add('outline-2', 'outline-dashed', 'outline-indigo-400', 'rounded');
                            textTarget.focus();
                        }
                    }
                }
            });

            contentEl.addEventListener('focusout', (event) => {
                const target = event.target;
                if (target?.getAttribute?.('contenteditable') === 'true') {
                    target.removeAttribute('contenteditable');
                    target.removeAttribute('spellcheck');
                    target.classList.remove('outline-2', 'outline-dashed', 'outline-indigo-400', 'rounded');
                    if (block.dataset?.isPlaceholder !== 'true' && !/<\?php|<form\b/i.test(rawSourceEl.value)) {
                        rawSourceEl.value = this.extractCleanSectionHtml(contentEl);
                        onMutate?.();
                    }
                }
            });
        }
    };

    window.VisualCanvasInteractivity = VisualCanvasInteractivity;
})(window);
