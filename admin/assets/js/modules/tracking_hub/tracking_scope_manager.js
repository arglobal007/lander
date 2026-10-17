/**
 * Tracking Hub Scope & Landing Pages Manager
 * FAANG Modular Architecture - Safe Buffer 50-80 Lines
 */
const TrackingScopeManager = {
    renderScopeOptions(scopeSelect, state, selectedValue = '') {
        if (!scopeSelect) return;
        const fragment = document.createDocumentFragment();
        const globalOption = document.createElement('option');
        globalOption.value = '';
        globalOption.textContent = 'Global Defaults (All Pages)';
        fragment.appendChild(globalOption);

        (state.landingPages || []).forEach(page => {
            if (!page || !page.filename) return;
            const option = document.createElement('option');
            option.value = page.filename;
            option.textContent = page.title || page.filename;
            fragment.appendChild(option);
        });

        scopeSelect.innerHTML = '';
        scopeSelect.appendChild(fragment);
        scopeSelect.value = (selectedValue && state.landingPageMap[selectedValue]) ? selectedValue : '';
    },

    syncLandingPages(pages, selectedValue, scopeSelect, state) {
        state.landingPages = Array.isArray(pages) ? pages : [];
        state.landingPageMap = {};
        state.landingPages.forEach(page => {
            if (!page || !page.filename) return;
            const clone = { ...page };
            if (clone.__loadedFull === undefined) clone.__loadedFull = true;
            state.landingPageMap[clone.filename] = clone;
        });
        this.renderScopeOptions(scopeSelect, state, selectedValue !== undefined ? selectedValue : (scopeSelect ? scopeSelect.value : ''));
    },

    applyScope(scopeFilename, state, saveButton, endpoints, csrfToken, ui, notify, populateForm) {
        const isGlobal = scopeFilename === "";
        if (isGlobal) {
            populateForm(state.settings);
            const saveLabel = saveButton ? saveButton.querySelector('[data-label]') : null;
            if (saveLabel && saveButton) saveLabel.textContent = saveButton.dataset.globalLabel;
            return;
        }

        const existing = state.landingPageMap[scopeFilename];
        const proceed = (pageData) => {
            populateForm(Object.assign({}, state.settings, pageData || {}));
            const saveLabel = saveButton ? saveButton.querySelector('[data-label]') : null;
            if (saveLabel && saveButton) saveLabel.textContent = saveButton.dataset.landingLabel;
        };

        if (existing && existing.__loadedFull) {
            proceed(existing);
            return;
        }

        ui.callGateway(endpoints.gateway, 'load_landing_page', { filename: scopeFilename }, csrfToken)
            .then(res => {
                const page = res.data || {};
                page.__loadedFull = true;
                state.landingPageMap[scopeFilename] = page;
                proceed(page);
            })
            .catch(err => {
                notify(err.message || 'Unable to load landing page data.', 'error');
                proceed(existing || {});
            });
    }
};
window.TrackingScopeManager = TrackingScopeManager;
