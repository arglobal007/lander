<?php
declare(strict_types=1);

/**
 * Self-Service Merchant Onboarding Service
 * Validates signup data, provisions isolated tenant + store resources,
 * seeds starter catalog, and initializes authenticated Admin session.
 *
 * @version 1.0.0 (SemVer 2.0.0)
 * Strictly < 180 lines (FAANG Modular Rule 3 Compliant).
 */

require_once __DIR__ . '/tenant_service.php';

class MerchantOnboardingService
{
    private const RESERVED_SUBDOMAINS = [
        'www', 'admin', 'superadmin', 'api', 'app', 'mail', 'cdn',
        'static', 'assets', 'staff', 'partner', 'employee', 'bebshabd',
        'support', 'help', 'billing', 'shop', 'store', 'main', 'root'
    ];

    /**
     * Validates and registers a new merchant store + admin account.
     *
     * @return array{success:bool, message:string, tenant_id?:int, subdomain?:string}
     */
    public static function registerMerchant(PDO $pdo, array $input): array
    {
        TenantService::ensureSchema($pdo);

        $storeName = trim((string)($input['store_name'] ?? ''));
        $ownerName = trim((string)($input['owner_name'] ?? ''));
        $phone     = preg_replace('/\D+/', '', (string)($input['phone'] ?? ''));
        $email     = strtolower(trim((string)($input['email'] ?? '')));
        $password  = (string)($input['password'] ?? '');
        $rawSub    = strtolower(trim((string)($input['subdomain'] ?? '')));
        $subdomain = trim((string)preg_replace('/[^a-z0-9\-]/', '', $rawSub), '-');
        $plan      = in_array($input['plan'] ?? '', ['starter', 'pro', 'enterprise'], true)
            ? (string)$input['plan']
            : 'starter';

        if (mb_strlen($storeName, 'UTF-8') < 2) {
            return ['success' => false, 'message' => 'দোকানের নাম কমপক্ষে ২ অক্ষরের হতে হবে।'];
        }
        if (mb_strlen($ownerName, 'UTF-8') < 2) {
            return ['success' => false, 'message' => 'আপনার পূর্ণ নাম লিখুন।'];
        }
        if (!preg_match('/^01[3-9]\d{8}$/', $phone)) {
            return ['success' => false, 'message' => 'সঠিক ১১ ডিজিটের বাংলাদেশি মোবাইল নম্বর দিন (01XXXXXXXXX)।'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'সঠিক ইমেইল ঠিকানা দিন।'];
        }
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।'];
        }
        if (strlen($subdomain) < 3 || strlen($subdomain) > 30) {
            return ['success' => false, 'message' => 'স্টোর লিংক (সাবডোমেইন) ৩ থেকে ৩০ অক্ষরের মধ্যে হতে হবে (শুধু ইংরেজি a-z ও 0-9)।'];
        }
        if (in_array($subdomain, self::RESERVED_SUBDOMAINS, true)) {
            return ['success' => false, 'message' => 'এই স্টোর লিংকটি সংরক্ষিত, অনুগ্রহ করে অন্য একটি নাম বেছে নিন।'];
        }

        // Uniqueness checks
        $chkSub = $pdo->prepare('SELECT id FROM `tenants` WHERE `subdomain` = ? LIMIT 1');
        $chkSub->execute([$subdomain]);
        if ($chkSub->fetchColumn()) {
            return ['success' => false, 'message' => 'এই সাবডোমেইনটি ইতিমধ্যে ব্যবহৃত হচ্ছে। অন্য একটি নাম দিন।'];
        }

        $chkEmail = $pdo->prepare('SELECT id FROM `tenants` WHERE `admin_email` = ? LIMIT 1');
        $chkEmail->execute([$email]);
        if ($chkEmail->fetchColumn()) {
            return ['success' => false, 'message' => 'এই ইমেইল দিয়ে ইতিমধ্যে একটি শপ খোলা আছে। অনুগ্রহ করে লগইন করুন।'];
        }

        try {
            $tenantId = TenantService::createTenant($pdo, [
                'name'           => $storeName,
                'subdomain'      => $subdomain,
                'custom_domain'  => '',
                'admin_name'     => $ownerName,
                'admin_email'    => $email,
                'admin_password' => $password,
                'phone'          => $phone,
                'plan'           => $plan,
            ]);

            if ($tenantId <= 0) {
                return ['success' => false, 'message' => 'স্টোর তৈরি করা যায়নি। আবার চেষ্টা করুন।'];
            }

            // Seed starter demo products so the new storefront looks ready out-of-the-box
            $seederPath = __DIR__ . '/tenant_demo_seeder.php';
            if (is_file($seederPath)) {
                require_once $seederPath;
                if (class_exists('TenantDemoSeeder')) {
                    TenantDemoSeeder::seedTenantProducts($pdo, $tenantId);
                }
            }

            self::bootstrapMerchantSession($tenantId, $ownerName, $email);

            return [
                'success'   => true,
                'message'   => 'অভিনন্দন! আপনার শপ সফলভাবে তৈরি হয়েছে।',
                'tenant_id' => $tenantId,
                'subdomain' => $subdomain,
            ];
        } catch (Throwable $e) {
            error_log('[MerchantOnboardingService::registerMerchant] ' . $e->getMessage());
            return ['success' => false, 'message' => 'সার্ভার ত্রুটি হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।'];
        }
    }

    private static function bootstrapMerchantSession(int $tenantId, string $ownerName, string $email): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && function_exists('baby_katha_start_session')) {
            baby_katha_start_session();
        }
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['user_id'] = $tenantId;
        $_SESSION['user_name'] = $ownerName;
        $_SESSION['user_email'] = $email;
        $_SESSION['user_role'] = 'owner';
        $_SESSION['user_tenant_id'] = $tenantId;
        $_SESSION['active_tenant_id'] = $tenantId;
        $_SESSION['is_admin'] = true;
        $_SESSION['admin_user'] = [
            'id'        => $tenantId,
            'name'      => $ownerName,
            'email'     => $email,
            'role'      => 'owner',
            'tenant_id' => $tenantId,
        ];
        if (defined('ADMIN_SESSION_KEY')) {
            $_SESSION[ADMIN_SESSION_KEY] = $_SESSION['admin_user'];
        }
        if (function_exists('baby_katha_set_flash')) {
            baby_katha_set_flash('success', 'স্বাগতম! আপনার নতুন শপ এবং ড্যাশবোর্ড প্রস্তুত।');
        }
    }
}
