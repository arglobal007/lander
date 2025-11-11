<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../tracking/helpers.php';

baby_katha_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    baby_katha_json_response(['error' => 'POST required.'], 405);
}

if (!baby_katha_request_is_https()) {
    baby_katha_json_response(['error' => 'HTTPS required.'], 403);
}

try {
    $report = baby_katha_run_tracking_verification();
} catch (Throwable $e) {
    baby_katha_tracking_log('tracking.verification.error', [
        'message' => $e->getMessage(),
    ]);
    baby_katha_json_response(['error' => 'Verification failed.'], 500);
}

baby_katha_json_response([
    'status' => 'ok',
    'report' => $report,
]);
