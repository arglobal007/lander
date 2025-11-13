<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

$rawBody = file_get_contents('php://input') ?: '';
$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$sessionToken = (string)($_SESSION['page_builder_csrf'] ?? '');
$csrfToken = trim((string)($payload['csrf_token'] ?? ''));
if ($sessionToken === '' || $csrfToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    http_response_code(419);
    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch. Please refresh and try again.']);
    exit;
}

$name = trim((string)($payload['name'] ?? ''));
$description = trim((string)($payload['description'] ?? ''));
$sectionOrder = $payload['section_order'] ?? [];

if ($name === '' || !is_array($sectionOrder) || empty($sectionOrder)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Template name and at least one section are required.']);
    exit;
}

$sectionOrder = array_values(array_filter(array_map(static function ($value) {
    return is_numeric($value) ? (int)$value : null;
}, $sectionOrder), static fn($value) => $value !== null));

if (empty($sectionOrder)) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Invalid section order payload.']);
    exit;
}

try {
    $pageStructure = json_encode(['sections' => $sectionOrder], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to encode template structure.']);
    exit;
}

$pdo = baby_katha_db();

try {
    $stmt = $pdo->prepare(
        'INSERT INTO page_templates (name, description, preview_image_url, page_structure, created_at)
         VALUES (:name, :description, NULL, :page_structure, NOW())'
    );
    $stmt->execute([
        'name' => mb_substr($name, 0, 255),
        'description' => mb_substr($description, 0, 500),
        'page_structure' => $pageStructure,
    ]);

    $newId = (int)$pdo->lastInsertId();
    $createdAt = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    echo json_encode([
        'status' => 'ok',
        'message' => 'Template saved successfully.',
        'template' => [
            'id' => $newId,
            'name' => $name,
            'description' => $description,
            'preview_image_url' => null,
            'created_at' => $createdAt,
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to save the template.']);
}
