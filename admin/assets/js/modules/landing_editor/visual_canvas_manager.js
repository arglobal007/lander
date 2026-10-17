/**
 * Landing Page Editor - Visual Phone Frame Canvas Manager
 * Handles Phone Frame rendering, section drag & drop, inline text editing, and image/video modal hooks.
 *
 * @package Khajurabazar
 * @version 3.386.0
 */

(function (window) {
    'use strict';

    const HIDDEN_SECTION_CLASS = 'section-is-hidden';
    const SECTION_PLACEHOLDER_HTML = '<div class="text-sm text-gray-500 italic text-center py-6">New Section: Click "Edit Code" to add content.</div>';
    let sectionLabelCounter = 0, pendingDeleteBlock = null;

    const VisualCanvasManager = {
        init() {
            const get = id => document.getElementById(id);
            [['visualCanvas', 'visual-canvas'], ['visualCanvasOuter', 'visual-canvas-outer'],
             ['visualEmptyState', 'visual-empty-state'], ['canvasNotch', 'canvas-notch'],
             ['canvasHomeBar', 'canvas-home-bar'], ['canvasDeviceMobileBtn', 'canvas-device-mobile-btn'],
             ['canvasDeviceDesktopBtn', 'canvas-device-desktop-btn'], ['pageStructureInput', 'page-structure-json'],
             ['sectionLibraryModal', 'section-library-modal'], ['sectionLibraryFrame', 'section-library-frame'],
             ['deleteModal', 'delete-confirmation-modal']].forEach(([k, id]) => { this[k] = get(id); });
            this.initDeviceSwitcher();
        },

        initDeviceSwitcher() {
            this.canvasDeviceMobileBtn?.addEventListener('click', () => this.setCanvasDevice('mobile'));
            this.canvasDeviceDesktopBtn?.addEventListener('click', () => this.setCanvasDevice('desktop'));
        },

        setCanvasDevice(mode) {
            if (!this.visualCanvasOuter) return;
            const isMobile = mode === 'mobile';
            this.visualCanvasOuter.className = isMobile
                ? 'transition-all duration-300 max-w-[440px] mx-auto p-4 sm:p-5 bg-slate-900/5 rounded-[45px] border-[6px] border-slate-800 shadow-2xl relative'
                : 'transition-all duration-300 w-full max-w-none p-4 bg-slate-50 rounded-2xl border border-dashed border-gray-300 relative';
            this.canvasNotch?.classList.toggle('hidden', !isMobile);
            this.canvasHomeBar?.classList.toggle('hidden', !isMobile);
            [this.canvasDeviceMobileBtn, this.canvasDeviceDesktopBtn].forEach((btn, idx) => {
                if (!btn) return;
                const active = idx === 0 ? isMobile : !isMobile;
                btn.classList.toggle('bg-indigo-600', active);
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('text-slate-600', !active);
            });
        },

        generateSectionId: (() => {
            let counter = 0;
            return () => `section-${Date.now().toString(36)}-${++counter}`;
        })(),

        syncLabelCounterWithCanvas() {
            if (this.visualCanvas) sectionLabelCounter = this.visualCanvas.children.length;
        },

        nextSectionLabel() { return `Section ${Math.max(1, ++sectionLabelCounter)}`; },

        updateVisualEmptyState() {
            if (!this.visualEmptyState) return;
            this.visualEmptyState.classList.toggle('hidden', !!(this.visualCanvas && this.visualCanvas.children.length > 0));
        },

        handleVisualMutation() {
            this.updateVisualEmptyState();
            this.syncLabelCounterWithCanvas();
            this.serializeCanvasToJSON?.();
            window.EditorStateManager?.markDirty('visual');
        },

        buildSafeVisualPreviewHtml(rawHtml) {
            const trimmed = (typeof rawHtml === 'string' ? rawHtml : '').trim();
            if (!trimmed) return SECTION_PLACEHOLDER_HTML;
            let safeHtml = trimmed;
            if (/checkout_section\.php|baby_katha_render_landing_checkout|landing_checkout_helper\.php/i.test(safeHtml)) {
                safeHtml = safeHtml.replace(/<\?php[\s\S]*?\?>/gi, '<div class="my-3 p-5 bg-emerald-50 border-2 border-dashed border-emerald-300 rounded-2xl text-center space-y-2"><div class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-white shadow"><i class="fa-solid fa-cart-shopping"></i></div><h4 class="font-bold text-emerald-900 text-base">অটো চেকআউট অর্ডার ফর্ম (Auto Checkout Section)</h4><p class="text-xs text-emerald-700">লাইভ পেজে এখানে নির্ধারিত Checkout Profile অনুযায়ী প্রোডাক্ট ও অর্ডার ফর্ম প্রদর্শিত হবে।</p></div>');
            } else {
                safeHtml = safeHtml.replace(/<\?php[\s\S]*?\?>/gi, '<span class="inline-block px-2 py-0.5 text-xs font-mono bg-amber-100 text-amber-800 rounded border border-amber-300">[PHP Dynamic Block]</span>');
            }
            return safeHtml.replace(/<form\b([^>]*)>/gi, '<div data-simulated-form="true"$1>').replace(/<\/form>/gi, '</div>');
        },

        extractCleanSectionHtml(contentEl) {
            return window.VisualCanvasInteractivity?.extractCleanSectionHtml(contentEl) ?? '';
        },

        refreshVisualSectionControls(block, contentEl, rawSourceEl) {
            window.VisualCanvasInteractivity?.refreshVisualSectionControls(block, contentEl, rawSourceEl, () => this.handleVisualMutation());
        },

        attachVisualSectionInteractivity(block, contentEl, rawSourceEl) {
            window.VisualCanvasInteractivity?.attachVisualSectionInteractivity(block, contentEl, rawSourceEl, () => this.handleVisualMutation());
        },

        setBlockVisibility(block, status) {
            if (!block) return;
            const isHidden = status === 'hidden';
            block.dataset.visibilityStatus = isHidden ? 'hidden' : 'visible';
            [HIDDEN_SECTION_CLASS, 'opacity-50', 'ring-2', 'ring-amber-400'].forEach(c => block.classList.toggle(c, isHidden));
            block.querySelector('.section-hidden-badge')?.classList.toggle('hidden', !isHidden);

            const toggleBtn = block.querySelector('.toggle-visibility');
            if (toggleBtn) {
                toggleBtn.querySelector('i')?.classList.toggle('fa-eye', isHidden);
                toggleBtn.querySelector('i')?.classList.toggle('fa-eye-slash', !isHidden);
                const label = isHidden ? 'Show section' : 'Hide section';
                ['title', 'aria-label'].forEach(attr => toggleBtn.setAttribute(attr, label));
                toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            }
        },

        openDeleteModal(block) {
            if (!this.deleteModal) { block?.remove(); this.handleVisualMutation(); return; }
            pendingDeleteBlock = block;
            this.deleteModal.classList.replace('hidden', 'flex');
        },

        closeDeleteModal() {
            pendingDeleteBlock = null;
            this.deleteModal?.classList.replace('flex', 'hidden');
        },

        getPendingDeleteBlock() { return pendingDeleteBlock; }
    };

    window.VisualCanvasManager = VisualCanvasManager;
})(window);
