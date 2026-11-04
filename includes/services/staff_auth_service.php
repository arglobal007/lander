<?php
declare(strict_types=1);

/**
 * Staff & Admin Gateway Authentication Service
 * Strictly respects Rule 3 (< 150 lines limit).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */
class StaffAuthService
{
    public static function authenticateAdmin(PDO $pdo, string $input, string $password, int $tenantId): array
    {
        $clean = strtolower(trim($input));

        // 1. Check Multi-Tenant Store Admin
        $stmt = $pdo->prepare('SELECT * FROM tenants WHERE (LOWER(admin_email) = :email OR phone = :phone) AND id = :tid AND status != "deleted" LIMIT 1');
        $stmt->execute(['email' => $clean, 'phone' => $clean, 'tid' => $tenantId]);
        $tenant = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$tenant) {
            $stmt2 = $pdo->prepare('SELECT * FROM tenants WHERE (LOWER(admin_email) = :email OR phone = :phone) AND status != "deleted" LIMIT 1');
            $stmt2->execute(['email' => $clean, 'phone' => $clean]);
            $tenant = $stmt2->fetch(PDO::FETCH_ASSOC);
        }

        if ($tenant && password_verify($password, (string)($tenant['admin_password'] ?? ''))) {
            if ($tenant['status'] === 'suspended') {
                return ['success' => false, 'error' => 'এই স্টোরটি সাময়িকভাবে স্থগিত রয়েছে।'];
            }

            // Domain mismatch guard for custom tenants
            if ($tenantId > 1 && (int)$tenant['id'] !== $tenantId) {
                $targetDomain = !empty($tenant['custom_domain']) ? $tenant['custom_domain'] : 'khajurabazar.store';
                return [
                    'success' => false,
                    'error' => "⚠️ আপনি {$tenant['name']}-এর অ্যাডমিন। অনুগ্রহ করে {$targetDomain} থেকে লগইন করুন。"
                ];
            }

            $adminData = [
                'id'        => (int)$tenant['id'],
                'name'      => trim((string)($tenant['admin_name'] ?? '')) ?: (trim((string)($tenant['name'] ?? '')) ?: 'Store Admin'),
                'email'     => (string)$tenant['admin_email'],
                'role'      => 'admin',
                'tenant_id' => (int)$tenant['id'],
            ];
            baby_katha_login_admin($adminData);
            $_SESSION['active_tenant_id'] = (int)$tenant['id'];
            $pdo->prepare('UPDATE tenants SET updated_at = NOW() WHERE id = :id')->execute(['id' => $tenant['id']]);
            return ['success' => true, 'redirect' => 'admin/index.php'];
        }

        // 2. Check Admin Users
        $adminStmt = $pdo->prepare('SELECT * FROM admin_users WHERE LOWER(email) = :email LIMIT 1');
        $adminStmt->execute(['email' => $clean]);
        $admin = $adminStmt->fetch(PDO::FETCH_ASSOC);
        if ($admin && password_verify($password, (string)($admin['password_hash'] ?? ''))) {
            baby_katha_login_admin([
                'id'        => (int)$admin['id'],
                'name'      => (string)$admin['name'],
                'email'     => (string)$admin['email'],
                'role'      => (string)($admin['role'] ?? 'admin'),
                'tenant_id' => $tenantId > 1 ? $tenantId : 1,
            ]);
            $_SESSION['active_tenant_id'] = $tenantId > 1 ? $tenantId : 1;
            return ['success' => true, 'redirect' => 'admin/index.php'];
        }

        // 3. Check Super Admins
        $superStmt = $pdo->prepare('SELECT * FROM super_admins WHERE LOWER(email) = :email LIMIT 1');
        $superStmt->execute(['email' => $clean]);
        $superUser = $superStmt->fetch(PDO::FETCH_ASSOC);
        if ($superUser && password_verify($password, (string)($superUser['password'] ?? ''))) {
            superadmin_login($superUser);
            return ['success' => true, 'redirect' => 'superadmin/'];
        }

        // Cross-role hint
        $empChk = $pdo->prepare('SELECT id, password_hash FROM employees WHERE LOWER(email) = :email LIMIT 1');
        $empChk->execute(['email' => $clean]);
        $empData = $empChk->fetch(PDO::FETCH_ASSOC);
        if ($empData && password_verify($password, (string)($empData['password_hash'] ?? ''))) {
            return ['success' => false, 'error' => '⚠️ আপনি কর্মী হিসেবে নিবন্ধিত। অনুগ্রহ করে উপরের "এমপ্লয়ি সেক্টর" নির্বাচন করে লগইন করুন।'];
        }

