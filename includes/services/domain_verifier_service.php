<?php
declare(strict_types=1);

/**
 * Self-Serve Custom Domain DNS Verifier & Tenant Connector
 * Validates domain format, checks CNAME / A-record DNS pointing, and binds custom_domain.
 * Strictly < 150 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/tenant_service.php';
require_once __DIR__ . '/fast_transient_cache.php';

class DomainVerifierService
{
    private const BLOCKED_DOMAINS = [
        'bebshabd.com', 'khajurabazar.store', 'localhost', '127.0.0.1'
    ];

    public static function normalizeDomain(string $raw): string
    {
        $d = strtolower(trim($raw));
        $d = preg_replace('#^https?://#', '', $d);
        $d = explode('/', (string)$d)[0];
        $d = explode(':', $d)[0];
        if (str_starts_with($d, 'www.')) {
            $d = substr($d, 4);
        }
        return trim($d, '. ');
    }

    /**
     * @return array{success:bool, message:string, domain?:string, dns_matched?:bool}
     */
    public static function verifyAndConnect(PDO $pdo, int $tenantId, string $rawDomain): array
    {
        if ($tenantId <= 1) {
            return ['success' => false, 'message' => 'মাস্টার প্ল্যাটফর্মে কাস্টম ডোমেইন বাইন্ড করার প্রয়োজন নেই।'];
        }

        TenantService::ensureSchema($pdo);
        $domain = self::normalizeDomain($rawDomain);

        if ($domain === '' || !preg_match('/^(?:[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $domain)) {
            return ['success' => false, 'message' => 'সঠিক ডোমেইন নাম লিখুন (যেমন: myshop.com বা myshop.com.bd)।'];
        }

        foreach (self::BLOCKED_DOMAINS as $blocked) {
            if ($domain === $blocked || str_ends_with($domain, '.' . $blocked)) {
                return ['success' => false, 'message' => 'প্ল্যাটফর্মের নিজস্ব ডোমেইন কাস্টম ডোমেইন হিসেবে ব্যবহার করা যাবে না।'];
            }
        }

        // Prevent hijacking another merchant's domain
        $chk = $pdo->prepare('SELECT id FROM `tenants` WHERE (`custom_domain` = ? OR `custom_domain` = ?) AND `id` != ? LIMIT 1');
        $chk->execute([$domain, 'www.' . $domain, $tenantId]);
        if ($chk->fetchColumn()) {
            return ['success' => false, 'message' => 'এই ডোমেইনটি ইতিমধ্যে অন্য একটি শপের সাথে যুক্ত আছে।'];
        }

        // DNS verification (CNAME -> bebshabd.com OR A record -> server IP)
        $serverIp = (string)($_SERVER['SERVER_ADDR'] ?? gethostbyname('bebshabd.com'));
        $dnsMatched = false;

        $cnames = @dns_get_record($domain, DNS_CNAME) ?: [];
        foreach ($cnames as $rec) {
            $target = strtolower(trim((string)($rec['target'] ?? ''), '.'));
            if ($target === 'bebshabd.com' || str_ends_with($target, '.bebshabd.com')) {
                $dnsMatched = true;
                break;
            }
        }

        if (!$dnsMatched && $serverIp !== '' && filter_var($serverIp, FILTER_VALIDATE_IP)) {
            $aRecords = @dns_get_record($domain, DNS_A) ?: [];
            foreach ($aRecords as $rec) {
                if (($rec['ip'] ?? '') === $serverIp) {
                    $dnsMatched = true;
                    break;
                }
            }
        }

        if (!$dnsMatched) {
            return [
                'success'     => false,
                'dns_matched' => false,
                'message'     => "DNS এখনো পয়েন্ট করা হয়নি। আপনার ডোমেইন প্যানেলে CNAME রেকর্ড `bebshabd.com` (অথবা A রেকর্ড `{$serverIp}`) সেট করে ২-৫ মিনিট পর আবার চেষ্টা করুন।",
            ];
        }

        $upd = $pdo->prepare('UPDATE `tenants` SET `custom_domain` = ? WHERE `id` = ? LIMIT 1');
        $upd->execute([$domain, $tenantId]);
        FastTransientCache::forget('superadmin_tenants_overview');

        return [
            'success'     => true,
            'dns_matched' => true,
            'domain'      => $domain,
            'message'     => "অভিনন্দন! {$domain} সফলভাবে ভেরিফাই হয়ে আপনার শপের সাথে যুক্ত হয়েছে।",
        ];
    }
}
