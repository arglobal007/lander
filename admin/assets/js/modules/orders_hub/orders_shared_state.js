/**
 * Admin Orders Hub - Shared State & Core Utilities
 * Centralizes DOM element bindings, application state, network requests, and notifications.
 *
 * @package Khajurabazar
 * @version 3.119.0
 */

(function (window) {
    'use strict';

    window.OrdersHub = window.OrdersHub || {};

    const spinnerIcon = '<svg class="h-4 w-4 animate-spin text-current" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';
    const loadingRowHtml = '<tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">Loading orders...</td></tr>';

    const OrdersSharedState = {
        init() {
            const hub = document.getElementById('orderHub');
            if (!hub) return false;

            let bootstrap = {};
            try {
                const scriptIsland = document.getElementById('orderHubBootstrapData');
                const rawBootstrap = scriptIsland?.textContent ? scriptIsland.textContent.trim() : (hub.dataset.bootstrap || '{}');
                bootstrap = JSON.parse(rawBootstrap);
            } catch (err) {
                try {
                    bootstrap = JSON.parse(hub.dataset.bootstrap || '{}');
                } catch (fallbackErr) {
                    console.error('[OrdersHub] Bootstrap parse fatal error:', fallbackErr);
                    bootstrap = {};
                }
            }

            let statusMap = {};
            try {
                statusMap = JSON.parse(hub.dataset.statusMap || '{}');
            } catch (err) {
                console.warn('[OrdersHub] Status map parse error:', err);
            }

            const apiEndpoint = hub.dataset.api || 'orders_api.php';

            window.OrdersHub.apiEndpoint = apiEndpoint;
            window.OrdersHub.state = {
                filters: bootstrap.filters || {},
                orders: bootstrap.orders || [],
                pagination: bootstrap.pagination || { page: 1, pages: 1, total: 0, from: 0, to: 0 },
                kpis: bootstrap.kpis || {},
                options: bootstrap.options || {},
                scope: bootstrap.scope || {},
                csrf: bootstrap.csrf || '',
                enabledCouriers: new Set(bootstrap.enabled_couriers || []),
                statusMap,
                selected: new Set(),
                crossTenant: bootstrap.cross_tenant || null,
                retainedOrders: new Map(),
            };

            window.OrdersHub.elements = {
                filtersForm: document.getElementById('ordersFilters'),
                resetFilters: document.getElementById('resetFilters'),
                searchInput: document.querySelector('#ordersFilters input[name="search"]'),
                statusSelect: document.querySelector('#ordersFilters select[name="status"]'),
                productSelect: document.querySelector('#ordersFilters select[name="product_id"]'),
                startInput: document.querySelector('#ordersFilters input[name="start_date"]'),
                endInput: document.querySelector('#ordersFilters input[name="end_date"]'),
                landingSelect: document.querySelector('#ordersFilters select[name="landing_page"]'),
                fbPageSelect: document.querySelector('#ordersFilters select[name="fb_page"]'),
                employeeSelect: document.querySelector('#ordersFilters select[name="employee"]'),
                perPageSelect: document.querySelector('#ordersFilters select[name="per_page"]'),
                applyFiltersButton: document.querySelector('#ordersFilters button[type="submit"]'),
                tableBody: document.getElementById('ordersTableBody'),
                kpiNodes: document.querySelectorAll('[data-kpi]'),
                ordersCountLabel: document.getElementById('ordersCountLabel'),
                ordersRangeLabel: document.getElementById('ordersRangeLabel'),
                paginationBar: document.getElementById('ordersPaginationBar'),
                paginationButtons: document.querySelectorAll('.pagination-btn'),
                selectAll: document.getElementById('ordersSelectAll'),
                bulkButtons: document.querySelectorAll('.bulk-action'),
                toastHost: document.getElementById('ordersToastHost'),
                drawer: document.getElementById('orderDrawer'),
                drawerPanel: document.querySelector('[data-drawer="panel"]'),
                drawerTitle: document.querySelector('[data-drawer="title"]'),
                drawerBody: document.querySelector('[data-drawer="body"]'),
                drawerClose: document.querySelector('[data-drawer="close"]'),
                rowTemplate: document.getElementById('orderRowTemplate'),
                toastTemplate: document.getElementById('toastTemplate'),
                noteTemplate: document.getElementById('noteTemplate'),
                confirmModal: document.getElementById('deleteConfirmModal'),
                confirmMessage: document.querySelector('[data-confirm-message]'),
                confirmAccept: document.querySelector('[data-confirm="accept"]'),
                confirmCancel: document.querySelector('[data-confirm="cancel"]'),
            };

            return true;
        },

        setButtonLoading(button, isLoading, label = 'Working...') {
            if (!button) return;
            if (isLoading) {
                if (button.dataset.loading === 'true') return;
                button.dataset.loading = 'true';
                button.dataset.originalHtml = button.innerHTML;
                if ('disabled' in button) {
                    button.dataset.wasDisabled = button.disabled ? 'true' : 'false';
                    button.disabled = true;
                }
                button.innerHTML = `<span class="inline-flex items-center justify-center gap-2">${spinnerIcon}<span>${label}</span></span>`;
            } else if (button.dataset.loading === 'true') {
                button.innerHTML = button.dataset.originalHtml || '';
                if ('disabled' in button) {
                    button.disabled = button.dataset.wasDisabled === 'true';
                }
                delete button.dataset.originalHtml;
                delete button.dataset.loading;
                delete button.dataset.wasDisabled;
            }
        },

        setOrdersLoading(isLoading) {
            const { elements } = window.OrdersHub;
            if (!isLoading || !elements?.tableBody) return;
            if (window.SkeletonShimmer?.renderOrderRows) {
                elements.tableBody.innerHTML = window.SkeletonShimmer.renderOrderRows(6);
            } else {
                elements.tableBody.innerHTML = loadingRowHtml;
            }
        },

        showToast(message, variant = 'info') {
            const { elements } = window.OrdersHub;
            if (!elements?.toastHost || !elements?.toastTemplate) return;
            const clone = elements.toastTemplate.content.cloneNode(true);
            const toast = clone.querySelector('div');
            toast.querySelector('[data-toast-message]').textContent = message;
            const palette = {
                success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
                error: 'border-rose-200 bg-rose-50 text-rose-800',
                info: 'border-slate-200 bg-white text-slate-700',
            };
            toast.className = `${toast.className} ${palette[variant] || palette.info}`;
            elements.toastHost.appendChild(toast);
            setTimeout(() => {
                toast.classList.add('opacity-0');
                toast.addEventListener('transitionend', () => toast.remove());
            }, 3500);
        },

        async fetchJSON(payload = {}) {
            const { state, apiEndpoint } = window.OrdersHub;
            const requestPayload = { ...payload };
            if (!requestPayload.action) throw new Error('Missing action parameter.');
            if (!('csrf_token' in requestPayload)) requestPayload.csrf_token = state.csrf;

            const response = await fetch(apiEndpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: JSON.stringify(requestPayload),
            });
            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (error) {
                console.error(`[OrdersHub API Error] ${apiEndpoint} invalid JSON:`, text, error);
                throw new Error('Invalid server response (' + response.status + ').');
            }
            if (!response.ok || !data.success) {
                console.error(`[OrdersHub API Failure] ${apiEndpoint}:`, data);
                throw new Error((data && data.message) || 'Request failed.');
            }
            return data;
        },

        getRetainedOrders() {
            const state = window.OrdersHub?.state;
            if (!state) return new Map();
            if (!state.retainedOrders || !(state.retainedOrders instanceof Map)) {
                state.retainedOrders = new Map();
            }
            if (state.retainedOrders.size === 0) {
                try {
                    const raw = sessionStorage.getItem('khajura_retained_orders');
                    if (raw) {
                        const parsed = JSON.parse(raw);
                        if (Array.isArray(parsed)) {
                            parsed.forEach(([k, v]) => {
                                if (v && (Date.now() - (v._confirmedAt || 0)) < 43200000) {
                                    state.retainedOrders.set(Number(k), v);
                                }
                            });
                        }
                    }
                } catch (e) {}
            }
            return state.retainedOrders;
        },

        retainOrder(orderId, orderData) {
            const numId = Number(orderId);
            if (!numId) return;
            const map = this.getRetainedOrders();
            const record = {
                ...(orderData || {}),
                id: numId,
                status: 'processing',
                _isSessionConfirmed: true,
                _confirmedAt: Date.now()
            };
            map.set(numId, record);
            this.syncRetainedOrdersStorage(map);
        },

        syncRetainedOrdersStorage(map) {
            try {
                const arr = Array.from(map.entries()).slice(-40);
                sessionStorage.setItem('khajura_retained_orders', JSON.stringify(arr));
            } catch (e) {}
        },

        dismissRetainedOrder(orderId) {
            const numId = Number(orderId);
            const state = window.OrdersHub?.state;
            const map = this.getRetainedOrders();
            map.delete(numId);
            this.syncRetainedOrdersStorage(map);
            if (state && Array.isArray(state.orders)) {
                state.orders = state.orders.filter(o => Number(o.id) !== numId);
            }
            window.OrdersHub.TableRenderer?.renderOrders?.();
            window.OrdersHub.MobileCardRenderer?.renderCards?.();
        },

        clearRetainedOrders() {
            const state = window.OrdersHub?.state;
            if (state?.retainedOrders) state.retainedOrders.clear();
            try { sessionStorage.removeItem('khajura_retained_orders'); } catch (e) {}
        }
    };

    window.OrdersHub.SharedState = OrdersSharedState;
    window.OrdersHub.setButtonLoading = OrdersSharedState.setButtonLoading;
    window.OrdersHub.setOrdersLoading = OrdersSharedState.setOrdersLoading;
    window.OrdersHub.showToast = OrdersSharedState.showToast;
    window.OrdersHub.fetchJSON = OrdersSharedState.fetchJSON;
    window.OrdersHub.dismissRetainedOrder = OrdersSharedState.dismissRetainedOrder.bind(OrdersSharedState);
})(window);
