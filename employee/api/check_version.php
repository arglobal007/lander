<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

require_once __DIR__ . '/../../system/bootstrap.php';
$serverVer = baby_katha_app_version();

$clientVer = trim((string)($_GET['cur'] ?? ''));

// If client version is empty, 0, or does not match server version, force update
$isUpdated = ($clientVer === '' || $clientVer === '0' || $clientVer !== $serverVer);

echo json_encode([
    'updated' => $isUpdated,
    'server_version' => $serverVer,
    'client_version' => $clientVer,
    'timestamp' => time()
], JSON_UNESCAPED_SLASHES);
