/**
 * Landing Page Editor - Monaco Code & Mode Manager
 * Manages Monaco IDE initialization, bidirectional visual-to-code syncing, and section modal code editor.
 * Strictly < 240 lines (Rule 3 compliant: safe buffer target ~200 lines).
 *
 * @package Khajurabazar
 * @version 3.382.0
 */

(function (window) {
    'use strict';

    const DEFAULT_SECTION_HTML = `<section class="py-12 bg-white">\n  <div class="container mx-auto px-4">\n    <h2 class="text-3xl font-semibold text-gray-800">New Section</h2>\n    <p class="mt-3 text-gray-600">Replace this content with your custom markup.</p>\n  </div>\n</section>`;

    const MonacoCodeManager = {
        monacoEditor: null, sectionModalEditor: null, activeSectionBlock: null,
        currentMode: 'code', codeModeUnsyncedChanges: false, lastVisualHtml: '',
        suppressEditorChangeEvent: false,

        init() {
            const get = id => document.getElementById(id);
            [['textarea', 'content'], ['editorContainer', 'code-editor'], ['fallbackNotice', 'editor-fallback'],
             ['codeWrapper', 'code-editor-wrapper'], ['visualWrapper', 'visual-canvas-wrapper'],
             ['editorModeInput', 'editor-mode-input'], ['sectionEditorModal', 'section-editor-modal'],
             ['sectionEditorContainer', 'section-editor-container'], ['sectionEditorSaveBtn', 'section-editor-save']
            ].forEach(([k, id]) => { this[k] = get(id); });
            this.modeButtons = document.querySelectorAll('[data-editor-mode]');
            this.lastVisualHtml = this.textarea ? this.textarea.value : '';
            this.initModeButtons();
            this.initSortable();
            this.initMonaco();
            this.initSectionEditorModalEvents();
        },

        showFallbackNotice() { this.fallbackNotice?.classList.remove('hidden'); },
        hideFallbackNotice() { this.fallbackNotice?.classList.add('hidden'); },

        getEditorContent() {
            return this.monacoEditor ? this.monacoEditor.getValue() : (this.textarea ? this.textarea.value : '');
        },

        setEditorContent(value) {
            if (this.monacoEditor) {
                this.suppressEditorChangeEvent = true;
                this.monacoEditor.setValue(value ?? '');
                this.suppressEditorChangeEvent = false;
            } else if (this.textarea) {
                this.textarea.value = value ?? '';
            }
        },

        updateModeButtons() {
            this.modeButtons.forEach((btn) => {
                const isAct = btn.dataset.editorMode === this.currentMode;
                ['bg-indigo-600', 'text-white', 'shadow'].forEach(c => btn.classList.toggle(c, isAct));
                ['bg-white', 'text-gray-600'].forEach(c => btn.classList.toggle(c, !isAct));
                btn.setAttribute('aria-pressed', String(isAct));
            });
        },

        syncEditorModeInput() {
            if (this.editorModeInput) this.editorModeInput.value = this.currentMode;
        },

        syncVisualToCode() {
            const sections = window.VisualSectionBuilder.serializeCanvasToJSON();
            if (!sections.length) return null;
            const compiled = window.VisualSectionBuilder.compileSectionsToHtml(sections);
            if (!compiled.trim()) return null;

            let finalCode = compiled;
            const cur = this.getEditorContent() || (this.textarea ? this.textarea.value : '') || '';
            const fM = cur.indexOf('<!-- section:start -->'), lM = cur.lastIndexOf('<!-- section:end -->');
            if (fM !== -1 && lM !== -1 && lM >= fM) {
                finalCode = cur.substring(0, fM) + compiled + cur.substring(lM + '<!-- section:end -->'.length);
            }

            this.setEditorContent(finalCode);
            if (this.textarea) this.textarea.value = finalCode;
            this.lastVisualHtml = finalCode;
            this.codeModeUnsyncedChanges = false;
            return finalCode;
        },

        setEditorMode(mode, options = {}) {
            if (!mode || mode === this.currentMode) return;
            const skipConfirm = Boolean(options.skipConfirm);

            if (mode === 'visual' && this.currentMode === 'code') {
                if (this.codeModeUnsyncedChanges && !skipConfirm) {
                    if (!window.confirm('Switching to Visual Mode will rebuild the canvas from your latest code. Continue?')) return;
                }
                const editorValue = this.getEditorContent(), visualCanvas = document.getElementById('visual-canvas');
                if (this.codeModeUnsyncedChanges || (visualCanvas && visualCanvas.children.length === 0)) {
                    window.VisualSectionBuilder.renderCanvasFromCode(editorValue);
                    this.codeModeUnsyncedChanges = false;
                    this.lastVisualHtml = editorValue;
                }
                this.codeWrapper?.classList.add('hidden');
                this.visualWrapper?.classList.remove('hidden');
            } else if (mode === 'code' && this.currentMode === 'visual') {
                const compiled = this.syncVisualToCode();
                if (compiled && this.textarea) this.textarea.value = compiled;
                this.visualWrapper?.classList.add('hidden');
                this.codeWrapper?.classList.remove('hidden');
            }

            this.currentMode = mode;
            this.syncEditorModeInput();
            this.updateModeButtons();
        },

        initModeButtons() {
            this.modeButtons.forEach((btn) => {
                btn.addEventListener('click', () => this.setEditorMode(btn.dataset.editorMode));
            });
            this.updateModeButtons();
        },

        ensureSectionEditorInstance() {
            if (!this.sectionEditorContainer) return null;
            if (typeof monaco === 'undefined') {
                alert('Code editor is still loading. Please try again in a moment.');
                return null;
            }
            if (!this.sectionModalEditor) {
                this.sectionModalEditor = monaco.editor.create(this.sectionEditorContainer, {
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
            this.sectionEditorModal?.classList.remove('hidden');
            this.sectionEditorModal?.classList.add('flex');
            setTimeout(() => editorInstance.layout(), 50);
        },

        closeSectionEditor() {
            this.sectionEditorModal?.classList.add('hidden');
            this.sectionEditorModal?.classList.remove('flex');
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
        },

        initSectionEditorModalEvents() {
            this.sectionEditorModal?.querySelectorAll('[data-close-section-editor]')?.forEach(btn => btn.addEventListener('click', () => this.closeSectionEditor()));
            this.sectionEditorModal?.addEventListener('click', (e) => { if (e.target === this.sectionEditorModal) this.closeSectionEditor(); });
            this.sectionEditorSaveBtn?.addEventListener('click', () => this.saveSectionEditorChanges());
        },

        initSortable() {
            const visualCanvas = document.getElementById('visual-canvas');
            if (typeof Sortable === 'undefined' || !visualCanvas) return;
            Sortable.create(visualCanvas, {
                animation: 150, handle: '.drag-handle', ghostClass: 'bg-indigo-50',
                onSort: () => window.VisualCanvasManager.handleVisualMutation(),
            });
        },

        initMonaco() {
            if (typeof require !== 'function') { this.showFallbackNotice(); return; }
            require.config({ paths: { 'vs': 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.43.0/min/vs' } });
            require(['vs/editor/editor.main'], () => {
                this.monacoEditor = monaco.editor.create(this.editorContainer, {
                    value: this.textarea.value, language: 'php', theme: 'vs-dark',
                    automaticLayout: true, fontSize: 15, minimap: { enabled: true }, scrollBeyondLastLine: false,
                });
                this.editorContainer.classList.remove('hidden');
                this.textarea.classList.add('hidden');
                this.hideFallbackNotice();
                this.lastVisualHtml = this.monacoEditor.getValue();

                this.monacoEditor.onDidChangeModelContent(() => {
                    if (this.suppressEditorChangeEvent) return;
                    if (this.currentMode === 'code') {
                        this.codeModeUnsyncedChanges = true;
                        window.EditorStateManager.markDirty('code');
                    }
                });
            }, (error) => {
                console.error('Monaco editor failed to load', error);
                this.showFallbackNotice();
            });
        }
    };

    window.MonacoCodeManager = MonacoCodeManager;
    window.setEditorMode = (mode, opt) => MonacoCodeManager.setEditorMode(mode, opt);
})(window);
