<?php
declare(strict_types=1);

/**
 * Biometric WebAuthn Codec & RP Helper
 * Provides Base64URL codec, Relying Party ID resolution, and DDL schema.
 * FAANG Modular Rule 3 Compliant (< 50 lines).
 *
 * @version 2.0.0
 */

class BiometricCodecHelper
{
    public static function ensureSchema(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS user_biometric_credentials (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_type ENUM('employee', 'admin') NOT NULL,
            user_id INT NOT NULL,
            credential_id VARCHAR(255) NOT NULL UNIQUE,
            public_key TEXT NOT NULL,
            device_name VARCHAR(120) NULL,
            counter INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            last_used_at TIMESTAMP NULL,
            INDEX idx_user_type_id (user_type, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        $pdo->exec($sql);
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - (strlen($data) % 4)) % 4));
    }

    public static function getRpId(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? 'khajurabazar.store';
        return preg_replace('/:\d+$/', '', $host);
    }
}
