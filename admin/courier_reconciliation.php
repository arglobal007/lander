<?php
declare(strict_types=1);

/**
 * Enterprise Tri-State Courier Reconciliation & Missing Parcel Radar
 * Reconciles Pushed vs Warehouse Scanned vs Courier In-Transit.
 * Detects discrepancies, missing parcels & generates WhatsApp claim notices.
 * Strictly < 280 lines (FAANG modular architecture).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/courier_reconciliation_service.php';
require_once __DIR__ . '/../includes/services/return_verification_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();
CourierDispatchService::ensureSchema($pdo);

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$activeTab = trim((string)($_GET['tab'] ?? 'audit'));
$selectedDate = trim((string)($_GET['date'] ?? date('Y-m-d')));
$selectedProvider = strtolower(trim((string)($_GET['provider'] ?? 'all')));

$summary = CourierReconciliationService::getReconciliationSummary($pdo, $selectedDate, $selectedProvider, $activeTenantId);
$missingParcels = CourierReconciliationService::getMissingParcels($pdo, [
    'date' => $selectedDate,
    'provider' => $selectedProvider,
    'limit' => 100
], $activeTenantId);

$claimText = CourierReconciliationService::generateClaimNote($missingParcels, $selectedProvider === 'all' ? 'Steadfast / Pathao' : $selectedProvider, $activeTenantId);

$pageTitle = 'কুরিয়ার রিকনসিলিয়েশন ও মিসিং পার্সেল রাডার';
require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-xs font-bold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-scale-balanced"></i> Anti-Fraud Logistics Radar
            </div>
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2">
                ত্রিপক্ষীয় কুরিয়ার রিকনসিলিয়েশন ও মিসিং পার্সেল রাডার
            </h1>
            <p class="text-xs text-slate-500">পুশকৃত পার্সেল vs ওয়্যারহাউস স্ক্যানড সিল vs কুরিয়ার ইন-ট্রানজিটের অমিল ও হারিয়ে যাওয়া পার্সেল অনুসন্ধান।</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="courier_hub.php" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> কুরিয়ার হাব
            </a>
            <a href="scanner_desk.php" class="px-3.5 py-2 rounded-xl border border-indigo-200 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold transition">
                <i class="fa-solid fa-barcode mr-1"></i> স্ক্যানার ডেস্ক
            </a>
            <button type="button" onclick="copyClaimNotice()" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center gap-1.5 shadow-sm transition active:scale-95">
                <i class="fa-brands fa-whatsapp text-sm"></i> <span>কুরিয়ারকে মিসিং ক্লেইম পাঠান</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-3 text-xs font-bold">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1.5">
                <label class="text-slate-500">তারিখ:</label>
                <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" class="px-3 py-1.5 rounded-xl border border-slate-300 font-semibold text-slate-800 focus:outline-none">
            </div>
            <div class="flex items-center gap-1.5">
                <label class="text-slate-500">কুরিয়ার:</label>
                <select name="provider" class="px-3 py-1.5 rounded-xl border border-slate-300 font-semibold text-slate-800 focus:outline-none">
                    <option value="all" <?= $selectedProvider === 'all' ? 'selected' : '' ?>>উভয় কুরিয়ার (Steadfast + Pathao)</option>
                    <option value="steadfast" <?= $selectedProvider === 'steadfast' ? 'selected' : '' ?>>Steadfast Courier</option>
                    <option value="pathao" <?= $selectedProvider === 'pathao' ? 'selected' : '' ?>>Pathao Aladdin</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-1.5 rounded-xl bg-slate-900 text-white hover:bg-slate-800 transition">
                ফিল্টার করুন
            </button>
            <a href="courier_reconciliation.php?date=<?= date('Y-m-d') ?>" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                আজকের দিন
            </a>
            <a href="courier_reconciliation.php?date=&provider=all" class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition">
                সকল তারিখ
            </a>
        </form>

        <span class="text-slate-500 font-medium">
            ফিল্টার তারিখ: <span class="font-bold text-slate-900"><?= htmlspecialchars($selectedDate ?: 'সকল') ?></span>
        </span>
    </div>

    <!-- Tab Navigation -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
        <a href="courier_reconciliation.php?tab=audit&date=<?= urlencode($selectedDate) ?>&provider=<?= urlencode($selectedProvider) ?>" 
           class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 <?= $activeTab === 'audit' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' ?>">
            <i class="fa-solid fa-scale-balanced"></i>
            <span>ত্রিপক্ষীয় অডিট (ইন-ট্রানজিট অমিল)</span>
            <?php if ($summary['total_missing_courier'] > 0): ?>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-rose-500 text-white"><?= $summary['total_missing_courier'] ?></span>
            <?php endif; ?>
        </a>
        <a href="courier_reconciliation.php?tab=returns&provider=<?= urlencode($selectedProvider) ?>" 
           class="px-4 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 <?= $activeTab === 'returns' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' ?>">
            <i class="fa-solid fa-arrow-rotate-left"></i>
            <span>রিটার্ন ভেরিফিকেশন ও রিস্টক রাডার</span>
        </a>
    </div>

    <?php if ($activeTab === 'audit'): ?>
        <?php require_once __DIR__ . '/includes/components/courier_audit_view.php'; ?>
    <?php else: ?>
        <?php require_once __DIR__ . '/includes/components/return_radar_view.php'; ?>
    <?php endif; ?>
</div>

<textarea id="claimNoticeText" class="hidden"><?= htmlspecialchars($claimText) ?></textarea>

<script>
function copyClaimNotice() {
    const text = document.getElementById('claimNoticeText').value;
    navigator.clipboard.writeText(text).then(() => {
        alert('✓ কুরিয়ার ম্যানেজারের হোয়াটসঅ্যাপ ক্লেইম নোটিশ ক্লিপবোর্ডে কপি হয়েছে!\n\nহোয়াটসঅ্যাপে পেস্ট করে এখনই রাইডার বা হাব ইনচার্জকে পাঠান।');
    }).catch(() => {
        prompt('নিচের লেখাটি কপি করে হোয়াটসঅ্যাপে পাঠান:', text);
    });
}

function syncSingleParcel(orderId, btn) {
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    btn.disabled = true;
    fetch('api_courier_hub.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'sync_parcel', order_id: orderId })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            alert('✓ পার্সেল স্ট্যাটাস সিঙ্ক হয়েছে: ' + (data.courier_status || 'Updated'));
            window.location.reload();
        } else {
            alert('সিঙ্ক ব্যর্থ: ' + (data.message || 'Error'));
        }
    }).catch(e => {
        alert('সার্ভার এরর: ' + e.message);
    }).finally(() => {
        btn.innerHTML = oldHtml;
        btn.disabled = false;
    });
}

function intakeSingleReturn(orderId, btn) {
    if (!confirm('আপনি কি নিশ্চিত যে এই পার্সেলটি ওয়্যারহাউসে ফেরত পেয়ে রিস্টক করতে চান?')) return;
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    btn.disabled = true;
    fetch('api_courier_reconciliation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'intake_return', order_id: orderId })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            window.location.reload();
        } else {
            alert(data.message || 'ব্যর্থ হয়েছে');
            btn.innerHTML = oldHtml;
            btn.disabled = false;
        }
    }).catch(e => {
        alert('সার্ভার এরর: ' + e.message);
        btn.innerHTML = oldHtml;
        btn.disabled = false;
    });
}

function toggleSelectAllReturns(master) {
    document.querySelectorAll('.return-checkbox').forEach(cb => cb.checked = master.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const selected = document.querySelectorAll('.return-checkbox:checked').length;
    const btn = document.getElementById('bulkIntakeBtn');
    const span = document.getElementById('selectedCount');
    if (span) span.textContent = selected;
    if (btn) btn.classList.toggle('hidden', selected === 0);
}

function bulkIntakeSelected() {
    const checked = Array.from(document.querySelectorAll('.return-checkbox:checked')).map(cb => cb.value);
    if (!checked.length || !confirm(`আপনি কি নিশ্চিত যে নির্বাচিত ${checked.length}টি পার্সেল একসাথে রিস্টক ইনটেক করতে চান?`)) return;
    const btn = document.getElementById('bulkIntakeBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> প্রসেস হচ্ছে...';
    fetch('api_courier_reconciliation.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'bulk_intake', 'order_ids[]': checked })
    }).then(r => r.json()).then(data => {
        if (data.success) {
            alert('✓ ' + data.message);
            window.location.reload();
        } else {
            alert(data.message || 'ব্যর্থ হয়েছে');
            btn.disabled = false;
            btn.innerHTML = `<i class="fa-solid fa-check-double mr-1"></i> সিলেক্টেড রিস্টক ইনটেক (${checked.length})`;
        }
    }).catch(e => {
        alert('সার্ভার এরর: ' + e.message);
        btn.disabled = false;
    });
}

function copyOverdueClaimNotice() {
    const text = document.getElementById('overdueClaimText')?.value || '';
    if (!text) { alert('কোনো বকেয়া রিটার্ন পার্সেল নেই।'); return; }
    navigator.clipboard.writeText(text).then(() => {
        alert('✓ বকেয়া রিটার্ন ক্ষতিপূরণ দাবির নোটিশ ক্লিপবোর্ডে কপি হয়েছে!\n\nহোয়াটসঅ্যাপে পেস্ট করে কুরিয়ার ম্যানেজারকে পাঠান।');
    }).catch(() => {
        prompt('নিচের লেখাটি কপি করে হোয়াটসঅ্যাপে পাঠান:', text);
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
