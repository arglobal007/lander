/**
 * Landing Page Editor - Section Toolbar & Controls Builder
 * Constructs toolbar header, reordering, duplicate, visibility, and deletion controls.
 * @package Khajurabazar
 * @version 3.413.0
 */

(function (window) {
    'use strict';

    const SectionToolbarBuilder = {
        buildToolbar(block, rawSourceEl, options = {}, callbacks = {}) {
            const header = document.createElement('div');
            header.className = 'section-block-toolbar flex flex-wrap items-center justify-between gap-2 px-3 py-2 bg-slate-50 border-b border-slate-200';
            
            const labelGroup = document.createElement('div');
            labelGroup.className = 'flex items-center gap-1.5 flex-1 min-w-[120px]';

            const labelIcon = document.createElement('i');
            labelIcon.className = 'fa-solid fa-tag text-xs text-indigo-500';

            const labelInput = document.createElement('div');
            labelInput.className = 'section-label-input flex-1 text-xs sm:text-sm font-semibold text-gray-800 px-2 py-1 rounded border border-transparent bg-white/70 hover:border-indigo-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 outline-none cursor-text truncate';
            labelInput.setAttribute('contenteditable', 'true');
            labelInput.setAttribute('spellcheck', 'false');
            labelGroup.append(labelIcon, labelInput);

            const controls = document.createElement('div');
            controls.className = 'flex flex-wrap items-center gap-1 text-xs font-semibold';

            const makeBtn = (html, cls, title = '', aria = null) => {
                const b = document.createElement('button');
                b.type = 'button'; b.className = cls; b.innerHTML = html;
                if (title) b.title = title;
                if (aria !== null) b.setAttribute('aria-pressed', aria);
                return b;
            };

            const moveBtn = (dir, icon, title) => {
                const b = makeBtn(`<i class="fa-solid fa-${icon}"></i>`, 'px-2 py-1 rounded text-slate-600 bg-white border border-slate-200 hover:bg-slate-100', title);
                b.addEventListener('click', () => {
                    const canvas = callbacks.getCanvas ? callbacks.getCanvas() : null;
                    const sibling = dir === 'up' ? block.previousElementSibling : block.nextElementSibling;
                    if (sibling && canvas) {
                        canvas.insertBefore(dir === 'up' ? block : sibling, dir === 'up' ? sibling : block);
                        block.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        window.VisualCanvasManager?.handleVisualMutation();
                    }
                });
                return b;
            };

            const dragHandle = document.createElement('span');
            dragHandle.className = 'drag-handle cursor-move select-none text-slate-600 px-2 py-1 border border-slate-300 rounded bg-white hover:bg-slate-100';
            dragHandle.title = 'Drag to reorder';
            dragHandle.innerHTML = '<i class="fa-solid fa-grip-vertical"></i>';

            const moveUpBtn = moveBtn('up', 'arrow-up', 'উপরে নিন (Move Up)');
            const moveDownBtn = moveBtn('down', 'arrow-down', 'নিচে নিন (Move Down)');
            const cloneBtn = makeBtn('<i class="fa-regular fa-copy"></i>', 'px-2 py-1 rounded text-emerald-700 bg-emerald-50 border border-emerald-200 hover:bg-emerald-100', 'কপি করুন (Duplicate Section)');
            const visibilityBtn = makeBtn('<i class="fa-solid fa-eye-slash"></i>', 'toggle-visibility px-2 py-1 rounded text-amber-700 bg-amber-100 hover:bg-amber-200', 'Hide section', 'false');
            const editBtn = makeBtn('<i class="fa-solid fa-code mr-1"></i>Edit', 'edit-section px-2.5 py-1 rounded text-indigo-700 bg-indigo-100 hover:bg-indigo-200');
            const deleteBtn = makeBtn('<i class="fa-solid fa-trash-can"></i>', 'delete-section px-2 py-1 rounded text-red-600 bg-red-50 hover:bg-red-100', 'মুছে ফেলুন (Delete)');

            cloneBtn.addEventListener('click', () => callbacks.onClone?.(block, rawSourceEl));
            deleteBtn.addEventListener('click', () => window.VisualCanvasManager?.openDeleteModal(block));
            editBtn.addEventListener('click', () => window.MonacoCodeManager?.openSectionEditor(block));
            visibilityBtn.addEventListener('click', () => {
                const nextState = block.dataset.visibilityStatus === 'hidden' ? 'visible' : 'hidden';
                window.VisualCanvasManager?.setBlockVisibility(block, nextState);
                window.VisualCanvasManager?.handleVisualMutation();
            });

            labelInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); labelInput.blur(); } });
            labelInput.addEventListener('blur', () => {
                const newLabel = labelInput.textContent.trim() || block.dataset.label || window.VisualCanvasManager?.nextSectionLabel();
                block.dataset.label = newLabel; labelInput.textContent = newLabel;
                window.VisualCanvasManager?.handleVisualMutation();
            });

            const resolvedLabel = (typeof options.label === 'string' && options.label.trim() !== '') ? options.label.trim() : window.VisualCanvasManager?.nextSectionLabel();
            block.dataset.label = resolvedLabel; labelInput.textContent = resolvedLabel;

            controls.append(dragHandle, moveUpBtn, moveDownBtn, cloneBtn, visibilityBtn, editBtn, deleteBtn);
            header.append(labelGroup, controls);
            return header;
        }
    };

    window.SectionToolbarBuilder = SectionToolbarBuilder;
})(window);
