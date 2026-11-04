<?php
declare(strict_types=1);

/**
 * Enterprise District Franchise Partner Fast Onboarding Service
 * Allows Business Owner to onboard, provision, and generate instant login credentials for 64 districts.
 * Strictly < 160 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/franchise_branch_schema.php';

class DistrictPartnerOnboardingService
{
    public static function ensureSchema(PDO $pdo): void
    {
        FranchiseBranchSchema::ensure($pdo);
    }

    /**
     * Fast Onboards a new partner, provisions employee credentials, and binds to district branch.
     */
    public static function onboardNewPartner(PDO $pdo, int $branchId, array $data, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        $name     = trim((string)($data['name'] ?? ''));
        $rawPhone = (string)($data['phone'] ?? '');
        $phone    = preg_replace('/[^\d]/', '', $rawPhone);
        $email    = strtolower(trim((string)($data['email'] ?? '')));
        $password = trim((string)($data['password'] ?? ''));
        $sharePct = max(1.0, min(100.0, (float)($data['profit_share_pct'] ?? 50.00)));
        $storeId  = !empty($data['pathao_store_id']) ? (int)$data['pathao_store_id'] : null;

        if ($name === '') {
            return ['success' => false, 'message' => 'পার্টনারের নাম দেওয়া আবশ্যক।'];
        }
        if (strlen($phone) < 11) {
            return ['success' => false, 'message' => 'সঠিক ১১-ডিজিটের মোবাইল নাম্বার প্রদান করুন।'];
        }
        if (str_starts_with($phone, '8801')) {
            $phone = substr($phone, 2);
        }

        // Auto-generate email if omitted or invalid
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = 'partner_' . $phone . '@khajurabazar.store';
        }

        // Auto-generate password if omitted
        if ($password === '') {
            $password = 'KB-' . rand(1000, 9999);
        } elseif (strlen($password) < 6) {
            return ['success' => false, 'message' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।'];
        }

        // Verify Branch
        $brStmt = $pdo->prepare("SELECT id, branch_name, district_name, division FROM `business_branches` WHERE id = ? LIMIT 1");
        $brStmt->execute([$branchId]);
        $branch = $brStmt->fetch(PDO::FETCH_ASSOC);
        if (!$branch) {
            return ['success' => false, 'message' => 'নির্বাচিত জেলা ব্রাঞ্চ পাওয়া যায়নি।'];
        }

        // Check if employee already exists with phone or email
        $chk = $pdo->prepare("SELECT id, name FROM `employees` WHERE phone = ? OR email = ? LIMIT 1");
        $chk->execute([$phone, $email]);
        $existingEmp = $chk->fetch(PDO::FETCH_ASSOC);

        $pdo->beginTransaction();
        try {
            if ($existingEmp) {
                $partnerId = (int)$existingEmp['id'];
                $updEmp = $pdo->prepare("UPDATE `employees` 
                    SET is_partner = 1, role_key = 'partner_admin', branch_id = ?, profit_share_pct = ?, pathao_store_id = COALESCE(?, pathao_store_id), is_active = 1 
                    WHERE id = ?");
                $updEmp->execute([$branchId, $sharePct, $storeId, $partnerId]);
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insEmp = $pdo->prepare("INSERT INTO `employees` 
                    (tenant_id, name, email, phone, password_hash, role_id, role_key, is_active, is_partner, profit_share_pct, branch_id, pathao_store_id)
                    VALUES (?, ?, ?, ?, ?, 1, 'partner_admin', 1, 1, ?, ?, ?)");
                $insEmp->execute([$tenantId, $name, $email, $phone, $hash, $sharePct, $branchId, $storeId]);
                $partnerId = (int)$pdo->lastInsertId();
            }

            // Bind to Business Branch
            $updBr = $pdo->prepare("UPDATE `business_branches` 
                SET partner_employee_id = ?, profit_share_pct = ?, pathao_store_id = COALESCE(?, pathao_store_id), is_active = 1, is_frozen = 0 
                WHERE id = ?");
            $updBr->execute([$partnerId, $sharePct, $storeId, $branchId]);

            $pdo->commit();

            // Build welcome message & WhatsApp deep-link
            $welcomeMsg = "🎉 আসসালামু আলাইকুম {$name}!\n"
                        . "খাজুরাবাজার প্ল্যাটফর্মে আপনাকে '{$branch['district_name']} ব্রাঞ্চ' এর বিজনেস পার্টনার হিসেবে স্বাগতম।\n\n"
                        . "🏢 ব্রাঞ্চ: {$branch['branch_name']}\n"
                        . "🤝 প্রফিট শেয়ার: {$sharePct}%\n"
                        . "📱 লগইন আইডি (ফোন): {$phone}\n"
                        . "🔑 পাসওয়ার্ড: {$password}\n\n"
                        . "🌐 আপনার পার্টনার ড্যাশবোর্ড:\nhttps://khajurabazar.store/employee/partner_pnl.php";

            $waCleanPhone = str_starts_with($phone, '0') ? ('88' . $phone) : $phone;
            $waLink = "https://wa.me/{$waCleanPhone}?text=" . rawurlencode($welcomeMsg);

            return [
                'success'          => true,
                'partner_id'       => $partnerId,
                'partner_name'     => $name,
                'partner_phone'    => $phone,
                'password'         => $password,
                'district_name'    => (string)$branch['district_name'],
                'branch_name'      => (string)$branch['branch_name'],
                'profit_share_pct' => $sharePct,
                'welcome_message'  => $welcomeMsg,
                'whatsapp_link'    => $waLink,
                'message'          => "✓ '{$branch['district_name']} ব্রাঞ্চ'-এ পার্টনার '{$name}' সফলভাবে অনবোর্ড ও যুক্ত হয়েছেন!"
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => 'অনবোর্ডিং ত্রুটি: ' . $e->getMessage()];
        }
    }
}
