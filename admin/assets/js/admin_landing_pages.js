/**
 * Admin Landing Pages Client Controller (Zero-Reload SPA Architecture)
 * Handles profile assignments, tracking toggles, duplication, deletion, renaming, and previews
 * with 100% in-place DOM updates and zero full-page reloads.
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.349.0
 */

document.addEventListener('DOMContentLoaded', () => {
    const config = window.LANDING_PAGES_CONFIG || {}, csrfToken = config.csrfToken || '';

    function showToast(msg, type = 'info') {
        const toast = document.createElement('div');
        toast.textContent = msg;
        toast.className = `fixed bottom-5 right-5 z-50 px-4 py-2 rounded-lg text-white shadow-lg transition-all duration-300 ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
        document.body.appendChild(toast);
        setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 300); }, 2500);
    }
    window.showLandingToast = showToast;

    function reindexTableRows() {
        document.querySelectorAll('tbody tr').forEach((tr, idx) => { if (tr.children[0]) tr.children[0].textContent = String(idx + 1); });
    }

    function updateRowFilenameInDom(row, newFile) {
        if (!row || !newFile) return;
        const safeKey = newFile.replace(/[^a-zA-Z0-9_-]/g, '_'), encoded = encodeURIComponent(newFile);
        if (row.children[1]) row.children[1].textContent = newFile;
        row.querySelectorAll('[data-filename]').forEach(el => { el.dataset.filename = newFile; });

        const staffCell = row.querySelector('[id^="staff-col-"]');
        if (staffCell) staffCell.id = `staff-col-${safeKey}`;
        const badgesBox = row.querySelector('.staff-badges-box');
        if (badgesBox) badgesBox.dataset.fileKey = safeKey;

        const setAttr = (sel, k, v) => { const el = row.querySelector(sel); if (el) el.dataset[k] = v; };
        setAttr('.phone-preview-trigger', 'previewFile', newFile);
        setAttr('.phone-preview-trigger', 'previewUrl', `../landing/${encoded}`);
        setAttr('.copy-link-btn', 'copyUrl', `../landing/${encoded}`);
        setAttr('.rename-page-btn', 'renameFile', newFile);
        setAttr('.duplicate-page-btn', 'duplicateFile', newFile);
        setAttr('.delete-btn', 'file', newFile);

        row.querySelectorAll('a[href]').forEach(a => {
            const href = a.getAttribute('href') || '';
            if (href.startsWith('../landing/')) a.setAttribute('href', `../landing/${encoded}`);
            else if (href.includes('edit_landing_page.php')) a.setAttribute('href', `edit_landing_page.php?page=${encoded}&mode=edit`);
        });
    }

    async function sendPostRequest(data) {
        try {
            const res = await fetch('landing_pages.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams(data) });
            const result = await res.json();
            showToast((result.success ? '✅ ' : '❌ ') + result.message, result.success ? 'success' : 'error');
        } catch (err) { showToast('❌ Error occurred', 'error'); }
    }

    const deleteModal = document.getElementById('deleteModal'), confirmDeleteBtn = document.getElementById('confirmDelete');
    const cancelDeleteBtn = document.getElementById('cancelDelete'), deleteMessage = document.getElementById('deleteMessage');
    let targetDeleteFile = '';

    const renameModal = document.getElementById('renameModal'), renameOldFileInput = document.getElementById('renameOldFile');
    const renameCurrentLabel = document.getElementById('renameCurrentLabel'), renameNewSlugInput = document.getElementById('renameNewSlugInput');
    const renameLivePreview = document.getElementById('renameLivePreview'), cancelRenameBtn = document.getElementById('cancelRename'), confirmRenameBtn = document.getElementById('confirmRename');

    const updateModalSlugPreview = () => {
        let val = (renameNewSlugInput?.value || '').trim();
        if (val.endsWith('.php')) val = val.slice(0, -4);
        val = val.toLowerCase().replace(/[^a-z0-9\-]+/g, '-').replace(/\-+/g, '-').replace(/^\-+|\-+$/g, '');
        if (renameLivePreview) renameLivePreview.textContent = val ? `🔗 লিংক: /landing/${val}` : '';
    };
    renameNewSlugInput?.addEventListener('input', updateModalSlugPreview);

    document.addEventListener('click', async (e) => {
        const previewBtn = e.target.closest('.phone-preview-trigger');
        if (previewBtn) {
            if (typeof window.openPhonePreview === 'function') window.openPhonePreview(previewBtn.dataset.previewUrl || '', previewBtn.dataset.previewFile || '', false);
            return;
        }

        const copyBtn = e.target.closest('.copy-link-btn');
        if (copyBtn) {
            const fullUrl = new URL(copyBtn.dataset.copyUrl || '', window.location.href).href;
            try { await navigator.clipboard.writeText(fullUrl); showToast('✅ লাইভ লিংক কপি হয়েছে: ' + fullUrl, 'success'); }
            catch (err) { window.prompt('লিংকটি কপি করুন:', fullUrl); }
            return;
        }

        const dupBtn = e.target.closest('.duplicate-page-btn');
        if (dupBtn) {
            const sourceFile = dupBtn.dataset.duplicateFile || '';
            const entered = window.prompt('নতুন ডুপ্লিকেট ল্যান্ডিং পেজের নাম দিন:', sourceFile.replace(/\.php$/i, '') + '-copy');
            if (!entered || !entered.trim()) return;
            try {
                const res = await fetch('landing_pages.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'duplicate_page', filename: sourceFile, new_filename: entered.trim() }) });
                const result = await res.json();
                if (result.success) {
                    showToast('✅ ' + result.message, 'success');
                    const sourceRow = dupBtn.closest('tr'), tbody = sourceRow?.parentElement;
                    if (sourceRow && tbody && result.new_filename) {
                        const clonedRow = sourceRow.cloneNode(true);
                        const srcCheckout = sourceRow.querySelector('.checkout-assign-select')?.value, srcTracking = sourceRow.querySelector('.tracking-assign-select')?.value;
                        updateRowFilenameInDom(clonedRow, result.new_filename);
                        const cSel = clonedRow.querySelector('.checkout-assign-select'); if (cSel && srcCheckout !== undefined) cSel.value = srcCheckout;
                        const tSel = clonedRow.querySelector('.tracking-assign-select'); if (tSel && srcTracking !== undefined) tSel.value = srcTracking;
                        tbody.appendChild(clonedRow); reindexTableRows();
                    }
                } else { showToast('❌ ' + (result.message || 'ডুপ্লিকেট ব্যর্থ হয়েছে'), 'error'); }
            } catch (err) { showToast('❌ সার্ভার এরর ঘটেছে', 'error'); }
            return;
        }

        const delBtn = e.target.closest('.delete-btn');
        if (delBtn) {
            targetDeleteFile = delBtn.dataset.file || '';
            if (deleteMessage) deleteMessage.textContent = `Are you sure you want to delete "${targetDeleteFile}"?`;
            if (deleteModal) deleteModal.classList.remove('hidden');
            return;
        }

        const renBtn = e.target.closest('.rename-page-btn');
        if (renBtn) {
            const file = renBtn.dataset.renameFile || '';
            if (renameOldFileInput) renameOldFileInput.value = file;
            if (renameCurrentLabel) renameCurrentLabel.textContent = file;
            if (renameNewSlugInput) renameNewSlugInput.value = file.endsWith('.php') ? file.slice(0, -4) : file;
            updateModalSlugPreview();
            if (renameModal) renameModal.classList.remove('hidden');
        }
    });

    document.addEventListener('change', async (e) => {
        if (e.target.matches('.checkout-assign-select')) {
            await sendPostRequest({ action: 'assign_profile', filename: e.target.dataset.filename, profile_id: e.target.value });
        } else if (e.target.matches('.tracking-assign-select')) {
            await sendPostRequest({ action: 'assign_tracking_profile', filename: e.target.dataset.filename, profile_id: e.target.value });
        } else if (e.target.matches('.tracking-toggle')) {
            const isEnabled = e.target.checked;
            const label = e.target.closest('label')?.querySelector('.status-text');
            if (label) label.textContent = isEnabled ? 'Enabled' : 'Disabled';
            await sendPostRequest({ action: 'toggle_tracking', filename: e.target.dataset.filename, status: isEnabled ? 0 : 1 });
        }
    });

    cancelDeleteBtn?.addEventListener('click', () => deleteModal?.classList.add('hidden'));

    confirmDeleteBtn?.addEventListener('click', async () => {
        if (!targetDeleteFile) return;
        confirmDeleteBtn.disabled = true; confirmDeleteBtn.textContent = 'মুছে ফেলা হচ্ছে...';
        try {
            const formData = new FormData();
            formData.append('action', 'delete_page'); formData.append('file', targetDeleteFile); formData.append('csrf_token', csrfToken);
            const res = await fetch('landing_pages.php', { method: 'POST', body: formData }).then(r => r.json());
            if (res?.success) {
                deleteModal?.classList.add('hidden');
                document.querySelectorAll('.delete-btn').forEach(b => {
                    if (b.dataset.file === targetDeleteFile) {
                        const row = b.closest('tr');
                        if (row) {
                            row.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
                            row.style.opacity = '0'; row.style.transform = 'scale(0.98)';
                            setTimeout(() => { row.remove(); reindexTableRows(); }, 180);
                        }
                    }
                });
                showToast('✅ ' + res.message, 'success');
            } else { showToast('❌ ' + (res?.message || 'Delete failed'), 'error'); }
        } catch (err) { showToast('❌ মুছে ফেলতে ব্যর্থ হয়েছে', 'error'); }
        finally { confirmDeleteBtn.disabled = false; confirmDeleteBtn.textContent = 'Delete'; }
    });

    cancelRenameBtn?.addEventListener('click', () => renameModal?.classList.add('hidden'));

    confirmRenameBtn?.addEventListener('click', async () => {
        const oldFile = renameOldFileInput?.value.trim() || '', newSlug = renameNewSlugInput?.value.trim() || '';
        if (!newSlug) return showToast('❌ নতুন স্লাগ লিখুন।', 'error');
        confirmRenameBtn.disabled = true; confirmRenameBtn.textContent = 'রিনেম হচ্ছে...';
        try {
            const res = await fetch('ajax_rename_landing_page.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ old_filename: oldFile, new_slug: newSlug })
            }).then(r => r.json());

            if (res?.success) {
                renameModal?.classList.add('hidden');
                const updatedFilename = res.new_filename || (newSlug.endsWith('.php') ? newSlug : `${newSlug}.php`);
                document.querySelectorAll('.rename-page-btn').forEach(b => {
                    if (b.dataset.renameFile === oldFile) updateRowFilenameInDom(b.closest('tr'), updatedFilename);
                });
                showToast('✅ ' + (res.message || 'সফলভাবে রিনেম হয়েছে!'), 'success');
            } else { showToast('❌ ' + (res?.message || 'রিনেম ব্যর্থ হয়েছে'), 'error'); }
        } catch (err) { showToast('❌ নেটওয়ার্ক এরর। আবার চেষ্টা করুন।', 'error'); }
        finally { confirmRenameBtn.disabled = false; confirmRenameBtn.textContent = 'রিনেম ও সেভ'; }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { deleteModal?.classList.add('hidden'); renameModal?.classList.add('hidden'); }
    });
});
