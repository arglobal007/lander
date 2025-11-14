<?php
declare(strict_types=1);

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/tracking/helpers.php';

baby_katha_require_admin();

$pageParam = isset($_GET['page']) ? trim((string)$_GET['page']) : '';
$pageParam = $pageParam === '' ? '' : basename($pageParam);

if ($pageParam !== '') {
    $configForExport = baby_katha_get_effective_tracking_config_for_page($pageParam);
} else {
    $configForExport = baby_katha_read_tracking_settings();
}

baby_katha_set_tracking_override($configForExport);

$plan = baby_katha_tracking_plan();
$templates = baby_katha_tracking_template_matrix();
$templatePath = $templates[$plan]['gtm_container.json'] ?? null;

if ($templatePath === null || !is_readable($templatePath)) {
    http_response_code(404);
    echo 'GTM container template is unavailable for the selected tracking plan.';
    exit;
}

$templateContents = file_get_contents($templatePath);
if ($templateContents === false) {
    http_response_code(500);
    echo 'Unable to read GTM template file.';
    exit;
}

$variables = baby_katha_tracking_template_variables();
foreach ($variables as $key => $value) {
    $templateContents = str_replace('{{' . $key . '}}', (string)$value, $templateContents);
}

$scopeSlug = $pageParam !== '' ? pathinfo($pageParam, PATHINFO_FILENAME) : 'global';
$scopeSlug = preg_replace('/[^A-Za-z0-9_-]+/', '-', $scopeSlug);
$scopeSlug = $scopeSlug !== '' ? strtolower($scopeSlug) : 'global';
$downloadName = sprintf('gtm_container_for_%s.json', $scopeSlug);

header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

echo $templateContents;
exit;
