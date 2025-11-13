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

$assetType = strtolower(trim((string)($payload['asset_type'] ?? '')));
$assetId = isset($payload['asset_id']) ? (int)$payload['asset_id'] : 0;

if (!in_array($assetType, ['section', 'template'], true) || $assetId <= 0) {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Invalid asset request.']);
    exit;
}

$pdo = baby_katha_db();
$table = $assetType === 'section' ? 'sections' : 'page_templates';

try {
    $stmt = $pdo->prepare(sprintf('DELETE FROM %s WHERE id = :id', $table));
    $stmt->execute(['id' => $assetId]);

    echo json_encode([
        'status' => 'ok',
        'message' => ucfirst($assetType) . ' deleted successfully.',
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to delete the requested asset.']);
}
