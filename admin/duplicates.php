<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/duplicate_service.php';

baby_katha_require_admin();
$pdo = baby_katha_db();

if (empty($_SESSION['dup_csrf'])) {
    $_SESSION['dup_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['dup_csrf'];
$message = null;
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedCsrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($csrfToken, $submittedCsrf)) {
        $message = 'নিরাপত্তা ত্রুটি: ইনভ্যালিড রিকোয়েস্ট টোকেন।';
        $msgType = 'error';
    } else {
        $activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        $action = (string)($_POST['action'] ?? '');
        $dupId = (int)($_POST['dup_id'] ?? 0);
        $priId = (int)($_POST['pri_id'] ?? 0);
        $priOrderNo = (string)($_POST['pri_order_no'] ?? '');

        if ($action === 'cancel' && $dupId > 0) {
            if (DuplicateService::cancel_duplicate($pdo, $dupId, $priOrderNo, $activeTenantId)) {
                $message = "ডুপ্লিকেট অর্ডার #{$dupId} সফলভাবে বাতিল করা হয়েছে।";
                $msgType = 'success';
            }
        } elseif ($action === 'merge' && $dupId > 0 && $priId > 0) {
            if (DuplicateService::merge_to_primary($pdo, $dupId, $priId, $activeTenantId)) {
                $message = "অর্ডার সফলভাবে মার্জ করা হয়েছে এবং মূল অর্ডারে যুক্ত হয়েছে।";
                $msgType = 'success';
            }
        } elseif ($action === 'dismiss' && $dupId > 0) {
            if (DuplicateService::dismiss_warning($pdo, $dupId, $activeTenantId)) {
                $message = "অর্ডার #{$dupId} সফলভাবে মূল অর্ডার প্যানেলে পাঠানো হয়েছে এবং বৈধ হিসেবে অন্তর্ভুক্ত করা হলো।";
                $msgType = 'success';
            }
        }
    }
}

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$clusters = DuplicateService::get_duplicate_clusters($pdo, $activeTenantId);
$totalDups = count($clusters);
$estSavedLoss = $totalDups * 130; // ৳130 avg return loss

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-6">
    <!-- Header Title -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                <i class="fa-solid fa-clone text-orange-600"></i> সন্দেহ বক্স — ডুপ্লিকেট অর্ডার রিভিউ
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                একই ক্রেতার সম্ভাব্য ডুপ্লিকেট ও ফেক অর্ডার পাশাপাশি তুলনা করে মার্জ বা বাতিল করুন।
            </p>
        </div>
        <a href="orders.php" class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 shadow-sm transition">
            <i class="fa-solid fa-arrow-left"></i> অর্ডার তালিকায় ফিরুন
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500 tracking-wider">পেন্ডিং ডুপ্লিকেট কেস</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-0.5"><?php echo number_format($totalDups); ?> টি</h3>
            </div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500 tracking-wider">রিস্ক প্রটেকশন</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-0.5">অ্যাক্টিভ (সচল)</h3>
            </div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-bangladeshi-taka-sign"></i>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500 tracking-wider">সম্ভাব্য সেভড কুরিয়ার ফি</p>
                <h3 class="text-2xl font-bold text-blue-600 mt-0.5">৳<?php echo number_format($estSavedLoss); ?></h3>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-xl text-sm font-medium <?php echo $msgType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : ($msgType === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-blue-50 text-blue-800 border border-blue-200'); ?>">
            <i class="fa-solid <?php echo $msgType === 'success' ? 'fa-circle-check' : 'fa-circle-info'; ?> mr-2"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- Duplicates Clusters List -->
    <?php if (empty($clusters)): ?>
        <div class="bg-white rounded-2xl border border-dashed border-gray-300 p-12 text-center shadow-sm">
            <div class="w-16 h-16 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <h3 class="text-lg font-bold text-gray-900">অভিনন্দন! কোনো ডুপ্লিকেট অর্ডার পেন্ডিং নেই।</h3>
            <p class="text-sm text-gray-500 mt-1">সব কাস্টমার অর্ডার নিখুঁত ও ইউনিকভাবে প্রসেস হচ্ছে।</p>
        </div>
    <?php else: ?>
        <?php require __DIR__ . '/includes/components/duplicates/duplicate_clusters_view.php'; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
