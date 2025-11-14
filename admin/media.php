<?php declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

if (!function_exists('baby_katha_media_format_bytes')) {
    function baby_katha_media_format_bytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int)floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return sprintf('%.1f %s', $value, $units[$power]);
    }
}

if (!function_exists('baby_katha_media_public_url')) {
    function baby_katha_media_public_url(?string $relativePath, ?string $fallbackFilename = null): string
    {
        $path = trim((string)$relativePath);
        if ($path === '' && $fallbackFilename) {
            $path = 'storage/uploads/media/' . ltrim($fallbackFilename, '/');
        }

        if ($path === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', $path);
        if (preg_match('#^https?://#i', $normalized)) {
            return $normalized;
        }

        static $projectRootNormalized = null;
        if ($projectRootNormalized === null) {
            $projectRootNormalized = strtolower(str_replace('\\', '/', rtrim(LANDER_ROOT_PATH, '/')));
        }

        $lower = strtolower($normalized);
        if ($projectRootNormalized !== '' && strpos($lower, $projectRootNormalized) === 0) {
            $normalized = ltrim(substr($normalized, strlen($projectRootNormalized)), '/');
            $lower = strtolower($normalized);
        }

        $mediaPrefix = 'storage/uploads/media/';
        $mediaPrefixLower = strtolower($mediaPrefix);

        $pos = strpos($lower, $mediaPrefixLower);
        if ($pos !== false) {
            $normalized = substr($normalized, $pos);
        } elseif ($normalized !== '') {
            if (strpos($normalized, '/') === false) {
                $normalized = $mediaPrefix . $normalized;
            } else {
                $normalized = $mediaPrefix . ltrim($normalized, '/');
            }
        }

        $normalized = ltrim($normalized, '/');
        if ($normalized === '') {
            return '';
        }

        $segments = array_map(
            static fn(string $segment): string => rawurlencode($segment),
            array_filter(explode('/', $normalized), static fn(string $segment): bool => $segment !== '')
        );

        if (empty($segments)) {
            return '';
        }

        return rtrim(BASE_URL, '/') . '/' . implode('/', $segments);
    }
}

function baby_katha_media_human_time(?string $timestamp): string
{
    if (!$timestamp) {
        return 'just now';
    }
    try {
        $date = new DateTimeImmutable($timestamp);
    } catch (Throwable $e) {
        return $timestamp;
    }
    $now = new DateTimeImmutable('now');
    $diff = $now->getTimestamp() - $date->getTimestamp();

    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' minutes ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' hours ago';
    }

    return $date->format('M j, Y g:i A');
}

const BABY_KATHA_MEDIA_ALLOWED_TYPES = [
    'jpg'  => ['image/jpeg', 'image/pjpeg'],
    'jpeg' => ['image/jpeg', 'image/pjpeg'],
    'png'  => ['image/png'],
    'gif'  => ['image/gif'],
    'webp' => ['image/webp'],
    'mp4'  => ['video/mp4', 'video/x-m4v', 'application/mp4'],
    'webm' => ['video/webm'],
];

const BABY_KATHA_MEDIA_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
const BABY_KATHA_MEDIA_VIDEO_EXTENSIONS = ['mp4', 'webm'];

$pdo = baby_katha_db();
baby_katha_media_ensure_table($pdo);

$mediaDirectory = LANDER_ROOT_PATH . '/storage/uploads/media/';
if (!is_dir($mediaDirectory)) {
    mkdir($mediaDirectory, 0775, true);
}

$mediaDirectoryReal = realpath($mediaDirectory) ?: $mediaDirectory;

