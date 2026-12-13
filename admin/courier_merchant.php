<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Merchant Panel & Live Courier Accounts Controller
 * Adaptive rendering for Pathao-only, Steadfast-only, or Dual portals.
 * Strictly < 50 lines (FAANG modular rule).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/courier_merchant_snapshot_service.php';
require_once __DIR__ . '/includes/courier/CourierHelper.php';

baby_katha_require_admin();

require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
$isMerchantOwner = baby_katha_is_owner();
if (!empty($_GET['open_settings']) && !$isMerchantOwner) {
    baby_katha_set_flash('error', 'এই সেটিংসটিতে শুধুমাত্র স্টোর ওনারের অ্যাক্সেস রয়েছে।');
    header('Location: courier_merchant.php');
    exit;
}

$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);

$curTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$currentAdminUser = baby_katha_current_admin() ?? [];
$isMasterSuperAdmin = ($curTenantId === 1 && strtolower(trim((string)($currentAdminUser['email'] ?? ''))) === 'aminurverifyfbid@gmail.com' && empty($_SESSION['superadmin_impersonating']));

$tenantId = ($isMasterSuperAdmin && !empty($_GET['tenant_id'])) 
    ? (int)$_GET['tenant_id'] 
    : $curTenantId;

CourierHelper::set_tenant_override($tenantId);
try {
    $courierSettings = CourierHelper::get_settings();
    $hasSf = !empty($courierSettings['couriers']['steadfast']['enabled']) || !empty($courierSettings['couriers']['steadfast']['api_key']);
    $hasPt = !empty($courierSettings['couriers']['pathao']['enabled']) || !empty($courierSettings['couriers']['pathao']['username']);
    $reqPortal = !empty($_GET['portal']) ? strtolower(trim((string)$_GET['portal'])) : '';
    $defaultPortal = in_array($reqPortal, ['pathao', 'steadfast', 'both'], true) 
        ? $reqPortal 
        : (($hasPt && !$hasSf) ? 'pathao' : (($hasSf && !$hasPt) ? 'steadfast' : 'pathao'));
    $sfEnabled = true;
    $ptEnabled = true;
} finally {
    CourierHelper::set_tenant_override(null);
}

// 0ms Instant Server-Side Hydration directly from pre-warmed database snapshot
require_once __DIR__ . '/../includes/services/courier_search_helper.php';
$initialSnapshot = CourierMerchantSnapshotService::getSnapshot($pdo, $tenantId);
$yesterdayStats = CourierSearchHelper::getYesterdayStats($pdo, $tenantId, 'pathao');
$ptSnapshot = $initialSnapshot['pathao'] ?? [];
if (!isset($ptSnapshot['stats'])) $ptSnapshot['stats'] = [];
$ptSnapshot['stats']['yesterday_stats'] = $yesterdayStats;
$initialSnapshot['pathao'] = $ptSnapshot;
$initialSnapshot['yesterday_stats'] = $yesterdayStats;
$sfSnapshot = $initialSnapshot['steadfast'] ?? [];

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <?php require __DIR__ . '/includes/components/courier_merchant_view.php'; ?>
</div>

<script>
    window.COURIER_CONFIG = {
        tenantId: <?php echo json_encode($tenantId); ?>,
        defaultPortal: <?php echo json_encode($defaultPortal); ?>,
        hasPathao: <?php echo json_encode($hasPt); ?>,
        hasSteadfast: <?php echo json_encode($hasSf); ?>
    };
    window.INITIAL_MERCHANT_DATA = <?php echo json_encode($initialSnapshot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>
<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/courier_merchant_modals.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/pathao_merchant_parity.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_merchant.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
