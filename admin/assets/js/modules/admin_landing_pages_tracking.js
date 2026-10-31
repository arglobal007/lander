/**
 * Admin Landing Pages - Multi-Pixel Tracking Controller Module
 * Handles opening modal, filtering, and assigning tracking profiles to landing pages.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.779.0
 */

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('assignTrackingModal');
    if (!modal) return;

    const filenameInput = document.getElementById('assignTrackingFilename');
    const targetTitle = document.getElementById('assignTrackingTargetTitle');
    const selectedCountLabel = document.getElementById('assignTrackingSelectedCount');
    const searchInput = document.getElementById('trackingSearchInput');
    const btnSelectAll = document.getElementById('btnSelectAllTracking');
    const btnDeselectAll = document.getElementById('btnDeselectAllTracking');
    const btnClose = document.getElementById('closeAssignTrackingModal');
    const btnCancel = document.getElementById('cancelAssignTracking');
    const btnSave = document.getElementById('saveAssignTracking');
    const checkboxItems = document.querySelectorAll('.tracking-checkbox-item');
    const checkboxes = document.querySelectorAll('.tracking-profile-checkbox');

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
        const checkedCount = document.querySelectorAll('.tracking-profile-checkbox:checked').length;
        if (selectedCountLabel) {
            selectedCountLabel.textContent = `${checkedCount}টি নির্বাচিত`;
        }
    }

    function openModal(filename, assignedIds = []) {
        if (!modal) return;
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
        if (!modal) return;
        modal.classList.add('hidden');
    }

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.assign-tracking-btn');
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

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateCounter);
    });

    searchInput?.addEventListener('input', (e) => {
        const query = (e.target.value || '').toLowerCase().trim();
        checkboxItems.forEach(item => {
            const name = item.dataset.tpName || '';
            const pixel = item.dataset.tpPixel || '';
            if (!query || name.includes(query) || pixel.includes(query)) {
                item.classList.remove('hidden');
            } else {
                item.classList.add('hidden');
            }
        });
    });

    btnSelectAll?.addEventListener('click', () => {
        checkboxItems.forEach(item => {
            if (!item.classList.contains('hidden')) {
                const cb = item.querySelector('.tracking-profile-checkbox');
                if (cb) cb.checked = true;
            }
        });
        updateCounter();
    });

    btnDeselectAll?.addEventListener('click', () => {
        checkboxItems.forEach(item => {
            if (!item.classList.contains('hidden')) {
                const cb = item.querySelector('.tracking-profile-checkbox');
                if (cb) cb.checked = false;
            }
        });
        updateCounter();
    });

    btnClose?.addEventListener('click', closeModal);
    btnCancel?.addEventListener('click', closeModal);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    btnSave?.addEventListener('click', () => {
        const filename = filenameInput?.value || '';
        if (!filename) return;

        const selectedIds = Array.from(document.querySelectorAll('.tracking-profile-checkbox:checked'))
            .map(cb => parseInt(cb.value, 10))
            .filter(id => id > 0);

        window.AdminLandingPagesTrackingSync?.saveAssignments({ filename, selectedIds, btnSave, closeModal, notify });
    });
});
