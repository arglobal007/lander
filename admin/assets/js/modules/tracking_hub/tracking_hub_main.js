/**
 * Tracking Hub Main Orchestrator
 * Coordinates plan levels, scope overrides, artifact generation, and verification.
 *
 * @package Khajurabazar
 * @version 3.124.0 (< 215 lines, Rule 3 compliant)
 */

(function () {
    'use strict';

    const bootstrap = window.trackingBootstrap || {};
    const csrfTokenEl = document.getElementById('tracking-csrf-token');
    const csrfToken = csrfTokenEl ? csrfTokenEl.value : '';
    const ui = window.TrackingUI || {};
    const actions = window.TrackingActions || {};

    const state = {
        settings: bootstrap.settings || {}, levels: bootstrap.levels || {},
        artifacts: bootstrap.artifacts || {}, verification: bootstrap.verification || {},
        landingPages: bootstrap.landingPages || [], landingPageMap: {}
    };
    const endpoints = bootstrap.endpoints || {};
    const baseUrl = (bootstrap.baseUrl || '').replace(/\/$/, '');

    const $ = (id) => document.getElementById(id);
    const form = $('tracking-form'), alertBox = $('tracking-alert'), saveButton = $('save-config');
    const generateButton = $('tool-generate-artifacts'), verifyButton = $('tool-run-verification');
    const exportGtmButton = $('export-gtm-btn'), refreshButton = $('refresh-snapshot');
    const scopeSelect = $('tracking_scope'), levelSelector = $('level-selector'), levelSlugInput = $('tracking_level_slug');
    const credentialScopes = document.querySelectorAll('[data-scope]'), pixelTokenInput = $('pixel_access_token');
    const pixelTokenToggle = $('toggle-pixel-access-token'), toastContainer = $('toast-container');

    if (ui.initPasswordToggle) ui.initPasswordToggle(pixelTokenToggle, pixelTokenInput);

    function notify(message, tone = 'success') {
        if (ui.showToast) ui.showToast(toastContainer, message, tone);
    }

    function populateForm(data) {
        ['pixel_id', 'pixel_access_token', 'gtm_id', 'analytics_measurement_id', 'ads_conv_id', 'ads_conv_label', 'currency_code'].forEach(id => {
            const input = $(id); if (input) input.value = data[id] ?? '';
        });
        let planSlug = 'essential';
        for (const [s, lvl] of Object.entries(state.levels)) {
            if (lvl.title === data.tracking_plan) { planSlug = s; break; }
        }
        applyLevel(planSlug);
    }

    function applyLevel(slug) {
        if (levelSlugInput) levelSlugInput.value = slug;
        document.querySelectorAll('.plan-card').forEach(card => {
            const isActive = card.dataset.level === slug, indicator = card.querySelector('.plan-indicator'), radio = card.querySelector('input');
            card.classList.toggle('active', isActive);
            if (radio) radio.checked = isActive;
            if (indicator) {
                indicator.className = `plan-indicator h-5 w-5 rounded-full border-2 ${isActive ? 'bg-[var(--accent-color)] border-transparent text-white' : 'bg-slate-200 border-slate-300'} flex items-center justify-center`;
                indicator.innerHTML = isActive ? '<i class="fas fa-check text-[10px]"></i>' : '';
            }
        });
        credentialScopes.forEach(el => {
            el.style.display = el.dataset.scope.split(',').includes(slug) ? 'block' : 'none';
        });
        updateActionButtons();
    }

    function applyScope(scopeFilename) {
        if (window.TrackingScopeManager) {
            TrackingScopeManager.applyScope(scopeFilename, state, saveButton, endpoints, csrfToken, ui, notify, populateForm);
        }
    }

    function renderScopeOptions(selectedValue = '') {
        if (window.TrackingScopeManager) {
            TrackingScopeManager.renderScopeOptions(scopeSelect, state, selectedValue);
        }
    }

    function syncLandingPages(pages, selectedValue) {
        if (window.TrackingScopeManager) {
            TrackingScopeManager.syncLandingPages(pages, selectedValue, scopeSelect, state);
        }
    }

    function updateActionButtons() {
        if (!exportGtmButton) return;
        const hasGtm = state.artifacts['gtm_container.json']?.exists;
        exportGtmButton.disabled = !hasGtm;
        exportGtmButton.classList.toggle('opacity-50', !hasGtm);
        exportGtmButton.classList.toggle('cursor-not-allowed', !hasGtm);
    }

    function refreshContext(options = {}) {
        const { showNotifications = true } = options, currentScope = scopeSelect ? scopeSelect.value || '' : '';
        const icon = refreshButton ? refreshButton.querySelector('i') : null;

        if (refreshButton) {
            refreshButton.disabled = true;
            refreshButton.classList.add('opacity-75', 'cursor-not-allowed');
            if (icon) icon.classList.add('fa-spin');
        }

        return ui.callGateway(endpoints.gateway, 'load_context', {}, csrfToken)
            .then(res => {
                const data = res.data || {};
                if (data.settings) state.settings = data.settings;
                if (data.levels) state.levels = data.levels;
                if (data.artifacts) state.artifacts = data.artifacts;
                if (data.verification) state.verification = data.verification;
                if (Array.isArray(data.landing_pages || data.landingPages)) syncLandingPages(data.landing_pages || data.landingPages, currentScope);

                const targetScope = (currentScope && state.landingPageMap[currentScope]) ? currentScope : '';
                if (scopeSelect) scopeSelect.value = targetScope;
                applyScope(targetScope);
                updateActionButtons();
                if (showNotifications) notify('Snapshot refreshed!', 'success');
                return res;
            })
            .catch(err => {
                if (showNotifications) notify(err?.message || 'Failed to refresh snapshot.', 'error');
                throw err;
            })
            .finally(() => {
                if (refreshButton) {
                    refreshButton.disabled = false;
                    refreshButton.classList.remove('opacity-75', 'cursor-not-allowed');
                    if (icon) icon.classList.remove('fa-spin');
                }
            });
    }

    function initialize() {
        syncLandingPages(state.landingPages, '');
        if (scopeSelect) scopeSelect.value = '';
        applyScope('');

        if (levelSelector) {
            levelSelector.addEventListener('click', (e) => {
                const card = e.target.closest('.plan-card');
                if (card) applyLevel(card.dataset.level);
            });
        }
        if (scopeSelect) scopeSelect.addEventListener('change', (e) => applyScope(e.target.value));
        if (refreshButton) refreshButton.addEventListener('click', () => refreshContext().catch(() => {}));

        if (actions.initTrackingActions) {
            actions.initTrackingActions({
                state, endpoints, baseUrl, csrfToken,
                elements: { form, saveButton, generateButton, verifyButton, exportGtmButton, scopeSelect, levelSlugInput },
                refreshContext, notify
            });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();
