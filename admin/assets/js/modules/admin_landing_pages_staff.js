/**
 * Admin Landing Pages - Staff Multi-Assignment Controller Module
 * Handles assigning one or more employees to specific landing pages.
 * Supports both Native DOM loads and Turbo SPA navigation via resilient event delegation.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.999.91
 */

(function (window, document) {
    'use strict';

    if (window.__adminLandingPagesStaffBound) return;
    window.__adminLandingPagesStaffBound = true;

    function getModal() {
        return document.getElementById('assignStaffModal');
    }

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

    function updateCounter() {
        const modal = getModal();
        if (!modal) return;
        const selectedCountLabel = modal.querySelector('#assignStaffSelectedCount');
        const checkedCount = modal.querySelectorAll('.staff-emp-checkbox:checked').length;
        if (selectedCountLabel) {
            selectedCountLabel.textContent = `${checkedCount} জন নির্বাচিত`;
        }
    }

    function openModal(filename, assignedIds = []) {
        const modal = getModal();
        if (!modal) return;

        const filenameInput = modal.querySelector('#assignStaffFilename');
        const targetTitle = modal.querySelector('#assignStaffTargetTitle');
        const searchInput = modal.querySelector('#staffSearchInput');
        const checkboxItems = modal.querySelectorAll('.staff-checkbox-item');
        const checkboxes = modal.querySelectorAll('.staff-emp-checkbox');

        if (filenameInput) filenameInput.value = filename;
        if (targetTitle) targetTitle.textContent = filename;
        if (searchInput) searchInput.value = '';

        checkboxItems.forEach(item => item.classList.remove('hidden'));

        checkboxes.forEach(cb => {
            const empId = parseInt(cb.value, 10);
            cb.checked = assignedIds.includes(empId);
        });

        updateCounter();
        modal.classList.remove('hidden');
    }

    function closeModal() {
        const modal = getModal();
        if (modal) modal.classList.add('hidden');
    }

    // Delegated Global Click Dispatcher
    document.addEventListener('click', (e) => {
        // 1. Open Staff Modal Trigger
        const btn = e.target.closest('.assign-staff-btn');
        if (btn) {
            const filename = btn.dataset.filename || '';
            let assignedIds = [];
            try {
                assignedIds = JSON.parse(btn.dataset.assignedIds || '[]');
            } catch (err) {
                assignedIds = [];
            }
            openModal(filename, assignedIds);
            return;
        }

        // 2. Close Modal Buttons
        if (e.target.closest('#closeAssignStaffModal') || e.target.closest('#cancelAssignStaff')) {
            closeModal();
            return;
        }

        // 3. Select All Staff
        if (e.target.closest('#btnSelectAllStaff')) {
            const modal = getModal();
            if (!modal) return;
            modal.querySelectorAll('.staff-checkbox-item:not(.hidden) .staff-emp-checkbox').forEach(cb => {
                cb.checked = true;
            });
            updateCounter();
            return;
        }

        // 4. Deselect All Staff
        if (e.target.closest('#btnDeselectAllStaff')) {
            const modal = getModal();
            if (!modal) return;
            modal.querySelectorAll('.staff-checkbox-item:not(.hidden) .staff-emp-checkbox').forEach(cb => {
                cb.checked = false;
            });
            updateCounter();
            return;
        }

        // 5. Save Staff Assignments
        const saveBtn = e.target.closest('#saveAssignStaff');
        if (saveBtn) {
            const modal = getModal();
            if (!modal) return;
            const filenameInput = modal.querySelector('#assignStaffFilename');
            const filename = filenameInput?.value || '';
            if (!filename) return;

            const selectedIds = Array.from(modal.querySelectorAll('.staff-emp-checkbox:checked'))
                .map(cb => parseInt(cb.value, 10))
                .filter(id => id > 0);

            window.AdminLandingPagesStaffSync?.saveAssignments({
                filename,
                selectedIds,
                btnSave: saveBtn,
                closeModal,
                notify
            });
        }
    });

    // Delegated Change Dispatcher for Checkboxes
    document.addEventListener('change', (e) => {
        if (e.target.matches('.staff-emp-checkbox')) {
            updateCounter();
        }
    });

    // Delegated Live Search Filter
    document.addEventListener('input', (e) => {
        if (e.target.id === 'staffSearchInput') {
            const modal = getModal();
            if (!modal) return;
            const query = (e.target.value || '').toLowerCase().trim();
            modal.querySelectorAll('.staff-checkbox-item').forEach(item => {
                const name = item.dataset.empName || '';
                const meta = item.dataset.empMeta || '';
                if (!query || name.includes(query) || meta.includes(query)) {
                    item.classList.remove('hidden');
                } else {
                    item.classList.add('hidden');
                }
            });
        }
    });

    // Escape Key Handler
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modal = getModal();
            if (modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        }
    });

})(window, document);
