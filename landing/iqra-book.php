<?php
/**
 * 301 Permanent Redirect to Canonical Misty Rani Shop Intelligence Book Landing Page
 * Protects active Facebook/TikTok ad campaigns with 0% traffic loss.
 * Preserves all query parameters, Facebook click IDs (fbclid), and UTM parameters.
 *
 * @version 3.602.0
 */

declare(strict_types=1);

$target = 'misty-rani-shop-intelligence-book.php';

$params = $_GET;
unset($params['slug'], $params['page']);

if (!empty($params)) {
    $target .= '?' . http_build_query($params);
}

header('HTTP/1.1 301 Moved Permanently');
header('Location: ' . $target);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
exit;
