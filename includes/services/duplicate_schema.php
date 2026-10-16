<?php
declare(strict_types=1);

/**
 * Duplicate Service Schema Migration
 * Ensures duplicate detection and tracking columns on orders table.
 * FAANG Modular Rule 3 Compliant (< 40 lines).
 *
 * @version 2.0.0
 */

if (!function_exists('baby_katha_ensure_duplicate_schema')) {
    function baby_katha_ensure_duplicate_schema(PDO $pdo): void
    {
        static $schemaEnsured = false;
        if ($schemaEnsured) return;
        $schemaEnsured = true;
        try {
            if (function_exists('baby_katha_table_has_column')) {
                $cols = [
                    'is_duplicate'          => 'TINYINT NOT NULL DEFAULT 0',
                    'duplicate_reason'      => 'VARCHAR(100) NULL',
                    'duplicate_of_id'       => 'INT UNSIGNED NULL',
                    'duplicate_reviewed_at' => 'DATETIME NULL'
                ];
                foreach ($cols as $col => $def) {
                    if (!baby_katha_table_has_column($pdo, 'orders', $col)) {
                        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `{$col}` {$def}");
                    }
                }
            }
        } catch (Throwable $e) {}
    }
}
