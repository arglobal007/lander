<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

// Strict FAANG Security Guard: Only authenticated Admins can impersonate
baby_katha_require_admin();

// Case 0: Exit impersonation and restore original Super Admin session
if (!empty($_GET['exit']) && !empty($_SESSION['admin_impersonator'])) {
    $imp = $_SESSION['admin_impersonator'];
    $_SESSION['user_id'] = (int)($imp['id'] ?? 1);
    $_SESSION['user_name'] = (string)($imp['name'] ?? 'Admin');
    $_SESSION['user_email'] = (string)($imp['email'] ?? '');
    $_SESSION['user_role'] = (string)($imp['role'] ?? 'super_admin');
    $_SESSION['user_tenant_id'] = (int)($imp['tenant_id'] ?? 1);
    $_SESSION['active_tenant_id'] = (int)($imp['tenant_id'] ?? 1);
    $_SESSION['is_admin'] = true;
    $_SESSION['is_partner'] = false;
    $_SESSION['is_employee'] = false;
    unset($_SESSION['employee_id'], $_SESSION['branch_id'], $_SESSION['pathao_store_id'], $_SESSION['employee_data'], $_SESSION['partner_data'], $_SESSION['admin_impersonating'], $_SESSION['admin_impersonator']);
    if (defined('ADMIN_SESSION_KEY')) {
        $_SESSION[ADMIN_SESSION_KEY] = [
            'id' => (int)($imp['id'] ?? 1),
            'name' => (string)($imp['name'] ?? 'Admin'),
            'email' => (string)($imp['email'] ?? ''),
            'role' => (string)($imp['role'] ?? 'super_admin'),
            'tenant_id' => (int)($imp['tenant_id'] ?? 1),
            'is_partner' => false,
            'is_employee' => false,
        ];
    }
    baby_katha_set_flash('success', 'পুনরায় মাস্টার অ্যাডমিন অ্যাকাউন্টে সফলভাবে ফেরত এসেছেন।');
    header('Location: index.php');
    exit;
}

$pdo = baby_katha_db();
$admin = baby_katha_current_admin() ?? [];
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$targetId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$isPartnerUser = !empty($admin['is_partner']) || (($admin['role'] ?? '') === 'partner_admin');
$partnerScopeId = $isPartnerUser ? (int)($admin['employee_id'] ?? $admin['id']) : 0;

