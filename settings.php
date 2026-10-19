<?php
declare(strict_types=1);

/**
 * Universal Settings Route Forwarder
 * Automatically routes users accessing root /settings.php to the designated admin settings hub.
 * Preserves query parameters and complies with FAANG Modular Rule 3 (< 20 lines).
 */

require_once __DIR__ . '/system/bootstrap.php';

$queryString = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: admin/settings.php' . $queryString, true, 302);
exit;