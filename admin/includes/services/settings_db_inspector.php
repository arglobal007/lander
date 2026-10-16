<?php
declare(strict_types=1);

/**
 * Settings Database Table & Index Inspector Service
 * Provides helper functions for inspecting tables, columns, and index definitions.
 * Strictly < 80 lines (FAANG Rule 3 compliant).
 */

function baby_katha_fetch_table_columns(PDO $pdo, string $table): array
{
    $table = str_replace('`', '``', $table);
    $stmt = $pdo->query(sprintf('SHOW COLUMNS FROM `%s`', $table));
    if (!$stmt) {
        return [];
    }

    $columns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $field = (string)($row['Field'] ?? '');
        if ($field !== '') {
            $columns[$field] = $row;
        }
    }

    return $columns;
}

function baby_katha_index_columns(PDO $pdo, string $table, string $indexName): array
{
    $table = str_replace('`', '``', $table);
    $stmt = $pdo->prepare(sprintf('SHOW INDEX FROM `%s` WHERE Key_name = :key_name', $table));
    $stmt->execute(['key_name' => $indexName]);
    $columns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $seq = (int)($row['Seq_in_index'] ?? 0);
        $column = (string)($row['Column_name'] ?? '');
        if ($seq > 0 && $column !== '') {
            $columns[$seq] = $column;
        }
    }
    if ($columns === []) {
        return [];
    }
    ksort($columns);
    return array_values($columns);
}

function baby_katha_table_has_column_index(PDO $pdo, string $table, array $columns): bool
{
    if ($columns === []) {
        return false;
    }
    $table = str_replace('`', '``', $table);
    $stmt = $pdo->query(sprintf('SHOW INDEX FROM `%s`', $table));
    if (!$stmt) {
        return false;
    }
    $bucket = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $key = (string)($row['Key_name'] ?? '');
        if ($key === '') {
            continue;
        }
        $seq = (int)($row['Seq_in_index'] ?? 0);
        $column = (string)($row['Column_name'] ?? '');
        if ($seq === 0 || $column === '') {
            continue;
        }
        $bucket[$key][$seq] = $column;
    }
    foreach ($bucket as $definition) {
        ksort($definition);
        if (array_values($definition) === array_values($columns)) {
            return true;
        }
    }
    return false;
}
