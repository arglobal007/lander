<?php
declare(strict_types=1);

/**
 * 301 Permanent Redirect to canonical SEO-friendly landing page
 * waterproof-3d-bed-sheet.php
 */
$queryString = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: waterproof-3d-bed-sheet.php' . $queryString, true, 301);
exit;
