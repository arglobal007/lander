<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/helpers/funnel_presets_helper.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$searchTerm = trim((string)baby_katha_array_string($_GET, 'search'));
$categoryFilter = trim((string)baby_katha_array_string($_GET, 'category'));

$categoryOptions = ['Funnel Presets'];
try {
    $categoryStmt = $pdo->query("SELECT DISTINCT category FROM sections WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC");
    if ($categoryStmt !== false) {
        $dbCats = array_filter(array_map('trim', $categoryStmt->fetchAll(PDO::FETCH_COLUMN)));
        $categoryOptions = array_values(array_unique(array_merge($categoryOptions, $dbCats)));
    }
} catch (Throwable $e) { $categoryOptions = ['Funnel Presets']; }

$conditions = []; $params = [];
if ($searchTerm !== '') { $conditions[] = 'name LIKE :search'; $params['search'] = '%' . $searchTerm . '%'; }
if ($categoryFilter !== '') { $conditions[] = 'category = :category'; $params['category'] = $categoryFilter; }

$query = 'SELECT id, name, category, html_code, preview_image_url, created_at FROM sections' . (!empty($conditions) ? (' WHERE ' . implode(' AND ', $conditions)) : '') . ' ORDER BY COALESCE(created_at, NOW()) DESC, id DESC';
$sections = []; $queryError = null;

try {
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value);
    $stmt->execute();
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $sections = []; }

$builtinPresets = array_filter(lander_get_builtin_funnel_presets(), static function (array $item) use ($searchTerm, $categoryFilter): bool {
    if ($categoryFilter !== '' && strcasecmp((string)($item['category'] ?? ''), $categoryFilter) !== 0) return false;
    if ($searchTerm !== '' && stripos((string)($item['name'] ?? ''), $searchTerm) === false) return false;
    return true;
});
$sections = array_merge(array_values($builtinPresets), $sections);

$placeholderSvg = 'data:image/svg+xml;charset=UTF-8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="640" height="360" viewBox="0 0 640 360"><rect width="640" height="360" fill="#f1f5f9"/><path d="M120 260 L240 160 L320 220 L420 140 L520 260 Z" fill="#cbd5f5"/><circle cx="180" cy="140" r="40" fill="#dbeafe"/><text x="50%" y="50%" dy="0.35em" font-family="Inter, Arial, sans-serif" font-size="32" text-anchor="middle" fill="#94a3b8">No Preview</text></svg>');

function lander_section_preview_url(?string $rawUrl, string $placeholder, string $baseUrl): string {
    $url = trim((string)$rawUrl);
    if ($url === '') return $placeholder;
    if (preg_match('#^(https?:)?//#i', $url) || strpos($url, 'data:') === 0) return $url;
    return rtrim($baseUrl, '/') . '/' . ltrim($url, '/');
}

