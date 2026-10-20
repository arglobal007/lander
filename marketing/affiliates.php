<?php
declare(strict_types=1);

/**
 * Marketing Portal: Influencer & Affiliate Partners Controller
 * Strictly < 50 lines.
 */

$pageTitle = 'ইনফ্লুয়েন্সার ও পার্টনার্স অ্যাট্রিবিউশন';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/marketing_portal_service.php';

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$affiliates = MarketingPortalService::getAffiliates($pdo, $activeTenantId);
$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/affiliates_view.php'; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
