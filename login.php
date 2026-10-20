<?php
declare(strict_types=1);

/**
 * Universal Login Route Forwarder
 * Automatically routes users accessing /login.php to the designated admin portal.
 * Strictly < 15 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/system/bootstrap.php';

header('Location: admin/login.php', true, 302);
exit;
