<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method not allowed.',
        'suggestions' => [],
    ]);
    exit;
}

$rawPrompt = baby_katha_array_string($_POST, 'prompt');
$prompt = trim($rawPrompt);

if ($prompt === '') {
    echo json_encode([
        'status' => 'ok',
        'suggestions' => [],
    ]);
    exit;
}

$words = preg_split('/[\s,.;:!?#]+/', strtolower($prompt)) ?: [];
$ignored = ['the', 'and', 'for', 'with', 'this', 'that', 'section', 'make', 'create', 'need'];

$keywords = [];
foreach ($words as $word) {
    $clean = preg_replace('/[^a-z0-9\-]/', '', $word);
    if ($clean === '' || in_array($clean, $ignored, true)) {
        continue;
    }
    $keywords[$clean] = true;
}

$suggestions = array_slice(array_map(
    static fn ($word) => ucfirst($word),
    array_keys($keywords)
), 0, 6);

echo json_encode([
    'status' => 'ok',
    'suggestions' => $suggestions,
]);
