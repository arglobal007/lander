/**
 * Landing Page Editor - State & Auto-Save Manager
 * Handles dirty-state tracking, live slug previews, feedback badges, and AJAX saving.
 * Rule 3 Compliant: Strict 200-300 lines limit (< 250 lines safe buffer)
 * @package Khajurabazar
 * @version 3.346.0
 */

(function (window) {
    'use strict';

    const AUTO_SAVE_DELAY = 3000;
    let autoSaveTimerId = null, hasPendingChanges = false, saveInProgress = false,
        queuedSaveReason = null, lastSavedAt = null, saveButtonFlashTimer = null;

    const toB64 = str => {
        try { return btoa(unescape(encodeURIComponent(str || ''))); } catch (e) { return null; }
    };

    const EditorStateManager = {
        init() {
            this.form = document.getElementById('editor-form');
            this.saveButton = document.getElementById('save-page-btn');
            this.saveStatusDot = document.getElementById('save-status-dot');
            this.saveStatusText = document.getElementById('save-status-text');
            this.saveFeedback = document.getElementById('save-feedback');
            this.filenameInput = document.getElementById('filename');
            this.originalFilenameInput = document.getElementById('original_filename');
            this.liveSlugPreview = document.getElementById('live-slug-preview');
            this.pageTitleHeading = document.getElementById('editor-page-title');
            this.saveButtonDefaultLabel = this.saveButton?.textContent?.trim() || 'Save Page';
            this.currentPageMode = this.form?.dataset?.pageMode || 'create';

            this.setSaveStatus(this.currentPageMode === 'edit' ? 'saved' : 'idle', this.currentPageMode === 'edit' ? 'All changes saved' : 'Not saved yet');
        },

        setSaveStatus(state, message) {
            if (!this.saveStatusDot || !this.saveStatusText) return;
            const palette = { idle: 'bg-gray-300', dirty: 'bg-amber-500', saving: 'bg-indigo-500', saved: 'bg-green-500', error: 'bg-red-500' };
            this.saveStatusDot.className = ['inline-flex', 'h-2.5', 'w-2.5', 'rounded-full', 'transition', palette[state] || palette.idle, state === 'saving' ? 'animate-pulse' : ''].filter(Boolean).join(' ');

            if (message) this.saveStatusText.textContent = message;
            else if (state === 'saved') this.saveStatusText.textContent = 'All changes saved';
            else if (state === 'dirty') this.saveStatusText.textContent = 'Unsaved changes';
            else if (state === 'idle') this.saveStatusText.textContent = 'Ready to save';
        },

        setSaveButtonBusy(isBusy) {
            if (!this.saveButton) return;
            this.saveButton.disabled = Boolean(isBusy);
            this.saveButton.classList.toggle('opacity-70', Boolean(isBusy));
            if (isBusy) {
                this.saveButton.classList.remove('showing-success');
                window.clearTimeout(saveButtonFlashTimer);
                this.saveButton.textContent = 'Saving...';
            } else if (!this.saveButton.classList.contains('showing-success')) {
                this.saveButton.textContent = this.saveButtonDefaultLabel;
            }
        },

        flashSaveButtonSuccess() {
            if (!this.saveButton) return;
            this.saveButton.classList.add('showing-success');
            this.saveButton.textContent = 'Saved!';
            window.clearTimeout(saveButtonFlashTimer);
            saveButtonFlashTimer = window.setTimeout(() => {
                this.saveButton.classList.remove('showing-success');
                if (!saveInProgress) this.saveButton.textContent = this.saveButtonDefaultLabel;
            }, 1400);
        },

        showSaveFeedbackMessage(type, message) {
            if (!this.saveFeedback) return;
            if (!type || !message) { this.saveFeedback.className = 'hidden'; this.saveFeedback.textContent = ''; return; }
            const tone = { success: 'bg-green-50 border border-green-200 text-green-800', warning: 'bg-amber-50 border border-amber-200 text-amber-800', error: 'bg-red-50 border border-red-200 text-red-700', info: 'bg-blue-50 border border-blue-200 text-blue-800' };
            this.saveFeedback.className = `mb-4 rounded-lg px-4 py-3 text-sm ${tone[type] || tone.info}`;
            this.saveFeedback.textContent = message;
        },

        scheduleAutoSave(reason = 'general') {
            if (!AUTO_SAVE_DELAY) return;
            window.clearTimeout(autoSaveTimerId);
            autoSaveTimerId = window.setTimeout(() => { this.saveLandingPage({ reason: reason || 'auto' }); }, AUTO_SAVE_DELAY);
        },

        markDirty(origin = 'general') {
            hasPendingChanges = true;
            this.setSaveStatus('dirty', 'Unsaved changes');
            if (origin !== 'error') this.showSaveFeedbackMessage(null, null);
            this.scheduleAutoSave(origin);
        },

        flagFilenameError(hasError) {
            if (!this.filenameInput) return;
            this.filenameInput.classList.toggle('border-red-400', hasError);
            this.filenameInput.classList.toggle('focus:ring-red-500', hasError);
        },

        sanitizeSlugForPreview(val) {
            let slug = (val || '').trim();
            if (slug.endsWith('.php')) slug = slug.slice(0, -4);
            return slug.toLowerCase().replace(/[^a-z0-9\-]+/g, '-').replace(/\-+/g, '-').replace(/^\-+|\-+$/g, '');
        },

        updateLiveSlugPreview() {
            if (!this.liveSlugPreview || !this.filenameInput) return;
            const cleanSlug = this.sanitizeSlugForPreview(this.filenameInput.value.trim());
            const displayFile = cleanSlug ? (cleanSlug + '.php') : '...';
            this.liveSlugPreview.innerHTML = `🔗 লিংক: <span class="font-bold text-indigo-700">/landing/${cleanSlug || 'your-slug'}</span> <span class="text-gray-400 font-normal">(${displayFile})</span>`;
        },

        lockFilenameInput() {
            if (this.originalFilenameInput && this.filenameInput) this.originalFilenameInput.value = this.filenameInput.value.trim();
            this.updateLiveSlugPreview();
        },

        updatePageTitleAfterSave(filename) {
            if (this.pageTitleHeading && filename) this.pageTitleHeading.textContent = `Edit Landing Page: ${filename}`;
        },

        updateUrlAfterSave(filename) {
            if (!filename) return;
            const url = new URL(window.location.href);
            url.searchParams.set('mode', 'edit');
            url.searchParams.set('page', filename);
            const search = url.searchParams.toString();
            window.history.replaceState({}, '', search ? `${url.pathname}?${search}` : url.pathname);
        },

        buildSavePayload() {
            if (!this.form) return null;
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

            const formData = new FormData(this.form);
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
        },

        async saveLandingPage({ reason = 'auto', force = false } = {}) {
            if (saveInProgress) { queuedSaveReason = reason; return; }
            if (!hasPendingChanges) {
                this.setSaveStatus('saved', 'All changes saved');
                if (force) this.flashSaveButtonSuccess();
                return;
            }

            window.clearTimeout(autoSaveTimerId);
            autoSaveTimerId = null;

            const filenameValue = this.filenameInput?.value?.trim();
            if (!filenameValue) {
                this.setSaveStatus('error', 'Enter a file name to save');
                this.showSaveFeedbackMessage('error', 'Enter a file name before saving.');
                this.flagFilenameError(true);
                return;
            }
            this.flagFilenameError(false);

            const formData = this.buildSavePayload();
            if (!formData) return;

            saveInProgress = true;
            this.setSaveStatus('saving', 'Saving...');
            this.setSaveButtonBusy(true);

            try {
                const response = await fetch('ajax_save_landing_page.php', {
                    method: 'POST', body: formData, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok || !payload.success) throw new Error(payload.message || 'Unable to save changes.');

                hasPendingChanges = false;
                lastSavedAt = payload.saved_at || new Date().toISOString();
                this.setSaveStatus('saved', 'All changes saved');
                if (reason === 'manual') this.flashSaveButtonSuccess();
                this.showSaveFeedbackMessage(payload.structure_warning ? 'warning' : null, payload.structure_warning || null);

                if (payload.filename) {
                    this.updatePageTitleAfterSave(payload.filename);
                    this.updateUrlAfterSave(payload.filename);
                    if (this.filenameInput) this.filenameInput.value = payload.filename;
                    this.lockFilenameInput();
                    this.currentPageMode = 'edit';
                    if (payload.renamed) {
                        this.showSaveFeedbackMessage('success', payload.message || `স্লাগ পরিবর্তিত হয়েছে! নতুন লিংক: /landing/${payload.filename}`);
                    }
                }
            } catch (error) {
                console.error('Save failed:', error);
                hasPendingChanges = true;
                this.setSaveStatus('error', error.message || 'Save failed.');
                this.showSaveFeedbackMessage('error', error.message || 'Save failed. Please try again.');
            } finally {
                saveInProgress = false;
                this.setSaveButtonBusy(false);
                if (queuedSaveReason) {
                    const pendingReason = queuedSaveReason;
                    queuedSaveReason = null;
                    this.saveLandingPage({ reason: pendingReason });
                }
            }
        }
    };

    window.EditorStateManager = EditorStateManager;
})(window);
