/**
 * Staff & Roles Client-Side Controller (FAANG-Grade Modular JS)
 * Orchestrates modal states, interactive landing page chips, live search, and employee dashboard drawer.
 * Strictly < 240 lines (Global Modular Rule 3).
 * @version 3.0.0
 */
document.addEventListener('DOMContentLoaded', () => {
    const $ = id => document.getElementById(id);
    const employeeModal = $('employeeModal'), employeeForm = $('employeeForm');
    const employeeModalTitle = $('employeeModalTitle'), employeeActionField = $('employeeActionField');
    const employeeIdField = $('employeeIdField'), passwordFieldGroup = $('passwordFieldGroup');
    const passwordInput = $('employeePassword'), passwordHelpText = $('passwordHelpText');
    const togglePasswordVisibility = $('togglePasswordVisibility'), togglePasswordIcon = $('togglePasswordIcon');
    const togglePasswordText = $('togglePasswordText'), addEmployeeBtn = $('addEmployeeBtn');
    const deleteModal = $('deleteModal'), deleteEmployeeName = $('deleteEmployeeName');
    const deleteEmployeeIdField = $('deleteEmployeeIdField'), deleteEmployeeForm = $('deleteEmployeeForm');
    const employeeDashboardModal = $('employeeDashboardModal'), employeeDashboardContent = $('employeeDashboardContent');
    const employeeDashboardTitle = $('employeeDashboardTitle'), employeeDashboardSubtitle = $('employeeDashboardSubtitle');
    const employeeDashboardOverlay = employeeDashboardModal?.querySelector('[data-dashboard-overlay]') ?? null;

    let activeDashboardRequestId = 0;
    const defaultDashboardSubtitle = 'Select an employee to load their dashboard.';

    const lpCheckboxes = () => document.querySelectorAll('.lp-checkbox');
    const lpItemCards = () => document.querySelectorAll('.lp-item-card');
    const lpSelectedBadge = $('lpSelectedBadge'), lpSearchInput = $('lpSearchInput');
    const lpSelectAllBtn = $('lpSelectAllBtn'), lpDeselectAllBtn = $('lpDeselectAllBtn');

    const updateLpUI = () => {
        let count = 0;
        const allCards = lpItemCards();
        allCards.forEach((card) => {
            const cb = card.querySelector('.lp-checkbox'), pill = card.querySelector('.lp-status-pill');
            const isChecked = cb && cb.checked;
            if (isChecked) count++;
            card.className = `lp-item-card flex items-center justify-between p-2 rounded-lg border ${isChecked ? 'border-indigo-400 bg-indigo-50/70' : 'border-gray-200 bg-white hover:border-indigo-300 hover:bg-indigo-50/30'} shadow-xs transition cursor-pointer select-none group`;
            if (pill) {
                pill.textContent = isChecked ? '✓ সিলেক্টেড' : 'অ্যাসাইন করুন';
                pill.className = `lp-status-pill text-[10px] font-extrabold px-1.5 py-0.5 rounded ${isChecked ? 'bg-indigo-100 text-indigo-700' : 'text-gray-400 group-hover:text-indigo-500'} transition`;
            }
        });
        if (lpSelectedBadge) {
            lpSelectedBadge.textContent = `${count} / ${allCards.length} টি পেজ সিলেক্টেড`;
            lpSelectedBadge.className = `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold ${count > 0 ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-500'}`;
        }
    };

    if (lpSearchInput) {
        lpSearchInput.addEventListener('input', (e) => {
            const q = e.target.value.toLowerCase().trim();
            lpItemCards().forEach(card => { card.style.display = (q === '' || (card.dataset.title || '').includes(q)) ? 'flex' : 'none'; });
        });
    }

    if (lpSelectAllBtn) {
        lpSelectAllBtn.addEventListener('click', () => {
            lpItemCards().forEach(card => { if (card.style.display !== 'none') { const cb = card.querySelector('.lp-checkbox'); if (cb) cb.checked = true; } });
            updateLpUI();
        });
    }

    if (lpDeselectAllBtn) {
        lpDeselectAllBtn.addEventListener('click', () => {
            lpCheckboxes().forEach(cb => { cb.checked = false; });
            updateLpUI();
        });
    }

    document.addEventListener('change', e => { if (e.target?.classList.contains('lp-checkbox')) updateLpUI(); });

    const toggleModal = (modal, open) => {
        if (!modal) return;
        modal.classList.toggle('hidden', !open);
        modal.classList.toggle('flex', open);
        document.body.classList.toggle('overflow-hidden', open);
    };
    const closeModal = m => toggleModal(m, false), openModal = m => toggleModal(m, true);

    const resetEmployeeForm = () => {
        employeeForm?.reset();
        if (lpSearchInput) lpSearchInput.value = '';
        lpCheckboxes().forEach(cb => { cb.checked = false; });
        lpItemCards().forEach(card => { card.style.display = 'flex'; });
        updateLpUI();
    };

    const resetDashboardModal = () => {
        activeDashboardRequestId = 0;
        if (employeeDashboardTitle) employeeDashboardTitle.textContent = 'Employee Dashboard';
        if (employeeDashboardSubtitle) employeeDashboardSubtitle.textContent = defaultDashboardSubtitle;
        if (employeeDashboardContent) employeeDashboardContent.innerHTML = `<div class="p-6 text-sm text-gray-500">${defaultDashboardSubtitle}</div>`;
    };

    const closeDashboardModal = () => { closeModal(employeeDashboardModal); resetDashboardModal(); };
    resetDashboardModal();

    const resetPasswordVisibility = () => {
        if (passwordInput) passwordInput.type = 'password';
        if (togglePasswordIcon) togglePasswordIcon.className = 'fa-regular fa-eye';
        if (togglePasswordText) togglePasswordText.textContent = 'Show';
    };

    if (togglePasswordVisibility && passwordInput) {
        togglePasswordVisibility.addEventListener('click', () => {
            const isPw = passwordInput.type === 'password';
            passwordInput.type = isPw ? 'text' : 'password';
            if (togglePasswordIcon) togglePasswordIcon.className = isPw ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
            if (togglePasswordText) togglePasswordText.textContent = isPw ? 'Hide' : 'Show';
        });
    }

    const setEmployeeModal = (isEdit, btn = null) => {
        resetEmployeeForm(); resetPasswordVisibility();
        if (employeeModalTitle) employeeModalTitle.textContent = isEdit ? 'Edit Employee' : 'Add New Employee';
        if (employeeActionField) employeeActionField.value = isEdit ? 'update_employee' : 'create_employee';
        if (passwordFieldGroup) passwordFieldGroup.classList.remove('hidden');
        if (passwordInput) {
            passwordInput.required = !isEdit; passwordInput.disabled = false; passwordInput.value = '';
            passwordInput.placeholder = isEdit ? 'নতুন পাসওয়ার্ড দিন (অথবা ফাঁকা রাখুন)' : 'Min 6 characters';
        }
        if (passwordHelpText) passwordHelpText.textContent = isEdit ? 'পাসওয়ার্ড পরিবর্তন করতে চাইলে এখানে নতুন পাসওয়ার্ড লিখুন, অন্যথায় ফাঁকা রাখুন।' : 'নতুন কর্মীর জন্য লগইন পাসওয়ার্ড দিন (কমপক্ষে ৬ অক্ষর)।';

        if (isEdit && btn) {
            if (employeeIdField) employeeIdField.value = btn.dataset.id || '';
            ['Name', 'Email', 'Role'].forEach(f => {
                const input = $('employee' + f); if (input) input.value = btn.dataset[f.toLowerCase()] || '';
            });
            openModal(employeeModal);
            const formData = new FormData();
            formData.append('action', 'fetch_employee');
            formData.append('employee_id', btn.dataset.id || '');
            fetch('employees.php', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: formData })
                .then(res => res.json())
                .then(payload => {
                    if (!payload.success) return;
                    const activeIds = (payload.landing_page_ids || []).map(id => parseInt(id, 10));
                    lpCheckboxes().forEach(cb => { cb.checked = activeIds.includes(parseInt(cb.value, 10)); });
                    if (lpSearchInput) lpSearchInput.value = '';
                    lpItemCards().forEach(card => { card.style.display = 'flex'; });
                    updateLpUI();
                })
                .catch(err => console.error('Unable to fetch assignments', err));
        } else {
            if (employeeIdField) employeeIdField.value = '';
            openModal(employeeModal); $('employeeName')?.focus();
        }
    };

    const openDeleteModal = (button) => {
        if (deleteEmployeeIdField) deleteEmployeeIdField.value = button.dataset.id || '';
        if (deleteEmployeeName) deleteEmployeeName.textContent = button.dataset.name || 'this employee';
        openModal(deleteModal);
    };

    document.querySelectorAll('.view-dashboard-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const empId = btn.dataset.employeeId; if (!empId) return;
            const name = btn.dataset.employeeName || '', email = btn.dataset.employeeEmail || '';
            if (employeeDashboardTitle) employeeDashboardTitle.textContent = name ? `Employee Dashboard — ${name}` : 'Employee Dashboard';
            if (employeeDashboardSubtitle) employeeDashboardSubtitle.textContent = email || 'Loading dashboard...';
            if (employeeDashboardContent) employeeDashboardContent.innerHTML = '<div class="p-6 text-sm text-gray-500"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading dashboard...</div>';

            openModal(employeeDashboardModal);
            const reqId = ++activeDashboardRequestId;

            fetch('ajax_get_employee_view.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: new URLSearchParams({ employee_id: empId }).toString()
            })
                .then(res => res.ok ? res.text() : Promise.reject())
                .then(html => {
                    if (reqId !== activeDashboardRequestId) return;
                    if (employeeDashboardContent) employeeDashboardContent.innerHTML = html;
                    if (employeeDashboardSubtitle) employeeDashboardSubtitle.textContent = email || 'Latest orders loaded.';
                })
                .catch(() => {
                    if (reqId !== activeDashboardRequestId) return;
                    if (employeeDashboardContent) employeeDashboardContent.innerHTML = '<div class="p-6 text-sm text-red-600">Unable to load dashboard. Please try again.</div>';
                    if (employeeDashboardSubtitle) employeeDashboardSubtitle.textContent = 'Dashboard unavailable.';
                });
        });
    });

    document.querySelectorAll('.modal-close').forEach(btn => btn.addEventListener('click', () => closeModal(employeeModal)));
    document.querySelectorAll('.delete-modal-close').forEach(btn => btn.addEventListener('click', () => closeModal(deleteModal)));
    document.querySelectorAll('.dashboard-modal-close').forEach(btn => btn.addEventListener('click', closeDashboardModal));
    employeeDashboardOverlay?.addEventListener('click', closeDashboardModal);

    if (addEmployeeBtn) addEmployeeBtn.addEventListener('click', () => setEmployeeModal(false));
    document.querySelectorAll('.edit-employee-btn').forEach(btn => btn.addEventListener('click', () => setEmployeeModal(true, btn)));
    document.querySelectorAll('.delete-employee-btn').forEach(btn => btn.addEventListener('click', () => openDeleteModal(btn)));

    [employeeModal, deleteModal, employeeDashboardModal].forEach(m => {
        m?.addEventListener('click', e => { if (e.target === m) closeModal(m); });
    });

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') { closeModal(employeeModal); closeModal(deleteModal); closeDashboardModal(); }
    });

    deleteEmployeeForm?.addEventListener('submit', () => {
        const btn = deleteEmployeeForm.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
    });
});
