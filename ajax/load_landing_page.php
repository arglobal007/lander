<?php
// ajax/load_landing_page.php

if (!isset($action) || $action !== 'load_landing_page') {
    http_response_code(403);
    die('Access Denied');
}

$filename = baby_katha_array_string($payload ?? [], 'filename');
if ($filename === '') {
    baby_katha_json_response(['status' => 'error', 'message' => 'Filename is required.'], 400);
}

try {
    $pdo = baby_katha_db();
    $page = baby_katha_fetch_landing_page($pdo, $filename);
    baby_katha_json_response([
        'status' => 'ok',
        'data' => $page,
    ]);
} catch (Throwable $e) {
    baby_katha_tracking_log('landing_page.load.error', [
        'filename' => $filename,
        'message' => $e->getMessage(),
    ]);

    baby_katha_json_response(['status' => 'error', 'message' => 'Unable to load landing page.'], 500);
}
