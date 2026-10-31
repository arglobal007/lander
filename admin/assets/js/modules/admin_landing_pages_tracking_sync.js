/**
 * Admin Landing Pages - Multi-Pixel Tracking Assignment AJAX Sync Helper
 * Handles AJAX mutations and live DOM badge/counter updates for tracking profiles.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.779.0
 */

(function (window) {
    'use strict';

    const AdminLandingPagesTrackingSync = {
        async saveAssignments({ filename, selectedIds, btnSave, closeModal, notify }) {
            if (!filename) return;

            if (btnSave) {
                btnSave.disabled = true;
                btnSave.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>সংরক্ষণ হচ্ছে...</span>';
            }

            try {
                const res = await fetch('landing_pages.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'assign_tracking_profile',
                        filename: filename,
                        profile_ids: JSON.stringify(selectedIds)
                    })
                }).then(r => r.json());

                if (res?.success) {
                    notify?.('✅ ' + (res.message || 'ট্র্যাকিং প্রোফাইল সফলভাবে আপডেট হয়েছে!'), 'success');
                    
                    // Update Table & Card Row DOM
                    const safeFileKey = filename.replace(/[^a-zA-Z0-9_-]/g, '_');
                    const badgesBoxes = document.querySelectorAll(`.tracking-badges-box[data-file-key="${safeFileKey}"]`);
                    const rowBtns = document.querySelectorAll(`.assign-tracking-btn[data-filename="${filename}"]`);

                    badgesBoxes.forEach(badgesBox => {
                        badgesBox.innerHTML = '';
                        const assignedList = res.profiles || [];
                        if (assignedList.length > 0) {
                            assignedList.forEach(tp => {
                                const badge = document.createElement('span');
                                badge.className = 'inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-800 border border-blue-200';
                                badge.title = tp.name || '';

                                let icons = '';
                                if (tp.meta) icons += '<i class="fa-brands fa-facebook text-[9px] text-blue-600"></i>';
                                if (tp.tiktok) icons += '<i class="fa-brands fa-tiktok text-[9px] text-slate-800"></i>';
                                if (tp.google) icons += '<i class="fa-brands fa-google text-[9px] text-amber-600"></i>';
                                if (!icons) icons = '<i class="fa-solid fa-bolt text-[8px] text-blue-600"></i>';

                                badge.innerHTML = `${icons} <span class="truncate max-w-[120px]">${tp.name}</span>`;
                                badgesBox.appendChild(badge);
                            });
                        } else {
                            badgesBox.innerHTML = '<span class="text-[10px] text-slate-400 italic no-tracking-label">কোনো পিক্সেল নেই</span>';
                        }
                    });

                    rowBtns.forEach(rowBtn => {
                        rowBtn.dataset.assignedIds = JSON.stringify(selectedIds);
                        const labelSpan = rowBtn.querySelector('.btn-tracking-label');
                        if (labelSpan) {
                            labelSpan.textContent = selectedIds.length > 0 
                                ? `পিক্সেল (${selectedIds.length})` 
                                : '+ পিক্সেল';
                        }
                    });

                    closeModal?.();
                } else {
                    notify?.('❌ ' + (res?.message || 'সংরক্ষণ ব্যর্থ হয়েছে'), 'error');
                }
            } catch (e) {
                console.error(e);
                notify?.('❌ নেটওয়ার্ক এরর ঘটেছে। আবার চেষ্টা করুন।', 'error');
            } finally {
                if (btnSave) {
                    btnSave.disabled = false;
                    btnSave.innerHTML = '<i class="fa-solid fa-check"></i> <span>সংরক্ষণ করুন</span>';
                }
            }
        }
    };

    window.AdminLandingPagesTrackingSync = AdminLandingPagesTrackingSync;
})(window);
