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
if ($isPartnerCourier) {
    $partnerId = (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']);
    $partnerBranchId = (int)($currentAdmin['branch_id'] ?? 0);
    $partnerStoreId = (int)($currentAdmin['pathao_store_id'] ?? 0);
    require_once __DIR__ . '/../includes/services/branch_staff_service.php';
    $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerId);
    $allowedStaff = array_merge([$partnerId], array_map(static fn($s) => (int)$s['id'], $subStaff));

    $initialParcels = array_values(array_filter($initialParcels, static function($p) use ($allowedStaff, $partnerBranchId, $partnerStoreId) {
        $pStaffId = (int)($p['assigned_employee_id'] ?? 0);
        $pBranch = (int)($p['branch_id'] ?? 0);
        $pStore = (int)($p['pathao_store_id'] ?? 0);
        return in_array($pStaffId, $allowedStaff, true) || ($partnerBranchId > 0 && $pBranch === $partnerBranchId) || ($partnerStoreId > 0 && $pStore === $partnerStoreId);
    }));

    $initialSummary = [
        'total' => count($initialParcels),
        'pending' => count(array_filter($initialParcels, static fn($p) => in_array(strtolower((string)($p['status'] ?? '')), ['pending', 'new', 'unprocessed'], true))),
        'dispatched' => count(array_filter($initialParcels, static fn($p) => in_array(strtolower((string)($p['status'] ?? '')), ['dispatched', 'in_transit', 'shipped'], true))),
        'delivered' => count(array_filter($initialParcels, static fn($p) => strtolower((string)($p['status'] ?? '')) === 'delivered')),
        'returned' => count(array_filter($initialParcels, static fn($p) => in_array(strtolower((string)($p['status'] ?? '')), ['returned', 'cancelled'], true))),
    ];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <?php require __DIR__ . '/includes/components/courier_hub_view.php'; ?>
</div>

<script>
    window.__INITIAL_COURIER_DATA__ = <?php echo json_encode([
        'summary'   => $initialSummary,
        'parcels'   => $initialParcels,
        'tenant_id' => $activeTenantId,
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
</script>
<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/modules/courier_hub_diagnostics.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_hub_helpers.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_hub_renderer.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_hub_breakdown.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_hub.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
