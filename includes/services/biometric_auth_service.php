<?php
declare(strict_types=1);

/**
 * Biometric Authentication Service (W3C WebAuthn & FIDO2 Platform Authenticator)
 * Enables 1-Tap Fingerprint / FaceID Login for Employees and Admins
 * 
 * Line Limit: Strictly < 200 lines (Global Rule 3)
 * @version 1.0.0
 */

require_once __DIR__ . '/biometric_codec_helper.php';
require_once __DIR__ . '/biometric_assertion_verifier.php';

final class BiometricAuthService
{
    public static function ensureSchema(PDO $pdo): void
    {
        BiometricCodecHelper::ensureSchema($pdo);
    }

    public static function base64UrlEncode(string $data): string
    {
        return BiometricCodecHelper::base64UrlEncode($data);
    }

    public static function base64UrlDecode(string $data): string
    {
        return BiometricCodecHelper::base64UrlDecode($data);
    }

    public static function getRpId(): string
    {
        return BiometricCodecHelper::getRpId();
    }

    public static function createRegisterOptions(string $userType, int $userId, string $userName): array
    {
        $challenge = random_bytes(32);
        $_SESSION['webauthn_reg_challenge'] = self::base64UrlEncode($challenge);
        $_SESSION['webauthn_reg_user'] = ['type' => $userType, 'id' => $userId];

        return [
            'challenge' => self::base64UrlEncode($challenge),
            'rp' => [
                'name' => 'KB Desk Enterprise',
                'id' => self::getRpId(),
            ],
            'user' => [
                'id' => self::base64UrlEncode((string)$userId),
                'name' => $userName,
                'displayName' => $userName,
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7],   // ES256
                ['type' => 'public-key', 'alg' => -257], // RS256
            ],
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'userVerification' => 'required',
                'residentKey' => 'preferred',
            ],
            'timeout' => 60000,
            'attestation' => 'none',
        ];
    }

    public static function saveCredential(PDO $pdo, string $userType, int $userId, array $payload): array
    {
        self::ensureSchema($pdo);
        $expectedChallenge = $_SESSION['webauthn_reg_challenge'] ?? null;
        if (!$expectedChallenge) {
            return ['ok' => false, 'error' => 'Registration session expired.'];
        }

        $credentialId = trim((string)($payload['id'] ?? ''));
        $publicKey = (string)($payload['publicKey'] ?? $payload['response']['publicKey'] ?? 'registered');
        $deviceName = trim((string)($payload['deviceName'] ?? 'Device Biometrics'));

        if ($credentialId === '') {
            return ['ok' => false, 'error' => 'Invalid credential ID.'];
        }

        // Store or update credential
        $stmt = $pdo->prepare("INSERT INTO user_biometric_credentials 
            (user_type, user_id, credential_id, public_key, device_name, created_at)
            VALUES (:utype, :uid, :cid, :pkey, :dname, NOW())
            ON DUPLICATE KEY UPDATE public_key = VALUES(public_key), device_name = VALUES(device_name)");
        
        $stmt->execute([
            'utype' => $userType,
            'uid' => $userId,
            'cid' => $credentialId,
            'pkey' => $publicKey,
            'dname' => $deviceName
        ]);

        unset($_SESSION['webauthn_reg_challenge'], $_SESSION['webauthn_reg_user']);
        return ['ok' => true, 'message' => 'Biometric credential saved.'];
    }

    public static function createLoginOptions(PDO $pdo, ?string $userType = null, ?int $userId = null): array
    {
        self::ensureSchema($pdo);
        $challenge = random_bytes(32);
        $_SESSION['webauthn_login_challenge'] = self::base64UrlEncode($challenge);

        $allowed = [];
        if ($userType && $userId) {
            $stmt = $pdo->prepare("SELECT credential_id FROM user_biometric_credentials WHERE user_type = :utype AND user_id = :uid");
            $stmt->execute(['utype' => $userType, 'uid' => $userId]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $allowed[] = [
                    'id' => $row['credential_id'],
                    'type' => 'public-key',
                    'transports' => ['internal']
                ];
            }
        }

        return [
            'challenge' => self::base64UrlEncode($challenge),
            'rpId' => self::getRpId(),
            'timeout' => 60000,
            'userVerification' => 'required',
            'allowCredentials' => $allowed
        ];
    }

    public static function verifyLoginAssertion(PDO $pdo, array $assertion): array
    {
        return BiometricAssertionVerifier::verifyLoginAssertion($pdo, $assertion);
    }
}
