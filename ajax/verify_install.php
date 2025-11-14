<?php
// ajax/verify_install.php

declare(strict_types=1);

if (!isset($action) || $action !== 'verify_install') {
    http_response_code(403);
    die('Access Denied');
}

require_once __DIR__ . '/../tracking/helpers.php';

try {
    // Run the verification workflow and return the structured report.
    $report = baby_katha_run_tracking_verification();

    baby_katha_json_response([
        'status' => 'ok',
        'message' => 'Verification process completed.',
        'report' => $report,
    ]);
} catch (Throwable $e) {
    baby_katha_tracking_log('tracking.verification.error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    baby_katha_json_response(
        ['status' => 'error', 'message' => 'Verification failed. Please check the logs for details.'],
        500
    );
}
