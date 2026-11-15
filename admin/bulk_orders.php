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
$currentAdmin = baby_katha_current_admin() ?? [];
$isActualEmployee = !empty($currentAdmin['is_employee']) || (!empty($_SESSION['is_employee']) && !empty($_SESSION['employee_id']));
$isImpersonating = !empty($_SESSION['admin_impersonating']) && !empty($_SESSION['employee_id']);
$scopedEmpId = ($isActualEmployee || $isImpersonating) ? (int)($_SESSION['employee_id'] ?? 0) : 0;
$scopedBranchId = ($isActualEmployee || $isImpersonating) ? (int)($_SESSION['branch_id'] ?? 0) : 0;

$wizardOptions = BulkOrderService::getOptions($pdo, $scopedEmpId > 0 ? $scopedEmpId : null, $activeTenantId);
$importHistory = BulkOrderService::getHistory($pdo, $scopedEmpId > 0 ? $scopedEmpId : null, 20, $activeTenantId);
$currentEmployeeId = $scopedEmpId;

$portalMode    = 'admin';
$apiEndpoint   = 'api_bulk_orders.php';
$ordersBackUrl = 'orders.php';

$pageTitle = 'স্মার্ট অর্ডার ও মেগা পেস্ট উইজার্ড';
$appVer = htmlspecialchars((string)BABY_KATHA_APP_VER);
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 lg:p-8">
    <?php require __DIR__ . '/../includes/components/bulk_wizard_view.php'; ?>
</div>

<script>
window._adminCsrfToken = '<?= htmlspecialchars(lander_orders_csrf_token(), ENT_QUOTES, 'UTF-8') ?>';
</script>
<script src="../assets/js/modules/bd_geo_aliases.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bd_geo_intelligence.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_parser_regex_helper.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_order_splitter.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_bulk_deterministic_parser.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_grid_badge_renderer.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_batch_actions.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_grid_render.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_batch_products.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_orders_submitter.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_file_ingestion.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_product_matcher.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_ai_deep_parser.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/bulk_orders.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/single_quick_entry_result.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/single_quick_entry.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/fb_page_live_filter.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/fb_demo_page_modal.js?v=<?= $appVer ?>"></script>
<?php if (isset($_GET['tab']) && $_GET['tab'] === 'bulk'): ?>
<script>document.addEventListener('DOMContentLoaded', () => switchEntryTab('bulk'));</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
