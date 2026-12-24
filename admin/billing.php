<?php
declare(strict_types=1);

/**
 * Controller: SaaS Subscription & Merchant Billing Hub
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 140 lines (Rule 3 compliant).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/platform_billing_service.php';
require_once __DIR__ . '/../includes/services/tenant_service.php';

baby_katha_require_admin();
baby_katha_start_session();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

$pdo = baby_katha_db();
PlatformBillingService::ensureSchema($pdo);

$currentAdmin = baby_katha_current_admin() ?? [];
$adminEmail = strtolower(trim((string)($currentAdmin['email'] ?? '')));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

$isMaster = ($activeTenantId === 1 || $adminEmail === 'aminurverifyfbid@gmail.com');

if (empty($_SESSION['billing_csrf_token'])) {
    $_SESSION['billing_csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['billing_csrf_token'];

$feedback = '';
$feedbackType = 'success';

// Handle Master Admin POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isMaster) {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    if ($submittedCsrf !== '' && hash_equals($csrfToken, $submittedCsrf)) {
        $action = trim((string)($_POST['action'] ?? ''));

        if ($action === 'record_payment') {
            $tenantId = (int)($_POST['tenant_id'] ?? 0);
            $amount = (float)($_POST['amount'] ?? 0);
            $method = trim((string)($_POST['method'] ?? 'bKash'));
            $trxId = trim((string)($_POST['trx_id'] ?? ''));
            $nextDue = trim((string)($_POST['next_due_date'] ?? ''));
            $notes = trim((string)($_POST['notes'] ?? ''));

            if ($tenantId > 1 && $amount > 0) {
                $ok = PlatformBillingService::recordPayment($pdo, $tenantId, $amount, $method, $trxId, $nextDue, $notes);
                $feedback = $ok ? 'পেমেন্ট সফলভাবে রেকর্ড হয়েছে এবং মার্চেন্ট আনলক করা হয়েছে!' : 'পেমেন্ট রেকর্ড ব্যর্থ হয়েছে।';
                $feedbackType = $ok ? 'success' : 'error';
            }
        } elseif ($action === 'toggle_status') {
            $tenantId = (int)($_POST['tenant_id'] ?? 0);
            $newStatus = trim((string)($_POST['new_status'] ?? 'active'));
            if ($tenantId > 1) {
                $fee = (float)($_POST['fee'] ?? 2000);
                $due = trim((string)($_POST['due_date'] ?? ''));
                $ok = PlatformBillingService::updateSettings($pdo, $tenantId, $fee, $due, $newStatus);
                $feedback = $ok ? 'মার্চেন্ট স্ট্যাটাস সফলভাবে আপডেট হয়েছে!' : 'স্ট্যাটাস আপডেট ব্যর্থ হয়েছে।';
                $feedbackType = $ok ? 'success' : 'error';
            }
        }
    }
}

$pageTitle = $isMaster ? 'মার্চেন্ট সাবস্ক্রিপশন ও বিলিং হাব' : 'আমার স্টোর সাবস্ক্রিপশন ও বিলিং';

$viewTenantId = isset($_GET['view_tenant']) ? (int)$_GET['view_tenant'] : 0;

if ($isMaster && $viewTenantId > 1) {
    $tenantData = TenantService::getTenantById($pdo, $viewTenantId) ?? [];
    $tenantGuard = PlatformBillingService::checkTenantGuard($pdo, $viewTenantId);
    $paymentHistory = PlatformBillingService::getTenantHistory($pdo, $viewTenantId);

    $statsStmt = $pdo->prepare("SELECT COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_revenue FROM orders WHERE tenant_id = ? AND deleted_at IS NULL");
    $statsStmt->execute([$viewTenantId]);
    $storeStats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_orders' => 0, 'total_revenue' => 0];
    $pageTitle = 'বিলিং ও রিসিট হিস্ট্রি: ' . ($tenantData['name'] ?? "Store {$viewTenantId}");
} elseif ($isMaster) {
    $filter = trim((string)($_GET['filter'] ?? 'all'));
    $overview = PlatformBillingService::getOverview($pdo);
    $tenants = PlatformBillingService::getTenantsBilling($pdo, $filter);
} else {
    $tenantData = TenantService::getTenantById($pdo, $activeTenantId) ?? [];
    $tenantGuard = PlatformBillingService::checkTenantGuard($pdo, $activeTenantId);
    $paymentHistory = PlatformBillingService::getTenantHistory($pdo, $activeTenantId);

    $statsStmt = $pdo->prepare("SELECT COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_revenue FROM orders WHERE tenant_id = ? AND deleted_at IS NULL");
    $statsStmt->execute([$activeTenantId]);
    $storeStats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_orders' => 0, 'total_revenue' => 0];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-7xl mx-auto px-3 sm:px-6 py-6 pb-20 md:pb-6 space-y-6">
    <?php if ($feedback !== ''): ?>
        <div class="p-3.5 rounded-xl border text-xs font-semibold flex items-center gap-2 <?= $feedbackType === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700' : 'bg-rose-500/10 border-rose-500/30 text-rose-700' ?>">
            <i class="fa-solid <?= $feedbackType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-circle-exclamation text-rose-600' ?>"></i>
            <?= htmlspecialchars($feedback) ?>
        </div>
    <?php endif; ?>

    <?php
        if ($isMaster && $viewTenantId > 1) {
            echo '<div class="mb-2"><a href="billing.php" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-700 shadow-2xs hover:bg-slate-50 transition"><i class="fa-solid fa-arrow-left"></i> মাস্টার হাব-এ ফিরুন</a></div>';
            require __DIR__ . '/includes/components/billing/billing_merchant_view.php';
        } elseif ($isMaster) {
            require __DIR__ . '/includes/components/billing/billing_master_view.php';
        } else {
            require __DIR__ . '/includes/components/billing/billing_merchant_view.php';
        }
    ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
