<?php
declare(strict_types=1);

/**
 * Admin Smart Order Entry & Mega-Paste Wizard Controller
 * Ported from Misty Rani Shop (/admin/orders/new)
 * Complies with strict 200-300 lines limit.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';
require_once __DIR__ . '/../includes/services/bulk_order_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
BulkOrderService::ensureSchema($pdo);

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$storeName = 'Misty Rani Shop';
if (function_exists('baby_katha_general_settings')) {
    $gs = baby_katha_general_settings($activeTenantId);
    if (!empty($gs['site_name'])) $storeName = (string)$gs['site_name'];
}
$wizardOptions = BulkOrderService::getOptions($pdo, null, $activeTenantId);
$importHistory = BulkOrderService::getHistory($pdo, null, 20, $activeTenantId);
$portalMode    = 'admin';
$apiEndpoint   = 'api_bulk_orders.php';
$ordersBackUrl = 'orders.php';

$pageTitle = 'স্মার্ট অর্ডার ও মেগা পেস্ট উইজার্ড';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 lg:p-8">
    <?php require __DIR__ . '/../includes/components/bulk_wizard_view.php'; ?>
</div>

<script>
window._adminCsrfToken = '<?= htmlspecialchars(lander_orders_csrf_token(), ENT_QUOTES, 'UTF-8') ?>';
</script>
<script src="../assets/js/modules/bd_geo_intelligence.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bd_geo_intelligence.js') ?: time() ?>"></script>
<script src="../assets/js/modules/courier_parser_regex_helper.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/courier_parser_regex_helper.js') ?: time() ?>"></script>
<script src="../assets/js/modules/bulk_order_splitter.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_order_splitter.js') ?: time() ?>"></script>
<script src="../assets/js/modules/courier_bulk_deterministic_parser.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/courier_bulk_deterministic_parser.js') ?: time() ?>"></script>
<script src="../assets/js/modules/bulk_grid_badge_renderer.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_grid_badge_renderer.js') ?: time() ?>"></script>
<script src="../assets/js/modules/bulk_batch_actions.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_batch_actions.js') ?: time() ?>"></script>
<script src="../assets/js/modules/bulk_grid_render.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_grid_render.js') ?: time() ?>"></script>
<script src="../assets/js/modules/bulk_batch_products.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_batch_products.js') ?: time() ?>"></script>
<script src="../assets/js/modules/bulk_orders_submitter.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/bulk_orders_submitter.js') ?: time() ?>"></script>
<script src="../assets/js/bulk_orders.js?v=<?= filemtime(__DIR__ . '/../assets/js/bulk_orders.js') ?: time() ?>"></script>
<script src="../assets/js/modules/single_quick_entry_result.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/single_quick_entry_result.js') ?: time() ?>"></script>
<script src="../assets/js/modules/single_quick_entry.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/single_quick_entry.js') ?: time() ?>"></script>
<script src="../assets/js/modules/fb_page_live_filter.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/fb_page_live_filter.js') ?: time() ?>"></script>
<script src="../assets/js/modules/fb_demo_page_modal.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/fb_demo_page_modal.js') ?: time() ?>"></script>
<?php if (isset($_GET['tab']) && $_GET['tab'] === 'bulk'): ?>
<script>document.addEventListener('DOMContentLoaded', () => switchEntryTab('bulk'));</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
