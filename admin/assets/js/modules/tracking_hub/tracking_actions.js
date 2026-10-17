/**
 * Tracking Actions & Event Handlers
 * Handles form save, artifact generation, GTM export, and installation verification.
 *
 * @package Khajurabazar
 * @version 3.124.0
 */

(function (window) {
    'use strict';

    function initTrackingActions(ctx) {
        const { state, endpoints, baseUrl, csrfToken, elements, refreshContext, notify } = ctx;
        const { form, saveButton, generateButton, verifyButton, exportGtmButton, scopeSelect, levelSlugInput } = elements;
        const ui = window.TrackingUI || {};

        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                ui.setButtonLoading(saveButton, true);
                const formData = new FormData(form);
                const payload = Object.fromEntries(formData.entries());
                const slug = levelSlugInput ? levelSlugInput.value : 'essential';
                payload.tracking_plan = state.levels[slug]?.title || 'Essential';

                const scope = scopeSelect ? scopeSelect.value : '';
                if (scope) payload.landing_page_filename = scope;

                ui.callGateway(endpoints.gateway, 'save_config', payload, csrfToken)
                    .then(() => {
                        notify('Configuration saved successfully.', 'success');
                        if (scope) {
                            const existing = state.landingPageMap[scope] || {};
                            state.landingPageMap[scope] = { ...existing, ...payload, __loadedFull: true };
                        } else {
                            state.settings = { ...state.settings, ...payload };
                        }
                    })
                    .catch(err => notify(err?.message || 'Unable to save configuration.', 'error'))
                    .finally(() => ui.setButtonLoading(saveButton, false));
            });
        }

        if (generateButton) {
            generateButton.addEventListener('click', () => {
                ui.setButtonLoading(generateButton, true);
                const scope = scopeSelect ? scopeSelect.value || '' : '';
                ui.apiRequest(endpoints.generate, { landing_page_filename: scope }, csrfToken)
                    .then(() => refreshContext({ showNotifications: false }))
                    .then(() => notify('Assets generated successfully.', 'success'))
                    .catch(err => notify(err?.message || 'Failed to generate assets.', 'error'))
                    .finally(() => ui.setButtonLoading(generateButton, false));
            });
        }

        if (exportGtmButton) {
            exportGtmButton.addEventListener('click', () => {
                if (exportGtmButton.disabled) return;
                const scope = scopeSelect ? scopeSelect.value || '' : '';
                window.location.href = baseUrl + '/download_gtm.php?page=' + encodeURIComponent(scope);
            });
        }

        if (verifyButton) {
            verifyButton.addEventListener('click', () => {
                ui.setButtonLoading(verifyButton, true);
                ui.callGateway(endpoints.gateway, 'verify_install', {}, csrfToken)
                    .then(() => refreshContext({ showNotifications: false }))
                    .then(() => notify('Verification complete. Check system logs for details.', 'success'))
                    .catch(err => notify(err?.message || 'Verification failed.', 'error'))
                    .finally(() => ui.setButtonLoading(verifyButton, false));
            });
        }
    }

    window.TrackingActions = { initTrackingActions };
})(window);
