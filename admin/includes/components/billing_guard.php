<?php
declare(strict_types=1);

/**
 * Tenant Billing Guard Banner & Soft/Hard Suspension Overlay
 * Automatically warns or restricts access for merchants with overdue platform subscriptions.
 * 
 * Line limit: < 120 lines
 */

if (!isset($pdo) || !function_exists('baby_katha_current_tenant_id')) {
    return;
}

$tenantId = baby_katha_current_tenant_id();
if ($tenantId <= 1) {
    return; // Master store never warned/locked
}

require_once __DIR__ . '/../../../includes/services/platform_billing_service.php';
$guard = PlatformBillingService::checkTenantGuard($pdo, $tenantId);

if ($guard['status'] === 'active') {
    return;
}
?>

<?php if (!empty($guard['locked'])): ?>
    <!-- Hard Suspension Modal / Lock Screen -->
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/90 backdrop-blur-md">
        <div class="bg-white rounded-3xl p-6 md:p-8 max-w-lg w-full shadow-2xl border border-rose-200 text-center space-y-5">
            <div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-2xl flex items-center justify-center text-3xl mx-auto shadow-inner">
                <i class="fa-solid fa-lock"></i>
            </div>
            <div>
                <h3 class="text-xl font-black text-gray-900">ড্যাশবোর্ড সাময়িক স্থগিত রয়েছে</h3>
                <p class="text-xs text-gray-600 mt-2 leading-relaxed">
                    <?= htmlspecialchars($guard['message'] ?? 'আপনার মাসিক প্ল্যাটফর্ম সাবস্ক্রিপশন ফি বকেয়া থাকায় ড্যাশবোর্ড সাময়িকভাবে স্থগিত রাখা হয়েছে।') ?>
                </p>
            </div>
            
            <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200 text-left text-xs space-y-2">
                <div class="flex justify-between items-center text-gray-700">
                    <span class="font-bold">মাসিক সাবস্ক্রিপশন ফি:</span>
                    <span class="font-black text-rose-600 text-sm">৳ <?= number_format((float)($guard['fee'] ?? 2000)) ?></span>
                </div>
                <div class="flex justify-between items-center text-gray-700">
                    <span class="font-bold">বিলিং ডেট:</span>
                    <span class="font-mono text-gray-800"><?= htmlspecialchars((string)($guard['due_date'] ?? 'N/A')) ?></span>
                </div>
                <div class="pt-2 border-t border-gray-200 text-[11px] text-gray-500">
                    <p class="font-semibold text-gray-700">পেমেন্ট মেথড (bKash / Nagad Send Money):</p>
                    <p class="font-mono font-bold text-gray-900 mt-0.5">01700-000000</p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 pt-2">
                <a href="https://wa.me/8801700000000?text=<?= urlencode('হ্যালো সুপার-অ্যাডমিন, আমার স্টোর #' . $tenantId . ' এর সাবস্ক্রিপশন ফি পেমেন্ট করেছি। TrxID: ') ?>" target="_blank" class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs transition shadow-md flex items-center justify-center gap-2">
                    <i class="fa-brands fa-whatsapp text-sm"></i> পেমেন্ট জানিয়ে আনলক করুন
                </a>
                <a href="logout.php" class="py-3 px-4 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold text-xs transition">
                    লগআউট
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <!-- Due / Grace Period Warning Banner -->
    <div class="mb-6 p-4 rounded-2xl border shadow-sm flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 <?= $guard['status'] === 'overdue' ? 'bg-rose-50 border-rose-200 text-rose-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?>">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center text-base <?= $guard['status'] === 'overdue' ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-600' ?>">
                <i class="fa-solid <?= $guard['status'] === 'overdue' ? 'fa-circle-exclamation' : 'fa-clock' ?>"></i>
            </div>
            <div>
                <p class="text-xs font-bold"><?= htmlspecialchars($guard['message']) ?></p>
                <p class="text-[11px] text-gray-600 mt-0.5">মাসিক ফি: <b>৳ <?= number_format((float)($guard['fee'] ?? 2000)) ?></b> | শেষ সময়: <b><?= htmlspecialchars((string)($guard['due_date'] ?? 'N/A')) ?></b></p>
            </div>
        </div>
        <a href="https://wa.me/8801700000000?text=<?= urlencode('হ্যালো, আমার স্টোর #' . $tenantId . ' এর সাবস্ক্রিপশন ফি পরিশোধ করতে চাই।') ?>" target="_blank" class="px-3.5 py-1.5 rounded-xl font-bold text-xs shadow-sm transition whitespace-nowrap <?= $guard['status'] === 'overdue' ? 'bg-rose-600 hover:bg-rose-500 text-white' : 'bg-amber-600 hover:bg-amber-500 text-white' ?>">
            <i class="fa-solid fa-credit-card mr-1"></i> বিল পরিশোধ করুন
        </a>
    </div>
<?php endif; ?>
