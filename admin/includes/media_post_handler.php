<?php declare(strict_types=1);

/**
 * Media Library POST Action Router & Handlers
 * Strictly modularized (<220 lines)
 */

function baby_katha_media_handle_post(PDO $pdo, string $mediaDirectory, string $mediaDirectoryReal, string $csrfToken): void
{
    $payload = $_POST;
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if ($payload === [] && stripos($contentType, 'application/json') === 0) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode((string)$raw, true);
        if (is_array($decoded)) {
            $payload = $decoded;
        }
    }

    $action = baby_katha_array_string($payload, 'action');
    if ($action === '') {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Missing action.',
        ], 400);
    }

    $requestToken = baby_katha_array_string($payload, 'csrf_token');
    if ($requestToken === '' && isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $requestToken = (string)$_SERVER['HTTP_X_CSRF_TOKEN'];
    }

    if ($requestToken === '' || !hash_equals($csrfToken, $requestToken)) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'Invalid or expired session token.',
        ], 419);
    }

    switch ($action) {
        case 'upload':
            baby_katha_media_handle_upload($pdo, $mediaDirectory);
            break;
        case 'delete':
            baby_katha_media_handle_delete($pdo, $mediaDirectoryReal, $payload);
            break;
        case 'rename_file':
            baby_katha_media_handle_rename($pdo, $mediaDirectoryReal, $payload);
            break;
        default:
            baby_katha_json_response([
                'status' => 'error',
                'message' => 'Unsupported action.',
            ], 400);
    }
}

function baby_katha_media_handle_upload(PDO $pdo, string $mediaDirectory): void
{
    $files = $_FILES['media_files'] ?? null;
    if (!$files || !isset($files['name'])) {
        baby_katha_json_response([
            'status' => 'error',
            'message' => 'No files received for upload.',
        ], 422);
    }

    // Normalize both single and multi-file upload structures
    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $types = is_array($files['type']) ? $files['type'] : [$files['type']];
    $tmpNames = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
    $errorsArr = is_array($files['error']) ? $files['error'] : [$files['error']];
    $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

    $total = count($names);
    $items = [];
    $errors = [];

    for ($i = 0; $i < $total; $i++) {
        $fileInfo = [
            'name' => (string)($names[$i] ?? ''),
            'type' => (string)($types[$i] ?? ''),
            'tmp_name' => (string)($tmpNames[$i] ?? ''),
            'error' => (int)($errorsArr[$i] ?? UPLOAD_ERR_NO_FILE),
            'size' => (int)($sizes[$i] ?? 0),
        ];

        $result = baby_katha_media_process_upload($pdo, $fileInfo, $mediaDirectory);

        if ($result['ok'] ?? false) {
            $items[] = $result['item'];
        } else {
            $errors[] = $result['message'] ?? 'Upload failed.';
        }
    }

    $status = $items !== [] ? 'ok' : 'error';
    $httpStatus = $status === 'ok' ? 200 : 422;

    baby_katha_json_response([
        'status' => $status,
        'items' => $items,
        'errors' => $errors,
        'message' => $items !== [] ? sprintf('%d file(s) uploaded.', count($items)) : ($errors[0] ?? 'Upload failed.'),
    ], $httpStatus);
}
require_once __DIR__ . '/media_file_mutation_helper.php';

