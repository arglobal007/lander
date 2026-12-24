<?php
/**
 * facebook_hub.php - Meta Business Suite Omnichannel Hub Controller
 * Strictly enforces FAANG modular architecture & 200-300 lines limit (Global Rule 3).
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

$tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

require_once __DIR__ . '/../includes/services/facebook_service.php';
require_once __DIR__ . '/../includes/services/facebook_commerce_service.php';

$activeTab = $_GET['tab'] ?? 'inbox';
$tabAliases = ['quick' => 'replies', 'staff' => 'access'];
$activeTab = $tabAliases[$activeTab] ?? $activeTab;
$activePageId = !empty($_GET['page_id']) ? (int)$_GET['page_id'] : null;
$activeEmployeeId = !empty($_GET['employee_id']) ? (int)$_GET['employee_id'] : null;
$activePage = $activePageId ? FacebookService::getPage($activePageId, $tenantId) : null;

$db = baby_katha_db();
$empStmt = $db->prepare("SELECT id, name, email FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY name ASC");
$empStmt->execute([$tenantId]);
$allEmployees = $empStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$empFilterPageIds = null;
if ($activeEmployeeId) {
    $empAssigned = FacebookService::getAssignedPages($activeEmployeeId);
    $empFilterPageIds = !empty($empAssigned) ? array_column($empAssigned, 'id') : [-1];
}

$currentAdmin = baby_katha_current_admin() ?? [];
$isPartnerUser = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
$partnerScopeId = $isPartnerUser ? (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']) : 0;

// Collect Hub Data
$pages = FacebookService::getPages($tenantId);

if ($isPartnerUser && $partnerScopeId > 0) {
    require_once __DIR__ . '/../includes/services/employee_page_assignment_service.php';
    $partnerAllowedPages = EmployeePageAssignmentService::getPartnerAllowedFbPages($db, $partnerScopeId, $tenantId);
    $partnerPageIds = array_map(static fn($p) => (int)$p['id'], $partnerAllowedPages);
    $pages = array_values(array_filter($pages, static fn($p) => in_array((int)$p['id'], $partnerPageIds, true)));
    $empFilterPageIds = !empty($partnerPageIds) ? $partnerPageIds : [-1];
    if ($activePageId && !in_array($activePageId, $partnerPageIds, true)) {
        $activePageId = !empty($partnerPageIds) ? $partnerPageIds[0] : null;
    }
}
$kpis = FacebookService::getKpis($tenantId, $activePageId);
$conversations = FacebookService::getConversations($tenantId, $activePageId, '', $empFilterPageIds);
$posts = FacebookService::getPosts($tenantId, $activePageId);
$comments = FacebookService::getComments($tenantId, $activePageId);
$rules = FacebookService::getRules($tenantId, $activePageId);
$quickReplies = FacebookService::getQuickReplies($tenantId);

$pageTitle = 'Facebook Hub (মেটা বিজনেস স্যুট)';
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 space-y-6">
    <!-- Top Bar with Page Switcher & FAANG KPIs -->
    <?php require_once __DIR__ . '/includes/components/facebook/fb_hub_header.php'; ?>

    <!-- Navigation Tabs (Single-row on Desktop, horizontal scroll on Mobile/Tablet) -->
    <div id="fb-hub-nav-tabs" class="flex flex-nowrap overflow-x-auto items-center gap-1 sm:gap-1.5 border-b border-gray-200 text-xs font-bold whitespace-nowrap">
        <?php
        $navTabs = [
            'inbox'    => ['label' => 'মেসেঞ্জার ইনবক্স', 'icon' => 'fa-solid fa-message'],
            'pages'    => ['label' => 'পেজ ও কানেকশন',   'icon' => 'fa-brands fa-facebook'],
            'posts'    => ['label' => 'পোস্ট ও শিডিউলার',  'icon' => 'fa-solid fa-pen-to-square'],
            'comments' => ['label' => 'কমেন্ট ও লিড শিল্ড', 'icon' => 'fa-solid fa-comments'],
            'ai'       => ['label' => 'AI অটো-পাইলট',    'icon' => 'fa-solid fa-wand-magic-sparkles text-purple-600'],
            'rules'    => ['label' => 'অটো-রিপ্লাই রুলস',   'icon' => 'fa-solid fa-bolt text-amber-500'],
            'replies'  => ['label' => 'কুইক রিপ্লাই',     'icon' => 'fa-solid fa-reply'],
            'access'   => ['label' => 'কর্মী অ্যাক্সেস',    'icon' => 'fa-solid fa-users-gear'],
        ];
        foreach ($navTabs as $tabKey => $tabInfo):
            $isActive = ($activeTab === $tabKey);
        ?>
            <button type="button" onclick="window.switchFbTab('<?= $tabKey ?>')" class="py-2.5 px-3 inline-flex items-center gap-1.5 border-b-2 transition whitespace-nowrap shrink-0 <?= $isActive ? 'border-blue-600 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' ?>">
                <i class="<?= $tabInfo['icon'] ?>"></i>
                <?= htmlspecialchars($tabInfo['label']) ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Tab Panels Container -->
    <div class="tab-content-container">
        <div id="tab-panel-inbox" class="<?= $activeTab === 'inbox' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_inbox.php'; ?>
        </div>

        <div id="tab-panel-pages" class="<?= $activeTab === 'pages' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_pages.php'; ?>
        </div>

        <div id="tab-panel-posts" class="<?= $activeTab === 'posts' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_posts.php'; ?>
        </div>

        <div id="tab-panel-comments" class="<?= $activeTab === 'comments' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_comments.php'; ?>
        </div>

        <div id="tab-panel-ai" class="<?= $activeTab === 'ai' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_ai.php'; ?>
        </div>

        <div id="tab-panel-rules" class="<?= $activeTab === 'rules' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_rules.php'; ?>
        </div>

        <div id="tab-panel-replies" class="<?= $activeTab === 'replies' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_replies.php'; ?>
        </div>

        <div id="tab-panel-access" class="<?= $activeTab === 'access' ? '' : 'hidden' ?>">
            <?php require_once __DIR__ . '/includes/components/facebook/fb_tab_access.php'; ?>
        </div>
    </div>
</div>

<!-- 1-Click Order From Chat Modal -->
<?php require_once __DIR__ . '/includes/components/facebook/fb_order_modal.php'; ?>
<?php require_once __DIR__ . '/../includes/components/meta_token_modal.php'; ?>

<!-- Client-side Audio Chime -->
<audio id="fb-inbox-chime" preload="auto">
    <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/DCciUFLI7U7717LAkrhNPtu4EtDCiBz+3AeykMKYPP7r+AMg0pg8/uv4AyDSmDz+6/gDIMKYPP7r+AMg0p" type="audio/wav">
</audio>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/modules/fb_inbox_media_helper.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/fb_inbox_sync_helper.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/fb_pages_list_helper.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/facebook_hub.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/facebook_hub_ai.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/meta_token_manager.js?v=<?= $appVer ?>"></script>
<script>
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.getElementById('metaTokenModal')?.classList.add('hidden');
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
