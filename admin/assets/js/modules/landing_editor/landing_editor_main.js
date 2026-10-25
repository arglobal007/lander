/**
 * Landing Page Editor - Main Orchestrator & Entry Point
 * Coordinates state manager, visual canvas, section builder, and Monaco IDE.
 *
 * @package Khajurabazar
 * @version 3.98.0
 */

document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    // 1. Initialize sub-modules
    window.EditorStateManager?.init();
    window.VisualCanvasManager?.init();
    window.VisualSectionBuilder?.init();
    window.MonacoCodeManager?.init();

    const form = document.getElementById('editor-form');
    const textarea = document.getElementById('content');
    const filenameInput = document.getElementById('filename');
    const pageStructureInput = document.getElementById('page-structure-json');
    const addSectionBtn = document.getElementById('add-section-btn');
    const addNewSectionBtn = document.getElementById('add-new-section-btn');
    const sectionLibraryModal = document.getElementById('section-library-modal');
    const deleteModal = document.getElementById('delete-confirmation-modal');
    const confirmDeleteBtn = document.getElementById('confirm-delete-section');
    const cancelDeleteBtn = document.getElementById('cancel-delete-section');
    const checkoutProfileSelect = document.getElementById('checkout_profile_id');
    const trackingProfileSelect = document.getElementById('tracking_profile_id');
    const addVideoSectionBtn = document.getElementById('add-video-section-btn');
    const addImageSectionBtn = document.getElementById('add-image-section-btn');
    const livePhonePreviewBtn = document.getElementById('live-phone-preview-btn');
    const topSaveBtn = document.getElementById('top-save-page-btn');
    const quickRenameBtn = document.getElementById('quick-rename-btn');

    // 2. Form submission & Quick Save Triggers
    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        window.EditorStateManager?.markDirty('manual_save');
        window.EditorStateManager?.saveLandingPage({ reason: 'manual', force: true });
    });

    topSaveBtn?.addEventListener('click', () => {
        window.EditorStateManager?.markDirty('manual_save');
        window.EditorStateManager?.saveLandingPage({ reason: 'manual', force: true });
    });

    quickRenameBtn?.addEventListener('click', () => {
        window.EditorStateManager?.markDirty('filename');
        window.EditorStateManager?.saveLandingPage({ reason: 'rename', force: true });
    });

    // 3. Fallback textarea input
    textarea?.addEventListener('input', () => {
        if (!window.MonacoCodeManager?.monacoEditor && window.MonacoCodeManager?.currentMode === 'code') {
            window.MonacoCodeManager.codeModeUnsyncedChanges = true;
            window.EditorStateManager?.markDirty('code');
        }
    });

    // 4. Filename & live slug
    if (filenameInput) {
        const handleSlugChange = () => {
            window.EditorStateManager?.flagFilenameError(false);
            window.EditorStateManager?.updateLiveSlugPreview();
            window.EditorStateManager?.markDirty('filename');
        };
        filenameInput.addEventListener('input', handleSlugChange);
        filenameInput.addEventListener('change', handleSlugChange);
        filenameInput.addEventListener('paste', () => setTimeout(handleSlugChange, 50));
        window.EditorStateManager?.updateLiveSlugPreview();
    }

    // 5. Profile dropdown changes
    checkoutProfileSelect?.addEventListener('change', () => window.EditorStateManager?.markDirty('checkout_profile'));
    trackingProfileSelect?.addEventListener('change', () => window.EditorStateManager?.markDirty('tracking_profile'));

    // 6. Section addition buttons
    addSectionBtn?.addEventListener('click', () => window.VisualSectionBuilder?.openSectionLibraryModal());
    addNewSectionBtn?.addEventListener('click', () => {
        const block = window.VisualSectionBuilder?.addSectionHtml('', { showPlaceholder: true });
        if (window.MonacoCodeManager?.currentMode !== 'visual') {
            window.MonacoCodeManager?.setEditorMode('visual', { skipConfirm: true });
        }
        window.VisualCanvasManager?.handleVisualMutation();
        block?.querySelector('.section-label-input')?.focus();
    });

    // 7. Section library modal events
    sectionLibraryModal?.querySelectorAll('[data-close-section-library]')?.forEach((btn) => {
        btn.addEventListener('click', () => window.VisualSectionBuilder?.closeSectionLibraryModal());
    });
    sectionLibraryModal?.addEventListener('click', (event) => {
        if (event.target === sectionLibraryModal) {
            window.VisualSectionBuilder?.closeSectionLibraryModal();
        }
    });

    // 8. Delete confirmation modal events
    confirmDeleteBtn?.addEventListener('click', () => {
        const pendingBlock = window.VisualCanvasManager?.getPendingDeleteBlock();
        if (!pendingBlock) {
            window.VisualCanvasManager?.closeDeleteModal();
            return;
        }
        if (window.MonacoCodeManager?.activeSectionBlock === pendingBlock) {
            window.MonacoCodeManager?.closeSectionEditor();
        }
        pendingBlock.remove();
        window.VisualCanvasManager?.handleVisualMutation();
        window.VisualCanvasManager?.closeDeleteModal();
    });
    cancelDeleteBtn?.addEventListener('click', () => window.VisualCanvasManager?.closeDeleteModal());
    deleteModal?.addEventListener('click', (event) => {
        if (event.target === deleteModal) window.VisualCanvasManager?.closeDeleteModal();
    });

    // 9. Video & Image pickers
    addVideoSectionBtn?.addEventListener('click', () => {
        if (typeof window.openVideoSectionModal === 'function') window.openVideoSectionModal();
    });
    addImageSectionBtn?.addEventListener('click', () => {
        if (typeof window.openImagePickerModal === 'function') window.openImagePickerModal();
    });

    // 10. Live Phone Preview Modal Launcher
    livePhonePreviewBtn?.addEventListener('click', () => {
        let rawPreview = '';
        if (window.MonacoCodeManager?.currentMode === 'visual') {
            rawPreview = window.MonacoCodeManager?.syncVisualToCode() || textarea?.value || '';
        } else {
            rawPreview = window.MonacoCodeManager?.getEditorContent() || '';
        }

        // Clean PHP blocks for client-side srcdoc preview
        let cleanPreview = rawPreview.replace(/<\?php([\s\S]*?)\?>/gi, (match, code) => {
            if (/checkout_section\.php|baby_katha_render_landing_checkout|landing_checkout_helper\.php/i.test(code)) {
                return `
                <div class="max-w-lg mx-auto my-6 p-5 bg-white border-2 border-emerald-500 rounded-2xl shadow-lg space-y-4">
                    <div class="text-center border-b pb-3">
                        <span class="px-3 py-1 bg-emerald-100 text-emerald-800 text-xs font-bold rounded-full">১০০% ক্যাশ অন ডেলিভারি</span>
                        <h3 class="text-lg font-bold text-slate-900 mt-2">অর্ডার করতে নিচের ফর্মটি পূরণ করুন</h3>
                    </div>
                    <div class="space-y-3 text-sm">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">আপনার নাম *</label>
                            <input type="text" placeholder="এখানে আপনার নাম লিখুন" class="w-full px-3 py-2 border rounded-xl bg-slate-50" readonly>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">মোবাইল নাম্বার *</label>
                            <input type="text" placeholder="01XXXXXXXXX" class="w-full px-3 py-2 border rounded-xl bg-slate-50" readonly>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">সম্পূর্ণ ঠিকানা *</label>
                            <input type="text" placeholder="বাসা নং, রোড নং, থানা, জেলা" class="w-full px-3 py-2 border rounded-xl bg-slate-50" readonly>
                        </div>
                        <button type="button" class="w-full py-3 bg-rose-600 text-white font-bold rounded-xl shadow-md">
                            অর্ডার কনফার্ম করুন
                        </button>
                    </div>
                </div>`;
            }
            return '';
        });

        if (!/<!DOCTYPE/i.test(cleanPreview) && !/<html/i.test(cleanPreview)) {
            cleanPreview = `<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></` + `script>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>body{font-family:'Hind Siliguri',sans-serif;overflow-x:hidden;}img,iframe,video{max-width:100%;}</style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
${cleanPreview}
</body>
</html>`;
        }

        const currentName = filenameInput?.value?.trim() || 'Landing Page Preview';
        if (typeof window.openPhonePreview === 'function') {
            window.openPhonePreview(cleanPreview, currentName, true);
        }
    });

    // 11. Boot initial JSON structure
    const initialStructure = Array.isArray(window.initialPageStructure) ? window.initialPageStructure : [];
    if (initialStructure.length > 0) {
        window.VisualSectionBuilder?.renderCanvasFromJSON(initialStructure);
        if (pageStructureInput) {
            pageStructureInput.value = JSON.stringify(initialStructure);
        }
    }
});
