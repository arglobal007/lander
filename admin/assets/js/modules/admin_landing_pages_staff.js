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
    btnSave?.addEventListener('click', () => {
        const filename = filenameInput?.value || '';
        if (!filename) return;

        const selectedIds = Array.from(document.querySelectorAll('.staff-emp-checkbox:checked'))
            .map(cb => parseInt(cb.value, 10))
            .filter(id => id > 0);

        window.AdminLandingPagesStaffSync?.saveAssignments({ filename, selectedIds, btnSave, closeModal, notify });
    });
});
