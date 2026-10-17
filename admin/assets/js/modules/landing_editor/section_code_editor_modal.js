/**
 * Landing Page Editor - Section Code Editor Modal
 * Manages the Monaco instance inside the section markup modal for editing individual sections.
 * @package Khajurabazar
 * @version 3.414.0
 */

(function (window) {
    'use strict';

    const DEFAULT_SECTION_HTML = `<section class="py-12 bg-white">\n  <div class="container mx-auto px-4">\n    <h2 class="text-3xl font-semibold text-gray-800">New Section</h2>\n    <p class="mt-3 text-gray-600">Replace this content with your custom markup.</p>\n  </div>\n</section>`;

    const SectionCodeEditorModal = {
        sectionModalEditor: null,
        activeSectionBlock: null,

        init() {
            this.modal = document.getElementById('section-editor-modal');
            this.container = document.getElementById('section-editor-container');
            this.saveBtn = document.getElementById('section-editor-save');

            this.modal?.querySelectorAll('[data-close-section-editor]')?.forEach(btn => btn.addEventListener('click', () => this.closeSectionEditor()));
            this.modal?.addEventListener('click', (e) => { if (e.target === this.modal) this.closeSectionEditor(); });
            this.saveBtn?.addEventListener('click', () => this.saveSectionEditorChanges());
        },

        ensureSectionEditorInstance() {
            if (!this.container) return null;
            if (typeof monaco === 'undefined') {
                alert('Code editor is still loading. Please try again in a moment.');
                return null;
            }
            if (!this.sectionModalEditor) {
                this.sectionModalEditor = monaco.editor.create(this.container, {
                    value: '', language: 'html', theme: 'vs-dark', automaticLayout: true,
                    fontSize: 14, minimap: { enabled: false }, scrollBeyondLastLine: false,
                });
            }
            return this.sectionModalEditor;
        },

        openSectionEditor(sectionBlock) {
            if (!sectionBlock) return;
            const editorInstance = this.ensureSectionEditorInstance();
            if (!editorInstance) return;

            this.activeSectionBlock = sectionBlock;
            const rawSourceEl = sectionBlock.querySelector('.section-raw-source'), contentEl = sectionBlock.querySelector('.section-block-content');
            const isPlaceholder = sectionBlock.dataset.isPlaceholder === 'true';
            const existingHtml = (rawSourceEl ? rawSourceEl.value : (contentEl?.innerHTML ?? '')).trim();
            const startingValue = isPlaceholder ? DEFAULT_SECTION_HTML : (existingHtml || DEFAULT_SECTION_HTML);

            editorInstance.setValue(startingValue);
            this.modal?.classList.remove('hidden');
            this.modal?.classList.add('flex');
            setTimeout(() => editorInstance.layout(), 50);
        },

        closeSectionEditor() {
            this.modal?.classList.add('hidden');
            this.modal?.classList.remove('flex');
            this.activeSectionBlock = null;
            this.sectionModalEditor?.setValue('');
        },

        saveSectionEditorChanges() {
            if (!this.activeSectionBlock || !this.sectionModalEditor) { this.closeSectionEditor(); return; }
            const rawSourceEl = this.activeSectionBlock.querySelector('.section-raw-source');
            const contentEl = this.activeSectionBlock.querySelector('.section-block-content');
            if (!contentEl) { this.closeSectionEditor(); return; }

            const newMarkup = this.sectionModalEditor.getValue(), trimmedMarkup = (newMarkup || '').trim();
            const finalMarkup = trimmedMarkup || DEFAULT_SECTION_HTML;
            if (rawSourceEl) rawSourceEl.value = finalMarkup;
            contentEl.innerHTML = window.VisualCanvasManager.buildSafeVisualPreviewHtml(finalMarkup);
            this.activeSectionBlock.dataset.isPlaceholder = trimmedMarkup === '' ? 'true' : 'false';
            window.VisualCanvasManager.refreshVisualSectionControls(this.activeSectionBlock, contentEl, rawSourceEl);
            window.VisualCanvasManager.handleVisualMutation();
            this.closeSectionEditor();
        }
    };

    window.SectionCodeEditorModal = SectionCodeEditorModal;
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => SectionCodeEditorModal.init());
    } else {
        SectionCodeEditorModal.init();
    }
})(window);
