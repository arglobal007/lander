/**
 * Admin Landing Pages - Multi-Pixel Tracking Controller Module
 * Handles opening modal, filtering, and assigning tracking profiles to landing pages.
 * Supports both Native DOM loads and Turbo SPA navigation via resilient event delegation.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.999.91
 */

(function (window, document) {
    'use strict';

    if (window.__adminLandingPagesTrackingBound) return;
    window.__adminLandingPagesTrackingBound = true;

    function getModal() {
        return document.getElementById('assignTrackingModal');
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
        const selectedCountLabel = modal.querySelector('#assignTrackingSelectedCount');
        const checkedCount = modal.querySelectorAll('.tracking-profile-checkbox:checked').length;
        if (selectedCountLabel) {
            selectedCountLabel.textContent = `${checkedCount}টি নির্বাচিত`;
        }
    }

    function openModal(filename, assignedIds = []) {
        const modal = getModal();
        if (!modal) return;

        const filenameInput = modal.querySelector('#assignTrackingFilename');
        const targetTitle = modal.querySelector('#assignTrackingTargetTitle');
        const searchInput = modal.querySelector('#trackingSearchInput');
        const checkboxItems = modal.querySelectorAll('.tracking-checkbox-item');
        const checkboxes = modal.querySelectorAll('.tracking-profile-checkbox');

        if (filenameInput) filenameInput.value = filename;
        if (targetTitle) targetTitle.textContent = filename;
        if (searchInput) searchInput.value = '';

        checkboxItems.forEach(item => item.classList.remove('hidden'));

        checkboxes.forEach(cb => {
            const pId = parseInt(cb.value, 10);
            cb.checked = assignedIds.includes(pId);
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
        // 1. Open Tracking Modal Trigger
        const btn = e.target.closest('.assign-tracking-btn');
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
        if (e.target.closest('#closeAssignTrackingModal') || e.target.closest('#cancelAssignTracking')) {
            closeModal();
            return;
        }

        // 3. Select All Tracking Profiles
        if (e.target.closest('#btnSelectAllTracking')) {
            const modal = getModal();
            if (!modal) return;
            modal.querySelectorAll('.tracking-checkbox-item:not(.hidden) .tracking-profile-checkbox').forEach(cb => {
                cb.checked = true;
            });
            updateCounter();
            return;
        }

        // 4. Deselect All Tracking Profiles
        if (e.target.closest('#btnDeselectAllTracking')) {
            const modal = getModal();
            if (!modal) return;
            modal.querySelectorAll('.tracking-checkbox-item:not(.hidden) .tracking-profile-checkbox').forEach(cb => {
                cb.checked = false;
            });
            updateCounter();
            return;
        }

        // 5. Save Tracking Profiles
        const saveBtn = e.target.closest('#saveAssignTracking');
        if (saveBtn) {
            const modal = getModal();
            if (!modal) return;
            const filenameInput = modal.querySelector('#assignTrackingFilename');
            const filename = filenameInput?.value || '';
            if (!filename) return;

            const selectedIds = Array.from(modal.querySelectorAll('.tracking-profile-checkbox:checked'))
                .map(cb => parseInt(cb.value, 10))
                .filter(id => id > 0);

            window.AdminLandingPagesTrackingSync?.saveAssignments({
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
        if (e.target.matches('.tracking-profile-checkbox')) {
            updateCounter();
        }
    });

    // Delegated Live Search Filter
    document.addEventListener('input', (e) => {
        if (e.target.id === 'trackingSearchInput') {
            const modal = getModal();
            if (!modal) return;
            const query = (e.target.value || '').toLowerCase().trim();
            modal.querySelectorAll('.tracking-checkbox-item').forEach(item => {
                const name = item.dataset.tpName || '';
                const pixel = item.dataset.tpPixel || '';
                if (!query || name.includes(query) || pixel.includes(query)) {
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
