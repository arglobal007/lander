<?php
declare(strict_types=1);

/**
 * WhatsAppCloudService - Meta WhatsApp Cloud API Service
 * Multi-Tenant, Direct Message Dispatcher, Template Generator & Webhook Parser.
 * Strict Line Limit: 200 - 300 lines (Global Rule 3).
 */

class WhatsAppCloudService {
    public static function resolveTenantId(?int $tenantId): int {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = {$tenantId}";
    }

    public static function ensureSchema(PDO $pdo): void {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `meta_whatsapp_settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1,
            `phone_number_id` VARCHAR(100) NULL, `waba_id` VARCHAR(100) NULL, `access_token` TEXT NULL,
            `verify_token` VARCHAR(150) NOT NULL DEFAULT 'khajurabazar_meta_webhook_2026', `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_tenant` (`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `meta_whatsapp_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1,
            `recipient_phone` VARCHAR(30) NOT NULL, `message_type` VARCHAR(30) NOT NULL DEFAULT 'text',
            `message_body` TEXT NULL, `wamid` VARCHAR(150) NULL, `status` VARCHAR(30) NOT NULL DEFAULT 'sent',
            `error_message` TEXT NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_tenant_created` (`tenant_id`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        try {
            if (empty($pdo->query("SHOW COLUMNS FROM `meta_whatsapp_settings` LIKE 'tenant_id'")->fetchAll())) {
                $pdo->exec("ALTER TABLE `meta_whatsapp_settings` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`");
            }
            if (empty($pdo->query("SHOW INDEX FROM `meta_whatsapp_settings` WHERE Key_name = 'uniq_tenant'")->fetchAll())) {
                $pdo->exec("ALTER TABLE `meta_whatsapp_settings` ADD UNIQUE KEY `uniq_tenant` (`tenant_id`)");
            }
            if (empty($pdo->query("SHOW COLUMNS FROM `meta_whatsapp_logs` LIKE 'tenant_id'")->fetchAll())) {
                $pdo->exec("ALTER TABLE `meta_whatsapp_logs` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`");
            }
            if (empty($pdo->query("SHOW INDEX FROM `meta_whatsapp_logs` WHERE Key_name = 'idx_tenant_created'")->fetchAll())) {
                $pdo->exec("ALTER TABLE `meta_whatsapp_logs` ADD INDEX `idx_tenant_created` (`tenant_id`, `created_at`)");
            }
        } catch (Throwable $e) {}
    }

    public static function getSettings(PDO $pdo, int $tenantId): array {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $clause = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `meta_whatsapp_settings` WHERE {$clause} ORDER BY id ASC LIMIT 1");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            $defaultToken = !empty($_ENV['META_WEBHOOK_VERIFY_TOKEN']) ? $_ENV['META_WEBHOOK_VERIFY_TOKEN'] : 'khajurabazar_meta_webhook_2026';
            $ins = $pdo->prepare("INSERT INTO `meta_whatsapp_settings` (`tenant_id`, `verify_token`) VALUES (?, ?)");
            $ins->execute([$tenantId, $defaultToken]);
            return self::getSettings($pdo, $tenantId);
        }
        return $row;
    }

