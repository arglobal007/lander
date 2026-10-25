<?php
require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/helpers/landing_compiler_helper.php';
require_once __DIR__ . '/../includes/services/landing_slug_service.php';
require_once __DIR__ . '/includes/services/landing_pages_service.php';
require_once __DIR__ . '/includes/helpers/landing_save_db_helper.php';

baby_katha_require_admin();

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

header('Content-Type: application/json; charset=utf-8');

$landingDir = LandingSlugService::getLandingDirectory();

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

$rawFileName          = baby_katha_array_string($_POST, 'filename');
$originalFileName     = basename(baby_katha_array_string($_POST, 'original_filename'));
$contentBase64        = baby_katha_array_string($_POST, 'content_base64', '', false);
if ($contentBase64 !== '') {
    $fileContent = base64_decode($contentBase64) ?: '';
} else {
    $fileContent = baby_katha_array_string($_POST, 'content', '', false);
}
$editorModeInput       = strtolower(baby_katha_array_string($_POST, 'editor_mode', 'code'));
$pageStructureBase64   = baby_katha_array_string($_POST, 'page_structure_json_base64', '', false);
if ($pageStructureBase64 !== '') {
    $pageStructureInput = base64_decode($pageStructureBase64) ?: '';
} else {
    $pageStructureInput   = baby_katha_array_string($_POST, 'page_structure_json', '', false);
}
$decodedStructure     = null;
$shouldPersistStructure = ($editorModeInput === 'visual');
$pageStructureJson    = '';
$structureSaveWarning = null;

$fileName = LandingSlugService::formatFilename($rawFileName);
if ($fileName === '') {
    $sendResponse(422, [
        'success' => false,
        'message' => 'File name / slug cannot be empty.',
    ]);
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

$pdo = null;
try {
    $pdo = baby_katha_db();
} catch (Throwable $e) {
    $pdo = null;
}

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

if ($activeTenantId > 1 && $pdo) {
    if ($originalFileName !== '' && !lander_can_manage_page($pdo, $originalFileName, $activeTenantId)) {
        $sendResponse(403, [
            'success' => false,
            'message' => 'এই ল্যান্ডিং পেজটি পরিবর্তন করার অনুমতি আপনার নেই।',
        ]);
    }
    if ($originalFileName === '' && is_file($landingDir . $fileName)) {
        $sendResponse(422, [
            'success' => false,
            'message' => "এই নামে ({$fileName}) ইতিমধ্যে একটি পেজ বিদ্যমান। অন্য একটি নাম দিন।",
        ]);
    }
}

$isRenamed = ($originalFileName !== '' && $originalFileName !== $fileName);

if ($isRenamed && $pdo) {
    $check = LandingSlugService::checkSlugAvailability($pdo, $fileName, $originalFileName);
    if (!$check['available']) {
        $sendResponse(422, [
            'success' => false,
            'message' => $check['message'] ?? 'নির্বাচিত স্লাগটি পাওয়া যাচ্ছে না বা ইতিমধ্যে ব্যবহৃত হচ্ছে।',
        ]);
    }
}

$filePath = $landingDir . $fileName;
$existingDiskContent = (is_file($filePath) && is_readable($filePath)) ? (string)file_get_contents($filePath) : '';

if ($decodedStructure !== null && $shouldPersistStructure) {
    $compiledHtml = lander_compile_visual_structure_html($decodedStructure);
    if ($compiledHtml !== '') {
        $fileContent = lander_build_full_landing_document($compiledHtml, $fileName, $existingDiskContent ?: $fileContent);
    }
} elseif ($fileContent !== '' && stripos($fileContent, '<!DOCTYPE') === false && stripos($fileContent, '<html') === false) {
    $fileContent = lander_build_full_landing_document($fileContent, $fileName, $existingDiskContent);
}

if (file_put_contents($filePath, $fileContent) === false) {
    $sendResponse(500, [
        'success' => false,
        'message' => 'Could not save the file. Please check folder permissions.',
    ]);
}

if ($isRenamed) {
    $oldFilePath = $landingDir . $originalFileName;
    // Keep old file as 301 permanent redirect wrapper so running campaigns never drop
    $stub = "<?php\ndeclare(strict_types=1);\n// Auto 301 Redirect for Active Ad Campaigns\n\$target = '/landing/" . $fileName . "';\n\$p = \$_GET;\nunset(\$p['slug'], \$p['page']);\nif (!empty(\$p)) \$target .= '?' . http_build_query(\$p);\nheader('HTTP/1.1 301 Moved Permanently');\nheader('Location: ' . \$target);\nheader('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');\nexit;\n";
    @file_put_contents($oldFilePath, $stub);

    if ($pdo) {
        LandingSlugService::migrateDatabaseReferences($pdo, $originalFileName, $fileName, $activeTenantId);
    }
}

if ($pdo) {
    $structureSaveWarning = LandingSaveDbHelper::sync_landing_page_meta(
        $pdo,
        $fileName,
        $activeTenantId,
        $shouldPersistStructure,
        $pageStructureJson,
        $_POST
    );
} elseif ($shouldPersistStructure) {
    $structureSaveWarning = 'Visual layout metadata could not be saved to the database.';
}

$urls = LandingSlugService::buildPublicUrls($fileName);

$response = [
    'success' => true,
    'message' => $isRenamed 
        ? "পেজের স্লাগ সফলভাবে পরিবর্তন করা হয়েছে! নতুন লিংক: {$urls['relative_url']}" 
        : 'Landing page saved successfully.',
    'filename' => $fileName,
    'renamed' => $isRenamed,
    'old_filename' => $originalFileName,
    'clean_slug' => $urls['clean_slug'],
    'urls' => $urls,
    'mode' => 'edit',
    'saved_at' => date(DATE_ATOM),
];

if ($structureSaveWarning) {
    $response['structure_warning'] = $structureSaveWarning;
}

$sendResponse(200, $response);
