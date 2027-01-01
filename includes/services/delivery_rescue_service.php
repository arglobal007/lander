<?php
declare(strict_types=1);

/**
 * DeliveryRescueService - Phase 1 of Delivery Rescue System.
 * Scheduled scans (09:00 / 14:00 / 19:00 Asia/Dhaka, via api/cron_runner.php)
 * collect hold / return-risk parcels into delivery_rescue_cases so staff can
 * verify with the customer (rider fake-note check) and request urgent
 * reattempt. Phase 2 (auto SMS/WhatsApp) and Phase 3 (auto reattempt via
 * courier API) build on this table.
 *
 * Scope: Mistyrani tenant (2) only for now. Other tenants untouched.
 */
class DeliveryRescueService
{
    public const TENANT_ID = 2; // Mistyrani
    public const SLOTS = [9, 14, 19]; // Asia/Dhaka hours
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_rescue_cases` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 2,
                `order_id` INT NOT NULL,
                `order_number` VARCHAR(50) NULL,
                `customer_name` VARCHAR(150) NULL,
                `customer_phone` VARCHAR(25) NULL,
                `consignment_id` VARCHAR(100) NULL,
                `courier_provider` VARCHAR(50) NULL,
                `cod_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `reason` VARCHAR(255) NULL,
                `delivery_attempt` INT NOT NULL DEFAULT 0,
                `case_status` ENUM('new','contacted','customer_confirmed','reattempt_requested','resolved','returned') NOT NULL DEFAULT 'new',
                `staff_notes` TEXT NULL,
                `first_seen_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `last_seen_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_tenant_order` (`tenant_id`,`order_id`),
                INDEX `idx_status` (`case_status`),
                INDEX `idx_last_seen` (`last_seen_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_rescue_runs` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 2,
                `slot_key` VARCHAR(20) NOT NULL,
                `cases_found` INT NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_tenant_slot` (`tenant_id`,`slot_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            error_log('[DeliveryRescueService::ensureSchema] ' . $e->getMessage());
        }
    }

    /** Current slot key if now (Dhaka) is inside a scheduled window, else null. Window: slot hour + next hour, deduped by runs table. */
    public static function currentSlotKey(?DateTimeImmutable $now = null): ?string
    {
        $now ??= new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
        $hour = (int)$now->format('G');
        foreach (self::SLOTS as $slot) {
            if ($hour === $slot || $hour === $slot + 1) {
                return $now->format('Y-m-d') . '-' . str_pad((string)$slot, 2, '0', STR_PAD_LEFT);
            }
        }
        return null;
    }

    /** Scan hold/return-risk orders for the tenant and upsert rescue cases. */
    public static function scan(PDO $pdo, int $tenantId = self::TENANT_ID, int $limit = 200): array
    {
        self::ensureSchema($pdo);
        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount,
                       o.status, o.courier_status, o.courier_provider, o.consignment_id,
                       COALESCE(o.delivery_attempt,0) AS delivery_attempt
                FROM `orders` o
                WHERE o.tenant_id = :tid
                  AND o.deleted_at IS NULL
                  AND COALESCE(o.is_duplicate,0) = 0
                  AND LOWER(o.status) NOT IN ('delivered','returned','return_received','cancelled','canceled')
                  AND (
                      LOWER(COALESCE(o.courier_status,'')) IN ('hold','on_hold','failed','delivery_failed','rescheduled','unreachable')
                      OR LOWER(o.status) IN ('rto_risk','hold')
                      OR COALESCE(o.delivery_attempt,0) >= 2
                  )
                ORDER BY o.id DESC LIMIT :lim";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':tid', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $up = $pdo->prepare("INSERT INTO `delivery_rescue_cases`
            (tenant_id, order_id, order_number, customer_name, customer_phone, consignment_id, courier_provider, cod_amount, reason, delivery_attempt, last_seen_at)
            VALUES (:tid,:oid,:onum,:cname,:cphone,:cid,:prov,:cod,:reason,:attempt,NOW())
            ON DUPLICATE KEY UPDATE order_number=VALUES(order_number), customer_name=VALUES(customer_name),
              customer_phone=VALUES(customer_phone), consignment_id=VALUES(consignment_id),
              courier_provider=VALUES(courier_provider), cod_amount=VALUES(cod_amount),
              reason=VALUES(reason), delivery_attempt=VALUES(delivery_attempt), last_seen_at=NOW()");
        foreach ($rows as $r) {
            $reason = trim((string)($r['courier_status'] ?? '')) ?: (string)($r['status'] ?? '');
            if ((int)$r['delivery_attempt'] >= 2) $reason .= ' | attempt ' . (int)$r['delivery_attempt'];
            $up->execute([
                'tid' => $tenantId, 'oid' => (int)$r['id'], 'onum' => $r['order_number'] ?? null,
                'cname' => $r['customer_name'] ?? null, 'cphone' => $r['customer_phone'] ?? null,
                'cid' => $r['consignment_id'] ?? null, 'prov' => $r['courier_provider'] ?? null,
                'cod' => (float)($r['total_amount'] ?? 0), 'reason' => mb_substr($reason, 0, 255),
                'attempt' => (int)$r['delivery_attempt'],
            ]);
        }
        return ['scanned' => count($rows), 'tenant_id' => $tenantId];
    }

    /** Cron entry: run once per scheduled slot. Returns status array for cron_runner. */
    public static function runScheduled(PDO $pdo): array
    {
        self::ensureSchema($pdo);
        $slot = self::currentSlotKey();
        if ($slot === null) return ['status' => 'skipped', 'message' => 'Outside 9/14/19 Dhaka slots'];
        try {
            $ins = $pdo->prepare("INSERT IGNORE INTO `delivery_rescue_runs` (tenant_id, slot_key) VALUES (?, ?)");
            $ins->execute([self::TENANT_ID, $slot]);
            if ($ins->rowCount() === 0) return ['status' => 'skipped', 'message' => "Slot {$slot} already ran"];
            $res = self::scan($pdo);
            $pdo->prepare("UPDATE `delivery_rescue_runs` SET cases_found = ? WHERE tenant_id = ? AND slot_key = ?")
                ->execute([$res['scanned'], self::TENANT_ID, $slot]);
            return ['status' => 'success', 'slot' => $slot, 'cases_found' => $res['scanned']];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public static function getCases(PDO $pdo, string $status = 'open', int $limit = 100): array
    {
        self::ensureSchema($pdo);
        $where = 'tenant_id = ' . self::TENANT_ID;
        if ($status === 'open') $where .= " AND case_status NOT IN ('resolved','returned')";
        elseif (in_array($status, ['new','contacted','customer_confirmed','reattempt_requested','resolved','returned'], true)) {
            $where .= ' AND case_status = ' . $pdo->quote($status);
        }
        $stmt = $pdo->query("SELECT * FROM `delivery_rescue_cases` WHERE {$where} ORDER BY delivery_attempt DESC, last_seen_at DESC LIMIT " . (int)$limit);
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    public static function updateCase(PDO $pdo, int $caseId, string $status, string $notes = ''): array
    {
        self::ensureSchema($pdo);
        if (!in_array($status, ['new','contacted','customer_confirmed','reattempt_requested','resolved','returned'], true)) {
            return ['success' => false, 'message' => 'অবৈধ স্ট্যাটাস।'];
        }
        $stmt = $pdo->prepare("UPDATE `delivery_rescue_cases` SET case_status = ?, staff_notes = ? WHERE id = ? AND tenant_id = ?");
        $stmt->execute([$status, $notes ?: null, $caseId, self::TENANT_ID]);
        return ['success' => true, 'message' => 'আপডেট হয়েছে।'];
    }

    public static function getSummary(PDO $pdo): array
    {
        self::ensureSchema($pdo);
        $row = $pdo->query("SELECT COUNT(*) total,
            SUM(case_status='new') new_count,
            SUM(case_status NOT IN ('resolved','returned')) open_count,
            COALESCE(SUM(CASE WHEN case_status NOT IN ('resolved','returned') THEN cod_amount END),0) cod_at_risk
            FROM `delivery_rescue_cases` WHERE tenant_id = " . self::TENANT_ID)->fetch(PDO::FETCH_ASSOC) ?: [];
        $lastRun = $pdo->query("SELECT slot_key, cases_found, created_at FROM `delivery_rescue_runs` WHERE tenant_id = " . self::TENANT_ID . " ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: null;
        return ['total' => (int)($row['total'] ?? 0), 'new_count' => (int)($row['new_count'] ?? 0),
                'open_count' => (int)($row['open_count'] ?? 0), 'cod_at_risk' => (float)($row['cod_at_risk'] ?? 0),
                'last_run' => $lastRun];
    }
}
