<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../tracking/helpers.php';

baby_katha_require_admin();

$settings = baby_katha_tracking_settings();
$levels = baby_katha_tracking_levels_meta();
$artifacts = baby_katha_tracking_artifacts_state();
$verification = baby_katha_load_verification_report();

$currentLevelName = $settings['tracking_plan'] ?? 'Robust';
$currentMeta = $levels[$currentLevelName] ?? reset($levels);
$currentSlug = strtolower($currentMeta['slug'] ?? 'robust');

$levelsForClient = [];
foreach ($levels as $meta) {
    $levelsForClient[$meta['slug']] = $meta;
}

$bootstrap = [
    'settings' => $settings,
    'levels' => $levelsForClient,
    'artifacts' => $artifacts,
    'verification' => $verification,
    'baseUrl' => rtrim(BASE_URL, '/'),
    'endpoints' => [
        'load' => rtrim(BASE_URL, '/') . '/ajax/load_context.php',
        'save' => rtrim(BASE_URL, '/') . '/ajax/save_config.php',
        'generate' => rtrim(BASE_URL, '/') . '/generate.php',
        'verify' => rtrim(BASE_URL, '/') . '/ajax/verify_install.php',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-6 space-y-6" id="tracking-app">
    <header class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="uppercase tracking-wide text-xs font-semibold text-indigo-600">Marketing Ops</p>
            <h1 class="text-2xl font-semibold text-gray-900">Dynamic Tracking Hub</h1>
            <p class="text-sm text-gray-500">Select your stack, auto-load credentials, then generate and verify tracking assets.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="button" id="run-verification" data-loading-text="Verifying..." class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                <i class="fas fa-bullseye"></i>
                <span data-label>Run Verification</span>
            </button>
        </div>
    </header>

    <div id="tracking-alert" class="hidden rounded-lg border px-4 py-3 text-sm"></div>

    <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <header class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Select Tracking Level</h2>
                <p class="text-sm text-gray-500">Each card maps to a template set under <code class="text-xs font-mono bg-slate-100 px-2 py-0.5 rounded">/core/templates/{level}</code>.</p>
            </div>
            <button type="button" id="refresh-context" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <i class="fas fa-sync-alt"></i>
                Refresh Snapshot
            </button>
        </header>
        <div class="grid gap-4 md:grid-cols-3" id="level-selector">
            <?php foreach ($levels as $level): ?>
                <?php
                $slug = strtolower($level['slug']);
                $isActive = $slug === $currentSlug;
                ?>
                <button type="button"
                        data-level-card
                        data-level="<?php echo htmlspecialchars($slug); ?>"
                        class="flex h-full flex-col gap-3 rounded-xl border px-4 py-4 text-left transition hover:border-indigo-300 hover:shadow-md <?php echo $isActive ? 'border-indigo-500 shadow-md bg-indigo-50/40' : 'border-gray-200 bg-white'; ?>">
                    <div class="flex items-center justify-between">
                        <p class="text-base font-semibold text-gray-900"><?php echo htmlspecialchars($level['title']); ?></p>
                        <span class="inline-flex h-3 w-3 rounded-full <?php echo $isActive ? 'bg-indigo-600' : 'bg-gray-300'; ?>"></span>
                    </div>
                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($level['description']); ?></p>
                    <ul class="space-y-1 text-xs text-gray-500">
                        <?php foreach ($level['features'] as $feature): ?>
                            <li class="flex items-center gap-2">
                                <i class="fas fa-check text-emerald-500"></i>
                                <span><?php echo htmlspecialchars($feature); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </button>
            <?php endforeach; ?>
        </div>
    </section>

    <form id="tracking-form" class="space-y-6">
        <input type="hidden" name="tracking_level" id="tracking_level" value="<?php echo htmlspecialchars($currentSlug); ?>">
        <input type="hidden" id="primary_language" name="primary_language" value="<?php echo htmlspecialchars($settings['primary_language']); ?>">
        <input type="hidden" id="business_model" name="business_model" value="<?php echo htmlspecialchars($settings['business_model']); ?>">
        <input type="hidden" id="thank_you_page" name="thank_you_page" value="<?php echo htmlspecialchars($settings['thank_you_page']); ?>">
        <input type="hidden" id="order_processing_logic" name="order_processing_logic" value="<?php echo htmlspecialchars($settings['order_processing_logic']); ?>">
        <input type="hidden" id="global_header_file" name="global_header_file" value="<?php echo htmlspecialchars($settings['global_header_file']); ?>">

        <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <header>
                <h2 class="text-lg font-semibold text-gray-900">Brand Identity</h2>
                <p class="text-sm text-gray-500">Customize the label and logo that appear across the admin header and tracking artifacts.</p>
            </header>
            <div class="grid gap-6 md:grid-cols-2">
                <div class="space-y-2">
                    <label for="project_name" class="block text-sm font-medium text-gray-700">Project Name</label>
                    <input
                        type="text"
                        id="project_name"
                        name="project_name"
                        value="<?php echo htmlspecialchars($settings['project_name']); ?>"
                        class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Lander"
                        required
                    >
                    <p class="text-xs text-gray-500">Shown on the admin sidebar, dashboards, and data-layer exports.</p>
                </div>
                <div class="space-y-3">
                    <label for="project_logo_url" class="block text-sm font-medium text-gray-700">Header Logo URL</label>
                    <input
                        type="text"
                        id="project_logo_url"
                        name="project_logo_url"
                        value="<?php echo htmlspecialchars($settings['project_logo_url'] ?? ''); ?>"
                        class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="storage/uploads/brand-logo.png"
                    >
                    <p class="text-xs text-gray-500">Use an absolute URL or relative path (e.g. storage/uploads/logo.png).</p>
                    <div class="flex items-center gap-3">
                        <div id="brand-logo-preview" class="flex h-12 w-12 items-center justify-center rounded-xl border border-dashed border-gray-300 bg-gray-50">
                            <img id="brand-logo-preview-img" src="" alt="Brand logo preview" class="hidden h-10 w-10 object-contain">
                            <span id="brand-logo-preview-fallback" class="text-xs font-semibold text-gray-400">Logo</span>
                        </div>
                        <div id="brand-logo-preview-hint" class="text-xs text-gray-500">Preview updates automatically.</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <header>
                <h2 class="text-lg font-semibold text-gray-900">Tracking Credentials</h2>
                <p class="text-sm text-gray-500">Currency feeds the data layer; other fields toggle based on level.</p>
            </header>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="currency_code" class="block text-sm font-medium text-gray-700">Currency Code</label>
                    <input type="text" id="currency_code" name="currency_code" maxlength="3" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm uppercase focus:border-indigo-500 focus:ring-indigo-500" placeholder="USD">
                </div>
                <div>
                    <label for="pixel_id" class="block text-sm font-medium text-gray-700">Meta Pixel ID</label>
                    <input type="text" id="pixel_id" name="pixel_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="1234567890">
                </div>
                <div data-scope="robust,elite">
                    <label for="pixel_access_token" class="block text-sm font-medium text-gray-700">Meta CAPI Access Token</label>
                    <input type="text" id="pixel_access_token" name="pixel_access_token" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Server-side only">
                </div>
                <div data-scope="elite">
                    <label for="gtm_id" class="block text-sm font-medium text-gray-700">Google Tag Manager ID</label>
                    <input type="text" id="gtm_id" name="gtm_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="GTM-XXXXXXX">
                </div>
                <div data-scope="elite">
                    <label for="analytics_measurement_id" class="block text-sm font-medium text-gray-700">GA4 Measurement ID</label>
                    <input type="text" id="analytics_measurement_id" name="analytics_measurement_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="G-XXXXXXXXXX">
                </div>
            </div>
        </section>

        <div class="flex justify-end rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <button type="submit" id="save-config" data-loading-text="Saving..." class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <i class="fas fa-save"></i>
                <span data-label>Save Configuration</span>
            </button>
        </div>
    </form>

    <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <header class="flex flex-col gap-1">
            <h2 class="text-lg font-semibold text-gray-900">Tools</h2>
            <p class="text-sm text-gray-500">Generate and download the Elite GTM container JSON when you need to sync a workspace.</p>
        </header>
        <div class="flex flex-wrap gap-3">
            <button type="button" id="generate-gtm" data-loading-text="Generating..." class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <i class="fas fa-boxes"></i>
                <span data-label>GTM Container Generator</span>
            </button>
            <a id="download-gtm" href="<?php echo htmlspecialchars(rtrim(BASE_URL, '/') . '/tracking/gtm_container.json'); ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900">
                <i class="fas fa-download"></i>
                Download GTM JSON
            </a>
        </div>
        <p id="gtm-status" class="text-xs text-slate-500">
            <?php
            $gtmArtifact = $artifacts['gtm_container.json'] ?? null;
            if (!empty($gtmArtifact['exists'])) {
                echo 'Last generated at ' . htmlspecialchars($gtmArtifact['updated_at'] ?? 'recently') . '.';
            } else {
                echo 'GTM container not generated yet.';
            }
            ?>
        </p>
    </section>

    <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <header>
            <h2 class="text-lg font-semibold text-gray-900">Artifact Status</h2>
            <p class="text-sm text-gray-500">Generated files live under <code class="text-xs font-mono bg-slate-100 px-2 py-0.5 rounded">/tracking</code>.</p>
        </header>
        <div class="overflow-x-auto rounded-lg border border-slate-100">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-2 text-left font-medium text-slate-600">Artifact</th>
                        <th class="px-4 py-2 text-left font-medium text-slate-600">Status</th>
                        <th class="px-4 py-2 text-left font-medium text-slate-600">Updated</th>
                    </tr>
                </thead>
                <tbody id="artifact-list" class="divide-y divide-slate-50 bg-white">
                    <?php foreach ($artifacts as $name => $data): ?>
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-slate-700"><?php echo htmlspecialchars($name); ?></td>
                            <td class="px-4 py-2">
                                <span class="inline-flex items-center gap-2 text-sm">
                                    <span class="h-2.5 w-2.5 rounded-full <?php echo $data['exists'] ? 'bg-emerald-500' : 'bg-slate-300'; ?>"></span>
                                    <?php echo $data['exists'] ? 'Ready' : 'Missing'; ?>
                                </span>
                            </td>
                            <td class="px-4 py-2 text-xs text-slate-500"><?php echo $data['updated_at'] ?? '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <header>
            <h2 class="text-lg font-semibold text-gray-900">Verification Dashboard</h2>
            <p class="text-sm text-gray-500">Dots update automatically after running <code class="text-xs font-mono bg-slate-100 px-2 py-0.5 rounded">/ajax/verify_install.php</code>.</p>
        </header>
        <div id="verification-grid" class="grid gap-4 md:grid-cols-3 lg:grid-cols-6 text-sm text-slate-700">
            <?php if (!empty($verification['results'])): ?>
                <?php foreach ($verification['results'] as $result): ?>
                    <div class="rounded-lg border border-slate-100 p-3">
                        <p class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                            <span class="h-2.5 w-2.5 rounded-full <?php echo $result['status'] === 'pass' ? 'bg-emerald-500' : ($result['status'] === 'fail' ? 'bg-red-500' : 'bg-slate-300'); ?>"></span>
                            <?php echo htmlspecialchars($result['label']); ?>
                        </p>
                        <p class="mt-1 text-xs text-slate-500"><?php echo htmlspecialchars($result['status']); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-full text-center text-sm text-slate-500">
                    No verification report yet. Click “Run Verification” to generate one.
                </div>
            <?php endif; ?>
        </div>
    </section>

        <section class="space-y-3 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm text-sm text-slate-700">
            <header>
                <h2 class="text-lg font-semibold text-gray-900">Implementation Blueprint</h2>
                <p class="text-sm text-gray-500">
                    Generated for <span id="blueprint-project"><?php echo htmlspecialchars($settings['project_name']); ?></span>
                    at the <span id="blueprint-level"><?php echo htmlspecialchars($currentMeta['title'] ?? 'Robust'); ?></span> level.
                    Context: landing pages + ecommerce funnels.
                </p>
            </header>
        <div class="grid gap-4 md:grid-cols-2">
            <article class="space-y-2">
                <p class="font-semibold text-slate-900">I. Deployment Order</p>
                <ol class="list-decimal pl-4 space-y-1">
                    <li>Confirm <code class="font-mono">config/tracking.json</code> values.</li>
                    <li>Generate artifacts (pixel, capi, data layer, GTM container).</li>
                    <li>Inject <code class="font-mono">tracking/pixel.js</code> via <code class="font-mono"><?php echo htmlspecialchars($settings['global_header_file']); ?></code>.</li>
                    <li>Verify <code class="font-mono"><?php echo htmlspecialchars($settings['thank_you_page']); ?></code> pushes <code>event: 'purchase'</code>.</li>
                </ol>
            </article>
            <article class="space-y-2">
                <p class="font-semibold text-slate-900">II. QA Checklist</p>
                <ul class="list-disc pl-4 space-y-1">
                    <li>Run Verification to log browser/server checks.</li>
                    <li>Test GA4 DebugView + Meta Test Events.</li>
                    <li>Ensure `logs/tracking.log` receives generation + verification events.</li>
                    <li>Share <code class="font-mono">tracking/gtm_container.json</code> with the GTM workspace owner.</li>
                </ul>
            </article>
        </div>
    </section>
</div>

<script>
window.trackingBootstrap = <?php echo json_encode($bootstrap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
</script>
<script>
(function () {
    const bootstrap = window.trackingBootstrap || {};
    const state = {
        settings: bootstrap.settings || {},
        levels: bootstrap.levels || {},
        artifacts: bootstrap.artifacts || {},
        verification: bootstrap.verification || null,
    };
    const endpoints = bootstrap.endpoints || {};

    const form = document.getElementById('tracking-form');
    const alertBox = document.getElementById('tracking-alert');
    const saveButton = document.getElementById('save-config');
    const generateGtmButton = document.getElementById('generate-gtm');
    const verifyButton = document.getElementById('run-verification');
    const refreshButton = document.getElementById('refresh-context');
    const levelInput = document.getElementById('tracking_level');
    const levelCards = document.querySelectorAll('[data-level-card]');
    const credentialScopes = document.querySelectorAll('[data-scope]');
    const artifactTable = document.getElementById('artifact-list');
    const verificationGrid = document.getElementById('verification-grid');
    const blueprintProject = document.getElementById('blueprint-project');
    const blueprintLevel = document.getElementById('blueprint-level');
    const gtmStatus = document.getElementById('gtm-status');
    const gtmDownload = document.getElementById('download-gtm');
    const projectNameInput = document.getElementById('project_name');
    const projectLogoInput = document.getElementById('project_logo_url');
    const brandLogoImage = document.getElementById('brand-logo-preview-img');
    const brandLogoFallback = document.getElementById('brand-logo-preview-fallback');
    const brandLogoHint = document.getElementById('brand-logo-preview-hint');
    const baseUrl = bootstrap.baseUrl || '';

    const fieldMap = [
        'project_name',
        'project_logo_url',
        'primary_language',
        'business_model',
        'currency_code',
        'thank_you_page',
        'order_processing_logic',
        'global_header_file',
        'gtm_id',
        'analytics_measurement_id',
        'pixel_id',
        'pixel_access_token',
        'integration_notes',
    ];

    function resolveLogoUrl(value) {
        const trimmed = (value || '').trim();
        if (!trimmed) {
            return '';
        }
        if (/^(https?:)?\/\//i.test(trimmed)) {
            return trimmed;
        }
        const normalized = trimmed.replace(/^\/+/, '');
        return baseUrl ? `${baseUrl}/${normalized}` : normalized;
    }

    function updateLogoPreview(value, fallbackLabel = '') {
        if (!brandLogoImage || !brandLogoFallback) {
            return;
        }
        const trimmed = (value || '').trim();
        if (!trimmed) {
            brandLogoImage.classList.add('hidden');
            brandLogoImage.removeAttribute('src');
            brandLogoFallback.classList.remove('hidden');
            brandLogoFallback.textContent = fallbackLabel ? fallbackLabel.charAt(0).toUpperCase() : 'Logo';
            if (brandLogoHint) {
                brandLogoHint.textContent = 'Provide an absolute URL or relative path (e.g. storage/uploads/logo.png).';
            }
            return;
        }

        const url = resolveLogoUrl(trimmed);
        brandLogoImage.src = url;
        brandLogoImage.classList.remove('hidden');
        brandLogoFallback.classList.add('hidden');
        if (brandLogoHint) {
            brandLogoHint.textContent = url;
        }
    }

    function showAlert(message, tone = 'success') {
        if (!alertBox) {
            return;
        }

        alertBox.textContent = message;
        alertBox.classList.remove('hidden', 'bg-red-50', 'text-red-700', 'border-red-200', 'bg-green-50', 'text-green-700', 'border-green-200');
        alertBox.classList.add('border');

        if (tone === 'error') {
            alertBox.classList.add('bg-red-50', 'text-red-700', 'border-red-200');
        } else {
            alertBox.classList.add('bg-green-50', 'text-green-700', 'border-green-200');
        }
    }

    function setButtonLoading(button, isLoading) {
        if (!button) {
            return;
        }

        const label = button.querySelector('[data-label]');
        const loadingText = button.getAttribute('data-loading-text') || 'Working...';

        if (isLoading) {
            button.disabled = true;
            if (label) {
                button.dataset.prevLabel = label.textContent;
                label.textContent = loadingText;
            }
            button.classList.add('opacity-70');
        } else {
            button.disabled = false;
            if (label && button.dataset.prevLabel) {
                label.textContent = button.dataset.prevLabel;
            }
            button.classList.remove('opacity-70');
        }
    }

    function slugFromPlan(plan) {
        if (!plan) {
            return 'robust';
        }
        const normalized = plan.toLowerCase();
        const found = Object.values(state.levels).find((level) => level.slug === normalized);
        if (found) {
            return normalized;
        }
        const match = Object.values(state.levels).find((level) => level.title.toLowerCase() === normalized);
        return match ? match.slug : 'robust';
    }

    function isElitePlan() {
        return (state.settings.tracking_plan || '').toLowerCase() === 'elite';
    }

    function applyLevel(slug) {
        levelInput.value = slug;
        levelCards.forEach((card) => {
            const isActive = card.dataset.level === slug;
        card.classList.toggle('border-indigo-500', isActive);
        card.classList.toggle('bg-indigo-50/40', isActive);
        card.classList.toggle('bg-white', !isActive);
        card.classList.toggle('shadow-md', isActive);
            const dot = card.querySelector('span.h-3');
            if (dot) {
                dot.classList.toggle('bg-indigo-600', isActive);
                dot.classList.toggle('bg-gray-300', !isActive);
            }
        });
        credentialScopes.forEach((element) => {
            const scopes = (element.getAttribute('data-scope') || '').split(',').map((item) => item.trim()).filter(Boolean);
            if (scopes.length === 0) {
                element.classList.remove('hidden');
                return;
            }
            element.classList.toggle('hidden', !scopes.includes(slug));
        });

        const meta = Object.values(state.levels).find((level) => level.slug === slug);
        if (meta && blueprintLevel) {
            blueprintLevel.textContent = meta.title;
        }
    }

    function populateForm(settings) {
        fieldMap.forEach((field) => {
            const input = document.getElementById(field);
            if (!input) {
                return;
            }
            const value = settings[field] ?? '';
            if (input.tagName === 'SELECT' || input.tagName === 'TEXTAREA' || input.tagName === 'INPUT') {
                input.value = value;
            }
        });
        const nameLabel = settings.project_name || (projectNameInput ? projectNameInput.value : '');
        updateLogoPreview(settings.project_logo_url || '', nameLabel);
        if (blueprintProject) {
            blueprintProject.textContent = nameLabel || '—';
        }
    }

    function serializeForm() {
        const data = {};
        const formData = new FormData(form);
        formData.forEach((value, key) => {
            data[key] = typeof value === 'string' ? value.trim() : value;
        });
        data.tracking_level = levelInput.value;
        return data;
    }

    function renderArtifacts() {
        if (!artifactTable) {
            return;
        }
        artifactTable.innerHTML = '';
        Object.entries(state.artifacts).forEach(([name, info]) => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="px-4 py-2 font-mono text-xs text-slate-700">${name}</td>
                <td class="px-4 py-2">
                    <span class="inline-flex items-center gap-2 text-sm">
                        <span class="h-2.5 w-2.5 rounded-full ${info.exists ? 'bg-emerald-500' : 'bg-slate-300'}"></span>
                        ${info.exists ? 'Ready' : 'Missing'}
                    </span>
                </td>
                <td class="px-4 py-2 text-xs text-slate-500">${info.updated_at || '—'}</td>
            `;
            artifactTable.appendChild(row);
        });

        renderGtmTools();
    }

    function renderGtmTools() {
        if (!gtmStatus || !gtmDownload) {
            return;
        }

        const artifact = state.artifacts['gtm_container.json'] || {};
        if (artifact.exists) {
            gtmStatus.textContent = `Last generated at ${artifact.updated_at || 'recently'}.`;
            gtmDownload.classList.remove('pointer-events-none', 'opacity-60');
        } else {
            gtmStatus.textContent = 'GTM container not generated yet.';
            gtmDownload.classList.add('pointer-events-none', 'opacity-60');
        }

        if (generateGtmButton) {
            if (isElitePlan()) {
                generateGtmButton.disabled = false;
                generateGtmButton.classList.remove('opacity-50', 'cursor-not-allowed');
            } else {
                generateGtmButton.disabled = true;
                generateGtmButton.classList.add('opacity-50', 'cursor-not-allowed');
            }
        }
    }

    function renderVerification() {
        if (!verificationGrid) {
            return;
        }

        const results = (state.verification && state.verification.results) || [];
        if (results.length === 0) {
            verificationGrid.innerHTML = '<div class="col-span-full text-center text-sm text-slate-500">No verification report yet. Click “Run Verification” to generate one.</div>';
            return;
        }

        verificationGrid.innerHTML = '';
        results.forEach((result) => {
            const card = document.createElement('div');
            const tone = result.status === 'pass' ? 'bg-emerald-500' : (result.status === 'fail' ? 'bg-red-500' : 'bg-slate-300');
            card.className = 'rounded-lg border border-slate-100 p-3';
            card.innerHTML = `
                <p class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                    <span class="h-2.5 w-2.5 rounded-full ${tone}"></span>
                    ${result.label}
                </p>
                <p class="mt-1 text-xs text-slate-500">${result.status}</p>
            `;
            verificationGrid.appendChild(card);
        });
    }

    function updateState(context) {
        if (context.settings) {
            state.settings = context.settings;
            populateForm(state.settings);
            const slug = slugFromPlan(state.settings.tracking_plan);
            applyLevel(slug);
            renderGtmTools();
        }
        if (context.artifacts) {
            state.artifacts = context.artifacts;
            renderArtifacts();
        }
        if (context.verification) {
            state.verification = context.verification;
            renderVerification();
        }
        if (context.levels) {
            state.levels = context.levels;
        }
    }

    function refreshContext(silent = false) {
        if (!endpoints.load) {
            return;
        }
        if (!silent) {
            showAlert('Refreshing context...', 'success');
        }
        fetch(endpoints.load, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify({ refresh: true }),
        })
            .then((response) => response.json())
            .then((json) => {
                if (json.status === 'ok') {
                    updateState(json.data);
                    if (!silent) {
                        showAlert('Context refreshed.');
                    }
                } else {
                    throw new Error(json.error || 'Refresh failed.');
                }
            })
            .catch((error) => {
                console.error(error);
                showAlert('Could not refresh context.', 'error');
            });
    }

    levelCards.forEach((card) => {
        card.addEventListener('click', () => {
            applyLevel(card.dataset.level);
        });
    });

    if (refreshButton) {
        refreshButton.addEventListener('click', () => refreshContext(true));
    }

    if (brandLogoImage) {
        brandLogoImage.addEventListener('error', () => {
            brandLogoImage.classList.add('hidden');
            brandLogoImage.removeAttribute('src');
            if (brandLogoFallback) {
                const labelSource = (projectNameInput && projectNameInput.value) ? projectNameInput.value : 'Logo';
                brandLogoFallback.textContent = labelSource.charAt(0).toUpperCase();
                brandLogoFallback.classList.remove('hidden');
            }
            if (brandLogoHint) {
                brandLogoHint.textContent = 'Preview unavailable. Double-check the URL or upload path.';
            }
        });
    }

    if (projectLogoInput) {
        projectLogoInput.addEventListener('input', () => {
            updateLogoPreview(projectLogoInput.value, projectNameInput ? projectNameInput.value : '');
        });
    }

    if (projectNameInput) {
        projectNameInput.addEventListener('input', () => {
            if (blueprintProject) {
                blueprintProject.textContent = projectNameInput.value || '—';
            }
            updateLogoPreview(projectLogoInput ? projectLogoInput.value : '', projectNameInput.value);
        });
    }

    if (form) {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (!endpoints.save) {
                return;
            }

            setButtonLoading(saveButton, true);

            fetch(endpoints.save, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify(serializeForm()),
            })
                .then((response) => response.json())
                .then((json) => {
                    if (json.status === 'ok') {
                        showAlert('Configuration saved.');
                        updateState({ settings: json.settings });
                        refreshContext(true);
                    } else {
                        throw new Error(json.error || 'Save failed.');
                    }
                })
                .catch((error) => {
                    console.error(error);
                    showAlert('Could not save configuration.', 'error');
                })
                .finally(() => setButtonLoading(saveButton, false));
        });
    }

    if (generateGtmButton) {
        generateGtmButton.addEventListener('click', () => {
            if (!endpoints.generate) {
                return;
            }
            if (!isElitePlan()) {
                showAlert('GTM container generation is available for Elite plans only.', 'error');
                return;
            }

            setButtonLoading(generateGtmButton, true);
            fetch(endpoints.generate, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            })
                .then((response) => response.json())
                .then((json) => {
                    if (json.status === 'ok') {
                        showAlert('GTM container generated for ' + json.level + '.');
                        refreshContext(true);
                    } else {
                        throw new Error(json.error || 'Generation failed.');
                    }
                })
                .catch((error) => {
                    console.error(error);
                    showAlert('Generation failed.', 'error');
                })
                .finally(() => setButtonLoading(generateGtmButton, false));
        });
    }

    if (verifyButton) {
        verifyButton.addEventListener('click', () => {
            if (!endpoints.verify) {
                return;
            }
            setButtonLoading(verifyButton, true);
            fetch(endpoints.verify, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            })
                .then((response) => response.json())
                .then((json) => {
                    if (json.status === 'ok') {
                        state.verification = json.report;
                        renderVerification();
                        showAlert('Verification complete.');
                    } else {
                        throw new Error(json.error || 'Verification failed.');
                    }
                })
                .catch((error) => {
                    console.error(error);
                    showAlert('Verification failed.', 'error');
                })
                .finally(() => setButtonLoading(verifyButton, false));
        });
    }

    populateForm(state.settings);
    applyLevel(slugFromPlan(state.settings.tracking_plan));
    renderArtifacts();
    renderVerification();
    renderGtmTools();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
