<?php
declare(strict_types=1);

/**
 * Enterprise Branch Staff & HR Management Service
 * Allows Franchise Partners to hire, manage and govern their personal branch employees.
 * Strictly < 230 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/franchise_branch_schema.php';

class BranchStaffService
{
    public static function ensureSchema(PDO $pdo): void
    {
        FranchiseBranchSchema::ensure($pdo);
    }

    public static function getPartnerBranch(PDO $pdo, int $partnerEmployeeId): ?array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `business_branches` 
                               WHERE id = (SELECT branch_id FROM employees WHERE id = ?)
                                  OR `partner_employee_id` = ? 
                               ORDER BY (id = (SELECT branch_id FROM employees WHERE id = ?)) DESC,
                                        (partner_employee_id = ?) DESC LIMIT 1");
        $stmt->execute([$partnerEmployeeId, $partnerEmployeeId, $partnerEmployeeId, $partnerEmployeeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function getStaffMembers(PDO $pdo, int $partnerEmployeeId): array
    {
        self::ensureSchema($pdo);
        $branch = self::getPartnerBranch($pdo, $partnerEmployeeId);
        $branchId = $branch ? (int)$branch['id'] : 0;

        $stmt = $pdo->prepare("SELECT id, tenant_id, name, email, phone, role_id, role_key, is_active, 
                                      monthly_salary, mb_allowance, parent_employee_id, branch_id, pathao_store_id, created_at
                               FROM `employees` 
                               WHERE id != ? 
                                 AND (is_partner = 0 OR is_partner IS NULL)
                                 AND (`parent_employee_id` = ? OR (`branch_id` = ? AND ? > 0)) 
                               ORDER BY is_active DESC, id ASC");
        $stmt->execute([$partnerEmployeeId, $partnerEmployeeId, $branchId, $branchId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function createStaffMember(PDO $pdo, int $partnerEmployeeId, array $data): array
    {
        self::ensureSchema($pdo);
        $name     = trim((string)($data['name'] ?? ''));
        $email    = strtolower(trim((string)($data['email'] ?? '')));
        $phone    = trim((string)($data['phone'] ?? ''));
        $password = (string)($data['password'] ?? '');
        $roleKey  = trim((string)($data['role_key'] ?? 'tele_sales'));
        $salary   = max(0.0, (float)($data['monthly_salary'] ?? 0.0));
        $mb       = max(0.0, (float)($data['mb_allowance'] ?? 0.0));

        if ($name === '') {
            return ['success' => false, 'message' => 'কর্মচারীর নাম দেওয়া আবশ্যক।'];
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'একটি সঠিক ইমেইল ঠিকানা দিন।'];
        }
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।'];
        }

        // Check email uniqueness
        $chk = $pdo->prepare("SELECT id FROM `employees` WHERE email = ? LIMIT 1");
        $chk->execute([$email]);
        if ($chk->fetchColumn()) {
            return ['success' => false, 'message' => 'এই ইমেইল দিয়ে ইতোমধ্যে একজন অ্যাকাউন্ট রয়েছে।'];
        }

        $branch = self::getPartnerBranch($pdo, $partnerEmployeeId);
        $branchId = $branch ? (int)$branch['id'] : null;
        $storeId  = $branch ? (int)($branch['pathao_store_id'] ?? 0) : null;
        $tid      = $branch ? (int)($branch['tenant_id'] ?? 1) : 1;

        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("INSERT INTO `employees` 
                (tenant_id, name, email, phone, password_hash, role_id, role_key, is_active, is_partner, profit_share_pct, monthly_salary, mb_allowance, parent_employee_id, branch_id, pathao_store_id)
                VALUES (?, ?, ?, ?, ?, 1, ?, 1, 0, 0.00, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $tid, $name, $email, $phone, $hash, $roleKey, $salary, $mb, $partnerEmployeeId, $branchId, $storeId
            ]);
            $newId = (int)$pdo->lastInsertId();

            if (!empty($data['landing_page_ids']) && is_array($data['landing_page_ids'])) {
                $insLp = $pdo->prepare("INSERT IGNORE INTO landing_page_assignments (employee_id, landing_page_id) VALUES (?, ?)");
                foreach ($data['landing_page_ids'] as $lpId) {
                    $lpId = (int)$lpId;
                    if ($lpId > 0) $insLp->execute([$newId, $lpId]);
                }
            }

            return [
                'success' => true,
                'id'      => $newId,
                'message' => "✓ কর্মচারীর অ্যাকাউন্ট '{$name}' সফলভাবে তৈরি হয়েছে!"
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'ডাটাবেজ ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function updateStaffMember(PDO $pdo, int $partnerEmployeeId, int $staffId, array $data): array
    {
        self::ensureSchema($pdo);
        // Verify ownership
        $chk = $pdo->prepare("SELECT id FROM `employees` WHERE id = ? AND (parent_employee_id = ? OR id = ?) LIMIT 1");
        $chk->execute([$staffId, $partnerEmployeeId, $partnerEmployeeId]);
        if (!$chk->fetchColumn()) {
            return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস। এই কর্মচারী আপনার ব্রাঞ্চের আওতাভুক্ত নয়।'];
        }

        $name    = trim((string)($data['name'] ?? ''));
        $phone   = trim((string)($data['phone'] ?? ''));
        $roleKey = trim((string)($data['role_key'] ?? 'tele_sales'));
        $salary  = max(0.0, (float)($data['monthly_salary'] ?? 0.0));
        $mb      = max(0.0, (float)($data['mb_allowance'] ?? 0.0));
        $active  = isset($data['is_active']) ? (int)(bool)$data['is_active'] : 1;

        if ($name === '') {
            return ['success' => false, 'message' => 'কর্মচারীর নাম আবশ্যক।'];
        }

        try {
            $password = (string)($data['password'] ?? '');
            if (strlen($password) >= 6) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE `employees` 
                    SET name = ?, phone = ?, role_key = ?, monthly_salary = ?, mb_allowance = ?, is_active = ?, password_hash = ?
                    WHERE id = ?");
                $stmt->execute([$name, $phone, $roleKey, $salary, $mb, $active, $hash, $staffId]);
            } else {
                $stmt = $pdo->prepare("UPDATE `employees` 
                    SET name = ?, phone = ?, role_key = ?, monthly_salary = ?, mb_allowance = ?, is_active = ?
                    WHERE id = ?");
                $stmt->execute([$name, $phone, $roleKey, $salary, $mb, $active, $staffId]);
            }

            return ['success' => true, 'message' => "✓ কর্মচারী '{$name}'-এর তথ্য সফলভাবে আপডেট হয়েছে!"];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'আপডেট ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function toggleStaffStatus(PDO $pdo, int $partnerEmployeeId, int $staffId, bool $active): bool
    {
        self::ensureSchema($pdo);
        $val = $active ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE `employees` SET is_active = ? WHERE id = ? AND parent_employee_id = ?");
        return $stmt->execute([$val, $staffId, $partnerEmployeeId]);
    }

    public static function resetStaffPassword(PDO $pdo, int $operatorEmployeeId, int $staffId, ?string $customPassword = null, bool $isAdmin = false): array
    {
        self::ensureSchema($pdo);
        if (!$isAdmin) {
            $chk = $pdo->prepare("SELECT id, name, phone, email, branch_id FROM `employees` WHERE id = ? AND parent_employee_id = ? LIMIT 1");
            $chk->execute([$staffId, $operatorEmployeeId]);
            $staff = $chk->fetch(PDO::FETCH_ASSOC);
        } else {
            $chk = $pdo->prepare("SELECT id, name, phone, email, branch_id FROM `employees` WHERE id = ? LIMIT 1");
            $chk->execute([$staffId]);
            $staff = $chk->fetch(PDO::FETCH_ASSOC);
        }

        if (!$staff) {
            return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস। এই কর্মচারী আপনার ব্রাঞ্চের অন্তর্ভুক্ত নয়।'];
        }

        $plainPassword = $customPassword ?: ('Kb@' . rand(1000, 9999));
        $hash = password_hash($plainPassword, PASSWORD_BCRYPT);

        try {
            $stmt = $pdo->prepare("UPDATE `employees` SET password_hash = ? WHERE id = ?");
            $stmt->execute([$hash, $staffId]);

            $waLink = '';
            if (!empty($staff['phone'])) {
                $cleanPhone = preg_replace('/\D+/', '', (string)$staff['phone']);
                if (str_starts_with($cleanPhone, '0')) $cleanPhone = '88' . $cleanPhone;
                elseif (!str_starts_with($cleanPhone, '88')) $cleanPhone = '880' . $cleanPhone;

                $msg = "আসসালামু আলাইকুম {$staff['name']}!\n\n"
                     . "🔑 *আপনার নতুন লগইন পাসওয়ার্ড রিসেট নোটিশ*\n"
                     . "▫️ *লগইন পেজ:* https://khajurabazar.store/employee/login.php\n"
                     . "▫️ *লগইন আইডি/ইমেইল:* {$staff['email']}\n"
                     . "▫️ *ফোন:* {$staff['phone']}\n"
                     . "▫️ *নতুন পাসওয়ার্ড:* {$plainPassword}\n\n"
                     . "লগইন করার পর নিরাপদে কাজ শুরু করুন। ধন্যবাদ!";

                $waLink = "https://wa.me/{$cleanPhone}?text=" . rawurlencode($msg);
            }

            return [
                'success'       => true,
                'staff_id'      => $staffId,
                'staff_name'    => $staff['name'],
                'staff_phone'   => $staff['phone'],
                'password'      => $plainPassword,
                'whatsapp_link' => $waLink,
                'message'       => "✓ কর্মী '{$staff['name']}'-এর পাসওয়ার্ড সফলভাবে রিসেট হয়েছে!"
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'পাসওয়ার্ড রিসেট ত্রুটি: ' . $e->getMessage()];
        }
    }
}
