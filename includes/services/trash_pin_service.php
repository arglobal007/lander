<?php
declare(strict_types=1);

/**
 * Trash PIN Security Service
 * Handles rate-limited session PIN verification, lockout protection, and PIN updates.
 * FAANG Modular Rule 3 Compliant (< 60 lines).
 *
 * @version 2.0.0
 */
class TrashPinService
{
    public static function verifyPin(PDO $pdo, string $pin): bool
    {
        TrashService::ensureSchema($pdo);
        if (session_status() === PHP_SESSION_NONE) session_start();

        $fails = (int)($_SESSION['trash_pin_fails'] ?? 0);
        $lockTime = (int)($_SESSION['trash_pin_lock'] ?? 0);
        if ($fails >= 5 && (time() - $lockTime) < 300) {
            throw new RuntimeException('পিন ভুল হয়েছে বারবার! নিরাপত্তার স্বার্থে ৫ মিনিট লক থাকবে।');
        }

        $stmt = $pdo->prepare("SELECT setting_value FROM `system_security_settings` WHERE `setting_key` = 'trash_security_pin' LIMIT 1");
        $stmt->execute();
        $hash = (string)$stmt->fetchColumn();

        if ($hash !== '' && password_verify($pin, $hash)) {
            $_SESSION['trash_pin_fails'] = 0;
            unset($_SESSION['trash_pin_lock']);
            return true;
        }

        $_SESSION['trash_pin_fails'] = $fails + 1;
        $_SESSION['trash_pin_lock'] = time();
        $left = max(0, 5 - ($fails + 1));
        throw new RuntimeException("ভুল সিকিউরিটি পিন! আর {$left} বার চেষ্টা করতে পারবেন।");
    }

    public static function updatePin(PDO $pdo, string $newPin, string $currentPin): bool
    {
        TrashService::ensureSchema($pdo);
        self::verifyPin($pdo, $currentPin);

        $cleanPin = trim($newPin);
        if (!preg_match('/^\d{4,8}$/', $cleanPin)) {
            throw new RuntimeException('নতুন পিন ৪ থেকে ৮ ডিজিটের সংখ্যামূলক (Digits) হতে হবে।');
        }

        $stmt = $pdo->prepare("INSERT INTO `system_security_settings` (`setting_key`, `setting_value`) VALUES ('trash_security_pin', ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
        return $stmt->execute([password_hash($cleanPin, PASSWORD_BCRYPT)]);
    }
}
