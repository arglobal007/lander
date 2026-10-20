<?php
declare(strict_types=1);

/**
 * Marketing Portal: Abandoned Checkout & Recovery Desk Controller
 * Strictly < 50 lines.
 */

$pageTitle = 'অসম্পূর্ণ চেকআউট ও ড্রপ-অফ রিকভারি ডেস্ক';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/marketing_portal_service.php';

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$abandonedOrders = MarketingPortalService::getAbandonedCheckouts($pdo, 50, $activeTenantId);
$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/abandoned_view.php'; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