        return ['success' => false, 'error' => 'অ্যাডমিন ইমেইল বা পাসওয়ার্ড সঠিক নয়।'];
    }

    public static function authenticateEmployee(PDO $pdo, string $email, string $password, int $tenantId): array
    {
        $clean = strtolower(trim($email));

        $stmt = $pdo->prepare('SELECT e.id, e.name, e.email, e.phone, e.avatar, e.password_hash, e.role_id, e.tenant_id, e.is_active, er.role_name, er.role_key FROM employees e LEFT JOIN employee_roles er ON er.id = e.role_id WHERE LOWER(e.email) = :email LIMIT 1');
        $stmt->execute(['email' => $clean]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($employee && password_verify($password, (string)($employee['password_hash'] ?? ''))) {
            if ((int)($employee['is_active'] ?? 0) !== 1) {
                return ['success' => false, 'error' => 'আপনার অ্যাকাউন্টটি নিষ্ক্রিয় রাখা হয়েছে। অ্যাডমিনের সাথে যোগাযোগ করুন।'];
            }

            $empTenantId = (int)($employee['tenant_id'] ?? 1);
            if ($empTenantId <= 0) $empTenantId = 1;

            // Strict Tenant Domain Isolation: Block cross-tenant employee logins
            if ($tenantId > 1 && $empTenantId !== $tenantId) {
                $targetTenant = TenantService::getTenantById($pdo, $empTenantId);
                $targetDomain = !empty($targetTenant['custom_domain']) ? $targetTenant['custom_domain'] : 'khajurabazar.store';
                $targetStoreName = $targetTenant['name'] ?? 'KhajuraBazar';
                return [
                    'success' => false,
                    'error' => "⚠️ আপনি {$targetStoreName}-এর কর্মী। অনুগ্রহ করে {$targetDomain} থেকে লগইন করুন。"
                ];
            }

            if ($tenantId === 1 && $empTenantId > 1) {
                $targetTenant = TenantService::getTenantById($pdo, $empTenantId);
                $targetDomain = !empty($targetTenant['custom_domain']) ? $targetTenant['custom_domain'] : 'khajurabazar.store';
                $targetStoreName = $targetTenant['name'] ?? 'KhajuraBazar';
                return [
                    'success' => false,
                    'error' => "⚠️ আপনি {$targetStoreName}-এর কর্মী। অনুগ্রহ করে {$targetDomain} থেকে লগইন করুন。"
                ];
            }

            $_SESSION['employee_data'] = [
                'id'           => (int)$employee['id'],
                'name'         => (string)$employee['name'],
                'email'        => (string)$employee['email'],
                'phone'        => (string)($employee['phone'] ?? ''),
                'avatar'       => (string)($employee['avatar'] ?? ''),
                'role_id'      => (int)($employee['role_id'] ?? 1),
                'role_name'    => (string)($employee['role_name'] ?? 'Order Manager'),
                'role_key'     => (string)($employee['role_key'] ?? 'order_manager'),
                'tenant_id'    => $empTenantId,
                'logged_in_at' => time(),
            ];
            $_SESSION['active_tenant_id'] = $empTenantId;
            return ['success' => true, 'redirect' => 'employee/dashboard.php'];
        }

        // Cross-role hint
        $tChk = $pdo->prepare('SELECT id, admin_password, name FROM tenants WHERE (LOWER(admin_email) = :email OR phone = :phone) LIMIT 1');
        $tChk->execute(['email' => $clean, 'phone' => $clean]);
        $tData = $tChk->fetch(PDO::FETCH_ASSOC);
        if ($tData && password_verify($password, (string)($tData['admin_password'] ?? ''))) {
            return ['success' => false, 'error' => '⚠️ আপনি ' . ($tData['name'] ?? 'স্টোর') . '-এর অ্যাডমিন হিসেবে নিবন্ধিত। অনুগ্রহ করে উপরের "অ্যাডমিন সেক্টর" নির্বাচন করে লগইন করুন।'];
        }

        return ['success' => false, 'error' => 'কর্মী ইমেইল বা পাসওয়ার্ড সঠিক নয়।'];
    }
}
