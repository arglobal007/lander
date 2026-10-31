<?php
declare(strict_types=1);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

/**
 * Landing Pages Hub Controller
 *
 * FAANG Modular Architecture - khajurabazar.store
 * Decomposed from 712-line monolith into dedicated services and components.
 */

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();

if (empty($_SESSION['landing_pages_csrf'])) {
    $_SESSION['landing_pages_csrf'] = bin2hex(random_bytes(32));
}
$lpCsrfToken = (string)$_SESSION['landing_pages_csrf'];
$landingDir = __DIR__ . '/../landing/';
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

// Require Modular Services
require_once __DIR__ . '/includes/services/landing_pages_service.php';
require_once __DIR__ . '/includes/services/landing_pages_action_handler.php';

// Process AJAX / POST Actions
baby_katha_handle_landing_pages_actions($pdo, $activeTenantId, $landingDir, $lpCsrfToken);

// Fetch Catalog Data
require_once __DIR__ . '/../includes/services/tenant_service.php';
$activeTenant = TenantService::getTenantById($pdo, $activeTenantId);
$lpStoreName = !empty($activeTenant['name']) ? (string)$activeTenant['name'] : 'Store';
if (function_exists('baby_katha_general_settings')) {
    $lpGs = baby_katha_general_settings($activeTenantId);
    if (!empty($lpGs['site_name'])) $lpStoreName = (string)$lpGs['site_name'];
}
$landingPages = lander_get_landing_pages($pdo, $activeTenantId, $landingDir);
$checkoutProfiles = lander_get_checkout_profiles($pdo, $activeTenantId);
$trackingProfiles = lander_get_tracking_profiles($pdo, $activeTenantId);
$trackingAssignments = lander_get_tracking_assignments($pdo, $activeTenantId);
$checkoutAssignments = lander_get_checkout_assignments($pdo);
$allEmployees = lander_get_employees($pdo, $activeTenantId);
$employeeAssignments = lander_get_employee_assignments_by_landing($pdo, $activeTenantId);

// Include Header
require_once __DIR__ . '/includes/header.php';

// Render Modular View Components
require_once __DIR__ . '/includes/components/landing_pages_table_view.php';
require_once __DIR__ . '/includes/components/landing_pages_modals.php';
?>

<script>
    window.LANDING_PAGES_CONFIG = {
        csrfToken: <?php echo json_encode($lpCsrfToken); ?>
    };
</script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/modules/admin_landing_pages_rename.js?v=<?php echo file_exists(__DIR__ . '/assets/js/modules/admin_landing_pages_rename.js') ? filemtime(__DIR__ . '/assets/js/modules/admin_landing_pages_rename.js') : time(); ?>"></script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/admin_landing_pages.js?v=<?php echo file_exists(__DIR__ . '/assets/js/admin_landing_pages.js') ? filemtime(__DIR__ . '/assets/js/admin_landing_pages.js') : time(); ?>"></script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/modules/admin_landing_pages_staff_sync.js?v=<?php echo file_exists(__DIR__ . '/assets/js/modules/admin_landing_pages_staff_sync.js') ? filemtime(__DIR__ . '/assets/js/modules/admin_landing_pages_staff_sync.js') : time(); ?>"></script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/modules/admin_landing_pages_staff.js?v=<?php echo file_exists(__DIR__ . '/assets/js/modules/admin_landing_pages_staff.js') ? filemtime(__DIR__ . '/assets/js/modules/admin_landing_pages_staff.js') : time(); ?>"></script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/modules/admin_landing_pages_tracking_sync.js?v=<?php echo file_exists(__DIR__ . '/assets/js/modules/admin_landing_pages_tracking_sync.js') ? filemtime(__DIR__ . '/assets/js/modules/admin_landing_pages_tracking_sync.js') : time(); ?>"></script>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/modules/admin_landing_pages_tracking.js?v=<?php echo file_exists(__DIR__ . '/assets/js/modules/admin_landing_pages_tracking.js') ? filemtime(__DIR__ . '/assets/js/modules/admin_landing_pages_tracking.js') : time(); ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
