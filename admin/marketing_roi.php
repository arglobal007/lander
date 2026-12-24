<?php
declare(strict_types=1);

/**
 * Sector 6: Marketing ROI & Ad Spend Analytics Controller
 * Strictly < 50 lines.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/marketing_roi_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
MarketingRoiService::ensureSchema($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 md:p-6 pb-20 md:pb-6 max-w-7xl mx-auto space-y-5">
    <?php require __DIR__ . '/includes/components/marketing_roi_view.php'; ?>
</div>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/marketing_roi.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
