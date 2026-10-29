<?php
declare(strict_types=1);

/**
 * 301 Permanent Redirect to canonical SEO-friendly landing page
 * waterproof-3d-bed-sheet.php
 */
$params = $_GET;
unset($params['slug'], $params['page']);
$queryString = !empty($params) ? ('?' . http_build_query($params)) : '';
header('Location: /landing/waterproof-3d-bed-sheet.php' . $queryString, true, 301);
exit;
