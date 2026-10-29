<?php
declare(strict_types=1);

/**
 * Sector 3: Employee Customer Follow-up & CRM Pipeline Desk
 * Smart Dual-Tab (🔥 CRM Lead Retargeting vs 📞 Legacy Customer Recall)
 * 
 * Strict Line Limit: < 120 lines (FAANG Modular Rule)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/recall_service.php';
require_once __DIR__ . '/../includes/services/crm_lead_service.php';
require_once __DIR__ . '/../includes/services/inbox_checkout_service.php';

$employeeData = baby_katha_require_employee();
$pdo = baby_katha_db();
$tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

RecallService::ensureSchema($pdo);
CrmLeadService::ensureSchema($pdo);
$products = InboxCheckoutService::searchProducts($pdo, $tenantId, '', 20);

$pageTitle = 'কাস্টমার ফলো-আপ ও সিআরএম পাইপলাইন | Employee Desk';
$isAdminRecallMode = false;
$recallEmployees = [];
$activeTab = trim((string)($_GET['tab'] ?? 'crm'));
if (!in_array($activeTab, ['crm', 'recall'], true)) {
    $activeTab = 'crm';
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="w-full max-w-7xl mx-auto space-y-4">
    <!-- Top Desk Mode Switcher Tabs -->
    <div class="bg-white dark:bg-slate-900 p-2 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-2xs flex items-center justify-between gap-2">
        <div class="flex items-center gap-1.5">
            <a href="followups.php?tab=crm" 
               class="px-4 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 <?= $activeTab === 'crm' ? 'bg-purple-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-750' ?>">
                <i class="fa-solid fa-fire text-amber-300"></i>
                <span>সিআরএম লিড পাইপলাইন</span>
            </a>
            <a href="followups.php?tab=recall" 
               class="px-4 py-2 rounded-xl text-xs font-black transition flex items-center gap-2 <?= $activeTab === 'recall' ? 'bg-purple-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-750' ?>">
                <i class="fa-solid fa-phone-volume text-sky-300"></i>
                <span>কাস্টমার রিকল ডেস্ক</span>
            </a>
        </div>
        <div class="hidden sm:flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500 font-bold px-2">
            <span>স্টাফ: <?= htmlspecialchars((string)($employeeData['name'] ?? 'Employee')) ?></span>
        </div>
    </div>

    <!-- Active Tab Content -->
    <?php if ($activeTab === 'crm'): ?>
        <?php require __DIR__ . '/includes/components/employee_crm_view.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/../includes/components/recall_board_view.php'; ?>
    <?php endif; ?>
</div>

<!-- Modals & Component Injections -->
<?php require_once __DIR__ . '/../includes/components/crm_modals.php'; ?>
<?php require_once __DIR__ . '/../admin/includes/components/crm_convert_modal.php'; ?>
<?php require_once __DIR__ . '/../admin/includes/components/crm_lead_drawer.php'; ?>
<?php require_once __DIR__ . '/../admin/includes/components/crm_broadcast_modal.php'; ?>

<!-- Client Scripts -->
<script>
    window.CRM_API_ENDPOINT = '../admin/api_crm_pipeline.php';
</script>
<script src="../assets/js/crm_actions.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_actions.js') ?: time() ?>"></script>
<script src="../assets/js/modules/crm_drawer_renderer.js?v=<?= filemtime(__DIR__ . '/../assets/js/modules/crm_drawer_renderer.js') ?: time() ?>"></script>
<script src="../assets/js/crm_drawer.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_drawer.js') ?: time() ?>"></script>
<script src="../assets/js/crm_broadcast.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_broadcast.js') ?: time() ?>"></script>
<?php if ($activeTab === 'crm'): ?>
<script src="../assets/js/crm_pipeline.js?v=<?= filemtime(__DIR__ . '/../assets/js/crm_pipeline.js') ?: time() ?>"></script>
<?php else: ?>
<script src="../assets/js/recall_center.js?v=<?= filemtime(__DIR__ . '/../assets/js/recall_center.js') ?: time() ?>"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
