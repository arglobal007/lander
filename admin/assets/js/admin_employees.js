/**
 * Staff & Roles Client-Side Controller (FAANG-Grade Modular JS)
 * Orchestrates modal states, interactive landing page chips, live search, and employee dashboard drawer.
 * Strictly 200-300 lines (Global Modular Rule 3).
 * @version 3.526.0
 */
(() => {
    if (window.__adminEmployeesDelegatedBound) { window.__adminEmployeesInit?.(); return; }
    window.__adminEmployeesDelegatedBound = true;
    const $ = id => document.getElementById(id), lpCheckboxes = () => document.querySelectorAll('.lp-checkbox'), lpItemCards = () => document.querySelectorAll('.lp-item-card');

    const updateLpUI = () => {
        let count = 0;
        const allCards = lpItemCards();
        allCards.forEach((card) => {
            const cb = card.querySelector('.lp-checkbox'), pill = card.querySelector('.lp-status-pill');
            const isChecked = cb && cb.checked;
            if (isChecked) count++;
            card.className = `lp-item-card flex items-center justify-between p-2 rounded-lg border ${isChecked ? 'border-amber-400 bg-amber-50/70' : 'border-stone-200 bg-white hover:border-amber-300 hover:bg-amber-50/30'} shadow-xs transition cursor-pointer select-none group`;
            if (pill) {
                pill.textContent = isChecked ? '✓ সিলেক্টেড' : 'অ্যাসাইন করুন';
                pill.className = `lp-status-pill text-[10px] font-extrabold px-1.5 py-0.5 rounded ${isChecked ? 'bg-amber-100 text-amber-800' : 'text-slate-400 group-hover:text-amber-700'} transition`;
            }
        });
        const badge = $('lpSelectedBadge'), footerCount = $('lpFooterSelectedCount');
        if (badge) {
            badge.textContent = `${count} / ${allCards.length} টি পেজ সিলেক্টেড`;
            badge.className = `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold ${count > 0 ? 'bg-amber-100 text-amber-800' : 'bg-stone-100 text-slate-500'}`;
        }
        if (footerCount) {
            footerCount.innerHTML = count > 0 
                ? `<span class="inline-flex items-center gap-1 text-amber-700 font-extrabold"><i class="fa-solid fa-circle-check text-xs text-amber-600"></i> ${count}টি পেজ নির্বাচিত</span>` 
                : '<span class="text-slate-400 font-medium">কোনো পেজ সিলেক্ট করা হয়নি</span>';
        }
    };

    const fbCheckboxes = () => document.querySelectorAll('.fb-page-checkbox'), fbItemCards = () => document.querySelectorAll('.fb-page-item-card');
    const updateFbUI = () => {
        let count = 0;
        const allCards = fbItemCards();
        allCards.forEach(card => {
            const cb = card.querySelector('.fb-page-checkbox');
            const isChecked = cb && cb.checked;
            if (isChecked) count++;
            card.classList.toggle('border-blue-500', !!isChecked);
            card.classList.toggle('bg-blue-50/60', !!isChecked);
            const pill = card.querySelector('.fb-page-status-pill');
            if (pill) {
                pill.textContent = isChecked ? '✓ সিলেক্টেড' : 'অ্যাসাইন';
                pill.className = `fb-page-status-pill text-[10px] font-extrabold px-1.5 py-0.5 rounded ${isChecked ? 'bg-blue-100 text-blue-800' : 'text-slate-400 group-hover:text-blue-700'} transition`;
            }
        });
        const badge = $('fbPageSelectedBadge');
        if (badge) {
            badge.textContent = `${count} / ${allCards.length} টি পেজ সিলেক্টেড`;
            badge.className = `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold ${count > 0 ? 'bg-blue-100 text-blue-800' : 'bg-stone-100 text-slate-500'}`;
        }
    };

    const toggleModal = (modal, open) => {
        if (!modal) return;
        modal.classList.toggle('hidden', !open);
        modal.classList.toggle('flex', open);
        document.body.classList.toggle('overflow-hidden', open);
    };
    const closeModal = m => toggleModal(m, false), openModal = m => toggleModal(m, true);

    const applyPartnerUI = (isP) => {
        const isEdit = $('employeeActionField')?.value === 'update_employee';
        const dealFields = $('partnerDealFields');
        if (dealFields) {
            dealFields.classList.toggle('hidden', !isP);
            dealFields.querySelectorAll('input, select, textarea').forEach(el => { el.disabled = !isP; });
        }
        $('parentPartnerGroup')?.classList.toggle('hidden', isP);
        $('partnerRoleLockedBadge')?.classList.toggle('hidden', !isP);
        if ($('employeeRole')) { $('employeeRole').classList.toggle('hidden', isP); if (isP) $('employeeRole').value = 'partner_admin'; }
        if ($('employeeModalTitle')) $('employeeModalTitle').textContent = isP ? (isEdit ? 'ব্রাঞ্চ ম্যানেজার কনফিগারেশন (Branch Manager)' : 'Add Branch Manager (নতুন ব্রাঞ্চ ম্যানেজার)') : (isEdit ? 'Edit Employee' : 'Add New Employee');
        if ($('employeeModalSubtitle')) $('employeeModalSubtitle').textContent = isP ? 'ব্রাঞ্চ ম্যানেজার তার ব্রাঞ্চ পরিচালনা করবেন এবং ব্রাঞ্চের ৫০% প্রফিট শেয়ার পাবেন।' : 'এমপ্লয়িরা শুধুমাত্র আপনার নির্ধারিত ল্যান্ডিং পেজের অর্ডারই দেখতে পারবে।';
    };

    const resetEmployeeForm = () => {
        $('employeeForm')?.reset();
        applyPartnerUI(false);
        if ($('employeeIsPartner')) $('employeeIsPartner').checked = false;
        if ($('employeeProfitShare')) $('employeeProfitShare').value = '50.0';
        if ($('employeePathaoStore')) $('employeePathaoStore').value = '';
        if ($('employeeParentPartner') && $('employeeParentPartner').tagName === 'SELECT') $('employeeParentPartner').value = '';
        document.querySelectorAll('.partner-prod-cb').forEach(cb => { cb.checked = false; });
        if ($('lpSearchInput')) $('lpSearchInput').value = '';
        lpCheckboxes().forEach(cb => { cb.checked = false; });
        lpItemCards().forEach(card => { card.style.display = 'flex'; });
        updateLpUI();
        if ($('fbPageSearchInput')) $('fbPageSearchInput').value = '';
        fbCheckboxes().forEach(cb => { cb.checked = false; });
        fbItemCards().forEach(card => { card.style.display = 'flex'; });
        updateFbUI();
    };

    const resetPasswordVisibility = () => {
        const pw = $('employeePassword'); if (pw) pw.type = 'password';
        if ($('togglePasswordIcon')) $('togglePasswordIcon').className = 'fa-regular fa-eye';
        if ($('togglePasswordText')) $('togglePasswordText').textContent = 'Show';
    };

    const setEmployeeModal = (isEdit, btn = null) => {
        const modal = $('employeeModal');
        if (!modal) return;
        resetEmployeeForm(); resetPasswordVisibility();
        const scBody = $('employeeForm')?.querySelector('.overflow-y-auto');
        if (scBody) scBody.scrollTop = 0;

        if ($('employeeModalTitle')) $('employeeModalTitle').textContent = isEdit ? 'Edit Employee' : 'Add New Employee';
        if ($('employeeActionField')) $('employeeActionField').value = isEdit ? 'update_employee' : 'create_employee';
        if ($('employeeSubmitBtnText')) $('employeeSubmitBtnText').textContent = isEdit ? 'আপডেট ও কনফার্ম' : 'কনফার্ম ও সংরক্ষণ';
        $('passwordFieldGroup')?.classList.remove('hidden');

        const pw = $('employeePassword'), pwHelp = $('passwordHelpText');
        if (pw) {
            pw.required = !isEdit; pw.disabled = false; pw.value = '';
            pw.placeholder = isEdit ? 'নতুন পাসওয়ার্ড দিন (অথবা ফাঁকা রাখুন)' : 'Min 6 characters';
        }
        if (pwHelp) pwHelp.textContent = isEdit ? 'পাসওয়ার্ড পরিবর্তন করতে চাইলে এখানে নতুন পাসওয়ার্ড লিখুন, অন্যথায় ফাঁকা রাখুন।' : 'নতুন কর্মীর জন্য লগইন পাসওয়ার্ড দিন (কমপক্ষে ৬ অক্ষর)।';

        if (isEdit && btn) {
            const empId = btn.dataset.id || '';
            if ($('employeeIdField')) $('employeeIdField').value = empId;
            ['Name', 'Email', 'Role'].forEach(f => {
                const input = $('employee' + f);
                if (input && btn.dataset[f.toLowerCase()]) input.value = btn.dataset[f.toLowerCase()];
            });
            if (btn.dataset.isPartner !== undefined) {
                const isP = parseInt(btn.dataset.isPartner, 10) === 1 || btn.dataset.role === 'partner_admin';
                if ($('employeeIsPartner')) $('employeeIsPartner').checked = isP;
                applyPartnerUI(isP);
                if ($('employeeProfitShare') && btn.dataset.profitShare) { const pVal = parseFloat(btn.dataset.profitShare); $('employeeProfitShare').value = (!isNaN(pVal) && pVal > 0) ? pVal : 50.0; }
                if ($('employeePathaoStore') && btn.dataset.pathaoStore) $('employeePathaoStore').value = btn.dataset.pathaoStore;
                if ($('employeeParentPartner') && $('employeeParentPartner').tagName === 'SELECT') $('employeeParentPartner').value = isP ? '' : (btn.dataset.parentPartnerId || '');
            }
            openModal(modal);

            const formData = new FormData();
            formData.append('action', 'fetch_employee');
            formData.append('employee_id', empId);
            fetch('employees.php', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: formData })
                .then(res => res.json())
                .then(payload => {
                    if (!payload.success) return;
                    if (payload.employee) {
                        if (payload.employee.name && $('employeeName')) $('employeeName').value = payload.employee.name;
                        if (payload.employee.email && $('employeeEmail')) $('employeeEmail').value = payload.employee.email;
                        if (payload.employee.role && $('employeeRole')) $('employeeRole').value = payload.employee.role;
                        const isP = parseInt(payload.employee.is_partner, 10) === 1 || payload.employee.role === 'partner_admin';
                        if ($('employeeIsPartner')) $('employeeIsPartner').checked = isP;
                        applyPartnerUI(isP);
                        if ($('employeeProfitShare')) { const pVal = parseFloat(payload.employee.profit_share_pct); $('employeeProfitShare').value = (!isNaN(pVal) && pVal > 0) ? pVal : 50.0; }
                        if ($('employeePathaoStore')) $('employeePathaoStore').value = payload.employee.pathao_store_id || '';
                        if ($('employeeParentPartner') && $('employeeParentPartner').tagName === 'SELECT') $('employeeParentPartner').value = isP ? '' : (payload.employee.parent_employee_id || '');
                    }
                    const activeIds = (payload.landing_page_ids || []).map(id => parseInt(id, 10));
                    lpCheckboxes().forEach(cb => { cb.checked = activeIds.includes(parseInt(cb.value, 10)); });
                    const ppaIds = (payload.whitelisted_product_ids || []).map(id => parseInt(id, 10));
                    document.querySelectorAll('.partner-prod-cb').forEach(cb => { cb.checked = ppaIds.includes(parseInt(cb.value, 10)); });
                    if ($('lpSearchInput')) $('lpSearchInput').value = '';
                    lpItemCards().forEach(card => { card.style.display = 'flex'; });
                    updateLpUI();
                    const activeFbIds = (payload.fb_page_ids || []).map(id => parseInt(id, 10));
                    fbCheckboxes().forEach(cb => { cb.checked = activeFbIds.includes(parseInt(cb.value, 10)); });
                    if ($('fbPageSearchInput')) $('fbPageSearchInput').value = '';
                    fbItemCards().forEach(card => { card.style.display = 'flex'; });
                    updateFbUI();
                })
                .catch(err => console.error('Unable to fetch assignments', err));
        } else {
            if ($('employeeIdField')) $('employeeIdField').value = '';
            openModal(modal);
            $('employeeName')?.focus();
        }
    };

    const openDeleteModal = (b) => {
        if ($('deleteEmployeeIdField')) $('deleteEmployeeIdField').value = b.dataset.id || '';
        if ($('deleteEmployeeName')) $('deleteEmployeeName').textContent = b.dataset.name || 'this employee';
        openModal($('deleteModal'));
    };

    // Event Delegation (Guarantees 100% click capture even after Turbo SPA page swaps)
    document.addEventListener('click', (e) => {
        const editBtn = e.target.closest('.edit-employee-btn');
        if (editBtn) { e.preventDefault(); setEmployeeModal(true, editBtn); return; }

        const addBtn = e.target.closest('#addEmployeeBtn');
        if (addBtn) { e.preventDefault(); setEmployeeModal(false); return; }

        const delBtn = e.target.closest('.delete-employee-btn');
        if (delBtn) { e.preventDefault(); openDeleteModal(delBtn); return; }

        const modalClose = e.target.closest('.modal-close');
        if (modalClose) { e.preventDefault(); closeModal($('employeeModal')); return; }

        const delModalClose = e.target.closest('.delete-modal-close');
        if (delModalClose) { e.preventDefault(); closeModal($('deleteModal')); return; }

        const togglePw = e.target.closest('#togglePasswordVisibility');
        if (togglePw) {
            e.preventDefault();
            const pw = $('employeePassword');
            if (pw) {
                const isPw = pw.type === 'password';
                pw.type = isPw ? 'text' : 'password';
                if ($('togglePasswordIcon')) $('togglePasswordIcon').className = isPw ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
                if ($('togglePasswordText')) $('togglePasswordText').textContent = isPw ? 'Hide' : 'Show';
            }
            return;
        }

        const fbSelectAll = e.target.closest('#fbPageSelectAllBtn');
        if (fbSelectAll) {
            e.preventDefault();
            fbItemCards().forEach(card => { if (card.style.display !== 'none') { const cb = card.querySelector('.fb-page-checkbox'); if (cb) cb.checked = true; } });
            updateFbUI();
            return;
        }

        const fbDeselectAll = e.target.closest('#fbPageDeselectAllBtn');
        if (fbDeselectAll) {
            e.preventDefault();
            fbCheckboxes().forEach(cb => { cb.checked = false; });
            updateFbUI();
            return;
        }

        const selectAll = e.target.closest('#lpSelectAllBtn');
        if (selectAll) {
            e.preventDefault();
            lpItemCards().forEach(card => { if (card.style.display !== 'none') { const cb = card.querySelector('.lp-checkbox'); if (cb) cb.checked = true; } });
            updateLpUI();
            return;
        }

        const deselectAll = e.target.closest('#lpDeselectAllBtn');
        if (deselectAll) { e.preventDefault(); lpCheckboxes().forEach(cb => { cb.checked = false; }); updateLpUI(); return; }
        ['employeeModal', 'deleteModal'].forEach(id => { const m = $(id); if (m && (e.target === m || e.target.classList.contains('modal-close-overlay'))) closeModal(m); });
    });

    document.addEventListener('input', (e) => {
        if (e.target && e.target.id === 'fbPageSearchInput') {
            const q = e.target.value.toLowerCase().trim();
            fbItemCards().forEach(card => { card.style.display = (q === '' || (card.dataset.title || '').includes(q)) ? 'flex' : 'none'; });
        }
        if (e.target && e.target.id === 'lpSearchInput') {
            const q = e.target.value.toLowerCase().trim();
            lpItemCards().forEach(card => { card.style.display = (q === '' || (card.dataset.title || '').includes(q)) ? 'flex' : 'none'; });
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target?.classList.contains('lp-checkbox')) updateLpUI();
        if (e.target?.classList.contains('fb-page-checkbox')) updateFbUI();
        if (e.target?.id === 'employeeIsPartner') {
            const isP = e.target.checked;
            applyPartnerUI(isP);
            if (isP && $('employeeParentPartner')) $('employeeParentPartner').value = '';
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeModal($('employeeModal'));
            closeModal($('deleteModal'));
            if (window.AdminEmployeesDashboard?.close) window.AdminEmployeesDashboard.close();
        }
    });

    document.addEventListener('submit', (e) => {
        if (e.target?.id === 'employeeForm') {
            if (!$('employeeIsPartner')?.checked) {
                $('partnerDealFields')?.querySelectorAll('input, select, textarea').forEach(el => { el.disabled = true; });
            }
            const sBtn = $('employeeSubmitBtn'), sTxt = $('employeeSubmitBtnText');
            if (sBtn) { sBtn.style.pointerEvents = 'none'; sBtn.style.opacity = '0.8'; if (sTxt) sTxt.textContent = 'সংরক্ষণ হচ্ছে...'; }
        }
    });

    function initModule() {
        if (window.AdminEmployeesDashboard?.init) window.AdminEmployeesDashboard.init();
        updateLpUI(); updateFbUI();
    }
    window.__adminEmployeesInit = initModule;
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initModule);
    else initModule();
    document.addEventListener('turbo:load', initModule);
})();
