<?php
declare(strict_types=1);

/**
 * Platform Billing & Subscription Service (Superadmin Cashflow Engine)
 * Manages SaaS monthly fees, recurring billing, payment records, and merchant auto-locks.
 * Strictly < 225 lines (FAANG Modular Rule 3).
 * 
 * @version 1.0.0
 */
require_once __DIR__ . '/platform_billing_quota_helper.php';

class PlatformBillingService
{
    private static bool $bootstrapped = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$bootstrapped) return;
        self::$bootstrapped = true;

        try {
            $cols = [
                'monthly_fee'        => "DECIMAL(10,2) NOT NULL DEFAULT 2000.00",
                'billing_due_date'   => "DATE NULL",
                'billing_status'     => "ENUM('paid', 'due', 'overdue', 'suspended') NOT NULL DEFAULT 'paid'",
                'last_payment_date'  => "DATE NULL",
            ];
            foreach ($cols as $col => $def) {
                if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'tenants', $col)) {
                    $pdo->exec("ALTER TABLE `tenants` ADD COLUMN `{$col}` {$def}");
                }
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS `tenant_billing_history` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL,
                `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `payment_method` VARCHAR(50) NOT NULL DEFAULT 'bKash',
                `trx_id` VARCHAR(100) NULL,
                `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `next_due_date` DATE NULL,
                `notes` VARCHAR(255) NULL,
                INDEX `idx_tenant` (`tenant_id`),
                INDEX `idx_paid` (`paid_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        } catch (Throwable $e) {
            error_log('[PlatformBillingService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getOverview(PDO $pdo): array
    {
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember('superadmin_billing_overview', 60, function() use ($pdo) {
            self::ensureSchema($pdo);
            try {
                $mrr = (float)$pdo->query("SELECT COALESCE(SUM(monthly_fee), 0) FROM `tenants` WHERE `status` = 'active'")->fetchColumn();
                $totalTenants = (int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `id` > 1")->fetchColumn();
                $paidCount = (int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `id` > 1 AND `billing_status` = 'paid'")->fetchColumn();
                $dueCount = (int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `id` > 1 AND `billing_status` IN ('due', 'overdue')")->fetchColumn();
                $suspendedCount = (int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `id` > 1 AND (`billing_status` = 'suspended' OR `status` = 'suspended')")->fetchColumn();
                return ['mrr' => $mrr, 'total_merchants' => $totalTenants, 'paid_merchants' => $paidCount, 'due_merchants' => $dueCount, 'suspended' => $suspendedCount];
            } catch (Throwable $e) {
                return ['mrr' => 0.0, 'total_merchants' => 0, 'paid_merchants' => 0, 'due_merchants' => 0, 'suspended' => 0];
            }
        });
    }

    public static function getTenantsBilling(PDO $pdo, string $filter = 'all'): array
    {
        self::ensureSchema($pdo);
        $where = "WHERE t.id > 1";
        if ($filter === 'paid') $where .= " AND t.billing_status = 'paid'";
        elseif ($filter === 'due') $where .= " AND t.billing_status IN ('due', 'overdue')";
        elseif ($filter === 'suspended') $where .= " AND (t.billing_status = 'suspended' OR t.status = 'suspended')";

        try {
            $sql = "SELECT 
                        t.id, t.name, t.subdomain, t.custom_domain, t.status, t.plan,
                        t.admin_name, t.admin_email, t.phone, t.monthly_fee, t.billing_due_date,
                        t.billing_status, t.last_payment_date,
                        (SELECT COUNT(*) FROM `orders` o WHERE o.tenant_id = t.id AND o.deleted_at IS NULL) AS total_orders,
                        (SELECT COALESCE(SUM(total_amount), 0) FROM `orders` o WHERE o.tenant_id = t.id AND o.deleted_at IS NULL) AS total_revenue
                    FROM `tenants` t {$where} ORDER BY t.id ASC";
            return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('[PlatformBillingService::getTenantsBilling] ' . $e->getMessage());
            return [];
        }
    }

    public static function recordPayment(PDO $pdo, int $tenantId, float $amount, string $method, string $trxId, ?string $nextDue, string $notes = ''): bool
    {
        self::ensureSchema($pdo);
        if ($tenantId <= 1) return false;

        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO `tenant_billing_history` (`tenant_id`, `amount`, `payment_method`, `trx_id`, `paid_at`, `next_due_date`, `notes`) VALUES (?, ?, ?, ?, NOW(), ?, ?)");
            $stmt->execute([$tenantId, $amount, $method, $trxId, $nextDue, $notes]);

            $upSql = "UPDATE `tenants` SET `billing_status` = 'paid', `status` = 'active', `last_payment_date` = CURDATE()";
            $params = [];
            if ($nextDue !== null && $nextDue !== '') {
                $upSql .= ", `billing_due_date` = ?";
                $params[] = $nextDue;
            }
            $upSql .= " WHERE `id` = ?";
            $params[] = $tenantId;

            $pdo->prepare($upSql)->execute($params);
            $pdo->commit();
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget('superadmin_billing_overview');
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('[PlatformBillingService::recordPayment] ' . $e->getMessage());
            return false;
        }
    }

    public static function updateSettings(PDO $pdo, int $tenantId, float $fee, ?string $dueDate, string $status): bool
    {
        self::ensureSchema($pdo);
        if ($tenantId <= 1) return false;

        try {
            $tenantStatus = ($status === 'suspended') ? 'suspended' : 'active';
            $stmt = $pdo->prepare("UPDATE `tenants` SET `monthly_fee` = ?, `billing_due_date` = ?, `billing_status` = ?, `status` = ? WHERE `id` = ?");
            $ok = $stmt->execute([$fee, $dueDate ?: null, $status, $tenantStatus, $tenantId]);
            if ($ok) {
                require_once __DIR__ . '/fast_transient_cache.php';
                FastTransientCache::forget('superadmin_billing_overview');
            }
            return $ok;
        } catch (Throwable $e) {
            error_log('[PlatformBillingService::updateSettings] ' . $e->getMessage());
            return false;
        }
    }

    public static function getTenantHistory(PDO $pdo, int $tenantId): array
    {
        return PlatformBillingQuotaHelper::getTenantHistory($pdo, $tenantId);
    }

    public static function checkTenantGuard(PDO $pdo, int $tenantId): array
    {
        return PlatformBillingQuotaHelper::checkTenantGuard($pdo, $tenantId);
    }

    public static function getInvoiceData(PDO $pdo, int $historyId, ?int $scopedTenantId = null): ?array
    {
        return PlatformBillingQuotaHelper::getInvoiceData($pdo, $historyId, $scopedTenantId);
    }
}
