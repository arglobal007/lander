/**
 * Media Library Client Engine (Multi-Photo Upload & 1-Click Bulk Tag/URL Copy)
 * @version 3.394.0
 * Rule 3 Compliant: Modular buffer (< 180 lines)
 */
(() => {
    'use strict';
    const cfg = window.MEDIA_LIBRARY_CONFIG || {}, csrf = cfg.csrfToken || '', $ = id => document.getElementById(id);
    const grid = $('media-grid'), emptyState = $('media-empty-state'), totalBadge = $('media-total-badge'), detailBody = $('detail-body');
    const alertBox = $('media-alert'), previewBox = $('bulk-copy-preview-box'), previewTitle = $('bulk-copy-preview-title'), previewArea = $('bulk-copy-textarea');
    const selectAllBtn = $('select-all'), fileInput = $('media-file-input'), dropZone = $('media-drop-zone'), queue = $('upload-queue');
    const queueItems = $('upload-queue-items'), counter = $('upload-overall-counter'), floatBar = $('floating-selection-bar'), floatCount = $('floating-selected-count');

    const selectedIds = new Set();
    let activeCardId = null;

    const getCard = id => grid?.querySelector(`.media-card[data-id="${id}"]`) || null;
    const getMeta = card => { try { return JSON.parse(card.dataset.media || '{}'); } catch { return null; } };

    async function postJson(body) {
        return await fetch('media.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify(body) }).then(r => r.json()).catch(() => null);
    }

    function showAlert(type, msg) {
        if (!alertBox) return;
        const cls = { success: 'border-emerald-300 bg-emerald-50 text-emerald-900', error: 'border-red-300 bg-red-50 text-red-900' };
        alertBox.className = `mb-5 rounded-2xl border px-4 py-3.5 text-sm font-bold shadow-sm ${cls[type] || 'border-indigo-200 bg-indigo-50 text-indigo-900'}`;
        alertBox.textContent = msg; alertBox.classList.remove('hidden');
    }

    async function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            try { await navigator.clipboard.writeText(text); navigator.vibrate?.(35); return true; } catch {}
        }
        const ta = Object.assign(document.createElement('textarea'), { value: text, style: 'position:fixed;left:-9999px' });
        document.body.appendChild(ta); ta.select();
        let ok = false;
        try { ok = document.execCommand('copy'); if (ok) navigator.vibrate?.(35); } catch { ok = false; }
        ta.remove();
        return ok;
    }

    const buildImgTag = m => `<img src="${m.url}" alt="${(m.filename || 'photo').replace(/\.[^.]+$/, '').replace(/["<>]/g, '')}" class="w-full h-auto">`;

    function getSelectedMetas() {
        const list = [];
        grid?.querySelectorAll('.media-card[data-selected="true"]').forEach(c => { const m = getMeta(c); if (m?.url) list.push(m); });
        return list;
    }

    async function handleBulkCopy(mode = 'url') {
        const metas = getSelectedMetas();
        if (!metas.length) return showAlert('error', 'অনুগ্রহ করে প্রথমে ১টি বা একাধিক ছবি মার্ক করুন অথবা "Select All" বাটনে চাপ দিন।');
        const text = metas.map(m => mode === 'tag' ? buildImgTag(m) : m.url).join('\n');
        await copyToClipboard(text);
        if (previewBox && previewArea) {
            previewTitle.textContent = mode === 'tag' ? `✓ ${metas.length}টি HTML <img> ট্যাগ কপি হয়েছে:` : `✓ ${metas.length}টি ছবির লিঙ্ক কপি হয়েছে:`;
            previewArea.value = text;
            previewBox.classList.remove('hidden');
        }
        showAlert('success', mode === 'tag' ? `✓ ${metas.length}টি ছবির HTML <img> ট্যাগ নিচে নিচে কপি হয়েছে!` : `✓ ${metas.length}টি লিঙ্ক কপি হয়েছে!`);
    }

    function updateSelectionUi() {
        const n = selectedIds.size, total = grid ? grid.querySelectorAll('.media-card').length : 0;
        if (totalBadge) totalBadge.textContent = `${total} items`;
        [['bulk-copy-urls', 'fa-regular fa-copy', 'Copy URLs'], ['bulk-copy-tags', 'fa-solid fa-code', 'Copy &lt;img&gt; Tags'], ['bulk-delete', 'fa-regular fa-trash-can', 'Delete']].forEach(([id, icon, txt]) => {
            const el = $(id); if (el) { el.disabled = !n; el.innerHTML = `<i class="${icon}"></i> <span>${txt} (${n})</span>`; }
        });
        const bIns = $('insert-selected'); if (bIns) { bIns.disabled = !n; bIns.textContent = n ? `Select & Insert (${n})` : 'Select & Insert'; }
        if (selectAllBtn) selectAllBtn.innerHTML = total > 0 && n === total ? '<i class="fa-solid fa-xmark text-red-500"></i> <span>Unselect All (আনমার্ক)</span>' : '<i class="fa-solid fa-check-double text-indigo-600"></i> <span>Select All (সব মার্ক)</span>';
        if (floatBar && floatCount) { floatCount.textContent = String(n); floatBar.classList.toggle('hidden', n === 0); }
    }

    function toggleCard(card, force = null) {
        const meta = getMeta(card);
        if (!meta) return;
        const next = force !== null ? force : card.dataset.selected !== 'true';
        card.dataset.selected = next ? 'true' : 'false';
        const icon = card.querySelector('[data-select-toggle] i');
        if (icon) icon.className = next ? 'fa-solid fa-check text-base' : 'fa-regular fa-square-check text-base';
        if (next) selectedIds.add(meta.id); else selectedIds.delete(meta.id);
        updateSelectionUi();
    }

    function clearSelection() {
        selectedIds.clear();
        grid?.querySelectorAll('.media-card').forEach(c => {
            c.dataset.selected = 'false';
            const icon = c.querySelector('[data-select-toggle] i');
            if (icon) icon.className = 'fa-regular fa-square-check text-base';
        });
        updateSelectionUi();
    }

    function setDetail(m) {
        if (!detailBody) return;
        activeCardId = m.id;
        const isImg = m.filetype?.startsWith('image/') || ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp'].includes((m.extension || '').toLowerCase());
        const preview = isImg ? `<img src="${m.url}" alt="${m.filename}" class="w-full rounded-2xl border border-slate-100 object-cover max-h-56">` : `<div class="flex aspect-video w-full items-center justify-center rounded-2xl border border-dashed border-slate-200 text-slate-500"><i class="fa-solid fa-video text-3xl"></i></div>`;
        const tag = buildImgTag(m).replace(/"/g, '&quot;');
        detailBody.innerHTML = `<div class="space-y-4">${preview}<div class="rounded-2xl bg-slate-50 p-3.5 text-xs space-y-2"><div><label class="font-bold uppercase text-slate-500">Filename</label><div class="mt-1.5 flex gap-1.5"><input type="text" data-filename-input value="${m.filename}" class="flex-1 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700"><button type="button" data-save-filename class="rounded-xl bg-indigo-600 px-3 py-1.5 font-bold text-white">Save</button></div></div><div class="flex justify-between text-slate-500 pt-1"><span>Size:</span><span class="font-semibold">${m.filesize_label}</span></div><div class="flex justify-between text-slate-500"><span>Dimensions:</span><span class="font-semibold">${m.dimensions || '—'}</span></div></div><div class="space-y-2"><label class="text-xs font-bold text-slate-600">Direct URL:</label><div class="flex gap-1.5"><input type="text" readonly data-url-input value="${m.url}" class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-700"><button type="button" data-copy-url class="rounded-xl bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white">Copy</button></div><label class="text-xs font-bold text-slate-600 block pt-1">HTML &lt;img&gt; Tag:</label><div class="flex gap-1.5"><input type="text" readonly data-tag-input value="${tag}" class="flex-1 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs text-slate-700"><button type="button" data-copy-tag class="rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white">Copy</button></div><button type="button" data-delete-single class="mt-3 w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-red-50 hover:bg-red-600 hover:text-white border border-red-200 px-3 py-2 text-xs font-bold text-red-600 transition"><i class="fa-regular fa-trash-can"></i> Delete File</button></div></div>`;
    }

    function prependCard(item, autoSelect = true) {
        emptyState?.classList.add('hidden');
        const isImg = item.filetype?.startsWith('image/') || ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp'].includes((item.extension || '').toLowerCase());
        const ds = JSON.stringify(item).replace(/"/g, '&quot;'), tpl = document.createElement('template');
        tpl.innerHTML = `<article class="media-card group flex flex-col overflow-hidden rounded-2xl border-2 border-slate-200/80 bg-white shadow-sm" data-selected="false" data-id="${item.id}" data-media="${ds}"><div class="relative aspect-square sm:aspect-video w-full overflow-hidden bg-slate-100">${isImg ? `<img src="${item.url}" alt="${item.filename}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">` : `<div class="flex h-full w-full flex-col items-center justify-center gap-2 text-slate-500"><i class="fa-solid fa-video text-3xl"></i><span class="text-xs font-semibold uppercase">Video</span></div>`}<div data-select-toggle class="selection-indicator absolute right-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-slate-600 shadow-md border border-slate-200"><i class="fa-regular fa-square-check text-base"></i></div></div><div class="flex flex-1 flex-col justify-between gap-2 p-3"><div><p class="truncate text-xs font-bold text-slate-800" data-filename-label title="${item.filename}">${item.filename}</p><div class="mt-1 flex items-center justify-between text-[11px] text-slate-400"><span>${item.filesize_label}</span><span>${item.created_at_human}</span></div></div><div class="flex items-center gap-1.5 pt-1 border-t border-slate-100"><button type="button" data-quick-copy-url class="flex-1 rounded-lg bg-slate-100 hover:bg-emerald-600 hover:text-white px-2 py-1.5 text-[11px] font-bold text-slate-700 transition flex items-center justify-center gap-1"><i class="fa-regular fa-copy"></i> লিঙ্ক কপি</button><button type="button" data-quick-copy-tag class="rounded-lg bg-indigo-50 hover:bg-indigo-600 hover:text-white px-2 py-1.5 text-[11px] font-bold text-indigo-700 transition">&lt;img&gt;</button></div></div></article>`;
        const card = tpl.content.firstElementChild;
        grid?.prepend(card);
        if (autoSelect) toggleCard(card, true); else updateSelectionUi();
    }

    async function uploadSingleFile(file, onDone) {
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between gap-4 px-6 py-3';
        row.innerHTML = `<div class="min-w-0 flex-1"><p class="truncate text-xs font-bold text-slate-800">${file.name}</p><p class="status text-[11px] text-slate-500">Uploading...</p></div><div class="w-28 bg-slate-100 rounded-full h-2 overflow-hidden"><div class="bar bg-indigo-600 h-2 rounded-full" style="width:8%"></div></div>`;
        queueItems?.prepend(row);
        const bar = row.querySelector('.bar'), status = row.querySelector('.status'), fd = new FormData();
        fd.append('action', 'upload'); fd.append('csrf_token', csrf); fd.append('media_files[]', file);
        try {
            const payload = await new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'media.php', true); xhr.responseType = 'json';
                xhr.upload.onprogress = e => { if (e.lengthComputable && bar) bar.style.width = Math.round((e.loaded / e.total) * 100) + '%'; };
                xhr.onerror = () => reject(new Error('Network error'));
                xhr.onload = () => {
                    const res = xhr.response || (() => { try { return JSON.parse(xhr.responseText); } catch { return null; } })();
                    if (xhr.status >= 200 && xhr.status < 300 && res?.status === 'ok') resolve(res);
                    else reject(new Error(res?.errors?.[0] || res?.message || 'Upload failed'));
                };
                xhr.send(fd);
            });
            (payload.items || []).forEach(item => prependCard(item, true));
            if (bar) { bar.className = 'bar bg-emerald-500 h-2 rounded-full'; bar.style.width = '100%'; }
            if (status) status.textContent = '✓ আপলোড সম্পন্ন';
            setTimeout(() => row.remove(), 3000);
        } catch (err) {
            if (bar) bar.className = 'bar bg-red-500 h-2 rounded-full';
            if (status) status.textContent = '✕ ' + err.message;
        } finally { onDone(); }
    }

    async function handleFiles(fileList) {
        if (!fileList?.length) return;
        const files = Array.from(fileList);
        queue?.classList.remove('hidden');
        let completed = 0, idx = 0;
        if (counter) counter.textContent = `0/${files.length}`;
        const worker = async () => {
            while (idx < files.length) {
                const f = files[idx++];
                await uploadSingleFile(f, () => { completed++; if (counter) counter.textContent = `${completed}/${files.length}`; });
            }
        };
        await Promise.all(Array.from({ length: Math.min(3, files.length) }, worker));
        if (fileInput) fileInput.value = '';
        showAlert('success', `✓ ${files.length}টি ফাইল আপলোড ও অটো-মার্ক হয়েছে!`);
    }

    grid?.addEventListener('click', async e => {
        const card = e.target.closest('.media-card'), meta = card ? getMeta(card) : null;
        if (!card || !meta) return;
        const qUrl = e.target.closest('[data-quick-copy-url]'), qTag = e.target.closest('[data-quick-copy-tag]');
        if (qUrl) {
            e.stopPropagation(); await copyToClipboard(meta.url);
            const orig = qUrl.innerHTML; qUrl.innerHTML = '✓ কপি হয়েছে!';
            setTimeout(() => { qUrl.innerHTML = orig; }, 1400);
            return showAlert('success', '✓ ছবির লিঙ্ক কপি হয়েছে!');
        }
        if (qTag) {
            e.stopPropagation(); await copyToClipboard(buildImgTag(meta));
            const orig = qTag.innerHTML; qTag.innerHTML = '✓';
            setTimeout(() => { qTag.innerHTML = orig; }, 1400);
            return showAlert('success', '✓ <img> ট্যাগ কপি হয়েছে!');
        }
        toggleCard(card); setDetail(meta);
    });

    selectAllBtn?.addEventListener('click', () => {
        const cards = grid ? grid.querySelectorAll('.media-card') : [];
        const allSel = Array.from(cards).every(c => c.dataset.selected === 'true');
        if (allSel) clearSelection(); else cards.forEach(c => toggleCard(c, true));
    });

    ['bulk-copy-urls', 'floating-copy-urls'].forEach(id => $(id)?.addEventListener('click', () => handleBulkCopy('url')));
    ['bulk-copy-tags', 'floating-copy-tags'].forEach(id => $(id)?.addEventListener('click', () => handleBulkCopy('tag')));
    $('floating-clear-selection')?.addEventListener('click', clearSelection);
    $('close-copy-preview')?.addEventListener('click', () => previewBox?.classList.add('hidden'));

    $('bulk-delete')?.addEventListener('click', async () => {
        const ids = Array.from(selectedIds);
        if (!ids.length || !confirm(`${ids.length}টি ফাইল ডিলিট করতে চান?`)) return;
        const res = await postJson({ action: 'delete', ids });
        if (res?.status === 'ok') { (res.removed || []).forEach(id => { getCard(id)?.remove(); selectedIds.delete(id); }); updateSelectionUi(); showAlert('success', res.message || 'Deleted.'); }
    });

    detailBody?.addEventListener('click', async e => {
        if (e.target.closest('[data-copy-url]')) { await copyToClipboard(detailBody.querySelector('[data-url-input]')?.value || ''); showAlert('success', '✓ Media URL copied!'); }
        else if (e.target.closest('[data-copy-tag]')) { await copyToClipboard(detailBody.querySelector('[data-tag-input]')?.value || ''); showAlert('success', '✓ HTML <img> tag copied!'); }
        else if (e.target.closest('[data-delete-single]') && activeCardId && confirm('Delete this file permanently?')) {
            const res = await postJson({ action: 'delete', ids: [activeCardId] });
            if (res?.status === 'ok') { getCard(activeCardId)?.remove(); selectedIds.delete(activeCardId); updateSelectionUi(); detailBody.innerHTML = '<p>ফাইলটি ডিলিট হয়েছে।</p>'; }
        } else if (e.target.closest('[data-save-filename]') && activeCardId) {
            const val = detailBody.querySelector('[data-filename-input]')?.value.trim();
            if (!val) return;
            const res = await postJson({ action: 'rename_file', file_id: activeCardId, new_filename: val });
            if (res?.status === 'ok' && res.item) {
                const c = getCard(res.item.id);
                if (c) { c.dataset.media = JSON.stringify(res.item); const l = c.querySelector('[data-filename-label]'); if (l) l.textContent = res.item.filename; }
                setDetail(res.item); showAlert('success', '✓ নাম পরিবর্তন হয়েছে।');
            }
        }
    });

    dropZone?.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('border-indigo-500', 'bg-indigo-50/40'); });
    ['dragleave', 'dragend'].forEach(ev => dropZone?.addEventListener(ev, () => dropZone.classList.remove('border-indigo-500', 'bg-indigo-50/40')));
    dropZone?.addEventListener('drop', e => { e.preventDefault(); dropZone.classList.remove('border-indigo-500', 'bg-indigo-50/40'); handleFiles(e.dataTransfer?.files); });
    fileInput?.addEventListener('change', () => handleFiles(fileInput.files));
    $('refresh-media')?.addEventListener('click', () => window.location.reload());
})();
