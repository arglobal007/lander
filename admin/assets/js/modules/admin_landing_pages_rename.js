/**
 * Admin Landing Pages Rename Module
 * FAANG Modular Architecture - Safe Buffer 60-95 Lines
 */
const AdminLandingPagesRename = {
    cleanSlug(val) {
        if (!val) return '';
        let s = String(val).trim();
        if (s.endsWith('.php')) s = s.slice(0, -4);
        const bnDigits = {'০':'0','১':'1','২':'2','৩':'3','৪':'4','৫':'5','৬':'6','৭':'7','৮':'8','৯':'9'};
        s = s.replace(/[০-৯]/g, d => bnDigits[d] || d);
        return s.toLowerCase().replace(/[^a-z0-9\-]+/g, '-').replace(/\-+/g, '-').replace(/^\-+|\-+$/g, '');
    },

    updateRowFilenameInDom(container, newFile) {
        if (!container || !newFile) return;
        const safeKey = newFile.replace(/[^a-zA-Z0-9_-]/g, '_'), encoded = encodeURIComponent(newFile);
        if (container.tagName === 'TR') {
            if (container.children[1]) container.children[1].textContent = newFile;
        } else {
            const titleEl = container.querySelector('.truncate');
            if (titleEl) { titleEl.textContent = newFile; titleEl.title = newFile; }
        }
        container.querySelectorAll('[data-filename]').forEach(el => { el.dataset.filename = newFile; });

        const staffCell = container.querySelector('[id^="staff-col-"]');
        if (staffCell) staffCell.id = `staff-col-${safeKey}`;
        const badgesBox = container.querySelector('.staff-badges-box');
        if (badgesBox) badgesBox.dataset.fileKey = safeKey;

        const setAttr = (sel, k, v) => { const el = container.querySelector(sel); if (el) el.dataset[k] = v; };
        setAttr('.phone-preview-trigger', 'previewFile', newFile);
        setAttr('.phone-preview-trigger', 'previewUrl', `../landing/${encoded}`);
        setAttr('.copy-link-btn', 'copyUrl', `../landing/${encoded}`);
        setAttr('.rename-page-btn', 'renameFile', newFile);
        setAttr('.duplicate-page-btn', 'duplicateFile', newFile);
        setAttr('.delete-btn', 'file', newFile);

        container.querySelectorAll('a[href]').forEach(a => {
            const href = a.getAttribute('href') || '';
            if (href.startsWith('../landing/')) a.setAttribute('href', `../landing/${encoded}`);
            else if (href.includes('edit_landing_page.php')) a.setAttribute('href', `edit_landing_page.php?page=${encoded}&mode=edit`);
        });
    },

    updateModalSlugPreview(input, previewEl) {
        const val = this.cleanSlug(input?.value || '');
        if (previewEl) previewEl.textContent = val ? `🔗 লিংক: /landing/${val}.php` : '';
    },

    async handleRename(oldFileInput, newSlugInput, renameModal, confirmBtn, showToast) {
        const oldFile = oldFileInput?.value.trim() || '';
        const rawNew = newSlugInput?.value.trim() || '';
        const newSlug = this.cleanSlug(rawNew);
        if (!newSlug) return showToast('❌ বৈধ ইংরেজি নাম বা স্লাগ লিখুন।', 'error');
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
                const updatedFilename = res.filename || res.new_filename || `${newSlug}.php`;
                document.querySelectorAll('.rename-page-btn').forEach(b => {
                    if (b.dataset.renameFile === oldFile) {
                        const rowOrCard = b.closest('tr') || b.closest('.space-y-3');
                        if (rowOrCard) this.updateRowFilenameInDom(rowOrCard, updatedFilename);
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
