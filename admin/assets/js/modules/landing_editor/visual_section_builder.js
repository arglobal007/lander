/**
 * Landing Page Editor - Visual Section Builder & Serializer
 * Creates section DOM blocks, handles toolbar controls (reorder, clone, delete, edit), and builds HTML/JSON.
 * @package Khajurabazar
 * @version 3.387.0
 */

(function (window) {
    'use strict';

    const SECTION_MARKER_REGEX = /<!--\s*section:start\s*-->([\s\S]*?)<!--\s*section:end\s*-->/gi;
    const SECTION_PLACEHOLDER_HTML = '<div class="text-sm text-gray-500 italic text-center py-6">New Section: Click "Edit Code" to add content.</div>';

    const VisualSectionBuilder = {
        init() {
            const get = id => document.getElementById(id);
            [['visualCanvas', 'visual-canvas'], ['pageStructureInput', 'page-structure-json'],
             ['sectionLibraryModal', 'section-library-modal'], ['sectionLibraryFrame', 'section-library-frame']].forEach(([k, id]) => { this[k] = get(id); });
        },

        createSectionBlock(sectionHtml, options = {}) {
            const { showPlaceholder = false, sectionId = null, visibility = 'visible', label = '' } = options;
            const block = document.createElement('article');
            block.className = 'section-block relative border border-gray-200 rounded-xl bg-white shadow-sm hover:shadow transition overflow-hidden';

            const normalizedId = sectionId || window.VisualCanvasManager.generateSectionId();
            block.dataset.sectionId = normalizedId;
            block.dataset.visibilityStatus = visibility || 'visible';
            const rawHtml = typeof sectionHtml === 'string' ? sectionHtml.trim() : '';
            const treatAsPlaceholder = showPlaceholder || rawHtml === '';
            block.dataset.isPlaceholder = treatAsPlaceholder ? 'true' : 'false';

            const rawSourceEl = document.createElement('textarea');
            rawSourceEl.className = 'hidden section-raw-source';
            rawSourceEl.value = treatAsPlaceholder ? '' : rawHtml;

            const header = window.SectionToolbarBuilder?.buildToolbar(block, rawSourceEl, options, {
                getCanvas: () => this.visualCanvas,
                onClone: (b, srcEl) => {
                    const cloned = this.createSectionBlock(srcEl.value || '', {
                        showPlaceholder: b.dataset.isPlaceholder === 'true',
                        visibility: b.dataset.visibilityStatus || 'visible',
                        label: (b.dataset.label || 'Section') + ' (Copy)',
                    });
                    (b.nextSibling && this.visualCanvas) ? this.visualCanvas.insertBefore(cloned, b.nextSibling) : this.visualCanvas?.appendChild(cloned);
                    cloned.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    window.VisualCanvasManager?.handleVisualMutation();
                }
            }) || document.createElement('div');

            const content = document.createElement('div');
            content.className = 'section-block-content p-3 sm:p-4 overflow-x-hidden';
            content.innerHTML = treatAsPlaceholder ? SECTION_PLACEHOLDER_HTML : window.VisualCanvasManager.buildSafeVisualPreviewHtml(rawHtml);

            const hiddenBadge = document.createElement('span');
            hiddenBadge.className = 'section-hidden-badge hidden absolute top-3 right-3 text-xs font-semibold uppercase tracking-wide bg-amber-500 text-white px-2 py-1 rounded-full shadow';
            hiddenBadge.textContent = 'Hidden';

            block.append(rawSourceEl, header, content, hiddenBadge);
            window.VisualCanvasManager.setBlockVisibility(block, block.dataset.visibilityStatus);
            window.VisualCanvasManager.attachVisualSectionInteractivity(block, content, rawSourceEl);
            return block;
        },

        addSectionHtml(sectionHtml, options = {}) {
            if (!this.visualCanvas) return null;
            const sectionBlock = this.createSectionBlock(sectionHtml, options);
            this.visualCanvas.appendChild(sectionBlock);
            window.VisualCanvasManager.updateVisualEmptyState();
            if (!options.skipScroll) sectionBlock.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return sectionBlock;
        },

        renderCanvasFromJSON(structure) {
            if (!this.visualCanvas) return;
            this.visualCanvas.innerHTML = '';
            if (Array.isArray(structure) && structure.length > 0) {
                structure.forEach((entry) => {
                    const html = (entry && typeof entry.html_code === 'string') ? entry.html_code : '';
                    this.addSectionHtml(html, {
                        sectionId: entry?.id || entry?.section_id || null,
                        visibility: entry?.visibility_status || entry?.status || 'visible',
                        label: typeof entry?.label === 'string' ? entry.label : '',
                        showPlaceholder: html.trim() === '', skipScroll: true,
                    });
                });
            }
            window.VisualCanvasManager.updateVisualEmptyState();
            this.serializeCanvasToJSON();
            window.VisualCanvasManager.syncLabelCounterWithCanvas();
        },

        renderCanvasFromCode(htmlString) {
            if (!this.visualCanvas || typeof htmlString !== 'string' || !htmlString.trim()) return false;
            SECTION_MARKER_REGEX.lastIndex = 0;
            const matches = [...htmlString.matchAll(SECTION_MARKER_REGEX)];
            if (matches.length > 0) {
                this.visualCanvas.innerHTML = '';
                matches.forEach((match) => {
                    const snippet = (match[1] ?? '').trim();
                    this.addSectionHtml(snippet, { showPlaceholder: snippet === '', skipScroll: true });
                });
                window.VisualCanvasManager.updateVisualEmptyState();
                this.serializeCanvasToJSON();
                window.VisualCanvasManager.syncLabelCounterWithCanvas();
                return true;
            }

            // Fallback for custom landing pages without explicit section markers:
            const sectionRegex = /<section[\s\S]*?<\/section>/gi;
            const secMatches = [...htmlString.matchAll(sectionRegex)];
            if (secMatches.length > 0) {
                this.visualCanvas.innerHTML = '';
                secMatches.forEach((m) => {
                    const snippet = (m[0] ?? '').trim();
                    if (snippet) this.addSectionHtml(snippet, { showPlaceholder: false, skipScroll: true });
                });
                window.VisualCanvasManager.updateVisualEmptyState();
                this.serializeCanvasToJSON();
                window.VisualCanvasManager.syncLabelCounterWithCanvas();
                return true;
            }

            // Second fallback: extract body content
            const bodyMatch = htmlString.match(/<body[^>]*>([\s\S]*?)<\/body>/i);
            const bodyContent = bodyMatch ? bodyMatch[1].trim() : htmlString.trim();
            if (bodyContent) {
                this.visualCanvas.innerHTML = '';
                this.addSectionHtml(bodyContent, { showPlaceholder: false, skipScroll: true, label: 'Main Content' });
                window.VisualCanvasManager.updateVisualEmptyState();
                this.serializeCanvasToJSON();
                window.VisualCanvasManager.syncLabelCounterWithCanvas();
                return true;
            }

            return false;
        },

        serializeCanvasToJSON(options = {}) {
            const { writeToInput = true } = options;
            if (!this.visualCanvas) {
                if (writeToInput && this.pageStructureInput) this.pageStructureInput.value = '[]';
                return [];
            }

            const sections = Array.from(this.visualCanvas.querySelectorAll('.section-block')).map((block) => {
                const isHidden = block.classList.contains('section-is-hidden') || block.dataset.visibilityStatus === 'hidden';
                const sectionId = block.dataset.sectionId || window.VisualCanvasManager.generateSectionId();
                block.dataset.sectionId = sectionId;
                const rawSourceEl = block.querySelector('.section-raw-source');
                const rawHtml = rawSourceEl ? rawSourceEl.value : (block.querySelector('.section-block-content')?.innerHTML ?? '');
                return {
                    id: sectionId,
                    label: (block.dataset.label ?? block.querySelector('.section-label-input')?.textContent ?? '').trim(),
                    html_code: block.dataset.isPlaceholder === 'true' ? '' : rawHtml,
                    visibility_status: isHidden ? 'hidden' : 'visible',
                };
            });

            if (writeToInput && this.pageStructureInput) this.pageStructureInput.value = JSON.stringify(sections);
            return sections;
        },

        compileSectionsToHtml(sections) {
            return sections
                .filter(entry => entry && (entry.visibility_status || 'visible').toLowerCase() !== 'hidden')
                .map(entry => (typeof entry.html_code === 'string' && entry.html_code.trim()) ? `<!-- section:start -->\n${entry.html_code.trim()}\n<!-- section:end -->` : '')
                .filter(Boolean).join("\n\n");
        },

        openSectionLibraryModal() {
            if (!this.sectionLibraryModal) return;
            if (this.sectionLibraryFrame && (!this.sectionLibraryFrame.src || this.sectionLibraryFrame.src === 'about:blank')) {
                this.sectionLibraryFrame.src = 'section_library.php';
            }
            this.sectionLibraryModal.classList.replace('hidden', 'flex');
        },

        closeSectionLibraryModal() {
            this.sectionLibraryModal?.classList.replace('flex', 'hidden');
        },

        addSectionToCanvas(sectionPayload) {
            const isObj = typeof sectionPayload === 'object' && sectionPayload !== null;
            const sectionHtml = isObj ? (sectionPayload.html_code || '') : String(sectionPayload || '');
            const sectionLabel = isObj ? (sectionPayload.name || '') : '';
            const block = this.addSectionHtml(sectionHtml, { showPlaceholder: !sectionHtml, label: sectionLabel });
            this.closeSectionLibraryModal();
            if (window.MonacoCodeManager?.currentMode !== 'visual') window.MonacoCodeManager?.setEditorMode('visual', { skipConfirm: true });
            window.VisualCanvasManager.handleVisualMutation();
            block?.querySelector('.section-label-input')?.focus();
        }
    };

    window.VisualSectionBuilder = VisualSectionBuilder;
    window.closeSectionLibraryModal = () => VisualSectionBuilder.closeSectionLibraryModal();
    window.addSectionToCanvas = (payload) => VisualSectionBuilder.addSectionToCanvas(payload);
})(window);
