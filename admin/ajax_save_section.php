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
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid JSON payload.']);
    exit;
}

$sessionToken = (string)($_SESSION['section_builder_csrf'] ?? '');
$csrfToken = trim((string)($payload['csrf_token'] ?? ''));

if ($sessionToken === '' || $csrfToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    http_response_code(419);
    echo json_encode(['status' => 'error', 'message' => 'Security token mismatch. Please refresh and try again.']);
    exit;
}

$name = trim((string)($payload['name'] ?? ''));
$category = trim((string)($payload['category'] ?? ''));
$htmlCode = trim((string)($payload['html_code'] ?? ''));

if ($name === '' || $category === '' || $htmlCode === '') {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Name, category, and HTML code are required.']);
    exit;
}

// Optional normalization to prevent oversized fields.
$name = mb_substr($name, 0, 255, 'UTF-8');
$category = mb_substr($category, 0, 120, 'UTF-8');

$pdo = baby_katha_db();

try {
    $stmt = $pdo->prepare(
        'INSERT INTO sections (name, category, html_code, preview_image_url, created_at)
         VALUES (:name, :category, :html_code, NULL, NOW())'
    );
    $stmt->execute([
        'name' => $name,
        'category' => $category,
        'html_code' => $htmlCode,
    ]);

    $newId = (int)$pdo->lastInsertId();

    echo json_encode([
        'status' => 'ok',
        'id' => $newId,
        'message' => 'Section saved successfully.',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to save the section: ' . $e->getMessage(),
    ]);
}
