<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/services/landing_repository_service.php';
require_once __DIR__ . '/tracking/services/tracking_override_service.php';

$pdo = baby_katha_db();
$lp = baby_katha_fetch_landing_page($pdo, 'HASIBUL-PANT-DP.php');
header('Content-Type: application/json');
echo json_encode([
    'current_tenant' => function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : null,
    'landing_page' => $lp,
    'effective_tracking' => baby_katha_get_effective_tracking_config_for_page('HASIBUL-PANT-DP.php')
]);
