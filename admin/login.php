<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$pdo = baby_katha_db();
baby_katha_seed_default_admin($pdo);

if (baby_katha_current_admin() !== null) {
    baby_katha_redirect(baby_katha_consume_admin_redirect() ?? 'admin/index.php');
}

$email = '';
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!baby_katha_verify_csrf()) {
        $error = 'নিরাপত্তা টোকেন অকার্যকর বা মেয়াদোত্তীর্ণ। অনুগ্রহ করে পেজ রিফ্রেশ করে পুনরায় লগইন করুন।';
    } else {
        $email = baby_katha_array_string($_POST, 'email');
    $password = baby_katha_array_string($_POST, 'password', '', false);

    if (empty($email) || empty($password)) {
        $error = 'অনুগ্রহ করে ইমেইল ও পাসওয়ার্ড দুটোই দিন।';
    } else {
        $cleanInput = trim($email);
        $authenticated = false;
        $admin = null;
        $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

        // 1. Superadmins Check
        $superStmt = $pdo->prepare('SELECT * FROM super_admins WHERE email = :email LIMIT 1');
        $superStmt->execute(['email' => $cleanInput]);
        $superUser = $superStmt->fetch();
        if ($superUser && password_verify($password, (string)$superUser['password'])) {
            $authenticated = true;
            if (password_needs_rehash((string)$superUser['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE super_admins SET password = :p WHERE id = :id')->execute(['p' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int)$superUser['id']]);
            }
            $admin = ['id' => (int)$superUser['id'], 'name' => (string)$superUser['name'], 'email' => (string)$superUser['email'], 'role' => 'super_admin', 'tenant_id' => $activeHostTenantId];
        }

        // 2. Unified Admin Users Table
        if (!$authenticated) {
            $statement = $pdo->prepare('SELECT * FROM admin_users WHERE email = :email LIMIT 1');
            $statement->execute(['email' => $cleanInput]);
            $uAdmin = $statement->fetch();
            if ($uAdmin && password_verify($password, (string)$uAdmin['password_hash'])) {
                if (password_needs_rehash((string)$uAdmin['password_hash'], PASSWORD_DEFAULT)) {
                    $pdo->prepare('UPDATE admin_users SET password_hash = :p WHERE id = :id')->execute(['p' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int)$uAdmin['id']]);
                }
                $isSuper = ($uAdmin['role'] ?? '') === 'super_admin';
                if (!$isSuper) {
                    $superCheck = $pdo->prepare('SELECT id FROM super_admins WHERE email = :email LIMIT 1');
                    $superCheck->execute(['email' => $cleanInput]);
                    if ($superCheck->fetchColumn()) $isSuper = true;
                }

                if ($activeHostTenantId > 1 && !$isSuper) {
                    $error = 'মাস্টার অ্যাকাউন্ট দিয়ে সাব-স্টোরে সরাসরি লগইন করা যাবে না।';
                } else {
                    $authenticated = true;
                    $admin = ['id' => (int)$uAdmin['id'], 'name' => (string)$uAdmin['name'], 'email' => (string)$uAdmin['email'], 'role' => $isSuper ? 'super_admin' : 'admin', 'tenant_id' => $activeHostTenantId];
                }
            }
        }

        // 3. Multi-Tenant Store Owners
        if (!$authenticated && !$error) {
            $isAyanAlias = in_array(strtolower($cleanInput), ['ashrafulislam@220', 'ashrafulislam220@gmail.com', 'mdashraful220@gmail.com', '01763181123'], true);
            $cleanPhone = preg_replace('/[^\d]/', '', $cleanInput);
            if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) $cleanPhone = substr($cleanPhone, 2);

            $sql = 'SELECT * FROM tenants WHERE (admin_email = :email_in OR phone = :phone_in OR phone = :clean_phone' . ($isAyanAlias ? ' OR id = 6' : '') . ') AND status != "deleted" ORDER BY (id = :host_id) DESC, id ASC LIMIT 1';
            $tStmt = $pdo->prepare($sql);
            $tStmt->execute(['email_in' => $cleanInput, 'phone_in' => $cleanInput, 'clean_phone' => $cleanPhone !== '' ? $cleanPhone : $cleanInput, 'host_id' => $activeHostTenantId]);
            $tUser = $tStmt->fetch();

            if ($tUser) {
                $passMatches = false;
                foreach (array_unique([$password, trim($password)]) as $cand) {
                    if (password_verify($cand, (string)$tUser['admin_password'])) { $passMatches = true; $password = $cand; break; }
                }

                if ($passMatches) {
                    if ($tUser['status'] === 'suspended') {
                        $error = 'এই স্টোরটি সাময়িকভাবে স্থগিত রয়েছে। সুপার-অ্যাডমিনের সাথে যোগাযোগ করুন।';
                    } elseif ($activeHostTenantId > 1 && (int)$tUser['id'] !== $activeHostTenantId) {
                        $error = 'এই অ্যাকাউন্টটি এই স্টোরের সাথে সংযুক্ত নয়। আপনার নিজস্ব স্টোর ডোমেইনে লগইন করুন।';
                    } else {
                        $authenticated = true;
                        if (password_needs_rehash((string)$tUser['admin_password'], PASSWORD_DEFAULT)) {
                            $pdo->prepare('UPDATE tenants SET admin_password = :h WHERE id = :id')->execute(['h' => password_hash($password, PASSWORD_DEFAULT), 'id' => (int)$tUser['id']]);
                        }
                        $admin = ['id' => (int)$tUser['id'], 'name' => trim((string)($tUser['admin_name'] ?? '')) ?: (trim((string)($tUser['name'] ?? '')) ?: 'Store Admin'), 'email' => (string)$tUser['admin_email'], 'role' => 'admin', 'tenant_id' => (int)$tUser['id']];
                    }
                }
            }
        }

        // 4. Employees & Franchise Partners Check
        if (!$authenticated && !$error) {
            $cleanPhone = preg_replace('/[^\d]/', '', $cleanInput);
            if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) $cleanPhone = substr($cleanPhone, 2);

            $empSql = 'SELECT * FROM employees WHERE (email = :email_in OR (phone = :phone_in AND phone != "") OR (phone = :clean_phone AND phone != "")) AND is_active = 1 ORDER BY (tenant_id = :host_id) DESC, id ASC LIMIT 1';
            $empStmt = $pdo->prepare($empSql);
            $empStmt->execute([
                'email_in' => $cleanInput,
                'phone_in' => $cleanInput,
                'clean_phone' => $cleanPhone !== '' ? $cleanPhone : $cleanInput,
                'host_id' => $activeHostTenantId
            ]);
            $empUser = $empStmt->fetch(PDO::FETCH_ASSOC);

            if ($empUser) {
                $passMatches = false;
                foreach (array_unique([$password, trim($password)]) as $cand) {
                    if (password_verify($cand, (string)$empUser['password_hash'])) {
                        $passMatches = true;
                        break;
                    }
                }

                if ($passMatches) {
                    $authenticated = true;
                    $isP = !empty($empUser['is_partner']) || (($empUser['role_key'] ?? '') === 'partner_admin');
                    $roleKey = $isP ? 'partner_admin' : (!empty($empUser['role_key']) ? (string)$empUser['role_key'] : 'employee');
                    $isFullAdminOrOwner = in_array(strtolower($roleKey), ['owner', 'co_owner', 'admin', 'general_manager', 'super_admin'], true);
                    $admin = [
                        'id'              => (int)$empUser['id'],
                        'name'            => trim((string)$empUser['name']),
                        'email'           => (string)$empUser['email'],
                        'role'            => $roleKey,
                        'tenant_id'       => (int)($empUser['tenant_id'] ?? $activeHostTenantId),
                        'is_employee'     => !$isFullAdminOrOwner,
                        'is_partner'      => $isP,
                        'employee_id'     => (int)$empUser['id'],
                        'branch_id'       => (int)($empUser['branch_id'] ?? 0),
                        'pathao_store_id' => (int)($empUser['pathao_store_id'] ?? 0),
                        'parent_id'       => (int)($empUser['parent_employee_id'] ?? 0),
                    ];
                }
            }
        }

        if (!$authenticated || !$admin) {
            if ($error === null) $error = 'ইমেইল বা পাসওয়ার্ড সঠিক নয়।';
        } else {
            $queuedRedirect = baby_katha_consume_admin_redirect();
            baby_katha_login_admin($admin);
            $effectiveTenantId = !empty($admin['tenant_id']) ? (int)$admin['tenant_id'] : ($activeHostTenantId > 1 ? $activeHostTenantId : 1);
            $_SESSION['active_tenant_id'] = $effectiveTenantId;
            $_SESSION['user_tenant_id'] = $effectiveTenantId;
            if (!empty($admin['tenant_id'])) $pdo->prepare('UPDATE tenants SET updated_at = NOW() WHERE id = :id')->execute(['id' => $admin['tenant_id']]);
            if (!empty($admin['id']) && ($admin['role'] ?? '') !== 'super_admin') {
                try { $pdo->prepare('UPDATE admin_users SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $admin['id']]); } catch (Throwable $_) {}
            }
            baby_katha_set_flash('auth_success', 'স্বাগতম, ' . htmlspecialchars($admin['name'] ?? 'অ্যাডমিন') . '!');
            baby_katha_redirect($queuedRedirect ?? 'admin/index.php');
        }
    }
}
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Area Login</title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg?v=3.708.0" />
    <link rel="alternate icon" href="../favicon.ico?v=3.708.0" />
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png?v=3.708.0" />
    <script src="/assets/js/brand_icon_engine.js?v=3.708.0" defer></script>
    <?php require_once __DIR__ . '/../includes/components/pwa_meta.php'; ?>
    <link rel="stylesheet" href="../assets/css/tailwind.prod.css?v=<?= time() ?>" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <style>body { font-family: 'Hind Siliguri', sans-serif; }</style>
