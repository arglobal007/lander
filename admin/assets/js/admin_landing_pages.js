/**
 * Admin Landing Pages Client Controller (Zero-Reload SPA Architecture)
 * Handles profile assignments, tracking toggles, duplication, deletion, renaming, and previews
 * with 100% in-place DOM updates and resilient Turbo SPA event delegation.
 * 
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.999.91
 */

(function (window, document) {
    'use strict';

    if (window.__adminLandingPagesBound) return;
    window.__adminLandingPagesBound = true;

    function getCsrfToken() {
        return window.LANDING_PAGES_CONFIG?.csrfToken || '';
    }

    function showToast(msg, type = 'info') {
        const toast = document.createElement('div');
        toast.textContent = msg;
        toast.className = `fixed bottom-5 right-5 z-50 px-4 py-2 rounded-lg text-white shadow-lg transition-all duration-300 ${
            type === 'success' ? 'bg-green-600' : 'bg-red-600'
        }`;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }
    window.showLandingToast = showToast;

    function reindexTableRows() {
        document.querySelectorAll('tbody tr').forEach((tr, idx) => {
            if (tr.children[0]) tr.children[0].textContent = String(idx + 1);
        });
    }

    function updateRowFilenameInDom(row, newFile) {
        if (window.AdminLandingPagesRename) {
            window.AdminLandingPagesRename.updateRowFilenameInDom(row, newFile);
        }
    }

    async function sendPostRequest(data) {
        try {
            const res = await fetch('landing_pages.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams(data)
            });
            const result = await res.json();
            showToast((result.success ? '✅ ' : '❌ ') + result.message, result.success ? 'success' : 'error');
        } catch (err) {
            showToast('❌ Error occurred', 'error');
        }
    }

    let targetDeleteFile = '';

    const updateModalSlugPreview = (input, previewEl) => {
        let val = (input?.value || '').trim();
        if (val.endsWith('.php')) val = val.slice(0, -4);
        val = val.toLowerCase().replace(/[^a-z0-9\-]+/g, '-').replace(/\-+/g, '-').replace(/^\-+|\-+$/g, '');
        if (previewEl) previewEl.textContent = val ? `🔗 লিংক: /landing/${val}` : '';
    };

    document.addEventListener('input', (e) => {
        if (e.target.id === 'renameNewSlugInput') {
            const previewEl = document.getElementById('renameLivePreview');
            updateModalSlugPreview(e.target, previewEl);
        }
    });

    document.addEventListener('click', async (e) => {
        // 1. Phone Frame Preview
        const previewBtn = e.target.closest('.phone-preview-trigger');
        if (previewBtn) {
            if (typeof window.openPhonePreview === 'function') {
                window.openPhonePreview(previewBtn.dataset.previewUrl || '', previewBtn.dataset.previewFile || '', false);
            }
            return;
        }

        // 2. Copy Live Ad Link
        const copyBtn = e.target.closest('.copy-link-btn');
        if (copyBtn) {
            const fullUrl = new URL(copyBtn.dataset.copyUrl || '', window.location.href).href;
            try {
                await navigator.clipboard.writeText(fullUrl);
                showToast('✅ লাইভ লিংক কপি হয়েছে: ' + fullUrl, 'success');
            } catch (err) {
                window.prompt('লিংকটি কপি করুন:', fullUrl);
            }
            return;
        }

        // 3. Duplicate Page
        const dupBtn = e.target.closest('.duplicate-page-btn');
        if (dupBtn) {
            const sourceFile = dupBtn.dataset.duplicateFile || '';
            const entered = window.prompt('নতুন ডুপ্লিকেট ল্যান্ডিং পেজের নাম দিন:', sourceFile.replace(/\.php$/i, '') + '-copy');
            if (!entered || !entered.trim()) return;
            try {
                const res = await fetch('landing_pages.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ action: 'duplicate_page', filename: sourceFile, new_filename: entered.trim() })
                });
                const result = await res.json();
                if (result.success) {
                    showToast('✅ ' + result.message, 'success');
                    const sourceRow = dupBtn.closest('tr');
                    const tbody = sourceRow?.parentElement;
                    if (sourceRow && tbody && result.new_filename) {
                        const clonedRow = sourceRow.cloneNode(true);
                        const srcCheckout = sourceRow.querySelector('.checkout-assign-select')?.value;
                        updateRowFilenameInDom(clonedRow, result.new_filename);
                        const cSel = clonedRow.querySelector('.checkout-assign-select');
                        if (cSel && srcCheckout !== undefined) cSel.value = srcCheckout;
                        tbody.appendChild(clonedRow);
                        reindexTableRows();
                    }
                } else {
                    showToast('❌ ' + (result.message || 'ডুপ্লিকেট ব্যর্থ হয়েছে'), 'error');
                }
            } catch (err) {
                showToast('❌ সার্ভার এরর ঘটেছে', 'error');
            }
            return;
        }

        // 4. Delete Page Prompt
        const delBtn = e.target.closest('.delete-btn');
        if (delBtn) {
            targetDeleteFile = delBtn.dataset.file || '';
            const deleteMessage = document.getElementById('deleteMessage');
            const deleteModal = document.getElementById('deleteModal');
            if (deleteMessage) deleteMessage.textContent = `Are you sure you want to delete "${targetDeleteFile}"?`;
            if (deleteModal) deleteModal.classList.remove('hidden');
            return;
        }

        // Cancel Delete
        if (e.target.closest('#cancelDelete')) {
            document.getElementById('deleteModal')?.classList.add('hidden');
            return;
        }

        // Confirm Delete
        const confirmDeleteBtn = e.target.closest('#confirmDelete');
        if (confirmDeleteBtn) {
            if (!targetDeleteFile) return;
            confirmDeleteBtn.disabled = true;
            confirmDeleteBtn.textContent = 'মুছে ফেলা হচ্ছে...';
            try {
                const formData = new FormData();
                formData.append('action', 'delete_page');
                formData.append('file', targetDeleteFile);
                formData.append('csrf_token', getCsrfToken());
                const res = await fetch('landing_pages.php', { method: 'POST', body: formData }).then(r => r.json());
                if (res?.success) {
                    document.getElementById('deleteModal')?.classList.add('hidden');
                    document.querySelectorAll('.delete-btn').forEach(b => {
                        if (b.dataset.file === targetDeleteFile) {
                            const row = b.closest('tr');
                            if (row) {
                                row.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
                                row.style.opacity = '0';
                                row.style.transform = 'scale(0.98)';
                                setTimeout(() => { row.remove(); reindexTableRows(); }, 180);
                            }
                        }
                    });
                    showToast('✅ ' + res.message, 'success');
                } else {
                    showToast('❌ ' + (res?.message || 'Delete failed'), 'error');
                }
            } catch (err) {
                showToast('❌ মুছে ফেলতে ব্যর্থ হয়েছে', 'error');
            } finally {
                confirmDeleteBtn.disabled = false;
                confirmDeleteBtn.textContent = 'Delete';
            }
            return;
        }

        // 5. Rename Slug Modal
        const renBtn = e.target.closest('.rename-page-btn');
        if (renBtn) {
            const file = renBtn.dataset.renameFile || '';
            const renameOldFileInput = document.getElementById('renameOldFile');
            const renameCurrentLabel = document.getElementById('renameCurrentLabel');
            const renameNewSlugInput = document.getElementById('renameNewSlugInput');
            const renameLivePreview = document.getElementById('renameLivePreview');
            const renameModal = document.getElementById('renameModal');

            if (renameOldFileInput) renameOldFileInput.value = file;
            if (renameCurrentLabel) renameCurrentLabel.textContent = file;
            if (renameNewSlugInput) renameNewSlugInput.value = file.endsWith('.php') ? file.slice(0, -4) : file;
            updateModalSlugPreview(renameNewSlugInput, renameLivePreview);
            if (renameModal) renameModal.classList.remove('hidden');
            return;
        }

        // Cancel Rename
        if (e.target.closest('#cancelRename')) {
            document.getElementById('renameModal')?.classList.add('hidden');
            return;
        }

        // Confirm Rename
        const confirmRenameBtn = e.target.closest('#confirmRename');
        if (confirmRenameBtn) {
            if (window.AdminLandingPagesRename) {
                const renameOldFileInput = document.getElementById('renameOldFile');
                const renameNewSlugInput = document.getElementById('renameNewSlugInput');
                const renameModal = document.getElementById('renameModal');
                window.AdminLandingPagesRename.handleRename(renameOldFileInput, renameNewSlugInput, renameModal, confirmRenameBtn, showToast);
            }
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
            if (label) label.textContent = isEnabled ? 'Active' : 'Off';
            await sendPostRequest({ action: 'toggle_tracking', filename: e.target.dataset.filename, status: isEnabled ? 0 : 1 });
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.getElementById('deleteModal')?.classList.add('hidden');
            document.getElementById('renameModal')?.classList.add('hidden');
        }
    });

})(window, document);
