<?php
declare(strict_types=1);

/**
 * RFC 8292 VAPID JWT Signer (ES256 / P-256) using native PHP OpenSSL.
 * Strictly <= 110 lines (FAANG Rule 3 Compliant).
 *
 * @version 1.0.0
 */
final class VapidJwtHelper
{
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) $data .= str_repeat('=', 4 - $pad);
        return (string)base64_decode(strtr($data, '-_', '+/'), true);
    }

    /** Convert raw 32-byte P-256 private scalar + 65-byte uncompressed public key to SEC1 PEM. */
    private static function buildEcPem(string $rawPriv32, string $rawPub65): string
    {
        $der = "\x30\x77\x02\x01\x01\x04\x20" . $rawPriv32
             . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"
             . "\xa1\x44\x03\x42\x00" . $rawPub65;
        return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
    }

    /** Convert OpenSSL DER ECDSA signature to raw 64-byte R||S IEEE P1363 format. */
    private static function derToRaw64(string $der): ?string
    {
        if (strlen($der) < 8 || $der[0] !== "\x30") return null;
        $pos = 2;
        if ($der[1] === "\x81") $pos = 3;
        if ($der[$pos] !== "\x02") return null;
        $rLen = ord($der[$pos + 1]);
        $r = substr($der, $pos + 2, $rLen);
        $sPos = $pos + 2 + $rLen;
        if (!isset($der[$sPos]) || $der[$sPos] !== "\x02") return null;
        $sLen = ord($der[$sPos + 1]);
        $s = substr($der, $sPos + 2, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
        return (strlen($r) === 32 && strlen($s) === 32) ? ($r . $s) : null;
    }

    /** Build RFC 8292 Authorization header value: "vapid t=<jwt>, k=<pub>" */
    public static function buildAuthHeader(string $endpoint, string $keysPath, string $subject = 'mailto:support@khajurabazar.store'): ?string
    {
        if (!file_exists($keysPath) || !function_exists('openssl_sign')) return null;
        $keys = json_decode((string)@file_get_contents($keysPath), true);
        $pubB64 = (string)($keys['publicKey'] ?? '');
        $privB64 = (string)($keys['privateKey'] ?? '');
        if ($pubB64 === '' || $privB64 === '') return null;

        $parts = parse_url($endpoint);
        if (empty($parts['scheme']) || empty($parts['host'])) return null;
        $aud = $parts['scheme'] . '://' . $parts['host'] . (!empty($parts['port']) ? ':' . $parts['port'] : '');

        $rawPub = self::base64UrlDecode($pubB64);
        $rawPriv = self::base64UrlDecode($privB64);
        if (strlen($rawPub) !== 65 || strlen($rawPriv) !== 32) return null;

        $pem = self::buildEcPem($rawPriv, $rawPub);
        $pkey = @openssl_pkey_get_private($pem);
        if (!$pkey) return null;

        $header = self::base64UrlEncode((string)json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::base64UrlEncode((string)json_encode([
            'aud' => $aud,
            'exp' => time() + 43200,
            'sub' => $subject,
        ], JSON_UNESCAPED_SLASHES));

        $signingInput = $header . '.' . $claims;
        $derSig = '';
        if (!@openssl_sign($signingInput, $derSig, $pkey, OPENSSL_ALGO_SHA256)) return null;
        $rawSig = self::derToRaw64($derSig);
        if ($rawSig === null) return null;

        $jwt = $signingInput . '.' . self::base64UrlEncode($rawSig);
        return "vapid t={$jwt}, k={$pubB64}";
    }
}
