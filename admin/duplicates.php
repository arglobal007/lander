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

        $empId = (int)($_POST['employee_id'] ?? 0);
        $targetOrderId = (int)($_POST['target_order_id'] ?? 0);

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
        } elseif ($action === 'delete_primary' && $priId > 0 && $dupId > 0) {
            if (DuplicateService::delete_primary_and_keep_duplicate($pdo, $priId, $dupId, $empId > 0 ? $empId : null, $activeTenantId)) {
                $message = "পূর্ববর্তী অর্ডার #{$priId} ডিলিট করা হয়েছে এবং নতুন অর্ডার #{$dupId} সক্রিয় রাখা হয়েছে।";
                if ($empId > 0) {
                    $message .= " অর্ডারটি নির্দিষ্ট কর্মচারীকে সফলভাবে অ্যাসাইন করা হলো।";
                }
                $msgType = 'success';
            }
        } elseif ($action === 'delete_duplicate' && $dupId > 0) {
            if (DuplicateService::delete_duplicate($pdo, $dupId, $empId > 0 ? $empId : null, $activeTenantId, $priId > 0 ? $priId : null)) {
                $message = "ডুপ্লিকেট অর্ডার #{$dupId} ট্র্যাশে পাঠানো হয়েছে এবং মূল অর্ডার সক্রিয় রাখা হয়েছে।";
                if ($empId > 0 && $priId > 0) {
                    $message .= " মূল অর্ডারটি নির্দিষ্ট কর্মচারীকে সফলভাবে অ্যাসাইন করা হলো।";
                }
                $msgType = 'success';
            }
        } elseif ($action === 'assign_employee' && $targetOrderId > 0 && $empId > 0) {
            if (DuplicateService::assign_order_employee($pdo, $targetOrderId, $empId, $activeTenantId)) {
                $message = "অর্ডার #{$targetOrderId} সফলভাবে কর্মচারীকে অ্যাসাইন করা হয়েছে।";
                $msgType = 'success';
            }
        }
    }
}

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$currentAdmin = baby_katha_current_admin() ?? [];
$isPartnerUser = !empty($currentAdmin['is_partner']) || (($currentAdmin['role'] ?? '') === 'partner_admin');
$partnerScopeId = $isPartnerUser ? (int)($currentAdmin['employee_id'] ?? $currentAdmin['id']) : 0;
$partnerBranchId = $isPartnerUser ? (int)($currentAdmin['branch_id'] ?? 0) : 0;
$allowedStaffIds = [];

if ($isPartnerUser && $partnerScopeId > 0) {
    require_once __DIR__ . '/../includes/services/branch_staff_service.php';
    $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerScopeId);
    $allowedStaffIds = array_merge([$partnerScopeId], array_map(static fn($s) => (int)$s['id'], $subStaff));
}

$clusters = DuplicateService::get_duplicate_clusters($pdo, $activeTenantId);

if ($isPartnerUser && !empty($allowedStaffIds)) {
    $clusters = array_values(array_filter($clusters, static function($c) use ($allowedStaffIds, $partnerBranchId) {
        $dupEmp = (int)($c['dup_assigned_employee_id'] ?? 0);
        $priEmp = (int)($c['pri_assigned_employee_id'] ?? 0);
        $dupBranch = (int)($c['dup_branch_id'] ?? 0);
        return in_array($dupEmp, $allowedStaffIds, true) || in_array($priEmp, $allowedStaffIds, true) || ($partnerBranchId > 0 && $dupBranch === $partnerBranchId);
    }));
}

$totalDups = count($clusters);
$estSavedLoss = $totalDups * 130; // ৳130 avg return loss

$empSql = ($activeTenantId > 1) 
    ? "SELECT id, name FROM employees WHERE tenant_id = :tid AND is_active = 1 ORDER BY name ASC" 
    : "SELECT id, name FROM employees WHERE (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0) AND is_active = 1 ORDER BY name ASC";
$empStmt = $pdo->prepare($empSql);
$empStmt->execute([':tid' => $activeTenantId]);
$activeEmployees = $empStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

if ($isPartnerUser && !empty($allowedStaffIds)) {
    $activeEmployees = array_values(array_filter($activeEmployees, static fn($e) => in_array((int)$e['id'], $allowedStaffIds, true)));
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="space-y-4 sm:space-y-6 pb-24 lg:pb-6">
    <!-- Header Banner: Orange-White Luxury Theme Header -->
    <div class="bg-white rounded-2xl sm:rounded-3xl p-4 sm:p-6 border border-orange-200/80 shadow-xs flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-600 border border-orange-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-clone text-orange-500"></i> DUPLICATE RADAR
                </span>
                <span class="text-xs text-slate-500 font-medium">• সন্দেহ দূর ও মার্জ কন্ট্রোল</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-orange-500"></i>
                <span>ডুপ্লিকেট অর্ডার রিভিউ ও সুরক্ষা</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl">একই কাস্টমারের একাধিক অর্ডার পাশাপাশি তুলনা করুন। গ্রাহককে সরাসরি কল বা হোয়াটসঅ্যাপ করে নিশ্চিত হয়ে ১-ক্লিকে মার্জ বা বাতিল করুন।</p>
        </div>
        <a href="orders.php" class="inline-flex items-center gap-2 min-h-[40px] px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white rounded-xl text-xs font-bold transition shrink-0 active:scale-95 shadow-sm">
            <i class="fa-solid fa-arrow-left"></i> <span>অর্ডারে ফিরুন</span>
        </a>
    </div>

    <!-- Stats Cards (Responsive Stack on Mobile, 3-Col on Tablet/Desktop) -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-4">
        <div class="bg-white p-3 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] sm:text-xs font-bold uppercase text-slate-400 truncate">পেন্ডিং ডুপ্লিকেট</span>
                <div class="w-6 h-6 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center text-[10px] shrink-0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
            </div>
            <h3 class="text-base sm:text-2xl font-black text-slate-900 font-mono"><?php echo number_format($totalDups); ?><span class="text-xs text-slate-400 ml-0.5">টি</span></h3>
        </div>
        <div class="bg-white p-3 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] sm:text-xs font-bold uppercase text-slate-400 truncate">রিস্ক প্রটেকশন</span>
                <div class="w-6 h-6 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-[10px] shrink-0">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
            </div>
            <h3 class="text-base sm:text-2xl font-black text-emerald-600 font-mono">সচল</h3>
        </div>
        <div class="bg-white p-3 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/90 shadow-2xs">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] sm:text-xs font-bold uppercase text-slate-400 truncate">সেভড কুরিয়ার ফি</span>
                <div class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-[10px] shrink-0">
                    <i class="fa-solid fa-bangladeshi-taka-sign"></i>
                </div>
            </div>
            <h3 class="text-base sm:text-2xl font-black text-blue-600 font-mono">৳<?php echo number_format($estSavedLoss); ?></h3>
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
