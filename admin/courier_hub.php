<?php
declare(strict_types=1);

/**
 * Sector 2: Central Courier & Dispatch Hub Controller
 * 0ms Instant Server-Side Hydration directly from pre-warmed database snapshot.
 * Strictly < 60 lines (Rule 3 Compliant).
 * 
 * @version 3.816.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/courier_hub_snapshot_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$hubSnapshot = CourierHubSnapshotService::getSnapshot($pdo, $activeTenantId);
$initialSummary = $hubSnapshot['summary'] ?? [];
$initialParcels = $hubSnapshot['parcels'] ?? [];

$currentAdmin = baby_katha_current_admin() ?? [];
$isPartnerCourier = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
$partnerScope = null;
if ($isPartnerCourier) {
    require_once __DIR__ . '/includes/services/orders/order_filter_helper.php';
    $partnerScope = lander_orders_scope($pdo, $currentAdmin);
    $initialSummary = CourierDispatchService::getHubSummary($pdo, $activeTenantId, $partnerScope);

    $partnerBranchId = (int)($partnerScope['branch_id'] ?? 0);
    $partnerStoreId = (int)($partnerScope['store_id'] ?? 0);
    $allowedStaff = $partnerScope['team_ids'] ?? [];

    $initialParcels = array_values(array_filter($initialParcels, static function($p) use ($allowedStaff, $partnerBranchId, $partnerStoreId) {
        $pStaffId = (int)($p['assigned_employee_id'] ?? 0);
        $pBranch = (int)($p['branch_id'] ?? 0);
        $pStore = (int)($p['courier_store_id'] ?? ($p['pathao_store_id'] ?? 0));
        return ($partnerBranchId > 0 && $pBranch === $partnerBranchId)
            || ($partnerStoreId > 0 && $pStore === $partnerStoreId)
            || in_array($pStaffId, $allowedStaff, true);
    }));
}

require_once __DIR__ . '/includes/header.php';
?>

<script>
    window.__courierHubPendingTab = null;
    if (!window.CourierHub) {
        // Buttons render before courier_hub.js (page bottom). Queue tab
        // switches and no-op other early clicks instead of throwing
        // "CourierHub.switchTab is not a function".
        var __courierHubStub = {
            switchTab: function(t) { window.__courierHubPendingTab = t; }
        };
        window.CourierHub = (typeof Proxy !== 'undefined')
            ? new Proxy(__courierHubStub, {
                get: function(target, prop) {
                    return (prop in target) ? target[prop] : function() {};
                }
              })
            : __courierHubStub;
    }
</script>
<div class="space-y-6">
    <?php require __DIR__ . '/includes/components/courier_hub_view.php'; ?>
    <?php require __DIR__ . '/includes/components/courier_dispatch_success_modal.php'; ?>
</div>

<script>
    window.__INITIAL_COURIER_DATA__ = <?php echo json_encode([
        'summary'   => $initialSummary,
        'parcels'   => $initialParcels,
        'tenant_id' => $activeTenantId,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}'; ?>;
</script>
<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/modules/courier_instant_manifest_modal.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_hub_diagnostics.js?v=<?= $appVer ?>"></script>
<script src="assets/js/modules/orders_hub/employee_issue_notifier.js?v=<?= $appVer ?>"></script>
<script src="../employee/assets/js/modules/manual_order_phone_radar.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_hub_helpers.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_hub_renderer.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_hub_quick_filters.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_hub_breakdown.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_batch_dispatcher.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_hub.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