// Helper function to switch session and redirect
$performSwitch = static function (array $employee, array $adminUser) use ($activeTenantId, $pdo): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        baby_katha_start_session();
    }
    $isPartner = !empty($employee['is_partner']) || (($employee['role_key'] ?? '') === 'partner_admin');

    if (empty($_SESSION['admin_impersonating'])) {
        $_SESSION['admin_impersonator'] = [
            'id'        => (int)($adminUser['id'] ?? 1),
            'name'      => (string)($adminUser['name'] ?? 'Super Admin'),
            'email'     => (string)($adminUser['email'] ?? ''),
            'role'      => (string)($adminUser['role'] ?? 'super_admin'),
            'tenant_id' => (int)($adminUser['tenant_id'] ?? $activeTenantId),
            'time'      => time(),
        ];
    }
    $_SESSION['admin_impersonating'] = true;

    // ACTIVE SESSION SWAP: Update current admin session to target employee/partner
    $_SESSION['user_id'] = (int)$employee['id'];
    $_SESSION['user_name'] = (string)$employee['name'];
    $_SESSION['user_email'] = (string)$employee['email'];
    $_SESSION['user_role'] = $isPartner ? 'partner_admin' : (string)($employee['role_key'] ?? 'employee');
    $_SESSION['is_admin'] = true;
    $_SESSION['is_partner'] = $isPartner ? 1 : 0;
    $_SESSION['is_employee'] = 1;
    $_SESSION['employee_id'] = (int)$employee['id'];
    $_SESSION['branch_id'] = (int)($employee['branch_id'] ?? 0);
    $_SESSION['pathao_store_id'] = (int)($employee['pathao_store_id'] ?? 0);
    $_SESSION['user_tenant_id'] = (int)($employee['tenant_id'] ?? $activeTenantId);
    $_SESSION['active_tenant_id'] = (int)($employee['tenant_id'] ?? $activeTenantId);

    // Sync legacy ADMIN_SESSION_KEY
    if (defined('ADMIN_SESSION_KEY')) {
        $_SESSION[ADMIN_SESSION_KEY] = [
            'id'              => (int)$employee['id'],
            'name'            => (string)$employee['name'],
            'email'           => (string)$employee['email'],
            'role'            => $isPartner ? 'partner_admin' : (string)($employee['role_key'] ?? 'employee'),
            'tenant_id'       => (int)($employee['tenant_id'] ?? $activeTenantId),
            'is_partner'      => $isPartner,
            'is_employee'     => true,
            'employee_id'     => (int)$employee['id'],
            'branch_id'       => (int)($employee['branch_id'] ?? 0),
            'pathao_store_id' => (int)($employee['pathao_store_id'] ?? 0),
        ];
    }

    $_SESSION['employee_data'] = [
        'id'               => (int)$employee['id'],
        'name'             => (string)$employee['name'],
        'email'            => (string)$employee['email'],
        'phone'            => (string)($employee['phone'] ?? ''),
        'avatar'           => (string)($employee['avatar'] ?? ''),
        'role_id'          => (int)($employee['role_id'] ?? 0),
        'role_key'         => (string)($employee['role_key'] ?? ($isPartner ? 'partner_admin' : 'order_manager')),
        'role_name'        => (string)($employee['role_name'] ?? ($isPartner ? 'Partner Admin' : 'Order Manager')),
        'tenant_id'        => (int)($employee['tenant_id'] ?? $activeTenantId),
        'is_partner'       => $isPartner ? 1 : 0,
        'profit_share_pct' => (float)($employee['profit_share_pct'] ?? 50.0),
        'pathao_store_id'  => (int)($employee['pathao_store_id'] ?? 0),
        'branch_id'        => (int)($employee['branch_id'] ?? 0),
    ];
    if ($isPartner) {
        $_SESSION['partner_data'] = $_SESSION['employee_data'];
    } else {
        unset($_SESSION['partner_data']);
    }

    if (empty($_SESSION['employee_csrf_token'])) {
        $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
    }

    // Unified Redirection: Route Partner vs Employee vs Admin Portal cleanly
    $to = (string)($_GET['to'] ?? '');
    if ($to === 'admin') {
        $targetDestination = 'index.php';
    } elseif ($to === 'partner' || ($to === '' && $isPartner)) {
        $targetDestination = '../partner/dashboard.php';
    } else {
        $targetDestination = '../employee/dashboard.php';
    }
    // Audit trail only; switch behaviour unchanged (owner-approved convenience).
    require_once __DIR__ . '/../includes/services/admin_audit_log_service.php';
    AdminAuditLogService::record($pdo, (int)$activeTenantId, $adminUser, 'switch_to_employee', 'employee',
        (int)($employee['id'] ?? 0), (string)($employee['name'] ?? ''));

    header('Location: ' . $targetDestination);
    exit;
};

// Case 1: Specific employee requested
if ($targetId > 0) {
    if ($isPartnerUser && $partnerScopeId > 0) {
        require_once dirname(__DIR__) . '/includes/services/branch_staff_service.php';
        $subStaff = BranchStaffService::getStaffMembers($pdo, $partnerScopeId);
        $allowedStaffIds = array_map(static fn($s) => (int)$s['id'], $subStaff);
        if (!in_array($targetId, $allowedStaffIds, true)) {
            baby_katha_set_flash('error', 'অননুমোদিত অ্যাক্সেস! আপনি শুধুমাত্র আপনার নিজস্ব সাব-স্টাফে সুইচ করতে পারেন।');
            header('Location: index.php');
            exit;
        }
    }

    $isOwnerOrSuper = (int)($admin['tenant_id'] ?? 1) === 1 && in_array(strtolower((string)($admin['role'] ?? '')), ['super_admin', 'owner'], true);
    if ($isOwnerOrSuper) {
        $stmt = $pdo->prepare('SELECT e.id, e.name, e.email, e.phone, e.avatar, e.role_id, e.tenant_id, e.is_active, e.is_partner, e.profit_share_pct, e.pathao_store_id, e.branch_id, er.role_key, er.role_name FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = :id LIMIT 1');
        $stmt->execute(['id' => $targetId]);
    } else {
        $stmt = $pdo->prepare('SELECT e.id, e.name, e.email, e.phone, e.avatar, e.role_id, e.tenant_id, e.is_active, e.is_partner, e.profit_share_pct, e.pathao_store_id, e.branch_id, er.role_key, er.role_name FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE e.id = :id AND e.tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['id' => $targetId, 'tenant_id' => $activeTenantId]);
    }
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($employee) {
        $performSwitch($employee, $admin);
    } else {
        baby_katha_set_flash('error', 'অনুরোধকৃত এমপ্লয়ি অ্যাকাউন্টটি পাওয়া যায়নি।');
        header('Location: employees.php');
        exit;
    }
}

// Case 2: No specific ID provided — fetch active employees scoped by partner
$whereEmp = "WHERE e.is_active = 1 AND e.tenant_id = :tenant_id";
$empParams = ['tenant_id' => $activeTenantId];
if ($isPartnerUser && $partnerScopeId > 0) {
    $whereEmp .= " AND e.parent_employee_id = :partner_id AND e.id != :self_id";
    $empParams['partner_id'] = $partnerScopeId;
    $empParams['self_id'] = $partnerScopeId;
}

$query = "
    SELECT e.id, e.name, e.email, e.phone, e.avatar, e.role_id, e.tenant_id,
           COALESCE(er.role_name, er.role_key, 'Order Manager') AS role_title,
           COUNT(lpa.landing_page_id) AS assigned_count
    FROM employees e
    LEFT JOIN employee_roles er ON er.id = e.role_id
    LEFT JOIN landing_page_assignments lpa ON lpa.employee_id = e.id
    {$whereEmp}
    GROUP BY e.id, e.name, e.email, e.phone, e.avatar, e.role_id, e.tenant_id, er.role_name, er.role_key
    ORDER BY e.id ASC
";
$stmt = $pdo->prepare($query);
$stmt->execute($empParams);
$activeEmployees = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($activeEmployees)) {
    $msg = $isPartnerUser ? 'আপনার ব্রাঞ্চে কোনো সক্রিয় সাব-স্টাফ নেই।' : 'কোনো সক্রিয় এমপ্লয়ি অ্যাকাউন্ট পাওয়া যায়নি। প্রথমে এমপ্লয়ি যোগ করুন।';
    baby_katha_set_flash('error', $msg);
    header('Location: index.php');
    exit;
}

