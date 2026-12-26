<?php
declare(strict_types=1);

/**
 * High-Scale Multi-Tenant Composite Index Audit & Provisioning Service
 * Ensures 1,000+ tenant queries use composite indexes instead of full table scans.
 * Strictly < 90 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class ScaleIndexService
{
    private const COMPOSITE_INDEXES = [
        'orders' => [
            'idx_scale_tenant_del_date'  => '(`tenant_id`, `deleted_at`, `order_date`)',
            'idx_scale_tenant_emp_st'    => '(`tenant_id`, `assigned_employee_id`, `status`)',
            'idx_scale_tenant_branch_st' => '(`tenant_id`, `branch_id`, `status`)',
        ],
        'employees' => [
            'idx_scale_emp_tenant_act'   => '(`tenant_id`, `is_active`)',
        ],
        'products' => [
            'idx_scale_prod_tenant_st'   => '(`tenant_id`, `status`, `deleted_at`)',
        ],
    ];

    /**
     * Checks and safely adds missing composite indexes (idempotent).
     *
     * @return array{checked:int, created:string[], existing:string[]}
     */
    public static function ensureScaleIndexes(PDO $pdo): array
    {
        $created = [];
        $existing = [];
        $checked = 0;

        foreach (self::COMPOSITE_INDEXES as $table => $indexes) {
            try {
                $rows = $pdo->query("SHOW INDEX FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC) ?: [];
                $have = array_unique(array_column($rows, 'Key_name'));
                foreach ($indexes as $idxName => $colsSql) {
                    $checked++;
                    if (in_array($idxName, $have, true)) {
                        $existing[] = "{$table}.{$idxName}";
                        continue;
                    }
                    $pdo->exec("ALTER TABLE `{$table}` ADD INDEX `{$idxName}` {$colsSql}");
                    $created[] = "{$table}.{$idxName}";
                }
            } catch (Throwable $e) {
                error_log("[ScaleIndexService] {$table}: " . $e->getMessage());
            }
        }

        return ['checked' => $checked, 'created' => $created, 'existing' => $existing];
    }
}
