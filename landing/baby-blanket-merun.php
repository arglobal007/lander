<?php
declare(strict_types=1);

/**
 * 301 Permanent Redirect to canonical SEO-friendly landing page
 * baby-blanket-offer.php
 */
$queryString = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: baby-blanket-offer.php' . $queryString, true, 301);
exit;
