<?php
declare(strict_types=1);

/**
 * Marketing Portal Main Dashboard Controller
 * Strictly < 50 lines.
 */

$pageTitle = 'ড্যাশবোর্ড ও ROAS কমান্ড সেন্টার';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/marketing_portal_service.php';

$pdo = baby_katha_db();
$from = (string)($_GET['from'] ?? date('Y-m-d', strtotime('-30 days')));
$to = (string)($_GET['to'] ?? date('Y-m-d'));

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$kpi = MarketingPortalService::getDashboardMetrics($pdo, $from, $to, $activeTenantId);
$platforms = MarketingPortalService::getPlatformBreakdown($pdo, $from, $to, $activeTenantId);
$recentSpends = MarketingPortalService::getAdSpends($pdo, $from, $to, 6, $activeTenantId);
$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/dashboard_view.php'; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
