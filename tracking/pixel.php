<?php
/**
 * Meta Pixel snippet.
 *
 * Relies on $tracking_config (injected by the master template) and
 * outputs both the async fbq loader and the recommended noscript tag.
 */

if (!isset($tracking_config) || !is_array($tracking_config)) {
    return ['head' => '', 'body' => ''];
}

$pixelId = trim((string)($tracking_config['pixel_id'] ?? ''));
if ($pixelId === '') {
    return ['head' => '', 'body' => ''];
}

$pixelScriptPath = LANDER_ROOT_PATH . '/tracking/pixel.js';
$pixelScriptUrl = rtrim(BASE_URL, '/') . '/tracking/pixel.js';
$pixelScriptVersion = is_file($pixelScriptPath) ? (string)filemtime($pixelScriptPath) : (string)time();
$pixelScriptUrl .= '?v=' . rawurlencode($pixelScriptVersion);

$head = <<<HTML
<!-- Meta Pixel -->
<script src="{$pixelScriptUrl}" defer></script>
HTML;

$body = <<<HTML
<!-- Meta Pixel (noscript) -->
<noscript>
    <img height="1" width="1" style="display:none" alt=""
         src="https://www.facebook.com/tr?id={$pixelId}&ev=PageView&noscript=1">
</noscript>
HTML;

return [
    'head' => $head,
    'body' => $body,
];