if (empty($_SESSION['media_csrf_token'])) {
    $_SESSION['media_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['media_csrf_token'];

$integrationMode = filter_var($_GET['integration'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
$ffmpegAvailable = baby_katha_media_detect_ffmpeg() !== null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_media_handle_post($pdo, $mediaDirectory, $mediaDirectoryReal, $csrfToken);
}

$searchQuery = baby_katha_array_string($_GET, 'q');
$mediaItems = baby_katha_media_fetch_items($pdo, $searchQuery);

$allowedExtensions = array_unique(array_keys(BABY_KATHA_MEDIA_ALLOWED_TYPES));
$allowedExtensionsLabel = implode(', ', array_map(static fn(string $ext): string => strtoupper($ext), $allowedExtensions));
$allowedAcceptAttribute = '.' . implode(',.', $allowedExtensions);
$mediaCount = count($mediaItems);

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .media-card[data-selected="true"] {
        border-color: #4f46e5;
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.15);
    }

    .media-card:hover {
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
    }

    .media-card .selection-indicator {
        transition: transform 0.2s ease, opacity 0.2s ease;
        opacity: 0;
        transform: scale(0.95);
    }

    .media-card[data-selected="true"] .selection-indicator,
    .media-card:hover .selection-indicator {
        opacity: 1;
        transform: scale(1);
    }
</style>
<main class="min-h-screen bg-slate-50 pb-16">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <header class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">Assets &amp; Automation</p>
                <h1 class="mt-2 text-3xl font-semibold text-slate-900">Media Library</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Optimized storage for images &amp; videos. Allowed types: <?= htmlspecialchars($allowedExtensionsLabel); ?>.
                </p>
            </div>
            <div class="flex flex-col gap-2 text-sm text-slate-500">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-700 shadow-sm">
                        <span class="h-2 w-2 rounded-full <?= $ffmpegAvailable ? 'bg-green-500' : 'bg-gray-300'; ?>"></span>
                        FFmpeg <?= $ffmpegAvailable ? 'compression active' : 'not detected'; ?>
                    </span>
                    <?php if ($integrationMode): ?>
                        <span class="inline-flex items-center gap-1 rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">
                            <i class="fa-solid fa-plug"></i>
                            Integration mode
                        </span>
                    <?php endif; ?>
                </div>
                <?php if ($searchQuery !== ''): ?>
                    <p class="text-xs text-slate-500">
                        Showing results for <span class="font-semibold text-slate-700">&ldquo;<?= htmlspecialchars($searchQuery); ?>&rdquo;</span>
                    </p>
                <?php endif; ?>
            </div>
        </header>

        <div id="media-alert" class="mb-6 hidden rounded-2xl border px-4 py-3 text-sm" role="status"></div>

        <div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <form id="media-search" method="get" class="flex w-full flex-col gap-3 lg:w-auto lg:flex-row lg:items-center">
                <input type="hidden" name="integration" value="<?= $integrationMode ? 'true' : 'false'; ?>">
                <label class="relative block w-full lg:w-80">
                    <span class="absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input
                        type="text"
                        name="q"
                        value="<?= htmlspecialchars($searchQuery); ?>"
                        placeholder="Search by filename"
                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        autocomplete="off"
                    >
                </label>
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    Apply
                </button>
                <?php if ($searchQuery !== ''): ?>
                    <a href="media.php<?= $integrationMode ? '?integration=true' : ''; ?>" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:border-slate-300">
                        Clear
                    </a>
                <?php endif; ?>
            </form>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="select-all" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:border-slate-300">
                    <i class="fa-regular fa-square-check"></i>
                    Select All
                </button>
                <button type="button" id="bulk-delete" class="inline-flex items-center gap-2 rounded-xl bg-red-50 px-4 py-2.5 text-sm font-semibold text-red-600 shadow-sm disabled:cursor-not-allowed disabled:opacity-50" disabled>
                    <i class="fa-regular fa-trash-can"></i>
                    Delete Selected
                </button>
                <?php if ($integrationMode): ?>
                    <button type="button" id="insert-selected" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm disabled:cursor-not-allowed disabled:opacity-50" disabled>
                        <i class="fa-solid fa-share-from-square"></i>
                        Select &amp; Insert
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(280px,1fr)]">
            <section class="space-y-6">
                <div id="media-drop-zone" class="relative rounded-3xl border-2 border-dashed border-slate-300 bg-white px-6 py-10 text-center shadow-sm transition hover:border-indigo-400">
                    <input type="file" id="media-file-input" class="sr-only" multiple accept="<?= htmlspecialchars($allowedAcceptAttribute); ?>">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <i class="fa-solid fa-cloud-arrow-up text-2xl"></i>
                    </div>
                    <p class="mt-4 text-lg font-semibold text-slate-900">
                        Drag &amp; drop files here or
                        <button type="button" data-upload-trigger class="text-indigo-600 underline-offset-2 hover:underline">browse</button>
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        Supports <?= htmlspecialchars($allowedExtensionsLabel); ?>. Each file is compressed automatically.
                    </p>
                </div>

                <div id="upload-queue" class="hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-6 py-4">
                        <p class="text-sm font-semibold text-slate-800">Upload Progress</p>
                        <p class="text-xs text-slate-500">Lossless compression runs in background.</p>
                    </div>
                    <div id="upload-queue-items" class="divide-y divide-slate-100"></div>
                </div>

                <div class="rounded-3xl bg-white shadow-lg ring-1 ring-slate-100">
                    <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">Library</h2>
                            <p class="text-xs text-slate-500"><?= $mediaCount; ?> file<?= $mediaCount === 1 ? '' : 's'; ?> available</p>
                        </div>
                        <button type="button" class="text-xs font-semibold uppercase tracking-wide text-indigo-600" id="refresh-media">
                            Refresh
                        </button>
                    </div>
                    <div class="p-5">
                        <div id="media-empty-state" class="<?= $mediaCount === 0 ? '' : 'hidden'; ?> rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center">
                            <p class="text-base font-semibold text-slate-700">No media yet</p>
                            <p class="mt-1 text-sm text-slate-500">Upload images or videos to see them here.</p>
                        </div>
                        <div id="media-grid" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            <?php foreach ($mediaItems as $item):
                                $isImage = in_array($item['extension'], BABY_KATHA_MEDIA_IMAGE_EXTENSIONS, true) && str_starts_with($item['filetype'], 'image/');
                                $isVideo = in_array($item['extension'], BABY_KATHA_MEDIA_VIDEO_EXTENSIONS, true) || str_starts_with($item['filetype'], 'video/');
                                $dataset = htmlspecialchars(json_encode([
                                    'id' => (int)$item['id'],
                                    'filename' => $item['filename'],
                                    'url' => $item['url'],
                                    'filetype' => $item['filetype'],
                                    'filesize_label' => $item['filesize_label'],
                                    'filesize_kb' => (int)$item['filesize_kb'],
                                    'dimensions' => $item['dimensions'],
                                    'created_at_human' => $item['created_at_human'],
                                    'extension' => $item['extension'],
                                ], JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
                                ?>
                                <article class="media-card group flex flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition" data-selected="false" data-id="<?= (int)$item['id']; ?>" data-media="<?= $dataset; ?>">
                                    <div class="relative aspect-video w-full overflow-hidden bg-slate-100">
                                        <?php if ($isImage): ?>
                                            <img src="<?= htmlspecialchars($item['url']); ?>"
                                                 alt="<?= htmlspecialchars($item['filename']); ?>"
                                                 loading="lazy"
                                                 class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                                        <?php else: ?>
                                            <div class="flex h-full w-full flex-col items-center justify-center gap-2 text-slate-500">
                                                <i class="fa-solid fa-video text-3xl"></i>
                                                <span class="text-xs font-semibold uppercase tracking-wide">Video</span>
                                            </div>
                                        <?php endif; ?>
                                        <div data-select-toggle class="selection-indicator absolute right-2 top-2 rounded-full bg-white/90 p-2 text-slate-500 shadow">
                                            <i class="fa-regular fa-circle"></i>
                                        </div>
                                    </div>
                                    <div class="flex flex-1 flex-col gap-2 px-4 py-3">
                                        <div class="flex items-center justify-between text-xs text-slate-500">
                                            <span class="inline-flex items-center gap-1 font-medium">
                                                <i class="fa-regular <?= $isImage ? 'fa-image text-indigo-500' : 'fa-circle-play text-rose-500'; ?>"></i>
                                                <?= $isImage ? 'Image' : ($isVideo ? 'Video' : 'File'); ?>
                                            </span>
                                            <span><?= htmlspecialchars($item['filesize_label']); ?></span>
                                        </div>
                                        <p class="line-clamp-2 text-sm font-semibold text-slate-900" data-filename-label title="<?= htmlspecialchars($item['filename']); ?>">
                                            <?= htmlspecialchars($item['filename']); ?>
                                        </p>
                                        <p class="text-xs text-slate-400">Uploaded <?= htmlspecialchars($item['created_at_human']); ?></p>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <aside id="detail-panel" class="<?= $integrationMode ? 'hidden lg:block lg:opacity-50' : ''; ?> sticky top-24 h-fit rounded-3xl border border-slate-100 bg-white shadow-lg ring-1 ring-slate-100">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="text-lg font-semibold text-slate-900">File Details</h2>
                    <p class="text-xs text-slate-500">Preview, copy URL, or remove assets.</p>
                </div>
                <div id="detail-body" class="px-5 py-6 text-sm text-slate-500">
                    <p>Select a media card to view metadata.</p>
                </div>
            </aside>
        </div>
    </div>
</main>
<script>
(() => {
    const csrfToken = <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES); ?>;
    const integrationMode = <?= $integrationMode ? 'true' : 'false'; ?>;
    const mediaGrid = document.getElementById('media-grid');
    const mediaEmptyState = document.getElementById('media-empty-state');
    const detailPanel = document.getElementById('detail-panel');
    const detailBody = document.getElementById('detail-body');
    const alertBox = document.getElementById('media-alert');
    const bulkDeleteBtn = document.getElementById('bulk-delete');
    const insertSelectedBtn = document.getElementById('insert-selected');
    const selectAllBtn = document.getElementById('select-all');
    const refreshBtn = document.getElementById('refresh-media');
    const fileInput = document.getElementById('media-file-input');
    const dropZone = document.getElementById('media-drop-zone');
    const uploadQueue = document.getElementById('upload-queue');
    const uploadQueueItems = document.getElementById('upload-queue-items');
    const allowedExtensions = <?= json_encode($allowedExtensions, JSON_UNESCAPED_SLASHES); ?>;
    const selectedIds = new Set();
    let activeCardId = null;
    let activeCardMeta = null;

    const getCardById = id => mediaGrid?.querySelector(`.media-card[data-id="${id}"]`) || null;

    function showAlert(type, message) {
        if (!alertBox) return;
        const palette = {
            success: ['border-green-200 bg-green-50 text-green-800'],
            error: ['border-red-200 bg-red-50 text-red-800'],
            info: ['border-slate-200 bg-white text-slate-700'],
        };
        const styles = palette[type] || palette.info;
        alertBox.className = `mb-6 rounded-2xl border px-4 py-3 text-sm ${styles}`;
        alertBox.textContent = message;
        alertBox.classList.remove('hidden');
    }

    function clearAlert() {
        alertBox?.classList.add('hidden');
        alertBox.textContent = '';
    }

    function getCardMeta(card) {
        try {
            return JSON.parse(card.dataset.media || '{}');
        } catch (error) {
            return null;
        }
    }

    function updateSelectionUi() {
        const count = selectedIds.size;
        if (bulkDeleteBtn) {
            bulkDeleteBtn.disabled = count === 0;
            bulkDeleteBtn.textContent = count ? `Delete Selected (${count})` : 'Delete Selected';
        }
        if (insertSelectedBtn) {
            insertSelectedBtn.disabled = count === 0;
            insertSelectedBtn.textContent = count ? `Select & Insert (${count})` : 'Select & Insert';
        }
        if (selectAllBtn) {
            const totalCards = mediaGrid.querySelectorAll('.media-card').length;
            const allSelected = totalCards > 0 && count === totalCards;
            selectAllBtn.textContent = allSelected ? 'Clear Selection' : 'Select All';
        }
    }

    function toggleCardSelection(card, forceState = null) {
        const meta = getCardMeta(card);
        if (!meta) return;
        const nextState = forceState !== null ? forceState : card.dataset.selected !== 'true';
        card.dataset.selected = nextState ? 'true' : 'false';
        if (nextState) {
            selectedIds.add(meta.id);
        } else {
            selectedIds.delete(meta.id);
        }
        updateSelectionUi();
    }

    function clearSelection() {
        selectedIds.clear();
        mediaGrid.querySelectorAll('.media-card').forEach(card => {
            card.dataset.selected = 'false';
        });
        updateSelectionUi();
    }

    function setDetail(meta) {
        if (!detailBody) return;
        activeCardId = meta.id;
        activeCardMeta = { ...meta };
        const isImage = meta.filetype?.startsWith('image/') || ['jpg','jpeg','png','gif','webp'].includes((meta.extension || '').toLowerCase());
        const preview = isImage
            ? `<img src="${meta.url}" alt="${meta.filename}" class="w-full rounded-2xl border border-slate-100 object-cover" loading="lazy">`
            : `<div class="flex aspect-video w-full items-center justify-center rounded-2xl border border-dashed border-slate-200 text-slate-500"><i class="fa-solid fa-video text-3xl"></i></div>`;
        detailBody.innerHTML = `
            <div class="space-y-4">
                ${preview}
                <div class="rounded-2xl bg-slate-50 p-4 text-sm">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-slate-500">Filename</label>
                        <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input type="text" data-filename-input value="${meta.filename}" class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                            <button type="button" data-save-filename class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm">Save Name</button>
                        </div>
                        <p class="mt-1 text-xs text-slate-400">Keep the .${(meta.extension || '').toUpperCase()} extension.</p>
                    </div>
                    <dl class="mt-3 space-y-2 text-slate-500">
                        <div class="flex justify-between"><dt>Type</dt><dd>${meta.filetype || '—'}</dd></div>
                        <div class="flex justify-between"><dt>Size</dt><dd>${meta.filesize_label}</dd></div>
                        <div class="flex justify-between"><dt>Dimensions</dt><dd>${meta.dimensions || '—'}</dd></div>
                        <div class="flex justify-between"><dt>Uploaded</dt><dd>${meta.created_at_human}</dd></div>
                    </dl>
                </div>
                <div class="flex flex-col gap-3">
                    <div class="flex items-center gap-2">
                        <input type="text" readonly data-url-input value="${meta.url}" class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
                        <button type="button" data-copy-url class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Copy</button>
                    </div>
                    <button type="button" data-delete-single class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white">
                        <i class="fa-regular fa-trash-can"></i>
                        Delete file
                    </button>
                </div>
            </div>
        `;
    }

    function clearDetail() {
        if (!detailBody) return;
        activeCardId = null;
        activeCardMeta = null;
        detailBody.innerHTML = '<p class="text-sm text-slate-500">Select a media card to view metadata.</p>';
    }

    function removeCardsByIds(ids) {
        ids.forEach(id => {
            const card = getCardById(id);
            if (card) {
                card.remove();
            }
            if (selectedIds.has(id)) {
                selectedIds.delete(id);
            }
            if (activeCardId === id) {
                clearDetail();
            }
        });
        if (!mediaGrid.querySelector('.media-card')) {
            mediaEmptyState?.classList.remove('hidden');
        }
        updateSelectionUi();
    }

    async function requestDeletion(ids) {
        if (ids.length === 0) return;
        bulkDeleteBtn?.setAttribute('disabled', 'true');
        bulkDeleteBtn?.classList.add('opacity-70');
        try {
            const response = await fetch('media.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({ action: 'delete', ids })
            });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload || payload.status !== 'ok') {
                throw new Error(payload?.message || 'Unable to delete selected files.');
            }
            removeCardsByIds(payload.removed || []);
            showAlert('success', payload.message || 'Files removed successfully.');
        } catch (error) {
            showAlert('error', error.message);
        } finally {
            bulkDeleteBtn?.classList.remove('opacity-70');
            bulkDeleteBtn?.removeAttribute('disabled');
        }
    }

    async function sendSelectionToParent(meta) {
        if (!integrationMode) return;
        let handled = false;
        const payload = {
            id: meta.id,
            url: meta.url,
            filename: meta.filename,
            filetype: meta.filetype,
            dimensions: meta.dimensions,
            filesize: meta.filesize_label,
        };
        const candidates = [];
        if (window.opener) candidates.push(window.opener);
        if (window.parent && window.parent !== window) candidates.push(window.parent);
        for (const target of candidates) {
            if (!target) continue;
            try {
                if (typeof target.handleMediaSelection === 'function') {
                    target.handleMediaSelection(payload);
                    handled = true;
                    break;
                }
                if (target.mediaLibrary && typeof target.mediaLibrary.onSelect === 'function') {
                    target.mediaLibrary.onSelect(payload);
                    handled = true;
                    break;
                }
            } catch (error) {
                // Ignore cross-origin errors
            }
        }
        if (handled) {
            window.close();
        } else {
            showAlert('info', 'No integration callback detected. Copy the media URL manually.');
        }
    }

    async function handleFilenameSave() {
        if (!detailBody || !activeCardId) {
            return;
        }
        const input = detailBody.querySelector('[data-filename-input]');
        if (!input) {
            return;
        }
        const proposed = input.value.trim();
        if (!proposed) {
            showAlert('error', 'Filename cannot be empty.');
            return;
        }
        const button = detailBody.querySelector('[data-save-filename]');
        const originalLabel = button?.textContent;
        if (button) {
            button.disabled = true;
            button.textContent = 'Saving...';
        }
        try {
            const response = await fetch('media.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify({
                    action: 'rename_file',
                    file_id: activeCardId,
                    new_filename: proposed,
                }),
            });
            const payload = await response.json().catch(() => null);
            if (!response.ok || !payload || payload.status !== 'ok' || !payload.item) {
                throw new Error(payload?.message || 'Unable to rename file.');
            }
            const updatedMeta = payload.item;
            activeCardMeta = updatedMeta;
            const card = getCardById(updatedMeta.id);
            if (card) {
                card.dataset.media = JSON.stringify(updatedMeta);
                const nameEl = card.querySelector('[data-filename-label]');
                if (nameEl) {
                    nameEl.textContent = updatedMeta.filename;
                    nameEl.setAttribute('title', updatedMeta.filename);
                }
                const previewImage = card.querySelector('img');
                if (previewImage && updatedMeta.url) {
                    previewImage.src = `${updatedMeta.url}?v=${Date.now()}`;
                    previewImage.alt = updatedMeta.filename;
                }
            }
            setDetail(updatedMeta);
            showAlert('success', payload.message || 'Filename updated successfully.');
        } catch (error) {
            showAlert('error', error.message);
        } finally {
            if (button) {
                button.disabled = false;
                button.textContent = originalLabel || 'Save Name';
            }
        }
    }

    function buildCardTemplate(item) {
        const isImage = item.filetype?.startsWith('image/') || ['jpg','jpeg','png','gif','webp'].includes((item.extension || '').toLowerCase());
        const isVideo = item.filetype?.startsWith('video/') || ['mp4','webm'].includes((item.extension || '').toLowerCase());
        const dataset = JSON.stringify(item).replace(/"/g, '&quot;');
        return `
            <article class="media-card group flex flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition" data-selected="false" data-id="${item.id}" data-media="${dataset}">
                <div class="relative aspect-video w-full overflow-hidden bg-slate-100">
                    ${isImage ? `<img src="${item.url}" alt="${item.filename}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">` : `<div class=\"flex h-full w-full flex-col items-center justify-center gap-2 text-slate-500\"><i class=\"fa-solid fa-video text-3xl\"></i><span class=\"text-xs font-semibold uppercase tracking-wide\">Video</span></div>`}
                    <div data-select-toggle class="selection-indicator absolute right-2 top-2 rounded-full bg-white/90 p-2 text-slate-500 shadow">
                        <i class="fa-regular fa-circle"></i>
                    </div>
                </div>
                <div class="flex flex-1 flex-col gap-2 px-4 py-3">
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1 font-medium">
                            <i class="fa-regular ${isImage ? 'fa-image text-indigo-500' : 'fa-circle-play text-rose-500'}"></i>
                            ${isImage ? 'Image' : (isVideo ? 'Video' : 'File')}
                        </span>
                        <span>${item.filesize_label}</span>
                    </div>
                    <p class="line-clamp-2 text-sm font-semibold text-slate-900" data-filename-label title="${item.filename}">${item.filename}</p>
                    <p class="text-xs text-slate-400">Uploaded ${item.created_at_human}</p>
                </div>
            </article>
        `;
    }

    function prependMediaCard(item) {
        mediaEmptyState?.classList.add('hidden');
        const template = document.createElement('template');
        template.innerHTML = buildCardTemplate(item).trim();
        const card = template.content.firstElementChild;
        mediaGrid.prepend(card);
        updateSelectionUi();
    }

    function createQueueItem(file) {
        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-center justify-between gap-4 px-6 py-4';
        wrapper.innerHTML = `
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-slate-800">${file.name}</p>
                <p class="text-xs text-slate-500">Preparing...</p>
            </div>
            <div class="w-32">
                <div class="h-2 rounded-full bg-slate-100">
                    <div class="progress h-2 rounded-full bg-indigo-500" style="width: 4%"></div>
                </div>
            </div>
        `;
        const statusEl = wrapper.querySelector('p.text-xs');
        const progressBar = wrapper.querySelector('.progress');
        return {
            element: wrapper,
            update(progress) {
                const percent = Math.min(100, Math.max(4, Math.round(progress * 100)));
                progressBar.style.width = percent + '%';
                statusEl.textContent = `Uploading ${percent}%`;
            },
            complete(message) {
                progressBar.style.width = '100%';
                progressBar.classList.remove('bg-indigo-500');
                progressBar.classList.add('bg-green-500');
                statusEl.textContent = message || 'Upload complete';
                setTimeout(() => wrapper.remove(), 2500);
            },
            error(message) {
                progressBar.classList.remove('bg-indigo-500');
                progressBar.classList.add('bg-red-500');
                statusEl.textContent = message;
                setTimeout(() => wrapper.remove(), 4000);
            }
        };
    }

    async function uploadSingleFile(file) {
        const extension = file.name.split('.').pop()?.toLowerCase() || '';
        if (!allowedExtensions.includes(extension)) {
            showAlert('error', `${file.name} is not an allowed file type.`);
            return;
        }
        uploadQueue.classList.remove('hidden');
        const queueItem = createQueueItem(file);
        uploadQueueItems.prepend(queueItem.element);

        const formData = new FormData();
        formData.append('action', 'upload');
        formData.append('csrf_token', csrfToken);
        formData.append('media_files[]', file);

        try {
            const payload = await new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'media.php', true);
                xhr.responseType = 'json';
                xhr.withCredentials = true;
                xhr.upload.addEventListener('progress', event => {
                    if (event.lengthComputable && event.total > 0) {
                        queueItem.update(event.loaded / event.total);
                    }
                });
                xhr.onerror = () => reject(new Error('Network error while uploading file.'));
                xhr.onload = () => {
                    const response = xhr.response ?? safeJsonParse(xhr.responseText);
                    if (xhr.status >= 200 && xhr.status < 300 && response?.status === 'ok') {
                        resolve(response);
                    } else {
                        reject(new Error(response?.errors?.[0] || response?.message || 'Upload failed.'));
                    }
                };
                xhr.send(formData);
            });
            (payload.items || []).forEach(item => prependMediaCard(item));
            queueItem.complete('Optimized');
            showAlert('success', `${file.name} uploaded successfully.`);
        } catch (error) {
            queueItem.error(error.message);
            showAlert('error', error.message);
        }
    }

    function safeJsonParse(value) {
        try {
            return value ? JSON.parse(value) : null;
        } catch (error) {
            return null;
        }
    }

    async function handleFiles(fileList) {
        if (!fileList || fileList.length === 0) {
            return;
        }
        clearAlert();
        const files = Array.from(fileList);
        for (const file of files) {
            // eslint-disable-next-line no-await-in-loop
            await uploadSingleFile(file);
        }
        fileInput.value = '';
    }

    mediaGrid?.addEventListener('click', event => {
        const card = event.target.closest('.media-card');
        if (!card) return;
        const meta = getCardMeta(card);
        if (!meta) return;
        if (event.target.closest('[data-select-toggle]')) {
            event.preventDefault();
            toggleCardSelection(card);
            return;
        }
        if (integrationMode) {
            sendSelectionToParent(meta);
            return;
        }
        setDetail(meta);
    });

    selectAllBtn?.addEventListener('click', () => {
        const cards = mediaGrid.querySelectorAll('.media-card');
        const allSelected = Array.from(cards).every(card => card.dataset.selected === 'true');
        if (allSelected) {
            clearSelection();
            return;
        }
        cards.forEach(card => toggleCardSelection(card, true));
    });

    bulkDeleteBtn?.addEventListener('click', () => {
        const ids = Array.from(selectedIds);
        if (!ids.length) return;
        if (!confirm(`Delete ${ids.length} selected ${ids.length === 1 ? 'file' : 'files'}? This cannot be undone.`)) {
            return;
        }
        requestDeletion(ids);
    });

    insertSelectedBtn?.addEventListener('click', () => {
        const id = selectedIds.values().next().value;
        if (!id) return;
        const card = getCardById(id);
        const meta = card ? getCardMeta(card) : null;
        if (meta) {
            sendSelectionToParent(meta);
        }
    });

    detailBody?.addEventListener('click', event => {
        if (event.target.closest('[data-copy-url]')) {
            const input = detailBody.querySelector('[data-url-input]');
            input?.select();
            document.execCommand('copy');
            showAlert('success', 'Media URL copied to clipboard.');
            return;
        }
        if (event.target.closest('[data-save-filename]')) {
            handleFilenameSave();
            return;
        }
        if (event.target.closest('[data-delete-single]')) {
            if (!activeCardId) return;
            if (!confirm('Delete this file permanently?')) {
                return;
            }
            requestDeletion([activeCardId]);
        }
    });

    detailBody?.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('[data-filename-input]')) {
            event.preventDefault();
            handleFilenameSave();
        }
    });

    dropZone?.addEventListener('dragover', event => {
        event.preventDefault();
        dropZone.classList.add('border-indigo-400', 'bg-indigo-50/40');
    });

    ['dragleave', 'dragend'].forEach(eventName => {
        dropZone?.addEventListener(eventName, () => {
            dropZone.classList.remove('border-indigo-400', 'bg-indigo-50/40');
        });
    });

    dropZone?.addEventListener('drop', event => {
        event.preventDefault();
        dropZone.classList.remove('border-indigo-400', 'bg-indigo-50/40');
        handleFiles(event.dataTransfer?.files);
    });

    dropZone?.addEventListener('click', event => {
        if (event.target.closest('[data-upload-trigger]')) {
            fileInput.click();
            return;
        }
        if (event.target === dropZone) {
            fileInput.click();
        }
    });

    fileInput?.addEventListener('change', () => handleFiles(fileInput.files));

    refreshBtn?.addEventListener('click', () => window.location.reload());
})();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php

function baby_katha_media_handle_post(PDO $pdo, string $mediaDirectory, string $mediaDirectoryReal, string $csrfToken): void
{
    $payload = $_POST;
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if ($payload === [] && stripos($contentType, 'application/json') === 0) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $payload = $decoded;
        }
    }

    $action = baby_katha_array_string($payload, 'action');
    if ($action === '') {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Missing action.',
        ], 400);
    }

    $requestToken = baby_katha_array_string($payload, 'csrf_token');
    if ($requestToken === '' && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $requestToken = (string)$_SERVER['HTTP_X_CSRF_TOKEN'];
    }

    if ($requestToken === '' || !hash_equals($csrfToken, $requestToken)) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Invalid or expired session token.',
        ], 419);
    }

    switch ($action) {
        case 'upload':
            baby_katha_media_handle_upload($pdo, $mediaDirectory);
            break;
        case 'delete':
            baby_katha_media_handle_delete($pdo, $mediaDirectoryReal, $payload);
            break;
        case 'rename_file':
            baby_katha_media_handle_rename($pdo, $mediaDirectoryReal, $payload);
            break;
        default:
            baby_katha_json_response([
                'status' => 'error',
                'message' => 'Unsupported action.',
            ], 400);
    }
}

function baby_katha_media_handle_upload(PDO $pdo, string $mediaDirectory): void
{
    $files = $_FILES['media_files'] ?? null;
    if (!$files || !isset($files['name']) || !is_array($files['name'])) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'No files received for upload.',
        ], 422);
    }

    $total = count($files['name']);
    $items = [];
    $errors = [];
    for ($i = 0; $i < $total; $i++) {
        $fileInfo = [
            'name' => (string)($files['name'][$i] ?? ''),
            'type' => (string)($files['type'][$i] ?? ''),
            'tmp_name' => (string)($files['tmp_name'][$i] ?? ''),
            'error' => (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int)($files['size'][$i] ?? 0),
        ];

        $result = baby_katha_media_process_upload($pdo, $fileInfo, $mediaDirectory);

        if ($result['ok'] ?? false) {
            $items[] = $result['item'];
        } else {
            $errors[] = $result['message'] ?? 'Upload failed.';
        }
    }

    $status = $items !== [] ? 'ok' : 'error';
    $httpStatus = $status === 'ok' ? 200 : 422;

    baby_katha_json_response([
        'status' => $status,
        'items' => $items,
        'errors' => $errors,
        'message' => $items !== [] ? 'Upload complete.' : ($errors[0] ?? 'Upload failed.'),
    ], $httpStatus);
}

function baby_katha_media_handle_delete(PDO $pdo, string $mediaDirectoryReal, array $payload): void
{
    $ids = $payload['ids'] ?? [];
    if (!is_array($ids) || $ids === []) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Select at least one file to delete.',
        ], 422);
    }

    $ids = array_values(array_filter(array_map('intval', $ids), static fn(int $value): bool => $value > 0));
    if ($ids === []) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Invalid selection provided.',
        ], 422);
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, filepath FROM media WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if ($rows === []) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Media files no longer exist.',
        ], 404);
    }

    $deletedIds = [];
    foreach ($rows as $row) {
        $id = (int)($row['id'] ?? 0);
        $relativePath = (string)($row['filepath'] ?? '');
        $absolutePath = LANDER_ROOT_PATH . '/' . ltrim($relativePath, '/');
        $real = realpath($absolutePath) ?: $absolutePath;
        if (strpos($real, $mediaDirectoryReal) === 0 && is_file($real)) {
            @unlink($real);
        }
        $deletedIds[] = $id;
    }

    $deleteStmt = $pdo->prepare("DELETE FROM media WHERE id IN ($placeholders)");
    $deleteStmt->execute($ids);

    baby_katha_json_response([
        'status' => 'ok',
        'removed' => $deletedIds,
        'message' => sprintf('%d file%s deleted.', count($deletedIds), count($deletedIds) === 1 ? '' : 's'),
    ]);
}

function baby_katha_media_handle_rename(PDO $pdo, string $mediaDirectoryReal, array $payload): void
{
    $id = (int)($payload['file_id'] ?? $payload['id'] ?? 0);
    $newFilenameRaw = baby_katha_array_string($payload, 'new_filename');
    if ($newFilenameRaw === '') {
        $newFilenameRaw = baby_katha_array_string($payload, 'filename');
    }
    if ($id <= 0 || $newFilenameRaw === '') {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Provide a valid media ID and filename.',
        ], 422);
    }

    if (preg_match('#[\\\\/]#', $newFilenameRaw) || str_contains($newFilenameRaw, '..')) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Invalid characters detected in filename.',
        ], 422);
    }

    $stmt = $pdo->prepare('SELECT id, filename, filepath, filetype, filesize_kb, dimensions, created_at FROM media WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$record) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Media file not found.',
        ], 404);
    }

    $currentFilename = (string)$record['filename'];
    $extension = strtolower(pathinfo($currentFilename, PATHINFO_EXTENSION));
    $safeFilename = baby_katha_media_clean_filename($newFilenameRaw, $extension);

    if ($safeFilename === $currentFilename) {
        $item = baby_katha_media_build_item_payload($record);
        baby_katha_json_response([
            'status' => 'ok',
            'item' => $item,
            'message' => 'Filename updated.',
        ]);
    }

    $duplicateCheck = $pdo->prepare('SELECT id FROM media WHERE filename = :filename AND id <> :id LIMIT 1');
    $duplicateCheck->execute([
        'filename' => $safeFilename,
        'id' => $id,
    ]);
    if ($duplicateCheck->fetchColumn()) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Another file already uses that name.',
        ], 409);
    }

    $relativeDirectory = 'storage/uploads/media/';
    $oldRelative = (string)$record['filepath'];
    $oldAbsolute = LANDER_ROOT_PATH . '/' . ltrim($oldRelative, '/');
    if (!is_file($oldAbsolute)) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'File missing on server.',
        ], 404);
    }

    $newRelative = $relativeDirectory . $safeFilename;
    $newAbsolute = rtrim($mediaDirectoryReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $safeFilename;

    if (is_file($newAbsolute)) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'A file with that name already exists.',
        ], 409);
    }

    if (!@rename($oldAbsolute, $newAbsolute)) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Unable to rename file on disk.',
        ], 500);
    }

    $update = $pdo->prepare('UPDATE media SET filename = :filename, filepath = :filepath WHERE id = :id');
    $update->execute([
        'filename' => $safeFilename,
        'filepath' => $newRelative,
        'id' => $id,
    ]);

    $record['filename'] = $safeFilename;
    $record['filepath'] = $newRelative;

    $item = baby_katha_media_build_item_payload($record);

    baby_katha_json_response([
        'status' => 'ok',
        'item' => $item,
        'message' => 'Filename updated successfully.',
    ]);
}

function baby_katha_media_process_upload(PDO $pdo, array $fileInfo, string $mediaDirectory): array
{
    $errorCode = $fileInfo['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'message' => 'No file chosen.'];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => sprintf('Upload error (%d).', $errorCode)];
    }

    $tmpPath = (string)$fileInfo['tmp_name'];
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'message' => 'Temporary file missing.'];
    }

    $originalName = (string)$fileInfo['name'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!array_key_exists($extension, BABY_KATHA_MEDIA_ALLOWED_TYPES)) {
        return ['ok' => false, 'message' => sprintf('%s has an unsupported file type.', $originalName)];
    }

    $mimeType = baby_katha_media_detect_mime($tmpPath);
    $allowedMimes = BABY_KATHA_MEDIA_ALLOWED_TYPES[$extension];
    if ($mimeType === null || !in_array($mimeType, $allowedMimes, true)) {
        return ['ok' => false, 'message' => sprintf('%s failed MIME validation.', $originalName)];
    }

    $filename = baby_katha_media_generate_filename($extension);
    $targetPath = $mediaDirectory . $filename;

    $storeResult = ['success' => false, 'dimensions' => null];
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $storeResult = baby_katha_media_store_image($tmpPath, $targetPath, $extension);
    } elseif ($extension === 'gif') {
        $storeResult = ['success' => move_uploaded_file($tmpPath, $targetPath), 'dimensions' => baby_katha_media_read_dimensions($targetPath)];
    } else {
        $storeResult = baby_katha_media_store_video($tmpPath, $targetPath, $extension);
    }

    if (!($storeResult['success'] ?? false)) {
        return ['ok' => false, 'message' => $storeResult['error'] ?? 'Unable to store uploaded file.'];
    }

    $filesize = is_file($targetPath) ? filesize($targetPath) : 0;
    $filesizeKb = (int)max(1, ceil($filesize / 1024));
    $dimensions = $storeResult['dimensions'] ?? baby_katha_media_read_dimensions($targetPath);

    $currentAdmin = baby_katha_current_admin();
    $uploadedBy = $currentAdmin['id'] ?? null;

    $relativePath = 'storage/uploads/media/' . $filename;

    $insert = $pdo->prepare('INSERT INTO media (filename, filepath, filetype, filesize_kb, dimensions, uploaded_by) VALUES (:filename, :filepath, :filetype, :filesize_kb, :dimensions, :uploaded_by)');
    $insert->execute([
        'filename' => $filename,
        'filepath' => $relativePath,
        'filetype' => $mimeType,
        'filesize_kb' => $filesizeKb,
        'dimensions' => $dimensions,
        'uploaded_by' => $uploadedBy,
    ]);

    $id = (int)$pdo->lastInsertId();
    $createdAt = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $item = baby_katha_media_build_item_payload([
        'id' => $id,
        'filename' => $filename,
        'filetype' => $mimeType,
        'filesize_kb' => $filesizeKb,
        'dimensions' => $dimensions,
        'created_at' => $createdAt,
        'filesize_bytes' => $filesize,
    ]);

    return ['ok' => true, 'item' => $item];
}

function baby_katha_media_store_image(string $tmpPath, string $targetPath, string $extension): array
{
    $extension = strtolower($extension);
    if ($extension === 'gif') {
        $moved = baby_katha_media_move_uploaded_file($tmpPath, $targetPath);
        return [
            'success' => $moved,
            'dimensions' => $moved ? baby_katha_media_read_dimensions($targetPath) : null,
            'error' => $moved ? null : 'Unable to store GIF file.',
        ];
    }

    $result = baby_katha_media_compress_image($tmpPath, $targetPath, $extension);
    if (($result['success'] ?? false) && !isset($result['dimensions'])) {
        $result['dimensions'] = baby_katha_media_read_dimensions($targetPath);
    }
    return $result;
}

function baby_katha_media_move_uploaded_file(string $source, string $destination): bool
{
    if (is_uploaded_file($source)) {
        if (@move_uploaded_file($source, $destination)) {
            return true;
        }
    }
    if (@rename($source, $destination)) {
        return true;
    }
    if (@copy($source, $destination)) {
        @unlink($source);
        return true;
    }
    return false;
}

function baby_katha_media_compress_image(string $source, string $destination, string $extension): array
{
    $extension = strtolower($extension);
    if (!extension_loaded('gd')) {
        $moved = baby_katha_media_move_uploaded_file($source, $destination);
        return [
            'success' => $moved,
            'dimensions' => $moved ? baby_katha_media_read_dimensions($destination) : null,
            'error' => $moved ? null : 'GD extension unavailable; stored original image.',
        ];
    }

    $info = @getimagesize($source);
    if (!$info) {
        return ['success' => false, 'error' => 'Unable to read uploaded image.'];
    }

    $createMap = [
        'jpg' => 'imagecreatefromjpeg',
        'jpeg' => 'imagecreatefromjpeg',
        'png' => 'imagecreatefrompng',
        'webp' => 'imagecreatefromwebp',
    ];

    $createFn = $createMap[$extension] ?? null;
    if (!$createFn || !function_exists($createFn)) {
        $moved = baby_katha_media_move_uploaded_file($source, $destination);
        return [
            'success' => $moved,
            'dimensions' => $moved ? baby_katha_media_read_dimensions($destination) : null,
            'error' => $moved ? null : 'Unsupported image type.',
        ];
    }

    $image = @$createFn($source);
    if (!$image) {
        return ['success' => false, 'error' => 'Unable to open uploaded image.'];
    }

    if (in_array($extension, ['png', 'webp'], true) && function_exists('imagesavealpha')) {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }
    if ($extension === 'webp' && function_exists('imagepalettetotruecolor')) {
        imagepalettetotruecolor($image);
    }

    $saved = false;
    switch ($extension) {
        case 'jpg':
        case 'jpeg':
            $saved = imagejpeg($image, $destination, 75);
            break;
        case 'png':
            $saved = imagepng($image, $destination, 9);
            break;
        case 'webp':
            if (function_exists('imagewebp')) {
                $saved = imagewebp($image, $destination, 75);
            }
            break;
    }
    imagedestroy($image);

    if (!$saved) {
        return ['success' => false, 'error' => 'Failed to save optimized image.'];
    }

    if (is_file($source) && is_writable(dirname($source))) {
        @unlink($source);
    }

    return [
        'success' => true,
        'dimensions' => baby_katha_media_read_dimensions($destination),
    ];
}

function baby_katha_media_store_video(string $tmpPath, string $targetPath, string $extension): array
{
    $ffmpegPath = baby_katha_media_detect_ffmpeg();
    if ($extension === 'mp4' && $ffmpegPath !== null && baby_katha_media_run_ffmpeg($ffmpegPath, $tmpPath, $targetPath)) {
        return ['success' => true, 'dimensions' => null];
    }

    $moved = move_uploaded_file($tmpPath, $targetPath);
    return [
        'success' => $moved,
        'dimensions' => null,
        'error' => $moved ? null : 'Unable to move uploaded video.',
    ];
}

function baby_katha_media_run_ffmpeg(string $ffmpegPath, string $source, string $destination): bool
{
    if (!function_exists('proc_open')) {
        return false;
    }

    $escapedBinary = strpos($ffmpegPath, ' ') !== false ? escapeshellarg($ffmpegPath) : $ffmpegPath;
    $escapedInput = escapeshellarg($source);
    $escapedOutput = escapeshellarg($destination);
    $command = sprintf('%s -y -i %s -vcodec libx264 -preset veryfast -crf 28 -movflags +faststart %s', $escapedBinary, $escapedInput, $escapedOutput);

    $descriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = @proc_open($command, $descriptor, $pipes);
    if (!is_resource($process)) {
        return false;
    }

    foreach ($pipes as $pipe) {
        if (is_resource($pipe)) {
            stream_get_contents($pipe);
            fclose($pipe);
        }
    }

    $status = proc_close($process);
    return $status === 0;
}

function baby_katha_media_detect_mime(string $path): ?string
{
    if (function_exists('finfo_open')) {
        static $finfo = null;
        if ($finfo === null) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
        }
        if ($finfo) {
            $mime = finfo_file($finfo, $path);
            if (is_string($mime)) {
                return $mime;
            }
        }
    }

    if (function_exists('mime_content_type')) {
        $mime = @mime_content_type($path);
        return is_string($mime) ? $mime : null;
    }

    return null;
}

function baby_katha_media_generate_filename(string $extension): string
{
    try {
        $random = bin2hex(random_bytes(4));
    } catch (Throwable $e) {
        $random = substr(sha1((string)microtime(true)), 0, 8);
    }
    return sprintf('media_%s_%s.%s', date('Ymd_His'), $random, $extension);
}

function baby_katha_media_read_dimensions(string $path): ?string
{
    if (!is_file($path)) {
        return null;
    }
    $info = @getimagesize($path);
    if ($info && isset($info[0], $info[1])) {
        return sprintf('%dx%d', (int)$info[0], (int)$info[1]);
    }
    return null;
}

function baby_katha_media_build_item_payload(array $row): array
{
    $filename = (string)($row['filename'] ?? '');
    $relativePath = (string)($row['filepath'] ?? '');
    if ($relativePath === '') {
        $relativePath = 'storage/uploads/media/' . $filename;
    }
    $publicUrl = baby_katha_media_public_url($relativePath, $filename);
    $filesizeBytes = isset($row['filesize_bytes']) ? (int)$row['filesize_bytes'] : (int)($row['filesize_kb'] ?? 0) * 1024;
    return [
        'id' => (int)($row['id'] ?? 0),
        'filename' => $filename,
        'filepath' => $relativePath,
        'url' => $publicUrl,
        'filetype' => (string)($row['filetype'] ?? ''),
        'filesize_kb' => (int)($row['filesize_kb'] ?? 0),
        'filesize_label' => baby_katha_media_format_bytes(max(0, $filesizeBytes)),
        'dimensions' => $row['dimensions'] ?? null,
        'created_at_human' => baby_katha_media_human_time($row['created_at'] ?? null),
        'extension' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
    ];
}

function baby_katha_media_clean_filename(string $filename, string $extension): string
{
    $extension = strtolower($extension);
    $nameWithoutExtension = preg_replace('/\.[^.]+$/', '', $filename);
    $nameWithoutExtension = preg_replace('/[^A-Za-z0-9_-]+/', '_', $nameWithoutExtension);
    $nameWithoutExtension = trim($nameWithoutExtension, '_-');
    if ($nameWithoutExtension === '') {
        $nameWithoutExtension = 'media_' . date('Ymd_His');
    }
    $safeBase = substr($nameWithoutExtension, 0, 150);
    return $extension !== '' ? $safeBase . '.' . $extension : $safeBase;
}

function baby_katha_media_fetch_items(PDO $pdo, string $searchTerm = ''): array
{
    $sql = 'SELECT id, filename, filepath, filetype, filesize_kb, dimensions, uploaded_by, created_at FROM media';
    $params = [];
    if ($searchTerm !== '') {
        $sql .= ' WHERE filename LIKE :term';
        $params['term'] = '%' . $searchTerm . '%';
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    return array_map('baby_katha_media_build_item_payload', $rows);
}

function baby_katha_media_detect_ffmpeg(): ?string
{
    static $cacheChecked = false;
    static $cachedPath = null;

    if ($cacheChecked) {
        return $cachedPath;
    }

    $candidates = [];
    $envPath = getenv('FFMPEG_PATH');
    if ($envPath) {
        $candidates[] = $envPath;
    }
    if (defined('FFMPEG_PATH')) {
        $candidates[] = (string)FFMPEG_PATH;
    }
    $candidates[] = stripos(PHP_OS, 'WIN') === 0 ? 'ffmpeg.exe' : 'ffmpeg';

    foreach ($candidates as $candidate) {
        if (baby_katha_media_command_available($candidate)) {
            $cachedPath = $candidate;
            $cacheChecked = true;
            return $candidate;
        }
    }

    $cacheChecked = true;
    $cachedPath = null;
    return null;
}

function baby_katha_media_command_available(string $command): bool
{
    if (!function_exists('proc_open')) {
        return false;
    }

    $exec = strpos($command, ' ') !== false ? escapeshellarg($command) : $command;
    $descriptor = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = @proc_open($exec . ' -version', $descriptor, $pipes);
    if (!is_resource($process)) {
        return false;
    }

    foreach ($pipes as $pipe) {
        if (is_resource($pipe)) {
            stream_get_contents($pipe);
            fclose($pipe);
        }
    }

    $status = proc_close($process);
    return $status === 0;
}

function baby_katha_media_ensure_table(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS media (
            id INT AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL,
            filepath VARCHAR(255) NOT NULL,
            filetype VARCHAR(50) NOT NULL,
            filesize_kb INT NOT NULL,
            dimensions VARCHAR(20) NULL,
            uploaded_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $ensured = true;
}
