<?php
declare(strict_types=1);

/**
 * google_hub.php - Google Ads & Multi-Account Omnichannel Hub Controller
 * Strictly enforces FAANG modular architecture & 200-300 lines limit (Global Rule 3).
 *
 * @version 1.0.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
require_once __DIR__ . '/../includes/services/google_ads_service.php';

$action = $_GET['action'] ?? '';
$feedbackMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    if ($action === 'save_account') {
        GoogleAdsService::saveAccount($_POST, $tenantId);
        header('Location: google_hub.php?tab=accounts&saved=1');
        exit;
    }
    if ($action === 'delete_account') {
        $delId = (int)($_POST['account_id'] ?? 0);
        if ($delId > 0) {
            GoogleAdsService::deleteAccount($delId, $tenantId);
        }
        header('Location: google_hub.php?tab=accounts&deleted=1');
        exit;
    }
    if ($action === 'save_google_spend') {
        require_once __DIR__ . '/../includes/services/marketing_roi_service.php';
        $spendData = [
            'date_mode'     => 'single',
            'start_date'    => $_POST['spend_date'] ?? date('Y-m-d'),
            'campaign_name' => trim((string)($_POST['campaign_name'] ?? 'Google Search Boost')),
            'platform'      => 'google',
            'amount_usd'    => (float)($_POST['amount_usd'] ?? 0),
            'exchange_rate' => (float)($_POST['exchange_rate'] ?? (defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.0)),
            'amount_bdt'    => (float)($_POST['amount_bdt'] ?? 0),
            'notes'         => trim((string)($_POST['notes'] ?? '')),
        ];
        $currentAdmin = baby_katha_current_admin() ?? [];
        $adminName = trim((string)($currentAdmin['name'] ?? 'Admin'));
        MarketingRoiService::logSpend(baby_katha_db(), $spendData, $adminName, $tenantId);
        header('Location: google_hub.php?tab=spend_roi&saved_spend=1');
        exit;
    }
}

$activeTab = $_GET['tab'] ?? 'accounts';
$accounts = GoogleAdsService::getAccounts($tenantId);
$kpis = GoogleAdsService::getKpis($tenantId);
$campaignPresets = GoogleAdsService::getCampaignPresets();
$policyAudits = GoogleAdsService::getPolicyShieldAudit();

$pageTitle = 'Google Ads Hub (গুগল অ্যাডস ও বুস্ট স্যুট)';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-2 sm:px-6 py-4 sm:py-6 space-y-6 min-w-0">
    <!-- Header with KPIs -->
    <?php require_once __DIR__ . '/includes/components/google/google_hub_header.php'; ?>

    <!-- Navigation Tabs (1-row horizontal scroll on mobile/tablet, full row on desktop) -->
    <div class="flex flex-nowrap overflow-x-auto items-center gap-1 sm:gap-2 border-b border-gray-200 text-xs font-bold">
        <?php
        $navTabs = [
            'accounts'      => ['label' => 'অ্যাকাউন্টস ও জিমেইল',   'icon' => 'fa-brands fa-google'],
            'campaigns'     => ['label' => 'ক্যাম্পেইন ও বুস্ট টেমপ্লেট', 'icon' => 'fa-solid fa-bullhorn'],
            'spend_roi'     => ['label' => 'খরচ ও ROAS লেজার',       'icon' => 'fa-solid fa-chart-line text-amber-500'],
            'policy_shield' => ['label' => 'পলিসি ও সেফ-শিল্ড',     'icon' => 'fa-solid fa-shield-halved text-emerald-600'],
            'guide'         => ['label' => 'সেটআপ গাইড ও টিপস',    'icon' => 'fa-solid fa-book-open text-blue-600'],
        ];
        foreach ($navTabs as $tabKey => $tabInfo):
            $isActive = ($activeTab === $tabKey);
        ?>
            <a href="google_hub.php?tab=<?php echo $tabKey; ?>"
               class="inline-flex items-center gap-1.5 py-2.5 px-3 border-b-2 transition whitespace-nowrap shrink-0 <?php echo $isActive ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">
                <i class="<?php echo $tabInfo['icon']; ?>"></i>
                <span><?php echo $tabInfo['label']; ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Active Tab Content -->
    <?php if ($activeTab === 'accounts'): ?>
        <?php require_once __DIR__ . '/includes/components/google/google_accounts_tab.php'; ?>
    <?php elseif ($activeTab === 'campaigns'): ?>
        <?php require_once __DIR__ . '/includes/components/google/google_campaigns_tab.php'; ?>
    <?php elseif ($activeTab === 'spend_roi'): ?>
        <?php require_once __DIR__ . '/includes/components/google/google_spend_tab.php'; ?>
    <?php elseif ($activeTab === 'policy_shield'): ?>
        <?php require_once __DIR__ . '/includes/components/google/google_policy_shield_tab.php'; ?>
    <?php elseif ($activeTab === 'guide'): ?>
        <?php require_once __DIR__ . '/includes/components/google/google_guide_tab.php'; ?>
    <?php endif; ?>
</div>

<script>
window.copyGoogleHubText = function (btn) {
    const text = btn?.getAttribute('data-copy') || '';
    if (!text || !navigator.clipboard) return;
    navigator.clipboard.writeText(text).then(() => {
        if (!btn) return;
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> <span class="text-emerald-600">কপি হয়েছে</span>';
        setTimeout(() => { btn.innerHTML = orig; }, 1400);
    }).catch(() => {});
};
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('addAccountModal')?.classList.add('hidden');
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
