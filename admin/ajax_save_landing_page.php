<?php
require_once __DIR__ . '/../system/bootstrap.php';

// Backward compatibility for PHP < 8
if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle) {
        $length = strlen($needle);
        if ($length === 0) {
            return true;
        }

        return substr($haystack, -$length) === $needle;
    }
}

if (!function_exists('lander_compile_visual_structure_html')) {
    function lander_compile_visual_structure_html(array $sections): string {
        $chunks = [];
        foreach ($sections as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $status = strtolower(trim((string)($entry['visibility_status'] ?? 'visible')));
            if ($status === 'hidden') {
                continue;
            }

            $html = (string)($entry['html_code'] ?? '');
            if ($html === '') {
                continue;
            }

            $chunks[] = $html;
        }

        return implode("\n\n", $chunks);
    }
}

header('Content-Type: application/json; charset=utf-8');

$landingDir = __DIR__ . '/../landing/';

$sendResponse = static function (int $statusCode, array $payload): void {
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $sendResponse(405, [
        'success' => false,
        'message' => 'Method not allowed.',
    ]);
}

$fileName             = baby_katha_array_string($_POST, 'filename');
$fileContent          = baby_katha_array_string($_POST, 'content', '', false);
$editorModeInput      = strtolower(baby_katha_array_string($_POST, 'editor_mode', 'code'));
$pageStructureInput   = baby_katha_array_string($_POST, 'page_structure_json', '', false);
$decodedStructure     = null;
$shouldPersistStructure = ($editorModeInput === 'visual');
$pageStructureJson    = '';
$structureSaveWarning = null;

$fileName = basename($fileName);
if ($fileName === '') {
    $sendResponse(422, [
        'success' => false,
        'message' => 'File name cannot be empty.',
    ]);
}

if (!str_ends_with($fileName, '.php')) {
    $fileName .= '.php';
}

if ($pageStructureInput !== '') {
    $decoded = json_decode($pageStructureInput, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $decodedStructure = $decoded;
        $pageStructureJson = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} elseif ($shouldPersistStructure) {
    $decodedStructure = [];
    $pageStructureJson = '[]';
}

if ($decodedStructure !== null && $shouldPersistStructure) {
    $compiledHtml = lander_compile_visual_structure_html($decodedStructure);
    if ($compiledHtml !== '') {
        $fileContent = $compiledHtml;
    }
}

$filePath = $landingDir . $fileName;

if (file_put_contents($filePath, $fileContent) === false) {
    $sendResponse(500, [
        'success' => false,
        'message' => 'Could not save the file. Please check folder permissions.',
    ]);
}

$pdo = null;
try {
    $pdo = baby_katha_db();
} catch (Throwable $e) {
    $pdo = null;
}

if ($shouldPersistStructure) {
    if ($pdo) {
        try {
            baby_katha_fetch_landing_page($pdo, $fileName);
            $stmt = $pdo->prepare('UPDATE landing_pages SET page_structure = :structure WHERE filename = :filename LIMIT 1');
            $stmt->execute([
                'structure' => $pageStructureJson,
                'filename' => $fileName,
            ]);
        } catch (Throwable $dbException) {
            $structureSaveWarning = 'Visual layout metadata could not be saved to the database.';
        }
    } else {
        $structureSaveWarning = 'Visual layout metadata could not be saved to the database.';
    }
}

$response = [
    'success' => true,
    'message' => 'Landing page saved successfully.',
    'filename' => $fileName,
    'mode' => 'edit',
    'saved_at' => date(DATE_ATOM),
];

if ($structureSaveWarning) {
    $response['structure_warning'] = $structureSaveWarning;
}

$sendResponse(200, $response);
