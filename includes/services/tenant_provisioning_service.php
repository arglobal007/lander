<?php
declare(strict_types=1);

/**
 * Universal Tenant Provisioning Service (FAANG-Grade)
 * 
 * Automatically provisions checkout profiles, settings files, courier templates,
 * and initial scoped employee credentials whenever a new tenant/store is onboarded.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 200 lines (Strict Rule 3 Compliant)
 */

class TenantProvisioningService
{
    /**
     * Provisions all required foundational resources for a new or existing tenant.
     */
    public static function provisionTenantResources(PDO $pdo, int $tenantId, array $data): void
    {
        if ($tenantId <= 0) {
            return;
        }

        $storeName = trim((string)($data['name'] ?? 'New Store'));
        $adminName = trim((string)($data['admin_name'] ?? 'Store Admin'));
        $adminEmail = strtolower(trim((string)($data['admin_email'] ?? '')));
        $adminPassword = (string)($data['admin_password'] ?? '123456');
        $phone = trim((string)($data['phone'] ?? '01700000000'));
        $subdomain = strtolower(trim((string)($data['subdomain'] ?? 'store' . $tenantId)));

        // 1. Provision Default Checkout Profile
        self::provisionCheckoutProfile($pdo, $tenantId, $storeName, $subdomain);

        // 2. Provision General Settings JSON
        self::provisionGeneralSettings($tenantId, $storeName, $phone, $adminName);

        // 3. Provision Courier Settings JSON
        self::provisionCourierSettings($tenantId);

        // 4. Provision Default Tracking Profile
        self::provisionTrackingProfile($pdo, $tenantId, $storeName);

        // 5. Provision Initial Scoped Employee Account
        if ($adminEmail !== '') {
            self::provisionScopedEmployee($pdo, $tenantId, $adminName, $adminEmail, $adminPassword);
        }
    }

    /**
     * Creates default tracking profile if none exists for this tenant.
     */
    private static function provisionTrackingProfile(PDO $pdo, int $tenantId, string $storeName): void
    {
        try {
            $stmt = $pdo->prepare("SELECT id FROM `tracking_profiles` WHERE `tenant_id` = ? LIMIT 1");
            $stmt->execute([$tenantId]);
            if ($stmt->fetchColumn()) return;

            $insert = $pdo->prepare("INSERT INTO `tracking_profiles` (`tenant_id`, `profile_name`, `platform_config`, `created_at`, `updated_at`)
                VALUES (?, ?, '[]', NOW(), NOW())");
            $insert->execute([$tenantId, $storeName . ' Default Pixel']);
        } catch (Throwable $e) {
            error_log('[TenantProvisioningService::provisionTrackingProfile] ' . $e->getMessage());
        }
    }

    /**
     * Creates default checkout profile if none exists for this tenant.
     */
    private static function provisionCheckoutProfile(PDO $pdo, int $tenantId, string $storeName, string $subdomain): void
    {
        try {
            $stmt = $pdo->prepare("SELECT id FROM `checkout_profiles` WHERE `tenant_id` = ? LIMIT 1");
            $stmt->execute([$tenantId]);
            if ($stmt->fetchColumn()) {
                return; // Already exists
            }

            $profileName = $storeName . ' Standard Delivery';
            $slug = 'standard-' . $subdomain . '-' . $tenantId;

            $insert = $pdo->prepare("INSERT INTO `checkout_profiles` 
                (`tenant_id`, `profile_name`, `slug`, `delivery_type`, `delivery_charge_inside`, `delivery_charge_outside`, `allow_notes`)
                VALUES (?, ?, ?, 'paid', 70.00, 130.00, 1)");
            $insert->execute([$tenantId, $profileName, $slug]);
        } catch (Throwable $e) {
            error_log('[TenantProvisioningService::provisionCheckoutProfile] ' . $e->getMessage());
        }
    }

    /**
     * Initializes storage/general_settings_{tenantId}.json if missing.
     */
    private static function provisionGeneralSettings(int $tenantId, string $storeName, string $phone, string $adminName): void
    {
        $storageDir = dirname(__DIR__, 2) . '/storage';
        $settingsFile = $storageDir . '/general_settings_' . $tenantId . '.json';

        if (!file_exists($settingsFile)) {
            $payload = [
                'site_name'        => $storeName,
                'site_logo'        => '',
                'support_phone'    => $phone,
                'support_whatsapp' => $phone,
                'default_currency' => 'BDT',
                'default_timezone' => 'Asia/Dhaka',
                'password_policy'  => ['min_length' => 8, 'require_special' => true],
                'updated_by'       => $adminName,
                'updated_at'       => date('c'),
            ];
            @file_put_contents($settingsFile, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * Initializes storage/courier_settings_{tenantId}.json if missing.
     */
    private static function provisionCourierSettings(int $tenantId): void
    {
        $storageDir = dirname(__DIR__, 2) . '/storage';
        $courierFile = $storageDir . '/courier_settings_' . $tenantId . '.json';

        if (!file_exists($courierFile)) {
            $payload = [
                'active_courier' => 'steadfast',
                'couriers' => [
                    'pathao' => [
                        'label'          => 'Pathao',
                        'enabled'        => false,
                        'api_url'        => 'https://api-hermes.pathao.com/aladdin/api/v1',
                        'client_id'      => '',
                        'client_secret'  => '',
                        'username'       => '',
                        'password'       => '',
                        'store_id'       => '',
                        'api_key'        => '',
                        'api_secret'     => '',
                        'webhook_secret' => '',
                    ],
                    'steadfast' => [
                        'label'          => 'Steadfast',
                        'enabled'        => true,
                        'api_url'        => 'https://portal.packzy.com/api/v1/',
                        'api_key'        => '',
                        'api_secret'     => '',
                        'secret_key'     => '',
                        'webhook_secret' => '',
                    ],
                    'redx' => [
                        'label'          => 'RedX',
                        'enabled'        => false,
                        'api_url'        => 'https://openapi.redx.com.bd/v1.0.0-beta',
                        'api_key'        => '',
                        'api_secret'     => '',
                        'store_id'       => '',
                        'area_id'        => '',
                        'webhook_secret' => '',
                    ]
                ]
            ];
            @file_put_contents($courierFile, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * Provisions initial staff/employee login scoped to the tenant.
     */
    private static function provisionScopedEmployee(PDO $pdo, int $tenantId, string $adminName, string $email, string $rawPass): void
    {
        try {
            $stmt = $pdo->prepare("SELECT id FROM `employees` WHERE `tenant_id` = ? AND `email` = ? LIMIT 1");
            $stmt->execute([$tenantId, $email]);
            if ($stmt->fetchColumn()) {
                return; // Already exists
            }

            $hash = password_hash($rawPass, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("INSERT INTO `employees` 
                (`tenant_id`, `name`, `email`, `password_hash`, `role_id`, `is_active`)
                VALUES (?, ?, ?, ?, 1, 1)");
            $insert->execute([$tenantId, $adminName, $email, $hash]);
        } catch (Throwable $e) {
            error_log('[TenantProvisioningService::provisionScopedEmployee] ' . $e->getMessage());
        }
    }
}
