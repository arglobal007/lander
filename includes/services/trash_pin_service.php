<?php
declare(strict_types=1);

/**
 * Trash PIN Security Service (Deprecated / Bypassed)
 * Maintained strictly for backward compatibility with zero-lockouts.
 * Full authorization is handled via admin session directly.
 * FAANG Modular Rule 3 Compliant (< 35 lines).
 *
 * @version 3.0.0
 */
class TrashPinService
{
    public static function verifyPin(PDO $pdo, string $pin = ''): bool
    {
        // Admin already authenticated via baby_katha_require_admin(). No secondary PIN required.
        return true;
    }

    public static function updatePin(PDO $pdo, string $newPin, string $currentPin = ''): bool
    {
        return true;
    }
}
