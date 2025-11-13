<?php
require_once __DIR__ . '/../system/bootstrap.php';

// Backward compatibility for PHP < 8
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        $length = strlen($needle);
        if ($length === 0) {
            return true;
        }

        return substr($haystack, -$length) === $needle;
    }
}

$landingDir  = __DIR__ . '/../landing/';
$fileName    = '';
$fileContent = '';
$pageStructureJson = '';
$modeParam   = baby_katha_array_string($_GET, 'mode');
$mode        = in_array($modeParam, ['create', 'edit'], true) ? $modeParam : 'create'; // create | edit
$pageTitle   = ($mode === 'edit') ? 'Edit Landing Page' : 'Create New Landing Page';
$pdo         = null;
$landingPageMeta = null;

try {
    $pdo = baby_katha_db();
} catch (Throwable $e) {
    $pdo = null;
}

// Edit mode - load file
if ($mode === 'edit' && isset($_GET['page'])) {
    $pageParam = baby_katha_array_string($_GET, 'page');
    if ($pageParam === '') {
        header('Location: landing_pages.php');
        exit;
    }

    $fileName = basename($pageParam);
    $filePath = $landingDir . $fileName;

    if (file_exists($filePath) && is_readable($filePath)) {
        $fileContent = file_get_contents($filePath);
        $pageTitle   = 'Edit Landing Page: ' . htmlspecialchars($fileName);
    } else {
        header('Location: landing_pages.php');
        exit;
    }
}

if ($pdo && $fileName !== '') {
    try {
        $landingPageMeta = baby_katha_fetch_landing_page($pdo, $fileName);
        if ($pageStructureJson === '' && !empty($landingPageMeta['page_structure'])) {
            $pageStructureJson = (string)$landingPageMeta['page_structure'];
        }
    } catch (Throwable $e) {
        $landingPageMeta = null;
    }
}

