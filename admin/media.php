<?php declare(strict_types=1);

/**
 * Media Library Controller
 * Strictly modularized (<80 lines)
 */

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

require_once __DIR__ . '/includes/media_helpers.php';
require_once __DIR__ . '/includes/media_storage_service.php';
require_once __DIR__ . '/includes/media_post_handler.php';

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
$mediaCount = count($mediaItems);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/components/media_view.php';
?>
<script>
window.MEDIA_LIBRARY_CONFIG = {
    csrfToken: <?= json_encode($csrfToken, JSON_UNESCAPED_SLASHES); ?>,
    integrationMode: <?= $integrationMode ? 'true' : 'false'; ?>,
    allowedExtensions: <?= json_encode(array_values($allowedExtensions), JSON_UNESCAPED_SLASHES); ?>
};
</script>
<script src="<?= htmlspecialchars(rtrim(BASE_URL, '/'), ENT_QUOTES, 'UTF-8'); ?>/assets/js/modules/media_bulk_copy_helper.js?v=<?= time(); ?>"></script>
<script src="<?= htmlspecialchars(rtrim(BASE_URL, '/'), ENT_QUOTES, 'UTF-8'); ?>/assets/js/media_library.js?v=<?= time(); ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
