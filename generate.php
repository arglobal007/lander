<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/tracking/helpers.php';

$isCli = php_sapi_name() === 'cli';

if (!$isCli) {
    baby_katha_require_admin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        baby_katha_json_response(['error' => 'POST required.'], 405);
    }

    if (!baby_katha_request_is_https()) {
        baby_katha_json_response(['error' => 'HTTPS required.'], 403);
    }
}

try {
    $artifacts = baby_katha_generate_tracking_artifacts();
    $payload = [
        'status' => 'ok',
        'level' => baby_katha_tracking_plan(),
        'artifacts' => $artifacts,
    ];
    $status = 200;
} catch (Throwable $e) {
    baby_katha_tracking_log('tracking.artifacts.error', [
        'message' => $e->getMessage(),
    ]);
    $payload = ['error' => 'Generation failed.'];
    $status = 500;
}

if ($isCli) {
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit($status === 200 ? 0 : 1);
}

baby_katha_json_response($payload, $status);
