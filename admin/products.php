<?php
declare(strict_types=1);

/**
 * Admin Product Catalog Controller
 *
 * FAANG Modular Architecture - khajurabazar.store
 * Decomposed from 888-line monolith into dedicated services and components.
 */

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();

baby_katha_products_ensure_size_options_column($pdo);

// Require Modular Services
require_once __DIR__ . '/includes/services/product_service.php';
require_once __DIR__ . '/includes/services/product_action_handler.php';
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
$isProductOwner = baby_katha_is_owner();

// Storage Configuration
$uploadDirectory = __DIR__ . '/../storage/uploads/products/';
$uploadPrefix = 'storage/uploads/products/';
if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0775, true);
}

$productStatuses = [
    'Published' => 'Published',
    'Draft' => 'Draft',
    'Archived' => 'Archived',
];

$currentTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$storeName = 'Misty Rani Shop';
if (function_exists('baby_katha_general_settings')) {
    $gs = baby_katha_general_settings($currentTenantId);
    if (!empty($gs['site_name'])) $storeName = (string)$gs['site_name'];
}

// Execute POST Action Processing
baby_katha_handle_product_actions($pdo, $currentTenantId, $uploadDirectory, $uploadPrefix, $productStatuses);

// Fetch Data for Presentation
$products = lander_get_admin_products($pdo, $currentTenantId);
$categories = lander_get_admin_categories($pdo);
$statusBadges = lander_get_product_status_badges();

$normalizeFlash = static function ($payload): ?string {
    if (is_array($payload)) {
        return implode("\n", array_map(static fn($line) => (string)$line, $payload));
    }
    return $payload ? (string)$payload : null;
};

$successMessage = $normalizeFlash(baby_katha_get_flash('products', 'success'));
$errorMessage = $normalizeFlash(baby_katha_get_flash('products', 'error'));
$warningMessage = $normalizeFlash(baby_katha_get_flash('products', 'warning'));
$currencyCode = defined('CURRENCY_CODE') ? CURRENCY_CODE : 'BDT';

// Include Header
require_once __DIR__ . '/includes/header.php';

// Render Modular View Components
require_once __DIR__ . '/includes/components/products_table_view.php';
require_once __DIR__ . '/includes/components/product_modals.php';
?>

<script>
    window.ADMIN_PRODUCTS_CONFIG = {
        baseUrl: <?php echo json_encode(rtrim(BASE_URL, '/')); ?>
    };
</script>
<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="<?php echo rtrim(BASE_URL, '/'); ?>/admin/assets/js/admin_products.js?v=<?= htmlspecialchars($appVer) ?>"></script>

<?php
require_once __DIR__ . '/includes/footer.php';
