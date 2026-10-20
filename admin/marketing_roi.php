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

<main class="flex-1 overflow-y-auto p-4 md:p-6 bg-slate-50">
    <?php require __DIR__ . '/includes/components/marketing_roi_view.php'; ?>
</main>

<script src="../assets/js/marketing_roi.js?v=<?php echo time(); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
