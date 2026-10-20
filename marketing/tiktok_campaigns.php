<?php
declare(strict_types=1);

/**
 * Marketing Portal: TikTok Campaigns & 1-Click Boost Hub Controller
 * Strictly < 50 lines (FAANG standard).
 */

$pageTitle = 'টিকটক অ্যাডস ও বুস্ট ক্যাম্পেইন হাব';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/tiktok_marketing_service.php';

$campRes = TikTokMarketingService::getCampaigns();
$campaigns = $campRes['campaigns'] ?? [];
$accRes = TikTokMarketingService::getAdAccounts();
$adAccounts = $accRes['accounts'] ?? [];
$spendSummary = TikTokMarketingService::getSpendSummary();
$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/tiktok_campaigns_view.php'; ?>
</main>

<script src="../assets/js/tiktok_marketing.js?v=<?php echo time(); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
