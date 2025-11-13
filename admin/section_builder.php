<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$projectName = defined('PROJECT_NAME') ? PROJECT_NAME : APP_NAME;
$categories = [
    'hero' => 'Hero',
    'features' => 'Features',
    'testimonials' => 'Testimonials',
    'faq' => 'FAQ',
    'cta' => 'Call To Action',
    'pricing' => 'Pricing',
];

if (empty($_SESSION['section_builder_csrf'])) {
    $_SESSION['section_builder_csrf'] = bin2hex(random_bytes(32));
}
$sectionBuilderCsrfToken = $_SESSION['section_builder_csrf'];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>AI Section Builder • <?php echo htmlspecialchars((string)$projectName, ENT_QUOTES, 'UTF-8'); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .glass-panel { backdrop-filter: blur(12px); background: rgba(255, 255, 255, 0.85); }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-900 via-indigo-900 to-slate-900 min-h-screen">
    <div class="max-w-6xl mx-auto px-4 py-10 space-y-8">
        <header class="text-center text-white space-y-2">
            <p class="text-xs uppercase tracking-[0.4em] text-indigo-200">AI Section Builder</p>
            <h1 class="text-3xl font-semibold">Design beautiful landing page sections in seconds.</h1>
            <p class="text-sm text-indigo-200">Describe your idea, generate multiple variants, and save the best one directly into the Section Library.</p>
        </header>

        <section class="glass-panel rounded-3xl shadow-2xl border border-white/20 p-6 lg:p-10">
            <form id="section-builder-form" class="space-y-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label for="section-name" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Section Name</label>
                        <input
                            type="text"
                            id="section-name"
                            name="section_name"
                            placeholder="Winter Hero Banner"
                            class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none"
                            required
                        >
                    </div>
                    <div>
                        <label for="section-category" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Section Category</label>
                        <select
                            id="section-category"
                            name="category"
                            class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none"
                            required
                        >
                            <option value="">Select category</option>
                            <?php foreach ($categories as $key => $label): ?>
                                <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="section-description" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description</label>
                    <textarea
                        id="section-description"
                        name="description"
                        rows="3"
                        placeholder="This hero emphasizes the winter sale with big imagery, a countdown, and trust badges."
                        class="mt-1 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none resize-none"
                    ></textarea>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label for="prompt" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Interactive Prompt</label>
                        <p class="text-xs text-slate-400">Tips appear as you type.</p>
                    </div>
                    <textarea
                        id="prompt"
                        name="prompt"
                        rows="5"
                        placeholder="Example: Create a hero section for a winter clothing sale with bold typography..."
                        class="w-full rounded-3xl border border-slate-200 bg-white px-4 py-4 text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-500 outline-none"
                        required
                    ></textarea>
                    <div id="prompt-suggestions" class="flex flex-wrap gap-2 text-xs text-slate-600"></div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p id="builder-feedback" class="text-sm text-slate-500 hidden"></p>
                    <button
                        type="button"
                        id="generate-variants-btn"
                        class="inline-flex items-center justify-center rounded-2xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-300/50 hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition"
                    >
                        <span class="mr-2" aria-hidden="true">✨</span> Generate Variants
                    </button>
                </div>
            </form>
        </section>

        <section id="variant-showcase-wrapper" class="hidden">
            <div class="glass-panel rounded-3xl shadow-2xl border border-white/20 p-6 lg:p-10 space-y-6">
                <header class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div>
                        <p class="text-xs uppercase tracking-[0.3em] text-indigo-400">AI Output</p>
                        <h2 class="text-2xl font-semibold text-white">Variant Showcase</h2>
                        <p class="text-sm text-indigo-200">Review each option, then save your favorite to the Section Library.</p>
                    </div>
                    <button
                        type="button"
                        id="regenerate-btn"
                        class="inline-flex items-center justify-center rounded-2xl border border-white/20 px-5 py-2 text-sm font-medium text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-400"
                    >
                        Generate Again
                    </button>
                </header>

                <div id="variant-grid" class="grid gap-6 md:grid-cols-2 xl:grid-cols-3"></div>
            </div>
        </section>
    </div>

    <script>
        const sectionBuilderCsrfToken = <?php echo json_encode($sectionBuilderCsrfToken, JSON_UNESCAPED_SLASHES); ?>;
        (function () {
            const promptInput = document.getElementById('prompt');
            const promptSuggestions = document.getElementById('prompt-suggestions');
            const generateBtn = document.getElementById('generate-variants-btn');
            const builderFeedback = document.getElementById('builder-feedback');
            const variantWrapper = document.getElementById('variant-showcase-wrapper');
            const variantGrid = document.getElementById('variant-grid');
            const regenerateBtn = document.getElementById('regenerate-btn');
            const form = document.getElementById('section-builder-form');

            let suggestionTimer = null;
            let isGenerating = false;

            function setFeedback(message, tone = 'info') {
                if (!builderFeedback) {
                    return;
                }
                const toneClasses = {
                    info: 'text-indigo-500',
                    error: 'text-rose-500',
                    success: 'text-emerald-500'
                };
                builderFeedback.textContent = message;
                builderFeedback.className = 'text-sm ' + (toneClasses[tone] || toneClasses.info);
                builderFeedback.classList.toggle('hidden', message === '');
            }

            function updatePromptSuggestions(keywords) {
                if (!promptSuggestions) {
                    return;
                }
                promptSuggestions.innerHTML = '';
                if (!Array.isArray(keywords) || keywords.length === 0) {
                    return;
                }
                keywords.forEach((keyword) => {
                    const pill = document.createElement('span');
                    pill.className = 'inline-flex items-center rounded-full bg-slate-900/5 px-3 py-1 text-slate-600 border border-slate-200';
                    pill.textContent = keyword;
                    promptSuggestions.appendChild(pill);
                });
            }

            function fetchPromptSuggestions(text) {
                if (!text || text.length < 3) {
                    updatePromptSuggestions([]);
                    return;
                }

                const params = new URLSearchParams();
                params.append('prompt', text);

                fetch('ajax_get_prompt_suggestions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: params.toString()
                })
                    .then((response) => response.json())
                    .then((data) => {
                        updatePromptSuggestions(data.suggestions || []);
                    })
                    .catch(() => {
                        // Silently ignore suggestion errors for now
                    });
            }

            function renderVariants(variants) {
                variantGrid.innerHTML = '';
                variantWrapper.classList.toggle('hidden', !Array.isArray(variants) || variants.length === 0);

                if (!Array.isArray(variants) || variants.length === 0) {
                    return;
                }

                variants.forEach((variant, index) => {
                    const card = document.createElement('article');
                    card.className = 'rounded-2xl bg-white shadow-lg border border-slate-100 overflow-hidden flex flex-col';

                    const frame = document.createElement('div');
                    frame.className = 'bg-slate-900/5 p-4 overflow-auto';
                    frame.innerHTML = variant.html || '<p class="text-sm text-slate-500">No preview available</p>';

                    const actions = document.createElement('div');
                    actions.className = 'p-4 border-t border-slate-100 space-y-3';

                    const title = document.createElement('p');
                    title.className = 'text-sm font-semibold text-slate-700';
                    title.textContent = `Variant ${index + 1}`;

                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'w-full rounded-xl bg-indigo-600 text-white text-sm font-semibold px-4 py-2 hover:bg-indigo-500 transition';
                    button.textContent = 'Save to Library';
                    button.addEventListener('click', () => {
                        saveVariantToLibrary(variant.html || '', index + 1, button);
                    });

                    actions.appendChild(title);
                    actions.appendChild(button);

                    card.appendChild(frame);
                    card.appendChild(actions);
                    variantGrid.appendChild(card);
                });
            }

            function saveVariantToLibrary(html, variantIndex, button) {
                if (!html) {
                    alert('No HTML found for this variant.');
                    return;
                }
                if (!form.reportValidity()) {
                    return;
                }

                const sectionName = form.elements.namedItem('section_name')?.value.trim() || '';
                const category = form.elements.namedItem('category')?.value.trim() || '';

                if (!sectionName || !category) {
                    setFeedback('Please provide a name and category before saving to the library.', 'error');
                    return;
                }

                const payload = {
                    name: sectionName,
                    category,
                    html_code: html,
                    csrf_token: sectionBuilderCsrfToken
                };

                const originalText = button.textContent;
                button.disabled = true;
                button.textContent = 'Saving...';
                button.classList.add('opacity-70', 'cursor-not-allowed');

                fetch('ajax_save_section.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(payload)
                })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error('Unable to save this section right now.');
                        }
                        return response.json();
                    })
                    .then((data) => {
                        if (data.status !== 'ok' || !data.id) {
                            throw new Error(data.message || 'Save failed. Please try again.');
                        }

                        setFeedback(`Section saved to library (ID #${data.id}).`, 'success');
                        button.textContent = 'Saved!';
                        button.classList.remove('bg-indigo-600', 'hover:bg-indigo-500');
                        button.classList.add('bg-emerald-600');

                        if (!button.dataset.linkAttached) {
                            const viewLink = document.createElement('a');
                            viewLink.href = 'section_library.php';
                            viewLink.target = '_blank';
                            viewLink.rel = 'noopener noreferrer';
                            viewLink.className = 'mt-2 inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:border-slate-300';
                            viewLink.textContent = 'View in Library';
                            button.insertAdjacentElement('afterend', viewLink);
                            button.dataset.linkAttached = '1';
                        }
                    })
                    .catch((error) => {
                        setFeedback(error.message || 'Unable to save this section.', 'error');
                        button.disabled = false;
                        button.textContent = originalText;
                        button.classList.remove('opacity-70', 'cursor-not-allowed');
                    });
            }

            function collectFormData() {
                const formData = new FormData(form);
                return new URLSearchParams(formData).toString();
            }

            function requestVariants() {
                if (isGenerating) {
                    return;
                }
                if (!form.reportValidity()) {
                    return;
                }
                isGenerating = true;
                generateBtn.disabled = true;
                generateBtn.classList.add('opacity-60', 'cursor-not-allowed');
                setFeedback('Generating AI variants. This usually takes a few seconds...', 'info');

                fetch('ajax_generate_variants.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: collectFormData()
                })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error('Unable to generate sections right now.');
                        }
                        return response.json();
                    })
                    .then((data) => {
                        if (data.status !== 'ok') {
                            throw new Error(data.message || 'AI generation failed.');
                        }
                        renderVariants(data.variants || []);
                        setFeedback('Variants ready! Review them below.', 'success');
                    })
                    .catch((error) => {
                        setFeedback(error.message || 'Something went wrong. Please try again.', 'error');
                    })
                    .finally(() => {
                        isGenerating = false;
                        generateBtn.disabled = false;
                        generateBtn.classList.remove('opacity-60', 'cursor-not-allowed');
                    });
            }

            promptInput?.addEventListener('input', function () {
                if (suggestionTimer) {
                    clearTimeout(suggestionTimer);
                }
                suggestionTimer = setTimeout(() => fetchPromptSuggestions(this.value.trim()), 350);
            });

            generateBtn?.addEventListener('click', requestVariants);
            regenerateBtn?.addEventListener('click', requestVariants);
        })();
    </script>
</body>
</html>
