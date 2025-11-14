<?php
/**
 * Lander Project: Tracking Hub (API & Tracking)
 * 
 * This file handles the configuration of Pixel, GTM, and CAPI settings.
 * It manages global defaults and page-specific overrides.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';

// Admin check
baby_katha_require_admin();

// --- 1. Data Fetching ---
$pdo = baby_katha_db();
$settings = baby_katha_read_tracking_settings(); 
$levels = baby_katha_tracking_levels_meta();
$artifacts = baby_katha_tracking_artifacts_state();
$verification = baby_katha_load_verification_report();
$landingPages = baby_katha_all_landing_pages($pdo, true); 

// Determine current plan slug
$currentPlanTitle = $settings['tracking_plan'] ?? 'Robust';
$currentSlug = 'robust'; // Default
foreach ($levels as $level) {
    if ($level['title'] === $currentPlanTitle) {
        $currentSlug = $level['slug'];
        break;
    }
}

// Prepare levels array for JS
$levelsForClient = [];
foreach ($levels as $level) {
    $levelsForClient[$level['slug']] = $level;
}

// Prepare Bootstrap Data for JavaScript
$bootstrap = [
    'settings' => $settings,
    'levels' => $levelsForClient,
    'artifacts' => $artifacts,
    'verification' => $verification,
    'landingPages' => $landingPages,
    'baseUrl' => rtrim(BASE_URL, '/'),
    'endpoints' => [
        'gateway' => rtrim(BASE_URL, '/') . '/ajax/index.php',
        'generate' => rtrim(BASE_URL, '/') . '/generate.php',
    ],
];

$trackingCsrfToken = baby_katha_tracking_csrf_token();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Custom CSS to match the design -->
<style>
    :root {
        --bg-main: #f8fafc;
        --bg-sidebar: #ffffff;
        --bg-card: #ffffff;
        --bg-input: #f1f5f9;
        --border-color: #e2e8f0;
        --text-primary: #1e293b;
        --text-secondary: #64748b;
        --accent-color: #0891b2; /* Cyan-600 */
        --radius: 0.5rem;
    }
    
    /* Plan Cards */
    .plan-card {
        border: 2px solid var(--border-color);
        border-radius: var(--radius);
        padding: 1rem;
        cursor: pointer;
        transition: all 0.2s ease;
        background: #fff;
    }
    .plan-card:hover {
        border-color: var(--accent-color);
        background-color: #f0f9ff;
    }
    .plan-card.active {
        border-color: var(--accent-color);
        background-color: #ecfeff;
    }
    .plan-indicator {
        transition: all 0.2s;
    }

    /* Buttons */
    .btn-custom-primary {
        background-color: var(--accent-color);
        color: white;
    }
    .btn-custom-primary:hover {
        background-color: #0e7490; /* Cyan-700 */
    }
    
    /* Utility */
    .loading-spinner {
        display: inline-block;
        width: 1em;
        height: 1em;
        border: 2px solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        animation: spin 0.75s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
</style>

<div id="tracking-app" class="max-w-7xl mx-auto p-6">
    
    <!-- Page Header -->
    <header class="mb-8 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-slate-800">Tracking Hub</h1>
            <p class="text-slate-500 mt-1">Configure, generate, and verify tracking assets with ease.</p>
        </div>
        <button type="button" id="refresh-snapshot" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50">
            <i class="fas fa-sync"></i>
            <span>Refresh Snapshot</span>
        </button>
    </header>

    <div id="toast-container" class="pointer-events-none fixed top-6 right-6 z-50 space-y-2"></div>

    <!-- Alert Box (Hidden by default) -->
    <div id="tracking-alert" class="hidden rounded-lg px-4 py-3 text-sm font-medium mb-6 border"></div>

    <div class="grid grid-cols-1 lg:grid-cols-[300px_1fr] gap-8">
        
        <!-- ===== LEFT SIDEBAR ===== -->
        <aside class="space-y-6 h-fit lg:sticky lg:top-6">
            
            <!-- Actions Card -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-slate-200">
                <h3 class="font-semibold text-lg mb-4 text-slate-800">Actions</h3>
                <div class="space-y-3">
                    <button type="button" id="tool-generate-artifacts" data-loading-text="Generating..." class="w-full flex items-center justify-center gap-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold py-2.5 px-4 rounded-lg transition-colors">
                        <i class="fas fa-cogs"></i> <span data-label>Generate Assets</span>
                    </button>
                    
                    <button type="button" id="export-gtm-btn" class="w-full flex items-center justify-center gap-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold py-2.5 px-4 rounded-lg transition-colors opacity-50 cursor-not-allowed" disabled>
                        <i class="fas fa-download"></i> Export GTM JSON
                    </button>
                    
                    <button type="button" id="tool-run-verification" data-loading-text="Verifying..." class="w-full flex items-center justify-center gap-2 bg-[var(--accent-color)] text-white hover:bg-[#067a96] font-semibold py-2.5 px-4 rounded-lg transition-colors shadow-sm">
                        <i class="fas fa-check-double"></i> <span data-label>Run Verification</span>
                    </button>
                </div>
            </div>

            <hr class="border-slate-200">

            <!-- Configuration Scope -->
            <div>
                <label for="tracking_scope" class="block font-semibold text-slate-700 mb-2">Configuration Scope</label>
                <select id="tracking_scope" class="w-full bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-[var(--accent-color)] focus:border-[var(--accent-color)] block p-2.5">
                    <option value="">Global Defaults (All Pages)</option>
                    <?php foreach ($landingPages as $page): ?>
                        <option value="<?php echo htmlspecialchars($page['filename']); ?>">
                            <?php echo htmlspecialchars($page['title'] ?? $page['filename']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-slate-500 mt-1">Select a page to override global settings.</p>
            </div>

            <!-- Tracking Plan Selector -->
            <div>
                <label class="block font-semibold text-slate-700 mb-2">Tracking Plan</label>
                <div class="space-y-3" id="level-selector">
                    <?php foreach ($levels as $level): ?>
                        <?php
                        $slug = strtolower($level['slug']);
                        $isActive = $slug === $currentSlug;
                        ?>
                        <div data-level="<?php echo htmlspecialchars($slug); ?>" class="plan-card <?php echo $isActive ? 'active' : ''; ?>">
                            <input type="radio" name="tracking_plan_choice" value="<?php echo htmlspecialchars($slug); ?>" class="sr-only plan-input" <?php echo $isActive ? 'checked' : ''; ?>>
                            <div class="flex justify-between items-center">
                                <div>
                                    <span class="font-bold text-slate-800 block"><?php echo htmlspecialchars($level['title']); ?></span>
                                    <span class="text-xs text-slate-500"><?php echo $slug === 'elite' ? 'Pixel + CAPI + GTM + GA4' : ($slug === 'robust' ? 'Pixel + CAPI' : 'Pixel Only'); ?></span>
                                </div>
                                <div class="plan-indicator h-5 w-5 rounded-full border-2 <?php echo $isActive ? 'bg-[var(--accent-color)] border-transparent' : 'bg-slate-200 border-slate-300'; ?> flex items-center justify-center">
                                    <?php if($isActive): ?><i class="fas fa-check text-white text-[10px]"></i><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>

        <!-- ===== MAIN CONTENT ===== -->
        <main class="space-y-6">
            <form id="tracking-form">
                <!-- Hidden Inputs -->
                <input type="hidden" name="tracking_level_slug" id="tracking_level_slug" value="<?php echo htmlspecialchars($currentSlug); ?>">
                <input type="hidden" name="csrf_token" id="tracking-csrf-token" value="<?php echo htmlspecialchars($trackingCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                <!-- Credentials Card -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="text-lg font-semibold text-slate-800">Credentials</h2>
                    </div>
                    
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        <!-- Meta Pixel ID (Always Visible) -->
                        <div class="col-span-1">
                            <label for="pixel_id" class="block mb-2 text-sm font-medium text-slate-900">Meta Pixel ID</label>
                            <input type="text" id="pixel_id" name="pixel_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="Ex: 1234567890">
                        </div>

                        <!-- Currency (Always Visible) -->
                        <div class="col-span-1">
                            <label for="currency_code" class="block mb-2 text-sm font-medium text-slate-900">Currency</label>
                            <select id="currency_code" name="currency_code" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5">
                                <option value="BDT">BDT (Bangladeshi Taka)</option>
                                <option value="USD">USD (US Dollar)</option>
                            </select>
                        </div>

                        <!-- CAPI Token (Robust & Elite) -->
                        <div class="col-span-1 md:col-span-2" data-scope="robust,elite">
                            <label for="pixel_access_token" class="block mb-2 text-sm font-medium text-slate-900">Meta CAPI Access Token</label>
                            <div class="relative">
                                <input type="password" id="pixel_access_token" name="pixel_access_token" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5 pr-12 font-mono text-xs" placeholder="EAAG... (Server-side token)">
                                <button type="button" id="toggle-pixel-access-token" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700 focus:outline-none" aria-label="Show access token">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">Required for Server-Side Tracking.</p>
                        </div>

                        <!-- GTM ID (Elite Only) -->
                        <div class="col-span-1" data-scope="elite">
                            <label for="gtm_id" class="block mb-2 text-sm font-medium text-slate-900">GTM Container ID</label>
                            <input type="text" id="gtm_id" name="gtm_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="GTM-XXXXXXX">
                        </div>

                        <!-- GA4 ID (Elite Only) -->
                        <div class="col-span-1" data-scope="elite">
                            <label for="analytics_measurement_id" class="block mb-2 text-sm font-medium text-slate-900">GA4 Measurement ID</label>
                            <input type="text" id="analytics_measurement_id" name="analytics_measurement_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="G-XXXXXXXXXX">
                        </div>

                        <!-- Ads Conversion ID (All) -->
                        <div class="col-span-1">
                            <label for="ads_conv_id" class="block mb-2 text-sm font-medium text-slate-900">Ads Conversion ID <span class="text-gray-400 font-normal">(Optional)</span></label>
                            <input type="text" id="ads_conv_id" name="ads_conv_id" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="AW-XXXXXXX">
                        </div>

                        <!-- Ads Label (All) -->
                        <div class="col-span-1">
                            <label for="ads_conv_label" class="block mb-2 text-sm font-medium text-slate-900">Ads Conversion Label <span class="text-gray-400 font-normal">(Optional)</span></label>
                            <input type="text" id="ads_conv_label" name="ads_conv_label" class="bg-slate-50 border border-slate-300 text-slate-900 text-sm rounded-lg focus:ring-cyan-500 focus:border-cyan-500 block w-full p-2.5" placeholder="XXXX-XXXX">
                        </div>

                    </div>

                    <!-- Form Footer -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex justify-end">
                        <button type="submit" id="save-config" data-loading-text="Saving..." data-global-label="Save Global Settings" data-landing-label="Save Page Override" class="text-white bg-[var(--accent-color)] hover:bg-[#067a96] focus:ring-4 focus:outline-none focus:ring-cyan-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center inline-flex items-center gap-2">
                            <i class="fas fa-save"></i>
                            <span data-label>Save Global Settings</span>
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- Information / Help Section (Optional) -->
            <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-800">
                <div class="flex items-start gap-3">
                    <i class="fas fa-info-circle mt-1 text-blue-600"></i>
                    <div>
                        <p class="font-semibold">Tips:</p>
                        <ul class="list-disc list-inside mt-1 space-y-1 text-blue-700">
                            <li>Changes are not live until you click <b>Generate Assets</b>.</li>
                            <li><b>Elite</b> mode requires a GTM container. You can export ours using the button on the left.</li>
                        </ul>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Pass PHP Data to JS -->
<script>
window.trackingBootstrap = <?php echo json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>

<!-- Main JavaScript Logic -->
<script>
(function () {
    const bootstrap = window.trackingBootstrap || {};
    // CSRF Token from PHP
    const csrfToken = document.getElementById('tracking-csrf-token').value;
    
    const state = {
        settings: bootstrap.settings || {},
        levels: bootstrap.levels || {},
        artifacts: bootstrap.artifacts || {},
        verification: bootstrap.verification || {},
        landingPages: bootstrap.landingPages || [],
        landingPageMap: {}
    };
    const endpoints = bootstrap.endpoints || {};
    const baseUrl = (bootstrap.baseUrl || '').replace(/\/$/, '');

    // --- DOM Elements ---
    const form = document.getElementById('tracking-form');
    const alertBox = document.getElementById('tracking-alert');
    const saveButton = document.getElementById('save-config');
    const generateButton = document.getElementById('tool-generate-artifacts');
    const verifyButton = document.getElementById('tool-run-verification');
    const exportGtmButton = document.getElementById('export-gtm-btn');
    const refreshButton = document.getElementById('refresh-snapshot');
    const scopeSelect = document.getElementById('tracking_scope');
    const levelSelector = document.getElementById('level-selector');
    const levelSlugInput = document.getElementById('tracking_level_slug');
    const credentialScopes = document.querySelectorAll('[data-scope]');
    const pixelTokenInput = document.getElementById('pixel_access_token');
    const pixelTokenToggle = document.getElementById('toggle-pixel-access-token');
    const toastContainer = document.getElementById('toast-container');

    // --- Helper Functions ---
    if (pixelTokenToggle && pixelTokenInput) {
        pixelTokenToggle.addEventListener('click', () => {
            const revealing = pixelTokenInput.type === 'password';
            pixelTokenInput.type = revealing ? 'text' : 'password';
            const icon = pixelTokenToggle.querySelector('i');
            if (icon) {
                icon.className = revealing ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
            pixelTokenToggle.setAttribute('aria-label', revealing ? 'Hide access token' : 'Show access token');
        });
    }
    
    function showToast(message, tone = 'success') {
        if (!toastContainer) {
            return;
        }
        const toast = document.createElement('div');
        const toneClasses = tone === 'error'
            ? 'bg-red-600 text-white'
            : 'bg-emerald-600 text-white';
        toast.className = `pointer-events-auto rounded-lg px-4 py-3 text-sm font-semibold shadow-lg transition duration-200 opacity-0 translate-x-2 ${toneClasses}`;
        toast.innerHTML = message;
        toastContainer.appendChild(toast);

        requestAnimationFrame(() => {
            toast.classList.remove('opacity-0', 'translate-x-2');
        });

        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-x-2');
            setTimeout(() => toast.remove(), 200);
        }, 4000);
    }

    // Show Alerts (Success/Error)
    function showAlert(message, tone = 'success') {
        showToast(message, tone);
        alertBox.innerHTML = message;
        alertBox.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-700', 'border-emerald-300', 'bg-red-100', 'text-red-700', 'border-red-300');
        
        const tones = {
            success: ['bg-emerald-100', 'text-emerald-700', 'border-emerald-300'],
            error: ['bg-red-100', 'text-red-700', 'border-red-300']
        };
        
        alertBox.classList.add(...(tones[tone] || tones.success));
        alertBox.classList.remove('hidden');
        
        // Auto hide after 5 seconds unless it's a session error
        if (!message.includes('session')) {
            setTimeout(() => alertBox.classList.add('hidden'), 5000);
        }
    }

    // Button Loading State
    function setButtonLoading(button, isLoading) {
        const label = button.querySelector('[data-label]');
        const icon = button.querySelector('i');
        const loadingText = button.dataset.loadingText || 'Working...';
        
        button.disabled = isLoading;
        
        if (isLoading) {
            button.dataset.originalLabel = label ? label.textContent : '';
            button.dataset.originalIcon = icon ? icon.className : '';
            
            if (label) label.textContent = loadingText;
            if (icon) icon.className = 'fas fa-spinner fa-spin';
            button.classList.add('opacity-75', 'cursor-not-allowed');
        } else {
            if (label) label.textContent = button.dataset.originalLabel || 'Action';
            if (icon) icon.className = button.dataset.originalIcon || '';
            button.classList.remove('opacity-75', 'cursor-not-allowed');
        }
    }

    // API Request Handler with Session Check
    function apiRequest(endpoint, body = {}) {
        // Add CSRF to payload
        const payload = Object.assign({}, body, { csrf_token: csrfToken });

        return fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        }).then(async (res) => {
            const contentType = (res.headers.get('content-type') || '').toLowerCase();
            
            // 1. Handle JSON Response
            if (contentType.includes('application/json')) {
                const json = await res.json();
                if (json.status === 'ok' || json.success === true) {
                    return json;
                }
                throw new Error(json.error || json.message || 'API request failed.');
            }

            // 2. Handle Text/HTML Response (Session Expiry usually returns HTML login page)
            const raw = (await res.text()).trim();
            
            // Check for Session Timeout Indicators
            if (res.status === 401 || res.status === 419 || raw.includes('login') || raw.startsWith('<!DOCTYPE')) {
                throw new Error('আপনার সেশনটির মেয়াদ শেষ হয়েছে। আবার লগইন করে চেষ্টা করুন। <a href="../login.php" class="underline font-bold">লগইন পেজে যান</a>');
            }
            
            if (raw !== '') {
                throw new Error(raw); // Other PHP errors
            }
            
            throw new Error(`Unexpected response (HTTP ${res.status}).`);
        });
    }

    // Gateway Wrapper
    function callGateway(action, body = {}) {
        if (!action) {
            return Promise.reject(new Error('No action specified for gateway request.'));
        }
        if (!endpoints.gateway) {
            return Promise.reject(new Error('Gateway endpoint is not configured.'));
        }
        const payload = Object.assign({}, body, { action });
        return apiRequest(endpoints.gateway, payload);
    }

    // --- UI Rendering ---
    
    function populateForm(data) {
        const fields = ['pixel_id', 'pixel_access_token', 'gtm_id', 'analytics_measurement_id', 'ads_conv_id', 'ads_conv_label', 'currency_code'];
        fields.forEach(id => {
            const input = document.getElementById(id);
            if (input) input.value = data[id] ?? '';
        });

        // Determine Plan Slug
        let planSlug = 'essential';
        // Reverse lookup title to slug
        for (const [s, lvl] of Object.entries(state.levels)) {
            if (lvl.title === data.tracking_plan) {
                planSlug = s;
                break;
            }
        }
        
        applyLevel(planSlug);
    }
    
    function applyLevel(slug) {
        levelSlugInput.value = slug;
        
        // Update Cards UI
        document.querySelectorAll('.plan-card').forEach(card => {
            const isActive = card.dataset.level === slug;
            const indicator = card.querySelector('.plan-indicator');
            const radio = card.querySelector('input');
            
            card.classList.toggle('active', isActive);
            radio.checked = isActive;
            
            if (isActive) {
                indicator.className = 'plan-indicator h-5 w-5 rounded-full border-2 bg-[var(--accent-color)] border-transparent flex items-center justify-center';
                indicator.innerHTML = '<i class="fas fa-check text-white text-[10px]"></i>';
            } else {
                indicator.className = 'plan-indicator h-5 w-5 rounded-full border-2 bg-slate-200 border-slate-300 flex items-center justify-center';
                indicator.innerHTML = '';
            }
        });

        // Show/Hide Fields based on Scope
        credentialScopes.forEach(el => {
            const scopes = el.dataset.scope.split(',');
            if (scopes.includes(slug)) {
                el.style.display = 'block';
            } else {
                el.style.display = 'none';
            }
        });

        updateActionButtons();
    }

    function applyScope(scopeFilename) {
        const isGlobal = scopeFilename === "";

        if (isGlobal) {
            populateForm(state.settings);
            const saveLabel = saveButton.querySelector('[data-label]');
            if (saveLabel) {
                saveLabel.textContent = saveButton.dataset.globalLabel;
            }
            return;
        }

        const existing = state.landingPageMap[scopeFilename];
        const proceed = (pageData) => {
            const data = Object.assign({}, state.settings, pageData || {});
            populateForm(data);
            const saveLabel = saveButton.querySelector('[data-label]');
            if (saveLabel) {
                saveLabel.textContent = saveButton.dataset.landingLabel;
            }
        };

        if (existing && existing.__loadedFull) {
            proceed(existing);
            return;
        }

        callGateway('load_landing_page', { filename: scopeFilename })
            .then(res => {
                const page = res.data || {};
                page.__loadedFull = true;
                state.landingPageMap[scopeFilename] = page;
                proceed(page);
            })
            .catch(err => {
                showToast(err.message || 'Unable to load landing page data.', 'error');
                proceed(existing || {});
            });
    }

    function renderScopeOptions(selectedValue = '') {
        if (!scopeSelect) {
            return;
        }

        const fragment = document.createDocumentFragment();
        const globalOption = document.createElement('option');
        globalOption.value = '';
        globalOption.textContent = 'Global Defaults (All Pages)';
        fragment.appendChild(globalOption);

        state.landingPages.forEach(page => {
            if (!page || !page.filename) {
                return;
            }
            const option = document.createElement('option');
            option.value = page.filename;
            option.textContent = page.title || page.filename;
            fragment.appendChild(option);
        });

        scopeSelect.innerHTML = '';
        scopeSelect.appendChild(fragment);

        if (selectedValue && state.landingPageMap[selectedValue]) {
            scopeSelect.value = selectedValue;
        } else {
            scopeSelect.value = '';
        }
    }

    function syncLandingPages(pages, selectedValue) {
        const normalizedPages = Array.isArray(pages) ? pages : [];
        state.landingPages = normalizedPages;
        state.landingPageMap = {};

        normalizedPages.forEach(page => {
            if (!page || !page.filename) {
                return;
            }
            const clone = { ...page };
            if (clone.__loadedFull === undefined) {
                clone.__loadedFull = true;
            }
            state.landingPageMap[clone.filename] = clone;
        });

        if (selectedValue === undefined) {
            selectedValue = scopeSelect ? scopeSelect.value : '';
        }

        renderScopeOptions(selectedValue);
    }

    function updateActionButtons() {
        // Logic to enable/disable export button if GTM file exists
        if (!exportGtmButton) {
            return;
        }
        const hasGtmArtifact = state.artifacts['gtm_container.json']?.exists;
        exportGtmButton.disabled = !hasGtmArtifact;
        exportGtmButton.classList.toggle('opacity-50', !hasGtmArtifact);
        exportGtmButton.classList.toggle('cursor-not-allowed', !hasGtmArtifact);
    }

    function refreshContext(options = {}) {
        const { showNotifications = true } = options;
        const currentScope = scopeSelect.value || '';
        const button = refreshButton;
        const icon = button ? button.querySelector('i') : null;

        if (button) {
            button.disabled = true;
            button.classList.add('opacity-75', 'cursor-not-allowed');
            if (icon) {
                icon.classList.add('fa-spin');
            }
        }

        return callGateway('load_context')
            .then(res => {
                const data = res.data || {};
                if (data.settings) {
                    state.settings = data.settings;
                }
                if (data.levels) {
                    state.levels = data.levels;
                }
                if (data.artifacts) {
                    state.artifacts = data.artifacts;
                }
                if (data.verification) {
                    state.verification = data.verification;
                }
                const landingPages = data.landing_pages || data.landingPages;
                if (Array.isArray(landingPages)) {
                    syncLandingPages(landingPages, currentScope);
                }
                const targetScope = (currentScope && state.landingPageMap[currentScope]) ? currentScope : '';
                scopeSelect.value = targetScope;
                applyScope(targetScope);
                updateActionButtons();
                if (showNotifications) {
                    showToast('Snapshot refreshed!', 'success');
                }
                return res;
            })
            .catch(err => {
                if (showNotifications) {
                    const message = err?.message || 'Failed to refresh snapshot.';
                    showToast(message, 'error');
                }
                throw err;
            })
            .finally(() => {
                if (button) {
                    button.disabled = false;
                    button.classList.remove('opacity-75', 'cursor-not-allowed');
                    if (icon) {
                        icon.classList.remove('fa-spin');
                    }
                }
            });
    }
    
    // --- Initialization ---

    function initialize() {
        syncLandingPages(state.landingPages, '');
        
        scopeSelect.value = ""; // Default to global
        applyScope(""); 
    }

    // --- Event Listeners ---

    // 1. Plan Selection (Card Click)
    levelSelector.addEventListener('click', (e) => {
        const card = e.target.closest('.plan-card');
        if (card) applyLevel(card.dataset.level);
    });

    // 2. Scope Change
    scopeSelect.addEventListener('change', (e) => applyScope(e.target.value));

    // 3. Manual Snapshot Refresh
    if (refreshButton) {
        refreshButton.addEventListener('click', () => {
            refreshContext().catch(() => {});
        });
    }
    
    // 4. Save Config
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        setButtonLoading(saveButton, true);
        
        const formData = new FormData(form);
        const payload = Object.fromEntries(formData.entries());
        
        // Convert slug back to Title for backend compatibility if needed
        const slug = levelSlugInput.value;
        payload.tracking_plan = state.levels[slug]?.title || 'Essential'; 
        
        const scope = scopeSelect.value;
        if (scope) {
            payload.landing_page_filename = scope;
        }

        callGateway('save_config', payload)
            .then(() => {
                showToast('Configuration saved successfully.', 'success');
                // Update local state
                if (scope) {
                    const existingPage = state.landingPageMap[scope] || {};
                    state.landingPageMap[scope] = { ...existingPage, ...payload, __loadedFull: true };
                } else {
                    state.settings = {...state.settings, ...payload};
                }
            })
            .catch(err => {
                const message = err?.message || 'Unable to save configuration.';
                showToast(message, 'error');
            })
            .finally(() => setButtonLoading(saveButton, false));
    });
    
    // 5. Generate Assets
    generateButton.addEventListener('click', () => {
        setButtonLoading(generateButton, true);
        const scope = scopeSelect.value || '';
        apiRequest(endpoints.generate, { landing_page_filename: scope })
            .then(() => refreshContext({ showNotifications: false }))
            .then(() => showToast('Assets generated successfully.', 'success'))
            .catch(err => {
                const message = err?.message || 'Failed to generate assets.';
                showToast(message, 'error');
            })
            .finally(() => setButtonLoading(generateButton, false));
    });

    // 6. Export GTM Container
    if (exportGtmButton) {
        exportGtmButton.addEventListener('click', () => {
            if (exportGtmButton.disabled) {
                return;
            }
            const scope = scopeSelect.value || '';
            const query = '?page=' + encodeURIComponent(scope);
            const url = baseUrl + '/download_gtm.php' + query;
            window.location.href = url;
        });
    }

    // 7. Verify Installation
    verifyButton.addEventListener('click', () => {
        setButtonLoading(verifyButton, true);
        callGateway('verify_install')
            .then(() => refreshContext({ showNotifications: false }))
            .then(() => {
                showToast('Verification complete. Check system logs for details.', 'success');
            })
            .catch(err => {
                const message = err?.message || 'Verification failed.';
                showToast(message, 'error');
            })
            .finally(() => setButtonLoading(verifyButton, false));
    });

    // Run Init
    initialize();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
