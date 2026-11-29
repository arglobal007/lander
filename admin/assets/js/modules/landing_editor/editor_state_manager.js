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

    const EditorStateManager = {
        init() {
            this.form = document.getElementById('editor-form');
            this.saveButton = document.getElementById('save-page-btn');
            this.topSaveButton = document.getElementById('top-save-page-btn');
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
            if (this.saveButton) {
                this.saveButton.disabled = Boolean(isBusy);
                this.saveButton.classList.toggle('opacity-70', Boolean(isBusy));
                if (isBusy) {
                    this.saveButton.classList.remove('showing-success');
                    window.clearTimeout(saveButtonFlashTimer);
                    this.saveButton.textContent = 'Saving...';
                } else if (!this.saveButton.classList.contains('showing-success')) {
                    this.saveButton.textContent = this.saveButtonDefaultLabel;
                }
            }
            if (this.topSaveButton) {
                this.topSaveButton.disabled = Boolean(isBusy);
                this.topSaveButton.classList.toggle('opacity-70', Boolean(isBusy));
                if (isBusy) {
                    this.topSaveButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>সেভ হচ্ছে...</span>';
                } else {
                    this.topSaveButton.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> <span>সেভ করুন</span>';
                }
            }
        },

        flashSaveButtonSuccess() {
            if (this.saveButton) {
                this.saveButton.classList.add('showing-success');
                this.saveButton.textContent = 'Saved!';
            }
            if (this.topSaveButton) {
                this.topSaveButton.innerHTML = '<i class="fa-solid fa-check"></i> <span>সফলভাবে সেভ হয়েছে!</span>';
                this.topSaveButton.classList.remove('bg-indigo-600', 'hover:bg-indigo-700');
                this.topSaveButton.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
            }

            // Floating Toast notification
            const toast = document.createElement('div');
            toast.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl text-white shadow-xl bg-emerald-600 font-bold transition-all duration-300 text-sm flex items-center gap-2';
            toast.innerHTML = '<i class="fa-solid fa-circle-check"></i> <span>ল্যান্ডিং পেজ সফলভাবে সেভ হয়েছে!</span>';
            document.body.appendChild(toast);
            setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 2500);

            window.clearTimeout(saveButtonFlashTimer);
            saveButtonFlashTimer = window.setTimeout(() => {
                if (this.saveButton) {
                    this.saveButton.classList.remove('showing-success');
                    if (!saveInProgress) this.saveButton.textContent = this.saveButtonDefaultLabel;
                }
                if (this.topSaveButton) {
                    this.topSaveButton.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> <span>সেভ করুন</span>';
                    this.topSaveButton.classList.remove('bg-emerald-600', 'hover:bg-emerald-700');
                    this.topSaveButton.classList.add('bg-indigo-600', 'hover:bg-indigo-700');
                }
            }, 2000);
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
            return window.EditorPayloadHelper?.sanitizeSlugForPreview(val) || '';
        },

        updateLiveSlugPreview() {
            window.EditorPayloadHelper?.updateLiveSlugPreview(this.liveSlugPreview, this.filenameInput);
        },

        lockFilenameInput() {
            if (this.originalFilenameInput && this.filenameInput) this.originalFilenameInput.value = this.filenameInput.value.trim();
            this.updateLiveSlugPreview();
        },

        updatePageTitleAfterSave(filename) {
            window.EditorPayloadHelper?.updatePageTitleAfterSave(this.pageTitleHeading, filename);
        },

        updateUrlAfterSave(filename) {
            window.EditorPayloadHelper?.updateUrlAfterSave(filename);
        },

        buildSavePayload() {
            return window.EditorPayloadHelper?.buildSavePayload(this.form) || null;
        },

        async saveLandingPage({ reason = 'auto', force = false } = {}) {
            if (saveInProgress) { queuedSaveReason = reason; return; }

            const currentFilename = this.filenameInput?.value?.trim() || '';
            const origFilename = this.originalFilenameInput?.value?.trim() || '';
            const isSlugChanged = Boolean(currentFilename && origFilename && currentFilename !== origFilename);

            if (!force && !isSlugChanged && !hasPendingChanges) {
                this.setSaveStatus('saved', 'All changes saved');
                return;
            }

            window.clearTimeout(autoSaveTimerId);
            autoSaveTimerId = null;

            if (!currentFilename) {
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

                const errToast = document.createElement('div');
                errToast.className = 'fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl text-white shadow-xl bg-red-600 font-bold transition-all duration-300 text-sm flex items-center gap-2';
                errToast.innerHTML = `<i class="fa-solid fa-triangle-exclamation"></i> <span>সেভ ব্যর্থ হয়েছে: ${error.message || 'Please try again.'}</span>`;
                document.body.appendChild(errToast);
                setTimeout(() => { errToast.style.opacity = '0'; setTimeout(() => errToast.remove(), 300); }, 3500);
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