// If only 1 employee exists, switch immediately without showing picker
if (count($activeEmployees) === 1) {
    $performSwitch($activeEmployees[0], $admin);
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>এমপ্লয়ি পোর্টাল সুইচার | Super Admin</title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg" />
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Hind Siliguri', sans-serif; }</style>
</head>
<body class="bg-slate-100 min-h-screen text-slate-800 flex flex-col justify-between">
    <div class="max-w-4xl mx-auto w-full px-4 py-10">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-8 pb-4 border-b border-slate-200">
            <div>
                <a href="employees.php" class="text-xs font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1.5 mb-1 transition">
                    <i class="fa-solid fa-arrow-left"></i> ব্যাক টু এমপ্লয়িজ তালিকা
                </a>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 flex items-center gap-2.5">
                    <i class="fa-solid fa-crown text-amber-500"></i>
                    <span>এমপ্লয়ি পোর্টাল সুইচার</span>
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">পাসওয়ার্ড ছাড়াই যেকোনো এমপ্লয়ির ড্যাশবোর্ডে ১০০% পাওয়ার নিয়ে সুইচ করুন</p>
            </div>
            <a href="index.php" class="px-3.5 py-2 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-xs font-bold text-slate-700 shadow-sm transition whitespace-nowrap shrink-0 self-start sm:self-auto">
                <i class="fa-solid fa-house"></i> অ্যাডমিন হোম
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php foreach ($activeEmployees as $emp): ?>
                <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md hover:border-orange-300 transition flex flex-col justify-between">
                    <div>
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-lg shrink-0">
                                    <i class="fa-solid fa-user-check"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-slate-900 text-base leading-snug truncate">
                                        <?= htmlspecialchars((string)$emp['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </h3>
                                    <p class="text-xs text-slate-400 truncate max-w-[180px]">
                                        <?= htmlspecialchars((string)$emp['email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                </div>
                            </div>
                            <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-100 max-w-full">
                                <?= htmlspecialchars((string)$emp['role_title'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-2.5 text-xs text-slate-600 mb-4 flex items-center justify-between">
                            <span><i class="fa-solid fa-file-lines text-slate-400 mr-1.5"></i>অ্যাসাইনড ল্যান্ডিং পেজ:</span>
                            <strong class="font-bold text-slate-800"><?= (int)$emp['assigned_count']; ?> টি</strong>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="switch_employee.php?id=<?= (int)$emp['id']; ?>&to=employee"
                           class="flex-1 py-2.5 px-3 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-bold text-xs sm:text-sm rounded-xl shadow-sm text-center flex items-center justify-center gap-1.5 transition active:scale-95">
                            <i class="fa-solid fa-desktop"></i>
                            <span>এমপ্লয়ি পোর্টাল</span>
                        </a>
                        <a href="switch_employee.php?id=<?= (int)$emp['id']; ?>&to=admin"
                           class="py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl shadow-xs text-center flex items-center justify-center gap-1 transition" title="অ্যাডমিন প্যানেল ভিউ">
                            <i class="fa-solid fa-user-shield"></i>
                            <span>অ্যাডমিন ভিউ</span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <footer class="py-4 text-center text-xs text-slate-400 border-t border-slate-200 bg-white">
        <?= htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'Platform') ?> &bull; Enterprise FAANG Impersonation System &bull; Secure Superuser Session
    </footer>
</body>
</html>
