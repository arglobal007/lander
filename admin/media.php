<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

baby_katha_require_admin();

$mediaRoot = __DIR__ . '/../storage/uploads/media/';
if (!is_dir($mediaRoot)) {
    mkdir($mediaRoot, 0775, true);
}

$mediaRootReal = realpath($mediaRoot) ?: $mediaRoot;

$successMessage = baby_katha_get_flash('media_success');
$errorMessage = baby_katha_get_flash('media_error');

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = baby_katha_array_string($_POST, 'action');

    if ($action === 'upload') {
        $files = $_FILES['media_files'] ?? null;
        $uploadedCount = 0;
        $uploadErrors = [];

        if ($files && isset($files['name']) && is_array($files['name'])) {
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf', 'mp4', 'mp3', 'wav', 'csv', 'zip', 'doc', 'docx', 'xls', 'xlsx'];
            $fileTotal = count($files['name']);

            for ($index = 0; $index < $fileTotal; $index++) {
                $errorCode = (int)($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
                if ($errorCode === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($errorCode !== UPLOAD_ERR_OK) {
                    $uploadErrors[] = sprintf('Upload error (%s) for %s.', $errorCode, $files['name'][$index] ?? 'unknown file');
                    continue;
                }

                $tmpPath = $files['tmp_name'][$index] ?? '';
                if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
                    $uploadErrors[] = 'Temporary file missing or invalid.';
                    continue;
                }

                $originalName = (string)($files['name'][$index] ?? 'file');
                $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                if (!in_array($extension, $allowedExtensions, true)) {
                    $uploadErrors[] = sprintf('%s has an unsupported file type.', $originalName);
                    continue;
                }

                $baseName = baby_katha_slugify(pathinfo($originalName, PATHINFO_FILENAME));
                if ($baseName === '') {
                    $baseName = 'media-' . date('YmdHis');
                }

                try {
                    $randomSuffix = bin2hex(random_bytes(3));
                } catch (Throwable $exception) {
                    $randomSuffix = substr(sha1($originalName . microtime(true)), 0, 6);
                }

                $targetName = sprintf('%s-%s.%s', $baseName, $randomSuffix, $extension);
                $targetPath = $mediaRoot . $targetName;

                if (!move_uploaded_file($tmpPath, $targetPath)) {
                    $uploadErrors[] = sprintf('Unable to store %s on the server.', $originalName);
                    continue;
                }

                $uploadedCount++;
            }
        } else {
            $uploadErrors[] = 'No files selected for upload.';
        }

        if ($uploadedCount > 0) {
            $message = $uploadedCount === 1 ? '1 file uploaded successfully.' : sprintf('%d files uploaded successfully.', $uploadedCount);
            baby_katha_set_flash('media_success', $message);
        }

        if (!empty($uploadErrors)) {
            baby_katha_set_flash('media_error', implode(' ', $uploadErrors));
        }

        baby_katha_redirect('admin/media.php');
        exit;
    }

    if ($action === 'delete') {
        $filename = baby_katha_array_string($_POST, 'filename');
        if ($filename === '') {
            baby_katha_set_flash('media_error', 'Invalid file selected for deletion.');
            baby_katha_redirect('admin/media.php');
            exit;
        }

        $targetPath = realpath($mediaRoot . $filename);
        if ($targetPath === false || strpos($targetPath, $mediaRootReal) !== 0 || !is_file($targetPath)) {
            baby_katha_set_flash('media_error', 'The requested file could not be found.');
            baby_katha_redirect('admin/media.php');
            exit;
        }

        if (!unlink($targetPath)) {
            baby_katha_set_flash('media_error', 'File could not be deleted. Please check permissions.');
        } else {
            baby_katha_set_flash('media_success', 'File deleted successfully.');
        }

        baby_katha_redirect('admin/media.php');
        exit;
    }
}

$mediaFiles = [];
$scanned = @scandir($mediaRoot);
if (is_array($scanned)) {
    foreach ($scanned as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $fullPath = $mediaRoot . $entry;
        if (!is_file($fullPath)) {
            continue;
        }

        $sizeBytes = filesize($fullPath) ?: 0;
        $modifiedAt = filemtime($fullPath) ?: time();
        $extension = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
        $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true);

        $mediaFiles[] = [
            'name' => $entry,
            'url' => rtrim(BASE_URL, '/') . '/storage/uploads/media/' . rawurlencode($entry),
            'size_bytes' => $sizeBytes,
            'size_human' => baby_katha_media_format_bytes((int)$sizeBytes),
            'modified_at' => $modifiedAt,
            'modified_human' => date('M j, Y g:i A', $modifiedAt),
            'is_image' => $isImage,
            'extension' => $extension,
        ];
    }
}

