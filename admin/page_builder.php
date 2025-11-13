<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();

if (empty($_SESSION['page_builder_csrf'])) {
    $_SESSION['page_builder_csrf'] = bin2hex(random_bytes(32));
}
$pageBuilderCsrfToken = $_SESSION['page_builder_csrf'];

if (empty($_SESSION['section_builder_csrf'])) {
    $_SESSION['section_builder_csrf'] = bin2hex(random_bytes(32));
}
$sectionBuilderCsrfToken = $_SESSION['section_builder_csrf'];

$rawMode = strtolower((string) baby_katha_array_string($_GET, 'mode', 'sections'));
$activeMode = $rawMode === 'templates' ? 'templates' : 'sections';

$sectionSearchTerm = trim((string) baby_katha_array_string($_GET, 'section_search'));
$sectionCategoryFilter = trim((string) baby_katha_array_string($_GET, 'section_category'));

$categoryOptions = [];
try {
    $categoryStmt = $pdo->query("SELECT DISTINCT category FROM sections WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC");
    if ($categoryStmt !== false) {
        $categoryOptions = array_filter(array_map(
            static fn ($value): string => is_string($value) ? trim($value) : '',
            $categoryStmt->fetchAll(PDO::FETCH_COLUMN)
        ));
    }
} catch (Throwable $e) {
    $categoryOptions = [];
}

$sectionConditions = [];
$sectionParams = [];

if ($sectionSearchTerm !== '') {
    $sectionConditions[] = 'name LIKE :search';
    $sectionParams['search'] = '%' . $sectionSearchTerm . '%';
}

if ($sectionCategoryFilter !== '') {
    $sectionConditions[] = 'category = :category';
    $sectionParams['category'] = $sectionCategoryFilter;
}

$sectionQuery = 'SELECT id, name, category, preview_image_url, created_at FROM sections';
if (!empty($sectionConditions)) {
    $sectionQuery .= ' WHERE ' . implode(' AND ', $sectionConditions);
}
$sectionQuery .= ' ORDER BY COALESCE(created_at, NOW()) DESC, id DESC';

$sections = [];
$sectionsError = null;

try {
    $sectionStmt = $pdo->prepare($sectionQuery);
    foreach ($sectionParams as $key => $value) {
        $sectionStmt->bindValue(':' . $key, $value);
    }
    $sectionStmt->execute();
    $sections = $sectionStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $sections = [];
    $sectionsError = $e->getMessage();
}

$pageTemplates = [];
$pageTemplateError = null;

try {
    $templateStmt = $pdo->query('SELECT id, name, description, preview_image_url, page_structure, created_at FROM page_templates ORDER BY created_at DESC, id DESC');
    if ($templateStmt !== false) {
        $pageTemplates = $templateStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $pageTemplateError = 'The page_templates table was not found. Please run the database migration.';
}

$placeholderSvg = 'data:image/svg+xml;charset=UTF-8,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="360" viewBox="0 0 640 360" role="img" aria-label="Preview placeholder">' .
    '<rect width="640" height="360" fill="#0f172a"/>' .
    '<path d="M40 300 L140 160 L260 260 L360 140 L520 280 L600 200" fill="none" stroke="#38bdf8" stroke-width="18" stroke-linecap="round" stroke-linejoin="round"/>' .
    '<circle cx="180" cy="140" r="40" fill="#38bdf8" opacity="0.3" />' .
    '<text x="50%" y="50%" dy="0.35em" font-family="Inter, Arial, sans-serif" font-size="32" text-anchor="middle" fill="#bfdbfe">Preview Coming Soon</text>' .
    '</svg>'
);

function lander_media_url(?string $rawUrl, string $placeholder, string $baseUrl): string
{
    $url = trim((string) $rawUrl);
    if ($url === '') {
        return $placeholder;
    }

    if (preg_match('#^(https?:)?//#i', $url) || strpos($url, 'data:') === 0) {
        return $url;
    }

    return rtrim($baseUrl, '/') . '/' . ltrim($url, '/');
}

$projectName = defined('PROJECT_NAME') ? PROJECT_NAME : APP_NAME;
$baseUrl = rtrim((string) getenv('APP_URL'), '/');

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .mode-button-active {
        background-color: rgb(79 70 229);
        color: #fff;
        box-shadow: 0 10px 25px rgba(79, 70, 229, 0.25);
    }
    .mode-button-inactive {
        background-color: rgba(79, 70, 229, 0.08);
        color: rgb(71, 85, 105);
    }
    .modal-open {
        overflow: hidden;
    }
    .variant-card-selected {
        border-color: rgb(79, 70, 229);
        box-shadow: 0 15px 30px rgba(15, 23, 42, 0.15);
    }
    [data-source="library"] [data-remove-button] {
        display: none;
    }
</style>

