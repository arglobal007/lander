<?php
declare(strict_types=1);

/**
 * Database Schema Inspector & Introspection Helper
 * Checks existence of columns, indices, and foreign key constraints on MySQL tables.
 * FAANG Modular Rule 3 Compliant (< 75 lines).
 *
 * @version 2.0.0
 */

if (!function_exists('baby_katha_table_has_column')) {
    function baby_katha_table_has_column(PDO $pdo, string $table, string $column): bool
    {
        try {
            $table = str_replace('`', '``', $table);
            $column = str_replace(['`', "'"], '', $column);
            $sql = sprintf("SHOW COLUMNS FROM `%s` LIKE '%s'", $table, addslashes($column));
            $stmt = $pdo->query($sql);

            return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('baby_katha_table_has_index')) {
    function baby_katha_table_has_index(PDO $pdo, string $table, string $index): bool
    {
        try {
            $table = str_replace('`', '``', $table);
            $index = str_replace(['`', "'"], '', $index);
            $sql = sprintf("SHOW INDEX FROM `%s` WHERE Key_name = '%s'", $table, addslashes($index));
            $stmt = $pdo->query($sql);

            return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('baby_katha_has_index')) {
    function baby_katha_has_index(PDO $pdo, string $table, string $indexName): bool
    {
        return baby_katha_table_has_index($pdo, $table, $indexName);
    }
}

if (!function_exists('baby_katha_table_has_foreign_key')) {
    function baby_katha_table_has_foreign_key(PDO $pdo, string $table, string $constraint): bool
    {
        try {
            $sql = 'SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS
                    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND CONSTRAINT_NAME = :constraint_name
                    LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'table_name' => $table,
                'constraint_name' => $constraint,
            ]);

            return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('baby_katha_has_foreign_key')) {
    function baby_katha_has_foreign_key(PDO $pdo, string $table, string $constraintName): bool
    {
        return baby_katha_table_has_foreign_key($pdo, $table, $constraintName);
    }
}