// Default template (create mode)
if ($mode === 'create' && empty($fileContent)) {
    $fileContent = <<<'EOD'
<?php ob_start(); ?>
<?php
require_once __DIR__ . '/../includes/db.php';
$pdo = baby_katha_db();

$current_page_filename = basename(__FILE__);

// Fetch assigned checkout profile
$config_stmt = $pdo->prepare("SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?");
$config_stmt->execute([$current_page_filename]);
$profile_id = $config_stmt->fetchColumn();

$checkoutProfile = null;
if ($profile_id) {
    $stmt = $pdo->prepare("SELECT * FROM checkout_profiles WHERE id = ?");
    $stmt->execute([$profile_id]);
    $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($checkoutProfile) {
        $prod_stmt = $pdo->prepare("
            SELECT p.name, p.price, p.image_url 
            FROM products p
            JOIN checkout_profile_products cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL
            ");
        $prod_stmt->execute([$checkoutProfile['id']]);
        $checkoutProfile['products'] = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Landing Page</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"/>
  <style>body{font-family:'Hind Siliguri',sans-serif}</style>
</head>
<body>

<!-- section:start -->
<div class="container mx-auto p-8">
  <h1 class="text-4xl text-center font-bold">My Awesome Product</h1>
  <p class="text-center text-gray-600 mt-2">This is the best product ever. You should buy it now!</p>
</div>
<!-- section:end -->

<!-- section:start -->
<section id="checkout">
<?php
if (!empty($checkoutProfile) && !empty($checkoutProfile['products'])) {
    require __DIR__ . '/../includes/sections/checkout_section.php';
} else {
    echo '<div class="max-w-6xl mx-auto my-10 text-center p-10 bg-amber-100 text-amber-800 border border-amber-200 rounded-lg">
            <h2 class="text-2xl font-semibold">Checkout Not Available</h2>
            <p class="mt-2">A checkout profile has not been assigned to this landing page yet.</p>
          </div>';
}
?>
</section>
<!-- section:end -->
</body>
</html>
EOD;
}

$structureArrayForJs = [];
if ($pageStructureJson !== '') {
    $maybeStructure = json_decode($pageStructureJson, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($maybeStructure)) {
        $structureArrayForJs = $maybeStructure;
    }
}
$initialStructureForJs = json_encode($structureArrayForJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($initialStructureForJs === false) {
    $initialStructureForJs = '[]';
}
?>

<?php require_once __DIR__ . '/includes/header.php'; ?>

<h1 id="editor-page-title" class="text-2xl font-bold text-gray-800 mb-4"><?= $pageTitle ?></h1>

<div id="save-feedback" class="hidden mb-4 rounded-lg border px-4 py-3 text-sm" role="status"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.43.0/min/vs/loader.min.js" referrerpolicy="no-referrer"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js" integrity="sha384-FGa5YgyxhtnVZkK4SArOWlAaskPEs5cQWvDXxz1pdPc5I7bce/3nAmOnyJcQdkYl" crossorigin="anonymous"></script>

<form method="POST" id="editor-form" action="edit_landing_page.php?mode=<?= htmlspecialchars($mode) ?>" data-page-mode="<?= htmlspecialchars($mode) ?>">
    <input type="hidden" name="editor_mode" id="editor-mode-input" value="code">
    <input type="hidden" name="page_structure_json" id="page-structure-json" value="<?= htmlspecialchars($pageStructureJson ?? '') ?>">

    <div class="bg-white p-6 rounded-xl shadow-md space-y-6">
        <div>
            <label for="filename" class="block text-sm font-medium text-gray-700">File Name</label>
            <input
                type="text"
                name="filename"
                id="filename"
                value="<?= htmlspecialchars($fileName) ?>"
                placeholder="e.g., book-sale-ui.php"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono <?= $mode === 'edit' ? 'bg-gray-100' : '' ?>"
                <?= $mode === 'edit' ? 'readonly' : 'required' ?>>
            <p id="filename-readonly-hint" class="text-xs text-gray-500 mt-1 <?= $mode === 'edit' ? '' : 'hidden' ?>">
                Renaming not supported. Delete and recreate for a new filename.
            </p>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Editing Mode</label>
            <div class="inline-flex rounded-lg overflow-hidden border border-indigo-200">
                <button type="button" data-editor-mode="code" class="mode-toggle-btn px-4 py-2 text-sm font-semibold text-gray-600 focus:outline-none">
                    Code Mode
                </button>
                <button type="button" data-editor-mode="visual" class="mode-toggle-btn px-4 py-2 text-sm font-semibold text-gray-600 border-l border-indigo-200 focus:outline-none">
                    Visual Mode
                </button>
            </div>
            <p class="text-xs text-gray-500 mt-2">Write full-page code directly or assemble sections visually.</p>
        </div>

        <div id="code-editor-wrapper" class="space-y-3">
            <label for="code-editor" class="block text-sm font-medium text-gray-700">Page Code (PHP & HTML)</label>
            <div id="code-editor" class="border rounded-md hidden" style="height:500px;width:100%;"></div>
            <textarea
                name="content"
                id="content"
                spellcheck="false"
                class="w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 font-mono text-sm p-3"
                style="min-height:500px;"><?= htmlspecialchars($fileContent) ?></textarea>
            <p id="editor-fallback" class="hidden text-xs text-amber-700 mt-2">
                Advanced editor failed to load. Using basic textarea instead.
            </p>
        </div>

        <div id="visual-canvas-wrapper" class="hidden space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-800">Visual Canvas</h2>
                <p class="text-sm text-gray-500">Drag to reorder sections or delete them.</p>
            </div>

            <div class="rounded-xl border border-dashed border-gray-300 bg-slate-50 p-4 space-y-4">
                <div id="visual-empty-state" class="text-sm text-gray-500 text-center py-8 border border-dashed border-gray-300 rounded-lg">
                    No sections yet. Add a section to begin.
                </div>
                <div id="visual-canvas" class="space-y-4"></div>
                <div class="flex flex-col justify-center gap-2 text-center sm:flex-row sm:gap-4">
                    <button type="button" id="add-section-btn" class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg shadow hover:bg-indigo-700 focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        + Add Section from Library
                    </button>
                    <button type="button" id="add-new-section-btn" class="inline-flex items-center justify-center px-4 py-2 text-sm font-semibold text-indigo-700 bg-indigo-100 rounded-lg shadow hover:bg-indigo-200 focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                        + Add New Section
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-col gap-3 mt-6 md:flex-row md:items-center md:justify-between">
        <div class="flex items-center gap-2 text-sm text-gray-600" aria-live="polite">
            <span id="save-status-dot" class="inline-flex h-2.5 w-2.5 rounded-full bg-gray-300"></span>
            <span id="save-status-text">
                <?= $mode === 'edit' ? 'All changes saved' : 'Not saved yet' ?>
            </span>
        </div>
        <div class="flex justify-end gap-3">
            <button type="button" onclick="window.location.href='landing_pages.php'" class="bg-gray-200 text-gray-700 font-semibold px-4 py-2 rounded-lg">Close</button>
            <button type="submit" id="save-page-btn" class="bg-indigo-600 text-white font-semibold px-4 py-2 rounded-lg shadow-md hover:bg-indigo-700 transition disabled:opacity-70 disabled:cursor-not-allowed">
                Save Page
            </button>
        </div>
    </div>
</form>

<div id="section-library-modal" class="fixed inset-0 bg-black/60 hidden z-50 items-center justify-center p-4">
    <div class="bg-white w-full max-w-5xl h-[80vh] rounded-2xl shadow-2xl flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3 border-b">
            <h3 class="text-lg font-semibold text-gray-800">Section Library</h3>
            <button type="button" class="text-gray-500 hover:text-gray-700" data-close-section-library>&times;</button>
        </div>
        <iframe id="section-library-frame" src="about:blank" class="flex-1 w-full border-0"></iframe>
    </div>
</div>

<div id="section-editor-modal" class="fixed inset-0 bg-black/70 hidden z-50 items-center justify-center p-4">
    <div class="bg-white w-full max-w-4xl h-[80vh] rounded-2xl shadow-2xl flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3 border-b">
            <h3 class="text-lg font-semibold text-gray-800">Edit Section Code</h3>
            <button type="button" class="text-gray-500 hover:text-gray-700" data-close-section-editor>&times;</button>
        </div>
        <div class="flex-1 relative bg-gray-50">
            <div id="section-editor-container" class="absolute inset-0"></div>
        </div>
        <div class="flex justify-end gap-3 px-5 py-4 border-t bg-gray-50">
            <button type="button" class="px-4 py-2 text-sm font-semibold text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-100" data-close-section-editor>Cancel</button>
            <button type="button" id="section-editor-save" class="px-4 py-2 text-sm font-semibold text-white bg-indigo-600 rounded-lg shadow hover:bg-indigo-700 focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                Save Changes
            </button>
        </div>
    </div>
</div>

<div id="delete-confirmation-modal" class="fixed inset-0 bg-black/70 hidden z-50 items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b">
            <h3 class="text-lg font-semibold text-gray-800">Delete section?</h3>
        </div>
        <div class="px-6 py-5 text-gray-600 space-y-3">
            <p class="text-sm">This section and its content will be removed from the canvas. This action cannot be undone.</p>
            <p class="text-sm font-semibold text-gray-800">Are you sure you want to continue?</p>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t bg-gray-50">
            <button type="button" id="cancel-delete-section" class="px-4 py-2 text-sm font-semibold text-gray-600 bg-white border border-gray-300 rounded-lg hover:bg-gray-100">
                Cancel
            </button>
            <button type="button" id="confirm-delete-section" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg shadow hover:bg-red-700 focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                Delete
            </button>
        </div>
    </div>
</div>

<script>
window.initialPageStructure = <?= $initialStructureForJs ?: '[]' ?>;
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('editor-form');
    const textarea = document.getElementById('content');
    const editorContainer = document.getElementById('code-editor');
    const fallbackNotice = document.getElementById('editor-fallback');
    const codeWrapper = document.getElementById('code-editor-wrapper');
    const visualWrapper = document.getElementById('visual-canvas-wrapper');
    const modeButtons = document.querySelectorAll('[data-editor-mode]');
    const editorModeInput = document.getElementById('editor-mode-input');
    const visualCanvas = document.getElementById('visual-canvas');
    const visualEmptyState = document.getElementById('visual-empty-state');
    const addSectionBtn = document.getElementById('add-section-btn');
    const addNewSectionBtn = document.getElementById('add-new-section-btn');
    const pageStructureInput = document.getElementById('page-structure-json');
    const sectionLibraryModal = document.getElementById('section-library-modal');
    const sectionLibraryFrame = document.getElementById('section-library-frame');
    const sectionEditorModal = document.getElementById('section-editor-modal');
    const sectionEditorContainer = document.getElementById('section-editor-container');
    const sectionEditorSaveBtn = document.getElementById('section-editor-save');
    const initialStructure = Array.isArray(window.initialPageStructure) ? window.initialPageStructure : [];
    const saveButton = document.getElementById('save-page-btn');
    const saveStatusText = document.getElementById('save-status-text');
    const saveStatusDot = document.getElementById('save-status-dot');
    const saveFeedback = document.getElementById('save-feedback');
    const filenameInput = document.getElementById('filename');
    const filenameReadonlyHint = document.getElementById('filename-readonly-hint');
    const pageTitleHeading = document.getElementById('editor-page-title');
    const deleteModal = document.getElementById('delete-confirmation-modal');
    const confirmDeleteBtn = document.getElementById('confirm-delete-section');
    const cancelDeleteBtn = document.getElementById('cancel-delete-section');
    const formPageMode = form?.dataset?.pageMode || 'create';

    const AUTO_SAVE_DELAY = 3000;
    let autoSaveTimerId = null;
    let hasPendingChanges = false;
    let saveInProgress = false;
    let queuedSaveReason = null;
    let lastSavedAt = null;
    let currentPageMode = formPageMode;
    const saveButtonDefaultLabel = saveButton?.textContent?.trim() || 'Save Page';
    let suppressEditorChangeEvent = false;
    let pendingDeleteBlock = null;
    let saveButtonFlashTimer = null;

    const SECTION_PLACEHOLDER_HTML = '<div class="text-sm text-gray-500 italic text-center py-6">New Section: Click "Edit Code" to add content.</div>';
    const DEFAULT_SECTION_HTML = `<section class="py-12 bg-white">
  <div class="container mx-auto px-4">
    <h2 class="text-3xl font-semibold text-gray-800">New Section</h2>
    <p class="mt-3 text-gray-600">Replace this content with your custom markup.</p>
  </div>
</section>`;
    const HIDDEN_SECTION_CLASS = 'section-is-hidden';
    const SECTION_MARKER_REGEX = /<!--\s*section:start\s*-->([\s\S]*?)<!--\s*section:end\s*-->/gi;

    const setSaveStatus = (state, message) => {
        if (!saveStatusDot || !saveStatusText) {
            return;
        }
        const palette = {
            idle: 'bg-gray-300',
            dirty: 'bg-amber-500',
            saving: 'bg-indigo-500',
            saved: 'bg-green-500',
            error: 'bg-red-500',
        };
        const animatedStates = ['saving'];
        saveStatusDot.className = [
            'inline-flex',
            'h-2.5',
            'w-2.5',
            'rounded-full',
            'transition',
            palette[state] || palette.idle,
            animatedStates.includes(state) ? 'animate-pulse' : '',
        ].filter(Boolean).join(' ');
        if (message) {
            saveStatusText.textContent = message;
        } else if (state === 'saved') {
            saveStatusText.textContent = 'All changes saved';
        } else if (state === 'dirty') {
            saveStatusText.textContent = 'Unsaved changes';
        } else if (state === 'idle') {
            saveStatusText.textContent = 'Ready to save';
        }
    };

    const setSaveButtonBusy = (isBusy) => {
        if (!saveButton) {
            return;
        }
        saveButton.disabled = Boolean(isBusy);
        saveButton.classList.toggle('opacity-70', Boolean(isBusy));
        if (isBusy) {
            saveButton.classList.remove('showing-success');
            window.clearTimeout(saveButtonFlashTimer);
            saveButton.textContent = 'Saving...';
        } else if (!saveButton.classList.contains('showing-success')) {
            saveButton.textContent = saveButtonDefaultLabel;
        }
    };

    const flashSaveButtonSuccess = () => {
        if (!saveButton) {
            return;
        }
        saveButton.classList.add('showing-success');
        saveButton.textContent = 'Saved!';
        window.clearTimeout(saveButtonFlashTimer);
        saveButtonFlashTimer = window.setTimeout(() => {
            saveButton.classList.remove('showing-success');
            if (!saveInProgress) {
                saveButton.textContent = saveButtonDefaultLabel;
            }
        }, 1400);
    };

    const showSaveFeedbackMessage = (type, message) => {
        if (!saveFeedback) {
            return;
        }
        if (!type || !message) {
            saveFeedback.className = 'hidden';
            saveFeedback.textContent = '';
            return;
        }
        const tone = {
            success: 'bg-green-50 border border-green-200 text-green-800',
            warning: 'bg-amber-50 border border-amber-200 text-amber-800',
            error: 'bg-red-50 border border-red-200 text-red-700',
            info: 'bg-blue-50 border border-blue-200 text-blue-800',
        };
        saveFeedback.className = `mb-4 rounded-lg px-4 py-3 text-sm ${tone[type] || tone.info}`;
        saveFeedback.textContent = message;
    };

    const scheduleAutoSave = (reason = 'general') => {
        if (!AUTO_SAVE_DELAY) {
            return;
        }
        window.clearTimeout(autoSaveTimerId);
        autoSaveTimerId = window.setTimeout(() => {
            saveLandingPage({ reason: reason || 'auto' });
        }, AUTO_SAVE_DELAY);
    };

    const markDirty = (origin = 'general') => {
        hasPendingChanges = true;
        setSaveStatus('dirty', 'Unsaved changes');
        if (origin !== 'error') {
            showSaveFeedbackMessage(null, null);
        }
        scheduleAutoSave(origin);
    };

    const handleVisualMutation = () => {
        updateVisualEmptyState();
        syncLabelCounterWithCanvas();
        serializeCanvasToJSON();
        markDirty('visual');
    };

    const flagFilenameError = (hasError) => {
        if (!filenameInput) {
            return;
        }
        filenameInput.classList.toggle('border-red-400', hasError);
        filenameInput.classList.toggle('focus:ring-red-500', hasError);
    };

    const lockFilenameInput = () => {
        if (!filenameInput || filenameInput.hasAttribute('readonly')) {
            return;
        }
        filenameInput.setAttribute('readonly', 'readonly');
        filenameInput.classList.add('bg-gray-100');
        filenameInput.required = false;
        filenameReadonlyHint?.classList.remove('hidden');
    };

    const updatePageTitleAfterSave = (filename) => {
        if (!pageTitleHeading || !filename) {
            return;
        }
        pageTitleHeading.textContent = `Edit Landing Page: ${filename}`;
    };

    const updateUrlAfterSave = (filename) => {
        if (!filename) {
            return;
        }
        const url = new URL(window.location.href);
        url.searchParams.set('mode', 'edit');
        url.searchParams.set('page', filename);
        const search = url.searchParams.toString();
        window.history.replaceState({}, '', search ? `${url.pathname}?${search}` : url.pathname);
    };

    const openDeleteModal = (block) => {
        if (!deleteModal) {
            block?.remove();
            handleVisualMutation();
            return;
        }
        pendingDeleteBlock = block;
        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('flex');
    };

    const closeDeleteModal = () => {
        pendingDeleteBlock = null;
        deleteModal?.classList.add('hidden');
        deleteModal?.classList.remove('flex');
    };

    const generateSectionId = (() => {
        let counter = 0;
        return () => `section-${Date.now().toString(36)}-${++counter}`;
    })();
    let sectionLabelCounter = 0;

    const syncLabelCounterWithCanvas = () => {
        if (visualCanvas) {
            sectionLabelCounter = visualCanvas.children.length;
        }
    };

    const nextSectionLabel = () => `Section ${Math.max(1, ++sectionLabelCounter)}`;

    const setBlockVisibility = (block, status) => {
        if (!block) {
            return;
        }
        const normalized = status === 'hidden' ? 'hidden' : 'visible';
        const isHidden = normalized === 'hidden';
        block.dataset.visibilityStatus = normalized;
        block.classList.toggle(HIDDEN_SECTION_CLASS, isHidden);
        block.classList.toggle('opacity-50', isHidden);
        block.classList.toggle('ring-2', isHidden);
        block.classList.toggle('ring-amber-400', isHidden);

        const badge = block.querySelector('.section-hidden-badge');
        if (badge) {
            badge.classList.toggle('hidden', !isHidden);
        }

        const toggleBtn = block.querySelector('.toggle-visibility');
        if (toggleBtn) {
            const icon = toggleBtn.querySelector('i');
            if (icon) {
                icon.classList.remove('fa-eye', 'fa-eye-slash');
                icon.classList.add(isHidden ? 'fa-eye' : 'fa-eye-slash');
            }
            toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            toggleBtn.setAttribute('title', isHidden ? 'Show section' : 'Hide section');
            toggleBtn.setAttribute('aria-label', isHidden ? 'Show section' : 'Hide section');
        }
    };

    const toggleBlockVisibility = (block) => {
        if (!block) {
            return;
        }
        const nextState = block.dataset.visibilityStatus === 'hidden' ? 'visible' : 'hidden';
        setBlockVisibility(block, nextState);
    };

    let monacoEditor = null;
    let sectionModalEditor = null;
    let activeSectionBlock = null;
    let currentMode = 'code';
    let codeModeUnsyncedChanges = false;
    let lastVisualHtml = textarea.value;

    const showFallbackNotice = () => fallbackNotice?.classList.remove('hidden');
    const hideFallbackNotice = () => fallbackNotice?.classList.add('hidden');

    const getEditorContent = () => (monacoEditor ? monacoEditor.getValue() : textarea.value);
    const setEditorContent = (value) => {
        if (monacoEditor) {
            suppressEditorChangeEvent = true;
            monacoEditor.setValue(value ?? '');
            suppressEditorChangeEvent = false;
        } else {
            textarea.value = value ?? '';
        }
    };

    const updateModeButtons = () => {
        modeButtons.forEach((btn) => {
            const isActive = btn.dataset.editorMode === currentMode;
            btn.classList.toggle('bg-indigo-600', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('shadow', isActive);
            btn.classList.toggle('bg-white', !isActive);
            btn.classList.toggle('text-gray-600', !isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    };

    const syncEditorModeInput = () => {
        editorModeInput.value = currentMode;
    };

    const updateVisualEmptyState = () => {
        if (!visualEmptyState) {
            return;
        }
        const hasSections = visualCanvas && visualCanvas.children.length > 0;
        visualEmptyState.classList.toggle('hidden', hasSections);
    };

    const serializeCanvasToJSON = (options = {}) => {
        const { writeToInput = true } = options;
        if (!visualCanvas) {
            if (writeToInput && pageStructureInput) {
                pageStructureInput.value = '[]';
            }
            return [];
        }

        const sections = Array.from(visualCanvas.querySelectorAll('.section-block')).map((block) => {
            const contentEl = block.querySelector('.section-block-content');
            const labelEl = block.querySelector('.section-label-input');
            const isPlaceholder = block.dataset.isPlaceholder === 'true';
            const isHidden = block.classList.contains(HIDDEN_SECTION_CLASS) || block.dataset.visibilityStatus === 'hidden';
            let sectionId = block.dataset.sectionId;
            if (!sectionId) {
                sectionId = generateSectionId();
                block.dataset.sectionId = sectionId;
            }
            const labelText = (block.dataset.label ?? labelEl?.textContent ?? '').trim();
            return {
                id: sectionId,
                label: labelText,
                html_code: isPlaceholder ? '' : (contentEl?.innerHTML ?? ''),
                visibility_status: isHidden ? 'hidden' : 'visible',
            };
        });

        if (writeToInput && pageStructureInput) {
            pageStructureInput.value = JSON.stringify(sections);
        }

        return sections;
    };

    const compileSectionsToHtml = (sections) => {
        return sections
            .filter((entry) => entry && (entry.visibility_status || 'visible').toLowerCase() !== 'hidden')
            .map((entry) => {
                const html = typeof entry.html_code === 'string' ? entry.html_code.trim() : '';
                if (!html) {
                    return '';
                }
                return `<!-- section:start -->\n${html}\n<!-- section:end -->`;
            })
            .filter(Boolean)
            .join("\n\n");
    };

    const syncVisualToCode = () => {
        const sections = serializeCanvasToJSON();
        if (!sections.length) {
            return null;
        }
        const compiledHtml = compileSectionsToHtml(sections);
        if (!compiledHtml.trim()) {
            return null;
        }

        setEditorContent(compiledHtml);
        textarea.value = compiledHtml;
        lastVisualHtml = compiledHtml;
        codeModeUnsyncedChanges = false;
        return compiledHtml;
    };

    function setEditorMode(mode, options = {}) {
        if (!mode || mode === currentMode) {
            return;
        }

        const skipConfirm = Boolean(options.skipConfirm);

        if (mode === 'visual' && currentMode === 'code') {
            if (codeModeUnsyncedChanges && !skipConfirm) {
                const proceed = window.confirm('Switching to Visual Mode will rebuild the canvas from your latest code. Continue?');
                if (!proceed) {
                    return;
                }
            }

            const editorValue = getEditorContent();
            const shouldRebuildCanvas = codeModeUnsyncedChanges || (visualCanvas && visualCanvas.children.length === 0);
            if (shouldRebuildCanvas) {
                renderCanvasFromCode(editorValue);
                codeModeUnsyncedChanges = false;
                lastVisualHtml = editorValue;
            }

            codeWrapper.classList.add('hidden');
            visualWrapper.classList.remove('hidden');
        } else if (mode === 'code' && currentMode === 'visual') {
            const compiled = syncVisualToCode();
            if (compiled) {
                textarea.value = compiled;
            }
            visualWrapper.classList.add('hidden');
            codeWrapper.classList.remove('hidden');
        }

        currentMode = mode;
        syncEditorModeInput();
        updateModeButtons();
    }

    window.setEditorMode = setEditorMode;

    const buildSavePayload = () => {
        if (!form) {
            return null;
        }
        syncEditorModeInput();
        if (currentMode === 'visual') {
            const compiled = syncVisualToCode();
            if (compiled) {
                textarea.value = compiled;
            }
        } else {
            textarea.value = getEditorContent();
            if (pageStructureInput && (!visualCanvas || !visualCanvas.children.length)) {
                pageStructureInput.value = '[]';
            }
        }

        const formData = new FormData(form);
        formData.set('content', textarea.value || '');
        if (pageStructureInput) {
            formData.set('page_structure_json', pageStructureInput.value || '[]');
        }
        return formData;
    };

    const saveLandingPage = async ({ reason = 'auto', force = false } = {}) => {
        if (saveInProgress) {
            queuedSaveReason = reason;
            return;
        }
        if (!hasPendingChanges) {
            setSaveStatus('saved', 'All changes saved');
            if (force) {
                flashSaveButtonSuccess();
            }
            return;
        }

        window.clearTimeout(autoSaveTimerId);
        autoSaveTimerId = null;

        const filenameValue = filenameInput?.value?.trim();
        if (!filenameValue) {
            setSaveStatus('error', 'Enter a file name to save');
            showSaveFeedbackMessage('error', 'Enter a file name before saving.');
            flagFilenameError(true);
            return;
        }
        flagFilenameError(false);

        const formData = buildSavePayload();
        if (!formData) {
            return;
        }

        saveInProgress = true;
        setSaveStatus('saving', 'Saving...');
        setSaveButtonBusy(true);

        try {
            const response = await fetch('ajax_save_landing_page.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Unable to save changes.');
            }
            hasPendingChanges = false;
            lastSavedAt = payload.saved_at || new Date().toISOString();
            setSaveStatus('saved', 'All changes saved');
            if (reason === 'manual') {
                flashSaveButtonSuccess();
            }
            if (payload.structure_warning) {
                showSaveFeedbackMessage('warning', payload.structure_warning);
            } else {
                showSaveFeedbackMessage(null, null);
            }
            if (payload.filename) {
                updatePageTitleAfterSave(payload.filename);
                updateUrlAfterSave(payload.filename);
                lockFilenameInput();
                currentPageMode = 'edit';
            }
        } catch (error) {
            console.error('Save failed:', error);
            hasPendingChanges = true;
            setSaveStatus('error', error.message || 'Save failed.');
            showSaveFeedbackMessage('error', error.message || 'Save failed. Please try again.');
        } finally {
            saveInProgress = false;
            setSaveButtonBusy(false);
            if (queuedSaveReason) {
                const pendingReason = queuedSaveReason;
                queuedSaveReason = null;
                saveLandingPage({ reason: pendingReason });
            }
        }
    };

    const createSectionBlock = (sectionHtml, options = {}) => {
        const { showPlaceholder = false, sectionId = null, visibility = 'visible', label = '' } = options;
        const block = document.createElement('article');
        block.className = 'section-block relative border border-gray-200 rounded-xl bg-white shadow-sm hover:shadow transition overflow-hidden';

        const normalizedId = sectionId || generateSectionId();
        block.dataset.sectionId = normalizedId;
        block.dataset.visibilityStatus = visibility || 'visible';

        const rawHtml = typeof sectionHtml === 'string' ? sectionHtml.trim() : '';
        const treatAsPlaceholder = showPlaceholder || rawHtml === '';
        block.dataset.isPlaceholder = treatAsPlaceholder ? 'true' : 'false';

        const header = document.createElement('div');
        header.className = 'section-block-toolbar flex flex-wrap items-center justify-between gap-4 px-4 py-2 bg-gray-50 border-b';

        const labelGroup = document.createElement('div');
        labelGroup.className = 'flex items-center gap-2 flex-1 min-w-0';

        const labelIcon = document.createElement('i');
        labelIcon.className = 'fa-solid fa-tag text-xs text-indigo-500';

        const labelInput = document.createElement('div');
        labelInput.className = 'section-label-input flex-1 text-sm font-semibold text-gray-800 px-2 py-1 rounded border border-transparent bg-white/70 hover:border-indigo-200 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 outline-none cursor-text';
        labelInput.setAttribute('contenteditable', 'true');
        labelInput.setAttribute('spellcheck', 'false');

        labelGroup.append(labelIcon, labelInput);

        const controls = document.createElement('div');
        controls.className = 'flex items-center gap-2 text-xs font-semibold';

        const dragHandle = document.createElement('span');
        dragHandle.className = 'drag-handle cursor-move select-none text-gray-500 px-2 py-1 border border-dashed border-gray-300 rounded bg-white';
        dragHandle.textContent = 'Drag';

        const visibilityBtn = document.createElement('button');
        visibilityBtn.type = 'button';
        visibilityBtn.className = 'toggle-visibility px-3 py-1 rounded text-amber-700 bg-amber-100 hover:bg-amber-200 focus:ring-2 focus:ring-amber-500';
        visibilityBtn.setAttribute('title', 'Hide section');
        visibilityBtn.setAttribute('aria-pressed', 'false');
        visibilityBtn.innerHTML = '<i class="fa-solid fa-eye-slash"></i>';

        const editBtn = document.createElement('button');
        editBtn.type = 'button';
        editBtn.className = 'edit-section px-3 py-1 rounded text-indigo-700 bg-indigo-100 hover:bg-indigo-200 focus:ring-2 focus:ring-indigo-500';
        editBtn.textContent = 'Edit Code';

        const deleteBtn = document.createElement('button');
        deleteBtn.type = 'button';
        deleteBtn.className = 'delete-section px-3 py-1 rounded text-red-600 bg-red-50 hover:bg-red-100 focus:ring-2 focus:ring-red-500';
        deleteBtn.textContent = 'Delete';

        controls.append(dragHandle, visibilityBtn, editBtn, deleteBtn);
        header.append(labelGroup, controls);

        const content = document.createElement('div');
        content.className = 'section-block-content p-4';
        content.innerHTML = treatAsPlaceholder ? SECTION_PLACEHOLDER_HTML : rawHtml;

        deleteBtn.addEventListener('click', () => openDeleteModal(block));

        editBtn.addEventListener('click', () => openSectionEditor(block));
        visibilityBtn.addEventListener('click', () => {
            toggleBlockVisibility(block);
            handleVisualMutation();
        });

        labelInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                labelInput.blur();
            }
        });
        labelInput.addEventListener('blur', () => {
            let newLabel = labelInput.textContent.trim();
            if (newLabel === '') {
                newLabel = block.dataset.label || nextSectionLabel();
            }
            block.dataset.label = newLabel;
            labelInput.textContent = newLabel;
            handleVisualMutation();
        });

        const resolvedLabel = (typeof label === 'string' && label.trim() !== '') ? label.trim() : nextSectionLabel();
        block.dataset.label = resolvedLabel;
        labelInput.textContent = resolvedLabel;

        const hiddenBadge = document.createElement('span');
        hiddenBadge.className = 'section-hidden-badge hidden absolute top-3 right-3 text-xs font-semibold uppercase tracking-wide bg-amber-500 text-white px-2 py-1 rounded-full shadow';
        hiddenBadge.textContent = 'Hidden';

        block.appendChild(header);
        block.appendChild(content);
        block.appendChild(hiddenBadge);
        setBlockVisibility(block, block.dataset.visibilityStatus);

        return block;
    };

    const addSectionHtml = (sectionHtml, options = {}) => {
        if (!visualCanvas) {
            return null;
        }
        const sectionBlock = createSectionBlock(sectionHtml, options);
        visualCanvas.appendChild(sectionBlock);
        updateVisualEmptyState();
        if (!options.skipScroll) {
            sectionBlock.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return sectionBlock;
    };

    const renderCanvasFromJSON = (structure) => {
        if (!Array.isArray(structure) || structure.length === 0) {
            if (visualCanvas) {
                visualCanvas.innerHTML = '';
                updateVisualEmptyState();
                serializeCanvasToJSON();
                syncLabelCounterWithCanvas();
            }
            return;
        }
        visualCanvas.innerHTML = '';
        structure.forEach((entry) => {
            const html = (entry && typeof entry.html_code === 'string') ? entry.html_code : '';
            addSectionHtml(html, {
                sectionId: (entry && (entry.id || entry.section_id)) || null,
                visibility: (entry && (entry.visibility_status || entry.status)) || 'visible',
                label: (entry && typeof entry.label === 'string') ? entry.label : '',
                showPlaceholder: html.trim() === '',
                skipScroll: true,
            });
        });
        updateVisualEmptyState();
        serializeCanvasToJSON();
        syncLabelCounterWithCanvas();
    };

    const renderCanvasFromCode = (htmlString) => {
        if (!visualCanvas || typeof htmlString !== 'string' || !htmlString.trim()) {
            return false;
        }
        SECTION_MARKER_REGEX.lastIndex = 0;
        const matches = [...htmlString.matchAll(SECTION_MARKER_REGEX)];
        if (!matches.length) {
            return false;
        }
        visualCanvas.innerHTML = '';
        matches.forEach((match) => {
            const snippet = (match[1] ?? '').trim();
            addSectionHtml(snippet, {
                showPlaceholder: snippet === '',
                skipScroll: true,
            });
        });
        updateVisualEmptyState();
        serializeCanvasToJSON();
        syncLabelCounterWithCanvas();
        return true;
    };

    const openSectionLibraryModal = () => {
        if (!sectionLibraryModal) {
            return;
        }
        if (sectionLibraryFrame && (!sectionLibraryFrame.src || sectionLibraryFrame.src === 'about:blank')) {
            sectionLibraryFrame.src = 'section_library.php';
        }
        sectionLibraryModal.classList.remove('hidden');
        sectionLibraryModal.classList.add('flex');
    };

    const closeSectionLibraryModal = () => {
        if (!sectionLibraryModal) {
            return;
        }
        sectionLibraryModal.classList.add('hidden');
        sectionLibraryModal.classList.remove('flex');
    };

    window.closeSectionLibraryModal = closeSectionLibraryModal;

    window.addSectionToCanvas = (sectionHtml) => {
        const block = addSectionHtml(sectionHtml ?? '', { showPlaceholder: !sectionHtml });
        closeSectionLibraryModal();
        if (currentMode !== 'visual') {
            setEditorMode('visual', { skipConfirm: true });
        }
        handleVisualMutation();
        block?.querySelector('.section-label-input')?.focus();
    };

    const ensureSectionEditorInstance = () => {
        if (!sectionEditorContainer) {
            return null;
        }
        if (typeof monaco === 'undefined') {
            alert('Code editor is still loading. Please try again in a moment.');
            return null;
        }
        if (!sectionModalEditor) {
            sectionModalEditor = monaco.editor.create(sectionEditorContainer, {
                value: '',
                language: 'html',
                theme: 'vs-dark',
                automaticLayout: true,
                fontSize: 14,
                minimap: { enabled: false },
                scrollBeyondLastLine: false,
            });
        }
        return sectionModalEditor;
    };

    const openSectionEditor = (sectionBlock) => {
        if (!sectionBlock) {
            return;
        }
        const editorInstance = ensureSectionEditorInstance();
        if (!editorInstance) {
            return;
        }

        activeSectionBlock = sectionBlock;
        const contentEl = sectionBlock.querySelector('.section-block-content');
        const isPlaceholder = sectionBlock.dataset.isPlaceholder === 'true';
        const existingHtml = contentEl?.innerHTML?.trim() || '';
        const startingValue = isPlaceholder ? DEFAULT_SECTION_HTML : (existingHtml || DEFAULT_SECTION_HTML);

        editorInstance.setValue(startingValue);
        sectionEditorModal?.classList.remove('hidden');
        sectionEditorModal?.classList.add('flex');
        setTimeout(() => editorInstance.layout(), 50);
    };

    const closeSectionEditor = () => {
        sectionEditorModal?.classList.add('hidden');
        sectionEditorModal?.classList.remove('flex');
        activeSectionBlock = null;
        sectionModalEditor?.setValue('');
    };

    const saveSectionEditorChanges = () => {
        if (!activeSectionBlock || !sectionModalEditor) {
            closeSectionEditor();
            return;
        }
        const contentEl = activeSectionBlock.querySelector('.section-block-content');
        if (!contentEl) {
            closeSectionEditor();
            return;
        }
        const newMarkup = sectionModalEditor.getValue();
        const trimmedMarkup = (newMarkup || '').trim();
        contentEl.innerHTML = trimmedMarkup || DEFAULT_SECTION_HTML;
        activeSectionBlock.dataset.isPlaceholder = trimmedMarkup === '' ? 'true' : 'false';
        handleVisualMutation();
        closeSectionEditor();
    };

    const initSortable = () => {
        if (typeof Sortable === 'undefined' || !visualCanvas) {
            console.warn('SortableJS failed to load or canvas missing.');
            return;
        }
        Sortable.create(visualCanvas, {
            animation: 150,
            handle: '.drag-handle',
            ghostClass: 'bg-indigo-50',
            onSort: () => {
                handleVisualMutation();
            },
        });
    };

    const initMonaco = () => {
        if (typeof require !== 'function') {
            showFallbackNotice();
            return;
        }

        require.config({ paths: { 'vs': 'https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.43.0/min/vs' } });
        require(['vs/editor/editor.main'], () => {
            monacoEditor = monaco.editor.create(editorContainer, {
                value: textarea.value,
                language: 'php',
                theme: 'vs-dark',
                automaticLayout: true,
                fontSize: 15,
                minimap: { enabled: true },
                scrollBeyondLastLine: false,
            });

            editorContainer.classList.remove('hidden');
            textarea.classList.add('hidden');
            hideFallbackNotice();
            lastVisualHtml = monacoEditor.getValue();

            monacoEditor.onDidChangeModelContent(() => {
                if (suppressEditorChangeEvent) {
                    return;
                }
                if (currentMode === 'code') {
                    codeModeUnsyncedChanges = true;
                    markDirty('code');
                }
            });
        }, (error) => {
            console.error('Monaco editor failed to load', error);
            showFallbackNotice();
        });
    };

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const requestedMode = btn.dataset.editorMode;
            setEditorMode(requestedMode);
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        saveLandingPage({ reason: 'manual', force: true });
    });

    textarea.addEventListener('input', () => {
        if (!monacoEditor && currentMode === 'code') {
            codeModeUnsyncedChanges = true;
            markDirty('code');
        }
    });

    addSectionBtn?.addEventListener('click', openSectionLibraryModal);
    addNewSectionBtn?.addEventListener('click', () => {
        const block = addSectionHtml('', { showPlaceholder: true });
        if (currentMode !== 'visual') {
            setEditorMode('visual', { skipConfirm: true });
        }
        handleVisualMutation();
        block?.querySelector('.section-label-input')?.focus();
    });

    sectionLibraryModal?.querySelectorAll('[data-close-section-library]')?.forEach((btn) => {
        btn.addEventListener('click', closeSectionLibraryModal);
    });
    sectionLibraryModal?.addEventListener('click', (event) => {
        if (event.target === sectionLibraryModal) {
            closeSectionLibraryModal();
        }
    });

    sectionEditorModal?.querySelectorAll('[data-close-section-editor]')?.forEach((btn) => {
        btn.addEventListener('click', closeSectionEditor);
    });
    sectionEditorModal?.addEventListener('click', (event) => {
        if (event.target === sectionEditorModal) {
            closeSectionEditor();
        }
    });
    sectionEditorSaveBtn?.addEventListener('click', saveSectionEditorChanges);
    filenameInput?.addEventListener('input', () => {
        flagFilenameError(false);
        markDirty('filename');
    });

    confirmDeleteBtn?.addEventListener('click', () => {
        if (!pendingDeleteBlock) {
            closeDeleteModal();
            return;
        }
        if (activeSectionBlock === pendingDeleteBlock) {
            closeSectionEditor();
        }
        pendingDeleteBlock.remove();
        handleVisualMutation();
        closeDeleteModal();
    });
    cancelDeleteBtn?.addEventListener('click', closeDeleteModal);
    deleteModal?.addEventListener('click', (event) => {
        if (event.target === deleteModal) {
            closeDeleteModal();
        }
    });

    if (initialStructure.length > 0) {
        renderCanvasFromJSON(initialStructure);
        if (pageStructureInput) {
            pageStructureInput.value = JSON.stringify(initialStructure);
        }
    }

    updateModeButtons();
    updateVisualEmptyState();
    initSortable();
    initMonaco();

    if (currentPageMode === 'edit') {
        setSaveStatus('saved', 'All changes saved');
    } else {
        setSaveStatus('idle', 'Not saved yet');
    }
    showSaveFeedbackMessage(null, null);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
