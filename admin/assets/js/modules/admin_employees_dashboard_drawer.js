/**
 * Admin Employee Dashboard Drawer Module
 * FAANG Modular Architecture - Safe Buffer 70-120 Lines
 */
window.AdminEmployeesDashboard = window.AdminEmployeesDashboard || (() => {
    const $ = id => document.getElementById(id);
    let activeDashboardRequestId = 0;
    const defaultDashboardSubtitle = 'Select an employee to load their dashboard.';

    function getElements() {
        return {
            modal: $('employeeDashboardModal'),
            content: $('employeeDashboardContent'),
            title: $('employeeDashboardTitle'),
            subtitle: $('employeeDashboardSubtitle'),
            overlay: $('employeeDashboardModal')?.querySelector('[data-dashboard-overlay]') ?? null
        };
    }

    function reset() {
        activeDashboardRequestId = 0;
        const { title, subtitle, content } = getElements();
        if (title) title.textContent = 'Employee Dashboard';
        if (subtitle) subtitle.textContent = defaultDashboardSubtitle;
        if (content) content.innerHTML = `<div class="p-6 text-sm text-gray-500">${defaultDashboardSubtitle}</div>`;
    }

    function close() {
        const { modal } = getElements();
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }
        reset();
    }

    function open(btn) {
        const empId = btn?.dataset?.employeeId;
        if (!empId) return;
        const name = btn.dataset.employeeName || '';
        const email = btn.dataset.employeeEmail || '';
        const { modal, title, subtitle, content } = getElements();

        if (title) title.textContent = name ? `Employee Dashboard — ${name}` : 'Employee Dashboard';
        if (subtitle) subtitle.textContent = email || 'Loading dashboard...';
        if (content) content.innerHTML = '<div class="p-6 text-sm text-gray-500"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading dashboard...</div>';

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        const reqId = ++activeDashboardRequestId;
        fetch('ajax_get_employee_view.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: new URLSearchParams({ employee_id: empId }).toString()
        })
            .then(res => res.ok ? res.text() : Promise.reject())
            .then(html => {
                if (reqId !== activeDashboardRequestId) return;
                const { content: c, subtitle: s } = getElements();
                if (c) {
                    c.innerHTML = html;
                    c.querySelectorAll('script').forEach(oldScript => {
                        const newScript = document.createElement('script');
                        Array.from(oldScript.attributes).forEach(attr => newScript.setAttribute(attr.name, attr.value));
                        newScript.textContent = oldScript.textContent;
                        oldScript.parentNode.replaceChild(newScript, oldScript);
                    });
                }
                if (s) s.textContent = email || 'Latest orders loaded.';
            })
            .catch(() => {
                if (reqId !== activeDashboardRequestId) return;
                const { content: c, subtitle: s } = getElements();
                if (c) c.innerHTML = '<div class="p-6 text-sm text-red-600">Unable to load dashboard. Please try again.</div>';
                if (s) s.textContent = 'Dashboard unavailable.';
            });
    }

    function init() {
        reset();
        document.querySelectorAll('.view-dashboard-btn').forEach(btn => {
            if (btn.dataset.dashBound === '1') return;
            btn.dataset.dashBound = '1';
            btn.addEventListener('click', () => open(btn));
        });
        document.querySelectorAll('.dashboard-modal-close').forEach(btn => {
            if (btn.dataset.dashCloseBound === '1') return;
            btn.dataset.dashCloseBound = '1';
            btn.addEventListener('click', close);
        });
        const { overlay } = getElements();
        if (overlay && overlay.dataset.dashOverlayBound !== '1') {
            overlay.dataset.dashOverlayBound = '1';
            overlay.addEventListener('click', close);
        }
    }

    return { init, open, close, reset };
})();
