/**
 * Admin Landing Pages - Staff Multi-Assignment Controller Module
 * Handles assigning one or more employees to specific landing pages.
 *
 * FAANG Modular Architecture - khajurabazar.store
 */

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('assignStaffModal');
    if (!modal) return;

    const filenameInput = document.getElementById('assignStaffFilename');
    const targetTitle = document.getElementById('assignStaffTargetTitle');
    const selectedCountLabel = document.getElementById('assignStaffSelectedCount');
    const searchInput = document.getElementById('staffSearchInput');
    const btnSelectAll = document.getElementById('btnSelectAllStaff');
    const btnDeselectAll = document.getElementById('btnDeselectAllStaff');
    const btnClose = document.getElementById('closeAssignStaffModal');
    const btnCancel = document.getElementById('cancelAssignStaff');
    const btnSave = document.getElementById('saveAssignStaff');
    const checkboxItems = document.querySelectorAll('.staff-checkbox-item');
    const checkboxes = document.querySelectorAll('.staff-emp-checkbox');

    // Local Toast Fallback
    function notify(msg, type = 'success') {
        if (typeof window.showLandingToast === 'function') {
            window.showLandingToast(msg, type);
            return;
        }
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

    // Update Counter
    function updateCounter() {
        const checkedCount = document.querySelectorAll('.staff-emp-checkbox:checked').length;
        if (selectedCountLabel) {
            selectedCountLabel.textContent = `${checkedCount} জন নির্বাচিত`;
        }
    }

    // Open Modal
    function openModal(filename, assignedIds = []) {
        if (!modal) return;
        if (filenameInput) filenameInput.value = filename;
        if (targetTitle) targetTitle.textContent = filename;
        if (searchInput) searchInput.value = '';

        // Reset visibility
        checkboxItems.forEach(item => item.classList.remove('hidden'));

        // Check assigned checkboxes
        checkboxes.forEach(cb => {
            const empId = parseInt(cb.value, 10);
            cb.checked = assignedIds.includes(empId);
        });

        updateCounter();
        modal.classList.remove('hidden');
    }

    // Close Modal
    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
    }

    // Delegated click handler for row buttons (supports dynamically duplicated/renamed rows)
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.assign-staff-btn');
        if (!btn) return;
        const filename = btn.dataset.filename || '';
        let assignedIds = [];
        try {
            assignedIds = JSON.parse(btn.dataset.assignedIds || '[]');
        } catch (err) {
            assignedIds = [];
        }
        openModal(filename, assignedIds);
    });

    // Checkbox changes
    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateCounter);
    });

    // Search filter
    searchInput?.addEventListener('input', (e) => {
        const query = (e.target.value || '').toLowerCase().trim();
        checkboxItems.forEach(item => {
            const name = item.dataset.empName || '';
            const meta = item.dataset.empMeta || '';
            if (!query || name.includes(query) || meta.includes(query)) {
                item.classList.remove('hidden');
            } else {
                item.classList.add('hidden');
            }
        });
    });

    // Select All (visible only)
    btnSelectAll?.addEventListener('click', () => {
        checkboxItems.forEach(item => {
            if (!item.classList.contains('hidden')) {
                const cb = item.querySelector('.staff-emp-checkbox');
                if (cb) cb.checked = true;
            }
        });
        updateCounter();
    });

    // Deselect All (visible only)
    btnDeselectAll?.addEventListener('click', () => {
        checkboxItems.forEach(item => {
            if (!item.classList.contains('hidden')) {
                const cb = item.querySelector('.staff-emp-checkbox');
                if (cb) cb.checked = false;
            }
        });
        updateCounter();
    });

    // Close events
    btnClose?.addEventListener('click', closeModal);
    btnCancel?.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Save Assignments via AJAX
    btnSave?.addEventListener('click', async () => {
        const filename = filenameInput?.value || '';
        if (!filename) return;

        const selectedIds = Array.from(document.querySelectorAll('.staff-emp-checkbox:checked'))
            .map(cb => parseInt(cb.value, 10))
            .filter(id => id > 0);

        btnSave.disabled = true;
        btnSave.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>সংরক্ষণ হচ্ছে...</span>';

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
                notify('✅ ' + (res.message || 'কর্মীদের সফলভাবে অ্যাসাইন করা হয়েছে!'), 'success');
                
                // Update Table Row DOM
                const safeFileKey = filename.replace(/[^a-zA-Z0-9_-]/g, '_');
                const badgesBox = document.querySelector(`.staff-badges-box[data-file-key="${safeFileKey}"]`);
                const rowBtn = document.querySelector(`.assign-staff-btn[data-filename="${filename}"]`);

                if (badgesBox) {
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
                }

                if (rowBtn) {
                    rowBtn.dataset.assignedIds = JSON.stringify(selectedIds);
                    const labelSpan = rowBtn.querySelector('.btn-staff-label');
                    if (labelSpan) {
                        labelSpan.textContent = selectedIds.length > 0 
                            ? `স্টাফ পরিবর্তন (${selectedIds.length})` 
                            : '+ স্টাফ অ্যাসাইন';
                    }
                }

                closeModal();
            } else {
                notify('❌ ' + (res?.message || 'সংরক্ষণ ব্যর্থ হয়েছে'), 'error');
            }
        } catch (e) {
            console.error(e);
            notify('❌ নেটওয়ার্ক এরর ঘটেছে। আবার চেষ্টা করুন।', 'error');
        } finally {
            btnSave.disabled = false;
            btnSave.innerHTML = '<i class="fa-solid fa-check"></i> <span>সংরক্ষণ করুন</span>';
        }
    });
});
