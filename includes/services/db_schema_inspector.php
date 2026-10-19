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
        static $columnCache = [];
        $cacheKey = strtolower("{$table}.{$column}");
        if (isset($columnCache[$cacheKey])) {
            return $columnCache[$cacheKey];
        }

        try {
            $tableEsc = str_replace('`', '``', $table);
            $columnEsc = str_replace(['`', "'"], '', $column);
            $sql = sprintf("SHOW COLUMNS FROM `%s` LIKE '%s'", $tableEsc, addslashes($columnEsc));
            $stmt = $pdo->query($sql);
            $res = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
            $columnCache[$cacheKey] = $res;

            return $res;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('baby_katha_table_has_index')) {
    function baby_katha_table_has_index(PDO $pdo, string $table, string $index): bool
    {
        static $indexCache = [];
        $cacheKey = strtolower("{$table}.{$index}");
        if (isset($indexCache[$cacheKey])) {
            return $indexCache[$cacheKey];
        }

        try {
            $tableEsc = str_replace('`', '``', $table);
            $indexEsc = str_replace(['`', "'"], '', $index);
            $sql = sprintf("SHOW INDEX FROM `%s` WHERE Key_name = '%s'", $tableEsc, addslashes($indexEsc));
            $stmt = $pdo->query($sql);
            $res = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
            $indexCache[$cacheKey] = $res;

            return $res;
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
        static $fkCache = [];
        $cacheKey = strtolower("{$table}.{$constraint}");
        if (isset($fkCache[$cacheKey])) {
            return $fkCache[$cacheKey];
        }

        try {
            $sql = 'SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS
                    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND CONSTRAINT_NAME = :constraint_name
                    LIMIT 1';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'table_name' => $table,
                'constraint_name' => $constraint,
            ]);
            $res = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
            $fkCache[$cacheKey] = $res;

            return $res;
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
