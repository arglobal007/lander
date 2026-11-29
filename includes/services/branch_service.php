<?php
declare(strict_types=1);

/**
 * Enterprise Multi-Branch & Store Management Service
 * Supports multi-store courier dispatch (e.g. Jashore & Dhaka branches for Pathao/Steadfast).
 * Strictly < 250 lines (FAANG modular architecture).
 */

require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';

class BranchService
{
    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `business_branches` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `tenant_id` INT NOT NULL DEFAULT 1,
            `branch_code` VARCHAR(32) NOT NULL,
            `branch_name` VARCHAR(128) NOT NULL,
            `pathao_store_id` INT NULL,
            `steadfast_address` TEXT NULL,
            `city_id` INT NULL DEFAULT 1,
            `zone_id` INT NULL DEFAULT 1,
            `hub_id` INT NULL DEFAULT 2,
            `phone` VARCHAR(32) NULL,
            `address` TEXT NULL,
            `is_default` TINYINT(1) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_tenant_code` (`tenant_id`, `branch_code`),
            INDEX `idx_pathao_store` (`pathao_store_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Ensure orders table has branch columns
        $orderCols = $pdo->query("SHOW COLUMNS FROM `orders`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if (!in_array('branch_id', $orderCols, true)) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `branch_id` INT NULL DEFAULT NULL AFTER `tenant_id`");
            $pdo->exec("ALTER TABLE `orders` ADD INDEX `idx_orders_branch` (`branch_id`)");
        }
        if (!in_array('branch_code', $orderCols, true)) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `branch_code` VARCHAR(32) NULL DEFAULT NULL AFTER `branch_id`");
            $pdo->exec("ALTER TABLE `orders` ADD INDEX `idx_orders_branch_code` (`branch_code`)");
        }

        // Ensure employees table has branch_id
        try {
            $empCols = $pdo->query("SHOW COLUMNS FROM `employees`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('branch_id', $empCols, true)) {
                $pdo->exec("ALTER TABLE `employees` ADD COLUMN `branch_id` INT NULL DEFAULT NULL");
            }
        } catch (Throwable $e) {}

        // Ensure franchise branch schema & all 4 authentic stores
        try {
            require_once __DIR__ . '/franchise_branch_schema.php';
            FranchiseBranchSchema::ensure($pdo);
        } catch (Throwable) {}

        // Seed default branches if empty
        $stmt = $pdo->query("SELECT COUNT(*) FROM `business_branches` WHERE tenant_id = 1");
        if ((int)$stmt->fetchColumn() === 0) {
            $ins = $pdo->prepare("INSERT INTO `business_branches` 
                (tenant_id, branch_code, branch_name, pathao_store_id, steadfast_address, address, city_id, zone_id, hub_id, is_default, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            
            $ins->execute([1, 'jashore', 'Misty Rani Shop(Jashore)', 258728, 'Jashore, Bagherpara, Khajura Bazar theke 4 km vitore Bondobila Bazar', 'বাঘারপাড়া, যশোর', 19, 600, 67, 1]);
            $ins->execute([1, 'dhaka', 'MISTY RANI SHOP(DHAKA)', 245334, 'Dhaka, Uttarkhan, Kuripara', 'উত্তরখান, কুড়িপাড়া, ঢাকা', 1, 12, 2, 0]);
            $ins->execute([1, 'store_499113', 'কোঠুরাকান্দি ব্রাঞ্চ', 499113, 'DHAKA,UTTORKHAN,ATIPARA', 'উত্তরখান, আটিপাড়া, ঢাকা', 1, 14, 2, 0]);
            $ins->execute([1, 'store_243848', 'Shadipur Branch', 243848, 'dhaka uttorkhan atipara', 'উত্তরখান, আটিপাড়া, ঢাকা', 19, 115, 67, 0]);
        }
    }

    public static function getAllBranches(?PDO $pdo = null, int $tenantId = 1): array
    {
        $pdo = $pdo ?? baby_katha_db();
        self::ensureSchema($pdo);

        // Auto-sync Pathao stores with 5-minute transient cache or when empty
        try {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::remember("pathao_stores_synced_t{$tenantId}", 300, function() use ($pdo, $tenantId) {
                self::syncPathaoStores($pdo, $tenantId);
                return 1;
            });
        } catch (Throwable) {}

        if ($tenantId === 2 || $tenantId === 1) {
            $stmt = $pdo->prepare("SELECT * FROM `business_branches` 
                WHERE (tenant_id = ? OR tenant_id = 1 OR tenant_id = 2) AND is_active = 1 
                GROUP BY COALESCE(NULLIF(pathao_store_id, 0), id) 
                ORDER BY is_default DESC, id ASC");
            $stmt->execute([$tenantId]);
            $list = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (!empty($list)) return $list;
        }

        $stmt = $pdo->prepare("SELECT * FROM `business_branches` WHERE tenant_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC");
        $stmt->execute([$tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getBranchById(?PDO $pdo, int $id): ?array
    {
        $pdo = $pdo ?? baby_katha_db();
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `business_branches` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public static function getBranchByCode(?PDO $pdo, string $code, int $tenantId = 1): ?array
    {
        $pdo = $pdo ?? baby_katha_db();
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `business_branches` WHERE branch_code = ? AND tenant_id = ? LIMIT 1");
        $stmt->execute([strtolower(trim($code)), $tenantId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public static function getDefaultBranch(?PDO $pdo = null, int $tenantId = 1): ?array
    {
        $pdo = $pdo ?? baby_katha_db();
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `business_branches` WHERE tenant_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1");
        $stmt->execute([$tenantId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    public static function syncPathaoStores(PDO $pdo, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        if (class_exists('CourierHelper')) {
            CourierHelper::set_tenant_override($tenantId);
        }
        $res = PathaoCourier::get_stores();
        $stores = $res['data']['data'] ?? ($res['data'] ?? []);
        if (empty($stores) || !is_array($stores)) {
            return ['success' => false, 'message' => 'Pathao থেকে স্টোর লোড করা যায়নি বা কোনো স্টোর পাওয়া যায়নি।'];
        }

        $synced = 0;
        foreach ($stores as $st) {
            $storeId = (int)($st['store_id'] ?? 0);
            if ($storeId <= 0) continue;

            $storeName = trim((string)($st['store_name'] ?? "Pathao Store #{$storeId}"));
            $storeAddr = trim((string)($st['store_address'] ?? ''));
            $cityId = (int)($st['city_id'] ?? 1);
            $zoneId = (int)($st['zone_id'] ?? 1);
            $hubId = (int)($st['hub_id'] ?? 2);
            $isDef = !empty($st['is_default_store']) ? 1 : 0;

            // Generate clean code from name
            $code = 'store_' . $storeId;
            if (stripos($storeName, 'jashore') !== false || stripos($storeName, 'jessore') !== false) {
                $code = 'jashore';
            } elseif (stripos($storeName, 'dhaka') !== false || stripos($storeName, 'dhka') !== false) {
                $code = 'dhaka';
            }

            // Check if exists by pathao_store_id or code
            $chk = $pdo->prepare("SELECT id FROM `business_branches` WHERE tenant_id = ? AND (pathao_store_id = ? OR branch_code = ?) LIMIT 1");
            $chk->execute([$tenantId, $storeId, $code]);
            $existingId = $chk->fetchColumn();

            if ($existingId) {
                $upd = $pdo->prepare("UPDATE `business_branches` 
                    SET branch_name = IF(branch_name LIKE '%ব্রাঞ্চ%' OR branch_name LIKE '%Branch%' OR partner_employee_id IS NOT NULL, branch_name, ?), pathao_store_id = ?, address = ?, city_id = ?, zone_id = ?, hub_id = ?, steadfast_address = ?
                    WHERE id = ?");
                $upd->execute([$storeName, $storeId, $storeAddr, $cityId, $zoneId, $hubId, $storeAddr, (int)$existingId]);
            } else {
                $ins = $pdo->prepare("INSERT INTO `business_branches` 
                    (tenant_id, branch_code, branch_name, pathao_store_id, address, city_id, zone_id, hub_id, steadfast_address, is_default, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
                $ins->execute([$tenantId, $code, $storeName, $storeId, $storeAddr, $cityId, $zoneId, $hubId, $storeAddr, $isDef]);
            }
            $synced++;
        }

        return ['success' => true, 'synced_count' => $synced, 'message' => "✓ Pathao থেকে {$synced}টি ব্রাঞ্চ সফলভাবে সিঙ্ক করা হয়েছে!"];
    }

    public static function getPathaoStoresList(?PDO $pdo = null, int $tenantId = 1): array
    {
        $stores = [];
        try {
            $res = PathaoCourier::get_stores();
            $stores = $res['data']['data'] ?? ($res['data'] ?? []);
        } catch (Throwable) {}

        if (empty($stores) || !is_array($stores)) {
            $pdo = $pdo ?? baby_katha_db();
            self::ensureSchema($pdo);
            $st = $pdo->prepare("SELECT pathao_store_id as store_id, branch_name as store_name, address as store_address, city_id, zone_id, hub_id FROM business_branches WHERE tenant_id = ? AND pathao_store_id > 0 GROUP BY pathao_store_id ORDER BY id ASC");
            $st->execute([$tenantId]);
            $stores = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        return $stores;
    }

    public static function createBranch(PDO $pdo, array $data, int $tenantId = 1): array
    {
        self::ensureSchema($pdo);
        $name     = trim((string)($data['branch_name'] ?? ''));
        $district = trim((string)($data['district_name'] ?? 'ঢাকা'));
        $division = trim((string)($data['division'] ?? 'ঢাকা'));
        $storeId  = !empty($data['pathao_store_id']) ? (int)$data['pathao_store_id'] : null;
        $partnerId= !empty($data['partner_employee_id']) ? (int)$data['partner_employee_id'] : null;
        $sharePct = !empty($data['profit_share_pct']) ? max(1.0, min(100.0, (float)$data['profit_share_pct'])) : 50.0;
        $addr     = trim((string)($data['address'] ?? ''));

        if ($name === '') {
            return ['success' => false, 'message' => 'ব্রাঞ্চের নাম দেওয়া আবশ্যক।'];
        }

        $code = 'branch_' . substr(md5($name . microtime()), 0, 8);
        $cityId = 1; $zoneId = 1; $hubId = 2;

        if ($storeId) {
            $code = 'store_' . $storeId;
            $allStores = self::getPathaoStoresList($pdo, $tenantId);
            foreach ($allStores as $s) {
                if ((int)($s['store_id'] ?? 0) === $storeId) {
                    $cityId = (int)($s['city_id'] ?? 1);
                    $zoneId = (int)($s['zone_id'] ?? 1);
                    $hubId  = (int)($s['hub_id'] ?? 2);
                    if ($addr === '') $addr = trim((string)($s['store_address'] ?? ''));
                    break;
                }
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO `business_branches` 
                (tenant_id, branch_code, branch_name, district_name, division, pathao_store_id, partner_employee_id, profit_share_pct, address, steadfast_address, city_id, zone_id, hub_id, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$tenantId, $code, $name, $district, $division, $storeId, $partnerId, $sharePct, $addr, $addr, $cityId, $zoneId, $hubId]);
            $newBranchId = (int)$pdo->lastInsertId();

            if ($partnerId && $partnerId > 0) {
                $upd = $pdo->prepare("UPDATE `employees` SET `branch_id` = ?, `pathao_store_id` = ?, `is_partner` = 1, `profit_share_pct` = ? WHERE `id` = ?");
                $upd->execute([$newBranchId, $storeId, $sharePct, $partnerId]);

                // Auto-sync branch and pathao store to all sub-staff under this partner
                try {
                    $pdo->prepare("UPDATE `employees` SET `branch_id` = ?, `pathao_store_id` = ? WHERE `parent_employee_id` = ?")
                        ->execute([$newBranchId, $storeId, $partnerId]);
                } catch (Throwable) {}

                require_once __DIR__ . '/partner_deal_service.php';
                PartnerDealService::recordNewDeal($pdo, $partnerId, $sharePct, date('Y-m-d'), "Initial deal for {$name}", 'SuperAdmin', $tenantId);
            } elseif (!empty($data['new_partner_name']) && !empty($data['new_partner_phone'])) {
                // Instant Onboarding for brand new partner
                try {
                    require_once __DIR__ . '/district_partner_onboarding_service.php';
                    $onRes = DistrictPartnerOnboardingService::onboardNewPartner($pdo, $newBranchId, [
                        'name'             => trim((string)$data['new_partner_name']),
                        'phone'            => trim((string)$data['new_partner_phone']),
                        'password'         => trim((string)($data['new_partner_password'] ?? '')),
                        'profit_share_pct' => $sharePct,
                        'pathao_store_id'  => $storeId,
                    ], $tenantId);
                    if (!empty($onRes['partner_id'])) {
                        $pdo->prepare("UPDATE `business_branches` SET `partner_employee_id` = ? WHERE `id` = ?")
                            ->execute([(int)$onRes['partner_id'], $newBranchId]);
                    }
                } catch (Throwable) {}
            }

            return ['success' => true, 'id' => $newBranchId, 'message' => "✓ নতুন ব্রাঞ্চ '{$name}' সফলভাবে তৈরি হয়েছে!"];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'ব্রাঞ্চ তৈরি ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function assignOrderBranch(PDO $pdo, int $orderId, int $branchId): bool
    {
        $branch = self::getBranchById($pdo, $branchId);
        if (!$branch) return false;

        $stmt = $pdo->prepare("UPDATE `orders` SET branch_id = ?, branch_code = ? WHERE id = ?");
        return $stmt->execute([$branch['id'], $branch['branch_code'], $orderId]);
    }
}
