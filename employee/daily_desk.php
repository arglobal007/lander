<?php
declare(strict_types=1);

/**
 * Sector 4: Employee Daily Operations Desk Controller
 * Strictly < 60 lines (FAANG Modular Rule).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/daily_desk_service.php';

$employeeData = baby_katha_require_employee();
$pdo = baby_katha_db();
DailyDeskService::ensureSchema($pdo);

$projectName = function_exists('baby_katha_project_name') ? baby_katha_project_name() : 'Employee Desk';
$pageTitle = 'ডেইলি ওয়ার্কডেস্ক | ' . $projectName;
$isAdminDailyDesk = false;

require_once __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-7xl mx-auto">
    <?php require __DIR__ . '/../includes/components/daily_desk_view.php'; ?>
</div>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/daily_desk.js?v=<?= $appVer ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
