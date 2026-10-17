/**
 * Admin Landing Pages Rename Module
 * FAANG Modular Architecture - Safe Buffer 50-80 Lines
 */
const AdminLandingPagesRename = {
    updateRowFilenameInDom(row, newFile) {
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
    },

    updateModalSlugPreview(input, previewEl) {
        let val = (input?.value || '').trim();
        if (val.endsWith('.php')) val = val.slice(0, -4);
        val = val.toLowerCase().replace(/[^a-z0-9\-]+/g, '-').replace(/\-+/g, '-').replace(/^\-+|\-+$/g, '');
        if (previewEl) previewEl.textContent = val ? `🔗 লিংক: /landing/${val}` : '';
    },

    async handleRename(oldFileInput, newSlugInput, renameModal, confirmBtn, showToast) {
        const oldFile = oldFileInput?.value.trim() || '', newSlug = newSlugInput?.value.trim() || '';
        if (!newSlug) return showToast('❌ নতুন স্লাগ লিখুন।', 'error');
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'রিনেম হচ্ছে...';
        }
        try {
            const res = await fetch('ajax_rename_landing_page.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ old_filename: oldFile, new_slug: newSlug })
            }).then(r => r.json());

            if (res?.success) {
                renameModal?.classList.add('hidden');
                const updatedFilename = res.new_filename || (newSlug.endsWith('.php') ? newSlug : `${newSlug}.php`);
                document.querySelectorAll('.rename-page-btn').forEach(b => {
                    if (b.dataset.renameFile === oldFile) {
                        this.updateRowFilenameInDom(b.closest('tr'), updatedFilename);
                    }
                });
                showToast('✅ ' + (res.message || 'সফলভাবে রিনেম হয়েছে!'), 'success');
            } else {
                showToast('❌ ' + (res?.message || 'রিনেম ব্যর্থ হয়েছে'), 'error');
            }
        } catch (err) {
            showToast('❌ নেটওয়ার্ক এরর। আবার চেষ্টা করুন।', 'error');
        } finally {
            if (confirmBtn) {
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'রিনেম ও সেভ';
            }
        }
    }
};
window.AdminLandingPagesRename = AdminLandingPagesRename;
