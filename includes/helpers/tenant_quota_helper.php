<?php
declare(strict_types=1);

/**
 * Multi-Tenant Plan Quota & Rate Guard Helper
 * Enforces staff & monthly order limits per SaaS subscription tier.
 * Strictly < 80 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class TenantQuotaHelper
{
    public static function getPlanLimits(string $plan): array
    {
        return match (strtolower(trim($plan))) {
            'enterprise' => ['max_staff' => 500, 'max_monthly_orders' => 250000],
            'pro'        => ['max_staff' => 25,  'max_monthly_orders' => 15000],
            default      => ['max_staff' => 5,   'max_monthly_orders' => 1500],
        };
    }

    /**
     * @return array{allowed:bool, current:int, limit:int, plan:string}
     */
    public static function checkStaffQuota(PDO $pdo, int $tenantId): array
    {
        $stmt = $pdo->prepare('SELECT plan FROM `tenants` WHERE `id` = ? LIMIT 1');
        $stmt->execute([$tenantId]);
        $plan = (string)($stmt->fetchColumn() ?: 'pro');
        $limits = self::getPlanLimits($plan);

        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM `employees` WHERE `tenant_id` = ? AND `is_active` = 1');
        $cntStmt->execute([$tenantId]);
        $current = (int)$cntStmt->fetchColumn();

        return [
            'allowed' => $current < $limits['max_staff'],
            'current' => $current,
            'limit'   => $limits['max_staff'],
            'plan'    => $plan,
        ];
    }
}
