<?php
/**
 * 301 Permanent Redirect to Canonical Iqra Intelligence Book Landing Page
 * Preserves all query parameters, Facebook click IDs (fbclid), and UTM parameters.
 *
 * @version 3.588.0
 */

declare(strict_types=1);

$target = 'iqra-intelligence-book.php';

$params = $_GET;
unset($params['slug'], $params['page']);

if (!empty($params)) {
    $target .= '?' . http_build_query($params);
}

header('HTTP/1.1 301 Moved Permanently');
header('Location: ' . $target);
exit;
