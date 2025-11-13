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
    ]);
    exit;
}

$sessionToken = (string)($_SESSION['landing_studio_csrf'] ?? '');
$rawBody = file_get_contents('php://input');
if ($rawBody === false) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to read request payload.',
    ]);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Malformed JSON payload.',
    ]);
    exit;
}

$requestToken = (string)($payload['csrf_token'] ?? $payload['landing_studio_csrf'] ?? '');
if ($sessionToken === '' || $requestToken === '' || !hash_equals($sessionToken, $requestToken)) {
    http_response_code(419);
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid or expired security token.',
    ]);
    exit;
}

$landingPageId = isset($payload['landingPageId']) ? (int) $payload['landingPageId'] : 0;
$title = trim((string)($payload['title'] ?? ''));
if ($title === '') {
    $title = 'Untitled Landing Page';
}

$filename = trim((string)($payload['filename'] ?? ''));
$filename = $filename !== '' ? basename($filename) : '';
if ($filename === '') {
    http_response_code(422);
    echo json_encode([
        'status' => 'error',
        'message' => 'A filename is required to save this workspace.',
    ]);
    exit;
}

$globalSettings = is_array($payload['globalSettings'] ?? null) ? $payload['globalSettings'] : [];
$language = trim((string)($globalSettings['language'] ?? 'English (US)'));
$fontFamily = trim((string)($globalSettings['font_family'] ?? 'Inter'));
$palettePayload = is_array($globalSettings['color_palette'] ?? null) ? $globalSettings['color_palette'] : [];
$colorPalette = [];
foreach ($palettePayload as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $label = trim((string)($entry['label'] ?? 'Palette'));
    $hex = strtoupper(trim((string)($entry['hex'] ?? '')));
    if ($hex === '') {
        continue;
    }
    if ($hex[0] !== '#') {
        $hex = '#' . $hex;
    }
    $colorPalette[] = [
        'label' => $label,
        'hex' => $hex,
    ];
}

$sectionsPayload = is_array($payload['sections'] ?? null) ? $payload['sections'] : [];
$sections = [];
foreach ($sectionsPayload as $section) {
    if (!is_array($section)) {
        continue;
    }
    $sectionId = (string)($section['id'] ?? '');
    if ($sectionId === '') {
        $sectionId = 'section-' . (count($sections) + 1);
    }
    $status = strtolower(trim((string)($section['status'] ?? 'visible')));
    if (!in_array($status, ['visible', 'hidden'], true)) {
        $status = 'visible';
    }
    $sections[] = [
        'id' => $sectionId,
        'order' => isset($section['order']) ? (int)$section['order'] : count($sections),
        'title' => trim((string)($section['title'] ?? 'Section')),
        'summary' => trim((string)($section['summary'] ?? '')),
        'category' => trim((string)($section['category'] ?? '')),
        'status' => $status,
        'html' => (string)($section['html'] ?? ''),
    ];
}

$pageStructure = [
    'global_settings' => [
        'language' => $language !== '' ? $language : 'English (US)',
        'font_family' => $fontFamily !== '' ? $fontFamily : 'Inter',
        'color_palette' => $colorPalette,
    ],
    'sections' => $sections,
];

$pageStructureJson = json_encode($pageStructure, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($pageStructureJson === false) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Unable to encode workspace payload.',
    ]);
    exit;
}

$pdo = baby_katha_db();

$existingRow = null;
if ($landingPageId > 0) {
    $lookupStmt = $pdo->prepare('SELECT id FROM landing_pages WHERE id = :id LIMIT 1');
    $lookupStmt->execute(['id' => $landingPageId]);
    $existingRow = $lookupStmt->fetch(PDO::FETCH_ASSOC);
    if (!$existingRow) {
        http_response_code(404);
        echo json_encode([
            'status' => 'error',
            'message' => 'Landing page not found for update.',
        ]);
        exit;
    }
}

try {
    if ($landingPageId > 0) {
        $updateStmt = $pdo->prepare('UPDATE landing_pages SET title = :title, filename = :filename, page_structure = :structure WHERE id = :id LIMIT 1');
        $updateStmt->execute([
            'title' => $title,
            'filename' => $filename,
            'structure' => $pageStructureJson,
            'id' => $landingPageId,
        ]);
        $savedId = $landingPageId;
    } else {
        $insertStmt = $pdo->prepare('INSERT INTO landing_pages (title, filename, page_structure) VALUES (:title, :filename, :structure)');
        $insertStmt->execute([
            'title' => $title,
            'filename' => $filename,
            'structure' => $pageStructureJson,
        ]);
        $savedId = (int)$pdo->lastInsertId();
    }
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Database error: ' . $exception->getMessage(),
    ]);
    exit;
}

echo json_encode([
    'status' => 'ok',
    'message' => 'Workspace saved successfully.',
    'landingPageId' => $savedId,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

exit;
