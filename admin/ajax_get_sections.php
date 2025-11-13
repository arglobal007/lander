<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

$pdo = baby_katha_db();

try {
    $stmt = $pdo->query('SELECT id, name, category FROM sections ORDER BY COALESCE(created_at, NOW()) DESC, id DESC');
    $sections = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to load sections.']);
    exit;
}

echo json_encode([
    'status' => 'ok',
    'sections' => array_map(static function (array $section): array {
        return [
            'id' => (int)($section['id'] ?? 0),
            'name' => trim((string)($section['name'] ?? 'Untitled Section')),
            'category' => trim((string)($section['category'] ?? 'Uncategorized')),
        ];
    }, $sections),
]);
