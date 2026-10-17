<?php
declare(strict_types=1);

/**
 * MetaTokenService - FAANG-Grade Token Lifecycle, Diagnostics & Storage Engine
 * Strict 200-300 lines limit enforced (Global Rule 3).
 * Multi-Tenant Isolated: Supports store-scoped token storage with Master Tenant fallback.
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 * Line Count: Strictly < 190 lines
 */

class MetaTokenService
{
    public const GRAPH_VERSION = 'v21.0';
    public const GRAPH_BASE = 'https://graph.facebook.com/' . self::GRAPH_VERSION;
    private static bool $schemaReady = false;

    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaReady) return;
        self::$schemaReady = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS meta_marketing_settings (
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                setting_key VARCHAR(80) NOT NULL,
                setting_value TEXT NOT NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (tenant_id, setting_key),
                INDEX idx_tenant_setting (tenant_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $cols = $pdo->query("SHOW COLUMNS FROM `meta_marketing_settings` LIKE 'tenant_id'")->fetchAll();
                if (empty($cols)) {
                    $pdo->exec("ALTER TABLE `meta_marketing_settings` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 FIRST");
                    try { $pdo->exec("ALTER TABLE `meta_marketing_settings` DROP PRIMARY KEY"); } catch (Throwable $e) {}
                    try { $pdo->exec("ALTER TABLE `meta_marketing_settings` ADD PRIMARY KEY (tenant_id, setting_key)"); } catch (Throwable $e) {}
                }
            } catch (Throwable $e) {}
        } catch (Throwable $e) {
            error_log('[MetaTokenService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getActiveToken(PDO $pdo, ?int $tenantId = null): ?string
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);

        try {
            $stmt = $pdo->prepare("SELECT setting_value FROM meta_marketing_settings WHERE tenant_id = ? AND setting_key = 'fb_user_token' LIMIT 1");
            $stmt->execute([$t]);
            $dbToken = $stmt->fetchColumn();
            if ($dbToken && is_string($dbToken) && strlen(trim($dbToken)) > 20) return trim($dbToken);

            if ($t > 1) {
                $stmtM = $pdo->prepare("SELECT setting_value FROM meta_marketing_settings WHERE (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0) AND setting_key = 'fb_user_token' LIMIT 1");
                $stmtM->execute();
                $mToken = $stmtM->fetchColumn();
                if ($mToken && is_string($mToken) && strlen(trim($mToken)) > 20) return trim($mToken);
            }
        } catch (Throwable $e) {
            error_log('[MetaTokenService::getActiveToken] ' . $e->getMessage());
        }

        $envToken = getenv('FB_USER_TOKEN') ?: ($_ENV['FB_USER_TOKEN'] ?? $_SERVER['FB_USER_TOKEN'] ?? '');
        if (!empty($envToken)) return trim((string)$envToken);

        $candidates = [__DIR__ . '/../../.env', __DIR__ . '/../.env', __DIR__ . '/../../storage/.env.persistent'];
        foreach ($candidates as $envPath) {
            if (file_exists($envPath)) {
                $c = @file_get_contents($envPath);
                if ($c && preg_match('/(?:FB_USER_TOKEN|META_USER_TOKEN)\s*=\s*["\']?([^"\'\r\n]+)/', $c, $m)) {
                    $tok = trim($m[1]);
                    if (strlen($tok) > 20) return $tok;
                }
            }
        }
        return null;
    }

    public static function saveToken(PDO $pdo, string $token, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        $clean = trim($token);
        if (strlen($clean) < 20) return false;

        try {
            $stmt = $pdo->prepare("INSERT INTO meta_marketing_settings (tenant_id, setting_key, setting_value) 
                VALUES (?, 'fb_user_token', ?) 
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
            return $stmt->execute([$t, $clean]);
        } catch (Throwable $e) {
            error_log('[MetaTokenService::saveToken] ' . $e->getMessage());
            return false;
        }
    }

    public static function deleteToken(PDO $pdo, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        try {
            return $pdo->prepare("DELETE FROM meta_marketing_settings WHERE tenant_id = ? AND setting_key = 'fb_user_token'")->execute([self::resolveTenantId($tenantId)]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function inspectToken(string $token): array
    {
        $clean = trim($token);
        if (strlen($clean) < 20) return ['ok' => false, 'error' => 'টোকেনের দৈর্ঘ্য সঠিক নয়। ন্যূনতম ২০ অক্ষর হতে হবে।'];

        $ch = curl_init(self::GRAPH_BASE . '/me?fields=id,name,permissions&access_token=' . urlencode($clean));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $res = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError !== '') return ['ok' => false, 'error' => 'কানেকশন সমস্যা: ' . $curlError];

        $json = json_decode((string)$res, true);
        if ($httpCode >= 400 || !empty($json['error'])) {
            $errCode = $json['error']['code'] ?? $httpCode;
            $rawMsg = $json['error']['message'] ?? 'মেটা এপিআই এরর';
            return ['ok' => false, 'error' => self::formatHumanError($rawMsg, $errCode), 'raw_error' => $rawMsg, 'error_code' => $errCode];
        }

        $grantedPermissions = [];
        if (!empty($json['permissions']['data'])) {
            foreach ($json['permissions']['data'] as $p) {
                if (($p['status'] ?? '') === 'granted') $grantedPermissions[] = $p['permission'] ?? '';
            }
        }

        $adAccCount = 0; $adAccNames = [];
        $accCh = curl_init(self::GRAPH_BASE . '/me/adaccounts?fields=id,name,account_status&limit=10&access_token=' . urlencode($clean));
        curl_setopt($accCh, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($accCh, CURLOPT_TIMEOUT, 10);
        curl_setopt($accCh, CURLOPT_SSL_VERIFYPEER, true);
        $accRes = curl_exec($accCh);
        curl_close($accCh);
        $accJson = json_decode((string)$accRes, true);
        if (!empty($accJson['data'])) {
            $adAccCount = count($accJson['data']);
            foreach ($accJson['data'] as $acc) $adAccNames[] = $acc['name'] ?? ('Account ' . $acc['id']);
        }

        $userName = $json['name'] ?? 'Meta User';
        return [
            'ok' => true,
            'user_id' => $json['id'] ?? '',
            'user_name' => $userName,
            'is_system_user' => (str_contains(strtolower($userName), 'system') || empty($json['permissions']['data'])),
            'granted_permissions' => array_values(array_filter($grantedPermissions)),
            'ad_accounts_count' => $adAccCount,
            'ad_accounts' => $adAccNames,
            'checked_at' => date('Y-m-d H:i:s')
        ];
    }

    private static function formatHumanError(string $rawMsg, int|string $code): string
    {
        if (str_contains($rawMsg, 'Session has expired') || str_contains($rawMsg, 'session has been invalidated')) {
            return 'মেটা সেশন ও টোকেনের মেয়াদ শেষ হয়ে গেছে। অনুগ্রহ করে একটি নতুন অ্যাক্সেস টোকেন দিন।';
        }
        if (str_contains($rawMsg, 'Error validating access token') || (int)$code === 190) {
            return 'মেটা অ্যাক্সেস টোকেনটি সঠিক নয় বা বাতিল করা হয়েছে।';
        }
        if (str_contains($rawMsg, 'Permissions error')) {
            return 'টোকেনটিতে বিজ্ঞাপন বা পেজ ম্যানেজ করার প্রয়োজনীয় অনুমতি (Permissions) নেই।';
        }
        return 'মেটা এপিআই এরর (' . $code . '): ' . $rawMsg;
    }
}