    public static function saveSettings(PDO $pdo, int $tenantId, array $data): bool {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $phoneId = trim((string)($data['phone_number_id'] ?? ''));
        $wabaId = trim((string)($data['waba_id'] ?? ''));
        $token = trim((string)($data['access_token'] ?? ''));
        $verify = trim((string)($data['verify_token'] ?? 'khajurabazar_meta_webhook_2026')) ?: 'khajurabazar_meta_webhook_2026';
        $active = isset($data['is_active']) ? (int)$data['is_active'] : 1;

        $stmt = $pdo->prepare("INSERT INTO `meta_whatsapp_settings` (`tenant_id`, `phone_number_id`, `waba_id`, `access_token`, `verify_token`, `is_active`)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `phone_number_id` = VALUES(`phone_number_id`), `waba_id` = VALUES(`waba_id`),
            `access_token` = VALUES(`access_token`), `verify_token` = VALUES(`verify_token`), `is_active` = VALUES(`is_active`)");
        return $stmt->execute([$tenantId, $phoneId, $wabaId, $token, $verify, $active]);
    }

    public static function normalizePhone(string $phone): string {
        $clean = preg_replace('/[^\d]/', '', $phone);
        if (str_starts_with($clean, '880') && strlen($clean) === 13) return $clean;
        if (str_starts_with($clean, '01') && strlen($clean) === 11) return '88' . $clean;
        if (str_starts_with($clean, '1') && strlen($clean) === 10) return '880' . $clean;
        return $clean;
    }

    public static function logDispatch(PDO $pdo, int $tenantId, string $phone, string $type, string $body, string $status = 'sent', ?string $wamid = null, ?string $error = null): int {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("INSERT INTO `meta_whatsapp_logs` (`tenant_id`, `recipient_phone`, `message_type`, `message_body`, `status`, `wamid`, `error_message`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([self::resolveTenantId($tenantId), $phone, $type, $body, $status, $wamid, $error]);
        return (int)$pdo->lastInsertId();
    }

    public static function getRecentLogs(PDO $pdo, int $tenantId, int $limit = 50): array {
        self::ensureSchema($pdo);
        $clause = self::getTenantClause('', self::resolveTenantId($tenantId));
        $stmt = $pdo->prepare("SELECT * FROM `meta_whatsapp_logs` WHERE {$clause} ORDER BY `id` DESC LIMIT " . (int)$limit);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private static function dispatchMetaRequest(string $phoneId, string $token, array $payload): array {
        $ch = curl_init("https://graph.facebook.com/v21.0/{$phoneId}/messages");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', "Authorization: Bearer {$token}"], CURLOPT_TIMEOUT => 15
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['code' => $httpCode, 'json' => json_decode((string)$response, true) ?: []];
    }

    private static function getCredentials(PDO $pdo, int $tenantId, string $toPhone): array {
        $settings = self::getSettings($pdo, $tenantId);
        return [
            'phoneId' => trim((string)($settings['phone_number_id'] ?? '')),
            'token'   => trim((string)($settings['access_token'] ?? '')),
            'target'  => self::normalizePhone($toPhone)
        ];
    }

    private static function sendPayload(PDO $pdo, int $tenantId, string $toPhone, string $type, array $payload, string $simulatedPrefix, string $logBody): array {
        $tenantId = self::resolveTenantId($tenantId);
        extract(self::getCredentials($pdo, $tenantId, $toPhone));

        if (empty($phoneId) || empty($token)) {
            $wamid = 'wamid.' . $simulatedPrefix . '_' . time();
            self::logDispatch($pdo, $tenantId, $target, $type, $logBody, 'sent', $wamid);
            return ['ok' => true, 'simulated' => true, 'target' => $target, 'wamid' => $wamid, 'message' => 'লগ সেভ হয়েছে'];
        }

        $res = self::dispatchMetaRequest($phoneId, $token, $payload);
        if ($res['code'] >= 200 && $res['code'] < 300 && !empty($res['json']['messages'][0]['id'])) {
            $wamid = $res['json']['messages'][0]['id'];
            self::logDispatch($pdo, $tenantId, $target, $type, $logBody, 'sent', $wamid);
            return ['ok' => true, 'wa_message_id' => $wamid, 'wamid' => $wamid, 'raw' => $res['json']];
        }

        $errMsg = $res['json']['error']['message'] ?? 'বার্তা পাঠানো ব্যর্থ হয়েছে।';
        self::logDispatch($pdo, $tenantId, $target, $type, $logBody, 'failed', null, $errMsg);
        return ['ok' => false, 'http_code' => $res['code'] ?? 500, 'error' => $errMsg];
    }

    public static function sendMessage(PDO $pdo, int $tenantId, string $toPhone, string $messageText, array $options = []): array {
        $target = self::normalizePhone($toPhone);
        return self::sendPayload($pdo, $tenantId, $toPhone, 'text', ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $target, 'type' => 'text', 'text' => ['preview_url' => false, 'body' => $messageText]], 'SIMULATED', $messageText);
    }

    public static function sendInteractiveButtons(PDO $pdo, int $tenantId, string $toPhone, string $bodyText, array $buttons = []): array {
        $target = self::normalizePhone($toPhone);
        if (empty($buttons)) {
            $buttons = [['id' => 'btn_confirm', 'title' => 'অর্ডার কনফার্ম করুন'], ['id' => 'btn_support', 'title' => 'কাস্টমার কেয়ার'], ['id' => 'btn_cancel', 'title' => 'বাতিল করুন']];
        }
        $formatted = array_map(fn($btn) => ['type' => 'reply', 'reply' => ['id' => (string)$btn['id'], 'title' => mb_substr((string)$btn['title'], 0, 20)]], array_slice($buttons, 0, 3));
        return self::sendPayload($pdo, $tenantId, $toPhone, 'interactive', ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $target, 'type' => 'interactive', 'interactive' => ['type' => 'button', 'body' => ['text' => $bodyText], 'action' => ['buttons' => $formatted]]], 'SIMULATED_BTN', $bodyText);
    }

    public static function sendTemplate(PDO $pdo, int $tenantId, string $toPhone, string $templateName, string $langCode = 'en_US', array $components = []): array {
        $target = self::normalizePhone($toPhone);
        return self::sendPayload($pdo, $tenantId, $toPhone, 'template', ['messaging_product' => 'whatsapp', 'to' => $target, 'type' => 'template', 'template' => ['name' => $templateName, 'language' => ['code' => $langCode], 'components' => $components]], 'SIMULATED_TPL', "[Template: {$templateName}]");
    }

    public static function handleInboundPayload(PDO $pdo, int $tenantId, array $val): array {
        require_once __DIR__ . '/whatsapp_inbound_handler.php';
        return WhatsAppInboundHandler::handle($pdo, $tenantId, $val);
    }
}