usort($mediaFiles, static function (array $a, array $b): int {
    return $b['modified_at'] <=> $a['modified_at'];
});

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Media Library</h1>
            <p class="text-sm text-gray-500">Upload, preview, and manage all of your site assets from one place.</p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            <?php echo htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <section class="bg-white rounded-xl shadow-md border border-gray-100 p-6">
        <header class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">Upload New Files</h2>
                <p class="text-sm text-gray-500">Supported types: JPG, PNG, GIF, WEBP, SVG, PDF, MP4, MP3, WAV, CSV, ZIP, DOC, DOCX, XLS, XLSX.</p>
            </div>
        </header>
        <form method="post" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="action" value="upload">
            <label class="block border-2 border-dashed border-gray-300 rounded-xl p-6 text-center hover:border-indigo-400 transition cursor-pointer">
                <span class="text-sm font-medium text-gray-700">Select files from your device</span>
                <input type="file" name="media_files[]" multiple class="sr-only" required>
                <p class="mt-2 text-xs text-gray-500">You can upload multiple files at once.</p>
            </label>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-lg shadow">
                    <i class="fas fa-cloud-upload-alt mr-2"></i>
                    Upload Files
                </button>
            </div>
        </form>
    </section>

    <section class="bg-white rounded-xl shadow-md border border-gray-100 p-6">
        <header class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-gray-800">Library</h2>
            <span class="text-sm text-gray-500"><?php echo count($mediaFiles); ?> file<?php echo count($mediaFiles) === 1 ? '' : 's'; ?></span>
        </header>

        <?php if (empty($mediaFiles)): ?>
            <div class="border border-dashed border-gray-200 rounded-lg p-10 text-center text-gray-500">
                No media files uploaded yet. Use the upload form above to add your first file.
            </div>
        <?php else: ?>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <?php foreach ($mediaFiles as $file): ?>
                    <article class="group border border-gray-200 rounded-xl overflow-hidden shadow-sm hover:shadow-lg transition bg-white">
                        <div class="relative bg-gray-50">
                            <?php if ($file['is_image']): ?>
                                <img
                                    src="<?php echo htmlspecialchars($file['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?php echo htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    class="h-40 w-full object-cover"
                                >
                            <?php else: ?>
                                <div class="h-40 w-full flex flex-col items-center justify-center text-gray-400">
                                    <i class="fas fa-file-alt text-4xl mb-2"></i>
                                    <span class="text-sm font-medium uppercase"><?php echo htmlspecialchars($file['extension'] ?: 'file', ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            <?php endif; ?>
                            <button
                                type="button"
                                class="absolute top-3 right-3 inline-flex items-center px-2.5 py-1.5 text-xs font-semibold rounded-full bg-white/90 text-gray-700 shadow hover:text-indigo-600 copy-link"
                                data-url="<?php echo htmlspecialchars($file['url'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                <i class="fas fa-copy mr-1"></i>
                                Copy URL
                            </button>
                        </div>
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($file['modified_human'], ENT_QUOTES, 'UTF-8'); ?></p>
                                </div>
                                <span class="text-xs font-medium text-gray-500 whitespace-nowrap"><?php echo htmlspecialchars($file['size_human'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-gray-100">
                                <a
                                    href="<?php echo htmlspecialchars($file['url'], ENT_QUOTES, 'UTF-8'); ?>"
                                    target="_blank"
                                    rel="noopener"
                                    class="text-xs font-semibold text-indigo-600 hover:text-indigo-700"
                                >
                                    Open
                                </a>
                                <form method="post" class="inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="filename" value="<?php echo htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-700 inline-flex items-center" onclick="return confirm('Delete this file?');">
                                        <i class="fas fa-trash-alt mr-1"></i>
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.copy-link').forEach((button) => {
        button.addEventListener('click', async () => {
            const url = button.getAttribute('data-url');
            try {
                await navigator.clipboard.writeText(url);
                button.classList.add('text-green-600');
                button.innerHTML = '<i class="fas fa-check mr-1"></i>Copied!';
                setTimeout(() => {
                    button.classList.remove('text-green-600');
                    button.innerHTML = '<i class="fas fa-copy mr-1"></i>Copy URL';
                }, 2000);
            } catch (error) {
                alert('Could not copy URL. Please copy manually.');
            }
        });
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
