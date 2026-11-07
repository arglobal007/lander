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
$isPartnerUser = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
$partnerScopeId = $isPartnerUser ? (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']) : 0;
$partnerBranchId = $isPartnerUser ? (int)($currentAdmin['branch_id'] ?? 0) : 0;

$wizardOptions = BulkOrderService::getOptions($pdo, $partnerScopeId > 0 ? $partnerScopeId : null, $activeTenantId);
$importHistory = BulkOrderService::getHistory($pdo, $partnerScopeId > 0 ? $partnerScopeId : null, 20, $activeTenantId);

if ($isPartnerUser && $partnerScopeId > 0) {
    require_once __DIR__ . '/../includes/services/branch_staff_service.php';
    $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerScopeId);
    $allowedStaffIds = array_merge([$partnerScopeId], array_map(static fn($s) => (int)$s['id'], $subStaff));
    
    if (!empty($wizardOptions['employees'])) {
        $wizardOptions['employees'] = array_values(array_filter($wizardOptions['employees'], static fn($e) => in_array((int)$e['id'], $allowedStaffIds, true)));
    }
    if (!empty($wizardOptions['branches']) && $partnerBranchId > 0) {
        $wizardOptions['branches'] = array_values(array_filter($wizardOptions['branches'], static fn($b) => (int)$b['id'] === $partnerBranchId));
    }
    require_once __DIR__ . '/../includes/services/employee_page_assignment_service.php';
    $allowedFbs = EmployeePageAssignmentService::getPartnerAllowedFbPages($pdo, $partnerScopeId, $activeTenantId);
    $allowedFbIds = array_map(static fn($f) => (int)$f['id'], $allowedFbs);
    if (!empty($wizardOptions['fb_pages'])) {
        $wizardOptions['fb_pages'] = array_values(array_filter($wizardOptions['fb_pages'], static fn($f) => in_array((int)$f['id'], $allowedFbIds, true)));
    }
}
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
<script src="../assets/js/bulk_orders.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/single_quick_entry_result.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/single_quick_entry.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/fb_page_live_filter.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/fb_demo_page_modal.js?v=<?= $appVer ?>"></script>
<?php if (isset($_GET['tab']) && $_GET['tab'] === 'bulk'): ?>
<script>document.addEventListener('DOMContentLoaded', () => switchEntryTab('bulk'));</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
