<?php
declare(strict_types=1);

/**
 * Marketing Portal: Meta Ad Accounts & Direct Boost Hub Controller
 * Strictly < 50 lines.
 */

$pageTitle = 'মেটা অ্যাড অ্যাকাউন্টস ও বুস্ট ক্যাম্পেইন হাব';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/meta_marketing_service.php';
require_once __DIR__ . '/../includes/services/meta_billing_service.php';

$pdo = baby_katha_db();
MetaBillingService::ensureSchema($pdo);
$adAccountsRes = MetaMarketingService::getAdAccounts();
$adAccounts = $adAccountsRes['accounts'] ?? [];
$adAccountsError = $adAccountsRes['error'] ?? null;
$allCards = MetaBillingService::getAllAccountCards($pdo);
$allThresholds = MetaBillingService::getAllThresholds($pdo);

// Connected Facebook Pages for 1-Click Post Boost
$fbPages = [];
try {
    $pStmt = $pdo->query("SELECT page_id, name, is_active FROM fb_pages ORDER BY name ASC");
    if ($pStmt) {
        $fbPages = $pStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $fbPages = [];
}

$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/ad_accounts_view.php'; ?>
    <?php require __DIR__ . '/../includes/components/meta_token_modal.php'; ?>
</main>

<script src="../assets/js/meta_token_manager.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/meta_ad_accounts.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/meta_billing.js?v=<?php echo time(); ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
