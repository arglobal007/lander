<?php
declare(strict_types=1);

/**
 * Superadmin Subscription Billing & Auto-Lock Command Center
 * Manages SaaS monthly fees, payment recording, grace periods, and merchant lock status.
 * Strictly under 170 lines complying with modular guidelines (Rule 3).
 * 
 * @version 1.1.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/../includes/services/platform_billing_service.php';
require_once __DIR__ . '/../includes/services/merchant_payment_request_service.php';

superadmin_require();
$pdo = baby_katha_db();

$feedback = '';
$feedbackType = 'success';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('superadmin_require_csrf')) {
        superadmin_require_csrf();
    }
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
    } elseif ($action === 'resolve_payment_request') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $decision = trim((string)($_POST['decision'] ?? 'reject'));
        $res = MerchantPaymentRequestService::resolveRequest($pdo, $reqId, $decision);
        $feedback = (string)$res['message'];
        $feedbackType = !empty($res['success']) ? 'success' : 'error';
    }
}

$filter = trim((string)($_GET['filter'] ?? 'all'));
$overview = PlatformBillingService::getOverview($pdo);
$tenants = PlatformBillingService::getTenantsBilling($pdo, $filter);
$pendingRequests = MerchantPaymentRequestService::getPendingRequests($pdo);

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6" x-data="{ payModal: false, selectedTenant: null }">
    <!-- Header Banner -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-slate-900 p-5 rounded-2xl border border-slate-800 shadow-xl">
        <div>
            <h1 class="text-xl font-black text-white flex items-center gap-2">
                <span>💳 সাবস্ক্রিপশন ও মার্চেন্ট বিলিং হাব</span>
            </h1>
            <p class="text-xs text-slate-400 mt-1">মার্চেন্টদের মাসিক প্ল্যাটফর্ম ফি ট্র্যাকিং, অটো-রিমাইন্ডার এবং ড্যাশবোর্ড লক ইঞ্জিন</p>
        </div>
        <div class="px-4 py-2 bg-slate-950 rounded-xl border border-slate-800 text-xs">
            <span class="text-slate-400">আনুমানিক প্ল্যাটফর্ম MRR:</span>
            <span class="text-emerald-400 font-black ml-1 text-sm font-mono">৳ <?= number_format($overview['mrr']) ?>/মাস</span>
        </div>
    </div>

    <?php if ($feedback !== ''): ?>
        <div class="p-3.5 rounded-xl border text-xs font-semibold flex items-center gap-2 <?= $feedbackType === 'success' ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400' : 'bg-rose-500/10 border-rose-500/30 text-rose-400' ?>">
            <i class="fa-solid <?= $feedbackType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
            <?= htmlspecialchars($feedback) ?>
        </div>
    <?php endif; ?>

    <?php require __DIR__ . '/includes/components/billing_pending_requests.php'; ?>

    <!-- 4 High-Level Metric Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-emerald-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মাসিক সম্ভাব্য আয় (MRR)</p>
            <h3 class="text-2xl font-black text-emerald-400 mt-1 font-mono">৳ <?= number_format($overview['mrr']) ?></h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">সক্রিয় মার্চেন্টদের সাবস্ক্রিপশন</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-blue-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">মোট মার্চেন্ট স্টোর</p>
            <h3 class="text-2xl font-black text-white mt-1"><?= number_format($overview['total_merchants']) ?> টি</h3>
            <p class="text-[11px] text-blue-400 mt-0.5 font-semibold">অনবোর্ডকৃত ক্লায়েন্ট শপ</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-amber-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">বিল বকেয়া স্টোর</p>
            <h3 class="text-2xl font-black text-amber-400 mt-1"><?= number_format($overview['due_merchants']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">গ্রেইস পিরিয়ড বা বকেয়া আছে</p>
        </div>
        <div class="bg-slate-900 p-4 rounded-2xl border border-slate-800 border-l-4 border-l-rose-500 shadow-lg">
            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">সাসপেন্ডেড / লকড</p>
            <h3 class="text-2xl font-black text-rose-400 mt-1"><?= number_format($overview['suspended']) ?> টি</h3>
            <p class="text-[11px] text-slate-400 mt-0.5 font-semibold">বিল বকেয়ায় ড্যাশবোর্ড লক</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="flex items-center gap-2 border-b border-slate-800 pb-2">
        <a href="?filter=all" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition <?= $filter === 'all' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">সব মার্চেন্ট (<?= $overview['total_merchants'] ?>)</a>
        <a href="?filter=due" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition <?= $filter === 'due' ? 'bg-amber-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">⚠️ বিল বকেয়া (<?= $overview['due_merchants'] ?>)</a>
        <a href="?filter=suspended" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition <?= $filter === 'suspended' ? 'bg-rose-500 text-white shadow-md' : 'text-slate-400 hover:text-white bg-slate-900' ?>">🔒 সাসপেন্ডেড (<?= $overview['suspended'] ?>)</a>
    </div>

    <!-- Tenants Billing Table Component -->
    <?php require_once __DIR__ . '/includes/billing/tenants_billing_table.php'; ?>

    <!-- Modal: Record Payment Component -->
    <?php require_once __DIR__ . '/includes/billing/record_payment_modal.php'; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
