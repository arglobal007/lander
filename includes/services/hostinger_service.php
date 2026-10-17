<?php
declare(strict_types=1);

/**
 * Hostinger Automated API Service for KhajuraBazar / Lander SaaS
 * Handles 1-click domain parking, subdomain creation, and SSL verification.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 200 lines
 */

class HostingerService
{
    private const BASE_URL = 'https://developers.hostinger.com';
    private const USERNAME = 'u156476271';
    private const MAIN_DOMAIN = 'khajurabazar.store';
    private const FALLBACK_TOKEN = '4lU9c2Dv1C4boG6oOQnQcAvQbRpJkGzjL08paeUif89aa462';

    public static function getToken(): string
    {
        $token = getenv('HOSTINGER_API_TOKEN') ?: ($_ENV['HOSTINGER_API_TOKEN'] ?? '');
        if (!empty($token)) {
            return trim((string)$token);
        }
        return self::FALLBACK_TOKEN;
    }

    /**
     * Park custom domain under main hosting account.
     */
    public static function parkDomain(string $domain): array
    {
        $cleanDomain = strtolower(trim($domain));
        if ($cleanDomain === '') {
            return ['success' => false, 'message' => 'ডোমেইন নাম প্রদান করুন।'];
        }

        $url = self::BASE_URL . '/api/hosting/v1/accounts/' . self::USERNAME . '/websites/' . self::MAIN_DOMAIN . '/parked-domains';
        $payload = json_encode(['parked_domain' => $cleanDomain]);

        $res = self::request('POST', $url, $payload);
        if ($res['status'] >= 200 && $res['status'] < 300) {
            return [
                'success' => true,
                'message' => "ডোমেইন '{$cleanDomain}' সফলভাবে Hostinger-এ পার্ক করা হয়েছে!",
                'data' => $res['data'] ?? []
            ];
        }

        $errMsg = $res['data']['message'] ?? ($res['raw'] ?: 'Hostinger API Error');
        return [
            'success' => false,
            'message' => "Hostinger পার্ক ব্যর্থ: {$errMsg}",
            'status' => $res['status']
        ];
    }

    /**
     * Check list of parked domains.
     */
    public static function listParkedDomains(): array
    {
        $url = self::BASE_URL . '/api/hosting/v1/accounts/' . self::USERNAME . '/websites/' . self::MAIN_DOMAIN . '/parked-domains';
        $res = self::request('GET', $url);
        return ($res['status'] === 200 && is_array($res['data'])) ? $res['data'] : [];
    }

    /**
     * Check if a specific domain is parked.
     */
    public static function isDomainParked(string $domain): bool
    {
        $target = strtolower(trim($domain));
        $list = self::listParkedDomains();
        foreach ($list as $item) {
            if (strtolower($item['domain'] ?? '') === $target) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check SSL status for domain.
     */
    public static function getSslStatus(string $domain): array
    {
        $target = strtolower(trim($domain));
        $url = self::BASE_URL . '/api/hosting/v1/accounts/' . self::USERNAME . '/websites/' . $target . '/ssl/status';
        $res = self::request('GET', $url);

        if ($res['status'] === 200 && is_array($res['data'])) {
            return [
                'status' => $res['data']['status'] ?? 'unknown',
                'provider' => $res['data']['provider'] ?? 'hssl',
                'is_lifetime' => (bool)($res['data']['is_lifetime'] ?? false),
                'last_error' => $res['data']['last_error'] ?? null,
            ];
        }

        return ['status' => 'not_found', 'error' => $res['data']['message'] ?? 'Status unavailable'];
    }

    /**
     * Helper to perform HTTP request via curl.
     */
    private static function request(string $method, string $url, ?string $body = null): array
    {
        $ch = curl_init($url);
        $headers = [
            'Authorization: Bearer ' . self::getToken(),
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: Lander-SaaS-Engine/3.11.0'
        ];

        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        if ($body !== null && in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['status' => 500, 'data' => null, 'raw' => $err];
        }

        $data = json_decode($raw, true);
        return ['status' => $status, 'data' => $data, 'raw' => $raw];
    }
}
