/**
 * Landing Page Editor - Payload & Slug Helper Module
 * Handles base64 encoding, slug sanitation, URL state updates, and multipart form payload generation.
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const toB64 = str => {
        try { return btoa(unescape(encodeURIComponent(str || ''))); } catch (e) { return null; }
    };

    const EditorPayloadHelper = {
        toB64,

        sanitizeSlugForPreview(val) {
            let slug = (val || '').trim();
            if (slug.endsWith('.php')) slug = slug.slice(0, -4);
            return slug.toLowerCase().replace(/[^a-z0-9\-]+/g, '-').replace(/\-+/g, '-').replace(/^\-+|\-+$/g, '');
        },

        updateLiveSlugPreview(liveSlugPreview, filenameInput) {
            if (!liveSlugPreview || !filenameInput) return;
            const cleanSlug = this.sanitizeSlugForPreview(filenameInput.value.trim());
            const displayFile = cleanSlug ? (cleanSlug + '.php') : '...';
            liveSlugPreview.innerHTML = `🔗 লিংক: <span class="font-bold text-indigo-700">/landing/${cleanSlug || 'your-slug'}</span> <span class="text-gray-400 font-normal">(${displayFile})</span>`;
        },

        updatePageTitleAfterSave(pageTitleHeading, filename) {
            if (pageTitleHeading && filename) pageTitleHeading.textContent = `Edit Landing Page: ${filename}`;
        },

        updateUrlAfterSave(filename) {
            if (!filename) return;
            const url = new URL(window.location.href);
            url.searchParams.set('mode', 'edit');
            url.searchParams.set('page', filename);
            const search = url.searchParams.toString();
            window.history.replaceState({}, '', search ? `${url.pathname}?${search}` : url.pathname);
        },

        buildSavePayload(form) {
            if (!form) return null;
            if (window.MonacoCodeManager) {
                window.MonacoCodeManager.syncEditorModeInput();
                if (window.MonacoCodeManager.currentMode === 'visual') {
                    const compiled = window.MonacoCodeManager.syncVisualToCode();
                    if (compiled) document.getElementById('content').value = compiled;
                } else {
                    document.getElementById('content').value = window.MonacoCodeManager.getEditorContent();
                    const structIn = document.getElementById('page-structure-json'), canvas = document.getElementById('visual-canvas');
                    if (structIn && (!canvas || !canvas.children.length)) structIn.value = '[]';
                }
            }

            const formData = new FormData(form);
            const rawContent = document.getElementById('content')?.value || '', b64Content = toB64(rawContent);
            if (b64Content !== null) { formData.set('content_base64', b64Content); formData.delete('content'); }
            else { formData.set('content', rawContent); }

            const structIn = document.getElementById('page-structure-json');
            if (structIn) {
                const b64Struct = toB64(structIn.value || '[]');
                if (b64Struct !== null) { formData.set('page_structure_json_base64', b64Struct); formData.delete('page_structure_json'); }
                else { formData.set('page_structure_json', structIn.value || '[]'); }
            }
            return formData;
        }
    };

    window.EditorPayloadHelper = EditorPayloadHelper;
})(window);
