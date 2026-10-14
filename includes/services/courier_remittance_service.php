<?php
declare(strict_types=1);

/**
 * CourierRemittanceService - Enterprise Courier Remittance Reconciliation Engine
 * Automatically reconciles bank payouts, COD fees, and delivery charges against Steadfast/Pathao.
 * Strict FAANG modular line limit: < 270 lines (Global Rule 3).
 *
 * @version 2.0.0 (SemVer 2.0.0)
 */

class CourierRemittanceService
{
    public static function ensureSchema(PDO $pdo): void
    {
        static $schemaChecked = false;
        if ($schemaChecked) return;
        $schemaChecked = true;

        $sql = "CREATE TABLE IF NOT EXISTS `courier_remittances` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
            `courier_name` VARCHAR(50) NOT NULL DEFAULT 'steadfast',
            `remittance_number` VARCHAR(100) NOT NULL,
            `disbursement_date` DATE NOT NULL,
            `bank_account` VARCHAR(100) DEFAULT NULL,
            `total_orders_count` INT UNSIGNED NOT NULL DEFAULT 0,
            `gross_cod_collected` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `delivery_fee_deducted` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `cod_fee_deducted` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `net_bank_disbursed` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `system_expected_cod` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            `discrepancy_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `consignment_ids` MEDIUMTEXT DEFAULT NULL,
            `status` ENUM('pending', 'reconciled', 'discrepancy') NOT NULL DEFAULT 'pending',
            `notes` TEXT DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_tenant_courier` (`tenant_id`, `courier_name`),
            INDEX `idx_remit_num` (`remittance_number`),
            INDEX `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        try {
            $pdo->exec($sql);
            if (function_exists('baby_katha_table_has_column')) {
                if (!baby_katha_table_has_column($pdo, 'courier_remittances', 'consignment_ids')) {
                    $pdo->exec("ALTER TABLE `courier_remittances` ADD COLUMN `consignment_ids` MEDIUMTEXT DEFAULT NULL");
                }
                if (!baby_katha_table_has_column($pdo, 'courier_remittances', 'system_expected_cod')) {
                    $pdo->exec("ALTER TABLE `courier_remittances` ADD COLUMN `system_expected_cod` DECIMAL(12,2) NOT NULL DEFAULT 0.00");
                }
                if (!baby_katha_table_has_column($pdo, 'orders', 'remittance_id')) {
                    $pdo->exec("ALTER TABLE `orders` ADD COLUMN `remittance_id` INT UNSIGNED DEFAULT NULL, ADD COLUMN `remitted_at` DATETIME DEFAULT NULL");
                }
            }
        } catch (Throwable $e) {
            error_log('[CourierRemittanceService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function parseConsignments(mixed $raw): array
    {
        if (is_array($raw)) {
            $arr = array_map(static fn($v) => trim((string)$v), $raw);
            return array_values(array_unique(array_filter($arr, static fn($v) => $v !== '')));
        }
        $rawStr = trim((string)$raw);
        if ($rawStr === '') return [];
        $split = preg_split('/[\r\n,\s\t]+/', $rawStr) ?: [];
        $cleaned = array_map(static fn($v) => trim((string)$v), $split);
        return array_values(array_unique(array_filter($cleaned, static fn($v) => $v !== '')));
    }

    public static function auditBatchConsignments(PDO $pdo, int $tenantId, string $courier, array $consignments): array
    {
        self::ensureSchema($pdo);
        if (empty($consignments)) {
            return ['matched_count' => 0, 'expected_cod' => 0.0, 'matched_orders' => [], 'unmatched_consignments' => []];
        }

        $tenantWhere = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = ?";
        $inPlaceholders = implode(',', array_fill(0, count($consignments), '?'));
        $sql = "SELECT id, order_number, customer_name, customer_phone, total_amount, consignment_id, status, remittance_id 
                FROM `orders` WHERE consignment_id IN ({$inPlaceholders}) AND {$tenantWhere}";

        $params = $consignments;
        if ($tenantId !== 1) $params[] = $tenantId;

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $matchedCids = [];
            $expectedCod = 0.0;
            $alreadyRemitted = 0;
            foreach ($rows as $r) {
                $matchedCids[] = trim((string)$r['consignment_id']);
                $expectedCod += (float)$r['total_amount'];
                if (!empty($r['remittance_id'])) $alreadyRemitted++;
            }

            return [
                'matched_count'         => count($rows),
                'expected_cod'           => round($expectedCod, 2),
                'already_remitted_count' => $alreadyRemitted,
                'unmatched_consignments' => array_values(array_diff($consignments, $matchedCids)),
                'matched_orders'         => $rows
            ];
        } catch (Throwable $e) {
            error_log('[CourierRemittanceService::auditBatchConsignments] ' . $e->getMessage());
            return ['matched_count' => 0, 'expected_cod' => 0.0, 'matched_orders' => [], 'unmatched_consignments' => $consignments];
        }
    }

    public static function createRemittance(PDO $pdo, int $tenantId, array $data): int
    {
        self::ensureSchema($pdo);
        $courier = trim((string)($data['courier_name'] ?? 'steadfast'));
        $gross = (float)($data['gross_cod_collected'] ?? 0.0);
        $delFee = (float)($data['delivery_fee_deducted'] ?? 0.0);
        $codFee = (float)($data['cod_fee_deducted'] ?? 0.0);
        $net = (float)($data['net_bank_disbursed'] ?? ($gross - $delFee - $codFee));

        $cids = self::parseConsignments($data['consignment_ids'] ?? '');
        $expectedCod = $gross;
        if (!empty($cids)) {
            $audit = self::auditBatchConsignments($pdo, $tenantId, $courier, $cids);
            if ($audit['matched_count'] > 0) $expectedCod = $audit['expected_cod'];
        }

        $expectedNet = $gross - $delFee - $codFee;
        $diffNet = round(abs($expectedNet - $net), 2);
        $diffCod = round(abs($expectedCod - $gross), 2);
        $totalDiff = round($diffNet + $diffCod, 2);
        $status = ($totalDiff > 1.0) ? 'discrepancy' : 'reconciled';

        $cidJson = !empty($cids) ? json_encode($cids) : null;
        $orderCount = !empty($cids) ? count($cids) : (int)($data['total_orders_count'] ?? 1);

        $stmt = $pdo->prepare("INSERT INTO `courier_remittances` 
            (tenant_id, courier_name, remittance_number, disbursement_date, bank_account, total_orders_count, 
             gross_cod_collected, delivery_fee_deducted, cod_fee_deducted, net_bank_disbursed, system_expected_cod, 
             discrepancy_amount, consignment_ids, status, notes, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([
            $tenantId, $courier,
            trim((string)($data['remittance_number'] ?? ('REM-' . date('Ymd') . '-' . rand(100, 999)))),
            trim((string)($data['disbursement_date'] ?? date('Y-m-d'))),
            trim((string)($data['bank_account'] ?? 'City Bank / BRAC')),
            $orderCount, $gross, $delFee, $codFee, $net, $expectedCod, $totalDiff, $cidJson, $status,
            trim((string)($data['notes'] ?? ''))
        ]);

        $remitId = (int)$pdo->lastInsertId();
        if ($remitId > 0 && !empty($cids)) {
            try {
                $tenantWhere = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = ?";
                $inSql = implode(',', array_fill(0, count($cids), '?'));
                $updParams = array_merge([$remitId], $cids);
                if ($tenantId !== 1) $updParams[] = $tenantId;

                $pdo->prepare("UPDATE `orders` SET remittance_id = ?, remitted_at = NOW() 
                               WHERE consignment_id IN ({$inSql}) AND {$tenantWhere}")
                    ->execute($updParams);
            } catch (Throwable $e) {}
        }

        return $remitId;
    }

    public static function getSummary(PDO $pdo, int $tenantId): array
    {
        self::ensureSchema($pdo);
        try {
            $tenantWhere = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = :tid";
            $params = ($tenantId === 1) ? [] : ['tid' => $tenantId];

            $stmt = $pdo->prepare("SELECT 
                COUNT(*) as total_batches,
                SUM(gross_cod_collected) as total_gross_cod,
                SUM(net_bank_disbursed) as total_net_disbursed,
                SUM(delivery_fee_deducted + cod_fee_deducted) as total_fees_deducted,
                SUM(discrepancy_amount) as total_discrepancy,
                SUM(CASE WHEN status = 'discrepancy' THEN 1 ELSE 0 END) as discrepancy_batches
                FROM `courier_remittances` WHERE {$tenantWhere}");
            $stmt->execute($params);
            $res = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $unsettledCod = 0.0;
            try {
                $unStmt = $pdo->prepare("SELECT SUM(total_amount) FROM `orders` 
                    WHERE {$tenantWhere} AND LOWER(status) IN ('shipped', 'in_transit', 'delivering', 'out_for_delivery')");
                $unStmt->execute($params);
                $unsettledCod = (float)($unStmt->fetchColumn() ?: 0.0);
            } catch (Throwable $e) {}

            return [
                'total_batches'        => (int)($res['total_batches'] ?? 0),
                'total_gross_cod'      => (float)($res['total_gross_cod'] ?? 0.0),
                'total_net_disbursed'  => (float)($res['total_net_disbursed'] ?? 0.0),
                'total_fees_deducted'  => (float)($res['total_fees_deducted'] ?? 0.0),
                'total_discrepancy'    => (float)($res['total_discrepancy'] ?? 0.0),
                'discrepancy_batches'  => (int)($res['discrepancy_batches'] ?? 0),
                'unsettled_cod_transit'=> $unsettledCod
            ];
        } catch (Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public static function getRemittances(PDO $pdo, int $tenantId, array $filters = [], int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $tenantWhere = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = ?";
        $params = ($tenantId === 1) ? [] : [$tenantId];

        $sql = "SELECT * FROM `courier_remittances` WHERE {$tenantWhere}";
        if (!empty($filters['courier'])) {
            $sql .= " AND courier_name = ?";
            $params[] = $filters['courier'];
        }
        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (remittance_number LIKE ? OR bank_account LIKE ?)";
            $q = '%' . $filters['search'] . '%';
            $params[] = $q; $params[] = $q;
        }

        $sql .= " ORDER BY disbursement_date DESC, id DESC LIMIT " . max(1, min(100, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function markReconciled(PDO $pdo, int $tenantId, int $remittanceId): bool
    {
        self::ensureSchema($pdo);
        $tenantWhere = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = ?";
        $params = [$remittanceId];
        if ($tenantId !== 1) $params[] = $tenantId;

        $stmt = $pdo->prepare("UPDATE `courier_remittances` 
            SET `status` = 'reconciled', `discrepancy_amount` = 0.00 
            WHERE `id` = ? AND {$tenantWhere}");
        return $stmt->execute($params);
    }

    public static function generateDiscrepancyClaimNote(array $remit, ?int $tenantId = null): string
    {
        $courier = ucfirst((string)($remit['courier_name'] ?? 'Steadfast'));
        $inv = (string)($remit['remittance_number'] ?? 'N/A');
        $date = (string)($remit['disbursement_date'] ?? date('Y-m-d'));
        $bank = (string)($remit['bank_account'] ?? 'Bank Account');
        $gross = number_format((float)($remit['gross_cod_collected'] ?? 0), 2);
        $expCod = number_format((float)($remit['system_expected_cod'] ?? 0), 2);
        $net = number_format((float)($remit['net_bank_disbursed'] ?? 0), 2);
        $diff = number_format((float)($remit['discrepancy_amount'] ?? 0), 2);

        $shop = 'আমাদের শপ';
        if (function_exists('baby_katha_general_settings')) {
            $tid = $tenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
            $settings = baby_katha_general_settings($tid);
            $shop = !empty($settings['site_name']) ? (string)$settings['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar');
        }

        $text = "🚨 *কুরিয়ার পেআউট স্টেটমেন্টে অমিল ও অডিট ক্লেইম*\n";
        $text .= "বরাবর, {$courier} একাউন্টস / বিলিং ডেস্ক,\n\n";
        $text .= "আপনাদের ইনভয়েস/ব্যাচ *#{$inv}* (তারিখ: {$date}) এর বিপরীতে ব্যাংকে জমাকৃত টাকায় গরমিল পরিলক্ষিত হয়েছে:\n\n";
        $text .= "• ব্যাংক অ্যাকাউন্ট: {$bank}\n";
        $text .= "• সংগৃহীত COD (আপনার হিসাব): ৳{$gross}\n";
        if ((float)($remit['system_expected_cod'] ?? 0) > 0) {
            $text .= "• আমাদের সিস্টেমে সংগৃহীত হওয়ার কথা: ৳{$expCod}\n";
        }
        $text .= "• নিট ব্যাংক ডিপোজিট: ৳{$net}\n";
        $text .= "• মোট গরমিল / অমিল: *৳{$diff}*\n\n";
        $text .= "অনুগ্রহ করে কনসাইনমেন্ট-ওয়ারি বিলের ব্রেকডাউন চেক করে অতিরিক্ত কর্তনকৃত টাকা অবিলম্বে রিফান্ড বা এডজাস্ট করুন।\n";
        $text .= "ধন্যবাদান্তে,\n{$shop} একাউন্টস টিম";

        return $text;
    }
}
