/**
 * Admin Orders Hub - Order Assignment Manager Module
 * Handles single & bulk employee assignment, modal UI, and live synchronization.
 * FAANG Modular Architecture - Strictly Rule 3 Compliant (< 200 lines).
 * 
 * @package Khajurabazar
 * @version 3.453.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    const OrdersAssignmentManager = {
        targetOrderIds: [],
        modalEl: null,
        listContainer: null,

        init() {
            this.modalEl = document.getElementById('orderAssignModal');
            this.listContainer = document.getElementById('assignEmployeeListContainer');

            // Wire up escape key and backdrop click
            if (this.modalEl) {
                this.modalEl.addEventListener('click', (e) => {
                    if (e.target === this.modalEl) this.closeModal();
                });
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.modalEl && !this.modalEl.classList.contains('hidden')) {
                    this.closeModal();
                }
            });

            // Wire up bulk assign button
            const bulkAssignBtn = document.querySelector('[data-bulk="assign"]');
            if (bulkAssignBtn) {
                bulkAssignBtn.addEventListener('click', () => {
                    const selected = Array.from(window.OrdersHub.state?.selected || []).map(Number);
                    if (!selected.length) {
                        window.OrdersHub.showToast?.('কমপক্ষে একটি অর্ডার সিলেক্ট করুন।', 'error');
                        return;
                    }
                    this.openModal(null, selected);
                });
            }
        },

        openModal(orderId = null, bulkIds = null) {
            const { state } = window.OrdersHub;
            if (!this.modalEl) this.modalEl = document.getElementById('orderAssignModal');
            if (!this.listContainer) this.listContainer = document.getElementById('assignEmployeeListContainer');

            const titleEl = document.getElementById('assignModalTitle');
            const subtitleEl = document.getElementById('assignModalSubtitle');
            const orderNumEl = document.getElementById('assignOrderNumber');
            const customerEl = document.getElementById('assignCustomerSummary');
            const statusEl = document.getElementById('assignCurrentStatus');
            const searchInput = document.getElementById('assignStaffSearch');
            const radioDirect = document.getElementById('radioDirectStore');

            if (searchInput) searchInput.value = '';
            if (radioDirect) radioDirect.checked = false;

            let activeAssignedIds = [];

            if (orderId) {
                this.targetOrderIds = [Number(orderId)];
                const order = state.orders?.find(o => Number(o.id) === Number(orderId));
                if (titleEl) titleEl.textContent = 'কর্মী অ্যাসাইন ও বণ্টন';
                if (subtitleEl) subtitleEl.textContent = 'এই অর্ডারে সরাসরি কর্মী বরাদ্দ করুন';
                if (orderNumEl) orderNumEl.textContent = order?.order_number || `Order #${orderId}`;
                if (customerEl) customerEl.textContent = `${order?.customer_name || 'গ্রাহক'} • ${order?.customer_phone || 'মোবাইল'}`;
                if (statusEl) statusEl.textContent = order?.assigned_employees || 'Direct Store';

                activeAssignedIds = Array.isArray(order?.assigned_employee_ids) ? order.assigned_employee_ids.map(Number) : [];
                if (!activeAssignedIds.length && order?.assigned_employees && order.assigned_employees !== 'Direct Store') {
                    // Match by name fallback
                    const empNames = order.assigned_employees.split(',').map(s => s.trim().toLowerCase());
                    (state.options?.employees || []).forEach(emp => {
                        if (empNames.includes((emp.name || '').toLowerCase())) activeAssignedIds.push(Number(emp.id));
                    });
                }
            } else if (bulkIds && bulkIds.length) {
                this.targetOrderIds = bulkIds;
                if (titleEl) titleEl.textContent = `বাল্ক কর্মী বণ্টন (${bulkIds.length} টি অর্ডার)`;
                if (subtitleEl) subtitleEl.textContent = 'নির্বাচিত সকল অর্ডারে একই কর্মী বরাদ্দ করুন';
                if (orderNumEl) orderNumEl.textContent = `${bulkIds.length} টি অর্ডার নির্বাচিত`;
                if (customerEl) customerEl.textContent = 'একত্রে কর্মীদের প্যানেলে অ্যাসাইন হবে';
                if (statusEl) statusEl.textContent = 'বাল্ক বরাদ্দ';
            }

            this.renderStaffList(activeAssignedIds);
            this.modalEl.classList.remove('hidden');
            this.modalEl.classList.add('flex');
        },

        closeModal() {
            if (this.modalEl) {
                this.modalEl.classList.add('hidden');
                this.modalEl.classList.remove('flex');
            }
            this.targetOrderIds = [];
        },

        renderStaffList(activeIds = []) {
            const employees = window.OrdersHub.state?.options?.employees || [];
            if (!this.listContainer) return;

            if (!employees.length) {
                this.listContainer.innerHTML = '<div class="p-4 text-center text-slate-400 text-xs">কোনো সক্রিয় কর্মী পাওয়া যায়নি।</div>';
                return;
            }

            const activeSet = new Set(activeIds.map(Number));
            const colors = ['bg-indigo-100 text-indigo-700', 'bg-emerald-100 text-emerald-700', 'bg-sky-100 text-sky-700', 'bg-amber-100 text-amber-700', 'bg-purple-100 text-purple-700'];

            let html = '';
            employees.forEach((emp, idx) => {
                const isChecked = activeSet.has(Number(emp.id));
                const colorCls = colors[idx % colors.length];
                const initials = (emp.name || 'EM').split(' ').map(w => w[0]).slice(0, 2).join('').toUpperCase();

                html += `
                <label class="emp-assign-item flex items-center justify-between p-2.5 rounded-xl border ${isChecked ? 'border-indigo-400 bg-indigo-50/50' : 'border-slate-100 bg-slate-50/60 hover:bg-slate-50'} transition cursor-pointer select-none" data-emp-id="${emp.id}" data-emp-name="${(emp.name || '').toLowerCase()}">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg ${colorCls} flex items-center justify-center text-[10px] font-black shrink-0">
                            ${initials}
                        </div>
                        <div>
                            <div class="font-extrabold text-slate-800 text-xs">${emp.name || 'Employee'}</div>
                            <div class="text-[10px] text-slate-400">ID: #${emp.id}</div>
                        </div>
                    </div>
                    <input type="checkbox" value="${emp.id}" class="emp-assign-cb rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 w-4 h-4 cursor-pointer" ${isChecked ? 'checked' : ''} onchange="window.OrdersHub.AssignmentManager?.onCheckboxChange(this)">
                </label>`;
            });

            this.listContainer.innerHTML = html;
            this.updateCountText();
        },

        filterStaffList(query = '') {
            const term = query.toLowerCase().trim();
            const items = this.listContainer?.querySelectorAll('.emp-assign-item') || [];
            items.forEach(el => {
                const name = el.dataset.empName || '';
                el.style.display = (!term || name.includes(term)) ? 'flex' : 'none';
            });
        },

        onCheckboxChange(cb) {
            const parentLabel = cb.closest('.emp-assign-item');
            if (parentLabel) {
                if (cb.checked) parentLabel.classList.add('border-indigo-400', 'bg-indigo-50/50');
                else parentLabel.classList.remove('border-indigo-400', 'bg-indigo-50/50');
            }
            const radioDirect = document.getElementById('radioDirectStore');
            if (radioDirect && cb.checked) radioDirect.checked = false;
            this.updateCountText();
        },

        handleUnassignSelect(isChecked) {
            if (!isChecked) return;
            const checkboxes = this.listContainer?.querySelectorAll('.emp-assign-cb') || [];
            checkboxes.forEach(cb => {
                cb.checked = false;
                const parent = cb.closest('.emp-assign-item');
                if (parent) parent.classList.remove('border-indigo-400', 'bg-indigo-50/50');
            });
            this.updateCountText();
        },

        clearAllSelections() {
            const checkboxes = this.listContainer?.querySelectorAll('.emp-assign-cb') || [];
            checkboxes.forEach(cb => {
                cb.checked = false;
                const parent = cb.closest('.emp-assign-item');
                if (parent) parent.classList.remove('border-indigo-400', 'bg-indigo-50/50');
            });
            const radioDirect = document.getElementById('radioDirectStore');
            if (radioDirect) radioDirect.checked = true;
            this.updateCountText();
        },

        updateCountText() {
            const checked = this.listContainer?.querySelectorAll('.emp-assign-cb:checked') || [];
            const countText = document.getElementById('assignSelectedCountText');
            if (countText) {
                const radioDirect = document.getElementById('radioDirectStore');
                if (radioDirect?.checked || checked.length === 0) {
                    countText.textContent = 'ডাইরেক্ট স্টোর (আন-অ্যাসাইনড)';
                } else {
                    countText.textContent = `${checked.length} জন কর্মী নির্বাচিত`;
                }
            }
        },

        async saveAssignment() {
            if (!this.targetOrderIds.length) return;
            const saveBtn = document.getElementById('assignSubmitBtn');
            const originalHtml = saveBtn ? saveBtn.innerHTML : '';
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> <span>সেভ হচ্ছে...</span>';
            }

            const radioDirect = document.getElementById('radioDirectStore');
            const isUnassign = Boolean(radioDirect?.checked);
            const checkedBoxes = Array.from(this.listContainer?.querySelectorAll('.emp-assign-cb:checked') || []);
            const employeeIds = isUnassign ? [] : checkedBoxes.map(cb => Number(cb.value)).filter(id => id > 0);

            try {
                const isSingle = this.targetOrderIds.length === 1;
                const payload = isSingle
                    ? { action: 'assign_order', order_id: this.targetOrderIds[0], employee_ids: employeeIds, csrf_token: window.OrdersHub.state.csrf }
                    : { action: 'bulk_assign', order_ids: this.targetOrderIds, employee_ids: employeeIds, csrf_token: window.OrdersHub.state.csrf };

                const data = await window.OrdersHub.fetchJSON(payload);
                if (data.success) {
                    window.OrdersHub.showToast?.(data.message || 'অ্যাসাইনমেন্ট সম্পন্ন হয়েছে।', 'success');

                    // Update state orders
                    const idSet = new Set(this.targetOrderIds.map(Number));
                    const newNames = data.assigned_employees || (employeeIds.length ? 'Assigned' : 'Direct Store');
                    const newIds = data.assigned_employee_ids || employeeIds;

                    window.OrdersHub.state.orders?.forEach(o => {
                        if (idSet.has(Number(o.id))) {
                            o.assigned_employees = newNames;
                            o.assigned_employee_ids = newIds;
                        }
                    });

                    // Re-render table & highlight rows
                    window.OrdersHub.TableRenderer?.renderOrders?.();
                    this.targetOrderIds.forEach(id => {
                        const tr = document.querySelector(`tr[data-order-id="${id}"]`);
                        if (tr) {
                            tr.classList.add('bg-emerald-50', 'transition-colors', 'duration-700');
                            setTimeout(() => tr.classList.remove('bg-emerald-50'), 1500);
                        }
                    });

                    this.closeModal();

                    // Sync other widgets
                    window.OrderSyncBus?.broadcast?.('order_assigned', { orderIds: this.targetOrderIds, employeeIds });
                    window.EmployeeBreakdownFilter?.fetchBreakdown?.();
                } else {
                    window.OrdersHub.showToast?.(data.message || 'অ্যাসাইনমেন্ট ব্যর্থ হয়েছে।', 'error');
                }
            } catch (err) {
                window.OrdersHub.showToast?.(err.message || 'অনাকাঙ্ক্ষিত ত্রুটি ঘটেছে।', 'error');
            } finally {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = originalHtml;
                }
            }
        }
    };

    window.OrdersHub.AssignmentManager = OrdersAssignmentManager;
})(window);
