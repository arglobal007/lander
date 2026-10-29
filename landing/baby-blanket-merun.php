<?php
declare(strict_types=1);

/**
 * 301 Permanent Redirect to canonical SEO-friendly landing page
 * baby-blanket-offer.php
 */
$params = $_GET;
unset($params['slug'], $params['page']);
$queryString = !empty($params) ? ('?' . http_build_query($params)) : '';
header('Location: /landing/baby-blanket-offer.php' . $queryString, true, 301);
exit;
