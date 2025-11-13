<?php

declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$pdo = baby_katha_db();
baby_katha_ensure_landing_pages_table($pdo);

$landingDir = realpath(__DIR__ . '/../landing');
if ($landingDir === false) {
    exit_with_message('Landing directory not found.');
}

$files = glob($landingDir . DIRECTORY_SEPARATOR . '*.php') ?: [];
if ($files === []) {
    exit_with_message('No landing pages detected.');
}

$inserted = 0;
$updated = 0;

$lookupStmt = $pdo->prepare('SELECT id FROM landing_pages WHERE filename = ? LIMIT 1');
$insertStmt = $pdo->prepare(
    'INSERT INTO landing_pages (filename, title, tracking_plan, fb_pixel_id, capi_access_token, gtm_id, ga4_id, ads_conv_id, ads_conv_label)
     VALUES (:filename, :title, :tracking_plan, :fb_pixel_id, :capi_access_token, :gtm_id, :ga4_id, :ads_conv_id, :ads_conv_label)'
);

foreach ($files as $filePath) {
    $filename = basename($filePath);
    $lookupStmt->execute([$filename]);
    $existingId = $lookupStmt->fetchColumn();

    if ($existingId) {
        $updated++;
        continue;
    }

    $defaults = baby_katha_landing_page_defaults($filename);
    $insertStmt->execute([
        'filename' => $defaults['filename'],
        'title' => $defaults['title'],
        'tracking_plan' => $defaults['tracking_plan'],
        'fb_pixel_id' => $defaults['fb_pixel_id'] !== '' ? $defaults['fb_pixel_id'] : null,
        'capi_access_token' => baby_katha_encrypt_secret($defaults['capi_access_token']),
        'gtm_id' => $defaults['gtm_id'] !== '' ? $defaults['gtm_id'] : null,
        'ga4_id' => $defaults['ga4_id'] !== '' ? $defaults['ga4_id'] : null,
        'ads_conv_id' => $defaults['ads_conv_id'] !== '' ? $defaults['ads_conv_id'] : null,
        'ads_conv_label' => $defaults['ads_conv_label'] !== '' ? $defaults['ads_conv_label'] : null,
    ]);
    $inserted++;
}

$summary = sprintf('Landing page sync complete. Inserted: %d, existing: %d', $inserted, $updated);
exit_with_message($summary, true);

function exit_with_message(string $message, bool $success = false): void
{
    if (PHP_SAPI === 'cli') {
        fwrite(STDOUT, $message . PHP_EOL);
        exit($success ? 0 : 1);
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message], JSON_PRETTY_PRINT);
    exit;
}
*** End Patch
