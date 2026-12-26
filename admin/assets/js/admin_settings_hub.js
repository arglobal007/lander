/**
 * Admin Settings Hub Client Controller
 * Manages tab transitions, role-permission sync, and AI custom models.
 */

var initSettingsHub = () => {
    /**
     * 1. Settings Tab Management
     */
    (() => {
        const tabButtons = document.querySelectorAll('.settings-nav-trigger');
        const tabPanels = document.querySelectorAll('.settings-panel');
        const serverActiveTab = window._serverActiveTab || 'general';

        const normalizeTarget = (value) => (value || '').replace(/^#?tab-/, '').replace(/^#/, '');

        const resolveInitialTab = () => {
            const hashCandidate = normalizeTarget(window.location.hash);
            if (hashCandidate && Array.from(tabPanels).some(panel => panel.dataset.settingsPanel === hashCandidate)) {
                return hashCandidate;
            }
            return serverActiveTab;
        };

        const activateTab = (targetKey) => {
            if (!targetKey) return;

            tabButtons.forEach((button) => {
                const isActive = button.dataset.settingsTarget === targetKey;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-pressed', String(isActive));
                button.setAttribute('aria-current', isActive ? 'page' : 'false');
            });

            tabPanels.forEach((panel) => {
                const isActive = panel.dataset.settingsPanel === targetKey;
                panel.classList.toggle('hidden', !isActive);
                panel.setAttribute('aria-hidden', String(!isActive));
            });

            if (history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', targetKey);
                url.hash = `tab-${targetKey}`;
                history.replaceState(null, '', url);
            }
        };

        tabButtons.forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                activateTab(button.dataset.settingsTarget);
            });
        });

        activateTab(resolveInitialTab());
    })();

    /**
     * 2. Roles & Permissions Management
     */
    (() => {
        const roleSelector = document.getElementById('role-selector');
        if (!roleSelector) return;

        const rolePermissionsData = window._rolePermissionsData || {};
        const permissionCheckboxes = document.querySelectorAll('[data-permission-key]');

        const syncPermissionsUI = (roleId) => {
            const allowedPermissions = new Set(rolePermissionsData[roleId] || []);
            permissionCheckboxes.forEach((checkbox) => {
                checkbox.checked = allowedPermissions.has(checkbox.dataset.permissionKey);
            });
        };

        roleSelector.addEventListener('change', () => {
            syncPermissionsUI(roleSelector.value);
        });

        // Initial sync on page load
        syncPermissionsUI(roleSelector.value);
    })();

    /**
     * 3. AI Engine Custom Models Management
     */
    (() => {
        const aiForm = document.getElementById('ai-engine-form');
        if (!aiForm) return;

        const modelsList = document.getElementById('custom-models-list');
        const modelsPlaceholder = document.getElementById('custom-models-placeholder');
        const payloadField = document.getElementById('custom-models-payload');
        const template = document.getElementById('custom-model-row-template');
        const addButton = document.getElementById('add-custom-model');

        const updatePlaceholderVisibility = () => {
            if (!modelsPlaceholder) return;
            const hasRows = modelsList.querySelector('.custom-model-row') !== null;
            modelsPlaceholder.classList.toggle('hidden', hasRows);
        };

        const createRow = (model = { name: '', endpoint: '', api_key: '' }) => {
            if (!template) return;

            const fragment = template.content.cloneNode(true);
            const row = fragment.querySelector('.custom-model-row');
            if (!row) return;

            row.querySelector('[data-field="name"]').value = model.name || '';
            row.querySelector('[data-field="endpoint"]').value = model.endpoint || '';
            row.querySelector('[data-field="api_key"]').value = model.api_key || '';

            const removeButton = row.querySelector('[data-remove-row]');
            removeButton?.addEventListener('click', () => {
                row.remove();
                updatePlaceholderVisibility();
            });

            modelsList.appendChild(row);
            updatePlaceholderVisibility();
        };

        const hydrateFromInitialData = () => {
            let initialModels = [];
            try {
                const modelsJson = modelsList.dataset.models;
                if (modelsJson && modelsJson.trim() !== '' && modelsJson.trim() !== '[]') {
                    initialModels = JSON.parse(modelsJson);
                }
            } catch (error) {
                console.error('Error parsing custom AI models data:', error);
            }

            if (Array.isArray(initialModels)) {
                initialModels.forEach(model => createRow(model));
            }
            updatePlaceholderVisibility();
        };

        const serializeModelsForSubmission = () => {
            const payload = [];
            modelsList.querySelectorAll('.custom-model-row').forEach((row) => {
                const name = row.querySelector('[data-field="name"]').value.trim();
                const endpoint = row.querySelector('[data-field="endpoint"]').value.trim();
                const apiKey = row.querySelector('[data-field="api_key"]').value.trim();

                if (name !== '' && endpoint !== '') {
                    payload.push({ name, endpoint, api_key: apiKey });
                }
            });
            payloadField.value = JSON.stringify(payload);
        };

        addButton?.addEventListener('click', (e) => {
            e.preventDefault();
            createRow();
        });

        aiForm.addEventListener('submit', serializeModelsForSubmission);

        // Populate the list from server data on page load
        hydrateFromInitialData();
    })();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initSettingsHub);
} else {
    initSettingsHub();
}
