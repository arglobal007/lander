/**
 * Admin Orders Hub - Modal & Dialogs Manager Module
 * Coordinates export configuration modal and manual fraud-check lookup dialog.
 *
 * @package Khajurabazar
 * @version 3.119.0
 */

(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};

    const OrdersModalManager = {
        init() {
            this.bindModalToggles();
            this.bindFraudCheckForm();
        },

        syncExportModalFromFilters() {
            const { elements } = window.OrdersHub;
            const prodSelect = document.getElementById('exportProductSelect');
            const startInput = document.getElementById('exportStartDate');
            const endInput = document.getElementById('exportEndDate');
            const statusSelect = document.getElementById('exportStatusSelect');
            const landingSelect = document.getElementById('exportLandingSelect');

            if (prodSelect && elements?.productSelect) prodSelect.value = elements.productSelect.value || '0';
            if (startInput && elements?.startInput) startInput.value = elements.startInput.value || '';
            if (endInput && elements?.endInput) endInput.value = elements.endInput.value || '';
            if (statusSelect && elements?.statusSelect) statusSelect.value = elements.statusSelect.value || 'all';
            if (landingSelect && elements?.landingSelect) landingSelect.value = elements.landingSelect.value || '0';
        },

        bindModalToggles() {
            const modals = document.querySelectorAll('[data-modal-toggle], [data-modal-close]');
            modals.forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    const id = trigger.dataset.modalToggle || trigger.dataset.modalClose;
                    const modal = document.getElementById(id);
                    if (!modal) return;

                    if (trigger.dataset.modalToggle) {
                        if (id === 'exportOrdersModal') {
                            this.syncExportModalFromFilters();
                        }
                        modal.classList.remove('hidden');
                    } else {
                        modal.classList.add('hidden');
                        if (id === 'fraudCheckModal') {
                            document.getElementById('fraudCheckForm')?.reset();
                            document.getElementById('fraudResult')?.classList.add('hidden');
                        }
                    }
                });
            });
        },

        bindFraudCheckForm() {
            const fraudForm = document.getElementById('fraudCheckForm');
            if (!fraudForm) return;

            fraudForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                const phone = document.getElementById('fraudPhone')?.value.trim();
                const resultDiv = document.getElementById('fraudResult');
                const submitBtn = fraudForm.querySelector('button[type="submit"]');

                if (!phone || !resultDiv) return;

                window.OrdersHub.setButtonLoading(submitBtn, true, 'Checking...');
                resultDiv.classList.add('hidden');

                try {
                    const response = await fetch(window.OrdersHub.apiEndpoint, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'check_fraud',
                            phone,
                            refresh: true,
                            csrf_token: window.OrdersHub.state.csrf
                        })
                    });
                    const data = await response.json();

                    if (data.success && data.trust) {
                        const { score, label, variant, rate } = data.trust;
                        const history = data.history || {};
                        const breakdown = history.breakdown || {};

                        let breakdownHtml = '';
                        for (const [courier, stats] of Object.entries(breakdown)) {
                            if (courier === 'aladdin_v2' || courier === 'courier' || courier === 'customer_profile' || typeof stats !== 'object' || !stats) {
                                continue;
                            }
                            if (courier === 'store') {
                                breakdownHtml += `
                                    <div class="flex justify-between text-xs mt-1 text-blue-700 font-medium bg-blue-50/80 p-1.5 rounded border border-blue-200/60">
                                        <span>🏪 Our Store Orders</span>
                                        <span>${stats.total} Orders (${stats.active || 0} active, ${stats.delivered || 0} delivered, ${stats.cancelled || 0} canceled)</span>
                                    </div>
                                `;
                                continue;
                            }
                            const errorHtml = stats.error ? `<span class="text-rose-600 ml-1 text-[10px]">(${stats.error})</span>` : '';
                            const successCount = stats.success !== undefined ? stats.success : (stats.delivered || 0);
                            const rateText = stats.rate !== undefined ? `(${stats.rate}%)` : '';
                            breakdownHtml += `
                                <div class="flex justify-between text-xs mt-1">
                                    <span class="capitalize text-slate-600">${courier}${errorHtml}</span>
                                    <span class="font-medium">${successCount}/${stats.total || 0} ${rateText}</span>
                                </div>
                            `;
                        }

                        const colors = {
                            success: 'text-emerald-700 bg-emerald-50 border-emerald-200',
                            warning: 'text-amber-700 bg-amber-50 border-amber-200',
                            danger: 'text-rose-700 bg-rose-50 border-rose-200'
                        };
                        const colorClass = colors[variant] || 'text-slate-700 bg-slate-50 border-slate-200';

                        resultDiv.innerHTML = `
                            <div class="rounded-md border p-3 ${colorClass}">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="font-bold text-lg">${label}</span>
                                    <span class="text-sm font-medium">Score: ${score}</span>
                                </div>
                                <div class="text-sm">
                                    <p>Success Rate: <strong>${rate}</strong></p>
                                    <p>Total Orders: <strong>${history.total}</strong></p>
                                </div>
                                ${breakdownHtml ? `<div class="mt-3 pt-2 border-t border-slate-200/50">
                                    <p class="text-xs font-semibold mb-1 opacity-75">Courier Breakdown</p>
                                    ${breakdownHtml}
                                </div>` : ''}
                            </div>
                        `;
                        resultDiv.classList.remove('hidden');
                    } else {
                        window.OrdersHub.showToast(data.message || 'Check failed', 'error');
                    }
                } catch (error) {
                    window.OrdersHub.showToast('Failed to check fraud status', 'error');
                } finally {
                    window.OrdersHub.setButtonLoading(submitBtn, false, 'Check');
                }
            });
        }
    };

    window.OrdersHub.ModalManager = OrdersModalManager;
})(window);