<div class="space-y-8">
    <section class="rounded-3xl bg-gradient-to-r from-indigo-600 via-indigo-500 to-indigo-600 text-white p-8 shadow-xl">
        <p class="text-xs uppercase tracking-[0.4em] text-indigo-200">Creative Factory</p>
        <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="space-y-3">
                <h1 class="text-3xl font-semibold">Page Builder &mdash; Your Creative Factory</h1>
                <p class="text-sm text-indigo-100/90 max-w-3xl">
                    Prototype freely, capture inspiration, and publish when you are ready. Craft reusable sections or assemble complete
                    page blueprints without touching live funnels.
                </p>
            </div>
            <div class="inline-flex items-center justify-center rounded-2xl bg-white/10 px-6 py-3 text-xs font-semibold tracking-[0.4em] uppercase">
                Dual Workbench
            </div>
        </div>
    </section>

    <div class="bg-white border border-slate-200 rounded-3xl p-4">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            <div class="flex flex-wrap gap-3">
                <button
                    type="button"
                    data-mode-button="sections"
                    class="mode-button <?php echo $activeMode === 'sections' ? 'mode-button-active' : 'mode-button-inactive'; ?> px-6 py-3 rounded-2xl text-sm font-semibold uppercase tracking-wide transition focus:outline-none"
                    aria-pressed="<?php echo $activeMode === 'sections' ? 'true' : 'false'; ?>"
                >
                    Create / Manage Sections
                </button>
                <button
                    type="button"
                    data-mode-button="templates"
                    class="mode-button <?php echo $activeMode === 'templates' ? 'mode-button-active' : 'mode-button-inactive'; ?> px-6 py-3 rounded-2xl text-sm font-semibold uppercase tracking-wide transition focus:outline-none"
                    aria-pressed="<?php echo $activeMode === 'templates' ? 'true' : 'false'; ?>"
                >
                    Create / Manage Page Templates
                </button>
            </div>
            <p class="text-xs uppercase tracking-[0.4em] text-slate-500">Studio Modes</p>
        </div>
    </div>

    <section id="sections-mode" class="space-y-6 <?php echo $activeMode === 'sections' ? '' : 'hidden'; ?>">
        <div class="bg-white text-slate-900 rounded-3xl shadow-sm border border-slate-200 p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-[0.4em] text-indigo-500">Section Library</p>
                    <h2 class="text-2xl font-semibold text-slate-900">My Sections</h2>
                    <p class="text-sm text-slate-500">Search, preview, and reuse any saved section.</p>
                </div>
                <button
                    type="button"
                    id="open-create-section-modal"
                    class="bg-indigo-600 hover:bg-indigo-500 text-white px-6 py-3 rounded-2xl text-sm font-semibold shadow-lg transition focus:outline-none"
                >
                    + Create New Section
                </button>
            </div>

            <form method="get" class="mt-6 grid gap-4 md:grid-cols-3 items-end">
                <input type="hidden" name="mode" value="sections">
                <div class="md:col-span-2">
                    <label for="section-search" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Search Sections</label>
                    <input
                        type="text"
                        id="section-search"
                        name="section_search"
                        value="<?php echo htmlspecialchars($sectionSearchTerm, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Hero, testimonials, countdown, trust badges..."
                        class="mt-2 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-600 outline-none"
                    >
                </div>
                <div>
                    <label for="section-category" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Filter by Category</label>
                    <select
                        id="section-category"
                        name="section_category"
                        class="mt-2 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-600 outline-none"
                    >
                        <option value="">All categories</option>
                        <?php foreach ($categoryOptions as $categoryOption): ?>
                            <option value="<?php echo htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $categoryOption === $sectionCategoryFilter ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <div class="mt-6" id="sections-list">
                <?php if ($sectionsError !== null): ?>
                    <div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-rose-700">
                        Something went wrong while loading sections: <?php echo htmlspecialchars($sectionsError, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php else: ?>
                    <div id="sections-empty-state" class="<?php echo empty($sections) ? '' : 'hidden'; ?> rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-10 text-center">
                        <p class="text-lg font-semibold text-slate-700">No sections found.</p>
                        <p class="text-sm text-slate-500 mt-2">Use the &ldquo;Create New Section&rdquo; button to design your first component.</p>
                    </div>
                    <div id="sections-grid-wrapper" class="<?php echo empty($sections) ? 'hidden' : ''; ?>">
                        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3" id="section-card-grid">
                            <?php foreach ($sections as $section): ?>
                                <article
                                    class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-sm hover:shadow-xl transition group"
                                    data-section-card
                                    data-section-id="<?php echo (int) ($section['id'] ?? 0); ?>"
                                >
                                    <div class="aspect-video bg-slate-100 overflow-hidden">
                                        <img
                                            src="<?php echo htmlspecialchars(lander_media_url($section['preview_image_url'] ?? '', $placeholderSvg, $baseUrl), ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="Section preview"
                                            class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                            loading="lazy"
                                        >
                                    </div>
                                    <div class="p-5 space-y-3">
                                        <div>
                                            <p class="text-xs uppercase tracking-wide text-indigo-500">
                                                <?php echo htmlspecialchars($section['category'] ?? 'Uncategorized', ENT_QUOTES, 'UTF-8'); ?>
                                            </p>
                                            <h3 class="text-lg font-semibold text-slate-900">
                                                <?php echo htmlspecialchars($section['name'] ?? 'Untitled Section', ENT_QUOTES, 'UTF-8'); ?>
                                            </h3>
                                        </div>
                                        <div class="flex flex-wrap gap-2 text-sm">
                                            <button type="button" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Preview</button>
                                            <button type="button" class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">Edit</button>
                                            <button
                                                type="button"
                                                class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition"
                                                data-action="delete-section"
                                                data-section-id="<?php echo (int) ($section['id'] ?? 0); ?>"
                                                data-section-name="<?php echo htmlspecialchars($section['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                        <p class="text-xs text-slate-400">
                                            Saved <?php echo htmlspecialchars($section['created_at'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section id="templates-mode" class="space-y-6 <?php echo $activeMode === 'templates' ? '' : 'hidden'; ?>">
        <div class="bg-white text-slate-900 rounded-3xl shadow-sm border border-slate-200 p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-[0.4em] text-indigo-500">Template Library</p>
                    <h2 class="text-2xl font-semibold text-slate-900">My Page Templates</h2>
                    <p class="text-sm text-slate-500">Arrange existing sections into complete funnels and save the blueprint.</p>
                </div>
                <a
                    href="create_template.php"
                    class="inline-flex items-center justify-center bg-slate-900 hover:bg-slate-800 text-white px-6 py-3 rounded-2xl text-sm font-semibold shadow-lg transition focus:outline-none"
                >
                    + Create New Page Template
                </a>
            </div>

            <div class="mt-6">
                <?php if ($pageTemplateError !== null): ?>
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900">
                        <?php echo htmlspecialchars($pageTemplateError, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php else: ?>
                    <div id="template-empty-state" class="<?php echo empty($pageTemplates) ? '' : 'hidden'; ?> rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-10 text-center">
                        <p class="text-lg font-semibold text-slate-700">No page templates yet.</p>
                        <p class="text-sm text-slate-500 mt-2">Start by dragging sections into the canvas below and hit Save Template.</p>
                    </div>
                    <div id="template-grid-wrapper" class="<?php echo empty($pageTemplates) ? 'hidden' : ''; ?>">
                        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3" id="template-card-grid">
                            <?php foreach ($pageTemplates as $template): ?>
                                <article
                                    class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-sm hover:shadow-xl transition group"
                                    data-template-card
                                    data-template-id="<?php echo (int) ($template['id'] ?? 0); ?>"
                                >
                                    <div class="aspect-video bg-slate-100 overflow-hidden">
                                        <img
                                            src="<?php echo htmlspecialchars(lander_media_url($template['preview_image_url'] ?? '', $placeholderSvg, $baseUrl), ENT_QUOTES, 'UTF-8'); ?>"
                                            alt="Template preview"
                                            class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                            loading="lazy"
                                        >
                                    </div>
                                    <div class="p-5 space-y-3">
                                        <div>
                                            <h3 class="text-lg font-semibold text-slate-900">
                                                <?php echo htmlspecialchars($template['name'] ?? 'Untitled Template', ENT_QUOTES, 'UTF-8'); ?>
                                            </h3>
                                            <p class="text-sm text-slate-500">
                                                <?php echo htmlspecialchars($template['description'] ?? 'Add a description to help the team understand the positioning.', ENT_QUOTES, 'UTF-8'); ?>
                                            </p>
                                        </div>
                                        <div class="flex flex-wrap gap-2 text-sm">
                                            <button type="button" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Preview</button>
                                            <button type="button" class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">Edit</button>
                                            <button
                                                type="button"
                                                class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition"
                                                data-action="delete-template"
                                                data-template-id="<?php echo (int) ($template['id'] ?? 0); ?>"
                                                data-template-name="<?php echo htmlspecialchars($template['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                        <p class="text-xs text-slate-400">
                                            Saved <?php echo htmlspecialchars($template['created_at'] ?? 'N/A', ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[320px,1fr]">
            <aside class="bg-white rounded-3xl border border-slate-200 p-6 space-y-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase tracking-[0.4em] text-indigo-500">Section Library</p>
                        <h3 class="text-xl font-semibold text-slate-900">Drag Sections Into the Canvas</h3>
                        <p class="text-sm text-slate-500 mt-1">The list below pulls directly from saved sections.</p>
                    </div>
                    <button
                        type="button"
                        id="template-library-toggle"
                        class="text-xs font-semibold text-indigo-600 hover:text-indigo-500"
                        aria-expanded="true"
                    >
                        Hide
                    </button>
                </div>
                <div id="template-library-panel" class="space-y-4">
                    <div
                        id="template-library-message"
                        class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-4 text-sm text-slate-600"
                    >
                        Switch to Template Studio mode to load available sections.
                    </div>
                    <ul id="template-library-list" class="space-y-3 max-h-[440px] overflow-y-auto" aria-live="polite"></ul>
                    <div class="bg-indigo-50 text-indigo-700 rounded-2xl p-4 text-sm">
                        <p class="font-semibold mb-2">Quick Suggestions</p>
                        <ul class="list-disc list-inside space-y-1 text-indigo-800 text-xs">
                            <li>Hero with social proof</li>
                            <li>Benefit grid + product story</li>
                            <li>Credibility strip with awards</li>
                        </ul>
                    </div>
                </div>
            </aside>
            <div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-6 shadow-sm">
                <div class="flex flex-col gap-2">
                    <p class="text-xs uppercase tracking-[0.4em] text-indigo-500">Canvas</p>
                    <h3 class="text-xl font-semibold text-slate-900">Template Creation Canvas</h3>
                    <p class="text-sm text-slate-500">Drag sections to reorder them. The canvas supports cloning from the library.</p>
                </div>
                <div id="template-canvas" class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-4">
                    <p id="template-canvas-empty" class="text-sm text-slate-500">
                        Drag sections from the library into this canvas to start composing a page.
                    </p>
                    <ul id="template-canvas-list" class="mt-3 space-y-3"></ul>
                </div>
                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="template-name" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Template Name</label>
                        <input
                            type="text"
                            id="template-name"
                            class="mt-2 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-600 outline-none"
                            placeholder="Winter Sale Template"
                        >
                    </div>
                    <div>
                        <label for="template-description" class="text-xs font-semibold uppercase tracking-wide text-slate-500">Internal Description</label>
                        <input
                            type="text"
                            id="template-description"
                            class="mt-2 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-600 outline-none"
                            placeholder="Focus on urgency + limited bundles"
                        >
                    </div>
                </div>
                <button
                    type="button"
                    id="save-template-button"
                    class="inline-flex items-center justify-center bg-slate-900 hover:bg-slate-800 text-white px-6 py-3 rounded-2xl text-sm font-semibold shadow-lg transition focus:outline-none"
                >
                    Save Template
                </button>
            </div>
        </div>
    </section>
    </div>

    <div
        id="create-section-modal"
        class="fixed inset-0 z-50 hidden"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-section-modal-title"
    >
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
        <div class="relative max-w-4xl mx-auto mt-12 bg-white text-slate-900 rounded-3xl shadow-2xl border border-slate-100 p-8">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.4em] text-indigo-500">Intelligent Creation Form</p>
                    <h2 id="create-section-modal-title" class="text-2xl font-semibold text-slate-900">Design a New Section</h2>
                    <p class="text-sm text-slate-500">Use prompts, color themes, and AI generated variants to shape your next reusable block.</p>
                </div>
                <button
                    type="button"
                    id="close-create-section-modal"
                    class="text-slate-400 hover:text-slate-600 transition"
                    aria-label="Close"
                >
                    &times;
                </button>
            </div>

            <div class="mt-6 space-y-6">
                <div class="grid gap-6 md:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Section Name</label>
                        <input
                            type="text"
                            id="new-section-name"
                            class="mt-2 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-600 outline-none"
                            placeholder="Frosted Hero Banner"
                        >
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Category</label>
                        <input
                            type="text"
                            id="new-section-category"
                            class="mt-2 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-600 outline-none"
                            placeholder="Hero, Features, CTA..."
                        >
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Interactive Prompt Generator</label>
                        <p class="text-xs text-slate-400">Click keywords to append them to your prompt.</p>
                    </div>
                    <textarea
                        id="new-section-prompt"
                        rows="3"
                        class="w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 focus:ring-2 focus:ring-indigo-200 focus:border-indigo-600 outline-none resize-none"
                        placeholder="Energetic hero for wellness brand featuring countdown and trust badges."
                    ></textarea>
                    <div class="flex flex-wrap gap-2 text-xs font-medium">
                        <?php
                        $promptKeywords = [
                            'social proof slider',
                            'countdown timer',
                            'sticky CTA',
                            'story-driven layout',
                            'glassmorphism',
                            'gradient headline',
                            'split layout',
                            'high contrast',
                        ];
                        foreach ($promptKeywords as $keyword): ?>
                            <button
                                type="button"
                                class="prompt-keyword px-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 transition"
                                data-keyword="<?php echo htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                <?php echo htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-3">
                    <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">AI Suggested Color Themes</label>
                    <div class="grid gap-3 md:grid-cols-3">
                        <?php
                        $colorPalettes = [
                            ['name' => 'Aurora Night', 'colors' => ['#1E1B4B', '#4338CA', '#F472B6']],
                            ['name' => 'Icy Minimal', 'colors' => ['#0F172A', '#CBD5F5', '#E2E8F0']],
                            ['name' => 'Citrus Punch', 'colors' => ['#022C22', '#0EA5E9', '#F97316']],
                        ];
                        foreach ($colorPalettes as $index => $palette): ?>
                            <button
                                type="button"
                                class="color-palette-card rounded-2xl border border-slate-200 bg-white p-4 text-left hover:border-indigo-300 transition"
                                data-palette="<?php echo htmlspecialchars(json_encode($palette, JSON_THROW_ON_ERROR), ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                <p class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($palette['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <div class="flex gap-2 mt-2">
                                    <?php foreach ($palette['colors'] as $color): ?>
                                        <span class="w-10 h-10 rounded-xl border border-slate-100" style="background-color: <?php echo htmlspecialchars($color, ENT_QUOTES, 'UTF-8'); ?>"></span>
                                    <?php endforeach; ?>
                                </div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="space-y-4">
                    <button
                        type="button"
                        id="generate-variants"
                        class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-500 text-white px-6 py-3 rounded-2xl text-sm font-semibold shadow-lg transition focus:outline-none"
                    >
                        Generate Variants
                    </button>
                    <div id="variant-grid" class="grid gap-4 md:grid-cols-3 text-sm text-slate-500">
                        <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center">
                            AI generated design variants will appear here.
                        </div>
                    </div>
                    <button
                        type="button"
                        id="save-selected-variant"
                        class="inline-flex items-center justify-center bg-slate-900 text-white px-6 py-3 rounded-2xl text-sm font-semibold shadow-lg transition focus:outline-none disabled:opacity-40 disabled:cursor-not-allowed"
                        disabled
                    >
                        Save Selected Variant to Section Library
                    </button>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const pageBuilderCsrfToken = <?php echo json_encode($pageBuilderCsrfToken, JSON_UNESCAPED_SLASHES); ?>;
    const sectionBuilderCsrfToken = <?php echo json_encode($sectionBuilderCsrfToken, JSON_UNESCAPED_SLASHES); ?>;
    const placeholderImage = <?php echo json_encode($placeholderSvg, JSON_UNESCAPED_SLASHES); ?>;
    const initialMode = <?php echo json_encode($activeMode, JSON_UNESCAPED_SLASHES); ?>;

    const modeButtons = document.querySelectorAll('[data-mode-button]');
    const sectionsPanel = document.getElementById('sections-mode');
    const templatesPanel = document.getElementById('templates-mode');
    const sectionsGridWrapper = document.getElementById('sections-grid-wrapper');
    const sectionsGrid = document.getElementById('section-card-grid');
    const sectionsEmptyState = document.getElementById('sections-empty-state');
    const templateGridWrapper = document.getElementById('template-grid-wrapper');
    const templateGrid = document.getElementById('template-card-grid');
    const templateEmptyState = document.getElementById('template-empty-state');
    const templateCanvasList = document.getElementById('template-canvas-list');
    const templateCanvasEmpty = document.getElementById('template-canvas-empty');
    const templateLibraryList = document.getElementById('template-library-list');
    const templateLibraryMessage = document.getElementById('template-library-message');
    const templateLibraryPanel = document.getElementById('template-library-panel');
    const templateLibraryToggle = document.getElementById('template-library-toggle');
    const templateNameInput = document.getElementById('template-name');
    const templateDescriptionInput = document.getElementById('template-description');
    const saveTemplateButton = document.getElementById('save-template-button');
    const generateVariantsButton = document.getElementById('generate-variants');
    const saveVariantButton = document.getElementById('save-selected-variant');
    const variantGrid = document.getElementById('variant-grid');
    const modal = document.getElementById('create-section-modal');
    const openModalButton = document.getElementById('open-create-section-modal');
    const closeModalButton = document.getElementById('close-create-section-modal');
    const promptArea = document.getElementById('new-section-prompt');
    const newSectionNameInput = document.getElementById('new-section-name');
    const newSectionCategoryInput = document.getElementById('new-section-category');
    const paletteCards = document.querySelectorAll('.color-palette-card');

    const state = {
        selectedVariantId: null,
        variantHtml: new Map(),
        templateLibraryLoaded: false,
    };

    const escapeHtml = (value = '') => value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const setButtonLoading = (button, isLoading, loadingText = 'Working...') => {
        if (!button) {
            return;
        }
        if (isLoading) {
            button.dataset.originalText = button.textContent;
            button.textContent = loadingText;
            button.disabled = true;
        } else {
            if (button.dataset.originalText) {
                button.textContent = button.dataset.originalText;
                delete button.dataset.originalText;
            }
            button.disabled = false;
        }
    };

    const showAlert = (type, message) => {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire({
                icon: type,
                text: message,
                confirmButtonColor: '#4f46e5',
            });
        }
        window.alert(message);
    };

    const confirmDeletion = (entityLabel) => {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Yes, delete it!',
            }).then((result) => result.isConfirmed);
        }
        return Promise.resolve(window.confirm(`Delete this ${entityLabel}?`));
    };

    const fetchJson = async (url, options = {}) => {
        const response = await fetch(url, options);
        const data = await response.json().catch(() => null);
        if (!response.ok || !data) {
            throw new Error((data && data.message) || 'Unexpected server error.');
        }
        if (data.status && data.status !== 'ok') {
            throw new Error(data.message || 'Request failed.');
        }
        return data;
    };

    let currentMode = initialMode === 'templates' ? 'templates' : 'sections';

    const setActiveMode = (target) => {
        currentMode = target === 'templates' ? 'templates' : 'sections';
        sectionsPanel?.classList.toggle('hidden', currentMode !== 'sections');
        templatesPanel?.classList.toggle('hidden', currentMode !== 'templates');
        modeButtons.forEach((btn) => {
            const isActive = btn.dataset.modeButton === currentMode;
            btn.classList.toggle('mode-button-active', isActive);
            btn.classList.toggle('mode-button-inactive', !isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
        const params = new URLSearchParams(window.location.search);
        params.set('mode', currentMode);
        window.history.replaceState({}, '', `${window.location.pathname}?${params.toString()}`);
        if (currentMode === 'templates') {
            loadTemplateLibrary();
        }
    };

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => setActiveMode(btn.dataset.modeButton || 'sections'));
    });

    const templateLibraryToggleHandler = () => {
        if (!templateLibraryPanel || !templateLibraryToggle) {
            return;
        }
        const isHidden = templateLibraryPanel.classList.toggle('hidden');
        templateLibraryToggle.textContent = isHidden ? 'Show' : 'Hide';
        templateLibraryToggle.setAttribute('aria-expanded', (!isHidden).toString());
    };

    templateLibraryToggle?.addEventListener('click', templateLibraryToggleHandler);

    const updateSectionsGridState = () => {
        if (!sectionsGridWrapper || !sectionsEmptyState || !sectionsGrid) {
            return;
        }
        const hasCards = sectionsGrid.querySelectorAll('[data-section-card]').length > 0;
        sectionsGridWrapper.classList.toggle('hidden', !hasCards);
        sectionsEmptyState.classList.toggle('hidden', hasCards);
    };

    const updateTemplateGridState = () => {
        if (!templateGridWrapper || !templateEmptyState || !templateGrid) {
            return;
        }
        const hasCards = templateGrid.querySelectorAll('[data-template-card]').length > 0;
        templateGridWrapper.classList.toggle('hidden', !hasCards);
        templateEmptyState.classList.toggle('hidden', hasCards);
    };

    const updateCanvasEmptyState = () => {
        if (!templateCanvasList || !templateCanvasEmpty) {
            return;
        }
        const hasItems = templateCanvasList.querySelectorAll('li[data-section-id]').length > 0;
        templateCanvasEmpty.classList.toggle('hidden', hasItems);
    };

    let librarySortable = null;
    let canvasSortable = null;

    const initTemplateSortables = () => {
        if (typeof Sortable === 'undefined' || !templateCanvasList) {
            return;
        }
        if (templateLibraryList && !librarySortable) {
            librarySortable = Sortable.create(templateLibraryList, {
                group: { name: 'sections', pull: 'clone', put: false },
                sort: false,
                animation: 180,
                fallbackOnBody: true,
            });
        }
        if (!canvasSortable) {
            canvasSortable = Sortable.create(templateCanvasList, {
                group: { name: 'sections', pull: false, put: true },
                animation: 200,
                ghostClass: 'opacity-50',
                onAdd: (event) => {
                    event.item.dataset.source = 'canvas';
                    updateCanvasEmptyState();
                },
                onRemove: () => updateCanvasEmptyState(),
                onSort: () => updateCanvasEmptyState(),
            });
        }
    };

    const createLibraryItem = (section) => {
        if (!section) {
            return null;
        }
        const li = document.createElement('li');
        li.className = 'flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm cursor-move';
        li.dataset.sectionId = String(section.id ?? '');
        li.dataset.sectionName = section.name ?? 'Untitled Section';
        li.dataset.sectionCategory = section.category ?? 'Uncategorized';
        li.dataset.source = 'library';
        const name = escapeHtml(li.dataset.sectionName);
        const category = escapeHtml(li.dataset.sectionCategory);
        li.innerHTML = `
            <div class="flex-1">
                <p class="font-semibold text-slate-900 truncate">${name}</p>
                <p class="text-xs text-slate-500">Category: ${category}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="text-xs font-semibold text-slate-400">#${section.id}</span>
                <button type="button" class="text-rose-500 hover:text-rose-600" data-remove-button data-action="remove-canvas-item" aria-label="Remove section">&times;</button>
            </div>
        `;
        return li;
    };

    const renderTemplateLibrary = (sections) => {
        if (!templateLibraryList) {
            return;
        }
        templateLibraryList.innerHTML = '';
        if (!sections || sections.length === 0) {
            if (templateLibraryMessage) {
                templateLibraryMessage.textContent = 'No sections in the library yet.';
                templateLibraryMessage.classList.remove('hidden');
            }
            return;
        }
        if (templateLibraryMessage) {
            templateLibraryMessage.classList.add('hidden');
        }
        sections.forEach((section) => {
            const node = createLibraryItem(section);
            if (node) {
                templateLibraryList.appendChild(node);
            }
        });
        initTemplateSortables();
    };

    const loadTemplateLibrary = async () => {
        if (state.templateLibraryLoaded) {
            return;
        }
        if (templateLibraryMessage) {
            templateLibraryMessage.textContent = 'Loading sections...';
            templateLibraryMessage.classList.remove('hidden');
        }
        try {
            const data = await fetchJson('ajax_get_sections.php');
            renderTemplateLibrary(data.sections || []);
            state.templateLibraryLoaded = true;
        } catch (error) {
            if (templateLibraryMessage) {
                templateLibraryMessage.textContent = error.message || 'Unable to load sections.';
                templateLibraryMessage.classList.remove('hidden');
            }
        }
    };

    const appendSectionCard = (section) => {
        if (!sectionsGrid) {
            return;
        }
        const sectionId = section.id ?? Date.now();
        const name = escapeHtml(section.name ?? 'Untitled Section');
        const category = escapeHtml(section.category ?? 'Uncategorized');
        const createdAt = escapeHtml(section.created_at ?? 'Just now');
        const wrapper = document.createElement('template');
        wrapper.innerHTML = `
            <article class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-sm hover:shadow-xl transition group" data-section-card data-section-id="${sectionId}">
                <div class="aspect-video bg-slate-100 overflow-hidden">
                    <img src="${placeholderImage}" alt="Section preview" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
                </div>
                <div class="p-5 space-y-3">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-indigo-500">${category}</p>
                        <h3 class="text-lg font-semibold text-slate-900">${name}</h3>
                    </div>
                    <div class="flex flex-wrap gap-2 text-sm">
                        <button type="button" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Preview</button>
                        <button type="button" class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">Edit</button>
                        <button type="button" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition" data-action="delete-section" data-section-id="${sectionId}" data-section-name="${name}">Delete</button>
                    </div>
                    <p class="text-xs text-slate-400">Saved ${createdAt}</p>
                </div>
            </article>
        `;
        const card = wrapper.content.firstElementChild;
        sectionsGrid.prepend(card);
        updateSectionsGridState();
    };

    const appendTemplateCard = (template) => {
        if (!templateGrid) {
            return;
        }
        const templateId = template.id ?? Date.now();
        const name = escapeHtml(template.name ?? 'Untitled Template');
        const description = escapeHtml(template.description ?? 'Add a description to help the team understand the positioning.');
        const createdAt = escapeHtml(template.created_at ?? 'Just now');
        const preview = template.preview_image_url || placeholderImage;
        const wrapper = document.createElement('template');
        wrapper.innerHTML = `
            <article class="rounded-3xl border border-slate-200 bg-white overflow-hidden shadow-sm hover:shadow-xl transition group" data-template-card data-template-id="${templateId}">
                <div class="aspect-video bg-slate-100 overflow-hidden">
                    <img alt="Template preview" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">
                </div>
                <div class="p-5 space-y-3">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">${name}</h3>
                        <p class="text-sm text-slate-500">${description}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-sm">
                        <button type="button" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition">Preview</button>
                        <button type="button" class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition">Edit</button>
                        <button type="button" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 transition" data-action="delete-template" data-template-id="${templateId}" data-template-name="${name}">Delete</button>
                    </div>
                    <p class="text-xs text-slate-400">Saved ${createdAt}</p>
                </div>
            </article>
        `;
        const card = wrapper.content.firstElementChild;
        const img = card.querySelector('img');
        if (img) {
            img.src = preview || placeholderImage;
        }
        templateGrid.prepend(card);
        updateTemplateGridState();
    };

    document.querySelectorAll('.prompt-keyword').forEach((button) => {
        button.addEventListener('click', () => {
            if (!promptArea) {
                return;
            }
            const keyword = button.dataset.keyword || '';
            if (!keyword) {
                return;
            }
            const needsSeparator = promptArea.value !== '' && !promptArea.value.trim().endsWith(',');
            promptArea.value = promptArea.value === '' ? keyword : `${promptArea.value}${needsSeparator ? ', ' : ' '}${keyword}`;
            promptArea.focus();
        });
    });

    paletteCards.forEach((card) => {
        card.addEventListener('click', () => {
            paletteCards.forEach((c) => c.classList.remove('ring-2', 'ring-indigo-500'));
            card.classList.add('ring-2', 'ring-indigo-500');
        });
    });

    const defaultVariantPlaceholder = '<div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center">AI generated design variants will appear here.</div>';

    const resetVariantArea = () => {
        state.selectedVariantId = null;
        state.variantHtml.clear();
        if (variantGrid) {
            variantGrid.innerHTML = defaultVariantPlaceholder;
        }
        if (saveVariantButton) {
            saveVariantButton.disabled = true;
        }
    };

    const openModal = () => {
        modal?.classList.remove('hidden');
        document.body.classList.add('modal-open');
    };

    const closeModal = () => {
        modal?.classList.add('hidden');
        document.body.classList.remove('modal-open');
    };

    openModalButton?.addEventListener('click', () => {
        openModal();
    });

    closeModalButton?.addEventListener('click', () => {
        closeModal();
    });

    modal?.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    const renderVariants = (variants, promptText) => {
        if (!variantGrid) {
            return;
        }
        variantGrid.innerHTML = '';
        state.variantHtml.clear();
        state.selectedVariantId = null;
        if (!variants || variants.length === 0) {
            variantGrid.innerHTML = '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900 text-sm">No variants returned. Try refining your prompt.</div>';
            return;
        }
        if (saveVariantButton) {
            saveVariantButton.disabled = true;
        }
        variants.forEach((variant, index) => {
            const variantId = variant.id || `variant-${Date.now()}-${index}`;
            const html = typeof variant.html === 'string' ? variant.html : '';
            state.variantHtml.set(variantId, html);
            const card = document.createElement('article');
            card.className = 'variant-card rounded-2xl border border-slate-200 bg-white p-5 space-y-3 cursor-pointer transition hover:shadow-lg';
            card.dataset.variantId = variantId;
            const heading = document.createElement('div');
            heading.className = 'flex items-center justify-between';
            heading.innerHTML = `
                <p class="text-xs uppercase tracking-wide text-indigo-500">Variant ${index + 1}</p>
                <span class="text-xs font-semibold text-slate-400">${escapeHtml((newSectionCategoryInput?.value || 'Any').trim() || 'Any')}</span>
            `;
            const title = document.createElement('h4');
            title.className = 'text-base font-semibold text-slate-900';
            title.textContent = (newSectionNameInput?.value || 'Untitled Section').trim() || 'Untitled Section';
            const promptCopy = document.createElement('p');
            promptCopy.className = 'text-xs text-slate-500';
            promptCopy.textContent = promptText.slice(0, 120);
            const previewWrapper = document.createElement('div');
            previewWrapper.className = 'preview-wrapper rounded-xl border border-slate-200 overflow-hidden bg-white';
            const iframe = document.createElement('iframe');
            iframe.className = 'w-full h-48';
            iframe.setAttribute('sandbox', 'allow-scripts');
            iframe.srcdoc = html || '<section style="display:flex;align-items:center;justify-content:center;height:100%;font-family:Inter,sans-serif;background:#f8fafc;color:#64748b;">Preview unavailable.</section>';
            previewWrapper.appendChild(iframe);
            card.appendChild(heading);
            card.appendChild(title);
            card.appendChild(promptCopy);
            card.appendChild(previewWrapper);
            card.addEventListener('click', () => selectVariant(card, variantId));
            variantGrid.appendChild(card);
        });
    };

    const selectVariant = (card, variantId) => {
        document.querySelectorAll('.variant-card').forEach((node) => node.classList.remove('variant-card-selected'));
        card.classList.add('variant-card-selected');
        state.selectedVariantId = variantId;
        if (saveVariantButton) {
            saveVariantButton.disabled = false;
        }
    };

    generateVariantsButton?.addEventListener('click', async () => {
        if (!promptArea) {
            return;
        }
        const promptText = promptArea.value.trim();
        if (promptText === '') {
            showAlert('error', 'Please add a prompt before generating variants.');
            return;
        }
        const selectedPalette = document.querySelector('.color-palette-card.ring-2');
        let palettePayload = null;
        if (selectedPalette?.dataset.palette) {
            try {
                palettePayload = JSON.parse(selectedPalette.dataset.palette);
            } catch (error) {
                palettePayload = null;
            }
        }
        setButtonLoading(generateVariantsButton, true, 'Generating...');
        if (variantGrid) {
            variantGrid.innerHTML = '<div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-4 text-indigo-700 text-sm">Generating intelligent variants...</div>';
        }
        state.variantHtml.clear();
        state.selectedVariantId = null;
        if (saveVariantButton) {
            saveVariantButton.disabled = true;
        }
        try {
            const response = await fetchJson('ajax_generate_section_variants.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    prompt: promptText,
                    name: newSectionNameInput?.value || '',
                    category: newSectionCategoryInput?.value || '',
                    color_palette: palettePayload,
                    csrf_token: pageBuilderCsrfToken,
                }),
            });
            renderVariants(response.variants || [], promptText);
        } catch (error) {
            if (variantGrid) {
                variantGrid.innerHTML = `<div class="rounded-2xl border border-rose-100 bg-rose-50 p-4 text-rose-700 text-sm">${escapeHtml(error.message || 'Failed to generate variants.')}</div>`;
            }
        } finally {
            setButtonLoading(generateVariantsButton, false);
        }
    });

    saveVariantButton?.addEventListener('click', async () => {
        if (!state.selectedVariantId) {
            showAlert('error', 'Select a variant to save.');
            return;
        }
        const name = (newSectionNameInput?.value || '').trim();
        const category = (newSectionCategoryInput?.value || '').trim();
        if (!name || !category) {
            showAlert('error', 'Name and category are required to save a section.');
            return;
        }
        const htmlCode = state.variantHtml.get(state.selectedVariantId) || '';
        if (!htmlCode) {
            showAlert('error', 'Variant HTML is missing. Please generate again.');
            return;
        }
        setButtonLoading(saveVariantButton, true, 'Saving...');
        try {
            const response = await fetchJson('ajax_save_section.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name,
                    category,
                    html_code: htmlCode,
                    csrf_token: sectionBuilderCsrfToken,
                }),
            });
            appendSectionCard({
                id: response.id,
                name,
                category,
                created_at: new Date().toISOString(),
            });
            closeModal();
            resetVariantArea();
            showAlert('success', response.message || 'Section saved successfully.');
        } catch (error) {
            showAlert('error', error.message || 'Failed to save the section.');
        } finally {
            setButtonLoading(saveVariantButton, false);
        }
    });

    document.addEventListener('click', async (event) => {
        const removeBtn = event.target.closest('[data-action="remove-canvas-item"]');
        if (removeBtn && templateCanvasList) {
            const item = removeBtn.closest('li[data-section-id]');
            if (item && item.parentElement === templateCanvasList) {
                item.remove();
                updateCanvasEmptyState();
            }
            return;
        }
        const deleteBtn = event.target.closest('[data-action="delete-section"], [data-action="delete-template"]');
        if (!deleteBtn) {
            return;
        }
        const action = deleteBtn.dataset.action;
        const assetType = action === 'delete-template' ? 'template' : 'section';
        const assetId = deleteBtn.dataset.sectionId || deleteBtn.dataset.templateId;
        if (!assetId) {
            return;
        }
        const confirmed = await confirmDeletion(assetType);
        if (!confirmed) {
            return;
        }
        deleteBtn.disabled = true;
        try {
            await fetchJson('ajax_delete_asset.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    asset_type: assetType,
                    asset_id: Number(assetId),
                    csrf_token: pageBuilderCsrfToken,
                }),
            });
            const selector = assetType === 'section' ? '[data-section-card]' : '[data-template-card]';
            deleteBtn.closest(selector)?.remove();
            if (assetType === 'section') {
                updateSectionsGridState();
            } else {
                updateTemplateGridState();
            }
            showAlert('success', `${assetType === 'section' ? 'Section' : 'Template'} deleted.`);
        } catch (error) {
            showAlert('error', error.message || 'Unable to delete item.');
        } finally {
            deleteBtn.disabled = false;
        }
    });

    saveTemplateButton?.addEventListener('click', async () => {
        const name = (templateNameInput?.value || '').trim();
        const description = (templateDescriptionInput?.value || '').trim();
        const sectionOrder = Array.from(templateCanvasList?.querySelectorAll('li[data-section-id]') || [])
            .map((item) => item.dataset.sectionId)
            .filter(Boolean);
        if (!name) {
            showAlert('error', 'Template name is required.');
            return;
        }
        if (sectionOrder.length === 0) {
            showAlert('error', 'Add at least one section to the canvas.');
            return;
        }
        setButtonLoading(saveTemplateButton, true, 'Saving...');
        try {
            const response = await fetchJson('ajax_save_template.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name,
                    description,
                    section_order: sectionOrder,
                    csrf_token: pageBuilderCsrfToken,
                }),
            });
            if (response.template) {
                appendTemplateCard(response.template);
            } else {
                appendTemplateCard({
                    id: response.id,
                    name,
                    description,
                    created_at: new Date().toISOString(),
                });
            }
            templateCanvasList.innerHTML = '';
            updateCanvasEmptyState();
            if (templateNameInput) {
                templateNameInput.value = '';
            }
            if (templateDescriptionInput) {
                templateDescriptionInput.value = '';
            }
            showAlert('success', response.message || 'Template saved successfully.');
        } catch (error) {
            showAlert('error', error.message || 'Failed to save template.');
        } finally {
            setButtonLoading(saveTemplateButton, false);
        }
    });

    if (initialMode === 'templates') {
        loadTemplateLibrary();
    }
    initTemplateSortables();
    updateSectionsGridState();
    updateTemplateGridState();
    updateCanvasEmptyState();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
