/**
 * Admin Landing Pages - Staff Assignment AJAX Sync Helper
 * Handles AJAX assignment mutations and live DOM badge/counter updates.
 *
 * @package Khajurabazar
 * @version 3.415.0
 */

(function (window) {
    'use strict';

    const AdminLandingPagesStaffSync = {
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
                        action: 'assign_employees',
                        filename: filename,
                        employee_ids: JSON.stringify(selectedIds)
                    })
                }).then(r => r.json());

                if (res?.success) {
                    notify?.('✅ ' + (res.message || 'কর্মীদের সফলভাবে অ্যাসাইন করা হয়েছে!'), 'success');
                    
                    // Update Table & Card Row DOM
                    const safeFileKey = filename.replace(/[^a-zA-Z0-9_-]/g, '_');
                    const badgesBoxes = document.querySelectorAll(`.staff-badges-box[data-file-key="${safeFileKey}"]`);
                    const rowBtns = document.querySelectorAll(`.assign-staff-btn[data-filename="${filename}"]`);

                    badgesBoxes.forEach(badgesBox => {
                        badgesBox.innerHTML = '';
                        const assignedList = res.employees || [];
                        if (assignedList.length > 0) {
                            assignedList.forEach(emp => {
                                const badge = document.createElement('span');
                                badge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200';
                                badge.innerHTML = `<i class="fa-solid fa-user-check text-[10px]"></i> ${emp.name}`;
                                badgesBox.appendChild(badge);
                            });
                        } else {
                            badgesBox.innerHTML = '<span class="text-xs text-gray-400 italic no-staff-label">কেউ অ্যাসাইন নেই</span>';
                        }
                    });

                    rowBtns.forEach(rowBtn => {
                        rowBtn.dataset.assignedIds = JSON.stringify(selectedIds);
                        const labelSpan = rowBtn.querySelector('.btn-staff-label');
                        if (labelSpan) {
                            labelSpan.textContent = selectedIds.length > 0 
                                ? `স্টাফ পরিবর্তন (${selectedIds.length})` 
                                : '+ স্টাফ অ্যাসাইন';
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

    window.AdminLandingPagesStaffSync = AdminLandingPagesStaffSync;
})(window);
