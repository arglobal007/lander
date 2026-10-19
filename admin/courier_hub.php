<?php
declare(strict_types=1);

/**
 * Sector 2: Central Courier & Dispatch Hub Controller
 * Strictly < 100 lines.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <?php require __DIR__ . '/includes/components/courier_hub_view.php'; ?>
</div>

<script src="../assets/js/modules/courier_hub_diagnostics.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/courier_hub_helpers.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/modules/courier_hub_renderer.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/modules/courier_hub_breakdown.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/courier_hub.js?v=<?php echo time(); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
