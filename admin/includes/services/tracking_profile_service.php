<?php
declare(strict_types=1);

/**
 * Tracking Profile Service
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly < 200 lines (FAANG Modular Rule 3)
 */
class TrackingProfileService
{
    /**
     * Fetch a profile by ID with tenant safety.
     */
    public static function getProfile(PDO $pdo, int $id, int $tenantId): ?array
    {
        try {
            $stmt = $pdo->prepare("SELECT * FROM tracking_profiles WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            // Tenant isolation check: Tenant > 1 can only access their own profile
            $rowTenantId = (int)($row['tenant_id'] ?? 0);
            if ($tenantId > 1 && $rowTenantId !== $tenantId) {
                return null;
            }

            $config = json_decode((string)($row['platform_config'] ?? '{}'), true);
            if (!is_array($config)) {
                $config = [];
            }

            return [
                'id' => (int)$row['id'],
                'tenant_id' => $rowTenantId,
                'name' => (string)($row['profile_name'] ?? ''),
                'config' => $config
            ];
        } catch (Throwable $e) {
            error_log('TrackingProfileService::getProfile error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Normalize and sanitize platform credentials payload.
     */
    public static function sanitizeConfig(array $rawConfig): array
    {
        $meta = $rawConfig['meta'] ?? [];
        $google = $rawConfig['google'] ?? [];
        $tiktok = $rawConfig['tiktok'] ?? [];

        $metaEnabled = !empty($meta['enabled']);
        $googleEnabled = !empty($google['enabled']);
        $tiktokEnabled = !empty($tiktok['enabled']);

        return [
            'meta' => [
                'enabled' => $metaEnabled,
                'data' => $metaEnabled ? [
                    'pixel_id' => trim((string)($meta['data']['pixel_id'] ?? '')),
                    'capi_token' => trim((string)($meta['data']['capi_token'] ?? '')),
                    'test_event_code' => trim((string)($meta['data']['test_event_code'] ?? ''))
                ] : null
            ],
            'google' => [
                'enabled' => $googleEnabled,
                'data' => $googleEnabled ? [
                    'gtm_id' => trim((string)($google['data']['gtm_id'] ?? '')),
                    'ga4_id' => trim((string)($google['data']['ga4_id'] ?? '')),
                    'conversion_id' => trim((string)($google['data']['conversion_id'] ?? '')),
                    'conversion_label' => trim((string)($google['data']['conversion_label'] ?? ''))
                ] : null
            ],
            'tiktok' => [
                'enabled' => $tiktokEnabled,
                'data' => $tiktokEnabled ? [
                    'pixel_id' => trim((string)($tiktok['data']['pixel_id'] ?? '')),
                    'access_token' => trim((string)($tiktok['data']['access_token'] ?? ''))
                ] : null
            ]
        ];
    }

    /**
     * Save (Insert or Update) a tracking profile.
     */
    public static function saveProfile(PDO $pdo, int $tenantId, ?int $id, string $name, array $rawConfig): array
    {
        $name = trim($name);
        if ($name === '') {
            return ['success' => false, 'message' => 'প্রোফাইলের নাম দেওয়া আবশ্যক।'];
        }

        if (mb_strlen($name) > 120) {
            return ['success' => false, 'message' => 'প্রোফাইলের নাম সর্বোচ্চ ১২০ অক্ষরের হতে পারে।'];
        }

        $sanitizedConfig = self::sanitizeConfig($rawConfig);
        $configJson = json_encode($sanitizedConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        try {
            if ($id && $id > 0) {
                // Verify existing record
                $existing = self::getProfile($pdo, $id, $tenantId);
                if (!$existing) {
                    return ['success' => false, 'message' => 'প্রোফাইলটি খুঁজে পাওয়া যায়নি বা আপনার পরিবর্তন করার অনুমতি নেই।'];
                }

                $stmt = $pdo->prepare("UPDATE tracking_profiles SET profile_name = ?, platform_config = ? WHERE id = ?");
                $stmt->execute([$name, $configJson, $id]);

                return [
                    'success' => true,
                    'id' => $id,
                    'message' => 'ট্র্যাকিং প্রোফাইল সফলভাবে আপডেট করা হয়েছে।'
                ];
            } else {
                $stmt = $pdo->prepare("INSERT INTO tracking_profiles (tenant_id, profile_name, platform_config) VALUES (?, ?, ?)");
                $stmt->execute([$tenantId, $name, $configJson]);
                $newId = (int)$pdo->lastInsertId();

                return [
                    'success' => true,
                    'id' => $newId,
                    'message' => 'নতুন ট্র্যাকিং প্রোফাইল সফলভাবে তৈরি করা হয়েছে।'
                ];
            }
        } catch (PDOException $e) {
            error_log('TrackingProfileService::saveProfile PDO error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'ডাটাবেজ সমস্যা: ' . $e->getMessage()];
        }
    }

    /**
     * Delete tracking profile with strict multi-tenant and landing page safety checks.
     */
    public static function deleteProfile(PDO $pdo, int $id, int $tenantId): array
    {
        if ($id <= 0) {
            return ['success' => false, 'message' => 'অকার্যকর প্রোফাইল আইডি।'];
        }

        $existing = self::getProfile($pdo, $id, $tenantId);
        if (!$existing) {
            return ['success' => false, 'message' => 'প্রোফাইলটি খুঁজে পাওয়া যায়নি বা আপনার এটি ডিলিট করার অনুমতি নেই।'];
        }

        try {
            // Check if profile is assigned to any landing page in current tenant
            $tClause = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
            $chk = $pdo->prepare("SELECT COUNT(*) FROM landing_pages WHERE tracking_profile_id = ? AND {$tClause}");
            $chk->execute([$id]);
            $count = (int)$chk->fetchColumn();

            if ($count > 0) {
                return [
                    'success' => false,
                    'message' => "প্রোফাইলটি বর্তমানে {$count}টি সক্রিয় ল্যান্ডিং পেজে যুক্ত আছে। আগে ল্যান্ডিং পেজ থেকে এটি আন-অ্যাসাইন করুন।"
                ];
            }

            $stmt = $pdo->prepare("DELETE FROM tracking_profiles WHERE id = ?");
            $stmt->execute([$id]);

            return ['success' => true, 'message' => 'ট্র্যাকিং প্রোফাইল সফলভাবে মুছে ফেলা হয়েছে।'];
        } catch (PDOException $e) {
            error_log('TrackingProfileService::deleteProfile PDO error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'ডাটাবেজ ত্রুটি: ' . $e->getMessage()];
        }
    }
}
