/**
 * Admin Orders Hub - Main Orchestrator Module
 * Coordinates shared state, event listeners, filters, pagination, and real-time polling.
 * @package Khajurabazar
 * @version 3.387.0
 */

(function (window) {
    'use strict';
    window.OrdersHub = window.OrdersHub || {};

    const getDhakaTodayStr = () => {
        try {
            return new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
        } catch {
            const d = new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        }
    };

    function initOrdersHub() {
        if (!window.OrdersHub.SharedState?.init()) return;
        const { state, elements } = window.OrdersHub;

        const syncFilterInputs = () => {
            const f = state.filters, el = elements;
            if (el.searchInput) el.searchInput.value = f.search || '';
            if (el.statusSelect) el.statusSelect.value = f.status || 'all';
            if (el.productSelect) el.productSelect.value = String(f.product_id || 0);
            if (el.startInput) el.startInput.value = f.start_date || '';
            if (el.endInput) el.endInput.value = f.end_date || '';
            if (el.landingSelect) el.landingSelect.value = String(f.landing_page || 0);
            if (el.fbPageSelect) el.fbPageSelect.value = String(f.fb_page || 0);
            if (el.employeeSelect) el.employeeSelect.value = String(f.employee || 0);
            if (el.perPageSelect) el.perPageSelect.value = String(f.per_page || state.options?.per_page?.[0] || 20);
        };

        const syncUrlParams = () => {
            try {
                const u = new URL(window.location.href), f = state.filters;
                f.status && f.status !== 'all' ? u.searchParams.set('status', f.status) : u.searchParams.delete('status');
                ['start_date', 'end_date', 'search'].forEach(k => f[k] ? u.searchParams.set(k, f[k]) : u.searchParams.delete(k));
                ['product_id', 'landing_page', 'fb_page', 'employee'].forEach(k => Number(f[k]) > 0 ? u.searchParams.set(k, String(f[k])) : u.searchParams.delete(k));
                f.page && f.page > 1 ? u.searchParams.set('page', String(f.page)) : u.searchParams.delete('page');
                window.history.replaceState({ filters: f }, '', u.toString());
            } catch {}
        };

        const highlightKpiCard = (status, isToday = false) => {
            document.querySelectorAll('.kpi-card').forEach(el => el.classList.remove('ring-2', 'ring-indigo-500', 'shadow-md', 'scale-[1.02]'));
            const st = (status === 'pending') ? 'new' : status;
            let sel;
            if (st === 'new' && isToday) sel = '.kpi-card[data-kpi-target="today"]';
            else if (st === 'new') sel = '.kpi-card[data-kpi-target="new"]';
            else if (st === 'all') sel = '.kpi-card[data-kpi-target="all"]';
            else sel = `.kpi-card[data-kpi-target="${st}"], .kpi-card[data-kpi-target="${status}"]`;
            document.querySelector(sel)?.classList.add('ring-2', 'ring-indigo-500', 'shadow-md', 'scale-[1.02]');
        };

        let prevOrderTotal = null;
        let lastUserActionTime = Date.now();
        ['pointerdown', 'touchstart', 'keydown', 'input', 'change'].forEach(evt => {
            window.addEventListener(evt, () => { lastUserActionTime = Date.now(); }, { passive: true });
        });

        const isUserInteracting = () => {
            const hasRecentTouch = (Date.now() - lastUserActionTime) < 12000;
            const hasOpenOverlay = Boolean(document.querySelector('.fixed.z-50:not(.hidden), [data-modal]:not(.hidden), .swal2-container, #statusReasonModal:not(.hidden)'));
            return hasRecentTouch || hasOpenOverlay;
        };

        const refreshOrders = async ({ trigger = null, silent = false, force = false } = {}) => {
            if (silent && !force && isUserInteracting()) return;
            if (!silent) window.OrdersHub.setOrdersLoading(true);
            window.OrdersHub.setButtonLoading(trigger, true, 'Loading...');
            const syncBadge = document.getElementById('ordersLiveSyncIndicator');
            try {
                const data = await window.OrdersHub.fetchJSON({ action: 'list', filters: state.filters });
                const currentTotal = Number(data?.pagination?.total ?? 0);
                if (prevOrderTotal !== null && currentTotal > prevOrderTotal && typeof window.playVipSound === 'function') window.playVipSound('order');
                prevOrderTotal = currentTotal;

                let fetchedOrders = data.orders || [];
                const retainedMap = window.OrdersHub.SharedState?.getRetainedOrders ? window.OrdersHub.SharedState.getRetainedOrders() : (state.retainedOrders || new Map());

                if (retainedMap && retainedMap.size > 0) {
                    const fetchedIds = new Set(fetchedOrders.map(o => Number(o.id)));
                    const retainedList = [];
                    retainedMap.forEach((ro, rId) => {
                        if (!fetchedIds.has(Number(rId))) retainedList.push(ro);
                    });
                    state.orders = [...retainedList, ...fetchedOrders];
                } else {
                    state.orders = fetchedOrders;
                }

                state.pagination = data.pagination || state.pagination;
                state.kpis = data.kpis || state.kpis;
                state.filters.page = state.pagination.page;
                state.crossTenant = data.cross_tenant || null;
                window.OrdersHub.TableRenderer.renderOrders();
                window.OrdersHub.TableRenderer.updateKpis();
                window.OrdersHub.TableRenderer.updatePagination();
                if (!silent) state.selected.clear();
                window.OrdersHub.ActionsManager.updateBulkButtons();
                if (syncBadge) {
                    syncBadge.classList.add('ring-2', 'ring-emerald-400/50');
                    setTimeout(() => syncBadge.classList.remove('ring-2', 'ring-emerald-400/50'), 400);
                }
                if (data.scope_warning) window.OrdersHub.showToast(data.scope_warning, 'info');
            } catch (error) {
                if (!silent) {
                    window.OrdersHub.showToast(error.message || 'Unable to refresh orders.', 'error');
                    window.OrdersHub.TableRenderer.renderOrders();
                    window.OrdersHub.TableRenderer.updatePagination();
                    window.OrdersHub.ActionsManager.updateBulkButtons();
                }
            } finally {
                window.OrdersHub.setButtonLoading(trigger, false);
            }
        };

        window.OrdersHub.refreshOrders = refreshOrders;
        window.refreshOrders = refreshOrders;
        window.filterOrdersByKpi = (status, isToday = false) => {
            let sDate = '';
            let eDate = '';
            if (isToday) {
                sDate = getDhakaTodayStr();
                eDate = getDhakaTodayStr();
            } else if (status === 'all' || status === 'new') {
                sDate = '';
                eDate = '';
            } else {
                const masterBar = document.getElementById('masterDateFilterBar');
                const range = masterBar?.getAttribute('data-range') || 'today';
                if (range !== 'today') {
                    sDate = masterBar?.getAttribute('data-start') || '';
                    eDate = masterBar?.getAttribute('data-end') || '';
                }
            }
            window.filterByEmployeeAndStatus(0, status, isToday, sDate, eDate);
        };

        window.filterByEmployeeAndStatus = (empId = 0, status = 'all', isToday = false, startDate = '', endDate = '') => {
            if (status === 'shipped' || status === 'in_transit') status = 'courier';
            let startVal = startDate || '';
            let endVal = endDate || '';
            if (!startVal && !endVal && isToday) {
                startVal = getDhakaTodayStr();
                endVal = getDhakaTodayStr();
            }
            const el = elements;
            if (el.employeeSelect) el.employeeSelect.value = String(empId || 0);
            if (el.statusSelect) el.statusSelect.value = status;
            if (el.startInput) el.startInput.value = startVal;
            if (el.endInput) el.endInput.value = endVal;
            if (el.searchInput) el.searchInput.value = '';
            Object.assign(state.filters, { employee: Number(empId || 0), status, start_date: startVal, end_date: endVal, page: 1, search: '' });
            syncFilterInputs(); syncUrlParams(); highlightKpiCard(status, Boolean(isToday && status === 'new'));
            refreshOrders({ trigger: el.applyFiltersButton });
            document.getElementById('ordersFilters')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        elements.filtersForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            const el = elements;
            state.filters = {
                search: el.searchInput?.value ?? '', status: el.statusSelect?.value ?? 'all',
                product_id: Number(el.productSelect?.value || 0), start_date: el.startInput?.value ?? '',
                end_date: el.endInput?.value ?? '', landing_page: Number(el.landingSelect?.value || 0),
                fb_page: Number(el.fbPageSelect?.value || 0), employee: Number(el.employeeSelect?.value || 0),
                per_page: Number(el.perPageSelect?.value || state.filters.per_page || 20), page: 1,
            };
            syncUrlParams();
            highlightKpiCard(state.filters.status, Boolean(state.filters.start_date && state.filters.start_date === state.filters.end_date));
            refreshOrders({ trigger: el.applyFiltersButton });
        });

        elements.statusSelect?.addEventListener('change', () => {
            state.filters.status = elements.statusSelect.value;
            state.filters.page = 1;
            highlightKpiCard(state.filters.status, false);
            syncUrlParams();
            refreshOrders({ trigger: elements.applyFiltersButton });
        });

        elements.resetFilters?.addEventListener('click', (e) => {
            e?.preventDefault();
            state.filters = { search: '', status: 'all', product_id: 0, start_date: '', end_date: '', landing_page: 0, fb_page: 0, employee: 0, per_page: state.options?.per_page?.[0] || 20, page: 1 };
            syncFilterInputs(); syncUrlParams(); highlightKpiCard('all', false);
            refreshOrders({ trigger: e?.currentTarget || elements.resetFilters || null });
        });

        window.OrdersHub.EventsManager?.init(refreshOrders);

        ['CourierModal', 'DrawerManager', 'ActionsManager', 'ModalManager', 'AssignmentManager'].forEach(m => window.OrdersHub[m]?.init());

        const qs = new URLSearchParams(window.location.search);
        const openOrderId = Number(qs.get('open_order') || 0);
        if (openOrderId > 0) {
            window.OrdersHub._notifAlert = { order_id: openOrderId, type: qs.get('alert_type') || '', reason: qs.get('alert_reason') || '' };
            setTimeout(() => window.OrdersHub.DrawerManager?.openDrawerWithOrder(openOrderId), 80);
        }

        syncFilterInputs();
        highlightKpiCard(state.filters.status || 'all', Boolean(state.filters.status === 'new' && state.filters.start_date === getDhakaTodayStr() && state.filters.end_date === getDhakaTodayStr()));
        window.OrdersHub.TableRenderer.renderOrders();
        window.OrdersHub.TableRenderer.updateKpis();
        window.OrdersHub.TableRenderer.updatePagination();
        window.OrdersHub.ActionsManager.updateBulkButtons();

        window.addEventListener('popstate', (e) => {
            if (e.state?.filters) {
                state.filters = e.state.filters;
                syncFilterInputs();
                highlightKpiCard(state.filters.status || 'all', false);
                refreshOrders({ silent: false });
            }
        });

        if (window.__ordersHubSyncInterval) {
            clearInterval(window.__ordersHubSyncInterval);
        }
        window.__ordersHubSyncInterval = setInterval(() => {
            if (!document.hidden && !isUserInteracting()) refreshOrders({ silent: true }).catch(() => {});
        }, 30000);
        window.addEventListener('beforeunload', () => clearInterval(window.__ordersHubSyncInterval));

        let syncBusDebounceTimer = null;
        if (window.OrderSyncBus && !window.__ordersHubBusSubscribed) {
            window.__ordersHubBusSubscribed = true;
            window.OrderSyncBus.subscribe((evt) => {
                if (evt?.payload?.source === 'orders_hub') return;
                const newOrder = evt?.payload?.order || (evt?.payload?.id ? evt.payload : null);
                if ((evt?.type === 'order_created' || evt?.type === 'order.created') && newOrder) {
                    const curStatus = (state.filters.status || 'all').toLowerCase();
                    if (curStatus === 'all' || curStatus === 'new' || curStatus === 'pending') {
                        window.OrdersHub.TableRenderer?.prependOrder?.(newOrder);
                        return;
                    }
                }
                clearTimeout(syncBusDebounceTimer);
                syncBusDebounceTimer = setTimeout(() => {
                    if (!document.hidden && !isUserInteracting()) refreshOrders({ silent: true }).catch(() => {});
                }, 1500);
            });
        }
    }

    function bootOrdersHub() {
        if (!document.getElementById('orderHub')) return;
        try {
            initOrdersHub();
        } catch (err) {
            console.error('[OrdersHub Boot Error]:', err);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootOrdersHub);
    } else {
        bootOrdersHub();
    }

    document.addEventListener('turbo:load', bootOrdersHub);
})(window);