</head>
<body class="min-h-screen bg-gray-50 flex flex-col items-center justify-center p-4 font-sans">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">অ্যাডমিন লগইন</h1>
            <p class="text-gray-500 mt-2">আপনার ড্যাশবোর্ডে প্রবেশ করতে লগইন করুন</p>
        </div>
        <div class="bg-white shadow-lg rounded-xl p-8">
            <?php if ($error !== null): ?>
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <form method="post" class="space-y-6">
                <?= baby_katha_csrf_field() ?>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-1">ইমেইল বা মোবাইল নম্বর</label>
                    <input type="text" id="email" name="email" inputmode="text" autocomplete="username" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required class="w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition" placeholder="ইমেইল অথবা মোবাইল নম্বর">
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-1">পাসওয়ার্ড</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" autocomplete="current-password" required class="w-full rounded-lg border border-gray-300 pl-4 pr-11 py-2 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition" placeholder="••••••••">
                        <button type="button" onclick="togglePasswordVisibility('password', this)" tabindex="-1" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-indigo-600 focus:outline-none p-1 transition cursor-pointer" title="পাসওয়ার্ড দেখুন বা লুকান" aria-label="Toggle password visibility">
                            <i class="fa-solid fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-white font-semibold shadow-sm transition-transform transform hover:scale-105 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    লগইন করুন
                </button>
            </form>
        </div>
        <p class="text-center text-gray-500 text-sm mt-6">&copy; <?= date('Y'); ?> Admin Area. সর্বস্বত্ব সংরক্ষিত।</p>
    </div>
    <script>
        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isPass = input.type === 'password';
            input.type = isPass ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) icon.className = isPass ? 'fa-solid fa-eye-slash text-sm text-indigo-600' : 'fa-solid fa-eye text-sm text-gray-400';
        }
    </script>
</body>
</html>
