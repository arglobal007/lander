<?php
/**
 * Loader for the enhanced data layer library.
 */

if (!isset($tracking_config) || !is_array($tracking_config)) {
    return ['head' => '', 'body' => ''];
}

$plan = strtolower((string)($tracking_config['tracking_plan'] ?? 'essential'));
if ($plan !== 'elite') {
    return ['head' => '', 'body' => ''];
}

$scriptPath = LANDER_ROOT_PATH . '/tracking/datalayer.js';
$scriptUrl = rtrim(BASE_URL, '/') . '/tracking/datalayer.js';
$version = is_file($scriptPath) ? (string)filemtime($scriptPath) : (string)time();
$scriptUrl .= '?v=' . rawurlencode($version);

$head = '<script src="' . htmlspecialchars($scriptUrl, ENT_QUOTES, 'UTF-8') . '" defer></script>';

return [
    'head' => $head,
    'body' => '',
];
