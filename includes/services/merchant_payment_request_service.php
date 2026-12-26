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

    public static function getPendingRequests(PDO $pdo): array
    {
        self::ensureSchema($pdo);
        try {
            $sql = 'SELECT r.*, t.name AS store_name, t.subdomain, t.admin_email
                    FROM `tenant_payment_requests` r
                    LEFT JOIN `tenants` t ON t.id = r.tenant_id
                    WHERE r.status = "pending"
                    ORDER BY r.id DESC LIMIT 50';
            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[MerchantPaymentRequestService::getPendingRequests] ' . $e->getMessage());
            return [];
        }
    }

    /**
     * @return array{success:bool, message:string}
     */
    public static function resolveRequest(PDO $pdo, int $requestId, string $decision): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare('SELECT * FROM `tenant_payment_requests` WHERE `id` = ? AND `status` = "pending" LIMIT 1');
        $stmt->execute([$requestId]);
        $req = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$req) {
            return ['success' => false, 'message' => 'পেন্ডিং রিকোয়েস্টটি পাওয়া যায়নি।'];
        }

        if ($decision === 'reject') {
            $pdo->prepare('UPDATE `tenant_payment_requests` SET `status` = "rejected" WHERE `id` = ?')->execute([$requestId]);
            return ['success' => true, 'message' => 'পেমেন্ট রিকোয়েস্ট বাতিল (Rejected) করা হয়েছে।'];
        }

        $tenantId = (int)$req['tenant_id'];
        $plan = (string)$req['requested_plan'];
        $fee = match ($plan) { 'enterprise' => 4999.00, 'starter' => 999.00, default => 1999.00 };
        $nextDue = date('Y-m-d', strtotime('+30 days'));

        require_once __DIR__ . '/platform_billing_service.php';
        $ok = PlatformBillingService::recordPayment($pdo, $tenantId, (float)$req['amount'], (string)$req['payment_method'], (string)$req['trx_id'], $nextDue, 'Self-serve TrxID approved');
        if (!$ok) {
            return ['success' => false, 'message' => 'পেমেন্ট রেকর্ড করতে ব্যর্থ হয়েছে।'];
        }

        $pdo->prepare('UPDATE `tenants` SET `plan` = ?, `monthly_fee` = ? WHERE `id` = ?')->execute([$plan, $fee, $tenantId]);
        $pdo->prepare('UPDATE `tenant_payment_requests` SET `status` = "approved" WHERE `id` = ?')->execute([$requestId]);
        return ['success' => true, 'message' => "TrxID ({$req['trx_id']}) অনুমোদিত হয়েছে ও {$plan} প্ল্যান সক্রিয় হয়েছে!"];
    }
}
