<?php
declare(strict_types=1);

/**
 * DeliveryRescueService - Phase 1+2 of Delivery Rescue System.
 * Instant scans every 5 minutes (via api/cron_runner.php) + 09/14/19 summary slots
 * collect hold / return-risk parcels into delivery_rescue_cases so staff can
 * verify with the customer (rider fake-note check) and request urgent
 * reattempt. Phase 2: new case -> instant customer WhatsApp+SMS (once per case, deduped)
 * + merchant alert flag for admin desk. Phase 3: auto reattempt via courier API.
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
            $pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_rider_notifications` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 2,
                `order_id` INT NOT NULL,
                `rider_phone` VARCHAR(32) NOT NULL,
                `notify_status` VARCHAR(120) NULL,
                `notified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_tenant_order_rider` (`tenant_id`,`order_id`,`rider_phone`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_rescue_escalations` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 2,
                `case_id` INT UNSIGNED NOT NULL,
                `attempt_level` TINYINT NOT NULL,
                `notify_status` VARCHAR(120) NULL,
                `merchant_alerted_at` DATETIME NULL,
                `notified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_case_level` (`case_id`,`attempt_level`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            foreach (['customer_notified_at' => 'DATETIME NULL', 'notify_status' => 'VARCHAR(120) NULL', 'merchant_alerted_at' => 'DATETIME NULL', 'escalation_level' => 'TINYINT NOT NULL DEFAULT 0'] as $col => $def) {
                if (empty($pdo->query("SHOW COLUMNS FROM `delivery_rescue_cases` LIKE '{$col}'")->fetchAll())) {
                    $pdo->exec("ALTER TABLE `delivery_rescue_cases` ADD COLUMN `{$col}` {$def}");
                }
            }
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
        $newCases = [];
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
            if ($up->rowCount() === 1) { // INSERT (update returns 2, no-change 0)
                $r['case_id'] = (int)$pdo->lastInsertId();
                $newCases[] = $r;
            }
        }
        return ['scanned' => count($rows), 'tenant_id' => $tenantId, 'new_cases' => $newCases];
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


    /** Phase 2 cron entry: scan every 5 minutes, instantly notify new cases. */
    public static function runInstant(PDO $pdo): array
    {
        self::ensureSchema($pdo);
        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
        $bucket = $now->format('Y-m-d-H-') . str_pad((string)(intdiv((int)$now->format('i'), 5) * 5), 2, '0', STR_PAD_LEFT);
        $slot = 'instant-' . $bucket;
        try {
            $ins = $pdo->prepare("INSERT IGNORE INTO `delivery_rescue_runs` (tenant_id, slot_key) VALUES (?, ?)");
            $ins->execute([self::TENANT_ID, $slot]);
            if ($ins->rowCount() === 0) return ['status' => 'skipped', 'message' => "Instant bucket {$slot} already ran"];
            $res = self::scan($pdo);
            $notified = self::processEscalations($pdo);
            $riderNotified = self::notifyRiderAssigned($pdo);
            $pdo->prepare("UPDATE `delivery_rescue_runs` SET cases_found = ? WHERE tenant_id = ? AND slot_key = ?")
                ->execute([$res['scanned'], self::TENANT_ID, $slot]);
            return ['status' => 'success', 'slot' => $slot, 'cases_found' => $res['scanned'],
                    'new_cases' => count($res['new_cases'] ?? []), 'notified' => $notified, 'rider_notified' => $riderNotified];
        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Attempt escalation, once per case per level (unique claim):
     * level 1 first fail instant, level 2 reminder, level 3 emergency
     * 'আজ না নিলে cancel হয়ে যাবে'. Merchant alert flag each level.
     * Level from delivery_attempt (0/1 -> 1, 2 -> 2, >=3 -> 3); a case first
     * seen at attempt 3 gets only the emergency message, not 1+2.
     */
    public static function processEscalations(PDO $pdo, int $limit = 100): int
    {
        self::ensureSchema($pdo);
        $cases = $pdo->query("SELECT * FROM `delivery_rescue_cases` WHERE tenant_id = " . self::TENANT_ID . "
            AND case_status NOT IN ('resolved','returned','customer_confirmed')
            AND customer_phone IS NOT NULL AND customer_phone <> ''
            AND last_seen_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
            ORDER BY delivery_attempt DESC, id DESC LIMIT " . (int)$limit)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $sent = 0;
        foreach ($cases as $case) {
            $level = max(1, min(3, (int)($case['delivery_attempt'] ?? 0)));
            $claim = $pdo->prepare("INSERT IGNORE INTO `delivery_rescue_escalations` (tenant_id, case_id, attempt_level, merchant_alerted_at) VALUES (?,?,?,NOW())");
            $claim->execute([self::TENANT_ID, (int)$case['id'], $level]);
            if ($claim->rowCount() === 0) continue; // already sent this level
            $name = trim((string)($case['customer_name'] ?? '')) ?: 'প্রিয় গ্রাহক';
            $orderNo = (string)($case['order_number'] ?? $case['order_id'] ?? '');
            $cod = number_format((float)($case['cod_amount'] ?? 0));
            if ($level === 1) {
                $msg = "আসসালামু আলাইকুম {$name}, Misty Rani Shop থেকে বলছি। আপনার পার্সেল (অর্ডার {$orderNo}, ৳{$cod}) ডেলিভারি হয়নি বলে রাইডার জানিয়েছেন। "
                     . "আপনি কি পার্সেলটি বাতিল করেছেন, নাকি নিতে চান? নিতে চাইলে এখনই এই নম্বরে কল/রিপ্লাই করুন — রাইডার এলাকায় থাকতেই আবার পাঠানোর ব্যবস্থা করব। ধন্যবাদ।";
            } elseif ($level === 2) {
                $msg = "আসসালামু আলাইকুম {$name}, মনে করিয়ে দিচ্ছি — Misty Rani Shop-এর আপনার পার্সেল (অর্ডার {$orderNo}, ৳{$cod}) দ্বিতীয়বারও ডেলিভারি হয়নি। "
                     . "অনুগ্রহ করে ফোনটি কাছে রাখুন এবং নিতে চাইলে এখনই কল/রিপ্লাই করে জানান, আমরা আবার ডেলিভারির ব্যবস্থা করব। ধন্যবাদ।";
            } else {
                $msg = "জরুরি: আসসালামু আলাইকুম {$name}, Misty Rani Shop-এর আপনার পার্সেল (অর্ডার {$orderNo}, ৳{$cod}) তৃতীয়বার ডেলিভারি হয়নি। "
                     . "আজ না নিলে অর্ডারটি cancel হয়ে যাবে এবং পার্সেল ফেরত চলে যাবে। নিতে চাইলে এখনই এই নম্বরে কল/রিপ্লাই করুন। ধন্যবাদ।";
            }
            $status = self::sendBoth($pdo, (string)$case['customer_phone'], $msg, (int)$case['id']);
            $pdo->prepare("UPDATE `delivery_rescue_escalations` SET notify_status = ? WHERE case_id = ? AND attempt_level = ?")
                ->execute([mb_substr(implode(',', $status), 0, 120), (int)$case['id'], $level]);
            $pdo->prepare("UPDATE `delivery_rescue_cases` SET escalation_level = ?, merchant_alerted_at = NOW(),
                customer_notified_at = COALESCE(customer_notified_at, NOW()), notify_status = ? WHERE id = ? AND tenant_id = ?")
                ->execute([$level, mb_substr('L' . $level . ':' . implode(',', $status), 0, 120), (int)$case['id'], self::TENANT_ID]);
            $sent++;
        }
        return $sent;
    }

    /** Instant WhatsApp+SMS to customer, exactly once per case (atomic claim). */
    public static function notifyCustomer(PDO $pdo, array $case): bool
    {
        self::ensureSchema($pdo);
        $caseId = (int)($case['case_id'] ?? $case['id'] ?? 0);
        $phone = trim((string)($case['customer_phone'] ?? ''));
        if ($caseId <= 0 || $phone === '') return false;
        // Claim first so parallel cron runs cannot double-message.
        $claim = $pdo->prepare("UPDATE `delivery_rescue_cases` SET customer_notified_at = NOW(), merchant_alerted_at = NOW()
            WHERE id = ? AND tenant_id = ? AND customer_notified_at IS NULL");
        $claim->execute([$caseId, self::TENANT_ID]);
        if ($claim->rowCount() === 0) return false;

        $name = trim((string)($case['customer_name'] ?? '')) ?: 'প্রিয় গ্রাহক';
        $orderNo = (string)($case['order_number'] ?? $case['order_id'] ?? '');
        $cod = number_format((float)($case['cod_amount'] ?? $case['total_amount'] ?? 0));
        $msg = "আসসালামু আলাইকুম {$name}, Misty Rani Shop থেকে বলছি। আপনার পার্সেল (অর্ডার {$orderNo}, ৳{$cod}) ডেলিভারি হয়নি বলে রাইডার জানিয়েছেন। "
             . "আপনি কি পার্সেলটি বাতিল করেছেন, নাকি নিতে চান? নিতে চাইলে এখনই এই নম্বরে কল/রিপ্লাই করুন — রাইডার এলাকায় থাকতেই আবার পাঠানোর ব্যবস্থা করব। ধন্যবাদ।";
        $status = self::sendBoth($pdo, $phone, $msg, $caseId);
        $pdo->prepare("UPDATE `delivery_rescue_cases` SET notify_status = ? WHERE id = ? AND tenant_id = ?")
            ->execute([mb_substr(implode(',', $status), 0, 120), $caseId, self::TENANT_ID]);
        return true;
    }


    /** Send WhatsApp AND SMS together immediately (no delay between channels). */
    private static function sendBoth(PDO $pdo, string $phone, string $msg, int $refId = 0): array
    {
        $status = [];
        try {
            require_once __DIR__ . '/whatsapp_cloud_service.php';
            $wa = WhatsAppCloudService::sendInteractiveButtons($pdo, self::TENANT_ID, $phone, $msg, [
                ['id' => 'rescue_confirm_' . $refId, 'title' => 'পার্সেল নেব'],
                ['id' => 'rescue_cancel_' . $refId, 'title' => 'বাতিল করেছি'],
            ]);
            $status[] = 'wa:' . (!empty($wa['simulated']) ? 'not_configured' : (!empty($wa['ok']) ? 'sent' : 'failed'));
        } catch (Throwable $e) { $status[] = 'wa:error'; }
        $status[] = 'sms:' . self::sendSms($pdo, $phone, $msg);
        return $status;
    }

    /** Rider assigned -> instant WhatsApp+SMS with rider phone, once per order+rider. */
    public static function notifyRiderAssigned(PDO $pdo, int $limit = 50): int
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount,
                o.rider_name, o.rider_phone
            FROM `orders` o
            LEFT JOIN `delivery_rider_notifications` n
              ON n.tenant_id = o.tenant_id AND n.order_id = o.id AND n.rider_phone = o.rider_phone
            WHERE o.tenant_id = :tid AND o.deleted_at IS NULL
              AND o.rider_phone IS NOT NULL AND o.rider_phone <> ''
              AND o.customer_phone IS NOT NULL AND o.customer_phone <> ''
              AND LOWER(o.status) NOT IN ('delivered','returned','return_received','cancelled','canceled')
              AND (LOWER(COALESCE(o.courier_status,'')) IN ('assigned_for_delivery','out_for_delivery','delivering','hold','on_hold','failed','delivery_failed','rescheduled','unreachable')
                   OR o.assigned_for_delivery_at IS NOT NULL)
              AND n.id IS NULL
            ORDER BY o.id DESC LIMIT :lim");
        $stmt->bindValue(':tid', self::TENANT_ID, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $sent = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $o) {
            $claim = $pdo->prepare("INSERT IGNORE INTO `delivery_rider_notifications` (tenant_id, order_id, rider_phone) VALUES (?,?,?)");
            $claim->execute([self::TENANT_ID, (int)$o['id'], (string)$o['rider_phone']]);
            if ($claim->rowCount() === 0) continue;
            $name = trim((string)($o['customer_name'] ?? '')) ?: 'প্রিয় গ্রাহক';
            $rider = trim((string)($o['rider_name'] ?? ''));
            $msg = "আসসালামু আলাইকুম {$name}, Misty Rani Shop-এর আপনার পার্সেল (অর্ডার " . (string)($o['order_number'] ?? $o['id'])
                 . ", ৳" . number_format((float)($o['total_amount'] ?? 0)) . ") ডেলিভারির জন্য রাইডার"
                 . ($rider !== '' ? " {$rider}" : '') . " নির্ধারণ করা হয়েছে। রাইডারের নম্বর: " . (string)$o['rider_phone']
                 . " — প্রয়োজনে সরাসরি এই নম্বরে কল করুন। অনুগ্রহ করে ফোনটি কাছে রাখুন। ধন্যবাদ।";
            $status = self::sendBoth($pdo, (string)$o['customer_phone'], $msg, (int)$o['id']);
            $pdo->prepare("UPDATE `delivery_rider_notifications` SET notify_status = ? WHERE tenant_id = ? AND order_id = ? AND rider_phone = ?")
                ->execute([mb_substr(implode(',', $status), 0, 120), self::TENANT_ID, (int)$o['id'], (string)$o['rider_phone']]);
            $sent++;
        }
        return $sent;
    }

    /** Whether customer WhatsApp/SMS can actually be sent (for admin warning banner). */
    public static function notificationStatus(PDO $pdo): array
    {
        $sms = self::smsConfig($pdo);
        $waConfigured = false;
        try {
            $stmt = $pdo->prepare("SELECT phone_number_id, access_token FROM `meta_whatsapp_settings` WHERE tenant_id = ? ORDER BY id ASC LIMIT 1");
            $stmt->execute([self::TENANT_ID]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $waConfigured = trim((string)($row['phone_number_id'] ?? '')) !== '' && trim((string)($row['access_token'] ?? '')) !== '';
        } catch (Throwable $e) {}
        return [
            'whatsapp_configured' => $waConfigured,
            'sms_configured' => $sms['url'] !== '' && $sms['key'] !== '',
        ];
    }

    private static function smsConfig(PDO $pdo): array
    {
        $cfg = ['url' => (string)($_ENV['SMS_GATEWAY_BASE_URL'] ?? ''), 'key' => (string)($_ENV['SMS_GATEWAY_API_KEY'] ?? ''),
                'secret' => (string)($_ENV['SMS_GATEWAY_API_SECRET'] ?? ''), 'sender' => (string)($_ENV['SMS_GATEWAY_SENDER_ID'] ?? '')];
        if ($cfg['url'] === '' || $cfg['key'] === '') {
            try {
                $rows = $pdo->query("SELECT `key_name`,`value` FROM `platform_settings` WHERE `key_name` LIKE 'sms_gateway_%'")
                    ->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
                $cfg['url'] = $cfg['url'] ?: (string)($rows['sms_gateway_base_url'] ?? '');
                $cfg['key'] = $cfg['key'] ?: (string)($rows['sms_gateway_api_key'] ?? '');
                $cfg['secret'] = $cfg['secret'] ?: (string)($rows['sms_gateway_api_secret'] ?? '');
                $cfg['sender'] = $cfg['sender'] ?: (string)($rows['sms_gateway_sender_id'] ?? '');
            } catch (Throwable $e) {}
        }
        return $cfg;
    }

    private static function sendSms(PDO $pdo, string $phone, string $msg): string
    {
        $cfg = self::smsConfig($pdo);
        if ($cfg['url'] === '' || $cfg['key'] === '') return 'not_configured';
        try {
            $ch = curl_init($cfg['url']);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 15,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $cfg['key']],
                CURLOPT_POSTFIELDS => json_encode(['api_key' => $cfg['key'], 'api_secret' => $cfg['secret'],
                    'sender_id' => $cfg['sender'], 'to' => $phone, 'message' => $msg], JSON_UNESCAPED_UNICODE)]);
            curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $ok = $code >= 200 && $code < 300;
            try {
                require_once __DIR__ . '/platform_sms_service.php';
                PlatformSmsService::ensureSchema($pdo);
                $pdo->prepare("INSERT INTO `tenant_sms_logs` (tenant_id, recipient_phone, message_body, status) VALUES (?,?,?,?)")
                    ->execute([self::TENANT_ID, $phone, mb_substr($msg, 0, 500), $ok ? 'sent' : 'failed']);
            } catch (Throwable $e) {}
            return $ok ? 'sent' : 'failed';
        } catch (Throwable $e) { return 'error'; }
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
