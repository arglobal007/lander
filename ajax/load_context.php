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

header('Cache-Control: no-store, no-cache, must-revalidate');

$settings = baby_katha_tracking_settings();
$levels = baby_katha_tracking_levels_meta();
$artifacts = baby_katha_tracking_artifacts_state();
$verification = baby_katha_load_verification_report();

baby_katha_tracking_log('tracking.context.loaded', [
    'level' => $settings['tracking_plan'] ?? TRACKING_PLAN,
]);

baby_katha_json_response([
    'status' => 'ok',
    'data' => [
        'settings' => $settings,
        'levels' => $levels,
        'artifacts' => $artifacts,
        'verification' => $verification,
    ],
]);
