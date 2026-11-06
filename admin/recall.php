<?php
declare(strict_types=1);

/**
 * Sector 3: Customer Recall & Re-Engagement Command Center
 * Strictly < 60 lines.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/recall_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? max(1, (int)baby_katha_current_tenant_id()) : 1;
RecallService::ensureSchema($pdo);
$recallEmployees = RecallService::getEmployees($pdo, $activeTenantId);
$isAdminRecallMode = true;

require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-1 overflow-y-auto p-4 md:p-6 bg-slate-50">
    <?php require __DIR__ . '/../includes/components/recall_board_view.php'; ?>
</main>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/recall_center.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
