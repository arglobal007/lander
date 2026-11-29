<?php
/**
 * FAANG Instant Live Sync - Lightweight Page Version Check API
 * Serves real-time page & checkout profile build timestamps in < 3ms.
 * Modular & strictly compliant with FAANG Rule 3 (< 60 lines).
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
header('Pragma: no-cache');
header('Expires: 0');

$page = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($_GET['page'] ?? ''));
$landingDir = __DIR__ . '/../landing';

$pageMap = [
    'button-diaper' => $landingDir . '/misty-button-diaper.php',
    'double-leakage-diaper' => $landingDir . '/misty-double-leakage-diaper.php',
    'misty-button-diaper' => $landingDir . '/misty-button-diaper.php',
    'misty-double-leakage-diaper' => $landingDir . '/misty-double-leakage-diaper.php'
];

$targetFile = $pageMap[$page] ?? null;
if (!$targetFile || !file_exists($targetFile)) {
    // If not in map, try resolving directly in landing directory
    $candidate = $landingDir . '/' . $page . '.php';
    if (file_exists($candidate)) {
        $targetFile = $candidate;
    }
}

$buildTime = $targetFile && file_exists($targetFile) ? (int)filemtime($targetFile) : time();

// Also check components directory for the latest modification
$componentsDir = $landingDir . '/components/diaper';
if (is_dir($componentsDir)) {
    $compFiles = scandir($componentsDir);
    if ($compFiles) {
        foreach ($compFiles as $cf) {
            if ($cf !== '.' && $cf !== '..') {
                $compPath = $componentsDir . '/' . $cf;
                $compMtime = (int)filemtime($compPath);
                if ($compMtime > $buildTime) {
                    $buildTime = $compMtime;
                }
            }
        }
    }
}

echo json_encode([
    'status' => 'ok',
    'page' => $page,
    'version' => $buildTime,
    'server_time' => time()
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
