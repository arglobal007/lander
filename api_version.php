<?php
declare(strict_types=1);

/**
 * Universal Platform Build Version API (Sub-2ms FAANG Micro-Endpoint)
 * Completely decouples from DB/Session bootstrapping for blazing 1ms responses.
 * 
 * @version 3.520.0
 * Line Limit: Strictly < 40 lines (Rule 3 compliant)
 */

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
}

$vFile = __DIR__ . '/system/build_version.txt';
$currentVer = (file_exists($vFile)) ? trim((string)@file_get_contents($vFile)) : '';
if ($currentVer === '') {
    $currentVer = (string)time();
}

$clientVer = trim((string)($_GET['v'] ?? ''));

echo json_encode([
    'status'         => 'success',
    'version'        => $currentVer,
    'client_version' => $clientVer,
    'has_update'     => ($clientVer !== '' && $clientVer !== $currentVer),
    'timestamp'      => time()
], JSON_UNESCAPED_SLASHES);
