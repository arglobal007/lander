<?php
declare(strict_types=1);

/**
 * Marketing Portal: Smart UTM & Campaign Link Builder Controller
 * Strictly < 50 lines.
 */

$pageTitle = 'স্মার্ট UTM ক্যাম্পেইন লিঙ্ক বিল্ডার';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/services/marketing_portal_service.php';

$pdo = baby_katha_db();
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$utmLinks = MarketingPortalService::getUtmLinks($pdo, 50, $activeTenantId);

// Get available landing pages for active tenant
$landingPages = [];
try {
    $lpCond = MarketingPortalService::getTenantClause('', $activeTenantId);
    $lpStmt = $pdo->query("SELECT id, title, slug, filename FROM landing_pages WHERE {$lpCond} AND status = 'active' ORDER BY id DESC LIMIT 30");
    if ($lpStmt) {
        $landingPages = $lpStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $landingPages = [];
}

$csrfToken = marketing_csrf_token();
?>

<main class="p-4 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/components/utm_view.php'; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
