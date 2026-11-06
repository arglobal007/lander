<?php
declare(strict_types=1);

/**
 * Sector 4: Admin Daily Operations Desk Controller
 * Strictly < 50 lines.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/daily_desk_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
DailyDeskService::ensureSchema($pdo);
$isAdminDailyDesk = true;

require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-1 overflow-y-auto p-4 md:p-6 bg-slate-50">
    <?php require __DIR__ . '/../includes/components/daily_desk_view.php'; ?>
</main>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/daily_desk.js?v=<?= $appVer ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
