<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Merchant Panel & Live Courier Accounts Controller
 * Adaptive rendering for Pathao-only, Steadfast-only, or Dual portals.
 * Strictly < 50 lines (FAANG modular rule).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/includes/courier/CourierHelper.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);

$courierSettings = CourierHelper::get_settings();
$sfEnabled = !empty($courierSettings['couriers']['steadfast']['enabled']);
$ptEnabled = !empty($courierSettings['couriers']['pathao']['enabled']);
if (!$sfEnabled && !$ptEnabled) {
    $ptEnabled = true;
}
$isOnlyPathao = ($ptEnabled && !$sfEnabled);
$isOnlySteadfast = ($sfEnabled && !$ptEnabled);
$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <?php require __DIR__ . '/includes/components/courier_merchant_view.php'; ?>
</div>

<script>
    window.COURIER_CONFIG = {
        tenantId: <?php echo json_encode($tenantId); ?>,
        sfEnabled: <?php echo json_encode($sfEnabled); ?>,
        ptEnabled: <?php echo json_encode($ptEnabled); ?>,
        isOnlyPathao: <?php echo json_encode($isOnlyPathao); ?>,
        isOnlySteadfast: <?php echo json_encode($isOnlySteadfast); ?>
    };
</script>
<script src="../assets/js/courier_merchant_modals.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/courier_merchant.js?v=<?php echo time(); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
