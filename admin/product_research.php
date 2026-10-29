<?php
declare(strict_types=1);

/**
 * Winning Product Research & Market Intelligence Controller
 * Strictly modular (< 130 lines, FAANG Rule 3)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/orders_service.php';
require_once __DIR__ . '/../includes/services/product_research_service.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$pageTitle = lander_t('nav_product_research', 'Winning Product Research Radar', 'উইনিং প্রোডাক্ট রিসার্চ রাডার');
$currentAdminScript = 'product_research.php';

// Handle AJAX / Form Submissions
if (isset($_GET['action']) && $_GET['action'] === 'dossier') {
    header('Content-Type: application/json; charset=utf-8');
    require_once __DIR__ . '/../includes/services/product_dossier_service.php';
    $kw = trim((string)($_GET['q'] ?? ''));
    $cat = trim((string)($_GET['cat'] ?? ''));
    echo json_encode(['success' => true, 'data' => ProductDossierService::getDossier($kw, $cat)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    baby_katha_require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        header('Content-Type: application/json; charset=utf-8');
        $id = (int)($_POST['id'] ?? 0);
        $res = ProductResearchService::deleteResearch($pdo, $tenantId, $id);
        echo json_encode(['success' => $res]);
        exit;
    }

    if ($action === 'save') {
        try {
            ProductResearchService::saveResearch($pdo, $tenantId, $_POST);
            header("Location: product_research.php?saved=1");
            exit;
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
        }
    }
}

$statusFilter = $_GET['status'] ?? 'all';
$researches = ProductResearchService::getResearches($pdo, $tenantId, $statusFilter);
$categoryBenchmarks = ProductResearchService::getCategoryRtoBenchmarks($pdo, $tenantId);

require_once __DIR__ . '/includes/header.php';
?>

<div class="flex-1 flex overflow-hidden">
    <!-- Admin Sidebar -->
    <?php require_once __DIR__ . '/includes/components/sidebar.php'; ?>

    <!-- Main Workspace Content -->
    <main class="flex-1 overflow-y-auto bg-slate-50 p-4 sm:p-6 lg:p-8">
        <div class="max-w-7xl mx-auto space-y-6">
            <?php if (!empty($errorMsg)): ?>
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span><?= htmlspecialchars($errorMsg) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($_GET['saved'])): ?>
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span><?= lander_t('saved_success', 'Product research successfully saved to your Winner Vault!', 'প্রোডাক্ট রিসার্চ সফলভাবে উইনার ভল্টে সংরক্ষিত হয়েছে!') ?></span>
                    </div>
                    <a href="product_research.php" class="text-emerald-700 hover:underline">✕</a>
                </div>
            <?php endif; ?>

            <?php require_once __DIR__ . '/includes/components/product_research_view.php'; ?>
        </div>
    </main>
</div>

<!-- Dedicated Client Behavior Asset & Modular Engines -->
<script src="assets/js/modules/research_donut_chart.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/modules/research_donut_chart.js') ?: time()) ?>"></script>
<script src="assets/js/modules/research_ai_copy_engine.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/modules/research_ai_copy_engine.js') ?: time()) ?>"></script>
<script src="assets/js/modules/research_sourcing_engine.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/modules/research_sourcing_engine.js') ?: time()) ?>"></script>
<script src="assets/js/modules/research_vault_manager.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/modules/research_vault_manager.js') ?: time()) ?>"></script>
<script src="assets/js/modules/research_dossier_engine.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/modules/research_dossier_engine.js') ?: time()) ?>"></script>
<script src="assets/js/modules/research_reverse_planner.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/modules/research_reverse_planner.js') ?: time()) ?>"></script>
<script src="assets/js/product_research.js?v=<?= (string)(filemtime(__DIR__ . '/assets/js/product_research.js') ?: time()) ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

