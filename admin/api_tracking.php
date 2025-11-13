<?php
// admin/api_tracking.php (UPDATED)

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';


baby_katha_require_admin();

// --- ? UPDATED Data Fetching Logic ---
$pdo = baby_katha_db();
// Use the new function from root config.php to get global settings
$settings = baby_katha_read_tracking_settings(); 
$levels = baby_katha_tracking_levels_meta();
$artifacts = baby_katha_tracking_artifacts_state();
$verification = baby_katha_load_verification_report();
// Always fetch a freshly synced list of landing pages (filesystem -> DB)
$landingPages = baby_katha_all_landing_pages($pdo, true); 

// Correctly determine the current slug from settings
$currentPlanTitle = $settings['tracking_plan'] ?? 'Robust';
$currentSlug = 'robust'; // Default
foreach ($levels as $level) {
    if ($level['title'] === $currentPlanTitle) {
        $currentSlug = $level['slug'];
        break;
    }
}

// Prepare levels for client-side with slug as key
$levelsForClient = [];
foreach ($levels as $level) {
    $levelsForClient[$level['slug']] = $level;
}

// ? UPDATED Bootstrap data for JavaScript
$bootstrap = [
    'settings' => $settings,
    'levels' => $levelsForClient,
    'artifacts' => $artifacts,
    'verification' => $verification,
    'landingPages' => $landingPages,
    'baseUrl' => rtrim(BASE_URL, '/'),
    'endpoints' => [
        // Assuming your ajax files are in the root ajax/ folder
        'load' => rtrim(BASE_URL, '/') . '/ajax/load_context.php',
        'save' => rtrim(BASE_URL, '/') . '/ajax/save_config.php',
        'generate' => rtrim(BASE_URL, '/') . '/generate.php', // Root generate.php
        'verify' => rtrim(BASE_URL, '/') . '/ajax/verify_install.php',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- Custom CSS (No changes, remains the same) -->
<style>
    :root {
        --bg-main: #f8fafc;
        --bg-sidebar: #ffffff;
        --bg-card: #ffffff;
        --bg-input: #f1f5f9;
        --border-color: #e2e8f0;
        --text-primary: #1e293b;
        --text-secondary: #64748b;
        --text-link: #0891b2;
        --accent-color: #0891b2; /* Cyan */
        --success-color: #10b981; /* Emerald */
        --danger-color: #ef4444; /* Red */
        --radius: 0.75rem; /* 12px */
        --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
    }
    body { background-color: var(--bg-main); color: var(--text-primary); }
    .tracking-hub-grid { display: grid; grid-template-columns: 280px 1fr; gap: 2rem; }
    .sidebar { background-color: var(--bg-sidebar); border-radius: var(--radius); box-shadow: var(--shadow); padding: 1.5rem; height: fit-content; position: sticky; top: 1.5rem; }
    .main-content { min-width: 0; }
    .card { background-color: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
    .card-header { padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); }
    .card-body { padding: 1.5rem; }
    .card-footer { padding: 1rem 1.5rem; border-top: 1px solid var(--border-color); background-color: #f8fafc; }
    .btn { display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 600; padding: 0.625rem 1rem; border-radius: 0.5rem; transition: all 0.2s; }
    .btn-primary { background-color: var(--accent-color); color: white; border: 1px solid var(--accent-color); }
    .btn-primary:hover { background-color: #0e7490; }
    .btn-secondary { background-color: white; color: var(--text-secondary); border: 1px solid var(--border-color); }
    .btn-secondary:hover { border-color: #94a3b8; color: var(--text-primary); }
    .btn:disabled { opacity: 0.5; cursor: not-allowed; }
    .input { display: block; width: 100%; background-color: var(--bg-input); border: 1px solid var(--border-color); border-radius: 0.5rem; padding: 0.625rem 0.75rem; transition: all 0.2s; }
    .input:focus { outline: none; border-color: var(--accent-color); box-shadow: 0 0 0 2px rgba(8, 145, 178, 0.2); }
    .label { font-weight: 500; color: var(--text-primary); margin-bottom: 0.5rem; display: block; }
    .plan-card { border: 2px solid var(--border-color); border-radius: 0.5rem; padding: 1rem; cursor: pointer; transition: all 0.2s; }
    .plan-card:hover { border-color: var(--accent-color); }
    .plan-card.active { border-color: var(--accent-color); background-color: #f0f9ff; }
    @media (max-width: 1023px) {
        .tracking-hub-grid { grid-template-columns: 1fr; }
        .sidebar { position: static; top: auto; }
    }
</style>

<div id="tracking-app" class="max-w-7xl mx-auto p-6">
    <!-- Header (No changes) -->
    <header class="mb-8">
        <h1 class="text-3xl font-bold text-slate-800">Tracking Hub</h1>
        <p class="text-slate-500 mt-1">Configure, generate, and verify tracking assets with ease.</p>
    </header>

    <!-- Alert Placeholder (No changes) -->
    <div id="tracking-alert" class="hidden rounded-lg px-4 py-3 text-sm font-medium mb-6"></div>

    <div class="tracking-hub-grid">
        <!-- ===== Left Sidebar (No changes in HTML structure) ===== -->
        <aside class="sidebar space-y-6">
            <div>
                <h3 class="font-semibold text-lg">Actions</h3>
                <div class="space-y-2 mt-3">
                    <!-- ? Generate button logic will now work -->
                    <button type="button" id="tool-generate-artifacts" data-loading-text="Generating..." class="btn btn-secondary w-full justify-center">
                        <i class="fas fa-cogs"></i><span data-label>Generate Assets</span>
                    </button>
                    <!-- ? Export button logic will now work -->
                    <a id="tool-export-json" href="<?php echo htmlspecialchars(rtrim(BASE_URL, '/') . '/tracking/gtm_container.json'); ?>" download class="btn btn-secondary w-full justify-center pointer-events-none opacity-50">
                        <i class="fas fa-download"></i>Export GTM JSON
                    </a>
                    <!-- ? Verification button logic will now work -->
                    <button type="button" id="tool-run-verification" data-loading-text="Verifying..." class="btn btn-primary w-full justify-center">
                        <i class="fas fa-check-double"></i><span data-label>Run Verification</span>
                    </button>
                </div>
            </div>
            
            <hr class="border-slate-200">

            <div>
                <label for="tracking_scope" class="label">Configuration Scope</label>
                <select id="tracking_scope" class="input">
                    <option value="">Global Defaults</option>
                    <?php foreach ($landingPages as $page): ?>
                        <option value="<?php echo htmlspecialchars($page['filename']); ?>"><?php echo htmlspecialchars($page['title'] ?? $page['filename']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="label">Tracking Plan</label>
                <div class="space-y-2" id="level-selector">
                    <?php foreach ($levels as $level): ?>
                        <?php
                        $slug = strtolower($level['slug']);
                        $isActive = $slug === $currentSlug;
                        ?>
                        <div data-level="<?php echo htmlspecialchars($slug); ?>" class="plan-card <?php echo $isActive ? 'active' : ''; ?>">
                            <input type="radio" name="tracking_plan_choice" value="<?php echo htmlspecialchars($slug); ?>" class="sr-only plan-input" <?php echo $isActive ? 'checked' : ''; ?>>
                            <div class="flex justify-between items-center">
                                <span class="font-semibold"><?php echo htmlspecialchars($level['title']); ?></span>
                                <div class="plan-indicator h-4 w-4 rounded-full border-4 <?php echo $isActive ? 'bg-cyan-600 border-white ring-2 ring-cyan-600' : 'bg-slate-300 border-white ring-1 ring-slate-300'; ?>"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>

        <!-- ===== Main Content (No changes in HTML structure) ===== -->
        <main class="main-content space-y-6">
            <form id="tracking-form">
                <!-- ? Hidden tracking_level is now reliably a slug -->
                <input type="hidden" name="tracking_level_slug" id="tracking_level_slug" value="<?php echo htmlspecialchars($currentSlug); ?>">
                
                <!-- Other hidden inputs can be removed as we send a clean payload from JS -->

                <div class="card">
                    <div class="card-header"><h2 class="text-lg font-semibold">Credentials</h2></div>
                    <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">
                        <div>
                            <label for="pixel_id" class="label">Meta Pixel ID</label>
                            <input type="text" id="pixel_id" name="pixel_id" class="input" placeholder="1234567890">
                        </div>
                        <div>
                            <label for="currency_code" class="label">Currency</label>
                            <select id="currency_code" name="currency_code" class="input">
                                <option value="BDT">BDT</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                        <div class="md:col-span-2" data-scope="robust,elite">
                            <label for="pixel_access_token" class="label">Meta CAPI Access Token</label>
                            <textarea id="pixel_access_token" name="pixel_access_token" rows="3" class="input" placeholder="Server-side only"></textarea>
                        </div>
                        <div data-scope="elite">
                            <label for="gtm_id" class="label">GTM ID</label>
                            <input type="text" id="gtm_id" name="gtm_id" class="input" placeholder="GTM-XXXXXXX">
                        </div>
                        <div data-scope="elite">
                            <label for="analytics_measurement_id" class="label">GA4 Measurement ID</label>
                            <input type="text" id="analytics_measurement_id" name="analytics_measurement_id" class="input" placeholder="G-XXXXXXXXXX">
                        </div>
                        <div>
                            <label for="ads_conv_id" class="label">Ads Conversion ID</label>
                            <input type="text" id="ads_conv_id" name="ads_conv_id" class="input" placeholder="AW-XXXXXXX">
                        </div>
                        <div>
                            <label for="ads_conv_label" class="label">Ads Conversion Label</label>
                            <input type="text" id="ads_conv_label" name="ads_conv_label" class="input" placeholder="XXXX-XXXX">
                        </div>
                    </div>
                    <div class="card-footer flex justify-end">
                        <button type="submit" id="save-config" data-loading-text="Saving..." data-global-label="Save Global Settings" data-landing-label="Save Page Override" class="btn btn-primary">
                            <i class="fas fa-save"></i>
                            <span data-label>Save Global Settings</span>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Artifact & Verification Status (No changes in HTML structure) -->
            <!-- ... your existing HTML for these sections ... -->
        </main>
    </div>
</div>

<script>
window.trackingBootstrap = <?php echo json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script>
// ? ENTIRE JAVASCRIPT SECTION IS REWRITTEN FOR CLARITY AND CORRECTNESS
(function () {
    const bootstrap = window.trackingBootstrap || {};
    const state = {
        settings: bootstrap.settings || {},
        levels: bootstrap.levels || {},
        artifacts: bootstrap.artifacts || {},
        verification: bootstrap.verification || {},
        landingPages: bootstrap.landingPages || [],
        landingPageMap: {}
    };
    const endpoints = bootstrap.endpoints || {};

    // --- DOM Elements ---
    const app = document.getElementById('tracking-app');
    const form = document.getElementById('tracking-form');
    const alertBox = document.getElementById('tracking-alert');
    const saveButton = document.getElementById('save-config');
    const generateButton = document.getElementById('tool-generate-artifacts');
    const verifyButton = document.getElementById('tool-run-verification');
    const exportGtmButton = document.getElementById('tool-export-json');
    const scopeSelect = document.getElementById('tracking_scope');
    const levelSelector = document.getElementById('level-selector');
    const levelSlugInput = document.getElementById('tracking_level_slug');
    const credentialScopes = document.querySelectorAll('[data-scope]');

    // --- Helper Functions ---
    function showAlert(message, tone = 'success') {
        alertBox.textContent = message;
        alertBox.className = 'rounded-lg px-4 py-3 text-sm font-medium mb-6 border';
        const tones = {
            success: ['bg-emerald-100', 'text-emerald-700', 'border-emerald-300'],
            error: ['bg-red-100', 'text-red-700', 'border-red-300']
        };
        alertBox.classList.add(...(tones[tone] || tones.success));
        setTimeout(() => alertBox.className = 'hidden', 4000);
    }

    function setButtonLoading(button, isLoading) {
        const label = button.querySelector('[data-label]');
        const loadingText = button.dataset.loadingText || 'Working...';
        button.disabled = isLoading;
        if (label) {
            if (isLoading) {
                button.dataset.originalLabel = label.textContent;
                label.textContent = loadingText;
            } else {
                label.textContent = button.dataset.originalLabel || 'Action';
            }
        }
    }

    function apiRequest(endpoint, body = {}) {
        return fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body)
        }).then(res => res.json()).then(json => {
            if (json.status === 'ok') return json;
            throw new Error(json.error || 'API request failed.');
        });
    }

    // --- UI Rendering ---
    function populateForm(data) {
        const fields = ['pixel_id', 'pixel_access_token', 'gtm_id', 'analytics_measurement_id', 'ads_conv_id', 'ads_conv_label', 'currency_code'];
        fields.forEach(id => {
            const input = document.getElementById(id);
            if (input) input.value = data[id] || '';
        });
        const planSlug = slugFromPlanTitle(data.tracking_plan);
        applyLevel(planSlug);
    }
    
    function applyLevel(slug) {
        levelSlugInput.value = slug;
        document.querySelectorAll('.plan-card').forEach(card => {
            const isActive = card.dataset.level === slug;
            card.classList.toggle('active', isActive);
            card.querySelector('.plan-input').checked = isActive;
        });
        credentialScopes.forEach(el => {
            const scopes = el.dataset.scope.split(',');
            el.style.display = scopes.includes(slug) ? '' : 'none';
        });
        updateActionButtons();
    }

    function applyScope(scopeFilename) {
        const isGlobal = scopeFilename === "";
        const data = isGlobal ? state.settings : state.landingPageMap[scopeFilename];
        
        populateForm(data);
        
        const saveLabel = saveButton.querySelector('[data-label]');
        if (saveLabel) {
            saveLabel.textContent = isGlobal ? saveButton.dataset.globalLabel : saveButton.dataset.landingLabel;
        }
    }

    function updateActionButtons() {
        const plan = levelSlugInput.value;
        const gtmId = document.getElementById('gtm_id').value;
        const ga4Id = document.getElementById('analytics_measurement_id').value;

        const isGtmReady = plan === 'elite' && gtmId.trim() && ga4Id.trim();
        const hasGtmArtifact = state.artifacts['gtm_container.json']?.exists;
        
        exportGtmButton.classList.toggle('pointer-events-none', !hasGtmArtifact);
        exportGtmButton.classList.toggle('opacity-50', !hasGtmArtifact);
    }
    
    // --- State Management & Initialization ---
    function slugFromPlanTitle(title) {
        for (const slug in state.levels) {
            if (state.levels[slug].title === title) return slug;
        }
        return 'essential';
    }
    
    function planTitleFromSlug(slug) {
        return state.levels[slug]?.title || 'Essential';
    }
    
    function refreshContext() {
        setButtonLoading(saveButton, true);
        apiRequest(endpoints.load).then(json => {
            state.settings = json.data.settings;
            state.landingPages = json.data.landing_pages;
            state.artifacts = json.data.artifacts;
            state.verification = json.data.verification;
            
            state.landingPageMap = {};
            state.landingPages.forEach(p => state.landingPageMap[p.filename] = p);

            applyScope(scopeSelect.value);
            // Re-render dynamic parts if needed (e.g., artifact/verification tables)
            showAlert('Context refreshed.', 'success');
        }).catch(err => showAlert(err.message, 'error'))
          .finally(() => setButtonLoading(saveButton, false));
    }

    function initialize() {
        state.landingPages.forEach(p => state.landingPageMap[p.filename] = p);
        scopeSelect.value = "";
        applyScope(""); // Start with global scope
    }

    // --- Event Handlers ---
    levelSelector.addEventListener('click', (e) => {
        const card = e.target.closest('.plan-card');
        if (card) applyLevel(card.dataset.level);
    });

    scopeSelect.addEventListener('change', (e) => applyScope(e.target.value));
    
    form.addEventListener('input', updateActionButtons);

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        setButtonLoading(saveButton, true);
        
        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());
        payload.tracking_plan = planTitleFromSlug(levelSlugInput.value); // Send title to backend
        
        const scope = scopeSelect.value;
        if (scope) {
            payload.landing_page_filename = scope;
        }

        apiRequest(endpoints.save, payload)
            .then(() => {
                showAlert('Configuration saved successfully.', 'success');
                refreshContext();
            })
            .catch(err => showAlert(err.message, 'error'))
            .finally(() => setButtonLoading(saveButton, false));
    });
    
    generateButton.addEventListener('click', () => {
        setButtonLoading(generateButton, true);
        apiRequest(endpoints.generate)
            .then(json => {
                showAlert('Assets generated successfully.', 'success');
                refreshContext();
            })
            .catch(err => showAlert(err.message, 'error'))
            .finally(() => setButtonLoading(generateButton, false));
    });

    verifyButton.addEventListener('click', () => {
        setButtonLoading(verifyButton, true);
        apiRequest(endpoints.verify)
            .then(json => {
                showAlert('Verification complete.', 'success');
                // You can update the verification dashboard here with json.report
                refreshContext();
            })
            .catch(err => showAlert(err.message, 'error'))
            .finally(() => setButtonLoading(verifyButton, false));
    });

    // Initial Load
    initialize();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