$projectName = defined('PROJECT_NAME') ? PROJECT_NAME : APP_NAME;
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Section Library • <?= htmlspecialchars((string)$projectName, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; } .section-card { cursor: pointer; }</style>
</head>
<body class="bg-slate-50">
    <div class="min-h-screen max-w-6xl mx-auto px-4 py-6">
        <header class="mb-6">
            <p class="text-xs uppercase tracking-widest text-slate-400 mb-1">Central Section Library</p>
            <h1 class="text-2xl font-semibold text-slate-900">Add a Section to Your Canvas</h1>
            <p class="text-sm text-slate-500">Click any card to send the HTML back to the builder.</p>
        </header>

        <section class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 mb-6">
            <form method="get" class="flex flex-col gap-4 md:flex-row md:items-end">
                <div class="flex-1">
                    <label class="text-xs font-semibold text-slate-500 uppercase tracking-wide" for="section-search">Search</label>
                    <input type="text" id="section-search" name="search" value="<?= htmlspecialchars($searchTerm, ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Hero, Testimonials, Pricing" class="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none transition">
                </div>
                <div class="w-full md:w-60">
                    <label class="text-xs font-semibold text-slate-500 uppercase tracking-wide" for="section-category">Category</label>
                    <select id="section-category" name="category" class="mt-1 w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 outline-none transition">
                        <option value="">All categories</option>
                        <?php foreach ($categoryOptions as $option): ?>
                            <option value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>" <?= $option === $categoryFilter ? 'selected' : '' ?>><?= htmlspecialchars(ucwords($option), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-500">Apply</button>
                    <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'] ?? 'section_library.php', ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-900 hover:border-slate-300 transition">Reset</a>
                </div>
            </form>
        </section>

        <?php if ($queryError !== null): ?>
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-600 mb-6">Unable to load sections right now. Error: <?= htmlspecialchars($queryError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <?php if (empty($sections)): ?>
                <div class="sm:col-span-2 xl:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center"><p class="text-lg font-medium text-slate-700 mb-1">No sections found.</p><p class="text-sm text-slate-500">Try a different search term or category.</p></div>
            <?php else: foreach ($sections as $section): 
                $previewUrl = lander_section_preview_url($section['preview_image_url'] ?? '', $placeholderSvg, defined('BASE_URL') ? BASE_URL : '');
                $sectionName = $section['name'] ?? 'Untitled Section';
                $categoryLabel = $section['category'] ?? 'uncategorized';
                $sectionHtmlAttr = htmlspecialchars($section['html_code'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            ?>
                <article class="section-card group rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-1 hover:border-indigo-200 hover:shadow-md flex flex-col overflow-hidden" data-section-html="<?= $sectionHtmlAttr ?>" data-section-name="<?= htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') ?>" data-section-category="<?= htmlspecialchars((string)$categoryLabel, ENT_QUOTES, 'UTF-8') ?>" data-section-id="<?= htmlspecialchars((string)($section['id'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="relative aspect-video bg-slate-100 overflow-hidden">
                        <img src="<?= htmlspecialchars($previewUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') ?>" class="h-full w-full object-cover" loading="lazy">
                        <div class="absolute top-3 right-3 inline-flex items-center rounded-full bg-white/90 px-3 py-1 text-xs font-semibold text-slate-600 shadow"><?= htmlspecialchars(ucwords((string)$categoryLabel), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="flex-1 px-4 py-3"><h2 class="text-base font-semibold text-slate-900 mb-1"><?= htmlspecialchars($sectionName, ENT_QUOTES, 'UTF-8') ?></h2><p class="text-sm text-slate-500">Click to add this section.</p></div>
                    <div class="px-4 pb-4"><button type="button" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition group-hover:border-indigo-200 group-hover:text-indigo-600">Insert Section</button></div>
                </article>
            <?php endforeach; endif; ?>
        </section>
    </div>

    <script>
        (function () {
            const sectionCards = document.querySelectorAll('.section-card');
            const categorySelect = document.getElementById('section-category');
            if (categorySelect) categorySelect.addEventListener('change', function () { this.form?.submit(); });

            function sendSectionToParent(sectionData) {
                if (!sectionData?.html_code) return;
                var targetWindow = (window.parent && window.parent !== window && typeof window.parent.addSectionToCanvas === 'function')
                    ? window.parent : (window.opener && typeof window.opener.addSectionToCanvas === 'function' ? window.opener : null);
                if (targetWindow) {
                    try {
                        targetWindow.addSectionToCanvas(sectionData);
                        if (window.opener) window.close();
                        else if (typeof targetWindow.closeSectionLibraryModal === 'function') targetWindow.closeSectionLibraryModal();
                    } catch (error) {
                        alert('Could not send the section back to the builder. Please try again.');
                    }
                } else {
                    alert('This library should be launched from the landing page editor.');
                }
            }

            sectionCards.forEach(function (card) {
                card.addEventListener('click', function () {
                    const htmlPayload = card.dataset.sectionHtml || '', sectionId = card.dataset.sectionId || '';
                    if (!sectionId || htmlPayload === '') return alert('This section is missing required data.');
                    sendSectionToParent({ id: sectionId, name: card.dataset.sectionName || 'Library Section', category: card.dataset.sectionCategory || '', html_code: htmlPayload });
                });
            });
        })();
    </script>
</body>
</html>
