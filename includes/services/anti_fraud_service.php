<?php
declare(strict_types=1);

/**
 * KhajuraBazar Shield Armor: Central Anti-Fraud & Anti-Spam Service
 * Protects merchant against duplicate spam, bot honeypots & velocity attacks.
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 2.0.0
 */
require_once __DIR__ . '/anti_fraud_blacklist_helper.php';

class AntiFraudService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = ($prefix !== '' ? "{$prefix}." : "") . 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function cleanPhone(string $phone): string
    {
        $clean = preg_replace('/\D+/', '', $phone);
        return (str_starts_with($clean, '880') && strlen($clean) === 13) ? substr($clean, 2) : $clean;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        AntiFraudBlacklistHelper::ensureSchema($pdo);
    }

    public static function getClientIp(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $header) {
            if (!empty($_SERVER[$header])) {
                $ips = explode(',', (string)$_SERVER[$header]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public static function getDeviceFingerprint(?string $customFp = null): string
    {
        if ($customFp !== null && preg_match('/^[a-f0-9]{32,64}$/i', $customFp)) return strtolower($customFp);
        $cookieFp = $_COOKIE['_kb_did'] ?? $_POST['device_fingerprint'] ?? '';
        if (is_string($cookieFp) && preg_match('/^[a-f0-9]{32,64}$/i', $cookieFp)) return strtolower($cookieFp);
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $lang = (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
        return hash('sha256', $ua . '|' . $lang . '|' . self::getClientIp());
    }

    public static function evaluate(PDO $pdo, string $phone, ?string $deviceFp = null, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tenantId);
        $ip = self::getClientIp();
        $device = self::getDeviceFingerprint($deviceFp);
        $cleanPhone = self::cleanPhone($phone);

        // 1. Honeypot check (Automated Bot Trap)
        if (!empty($_POST['website_url']) || !empty($_POST['honeypot_email'])) {
            return ['allowed' => false, 'reason' => 'bot_trap', 'message' => 'অস্বাভাবিক কার্যকলাপ শনাক্ত হয়েছে।'];
        }

        // 2. Store-scoped Blacklist check
        try {
            $stmt = $pdo->prepare("SELECT type, reason FROM `fraud_blacklist` WHERE {$tClause} AND ((type = 'ip' AND value = ?) OR (type = 'phone' AND value IN (?, ?)) OR (type = 'device' AND value = ?)) LIMIT 1");
            $stmt->execute([$ip, $cleanPhone, '88' . $cleanPhone, $device]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                return ['allowed' => false, 'reason' => 'blacklist', 'message' => 'দুঃখিত, এই মুহূর্ত থেকে আপনার অর্ডার গ্রহণ স্থগিত রাখা হয়েছে।'];
            }
        } catch (Throwable $e) {}

        // 3. Same Phone Order Frequency & Max 2 Orders Threshold Check
        try {
            $hasCust = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'orders', 'customer_phone') : false;
            $phoneCol = $hasCust ? 'customer_phone' : 'phone';

            $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` WHERE ({$phoneCol} = ? OR {$phoneCol} = ?) AND {$tClause} AND status IN ('Pending', 'Processing', 'Confirmed', 'On Hold') AND order_date >= (NOW() - INTERVAL 48 HOUR)");
            $cntStmt->execute([$cleanPhone, '88' . $cleanPhone]);
            $activeCount = (int)$cntStmt->fetchColumn();

            // Strict Policy: Max 2 orders allowed online. 3rd+ attempt is blocked with direct call message!
            if ($activeCount >= 2) {
                $settings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($tenantId) : [];
                $supportPhone = !empty($settings['support_phone']) ? $settings['support_phone'] : '01836291136';
                return [
                    'allowed' => false,
                    'reason' => 'max_duplicate_limit',
                    'message' => "অলরেডি আপনি এর আগে অর্ডার করছেন। যদি আরও কিছু নেওয়ার থাকে তাহলে আপনি ডাইরেক্ট কল করে অর্ডার করতে পারেন: {$supportPhone}"
                ];
            }
        } catch (Throwable $e) {
            error_log('[AntiFraudService::phoneVelocity] ' . $e->getMessage());
        }

        // 4. Same IP or Device Velocity (Anti-Flooding: max 3 orders/hour, auto-ban at 5+/24h)
        try {
            $velStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` WHERE (ip_address = :ip OR (device_fingerprint IS NOT NULL AND device_fingerprint != '' AND device_fingerprint = :device)) AND {$tClause} AND order_date >= (NOW() - INTERVAL 1 HOUR)");
            $velStmt->execute(['ip' => $ip, 'device' => $device]);
            if ((int)$velStmt->fetchColumn() >= 3) {
                $dayStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` WHERE (ip_address = :ip OR (device_fingerprint IS NOT NULL AND device_fingerprint != '' AND device_fingerprint = :device)) AND {$tClause} AND order_date >= (NOW() - INTERVAL 24 HOUR)");
                $dayStmt->execute(['ip' => $ip, 'device' => $device]);
                if ((int)$dayStmt->fetchColumn() >= 5) {
                    self::ban($pdo, 'ip', $ip, "Auto-banned: Repeated 5+ order spam attack on Store #{$tenantId}", 'Shield Armor Bot', $tenantId);
                }
                return ['allowed' => false, 'reason' => 'velocity_ip', 'message' => 'অতিরিক্ত অর্ডার প্রচেষ্টার কারণে আপনার অনুরোধ সাময়িকভাবে স্থগিত রাখা হয়েছে।'];
            }
        } catch (Throwable $e) {
            error_log('[AntiFraudService::ipVelocity] ' . $e->getMessage());
        }

        return ['allowed' => true, 'ip' => $ip, 'device' => $device, 'tenant_id' => $tenantId];
    }

    public static function ban(PDO $pdo, string $type, string $value, string $reason = '', string $by = 'Admin', ?int $tenantId = null): bool
    {
        $tid = self::resolveTenantId($tenantId);
        return AntiFraudBlacklistHelper::ban($pdo, $type, $value, $reason, $by, $tid);
    }

    public static function unban(PDO $pdo, string $type, string $value, ?int $tenantId = null): bool
    {
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        return AntiFraudBlacklistHelper::unban($pdo, $type, $value, $tid, $tClause);
    }

    public static function unbanById(PDO $pdo, int $id, ?int $tenantId = null): bool
    {
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        return AntiFraudBlacklistHelper::unbanById($pdo, $id, $tClause);
    }

    public static function getBlacklistCount(PDO $pdo, ?int $tenantId = null): int
    {
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        return AntiFraudBlacklistHelper::getBlacklistCount($pdo, $tClause);
    }
}
