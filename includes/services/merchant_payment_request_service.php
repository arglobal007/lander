<?php
declare(strict_types=1);

/**
 * Self-Serve Merchant Subscription Payment Request Service
 * Allows merchants to submit bKash/Nagad TrxIDs for plan renewal or upgrade.
 * Strictly < 110 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class MerchantPaymentRequestService
{
    public static function ensureSchema(PDO $pdo): void
    {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `tenant_payment_requests` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL,
                `requested_plan` VARCHAR(30) NOT NULL DEFAULT 'pro',
                `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `payment_method` VARCHAR(40) NOT NULL DEFAULT 'bKash',
                `trx_id` VARCHAR(100) NOT NULL,
                `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tpr_tenant_status` (`tenant_id`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            error_log('[MerchantPaymentRequestService::ensureSchema] ' . $e->getMessage());
        }
    }

    /**
     * @return array{success:bool, message:string}
     */
    public static function submitRequest(PDO $pdo, int $tenantId, array $input): array
    {
        if ($tenantId <= 1) {
            return ['success' => false, 'message' => 'মাস্টার অ্যাকাউন্টের জন্য পেমেন্ট রিকোয়েস্ট প্রযোজ্য নয়।'];
        }
        self::ensureSchema($pdo);

        $plan = in_array($input['plan'] ?? '', ['starter', 'pro', 'enterprise'], true) ? (string)$input['plan'] : 'pro';
        $method = in_array($input['method'] ?? '', ['bKash', 'Nagad', 'Rocket', 'Bank'], true) ? (string)$input['method'] : 'bKash';
        $amount = (float)($input['amount'] ?? 0);
        $trxId = strtoupper(trim((string)($input['trx_id'] ?? '')));

        if ($amount <= 0) {
            return ['success' => false, 'message' => 'সঠিক টাকার পরিমাণ লিখুন।'];
        }
        if (strlen($trxId) < 5 || strlen($trxId) > 60) {
            return ['success' => false, 'message' => 'সঠিক Transaction ID (TrxID) লিখুন।'];
        }

        $dup = $pdo->prepare('SELECT id FROM `tenant_payment_requests` WHERE `trx_id` = ? LIMIT 1');
        $dup->execute([$trxId]);
        if ($dup->fetchColumn()) {
            return ['success' => false, 'message' => 'এই Transaction ID ইতিমধ্যে জমা দেওয়া হয়েছে।'];
        }

        $stmt = $pdo->prepare('INSERT INTO `tenant_payment_requests` (`tenant_id`, `requested_plan`, `amount`, `payment_method`, `trx_id`, `status`) VALUES (?, ?, ?, ?, ?, "pending")');
        $stmt->execute([$tenantId, $plan, $amount, $method, $trxId]);

        return [
            'success' => true,
            'message' => "ধন্যবাদ! TrxID ({$trxId}) সফলভাবে জমা হয়েছে। যাচাইয়ের পর আপনার প্ল্যান আপডেট হবে।",
        ];
    }
}
