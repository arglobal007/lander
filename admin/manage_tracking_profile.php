<?php
declare(strict_types=1);

/**
 * Controller: Manage Tracking Profile Hub (Meta CAPI, Google & TikTok)
 * FAANG Modular Architecture - khajurabazar.store
 * Decomposed from 577-line monolith down to dedicated services and components.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

// CSRF Initialization
if (empty($_SESSION['tracking_profile_csrf'])) {
    $_SESSION['tracking_profile_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = (string)$_SESSION['tracking_profile_csrf'];

// Require Service
require_once __DIR__ . '/includes/services/tracking_profile_service.php';

$profileId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$profileData = null;

if ($profileId) {
    $profileData = TrackingProfileService::getProfile($pdo, $profileId, $activeTenantId);
    if (!$profileData) {
        header('Location: tracking_profiles.php');
        exit;
    }
}

// Render Modular Header
require_once __DIR__ . '/includes/header.php';

// Render Modular View Component
require_once __DIR__ . '/includes/components/tracking/profile_editor_view.php';
?>

<script>
    window.TRACKING_EDITOR_CONFIG = {
        profileId: <?php echo json_encode($profileId); ?>,
        csrfToken: <?php echo json_encode($csrfToken); ?>,
        saveUrl: 'ajax_save_profile.php'
    };
</script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/modules/admin_tracking_preview_helper.js?v=<?php echo file_exists(__DIR__ . '/assets/js/modules/admin_tracking_preview_helper.js') ? filemtime(__DIR__ . '/assets/js/modules/admin_tracking_preview_helper.js') : time(); ?>"></script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/admin_tracking_profile.js?v=<?php echo file_exists(__DIR__ . '/assets/js/admin_tracking_profile.js') ? filemtime(__DIR__ . '/assets/js/admin_tracking_profile.js') : time(); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
